<?php

namespace App\Billing\AdMob;

use App\Repository\UserRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\RemoteEvent\Attribute\AsRemoteEventConsumer;
use Symfony\Component\RemoteEvent\Consumer\ConsumerInterface;
use Symfony\Component\RemoteEvent\RemoteEvent;

/**
 * Gives the tokens of a rewarded ad. The app names the account with its billing ID (the "user_id" of the callback);
 * the number of tokens is ours, whatever the callback says.
 */
#[AsRemoteEventConsumer('admob')]
final readonly class AdMobConsumer implements ConsumerInterface
{
    public function __construct(
        private AdRewards $rewards,
        private UserRepository $userRepository,
        private LoggerInterface $logger,
    ) {
    }

    public function consume(RemoteEvent $event): void
    {
        $payload = $event->getPayload();
        $transactionId = (string) ($payload['transaction_id'] ?? '');
        $billingId = (string) ($payload['user_id'] ?? '');

        // The "verify URL" button of AdMob sends made-up values
        if ('' === $transactionId || '' === $billingId || !$this->rewards->isOurAdUnit((string) ($payload['ad_unit'] ?? ''))) {
            $this->logger->info('AdMob reward ignored.', ['ad_unit' => $payload['ad_unit'] ?? null]);

            return;
        }
        $user = $this->userRepository->findOneBy(['billingId' => $billingId]);
        if (null === $user) {
            $this->logger->warning('AdMob reward for an unknown account.');

            return;
        }

        $this->rewards->grant($user, 'admob:'.$transactionId);
    }
}
