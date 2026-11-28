<?php

namespace App\Map;

use Symfony\UX\Map\Bridge\Leaflet\LeafletOptions;
use Symfony\UX\Map\Bridge\Leaflet\Option\ControlPosition;
use Symfony\UX\Map\Bridge\Leaflet\Option\ZoomControlOptions;
use Symfony\UX\Map\Map;
use Symfony\UX\Map\Point;

/**
 * The full-screen map. Leaflet (Symfony UX Map) handles interactions and markers; the background is drawn by
 * assets/lib/basemap.js:
 *  - OpenFreeMap vector tiles (OpenStreetMap data, free, no API key, commercial use allowed) rendered by MapLibre GL:
 *    "positron" (white) for the light theme, "dark" (black) for the dark one;
 *  - Esri "Gray Canvas" raster tiles when the browser has no WebGL2.
 */
final class MapFactory
{
    public const string LIGHT_STYLE = 'https://tiles.openfreemap.org/styles/positron';
    public const string DARK_STYLE = 'https://tiles.openfreemap.org/styles/dark';
    public const string RASTER_LIGHT = 'https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Light_Gray_Base/MapServer/tile/{z}/{y}/{x}';
    public const string RASTER_DARK = 'https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Dark_Gray_Base/MapServer/tile/{z}/{y}/{x}';
    public const int RASTER_MAX_NATIVE_ZOOM = 16;
    public const string RASTER_ATTRIBUTION = 'Tiles &copy; <a href="https://www.esri.com" target="_blank" rel="noopener">Esri</a> &mdash; Esri, HERE, Garmin, &copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors';
    public const string ATTRIBUTION = '<a href="https://openfreemap.org" target="_blank" rel="noopener">OpenFreeMap</a> &copy; <a href="https://www.openmaptiles.org/" target="_blank" rel="noopener">OpenMapTiles</a> Data from <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>';

    public function create(?Point $center = null, ?float $zoom = null): Map
    {
        return (new Map())
            ->center($center ?? new Point(30, 10))
            ->zoom($zoom ?? 3)
            ->minZoom(2)
            ->maxZoom(19)
            ->options(new LeafletOptions(
                // The background is drawn by assets/lib/basemap.js
                tileLayer: false,
                zoomControlOptions: new ZoomControlOptions(ControlPosition::BOTTOM_RIGHT),
            ));
    }
}
