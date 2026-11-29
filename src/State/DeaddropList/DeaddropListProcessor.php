<?php

namespace App\State\DeaddropList;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\DeaddropListView;
use App\DeaddropList\DeaddropListManager;
use App\DeaddropList\Input\ListItemsInput;
use App\DeaddropList\Input\ListNameInput;
use App\DeaddropList\TooManyListsException;
use App\Repository\DeaddropListRepository;
use App\State\Profile\CurrentUser;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Creates, renames and deletes lists, and adds or removes their drops.
 *
 * @implements ProcessorInterface<ListNameInput|ListItemsInput|null, DeaddropListView|null>
 */
final readonly class DeaddropListProcessor implements ProcessorInterface
{
    public function __construct(
        private DeaddropListRepository $listRepository,
        private DeaddropListManager $lists,
        private DeaddropListViews $views,
        private CurrentUser $currentUser,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ?DeaddropListView
    {
        $user = $this->currentUser->get();

        if ('deaddrop_list_create' === $operation->getName()) {
            \assert($data instanceof ListNameInput);
            try {
                [$list, $added] = $this->lists->create($user, $data->name, $data->deaddropIds);
            } catch (TooManyListsException $e) {
                throw new UnprocessableEntityHttpException($e->getMessage(), $e);
            }

            return $this->views->create($list, $added);
        }

        // Someone else's list: as if it did not exist.
        $list = $this->listRepository->findOneOwnedBy((int) ($uriVariables['id'] ?? 0), $user)
            ?? throw new NotFoundHttpException('List not found.');

        switch ($operation->getName()) {
            case 'deaddrop_list_rename':
                \assert($data instanceof ListNameInput);
                $this->lists->rename($list, $data->name);

                return $this->views->create($list);

            case 'deaddrop_list_delete':
                $this->lists->delete($list);

                return null;

            case 'deaddrop_list_add':
                \assert($data instanceof ListItemsInput);

                return $this->views->create($list, $this->lists->add($list, $data->deaddropIds));

            case 'deaddrop_list_remove':
                $this->lists->remove($list, (int) ($uriVariables['deaddropId'] ?? 0));

                return null;
        }

        throw new \LogicException('Unknown operation.');
    }
}
