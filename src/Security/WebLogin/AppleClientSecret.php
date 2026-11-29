<?php

namespace App\Security\WebLogin;

use Jose\Component\Core\AlgorithmManager;
use Jose\Component\KeyManagement\JWKFactory;
use Jose\Component\Signature\Algorithm\ES256;
use Jose\Component\Signature\JWSBuilder;
use Jose\Component\Signature\Serializer\CompactSerializer;
use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Security\Http\OAuth2\ClientAuthentication\ClientAuthenticationInterface;

/**
 * Sign in with Apple has no fixed client secret: the client sends a short-lived JWT signed with a key of the team
 * ("client_secret_post"), which this builds for each token request.
 *
 * @see https://developer.apple.com/documentation/accountorganizationaldatasharing/creating-a-client-secret
 */
final readonly class AppleClientSecret implements ClientAuthenticationInterface
{
    private const int LIFETIME = 300;

    public function __construct(
        private ClockInterface $clock,
        #[Autowire('%env(APPLE_TEAM_ID)%')]
        private string $teamId,
        #[Autowire('%env(APPLE_KEY_ID)%')]
        private string $keyId,
        #[Autowire('%env(APPLE_PRIVATE_KEY)%')]
        #[\SensitiveParameter]
        private string $privateKey,
    ) {
    }

    public function authenticate(string $clientId, string $tokenEndpoint, array $options): array
    {
        $options['body']['client_id'] = $clientId;
        $options['body']['client_secret'] = $this->secret($clientId);

        return $options;
    }

    public function getMethod(): string
    {
        return 'client_secret_post';
    }

    private function secret(string $clientId): string
    {
        $now = $this->clock->now()->getTimestamp();
        // the key is often stored on one line, with "\n" for its line breaks
        $key = JWKFactory::createFromKey(str_replace('\n', "\n", $this->privateKey), null, ['alg' => 'ES256', 'use' => 'sig']);

        $jws = (new JWSBuilder(new AlgorithmManager([new ES256()])))
            ->create()
            ->withPayload(json_encode([
                'iss' => $this->teamId,
                'iat' => $now,
                'exp' => $now + self::LIFETIME,
                'aud' => 'https://appleid.apple.com',
                'sub' => $clientId,
            ], \JSON_THROW_ON_ERROR))
            ->addSignature($key, ['alg' => 'ES256', 'kid' => $this->keyId])
            ->build();

        return (new CompactSerializer())->serialize($jws, 0);
    }
}
