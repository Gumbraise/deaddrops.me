<?php

namespace App\Billing;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * What can be bought, and the rules of the tokens. Prices in money are set in the stores and in Stripe:
 * deaddrops.me itself only talks in tokens.
 *
 * Product IDs are the same on the App Store and Google Play.
 */
final readonly class Catalog
{
    /** Packs of tokens (consumable products), with the tokens they give. */
    public const array TOKEN_PACKS = [
        'tokens_100' => 100,
        'tokens_500' => 500,
        'tokens_1200' => 1200,
    ];

    /** Subscriptions, with the tokens they give each month. */
    public const array SUBSCRIPTIONS = [
        'premium_monthly' => 100,
    ];

    /** The share of the price of a paid drop that goes to its creator, the rest is kept by deaddrops.me. */
    public const int CREATOR_SHARE_PERCENT = 80;

    public const int MIN_DROP_PRICE = 1;
    public const int MAX_DROP_PRICE = 1000;

    /**
     * @param array<string, string> $stripePrices Stripe price ID of each product, e.g. {"tokens_100": "price_..."}
     */
    public function __construct(
        #[Autowire('%env(json:STRIPE_PRICES)%')]
        private array $stripePrices = [],
    ) {
    }

    public function tokensInPack(string $productId): ?int
    {
        return self::TOKEN_PACKS[$productId] ?? null;
    }

    public function isSubscription(string $productId): bool
    {
        return isset(self::SUBSCRIPTIONS[$productId]);
    }

    public function monthlyAllowance(string $productId): int
    {
        return self::SUBSCRIPTIONS[$productId] ?? 0;
    }

    public function creatorShare(int $price): int
    {
        return intdiv($price * self::CREATOR_SHARE_PERCENT, 100);
    }

    public function stripePrice(string $productId): ?string
    {
        $price = $this->stripePrices[$productId] ?? null;

        return \is_string($price) && '' !== $price ? $price : null;
    }

    public function productForStripePrice(string $priceId): ?string
    {
        $productId = array_search($priceId, $this->stripePrices, true);

        return \is_string($productId) ? $productId : null;
    }
}
