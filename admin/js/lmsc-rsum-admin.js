/*!
 * Shared by every LoginRoute screen: requests, the confirmation dialog,
 * dependent fields, unsaved changes, tabs, and copy buttons.
 */
(function ($) {
    'use strict';

    var A = window.lmscRsumAdmin;
    var LR = window.LoginRoute = {};

    /** Create an element with text, so server data is never parsed as HTML. */
    LR.make = function (tag, text, className) {
        var element = document.createElement(tag);
        if (text) { element.textContent = text; }
        if (className) { element.className = className; }
        return element;
    };

    function errorMessage(response) {
        var data = response && response.data;
        return (data && data.message) || (typeof data === 'string' && data) || A.i18n.failed;
    }

    /** POST to admin-ajax.php. done() gets the data, fail() gets a message. */
    LR.post = function (action, data, done, fail) {
        return $.post(A.ajaxUrl, $.extend({ action: action, nonce: A.nonce }, data))
            .done(function (response) {
                if (response && response.success) { done(response.data); } else { fail(errorMessage(response)); }
            })
            .fail(function (xhr, status) {
                if (status !== 'abort') { fail(errorMessage(xhr.responseJSON)); }
            });
    };

    /** Show a message at the top of a card. It is an error unless the type says otherwise. */
    LR.notice = function (card, message, type) {
        var old = card.querySelector('.lra-ajax-notice');
        if (old) { old.remove(); }
        var notice = LR.make('div', '', 'notice notice-' + (type || 'error') + ' inline lra-ajax-notice');
        notice.setAttribute('role', 'alert');
        notice.appendChild(LR.make('p', message));
        var head = card.querySelector('.lra-head');
        if (head) { head.after(notice); } else { card.prepend(notice); }
    };

    /** Ask first. ask({title, message, confirm, danger}) resolves to true or false. */
    LR.ask = function (options) {
        var dialog = LR.make('dialog', '', 'lra-dialog');
        dialog.setAttribute('aria-labelledby', 'lra-dialog-title');
        dialog.innerHTML = '<form method="dialog"><h2 id="lra-dialog-title"></h2><p></p><div class="lra-actions">'
            + '<button class="lra-button" value="cancel" autofocus></button><button class="lra-button" value="ok"></button></div></form>';
        dialog.querySelector('h2').textContent = options.title;
        dialog.querySelector('p').textContent = options.message;
        dialog.querySelector('[value="cancel"]').textContent = A.i18n.cancel;
        var ok = dialog.querySelector('[value="ok"]');
        ok.textContent = options.confirm;
        ok.classList.add(options.danger === false ? 'is-primary' : 'is-danger-solid');
        document.body.appendChild(dialog);
        dialog.showModal();
        return new Promise(function (resolve) {
            dialog.addEventListener('close', function () {
                var confirmed = dialog.returnValue === 'ok';
                dialog.remove();
                resolve(confirmed);
            });
        });
    };

    /** Ask, run, then reload so the page shows the stored state. */
    LR.askAndRun = function (button, question, action, data) {
        LR.ask(question).then(function (confirmed) {
            if (!confirmed) { return; }
            var label = button.textContent;
            button.disabled = true;
            button.textContent = A.i18n.working;
            LR.post(action, data, function () {
                window.location.reload();
            }, function (message) {
                button.disabled = false;
                button.textContent = label;
                LR.notice(button.closest('.lra-card'), message);
            });
        });
    };

    /* Settings forms */
    document.querySelectorAll('form[data-settings]').forEach(function (form) {
        var status = form.querySelector('[data-unsaved]');

        function value(key) {
            var field = form.elements['lmsc_rsum_options[' + key + ']'];
            if (!field) { return ''; }
            return field.type === 'checkbox' ? (field.checked ? '1' : '') : field.value;
        }
        function showDependents() {
            form.querySelectorAll('[data-depends]').forEach(function (element) {
                element.hidden = element.dataset.values.split(' ').indexOf(value(element.dataset.depends)) === -1;
            });
        }
        function changed() {
            if (status && !status.classList.contains('is-unsaved')) {
                status.textContent = status.dataset.unsaved;
                status.classList.add('is-unsaved');
            }
            showDependents();
        }
        form.addEventListener('input', changed);
        form.addEventListener('change', changed);
        form.addEventListener('lra:changed', changed);
        showDependents();
    });

    /* Tabs: arrow keys move between them, as in every other tab list. */
    document.querySelectorAll('.lra [role="tablist"]').forEach(function (list) {
        var tabs = Array.prototype.slice.call(list.querySelectorAll('[role="tab"]'));
        function open(tab, focus) {
            tabs.forEach(function (other) {
                var active = other === tab;
                other.setAttribute('aria-selected', active ? 'true' : 'false');
                other.tabIndex = active ? 0 : -1;
                document.getElementById(other.getAttribute('aria-controls')).hidden = !active;
            });
            if (focus) { tab.focus(); }
        }
        tabs.forEach(function (tab, index) {
            tab.addEventListener('click', function () { open(tab); });
            tab.addEventListener('keydown', function (event) {
                var step = { ArrowRight: 1, ArrowLeft: -1 }[event.key];
                if (step) {
                    event.preventDefault();
                    open(tabs[(index + step + tabs.length) % tabs.length], true);
                }
            });
        });
    });

    /* Copy buttons. Clipboard access needs HTTPS; the older command also works on local sites. */
    document.addEventListener('click', function (event) {
        var button = event.target.closest('.lra [data-copy]');
        if (!button) { return; }
        var label = button.querySelector('span') || button;
        var before = label.textContent;
        var done = function () {
            label.textContent = A.i18n.copied;
            setTimeout(function () { label.textContent = before; }, 1500);
        };
        if (navigator.clipboard) {
            navigator.clipboard.writeText(button.dataset.copy).then(done, function () {});
            return;
        }
        var field = LR.make('textarea');
        field.value = button.dataset.copy;
        document.body.appendChild(field);
        field.select();
        document.execCommand('copy');
        field.remove();
        button.focus();
        done();
    });

    /* On a phone the tabs scroll sideways, so bring the open one into view. */
    var tab = document.querySelector('.lra-tabs [aria-current]');
    if (tab && tab.parentNode.scrollWidth > tab.parentNode.clientWidth) {
        tab.scrollIntoView({ block: 'nearest', inline: 'center' });
    }

    /* Dropdowns that open another view */
    document.querySelectorAll('.lra select[data-submit]').forEach(function (select) {
        select.addEventListener('change', function () { select.form.submit(); });
    });
}(jQuery));
