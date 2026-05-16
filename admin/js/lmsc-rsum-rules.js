/*!
 * Rules tab — dynamic value field, inline toggle, drag-drop reorder, autocomplete.
 */
(function ($) {
    'use strict';
    var R = window.lmscRsumRules || {};
    if (!R.ajaxUrl) { return; }

    /* ── Inline enable/disable ────────────────────────────────── */
    $(document).on('click', '.lmsc-rule-toggle', function (e) {
        e.preventDefault();
        var $a = $(this);
        var id = parseInt($a.data('rule-id'), 10);
        var current = $a.data('current') === '1' || $a.data('current') === 1;
        var next = !current;
        $a.text(R.i18n.saving);
        $.post(R.ajaxUrl, {
            action: 'lmsc_rsum_rule_toggle',
            nonce: R.nonce,
            rule_id: id,
            enabled: next ? 1 : 0
        }).done(function (resp) {
            if (resp && resp.success) {
                $a.data('current', next ? '1' : '0').text(next ? 'Disable' : 'Enable');
                var $pill = $a.closest('tr').find('.lmsc-rules-pill');
                $pill.toggleClass('is-enabled', next).toggleClass('is-disabled', !next).text(next ? 'Enabled' : 'Disabled');
            } else {
                alert(R.i18n.saveError);
                $a.text(current ? 'Disable' : 'Enable');
            }
        }).fail(function () { alert(R.i18n.saveError); });
    });

    /* ── Drag-drop reorder ────────────────────────────────────── */
    if ($.fn.sortable) {
        $('.wp-list-table tbody').sortable({
            items: '> tr',
            handle: 'td.column-order',
            placeholder: 'lmsc-rules-row-placeholder',
            helper: function (e, tr) {
                var $orig = tr.children();
                var $help = tr.clone();
                $help.children().each(function (i) { $(this).width($orig.eq(i).width()); });
                return $help;
            },
            stop: function () {
                var order = $('.wp-list-table tbody tr').map(function () {
                    return $(this).find('input[name="rule_ids[]"]').val();
                }).get().filter(Boolean);
                if (!order.length) { return; }
                $.post(R.ajaxUrl, {
                    action: 'lmsc_rsum_rule_reorder',
                    nonce: R.nonce,
                    order: order
                });
            }
        });
    }

    /* ── Dynamic condition value field on the edit screen ─────── */
    var $typeSelect = $('#condition_type');
    if ($typeSelect.length) {
        $typeSelect.on('change', function () {
            var $opt = $typeSelect.find(':selected');
            var vt = $opt.data('value-type') || 'text';
            renderValueField(vt);
        });
        // Initial render in case the autocomplete fields need wiring up after page load.
        attachAutocomplete($('.lmsc-rules-autocomplete'));
    }

    function renderValueField(valueType) {
        var $wrap = $('.lmsc-rules-value-field');
        $wrap.empty();

        if (valueType === 'none') {
            $wrap.append('<em class="lmsc-rules-muted">No value required for this condition.</em>');
            $wrap.append('<input type="hidden" name="condition_value" value="" />');
            return;
        }
        if (valueType === 'email') {
            $wrap.append('<input type="email" name="condition_value" value="" class="regular-text" />');
            return;
        }
        if (valueType === 'select') {
            // Ask the server for the options (so any add-on can provide them).
            $wrap.append('<select name="condition_value" disabled><option>Loading…</option></select>');
            $.post(R.ajaxUrl, {
                action: 'lmsc_rsum_rule_value_options',
                nonce: R.nonce,
                condition_type: $typeSelect.val()
            }).done(function (resp) {
                $wrap.empty();
                if (!resp || !resp.success) {
                    $wrap.append('<input type="text" name="condition_value" class="regular-text" />');
                    return;
                }
                var $sel = $('<select name="condition_value" />');
                var opts = resp.data.options || {};
                if (!Object.keys(opts).length) {
                    $sel.append('<option value="">(no options available)</option>');
                } else {
                    Object.keys(opts).forEach(function (k) {
                        $('<option/>').val(k).text(opts[k]).appendTo($sel);
                    });
                }
                $wrap.append($sel);
            });
            return;
        }
        if (valueType.indexOf('autocomplete_') === 0) {
            var labelMap = {
                'autocomplete_user'         : { placeholder: R.i18n.searchUser,     type: 'user' },
                'autocomplete_product'      : { placeholder: R.i18n.searchProduct,  type: 'product' },
                'autocomplete_course_ld'    : { placeholder: R.i18n.searchCourse,   type: 'course_ld' },
                'autocomplete_course'       : { placeholder: R.i18n.searchCourse,   type: 'course' },
                'autocomplete_edd_download' : { placeholder: R.i18n.searchDownload, type: 'edd_download' }
            };
            var meta = labelMap[valueType] || labelMap.autocomplete_user;
            var $text = $('<input type="text" class="regular-text lmsc-rules-autocomplete" placeholder="' + meta.placeholder + '" data-source="' + valueType + '" />');
            var $hidden = $('<input type="hidden" name="condition_value" value="" />');
            $wrap.append($text).append($hidden);
            attachAutocomplete($text);
            return;
        }
        // default text input
        $wrap.append('<input type="text" name="condition_value" class="regular-text" />');
    }

    function attachAutocomplete($inputs) {
        if (!$inputs.length || !$.fn.autocomplete) { return; }
        $inputs.each(function () {
            var $text = $(this);
            var source = $text.data('source');
            var $hidden = $text.next('input[name=condition_value]');
            $text.autocomplete({
                minLength: 2,
                source: function (request, response) {
                    var action;
                    var extra = {};
                    if (source === 'autocomplete_user')      { action = 'lmsc_rsum_search_users'; }
                    else if (source === 'autocomplete_product') { action = 'lmsc_rsum_search_products'; }
                    else if (source === 'autocomplete_course_ld') { action = 'lmsc_rsum_search_courses'; extra.type = 'sfwd-courses'; }
                    else if (source === 'autocomplete_course') { action = 'lmsc_rsum_search_courses'; extra.type = 'course'; }
                    else if (source === 'autocomplete_edd_download') { action = 'lmsc_rsum_search_edd_downloads'; }
                    else { response([]); return; }

                    $.post(R.ajaxUrl, $.extend({}, extra, {
                        action: action,
                        nonce: R.adminNonce,
                        term: request.term
                    })).done(function (resp) {
                        if (resp && resp.success) { response(resp.data || []); }
                        else { response([]); }
                    });
                },
                select: function (e, ui) {
                    $text.val(ui.item.label);
                    $hidden.val(ui.item.id);
                    return false;
                }
            });
        });
    }

    /* ── Reliable confirmation modal ─────────────────────────────
     *
     * Exposes a single global API: window.lmscConfirm({ ... }) → Promise.
     * Used everywhere we previously called native confirm(). Native confirm
     * inherits browser chrome which doesn't match the plugin's UI; this gives
     * us a consistent BuddyBoss-style sheet on every browser.
     *
     * Also intercepts any link with [data-lmsc-confirm] or .lmsc-confirm-delete
     * so plain server-side links (table row "Delete", Tools "Restore", etc.)
     * get the same dialog automatically.
     */
    function buildModal() {
        if (document.getElementById('lmsc-confirm-root')) {
            return document.getElementById('lmsc-confirm-root');
        }
        var root = document.createElement('div');
        root.id = 'lmsc-confirm-root';
        root.className = 'lmsc-confirm-root';
        root.setAttribute('hidden', '');
        root.innerHTML = ''
            + '<div class="lmsc-confirm-backdrop" data-lmsc-confirm-action="cancel"></div>'
            + '<div class="lmsc-confirm-dialog" role="alertdialog" aria-modal="true" aria-labelledby="lmsc-confirm-title" aria-describedby="lmsc-confirm-message">'
            +   '<div class="lmsc-confirm-icon" aria-hidden="true"><span class="dashicons dashicons-warning"></span></div>'
            +   '<div class="lmsc-confirm-body">'
            +     '<h2 id="lmsc-confirm-title" class="lmsc-confirm-title"></h2>'
            +     '<p id="lmsc-confirm-message" class="lmsc-confirm-message"></p>'
            +   '</div>'
            +   '<div class="lmsc-confirm-actions">'
            +     '<button type="button" class="lmsc-confirm-btn lmsc-confirm-cancel" data-lmsc-confirm-action="cancel"></button>'
            +     '<button type="button" class="lmsc-confirm-btn lmsc-confirm-ok" data-lmsc-confirm-action="ok"></button>'
            +   '</div>'
            + '</div>';
        document.body.appendChild(root);
        return root;
    }

    var lmscConfirmPending = null;
    function lmscConfirm(opts) {
        opts = opts || {};
        var root = buildModal();
        var dialog = root.querySelector('.lmsc-confirm-dialog');
        var title = root.querySelector('.lmsc-confirm-title');
        var msg = root.querySelector('.lmsc-confirm-message');
        var okBtn = root.querySelector('.lmsc-confirm-ok');
        var cancelBtn = root.querySelector('.lmsc-confirm-cancel');
        var icon = root.querySelector('.lmsc-confirm-icon .dashicons');

        title.textContent = opts.title || 'Are you sure?';
        msg.textContent = opts.message || '';
        okBtn.textContent = opts.confirmLabel || 'Confirm';
        cancelBtn.textContent = opts.cancelLabel || 'Cancel';

        var danger = opts.danger !== false; // default to danger styling
        dialog.classList.toggle('is-danger', danger);
        if (icon) icon.className = 'dashicons ' + (danger ? 'dashicons-warning' : 'dashicons-info');

        root.removeAttribute('hidden');
        // next frame so the CSS transition kicks in
        requestAnimationFrame(function () { root.classList.add('is-open'); });
        setTimeout(function () { okBtn.focus(); }, 30);

        return new Promise(function (resolve) {
            lmscConfirmPending = resolve;
        });
    }

    function closeModal(result) {
        var root = document.getElementById('lmsc-confirm-root');
        if (!root) return;
        root.classList.remove('is-open');
        setTimeout(function () { root.setAttribute('hidden', ''); }, 180);
        if (lmscConfirmPending) {
            var r = lmscConfirmPending;
            lmscConfirmPending = null;
            r(result);
        }
    }

    document.addEventListener('click', function (e) {
        var t = e.target.closest('[data-lmsc-confirm-action]');
        if (!t) return;
        e.preventDefault();
        closeModal(t.getAttribute('data-lmsc-confirm-action') === 'ok');
    });
    document.addEventListener('keydown', function (e) {
        var root = document.getElementById('lmsc-confirm-root');
        if (!root || root.hasAttribute('hidden')) return;
        if (e.key === 'Escape') closeModal(false);
        else if (e.key === 'Enter') closeModal(true);
    });

    window.lmscConfirm = lmscConfirm;

    // ── Auto-intercept: any link with [data-lmsc-confirm] or .lmsc-confirm-delete
    // (or the legacy WP row-action ".submitdelete" inside our rules table).
    document.addEventListener('click', function (e) {
        var link = e.target.closest('a[data-lmsc-confirm], a.lmsc-confirm-delete, .lmsc-v5-rules-table a.submitdelete');
        if (!link) return;
        // Don't intercept twice
        if (link.dataset.lmscConfirmHandled === '1') {
            link.dataset.lmscConfirmHandled = '';
            return;
        }
        e.preventDefault();
        var msg = link.getAttribute('data-lmsc-confirm') || link.getAttribute('data-confirm') || 'This action cannot be undone.';
        var title = link.getAttribute('data-lmsc-confirm-title') || 'Delete this rule?';
        var ok = link.getAttribute('data-lmsc-confirm-ok') || 'Delete';
        lmscConfirm({
            title: title,
            message: msg,
            confirmLabel: ok,
            cancelLabel: 'Cancel',
            danger: true
        }).then(function (confirmed) {
            if (!confirmed) return;
            link.dataset.lmscConfirmHandled = '1';
            link.click();
        });
    }, true);

})(jQuery);
