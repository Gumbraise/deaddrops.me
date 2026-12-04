<?php

namespace App\Billing;

/**
 * What can be bought, and the rules of the tokens. Prices in money are set in the stores and in RevenueCat:
 * deaddrops.me itself only talks in tokens.
 *
 * Product IDs are the same on the App Store, Google Play and RevenueCat Web Billing.
 * Google Play subscriptions are reported as "<product>:<base plan>": the base plan is ignored.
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

    /** Tokens given for a rewarded ad watched in the apps, and how many ads a member can be paid for (UTC). */
    public const int AD_REWARD_TOKENS = 1;
    public const int AD_REWARDS_PER_DAY = 2;
    public const int AD_REWARDS_PER_MONTH = 20;

    public const int MIN_DROP_PRICE = 1;
    public const int MAX_DROP_PRICE = 1000;

    public function tokensInPack(string $productId): ?int
    {
        return self::TOKEN_PACKS[self::product($productId)] ?? null;
    }

    public function isSubscription(string $productId): bool
    {
        return isset(self::SUBSCRIPTIONS[self::product($productId)]);
    }

    public function monthlyAllowance(string $productId): int
    {
        return self::SUBSCRIPTIONS[self::product($productId)] ?? 0;
    }

    private static function product(string $productId): string
    {
        return explode(':', $productId, 2)[0];
    }

    public function creatorShare(int $price): int
    {
        return intdiv($price * self::CREATOR_SHARE_PERCENT, 100);
    }
}
