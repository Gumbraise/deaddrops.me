<?php

namespace App\Billing\AdMob;

/**
 * A rewarded ad that AdMob confirmed was watched.
 */
final readonly class RewardedAdWatched
{
    public function __construct(
        public string $transactionId,
        public string $billingId,
        public string $adUnit,
    ) {
    }
}
