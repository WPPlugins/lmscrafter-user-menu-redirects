<?php
/**
 * Wizard step 3 — test redirect.
 *
 * Reuses the existing wp_ajax_lmsc_rsum_test_redirect endpoint
 * (`LMSC_RSUM_Admin::ajax_test_redirect()`). The admin nonce for that
 * endpoint is localised on this page so the JS can call it directly.
 *
 * @package LMSCRSUMRedirection
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$current_user      = wp_get_current_user();
$prefill_username  = $current_user instanceof WP_User ? $current_user->user_login : '';
?>
<section class="lmsc-wizard-step lmsc-wizard-step-3" data-step="3" hidden>
    <h2><?php esc_html_e( 'Test your redirect', 'lmscrafter-user-menu-redirects' ); ?></h2>
    <p class="lmsc-wizard-lede">
        <?php esc_html_e( 'Pick a user and see which rule would fire. This does not actually redirect anyone.', 'lmscrafter-user-menu-redirects' ); ?>
    </p>

    <div class="lmsc-wizard-test-form">
        <label for="lmsc-wizard-test-username">
            <?php esc_html_e( 'Username or email', 'lmscrafter-user-menu-redirects' ); ?>
        </label>
        <input type="text" id="lmsc-wizard-test-username" value="<?php echo esc_attr( $prefill_username ); ?>"
               placeholder="<?php esc_attr_e( 'e.g. admin or user@example.com', 'lmscrafter-user-menu-redirects' ); ?>" />

        <fieldset class="lmsc-wizard-test-mode">
            <legend class="screen-reader-text"><?php esc_html_e( 'Test mode', 'lmscrafter-user-menu-redirects' ); ?></legend>
            <label>
                <input type="radio" name="lmsc-wizard-test-mode" value="login" checked />
                <?php esc_html_e( 'Login', 'lmscrafter-user-menu-redirects' ); ?>
            </label>
            <label>
                <input type="radio" name="lmsc-wizard-test-mode" value="logout" />
                <?php esc_html_e( 'Logout', 'lmscrafter-user-menu-redirects' ); ?>
            </label>
        </fieldset>

        <button type="button" id="lmsc-wizard-test-btn" class="button button-secondary">
            <span class="dashicons dashicons-search" aria-hidden="true"></span>
            <?php esc_html_e( 'Test redirect', 'lmscrafter-user-menu-redirects' ); ?>
        </button>
    </div>

    <div id="lmsc-wizard-test-result" class="lmsc-wizard-test-result" hidden></div>

    <footer class="lmsc-wizard-actions">
        <button type="button" class="button lmsc-wizard-back" data-goto="2">
            <span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span>
            <?php esc_html_e( 'Back', 'lmscrafter-user-menu-redirects' ); ?>
        </button>
        <button type="button" class="button button-primary button-large lmsc-wizard-next" data-goto="4">
            <?php esc_html_e( 'Finish setup', 'lmscrafter-user-menu-redirects' ); ?>
            <span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
        </button>
    </footer>
</section>
