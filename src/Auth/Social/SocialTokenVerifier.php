<?php

namespace App\Auth\Social;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Checks the token the mobile app got from Apple, Google or Facebook, and tells who the user is.
 * Only public identifiers are needed (bundle id, client ids, app id): no provider secret is stored.
 */
final readonly class SocialTokenVerifier
{
    /** @var list<string> */
    private array $appleAudiences;
    /** @var list<string> */
    private array $googleAudiences;

    public function __construct(
        private IdTokenVerifier $idTokenVerifier,
        private HttpClientInterface $httpClient,
        #[Autowire('%env(APPLE_CLIENT_IDS)%')]
        string $appleClientIds,
        #[Autowire('%env(GOOGLE_CLIENT_IDS)%')]
        string $googleClientIds,
        #[Autowire('%env(FACEBOOK_APP_ID)%')]
        private string $facebookAppId,
    ) {
        $this->appleAudiences = self::split($appleClientIds);
        $this->googleAudiences = self::split($googleClientIds);
    }

    /**
     * @throws InvalidSocialTokenException
     */
    public function verify(SocialProvider $provider, string $token): SocialIdentity
    {
        return match ($provider) {
            SocialProvider::Apple => $this->apple($token),
            SocialProvider::Google => $this->google($token),
            SocialProvider::Facebook => $this->facebook($token),
        };
    }

    private function apple(string $token): SocialIdentity
    {
        $claims = $this->idTokenVerifier->verify($token, 'https://appleid.apple.com/auth/keys', ['https://appleid.apple.com'], $this->appleAudiences);

        return new SocialIdentity(
            SocialProvider::Apple,
            $claims['sub'],
            \is_string($claims['email'] ?? null) ? $claims['email'] : null,
            // Apple sends a boolean or a "true" string
            true === ($claims['email_verified'] ?? false) || 'true' === ($claims['email_verified'] ?? null),
        );
    }

    private function google(string $token): SocialIdentity
    {
        $claims = $this->idTokenVerifier->verify($token, 'https://www.googleapis.com/oauth2/v3/certs', ['https://accounts.google.com', 'accounts.google.com'], $this->googleAudiences);

        return new SocialIdentity(
            SocialProvider::Google,
            $claims['sub'],
            \is_string($claims['email'] ?? null) ? $claims['email'] : null,
            true === ($claims['email_verified'] ?? false),
            \is_string($claims['name'] ?? null) ? $claims['name'] : null,
        );
    }

    /**
     * Facebook gives an OpenID token with "Limited Login" (iOS), a Graph access token otherwise.
     */
    private function facebook(string $token): SocialIdentity
    {
        if ('' === $this->facebookAppId) {
            throw new InvalidSocialTokenException('This sign-in method is not configured.');
        }

        if (2 === substr_count($token, '.')) {
            $claims = $this->idTokenVerifier->verify($token, 'https://limited.facebook.com/.well-known/oauth/openid/jwks/', ['https://www.facebook.com', 'https://facebook.com'], [$this->facebookAppId]);

            return new SocialIdentity(
                SocialProvider::Facebook,
                $claims['sub'],
                \is_string($claims['email'] ?? null) ? $claims['email'] : null,
                \is_string($claims['email'] ?? null),
                \is_string($claims['name'] ?? null) ? $claims['name'] : null,
            );
        }

        try {
            // The token must belong to our app, or another app could sign its users in here.
            $app = $this->httpClient->request('GET', 'https://graph.facebook.com/v21.0/app', ['query' => ['access_token' => $token], 'timeout' => 5])->toArray();
            if (($app['id'] ?? null) !== $this->facebookAppId) {
                throw new InvalidSocialTokenException('The token was issued to another app.');
            }
            $me = $this->httpClient->request('GET', 'https://graph.facebook.com/v21.0/me', ['query' => ['fields' => 'id,name,email', 'access_token' => $token], 'timeout' => 5])->toArray();
        } catch (ExceptionInterface) {
            throw new InvalidSocialTokenException('Invalid Facebook token.');
        }

        if (!\is_string($me['id'] ?? null)) {
            throw new InvalidSocialTokenException('Invalid Facebook token.');
        }

        return new SocialIdentity(
            SocialProvider::Facebook,
            $me['id'],
            \is_string($me['email'] ?? null) ? $me['email'] : null,
            \is_string($me['email'] ?? null),
            \is_string($me['name'] ?? null) ? $me['name'] : null,
        );
    }

    /**
     * @return list<string>
     */
    private static function split(string $ids): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $ids))));
    }
}
