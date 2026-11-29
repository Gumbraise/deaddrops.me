<?php

namespace App\Repository;

use App\Entity\Deaddrop;
use App\Entity\DeaddropList;
use App\Entity\DeaddropListItem;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DeaddropList>
 */
class DeaddropListRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DeaddropList::class);
    }

    /**
     * @return list<DeaddropList> most recently changed first
     */
    public function findByOwner(User $owner): array
    {
        return $this->createQueryBuilder('l')
            ->where('l.owner = :owner')
            ->setParameter('owner', $owner)
            ->orderBy('l.updatedAt', 'DESC')
            ->addOrderBy('l.id', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findOneOwnedBy(int $id, User $owner): ?DeaddropList
    {
        return $this->createQueryBuilder('l')
            ->where('l.id = :id')
            ->andWhere('l.owner = :owner')
            ->setParameter('id', $id)
            ->setParameter('owner', $owner)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function countByOwner(User $owner): int
    {
        return (int) $this->createQueryBuilder('l')
            ->select('COUNT(l.id)')
            ->where('l.owner = :owner')
            ->setParameter('owner', $owner)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @param list<int> $listIds
     *
     * @return array<int, int> number of drops by list id
     */
    public function countItems(array $listIds): array
    {
        if ([] === $listIds) {
            return [];
        }

        $rows = $this->getEntityManager()->createQueryBuilder()
            ->select('IDENTITY(i.list) AS list', 'COUNT(i.id) AS total')
            ->from(DeaddropListItem::class, 'i')
            ->where('i.list IN (:lists)')
            ->setParameter('lists', $listIds)
            ->groupBy('i.list')
            ->getQuery()
            ->getArrayResult();

        return array_column(array_map(static fn (array $row): array => ['list' => (int) $row['list'], 'total' => (int) $row['total']], $rows), 'total', 'list');
    }

    /**
     * The published drops of a list, most recently added first.
     *
     * @return list<Deaddrop>
     */
    public function findDeaddrops(DeaddropList $list): array
    {
        $items = $this->getEntityManager()->createQueryBuilder()
            ->select('i', 'd')
            ->from(DeaddropListItem::class, 'i')
            ->join('i.deaddrop', 'd')
            ->where('i.list = :list')
            ->setParameter('list', $list)
            ->orderBy('i.addedAt', 'DESC')
            ->addOrderBy('i.id', 'DESC')
            ->getQuery()
            ->getResult();

        return array_map(static fn (DeaddropListItem $item): Deaddrop => $item->getDeaddrop(), $items);
    }
}
