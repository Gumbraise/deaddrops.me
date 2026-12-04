<?php

namespace App\Repository;

use App\Billing\TokenTransactionType;
use App\Entity\TokenTransaction;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TokenTransaction>
 */
class TokenTransactionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TokenTransaction::class);
    }

    public function findOneByReference(string $reference): ?TokenTransaction
    {
        return $this->findOneBy(['reference' => $reference]);
    }

    public function countOfTypeSince(User $user, TokenTransactionType $type, \DateTimeImmutable $since): int
    {
        return (int) $this->createQueryBuilder('t')
            ->select('COUNT(t.id)')
            ->where('t.user = :user')
            ->andWhere('t.type = :type')
            ->andWhere('t.createdAt >= :since')
            ->setParameter('user', $user)
            ->setParameter('type', $type)
            ->setParameter('since', $since)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return list<TokenTransaction>
     */
    public function findLatestFor(User $user, int $limit = 50): array
    {
        return $this->createQueryBuilder('t')
            ->where('t.user = :user')
            ->setParameter('user', $user)
            ->orderBy('t.createdAt', 'DESC')
            ->addOrderBy('t.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
