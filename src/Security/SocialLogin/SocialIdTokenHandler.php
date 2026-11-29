<?php

namespace App\Security\SocialLogin;

use App\Auth\Social\SocialProvider;
use Jose\Component\Core\AlgorithmManager;
use Jose\Component\Signature\Algorithm\RS256;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\AccessToken\AccessTokenHandlerInterface;
use Symfony\Component\Security\Http\AccessToken\Oidc\OidcTokenHandler;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Verifies the ID tokens of Apple, Google and Facebook Limited Login with the OIDC token handler of Symfony:
 * signature with the keys of the provider's discovery document, issuer, audience and expiry.
 *
 * One handler per provider, picked by the issuer the token announces (which that handler then verifies):
 * each provider only accepts its own audiences, and one provider being unreachable does not block the others.
 * Built here rather than in security.yaml because the audiences come from three optional environment variables,
 * and a provider without identifiers is simply left out.
 */
final class SocialIdTokenHandler implements AccessTokenHandlerInterface, ResetInterface
{
    private const int ALLOWED_TIME_DRIFT = 60;

    /** @var array<string, OidcTokenHandler> by issuer */
    private array $handlers = [];

    public function __construct(
        HttpClientInterface $httpClient,
        #[Autowire(service: 'social_login.cache')]
        CacheInterface $cache,
        ?LoggerInterface $logger,
        #[Autowire('%env(APPLE_CLIENT_IDS)%')]
        string $appleClientIds,
        #[Autowire('%env(GOOGLE_CLIENT_IDS)%')]
        string $googleClientIds,
        #[Autowire('%env(FACEBOOK_APP_ID)%')]
        string $facebookAppId,
    ) {
        $audiences = [
            SocialProvider::Apple->value => $appleClientIds,
            SocialProvider::Google->value => $googleClientIds,
            SocialProvider::Facebook->value => $facebookAppId,
        ];

        foreach ($audiences as $provider => $ids) {
            $ids = array_values(array_filter(array_map('trim', explode(',', $ids))));
            if ([] === $ids) {
                continue;
            }

            $issuer = SocialProvider::from($provider)->issuer();
            $handler = new OidcTokenHandler(
                new AlgorithmManager([new RS256()]),
                null,
                $ids,
                [$issuer],
                'sub',
                $logger,
                null,
                self::ALLOWED_TIME_DRIFT,
                // ID tokens are typed "JWT", not "at+jwt"
                false,
            );
            // keyed by issuer: the discovery document must announce it
            $handler->enableDiscovery($cache, [$issuer => $httpClient->withOptions(['base_uri' => $issuer.'/'])], 'social_login.oidc.'.$provider);
            $this->handlers[$issuer] = $handler;
        }
    }

    public function getUserBadgeFrom(string $accessToken): UserBadge
    {
        $handler = $this->handlers[self::announcedIssuer($accessToken)] ?? null;
        if (null === $handler) {
            throw new BadCredentialsException('Unknown or unconfigured token issuer.');
        }

        return $handler->getUserBadgeFrom($accessToken);
    }

    public function reset(): void
    {
        foreach ($this->handlers as $handler) {
            $handler->reset();
        }
    }

    /**
     * Only picks the handler: the issuer is trusted once that handler has verified the signature.
     */
    private static function announcedIssuer(string $token): string
    {
        $parts = explode('.', $token);
        if (3 !== \count($parts)) {
            return '';
        }

        $claims = json_decode((string) base64_decode(strtr($parts[1], '-_', '+/'), true), true);

        return \is_array($claims) && \is_string($claims['iss'] ?? null) ? $claims['iss'] : '';
    }
}
