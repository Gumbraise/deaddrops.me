<?php

namespace App\State\DeaddropList;

use ApiPlatform\Metadata\CollectionOperationInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\DeaddropListView;
use App\Repository\DeaddropListRepository;
use App\State\Profile\CurrentUser;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @implements ProviderInterface<DeaddropListView>
 */
final readonly class DeaddropListProvider implements ProviderInterface
{
    public function __construct(
        private DeaddropListRepository $listRepository,
        private DeaddropListViews $views,
        private CurrentUser $currentUser,
    ) {
    }

    /**
     * @return DeaddropListView|list<DeaddropListView>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): DeaddropListView|array
    {
        $user = $this->currentUser->get();

        if ($operation instanceof CollectionOperationInterface) {
            return $this->views->createAll($this->listRepository->findByOwner($user));
        }

        // Someone else's list: as if it did not exist.
        $list = $this->listRepository->findOneOwnedBy((int) ($uriVariables['id'] ?? 0), $user)
            ?? throw new NotFoundHttpException('List not found.');

        return $this->views->create($list);
    }
}
