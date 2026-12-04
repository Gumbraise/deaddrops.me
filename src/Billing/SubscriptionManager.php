<?php

namespace App\Billing;

use App\Entity\Subscription;
use App\Entity\User;
use App\Repository\SubscriptionRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Keeps the subscriptions in line with what the stores and Stripe say, and gives the monthly tokens.
 */
final readonly class SubscriptionManager
{
    public function __construct(
        private SubscriptionRepository $subscriptionRepository,
        private EntityManagerInterface $entityManager,
        private TokenWallet $wallet,
        private Catalog $catalog,
    ) {
    }

    public function sync(BillingProvider $provider, string $externalId, User $user, string $productId, SubscriptionStatus $status, \DateTimeImmutable $expiresAt, bool $autoRenew): Subscription
    {
        $subscription = $this->subscriptionRepository->findOneByExternalId($provider, $externalId);
        if (null === $subscription) {
            $subscription = new Subscription($user, $provider, $externalId, $productId, $status, $expiresAt, $autoRenew);
            $this->entityManager->persist($subscription);
        } else {
            $subscription->update($user, $productId, $status, $expiresAt, $autoRenew);
        }
        $this->entityManager->flush();

        return $subscription;
    }

    /**
     * The tokens of a paid period, once: the period reference is the ID of its payment at the store.
     *
     * @return bool whether tokens were given
     */
    public function grantAllowance(Subscription $subscription, string $periodReference): bool
    {
        $tokens = $this->catalog->monthlyAllowance($subscription->getProductId());
        if ($tokens <= 0 || !$subscription->isActive()) {
            return false;
        }

        return $this->wallet->credit(
            $subscription->getUser(),
            $tokens,
            TokenTransactionType::Allowance,
            \sprintf('allowance:%s:%s', $subscription->getProvider()->value, $periodReference),
        );
    }

    /**
     * Whether the user has Premium: with a subscription, or as an administrator.
     */
    public function isSubscribed(User $user): bool
    {
        return $user->isAdmin() || null !== $this->subscriptionRepository->findActiveFor($user);
    }
}
