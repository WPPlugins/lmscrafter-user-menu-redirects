/**
 * Font Awesome Icon Picker for Menu Items
 *
 * Adds visual icon picker to WordPress menu editor.
 *
 * @package RSUMRedirection
 * @since   3.4.0
 */

(function ($) {
    'use strict';

    // Popular Font Awesome 6 icons organized by category
    var icons = {
        'User': [
            'fa-solid fa-user',
            'fa-solid fa-user-circle',
            'fa-solid fa-users',
            'fa-solid fa-user-plus',
            'fa-solid fa-user-check',
            'fa-solid fa-user-gear',
            'fa-regular fa-user'
        ],
        'Navigation': [
            'fa-solid fa-house',
            'fa-solid fa-home',
            'fa-solid fa-bars',
            'fa-solid fa-arrow-right',
            'fa-solid fa-arrow-left',
            'fa-solid fa-chevron-right',
            'fa-solid fa-chevron-down',
            'fa-solid fa-angles-right'
        ],
        'Actions': [
            'fa-solid fa-right-from-bracket',
            'fa-solid fa-sign-out-alt',
            'fa-solid fa-right-to-bracket',
            'fa-solid fa-sign-in-alt',
            'fa-solid fa-pen',
            'fa-solid fa-gear',
            'fa-solid fa-cog',
            'fa-solid fa-sliders'
        ],
        'Content': [
            'fa-solid fa-file',
            'fa-solid fa-folder',
            'fa-solid fa-image',
            'fa-solid fa-video',
            'fa-solid fa-book',
            'fa-solid fa-newspaper',
            'fa-solid fa-blog',
            'fa-solid fa-clipboard'
        ],
        'E-commerce': [
            'fa-solid fa-cart-shopping',
            'fa-solid fa-bag-shopping',
            'fa-solid fa-credit-card',
            'fa-solid fa-wallet',
            'fa-solid fa-receipt',
            'fa-solid fa-tags',
            'fa-solid fa-percent',
            'fa-solid fa-gift'
        ],
        'Communication': [
            'fa-solid fa-envelope',
            'fa-solid fa-comment',
            'fa-solid fa-comments',
            'fa-solid fa-phone',
            'fa-solid fa-at',
            'fa-solid fa-bell',
            'fa-solid fa-paper-plane',
            'fa-solid fa-inbox'
        ],
        'Social': [
            'fa-solid fa-share-nodes',
            'fa-solid fa-heart',
            'fa-solid fa-star',
            'fa-solid fa-thumbs-up',
            'fa-solid fa-bookmark',
            'fa-brands fa-facebook',
            'fa-brands fa-twitter',
            'fa-brands fa-instagram'
        ],
        'Misc': [
            'fa-solid fa-circle-info',
            'fa-solid fa-circle-question',
            'fa-solid fa-triangle-exclamation',
            'fa-solid fa-check',
            'fa-solid fa-xmark',
            'fa-solid fa-plus',
            'fa-solid fa-minus',
            'fa-solid fa-lock'
        ]
    };

    // Icon picker modal HTML
    function getModalHTML() {
        var html = '<div id="rsum-icon-picker-modal" class="rsum-icon-modal">';
        html += '<div class="rsum-icon-modal-content">';
        html += '<div class="rsum-icon-modal-header">';
        html += '<h3>Choose an Icon</h3>';
        html += '<button type="button" class="rsum-icon-modal-close">&times;</button>';
        html += '</div>';
        html += '<div class="rsum-icon-search">';
        html += '<input type="text" id="rsum-icon-search" placeholder="Search icons...">';
        html += '</div>';
        html += '<div class="rsum-icon-categories">';

        $.each(icons, function (category, iconList) {
            html += '<div class="rsum-icon-category">';
            html += '<h4>' + category + '</h4>';
            html += '<div class="rsum-icon-grid">';
            $.each(iconList, function (i, icon) {
                html += '<button type="button" class="rsum-icon-btn" data-icon="' + icon + '" title="' + icon + '">';
                html += '<i class="' + icon + '"></i>';
                html += '</button>';
            });
            html += '</div></div>';
        });

        html += '</div>';
        html += '<div class="rsum-icon-footer">';
        html += '<button type="button" class="button rsum-remove-icon">Remove Icon</button>';
        html += '<a href="https://fontawesome.com/icons" target="_blank" class="button">Browse All Icons</a>';
        html += '</div>';
        html += '</div></div>';
        return html;
    }

    // Modal CSS
    var modalCSS = `
        .rsum-icon-modal {
            display: none;
            position: fixed;
            z-index: 100001;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
        }
        .rsum-icon-modal-content {
            background: #fff;
            margin: 50px auto;
            padding: 0;
            width: 90%;
            max-width: 600px;
            max-height: 80vh;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        .rsum-icon-modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            background: #f5f5f5;
            border-bottom: 1px solid #ddd;
        }
        .rsum-icon-modal-header h3 {
            margin: 0;
        }
        .rsum-icon-modal-close {
            background: none;
            border: none;
            font-size: 28px;
            cursor: pointer;
            color: #666;
            padding: 0;
            line-height: 1;
        }
        .rsum-icon-modal-close:hover {
            color: #d63638;
        }
        .rsum-icon-search {
            padding: 15px 20px;
            border-bottom: 1px solid #eee;
        }
        .rsum-icon-search input {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        .rsum-icon-categories {
            padding: 15px 20px;
            max-height: 400px;
            overflow-y: auto;
        }
        .rsum-icon-category h4 {
            margin: 15px 0 10px;
            color: #666;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .rsum-icon-category:first-child h4 {
            margin-top: 0;
        }
        .rsum-icon-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(45px, 1fr));
            gap: 8px;
        }
        .rsum-icon-btn {
            width: 45px;
            height: 45px;
            border: 1px solid #ddd;
            border-radius: 6px;
            background: #fff;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.15s;
        }
        .rsum-icon-btn:hover {
            border-color: #2271b1;
            background: #f0f7ff;
        }
        .rsum-icon-btn i {
            font-size: 18px;
            color: #333;
        }
        .rsum-icon-footer {
            padding: 15px 20px;
            border-top: 1px solid #eee;
            display: flex;
            gap: 10px;
            background: #f9f9f9;
        }
        .rsum-pick-icon-btn {
            margin-top: 8px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .rsum-pick-icon-btn i {
            font-size: 14px;
        }
        .rsum-current-icon {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-left: 8px;
            padding: 4px 8px;
            background: #e7f3ff;
            border-radius: 4px;
            font-size: 12px;
        }
        .rsum-current-icon i {
            font-size: 14px;
        }
    `;

    var currentMenuItem = null;

    $(document).ready(function () {
        // Add modal CSS
        $('head').append('<style>' + modalCSS + '</style>');

        // Add modal to body
        $('body').append(getModalHTML());

        // Add icon picker button to each menu item
        $(document).on('click', '.menu-item', function () {
            var $menuItem = $(this);

            // Add icon button if not already present
            if ($menuItem.find('.rsum-pick-icon-btn').length === 0) {
                var $cssField = $menuItem.find('.field-css-classes');
                if ($cssField.length) {
                    var currentClasses = $cssField.find('input').val() || '';
                    var hasIcon = currentClasses.match(/fa-[a-z]+\s+fa-[a-z-]+/);

                    var btnHTML = '<p class="field-icon-picker description description-wide">';
                    btnHTML += '<label>Menu Icon</label><br>';
                    btnHTML += '<button type="button" class="button rsum-pick-icon-btn">';
                    btnHTML += '<i class="fa-solid fa-icons"></i> Choose Icon';
                    btnHTML += '</button>';
                    if (hasIcon) {
                        btnHTML += '<span class="rsum-current-icon"><i class="' + hasIcon[0] + '"></i> ' + hasIcon[0] + '</span>';
                    }
                    btnHTML += '</p>';

                    $cssField.after(btnHTML);
                }
            }
        });

        // Open icon picker modal
        $(document).on('click', '.rsum-pick-icon-btn', function (e) {
            e.preventDefault();
            currentMenuItem = $(this).closest('.menu-item');
            $('#rsum-icon-picker-modal').fadeIn(200);
        });

        // Close modal
        $(document).on('click', '.rsum-icon-modal-close, .rsum-icon-modal', function (e) {
            if (e.target === this) {
                $('#rsum-icon-picker-modal').fadeOut(200);
            }
        });

        // Select icon
        $(document).on('click', '.rsum-icon-btn', function () {
            var icon = $(this).data('icon');
            applyIcon(icon);
            $('#rsum-icon-picker-modal').fadeOut(200);
        });

        // Remove icon
        $(document).on('click', '.rsum-remove-icon', function () {
            applyIcon('');
            $('#rsum-icon-picker-modal').fadeOut(200);
        });

        // Search icons
        $(document).on('input', '#rsum-icon-search', function () {
            var search = $(this).val().toLowerCase();
            $('.rsum-icon-btn').each(function () {
                var icon = $(this).data('icon').toLowerCase();
                $(this).toggle(icon.indexOf(search) > -1);
            });
            // Show/hide categories based on visible icons
            $('.rsum-icon-category').each(function () {
                var hasVisible = $(this).find('.rsum-icon-btn:visible').length > 0;
                $(this).toggle(hasVisible);
            });
        });

        // ESC to close
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape') {
                $('#rsum-icon-picker-modal').fadeOut(200);
            }
        });
    });

    function applyIcon(icon) {
        if (!currentMenuItem) return;

        var $cssField = currentMenuItem.find('.field-css-classes input');
        var currentClasses = $cssField.val() || '';

        // Remove any existing FA icon classes
        currentClasses = currentClasses.replace(/fa-[a-z]+\s+fa-[a-z-]+/g, '').trim();
        currentClasses = currentClasses.replace(/\s+/g, ' ').trim();

        // Add new icon
        if (icon) {
            currentClasses = icon + (currentClasses ? ' ' + currentClasses : '');
        }

        $cssField.val(currentClasses);

        // Update UI
        var $currentIcon = currentMenuItem.find('.rsum-current-icon');
        if (icon) {
            if ($currentIcon.length) {
                $currentIcon.html('<i class="' + icon + '"></i> ' + icon);
            } else {
                currentMenuItem.find('.rsum-pick-icon-btn').after('<span class="rsum-current-icon"><i class="' + icon + '"></i> ' + icon + '</span>');
            }
        } else {
            $currentIcon.remove();
        }
    }

})(jQuery);
