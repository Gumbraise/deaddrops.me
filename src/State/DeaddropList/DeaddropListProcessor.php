<?php

namespace App\State\DeaddropList;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\DeaddropListView;
use App\DeaddropList\Input\ListItemsInput;
use App\DeaddropList\Input\ListNameInput;
use App\Entity\DeaddropList;
use App\Entity\User;
use App\Repository\DeaddropListRepository;
use App\Repository\DeaddropRepository;
use App\State\Profile\CurrentUser;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Creates, renames and deletes lists, and adds or removes their drops.
 *
 * @implements ProcessorInterface<ListNameInput|ListItemsInput|null, DeaddropListView|null>
 */
final readonly class DeaddropListProcessor implements ProcessorInterface
{
    /** Enough for every use, low enough to keep a runaway client from filling the database. */
    public const int MAX_LISTS = 100;

    public function __construct(
        private DeaddropListRepository $listRepository,
        private DeaddropRepository $deaddropRepository,
        private DeaddropListViews $views,
        private EntityManagerInterface $entityManager,
        private CurrentUser $currentUser,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ?DeaddropListView
    {
        $user = $this->currentUser->get();

        if ('deaddrop_list_create' === $operation->getName()) {
            \assert($data instanceof ListNameInput);
            if ($this->listRepository->countByOwner($user) >= self::MAX_LISTS) {
                throw new UnprocessableEntityHttpException(\sprintf('You can keep up to %d lists.', self::MAX_LISTS));
            }

            $list = new DeaddropList($user, trim($data->name));
            $added = $this->addTo($list, $data->deaddropIds, $user);
            $this->entityManager->persist($list);
            $this->entityManager->flush();

            return $this->views->create($list, $added);
        }

        $list = $this->listRepository->findOneOwnedBy((int) ($uriVariables['id'] ?? 0), $user)
            ?? throw new NotFoundHttpException('List not found.');

        switch ($operation->getName()) {
            case 'deaddrop_list_rename':
                \assert($data instanceof ListNameInput);
                $list->rename(trim($data->name));
                $this->entityManager->flush();

                return $this->views->create($list);

            case 'deaddrop_list_delete':
                $this->entityManager->remove($list);
                $this->entityManager->flush();

                return null;

            case 'deaddrop_list_add':
                \assert($data instanceof ListItemsInput);
                $added = $this->addTo($list, $data->deaddropIds, $user);
                $this->entityManager->flush();

                return $this->views->create($list, $added);

            case 'deaddrop_list_remove':
                $deaddrop = $this->deaddropRepository->find((int) ($uriVariables['deaddropId'] ?? 0));
                if (null !== $deaddrop) {
                    $list->remove($deaddrop);
                    $this->entityManager->flush();
                }

                return null;
        }

        throw new \LogicException('Unknown operation.');
    }

    /**
     * @param list<int> $deaddropIds
     *
     * @return int how many drops were not in the list yet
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
