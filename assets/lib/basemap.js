/*
 * The background of the map, under the Leaflet panes (Leaflet keeps every interaction and the markers).
 *
 *  - With WebGL2: OpenFreeMap vector tiles (OpenStreetMap data), drawn by MapLibre GL, which is loaded on demand.
 *  - Without WebGL2 (disabled in the browser, old GPU...) or if MapLibre fails: Esri "Gray Canvas" raster tiles.
 *
 * Both have a light and a dark flavour, switched with setDark().
 */
export async function createBasemap(L, map, options) {
    if (supportsWebGL2()) {
        try {
            const { VectorBasemap } = await import('./vector_basemap.js');

            return new VectorBasemap(L, map, options.vector, options.dark);
        } catch (error) {
            console.warn('Vector basemap unavailable, falling back to raster tiles.', error);
        }
    }

    return new RasterBasemap(L, map, options.raster, options.dark);
}

function supportsWebGL2() {
    try {
        return null !== document.createElement('canvas').getContext('webgl2');
    } catch {
        return false;
    }
}

class RasterBasemap {
    constructor(L, map, { light, dark, attribution, maxNativeZoom }, isDark) {
        this.urls = { light, dark };
        this.layer = L.tileLayer(isDark ? dark : light, {
            attribution,
            maxNativeZoom,
            maxZoom: map.getMaxZoom(),
        }).addTo(map);
    }

    setDark(isDark) {
        this.layer.setUrl(isDark ? this.urls.dark : this.urls.light);
    }

    destroy() {
        this.layer.remove();
    }
}
