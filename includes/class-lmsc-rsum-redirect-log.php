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
     * Create the redirect log database table.
     *
     * Called on plugin activation and version upgrade.
     *
     * @since 4.0.0
     * @return void
     */
    public static function create_table(): void {
        global $wpdb;

        $table_name      = $wpdb->prefix . self::TABLE_NAME;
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
     * @return void
     */
    public static function log( array $data ): void {
        global $wpdb;

        $table_name = $wpdb->prefix . self::TABLE_NAME;

        // Check the table exists before writing
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $table_exists = $wpdb->get_var(
            $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name )
        );

        if ( $table_exists !== $table_name ) {
            return; // Table not yet created — silently skip
        }

        // Anonymize IP if possible (store last octet as 0)
        $ip = '';
        if ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
            $ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
            // Privacy: mask last octet for GDPR compliance
            if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
                $ip = preg_replace( '/\.\d+$/', '.0', $ip );
            }
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
        $wpdb->insert(
            $table_name,
            [
                'user_id'         => absint( $data['user_id'] ?? 0 ),
                'username'        => sanitize_user( $data['username'] ?? '' ),
                'redirect_type'   => sanitize_key( $data['redirect_type'] ?? 'login' ),
                'rule_type'       => sanitize_text_field( $data['rule_type'] ?? '' ),
                'rule_detail'     => sanitize_text_field( $data['rule_detail'] ?? '' ),
                'destination_url' => esc_url_raw( $data['destination_url'] ?? '' ),
                'source'          => sanitize_key( $data['source'] ?? 'wp-login' ),
                'ip_address'      => $ip,
                'created_at'      => current_time( 'mysql' ),
            ],
            [ '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' ]
        );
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

        $table_name = $wpdb->prefix . self::TABLE_NAME;

        $defaults = [
            'per_page'       => 20,
            'page'           => 1,
            'redirect_type'  => '',
            'search'         => '',
            'date_from'      => '',
            'date_to'        => '',
        ];

        $args = wp_parse_args( $args, $defaults );

        $where    = [];
        $values   = [];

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
        $select_sql     = "SELECT * FROM {$table_name} {$where_sql} ORDER BY created_at DESC LIMIT %d OFFSET %d";
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $prepared_sql   = $wpdb->prepare( $select_sql, $query_values );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
        $items          = $wpdb->get_results( $prepared_sql, ARRAY_A );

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

        $table_name = $wpdb->prefix . self::TABLE_NAME;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $table_exists = $wpdb->get_var(
            $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name )
        );

        if ( $table_exists !== $table_name ) {
            return [
                'total_entries'   => 0,
                'logins_today'    => 0,
                'logouts_today'   => 0,
                'top_rule'        => '-',
                'unique_users_7d' => 0,
            ];
        }

        $today = current_time( 'Y-m-d' );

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

        $week_ago = gmdate( 'Y-m-d', strtotime( '-7 days' ) );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $unique_users_7d = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(DISTINCT user_id) FROM {$table_name} WHERE created_at >= %s",
            $week_ago . ' 00:00:00'
        ) );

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

        $table_name = $wpdb->prefix . self::TABLE_NAME;

        /**
         * Filters the number of days to retain redirect log entries.
         *
         * @since 4.0.0
         * @param int $days Retention period in days. Default 30.
         */
        $retention_days = (int) apply_filters( 'lmsc_rsum_redirect_log_retention_days', self::DEFAULT_RETENTION_DAYS );

        $cutoff = gmdate( 'Y-m-d H:i:s', strtotime( "-{$retention_days} days" ) );

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $wpdb->query( $wpdb->prepare(
            "DELETE FROM {$table_name} WHERE created_at < %s",
            $cutoff
        ) );
    }

    /**
     * Clear all log entries.
     *
     * @since 4.0.0
     * @return bool
     */
    public static function clear_all(): bool {
        global $wpdb;

        $table_name = $wpdb->prefix . self::TABLE_NAME;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        return false !== $wpdb->query( "TRUNCATE TABLE {$table_name}" );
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
            $csv .= sprintf(
                "%d,%s,%d,%s,%s,%s,%s,%s,%s,%s\n",
                $entry['id'],
                $entry['created_at'],
                $entry['user_id'],
                '"' . str_replace( '"', '""', $entry['username'] ) . '"',
                $entry['redirect_type'],
                '"' . str_replace( '"', '""', $entry['rule_type'] ) . '"',
                '"' . str_replace( '"', '""', $entry['rule_detail'] ) . '"',
                '"' . str_replace( '"', '""', $entry['destination_url'] ) . '"',
                $entry['source'],
                $entry['ip_address']
            );
        }

        return $csv;
    }
}
