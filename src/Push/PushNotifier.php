<?php

namespace App\Push;

use App\Entity\User;
use App\Repository\PushDeviceRepository;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Notifies every phone of a user. Each notification goes through the async queue.
 */
final readonly class PushNotifier
{
    public function __construct(
        private PushDeviceRepository $deviceRepository,
        private MessageBusInterface $bus,
    ) {
    }

    /**
     * @param string               $url  where the app goes when the notification is opened (deaddrops://...)
     * @param array<string, string> $data
     */
    public function notify(User $user, string $title, string $body, string $url, array $data = []): void
    {
        foreach ($this->deviceRepository->findByUser($user) as $device) {
            $this->bus->dispatch(new SendPushNotification($device->getToken(), $title, mb_strimwidth($body, 0, 180, '…'), ['url' => $url] + $data));
        }
    }
}
