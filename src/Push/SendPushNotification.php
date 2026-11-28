<?php

namespace App\Push;

/**
 * One notification to one phone, sent by the worker.
 */
final readonly class SendPushNotification
{
    /**
     * @param array<string, string> $data
     */
    public function __construct(
        public string $token,
        public string $title,
        public string $body,
        public array $data = [],
    ) {
    }
}
