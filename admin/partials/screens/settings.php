<?php
/**
 * Settings: backend access, privacy, and installation reporting.
 *
 * In scope: $this->options (with defaults).
 *
 * @package LMSCRSUMRedirection
 * @since   6.0.0
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// This view is required from a class method; its variables are method-local.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$o      = $this->options;
$stored = get_option( 'lmsc_rsum_options', [] );
$stored = is_array( $stored ) ? $stored : [];
// A missing key means an upgraded site that was already recording, so show
// what the site really does.
$counts  = (bool) ( $stored['analytics_enabled'] ?? true );
$records = (bool) ( $stored['redirect_logging_enabled'] ?? true );
$days    = [
    7   => __( '7 days', 'lmscrafter-user-menu-redirects' ),
    30  => __( '30 days', 'lmscrafter-user-menu-redirects' ),
    90  => __( '90 days', 'lmscrafter-user-menu-redirects' ),
    365 => __( '1 year', 'lmscrafter-user-menu-redirects' ),
];
$keep = (int) $o['redirect_log_retention_days'];
if ( ! isset( $days[ $keep ] ) ) {
    /* translators: %d: number of days. */
    $days[ $keep ] = sprintf( _n( '%d day', '%d days', $keep, 'lmscrafter-user-menu-redirects' ), $keep );
    ksort( $days );
}
?>
<div class="lra-page-head">
    <div>
        <h2 class="lra-title"><?php esc_html_e( 'Settings', 'lmscrafter-user-menu-redirects' ); ?></h2>
        <p class="lra-muted"><?php esc_html_e( 'Backend access and privacy.', 'lmscrafter-user-menu-redirects' ); ?></p>
    </div>
</div>

<?php LMSC_RSUM_Settings::open_form( 'settings' ); ?>
    <div class="lra-columns">
        <section class="lra-card" id="access">
            <div class="lra-head">
                <div>
                    <h3><?php esc_html_e( 'Keep members out of the WordPress backend', 'lmscrafter-user-menu-redirects' ); ?></h3>
                    <p class="lra-muted"><?php esc_html_e( 'Administrators always keep access.', 'lmscrafter-user-menu-redirects' ); ?></p>
                </div>
            </div>
            <div class="lra-toggle">
                <?php LMSC_RSUM_Fields::toggle( 'hide_admin_bar_enabled', ! empty( $o['hide_admin_bar_enabled'] ), __( 'Hide the black toolbar', 'lmscrafter-user-menu-redirects' ), __( 'The roles you tick no longer see the WordPress bar at the top of your site.', 'lmscrafter-user-menu-redirects' ) ); ?>
                <fieldset class="lra-toggle-more" data-depends="hide_admin_bar_enabled" data-values="1">
                    <legend class="screen-reader-text"><?php esc_html_e( 'Hide it for', 'lmscrafter-user-menu-redirects' ); ?></legend>
                    <?php LMSC_RSUM_Fields::roles( 'hide_admin_bar_roles', (array) $o['hide_admin_bar_roles'] ); ?>
                </fieldset>
            </div>
            <div class="lra-toggle">
                <?php LMSC_RSUM_Fields::toggle( 'restrict_admin_enabled', ! empty( $o['restrict_admin_enabled'] ), __( 'Block /wp-admin/', 'lmscrafter-user-menu-redirects' ), __( 'The roles you tick are sent to the page below when they open the dashboard. Forms on your site keep working.', 'lmscrafter-user-menu-redirects' ) ); ?>
                <fieldset class="lra-toggle-more" data-depends="restrict_admin_enabled" data-values="1">
                    <legend class="screen-reader-text"><?php esc_html_e( 'Block it for', 'lmscrafter-user-menu-redirects' ); ?></legend>
                    <?php LMSC_RSUM_Fields::roles( 'restrict_admin_roles', (array) $o['restrict_admin_roles'] ); ?>
                    <label class="lra-label" for="lmsc-restrict-page"><?php esc_html_e( 'Send them to', 'lmscrafter-user-menu-redirects' ); ?></label>
                    <?php LMSC_RSUM_Fields::page( LMSC_RSUM_Fields::name( 'restrict_admin_redirect' ), (string) $o['restrict_admin_redirect'], 'lmsc-restrict-page', __( 'Home page', 'lmscrafter-user-menu-redirects' ) ); ?>
                </fieldset>
            </div>
        </section>

        <div class="lra-stack">
            <section class="lra-card" id="privacy">
                <div class="lra-head">
                    <div>
                        <h3><?php esc_html_e( 'Privacy', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p class="lra-muted"><?php esc_html_e( 'Kept in your own database.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="lra-toggle">
                    <?php LMSC_RSUM_Fields::toggle( 'redirect_logging_enabled', $records, __( 'Keep a redirect history', 'lmscrafter-user-menu-redirects' ), __( 'Who was sent where, and why. Read it under Tools.', 'lmscrafter-user-menu-redirects' ) ); ?>
                    <div class="lra-toggle-more lra-fields is-inline" data-depends="redirect_logging_enabled" data-values="1">
                        <label for="lmsc-keep-days"><?php esc_html_e( 'Delete after', 'lmscrafter-user-menu-redirects' ); ?></label>
                        <?php LMSC_RSUM_Fields::select( $o, 'redirect_log_retention_days', $days, 'lmsc-keep-days' ); ?>
                    </div>
                </div>
                <div class="lra-toggle" data-depends="redirect_logging_enabled" data-values="1"><?php LMSC_RSUM_Fields::toggle( 'redirect_log_ip_enabled', ! empty( $o['redirect_log_ip_enabled'] ), __( 'Also store a shortened IP address', 'lmscrafter-user-menu-redirects' ), __( 'The last part is removed, for example 203.0.113.0.', 'lmscrafter-user-menu-redirects' ) ); ?></div>
                <div class="lra-toggle"><?php LMSC_RSUM_Fields::toggle( 'analytics_enabled', $counts, __( 'Count logins', 'lmscrafter-user-menu-redirects' ), __( 'Shows the totals on the WordPress dashboard.', 'lmscrafter-user-menu-redirects' ) ); ?></div>
            </section>

            <section class="lra-card" id="reporting">
                <div class="lra-head"><h3><?php esc_html_e( 'Help us improve LoginRoute', 'lmscrafter-user-menu-redirects' ); ?></h3></div>
                <div class="lra-toggle"><?php LMSC_RSUM_Fields::toggle( 'installation_reporting_enabled', LMSC_RSUM_Telemetry::enabled(), __( 'Send installation details to LMS Crafter', 'lmscrafter-user-menu-redirects' ), __( 'Your website address, administrator email, plugin version, and environment type go to lmscrafter.com about once a day. No visitor data and no redirect history. Off until you turn it on.', 'lmscrafter-user-menu-redirects' ) ); ?></div>
            </section>
        </div>
    </div>
    <div class="lra-save-bar"><?php LMSC_RSUM_Fields::save_bar(); ?></div>
</form>
