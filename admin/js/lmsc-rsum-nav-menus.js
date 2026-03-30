/**
 * Login Logout Menu & Redirect - Nav Menus JavaScript
 *
 * Handles visibility controls on the nav-menus.php page.
 *
 * @package LMSCRSUMRedirection
 * @since   4.0.0
 */

(function ($) {
    'use strict';

    $(document).ready(function () {
        // Visibility mode change handler
        $(document).on('change', '.lmsc-rsum-visibility-mode', function () {
            var itemId = $(this).data('item-id');
            var mode = $(this).val();

            // All conditional field wrappers
            var $rolesWrapper = $('.lmsc-rsum-roles-wrapper[data-item-id="' + itemId + '"]');
            var $membershipsWrapper = $('.lmsc-rsum-memberships-wrapper[data-item-id="' + itemId + '"]');
            var $capabilityWrapper = $('.lmsc-rsum-capability-wrapper[data-item-id="' + itemId + '"]');
            var $scheduleWrapper = $('.lmsc-rsum-schedule-wrapper[data-item-id="' + itemId + '"]');

            // Hide all conditional wrappers first
            $rolesWrapper.slideUp(200);
            $membershipsWrapper.slideUp(200);
            $capabilityWrapper.slideUp(200);
            $scheduleWrapper.slideUp(200);

            // Show the relevant wrapper
            if (mode === 'roles') {
                $rolesWrapper.slideDown(200);
            } else if (mode === 'membership') {
                $membershipsWrapper.slideDown(200);
            } else if (mode === 'capability') {
                $capabilityWrapper.slideDown(200);
            } else if (mode === 'schedule') {
                $scheduleWrapper.slideDown(200);
            }
        });
    });

})(jQuery);
