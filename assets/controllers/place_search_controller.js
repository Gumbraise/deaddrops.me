import { Controller } from '@hotwired/stimulus';

/*
 * City search on the map. Suggestions come from /api/places as you type; picking one dispatches
 * "place-search:select" with the place (latitude, longitude, zoom), which the map flies to.
 *
 * On small screens the search box is hidden behind an icon: expand() shows it over the header, collapse() hides it.
 */
export default class extends Controller {
    static targets = ['box', 'input', 'results'];

    static values = {
        url: String,
        language: { type: String, default: 'en' },
    };

    places = [];
    active = -1;
    timer = null;
    request = null;

    disconnect() {
        clearTimeout(this.timer);
        this.request?.abort();
    }

    search() {
        clearTimeout(this.timer);
        const query = this.inputTarget.value.trim();
        if (query.length < 2) {
            this.request?.abort();
            this.close();

            return;
        }
        this.timer = setTimeout(() => this.fetchPlaces(query), 250);
    }

    async fetchPlaces(query) {
        this.request?.abort();
        this.request = new AbortController();
        this.showMessage('Searching…');

        try {
            const params = new URLSearchParams({ q: query, language: this.languageValue });
            const response = await fetch(`${this.urlValue}?${params}`, {
                headers: { Accept: 'application/json' },
                signal: this.request.signal,
            });
            if (!response.ok) {
                this.showMessage(response.status === 503 ? 'Search is unavailable right now.' : 'Something went wrong.');

                return;
            }
            this.places = await response.json();
            this.render();
        } catch (error) {
            if (error.name !== 'AbortError') {
                this.showMessage('Search is unavailable right now.');
            }
        }
    }

    render() {
        this.active = -1;
        if (this.places.length === 0) {
            this.showMessage('No place found.');

            return;
        }

        const items = this.places.map((place, index) => {
            const item = document.createElement('li');
            item.id = `place-${index}`;
            item.role = 'option';
            item.dataset.index = String(index);
            item.className = 'flex cursor-pointer items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm aria-selected:bg-accent aria-selected:text-accent-foreground hover:bg-accent';

            const flag = document.createElement('span');
            flag.className = 'text-base leading-none';
            flag.textContent = this.flag(place.countryCode);

            const text = document.createElement('span');
            text.className = 'flex min-w-0 flex-col';
            const name = document.createElement('span');
            name.className = 'truncate font-medium';
            name.textContent = place.name;
            const details = document.createElement('span');
            details.className = 'truncate text-xs text-muted-foreground';
            details.textContent = [place.region, place.country].filter(Boolean).join(', ');
            text.append(name, details);

            item.append(flag, text);
            item.addEventListener('mousedown', (event) => event.preventDefault()); // keep the focus in the input
            item.addEventListener('click', () => this.choose(index));

            return item;
        });

        this.resultsTarget.replaceChildren(...items);
        this.open();
    }

    showMessage(message) {
        const item = document.createElement('li');
        item.className = 'px-2.5 py-2 text-sm text-muted-foreground';
        item.textContent = message;
        this.places = [];
        this.resultsTarget.replaceChildren(item);
        this.open();
    }

    keydown(event) {
        if (this.resultsTarget.hidden && event.key !== 'ArrowDown' && event.key !== 'Escape') {
            return;
        }
        switch (event.key) {
            case 'ArrowDown':
                event.preventDefault();
                this.open();
                this.highlight(Math.min(this.active + 1, this.places.length - 1));
                break;
            case 'ArrowUp':
                event.preventDefault();
                this.highlight(Math.max(this.active - 1, 0));
                break;
            case 'Enter':
                if (this.places.length > 0) {
                    event.preventDefault();
                    this.choose(Math.max(this.active, 0));
                }
                break;
            case 'Escape':
                this.collapse();
                this.inputTarget.blur();
                break;
        }
    }

    highlight(index) {
        this.active = index;
        this.resultsTarget.querySelectorAll('[role=option]').forEach((item) => {
            const selected = Number(item.dataset.index) === index;
            item.setAttribute('aria-selected', selected ? 'true' : 'false');
            if (selected) {
                item.scrollIntoView({ block: 'nearest' });
            }
        });
        this.inputTarget.setAttribute('aria-activedescendant', index >= 0 ? `place-${index}` : '');
    }

    choose(index) {
        const place = this.places[index];
        if (!place) {
            return;
        }
        this.inputTarget.value = place.name;
        this.close();
        this.inputTarget.blur();
        this.collapse();
        this.dispatch('select', { detail: place });
    }

    expand() {
        this.boxTarget.dataset.open = '';
        this.inputTarget.focus();
        this.inputTarget.select();
    }

    collapse() {
        delete this.boxTarget.dataset.open;
        this.close();
    }

    open() {
        if (this.resultsTarget.children.length > 0) {
            this.resultsTarget.hidden = false;
            this.inputTarget.setAttribute('aria-expanded', 'true');
        }
    }

    close() {
        this.resultsTarget.hidden = true;
        this.inputTarget.setAttribute('aria-expanded', 'false');
        this.inputTarget.removeAttribute('aria-activedescendant');
    }

    clickOutside(event) {
        if (this.boxTarget.contains(event.target) || event.target.closest?.('[data-action~="place-search#expand"]')) {
            return;
        }
        this.collapse();
    }

    flag(countryCode) {
        if (!/^[A-Z]{2}$/.test(countryCode ?? '')) {
            return '📍';
        }

        return String.fromCodePoint(...[...countryCode].map((letter) => 0x1f1e6 + letter.charCodeAt(0) - 65));
    }
}
