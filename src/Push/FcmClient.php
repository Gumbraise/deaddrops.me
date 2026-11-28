<?php

namespace App\Push;

use Jose\Component\Core\AlgorithmManager;
use Jose\Component\KeyManagement\JWKFactory;
use Jose\Component\Signature\Algorithm\RS256;
use Jose\Component\Signature\JWSBuilder;
use Jose\Component\Signature\Serializer\CompactSerializer;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Sends push notifications with the Firebase Cloud Messaging HTTP v1 API.
 *
 * Authenticates with the service account of the Firebase project (FIREBASE_CREDENTIALS, its JSON key):
 * a JWT signed with its private key is exchanged for a one-hour OAuth access token, cached.
 * Symfony's Firebase notifier only speaks the legacy API, shut down by Google in 2024.
 */
final readonly class FcmClient
{
    private const string SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    /** @var array{project_id: string, client_email: string, private_key: string, token_uri?: string}|null */
    private ?array $credentials;

    public function __construct(
        private HttpClientInterface $httpClient,
        private CacheInterface $cache,
        #[Autowire('%env(default::FIREBASE_CREDENTIALS)%')]
        ?string $credentials,
    ) {
        $decoded = null === $credentials || '' === trim($credentials) ? null : json_decode($credentials, true);
        $this->credentials = \is_array($decoded) && isset($decoded['project_id'], $decoded['client_email'], $decoded['private_key']) ? $decoded : null;
    }

    public function isConfigured(): bool
    {
        return null !== $this->credentials;
    }

    /**
     * @param array<string, string> $data
     *
     * @throws UnregisteredTokenException when the phone no longer accepts notifications for this token
     * @throws \RuntimeException          on any other failure
     */
    public function send(string $token, string $title, string $body, array $data = []): void
    {
        $credentials = $this->credentials ?? throw new \LogicException('Push notifications are not configured (FIREBASE_CREDENTIALS).');

        $response = $this->httpClient->request('POST', \sprintf('https://fcm.googleapis.com/v1/projects/%s/messages:send', $credentials['project_id']), [
            'auth_bearer' => $this->accessToken($credentials),
            'json' => ['message' => [
                'token' => $token,
                'notification' => ['title' => $title, 'body' => $body],
                // FCM data values must be strings, in an object even when empty
                'data' => (object) array_map('strval', $data),
                'android' => ['priority' => 'high', 'notification' => ['sound' => 'default']],
                'apns' => ['payload' => ['aps' => ['sound' => 'default']]],
            ]],
            'timeout' => 10,
        ]);

        $status = $response->getStatusCode();
        if ($status < 300) {
            return;
        }

        $error = $response->toArray(false)['error'] ?? [];
        $code = '';
        foreach ($error['details'] ?? [] as $detail) {
            $code = $detail['errorCode'] ?? $code;
        }
        if (404 === $status || 'UNREGISTERED' === $code || ('INVALID_ARGUMENT' === ($error['status'] ?? '') && str_contains((string) ($error['message'] ?? ''), 'registration token'))) {
            throw new UnregisteredTokenException('The device is no longer registered.');
        }

        throw new \RuntimeException(\sprintf('FCM refused the message (%d %s): %s', $status, $code, $error['message'] ?? ''));
    }

    /**
     * @param array{project_id: string, client_email: string, private_key: string, token_uri?: string} $credentials
     */
    private function accessToken(array $credentials): string
    {
        return $this->cache->get('fcm.token.'.hash('xxh128', $credentials['client_email']), function (ItemInterface $item) use ($credentials): string {
            $tokenUri = $credentials['token_uri'] ?? 'https://oauth2.googleapis.com/token';
            $now = time();
            $jws = (new JWSBuilder(new AlgorithmManager([new RS256()])))
                ->create()
                ->withPayload(json_encode([
                    'iss' => $credentials['client_email'],
                    'scope' => self::SCOPE,
                    'aud' => $tokenUri,
                    'iat' => $now,
                    'exp' => $now + 3600,
                ], \JSON_THROW_ON_ERROR))
                ->addSignature(JWKFactory::createFromKey($credentials['private_key']), ['alg' => 'RS256', 'typ' => 'JWT'])
                ->build();

            $response = $this->httpClient->request('POST', $tokenUri, [
                'body' => [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => (new CompactSerializer())->serialize($jws, 0),
                ],
                'timeout' => 10,
            ])->toArray();

            // Renew a few minutes before Google does
            $item->expiresAfter(max(60, (int) ($response['expires_in'] ?? 3600) - 300));

            return (string) $response['access_token'];
        });
    }
}
