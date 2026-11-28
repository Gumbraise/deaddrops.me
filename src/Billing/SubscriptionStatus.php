<?php

namespace App\Billing;

enum SubscriptionStatus: string
{
    case Active = 'active';
    /** The renewal payment failed, the store keeps the access while it retries. */
    case Grace = 'grace';
    /** The payment failed and the access is suspended, or the subscription is paused. */
    case OnHold = 'on_hold';
    case Expired = 'expired';
    /** Refunded or revoked. */
    case Revoked = 'revoked';

    public function grantsAccess(): bool
    {
        return self::Active === $this || self::Grace === $this;
    }
}
