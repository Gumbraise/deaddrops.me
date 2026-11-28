<?php

namespace App\Messaging;

use App\Entity\User;
use Symfony\Component\Mercure\Update;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Serializer\SerializerInterface;

/**
 * Pushes events to the mobile app through Mercure. Each user listens to their own private topic.
 * Updates go through the async queue: the request never waits for the hub.
 */
final readonly class Realtime
{
    public function __construct(
        private MessageBusInterface $bus,
        private SerializerInterface $serializer,
    ) {
    }

    public static function topic(User $user): string
    {
        return 'https://deaddrops.me/users/'.$user->getId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function push(User $user, string $type, array $data): void
    {
        $this->bus->dispatch(new Update(
            self::topic($user),
            // Same JSON as the API: dates as ISO 8601 strings
            $this->serializer->serialize(['type' => $type] + $data, 'json'),
            // One SSE event name for all: the app reads "type" in the JSON
            private: true,
        ));
    }
}
