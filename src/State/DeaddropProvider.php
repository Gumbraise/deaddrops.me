<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\DeaddropView;
use App\Entity\User;
use App\Repository\DeaddropRepository;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * @implements ProviderInterface<DeaddropView>
 */
final readonly class DeaddropProvider implements ProviderInterface
{
    public function __construct(
        private DeaddropRepository $deaddropRepository,
        private DeaddropViewFactory $viewFactory,
        private Security $security,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ?DeaddropView
    {
        $user = $this->security->getUser();
        $deaddrop = $this->deaddropRepository->findOneForDisplay((int) ($uriVariables['id'] ?? 0), $user instanceof User ? $user : null);

        return null === $deaddrop ? null : $this->viewFactory->create($deaddrop);
    }
}
