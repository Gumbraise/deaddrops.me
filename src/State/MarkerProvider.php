<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ParameterNotFound;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\Marker;
use App\Billing\PaidDropAccess;
use App\Deaddrop\LocationPrecision;
use App\Entity\User;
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
        private PaidDropAccess $paidDropAccess,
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

        $members = $this->security->isGranted(DeaddropVoter::VIEW_DETAILS);
        $markers = $this->markerFinder->find($box, is_numeric($zoom) && !$zoom instanceof ParameterNotFound ? (int) $zoom : null);
        $user = $this->security->getUser();
        $locked = $this->paidDropAccess->lockedAmong(
            $user instanceof User ? $user : null,
            array_values(array_filter(array_map(static fn (MapMarker $marker): ?int => $marker->deaddropId, $markers))),
        );

        return array_map(
            static function (MapMarker $marker) use ($members, $locked): Marker {
                $isLocked = null !== $marker->deaddropId && isset($locked[$marker->deaddropId]);
                $precise = $members && !$isLocked;

                return new Marker(
                    key: $marker->key,
                    deaddropId: $marker->deaddropId,
                    latitude: $precise ? $marker->latitude : LocationPrecision::approximate($marker->latitude),
                    longitude: $precise ? $marker->longitude : LocationPrecision::approximate($marker->longitude),
                    count: $marker->count,
                    working: $marker->working,
                    status: $marker->status,
                    precise: $precise,
                    locked: $isLocked,
                );
            },
            $markers,
        );
    }
}
