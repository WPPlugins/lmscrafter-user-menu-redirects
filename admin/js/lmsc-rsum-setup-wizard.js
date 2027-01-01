/*!
 * Setup wizard: show the fields of each chosen part, save, and list the result.
 */
(function ($) {
    'use strict';

    var W = window.lmscRsumWizard;
    var form = document.getElementById('lmsc-wizard-form');
    if (!W || !form) { return; }

    var error = form.querySelector('.lmsc-wizard-error');

    function update() {
        form.querySelectorAll('.lmsc-wizard-part').forEach(function (part) {
            part.querySelector('.lmsc-wizard-fields').hidden = !part.querySelector('.lmsc-wizard-switch input').checked;
        });
        form.querySelectorAll('[data-destination]').forEach(function (select) {
            select.nextElementSibling.hidden = select.value !== 'custom';
        });
        error.hidden = true;
    }

    function showError(message, fieldName) {
        error.textContent = message;
        error.hidden = false;
        var field = fieldName && form.querySelector('[name="' + fieldName + '"], [name="' + fieldName + '[]"]');
        if (field) { field.focus(); }
    }

    /** Collect the fields of the chosen parts only, so the rest stays untouched. */
    function collect() {
        var payload = { wizard_goals: [] };
        form.querySelectorAll('.lmsc-wizard-part').forEach(function (part) {
            var goal = part.querySelector('.lmsc-wizard-switch input');
            if (!goal.checked) { return; }
            payload.wizard_goals.push(goal.value);
            part.querySelectorAll('.lmsc-wizard-fields [name]').forEach(function (field) {
                if (field.type !== 'checkbox') {
                    payload[field.name] = field.value;
                } else if (field.checked) {
                    var key = field.name.replace('[]', '');
                    (payload[key] = payload[key] || []).push(field.value);
                }
            });
        });
        return payload;
    }

    function showDone(data) {
        var done = document.getElementById('lmsc-wizard-done');
        var list = done.querySelector('.lmsc-wizard-checks');
        list.replaceChildren.apply(list, data.checks.map(function (check) {
            var item = document.createElement('li');
            var label = document.createElement('strong');
            var detail = document.createElement('span');
            label.textContent = check.label;
            detail.textContent = check.detail;
            item.append(label, detail);
            return item;
        }));
        if (data.menu && data.menu.editor_url) {
            var edit = document.getElementById('lmsc-wizard-edit-menu');
            edit.href = data.menu.editor_url;
            edit.hidden = false;
        }
        form.hidden = true;
        done.hidden = false;
        done.querySelector('h2').focus();
    }

    form.addEventListener('change', update);
    form.addEventListener('submit', function (event) {
        event.preventDefault();
        var button = form.querySelector('[type="submit"]');
        var label = button.textContent;
        var payload = collect();
        if (!payload.wizard_goals.length) { showError(W.i18n.nothing); return; }

        function fail(response) {
            var data = (response && response.data) || {};
            showError(data.message || W.i18n.saveError, data.errors && Object.keys(data.errors)[0]);
        }
        error.hidden = true;
        button.disabled = true;
        button.textContent = W.i18n.saving;
        $.post(W.ajaxUrl, { action: 'lmsc_rsum_wizard_save', nonce: W.nonce, payload: payload })
            .done(function (response) {
                if (response && response.success) { showDone(response.data); } else { fail(response); }
            })
            .fail(function (xhr) { fail(xhr.responseJSON); })
            .always(function () {
                button.disabled = false;
                button.textContent = label;
            });
    });

    update();
})(jQuery);
