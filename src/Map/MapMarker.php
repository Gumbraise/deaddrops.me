<?php

namespace App\Map;

use App\Enum\DeaddropStatus;

/**
 * A dot on the map: one drop, or a cluster of several drops.
 */
final readonly class MapMarker
{
    public function __construct(
        public string $key,
        public float $latitude,
        public float $longitude,
        public int $count,
        public int $working,
        /** The drop, when count is 1 */
        public ?int $deaddropId,
        public ?DeaddropStatus $status,
        /** South-west corner of the grid cell, for clusters */
        public ?float $cellSouth = null,
        public ?float $cellWest = null,
    ) {
    }

    public function isCluster(): bool
    {
        return $this->count > 1;
    }
}
