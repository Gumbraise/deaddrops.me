<?php

namespace App\Billing;

/**
 * Where a purchase or a subscription was paid. Every store goes through RevenueCat.
 */
enum BillingProvider: string
{
    case Apple = 'apple';
    case Google = 'google';
    /** RevenueCat Web Billing, on the website. */
    case Web = 'web';
    /** Offered by hand (testers, partners, support), not paid: RevenueCat does not know it. */
    case Manual = 'manual';

    /**
     * From the "store" of RevenueCat (APP_STORE, PLAY_STORE, RC_BILLING...).
     */
    public static function fromRevenueCatStore(string $store): self
    {
        return match (strtoupper($store)) {
            'APP_STORE', 'MAC_APP_STORE' => self::Apple,
            'PLAY_STORE' => self::Google,
            default => self::Web,
        };
    }
}
