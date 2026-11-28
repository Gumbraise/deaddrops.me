<?php

namespace App\Repository;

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
