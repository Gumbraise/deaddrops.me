<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\QueryParameter;
use App\Enum\DeaddropStatus;
use App\Map\MarkerFinder;
use App\State\MarkerProvider;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A dot on the map: a drop, or (zoomed out) a cluster of drops. Positions are approximate for anonymous visitors.
 */
#[ApiResource(
    shortName: 'Marker',
    operations: [
        new GetCollection(
            uriTemplate: '/markers',
            description: 'Drops inside a bounding box, for the map. With "zoom", drops are clustered up to zoom '.MarkerFinder::CLUSTER_MAX_ZOOM.'.',
            paginationEnabled: false,
            provider: MarkerProvider::class,
            parameters: [
                'bbox' => new QueryParameter(
                    schema: ['type' => 'string', 'example' => '2.25,48.81,2.42,48.90'],
                    description: 'Bounding box as "west,south,east,north" in degrees.',
                    required: true,
                    constraints: [
                        new Assert\NotBlank(),
                        new Assert\Regex(pattern: '/^-?\d+(\.\d+)?(,-?\d+(\.\d+)?){3}$/', message: 'Expected "west,south,east,north".'),
                    ],
                ),
                'status' => new QueryParameter(
                    schema: ['type' => 'string', 'example' => 'working,unconfirmed'],
                    description: 'Only the drops with these statuses, separated by commas (working, unconfirmed, dead). A feature of Premium; every status when missing.',
                    constraints: [new Assert\Regex(pattern: '/^(working|unconfirmed|dead)(,(working|unconfirmed|dead))*$/', message: 'Expected statuses among working, unconfirmed and dead, separated by commas.')],
                ),
                'zoom' => new QueryParameter(
                    schema: ['type' => 'integer', 'minimum' => 0, 'maximum' => 22, 'example' => 5],
                    description: 'Zoom level of the map. Without it, every drop of the box is returned one by one.',
                    constraints: [new Assert\Range(min: 0, max: 22)],
                    castToNativeType: true,
                ),
            ],
        ),
    ],
)]
final readonly class Marker
{
    public function __construct(
        #[ApiProperty(identifier: true, description: '"d<id>" for a drop, "c<zoom>:<row>:<column>" for a cluster.')]
        public string $key,
        #[ApiProperty(description: 'The drop, null for a cluster.')]
        public ?int $deaddropId,
        public float $latitude,
        public float $longitude,
        #[ApiProperty(description: 'Number of drops: 1 for a drop, more for a cluster.')]
        public int $count,
        #[ApiProperty(description: 'Number of working drops.')]
        public int $working,
        #[ApiProperty(description: 'Status of the drop, null for a cluster.')]
        public ?DeaddropStatus $status,
        #[ApiProperty(description: 'False when positions were rounded to about 1 km (anonymous visitors, paid drops not unlocked).')]
        public bool $precise,
        #[ApiProperty(description: 'A paid drop the visitor has not unlocked.')]
        public bool $locked = false,
        #[ApiProperty(description: 'Where the member stands on this drop: "found" or "not_found" (they looked for it in vain). Null for a cluster, a drop never logged, and visitors.')]
        public ?string $progress = null,
    ) {
    }
}
