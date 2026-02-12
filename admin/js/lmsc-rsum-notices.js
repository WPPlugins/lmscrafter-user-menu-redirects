/**
 * LMSCrafter User Menu & Redirects - Admin Notices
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
            var $notice = $(this).closest('.rsum-admin-notice');

            $.ajax({
                url: lmscRsumNotices.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'lmsc_rsum_dismiss_notice',
                    nonce: lmscRsumNotices.nonce
                }
            });
        });

        // Handle review notice dismiss
        $(document).on('click', '.rsum-dismiss-review, .rsum-dismiss-review-forever', function (e) {
            e.preventDefault();
            var forever = $(this).hasClass('rsum-dismiss-review-forever');
            $.post(lmscRsumNotices.ajaxUrl, {
                action: 'lmsc_rsum_dismiss_review',
                nonce: lmscRsumNotices.reviewNonce,
                forever: forever ? 1 : 0
            });
            $(this).closest('.notice').fadeOut();
        });
    });

})(jQuery);

