<?php

namespace App\Billing;

/**
 * Why the token balance of a user changed.
 */
enum TokenTransactionType: string
{
    /** A pack of tokens was bought. */
    case Purchase = 'purchase';
    /** The monthly tokens of the subscription. */
    case Allowance = 'allowance';
    /** Tokens spent to unlock a paid drop. */
    case Unlock = 'unlock';
    /** The share of the creator when someone unlocks their drop. */
    case Sale = 'sale';
    /** A pack of tokens was refunded by the store. */
    case Refund = 'refund';
    /** A rewarded ad was watched in the apps. */
    case AdReward = 'ad_reward';
}
