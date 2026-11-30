<?php

namespace App\Repository;

use App\Entity\User;
use App\Entity\UserBlock;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<UserBlock>
 */
class UserBlockRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserBlock::class);
    }

    public function findOne(User $blocker, User $blocked): ?UserBlock
    {
        return $this->findOneBy(['blocker' => $blocker, 'blocked' => $blocked]);
    }

    /**
     * Whether one of the two blocked the other.
     */
    public function existsBetween(User $a, User $b): bool
    {
        return (bool) $this->createQueryBuilder('b')
            ->select('COUNT(b.id)')
            ->where('(b.blocker = :a AND b.blocked = :b) OR (b.blocker = :b AND b.blocked = :a)')
            ->setParameter('a', $a)
            ->setParameter('b', $b)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return list<UserBlock>
     */
    public function findByBlocker(User $blocker): array
    {
        return $this->createQueryBuilder('b')
            ->addSelect('u')
            ->join('b.blocked', 'u')
            ->where('b.blocker = :blocker')
            ->setParameter('blocker', $blocker)
            ->orderBy('b.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
