import { Map as MaplibreMap, setWorkerUrl } from 'maplibre-gl';
import 'maplibre-gl/dist/maplibre-gl.min.css';

/*
 * Draws an OpenFreeMap vector basemap (OpenStreetMap data, rendered by MapLibre GL) underneath a Leaflet map.
 * Leaflet keeps all the interactions (pan, zoom, markers); MapLibre only paints the background and follows it.
 * MapLibre works with 512px tiles, so its zoom is Leaflet's zoom minus 1.
 */
export class VectorBasemap {
    constructor(L, map, { style, workerUrl, attribution }) {
        setWorkerUrl(workerUrl);

        this.L = L;
        this.map = map;
        this.style = style;

        this.container = L.DomUtil.create('div', 'vector-basemap');
        // Inline, so MapLibre's own stylesheet (.maplibregl-map { position: relative }) can't override it.
        Object.assign(this.container.style, { position: 'absolute', inset: '0', zIndex: '0', pointerEvents: 'none' });
        map.getContainer().prepend(this.container);

        const center = map.getCenter();
        this.gl = new MaplibreMap({
            container: this.container,
            style,
            center: [center.lng, center.lat],
            zoom: map.getZoom() - 1,
            interactive: false,
            attributionControl: false,
            fadeDuration: 0,
        });

        if (attribution) {
            map.attributionControl?.addAttribution(attribution);
        }

        this.onMove = () => this.sync();
        this.onZoomAnim = (event) => this.gl.easeTo({
            center: [event.center.lng, event.center.lat],
            zoom: event.zoom - 1,
            duration: 250,
            easing: (t) => t,
        });
        this.onResize = () => this.gl.resize();

        map.on('move zoomend viewreset', this.onMove);
        map.on('zoomanim', this.onZoomAnim);
        map.on('resize', this.onResize);
    }

    sync() {
        const center = this.map.getCenter();
        this.gl.jumpTo({ center: [center.lng, center.lat], zoom: this.map.getZoom() - 1 });
    }

    setStyle(style) {
        if (style !== this.style) {
            this.style = style;
            this.gl.setStyle(style);
        }
    }

    destroy() {
        this.map.off('move zoomend viewreset', this.onMove);
        this.map.off('zoomanim', this.onZoomAnim);
        this.map.off('resize', this.onResize);
        this.gl.remove();
        this.container.remove();
    }
}
