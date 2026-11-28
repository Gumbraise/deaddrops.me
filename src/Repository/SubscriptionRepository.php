<?php

namespace App\Repository;

use App\Billing\BillingProvider;
use App\Billing\SubscriptionStatus;
use App\Entity\Subscription;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Subscription>
 */
class SubscriptionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Subscription::class);
    }

    public function findOneByExternalId(BillingProvider $provider, string $externalId): ?Subscription
    {
        return $this->findOneBy(['provider' => $provider, 'externalId' => $externalId]);
    }

    /**
     * The subscription that gives access, the one that lasts the longest if there are several.
     */
    public function findActiveFor(User $user): ?Subscription
    {
        return $this->createQueryBuilder('s')
            ->where('s.user = :user')
            ->andWhere('s.status IN (:statuses)')
            ->andWhere('s.expiresAt > :now')
            ->setParameter('user', $user)
            ->setParameter('statuses', [SubscriptionStatus::Active, SubscriptionStatus::Grace])
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('s.expiresAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * The latest Stripe subscription of the user, to manage it on the website.
     */
    public function findLatestStripeFor(User $user): ?Subscription
    {
        return $this->findOneBy(['user' => $user, 'provider' => BillingProvider::Stripe], ['expiresAt' => 'DESC']);
    }
}
