/*!
 * Login form: show the typed password, and keep a second click from sending the form twice.
 */
(function () {
    'use strict';

    var text = window.lmscRsumLoginForm || { show: 'Show password', hide: 'Hide password' };

    function prepare() {
        document.querySelectorAll('.lr-login__eye[hidden]').forEach(function (button) { button.hidden = false; });
    }

    document.addEventListener('click', function (event) {
        var button = event.target.closest && event.target.closest('.lr-login__eye');
        if (!button) { return; }
        var input = button.parentNode.querySelector('.lr-login__input');
        var show = 'password' === input.type;
        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-pressed', show ? 'true' : 'false');
        button.setAttribute('aria-label', show ? text.hide : text.show);
        input.focus();
    });

    document.addEventListener('submit', function (event) {
        if (!event.target.matches('.lr-login__form')) { return; }
        var button = event.target.querySelector('.lr-login__button');
        if ('true' === button.getAttribute('aria-busy')) {
            event.preventDefault();
            return;
        }
        event.target.querySelectorAll('.lr-login__input').forEach(function (input) {
            // Browsers only offer to save a password from a password field.
            if ('pwd' === input.name) { input.type = 'password'; }
        });
        button.setAttribute('aria-busy', 'true');
    });

    // The browser's Back button restores the page as it was, busy button included.
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('.lr-login__button[aria-busy]').forEach(function (button) { button.removeAttribute('aria-busy'); });
    });

    if ('loading' === document.readyState) {
        document.addEventListener('DOMContentLoaded', prepare);
    } else {
        prepare();
    }
    // Popups and page builders add forms after the page has loaded.
    document.addEventListener('focusin', function (event) {
        if (event.target.closest && event.target.closest('.lr-login')) { prepare(); }
    });
}());
