import { Controller } from '@hotwired/stimulus';

const STORAGE_KEY = 'analytics-consent';
const MONTH = 30 * 24 * 60 * 60 * 1000;
// How long a choice is kept before asking again
const VALIDITY = { granted: 13 * MONTH, denied: 6 * MONTH };

/*
 * Asks for consent to Google Analytics and loads it only once given.
 * Page views are sent at each Turbo visit. Any [data-analytics-consent-open] element reopens the banner.
 */
export default class extends Controller {
    static targets = ['banner'];
    static values = { measurementId: String };

    connect() {
        this.onOpen = (event) => {
            if (!event.target.closest('[data-analytics-consent-open]')) return;
            event.preventDefault();
            this.bannerTarget.hidden = false;
        };
        this.onVisit = () => this.pageView();
        document.addEventListener('click', this.onOpen);
        document.addEventListener('turbo:load', this.onVisit);

        const choice = this.storedChoice();
        if (choice === 'granted') this.load();
        this.bannerTarget.hidden = choice !== null;
    }

    disconnect() {
        document.removeEventListener('click', this.onOpen);
        document.removeEventListener('turbo:load', this.onVisit);
    }

    accept() {
        this.store('granted');
        this.load();
        window.gtag('consent', 'update', { analytics_storage: 'granted' });
    }

    decline() {
        this.store('denied');
        if (window.gtag) {
            window.gtag('consent', 'update', { analytics_storage: 'denied' });
            this.deleteCookies();
        }
    }

    load() {
        if (window.gtag) return;
        window.dataLayer = window.dataLayer || [];
        window.gtag = function gtag() {
            window.dataLayer.push(arguments);
        };
        window.gtag('consent', 'default', {
            analytics_storage: 'granted',
            ad_storage: 'denied',
            ad_user_data: 'denied',
            ad_personalization: 'denied',
        });
        window.gtag('js', new Date());
        // Page views are sent by hand: Turbo visits do not reload the page
        window.gtag('config', this.measurementIdValue, { send_page_view: false, allow_google_signals: false, allow_ad_personalization_signals: false });

        const script = document.createElement('script');
        script.async = true;
        script.src = `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(this.measurementIdValue)}`;
        document.head.appendChild(script);

        this.pageView();
    }

    pageView() {
        if (!window.gtag || this.storedChoice() !== 'granted' || this.lastPage === location.href) return;
        this.lastPage = location.href;
        window.gtag('event', 'page_view', { page_location: location.href, page_title: document.title });
    }

    storedChoice() {
        try {
            const { value, at } = JSON.parse(localStorage.getItem(STORAGE_KEY));
            return Date.now() - at < VALIDITY[value] ? value : null;
        } catch {
            return null;
        }
    }

    store(value) {
        localStorage.setItem(STORAGE_KEY, JSON.stringify({ value, at: Date.now() }));
        this.bannerTarget.hidden = true;
    }

    deleteCookies() {
        const domains = ['', location.hostname, `.${location.hostname.split('.').slice(-2).join('.')}`];
        for (const cookie of document.cookie.split(';')) {
            const name = cookie.split('=')[0].trim();
            if (!name.startsWith('_ga')) continue;
            for (const domain of domains) {
                document.cookie = `${name}=; Max-Age=0; path=/${domain ? `; domain=${domain}` : ''}`;
            }
        }
    }
}
