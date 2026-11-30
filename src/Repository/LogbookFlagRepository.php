<?php

namespace App\Repository;

use App\Entity\DeaddropReport;
use App\Entity\LogbookFlag;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<LogbookFlag>
 */
class LogbookFlagRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, LogbookFlag::class);
    }

    public function findOne(DeaddropReport $entry, User $reporter): ?LogbookFlag
    {
        return $this->findOneBy(['entry' => $entry, 'reporter' => $reporter]);
    }

    public function countFor(DeaddropReport $entry): int
    {
        return (int) $this->createQueryBuilder('f')
            ->select('COUNT(f.id)')
            ->where('f.entry = :entry')
            ->setParameter('entry', $entry)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * The moderators dismissed the reports: the entry starts from zero.
     */
    public function removeFor(DeaddropReport $entry): void
    {
        $this->createQueryBuilder('f')
            ->delete()
            ->where('f.entry = :entry')
            ->setParameter('entry', $entry)
            ->getQuery()
            ->execute();
    }
}
