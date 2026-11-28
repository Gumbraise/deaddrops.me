<?php

namespace App\Repository;

use App\Entity\Deaddrop;
use App\Entity\DeaddropReport;
use App\Entity\User;
use App\Enum\DeaddropState;
use App\Enum\LogType;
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
            ->orderBy('r.visitedOn', 'DESC')
            ->addOrderBy('r.createdAt', 'DESC')
            ->addOrderBy('r.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Counts the entries of a drop, of one type only when given.
     */
    public function countFor(Deaddrop $deaddrop, ?LogType $type = null): int
    {
        $qb = $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->where('r.deaddrop = :deaddrop')
            ->setParameter('deaddrop', $deaddrop);

        if (null !== $type) {
            $qb->andWhere('r.type = :type')->setParameter('type', $type);
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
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

    /**
     * Number of different drops a user logged, with one type of entry when given.
     */
    public function countDeaddropsLoggedBy(User $user, ?LogType $type = null): int
    {
        $qb = $this->createQueryBuilder('r')
            ->select('COUNT(DISTINCT IDENTITY(r.deaddrop))')
            ->where('r.author = :user')
            ->setParameter('user', $user);
        if (null !== $type) {
            $qb->andWhere('r.type = :type')->setParameter('type', $type);
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * The latest entry of a user on each drop they logged, latest visits first.
     *
     * @return list<DeaddropReport>
     */
    public function findLatestPerDeaddropBy(User $user, int $limit = 100): array
    {
        $entries = $this->createQueryBuilder('r')
            ->addSelect('d')
            ->join('r.deaddrop', 'd')
            ->where('r.author = :user')
            ->andWhere('r.type != :added')
            ->setParameter('user', $user)
            ->setParameter('added', LogType::Added)
            ->orderBy('r.visitedOn', 'DESC')
            ->addOrderBy('r.createdAt', 'DESC')
            ->setMaxResults($limit * 5)
            ->getQuery()
            ->getResult();

        $latest = [];
        foreach ($entries as $entry) {
            $latest[$entry->getDeaddrop()->getId()] ??= $entry;
        }

        return \array_slice(array_values($latest), 0, $limit);
    }

    /**
     * The latest entries written by some users, for the activity feed.
     *
     * @param list<int> $authorIds
     *
     * @return list<DeaddropReport>
     */
    public function findLatestByAuthors(array $authorIds, int $limit = 50): array
    {
        if ([] === $authorIds) {
            return [];
        }

        return $this->createQueryBuilder('r')
            ->addSelect('d', 'a')
            ->join('r.deaddrop', 'd')
            ->join('r.author', 'a')
            ->where('a.id IN (:authors)')
            ->andWhere('d.state = :published')
            ->setParameter('authors', $authorIds)
            ->setParameter('published', DeaddropState::Published->value)
            ->orderBy('r.createdAt', 'DESC')
            ->addOrderBy('r.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
