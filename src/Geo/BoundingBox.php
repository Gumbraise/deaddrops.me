<?php

namespace App\Geo;

/**
 * A west,south,east,north box. "west > east" means the box crosses the antimeridian.
 */
final readonly class BoundingBox
{
    public function __construct(
        public float $west,
        public float $south,
        public float $east,
        public float $north,
    ) {
        if ($south > $north) {
            throw new \InvalidArgumentException('South must be lower than north.');
        }
        foreach ([$south, $north] as $lat) {
            if ($lat < -90 || $lat > 90) {
                throw new \InvalidArgumentException('Latitudes must be between -90 and 90.');
            }
        }
        foreach ([$west, $east] as $lng) {
            if ($lng < -180 || $lng > 180) {
                throw new \InvalidArgumentException('Longitudes must be between -180 and 180.');
            }
        }
    }

    /**
     * Parses "west,south,east,north". Longitudes outside [-180, 180] (Leaflet wraps them) are normalized.
     */
    public static function fromString(string $bbox): self
    {
        $parts = explode(',', $bbox);
        if (4 !== \count($parts)) {
            throw new \InvalidArgumentException('Expected "west,south,east,north".');
        }
        foreach ($parts as $part) {
            if (!is_numeric(trim($part))) {
                throw new \InvalidArgumentException('Bounding box values must be numbers.');
            }
        }
        [$west, $south, $east, $north] = array_map(static fn (string $v): float => (float) trim($v), $parts);

        if ($east - $west >= 360) {
            return new self(-180, max(-90, $south), 180, min(90, $north));
        }

        return new self(self::wrap($west), max(-90, $south), self::wrap($east), min(90, $north));
    }

    public function crossesAntimeridian(): bool
    {
        return $this->west > $this->east;
    }

    private static function wrap(float $lng): float
    {
        if ($lng >= -180 && $lng <= 180) {
            return $lng;
        }

        return fmod(fmod($lng + 180, 360) + 360, 360) - 180;
    }
}
