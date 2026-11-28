<?php

namespace App\Repository;

use App\Entity\Deaddrop;
use App\Enum\DeaddropSource;
use App\Enum\DeaddropStatus;
use App\Geo\BoundingBox;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Deaddrop>
 */
class DeaddropRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Deaddrop::class);
    }

    /**
     * Lightweight rows for the map: no entity hydration, only the columns a marker needs.
     * The (latitude, longitude) index makes the range scan cheap.
     *
     * @return list<array{id: int, latitude: float, longitude: float, status: DeaddropStatus}>
     */
    public function findMarkersInBounds(BoundingBox $box, int $limit): array
    {
        $qb = $this->createQueryBuilder('d')
            ->select('d.id', 'd.latitude', 'd.longitude', 'd.status')
            ->where('d.latitude BETWEEN :south AND :north')
            ->setParameter('south', $box->south)
            ->setParameter('north', $box->north)
            ->orderBy('d.id', 'DESC')
            ->setMaxResults($limit);

        if ($box->crossesAntimeridian()) {
            $qb->andWhere('d.longitude >= :west OR d.longitude <= :east');
        } else {
            $qb->andWhere('d.longitude BETWEEN :west AND :east');
        }
        $qb->setParameter('west', $box->west)->setParameter('east', $box->east);

        /** @var list<array{id: int, latitude: float, longitude: float, status: DeaddropStatus}> */
        return $qb->getQuery()->getArrayResult();
    }

    /**
     * Loads a drop with its author and images in a single query.
     */
    public function findOneForDisplay(int $id): ?Deaddrop
    {
        return $this->createQueryBuilder('d')
            ->addSelect('a', 'i')
            ->leftJoin('d.author', 'a')
            ->leftJoin('d.images', 'i')
            ->where('d.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findOneByExternalId(DeaddropSource $source, int $externalId): ?Deaddrop
    {
        return $this->createQueryBuilder('d')
            ->addSelect('i')
            ->leftJoin('d.images', 'i')
            ->where('d.source = :source')
            ->andWhere('d.externalId = :externalId')
            ->setParameter('source', $source)
            ->setParameter('externalId', $externalId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findMaxExternalId(DeaddropSource $source): ?int
    {
        $max = $this->createQueryBuilder('d')
            ->select('MAX(d.externalId)')
            ->where('d.source = :source')
            ->setParameter('source', $source)
            ->getQuery()
            ->getSingleScalarResult();

        return null === $max ? null : (int) $max;
    }
}
