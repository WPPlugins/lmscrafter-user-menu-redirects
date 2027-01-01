<?php
/**
 * Redirect Activity Log
 *
 * Manages the redirect activity log — recording every redirect event
 * and providing an AJAX-powered viewer with CSV export.
 *
 * @package LMSCRSUMRedirection
 * @since   4.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class LMSC_RSUM_Redirect_Log
 *
 * Records redirect events and provides log viewing/export capabilities.
 *
 * @since 4.0.0
 */
class LMSC_RSUM_Redirect_Log {

    /**
     * Database table name (without prefix).
     *
     * @since 4.0.0
     * @var string
     */
    const TABLE_NAME = 'lmsc_rsum_redirect_log';

    /**
     * Maximum number of days to retain log entries.
     *
     * @since 4.0.0
     * @var int
     */
    const DEFAULT_RETENTION_DAYS = 30;

    /**
     * Current redirect-log table schema version.
     *
     * @since 5.5.0
     * @var string
     */
    const SCHEMA_VERSION = '1.0.0';

    /**
     * Option storing the installed redirect-log schema version.
     *
     * @since 5.5.0
     * @var string
     */
    const SCHEMA_OPTION = 'lmsc_rsum_redirect_log_schema_version';

    /**
     * Create the redirect log database table.
     *
     * Called on plugin activation and version upgrade.
     *
     * @since 4.0.0
     * @return void
     */
    public static function create_table(): void {
        self::maybe_upgrade_schema( true );
    }

    /**
     * Install or upgrade the redirect-log table when required.
     *
     * This method is safe to call on every plugin upgrade. The public helper
     * lets bootstrap code repair a missing table even when the plugin version
     * option itself is already current.
     *
     * @since 5.5.0
     * @param bool $force Run dbDelta even when the stored schema is current.
     * @return bool Whether the table exists at the current schema version.
     */
    public static function maybe_upgrade_schema( bool $force = false ): bool {
        $installed_version = (string) get_option( self::SCHEMA_OPTION, '' );

        if (
            ! $force
            && self::table_exists()
            && version_compare( $installed_version, self::SCHEMA_VERSION, '>=' )
        ) {
            return true;
        }

        self::run_schema_update();

        if ( ! self::table_exists() ) {
            return false;
        }

        update_option( self::SCHEMA_OPTION, self::SCHEMA_VERSION, false );

        return true;
    }

    /**
     * Run the idempotent dbDelta schema operation.
     *
     * @since 5.5.0
     * @return void
     */
    private static function run_schema_update(): void {
        global $wpdb;

        $table_name      = self::get_table_name();
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE $table_name (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL DEFAULT 0,
            username varchar(60) NOT NULL DEFAULT '',
            redirect_type varchar(30) NOT NULL DEFAULT 'login',
            rule_type varchar(50) NOT NULL DEFAULT '',
            rule_detail varchar(255) NOT NULL DEFAULT '',
            destination_url varchar(2083) NOT NULL DEFAULT '',
            source varchar(50) NOT NULL DEFAULT 'wp-login',
            ip_address varchar(45) NOT NULL DEFAULT '',
            created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
            PRIMARY KEY  (id),
            KEY user_id (user_id),
            KEY redirect_type (redirect_type),
            KEY created_at (created_at)
        ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
    }

    /**
     * Get the current site's full redirect-log table name.
     *
     * @since 5.5.0
     * @return string
     */
    public static function get_table_name(): string {
        global $wpdb;

        return $wpdb->prefix . self::TABLE_NAME;
    }

    /**
     * Determine whether the current site's redirect-log table exists.
     *
     * @since 5.5.0
     * @return bool
     */
    public static function table_exists(): bool {
        global $wpdb;

        $table_name = self::get_table_name();

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $found = $wpdb->get_var(
            $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table_name ) )
        );

        return $found === $table_name;
    }

    /**
     * Determine whether redirect activity logging is enabled.
     *
     * Missing settings retain the historic enabled behaviour for existing
     * installations. Storing an explicit false value stops future collection.
     *
     * @since 5.5.0
     * @return bool
     */
    public static function is_logging_enabled(): bool {
        $options = get_option( 'lmsc_rsum_options', [] );
        $options = is_array( $options ) ? $options : [];
        $enabled = array_key_exists( 'redirect_logging_enabled', $options )
            ? (bool) $options['redirect_logging_enabled']
            : true;

        /**
         * Filters whether redirect events are written to the activity log.
         *
         * @since 5.5.0
         * @param bool                 $enabled Whether logging is enabled.
         * @param array<string, mixed> $options Stored plugin options.
         */
        return (bool) apply_filters( 'lmsc_rsum_redirect_logging_enabled', $enabled, $options );
    }

    /**
     * Determine whether anonymized request IPs may be stored.
     *
     * IP collection now requires an explicit opt-in. Redirect logging remains
     * useful without this field, and existing rows are left untouched.
     *
     * @since 5.5.0
     * @return bool
     */
    public static function is_ip_logging_enabled(): bool {
        $options = get_option( 'lmsc_rsum_options', [] );
        $options = is_array( $options ) ? $options : [];
        $enabled = ! empty( $options['redirect_log_ip_enabled'] );

        /**
         * Filters whether anonymized request IPs may be stored in redirect logs.
         *
         * @since 5.5.0
         * @param bool                 $enabled Whether IP logging is enabled.
         * @param array<string, mixed> $options Stored plugin options.
         */
        return (bool) apply_filters( 'lmsc_rsum_redirect_log_ip_enabled', $enabled, $options );
    }

    /**
     * Log a redirect event.
     *
     * @since 4.0.0
     * @param array<string, mixed> $data {
     *     Log entry data.
     *
     *     @type int    $user_id        User ID.
     *     @type string $username       Username.
     *     @type string $redirect_type  'login' or 'logout'.
     *     @type string $rule_type      e.g. 'individual_user', 'first_login', 'role', 'global', etc.
     *     @type string $rule_detail    Human-readable detail of the matched rule.
     *     @type string $destination_url The final redirect URL.
     *     @type string $source         'wp-login', 'woocommerce', 'memberpress'.
     * }
     * @return bool Whether the event was written.
     */
    public static function log( array $data ): bool {
        global $wpdb;

        if ( ! self::is_logging_enabled() ) {
            return false;
        }

        $table_name = self::get_table_name();

        // Repair an interrupted/missing install on the first real write.
        if ( ! self::table_exists() && ! self::maybe_upgrade_schema( true ) ) {
            return false;
        }

        // IP collection is opt-in and is anonymized before storage.
        $ip = '';
        if ( self::is_ip_logging_enabled() && ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
            $ip = self::anonymize_ip( sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) );
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
        $inserted = $wpdb->insert(
            $table_name,
            [
                'user_id'         => absint( $data['user_id'] ?? 0 ),
                'username'        => sanitize_user( $data['username'] ?? '' ),
                'redirect_type'   => sanitize_key( $data['redirect_type'] ?? 'login' ),
                'rule_type'       => sanitize_text_field( $data['rule_type'] ?? '' ),
                // $wpdb rejects the whole row when a value is longer than its column.
                'rule_detail'     => mb_substr( sanitize_text_field( $data['rule_detail'] ?? '' ), 0, 255 ),
                'destination_url' => esc_url_raw( $data['destination_url'] ?? '' ),
                'source'          => sanitize_key( $data['source'] ?? 'wp-login' ),
                'ip_address'      => $ip,
                'created_at'      => current_time( 'mysql' ),
            ],
            [ '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' ]
        );

        return false !== $inserted;
    }

    /**
     * Anonymize an IPv4 or IPv6 address.
     *
     * IPv4 is reduced to /24 and IPv6 to /48. Invalid input is discarded.
     *
     * @since 5.5.0
     * @param string $ip Raw IP address.
     * @return string Anonymized IP, or an empty string for invalid input.
     */
    private static function anonymize_ip( string $ip ): string {
        if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
            return (string) preg_replace( '/\.\d+$/', '.0', $ip );
        }

        if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
            $packed = inet_pton( $ip );
            if ( false !== $packed ) {
                $anonymized = substr( $packed, 0, 6 ) . str_repeat( "\0", 10 );
                $rendered   = inet_ntop( $anonymized );

                return false === $rendered ? '' : $rendered;
            }
        }

        return '';
    }

    /**
     * Get log entries with pagination and filters.
     *
     * @since 4.0.0
     * @param array<string, mixed> $args Query arguments.
     * @return array{items: array, total: int, pages: int}
     */
    public static function get_entries( array $args = [] ): array {
        global $wpdb;

        $table_name = self::get_table_name();

        if ( ! self::table_exists() ) {
            return [
                'items' => [],
                'total' => 0,
                'pages' => 0,
            ];
        }

        $defaults = [
            'per_page'       => 20,
            'page'           => 1,
            'redirect_type'  => '',
            'search'         => '',
            'date_from'      => '',
            'date_to'        => '',
            'user_id'        => 0,
        ];

        $args = wp_parse_args( $args, $defaults );

        $where    = [];
        $values   = [];

        if ( ! empty( $args['user_id'] ) ) {
            $where[]  = 'user_id = %d';
            $values[] = (int) $args['user_id'];
        }

        if ( ! empty( $args['redirect_type'] ) ) {
            $where[]  = 'redirect_type = %s';
            $values[] = $args['redirect_type'];
        }

        if ( ! empty( $args['search'] ) ) {
            $where[]  = '(username LIKE %s OR rule_type LIKE %s OR rule_detail LIKE %s OR destination_url LIKE %s)';
            $search   = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $values[] = $search;
            $values[] = $search;
            $values[] = $search;
            $values[] = $search;
        }

        if ( ! empty( $args['date_from'] ) ) {
            $where[]  = 'created_at >= %s';
            $values[] = sanitize_text_field( $args['date_from'] ) . ' 00:00:00';
        }

        if ( ! empty( $args['date_to'] ) ) {
            $where[]  = 'created_at <= %s';
            $values[] = sanitize_text_field( $args['date_to'] ) . ' 23:59:59';
        }

        $where_sql = ! empty( $where ) ? 'WHERE ' . implode( ' AND ', $where ) : '';

        $offset   = max( 0, ( (int) $args['page'] - 1 ) * (int) $args['per_page'] );
        $per_page = max( 1, (int) $args['per_page'] );

        // Table/WHERE fragments are composed only from the trusted WordPress
        // prefix and the fixed predicates above; every external value is prepared.
        // phpcs:disable PluginCheck.Security.DirectDB.UnescapedDBParameter
        // Count total
        $count_sql = "SELECT COUNT(*) FROM {$table_name} {$where_sql}";
        if ( ! empty( $values ) ) {
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            $count_sql = $wpdb->prepare( $count_sql, $values );
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
        $total = (int) $wpdb->get_var( $count_sql );

        // Fetch items
        $query_values   = array_merge( $values, [ $per_page, $offset ] );
        $select_sql     = "SELECT * FROM {$table_name} {$where_sql} ORDER BY created_at DESC, id DESC LIMIT %d OFFSET %d";
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $prepared_sql   = $wpdb->prepare( $select_sql, $query_values );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
        $items          = $wpdb->get_results( $prepared_sql, ARRAY_A );
        // phpcs:enable PluginCheck.Security.DirectDB.UnescapedDBParameter

        return [
            'items' => is_array( $items ) ? $items : [],
            'total' => $total,
            'pages' => (int) ceil( $total / $per_page ),
        ];
    }

    /**
     * Get summary statistics for the log.
     *
     * @since 4.0.0
     * @return array<string, mixed>
     */
    public static function get_stats(): array {
        global $wpdb;

        $table_name = self::get_table_name();

        if ( ! self::table_exists() ) {
            return [
                'total_entries'   => 0,
                'logins_today'    => 0,
                'logouts_today'   => 0,
                'top_rule'        => '-',
                'unique_users_7d' => 0,
            ];
        }

        $today = current_time( 'Y-m-d' );

        // The table identifier is the trusted WordPress prefix plus a fixed suffix.
        // Values in variable predicates are passed through $wpdb->prepare().
        // phpcs:disable PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table_name}" );

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $logins_today = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table_name} WHERE redirect_type = 'login' AND DATE(created_at) = %s",
            $today
        ) );

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $logouts_today = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table_name} WHERE redirect_type = 'logout' AND DATE(created_at) = %s",
            $today
        ) );

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $top_rule = $wpdb->get_var(
            "SELECT rule_type FROM {$table_name} GROUP BY rule_type ORDER BY COUNT(*) DESC LIMIT 1"
        );

        $week_ago = current_datetime()->modify( '-7 days' )->format( 'Y-m-d' );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $unique_users_7d = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(DISTINCT user_id) FROM {$table_name} WHERE created_at >= %s",
            $week_ago . ' 00:00:00'
        ) );
        // phpcs:enable PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

        return [
            'total_entries'   => $total,
            'logins_today'    => $logins_today,
            'logouts_today'   => $logouts_today,
            'top_rule'        => $top_rule ?: '-',
            'unique_users_7d' => $unique_users_7d,
        ];
    }

    /**
     * Prune old log entries.
     *
     * Called via WP Cron daily.
     *
     * @since 4.0.0
     * @return void
     */
    public static function prune_old_entries(): void {
        global $wpdb;

        if ( ! self::table_exists() ) {
            return;
        }

        $table_name = self::get_table_name();

        $options = get_option( 'lmsc_rsum_options', [] );
        $options = is_array( $options ) ? $options : [];
        $configured_retention = isset( $options['redirect_log_retention_days'] )
            ? min( 365, max( 1, absint( $options['redirect_log_retention_days'] ) ) )
            : self::DEFAULT_RETENTION_DAYS;

        /**
         * Filters the number of days to retain redirect log entries.
         *
         * @since 4.0.0
         * @param int $days Retention period in days. Default 30.
         */
        $retention_days = (int) apply_filters( 'lmsc_rsum_redirect_log_retention_days', $configured_retention );
        $retention_days = min( 365, max( 1, $retention_days ) );

        // Rows are stored in site time, so the cutoff must use it too.
        $cutoff = current_datetime()->modify( "-{$retention_days} days" )->format( 'Y-m-d H:i:s' );

        // The table identifier is the trusted WordPress prefix plus a fixed suffix.
        // phpcs:disable PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $wpdb->query( $wpdb->prepare(
            "DELETE FROM {$table_name} WHERE created_at < %s",
            $cutoff
        ) );
        // phpcs:enable PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    }

    /**
     * Clear all log entries.
     *
     * @since 4.0.0
     * @return bool
     */
    public static function clear_all(): bool {
        global $wpdb;

        if ( ! self::table_exists() ) {
            return true;
        }

        $table_name = self::get_table_name();

        // The table identifier is the trusted WordPress prefix plus a fixed suffix.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        return false !== $wpdb->query( "TRUNCATE TABLE {$table_name}" );
    }

    /**
     * Delete every record of one user.
     *
     * @since 5.7.0
     * @param int $user_id User ID.
     * @return int|false Number of records deleted, or false when the database refused.
     */
    public static function delete_for_user( $user_id ) {
        global $wpdb;

        if ( (int) $user_id <= 0 || ! self::table_exists() ) {
            return 0;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        return $wpdb->delete( self::get_table_name(), [ 'user_id' => (int) $user_id ], [ '%d' ] );
    }

    /**
     * Generate CSV content from log entries.
     *
     * @since 4.0.0
     * @param array<string, mixed> $args Query arguments.
     * @return string CSV content.
     */
    public static function export_csv( array $args = [] ): string {
        $args['per_page'] = 10000; // Export up to 10k rows
        $args['page']     = 1;

        $result = self::get_entries( $args );

        $csv = "ID,Date/Time,User ID,Username,Type,Rule,Detail,Destination,Source,IP\n";

        foreach ( $result['items'] as $entry ) {
            $csv .= implode( ',', [
                (int) $entry['id'],
                $entry['created_at'],
                (int) $entry['user_id'],
                self::csv_cell( $entry['username'] ),
                $entry['redirect_type'],
                self::csv_cell( $entry['rule_type'] ),
                self::csv_cell( $entry['rule_detail'] ),
                self::csv_cell( $entry['destination_url'] ),
                $entry['source'],
                $entry['ip_address'],
            ] ) . "\n";
        }

        return $csv;
    }

    /** Quote a CSV value and stop spreadsheets from running it as a formula. */
    private static function csv_cell( $value ): string {
        $value = (string) $value;
        if ( '' !== $value && false !== strpos( "=+-@\t\r", $value[0] ) ) {
            $value = "'" . $value;
        }
        return '"' . str_replace( '"', '""', $value ) . '"';
    }
}
