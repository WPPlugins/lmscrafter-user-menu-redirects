/**
 * LMSCrafter User Menu & Redirects - Admin JavaScript
 *
 * Admin interface interactions and color picker initialization.
 *
 * @package RSUMRedirection
 * @since   3.0.0
 */

(function ($) {
    'use strict';

    /**
     * Initialize color pickers.
     */
    function initColorPickers() {
        $('.rsum-color-picker').each(function () {
            $(this).wpColorPicker({
                change: function (event, ui) {
                    updatePreview();
                },
                clear: function () {
                    updatePreview();
                }
            });
        });
    }

    /**
     * Update form preview with current colors.
     */
    function updatePreview() {
        const previewButton = $('.preview-button');
        const previewInputs = $('.rsum-login-form-preview input');

        // Button colors
        const btnBg = $('#rsum_button_bg_color').val() || '#0073aa';
        const btnText = $('#rsum_button_text_color').val() || '#ffffff';

        previewButton.css({
            'background-color': btnBg,
            'color': btnText
        });

        // Input border
        const inputBorder = $('#rsum_input_border_color').val() || '#8c8f94';
        previewInputs.css('border-color', inputBorder);

        // Border radius
        const borderRadius = $('#rsum_border_radius').val() || '4px';
        previewButton.css('border-radius', borderRadius);
        previewInputs.css('border-radius', borderRadius);

        // Update preview container width
        const formWidth = $('#rsum_form_width').val() || '100%';
        const maxWidth = $('#rsum_form_max_width').val() || '400px';
        $('.rsum-login-form-preview').css({
            'width': formWidth,
            'max-width': maxWidth
        });
    }

    /**
     * Handle tab navigation without page reload (optional enhancement).
     */
    function initTabNavigation() {
        // Tabs work via regular links, but we add visual feedback
        $('.rsum-tab-link').on('click', function () {
            const $this = $(this);

            // Add loading state
            $this.addClass('loading');
        });
    }

    /**
     * Handle form submission with Ajax (no page reload).
     */
    function initAjaxFormSubmission() {
        const $form = $('.rsum-form');

        if (!$form.length || typeof lmscRsumAdmin === 'undefined') {
            return;
        }

        $form.on('submit', function (e) {
            // Skip if this is the subscription form
            if ($(e.target).closest('#rsum-subscribe-form').length) {
                return;
            }

            e.preventDefault();

            const $button = $(this).find('.button-primary[type="submit"]');
            const originalText = $button.text();
            const $notice = $('<div class="rsum-save-notice" style="position: fixed; top: 50px; right: 20px; padding: 12px 20px; border-radius: 6px; font-weight: 500; z-index: 99999; box-shadow: 0 4px 12px rgba(0,0,0,0.15);"></div>');

            // Disable button and show loading
            $button.prop('disabled', true).text(lmscRsumAdmin.i18n.saving);

            // Collect form data
            const formData = new FormData(this);
            formData.append('action', 'lmsc_rsum_save_settings');
            formData.append('_ajax_nonce', lmscRsumAdmin.nonce);

            $.ajax({
                url: lmscRsumAdmin.ajaxUrl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function (response) {
                    // Success notification
                    $notice.css('background', '#00a32a').css('color', '#fff').text('✓ ' + lmscRsumAdmin.i18n.saved);
                    $('body').append($notice);

                    setTimeout(function () {
                        $notice.fadeOut(300, function () { $(this).remove(); });
                    }, 2500);
                },
                error: function () {
                    // Error notification
                    $notice.css('background', '#d63638').css('color', '#fff').text('✗ ' + lmscRsumAdmin.i18n.error);
                    $('body').append($notice);

                    setTimeout(function () {
                        $notice.fadeOut(300, function () { $(this).remove(); });
                    }, 3000);
                },
                complete: function () {
                    $button.prop('disabled', false).text(originalText);
                }
            });
        });
    }

    /**
     * Initialize input event handlers for live preview.
     */
    function initLivePreview() {
        // Debounce function
        function debounce(func, wait) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func(...args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        }

        // Update preview on input changes
        const debouncedUpdate = debounce(updatePreview, 100);

        $('#rsum_border_radius, #rsum_form_width, #rsum_form_max_width').on('input', debouncedUpdate);
    }

    /**
     * Initialize select all checkbox in metabox.
     */
    function initMetaboxSelectAll() {
        $('.rsum-menu-links .select-all').on('change', function () {
            const isChecked = $(this).prop('checked');
            $('#rsum-menu-links .categorychecklist input[type="checkbox"]').prop('checked', isChecked);
        });
    }

    /**
     * Initialize role redirects UI (Redesigned version).
     */
    function initRoleRedirects() {
        const $list = $('#rsum-role-list');

        if (!$list.length) {
            return;
        }

        // Initialize sortable
        $list.sortable({
            handle: '.rsum-drag-handle',
            axis: 'y',
            containment: 'parent',
            tolerance: 'pointer',
            update: function () {
                // Re-index names to maintain order on save
                $list.find('.rsum-role-row').each(function (index) {
                    const $row = $(this);
                    $row.find('input[name*="[role]"]').attr('name', `lmsc_rsum_options[role_redirects][${index}][role]`);
                    $row.find('input[name*="[url]"]').attr('name', `lmsc_rsum_options[role_redirects][${index}][url]`);
                    $row.find('input[name*="[enabled]"]').attr('name', `lmsc_rsum_options[role_redirects][${index}][enabled]`);
                });
            }
        });

        // Handle enabled toggle
        $list.on('change', '.rsum-role-toggle', function () {
            const $checkbox = $(this);
            const $row = $checkbox.closest('.rsum-role-row');
            const $label = $row.find('.rsum-toggle-label');

            if ($checkbox.is(':checked')) {
                $row.removeClass('disabled');
                $label.text('Enabled');
            } else {
                $row.addClass('disabled');
                $label.text('Disabled');
            }
        });
    }

    /**
     * Initialize advanced redirects UI.
     */
    function initAdvancedRedirects() {
        const $settings = $('.rsum-form');
        if (!$settings.length) return;

        /**
         * Generic search handler
         */
        function setupSearch(inputId, resultsId, action, type, targetListId, optionKey, idField) {
            const $input = $(inputId);
            const $results = $(resultsId);
            const $list = $(targetListId);
            let searchTimeout;

            if (!$input.length) return;

            $input.on('input', function () {
                const term = $(this).val();
                clearTimeout(searchTimeout);

                if (term.length < 2) {
                    $results.hide().empty();
                    return;
                }

                searchTimeout = setTimeout(function () {
                    $.ajax({
                        url: lmscRsumAdmin.ajaxUrl,
                        type: 'POST',
                        data: {
                            action: action,
                            nonce: lmscRsumAdmin.nonce,
                            term: term,
                            type: type
                        },
                        success: function (response) {
                            if (response.success && response.data.length > 0) {
                                let html = '<ul>';
                                response.data.forEach(item => {
                                    html += `<li data-id="${item.id}" data-label="${item.label}">${item.label}</li>`;
                                });
                                html += '</ul>';
                                $results.html(html).show();
                            } else {
                                $results.hide().empty();
                            }
                        }
                    });
                }, 300);
            });

            // Handle clicking a result
            $results.on('click', 'li', function () {
                const id = $(this).data('id');
                const label = $(this).data('label');
                const index = $list.children().length;

                // Check if already added
                if ($list.find(`input[value="${id}"]`).length > 0) {
                    alert('This rule already exists.');
                    $results.hide().empty();
                    $input.val('');
                    return;
                }

                const icon = targetListId.includes('user') ? 'admin-users' : (targetListId.includes('wc') ? 'cart' : 'welcome-learn-more');

                const html = `
                    <div class="rsum-role-row">
                        <div class="rsum-drag-handle"><span class="dashicons dashicons-menu"></span></div>
                        <div class="rsum-role-icon"><span class="dashicons dashicons-${icon}"></span></div>
                        <div class="rsum-role-name">${label}</div>
                        <div class="rsum-role-url-wrapper">
                            <input type="hidden" name="lmsc_rsum_options[${optionKey}][${index}][${idField}]" value="${id}">
                            <input type="url" name="lmsc_rsum_options[${optionKey}][${index}][url]" value="" class="regular-text" placeholder="https://...">
                        </div>
                        <div class="rsum-toggle">
                            <label class="rsum-switch">
                                <input type="checkbox" name="lmsc_rsum_options[${optionKey}][${index}][enabled]" value="1" checked>
                                <span class="rsum-slider"></span>
                            </label>
                            <button type="button" class="rsum-remove-adv-rule dashicons dashicons-no-alt"></button>
                        </div>
                    </div>
                `;

                $list.append(html);
                $results.hide().empty();
                $input.val('');
            });

            // Close results when clicking outside
            $(document).on('click', function (e) {
                if (!$(e.target).closest('.rsum-adv-add-search').length) {
                    $results.hide();
                }
            });
        }

        // Setup individual searches
        setupSearch('#rsum-user-search', '#rsum-user-results', 'lmsc_rsum_search_users', null, '#rsum-user-redirects', 'user_redirects', 'user_id');
        setupSearch('#rsum-product-search', '#rsum-product-results', 'lmsc_rsum_search_products', null, '#rsum-wc-redirects', 'wc_product_redirects', 'product_id');
        setupSearch('#rsum-ld-course-search', '#rsum-ld-results', 'lmsc_rsum_search_courses', 'sfwd-courses', '#rsum-ld-redirects', 'learndash_redirects', 'course_id');
        setupSearch('#rsum-llms-course-search', '#rsum-llms-results', 'lmsc_rsum_search_courses', 'course', '#rsum-llms-redirects', 'lifterlms_redirects', 'course_id');

        // Reuse sortable for advanced lists
        $('.rsum-adv-list').sortable({
            handle: '.rsum-drag-handle',
            axis: 'y',
            update: function () {
                const $list = $(this);
                const listId = $list.attr('id');
                let optionKey = '';
                let idField = '';

                if (listId === 'rsum-user-redirects') { optionKey = 'user_redirects'; idField = 'user_id'; }
                else if (listId === 'rsum-wc-redirects') { optionKey = 'wc_product_redirects'; idField = 'product_id'; }
                else if (listId === 'rsum-ld-redirects') { optionKey = 'learndash_redirects'; idField = 'course_id'; }
                else if (listId === 'rsum-llms-redirects') { optionKey = 'lifterlms_redirects'; idField = 'course_id'; }

                $list.find('.rsum-role-row').each(function (index) {
                    const $row = $(this);
                    $row.find(`input[name*="[${idField}]"]`).attr('name', `lmsc_rsum_options[${optionKey}][${index}][${idField}]`);
                    $row.find('input[name*="[url]"]').attr('name', `lmsc_rsum_options[${optionKey}][${index}][url]`);
                    $row.find('input[name*="[enabled]"]').attr('name', `lmsc_rsum_options[${optionKey}][${index}][enabled]`);
                });
            }
        });

        // Handle rule removal
        $(document).on('click', '.rsum-remove-adv-rule', function () {
            if (confirm('Are you sure you want to remove this rule?')) {
                $(this).closest('.rsum-role-row').remove();
            }
        });
    }

    /**
     * Subscription form is handled inline in settings.php with the correct nonce.
     * This function is intentionally empty to avoid conflicts.
     */
    function initSubscriptionForm() {
        // Handled by inline script in settings.php
    }

    /**
     * Document ready handler.
     */
    $(document).ready(function () {
        initColorPickers();
        initTabNavigation();
        initLivePreview();
        initMetaboxSelectAll();
        initRoleRedirects();
        initAdvancedRedirects();
        initSubscriptionForm(); // Must be before initAjaxFormSubmission

        // Only init form submission if lmscRsumAdmin is defined
        if (typeof lmscRsumAdmin !== 'undefined') {
            initAjaxFormSubmission();
        }

        // Initial preview update
        updatePreview();
    });

})(jQuery);
