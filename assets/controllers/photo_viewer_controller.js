import { Controller } from '@hotwired/stimulus';

/*
 * A photo viewer over the page: the pictures of a drop and the photos of its logbook open here instead of a new tab.
 * Left and right (keys, buttons or a swipe) move through the pictures of the same group; Escape, the cross or a
 * click outside the picture close it. Without JavaScript the links still open the picture.
 */
export default class extends Controller {
    static targets = ['dialog', 'image', 'caption', 'counter', 'previous', 'next', 'original', 'item'];

    group = [];
    index = 0;
    touchStart = null;

    open(event) {
        // A new tab or window is the browser's business: only a plain click opens the viewer
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button > 0) {
            return;
        }
        event.preventDefault();

        const link = event.currentTarget;
        this.group = this.itemTargets.filter((item) => item.dataset.photoGroup === link.dataset.photoGroup);
        this.index = Math.max(0, this.group.indexOf(link));
        this.show();
        if (!this.dialogTarget.open) {
            this.dialogTarget.showModal();
        }
    }

    show() {
        const link = this.group[this.index];
        if (!link) {
            return;
        }

        this.imageTarget.src = link.href;
        this.imageTarget.alt = link.dataset.photoCaption ?? '';
        this.captionTarget.textContent = link.dataset.photoCaption ?? '';
        this.originalTarget.href = link.href;
        this.counterTarget.textContent = this.group.length > 1 ? `${this.index + 1} / ${this.group.length}` : '';
        this.previousTarget.hidden = this.nextTarget.hidden = this.group.length < 2;
    }

    previous() {
        this.index = (this.index - 1 + this.group.length) % this.group.length;
        this.show();
    }

    next() {
        this.index = (this.index + 1) % this.group.length;
        this.show();
    }

    close() {
        this.dialogTarget.close();
    }

    /** A click on the dark area around the picture closes the viewer. */
    backdrop(event) {
        if (event.target === this.dialogTarget || event.target.hasAttribute('data-photo-viewer-backdrop')) {
            this.close();
        }
    }

    keydown(event) {
        if (this.group.length < 2) {
            return;
        }
        if (event.key === 'ArrowLeft') {
            this.previous();
        } else if (event.key === 'ArrowRight') {
            this.next();
        }
    }

    pointerDown(event) {
        this.touchStart = event.pointerType === 'mouse' ? null : event.clientX;
    }

    pointerUp(event) {
        if (this.touchStart === null || this.group.length < 2) {
            return;
        }
        const distance = event.clientX - this.touchStart;
        this.touchStart = null;
        if (Math.abs(distance) > 50) {
            distance > 0 ? this.previous() : this.next();
        }
    }

    closed() {
        this.imageTarget.removeAttribute('src');
    }

    disconnect() {
        if (this.hasDialogTarget && this.dialogTarget.open) {
            this.dialogTarget.close();
        }
    }
}
