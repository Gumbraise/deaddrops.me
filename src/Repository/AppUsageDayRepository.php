<?php

namespace App\Repository;

use App\Entity\AppUsageDay;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AppUsageDay>
 */
class AppUsageDayRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AppUsageDay::class);
    }

    public function findOneFor(User $user, \DateTimeImmutable $day): ?AppUsageDay
    {
        return $this->createQueryBuilder('u')
            ->where('u.user = :user')
            ->andWhere('u.day = :day')
            ->setParameter('user', $user)
            ->setParameter('day', $day->setTime(0, 0), 'date_immutable')
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * @return list<AppUsageDay>
     */
    public function findSince(User $user, \DateTimeImmutable $from): array
    {
        return $this->createQueryBuilder('u')
            ->where('u.user = :user')
            ->andWhere('u.day >= :from')
            ->setParameter('user', $user)
            ->setParameter('from', $from->setTime(0, 0), 'date_immutable')
            ->orderBy('u.day', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function totalSeconds(User $user): int
    {
        return (int) $this->createQueryBuilder('u')
            ->select('COALESCE(SUM(u.seconds), 0)')
            ->where('u.user = :user')
            ->setParameter('user', $user)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
