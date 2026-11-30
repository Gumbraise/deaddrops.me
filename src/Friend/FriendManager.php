<?php

namespace App\Friend;

use App\Entity\Friendship;
use App\Entity\User;
use App\Event\FriendRequestAccepted;
use App\Event\FriendRequestSent;
use App\Repository\FriendshipRepository;
use App\Repository\UserBlockRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

final readonly class FriendManager
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private FriendshipRepository $friendshipRepository,
        private UserBlockRepository $blockRepository,
        private EventDispatcherInterface $eventDispatcher,
    ) {
    }

    /**
     * Sends a friend request. If the other user already asked, both become friends.
     *
     * @throws FriendshipException
     */
    public function request(User $from, User $to): Friendship
    {
        if ($from === $to) {
            throw new FriendshipException('You cannot add yourself.');
        }
        if ($this->blockRepository->existsBetween($from, $to)) {
            throw new FriendshipException(\sprintf('You cannot add @%s.', $to->getUsername()));
        }

        $existing = $this->friendshipRepository->findBetween($from, $to);
        if (null !== $existing) {
            if ($existing->isAccepted()) {
                throw new FriendshipException(\sprintf('You are already friends with @%s.', $to->getUsername()));
            }
            if ($existing->getRequester() === $from) {
                throw new FriendshipException(\sprintf('You already sent a request to @%s.', $to->getUsername()));
            }

            return $this->accept($existing, $from);
        }

        $friendship = new Friendship($from, $to);
        $this->entityManager->persist($friendship);
        $this->entityManager->flush();

        $this->eventDispatcher->dispatch(new FriendRequestSent($friendship));

        return $friendship;
    }

    /**
     * @throws FriendshipException
     */
    public function accept(Friendship $friendship, User $user): Friendship
    {
        if ($friendship->getAddressee() !== $user || $friendship->isAccepted()) {
            throw new FriendshipException('This request cannot be accepted.');
        }

        $friendship->accept();
        $this->entityManager->flush();

        $this->eventDispatcher->dispatch(new FriendRequestAccepted($friendship));

        return $friendship;
    }

    /**
     * Declines or cancels a request, or ends a friendship.
     */
    public function remove(Friendship $friendship): void
    {
        $this->entityManager->remove($friendship);
        $this->entityManager->flush();
    }
}
