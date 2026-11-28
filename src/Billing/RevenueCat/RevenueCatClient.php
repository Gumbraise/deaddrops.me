<?php

namespace App\Billing\RevenueCat;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Reads the purchases of a customer from the REST API of RevenueCat.
 */
final readonly class RevenueCatClient
{
    public function __construct(
        private HttpClientInterface $httpClient,
        #[Autowire('%env(REVENUECAT_SECRET_API_KEY)%')]
        #[\SensitiveParameter]
        private string $secretApiKey,
    ) {
    }

    /**
     * The subscriptions of a customer, keyed by product ID.
     *
     * @return array<string, array<string, mixed>>
     *
     * @see https://www.revenuecat.com/docs/api-v1#tag/customers/operation/subscribers
     */
    public function subscriptions(string $appUserId): array
    {
        if ('' === $this->secretApiKey) {
            throw new \LogicException('RevenueCat is not configured (REVENUECAT_SECRET_API_KEY).');
        }

        $response = $this->httpClient->request('GET', 'https://api.revenuecat.com/v1/subscribers/'.rawurlencode($appUserId), [
            'auth_bearer' => $this->secretApiKey,
            'headers' => ['Accept' => 'application/json'],
            'timeout' => 10,
        ]);

        $subscriptions = $response->toArray()['subscriber']['subscriptions'] ?? [];

        return \is_array($subscriptions) ? $subscriptions : [];
    }
}
