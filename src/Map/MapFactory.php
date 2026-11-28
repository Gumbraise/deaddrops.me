<?php

namespace App\Map;

use Symfony\UX\Map\Bridge\Leaflet\LeafletOptions;
use Symfony\UX\Map\Bridge\Leaflet\Option\ControlPosition;
use Symfony\UX\Map\Bridge\Leaflet\Option\ZoomControlOptions;
use Symfony\UX\Map\Map;
use Symfony\UX\Map\Point;

/**
 * The full-screen map. Leaflet (Symfony UX Map) handles interactions and markers; the background is an
 * OpenFreeMap vector basemap (OpenStreetMap data, free, no API key, commercial use allowed) drawn by MapLibre GL
 * in the Stimulus controller: "positron" (white) for the light theme, "dark" (black) for the dark one.
 */
final class MapFactory
{
    public const string LIGHT_STYLE = 'https://tiles.openfreemap.org/styles/positron';
    public const string DARK_STYLE = 'https://tiles.openfreemap.org/styles/dark';
    public const string ATTRIBUTION = '<a href="https://openfreemap.org" target="_blank" rel="noopener">OpenFreeMap</a> &copy; <a href="https://www.openmaptiles.org/" target="_blank" rel="noopener">OpenMapTiles</a> Data from <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>';

    public function create(?Point $center = null, ?float $zoom = null): Map
    {
        return (new Map())
            ->center($center ?? new Point(30, 10))
            ->zoom($zoom ?? 3)
            ->minZoom(2)
            ->maxZoom(19)
            ->options(new LeafletOptions(
                // The background is drawn by MapLibre GL (see assets/lib/vector_basemap.js)
                tileLayer: false,
                zoomControlOptions: new ZoomControlOptions(ControlPosition::BOTTOM_RIGHT),
            ));
    }
}
