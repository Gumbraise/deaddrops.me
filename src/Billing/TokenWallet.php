<?php

namespace App\Billing;

use App\Entity\Deaddrop;
use App\Entity\TokenTransaction;
use App\Entity\User;
use App\Event\TokensCredited;
use App\Repository\TokenTransactionRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Moves tokens. Every change of a balance is a transaction, written under a lock on the user row,
 * so concurrent purchases and unlocks never lose an update.
 */
final readonly class TokenWallet
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private TokenTransactionRepository $transactionRepository,
        private EventDispatcherInterface $eventDispatcher,
    ) {
    }

    /**
     * Adds (or removes, with a negative amount) tokens in its own database transaction.
     *
     * @return bool false when a transaction with this reference was already written: nothing changed
     */
    public function credit(User $user, int $amount, TokenTransactionType $type, ?string $reference = null, ?Deaddrop $deaddrop = null): bool
    {
        $credited = $this->entityManager->wrapInTransaction(function () use ($user, $amount, $type, $reference, $deaddrop): bool {
            $this->lock($user);

            if (null !== $reference && null !== $this->transactionRepository->findOneByReference($reference)) {
                return false;
            }

            $this->record($user, $amount, $type, $reference, $deaddrop);

            return true;
        });
        if ($credited) {
            $this->eventDispatcher->dispatch(new TokensCredited($user, $amount, $type));
        }

        return $credited;
    }

    /**
     * Locks the row of the user and reloads their balance. Call inside a database transaction.
     */
    public function lock(User $user): void
    {
        $this->entityManager->refresh($user, LockMode::PESSIMISTIC_WRITE);
    }

    /**
     * Writes a transaction for a user already locked by lock(), inside the caller's database transaction.
     */
    public function record(User $user, int $amount, TokenTransactionType $type, ?string $reference = null, ?Deaddrop $deaddrop = null, int $freeAmount = 0): TokenTransaction
    {
        $transaction = new TokenTransaction($user, $amount, $type, $reference, $deaddrop, $freeAmount);
        $user->addTokens($amount, $freeAmount);
        $this->entityManager->persist($transaction);

        return $transaction;
    }
}
