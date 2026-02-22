<?php
/**
 * Admin Class
 *
 * Handles all admin-facing functionality.
 *
 * @package LMSCRSUMRedirection
 * @since   3.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class LMSC_RSUM_Admin
 *
 * Admin functionality including assets, notices, and metaboxes.
 *
 * @since 3.0.0
 */
class LMSC_RSUM_Admin {

    /**
     * Plugin options.
     *
     * @since  3.0.0
     * @access private
     * @var    array<string, mixed>
     */
    private array $options;

    /**
     * Constructor.
     *
     * @since 3.0.0
     * @param array<string, mixed> $options Plugin options.
     */
    public function __construct( array $options ) {
        $this->options = $options;
    }

    /**
     * Enqueue admin styles.
     *
     * @since  3.0.0
     * @param  string $hook_suffix Current admin page hook.
     * @return void
     */
    public function enqueue_styles( string $hook_suffix ): void {
        // Dashboard widget styles
        if ( $hook_suffix === 'index.php' ) {
            wp_enqueue_style(
                'lmsc-rsum-dashboard',
                LMSC_RSUM_PLUGIN_URL . 'admin/css/lmsc-rsum-dashboard.css',
                [],
                LMSC_RSUM_VERSION
            );
            return;
        }

        // Nav menus page specific styles
        if ( $hook_suffix === 'nav-menus.php' ) {
            wp_enqueue_style(
                'lmsc-rsum-nav-menus',
                LMSC_RSUM_PLUGIN_URL . 'admin/css/lmsc-rsum-nav-menus.css',
                [],
                LMSC_RSUM_VERSION
            );
            return;
        }

        // Only load admin CSS on our settings page
        if ( strpos( $hook_suffix, 'rsum-settings' ) === false ) {
            return;
        }

        // Use minified CSS in production for better performance
        $suffix = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';

        wp_enqueue_style(
            'lmsc-rsum-admin',
            LMSC_RSUM_PLUGIN_URL . 'admin/css/lmsc-rsum-admin' . $suffix . '.css',
            [],
            LMSC_RSUM_VERSION
        );

        // WordPress color picker
        wp_enqueue_style( 'wp-color-picker' );
    }

    /**
     * Enqueue admin scripts.
     *
     * @since 3.0.0
     * @param string $hook_suffix The current admin page.
     * @return void
     */
    public function enqueue_scripts( string $hook_suffix ): void {
        // Load notice dismiss script on all admin pages
        wp_enqueue_script(
            'lmsc-rsum-admin-notices',
            LMSC_RSUM_PLUGIN_URL . 'admin/js/lmsc-rsum-notices.js',
            [ 'jquery' ],
            LMSC_RSUM_VERSION,
            true
        );

        wp_localize_script( 'lmsc-rsum-admin-notices', 'lmscRsumNotices', [
            'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
            'nonce'       => wp_create_nonce( 'lmsc_rsum_dismiss_notice' ),
            'reviewNonce' => wp_create_nonce( 'lmsc_rsum_dismiss_review' ),
        ] );

        // Load icon picker and nav-menus JS on nav-menus page
        if ( $hook_suffix === 'nav-menus.php' ) {
            wp_enqueue_script(
                'lmsc-rsum-icon-picker',
                LMSC_RSUM_PLUGIN_URL . 'admin/js/lmsc-rsum-icon-picker.js',
                [ 'jquery' ],
                LMSC_RSUM_VERSION,
                true
            );

            wp_enqueue_script(
                'lmsc-rsum-nav-menus',
                LMSC_RSUM_PLUGIN_URL . 'admin/js/lmsc-rsum-nav-menus.js',
                [ 'jquery' ],
                LMSC_RSUM_VERSION,
                true
            );
        }

        // Only load settings script on our settings page
        if ( strpos( $hook_suffix, 'rsum-settings' ) === false ) {
            return;
        }

        // Use minified JS in production for better performance
        $suffix = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';

        wp_enqueue_script(
            'lmsc-rsum-admin',
            LMSC_RSUM_PLUGIN_URL . 'admin/js/lmsc-rsum-admin' . $suffix . '.js',
            [ 'jquery', 'wp-color-picker', 'jquery-ui-sortable' ],
            LMSC_RSUM_VERSION,
            true
        );

        wp_localize_script( 'lmsc-rsum-admin', 'lmscRsumAdmin', [
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'lmsc_rsum_admin_nonce' ),
            'i18n'    => [
                'saved'  => __( 'Settings saved!', 'lmscrafter-user-menu-redirects' ),
                'error'  => __( 'Error saving settings.', 'lmscrafter-user-menu-redirects' ),
                'saving' => __( 'Saving...', 'lmscrafter-user-menu-redirects' ),
            ],
        ] );

        // Settings-specific scripts
        wp_enqueue_script(
            'lmsc-rsum-settings',
            LMSC_RSUM_PLUGIN_URL . 'admin/js/lmsc-rsum-settings.js',
            [ 'jquery', 'lmsc-rsum-admin' ],
            LMSC_RSUM_VERSION,
            true
        );

        // Get all roles for menu builder
        global $wp_roles;
        $roles_options = '';
        if ( $wp_roles ) {
            foreach ( $wp_roles->get_names() as $role_key => $role_name ) {
                $roles_options .= '<option value="' . esc_attr( $role_key ) . '">' . esc_html( translate_user_role( $role_name ) ) . '</option>';
            }
        }

        wp_localize_script( 'lmsc-rsum-settings', 'lmscRsumSettings', [
            'subscribeNonce' => wp_create_nonce( 'lmsc_rsum_subscribe_email' ),
            'importNonce'    => wp_create_nonce( 'lmsc_rsum_import_settings' ),
            'resetNonce'     => wp_create_nonce( 'lmsc_rsum_reset_settings' ),
            'rolesOptions'   => $roles_options,
            'i18n'           => [
                'invalidEmail'       => __( 'Please enter a valid email address.', 'lmscrafter-user-menu-redirects' ),
                'subscribing'        => __( 'Subscribing...', 'lmscrafter-user-menu-redirects' ),
                'subscribeNow'       => __( 'Subscribe Now', 'lmscrafter-user-menu-redirects' ),
                'subscriptionFailed' => __( 'Subscription failed.', 'lmscrafter-user-menu-redirects' ),
                'networkError'       => __( 'Network error. Please try again.', 'lmscrafter-user-menu-redirects' ),
                'label'              => __( 'Label', 'lmscrafter-user-menu-redirects' ),
                'url'                => __( 'URL', 'lmscrafter-user-menu-redirects' ),
                'urlHelp'            => __( 'Leave empty for separator', 'lmscrafter-user-menu-redirects' ),
                'iconClass'          => __( 'Icon Class', 'lmscrafter-user-menu-redirects' ),
                'visibility'         => __( 'Visibility', 'lmscrafter-user-menu-redirects' ),
                'everyone'           => __( 'Everyone', 'lmscrafter-user-menu-redirects' ),
                'newTab'             => __( 'New Tab', 'lmscrafter-user-menu-redirects' ),
                'remove'             => __( 'Remove', 'lmscrafter-user-menu-redirects' ),
                'copied'             => __( 'Copied!', 'lmscrafter-user-menu-redirects' ),
                'copyToClipboard'    => __( 'Copy to Clipboard', 'lmscrafter-user-menu-redirects' ),
                'confirmImport'      => __( 'This will replace all current settings. Continue?', 'lmscrafter-user-menu-redirects' ),
                'importSuccess'      => __( 'Settings imported successfully!', 'lmscrafter-user-menu-redirects' ),
                'importFailed'       => __( 'Import failed.', 'lmscrafter-user-menu-redirects' ),
                'invalidJson'        => __( 'Invalid JSON format.', 'lmscrafter-user-menu-redirects' ),
                'confirmReset'       => __( 'This will reset all plugin settings to their defaults. This action cannot be undone.', 'lmscrafter-user-menu-redirects' ),
                'confirmResetTitle'  => __( 'Reset All Settings', 'lmscrafter-user-menu-redirects' ),
                'confirmImportTitle' => __( 'Import Settings', 'lmscrafter-user-menu-redirects' ),
                'resetAll'           => __( 'Confirm Reset', 'lmscrafter-user-menu-redirects' ),
                'importSettings'     => __( 'Import Settings', 'lmscrafter-user-menu-redirects' ),
                'cancel'             => __( 'Cancel', 'lmscrafter-user-menu-redirects' ),
                'typeReset'          => __( 'Type RESET to confirm', 'lmscrafter-user-menu-redirects' ),
                'resetSuccess'       => __( 'Settings reset to defaults!', 'lmscrafter-user-menu-redirects' ),
                'resetFailed'        => __( 'Reset failed.', 'lmscrafter-user-menu-redirects' ),
            ],
        ] );

        // Color picker
        wp_enqueue_script( 'wp-color-picker' );
    }

    /**
     * Add plugin action links.
     *
     * @since 3.0.0
     * @param array<string> $links Existing links.
     * @param string        $file  Plugin file.
     * @return array<string>
     */
    public function add_action_links( array $links, string $file ): array {
        if ( strpos( $file, 'lmscrafter-user-menu-redirects' ) === false ) {
            return $links;
        }

        $settings_link = sprintf(
            '<a href="%s">%s</a>',
            esc_url( admin_url( 'options-general.php?page=rsum-settings' ) ),
            esc_html__( 'Settings', 'lmscrafter-user-menu-redirects' )
        );

        $docs_link = sprintf(
            '<a href="%s" target="_blank">%s</a>',
            'https://lmscrafter.com/all-in-one-user-menu/',
            esc_html__( 'Support', 'lmscrafter-user-menu-redirects' )
        );

        array_unshift( $links, $settings_link, $docs_link );

        return $links;
    }

    /**
     * Display admin notice.
     *
     * @since 3.0.0
     * @return void
     */
    public function display_admin_notice(): void {
        // Don't show on our settings page
        $screen = get_current_screen();
        if ( $screen && strpos( $screen->id, 'rsum-settings' ) !== false ) {
            return;
        }

        // Check user capability
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $settings_url = admin_url( 'options-general.php?page=rsum-settings' );
        $contact_url  = 'https://lmscrafter.com/all-in-one-user-menu/';

        printf(
            '<div class="notice notice-info is-dismissible rsum-admin-notice" data-notice="welcome">
                <p>%s</p>
            </div>',
            sprintf(
                wp_kses(
                    /* translators: 1: Settings page URL, 2: Contact page URL */
                    __( 'Thank you for installing <strong>LMSCrafter User Menu & Redirects</strong>! Visit the <a href="%1$s">settings page</a> to get started, or <a href="%2$s" target="_blank">contact us</a> for help.', 'lmscrafter-user-menu-redirects' ),
                    [
                        'strong' => [],
                        'a'      => [
                            'href'   => [],
                            'target' => [],
                        ],
                    ]
                ),
                esc_url( $settings_url ),
                esc_url( $contact_url )
            )
        );

    }

    /**
     * Display review rating request notice.
     *
     * Shows after 7 days of plugin use to happy users.
     *
     * @since 3.4.0
     * @return void
     */
    public function display_review_request(): void {
        // Check if already dismissed or reviewed
        $options = get_option( 'lmsc_rsum_options', [] );
        if ( ! empty( $options['dismiss_review_notice'] ) ) {
            return;
        }

        // Check if plugin has been active for 30 days
        $installed_time = get_option( 'lmsc_rsum_installed_time' );
        if ( ! $installed_time ) {
            update_option( 'lmsc_rsum_installed_time', time() );
            return;
        }

        $days_active = ( time() - $installed_time ) / DAY_IN_SECONDS;
        if ( $days_active < 30 ) {
            return;
        }

        // Only show to admins
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        // Don't show on our settings page
        $screen = get_current_screen();
        if ( $screen && strpos( $screen->id, 'rsum-settings' ) !== false ) {
            return;
        }

        ?>
        <div class="notice notice-info is-dismissible rsum-admin-notice" data-notice="review" style="padding: 15px; border-left-color: #f7b731;">
            <div style="display: flex; align-items: center; gap: 15px;">
                <span style="font-size: 40px;">⭐</span>
                <div>
                    <p style="margin: 0 0 8px 0; font-size: 15px;">
                        <strong><?php esc_html_e( 'Enjoying LMSCrafter User Menu & Redirects?', 'lmscrafter-user-menu-redirects' ); ?></strong>
                    </p>
                    <p style="margin: 0 0 12px 0; color: #666;">
                        <?php esc_html_e( "We've been working hard to make this plugin great! If you're finding it useful, would you mind leaving a quick review? It really helps!", 'lmscrafter-user-menu-redirects' ); ?>
                    </p>
                    <p style="margin: 0;">
                        <a href="https://wordpress.org/support/plugin/lmscrafter-user-menu-redirects/reviews/#new-post" 
                           target="_blank" 
                           class="button button-primary" 
                           style="margin-right: 10px;">
                            <?php esc_html_e( '⭐ Leave a Review', 'lmscrafter-user-menu-redirects' ); ?>
                        </a>
                        <a href="#" class="rsum-dismiss-review" style="color: #666; text-decoration: none;">
                            <?php esc_html_e( 'Maybe later', 'lmscrafter-user-menu-redirects' ); ?>
                        </a>
                        <a href="#" class="rsum-dismiss-review-forever" style="color: #666; text-decoration: none; margin-left: 15px;">
                            <?php esc_html_e( "Don't show again", 'lmscrafter-user-menu-redirects' ); ?>
                        </a>
                    </p>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * AJAX handler to dismiss admin notice.
     *
     * @since 3.0.0
     * @return void
     */
    public function ajax_dismiss_notice(): void {
        check_ajax_referer( 'lmsc_rsum_dismiss_notice', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Unauthorized', 403 );
        }

        $options = get_option( 'lmsc_rsum_options', [] );
        $options['dismiss_admin_notices'] = true;
        update_option( 'lmsc_rsum_options', $options );

        wp_send_json_success();
    }

    /**
     * AJAX handler to dismiss review request.
     *
     * @since 3.4.0
     * @return void
     */
    public function ajax_dismiss_review(): void {
        check_ajax_referer( 'lmsc_rsum_dismiss_review', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Unauthorized', 403 );
        }

        $forever = isset( $_POST['forever'] ) && $_POST['forever'] === '1';

        if ( $forever ) {
            $options = get_option( 'lmsc_rsum_options', [] );
            $options['dismiss_review_notice'] = true;
            update_option( 'lmsc_rsum_options', $options );
        } else {
            // Postpone for another 7 days
            update_option( 'lmsc_rsum_installed_time', time() );
        }

        wp_send_json_success();
    }

    /**
     * AJAX handler for email subscription.
     *
     * Subscribes users via a secure server-side proxy to protect API credentials.
     *
     * @since 3.3.0
     * @return void
     */
    public function ajax_subscribe_email(): void {
        check_ajax_referer( 'lmsc_rsum_subscribe', '_wpnonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Unauthorized', 'lmscrafter-user-menu-redirects' ), 403 );
        }

        $email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';

        if ( ! is_email( $email ) ) {
            wp_send_json_error( __( 'Please enter a valid email address.', 'lmscrafter-user-menu-redirects' ) );
        }

        // Subscribe via secure server-side proxy (API key is stored server-side, not in plugin)
        $response = wp_remote_post( 'https://lmscrafter.com/wp-json/lmsc/v1/subscribe', [
            'body' => [
                'email'  => $email,
                'source' => 'lmscrafter-user-menu-redirects',
                'site'   => home_url(),
            ],
            'timeout' => 15,
        ] );

        // Log errors but don't fail the subscription UX
        if ( is_wp_error( $response ) ) {
            // Silently continue - subscription will be stored locally
        }

        // Store subscription locally as backup
        update_option( 'lmsc_rsum_email_subscribed', true );
        update_option( 'lmsc_rsum_subscriber_email', $email );
        update_option( 'lmsc_rsum_subscription_date', current_time( 'mysql' ) );

        /**
         * Action hook for email subscription.
         *
         * @since 3.3.0
         * @param string $email The subscriber's email address.
         */
        do_action( 'lmsc_rsum_email_subscribed', $email );

        wp_send_json_success( __( 'Thank you for subscribing!', 'lmscrafter-user-menu-redirects' ) );
    }

    /**
     * AJAX handler for saving settings.
     *
     * @since 3.4.0
     * @return void
     */
    public function ajax_save_settings(): void {
        check_ajax_referer( 'lmsc_rsum_admin_nonce', '_ajax_nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Unauthorized', 'lmscrafter-user-menu-redirects' ), 403 );
        }

        // Get the lmsc_rsum_options from POST data
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized via sanitize_options callback
        $input = isset( $_POST['lmsc_rsum_options'] ) ? wp_unslash( $_POST['lmsc_rsum_options'] ) : [];
        
        if ( ! is_array( $input ) ) {
            wp_send_json_error( __( 'Invalid data', 'lmscrafter-user-menu-redirects' ) );
        }

        // Use the settings sanitize callback
        $settings = new LMSC_RSUM_Settings( get_option( 'lmsc_rsum_options', [] ) );
        $sanitized = $settings->sanitize_options( $input );
        
        // Save options
        $result = update_option( 'lmsc_rsum_options', $sanitized );

        wp_send_json_success( [
            'message' => __( 'Settings saved successfully!', 'lmscrafter-user-menu-redirects' ),
            'saved'   => $result,
        ] );
    }

    /**
     * AJAX handler for importing settings.
     *
     * @since 3.4.0
     * @return void
     */
    public function ajax_import_settings(): void {
        check_ajax_referer( 'lmsc_rsum_import_settings', '_ajax_nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Unauthorized', 'lmscrafter-user-menu-redirects' ), 403 );
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON decoded and sanitized via sanitize_options callback
        $settings_json = isset( $_POST['settings'] ) ? wp_unslash( $_POST['settings'] ) : '';
        $settings = json_decode( $settings_json, true );

        if ( ! is_array( $settings ) ) {
            wp_send_json_error( __( 'Invalid settings format.', 'lmscrafter-user-menu-redirects' ) );
        }

        // Sanitize using existing callback
        $settings_obj = new LMSC_RSUM_Settings( [] );
        $sanitized = $settings_obj->sanitize_options( $settings );

        update_option( 'lmsc_rsum_options', $sanitized );

        wp_send_json_success( __( 'Settings imported successfully!', 'lmscrafter-user-menu-redirects' ) );
    }

    /**
     * AJAX handler for resetting settings.
     *
     * @since 3.4.0
     * @return void
     */
    public function ajax_reset_settings(): void {
        check_ajax_referer( 'lmsc_rsum_reset_settings', '_ajax_nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Unauthorized', 'lmscrafter-user-menu-redirects' ), 403 );
        }

        // Delete option to reset to defaults
        delete_option( 'lmsc_rsum_options' );

        wp_send_json_success( __( 'Settings reset successfully!', 'lmscrafter-user-menu-redirects' ) );
    }

    /**
     * Add nav menu metabox.
     *
     * @since 3.0.0
     * @return void
     */
    public function add_nav_menu_metabox(): void {
        add_meta_box(
            'rsum-nav-menu-links',
            __( 'User Menu Links', 'lmscrafter-user-menu-redirects' ),
            [ $this, 'render_nav_menu_metabox' ],
            'nav-menus',
            'side',
            'default'
        );
    }

    /**
     * Render nav menu metabox content.
     *
     * @since 3.0.0
     * @return void
     */
    public function render_nav_menu_metabox(): void {
        global $nav_menu_selected_id;

        $menu_items = [
            '#rsumlogin#'       => __( 'Log In', 'lmscrafter-user-menu-redirects' ),
            '#rsumlogout#'      => __( 'Log Out', 'lmscrafter-user-menu-redirects' ),
            '#rsumloginlogout#' => __( 'Log In | Log Out', 'lmscrafter-user-menu-redirects' ),
            '#rsumregister#'    => __( 'Register', 'lmscrafter-user-menu-redirects' ),
            '#rsumprofile#'     => __( 'Profile', 'lmscrafter-user-menu-redirects' ),
            '#rsumavatar#'      => __( 'User Avatar', 'lmscrafter-user-menu-redirects' ),
            '#rsumusername#'    => __( 'Username', 'lmscrafter-user-menu-redirects' ),
        ];

        $items = [];
        foreach ( $menu_items as $url => $title ) {
            $items[ $title ] = (object) [
                'db_id'            => 0,
                'object'           => 'rsum',
                'object_id'        => esc_attr( $url ),
                'menu_item_parent' => 0,
                'type'             => 'custom',
                'title'            => esc_attr( $title ),
                'url'              => esc_attr( $url ),
                'target'           => '',
                'attr_title'       => '',
                'classes'          => [],
                'xfn'              => '',
            ];
        }

        $walker = new Walker_Nav_Menu_Checklist( [] );
        ?>
        <div id="rsum-menu-links" class="posttypediv">
            <div class="tabs-panel tabs-panel-active">
                <ul class="categorychecklist form-no-clear">
                    <?php echo walk_nav_menu_tree( array_map( 'wp_setup_nav_menu_item', $items ), 0, (object) [ 'walker' => $walker ] ); ?>
                </ul>
            </div>

            <p class="button-controls wp-clearfix">
                <span class="list-controls">
                    <label>
                        <input type="checkbox" class="select-all" />
                        <?php esc_html_e( 'Select All', 'lmscrafter-user-menu-redirects' ); ?>
                    </label>
                </span>
                <span class="add-to-menu">
                    <input type="submit"<?php wp_nav_menu_disabled_check( $nav_menu_selected_id ); ?> 
                           class="button submit-add-to-menu right" 
                           value="<?php esc_attr_e( 'Add to Menu', 'lmscrafter-user-menu-redirects' ); ?>" 
                           name="add-rsum-menu-item" 
                           id="submit-rsum-menu-links" />
                    <span class="spinner"></span>
                </span>
            </p>

            <div class="rsum-metabox-help">
                <p><strong><?php esc_html_e( 'Usage Tips:', 'lmscrafter-user-menu-redirects' ); ?></strong></p>
                <ul>
                    <li><?php esc_html_e( 'Add redirect URL after the keyword:', 'lmscrafter-user-menu-redirects' ); ?> <code>#rsumlogin#/dashboard</code></li>
                    <?php /* translators: %currentpage% is a placeholder keyword that users type literally */ ?>
                    <li><?php esc_html_e( 'Use %currentpage% for current page redirect:', 'lmscrafter-user-menu-redirects' ); ?> <code>#rsumlogin#%currentpage%</code></li>
                </ul>
            </div>
        </div>
        <?php
    }

    /**
     * AJAX search users.
     *
     * @since 3.4.0
     * @return void
     */
    public function ajax_search_users(): void {
        check_ajax_referer( 'lmsc_rsum_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Unauthorized' );
        }

        // Rate limiting: 30 requests per minute
        if ( LMSC_RSUM_Security::is_rate_limited( 'search_users', 30, 60 ) ) {
            LMSC_RSUM_Security::log_event( 'rate_limit', 'User search rate limit exceeded', 'warning' );
            wp_send_json_error( __( 'Too many requests. Please wait a moment.', 'lmscrafter-user-menu-redirects' ), 429 );
        }

        $term = isset( $_POST['term'] ) ? sanitize_text_field( wp_unslash( $_POST['term'] ) ) : '';
        if ( empty( $term ) ) {
            wp_send_json_success( [] );
        }

        $user_query = new WP_User_Query( [
            'search'         => "*{$term}*",
            'search_columns' => [ 'user_login', 'user_email', 'display_name' ],
            'number'         => 10,
        ] );

        $users = [];
        foreach ( $user_query->get_results() as $user ) {
            $users[] = [
                'id'    => $user->ID,
                'label' => "{$user->display_name} ({$user->user_login})",
            ];
        }

        wp_send_json_success( $users );
    }

    /**
     * AJAX search products.
     *
     * @since 3.4.0
     * @return void
     */
    public function ajax_search_products(): void {
        check_ajax_referer( 'lmsc_rsum_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Unauthorized' );
        }

        // Rate limiting: 30 requests per minute
        if ( LMSC_RSUM_Security::is_rate_limited( 'search_products', 30, 60 ) ) {
            LMSC_RSUM_Security::log_event( 'rate_limit', 'Product search rate limit exceeded', 'warning' );
            wp_send_json_error( __( 'Too many requests. Please wait a moment.', 'lmscrafter-user-menu-redirects' ), 429 );
        }

        if ( ! class_exists( 'WooCommerce' ) ) {
            wp_send_json_error( 'WooCommerce not active' );
        }

        $term = isset( $_POST['term'] ) ? sanitize_text_field( wp_unslash( $_POST['term'] ) ) : '';
        if ( empty( $term ) ) {
            wp_send_json_success( [] );
        }

        $args = [
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'posts_per_page' => 10,
            's'              => $term,
        ];

        $query = new WP_Query( $args );
        $products = [];
        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $products[] = [
                    'id'    => get_the_ID(),
                    'label' => get_the_title(),
                ];
            }
            wp_reset_postdata();
        }

        wp_send_json_success( $products );
    }

    /**
     * AJAX search courses (LearnDash & LifterLMS).
     *
     * @since 3.4.0
     * @return void
     */
    public function ajax_search_courses(): void {
        check_ajax_referer( 'lmsc_rsum_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Unauthorized' );
        }

        // Rate limiting: 30 requests per minute
        if ( LMSC_RSUM_Security::is_rate_limited( 'search_courses', 30, 60 ) ) {
            LMSC_RSUM_Security::log_event( 'rate_limit', 'Course search rate limit exceeded', 'warning' );
            wp_send_json_error( __( 'Too many requests. Please wait a moment.', 'lmscrafter-user-menu-redirects' ), 429 );
        }

        $term = isset( $_POST['term'] ) ? sanitize_text_field( wp_unslash( $_POST['term'] ) ) : '';
        $type = isset( $_POST['type'] ) ? sanitize_text_field( wp_unslash( $_POST['type'] ) ) : 'sfwd-courses'; // sfwd-courses or course

        if ( empty( $term ) ) {
            wp_send_json_success( [] );
        }

        $args = [
            'post_type'      => $type,
            'post_status'    => 'publish',
            'posts_per_page' => 10,
            's'              => $term,
        ];

        $query = new WP_Query( $args );
        $courses = [];
        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $courses[] = [
                    'id'    => get_the_ID(),
                    'label' => get_the_title(),
                ];
            }
            wp_reset_postdata();
        }

        wp_send_json_success( $courses );
    }

    /**
     * Maybe redirect to settings page after activation.
     *
     * @since 3.0.0
     * @return void
     */
    public function maybe_redirect_to_settings(): void {
        if ( ! get_transient( 'lmsc_rsum_activation_redirect' ) ) {
            return;
        }

        delete_transient( 'lmsc_rsum_activation_redirect' );

        // Don't redirect on multisite bulk activation
        if ( is_network_admin() || isset( $_GET['activate-multi'] ) ) { // phpcs:ignore
            return;
        }

        wp_safe_redirect( admin_url( 'options-general.php?page=rsum-settings&welcome=1' ) );
        exit;
    }
}
