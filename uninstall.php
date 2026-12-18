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

// If uninstall was not called by WordPress, exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

/**
 * Delete all plugin-owned options and transients for the current site.
 *
 * Prefix discovery covers current, legacy, dynamic rate-limit/wizard
 * transients, migration backups, rules, diagnostics, and schema versions.
 * delete_option() is used so WordPress invalidates only the relevant caches.
 *
 * @since 5.5.0
 * @return void
 */
function lmsc_rsum_uninstall_delete_site_options(): void {
    global $wpdb;

    // Delete known fixed transients through the API as well, so persistent
    // object-cache installations are cleaned even when no options rows exist.
    foreach ( [
        'lmsc_rsum_activation_redirect',
        'rsum_activation_redirect',
        'lmsc_rsum_error_queue',
        'lmsc_rsum_last_report_sent',
        'lmsc_rsum_heartbeat_sent',
    ] as $transient ) {
        delete_transient( $transient );
    }

    $patterns = [
        $wpdb->esc_like( 'lmsc_rsum_' ) . '%',
        $wpdb->esc_like( 'rsum_' ) . '%',
        $wpdb->esc_like( '_transient_lmsc_rsum_' ) . '%',
        $wpdb->esc_like( '_transient_timeout_lmsc_rsum_' ) . '%',
        $wpdb->esc_like( '_transient_rsum_' ) . '%',
        $wpdb->esc_like( '_transient_timeout_rsum_' ) . '%',
    ];

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $option_names = $wpdb->get_col(
        $wpdb->prepare(
            "SELECT option_name FROM {$wpdb->options}
             WHERE option_name = %s
                OR option_name LIKE %s
                OR option_name LIKE %s
                OR option_name LIKE %s
                OR option_name LIKE %s
                OR option_name LIKE %s
                OR option_name LIKE %s",
            'llrm',
            $patterns[0],
            $patterns[1],
            $patterns[2],
            $patterns[3],
            $patterns[4],
            $patterns[5]
        )
    );

    foreach ( $option_names as $option_name ) {
        delete_option( $option_name );
    }
}

/**
 * Delete plugin-owned navigation-menu item metadata on the current site.
 *
 * @since 5.5.0
 * @return void
 */
function lmsc_rsum_uninstall_delete_post_meta(): void {
    global $wpdb;

    do {
        $deleted_any = false;

        // Work in bounded batches and use the metadata API for targeted cache invalidation.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT DISTINCT post_id, meta_key FROM {$wpdb->postmeta}
                 WHERE meta_key LIKE %s OR meta_key LIKE %s
                 LIMIT 500",
                $wpdb->esc_like( '_lmsc_rsum_' ) . '%',
                $wpdb->esc_like( '_rsum_' ) . '%'
            ),
            ARRAY_A
        );

        foreach ( $rows as $row ) {
            if ( delete_post_meta( (int) $row['post_id'], $row['meta_key'] ) ) {
                $deleted_any = true;
            }
        }
    } while ( count( $rows ) === 500 && $deleted_any );
}

/**
 * Delete plugin cron events and the redirect-log table for the current site.
 *
 * @since 5.5.0
 * @return void
 */
function lmsc_rsum_uninstall_delete_site_runtime_data(): void {
    global $wpdb;

    foreach ( [
        'lmsc_rsum_daily_log_prune',
        'lmsc_rsum_send_error_report',
        'lmsc_rsum_heartbeat',
    ] as $hook ) {
        wp_clear_scheduled_hook( $hook );
    }

    $table_name = $wpdb->prefix . 'lmsc_rsum_redirect_log';
    // The identifier is composed only from WordPress's trusted table prefix and a fixed suffix.
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
    $wpdb->query( "DROP TABLE IF EXISTS `{$table_name}`" );
}

/**
 * Clean all site-scoped data for the current blog.
 *
 * @since 5.5.0
 * @return void
 */
function lmsc_rsum_uninstall_current_site(): void {
    lmsc_rsum_uninstall_delete_site_runtime_data();
    lmsc_rsum_uninstall_delete_post_meta();
    lmsc_rsum_uninstall_delete_site_options();
}

/**
 * Delete global plugin user metadata, including routing and wizard state.
 *
 * Unlike the Analytics "clear" action, full uninstall intentionally removes
 * first-login state because no plugin-owned data should remain.
 *
 * @since 5.5.0
 * @return void
 */
function lmsc_rsum_uninstall_delete_user_meta(): void {
    global $wpdb;

    do {
        $deleted_any = false;

        // User meta is network-global, so this runs once after all sites are cleaned.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT DISTINCT user_id, meta_key FROM {$wpdb->usermeta}
                 WHERE meta_key LIKE %s OR meta_key LIKE %s
                 LIMIT 500",
                $wpdb->esc_like( 'lmsc_rsum_' ) . '%',
                $wpdb->esc_like( 'rsum_' ) . '%'
            ),
            ARRAY_A
        );

        foreach ( $rows as $row ) {
            if ( delete_user_meta( (int) $row['user_id'], $row['meta_key'] ) ) {
                $deleted_any = true;
            }
        }
    } while ( count( $rows ) === 500 && $deleted_any );
}

/**
 * Delete any plugin-prefixed network options and site transients.
 *
 * The current code does not create network options, but cleanup is included so
 * network-scoped data from older or future versions cannot be orphaned.
 *
 * @since 5.5.0
 * @return void
 */
function lmsc_rsum_uninstall_delete_network_options(): void {
    global $wpdb;

    if ( ! is_multisite() ) {
        return;
    }

    $patterns = [
        $wpdb->esc_like( 'lmsc_rsum_' ) . '%',
        $wpdb->esc_like( 'rsum_' ) . '%',
        $wpdb->esc_like( '_site_transient_lmsc_rsum_' ) . '%',
        $wpdb->esc_like( '_site_transient_timeout_lmsc_rsum_' ) . '%',
        $wpdb->esc_like( '_site_transient_rsum_' ) . '%',
        $wpdb->esc_like( '_site_transient_timeout_rsum_' ) . '%',
    ];

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $network_options = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT site_id, meta_key FROM {$wpdb->sitemeta}
             WHERE meta_key = %s
                OR meta_key LIKE %s
                OR meta_key LIKE %s
                OR meta_key LIKE %s
                OR meta_key LIKE %s
                OR meta_key LIKE %s
                OR meta_key LIKE %s",
            'llrm',
            $patterns[0],
            $patterns[1],
            $patterns[2],
            $patterns[3],
            $patterns[4],
            $patterns[5]
        ),
        ARRAY_A
    );

    foreach ( $network_options as $network_option ) {
        delete_network_option( (int) $network_option['site_id'], $network_option['meta_key'] );
    }
}

if ( is_multisite() ) {
    $lmsc_rsum_uninstall_offset = 0;
    $lmsc_rsum_uninstall_limit  = 100;

    do {
        $lmsc_rsum_uninstall_site_ids = get_sites(
            [
                'fields' => 'ids',
                'number' => $lmsc_rsum_uninstall_limit,
                'offset' => $lmsc_rsum_uninstall_offset,
                'orderby' => 'id',
                'order'   => 'ASC',
            ]
        );

        foreach ( $lmsc_rsum_uninstall_site_ids as $lmsc_rsum_uninstall_site_id ) {
            switch_to_blog( (int) $lmsc_rsum_uninstall_site_id );
            lmsc_rsum_uninstall_current_site();
            restore_current_blog();
        }

        $lmsc_rsum_uninstall_offset += $lmsc_rsum_uninstall_limit;
    } while ( count( $lmsc_rsum_uninstall_site_ids ) === $lmsc_rsum_uninstall_limit );

    lmsc_rsum_uninstall_delete_network_options();
} else {
    lmsc_rsum_uninstall_current_site();
}

lmsc_rsum_uninstall_delete_user_meta();

wp_clear_scheduled_hook( 'lmsc_rsum_installation_report' );
delete_option( 'lmsc_rsum_telemetry_identity' );
delete_option( 'lmsc_rsum_telemetry_delivery' );
