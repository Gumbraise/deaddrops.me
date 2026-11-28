<?php

namespace App\Push;

use App\Repository\PushDeviceRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Notifier\Bridge\Firebase\FirebaseOptions;
use Symfony\Component\Notifier\Bridge\Firebase\TargetType;
use Symfony\Component\Notifier\Exception\TransportException;
use Symfony\Component\Notifier\Message\ChatMessage;
use Symfony\Component\Notifier\Transport\TransportInterface;

/**
 * Sends one notification to one phone with the Firebase Notifier transport (FCM HTTP v1, FIREBASE_DSN).
 *
 * The transport is called directly rather than through the Chatter, so that a phone FCM no longer knows is forgotten.
 */
#[AsMessageHandler]
final readonly class SendPushNotificationHandler
{
    public function __construct(
        #[Autowire(service: 'chatter.transports')]
        private TransportInterface $transports,
        private PushDeviceRepository $deviceRepository,
    ) {
    }

    public function __invoke(SendPushNotification $notification): void
    {
        $options = new FirebaseOptions($notification->token, [
            'android' => ['priority' => 'high', 'notification' => ['sound' => 'default']],
            'apns' => ['payload' => ['aps' => ['sound' => 'default']]],
        ], $notification->data, TargetType::Token);

        $message = new ChatMessage($notification->body, $options->title($notification->title));
        $message->transport('firebase');

        try {
            $this->transports->send($message);
        } catch (TransportException $e) {
            if (!self::isUnregistered($e)) {
                throw $e;
            }

            // The app was removed or the token changed: forget the phone
            $this->deviceRepository->deleteToken($notification->token);
        }
    }

    private static function isUnregistered(TransportException $e): bool
    {
        $response = $e->getResponse();
        $error = $response->toArray(false)['error'] ?? [];
        $codes = array_column($error['details'] ?? [], 'errorCode');

        return 404 === $response->getStatusCode()
            || \in_array('UNREGISTERED', $codes, true)
            || ('INVALID_ARGUMENT' === ($error['status'] ?? null) && str_contains($error['message'] ?? '', 'registration token'));
    }
}
