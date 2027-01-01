/*!
 * Appearance > Menus: icon preview and the fields each visibility choice needs.
 */
(function ($) {
    'use strict';

    var icons = window.lmscRsumIcons || {};
    var wrappers = {
        roles: '.lmsc-rsum-roles-wrapper',
        membership: '.lmsc-rsum-memberships-wrapper',
        capability: '.lmsc-rsum-capability-wrapper'
    };

    function showIcon(select) {
        // The SVG comes from this plugin's own icon set, never from user input.
        $(select).siblings('.lmsc-rsum-icon-preview').html(icons[select.value] || '');
    }

    function showFields(select) {
        var $settings = $(select).closest('.menu-item-settings');
        $.each(wrappers, function (mode, selector) {
            $settings.find(selector).toggle(select.value === mode);
        });
    }

    // Items added while the screen is open need the same handling, so listen on the document.
    $(document).on('change', '.lmsc-rsum-icon-select', function () { showIcon(this); });
    $(document).on('change', '.lmsc-rsum-visibility-mode', function () { showFields(this); });
    $(document).on('menu-item-added', function (event, $item) {
        $item.find('.lmsc-rsum-icon-select').each(function () { showIcon(this); });
    });
    $(function () {
        $('.lmsc-rsum-icon-select').each(function () { showIcon(this); });
    });
})(jQuery);
