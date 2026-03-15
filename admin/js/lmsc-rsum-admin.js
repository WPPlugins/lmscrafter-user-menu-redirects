/**
 * Login Logout Menu & Redirect - Admin JavaScript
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
                timeout: 15000,
                success: function (response) {
                    if (response.success) {
                        // Success notification
                        $notice.css('background', '#00a32a').css('color', '#fff').text('✓ ' + lmscRsumAdmin.i18n.saved);
                    } else {
                        // Server returned an error response
                        var msg = (response.data && response.data.message) ? response.data.message : lmscRsumAdmin.i18n.error;
                        $notice.css('background', '#d63638').css('color', '#fff').text('✗ ' + msg);
                    }
                    $('body').append($notice);

                    setTimeout(function () {
                        $notice.fadeOut(300, function () { $(this).remove(); });
                    }, 2500);
                },
                error: function (xhr, status) {
                    var msg = lmscRsumAdmin.i18n.error;

                    if (status === 'timeout') {
                        msg = 'Request timed out. Please try again.';
                    } else if (xhr.status === 403 || xhr.status === 401) {
                        msg = 'Session expired. Please reload the page and try again.';
                    } else if (xhr.status === 0) {
                        msg = 'Network error. Please check your connection.';
                    }

                    // Error notification
                    $notice.css('background', '#d63638').css('color', '#fff').text('✗ ' + msg);
                    $('body').append($notice);

                    setTimeout(function () {
                        $notice.fadeOut(300, function () { $(this).remove(); });
                    }, 4000);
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
     * Initialize accordion toggles.
     */
    function initAccordion() {
        $('.rsum-accordion-header').on('click', function () {
            var $header = $(this);
            var $body = $header.next('.rsum-accordion-body');
            var isExpanded = $header.attr('aria-expanded') === 'true';

            $header.attr('aria-expanded', !isExpanded);
            $body.toggleClass('rsum-accordion-open');
        });
    }

    /**
     * Initialize Redirect Test tool.
     */
    function initRedirectTest() {
        var $btn = $('#rsum-test-redirect-btn');
        var $input = $('#rsum-test-username');
        var $results = $('#rsum-test-results');
        var testMode = 'login';

        if (!$btn.length) return;

        // Mode toggle handler
        $('.rsum-test-mode').on('click', function () {
            testMode = $(this).data('mode');
            $('.rsum-test-mode').css({ background: '#fff', color: '#64748b' }).removeClass('active');
            $(this).css({ background: '#6366f1', color: '#fff' }).addClass('active');
        });

        $btn.on('click', function () {
            var username = $input.val().trim();
            if (!username) {
                $input.focus();
                return;
            }

            $btn.prop('disabled', true).text('Testing...');
            $results.hide();

            $.post(lmscRsumAdmin.ajaxUrl, {
                action: 'lmsc_rsum_test_redirect',
                nonce: lmscRsumAdmin.nonce,
                username: username,
                mode: testMode
            }, function (res) {
                $btn.prop('disabled', false).html('<span class="dashicons dashicons-search" style="font-size:16px;width:16px;height:16px;margin:0;"></span> Test Redirect');

                if (!res.success) {
                    $results.html(
                        '<div style="padding:12px 16px;background:#fef2f2;border:1px solid #fecaca;border-radius:8px;color:#991b1b;font-size:13px;">' +
                        '<span class="dashicons dashicons-warning" style="font-size:14px;width:14px;height:14px;margin-right:6px;color:#ef4444;"></span>' +
                        res.data.message + '</div>'
                    ).show();
                    return;
                }

                var d = res.data;
                var modeLabel = testMode === 'logout' ? 'Logout' : 'Login';
                var html = '<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;">';
                // User info header
                html += '<div style="padding:12px 16px;background:#eef2ff;border-bottom:1px solid #e2e8f0;display:flex;align-items:center;gap:10px;">';
                html += '<span class="dashicons dashicons-admin-users" style="color:#6366f1;font-size:18px;width:18px;height:18px;"></span>';
                html += '<div><strong style="color:#1e293b;">' + d.user.display_name + '</strong>';
                html += '<span style="color:#64748b;font-size:12px;margin-left:8px;">' + d.user.email + ' · ' + d.user.roles.join(', ') + '</span></div>';
                html += '<span style="margin-left:auto;font-size:11px;padding:3px 10px;border-radius:12px;font-weight:600;background:' + (testMode === 'logout' ? '#fef3c7;color:#92400e' : '#e0e7ff;color:#4338ca') + ';">' + modeLabel + '</span>';
                html += '</div>';

                // Steps
                for (var i = 0; i < d.steps.length; i++) {
                    var s = d.steps[i];
                    var isWinner = d.matched && d.matched.priority === s.priority && s.status === 'match';
                    var bg = isWinner ? '#f0fdf4' : (s.status === 'match' ? '#fefce8' : '#fff');
                    var icon = s.status === 'match' ? (isWinner ? '✅' : '⚠️') : '⬜';

                    html += '<div style="padding:10px 16px;border-bottom:1px solid #f1f5f9;background:' + bg + ';display:flex;align-items:center;gap:10px;">';
                    html += '<span style="font-size:14px;">' + icon + '</span>';
                    html += '<span style="background:#6366f1;color:#fff;width:20px;height:20px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:10px;flex-shrink:0;">' + s.priority + '</span>';
                    html += '<strong style="min-width:140px;color:#334155;font-size:13px;">' + s.label + '</strong>';
                    html += '<span style="color:#64748b;font-size:12px;flex:1;">' + s.detail + '</span>';
                    if (isWinner) {
                        html += '<span style="font-size:10px;background:#10b981;color:#fff;padding:2px 8px;border-radius:10px;font-weight:700;">WINNER</span>';
                    }
                    html += '</div>';
                }
                html += '</div>';

                $results.html(html).show();
            });
        });

        // Also trigger on Enter key
        $input.on('keypress', function (e) {
            if (e.which === 13) { e.preventDefault(); $btn.click(); }
        });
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
        initAccordion();
        initRedirectTest();

        // Only init form submission if lmscRsumAdmin is defined
        if (typeof lmscRsumAdmin !== 'undefined') {
            initAjaxFormSubmission();
        }

        // Initial preview update
        updatePreview();
    });

})(jQuery);
