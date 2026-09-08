/*!
 * Rules tab — dynamic value field, inline toggle, drag-drop reorder, autocomplete.
 */
(function ($) {
    'use strict';
    var R = window.lmscRsumRules || {};
    if (!R.ajaxUrl) { return; }
    var $rulesForm = $('#lmsc-rules-list-form');

    function showRuleError(message) {
        var $notice = $('.lmsc-rules-ajax-notice');
        if (!$notice.length) {
            $notice = $('<div class="notice notice-error inline lmsc-rules-ajax-notice" role="alert" tabindex="-1"><p></p></div>');
            if ($rulesForm.length) {
                $notice.insertBefore($rulesForm);
            } else {
                $notice.prependTo('.lmsc-v5-card-body').first();
            }
        }
        $notice.find('p').text(message);
        $notice.trigger('focus');
    }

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
                $a.data('current', next ? '1' : '0').text(next ? R.i18n.disable : R.i18n.enable);
                var $pill = $a.closest('tr').find('.lmsc-rules-pill');
                $pill.removeClass('is-incomplete is-draft').toggleClass('is-enabled', next).toggleClass('is-disabled', !next).text(next ? R.i18n.enabled : R.i18n.disabled);
            } else {
                showRuleError((resp && resp.data && resp.data.message) || R.i18n.saveError);
                $a.text(current ? R.i18n.disable : R.i18n.enable);
            }
        }).fail(function (xhr) {
            var resp = xhr && xhr.responseJSON;
            showRuleError((resp && resp.data && resp.data.message) || R.i18n.saveError);
            $a.text(current ? R.i18n.disable : R.i18n.enable);
        });
    });

    /* ── Drag-drop reorder ────────────────────────────────────── */
    var reorderEnabled = String($rulesForm.data('reorder-enabled')) === '1';
    if ($.fn.sortable && reorderEnabled) {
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
                }).done(function (resp) {
                    if (!resp || !resp.success) {
                        alert((resp && resp.data && resp.data.message) || R.i18n.reorderError);
                        window.location.reload();
                        return;
                    }
                    $('.wp-list-table tbody tr').each(function (index) {
                        $(this).find('.lmsc-rules-order-value').text((index + 1) * 10);
                    });
                }).fail(function (xhr) {
                    var resp = xhr && xhr.responseJSON;
                    alert((resp && resp.data && resp.data.message) || R.i18n.reorderError);
                    window.location.reload();
                });
            }
        });
    }

    /* ── Dynamic condition value field on the edit screen ─────── */
    var $typeSelect = $('#condition_type');
    var $valueRow = $('.lmsc-rules-value-row');
    var $valueLabel = $('#lmsc-rules-value-label');
    var $conditionHelp = $('#lmsc-rules-condition-help');
    var $valueHelp = $('#lmsc-rules-value-help');
    if ($typeSelect.length) {
        $typeSelect.on('change', function () {
            var $opt = $typeSelect.find(':selected');
            var vt = $opt.data('value-type') || 'text';
            updateValueGuidance($opt, vt);
            renderValueField(vt, $opt);
            toggleDirectionFields();
        });
        // Initial render in case the autocomplete fields need wiring up after page load.
        var $initialOption = $typeSelect.find(':selected');
        updateValueGuidance($initialOption, $initialOption.data('value-type') || 'text');
        attachAutocomplete($('.lmsc-rules-autocomplete'));
        toggleDirectionFields();
    }

    function updateValueGuidance($option, valueType) {
        var conditionHelp = $option.attr('data-condition-help') || '';
        var valueLabel = $option.attr('data-value-label') || R.i18n.matchDetails;
        var valueHelp = $option.attr('data-value-help') || R.i18n.matchHelp;

        $conditionHelp.text(conditionHelp);
        $valueLabel.text(valueLabel);
        $valueHelp.text(valueHelp);
        $valueRow.prop('hidden', valueType === 'none');
    }

    function toggleDirectionFields() {
        var loginOnly = $typeSelect.val() === 'first_login';
        var $logoutRow = $('.lmsc-rules-logout-row');
        $logoutRow.prop('hidden', loginOnly);
        $logoutRow.find('input[name="logout_url"]').prop('disabled', loginOnly);
        $('.lmsc-rules-login-only-note').prop('hidden', !loginOnly);
    }

    function renderValueField(valueType, $option) {
        var $wrap = $('.lmsc-rules-value-field');
        var placeholder = ($option && $option.attr('data-value-placeholder')) || R.i18n.matchPlaceholder;
        $wrap.attr('aria-busy', 'false').empty();
        $('.lmsc-rules-field-error').remove();

        if (valueType === 'none') {
            $wrap.append($('<em class="lmsc-rules-muted" />').text(R.i18n.noValue));
            $wrap.append('<input type="hidden" name="condition_value" value="" />');
            return;
        }
        if (valueType === 'email') {
            $wrap.append(decorateValueControl($('<input type="email" id="condition_value" name="condition_value" value="" class="regular-text" required />'), placeholder));
            return;
        }
        if (valueType === 'select') {
            // Ask the server for the options (so any add-on can provide them).
            var $loading = decorateValueControl($('<select id="condition_value" name="condition_value" disabled required aria-busy="true" />'), '');
            $loading.append($('<option value="" selected />').text(R.i18n.loadingChoices));
            $wrap.attr('aria-busy', 'true').append($loading);
            $.post(R.ajaxUrl, {
                action: 'lmsc_rsum_rule_value_options',
                nonce: R.nonce,
                condition_type: $typeSelect.val()
            }).done(function (resp) {
                $wrap.attr('aria-busy', 'false').empty();
                if (!resp || !resp.success) {
                    showValueLoadError($wrap);
                    return;
                }
                var $sel = decorateValueControl($('<select id="condition_value" name="condition_value" required />'), '');
                var opts = resp.data.options || {};
                if (!Object.keys(opts).length) {
                    $sel.prop('disabled', true).append($('<option value="" selected />').text(R.i18n.noOptions));
                } else {
                    $sel.append($('<option value="" disabled selected />').text(placeholder));
                    Object.keys(opts).forEach(function (k) {
                        $('<option/>').val(k).text(opts[k]).appendTo($sel);
                    });
                }
                $wrap.append($sel);
            }).fail(function () {
                $wrap.attr('aria-busy', 'false').empty();
                showValueLoadError($wrap);
            });
            return;
        }
        if (valueType.indexOf('autocomplete_') === 0) {
            var labelMap = {
                'autocomplete_user'         : { placeholder: R.i18n.searchUser,     type: 'user' },
                'autocomplete_product'      : { placeholder: R.i18n.searchProduct,  type: 'product' },
                'autocomplete_course_ld'    : { placeholder: R.i18n.searchCourse,   type: 'course_ld' },
                'autocomplete_group_ld'     : { placeholder: R.i18n.searchGroup,    type: 'group_ld' },
                'autocomplete_course'       : { placeholder: R.i18n.searchCourse,   type: 'course' },
                'autocomplete_course_tutor' : { placeholder: R.i18n.searchCourse,   type: 'courses' },
                'autocomplete_course_learnpress': { placeholder: R.i18n.searchCourse, type: 'lp_course' },
                'autocomplete_edd_download' : { placeholder: R.i18n.searchDownload, type: 'edd_download' }
            };
            var meta = labelMap[valueType] || labelMap.autocomplete_user;
            var $text = decorateValueControl($('<input type="text" id="condition_value" class="regular-text lmsc-rules-autocomplete" required />'), placeholder || meta.placeholder)
                .attr('data-source', valueType);
            var $hidden = $('<input type="hidden" name="condition_value" value="" />');
            $wrap.append($text).append($hidden);
            attachAutocomplete($text);
            return;
        }
        // default text input
        $wrap.append(decorateValueControl($('<input type="text" id="condition_value" name="condition_value" class="regular-text" required />'), placeholder));
    }

    function decorateValueControl($control, placeholder) {
        $control.attr({
            'aria-labelledby': 'lmsc-rules-value-label',
            'aria-describedby': 'lmsc-rules-value-help'
        });
        if (placeholder) {
            $control.attr('placeholder', placeholder);
        }
        return $control;
    }

    function showValueLoadError($wrap) {
        $wrap.append(
            $('<p class="lmsc-rules-field-error" role="alert" />').text(R.i18n.loadChoicesError)
        );
    }

    function attachAutocomplete($inputs) {
        if (!$inputs.length || !$.fn.autocomplete) { return; }
        $inputs.each(function () {
            var $text = $(this);
            var source = $text.data('source');
            var $hidden = $text.next('input[name=condition_value]');
            $text.on('input.lmscRuleValue', function () {
                $hidden.val('');
                $text[0].setCustomValidity('');
            });
            $text.autocomplete({
                minLength: 2,
                source: function (request, response) {
                    var action;
                    var extra = {};
                    if (source === 'autocomplete_user')      { action = 'lmsc_rsum_search_users'; }
                    else if (source === 'autocomplete_product') { action = 'lmsc_rsum_search_products'; }
                    else if (source === 'autocomplete_course_ld') { action = 'lmsc_rsum_search_courses'; extra.type = 'sfwd-courses'; }
                    else if (source === 'autocomplete_group_ld') { action = 'lmsc_rsum_search_courses'; extra.type = 'groups'; }
                    else if (source === 'autocomplete_course') { action = 'lmsc_rsum_search_courses'; extra.type = 'course'; }
                    else if (source === 'autocomplete_course_tutor') { action = 'lmsc_rsum_search_courses'; extra.type = 'courses'; }
                    else if (source === 'autocomplete_course_learnpress') { action = 'lmsc_rsum_search_courses'; extra.type = 'lp_course'; }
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
                    $text[0].setCustomValidity('');
                    return false;
                }
            });
        });
    }

    $(document).on('submit', '.lmsc-rules-form', function (e) {
        var invalid = false;
        $(this).find('.lmsc-rules-autocomplete').each(function () {
            var $text = $(this);
            var selectedValue = $text.next('input[name=condition_value]').val();
            if ($text.val().trim() && !selectedValue) {
                this.setCustomValidity(R.i18n.selectValue);
                this.reportValidity();
                invalid = true;
                return false;
            }
            this.setCustomValidity('');
        });
        if (invalid) {
            e.preventDefault();
        }
    });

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

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || form.id !== 'lmsc-rules-list-form' || form.dataset.lmscBulkConfirmed === '1') {
            if (form && form.dataset) {
                form.dataset.lmscBulkConfirmed = '';
            }
            return;
        }

        var topAction = form.querySelector('select[name="action"]');
        var bottomAction = form.querySelector('select[name="action2"]');
        var action = topAction && topAction.value !== '-1' ? topAction.value : (bottomAction ? bottomAction.value : '-1');
        if (action !== 'delete') {
            return;
        }

        e.preventDefault();
        lmscConfirm({
            title: R.i18n.bulkDeleteTitle,
            message: R.i18n.confirmBulk,
            confirmLabel: R.i18n.deleteSelected,
            cancelLabel: R.i18n.cancel,
            danger: true
        }).then(function (confirmed) {
            if (!confirmed) {
                return;
            }
            form.dataset.lmscBulkConfirmed = '1';
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.submit();
            }
        });
    });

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
