<?php

namespace App\Event;

use App\Entity\Friendship;

final readonly class FriendRequestAccepted
{
    public function __construct(
        public Friendship $friendship,
    ) {
    }
}
