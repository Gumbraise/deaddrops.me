<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\DeaddropView;
use App\Repository\DeaddropRepository;

/**
 * @implements ProviderInterface<DeaddropView>
 */
final readonly class DeaddropProvider implements ProviderInterface
{
    public function __construct(
        private DeaddropRepository $deaddropRepository,
        private DeaddropViewFactory $viewFactory,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ?DeaddropView
    {
        $deaddrop = $this->deaddropRepository->findOneForDisplay((int) ($uriVariables['id'] ?? 0));

        return null === $deaddrop ? null : $this->viewFactory->create($deaddrop);
    }
}
