<?php

namespace App\State\DeaddropList;

use App\ApiResource\DeaddropListView;
use App\Entity\DeaddropList;
use App\Repository\DeaddropListRepository;

/**
 * Builds the API views of lists, with their number of drops.
 */
final readonly class DeaddropListViews
{
    public function __construct(
        private DeaddropListRepository $listRepository,
    ) {
    }

    /**
     * @param list<DeaddropList> $lists
     *
     * @return list<DeaddropListView>
     */
    public function createAll(array $lists): array
    {
        $counts = $this->listRepository->countItems(array_map(static fn (DeaddropList $list): int => (int) $list->getId(), $lists));

        return array_map(fn (DeaddropList $list): DeaddropListView => $this->view($list, $counts[$list->getId()] ?? 0), $lists);
    }

    public function create(DeaddropList $list, ?int $added = null): DeaddropListView
    {
        $view = $this->view($list, $list->getItems()->count());
        $view->added = $added;

        return $view;
    }

    private function view(DeaddropList $list, int $count): DeaddropListView
    {
        $view = new DeaddropListView();
        $view->id = (int) $list->getId();
        $view->name = $list->getName();
        $view->count = $count;
        $view->createdAt = $list->getCreatedAt();
        $view->updatedAt = $list->getUpdatedAt();

        return $view;
    }
}
