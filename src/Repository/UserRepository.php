<?php

namespace App\Repository;

use App\Auth\Social\SocialProvider;
use App\Billing\SubscriptionStatus;
use App\Entity\PushDevice;
use App\Entity\Subscription;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(\sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->flush();
    }

    public function findOneByEmail(string $email): ?User
    {
        return $this->createQueryBuilder('u')
            ->where('u.email = :email')
            ->setParameter('email', mb_strtolower(trim($email)))
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findOneBySocialId(SocialProvider $provider, string $id): ?User
    {
        return $this->createQueryBuilder('u')
            ->where(\sprintf('u.%sId = :id', $provider->value))
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findOneByUsername(string $username): ?User
    {
        return $this->createQueryBuilder('u')
            ->where('LOWER(u.username) = :username')
            ->setParameter('username', mb_strtolower(trim($username)))
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function isUsernameTaken(string $username): bool
    {
        return null !== $this->findOneByUsername($username);
    }

    /**
     * The members who accepted news and offers and have a phone to notify: everyone, only the subscribers
     * ("premium") or only the others ("free").
     *
     * @return list<User>
     */
    public function findBroadcastRecipients(string $audience): array
    {
        $qb = $this->createQueryBuilder('u')
            ->where('u.marketingOptIn = true')
            ->andWhere(\sprintf('EXISTS (SELECT d.id FROM %s d WHERE d.user = u)', PushDevice::class));
        if ('all' !== $audience) {
            $active = \sprintf('EXISTS (SELECT s.id FROM %s s WHERE s.user = u AND s.status IN (:statuses) AND s.expiresAt > :now)', Subscription::class);
            // Administrators have Premium too
            $premium = \sprintf('(u.roles LIKE :admin OR %s)', $active);
            $qb->andWhere('premium' === $audience ? $premium : 'NOT '.$premium)
                ->setParameter('admin', '%"ROLE_ADMIN"%')
                ->setParameter('statuses', [SubscriptionStatus::Active, SubscriptionStatus::Grace])
                ->setParameter('now', new \DateTimeImmutable());
        }

        return $qb->getQuery()->getResult();
    }
}
