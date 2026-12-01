<?php

namespace App\Command;

use App\Billing\BillingProvider;
use App\Billing\SubscriptionManager;
use App\Billing\SubscriptionStatus;
use App\Repository\UserRepository;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Offers Premium to a member (testers, partners, support), without payment. Running it again moves the end date.
 */
#[AsCommand(name: 'app:premium:grant', description: 'Offers Premium to a member until a date')]
final readonly class GrantPremiumCommand
{
    public const string PRODUCT = 'premium_monthly';

    public function __construct(
        private UserRepository $userRepository,
        private SubscriptionManager $subscriptionManager,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument('Username of the member')] string $username,
        #[Option('End of the offer: a date (2027-06-30) or a duration (+3 months)')] string $until = '+1 year',
        #[Option('Do not give the 100 tokens of a month of Premium')] bool $withoutTokens = false,
    ): int {
        $user = $this->userRepository->findOneByUsername($username);
        if (null === $user) {
            $io->error(\sprintf('Nobody uses the username "%s".', $username));

            return Command::INVALID;
        }
        try {
            $expiresAt = new \DateTimeImmutable($until);
        } catch (\Exception) {
            $io->error(\sprintf('"%s" is not a date or a duration.', $until));

            return Command::INVALID;
        }
        if ($expiresAt <= new \DateTimeImmutable()) {
            $io->error('The end of the offer must be in the future.');

            return Command::INVALID;
        }

        $subscription = $this->subscriptionManager->sync(BillingProvider::Manual, 'manual:'.$user->getBillingId(), $user, self::PRODUCT, SubscriptionStatus::Active, $expiresAt, false);
        // The tokens of a month, once per month the command is run in
        $tokens = !$withoutTokens && $this->subscriptionManager->grantAllowance($subscription, (new \DateTimeImmutable())->format('Y-m'));

        $io->success(\sprintf('@%s has Premium until %s%s.', $user->getUsername(), $expiresAt->format('F j, Y'), $tokens ? ', and 100 tokens' : ''));

        return Command::SUCCESS;
    }
}
