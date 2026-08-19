<?php
/**
 * Analytics Class
 *
 * Handles user login tracking and analytics dashboard.
 *
 * @package LMSCRSUMRedirection
 * @since   3.5.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class LMSC_RSUM_Analytics
 *
 * User login analytics tracking and reporting.
 *
 * @since 3.5.0
 */
class LMSC_RSUM_Analytics {

    /**
     * Determine whether login analytics collection is enabled.
     *
     * Existing installations did not have an explicit setting, so an absent
     * key keeps the historical enabled behaviour. New installs can store an
     * explicit false value, and integrators can override the result by filter.
     *
     * @since 5.5.0
     * @return bool
     */
    public static function is_tracking_enabled(): bool {
        $options = get_option( 'lmsc_rsum_options', [] );
        $options = is_array( $options ) ? $options : [];
        $enabled = array_key_exists( 'analytics_enabled', $options )
            ? (bool) $options['analytics_enabled']
            : true;

        /**
         * Filters whether login analytics are collected.
         *
         * @since 5.5.0
         * @param bool                 $enabled Whether collection is enabled.
         * @param array<string, mixed> $options Stored plugin options.
         */
        return (bool) apply_filters( 'lmsc_rsum_analytics_tracking_enabled', $enabled, $options );
    }

    /**
     * Capability required to view and manage user analytics.
     *
     * @since 5.5.0
     * @return string
     */
    public static function get_analytics_capability(): string {
        /**
         * Filters the capability required to view and manage login analytics.
         *
         * @since 5.5.0
         * @param string $capability Required capability.
         */
        $capability = (string) apply_filters( 'lmsc_rsum_analytics_capability', 'manage_options' );

        return $capability !== '' ? $capability : 'manage_options';
    }

    /**
     * Track user login.
     *
     * Called on wp_login hook to record login data.
     *
     * @since 3.5.0
     * @param string   $user_login Username.
     * @param \WP_User $user       User object.
     * @return void
     */
    public function track_user_login( string $user_login, \WP_User $user ): void {
        if ( ! self::is_tracking_enabled() ) {
            return;
        }

        $user_id = $user->ID;
        $now = time();

        // Migrate old data if needed
        $this->maybe_migrate_user_meta( $user_id );

        // Increment login count
        $login_count = (int) get_user_meta( $user_id, 'lmsc_rsum_login_count', true );
        update_user_meta( $user_id, 'lmsc_rsum_login_count', $login_count + 1 );

        // Update last login
        update_user_meta( $user_id, 'lmsc_rsum_last_login', $now );

        // Note: We intentionally do NOT set lmsc_rsum_first_login here.
        // The wp_login action fires BEFORE the login_redirect filter, so setting
        // the meta here would prevent the first login redirect from ever triggering.
        // The first login meta is managed by filter_login_redirect() in the public class,
        // which checks and sets it during the redirect decision process.
        // If analytics needs to know if this was a first login, check login_count === 1.
    }

    /**
     * Migrate user meta from old prefixes.
     *
     * @param int $user_id User ID.
     */
    private function maybe_migrate_user_meta( int $user_id ): void {
        if ( get_user_meta( $user_id, 'lmsc_rsum_migrated', true ) ) {
            return;
        }

        $map = [
            'rsum_login_count' => 'lmsc_rsum_login_count',
            'rsum_last_login'  => 'lmsc_rsum_last_login',
            'rsum_first_login' => 'lmsc_rsum_first_login',
        ];

        foreach ( $map as $old_key => $new_key ) {
            $old_val = get_user_meta( $user_id, $old_key, true );
            if ( $old_val ) {
                update_user_meta( $user_id, $new_key, $old_val );
                // Optional: delete_user_meta( $user_id, $old_key );
            }
        }

        update_user_meta( $user_id, 'lmsc_rsum_migrated', true );
    }

    /**
     * Get all users with login statistics.
     *
     * Uses WP_User_Query with meta_key ordering for efficient database-level
     * pagination instead of fetching all users into memory.
     *
     * @since 3.5.0
     * @param int    $limit   Number of users to return. 0 for all.
     * @param string $orderby Order by field (login_count, last_login).
     * @param int    $offset  Number of users to skip (for pagination).
     * @return array<int, array<string, mixed>>
     */
    public function get_all_users_stats( int $limit = 0, string $orderby = 'last_login', int $offset = 0 ): array {
        $meta_key = $orderby === 'login_count' ? 'lmsc_rsum_login_count' : 'lmsc_rsum_last_login';

        $args = [
            'fields'   => [ 'ID', 'user_login', 'user_email', 'display_name' ],
            'meta_key' => $meta_key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
            'orderby'  => 'meta_value_num',
            'order'    => 'DESC',
        ];

        if ( $limit > 0 ) {
            $args['number'] = $limit;
        }

        if ( $offset > 0 ) {
            $args['offset'] = $offset;
        }

        $users = get_users( $args );
        $stats = [];

        foreach ( $users as $user ) {
            $this->maybe_migrate_user_meta( $user->ID );

            $login_count = (int) get_user_meta( $user->ID, 'lmsc_rsum_login_count', true );
            $last_login  = get_user_meta( $user->ID, 'lmsc_rsum_last_login', true );
            $first_login = get_user_meta( $user->ID, 'lmsc_rsum_first_login', true );

            $stats[] = [
                'id'           => $user->ID,
                'username'     => $user->user_login,
                'display_name' => $user->display_name,
                'email'        => $user->user_email,
                'login_count'  => $login_count,
                'last_login'   => $last_login ? (int) $last_login : 0,
                'first_login'  => $first_login ? (int) $first_login : 0,
            ];
        }

        return $stats;
    }

    /**
     * Get the total number of users who have login tracking data.
     *
     * @since 3.8.2
     * @return int
     */
    public function get_tracked_users_count(): int {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        return (int) $wpdb->get_var(
            "SELECT COUNT(DISTINCT user_id) FROM {$wpdb->usermeta} WHERE meta_key = 'lmsc_rsum_login_count'"
        );
    }

    /**
     * Get paginated user stats with total count.
     *
     * @since 3.8.2
     * @param int    $page     Current page (1-indexed).
     * @param int    $per_page Items per page.
     * @param string $orderby  Order by field.
     * @return array{users: array, total: int, pages: int}
     */
    public function get_users_stats_paged( int $page = 1, int $per_page = 20, string $orderby = 'last_login' ): array {
        $total  = $this->get_tracked_users_count();
        $pages  = (int) ceil( $total / $per_page );
        $offset = ( $page - 1 ) * $per_page;

        return [
            'users' => $this->get_all_users_stats( $per_page, $orderby, $offset ),
            'total' => $total,
            'pages' => max( 1, $pages ),
        ];
    }

    /**
     * Get dashboard statistics.
     *
     * @since 3.5.0
     * @return array<string, mixed>
     */
    public function get_dashboard_stats(): array {
        global $wpdb;

        $now = time();
        $today_start = strtotime( 'today midnight', $now );
        $week_start = strtotime( '-7 days', $now );

        // Total users
        $total_users = count_users();

        // Users logged in today
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $logged_today = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(DISTINCT user_id) FROM {$wpdb->usermeta} 
             WHERE meta_key = 'lmsc_rsum_last_login' AND meta_value >= %d",
            $today_start
        ) );

        // Users logged in this week
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $logged_week = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(DISTINCT user_id) FROM {$wpdb->usermeta} 
             WHERE meta_key = 'lmsc_rsum_last_login' AND meta_value >= %d",
            $week_start
        ) );

        // Total logins tracked
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $total_logins = (int) $wpdb->get_var(
            "SELECT SUM(CAST(meta_value AS UNSIGNED)) FROM {$wpdb->usermeta} 
             WHERE meta_key = 'lmsc_rsum_login_count'"
        );

        // Top 5 active users
        $top_users = $this->get_all_users_stats( 5, 'login_count' );

        return [
            'total_users'   => $total_users['total_users'] ?? 0,
            'logged_today'  => $logged_today,
            'logged_week'   => $logged_week,
            'total_logins'  => $total_logins,
            'top_users'     => $top_users,
        ];
    }

    /**
     * Render dashboard widget.
     *
     * @since 3.5.0
     * @return void
     */
    public function render_dashboard_widget(): void {
        if ( ! current_user_can( self::get_analytics_capability() ) ) {
            return;
        }

        $stats = $this->get_dashboard_stats();
        ?>
        <div class="lmsc-rsum-dashboard-widget">
            <div class="lmsc-rsum-stats-grid">
                <div class="lmsc-rsum-stat-box">
                    <span class="lmsc-rsum-stat-number"><?php echo esc_html( number_format_i18n( $stats['total_users'] ) ); ?></span>
                    <span class="lmsc-rsum-stat-label"><?php esc_html_e( 'Total Users', 'lmscrafter-user-menu-redirects' ); ?></span>
                </div>
                <div class="lmsc-rsum-stat-box">
                    <span class="lmsc-rsum-stat-number"><?php echo esc_html( number_format_i18n( $stats['total_logins'] ) ); ?></span>
                    <span class="lmsc-rsum-stat-label"><?php esc_html_e( 'Total Logins', 'lmscrafter-user-menu-redirects' ); ?></span>
                </div>
                <div class="lmsc-rsum-stat-box">
                    <span class="lmsc-rsum-stat-number"><?php echo esc_html( number_format_i18n( $stats['logged_today'] ) ); ?></span>
                    <span class="lmsc-rsum-stat-label"><?php esc_html_e( 'Logged In Today', 'lmscrafter-user-menu-redirects' ); ?></span>
                </div>
                <div class="lmsc-rsum-stat-box">
                    <span class="lmsc-rsum-stat-number"><?php echo esc_html( number_format_i18n( $stats['logged_week'] ) ); ?></span>
                    <span class="lmsc-rsum-stat-label"><?php esc_html_e( 'This Week', 'lmscrafter-user-menu-redirects' ); ?></span>
                </div>
            </div>

            <?php if ( ! empty( $stats['top_users'] ) ) : ?>
            <div class="lmsc-rsum-top-users">
                <h4>🏆 <?php esc_html_e( 'Most Active Users', 'lmscrafter-user-menu-redirects' ); ?></h4>
                <?php foreach ( $stats['top_users'] as $user ) : ?>
                    <?php if ( $user['login_count'] > 0 ) : ?>
                    <div class="lmsc-rsum-user-row">
                        <span><?php echo esc_html( $user['display_name'] ?: $user['username'] ); ?></span>
                        <strong><?php echo esc_html( number_format_i18n( $user['login_count'] ) ); ?> <?php esc_html_e( 'logins', 'lmscrafter-user-menu-redirects' ); ?></strong>
                    </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Add dashboard widget.
     *
     * @since 3.5.0
     * @return void
     */
    public function add_dashboard_widget(): void {
        if ( ! self::is_tracking_enabled() || ! current_user_can( self::get_analytics_capability() ) ) {
            return;
        }

        wp_add_dashboard_widget(
            'lmsc_rsum_analytics_widget',
            __( '👤 User Login Analytics', 'lmscrafter-user-menu-redirects' ),
            [ $this, 'render_dashboard_widget' ]
        );
    }

    /**
     * Get human readable time difference.
     *
     * @since 3.5.0
     * @param int $timestamp Unix timestamp.
     * @return string Human readable time difference.
     */
    public static function human_time_diff( int $timestamp ): string {
        if ( empty( $timestamp ) ) {
            return __( 'Never', 'lmscrafter-user-menu-redirects' );
        }

        $now = time();
        $diff = $now - $timestamp;

        if ( $diff < 60 ) {
            return __( 'Just now', 'lmscrafter-user-menu-redirects' );
        }

        return sprintf(
            /* translators: %s: Human-readable time difference */
            __( '%s ago', 'lmscrafter-user-menu-redirects' ),
            human_time_diff( $timestamp, $now )
        );
    }

    /**
     * AJAX handler for lazy loading analytics data.
     *
     * Returns analytics data via AJAX for better initial page load performance.
     *
     * @since 3.4.0
     * @return void
     */
    public function ajax_load_analytics(): void {
        check_ajax_referer( 'lmsc_rsum_admin_nonce', 'nonce' );

        if ( ! current_user_can( self::get_analytics_capability() ) ) {
            wp_send_json_error( 'Unauthorized', 403 );
        }

        $type = isset( $_POST['type'] ) ? sanitize_text_field( wp_unslash( $_POST['type'] ) ) : 'stats';

        if ( $type === 'stats' ) {
            $stats = $this->get_dashboard_stats();
            wp_send_json_success( $stats );
        } elseif ( $type === 'users' ) {
            $page     = isset( $_POST['page'] ) ? absint( $_POST['page'] ) : 1;
            $per_page = 20;
            $offset   = ( $page - 1 ) * $per_page;

            $users = $this->get_all_users_stats( $per_page, 'last_login', $offset );
            wp_send_json_success( [
                'users'    => $users,
                'page'     => $page,
                'per_page' => $per_page,
            ] );
        } else {
            wp_send_json_error( 'Invalid type' );
        }
    }

    /**
     * AJAX handler to clear all analytics data.
     *
     * Deletes all login tracking user meta from the database.
     *
     * @since 3.8.1
     * @return void
     */
    public function ajax_clear_logs(): void {
        check_ajax_referer( 'lmsc_rsum_admin_nonce', 'nonce' );

        if ( ! current_user_can( self::get_analytics_capability() ) ) {
            wp_send_json_error( 'Unauthorized', 403 );
        }

        self::clear_tracking_data();

        wp_send_json_success( [ 'message' => __( 'All analytics data has been cleared.', 'lmscrafter-user-menu-redirects' ) ] );
    }

    /**
     * Clear login analytics without touching first-login routing state.
     *
     * The migration marker is deliberately retained so clearing current data
     * cannot cause legacy data to be imported again on a later login.
     *
     * @since 5.5.0
     * @return int Number of user-meta rows deleted.
     */
    public static function clear_tracking_data(): int {
        global $wpdb;

        $meta_keys = [
            'lmsc_rsum_login_count',
            'lmsc_rsum_last_login',
            'rsum_login_count',
            'rsum_last_login',
        ];
        // Capture affected users before deletion so only their meta caches are invalidated.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $user_ids = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT DISTINCT user_id FROM {$wpdb->usermeta} WHERE meta_key IN (%s, %s, %s, %s)",
                $meta_keys[0],
                $meta_keys[1],
                $meta_keys[2],
                $meta_keys[3]
            )
        );

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $deleted = $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->usermeta} WHERE meta_key IN (%s, %s, %s, %s)",
                $meta_keys[0],
                $meta_keys[1],
                $meta_keys[2],
                $meta_keys[3]
            )
        );

        foreach ( $user_ids as $user_id ) {
            wp_cache_delete( (int) $user_id, 'user_meta' );
        }

        return false === $deleted ? 0 : (int) $deleted;
    }
}
