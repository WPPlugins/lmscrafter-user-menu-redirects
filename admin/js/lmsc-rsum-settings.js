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

            var html = '<div class="rsum-menu-item" style="background:#f8f9fa; border:1px solid #ddd; padding:15px; padding-left: 40px; margin-bottom:10px; border-radius:4px; position: relative; cursor: default;">' +
                '<div class="rsum-menu-drag-handle" style="position: absolute; left: 0; top: 0; bottom: 0; width: 30px; display: flex; align-items: center; justify-content: center; cursor: grab; color: #999; border-right: 1px solid #ddd; background: #f0f0f0; border-radius: 4px 0 0 4px;" title="Drag to reorder">' +
                '<span class="dashicons dashicons-menu" style="font-size: 16px;"></span>' +
                '</div>' +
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
     * Preset button handler (DS-15: selection feedback)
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

            // DS-15: Visual feedback with active class
            $('.rsum-preset-btn').removeClass('rsum-preset-active');
            $btn.addClass('rsum-preset-active');
        });
    }

    /**
     * DS-20: Show confirmation modal
     * @param {Object} opts Modal options
     * @param {string} opts.title Modal title
     * @param {string} opts.message Modal body text
     * @param {string} opts.confirmText Confirm button label
     * @param {boolean} opts.requireType If true, require typing "RESET" to confirm
     * @param {Function} opts.onConfirm Callback when confirmed
     */
    function showConfirmModal(opts) {
        var typeField = '';
        if (opts.requireType) {
            typeField = '<div class="rsum-modal-confirm-input">' +
                '<label>' + (lmscRsumSettings.i18n.typeReset || 'Type RESET to confirm') + '</label>' +
                '<input type="text" id="rsum-modal-confirm-text" placeholder="RESET" autocomplete="off" />' +
                '</div>';
        }

        var html = '<div class="rsum-modal-overlay" id="rsum-confirm-modal">' +
            '<div class="rsum-modal">' +
            '<div class="rsum-modal-header">' +
            '<div class="rsum-modal-icon"><span class="dashicons dashicons-warning"></span></div>' +
            '<h3>' + opts.title + '</h3>' +
            '</div>' +
            '<div class="rsum-modal-body">' +
            '<p>' + opts.message + '</p>' +
            typeField +
            '</div>' +
            '<div class="rsum-modal-footer">' +
            '<button type="button" class="button rsum-btn-cancel" id="rsum-modal-cancel">' + (lmscRsumSettings.i18n.cancel || 'Cancel') + '</button>' +
            '<button type="button" class="button rsum-btn-danger" id="rsum-modal-confirm"' + (opts.requireType ? ' disabled' : '') + '>' + opts.confirmText + '</button>' +
            '</div>' +
            '</div>' +
            '</div>';

        $('body').append(html);

        // Enable confirm button only when "RESET" is typed
        if (opts.requireType) {
            $('#rsum-modal-confirm-text').on('input', function () {
                var typed = $(this).val().trim().toUpperCase();
                $('#rsum-modal-confirm').prop('disabled', typed !== 'RESET');
            }).focus();
        }

        // Cancel
        $('#rsum-modal-cancel, .rsum-modal-overlay').on('click', function (e) {
            if (e.target === this) {
                $('#rsum-confirm-modal').remove();
            }
        });

        // Confirm
        $('#rsum-modal-confirm').on('click', function () {
            if (!$(this).prop('disabled')) {
                $('#rsum-confirm-modal').remove();
                if (typeof opts.onConfirm === 'function') {
                    opts.onConfirm();
                }
            }
        });

        // Escape key closes
        $(document).one('keydown.rsumModal', function (e) {
            if (e.key === 'Escape') {
                $('#rsum-confirm-modal').remove();
            }
        });
    }

    /**
     * Export/Import handlers (DS-20: uses modal for destructive actions)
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

        // Copy to clipboard (using modern API)
        $('#rsum-copy-settings').on('click', function () {
            var $textarea = $('#rsum-export-data');
            var text = $textarea.val();
            var $btn = $(this);

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(function () {
                    $btn.text(lmscRsumSettings.i18n.copied);
                    setTimeout(function () { $btn.text(lmscRsumSettings.i18n.copyToClipboard); }, 1500);
                }).catch(function () {
                    // Fallback
                    $textarea.select();
                    document.execCommand('copy');
                    $btn.text(lmscRsumSettings.i18n.copied);
                    setTimeout(function () { $btn.text(lmscRsumSettings.i18n.copyToClipboard); }, 1500);
                });
            } else {
                $textarea.select();
                document.execCommand('copy');
                $btn.text(lmscRsumSettings.i18n.copied);
                setTimeout(function () { $btn.text(lmscRsumSettings.i18n.copyToClipboard); }, 1500);
            }
        });

        // Import file
        $('#rsum-import-file').on('change', function (e) {
            var file = e.target.files[0];
            if (!file) return;

            var reader = new FileReader();
            reader.onload = function (ev) {
                try {
                    var settings = JSON.parse(ev.target.result);
                    showConfirmModal({
                        title: lmscRsumSettings.i18n.confirmImportTitle || 'Import Settings',
                        message: lmscRsumSettings.i18n.confirmImport || 'This will overwrite your current settings. Continue?',
                        confirmText: lmscRsumSettings.i18n.importSettings || 'Import',
                        requireType: false,
                        onConfirm: function () {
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
                    });
                } catch (err) {
                    alert(lmscRsumSettings.i18n.invalidJson);
                }
            };
            reader.readAsText(file);
        });

        // Reset settings — DS-20: requires typing RESET
        $('#rsum-reset-settings').on('click', function () {
            showConfirmModal({
                title: lmscRsumSettings.i18n.confirmResetTitle || 'Reset All Settings',
                message: lmscRsumSettings.i18n.confirmReset || 'This will reset all plugin settings to their defaults. This cannot be undone.',
                confirmText: lmscRsumSettings.i18n.resetAll || 'Confirm Reset',
                requireType: true,
                onConfirm: function () {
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
        });
    }

    /**
     * Redirect behavior radio handlers
     * Dims/disables URL fields when redirect type is not "custom"
     */
    function initRedirectBehaviorToggle() {
        // Login redirect behavior
        function updateLoginRedirectField() {
            var type = $('input[name="lmsc_rsum_options[login_redirect_type]"]:checked').val();
            var $field = $('#rsum-login-redirect-url-field');
            if ($field.length) {
                if (type !== 'custom') {
                    $field.css('opacity', '0.5').find('input').prop('disabled', true);
                } else {
                    $field.css('opacity', '1').find('input').prop('disabled', false);
                }
            }
        }
        $('input[name="lmsc_rsum_options[login_redirect_type]"]').on('change', updateLoginRedirectField);
        updateLoginRedirectField();

        // Logout redirect behavior
        function updateLogoutRedirectField() {
            var type = $('input[name="lmsc_rsum_options[logout_redirect_type]"]:checked').val();
            var $field = $('#rsum-logout-redirect-url-field');
            if ($field.length) {
                if (type !== 'custom') {
                    $field.css('opacity', '0.5').find('input').prop('disabled', true);
                } else {
                    $field.css('opacity', '1').find('input').prop('disabled', false);
                }
            }
        }
        $('input[name="lmsc_rsum_options[logout_redirect_type]"]').on('change', updateLogoutRedirectField);
        updateLogoutRedirectField();
    }

    /**
     * Click-to-copy for Menu Keywords & Shortcodes
     */
    function initClickToCopy() {
        $(document).on('click', '.rsum-code-list code', function () {
            var $code = $(this);
            var text = $code.text();

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(function () {
                    showCopiedFeedback($code);
                });
            } else {
                // Fallback
                var $temp = $('<textarea>');
                $('body').append($temp);
                $temp.val(text).select();
                document.execCommand('copy');
                $temp.remove();
                showCopiedFeedback($code);
            }
        });

        function showCopiedFeedback($el) {
            var original = $el.text();
            $el.text('✓ Copied!').css({ 'background': '#10b981', 'color': '#fff' });
            setTimeout(function () {
                $el.text(original).css({ 'background': '', 'color': '' });
            }, 1200);
        }

        // Add cursor pointer to code elements in the keyword list
        $('.rsum-code-list code').css('cursor', 'pointer').attr('title', 'Click to copy');
    }

    /**
     * Bulk Enable/Disable toggle for role redirect cards
     */
    function initBulkToggle() {
        $(document).on('click', '.rsum-bulk-toggle', function () {
            var $btn = $(this);
            var target = $btn.data('target');
            var action = $btn.data('action');
            var $list = $(target);

            if (!$list.length) return;

            $list.find('.rsum-role-toggle').each(function () {
                var $toggle = $(this);
                var $row = $toggle.closest('.rsum-role-row');
                var $label = $row.find('.rsum-toggle-label');

                if (action === 'enable') {
                    $toggle.prop('checked', true);
                    $row.removeClass('disabled');
                    $label.text('Enabled');
                } else {
                    $toggle.prop('checked', false);
                    $row.addClass('disabled');
                    $label.text('Disabled');
                }
            });
        });
    }

    /**
     * Add aria-labels to interactive icons for accessibility (E-12)
     */
    function initAriaLabels() {
        // Add aria-labels to all dashicons used as interactive buttons
        $('.rsum-drag-handle .dashicons, .rsum-menu-drag-handle .dashicons').attr('aria-label', 'Drag to reorder');
        $('.rsum-quick-link .dashicons').each(function () {
            var label = $(this).next('span').text();
            if (label) $(this).attr('aria-label', label);
        });
        // Info icons
        $('.dashicons-info[title]').each(function () {
            $(this).attr({ 'role': 'img', 'aria-label': $(this).attr('title') });
        });
    }

    /**
     * DS-16: URL field inline validation
     */
    function initUrlValidation() {
        // Add validation status indicator to each URL field
        $('.rsum-role-url-wrapper input[type="url"], .rsum-role-url-wrapper input[type="text"]').each(function () {
            var $input = $(this);
            if (!$input.siblings('.rsum-url-status').length) {
                $input.after('<span class="rsum-url-status dashicons"></span>');
            }
        });

        // Validate on input
        $(document).on('input', '.rsum-role-url-wrapper input', function () {
            var $input = $(this);
            var val = $input.val().trim();
            var $status = $input.siblings('.rsum-url-status');

            // Clear classes
            $input.removeClass('rsum-url-field-valid rsum-url-field-invalid');
            $status.removeClass('rsum-url-valid rsum-url-invalid dashicons-yes dashicons-no');

            if (val === '' || val === '#') {
                // Empty or placeholder — no indicator
                return;
            }

            // Allow WordPress dynamic placeholders like {{username}}
            var hasPlaceholder = /\{\{[a-z_]+\}\}/.test(val);

            // Basic URL validation: starts with http(s)://, /, or contains a placeholder
            var isValid = /^(https?:\/\/|\/)/.test(val) || hasPlaceholder;

            if (isValid) {
                $input.addClass('rsum-url-field-valid');
                $status.addClass('rsum-url-valid dashicons-yes');
            } else {
                $input.addClass('rsum-url-field-invalid');
                $status.addClass('rsum-url-invalid dashicons-no');
            }
        });

        // Trigger initial validation on fields that already have values
        $('.rsum-role-url-wrapper input').each(function () {
            if ($(this).val().trim()) {
                $(this).trigger('input');
            }
        });
    }

    /**
     * Avatar Live Preview — dynamically updates the preview image
     * when appearance settings change.
     */
    function initAvatarLivePreview() {
        var $img = $('.rsum-avatar-preview-img');
        if (!$img.length) return;

        function updatePreview() {
            var style = $('#rsum_avatar_style').val() || 'circle';
            var bWidth = parseInt($('#rsum_avatar_border_width').val(), 10) || 0;
            var bType = $('#rsum_avatar_border_type').val() || 'solid';

            // Shape
            var radius = style === 'circle' ? '50%' : (style === 'rounded' ? '8px' : '0');
            $img.css('border-radius', radius);

            // Border
            if (bWidth > 0) {
                if (bType === 'gradient') {
                    // Gradient ring: use box-shadow trick or outline
                    var gStart = $('input[name="lmsc_rsum_options[avatar_gradient_start]"]').val() || '#667eea';
                    var gEnd = $('input[name="lmsc_rsum_options[avatar_gradient_end]"]').val() || '#764ba2';
                    var gAngle = $('input[name="lmsc_rsum_options[avatar_gradient_angle]"]').val() || '135';
                    $img.css({
                        'border': bWidth + 'px solid transparent',
                        'background-image': 'linear-gradient(white, white), linear-gradient(' + gAngle + 'deg, ' + gStart + ', ' + gEnd + ')',
                        'background-origin': 'border-box',
                        'background-clip': 'padding-box, border-box'
                    });
                } else {
                    var bColor = $('#rsum_avatar_border_color').val() || '#ffffff';
                    $img.css({
                        'border': bWidth + 'px solid ' + bColor,
                        'background-image': 'none',
                        'background-clip': 'unset'
                    });
                }
            } else {
                $img.css({
                    'border': 'none',
                    'background-image': 'none',
                    'background-clip': 'unset'
                });
            }
        }

        // Bind to all relevant fields
        $('#rsum_avatar_style, #rsum_avatar_border_width, #rsum_avatar_border_type').on('change', updatePreview);
        $('#rsum_avatar_border_color').on('input change', updatePreview);
        $('input[name="lmsc_rsum_options[avatar_gradient_start]"], input[name="lmsc_rsum_options[avatar_gradient_end]"], input[name="lmsc_rsum_options[avatar_gradient_angle]"]').on('input change', updatePreview);

        // WordPress color picker fires 'irischange' event
        $(document).on('irischange', '#rsum_avatar_border_color, input[name="lmsc_rsum_options[avatar_gradient_start]"], input[name="lmsc_rsum_options[avatar_gradient_end]"]', function () {
            updatePreview();
        });

        // Preset buttons also change values
        $(document).on('click', '.rsum-preset-btn', function () {
            setTimeout(updatePreview, 50);
        });

        // Run once on load
        updatePreview();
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
        initRedirectBehaviorToggle();
        initClickToCopy();
        initBulkToggle();
        initAriaLabels();
        initUrlValidation();
        initAvatarLivePreview();
    });

})(jQuery);
