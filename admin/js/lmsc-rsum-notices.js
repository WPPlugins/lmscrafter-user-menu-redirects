/**
 * Login Logout Menu & Redirect - Admin Notices
 *
 * Handle admin notice dismissal.
 *
 * @package RSUMRedirection
 * @since   3.0.0
 */

(function ($) {
    'use strict';

    $(document).ready(function () {
        // Handle dismissible notices
        $(document).on('click', '.rsum-admin-notice .notice-dismiss', function () {
            $.ajax({
                url: lmscRsumNotices.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'lmsc_rsum_dismiss_notice',
                    nonce: lmscRsumNotices.nonce
                }
            });
        });
    });

})(jQuery);

