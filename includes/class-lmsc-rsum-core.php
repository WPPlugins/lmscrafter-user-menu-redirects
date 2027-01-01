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

        // Retention applies to existing records even after collection stops.
        // Also restore jobs removed by earlier versions when logging was disabled.
        if ( ! wp_next_scheduled( 'lmsc_rsum_daily_log_prune' ) ) {
            wp_schedule_event( time(), 'daily', 'lmsc_rsum_daily_log_prune' );
        }

        // Merge with defaults
        require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-activator.php';

        return LMSC_RSUM_Activator::with_defaults( $saved_options );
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

        // SVG icons shared by menu items and the account dropdown.
        require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-icons.php';

        // Public functionality
        require_once LMSC_RSUM_PLUGIN_DIR . 'public/class-lmsc-rsum-public.php';

        // Menu Visibility (role-based) - Added in 3.3.0
        require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-menu-visibility.php';
        new LMSC_RSUM_Menu_Visibility();

        // Analytics - Added in 3.5.0
        require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-analytics.php';

        // Redirect Activity Log - Added in 4.0.0
        require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-redirect-log.php';

        // WordPress's personal data tools - Added in 5.7.0
        require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-privacy.php';
        LMSC_RSUM_Privacy::init();

        // Security utilities - Added in 3.4.0
        require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-security.php';

        // Login form with ready designs - Added in 6.0.0
        require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-login-form.php';
        LMSC_RSUM_Login_Form::init();
        require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-login-form-block.php';
        LMSC_RSUM_Login_Form_Block::init();
        add_action(
            'elementor/widgets/register',
            static function ( $widgets ): void {
                require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-login-form-elementor.php';
                $widgets->register( new LMSC_RSUM_Login_Form_Elementor() );
            }
        );

        // Unified Rules system - Added in 4.2.0 (Phase 4)
        require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-rules-repository.php';
        require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-form-bridges.php';
        ( new LMSC_RSUM_Form_Bridges() )->init();
        require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-rule-resolver.php';
        $this->rule_resolver = new LMSC_RSUM_Rule_Resolver();

        // Setup Wizard - Added in 4.1.0. It receives the same read-only
        // resolver used at runtime so integration detection cannot drift.
        require_once LMSC_RSUM_PLUGIN_DIR . 'admin/class-lmsc-rsum-setup-wizard.php';
        ( new LMSC_RSUM_Setup_Wizard() )->init();

        require_once LMSC_RSUM_PLUGIN_DIR . 'admin/class-lmsc-rsum-rules-controller.php';
        $this->rule_resolver->init();
        $this->rules_controller  = new LMSC_RSUM_Rules_Controller( $this->rule_resolver );
        $this->rules_controller->init();

        // Import from LoginWP and LoginPress - Added in 6.0.0
        if ( is_admin() ) {
            require_once LMSC_RSUM_PLUGIN_DIR . 'admin/class-lmsc-rsum-importer.php';
            ( new LMSC_RSUM_Importer( $this->rule_resolver ) )->init();
            LMSC_RSUM_Menu_Links::init();
        }
        require_once LMSC_RSUM_PLUGIN_DIR . 'admin/class-lmsc-rsum-form-designer.php';
        LMSC_RSUM_Form_Designer::init();

        // v4 → v5 Migration - Added in 4.2.0 (Phase 5)
        require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-migration.php';
        ( new LMSC_RSUM_Migration() )->init();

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

        // AJAX handlers
        $this->loader->add_action( 'wp_ajax_lmsc_rsum_dismiss_notice', $admin, 'ajax_dismiss_notice' );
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
        $this->loader->add_filter( 'wp_get_nav_menu_items', $public, 'filter_nav_menu_objects' );
        $this->loader->add_filter( 'wp_nav_menu_objects', $public, 'filter_nav_menu_objects' );
        
        // Avatar and Username rendering in menu walker (fixes HTML escaping)
        $this->loader->add_filter( 'walker_nav_menu_start_el', $public, 'render_avatar_in_menu', 10, 4 );
        $this->loader->add_filter( 'walker_nav_menu_start_el', $public, 'render_username_in_menu', 10, 4 );

        // Icons chosen in the menu editor.
        $this->loader->add_filter( 'nav_menu_item_title', $public, 'add_menu_item_icon', 10, 2 );

        // WordPress can copy a classic menu into a Navigation block during a
        // visitor's request. Keep the smart markers in that copy.
        $this->loader->add_filter( 'wp_navigation_should_create_fallback', $public, 'pause_for_menu_conversion' );
        $this->loader->add_action( 'save_post_wp_navigation', $public, 'resume_after_menu_conversion' );
        $this->loader->add_filter( 'wp_nav_menu_args', $public, 'resume_after_menu_conversion' );

        // Remember the page a visitor came from while they use wp-login.php.
        $this->loader->add_action( 'login_form', $public, 'print_referrer_field' );
        $this->loader->add_action( 'login_form_register', $public, 'trust_registration_destination' );

        // Block-theme Navigation Link support and editor inserter variations.
        $this->loader->add_filter( 'render_block', $public, 'render_navigation_link_block', 10, 2 );
        $this->loader->add_action( 'enqueue_block_editor_assets', $public, 'enqueue_navigation_block_editor_assets' );
        $this->loader->add_filter( 'block_editor_settings_all', $public, 'add_navigation_block_editor_styles' );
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

        // Login forms of other plugins, which skip the standard filter.
        foreach ( LMSC_RSUM_Form_Bridges::LOGIN_FILTERS as $hook => $form ) {
            $this->loader->add_filter( $hook, $public, 'filter_form_login_redirect', 99, $form[1] + 1 );
            $this->loader->add_filter( $hook, $public, 'finalize_form_login_redirect', PHP_INT_MAX, $form[1] + 1 );
        }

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
        $format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
        foreach ( $result['items'] as &$item ) {
            $item['when'] = mysql2date( $format, $item['created_at'] );
        }
        unset( $item );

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
            'search'        => isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '',
            'date_from'     => isset( $_POST['date_from'] ) ? sanitize_text_field( wp_unslash( $_POST['date_from'] ) ) : '',
            'date_to'       => isset( $_POST['date_to'] ) ? sanitize_text_field( wp_unslash( $_POST['date_to'] ) ) : '',
        ];

        $csv = LMSC_RSUM_Redirect_Log::export_csv( $args );

        wp_send_json_success( [ 'csv' => $csv ] );
    }
}
