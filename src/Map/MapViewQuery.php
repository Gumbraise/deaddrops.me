<?php

namespace App\Map;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Optional position of the map in the URL: /?lat=48.85&lng=2.35&zoom=12
 */
final readonly class MapViewQuery
{
    public function __construct(
        #[Assert\Range(min: -90, max: 90)]
        public ?float $lat = null,
        #[Assert\Range(min: -180, max: 180)]
        public ?float $lng = null,
        #[Assert\Range(min: 2, max: 19)]
        public ?int $zoom = null,
    ) {
    }

    public function hasPosition(): bool
    {
        return null !== $this->lat && null !== $this->lng;
    }
}
