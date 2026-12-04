<?php

namespace App\Billing;

use App\Entity\Deaddrop;
use App\Entity\DeaddropUnlock;
use App\Entity\User;
use App\Event\DeaddropUnlocked;
use App\Repository\DeaddropUnlockRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Unlocks a paid drop: the buyer pays its price in tokens, the creator gets their share
 * while they are subscribed (deaddrops.me keeps the rest, or all of it otherwise).
 * Free tokens are spent first, and the share is only computed on the others.
 */
final readonly class DeaddropUnlocker
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private TokenWallet $wallet,
        private DeaddropUnlockRepository $unlockRepository,
        private SubscriptionManager $subscriptionManager,
        private Catalog $catalog,
        private EventDispatcherInterface $eventDispatcher,
    ) {
    }

    /**
     * @throws UnlockException
     */
    public function unlock(User $buyer, Deaddrop $deaddrop): void
    {
        $creator = $deaddrop->getAuthor();
        if (null !== $creator && $creator->getId() === $buyer->getId()) {
            throw UnlockException::ownDrop();
        }

        // The outcome is returned rather than thrown: an exception inside wrapInTransaction() closes the entity manager.
        // The share of the creator when unlocked, false when it already was, or the refusal.
        $creatorSubscribed = false;
        $result = $this->entityManager->wrapInTransaction(function () use ($buyer, $creator, $deaddrop, &$creatorSubscribed): UnlockException|int|false {
            // Always in the same order, so two users unlocking each other's drops cannot deadlock
            $users = array_filter([$buyer, $creator]);
            usort($users, static fn (User $a, User $b): int => $a->getId() <=> $b->getId());
            foreach ($users as $user) {
                $this->wallet->lock($user);
            }
            $this->entityManager->refresh($deaddrop);

            $price = $deaddrop->getTokenPrice();
            if (null === $price) {
                return UnlockException::notForSale();
            }
            if ($this->unlockRepository->isUnlocked($buyer, $deaddrop)) {
                return false;
            }
            if ($buyer->getTokenBalance() < $price) {
                return UnlockException::notEnoughTokens($price, $buyer->getTokenBalance());
            }

            $free = max(0, min($price, $buyer->getFreeTokenBalance()));
            $this->wallet->record($buyer, -$price, TokenTransactionType::Unlock, null, $deaddrop, -$free);
            $this->entityManager->persist(new DeaddropUnlock($buyer, $deaddrop, $price));

            $creatorSubscribed = null !== $creator && $this->subscriptionManager->isSubscribed($creator);
            $share = $this->catalog->creatorShare($price - $free);
            if (null === $creator || $share <= 0 || !$creatorSubscribed) {
                return 0;
            }
            $this->wallet->record($creator, $share, TokenTransactionType::Sale, null, $deaddrop);

            return $share;
        });

        if ($result instanceof UnlockException) {
            throw $result;
        }
        // false: it was already unlocked
        if (\is_int($result)) {
            $this->eventDispatcher->dispatch(new DeaddropUnlocked($deaddrop, $buyer, $result, $creatorSubscribed));
        }
    }
}
