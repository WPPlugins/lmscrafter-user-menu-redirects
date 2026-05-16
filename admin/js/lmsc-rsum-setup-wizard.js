/*!
 * Setup Wizard logic — v4.1.0
 * Step navigation, conditional fields, AJAX save, redirect test, finish.
 */
(function ($) {
    'use strict';

    var W = window.lmscRsumWizard || {};

    var state = {
        currentStep: 1,
        goals: []
    };

    /* ── Step navigation ─────────────────────────────────────────── */

    function showStep(n) {
        $('.lmsc-wizard-step').attr('hidden', true);
        $('.lmsc-wizard-step[data-step="' + n + '"]').removeAttr('hidden');
        $('.lmsc-wizard-progress li').each(function () {
            var s = parseInt($(this).data('step'), 10);
            $(this).toggleClass('active', s === n);
            $(this).toggleClass('done', s < n);
        });
        state.currentStep = n;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    /* ── Step 1 → Step 2: collect goals, reveal matching blocks ──── */

    function collectGoals() {
        state.goals = $('#lmsc-wizard-goals input[type=checkbox]:checked').map(function () {
            return $(this).val();
        }).get();
    }

    function applyGoalsToStep2() {
        var $blocks = $('.lmsc-wizard-block');
        $blocks.attr('hidden', true);
        if (!state.goals.length) {
            $('.lmsc-wizard-no-goals').removeAttr('hidden');
            return;
        }
        $('.lmsc-wizard-no-goals').attr('hidden', true);
        state.goals.forEach(function (g) {
            $('.lmsc-wizard-block[data-goal="' + g + '"]').removeAttr('hidden');
        });
        applyConditionalUrlFields();
    }

    function applyConditionalUrlFields() {
        $('.lmsc-wizard-url-field').each(function () {
            var when = $(this).data('show-when') || '';
            var parts = when.split('=');
            if (parts.length !== 2) return;
            var name = parts[0], val = parts[1];
            var $radios = $('input[name="' + name + '"]');
            var $self = $(this);
            function update() {
                var current = $radios.filter(':checked').val();
                $self.toggle(current === val);
            }
            $radios.off('change.wizard').on('change.wizard', update);
            update();
        });
    }

    /* ── Step 1 checkbox visual feedback ─────────────────────────── */

    $(document).on('change', '#lmsc-wizard-goals input[type=checkbox]', function () {
        $(this).closest('.lmsc-wizard-goal').toggleClass('is-checked', this.checked);
    });

    /* ── Buttons ─────────────────────────────────────────────────── */

    $(document).on('click', '.lmsc-wizard-next', function () {
        var goto = parseInt($(this).data('goto'), 10);
        if (state.currentStep === 1) {
            collectGoals();
            persistStateAsync(); // fire-and-forget — keeps refresh-safe
            applyGoalsToStep2();
        }
        showStep(goto);
    });

    $(document).on('click', '.lmsc-wizard-back', function () {
        var goto = parseInt($(this).data('goto'), 10);
        showStep(goto);
    });

    $(document).on('click', '.lmsc-wizard-save-and-next', function () {
        var $btn = $(this);
        var goto = parseInt($btn.data('goto'), 10);
        var origLabel = $btn.html();
        $btn.prop('disabled', true).html(W.i18n.saving);

        saveOptions().then(function () {
            $btn.prop('disabled', false).html(origLabel);
            showStep(goto);
        }, function (err) {
            $btn.prop('disabled', false).html(origLabel);
            alert((err && err.message) ? err.message : W.i18n.saveError);
        });
    });

    /* ── Step 2 AJAX save ────────────────────────────────────────── */

    function buildPayload() {
        var payload = {};

        if (state.goals.indexOf('login_redirect') !== -1) {
            payload.login_redirect_type = $('input[name=login_redirect_type]:checked').val() || 'custom';
            payload.login_redirect = $('input[name=login_redirect]').val() || '';
        }
        if (state.goals.indexOf('logout_redirect') !== -1) {
            payload.logout_redirect_type = $('input[name=logout_redirect_type]:checked').val() || 'home';
            payload.logout_redirect = $('input[name=logout_redirect]').val() || '';
        }
        if (state.goals.indexOf('hide_admin_bar') !== -1) {
            payload.hide_admin_bar_enabled = 1;
            payload.hide_admin_bar_roles = $('input[name="hide_admin_bar_roles[]"]:checked').map(function () {
                return $(this).val();
            }).get();
        }
        // menu_links has no settings to save — it's an instructional block.

        return payload;
    }

    function saveOptions() {
        return $.ajax({
            url: W.ajaxUrl,
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'lmsc_rsum_wizard_save',
                nonce: W.nonce,
                payload: buildPayload()
            }
        });
    }

    function persistStateAsync() {
        $.ajax({
            url: W.ajaxUrl,
            type: 'POST',
            data: {
                action: 'lmsc_rsum_wizard_save_state',
                nonce: W.nonce,
                goals: state.goals
            }
        });
    }

    /* ── Step 3 test ─────────────────────────────────────────────── */

    $(document).on('click', '#lmsc-wizard-test-btn', function () {
        var $btn = $(this);
        var $result = $('#lmsc-wizard-test-result');
        var username = ($('#lmsc-wizard-test-username').val() || '').trim();
        var mode = $('input[name="lmsc-wizard-test-mode"]:checked').val() || 'login';

        if (!username) {
            $result.removeAttr('hidden').addClass('is-error').text(W.i18n.testError);
            return;
        }

        var orig = $btn.html();
        $btn.prop('disabled', true).html(W.i18n.testing);

        $.ajax({
            url: W.ajaxUrl,
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'lmsc_rsum_test_redirect',
                nonce: W.adminNonce,
                username: username,
                mode: mode
            }
        }).then(function (resp) {
            $btn.prop('disabled', false).html(orig);
            if (!resp || !resp.success) {
                $result.removeAttr('hidden').addClass('is-error').text((resp && resp.data && resp.data.message) || W.i18n.testError);
                return;
            }
            renderTestResult(resp.data);
        }, function () {
            $btn.prop('disabled', false).html(orig);
            $result.removeAttr('hidden').addClass('is-error').text(W.i18n.testError);
        });
    });

    function renderTestResult(data) {
        var $r = $('#lmsc-wizard-test-result');
        $r.removeClass('is-error').removeAttr('hidden').empty();

        if (data.matched) {
            var matchedDetail = $('<div>').text(data.matched.detail || '').html();
            $('<h4>').text('Would redirect to:').appendTo($r);
            $('<p>').css({margin:'0 0 12px',fontFamily:'monospace'}).html(matchedDetail).appendTo($r);
        }

        $('<h4>').text('Evaluation chain:').appendTo($r);
        var $ul = $('<ul>').appendTo($r);
        (data.steps || []).forEach(function (s) {
            var prefix = s.status === 'match' ? '✓ ' : '— ';
            var cls = s.status === 'match' ? 'step-match' : 'step-skip';
            $('<li>').addClass(cls).text(prefix + s.label + ': ' + (s.detail || '')).appendTo($ul);
        });
    }

    /* ── Step 4: finish saves nothing new (already saved at step 2),
        but we still hit the save endpoint with an empty payload so the
        "completed" flag and state cleanup happen even if the user
        clicked Skip on step 2. ──────────────────────────────────── */

    $(document).on('click', '.lmsc-wizard-step-3 .lmsc-wizard-next[data-goto="4"]', function () {
        $.ajax({
            url: W.ajaxUrl,
            type: 'POST',
            data: {
                action: 'lmsc_rsum_wizard_save',
                nonce: W.nonce,
                payload: {}
            }
        });
    });

})(jQuery);
