<?php

namespace App\Repository;

use App\Entity\Deaddrop;
use App\Entity\DeaddropReport;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DeaddropReport>
 */
class DeaddropReportRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DeaddropReport::class);
    }

    /**
     * @return list<DeaddropReport>
     */
    public function findLatestFor(Deaddrop $deaddrop, int $limit = 20): array
    {
        return $this->createQueryBuilder('r')
            ->addSelect('a')
            ->leftJoin('r.author', 'a')
            ->where('r.deaddrop = :deaddrop')
            ->setParameter('deaddrop', $deaddrop)
            ->orderBy('r.createdAt', 'DESC')
            ->addOrderBy('r.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function countFor(Deaddrop $deaddrop): int
    {
        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->where('r.deaddrop = :deaddrop')
            ->setParameter('deaddrop', $deaddrop)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function hasAnyFor(Deaddrop $deaddrop): bool
    {
        return null !== $this->createQueryBuilder('r')
            ->select('r.id')
            ->where('r.deaddrop = :deaddrop')
            ->setParameter('deaddrop', $deaddrop)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
