<?php

namespace App\Auth\Social;

use Jose\Component\Core\AlgorithmManager;
use Jose\Component\Core\JWKSet;
use Jose\Component\Signature\Algorithm\ES256;
use Jose\Component\Signature\Algorithm\RS256;
use Jose\Component\Signature\JWSVerifier;
use Jose\Component\Signature\Serializer\CompactSerializer;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Verifies an OpenID Connect ID token (a signed JWT): signature against the provider's published keys,
 * issuer, audience and expiry. Returns its claims.
 */
final readonly class IdTokenVerifier
{
    private const int LEEWAY = 60;

    public function __construct(
        private HttpClientInterface $httpClient,
        private CacheInterface $cache,
    ) {
    }

    /**
     * @param list<string> $issuers
     * @param list<string> $audiences
     *
     * @return array<string, mixed>
     *
     * @throws InvalidSocialTokenException
     */
    public function verify(string $token, string $jwksUri, array $issuers, array $audiences): array
    {
        if ([] === $audiences) {
            throw new InvalidSocialTokenException('This sign-in method is not configured.');
        }

        try {
            $jws = (new CompactSerializer())->unserialize($token);
        } catch (\Throwable) {
            throw new InvalidSocialTokenException('Malformed token.');
        }

        $verifier = new JWSVerifier(new AlgorithmManager([new RS256(), new ES256()]));
        $verified = false;
        foreach ([false, true] as $refresh) {
            // Providers rotate their keys: fetch them again once when the signature does not match.
            try {
                $verified = $verifier->verifyWithKeySet($jws, $this->keys($jwksUri, $refresh), 0);
            } catch (\Throwable) {
                $verified = false;
            }
            if ($verified) {
                break;
            }
        }
        if (!$verified) {
            throw new InvalidSocialTokenException('Invalid token signature.');
        }

        $claims = json_decode((string) $jws->getPayload(), true);
        if (!\is_array($claims)) {
            throw new InvalidSocialTokenException('Malformed token.');
        }

        $now = time();
        if (!\in_array($claims['iss'] ?? null, $issuers, true)) {
            throw new InvalidSocialTokenException('Unexpected token issuer.');
        }
        if ([] === array_intersect((array) ($claims['aud'] ?? []), $audiences)) {
            throw new InvalidSocialTokenException('The token was issued to another app.');
        }
        if (!\is_int($claims['exp'] ?? null) || $claims['exp'] < $now - self::LEEWAY) {
            throw new InvalidSocialTokenException('Expired token.');
        }
        if (\is_int($claims['iat'] ?? null) && $claims['iat'] > $now + self::LEEWAY) {
            throw new InvalidSocialTokenException('Token issued in the future.');
        }
        if (!\is_string($claims['sub'] ?? null) || '' === $claims['sub']) {
            throw new InvalidSocialTokenException('The token has no subject.');
        }

        return $claims;
    }

    private function keys(string $jwksUri, bool $refresh): JWKSet
    {
        $key = 'jwks.'.hash('xxh128', $jwksUri);
        if ($refresh) {
            $this->cache->delete($key);
        }

        $json = $this->cache->get($key, function (ItemInterface $item) use ($jwksUri): string {
            $item->expiresAfter(3600);

            return $this->httpClient->request('GET', $jwksUri, ['timeout' => 5])->getContent();
        });

        return JWKSet::createFromJson($json);
    }
}
