/**
 * LMSCrafter User Menu & Redirects - Settings Page JavaScript
 *
 * Handles all interactive functionality on the plugin settings page.
 *
 * @package LMSCRSUMRedirection
 * @since   3.4.2
 */

(function ($) {
    'use strict';

    /**
     * Subscribe form handler
     */
    function initSubscribeForm() {
        $('#rsum-subscribe-btn').on('click', function (e) {
            e.preventDefault();
            var email = $('#rsum-subscribe-email').val();
            var $btn = $(this);

            if (!email || email.indexOf('@') === -1) {
                alert(lmscRsumSettings.i18n.invalidEmail);
                return;
            }

            $btn.prop('disabled', true).text(lmscRsumSettings.i18n.subscribing);

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'lmsc_rsum_subscribe_email',
                    email: email,
                    _wpnonce: lmscRsumSettings.subscribeNonce
                },
                success: function (response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        alert(response.data || lmscRsumSettings.i18n.subscriptionFailed);
                        $btn.prop('disabled', false).html('<span class="dashicons dashicons-email" style="margin-right: 6px; font-size: 18px; vertical-align: middle;"></span> ' + lmscRsumSettings.i18n.subscribeNow);
                    }
                },
                error: function () {
                    alert(lmscRsumSettings.i18n.networkError);
                    $btn.prop('disabled', false).html('<span class="dashicons dashicons-email" style="margin-right: 6px; font-size: 18px; vertical-align: middle;"></span> ' + lmscRsumSettings.i18n.subscribeNow);
                }
            });
        });
    }

    /**
     * Custom menu builder handler
     */
    function initMenuBuilder() {
        var $container = $('#rsum-menu-items');

        if (!$container.length) {
            return;
        }

        $('#rsum-add-menu-item').on('click', function () {
            var index = $container.find('.rsum-menu-item').length;
            index = index + '_' + Date.now();

            var html = '<div class="rsum-menu-item" style="background:#f8f9fa; border:1px solid #ddd; padding:15px; margin-bottom:10px; border-radius:4px;">' +
                '<div style="display:grid; grid-template-columns: 1fr 1fr; gap:10px; margin-bottom:10px;">' +
                '<div>' +
                '<label>' + lmscRsumSettings.i18n.label + '</label>' +
                '<input type="text" name="lmsc_rsum_options[custom_menu_items][' + index + '][label]" class="widefat" required>' +
                '</div>' +
                '<div>' +
                '<label>' + lmscRsumSettings.i18n.url + ' <span class="description" style="font-size:11px;">' + lmscRsumSettings.i18n.urlHelp + '</span></label>' +
                '<input type="text" name="lmsc_rsum_options[custom_menu_items][' + index + '][url]" class="widefat">' +
                '</div>' +
                '</div>' +
                '<div style="display:grid; grid-template-columns: 1fr 1fr 1fr; gap:10px; align-items:end;">' +
                '<div>' +
                '<label>' + lmscRsumSettings.i18n.iconClass + '</label>' +
                '<input type="text" name="lmsc_rsum_options[custom_menu_items][' + index + '][icon]" class="widefat" placeholder="dashicons-dashboard">' +
                '</div>' +
                '<div>' +
                '<label>' + lmscRsumSettings.i18n.visibility + '</label>' +
                '<select name="lmsc_rsum_options[custom_menu_items][' + index + '][role]" class="widefat">' +
                '<option value="all">' + lmscRsumSettings.i18n.everyone + '</option>' +
                lmscRsumSettings.rolesOptions +
                '</select>' +
                '</div>' +
                '<div style="display:flex; justify-content:space-between; align-items:center;">' +
                '<label>' +
                '<input type="checkbox" name="lmsc_rsum_options[custom_menu_items][' + index + '][newtab]" value="1">' +
                ' ' + lmscRsumSettings.i18n.newTab +
                '</label>' +
                '<button type="button" class="button rsum-remove-item" style="color:#b32d2e; border-color:#b32d2e;">' + lmscRsumSettings.i18n.remove + '</button>' +
                '</div>' +
                '</div>' +
                '<input type="hidden" name="lmsc_rsum_options[custom_menu_items][' + index + '][type]" value="custom">' +
                '</div>';

            $container.append(html);
        });

        // Remove item handler
        $(document).on('click', '.rsum-remove-item', function () {
            $(this).closest('.rsum-menu-item').remove();
        });
    }

    /**
     * Border type toggle handler
     */
    function initBorderTypeToggle() {
        $('#rsum_avatar_border_type').on('change', function () {
            if ($(this).val() === 'gradient') {
                $('#rsum-border-solid-options').hide();
                $('#rsum-border-gradient-options').show();
            } else {
                $('#rsum-border-solid-options').show();
                $('#rsum-border-gradient-options').hide();
            }
        });

        // Initial state
        if ($('#rsum_avatar_border_type').val() === 'gradient') {
            $('#rsum-border-solid-options').hide();
        }
    }

    /**
     * Preset button handler
     */
    function initPresetButtons() {
        $('.rsum-preset-btn').on('click', function () {
            var $btn = $(this);

            // Apply preset values to form fields
            $('#rsum_avatar_border_width').val($btn.data('border-width'));
            $('#rsum_avatar_border_type').val($btn.data('border-type')).trigger('change');

            // Update color pickers
            var borderColor = $btn.data('border-color');
            $('#rsum_avatar_border_color').val(borderColor).trigger('change');
            if ($('#rsum_avatar_border_color').data('wpWpColorPicker')) {
                $('#rsum_avatar_border_color').wpColorPicker('color', borderColor);
            }

            var gradStart = $btn.data('gradient-start');
            var gradEnd = $btn.data('gradient-end');
            $('#rsum_avatar_gradient_start').val(gradStart).trigger('change');
            $('#rsum_avatar_gradient_end').val(gradEnd).trigger('change');

            // Checkboxes
            $('input[name="lmsc_rsum_options[avatar_shadow]"]').prop('checked', $btn.data('shadow') == 1);
            $('input[name="lmsc_rsum_options[avatar_hover_effect]"]').prop('checked', $btn.data('hover') == 1);

            // Visual feedback
            $('.rsum-preset-btn').css('border-color', '#e0e0e0');
            $btn.css('border-color', '#2271b1');
        });
    }

    /**
     * Export/Import handlers
     */
    function initExportImport() {
        // Download settings
        $('#rsum-download-settings').on('click', function () {
            var data = $('#rsum-export-data').val();
            var blob = new Blob([data], { type: 'application/json' });
            var url = URL.createObjectURL(blob);
            var a = document.createElement('a');
            a.href = url;
            a.download = 'rsum-settings-' + new Date().toISOString().split('T')[0] + '.json';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
        });

        // Copy to clipboard
        $('#rsum-copy-settings').on('click', function () {
            var $textarea = $('#rsum-export-data');
            $textarea.select();
            document.execCommand('copy');
            var $btn = $(this);
            $btn.text(lmscRsumSettings.i18n.copied);
            setTimeout(function () { $btn.text(lmscRsumSettings.i18n.copyToClipboard); }, 1500);
        });

        // Import file
        $('#rsum-import-file').on('change', function (e) {
            var file = e.target.files[0];
            if (!file) return;

            var reader = new FileReader();
            reader.onload = function (ev) {
                try {
                    var settings = JSON.parse(ev.target.result);
                    if (confirm(lmscRsumSettings.i18n.confirmImport)) {
                        $.ajax({
                            url: ajaxurl,
                            type: 'POST',
                            data: {
                                action: 'lmsc_rsum_import_settings',
                                settings: JSON.stringify(settings),
                                _ajax_nonce: lmscRsumSettings.importNonce
                            },
                            success: function (response) {
                                if (response.success) {
                                    alert(lmscRsumSettings.i18n.importSuccess);
                                    location.reload();
                                } else {
                                    alert(response.data || lmscRsumSettings.i18n.importFailed);
                                }
                            },
                            error: function () {
                                alert(lmscRsumSettings.i18n.networkError);
                            }
                        });
                    }
                } catch (err) {
                    alert(lmscRsumSettings.i18n.invalidJson);
                }
            };
            reader.readAsText(file);
        });

        // Reset settings
        $('#rsum-reset-settings').on('click', function () {
            if (confirm(lmscRsumSettings.i18n.confirmReset)) {
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'lmsc_rsum_reset_settings',
                        _ajax_nonce: lmscRsumSettings.resetNonce
                    },
                    success: function (response) {
                        if (response.success) {
                            alert(lmscRsumSettings.i18n.resetSuccess);
                            location.reload();
                        } else {
                            alert(response.data || lmscRsumSettings.i18n.resetFailed);
                        }
                    },
                    error: function () {
                        alert(lmscRsumSettings.i18n.networkError);
                    }
                });
            }
        });
    }

    /**
     * Initialize all handlers on document ready
     */
    $(document).ready(function () {
        initSubscribeForm();
        initMenuBuilder();
        initBorderTypeToggle();
        initPresetButtons();
        initExportImport();
    });

})(jQuery);
