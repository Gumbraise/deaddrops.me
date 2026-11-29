<?php

namespace App\DeaddropList;

use App\Entity\DeaddropList;
use App\Entity\User;
use App\Repository\DeaddropListRepository;
use App\Repository\DeaddropRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * The lists of drops of a subscriber, for the API and the website alike.
 */
final readonly class DeaddropListManager
{
    /** Enough for every use, low enough to keep a runaway client from filling the database. */
    public const int MAX_LISTS = 100;

    public function __construct(
        private DeaddropListRepository $listRepository,
        private DeaddropRepository $deaddropRepository,
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @param list<int> $deaddropIds drops to put in it right away
     *
     * @return array{DeaddropList, int} the list, and how many drops were added
     *
     * @throws TooManyListsException
     */
    public function create(User $owner, string $name, array $deaddropIds = []): array
    {
        if ($this->listRepository->countByOwner($owner) >= self::MAX_LISTS) {
            throw new TooManyListsException(\sprintf('You can keep up to %d lists.', self::MAX_LISTS));
        }

        $list = new DeaddropList($owner, trim($name));
        $added = $this->addTo($list, $deaddropIds, $owner);
        $this->entityManager->persist($list);
        $this->entityManager->flush();

        return [$list, $added];
    }

    /**
     * @param list<int> $deaddropIds
     *
     * @return int how many drops were not in the list yet
     */
    public function add(DeaddropList $list, array $deaddropIds): int
    {
        $added = $this->addTo($list, $deaddropIds, $list->getOwner());
        $this->entityManager->flush();

        return $added;
    }

    public function remove(DeaddropList $list, int $deaddropId): void
    {
        $deaddrop = $this->deaddropRepository->find($deaddropId);
        if (null !== $deaddrop) {
            $list->remove($deaddrop);
            $this->entityManager->flush();
        }
    }

    public function rename(DeaddropList $list, string $name): void
    {
        $list->rename(trim($name));
        $this->entityManager->flush();
    }

    public function delete(DeaddropList $list): void
    {
        $this->entityManager->remove($list);
        $this->entityManager->flush();
    }

    /**
     * @param list<int> $deaddropIds
     */
    private function addTo(DeaddropList $list, array $deaddropIds, User $user): int
    {
        $added = 0;
        // Drops the user may not see (drafts of others...) are skipped, as if they did not exist.
        foreach ($this->deaddropRepository->findVisibleAmong($deaddropIds, $user) as $deaddrop) {
            if ($list->add($deaddrop)) {
                ++$added;
            }
        }

        return $added;
    }
}
