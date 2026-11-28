<?php

namespace App\Billing;

use App\Entity\User;
use App\Repository\DeaddropRepository;
use App\Repository\DeaddropUnlockRepository;

/**
 * Which paid drops a visitor has not unlocked, for lists and the map (one query, not one vote per drop).
 */
final readonly class PaidDropAccess
{
    public function __construct(
        private DeaddropRepository $deaddropRepository,
        private DeaddropUnlockRepository $unlockRepository,
    ) {
    }

    /**
     * @param list<int> $deaddropIds
     *
     * @return array<int, true> the locked drops, keyed by ID
     */
    public function lockedAmong(?User $viewer, array $deaddropIds): array
    {
        $paid = $this->deaddropRepository->findPaidAuthorsAmong($deaddropIds);
        if ([] === $paid) {
            return [];
        }

        $unlocked = null === $viewer ? [] : $this->unlockRepository->unlockedAmong($viewer, array_keys($paid));
        $locked = [];
        foreach ($paid as $id => $authorId) {
            if (isset($unlocked[$id]) || (null !== $viewer && $authorId === $viewer->getId())) {
                continue;
            }
            $locked[$id] = true;
        }

        return $locked;
    }
}
