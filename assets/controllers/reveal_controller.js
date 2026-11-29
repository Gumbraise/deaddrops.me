import { Controller } from '@hotwired/stimulus';

/*
 * Shows a hidden part of the page when its button is pressed, and hides the button.
 * Used by the login and sign-up modal: the email form opens below the sign-in buttons of the providers.
 */
export default class extends Controller {
    static targets = ['button', 'content'];

    reveal() {
        this.contentTarget.hidden = false;
        this.buttonTarget.hidden = true;
        this.contentTarget.querySelector('input:not([type=hidden])')?.focus();
    }
}
