/*!
 * Account dropdown: touch, keyboard, and screen edges. Opening on hover is CSS.
 */
(function () {
    'use strict';

    var pointer = '';
    document.addEventListener('pointerdown', function (event) { pointer = event.pointerType; }, true);

    function setUp(item) {
        var link = item.querySelector(':scope > a');
        var menu = item.querySelector(':scope > .rsum-dropdown-menu');
        if (!link || !menu) { return; }

        /** Keep the menu on screen, and inside a phone menu open it in place. */
        function place() {
            var inline = window.innerWidth <= 782 && item.offsetWidth > window.innerWidth / 2;
            menu.classList.toggle('is-inline', inline);
            menu.style.marginRight = '';
            if (!inline) {
                var left = menu.getBoundingClientRect().left;
                if (left < 8) { menu.style.marginRight = Math.floor(left - 8) + 'px'; }
            }
        }

        function toggle(open) {
            item.classList.toggle('rsum-dropdown-open', open);
            link.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) { place(); }
        }

        item.setAttribute('data-lmsc-ready', '');
        link.setAttribute('aria-haspopup', 'true');
        toggle(false);
        place();

        link.addEventListener('click', function (event) {
            // A mouse already opened the menu by hovering, so its click follows
            // the link. event.detail is 0 when the keyboard activates a link.
            var usesMouse = pointer === 'mouse' && event.detail > 0;
            if (usesMouse && link.getAttribute('href') !== '#') { return; }
            event.preventDefault();
            toggle(!item.classList.contains('rsum-dropdown-open'));
        });
        item.addEventListener('mouseenter', place);
        item.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && item.classList.contains('rsum-dropdown-open')) {
                toggle(false);
                link.focus();
            }
        });
        item.addEventListener('focusout', function (event) {
            if (event.relatedTarget && !item.contains(event.relatedTarget)) { toggle(false); }
        });
        document.addEventListener('click', function (event) {
            if (!item.contains(event.target)) { toggle(false); }
        });
    }

    document.querySelectorAll('.rsum-has-dropdown').forEach(setUp);
})();
