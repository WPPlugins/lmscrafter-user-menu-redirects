/**
 * LMSCrafter User Menu & Redirects - Nav Menus JavaScript
 *
 * Handles visibility controls on the nav-menus.php page.
 *
 * @package LMSCRSUMRedirection
 * @since   3.4.2
 */

(function ($) {
    'use strict';

    $(document).ready(function () {
        // Visibility mode change handler
        $(document).on('change', '.lmsc-rsum-visibility-mode', function () {
            var itemId = $(this).data('item-id');
            var mode = $(this).val();
            var $rolesWrapper = $('.lmsc-rsum-roles-wrapper[data-item-id="' + itemId + '"]');
            var $membershipsWrapper = $('.lmsc-rsum-memberships-wrapper[data-item-id="' + itemId + '"]');

            $rolesWrapper.slideUp(200);
            $membershipsWrapper.slideUp(200);

            if (mode === 'roles') {
                $rolesWrapper.slideDown(200);
            } else if (mode === 'membership') {
                $membershipsWrapper.slideDown(200);
            }
        });
    });

})(jQuery);
