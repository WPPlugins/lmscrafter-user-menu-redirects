/*!
 * Setup Wizard logic — goal validation, focused configuration, verified save.
 */
(function ($) {
    'use strict';

    var W = window.lmscRsumWizard || {};
    var state = {
        currentStep: 1,
        goals: [],
        savedResult: null
    };

    function prefersReducedMotion() {
        return typeof window.matchMedia === 'function'
            && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }

    function updateProgress(n) {
        $('.lmsc-wizard-progress li').each(function () {
            var step = parseInt($(this).data('step'), 10);
            $(this).toggleClass('active', step === n);
            $(this).toggleClass('done', step < n);
            if (step === n) {
                $(this).attr('aria-current', 'step');
            } else {
                $(this).removeAttr('aria-current');
            }
        });
    }

    function focusStepHeading(n) {
        var heading = $('.lmsc-wizard-step[data-step="' + n + '"] h2').first().get(0);
        if (!heading) {
            return;
        }

        heading.setAttribute('tabindex', '-1');
        try {
            heading.focus({ preventScroll: true });
        } catch (error) {
            heading.focus();
        }
    }

    function showStep(n, options) {
        var settings = $.extend({ focus: true, scroll: true }, options || {});
        var $steps = $('.lmsc-wizard-step');
        var $nextStep = $('.lmsc-wizard-step[data-step="' + n + '"]');

        if (!$nextStep.length) {
            return;
        }

        $steps.attr({ hidden: true, 'aria-hidden': 'true' });
        $nextStep.removeAttr('hidden aria-hidden');
        updateProgress(n);
        state.currentStep = n;

        if (settings.focus) {
            focusStepHeading(n);
        }
        if (settings.scroll && typeof window.scrollTo === 'function') {
            window.scrollTo({
                top: 0,
                behavior: prefersReducedMotion() ? 'auto' : 'smooth'
            });
        }
    }

    function collectGoals() {
        state.goals = $('#lmsc-wizard-goals input[type=checkbox]:checked').map(function () {
            return $(this).val();
        }).get();
    }

    function hasGoal(goal) {
        return state.goals.indexOf(goal) !== -1;
    }

    function applyGoalsToStep2() {
        $('.lmsc-wizard-block').attr('hidden', true);
        $('.lmsc-wizard-no-goals').attr('hidden', state.goals.length > 0);
        state.goals.forEach(function (goal) {
            $('.lmsc-wizard-block[data-goal="' + goal + '"]').removeAttr('hidden');
        });
        applyConditionalUrlFields();
    }

    function applyConditionalUrlFields() {
        $('.lmsc-wizard-url-field').each(function () {
            var $field = $(this);
            var parts = String($field.data('show-when') || '').split('=');
            if (parts.length !== 2) {
                return;
            }
            var $radios = $('input[name="' + parts[0] + '"]');
            var $input = $field.find('input[type=url]');

            function update() {
                var visible = $radios.filter(':checked').val() === parts[1]
                    && !$field.closest('.lmsc-wizard-block').is('[hidden]');
                $field.toggle(visible);
                $input.prop('required', visible);
            }

            $radios.off('change.wizard').on('change.wizard', update);
            update();
        });
    }

    function showGoalError(message) {
        var $notice = $('.lmsc-wizard-goal-error');
        $notice.find('p').text(message || W.i18n.noSelection);
        $notice.removeAttr('hidden');
    }

    function showConfigError(message, field) {
        var $notice = $('.lmsc-wizard-config-error');
        $notice.find('p').text(message || W.i18n.saveError);
        $notice.removeAttr('hidden');

        if (field) {
            var $field = $('[name="' + field + '"], [name="' + field + '[]"]').first();
            if ($field.length) {
                $field.trigger('focus');
            }
        }
    }

    function clearErrors() {
        $('.lmsc-wizard-goal-error, .lmsc-wizard-config-error').attr('hidden', true);
    }

    $(document).on('change', '#lmsc-wizard-goals input[type=checkbox]', function () {
        $(this).closest('.lmsc-wizard-goal').toggleClass('is-checked', this.checked);
        $('.lmsc-wizard-goal-error').attr('hidden', true);
    });

    $(document).on('change', '.lmsc-wizard-page-select', function () {
        var targetId = String($(this).data('url-target') || '');
        if (targetId && this.value) {
            $('#' + targetId).val(this.value).trigger('input');
        }
    });

    $(document).on('input', '.lmsc-wizard-url-field input[type=url]', function () {
        var input = this;
        var $selector = $('.lmsc-wizard-page-select[data-url-target="' + input.id + '"]');
        var hasExactPage = $selector.find('option').filter(function () {
            return this.value === input.value;
        }).length > 0;
        if ($selector.length && hasExactPage) {
            $selector.val(input.value);
        } else {
            $selector.val('');
        }
    });

    $(document).on('click', '.lmsc-wizard-next', function () {
        var goto = parseInt($(this).data('goto'), 10);

        if (state.currentStep === 1) {
            collectGoals();
            if (!state.goals.length) {
                showGoalError(W.i18n.noSelection);
                $('#lmsc-wizard-goals input[type=checkbox]').first().trigger('focus');
                return;
            }
            persistStateAsync();
            applyGoalsToStep2();
        }

        if (goto === 4 && !state.savedResult) {
            showStep(2);
            showConfigError(W.i18n.saveError);
            return;
        }

        showStep(goto);
    });

    $(document).on('click', '.lmsc-wizard-back', function () {
        showStep(parseInt($(this).data('goto'), 10));
    });

    function validateConfiguration() {
        clearErrors();

        if (!state.goals.length) {
            showConfigError(W.i18n.noSelection);
            return false;
        }

        if (hasGoal('menu_links') && !$('#lmsc-wizard-menu-target').val()) {
            showConfigError(W.i18n.chooseMenu, 'menu_target');
            return false;
        }

        var invalidUrl = null;
        ['login_redirect', 'logout_redirect'].some(function (direction) {
            if (!hasGoal(direction)) {
                return false;
            }
            var type = $('input[name="' + direction + '_type"]:checked').val();
            if (type !== 'custom') {
                return false;
            }
            var input = document.querySelector('input[name="' + direction + '"]');
            if (!input || !input.checkValidity()) {
                invalidUrl = input;
                return true;
            }
            return false;
        });

        if (invalidUrl) {
            showConfigError(W.i18n.customUrl, invalidUrl.name);
            if (typeof invalidUrl.reportValidity === 'function') {
                invalidUrl.reportValidity();
            }
            return false;
        }

        if (hasGoal('hide_admin_bar') && !$('input[name="hide_admin_bar_roles[]"]:checked').length) {
            showConfigError(W.i18n.chooseRole, 'hide_admin_bar_roles');
            return false;
        }

        return true;
    }

    $(document).on('click', '.lmsc-wizard-save-and-next', function () {
        if (!validateConfiguration()) {
            return;
        }

        var $button = $(this);
        var goto = parseInt($button.data('goto'), 10);
        var originalLabel = $button.html();
        $button.prop('disabled', true).html(W.i18n.saving);

        saveOptions().done(function (response) {
            $button.prop('disabled', false).html(originalLabel);
            if (!response || !response.success) {
                showAjaxError(response);
                return;
            }

            state.savedResult = response.data || {};
            renderVerification(state.savedResult);
            showStep(goto);
        }).fail(function (xhr) {
            $button.prop('disabled', false).html(originalLabel);
            showAjaxError(xhr && xhr.responseJSON ? xhr.responseJSON : null);
        });
    });

    function buildPayload() {
        var payload = {
            wizard_goals: state.goals
        };

        if (hasGoal('menu_links')) {
            payload.menu_target = $('#lmsc-wizard-menu-target').val() || '';
        }
        if (hasGoal('login_redirect')) {
            payload.login_redirect_type = $('input[name=login_redirect_type]:checked').val() || 'home';
            payload.login_redirect = $('input[name=login_redirect]').val() || '';
        }
        if (hasGoal('logout_redirect')) {
            payload.logout_redirect_type = $('input[name=logout_redirect_type]:checked').val() || 'home';
            payload.logout_redirect = $('input[name=logout_redirect]').val() || '';
        }
        if (hasGoal('hide_admin_bar')) {
            payload.hide_admin_bar_enabled = 1;
            payload.hide_admin_bar_roles = $('input[name="hide_admin_bar_roles[]"]:checked').map(function () {
                return $(this).val();
            }).get();
        }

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
            dataType: 'json',
            data: {
                action: 'lmsc_rsum_wizard_save_state',
                nonce: W.nonce,
                goals: state.goals
            }
        });
    }

    function showAjaxError(response) {
        var data = response && response.data ? response.data : {};
        var message = data.message || W.i18n.saveError;
        var field = '';

        if (data.errors) {
            field = Object.keys(data.errors)[0] || '';
            message = data.errors[field] || message;
        }
        showConfigError(message, field);
    }

    function renderCheckItems($list, checks) {
        $list.empty();

        checks.forEach(function (check) {
            var verified = !!check.verified;
            var $item = $('<li />')
                .toggleClass('step-match', verified)
                .toggleClass('step-skip', !verified)
                .appendTo($list);
            $('<span />', {
                'class': 'lmsc-wizard-verification-icon dashicons ' + (verified ? 'dashicons-yes' : 'dashicons-minus'),
                'aria-hidden': 'true'
            }).appendTo($item);

            var $copy = $('<span class="lmsc-wizard-verification-copy" />').appendTo($item);
            $('<strong />').text(check.label || '').appendTo($copy);
            if (check.detail) {
                $('<span />').text(check.detail).appendTo($copy);
            }
        });
    }

    function renderVerification(data) {
        var checks = Array.isArray(data.checks) ? data.checks : [];
        var $result = $('#lmsc-wizard-save-result').empty().removeClass('is-error');
        var $list = $('<ul class="lmsc-wizard-verification-list" />').appendTo($result);
        var $doneList = $('#lmsc-wizard-done-checks');

        renderCheckItems($list, checks);
        renderCheckItems($doneList, checks);
        $doneList.prop('hidden', checks.length === 0);

        $('#lmsc-wizard-done-summary').text(data.summary || W.i18n.doneDefault);
        $('#lmsc-wizard-completion-intro')
            .text(data.completion_intro || '')
            .prop('hidden', !data.completion_intro);
        if (data.menu && data.menu.editor_url) {
            var $editNavigation = $('#lmsc-wizard-edit-menu');
            var opensSiteEditor = String(data.menu.editor_url).indexOf('site-editor.php') !== -1;
            var actionLabel = opensSiteEditor ? $editNavigation.data('block-label') : $editNavigation.data('classic-label');
            $editNavigation.attr('href', data.menu.editor_url).removeAttr('hidden');
            $editNavigation.find('.lmsc-wizard-edit-navigation-label').text(actionLabel);
        } else {
            $('#lmsc-wizard-edit-menu').attr('hidden', true);
        }
    }

    $(function () {
        $('.lmsc-wizard-step h2').attr('tabindex', '-1');
        $('.lmsc-wizard-step').each(function () {
            $(this).attr('aria-hidden', $(this).is('[hidden]') ? 'true' : 'false');
        });
        updateProgress(state.currentStep);
    });

})(jQuery);
