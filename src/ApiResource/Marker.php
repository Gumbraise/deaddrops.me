<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\QueryParameter;
use App\Enum\DeaddropStatus;
use App\State\MarkerProvider;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A drop on the map: just enough to draw a dot. Positions are approximate for anonymous visitors.
 */
#[ApiResource(
    shortName: 'Marker',
    operations: [
        new GetCollection(
            uriTemplate: '/markers',
            description: 'Drops inside a bounding box, for the map.',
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
            ],
        ),
    ],
)]
final readonly class Marker
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public int $id,
        public float $latitude,
        public float $longitude,
        public DeaddropStatus $status,
        #[ApiProperty(description: 'False when the position was rounded to about 1 km (anonymous visitors).')]
        public bool $precise,
    ) {
    }
}
