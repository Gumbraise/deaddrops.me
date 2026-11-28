<?php

namespace App\Event;

use App\Entity\Message;

final readonly class MessageSent
{
    public function __construct(
        public Message $message,
    ) {
    }
}
