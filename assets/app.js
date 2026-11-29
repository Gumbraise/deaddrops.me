import './stimulus_bootstrap.js';
import './styles/app.css';
import { StreamActions, visit } from '@hotwired/turbo';

// <turbo-stream action="redirect" url="..."> visits a page, used to leave the modal (see ModalRedirectListener)
StreamActions.redirect = function () {
    visit(this.getAttribute('url'), { action: 'replace' });
};

// Facebook adds "#_=_" to the URL it sends the user back to after a sign-in
if (window.location.hash === '#_=_') {
    window.history.replaceState(window.history.state, '', window.location.pathname + window.location.search);
}
