<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use App\State\RandomDropProvider;

/**
 * A drop picked at random, to wander the map: where it is, to move there, and its id to open it.
 */
#[ApiResource(
    shortName: 'RandomDrop',
    operations: [
        new Get(
            uriTemplate: '/deaddrops/random',
            description: 'A published drop, free and not dead, picked at random. A different one every time. Positions are approximate for visitors.',
            cacheHeaders: ['max_age' => 0, 'shared_max_age' => 0],
            provider: RandomDropProvider::class,
        ),
    ],
)]
final readonly class RandomDrop
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public int $id,
        public string $name,
        public float $latitude,
        public float $longitude,
        #[ApiProperty(description: 'False when the position was rounded to about 1 km (visitors).')]
        public bool $precise,
    ) {
    }
}
