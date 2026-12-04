<?php

namespace App\Billing\AdMob;

use App\Billing\Catalog;
use App\Billing\SubscriptionManager;
use App\Billing\TokenTransactionType;
use App\Billing\TokenWallet;
use App\Entity\User;
use App\Event\TokensCredited;
use App\Repository\TokenTransactionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * The tokens of the rewarded ads: a few per day and per month, none for subscribers (they see no ad).
 */
final readonly class AdRewards
{
    /** @var list<string> the numbers of the ad units, as AdMob sends them */
    private array $adUnits;

    public function __construct(
        private EntityManagerInterface $entityManager,
        private TokenWallet $wallet,
        private TokenTransactionRepository $transactionRepository,
        private SubscriptionManager $subscriptionManager,
        private EventDispatcherInterface $eventDispatcher,
        #[Autowire('%env(ADMOB_REWARDED_AD_UNITS)%')]
        string $adUnits,
    ) {
        $this->adUnits = array_values(array_filter(array_map(
            static fn (string $unit): string => trim(basename(trim($unit))),
            explode(',', $adUnits),
        )));
    }

    public function isEnabled(): bool
    {
        return [] !== $this->adUnits;
    }

    /**
     * Signatures of AdMob are the same for every publisher: only the rewards of our own ad units count.
     */
    public function isOurAdUnit(string $adUnit): bool
    {
        return \in_array($adUnit, $this->adUnits, true);
    }

    /**
     * How many more ads the user can be rewarded for today.
     */
    public function remaining(User $user): int
    {
        if ($this->subscriptionManager->isSubscribed($user)) {
            return 0;
        }
        $today = new \DateTimeImmutable('today');
        $month = new \DateTimeImmutable('first day of this month midnight');

        return max(0, min(
            Catalog::AD_REWARDS_PER_DAY - $this->transactionRepository->countOfTypeSince($user, TokenTransactionType::AdReward, $today),
            Catalog::AD_REWARDS_PER_MONTH - $this->transactionRepository->countOfTypeSince($user, TokenTransactionType::AdReward, $month),
        ));
    }

    /**
     * Gives the tokens of one watched ad, once per reference and within the limits, checked under the lock of the user.
     */
    public function grant(User $user, string $reference): bool
    {
        $granted = $this->entityManager->wrapInTransaction(function () use ($user, $reference): bool {
            $this->wallet->lock($user);
            if (null !== $this->transactionRepository->findOneByReference($reference) || 0 === $this->remaining($user)) {
                return false;
            }
            $this->wallet->record($user, Catalog::AD_REWARD_TOKENS, TokenTransactionType::AdReward, $reference, null, Catalog::AD_REWARD_TOKENS);

            return true;
        });
        if ($granted) {
            $this->eventDispatcher->dispatch(new TokensCredited($user, Catalog::AD_REWARD_TOKENS, TokenTransactionType::AdReward));
        }

        return $granted;
    }
}
