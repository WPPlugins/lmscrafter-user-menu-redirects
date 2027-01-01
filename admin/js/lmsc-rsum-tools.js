/*!
 * Tools screen: import from another plugin, the redirect history, and copies
 * of the setup.
 */
(function (LR) {
    'use strict';

    var T = window.lmscRsumTools;
    function byId(id) { return document.getElementById(id); }

    function download(content, filename, type) {
        var link = document.createElement('a');
        link.href = URL.createObjectURL(new Blob([content], { type: type }));
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        link.remove();
        setTimeout(function () { URL.revokeObjectURL(link.href); }, 1000);
    }

    function today() { return new Date().toISOString().slice(0, 10); }

    /* Import from another plugin */
    var importForm = byId('lmsc-import-form');
    if (importForm && importForm.querySelector('[data-import-count]')) {
        var count = function () {
            var ticked = importForm.querySelectorAll('[name="rows[]"]:checked').length;
            importForm.querySelector('[data-import-count]').textContent = ticked;
            importForm.querySelector('[value="import"]').disabled = ticked < 1;
        };
        importForm.addEventListener('change', count);
        count();
    }

    /* Redirect history. It is not printed while nothing was ever recorded. */
    var filter = byId('lmsc-log-filter');
    if (filter) {
        var log = byId('history');
        var rows = log.querySelector('tbody');
        var page = 1;
        var perPage = 20;
        var timer;

        var filters = function () {
            return {
                search: byId('lmsc-log-search').value,
                redirect_type: byId('lmsc-log-type').value,
                date_from: byId('lmsc-log-from').value,
                date_to: byId('lmsc-log-to').value
            };
        };
        var showMessage = function (message) {
            var row = LR.make('tr');
            var cell = LR.make('td', message, 'lra-table-empty');
            cell.colSpan = 5;
            row.appendChild(cell);
            rows.replaceChildren(row);
        };
        var load = function () {
            rows.setAttribute('aria-busy', 'true');
            LR.post('lmsc_rsum_get_redirect_log', Object.assign({ log_page: page }, filters()), function (data) {
                var total = Number(data.total);
                var back = log.querySelector('[data-log-step="-1"]');
                var next = log.querySelector('[data-log-step="1"]');
                byId('lmsc-log-export').disabled = byId('lmsc-log-clear').hidden = data.stats.total_entries < 1;
                back.hidden = next.hidden = total <= perPage;
                back.disabled = page <= 1;
                next.disabled = page >= data.pages;
                log.querySelector('[data-log-range]').textContent = total ? T.i18n.showing
                    .replace('%1$d', (page - 1) * perPage + 1)
                    .replace('%2$d', Math.min(page * perPage, total))
                    .replace('%3$d', total) : '';
                if (!total) { showMessage(T.i18n.noEntries); return; }

                rows.replaceChildren.apply(rows, data.items.map(function (entry) {
                    var row = LR.make('tr');
                    var who = LR.make('th');
                    who.scope = 'row';
                    who.appendChild(LR.make('strong', entry.username));
                    row.append(
                        LR.make('td', entry.when, 'lra-muted'),
                        who,
                        LR.make('td', entry.redirect_type === 'logout' ? T.i18n.logout : T.i18n.login),
                        LR.make('td', entry.rule_detail || entry.rule_type),
                        LR.make('td', entry.destination_url.replace(window.location.origin, '') || '/')
                    );
                    row.lastChild.title = entry.destination_url;
                    return row;
                }));
            }, showMessage).always(function () { rows.removeAttribute('aria-busy'); });
        };
        var reload = function () {
            clearTimeout(timer);
            timer = setTimeout(function () { page = 1; load(); }, 250);
        };

        filter.addEventListener('submit', function (event) { event.preventDefault(); reload(); });
        ['lmsc-log-search', 'lmsc-log-type', 'lmsc-log-from', 'lmsc-log-to'].forEach(function (id) { byId(id).addEventListener('input', reload); });
        log.addEventListener('click', function (event) {
            var step = event.target.closest('[data-log-step]');
            if (step) {
                page += Number(step.dataset.logStep);
                load();
            }
        });
        byId('lmsc-log-export').addEventListener('click', function () {
            LR.post('lmsc_rsum_export_redirect_log', filters(), function (data) {
                // The byte order mark makes Excel read accented names correctly.
                download('\ufeff' + data.csv, 'redirect-history-' + today() + '.csv', 'text/csv;charset=utf-8');
            }, function (message) { LR.notice(log, message); });
        });
        byId('lmsc-log-clear').addEventListener('click', function () {
            LR.askAndRun(this, { title: T.i18n.clearTitle, message: T.i18n.confirmClear, confirm: T.i18n.clear }, 'lmsc_rsum_clear_redirect_log');
        });
        load();
    }

    /* Copies of the setup */
    byId('lmsc-export-download').addEventListener('click', function () {
        download(JSON.stringify(JSON.parse(this.dataset.export), null, 4), 'loginroute-' + today() + '.json', 'application/json');
    });
    byId('lmsc-import-file').addEventListener('change', function () {
        var input = this;
        var label = input.closest('label');
        if (!input.files[0]) { return; }
        input.files[0].text().then(function (text) {
            input.value = '';
            try { JSON.parse(text); } catch (error) { LR.notice(label.closest('.lra-card'), T.i18n.invalidJson); return; }
            LR.ask({ title: T.i18n.importTitle, message: T.i18n.confirmImport, confirm: T.i18n.import }).then(function (confirmed) {
                if (!confirmed) { return; }
                LR.post('lmsc_rsum_import_settings', { _ajax_nonce: T.importNonce, settings: text }, function () {
                    window.location.reload();
                }, function (message) { LR.notice(label.closest('.lra-card'), message); });
            });
        });
    });
    byId('lmsc-reset').addEventListener('click', function () {
        LR.askAndRun(this, { title: T.i18n.resetTitle, message: T.i18n.confirmReset, confirm: T.i18n.reset }, 'lmsc_rsum_reset_settings', { _ajax_nonce: T.resetNonce });
    });
    if (byId('lmsc-restore')) {
        byId('lmsc-restore').addEventListener('click', function () {
            LR.askAndRun(this, { title: T.i18n.restoreTitle, message: T.i18n.confirmRestore, confirm: T.i18n.restore }, 'lmsc_rsum_migration_restore', { nonce: T.restoreNonce });
        });
    }
}(window.LoginRoute));
