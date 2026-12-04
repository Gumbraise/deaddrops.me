<?php

namespace App\Event;

use App\Entity\Deaddrop;
use App\Entity\User;

/**
 * Dispatched once a member unlocked a paid drop with tokens.
 */
final readonly class DeaddropUnlocked
{
    public function __construct(
        public Deaddrop $deaddrop,
        public User $buyer,
        /** The tokens the creator received. */
        public int $creatorShare,
        public bool $creatorSubscribed = false,
    ) {
    }
}
