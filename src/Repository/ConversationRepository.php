<?php

namespace App\Repository;

use App\Entity\Conversation;
use App\Entity\Message;
use App\Entity\User;
use App\Entity\UserBlock;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Conversation>
 */
class ConversationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Conversation::class);
    }

    public function findBetween(User $a, User $b): ?Conversation
    {
        [$first, $second] = (int) $a->getId() < (int) $b->getId() ? [$a, $b] : [$b, $a];

        return $this->findOneBy(['first' => $first, 'second' => $second]);
    }

    /**
     * The conversations of a user that have messages, latest first, with their number of unread messages.
     *
     * @return list<array{conversation: Conversation, unread: int}>
     */
    public function findForUser(User $user, int $limit = 100): array
    {
        $rows = $this->createQueryBuilder('c')
            ->addSelect('f', 's')
            ->addSelect(\sprintf('(SELECT COUNT(m.id) FROM %s m WHERE m.conversation = c AND m.sender != :user AND m.readAt IS NULL) AS unread', Message::class))
            ->join('c.first', 'f')
            ->join('c.second', 's')
            ->where('c.first = :user OR c.second = :user')
            ->andWhere('c.lastMessageAt IS NOT NULL')
            ->andWhere(\sprintf('NOT EXISTS (SELECT ub.id FROM %s ub WHERE ub.blocker = :user AND (ub.blocked = c.first OR ub.blocked = c.second))', UserBlock::class))
            ->setParameter('user', $user)
            ->orderBy('c.lastMessageAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return array_map(static fn (array $row): array => ['conversation' => $row[0], 'unread' => (int) $row['unread']], $rows);
    }
}
