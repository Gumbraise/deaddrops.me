<?php

namespace App\State\DeaddropList;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\DeaddropView;
use App\Entity\Deaddrop;
use App\Repository\DeaddropListRepository;
use App\State\DeaddropViewFactory;
use App\State\Profile\CurrentUser;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The full pages of the drops of a list, which the app keeps to show them without a connection.
 *
 * @implements ProviderInterface<DeaddropView>
 */
final readonly class OfflineListProvider implements ProviderInterface
{
    public function __construct(
        private DeaddropListRepository $listRepository,
        private DeaddropViewFactory $viewFactory,
        private CurrentUser $currentUser,
    ) {
    }

    /**
     * @return list<DeaddropView>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $user = $this->currentUser->get();
        $list = $this->listRepository->findOneOwnedBy((int) ($uriVariables['id'] ?? 0), $user)
            ?? throw new NotFoundHttpException('List not found.');

        $deaddrops = array_filter($this->listRepository->findDeaddrops($list), static fn (Deaddrop $deaddrop): bool => $deaddrop->isVisibleTo($user));

        return array_values(array_map($this->viewFactory->create(...), $deaddrops));
    }
}
