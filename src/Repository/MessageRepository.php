<?php

namespace App\Repository;

use App\Entity\Conversation;
use App\Entity\Message;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Message>
 */
class MessageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Message::class);
    }

    /**
     * A page of messages, newest first, older than a message when given.
     *
     * @return list<Message>
     */
    public function findPage(Conversation $conversation, ?int $beforeId = null, int $limit = 50): array
    {
        $qb = $this->createQueryBuilder('m')
            ->addSelect('s')
            ->join('m.sender', 's')
            ->where('m.conversation = :conversation')
            ->setParameter('conversation', $conversation)
            ->orderBy('m.id', 'DESC')
            ->setMaxResults($limit);
        if (null !== $beforeId) {
            $qb->andWhere('m.id < :before')->setParameter('before', $beforeId);
        }

        return $qb->getQuery()->getResult();
    }

    public function findLast(Conversation $conversation): ?Message
    {
        return $this->findPage($conversation, limit: 1)[0] ?? null;
    }

    /**
     * Marks the messages the reader received in a conversation as read.
     *
     * @return int the number of messages marked
     */
    public function markRead(Conversation $conversation, User $reader, \DateTimeImmutable $at): int
    {
        return (int) $this->createQueryBuilder('m')
            ->update()
            ->set('m.readAt', ':at')
            ->where('m.conversation = :conversation')
            ->andWhere('m.sender != :reader')
            ->andWhere('m.readAt IS NULL')
            ->setParameter('at', $at)
            ->setParameter('conversation', $conversation)
            ->setParameter('reader', $reader)
            ->getQuery()
            ->execute();
    }

    /**
     * Pictures sent in the conversations of a user, to delete them with the account.
     *
     * @return list<string>
     */
    public function findPhotosInConversationsOf(User $user): array
    {
        return array_column($this->createQueryBuilder('m')
            ->select('m.photo')
            ->join('m.conversation', 'c')
            ->where('c.first = :user OR c.second = :user')
            ->andWhere('m.photo IS NOT NULL')
            ->setParameter('user', $user)
            ->getQuery()
            ->getScalarResult(), 'photo');
    }

    public function countUnreadFor(User $user): int
    {
        return (int) $this->createQueryBuilder('m')
            ->select('COUNT(m.id)')
            ->join('m.conversation', 'c')
            ->where('c.first = :user OR c.second = :user')
            ->andWhere('m.sender != :user')
            ->andWhere('m.readAt IS NULL')
            ->setParameter('user', $user)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
