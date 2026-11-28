<?php

namespace App\Repository;

use App\Entity\Deaddrop;
use App\Entity\DeaddropUnlock;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DeaddropUnlock>
 */
class DeaddropUnlockRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DeaddropUnlock::class);
    }

    public function isUnlocked(User $user, Deaddrop $deaddrop): bool
    {
        return null !== $this->findOneBy(['user' => $user, 'deaddrop' => $deaddrop]);
    }

    /**
     * Among the given drops, the ones the user unlocked.
     *
     * @param list<int> $deaddropIds
     *
     * @return array<int, true> keyed by drop ID
     */
    public function unlockedAmong(User $user, array $deaddropIds): array
    {
        if ([] === $deaddropIds) {
            return [];
        }

        $rows = $this->createQueryBuilder('u')
            ->select('IDENTITY(u.deaddrop) AS id')
            ->where('u.user = :user')
            ->andWhere('u.deaddrop IN (:ids)')
            ->setParameter('user', $user)
            ->setParameter('ids', $deaddropIds)
            ->getQuery()
            ->getSingleColumnResult();

        return array_fill_keys(array_map('intval', $rows), true);
    }
}
