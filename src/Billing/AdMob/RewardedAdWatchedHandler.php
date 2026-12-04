<?php

namespace App\Billing\AdMob;

use App\Repository\UserRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * Gives the tokens of a rewarded ad. The app names the account with its billing ID (the "user_id" of the callback);
 * the number of tokens is ours, whatever the callback says.
 */
#[AsMessageHandler]
final readonly class RewardedAdWatchedHandler
{
    public function __construct(
        private AdRewards $rewards,
        private UserRepository $userRepository,
        private LoggerInterface $logger,
    ) {
    }

    public function __invoke(RewardedAdWatched $ad): void
    {
        // The "verify URL" button of AdMob sends made-up values
        if ('' === $ad->transactionId || '' === $ad->billingId || !$this->rewards->isOurAdUnit($ad->adUnit)) {
            $this->logger->info('AdMob reward ignored.', ['ad_unit' => $ad->adUnit]);

            return;
        }
        $user = $this->userRepository->findOneBy(['billingId' => $ad->billingId]);
        if (null === $user) {
            $this->logger->warning('AdMob reward for an unknown account.');

            return;
        }

        $this->rewards->grant($user, 'admob:'.$ad->transactionId);
    }
}
