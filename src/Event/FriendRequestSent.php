<?php

namespace App\Event;

use App\Entity\Friendship;

final readonly class FriendRequestSent
{
    public function __construct(
        public Friendship $friendship,
    ) {
    }
}
