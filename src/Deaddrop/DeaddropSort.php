<?php

namespace App\Deaddrop;

use App\ApiResource\DeaddropSummary;

/**
 * The orders a subscriber can sort a list of drops by (Premium). Lists hold at most a few hundred drops,
 * so they are sorted in memory, once their find counts and distances are known.
 */
final class DeaddropSort
{
    public const string NAME = 'name';
    public const string DISTANCE = 'distance';
    public const string FOUND = 'found';
    public const string RECENT = 'recent';

    public const array VALUES = [self::NAME, self::DISTANCE, self::FOUND, self::RECENT];

    /** Mean radius of the Earth, in meters. */
    private const float EARTH_RADIUS = 6371008.8;

    /**
     * Distance between two points, in meters (haversine).
     */
    public static function distance(float $fromLatitude, float $fromLongitude, float $toLatitude, float $toLongitude): int
    {
        $dLat = deg2rad($toLatitude - $fromLatitude);
        $dLng = deg2rad($toLongitude - $fromLongitude);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($fromLatitude)) * cos(deg2rad($toLatitude)) * sin($dLng / 2) ** 2;

        return (int) round(2 * self::EARTH_RADIUS * asin(min(1.0, sqrt($a))));
    }

    /**
     * @param list<DeaddropSummary> $summaries with their distance filled in for the "distance" sort
     *
     * @return list<DeaddropSummary>
     */
    public static function apply(string $sort, array $summaries): array
    {
        usort($summaries, match ($sort) {
            self::NAME => static fn (DeaddropSummary $a, DeaddropSummary $b): int => strnatcasecmp($a->name, $b->name),
            // without a position, the drops keep their order
            self::DISTANCE => static fn (DeaddropSummary $a, DeaddropSummary $b): int => ($a->distance ?? \PHP_INT_MAX) <=> ($b->distance ?? \PHP_INT_MAX),
            self::FOUND => static fn (DeaddropSummary $a, DeaddropSummary $b): int => [$b->foundCount, $a->name] <=> [$a->foundCount, $b->name],
            self::RECENT => static fn (DeaddropSummary $a, DeaddropSummary $b): int => $b->createdAt <=> $a->createdAt,
            default => throw new \InvalidArgumentException(\sprintf('Unknown sort "%s".', $sort)),
        });

        return $summaries;
    }
}
