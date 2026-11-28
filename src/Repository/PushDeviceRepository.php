<?php

namespace App\Repository;

use App\Entity\PushDevice;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PushDevice>
 */
class PushDeviceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PushDevice::class);
    }

    /**
     * @return list<PushDevice>
     */
    public function findByUser(User $user): array
    {
        return $this->findBy(['user' => $user]);
    }

    public function deleteToken(string $token): void
    {
        $this->createQueryBuilder('d')
            ->delete()
            ->where('d.token = :token')
            ->setParameter('token', $token)
            ->getQuery()
            ->execute();
    }

    /**
     * Phones not seen for months: the app is gone or the token changed.
     */
    public function deleteStale(\DateTimeImmutable $before): int
    {
        return (int) $this->createQueryBuilder('d')
            ->delete()
            ->where('d.lastSeenAt < :before')
            ->setParameter('before', $before)
            ->getQuery()
            ->execute();
    }
}
