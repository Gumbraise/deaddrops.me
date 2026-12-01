<?php

namespace App\Command;

use App\Billing\BillingProvider;
use App\Billing\SubscriptionManager;
use App\Billing\SubscriptionStatus;
use App\Repository\SubscriptionRepository;
use App\Repository\UserRepository;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Ends Premium offered with app:premium:grant. Paid subscriptions are managed at their store, not here.
 */
#[AsCommand(name: 'app:premium:revoke', description: 'Ends the Premium offered to a member')]
final readonly class RevokePremiumCommand
{
    public function __construct(
        private UserRepository $userRepository,
        private SubscriptionRepository $subscriptionRepository,
        private SubscriptionManager $subscriptionManager,
    ) {
    }

    public function __invoke(SymfonyStyle $io, #[Argument('Username of the member')] string $username): int
    {
        $user = $this->userRepository->findOneByUsername($username);
        $subscription = null === $user ? null : $this->subscriptionRepository->findOneByExternalId(BillingProvider::Manual, 'manual:'.$user->getBillingId());
        if (null === $user || null === $subscription || !$subscription->isActive()) {
            $io->error(\sprintf('@%s has no offered Premium.', $username));

            return Command::INVALID;
        }

        $this->subscriptionManager->sync(BillingProvider::Manual, $subscription->getExternalId(), $user, $subscription->getProductId(), SubscriptionStatus::Expired, new \DateTimeImmutable(), false);
        $io->success(\sprintf('@%s no longer has the offered Premium.', $user->getUsername()));

        return Command::SUCCESS;
    }
}
