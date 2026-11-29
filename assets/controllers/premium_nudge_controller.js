import { Controller } from '@hotwired/stimulus';

/*
 * Opens the Premium subscription in the modal once a day, a few seconds after a member who is not subscribed
 * comes back to the map. The element is the link to the subscription.
 */
export default class extends Controller {
    static values = { key: String, delay: { type: Number, default: 4000 } };

    connect() {
        const today = new Date().toISOString().slice(0, 10);
        try {
            if (localStorage.getItem(this.keyValue) === today) {
                return;
            }
        } catch {
            return;
        }

        this.timer = setTimeout(() => {
            // Not over something the member is doing: an open modal or drop panel, or a form being filled.
            if (document.querySelector('dialog[open]') || document.activeElement?.matches('input, textarea, select')) {
                return;
            }
            try {
                localStorage.setItem(this.keyValue, today);
            } catch {
                return;
            }
            this.element.click();
        }, this.delayValue);
    }

    disconnect() {
        clearTimeout(this.timer);
    }
}
