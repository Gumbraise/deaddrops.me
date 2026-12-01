<?php

namespace App\Event;

use App\Billing\TokenTransactionType;
use App\Entity\User;

/**
 * Dispatched once tokens were added to a wallet (or taken back, with a negative amount), outside the lock.
 */
final readonly class TokensCredited
{
    public function __construct(
        public User $user,
        public int $amount,
        public TokenTransactionType $type,
    ) {
    }
}
