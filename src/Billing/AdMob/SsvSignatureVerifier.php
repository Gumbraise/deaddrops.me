<?php

namespace App\Billing\AdMob;

use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Checks that a server-side verification callback really comes from AdMob: the query string, up to "&signature=",
 * is signed with ECDSA (SHA-256) by one of the keys Google publishes and rotates.
 *
 * @see https://developers.google.com/admob/android/ssv
 */
final readonly class SsvSignatureVerifier
{
    private const string KEYS_URL = 'https://www.gstatic.com/admob/reward/verifier-keys.json';
    private const string CACHE_KEY = 'admob.ssv_keys';

    public function __construct(
        private HttpClientInterface $client,
        private CacheInterface $cache,
    ) {
    }

    /**
     * @param string $queryString as received: the order of the parameters is part of what is signed
     */
    public function isValid(string $queryString): bool
    {
        $query = rawurldecode($queryString);
        if (1 !== preg_match('/^(.+)&signature=([A-Za-z0-9_-]+=*)&key_id=(\d+)$/', $query, $matches)) {
            return false;
        }
        [, $content, $signature, $keyId] = $matches;

        $key = $this->keys()[$keyId] ?? null;
        $signature = base64_decode(strtr($signature, '-_', '+/'), false);

        return null !== $key && 1 === openssl_verify($content, $signature, $key, \OPENSSL_ALGO_SHA256);
    }

    /**
     * The public keys (PEM) by ID. Google asks not to keep them more than a day; a new key is picked up within the hour.
     *
     * @return array<string, string>
     */
    private function keys(): array
    {
        return $this->cache->get(self::CACHE_KEY, function (ItemInterface $item): array {
            $item->expiresAfter(3600);
            $keys = [];
            foreach ($this->client->request('GET', self::KEYS_URL, ['timeout' => 5])->toArray()['keys'] ?? [] as $key) {
                $keys[(string) $key['keyId']] = $key['pem'];
            }

            return $keys;
        });
    }
}
