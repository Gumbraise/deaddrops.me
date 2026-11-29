import { Controller } from '@hotwired/stimulus';

/*
 * A link that needs the position of the visitor (sort by distance): on click, asks for it and adds "lat" and "lng"
 * to the link before following it. Without a position, the link is followed as is.
 */
export default class extends Controller {
    connect() {
        this.onClick = this.click.bind(this);
        this.element.addEventListener('click', this.onClick, { capture: true });
    }

    disconnect() {
        this.element.removeEventListener('click', this.onClick, { capture: true });
    }

    click(event) {
        const url = new URL(this.element.href, window.location.href);
        if (url.searchParams.has('lat') || !navigator.geolocation) {
            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation();
        const follow = () => {
            this.element.href = url.toString();
            this.element.click();
        };
        navigator.geolocation.getCurrentPosition(
            (position) => {
                url.searchParams.set('lat', position.coords.latitude.toFixed(5));
                url.searchParams.set('lng', position.coords.longitude.toFixed(5));
                follow();
            },
            () => {
                url.searchParams.set('lat', '');
                follow();
            },
            { maximumAge: 300000, timeout: 10000 },
        );
    }
}
