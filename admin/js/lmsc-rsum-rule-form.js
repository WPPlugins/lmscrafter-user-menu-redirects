/*!
 * The pop-up that adds or edits a redirect, on every LoginRoute screen. Any
 * link to ?tab=rules&action=add or action=edit opens it.
 */
(function ($, LR) {
    'use strict';

    var R = window.lmscRsumRules;
    var A = window.lmscRsumAdmin;
    var root = document.querySelector('.lra');
    if (!root) { return; }

    var popup = LR.make('dialog', '', 'lra-popup');
    popup.setAttribute('aria-labelledby', 'lra-popup-title');
    root.appendChild(popup);
    var $popup = $(popup);

    // Suggestion fields: value type => AJAX action and post type to search.
    var searches = {
        autocomplete_user: ['lmsc_rsum_search_users'],
        autocomplete_product: ['lmsc_rsum_search_products'],
        autocomplete_edd_download: ['lmsc_rsum_search_edd_downloads'],
        autocomplete_course_ld: ['lmsc_rsum_search_courses', 'sfwd-courses'],
        autocomplete_group_ld: ['lmsc_rsum_search_courses', 'groups'],
        autocomplete_course: ['lmsc_rsum_search_courses', 'course'],
        autocomplete_course_tutor: ['lmsc_rsum_search_courses', 'courses'],
        autocomplete_course_learnpress: ['lmsc_rsum_search_courses', 'lp_course']
    };

    function describe($control, placeholder) {
        return $control.attr({
            id: 'condition_value',
            required: true,
            placeholder: placeholder || null,
            'aria-labelledby': 'lmsc-rules-value-label',
            'aria-describedby': 'lmsc-rules-value-help'
        });
    }

    /** Fill the "who" dropdown of a condition, such as the roles of this site. */
    function addChoices($field, type, placeholder) {
        var $select = describe($('<select name="condition_value" disabled></select>'))
            .append($('<option value=""></option>').text(R.i18n.loadingChoices))
            .appendTo($field);
        // If another condition was chosen meanwhile, this dropdown is gone and nothing shows.
        LR.post('lmsc_rsum_rule_value_options', { nonce: R.nonce, condition_type: type }, function (data) {
            var choices = data.options || {};
            var keys = Object.keys(choices);
            $select.empty().prop('disabled', !keys.length)
                .append($('<option value="" disabled selected></option>').text(keys.length ? placeholder : R.i18n.noOptions));
            keys.forEach(function (key) { $select.append($('<option></option>').val(key).text(choices[key])); });
        }, function () {
            $select.replaceWith($('<p class="lra-error" role="alert"></p>').text(R.i18n.loadChoicesError));
        });
    }

    function addSearch($text) {
        var search = searches[$text.data('source')];
        var $value = $text.next('[name="condition_value"]');
        if (!search) { return; }

        $text.on('input', function () {
            $value.val('');
            this.setCustomValidity('');
        }).autocomplete({
            // Inside the pop-up, because everything outside it cannot be clicked.
            appendTo: popup,
            minLength: 2,
            source: function (request, respond) {
                $.post(A.ajaxUrl, { action: search[0], type: search[1], nonce: A.nonce, term: request.term })
                    .done(function (response) { respond((response && response.success && response.data) || []); })
                    .fail(function () { respond([]); });
            },
            focus: function () { return false; },
            select: function (event, ui) {
                $text.val(ui.item.label);
                $value.val(ui.item.id);
                $text[0].setCustomValidity('');
                return false;
            }
        });
    }

    function showDirections() {
        // A first login has no matching logout.
        var loginOnly = $('#condition_type').val() === 'first_login';
        $popup.find('.lmsc-rules-logout-row').prop('hidden', loginOnly).find('input').prop('disabled', loginOnly);
    }

    $popup.on('change', '#condition_type', function () {
        var $option = $(this).find(':selected');
        var valueType = $option.attr('data-value-type') || 'text';
        var placeholder = $option.attr('data-value-placeholder') || R.i18n.matchPlaceholder;
        var $field = $popup.find('.lmsc-rules-value-field').empty();

        $('#lmsc-rules-condition-help').text($option.attr('data-condition-help') || '');
        $('#lmsc-rules-value-label').text($option.attr('data-value-label') || R.i18n.matchDetails);
        $('#lmsc-rules-value-help').text($option.attr('data-value-help') || '');
        $('#lmsc-error-condition_type, #lmsc-error-condition_value').remove();
        $popup.find('.lmsc-rules-value-row').prop('hidden', valueType === 'none');
        showDirections();

        if (valueType === 'none') {
            $field.append('<input type="hidden" name="condition_value" value="" />');
        } else if (valueType === 'select') {
            addChoices($field, this.value, placeholder);
        } else if (searches[valueType]) {
            var $text = describe($('<input type="text" class="lmsc-rules-autocomplete" autocomplete="off" />'), placeholder).attr('data-source', valueType);
            $field.append($text, '<input type="hidden" name="condition_value" value="" />');
            addSearch($text);
        } else {
            $field.append(describe($('<input name="condition_value" />').attr('type', valueType === 'email' ? 'email' : 'text'), placeholder));
        }
    });

    /** Put the form from the server into the pop-up. */
    function fill(html) {
        popup.innerHTML = html;
        $popup.find('.lmsc-rules-autocomplete').each(function () { addSearch($(this)); });
        showDirections();
        var error = popup.querySelector('.lra-error');
        var field = error && error.parentNode.querySelector('input:not([type="hidden"]), select');
        (field || document.getElementById('condition_type')).focus();
    }

    /** Open the pop-up for a new redirect, or for a saved one. */
    function open(ruleId) {
        popup.replaceChildren(LR.make('p', A.i18n.working, 'lra-popup-wait'));
        popup.showModal();
        LR.post('lmsc_rsum_rule_form', { nonce: R.nonce, rule_id: ruleId }, function (data) {
            fill(data.html);
        }, function (message) {
            popup.close();
            LR.notice(root.querySelector('.lra-main .lra-card'), message);
        });
    }

    $popup.on('submit', 'form', function (event) {
        event.preventDefault();
        var $text = $popup.find('.lmsc-rules-autocomplete');
        if ($text.length && !$text.next('[name="condition_value"]').val()) {
            $text[0].setCustomValidity(R.i18n.selectValue);
            $text[0].reportValidity();
            return;
        }
        var button = popup.querySelector('[type="submit"]');
        var data = { nonce: R.nonce };
        $(this).serializeArray().forEach(function (field) { data[field.name] = field.value; });
        button.disabled = true;
        LR.post('lmsc_rsum_rule_save', data, function (answer) {
            if (answer.html) { fill(answer.html); return; }
            // Opening the list would drop what the person changed on this screen.
            if (document.querySelector('.is-unsaved')) {
                popup.close();
                LR.notice(root.querySelector('.lra-main .lra-card'), R.i18n.savedForLater, 'success');
                return;
            }
            window.location.href = answer.url;
        }, function (message) {
            button.disabled = false;
            LR.notice(popup, message);
        });
    });

    popup.addEventListener('click', function (event) {
        if (event.target.closest('[data-close]')) { popup.close(); return; }
        var remove = event.target.closest('[data-confirm-delete]');
        if (!remove) { return; }
        event.preventDefault();
        LR.ask({ title: remove.dataset.title, message: remove.dataset.message, confirm: remove.dataset.confirm }).then(function (confirmed) {
            if (confirmed) { window.location.href = remove.href; }
        });
    });

    /** Rule ID in an add (0) or edit address. Null for every other address. */
    function ruleIn(address) {
        var query = address.searchParams;
        var isForm = query.get('page') === 'rsum-settings' && query.get('tab') === 'rules' && ['add', 'edit'].indexOf(query.get('action')) !== -1;
        return isForm ? Number(query.get('rule_id')) : null;
    }

    root.addEventListener('click', function (event) {
        var link = event.target.closest('a[href]');
        // A new tab or window stays possible with the usual keys.
        if (!link || event.metaKey || event.ctrlKey || event.shiftKey) { return; }
        var ruleId = ruleIn(new URL(link.href));
        if (ruleId === null) { return; }
        event.preventDefault();
        open(ruleId);
    });

    var here = new URL(window.location.href);
    if (ruleIn(here) !== null) {
        open(ruleIn(here));
        // Reloading or saving settings later must not open it again.
        ['action', 'rule_id'].forEach(function (name) { here.searchParams.delete(name); });
        window.history.replaceState(null, '', here);
    }
}(jQuery, window.LoginRoute));
