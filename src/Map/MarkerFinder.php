<?php

namespace App\Map;

use App\Enum\DeaddropStatus;
use App\Geo\BoundingBox;
use App\Repository\DeaddropRepository;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

/**
 * The dots of the map for an area and a zoom level.
 *
 * Zoomed out, drops are grouped by the server in the cells of a grid (about 80 px wide on screen): the response size
 * no longer depends on the number of drops. The clusters of each zoom level are computed once for the whole world
 * and kept in the cache until a drop changes (see DeaddropCacheInvalidator). Zoomed in, drops come one by one.
 */
final readonly class MarkerFinder
{
    /** Up to this zoom level included, drops are clustered. */
    public const int CLUSTER_MAX_ZOOM = 12;
    /** Size of a grid cell, in screen pixels. */
    public const int CELL_PIXELS = 80;
    /** Hard cap for the drop-by-drop mode. */
    public const int MAX_MARKERS = 5000;
    public const string CACHE_TAG = 'deaddrops';

    public function __construct(
        private DeaddropRepository $deaddropRepository,
        #[Target('markers.cache')]
        private TagAwareCacheInterface $cache,
    ) {
    }

    /**
     * @param list<DeaddropStatus>|null $statuses only the drops with one of these statuses, all of them when null
     *
     * @return list<MapMarker>
     */
    public function find(BoundingBox $box, ?int $zoom, ?array $statuses = null): array
    {
        if (null === $zoom || $zoom > self::CLUSTER_MAX_ZOOM) {
            return $this->drops($box, $statuses);
        }

        $zoom = max(0, $zoom);
        $cellSize = self::cellSize($zoom);

        // A cluster is kept when its cell touches the box (its mean position may be just outside of it).
        return array_values(array_filter(
            $this->clusters($zoom, $statuses),
            static fn (MapMarker $marker): bool => self::touches($box, $marker, $cellSize),
        ));
    }

    public static function cellSize(int $zoom): float
    {
        // A 256 px tile spans 360 / 2^zoom degrees of longitude.
        return 360 / (2 ** $zoom) * self::CELL_PIXELS / 256;
    }

    /**
     * @param list<DeaddropStatus>|null $statuses
     *
     * @return list<MapMarker>
     */
    private function drops(BoundingBox $box, ?array $statuses): array
    {
        return array_map(
            static fn (array $row): MapMarker => new MapMarker(
                key: 'd'.$row['id'],
                latitude: $row['latitude'],
                longitude: $row['longitude'],
                count: 1,
                working: DeaddropStatus::Working === $row['status'] ? 1 : 0,
                deaddropId: $row['id'],
                status: $row['status'],
            ),
            $this->deaddropRepository->findMarkersInBounds($box, self::MAX_MARKERS, $statuses),
        );
    }

    /**
     * @param list<DeaddropStatus>|null $statuses
     *
     * @return list<MapMarker>
     */
    private function clusters(int $zoom, ?array $statuses): array
    {
        // One entry per zoom level and per choice of statuses (at most 7 choices)
        $choice = null === $statuses ? '' : '_'.implode('-', array_map(static fn (DeaddropStatus $status): string => $status->value, $statuses));

        return $this->cache->get('map_clusters_'.$zoom.$choice, function (ItemInterface $item) use ($zoom, $statuses): array {
            $item->tag(self::CACHE_TAG);
            $item->expiresAfter(86400);

            return array_map(
                static function (array $row) use ($zoom): MapMarker {
                    $count = (int) $row['total'];
                    $cellSize = self::cellSize($zoom);

                    return new MapMarker(
                        key: 1 === $count ? 'd'.$row['firstId'] : \sprintf('c%d:%d:%d', $zoom, $row['cellLat'], $row['cellLng']),
                        latitude: (float) $row['latitude'],
                        longitude: (float) $row['longitude'],
                        count: $count,
                        working: (int) $row['working'],
                        deaddropId: 1 === $count ? (int) $row['firstId'] : null,
                        status: 1 === $count ? DeaddropStatus::from($row['firstStatus']) : null,
                        cellSouth: (int) $row['cellLat'] * $cellSize,
                        cellWest: (int) $row['cellLng'] * $cellSize,
                    );
                },
                $this->deaddropRepository->findClusters(self::cellSize($zoom), $statuses),
            );
        });
    }

    private static function touches(BoundingBox $box, MapMarker $marker, float $cellSize): bool
    {
        $south = $marker->cellSouth ?? $marker->latitude;
        $west = $marker->cellWest ?? $marker->longitude;
        $north = $south + $cellSize;
        $east = $west + $cellSize;

        if ($north < $box->south || $south > $box->north) {
            return false;
        }

        return $box->crossesAntimeridian()
            ? $east >= $box->west || $west <= $box->east
            : $east >= $box->west && $west <= $box->east;
    }
}
