<?php

namespace App\Billing;

/**
 * Where a purchase or a subscription was paid.
 */
enum BillingProvider: string
{
    case Apple = 'apple';
    case Google = 'google';
    case Stripe = 'stripe';
}
