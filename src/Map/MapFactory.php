<?php

namespace App\Map;

use Symfony\UX\Map\Bridge\Leaflet\LeafletOptions;
use Symfony\UX\Map\Bridge\Leaflet\Option\ControlPosition;
use Symfony\UX\Map\Bridge\Leaflet\Option\TileLayer;
use Symfony\UX\Map\Bridge\Leaflet\Option\ZoomControlOptions;
use Symfony\UX\Map\Map;
use Symfony\UX\Map\Point;

/**
 * The full-screen map, with OpenStreetMap tiles. CSS turns them into a plain white map (light theme)
 * or a plain black one (dark theme), so the drops stand out: see assets/styles/app.css.
 */
final class MapFactory
{
    public const string TILES = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
    public const string ATTRIBUTION = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';

    public function create(?Point $center = null, ?float $zoom = null): Map
    {
        return (new Map())
            ->center($center ?? new Point(30, 10))
            ->zoom($zoom ?? 3)
            ->minZoom(2)
            ->maxZoom(19)
            ->options(new LeafletOptions(
                tileLayer: new TileLayer(
                    url: self::TILES,
                    attribution: self::ATTRIBUTION,
                    options: ['maxZoom' => 19],
                ),
                zoomControlOptions: new ZoomControlOptions(ControlPosition::BOTTOM_RIGHT),
            ));
    }
}
