<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\Marker;
use App\Deaddrop\LocationPrecision;
use App\Geo\BoundingBox;
use App\Repository\DeaddropRepository;
use App\Security\DeaddropVoter;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * @implements ProviderInterface<Marker>
 */
final readonly class MarkerProvider implements ProviderInterface
{
    /** Hard cap, so a world-wide box can never return an unbounded response. */
    public const int MAX_MARKERS = 5000;

    public function __construct(
        private DeaddropRepository $deaddropRepository,
        private Security $security,
    ) {
    }

    /**
     * @return list<Marker>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $bbox = $operation->getParameters()?->get('bbox')?->getValue();
        try {
            $box = BoundingBox::fromString(\is_string($bbox) ? $bbox : '');
        } catch (\InvalidArgumentException $e) {
            throw new BadRequestHttpException($e->getMessage(), $e);
        }

        $precise = $this->security->isGranted(DeaddropVoter::VIEW_DETAILS);

        return array_map(
            static fn (array $row): Marker => new Marker(
                id: $row['id'],
                latitude: $precise ? $row['latitude'] : LocationPrecision::approximate($row['latitude']),
                longitude: $precise ? $row['longitude'] : LocationPrecision::approximate($row['longitude']),
                status: $row['status'],
                precise: $precise,
            ),
            $this->deaddropRepository->findMarkersInBounds($box, self::MAX_MARKERS),
        );
    }
}
