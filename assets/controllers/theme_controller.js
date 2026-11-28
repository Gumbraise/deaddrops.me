import { Controller } from '@hotwired/stimulus';

/*
 * Toggles the "dark" class on <html> and remembers the choice.
 * The initial theme is applied by an inline script in base.html.twig, before the first paint.
 */
export default class extends Controller {
    toggle() {
        const dark = !document.documentElement.classList.contains('dark');
        document.documentElement.classList.toggle('dark', dark);
        localStorage.setItem('theme', dark ? 'dark' : 'light');
    }
}
