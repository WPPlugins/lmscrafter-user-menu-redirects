/*!
 * Redirects screen: switches, order, search, several rules at once, and the
 * tester.
 */
(function ($, LR) {
    'use strict';

    var R = window.lmscRsumRules;
    var A = window.lmscRsumAdmin;
    var card = document.getElementById('lmsc-rules');
    var list = document.getElementById('lmsc-rules-form');

    /* Rule list */
    if (list) {
        var body = list.querySelector('tbody');
        var rows = function () { return Array.prototype.slice.call(body.children); };

        list.addEventListener('change', function (event) {
            if (!event.target.matches('[data-rule-switch]')) { return; }
            var input = event.target;
            var on = input.checked;
            input.disabled = true;
            LR.post('lmsc_rsum_rule_toggle', { nonce: R.nonce, rule_id: input.closest('tr').dataset.rule, enabled: on ? 1 : 0 }, function () {
            }, function (message) {
                input.checked = !on;
                LR.notice(card, message);
            }).always(function () { input.disabled = false; });
        });

        /** Store the visible order. undo() puts the rows back if that fails. */
        var saveOrder = function (undo) {
            var number = function () {
                rows().forEach(function (row, index) { row.querySelector('[data-position]').textContent = index + 1; });
            };
            number();
            LR.post('lmsc_rsum_rule_reorder', { nonce: R.nonce, order: rows().map(function (row) { return row.dataset.rule; }) }, function () {}, function (message) {
                undo();
                number();
                LR.notice(card, message || R.i18n.reorderError);
            });
        };

        list.addEventListener('keydown', function (event) {
            var grip = event.target.closest('.lra-grip');
            if (!grip) { return; }
            var row = grip.closest('tr');
            var other = { ArrowUp: row.previousElementSibling, ArrowDown: row.nextElementSibling }[event.key];
            if (!other) { return; }
            event.preventDefault();
            var move = function (down) { if (down) { other.after(row); } else { other.before(row); } };
            var down = event.key === 'ArrowDown';
            move(down);
            grip.focus();
            saveOrder(function () { move(!down); });
        });

        if (body.children.length > 1) {
            $(body).sortable({
                items: '> tr',
                handle: '.lra-grip',
                cancel: '',
                axis: 'y',
                placeholder: 'lra-drop-here',
                helper: function (event, $row) {
                    // Keep column widths while the row is out of the table.
                    $row.children().each(function () { $(this).width($(this).width()); });
                    return $row;
                },
                stop: function (event, ui) { ui.item.children().css('width', ''); },
                update: function () { saveOrder(function () { $(body).sortable('cancel'); }); }
            });
        }

        var search = document.getElementById('lmsc-rules-search');
        if (search) {
            search.addEventListener('input', function () {
                var words = search.value.trim().toLowerCase();
                var found = 0;
                rows().forEach(function (row) {
                    row.hidden = words !== '' && row.textContent.toLowerCase().indexOf(words) === -1;
                    found += row.hidden ? 0 : 1;
                });
                list.querySelector('[data-no-results]').hidden = found > 0;
                // Order only makes sense while every rule is visible.
                $(body).sortable('option', 'disabled', words !== '');
                list.classList.toggle('is-searching', words !== '');
            });
        }

        var pick = list.querySelector('[data-pick]');
        if (pick) {
            pick.addEventListener('click', function () {
                var open = list.classList.toggle('is-picking');
                pick.textContent = open ? R.i18n.pickDone : R.i18n.pick;
                list.querySelectorAll('.lra-rules-pick').forEach(function (cell) { cell.hidden = !open; });
                list.querySelector('[data-bulk]').hidden = !open;
                list.querySelector('[data-rules-hint]').hidden = open;
                if (!open) { list.querySelectorAll('.lra-rules-pick input').forEach(function (input) { input.checked = false; }); }
            });
            list.querySelector('[data-pick-all]').addEventListener('change', function (event) {
                rows().forEach(function (row) { row.querySelector('[name="rule_ids[]"]').checked = event.target.checked && !row.hidden; });
            });
            list.addEventListener('submit', function (event) {
                var button = event.submitter;
                if (!list.querySelector('[name="rule_ids[]"]:checked')) {
                    event.preventDefault();
                    LR.notice(card, R.i18n.pickFirst);
                    return;
                }
                if (!button || button.value !== 'delete' || button.dataset.confirmed) { return; }
                event.preventDefault();
                LR.ask({ title: R.i18n.bulkDeleteTitle, message: R.i18n.confirmBulk, confirm: R.i18n.deleteSelected }).then(function (confirmed) {
                    if (confirmed) {
                        button.dataset.confirmed = '1';
                        list.requestSubmit(button);
                    }
                });
            });
        }
    }

    /* Tester */
    var test = document.getElementById('lmsc-test-form');
    if (test) {
        var result = document.getElementById('lmsc-test-result');
        var user = document.getElementById('lmsc-test-user');

        test.addEventListener('submit', function (event) {
            event.preventDefault();
            var name = user.value.trim();
            var button = test.querySelector('button');
            result.hidden = false;
            result.textContent = name ? A.i18n.working : R.i18n.enterUsername;
            if (!name) { user.focus(); return; }

            button.disabled = true;
            LR.post('lmsc_rsum_test_redirect', { username: name, mode: document.getElementById('lmsc-test-mode').value }, function (data) {
                var labels = { match: R.i18n.matched, invalid: R.i18n.invalid };
                var answer = LR.make('div', '', 'lra-answer');
                var steps = LR.make('ol', '', 'lra-test-steps');
                answer.appendChild(LR.make('span', R.i18n.wouldRedirect));
                answer.appendChild(LR.make('strong', data.matched.detail));
                data.steps.forEach(function (step) {
                    var item = LR.make('li', '', 'is-' + step.status);
                    item.appendChild(LR.make('strong', labels[step.status] || R.i18n.skipped));
                    item.appendChild(LR.make('span', step.label + (step.detail && step.status !== 'match' ? ': ' + step.detail : '')));
                    steps.appendChild(item);
                });
                result.replaceChildren(answer, steps);
            }, function (message) {
                result.textContent = message;
            }).always(function () { button.disabled = false; });
        });
    }
}(jQuery, window.LoginRoute));
