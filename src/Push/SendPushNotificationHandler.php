<?php

namespace App\Push;

use App\Repository\PushDeviceRepository;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class SendPushNotificationHandler
{
    public function __construct(
        private FcmClient $fcm,
        private PushDeviceRepository $deviceRepository,
    ) {
    }

    public function __invoke(SendPushNotification $notification): void
    {
        try {
            $this->fcm->send($notification->token, $notification->title, $notification->body, $notification->data);
        } catch (UnregisteredTokenException) {
            // The app was removed or the token changed: forget the phone
            $this->deviceRepository->deleteToken($notification->token);
        }
    }
}
