<?php

namespace App\Repository;

use App\Entity\Deaddrop;
use App\Entity\DeaddropReport;
use App\Enum\DeaddropSource;
use App\Entity\User;
use App\Enum\DeaddropState;
use App\Enum\DeaddropStatus;
use App\Enum\DropType;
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
     * @param list<DeaddropStatus>|null $statuses only the drops with one of these statuses, all of them when null
     *
     * @return list<array{id: int, latitude: float, longitude: float, status: DeaddropStatus}>
     */
    public function findMarkersInBounds(BoundingBox $box, int $limit, ?array $statuses = null): array
    {
        $qb = $this->createQueryBuilder('d')
            ->select('d.id', 'd.latitude', 'd.longitude', 'd.status')
            ->where('d.latitude BETWEEN :south AND :north')
            ->andWhere('d.state = :published')
            ->setParameter('published', DeaddropState::Published->value)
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
        if (null !== $statuses) {
            $qb->andWhere('d.status IN (:statuses)')->setParameter('statuses', $statuses);
        }

        /** @var list<array{id: int, latitude: float, longitude: float, status: DeaddropStatus}> */
        return $qb->getQuery()->getArrayResult();
    }

    /**
     * Drops grouped by the cells of a grid of $cellSize degrees, over the whole world: one row per non-empty cell,
     * with the number of drops, how many work, their mean position and (useful for single-drop cells) an id and status.
     *
     * @param list<DeaddropStatus>|null $statuses only the drops with one of these statuses, all of them when null
     *
     * @return list<array{cellLat: int|string, cellLng: int|string, total: int|string, working: int|string, latitude: float|string, longitude: float|string, firstId: int|string, firstStatus: string}>
     */
    public function findClusters(float $cellSize, ?array $statuses = null): array
    {
        $qb = $this->createQueryBuilder('d')
            ->select(
                'FLOOR(d.latitude / :cell) AS cellLat',
                'FLOOR(d.longitude / :cell) AS cellLng',
                'COUNT(d.id) AS total',
                'SUM(CASE WHEN d.status = :working THEN 1 ELSE 0 END) AS working',
                'AVG(d.latitude) AS latitude',
                'AVG(d.longitude) AS longitude',
                'MIN(d.id) AS firstId',
                'MIN(d.status) AS firstStatus',
            )
            ->where('d.state = :published')
            ->setParameter('published', DeaddropState::Published->value)
            ->setParameter('cell', $cellSize)
            ->setParameter('working', DeaddropStatus::Working->value)
            ->groupBy('cellLat')
            ->addGroupBy('cellLng');
        if (null !== $statuses) {
            $qb->andWhere('d.status IN (:statuses)')->setParameter('statuses', $statuses);
        }

        /** @var list<array{cellLat: int|string, cellLng: int|string, total: int|string, working: int|string, latitude: float|string, longitude: float|string, firstId: int|string, firstStatus: string}> */
        return $qb->getQuery()->getScalarResult();
    }

    /**
     * @return list<array{id: int, updatedAt: \DateTimeImmutable}>
     */
    public function findSitemapEntries(): array
    {
        /** @var list<array{id: int, updatedAt: \DateTimeImmutable}> */
        return $this->createQueryBuilder('d')
            ->select('d.id', 'd.updatedAt')
            ->where('d.state = :published')
            ->setParameter('published', DeaddropState::Published->value)
            ->orderBy('d.id', 'ASC')
            ->getQuery()
            ->getArrayResult();
    }

    /**
     * Number of drops (and working ones) per country, most drops first.
     *
     * @return list<array{countryCode: string, total: int, working: int, latitude: float, longitude: float, lastUpdate: string}>
     */
    public function countByCountry(): array
    {
        $rows = $this->createQueryBuilder('d')
            ->select(
                'd.countryCode',
                'COUNT(d.id) AS total',
                'SUM(CASE WHEN d.status = :working THEN 1 ELSE 0 END) AS working',
                'AVG(d.latitude) AS latitude',
                'AVG(d.longitude) AS longitude',
                'MAX(d.updatedAt) AS lastUpdate',
            )
            ->where('d.countryCode IS NOT NULL')
            ->andWhere('d.state = :published')
            ->setParameter('published', DeaddropState::Published->value)
            ->setParameter('working', DeaddropStatus::Working->value)
            ->groupBy('d.countryCode')
            ->orderBy('total', 'DESC')
            ->addOrderBy('d.countryCode', 'ASC')
            ->getQuery()
            ->getScalarResult();

        return array_map(static fn (array $row): array => [
            'countryCode' => (string) $row['countryCode'],
            'total' => (int) $row['total'],
            'working' => (int) $row['working'],
            'latitude' => (float) $row['latitude'],
            'longitude' => (float) $row['longitude'],
            'lastUpdate' => (string) $row['lastUpdate'],
        ], $rows);
    }

    /**
     * Public fields of the drops of a country, working ones first.
     *
     * @return list<array{id: int, name: string, type: DropType, sizeMb: ?int, status: DeaddropStatus, createdAt: \DateTimeImmutable}>
     */
    public function findPublicByCountry(string $countryCode, int $limit = 1000): array
    {
        /** @var list<array{id: int, name: string, type: DropType, sizeMb: ?int, status: DeaddropStatus, createdAt: \DateTimeImmutable}> */
        return $this->createQueryBuilder('d')
            ->select('d.id', 'd.name', 'd.type', 'd.sizeMb', 'd.status', 'd.createdAt')
            ->where('d.countryCode = :country')
            ->andWhere('d.state = :published')
            ->setParameter('published', DeaddropState::Published->value)
            ->setParameter('country', strtoupper($countryCode))
            ->addOrderBy('CASE WHEN d.status = :working THEN 0 WHEN d.status = :unconfirmed THEN 1 ELSE 2 END', 'ASC')
            ->addOrderBy('d.createdAt', 'DESC')
            ->setParameter('working', DeaddropStatus::Working->value)
            ->setParameter('unconfirmed', DeaddropStatus::Unconfirmed->value)
            ->setMaxResults($limit)
            ->getQuery()
            ->getArrayResult();
    }

    /**
     * @return array{total: int, working: int, countries: int}
     */
    public function statistics(): array
    {
        $row = $this->createQueryBuilder('d')
            ->select(
                'COUNT(d.id) AS total',
                'SUM(CASE WHEN d.status = :working THEN 1 ELSE 0 END) AS working',
                'COUNT(DISTINCT d.countryCode) AS countries',
            )
            ->where('d.state = :published')
            ->setParameter('published', DeaddropState::Published->value)
            ->setParameter('working', DeaddropStatus::Working->value)
            ->getQuery()
            ->getSingleResult();

        return ['total' => (int) $row['total'], 'working' => (int) $row['working'], 'countries' => (int) $row['countries']];
    }

    /**
     * Positions only, to draw the dots of the Open Graph images.
     *
     * @return list<array{latitude: float, longitude: float, status: DeaddropStatus}>
     */
    public function findCoordinates(?string $countryCode = null): array
    {
        $qb = $this->createQueryBuilder('d')
            ->select('d.latitude', 'd.longitude', 'd.status')
            ->where('d.state = :published')
            ->setParameter('published', DeaddropState::Published->value);
        if (null !== $countryCode) {
            $qb->andWhere('d.countryCode = :country')->setParameter('country', strtoupper($countryCode));
        }

        /** @var list<array{latitude: float, longitude: float, status: DeaddropStatus}> */
        return $qb->getQuery()->getArrayResult();
    }

    /**
     * Loads a drop with its author and images in a single query, if the viewer may see it:
     * published, or owned by the viewer.
     */
    public function findOneForDisplay(int $id, ?User $viewer = null): ?Deaddrop
    {
        $deaddrop = $this->createQueryBuilder('d')
            ->addSelect('a', 'i')
            ->leftJoin('d.author', 'a')
            ->leftJoin('d.images', 'i')
            ->where('d.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();

        return $deaddrop?->isVisibleTo($viewer) ? $deaddrop : null;
    }

    public function findOneVisibleTo(int $id, ?User $viewer): ?Deaddrop
    {
        $deaddrop = $this->find($id);

        return $deaddrop?->isVisibleTo($viewer) ? $deaddrop : null;
    }

    /**
     * A drop picked at random among the published ones that are worth a walk: not dead, and free (a paid drop shows
     * only a hint of its position before it is unlocked).
     */
    public function findRandom(): ?Deaddrop
    {
        $count = (int) $this->createQueryBuilder('d')
            ->select('COUNT(d.id)')
            ->where('d.state = :published')
            ->andWhere('d.status != :dead')
            ->andWhere('d.tokenPrice IS NULL')
            ->setParameter('published', DeaddropState::Published->value)
            ->setParameter('dead', DeaddropStatus::Dead->value)
            ->getQuery()
            ->getSingleScalarResult();
        if (0 === $count) {
            return null;
        }

        return $this->createQueryBuilder('d')
            ->where('d.state = :published')
            ->andWhere('d.status != :dead')
            ->andWhere('d.tokenPrice IS NULL')
            ->setParameter('published', DeaddropState::Published->value)
            ->setParameter('dead', DeaddropStatus::Dead->value)
            ->orderBy('d.id', 'ASC')
            ->setFirstResult(random_int(0, $count - 1))
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * The drops a user added, in one state, newest first.
     *
     * @return list<Deaddrop>
     */
    public function findByAuthor(User $author, DeaddropState $state, int $limit = 100): array
    {
        return $this->createQueryBuilder('d')
            ->addSelect('i')
            ->leftJoin('d.images', 'i')
            ->where('d.author = :author')
            ->andWhere('d.state = :state')
            ->setParameter('author', $author)
            ->setParameter('state', $state->value)
            ->orderBy('d.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return array<value-of<DeaddropState>, int>
     */
    public function countByAuthorAndState(User $author): array
    {
        $counts = array_fill_keys(array_map(static fn (DeaddropState $state): string => $state->value, DeaddropState::cases()), 0);
        $rows = $this->createQueryBuilder('d')
            ->select('d.state AS state', 'COUNT(d.id) AS total')
            ->where('d.author = :author')
            ->setParameter('author', $author)
            ->groupBy('d.state')
            ->getQuery()
            ->getScalarResult();
        foreach ($rows as $row) {
            $counts[(string) $row['state']] = (int) $row['total'];
        }

        return $counts;
    }

    /**
     * Published drops whose name contains the query, closest names first.
     *
     * @return list<Deaddrop>
     */
    public function searchByName(string $query, int $limit = 20): array
    {
        $query = mb_strtolower(trim($query));

        return $this->createQueryBuilder('d')
            ->where('LOWER(d.name) LIKE :contains')
            ->andWhere('d.state = :published')
            ->setParameter('contains', '%'.addcslashes($query, '%_\\').'%')
            ->setParameter('starts', addcslashes($query, '%_\\').'%')
            ->setParameter('published', DeaddropState::Published->value)
            ->orderBy('CASE WHEN LOWER(d.name) LIKE :starts THEN 0 ELSE 1 END', 'ASC')
            ->addOrderBy('d.name', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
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

    /**
     * Among the given drops, the paid ones with their creator.
     *
     * @param list<int> $ids
     *
     * @return array<int, int|null> creator ID keyed by drop ID
     */
    public function findPaidAuthorsAmong(array $ids): array
    {
        if ([] === $ids) {
            return [];
        }

        $rows = $this->createQueryBuilder('d')
            ->select('d.id', 'IDENTITY(d.author) AS authorId')
            ->where('d.id IN (:ids)')
            ->andWhere('d.tokenPrice IS NOT NULL')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getArrayResult();

        $authors = [];
        foreach ($rows as $row) {
            $authors[(int) $row['id']] = null === $row['authorId'] ? null : (int) $row['authorId'];
        }

        return $authors;
    }

    /**
     * The drop a stored picture belongs to: one of its own pictures, or the photo of a logbook entry.
     */
    public function findOneByPicture(string $filename): ?Deaddrop
    {
        return $this->createQueryBuilder('d')
            ->leftJoin('d.images', 'i', 'WITH', 'i.filename = :filename')
            ->where('i.id IS NOT NULL')
            ->orWhere('d.id IN ('.$this->getEntityManager()->createQueryBuilder()
                ->select('IDENTITY(r.deaddrop)')
                ->from(DeaddropReport::class, 'r')
                ->where('r.photo = :filename')
                ->getDQL().')')
            ->setParameter('filename', $filename)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * The drops among these ids that the viewer may see, in the order of the ids.
     *
     * @param list<int> $ids
     *
     * @return list<Deaddrop>
     */
    public function findVisibleAmong(array $ids, ?User $viewer): array
    {
        if ([] === $ids) {
            return [];
        }

        $byId = [];
        foreach ($this->createQueryBuilder('d')->where('d.id IN (:ids)')->setParameter('ids', $ids)->getQuery()->getResult() as $deaddrop) {
            if ($deaddrop->isVisibleTo($viewer)) {
                $byId[$deaddrop->getId()] = $deaddrop;
            }
        }

        return array_values(array_filter(array_map(static fn (int $id): ?Deaddrop => $byId[$id] ?? null, array_values(array_unique($ids)))));
    }
}
