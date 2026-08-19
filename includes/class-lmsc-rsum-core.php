<?php
/**
 * Core Plugin Class
 *
 * The main class that orchestrates all plugin functionality.
 *
 * @package LMSCRSUMRedirection
 * @since   3.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class LMSC_RSUM_Core
 *
 * The core plugin class that initializes all components.
 *
 * @since 3.0.0
 */
class LMSC_RSUM_Core {

    /**
     * The loader responsible for maintaining hooks.
     *
     * @since  3.0.0
     * @access protected
     * @var    LMSC_RSUM_Loader
     */
    protected LMSC_RSUM_Loader $loader;

    /**
     * Plugin options.
     *
     * @since  3.0.0
     * @access protected
     * @var    array<string, mixed>
     */
    protected array $options;

    /**
     * @since 4.2.0
     * @var   LMSC_RSUM_Rule_Resolver|null
     */
    public ?LMSC_RSUM_Rule_Resolver $rule_resolver = null;

    /**
     * @since 4.2.0
     * @var   LMSC_RSUM_Rules_Controller|null
     */
    public ?LMSC_RSUM_Rules_Controller $rules_controller = null;

    /**
     * Initialize the plugin.
     *
     * @since 3.0.0
     */
    public function __construct() {
        // The schema upgrader must exist before get_options() evaluates a
        // plugin-version change. Ordinary updates do not rerun activation.
        require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-redirect-log.php';
        $this->options = $this->get_options();
        $this->load_dependencies();
        $this->set_locale();
        $this->define_admin_hooks();
        $this->define_public_hooks();
    }

    /**
     * Get plugin options with defaults.
     *
     * @since 3.0.0
     * @return array<string, mixed>
     */
    public function get_options(): array {
        $saved_options = get_option( 'lmsc_rsum_options', [] );
        
        if ( ! is_array( $saved_options ) ) {
            $saved_options = [];
        }

        // Run migration only once per version upgrade (not every pageload)
        $saved_version = $saved_options['version'] ?? '';
        if ( $saved_version !== LMSC_RSUM_VERSION ) {
            // Migration logic: Check if old option exists and merge (not overwrite)
            $old_options = get_option( 'rsum_options' );
            if ( false !== $old_options && is_array( $old_options ) ) {
                // Merge old into current — current takes priority
                $saved_options = wp_parse_args( $saved_options, $old_options );
                delete_option( 'rsum_options' );
            }
            $saved_options['version'] = LMSC_RSUM_VERSION;
            update_option( 'lmsc_rsum_options', $saved_options );

        }

        // Upgrade only when the schema version changes. A current-version
        // table that is later removed is repaired by the first attempted log
        // write, avoiding a SHOW TABLES query on every public request.
        $log_schema = (string) get_option( LMSC_RSUM_Redirect_Log::SCHEMA_OPTION, '' );
        if ( version_compare( $log_schema, LMSC_RSUM_Redirect_Log::SCHEMA_VERSION, '<' ) ) {
            LMSC_RSUM_Redirect_Log::maybe_upgrade_schema();
        }

        $logging_enabled = ! array_key_exists( 'redirect_logging_enabled', $saved_options )
            || ! empty( $saved_options['redirect_logging_enabled'] );

        if ( $logging_enabled && ! wp_next_scheduled( 'lmsc_rsum_daily_log_prune' ) ) {
            wp_schedule_event( time(), 'daily', 'lmsc_rsum_daily_log_prune' );
        } elseif ( ! $logging_enabled ) {
            wp_clear_scheduled_hook( 'lmsc_rsum_daily_log_prune' );
        }

        // Merge with defaults
        require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-activator.php';
        $defaults = LMSC_RSUM_Activator::get_defaults();
        
        return wp_parse_args( $saved_options, $defaults );
    }

    /**
     * Load required dependencies.
     *
     * @since  3.0.0
     * @access private
     * @return void
     */
    private function load_dependencies(): void {
        // Admin functionality
        require_once LMSC_RSUM_PLUGIN_DIR . 'admin/class-lmsc-rsum-admin.php';
        require_once LMSC_RSUM_PLUGIN_DIR . 'admin/class-lmsc-rsum-settings.php';

        // Public functionality
        require_once LMSC_RSUM_PLUGIN_DIR . 'public/class-lmsc-rsum-public.php';

        // Menu Visibility (role-based) - Added in 3.3.0
        require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-menu-visibility.php';
        new LMSC_RSUM_Menu_Visibility();

        // Analytics - Added in 3.5.0
        require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-analytics.php';

        // Redirect Activity Log - Added in 4.0.0
        require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-redirect-log.php';

        // Security utilities - Added in 3.4.0
        require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-security.php';

        // Unified Rules system - Added in 4.2.0 (Phase 4)
        require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-rules-repository.php';
        require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-rule-resolver.php';
        $this->rule_resolver = new LMSC_RSUM_Rule_Resolver();

        // Setup Wizard - Added in 4.1.0. It receives the same read-only
        // resolver used at runtime so integration detection cannot drift.
        require_once LMSC_RSUM_PLUGIN_DIR . 'admin/class-lmsc-rsum-setup-wizard.php';
        ( new LMSC_RSUM_Setup_Wizard( $this->rule_resolver ) )->init();

        require_once LMSC_RSUM_PLUGIN_DIR . 'admin/class-lmsc-rsum-rules-table.php';
        require_once LMSC_RSUM_PLUGIN_DIR . 'admin/class-lmsc-rsum-rules-controller.php';
        $this->rule_resolver->init();
        $this->rules_controller  = new LMSC_RSUM_Rules_Controller( $this->rule_resolver );
        $this->rules_controller->init();

        // v4 → v5 Migration - Added in 4.2.0 (Phase 5)
        require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-migration.php';
        ( new LMSC_RSUM_Migration() )->init();

        // Form-login bridges - Added in 5.0.0 (Integration Batch 2)
        require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-form-bridges.php';
        ( new LMSC_RSUM_Form_Bridges( $this->rule_resolver ) )->init();

        $this->loader = new LMSC_RSUM_Loader();
    }

    /**
     * Define internationalization locale.
     *
     * @since  3.0.0
     * @access private
     * @return void
     */
    private function set_locale(): void {
        $i18n = new LMSC_RSUM_i18n();
        $this->loader->add_action( 'init', $i18n, 'load_plugin_textdomain' );
    }

    /**
     * Define admin-specific hooks.
     *
     * @since  3.0.0
     * @access private
     * @return void
     */
    private function define_admin_hooks(): void {
        $admin = new LMSC_RSUM_Admin( $this->options );
        $settings = new LMSC_RSUM_Settings( $this->options, $this->rules_controller );

        // Admin menu and settings
        $this->loader->add_action( 'admin_menu', $settings, 'add_admin_menu' );
        $this->loader->add_action( 'admin_init', $settings, 'register_settings' );

        // Admin assets
        $this->loader->add_action( 'admin_enqueue_scripts', $admin, 'enqueue_styles' );
        $this->loader->add_action( 'admin_enqueue_scripts', $admin, 'enqueue_scripts' );

        // Plugin action links
        $this->loader->add_filter( 'plugin_action_links', $admin, 'add_action_links', 10, 2 );

        // Admin notices
        if ( empty( $this->options['dismiss_admin_notices'] ) ) {
            $this->loader->add_action( 'admin_notices', $admin, 'display_admin_notice' );
        }

        // Review request notice (shows after 7 days)
        $this->loader->add_action( 'admin_notices', $admin, 'display_review_request' );

        // AJAX handlers
        $this->loader->add_action( 'wp_ajax_lmsc_rsum_dismiss_notice', $admin, 'ajax_dismiss_notice' );
        $this->loader->add_action( 'wp_ajax_lmsc_rsum_dismiss_review', $admin, 'ajax_dismiss_review' );
        $this->loader->add_action( 'wp_ajax_lmsc_rsum_save_settings', $admin, 'ajax_save_settings' );
        $this->loader->add_action( 'wp_ajax_lmsc_rsum_import_settings', $admin, 'ajax_import_settings' );
        $this->loader->add_action( 'wp_ajax_lmsc_rsum_reset_settings', $admin, 'ajax_reset_settings' );
        
        // Advanced Redirects Search
        $this->loader->add_action( 'wp_ajax_lmsc_rsum_search_users', $admin, 'ajax_search_users' );
        $this->loader->add_action( 'wp_ajax_lmsc_rsum_search_products', $admin, 'ajax_search_products' );
        $this->loader->add_action( 'wp_ajax_lmsc_rsum_search_courses', $admin, 'ajax_search_courses' );
        $this->loader->add_action( 'wp_ajax_lmsc_rsum_search_edd_downloads', $admin, 'ajax_search_edd_downloads' );
        $this->loader->add_action( 'wp_ajax_lmsc_rsum_test_redirect', $admin, 'ajax_test_redirect' );

        // Nav menu metabox
        $this->loader->add_action( 'admin_head-nav-menus.php', $admin, 'add_nav_menu_metabox' );

        // Welcome redirect
        $this->loader->add_action( 'admin_init', $admin, 'maybe_redirect_to_settings' );

        // Analytics - Added in 3.5.0
        $analytics = new LMSC_RSUM_Analytics();
        // Use direct add_action for wp_login to ensure it fires on wp-login.php
        add_action( 'wp_login', [ $analytics, 'track_user_login' ], 10, 2 );
        $this->loader->add_action( 'wp_dashboard_setup', $analytics, 'add_dashboard_widget' );
        
        // Lazy loading for analytics data (performance optimization)
        $this->loader->add_action( 'wp_ajax_lmsc_rsum_load_analytics', $analytics, 'ajax_load_analytics' );

        // Clear analytics data (Added in 3.8.1)
        $this->loader->add_action( 'wp_ajax_lmsc_rsum_clear_analytics', $analytics, 'ajax_clear_logs' );

        // Redirect Activity Log AJAX handlers (Added in 4.0.0)
        $this->loader->add_action( 'wp_ajax_lmsc_rsum_get_redirect_log', $this, 'ajax_get_redirect_log' );
        $this->loader->add_action( 'wp_ajax_lmsc_rsum_clear_redirect_log', $this, 'ajax_clear_redirect_log' );
        $this->loader->add_action( 'wp_ajax_lmsc_rsum_export_redirect_log', $this, 'ajax_export_redirect_log' );

        // Redirect log cron (Added in 4.0.0)
        add_action( 'lmsc_rsum_daily_log_prune', [ 'LMSC_RSUM_Redirect_Log', 'prune_old_entries' ] );
    }

    /**
     * Define public-facing hooks.
     *
     * @since  3.0.0
     * @access private
     * @return void
     */
    private function define_public_hooks(): void {
        $public = new LMSC_RSUM_Public( $this->options );

        // Frontend styles
        $this->loader->add_action( 'wp_enqueue_scripts', $public, 'enqueue_styles' );

        // Caching compatibility must run while WordPress is sending headers.
        $this->loader->add_action( 'send_headers', $public, 'add_cache_headers' );

        // Hide admin bar for specific roles (Added in 3.5.0)
        $this->loader->add_action( 'init', $public, 'maybe_hide_admin_bar' );

        // Restrict WP Admin access for specific roles (Added in 4.0.0)
        $this->loader->add_action( 'admin_init', $public, 'maybe_restrict_admin_access' );

        // Nav menu processing
        $this->loader->add_filter( 'wp_setup_nav_menu_item', $public, 'setup_nav_menu_item' );
        $this->loader->add_filter( 'wp_nav_menu_objects', $public, 'filter_nav_menu_objects' );
        
        // Avatar and Username rendering in menu walker (fixes HTML escaping)
        $this->loader->add_filter( 'walker_nav_menu_start_el', $public, 'render_avatar_in_menu', 10, 4 );
        $this->loader->add_filter( 'walker_nav_menu_start_el', $public, 'render_username_in_menu', 10, 4 );

        // Block-theme Navigation Link support and editor inserter variations.
        $this->loader->add_filter( 'render_block', $public, 'render_navigation_link_block', 10, 2 );
        $this->loader->add_action( 'enqueue_block_editor_assets', $public, 'enqueue_navigation_block_editor_assets' );
        $this->loader->add_filter( 'lmsc_rsum_wizard_navigation_targets', $public, 'add_navigation_block_targets' );
        $this->loader->add_filter( 'lmsc_rsum_wizard_create_navigation_item', $public, 'create_navigation_block_item', 10, 3 );

        // Shortcodes (prefixed with lmsc_rsum_ per WordPress.org guidelines)
        add_shortcode( 'lmsc_rsum_login', [ $public, 'shortcode_login' ] );
        add_shortcode( 'lmsc_rsum_logout', [ $public, 'shortcode_logout' ] );
        add_shortcode( 'lmsc_rsum_login_logout', [ $public, 'shortcode_login_logout' ] );
        add_shortcode( 'lmsc_rsum_register', [ $public, 'shortcode_register' ] );
        add_shortcode( 'lmsc_rsum_profile', [ $public, 'shortcode_profile' ] );

        // Registration redirect
        $this->loader->add_filter( 'registration_redirect', $public, 'filter_registration_redirect', 99 );

        // Persist only the final redirect after both legacy compatibility and
        // the canonical v5 resolver have finished.
        $this->loader->add_action( 'lmsc_rsum_redirect_resolved', $public, 'log_resolved_rule', 10, 2 );

        // Login redirect
        $this->loader->add_filter( 'login_redirect', $public, 'filter_login_redirect', 99, 3 );
        $this->loader->add_filter( 'login_redirect', $public, 'finalize_login_redirect', PHP_INT_MAX, 3 );

        // Logout redirect (role-based, membership-based)
        $this->loader->add_filter( 'logout_redirect', $public, 'filter_logout_redirect', 99, 3 );
        $this->loader->add_filter( 'logout_redirect', $public, 'finalize_logout_redirect', PHP_INT_MAX, 3 );

        // WooCommerce login redirect compatibility (Added in 3.7.2)
        // WooCommerce uses its own 'woocommerce_login_redirect' filter instead of 'login_redirect'
        $this->loader->add_filter( 'woocommerce_login_redirect', $public, 'filter_wc_login_redirect', 99, 2 );
        $this->loader->add_filter( 'woocommerce_login_redirect', $public, 'finalize_integration_login_redirect', PHP_INT_MAX, 2 );

        // MemberPress login redirect compatibility (Added in 3.7.2)
        // MemberPress uses 'mepr_process_login_redirect_url' instead of 'login_redirect'
        $this->loader->add_filter( 'mepr_process_login_redirect_url', $public, 'filter_mepr_login_redirect', 99, 2 );
        $this->loader->add_filter( 'mepr_process_login_redirect_url', $public, 'finalize_integration_login_redirect', PHP_INT_MAX, 2 );

        // LifterLMS passes a numeric user ID to its native login filter.
        $this->loader->add_filter( 'lifterlms_login_redirect', $public, 'filter_lifterlms_login_redirect', 99, 2 );
        $this->loader->add_filter( 'lifterlms_login_redirect', $public, 'finalize_lifterlms_login_redirect', PHP_INT_MAX, 2 );

        // MemberPress can bypass the normal logout_redirect filter from a
        // late wp_logout callback, so preserve the user and bridge its URL.
        $this->loader->add_action( 'wp_logout', $public, 'capture_logout_user', 0, 2 );
        $this->loader->add_filter( 'mepr_process_logout_redirect_url', $public, 'filter_mepr_logout_redirect', 99, 1 );
        $this->loader->add_filter( 'mepr_process_logout_redirect_url', $public, 'finalize_integration_logout_redirect', PHP_INT_MAX, 1 );
    }

    /**
     * Run the plugin.
     *
     * @since 3.0.0
     * @return void
     */
    public function run(): void {
        $this->loader->run();
    }

    /**
     * Get the loader instance.
     *
     * @since 3.0.0
     * @return LMSC_RSUM_Loader
     */
    public function get_loader(): LMSC_RSUM_Loader {
        return $this->loader;
    }

    /**
     * AJAX handler: Get redirect log entries.
     *
     * @since 4.0.0
     * @return void
     */
    public function ajax_get_redirect_log(): void {
        check_ajax_referer( 'lmsc_rsum_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => __( 'Permission denied.', 'lmscrafter-user-menu-redirects' ) ] );
        }

        $args = [
            'page'          => isset( $_POST['log_page'] ) ? absint( $_POST['log_page'] ) : 1,
            'per_page'      => 20,
            'redirect_type' => isset( $_POST['redirect_type'] ) ? sanitize_key( wp_unslash( $_POST['redirect_type'] ) ) : '',
            'search'        => isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '',
            'date_from'     => isset( $_POST['date_from'] ) ? sanitize_text_field( wp_unslash( $_POST['date_from'] ) ) : '',
            'date_to'       => isset( $_POST['date_to'] ) ? sanitize_text_field( wp_unslash( $_POST['date_to'] ) ) : '',
        ];

        $result = LMSC_RSUM_Redirect_Log::get_entries( $args );
        $stats  = LMSC_RSUM_Redirect_Log::get_stats();

        wp_send_json_success( [
            'items' => $result['items'],
            'total' => $result['total'],
            'pages' => $result['pages'],
            'stats' => $stats,
        ] );
    }

    /**
     * AJAX handler: Clear redirect log.
     *
     * @since 4.0.0
     * @return void
     */
    public function ajax_clear_redirect_log(): void {
        check_ajax_referer( 'lmsc_rsum_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => __( 'Permission denied.', 'lmscrafter-user-menu-redirects' ) ] );
        }

        $cleared = LMSC_RSUM_Redirect_Log::clear_all();

        if ( $cleared ) {
            wp_send_json_success( [ 'message' => __( 'Redirect log cleared successfully.', 'lmscrafter-user-menu-redirects' ) ] );
        } else {
            wp_send_json_error( [ 'message' => __( 'Failed to clear redirect log.', 'lmscrafter-user-menu-redirects' ) ] );
        }
    }

    /**
     * AJAX handler: Export redirect log as CSV.
     *
     * @since 4.0.0
     * @return void
     */
    public function ajax_export_redirect_log(): void {
        check_ajax_referer( 'lmsc_rsum_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => __( 'Permission denied.', 'lmscrafter-user-menu-redirects' ) ] );
        }

        $args = [
            'redirect_type' => isset( $_POST['redirect_type'] ) ? sanitize_key( wp_unslash( $_POST['redirect_type'] ) ) : '',
            'date_from'     => isset( $_POST['date_from'] ) ? sanitize_text_field( wp_unslash( $_POST['date_from'] ) ) : '',
            'date_to'       => isset( $_POST['date_to'] ) ? sanitize_text_field( wp_unslash( $_POST['date_to'] ) ) : '',
        ];

        $csv = LMSC_RSUM_Redirect_Log::export_csv( $args );

        wp_send_json_success( [ 'csv' => $csv ] );
    }
}
