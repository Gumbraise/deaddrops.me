<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ParameterNotFound;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\Marker;
use App\Deaddrop\LocationPrecision;
use App\Geo\BoundingBox;
use App\Map\MapMarker;
use App\Map\MarkerFinder;
use App\Security\DeaddropVoter;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * @implements ProviderInterface<Marker>
 */
final readonly class MarkerProvider implements ProviderInterface
{
    public function __construct(
        private MarkerFinder $markerFinder,
        private Security $security,
    ) {
    }

    /**
     * @return list<Marker>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $parameters = $operation->getParameters();
        $bbox = $parameters?->get('bbox')?->getValue();
        $zoom = $parameters?->get('zoom')?->getValue();

        try {
            $box = BoundingBox::fromString(\is_string($bbox) ? $bbox : '');
        } catch (\InvalidArgumentException $e) {
            throw new BadRequestHttpException($e->getMessage(), $e);
        }

        $precise = $this->security->isGranted(DeaddropVoter::VIEW_DETAILS);

        return array_map(
            static fn (MapMarker $marker): Marker => new Marker(
                key: $marker->key,
                deaddropId: $marker->deaddropId,
                latitude: $precise ? $marker->latitude : LocationPrecision::approximate($marker->latitude),
                longitude: $precise ? $marker->longitude : LocationPrecision::approximate($marker->longitude),
                count: $marker->count,
                working: $marker->working,
                status: $marker->status,
                precise: $precise,
            ),
            $this->markerFinder->find($box, is_numeric($zoom) && !$zoom instanceof ParameterNotFound ? (int) $zoom : null),
        );
    }
}
