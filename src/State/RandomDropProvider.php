<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\RandomDrop;
use App\Deaddrop\LocationPrecision;
use App\Repository\DeaddropRepository;
use App\Security\DeaddropVoter;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @implements ProviderInterface<RandomDrop>
 */
final readonly class RandomDropProvider implements ProviderInterface
{
    public function __construct(
        private DeaddropRepository $deaddropRepository,
        private Security $security,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): RandomDrop
    {
        $deaddrop = $this->deaddropRepository->findRandom() ?? throw new NotFoundHttpException('There is no drop yet.');
        // Visitors see the same rounded position as on the map
        $precise = $this->security->isGranted(DeaddropVoter::VIEW_DETAILS);

        return new RandomDrop(
            id: (int) $deaddrop->getId(),
            name: $deaddrop->getName(),
            latitude: $precise ? $deaddrop->getLatitude() : LocationPrecision::approximate($deaddrop->getLatitude()),
            longitude: $precise ? $deaddrop->getLongitude() : LocationPrecision::approximate($deaddrop->getLongitude()),
            precise: $precise,
        );
    }
}
