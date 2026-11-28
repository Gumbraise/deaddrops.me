<?php

namespace App\Repository;

use App\Entity\Friendship;
use App\Entity\User;
use App\Enum\FriendshipStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Friendship>
 */
class FriendshipRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Friendship::class);
    }

    /**
     * The request or friendship between two users, whoever asked.
     */
    public function findBetween(User $a, User $b): ?Friendship
    {
        return $this->createQueryBuilder('f')
            ->where('(f.requester = :a AND f.addressee = :b) OR (f.requester = :b AND f.addressee = :a)')
            ->setParameter('a', $a)
            ->setParameter('b', $b)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * @return list<Friendship>
     */
    public function findFriendshipsOf(User $user): array
    {
        return $this->createQueryBuilder('f')
            ->addSelect('r', 'a')
            ->join('f.requester', 'r')
            ->join('f.addressee', 'a')
            ->where('f.requester = :user OR f.addressee = :user')
            ->andWhere('f.status = :accepted')
            ->setParameter('user', $user)
            ->setParameter('accepted', FriendshipStatus::Accepted->value)
            ->orderBy('f.acceptedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Pending requests the user sent or received, newest first.
     *
     * @return list<Friendship>
     */
    public function findPendingOf(User $user): array
    {
        return $this->createQueryBuilder('f')
            ->addSelect('r', 'a')
            ->join('f.requester', 'r')
            ->join('f.addressee', 'a')
            ->where('f.requester = :user OR f.addressee = :user')
            ->andWhere('f.status = :pending')
            ->setParameter('user', $user)
            ->setParameter('pending', FriendshipStatus::Pending->value)
            ->orderBy('f.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<int> ids of the user's friends
     */
    public function findFriendIds(User $user): array
    {
        $rows = $this->createQueryBuilder('f')
            ->select('IDENTITY(f.requester) AS requester', 'IDENTITY(f.addressee) AS addressee')
            ->where('f.requester = :user OR f.addressee = :user')
            ->andWhere('f.status = :accepted')
            ->setParameter('user', $user)
            ->setParameter('accepted', FriendshipStatus::Accepted->value)
            ->getQuery()
            ->getScalarResult();

        return array_map(static fn (array $row): int => (int) $row['requester'] === $user->getId() ? (int) $row['addressee'] : (int) $row['requester'], $rows);
    }
}
