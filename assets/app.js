import './stimulus_bootstrap.js';
import './styles/app.css';
import { StreamActions, visit } from '@hotwired/turbo';

// <turbo-stream action="redirect" url="..."> visits a page, used to leave the modal (see ModalRedirectListener)
StreamActions.redirect = function () {
    visit(this.getAttribute('url'), { action: 'replace' });
};
