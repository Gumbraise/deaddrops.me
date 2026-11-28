<?php

namespace App\State;

use App\ApiResource\Me;
use App\Entity\User;

final readonly class MeFactory
{
    public function create(User $user): Me
    {
        return new Me(
            id: (int) $user->getId(),
            username: $user->getUsername(),
            email: $user->getEmail(),
            createdAt: $user->getCreatedAt(),
            marketingOptIn: $user->isMarketingOptIn(),
        );
    }
}
