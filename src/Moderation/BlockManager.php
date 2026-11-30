<?php

namespace App\Moderation;

use App\Entity\User;
use App\Entity\UserBlock;
use App\Repository\FriendshipRepository;
use App\Repository\UserBlockRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Blocking a member ends the friendship and stops messages and friend requests both ways; their logbook entries
 * disappear for the member who blocked them.
 */
final readonly class BlockManager
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserBlockRepository $blockRepository,
        private FriendshipRepository $friendshipRepository,
    ) {
    }

    public function block(User $user, User $other): void
    {
        if ($user === $other) {
            throw new \DomainException('You cannot block yourself.');
        }
        if (null === $this->blockRepository->findOne($user, $other)) {
            $this->entityManager->persist(new UserBlock($user, $other));
        }
        if (null !== $friendship = $this->friendshipRepository->findBetween($user, $other)) {
            $this->entityManager->remove($friendship);
        }
        $this->entityManager->flush();
    }

    public function unblock(User $user, User $other): void
    {
        if (null !== $block = $this->blockRepository->findOne($user, $other)) {
            $this->entityManager->remove($block);
            $this->entityManager->flush();
        }
    }

    public function hasBlocked(User $user, User $other): bool
    {
        return null !== $this->blockRepository->findOne($user, $other);
    }

    /**
     * Whether one of the two blocked the other: then they cannot reach each other.
     */
    public function isBlockedBetween(User $a, User $b): bool
    {
        return $this->blockRepository->existsBetween($a, $b);
    }
}
