import { Controller } from '@hotwired/stimulus';
import { createBasemap } from '../lib/basemap.js';

const VIEW_STORAGE_KEY = 'deaddrops:view';

// Below Tailwind's "sm" breakpoint the drawer is a bottom sheet (see templates/map/index.html.twig).
const MOBILE_QUERY = window.matchMedia('(max-width: 639.98px)');
// Pulling the bottom sheet down by more than this closes it.
const SWIPE_CLOSE_DISTANCE = 80;

const PALETTES = {
    light: { fg: '#171717', bg: '#ffffff', dead: '#a3a3a3' },
    dark: { fg: '#fafafa', bg: '#0a0a0a', dead: '#525252' },
};

/*
 * Drives the full-screen map rendered by Symfony UX Map (Leaflet):
 *  - loads the drops of the visible area from the API (/api/markers) and draws them on a canvas;
 *  - draws the background (white or black map, following the theme), see lib/basemap.js;
 *  - opens drops and the "add a drop" form in the drawer (a Turbo Frame inside the shadcn Sheet);
 *  - lets the user pick the position of a new drop on the map.
 *
 * The drawer is a side panel on large screens and a bottom sheet on small ones (swipe its handle down to close it).
 */
export default class extends Controller {
    static targets = ['map', 'sheet', 'dialog', 'frame', 'counter', 'handle'];

    static values = {
        markersUrl: String,
        showUrl: String,
        newUrl: String,
        homeUrl: String,
        basemap: Object,
        openUrl: String,
        selectedId: Number,
        restoreView: Boolean,
    };

    map = null;
    basemap = null;
    L = null;
    markers = new Map();
    renderer = null;
    pickMarker = null;
    creating = false;
    fetchController = null;
    fetchTimer = null;

    connect() {
        this.themeObserver = new MutationObserver(() => this.applyTheme());
        this.themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
        this.onDialogClose = () => this.drawerClosed();
        this.dialogTarget.addEventListener('close', this.onDialogClose);
    }

    disconnect() {
        this.themeObserver?.disconnect();
        this.dialogTarget.removeEventListener('close', this.onDialogClose);
        this.fetchController?.abort();
        clearTimeout(this.fetchTimer);
        this.basemap?.destroy();
        this.basemap = null;
        this.map = null;
    }

    // --- Map ---------------------------------------------------------------

    mapConnected(event) {
        const { map, L } = event.detail;
        this.map = map;
        this.L = L;
        this.renderer = L.canvas({ padding: 0.5, tolerance: 8 });
        // The background loads on its own: a failure there must never prevent the drops from showing.
        createBasemap(L, map, { ...this.basemapValue, dark: this.isDark() })
            .then((basemap) => {
                if (this.map !== map) {
                    // The page changed while the background was loading.
                    basemap.destroy();

                    return;
                }
                this.basemap = basemap;
                basemap.setDark(this.isDark());
            })
            .catch((error) => console.error('The map background could not be loaded.', error));

        if (this.restoreViewValue) {
            this.restoreView();
        }

        map.on('moveend', () => {
            this.saveView();
            this.scheduleFetch();
        });
        map.on('click', (e) => this.mapClicked(e));

        this.fetchMarkers();

        if (this.openUrlValue) {
            this.openDrawer(this.openUrlValue, { push: false });
            // Opened on a drop: the map is centered on it, move it out from under the drawer.
            if (this.selectedIdValue) {
                requestAnimationFrame(() => this.reveal(map.getCenter(), false));
            }
        }
    }

    isDark() {
        return document.documentElement.classList.contains('dark');
    }

    applyTheme() {
        this.basemap?.setDark(this.isDark());
        this.markers.forEach((marker, id) => marker.setStyle(this.markerStyle(marker.options.status, id === this.selectedIdValue)));
    }

    palette() {
        return this.isDark() ? PALETTES.dark : PALETTES.light;
    }

    markerStyle(status, selected = false) {
        const p = this.palette();
        const base = { renderer: this.renderer, status, bubblingMouseEvents: false };
        const size = selected ? 4 : 0;

        if (status === 'working') {
            return { ...base, radius: 6 + size, weight: 2, color: selected ? p.fg : p.bg, fillColor: p.fg, fillOpacity: 1, opacity: 1 };
        }
        if (status === 'dead') {
            return { ...base, radius: 4 + size, weight: selected ? 2 : 0, color: p.fg, fillColor: p.dead, fillOpacity: 0.9, opacity: 1 };
        }

        return { ...base, radius: 5 + size, weight: 2, color: p.fg, fillColor: p.bg, fillOpacity: 1, opacity: 1 };
    }

    scheduleFetch() {
        clearTimeout(this.fetchTimer);
        this.fetchTimer = setTimeout(() => this.fetchMarkers(), 250);
    }

    async fetchMarkers() {
        if (!this.map) {
            return;
        }

        // On the first load the container may not be laid out yet: the bounds would be a single point.
        this.map.invalidateSize({ pan: false });
        const size = this.map.getSize();
        if (!size.x || !size.y) {
            requestAnimationFrame(() => this.fetchMarkers());

            return;
        }

        const bounds = this.map.getBounds().pad(0.25);
        const bbox = [
            bounds.getWest(),
            Math.max(-90, bounds.getSouth()),
            bounds.getEast(),
            Math.min(90, bounds.getNorth()),
        ].map((n) => n.toFixed(5)).join(',');

        this.fetchController?.abort();
        this.fetchController = new AbortController();

        try {
            const response = await fetch(`${this.markersUrlValue}?bbox=${encodeURIComponent(bbox)}`, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                signal: this.fetchController.signal,
            });
            if (!response.ok) {
                return;
            }
            this.renderMarkers(await response.json());
        } catch (error) {
            if (error.name !== 'AbortError') {
                console.error(error);
            }
        }
    }

    renderMarkers(rows) {
        const seen = new Set();

        for (const row of rows) {
            seen.add(row.id);
            const existing = this.markers.get(row.id);
            if (existing) {
                existing.setLatLng([row.latitude, row.longitude]);
                if (existing.options.status !== row.status) {
                    existing.setStyle(this.markerStyle(row.status, row.id === this.selectedIdValue));
                }
                continue;
            }

            const marker = this.L.circleMarker([row.latitude, row.longitude], this.markerStyle(row.status, row.id === this.selectedIdValue));
            marker.on('click', () => this.select(row.id));
            marker.addTo(this.map);
            this.markers.set(row.id, marker);
        }

        this.markers.forEach((marker, id) => {
            if (!seen.has(id)) {
                marker.remove();
                this.markers.delete(id);
            }
        });

        if (this.hasCounterTarget) {
            this.counterTarget.textContent = `${rows.length.toLocaleString()} drop${rows.length === 1 ? '' : 's'} in view`;
        }
    }

    restoreView() {
        try {
            const view = JSON.parse(localStorage.getItem(VIEW_STORAGE_KEY) || 'null');
            if (view && Number.isFinite(view.lat) && Number.isFinite(view.lng) && Number.isFinite(view.zoom)) {
                this.map.setView([view.lat, view.lng], view.zoom, { animate: false });
            }
        } catch {
            localStorage.removeItem(VIEW_STORAGE_KEY);
        }
    }

    saveView() {
        const center = this.map.getCenter();
        localStorage.setItem(VIEW_STORAGE_KEY, JSON.stringify({ lat: center.lat, lng: center.lng, zoom: this.map.getZoom() }));
    }

    locate() {
        if (!navigator.geolocation) {
            return;
        }
        navigator.geolocation.getCurrentPosition(
            ({ coords }) => this.map?.flyTo([coords.latitude, coords.longitude], 14),
            () => {},
            { enableHighAccuracy: false, timeout: 10000, maximumAge: 300000 },
        );
    }

    // --- Drawer ------------------------------------------------------------

    select(id) {
        if (this.creating) {
            return;
        }
        this.setSelected(id);
        this.openDrawer(`${this.showUrlValue}${id}`);
        const marker = this.markers.get(id);
        if (marker) {
            this.reveal(marker.getLatLng());
        }
    }

    /*
     * Pans the map so a point is not hidden by the drawer: in the top part of the screen above the bottom sheet,
     * or to the right of the side panel.
     */
    reveal(latlng, animate = true) {
        if (!this.map) {
            return;
        }
        const size = this.map.getSize();
        const point = this.map.latLngToContainerPoint(latlng);
        let dx = 0;
        let dy = 0;

        if (MOBILE_QUERY.matches) {
            const sheetTop = size.y * 0.3; // the sheet is at most 70% of the screen high
            const headerBottom = 64;
            dx = point.x - size.x / 2;
            dy = point.y - (headerBottom + sheetTop) / 2;
        } else {
            const panelRight = this.dialogTarget.getBoundingClientRect().width || 448;
            const visibleCenter = panelRight + (size.x - panelRight) / 2;
            if (point.x < panelRight + 40) {
                dx = point.x - visibleCenter;
            }
        }

        if (Math.abs(dx) > 1 || Math.abs(dy) > 1) {
            this.map.panBy([dx, dy], { animate });
        }
    }

    // --- Bottom sheet swipe ---------------------------------------------------

    dragStart(event) {
        if (!MOBILE_QUERY.matches) {
            return;
        }
        const dialog = this.dialogTarget;
        const startY = event.clientY;
        let distance = 0;
        dialog.style.transition = 'none';
        this.handleTarget.setPointerCapture?.(event.pointerId);

        const move = (e) => {
            distance = Math.max(0, e.clientY - startY);
            dialog.style.transform = `translateY(${distance}px)`;
        };
        const end = () => {
            window.removeEventListener('pointermove', move);
            window.removeEventListener('pointerup', end);
            window.removeEventListener('pointercancel', end);
            dialog.style.transition = '';

            if (distance > SWIPE_CLOSE_DISTANCE) {
                // Slide out from where the finger left it, then close.
                dialog.style.transform = 'translateY(100%)';
                dialog.addEventListener('transitionend', () => {
                    dialog.style.transform = '';
                    this.closeDrawer();
                }, { once: true });
                setTimeout(() => {
                    if (dialog.style.transform) {
                        dialog.style.transform = '';
                        this.closeDrawer();
                    }
                }, 400);
            } else {
                dialog.style.transform = '';
            }
        };

        window.addEventListener('pointermove', move);
        window.addEventListener('pointerup', end);
        window.addEventListener('pointercancel', end);
    }

    setSelected(id) {
        const previous = this.markers.get(this.selectedIdValue);
        previous?.setStyle(this.markerStyle(previous.options.status, false));
        this.selectedIdValue = id || 0;
        const current = this.markers.get(this.selectedIdValue);
        if (current) {
            current.setStyle(this.markerStyle(current.options.status, true));
            current.bringToFront();
        }
    }

    openDrawer(url, { push = true } = {}) {
        if (push && window.location.pathname !== url) {
            window.history.pushState({ drawer: url }, '', url);
        }
        if (this.frameTarget.getAttribute('src') === url) {
            this.frameTarget.reload();
        } else {
            this.frameTarget.src = url;
        }

        const dialog = this.dialogTarget;
        dialog.removeAttribute('data-closing');
        if (!dialog.open) {
            // Non-modal: the map stays usable while the drawer is open.
            dialog.show();
        }
    }

    closeDrawer() {
        if (this.dialogTarget.open) {
            this.dialogTarget.close();
        }
    }

    drawerClosed() {
        this.stopCreating();
        this.setSelected(0);
        if (window.location.pathname !== this.homeUrlValue) {
            window.history.pushState({}, '', this.homeUrlValue);
        }
    }

    popState() {
        const path = window.location.pathname;
        const match = path.match(/^\/d\/(\d+)$/);
        if (match) {
            this.setSelected(Number(match[1]));
            this.openDrawer(path, { push: false });
        } else if (path === this.newUrlValue) {
            this.openDrawer(path, { push: false });
        } else {
            this.closeDrawer();
        }
    }

    frameLoaded(event) {
        if (event.target !== this.frameTarget) {
            return;
        }
        const frame = this.frameTarget;
        const id = Number(frame.querySelector('[data-deaddrop-id]')?.dataset.deaddropId || frame.dataset.deaddropId || 0);
        const isForm = frame.querySelector('[data-pick]') !== null;

        if (isForm) {
            this.startPicking();
        } else {
            this.stopCreating();
        }

        if (id) {
            const url = `${this.showUrlValue}${id}`;
            if (window.location.pathname !== url) {
                window.history.replaceState({ drawer: url }, '', url);
            }
            this.setSelected(id);
            // A drop was added or its status changed: refresh the dots.
            this.fetchMarkers();
        }
    }

    async copyPosition(event) {
        const button = event.currentTarget;
        await navigator.clipboard?.writeText(button.dataset.position);
        const label = button.lastChild;
        const original = label.textContent;
        label.textContent = ' Copied';
        setTimeout(() => (label.textContent = original), 1500);
    }

    // --- Adding a drop -----------------------------------------------------

    startCreating() {
        this.setSelected(0);
        this.openDrawer(this.newUrlValue);
    }

    startPicking() {
        this.creating = true;
        this.mapTarget.style.cursor = 'crosshair';
        this.pickInputs().forEach((input) => {
            input.addEventListener('change', this.onPickInputChange ??= () => this.syncPickFromInputs());
        });
        this.syncPickFromInputs();
    }

    stopCreating() {
        this.creating = false;
        if (this.mapTarget) {
            this.mapTarget.style.cursor = '';
        }
        this.pickMarker?.remove();
        this.pickMarker = null;
    }

    pickInputs() {
        return [
            this.frameTarget.querySelector('[data-pick="latitude"]'),
            this.frameTarget.querySelector('[data-pick="longitude"]'),
        ].filter(Boolean);
    }

    mapClicked(event) {
        if (!this.creating) {
            return;
        }
        this.placePick(event.latlng);
    }

    placePick(latlng) {
        const wrapped = latlng.wrap();
        const [lat, lng] = this.pickInputs();
        if (!lat || !lng) {
            return;
        }
        lat.value = wrapped.lat.toFixed(7);
        lng.value = wrapped.lng.toFixed(7);
        this.syncPickFromInputs();
    }

    syncPickFromInputs() {
        const [lat, lng] = this.pickInputs().map((input) => parseFloat(input.value));
        if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
            return;
        }
        if (!this.pickMarker) {
            this.pickMarker = this.L.marker([lat, lng], {
                draggable: true,
                autoPan: true,
                icon: this.L.divIcon({
                    className: '',
                    html: '<span class="block size-5 -translate-y-1 rounded-full border-4 border-background bg-foreground shadow-lg ring-2 ring-foreground"></span>',
                    iconSize: [20, 20],
                    iconAnchor: [10, 10],
                }),
            }).addTo(this.map);
            this.pickMarker.on('dragend', () => this.placePick(this.pickMarker.getLatLng()));
        } else {
            this.pickMarker.setLatLng([lat, lng]);
        }
    }
}
