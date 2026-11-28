import { Map as MaplibreMap, setWorkerUrl } from 'maplibre-gl';
import 'maplibre-gl/dist/maplibre-gl.min.css';

/*
 * OpenFreeMap vector basemap rendered by MapLibre GL underneath a Leaflet map: MapLibre only paints the background
 * and follows Leaflet. MapLibre works with 512px tiles, so its zoom is Leaflet's zoom minus 1.
 */
export class VectorBasemap {
    constructor(L, map, { light, dark, attribution, workerUrl }, isDark) {
        setWorkerUrl(workerUrl);

        this.map = map;
        this.styles = { light, dark };
        this.style = isDark ? dark : light;

        this.container = L.DomUtil.create('div', 'vector-basemap');
        // Inline, so MapLibre's own stylesheet (.maplibregl-map { position: relative }) can't override it.
        Object.assign(this.container.style, { position: 'absolute', inset: '0', zIndex: '0', pointerEvents: 'none' });
        map.getContainer().prepend(this.container);

        const center = map.getCenter();
        try {
            // Throws when no WebGL2 context can be created.
            this.gl = new MaplibreMap({
                container: this.container,
                style: this.style,
                center: [center.lng, center.lat],
                zoom: map.getZoom() - 1,
                interactive: false,
                attributionControl: false,
                fadeDuration: 0,
            });
        } catch (error) {
            this.container.remove();
            throw error;
        }

        this.attribution = attribution;
        map.attributionControl?.addAttribution(attribution);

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

    setDark(isDark) {
        const style = isDark ? this.styles.dark : this.styles.light;
        if (style !== this.style) {
            this.style = style;
            this.gl.setStyle(style);
        }
    }

    destroy() {
        this.map.off('move zoomend viewreset', this.onMove);
        this.map.off('zoomanim', this.onZoomAnim);
        this.map.off('resize', this.onResize);
        this.map.attributionControl?.removeAttribution(this.attribution);
        this.gl.remove();
        this.container.remove();
    }
}
