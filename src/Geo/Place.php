<?php

namespace App\Geo;

/**
 * A city, region or country found by the place search.
 */
final readonly class Place
{
    public function __construct(
        public int $id,
        public string $name,
        public float $latitude,
        public float $longitude,
        public ?string $region,
        public ?string $country,
        public ?string $countryCode,
        /** Map zoom level that shows the place well. */
        public int $zoom,
    ) {
    }
}
