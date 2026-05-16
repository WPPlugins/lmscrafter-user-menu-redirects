<?php
/**
 * Wizard step 4 — done.
 *
 * @package LMSCRSUMRedirection
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<section class="lmsc-wizard-step lmsc-wizard-step-4" data-step="4" hidden>
    <div class="lmsc-wizard-done-icon">
        <span class="dashicons dashicons-yes" aria-hidden="true"></span>
    </div>

    <h2><?php esc_html_e( 'All set.', 'lmscrafter-user-menu-redirects' ); ?></h2>
    <p class="lmsc-wizard-lede">
        <?php esc_html_e( 'Your basic redirect setup is saved. You can come back to this wizard any time from the plugin row on the Plugins screen.', 'lmscrafter-user-menu-redirects' ); ?>
    </p>

    <div class="lmsc-wizard-done-actions">
        <a class="button button-primary button-large" href="<?php echo esc_url( admin_url( 'options-general.php?page=rsum-settings' ) ); ?>">
            <span class="dashicons dashicons-admin-settings" aria-hidden="true"></span>
            <?php esc_html_e( 'Open Settings', 'lmscrafter-user-menu-redirects' ); ?>
        </a>
        <a class="button" href="<?php echo esc_url( admin_url( 'nav-menus.php' ) ); ?>">
            <span class="dashicons dashicons-menu" aria-hidden="true"></span>
            <?php esc_html_e( 'Edit Menus', 'lmscrafter-user-menu-redirects' ); ?>
        </a>
        <a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener">
            <span class="dashicons dashicons-admin-site-alt3" aria-hidden="true"></span>
            <?php esc_html_e( 'View Site', 'lmscrafter-user-menu-redirects' ); ?>
        </a>
    </div>

    <p class="lmsc-wizard-rerun-hint">
        <a href="<?php echo esc_url( LMSC_RSUM_Setup_Wizard::get_url() ); ?>">
            <?php esc_html_e( 'Re-run the wizard', 'lmscrafter-user-menu-redirects' ); ?>
        </a>
    </p>
</section>
