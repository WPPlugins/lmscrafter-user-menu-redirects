/*!
 * Help screen: open topics without a reload, and search every topic.
 */
(function () {
    'use strict';

    var root = document.querySelector('.lra-help');
    var links = Array.prototype.slice.call(root.querySelectorAll('nav a'));
    var search = root.querySelector('input[type="search"]');

    function open(link) {
        links.forEach(function (other) {
            var active = other === link;
            document.getElementById('lmsc-help-' + other.dataset.topic).hidden = !active;
            if (active) { other.setAttribute('aria-current', 'page'); } else { other.removeAttribute('aria-current'); }
        });
    }

    root.addEventListener('click', function (event) {
        var target = event.target.closest('a');
        var link = target && links.filter(function (other) { return other.href === target.href; })[0];
        if (!link || event.metaKey || event.ctrlKey || event.shiftKey) { return; }
        event.preventDefault();
        open(link);
        window.history.pushState(null, '', link.href);
        window.scrollTo(0, 0);
    });
    window.addEventListener('popstate', function () {
        open(links.filter(function (link) { return link.href === window.location.href; })[0] || links[0]);
    });

    search.addEventListener('input', function () {
        var words = search.value.trim().toLowerCase();
        links.forEach(function (link) {
            var text = document.getElementById('lmsc-help-' + link.dataset.topic).textContent.toLowerCase();
            link.hidden = words !== '' && text.indexOf(words) === -1;
        });
        root.querySelector('[data-no-results]').hidden = links.some(function (link) { return !link.hidden; });
    });
}());
