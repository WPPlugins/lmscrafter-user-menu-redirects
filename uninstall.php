<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package     LMSCRSUMRedirection
 * @author      LMS Crafter LTD
 * @copyright   2026 LMS Crafter LTD
 * @license     GPL-2.0-or-later
 * @since       3.0.0
 */

// If uninstall not called from WordPress, then exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// Delete plugin options (new prefixed names).
$lmsc_rsum_options_to_delete = [
    'lmsc_rsum_options',
    'lmsc_rsum_version',
    'lmsc_rsum_activation_time',
    'lmsc_rsum_installed_time',
    'lmsc_rsum_email_subscribed',
    'lmsc_rsum_subscriber_email',
    'lmsc_rsum_subscription_date',
    'lmsc_rsum_migrated_from_llrm',
    'lmsc_rsum_migrated_from_rsum',
    'lmsc_rsum_migration_date',
    'lmsc_rsum_activation_notice_dismissed',
    // Legacy options (old prefix)
    'rsum_options',
    'rsum_version',
    'rsum_activation_time',
    'rsum_installed_time',
    'rsum_email_subscribed',
    'rsum_subscriber_email',
    'rsum_subscription_date',
    'rsum_migrated_from_llrm',
    'rsum_migration_date',
    'rsum_activation_notice_dismissed',
    'rsum_settings',
];

foreach ( $lmsc_rsum_options_to_delete as $lmsc_rsum_option ) {
    delete_option( $lmsc_rsum_option );
}

// Delete legacy options from old plugin.
delete_option( 'llrm' );

// Delete transients.
delete_transient( 'lmsc_rsum_activation_redirect' );
delete_transient( 'rsum_activation_redirect' );

// Delete user meta added by the plugin (Analytics).
global $wpdb;
$lmsc_rsum_meta_keys = [
    'lmsc_rsum_login_count',
    'lmsc_rsum_last_login',
    'lmsc_rsum_first_login',
    // Legacy meta keys
    'rsum_login_count',
    'rsum_last_login',
    'rsum_first_login',
];

foreach ( $lmsc_rsum_meta_keys as $lmsc_rsum_key ) {
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->usermeta} WHERE meta_key = %s", $lmsc_rsum_key ) );
}

// Delete post meta with visibility settings.
$lmsc_rsum_post_meta_keys = [
    '_lmsc_rsum_visibility_mode',
    '_lmsc_rsum_visibility_roles',
    '_lmsc_rsum_visibility_memberships',
    // Legacy meta keys
    '_rsum_visibility_mode',
    '_rsum_visibility_roles',
    '_rsum_visibility_memberships',
];

foreach ( $lmsc_rsum_post_meta_keys as $lmsc_rsum_key ) {
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE meta_key = %s", $lmsc_rsum_key ) );
}

// Clean up diagnostics module data.
delete_option( 'lmsc_rsum_diagnostics_notice_dismissed' );
delete_option( 'lmsc_rsum_sent_error_hashes' );
delete_transient( 'lmsc_rsum_error_queue' );
delete_transient( 'lmsc_rsum_last_report_sent' );
delete_transient( 'lmsc_rsum_heartbeat_sent' );
wp_clear_scheduled_hook( 'lmsc_rsum_send_error_report' );
wp_clear_scheduled_hook( 'lmsc_rsum_heartbeat' );

// Clear any cached data.
wp_cache_flush();