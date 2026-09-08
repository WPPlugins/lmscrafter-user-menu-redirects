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

require_once dirname( __DIR__ ) . '/includes/class-lmsc-rsum-navigation-destinations.php';

/**
 * Class LMSC_RSUM_Admin
 *
 * Admin functionality including assets, notices, and metaboxes.
 *
 * @since 3.0.0
 */
class LMSC_RSUM_Admin {

    /** Portable full-state export format identifier. */
    const EXPORT_FORMAT = 'lmscrafter-user-menu-redirects';

    /** Current portable export schema. */
    const EXPORT_SCHEMA_VERSION = 1;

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
     * Build a portable export containing both settings and unified rules.
     *
     * @since 5.5.0
     * @return array<string,mixed>
     */
    public static function build_export_payload(): array {
        if ( ! class_exists( 'LMSC_RSUM_Rules_Repository' ) ) {
            require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-rules-repository.php';
        }

        $settings = get_option( 'lmsc_rsum_options', [] );
        if ( ! is_array( $settings ) ) {
            $settings = [];
        }

        return [
            'format'         => self::EXPORT_FORMAT,
            'schema_version' => self::EXPORT_SCHEMA_VERSION,
            'plugin_version' => LMSC_RSUM_VERSION,
            'exported_at'    => gmdate( 'c' ),
            'settings'       => $settings,
            'rules'          => LMSC_RSUM_Rules_Repository::export_all(),
        ];
    }

    /**
     * Normalise full-state and historical settings-only import payloads.
     *
     * @since 5.5.0
     * @param array<string,mixed> $payload Decoded JSON payload.
     * @return array<string,mixed>|WP_Error
     */
    public static function normalise_import_payload( array $payload ) {
        $has_envelope = array_key_exists( 'format', $payload )
            || array_key_exists( 'settings', $payload )
            || array_key_exists( 'rules', $payload )
            || array_key_exists( 'lmsc_rsum_options', $payload )
            || array_key_exists( 'lmsc_rsum_rules', $payload );

        if ( ! $has_envelope ) {
            return [
                'kind'           => 'legacy',
                'schema_version' => 0,
                'settings'       => $payload,
                'rules'          => null,
            ];
        }

        $format = isset( $payload['format'] ) ? sanitize_key( (string) $payload['format'] ) : '';
        if ( $format !== '' && $format !== self::EXPORT_FORMAT ) {
            return new WP_Error( 'lmsc_rsum_import_format', __( 'This JSON file is not a Login Logout Menu & Redirect export.', 'lmscrafter-user-menu-redirects' ) );
        }

        $schema = isset( $payload['schema_version'] ) ? absint( $payload['schema_version'] ) : self::EXPORT_SCHEMA_VERSION;
        if ( $schema < 1 || $schema > self::EXPORT_SCHEMA_VERSION ) {
            return new WP_Error( 'lmsc_rsum_import_schema', __( 'This export uses an unsupported schema version.', 'lmscrafter-user-menu-redirects' ) );
        }

        $settings = $payload['settings'] ?? ( $payload['lmsc_rsum_options'] ?? null );
        $has_rules = array_key_exists( 'rules', $payload ) || array_key_exists( 'lmsc_rsum_rules', $payload );
        $rules     = $payload['rules'] ?? ( $payload['lmsc_rsum_rules'] ?? null );

        if ( ! is_array( $settings ) ) {
            return new WP_Error( 'lmsc_rsum_import_settings', __( 'The export does not contain a valid settings object.', 'lmscrafter-user-menu-redirects' ) );
        }
        if ( $has_rules && ! is_array( $rules ) ) {
            return new WP_Error( 'lmsc_rsum_import_rules', __( 'The export does not contain a valid rules list.', 'lmscrafter-user-menu-redirects' ) );
        }
        if ( $has_rules ) {
            foreach ( $rules as $rule ) {
                if ( ! is_array( $rule ) ) {
                    return new WP_Error( 'lmsc_rsum_import_rule', __( 'One or more imported rules are malformed.', 'lmscrafter-user-menu-redirects' ) );
                }
            }
        }
        if ( $format === self::EXPORT_FORMAT && ! $has_rules ) {
            return new WP_Error( 'lmsc_rsum_import_rules_missing', __( 'The complete export is missing its rules list.', 'lmscrafter-user-menu-redirects' ) );
        }

        return [
            'kind'           => $has_rules ? 'full' : 'legacy',
            'schema_version' => $schema,
            'settings'       => $settings,
            'rules'          => $has_rules ? $rules : null,
        ];
    }

    /**
     * Sanitize core and explicitly registered extension settings for import.
     *
     * Extensions may opt their own exported fields into an import by returning
     * a key/value map from `lmsc_rsum_import_extension_settings`. Each returned
     * value must already be sanitized by the extension. Only keys that exist in
     * the raw import are accepted; unknown, unregistered fields are discarded.
     *
     * @since 5.5.0
     * @param array<string,mixed> $raw_settings Raw settings from the import.
     * @param array<string,mixed> $context      Import kind and schema metadata.
     * @return array<string,mixed>|WP_Error
     */
    public static function sanitize_import_settings( array $raw_settings, array $context = [] ) {
        $settings_obj = new LMSC_RSUM_Settings( [] );
        $sanitized    = $settings_obj->sanitize_options( $raw_settings );

        // Preserve the review preference, which is internal state rather than
        // a visible Settings field and is therefore not part of the form sanitizer.
        if ( array_key_exists( 'dismiss_review_notice', $raw_settings ) ) {
            $sanitized['dismiss_review_notice'] = ! empty( $raw_settings['dismiss_review_notice'] );
        }

        /**
         * Filter sanitized extension-owned settings accepted from an import.
         *
         * Callbacks receive an empty map and must explicitly return only their
         * own, fully sanitized values. Returning a WP_Error aborts the import.
         * Core does not copy unregistered fields from the import payload.
         *
         * @since 5.5.0
         * @param array<string,mixed> $extension_settings Accepted sanitized values.
         * @param array<string,mixed> $raw_settings       Raw imported settings.
         * @param array<string,mixed> $context            Import kind/schema metadata.
         */
        $extension_settings = apply_filters(
            'lmsc_rsum_import_extension_settings',
            [],
            $raw_settings,
            $context
        );

        if ( is_wp_error( $extension_settings ) ) {
            return $extension_settings;
        }
        if ( ! is_array( $extension_settings ) ) {
            return new WP_Error(
                'lmsc_rsum_import_extension_invalid',
                __( 'An extension returned invalid settings during import.', 'lmscrafter-user-menu-redirects' )
            );
        }

        foreach ( $extension_settings as $key => $value ) {
            if ( ! is_string( $key ) || '' === $key || sanitize_key( $key ) !== $key || ! array_key_exists( $key, $raw_settings ) ) {
                return new WP_Error(
                    'lmsc_rsum_import_extension_key_invalid',
                    __( 'An extension attempted to import an invalid or unexported setting.', 'lmscrafter-user-menu-redirects' )
                );
            }
            $sanitized[ $key ] = $value;
        }

        return $sanitized;
    }

    /**
     * Capture every option that can change during an import.
     *
     * Existence is stored separately because a missing option and an option
     * whose legitimate value is false are distinct rollback states.
     *
     * @return array<string,array{exists:bool,value:mixed}>
     */
    private static function snapshot_import_state(): array {
        $snapshot = [];
        foreach ( [
            'lmsc_rsum_options',
            LMSC_RSUM_Rules_Repository::OPTION_KEY,
            LMSC_RSUM_Migration::BACKUP_OPTION,
            LMSC_RSUM_Migration::FLAG_OPTION,
            LMSC_RSUM_Migration::NOTICE_OPTION,
        ] as $option_name ) {
            $missing  = new stdClass();
            $value    = get_option( $option_name, $missing );
            $snapshot[ $option_name ] = [
                'exists' => $value !== $missing,
                'value'  => $value,
            ];
        }
        return $snapshot;
    }

    /** Verify an option update by reading its exact value back. */
    private static function update_option_checked( string $option_name, $value, ?bool $autoload = null ): bool {
        if ( null === $autoload ) {
            update_option( $option_name, $value );
        } else {
            update_option( $option_name, $value, $autoload );
        }

        $missing = new stdClass();
        return get_option( $option_name, $missing ) === $value;
    }

    /** Restore a pre-import option snapshot and invalidate the rules cache. */
    private static function restore_import_state( array $snapshot ): bool {
        $restored = true;

        foreach ( $snapshot as $option_name => $state ) {
            if ( ! empty( $state['exists'] ) ) {
                if ( ! self::update_option_checked( (string) $option_name, $state['value'] ) ) {
                    $restored = false;
                }
                continue;
            }

            delete_option( (string) $option_name );
            $missing = new stdClass();
            if ( get_option( (string) $option_name, $missing ) !== $missing ) {
                $restored = false;
            }
        }

        LMSC_RSUM_Rules_Repository::flush_cache();
        return $restored;
    }

    /** Roll back an import and send a consistent AJAX error response. */
    private static function fail_import( WP_Error $error, array $snapshot ): void {
        $message = $error->get_error_message();
        if ( ! self::restore_import_state( $snapshot ) ) {
            $message .= ' ' . __( 'The previous settings could not be fully restored; please reload and verify this site.', 'lmscrafter-user-menu-redirects' );
        }
        wp_send_json_error( $message );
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

        // Note: External Google Fonts CDN removed per WordPress.org guidelines.
        // The admin CSS uses a system-font stack as fallback when 'Outfit' is unavailable.
        wp_enqueue_style(
            'lmsc-rsum-admin',
            LMSC_RSUM_PLUGIN_URL . 'admin/css/lmsc-rsum-admin' . $suffix . '.css',
            [],
            LMSC_RSUM_VERSION
        );

        // v5 polished UI (Phase 7) — loaded on top of admin.css (still needed for
        // .rsum-card styles inside the embedded Redirect Activity Log).
        wp_enqueue_style(
            'lmsc-rsum-v5',
            LMSC_RSUM_PLUGIN_URL . 'admin/css/lmsc-rsum-v5.css',
            [ 'lmsc-rsum-admin', 'dashicons' ],
            LMSC_RSUM_VERSION
        );
    }

    /**
     * Enqueue admin scripts.
     *
     * @since 3.0.0
     * @param string $hook_suffix The current admin page.
     * @return void
     */
    public function enqueue_scripts( string $hook_suffix ): void {
        // Only load notice dismiss script when notices are active
        $has_notices     = false;
        $is_plugin_screen = false !== strpos( $hook_suffix, 'rsum-settings' )
            || 'admin_page_lmsc-rsum-setup' === $hook_suffix;

        // Check if welcome notice should show
        if ( ! $is_plugin_screen && empty( $this->options['dismiss_admin_notices'] ) ) {
            $screen = get_current_screen();
            if ( ! $screen || strpos( $screen->id, 'rsum-settings' ) === false ) {
                $has_notices = true;
            }
        }

        // Check if review notice should show
        if ( ! $is_plugin_screen && ! $has_notices && empty( $this->options['dismiss_review_notice'] ) ) {
            $installed_time = get_option( 'lmsc_rsum_installed_time' );
            if ( $installed_time && ( ( time() - $installed_time ) / DAY_IN_SECONDS ) >= 30 ) {
                $has_notices = true;
            }
        }

        if ( $has_notices ) {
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
        }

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

        // Only load v5 scripts on our settings page
        if ( strpos( $hook_suffix, 'rsum-settings' ) === false ) {
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen routing.
        $active_tab = sanitize_key( wp_unslash( (string) ( $_GET['tab'] ?? 'rules' ) ) );
        if ( 'tools' !== $active_tab ) {
            return;
        }

        // v5 Tools JS — handles the Tools tab buttons (test redirect, export, import, reset).
        // Replaces the old admin.js + settings.js bundles (~46 KB) which targeted v4-only selectors.
        wp_enqueue_script(
            'lmsc-rsum-tools',
            LMSC_RSUM_PLUGIN_URL . 'admin/js/lmsc-rsum-tools.js',
            [ 'jquery' ],
            LMSC_RSUM_VERSION,
            true
        );

        wp_localize_script( 'lmsc-rsum-tools', 'lmscRsumTools', [
            'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
            'adminNonce'  => wp_create_nonce( 'lmsc_rsum_admin_nonce' ),
            'importNonce' => wp_create_nonce( 'lmsc_rsum_import_settings' ),
            'resetNonce'  => wp_create_nonce( 'lmsc_rsum_reset_settings' ),
            'i18n'        => [
                'enterUsername'   => __( 'Enter a username or email first.', 'lmscrafter-user-menu-redirects' ),
                'testing'         => __( 'Testing…', 'lmscrafter-user-menu-redirects' ),
                'testError'       => __( 'Could not test redirect.', 'lmscrafter-user-menu-redirects' ),
                'wouldRedirect'   => __( 'Would redirect to', 'lmscrafter-user-menu-redirects' ),
                'evaluationChain' => __( 'Evaluation chain', 'lmscrafter-user-menu-redirects' ),
                'copied'          => __( 'Copied', 'lmscrafter-user-menu-redirects' ),
                'invalidJson'     => __( 'Invalid JSON format.', 'lmscrafter-user-menu-redirects' ),
                'confirmImport'   => __( 'Import this configuration? Full exports replace settings and unified rules; older settings-only files rebuild only migrated rules.', 'lmscrafter-user-menu-redirects' ),
                'importing'       => __( 'Importing…', 'lmscrafter-user-menu-redirects' ),
                'importSuccess'   => __( 'Configuration imported.', 'lmscrafter-user-menu-redirects' ),
                'importFailed'    => __( 'Import failed.', 'lmscrafter-user-menu-redirects' ),
                'confirmReset'    => __( 'Type RESET to confirm. This restores all settings to defaults.', 'lmscrafter-user-menu-redirects' ),
                'resetting'       => __( 'Resetting…', 'lmscrafter-user-menu-redirects' ),
                'resetSuccess'    => __( 'Settings reset to defaults.', 'lmscrafter-user-menu-redirects' ),
                'resetFailed'     => __( 'Reset failed.', 'lmscrafter-user-menu-redirects' ),
            ],
        ] );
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
            esc_url( admin_url( 'admin.php?page=rsum-settings' ) ),
            esc_html__( 'Settings', 'lmscrafter-user-menu-redirects' )
        );

        $wizard_link = sprintf(
            '<a href="%s">%s</a>',
            esc_url( admin_url( 'admin.php?page=lmsc-rsum-setup' ) ),
            esc_html__( 'Setup Wizard', 'lmscrafter-user-menu-redirects' )
        );

        $docs_link = sprintf(
            '<a href="%s" target="_blank">%s</a>',
            'https://lmscrafter.com/support-center/',
            esc_html__( 'Support', 'lmscrafter-user-menu-redirects' )
        );

        array_unshift( $links, $settings_link, $wizard_link, $docs_link );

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

        $settings_url = admin_url( 'admin.php?page=rsum-settings' );
        $contact_url  = 'https://lmscrafter.com/support-center/';

        printf(
            '<div class="notice notice-info is-dismissible rsum-admin-notice" data-notice="welcome">
                <p>%s</p>
            </div>',
            sprintf(
                wp_kses(
                    /* translators: 1: Settings page URL, 2: Contact page URL */
                    __( 'Thank you for installing <strong>Login Logout Menu & Redirect</strong>! Open <a href="%1$s">Login &amp; Redirects</a> to get started, or <a href="%2$s" target="_blank">contact us</a> for help.', 'lmscrafter-user-menu-redirects' ),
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
                        <strong><?php esc_html_e( 'Enjoying Login Logout Menu & Redirect?', 'lmscrafter-user-menu-redirects' ); ?></strong>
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

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON is decoded, normalised, then field-sanitised below.
        $settings_json = isset( $_POST['settings'] ) ? wp_unslash( $_POST['settings'] ) : '';
        $payload       = json_decode( $settings_json, true );

        if ( ! is_array( $payload ) || JSON_ERROR_NONE !== json_last_error() ) {
            wp_send_json_error( __( 'Invalid settings format.', 'lmscrafter-user-menu-redirects' ) );
        }

        $normalised = self::normalise_import_payload( $payload );
        if ( is_wp_error( $normalised ) ) {
            wp_send_json_error( $normalised->get_error_message() );
        }

        $sanitized = self::sanitize_import_settings(
            $normalised['settings'],
            [
                'kind'           => $normalised['kind'],
                'schema_version' => $normalised['schema_version'],
            ]
        );
        if ( is_wp_error( $sanitized ) ) {
            wp_send_json_error( $sanitized->get_error_message() );
        }

        if ( ! class_exists( 'LMSC_RSUM_Rules_Repository' ) ) {
            require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-rules-repository.php';
        }
        if ( ! class_exists( 'LMSC_RSUM_Migration' ) ) {
            require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-migration.php';
        }

        $migration = new LMSC_RSUM_Migration();
        $snapshot  = self::snapshot_import_state();

        if ( 'full' === $normalised['kind'] ) {
            if ( ! self::update_option_checked( 'lmsc_rsum_options', $sanitized ) ) {
                self::fail_import(
                    new WP_Error(
                        'lmsc_rsum_settings_write_failed',
                        __( 'The imported settings could not be saved. No import changes were kept.', 'lmscrafter-user-menu-redirects' )
                    ),
                    $snapshot
                );
            }

            $rules_count = LMSC_RSUM_Rules_Repository::replace_all_checked( $normalised['rules'] );
            if ( is_wp_error( $rules_count ) ) {
                self::fail_import( $rules_count, $snapshot );
            }

            $migration_result = $migration->mark_full_import_complete( $sanitized );
            if ( is_wp_error( $migration_result ) ) {
                self::fail_import( $migration_result, $snapshot );
            }

            wp_send_json_success( [
                'message' => sprintf(
                    /* translators: %d is the number of imported redirect rules. */
                    _n( 'Settings and %d rule imported.', 'Settings and %d rules imported.', $rules_count, 'lmscrafter-user-menu-redirects' ),
                    $rules_count
                ),
                'kind'        => 'full',
                'rules_count' => $rules_count,
            ] );
        }

        // Historical exports contained only lmsc_rsum_options. Rebuild only
        // migration-owned rules and retain rules the administrator made later.
        $result = $migration->rerun_after_import( $sanitized );
        if ( is_wp_error( $result ) ) {
            self::fail_import( $result, $snapshot );
        }

        wp_send_json_success( [
            'message' => sprintf(
                /* translators: %d is the number of unified rules created from legacy settings. */
                _n( 'Legacy settings imported and %d unified rule created.', 'Legacy settings imported and %d unified rules created.', $result['created'], 'lmscrafter-user-menu-redirects' ),
                $result['created']
            ),
            'kind'        => 'legacy',
            'rules_count' => $result['created'],
        ] );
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
            'high'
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

        $navigation_destinations = new LMSC_RSUM_Navigation_Destinations( $this->options );
        $login_destination       = $navigation_destinations->login();
        $register_destination    = $navigation_destinations->registration();
        $profile_destination     = $navigation_destinations->profile();
        $destination_settings    = admin_url( 'admin.php?page=rsum-settings&tab=settings' );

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
            <div class="rsum-metabox-destinations">
                <p><strong><?php esc_html_e( 'Check destinations before adding links', 'lmscrafter-user-menu-redirects' ); ?></strong></p>
                <p><?php esc_html_e( 'Use the smart items in this box—not a normal Page or Custom Link. They update automatically when these settings change.', 'lmscrafter-user-menu-redirects' ); ?></p>
                <ul>
                    <li>
                        <strong><?php esc_html_e( 'Login:', 'lmscrafter-user-menu-redirects' ); ?></strong>
                        <?php echo esc_html( $login_destination['label'] ); ?>
                    </li>
                    <li>
                        <strong><?php esc_html_e( 'Register:', 'lmscrafter-user-menu-redirects' ); ?></strong>
                        <?php echo esc_html( $register_destination['label'] ); ?>
                        <?php if ( ! $register_destination['available'] ) : ?>
                            <span class="description"><?php esc_html_e( '(item stays hidden)', 'lmscrafter-user-menu-redirects' ); ?></span>
                        <?php endif; ?>
                    </li>
                    <li>
                        <strong><?php esc_html_e( 'Profile, Avatar, Username:', 'lmscrafter-user-menu-redirects' ); ?></strong>
                        <?php if ( 'custom' === $profile_destination['source'] ) : ?>
                            <?php esc_html_e( 'Custom profile / account page', 'lmscrafter-user-menu-redirects' ); ?>
                        <?php elseif ( $profile_destination['available'] ) : ?>
                            <?php
                            /* translators: %s: detected profile/account provider, such as WooCommerce My Account. */
                            printf( esc_html__( 'Automatically detected: %s', 'lmscrafter-user-menu-redirects' ), esc_html( $profile_destination['label'] ) );
                            ?>
                        <?php else : ?>
                            <?php echo esc_html( $profile_destination['label'] ); ?>
                            <span class="description"><?php esc_html_e( '(items stay hidden)', 'lmscrafter-user-menu-redirects' ); ?></span>
                        <?php endif; ?>
                    </li>
                </ul>
                <p>
                    <a href="<?php echo esc_url( $destination_settings ); ?>">
                        <?php esc_html_e( 'Configure default navigation URLs', 'lmscrafter-user-menu-redirects' ); ?>
                    </a>
                </p>
            </div>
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
                <p><strong><?php esc_html_e( 'Optional per-link redirect', 'lmscrafter-user-menu-redirects' ); ?></strong></p>
                <p class="description"><?php esc_html_e( 'Most sites should use Default navigation URLs and fallback redirects. Use these token suffixes only when this one Login item needs a different after-login destination.', 'lmscrafter-user-menu-redirects' ); ?></p>
                <ul>
                    <li><?php esc_html_e( 'Open a specific page after login:', 'lmscrafter-user-menu-redirects' ); ?> <code>#rsumlogin#/dashboard</code></li>
                    <?php /* translators: %currentpage% is a placeholder keyword that users type literally */ ?>
                    <li><?php esc_html_e( 'Return to the page the visitor was viewing:', 'lmscrafter-user-menu-redirects' ); ?> <code>#rsumlogin#%currentpage%</code></li>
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
     * AJAX search courses and LearnDash groups.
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
        $type = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : 'sfwd-courses';
        $type = $this->normalize_course_search_post_type( $type );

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

    /** Limit course/group autocomplete to supported LMS post types. */
    private function normalize_course_search_post_type( string $type ): string {
        return in_array( $type, [ 'sfwd-courses', 'groups', 'course', 'courses', 'lp_course' ], true ) ? $type : 'sfwd-courses';
    }

    /**
     * AJAX search EDD downloads (Phase 6).
     *
     * @since 4.2.0
     * @return void
     */
    public function ajax_search_edd_downloads(): void {
        check_ajax_referer( 'lmsc_rsum_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Unauthorized' );
        }

        // Rate limiting: 30 requests per minute
        if ( LMSC_RSUM_Security::is_rate_limited( 'search_edd_downloads', 30, 60 ) ) {
            LMSC_RSUM_Security::log_event( 'rate_limit', 'EDD download search rate limit exceeded', 'warning' );
            wp_send_json_error( __( 'Too many requests. Please wait a moment.', 'lmscrafter-user-menu-redirects' ), 429 );
        }

        // Only available when EDD is loaded.
        if ( ! ( class_exists( 'Easy_Digital_Downloads' ) || function_exists( 'EDD' ) ) ) {
            wp_send_json_error( 'EDD not active' );
        }

        $term = isset( $_POST['term'] ) ? sanitize_text_field( wp_unslash( $_POST['term'] ) ) : '';
        if ( empty( $term ) ) {
            wp_send_json_success( [] );
        }

        $args = [
            'post_type'      => 'download',
            'post_status'    => 'publish',
            'posts_per_page' => 10,
            's'              => $term,
        ];

        $downloads = [];
        try {
            $query = new WP_Query( $args );
            if ( $query->have_posts() ) {
                while ( $query->have_posts() ) {
                    $query->the_post();
                    $downloads[] = [
                        'id'    => get_the_ID(),
                        'label' => get_the_title(),
                    ];
                }
                wp_reset_postdata();
            }
        } catch ( \Throwable $e ) {
            $downloads = [];
        }

        wp_send_json_success( $downloads );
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

        wp_safe_redirect( admin_url( 'admin.php?page=rsum-settings&welcome=1' ) );
        exit;
    }

    /**
     * AJAX handler: Test redirect rules for a given username.
     *
     * Simulates the priority-based redirect evaluation chain without
     * actually redirecting, returning a detailed breakdown of which
     * rule would match.
     *
     * @since 3.9.0
     * @return void
     */
    public function ajax_test_redirect(): void {
        check_ajax_referer( 'lmsc_rsum_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => __( 'Permission denied.', 'lmscrafter-user-menu-redirects' ) ] );
        }

        $username = sanitize_text_field( wp_unslash( $_POST['username'] ?? '' ) );
        if ( empty( $username ) ) {
            wp_send_json_error( [ 'message' => __( 'Please enter a username.', 'lmscrafter-user-menu-redirects' ) ] );
        }

        $user = get_user_by( 'login', $username );
        if ( ! $user ) {
            $user = get_user_by( 'email', $username );
        }
        if ( ! ( $user instanceof WP_User ) ) {
            $message = sprintf(
                /* translators: %s: Username or email address entered in the redirect tester. */
                __( 'User "%s" not found.', 'lmscrafter-user-menu-redirects' ),
                $username
            );
            wp_send_json_error( [ 'message' => $message ] );
        }

        $mode    = isset( $_POST['mode'] ) && 'logout' === sanitize_key( wp_unslash( $_POST['mode'] ) ) ? 'logout' : 'login';
        $options = get_option( 'lmsc_rsum_options', [] );
        if ( ! is_array( $options ) ) {
            $options = [];
        }

        if ( ! class_exists( 'LMSC_RSUM_Rule_Resolver' ) ) {
            require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-rule-resolver.php';
        }
        $resolver = new LMSC_RSUM_Rule_Resolver();

        // A diagnostic has no real WordPress request/referrer, so provide the
        // configured global destination as the explicit resolver fallback.
        if ( 'logout' === $mode ) {
            $fallback_type = $options['logout_redirect_type'] ?? 'custom';
            if ( 'home' === $fallback_type ) {
                $fallback_url   = home_url();
                $fallback_label = __( 'Global fallback: home page', 'lmscrafter-user-menu-redirects' );
            } elseif ( 'login' === $fallback_type ) {
                $fallback_url   = wp_login_url();
                $fallback_label = __( 'Global fallback: login page', 'lmscrafter-user-menu-redirects' );
            } elseif ( 'custom' === $fallback_type && ! empty( $options['logout_redirect'] ) ) {
                $expanded       = $resolver->expand_redirect_template( (string) $options['logout_redirect'], $user );
                $fallback_url   = wp_validate_redirect( esc_url_raw( $expanded ), wp_login_url() );
                $fallback_label = __( 'Global fallback: custom logout URL', 'lmscrafter-user-menu-redirects' );
            } else {
                $fallback_url   = wp_login_url();
                $fallback_label = __( 'WordPress default logout destination', 'lmscrafter-user-menu-redirects' );
            }
        } else {
            $fallback_type = $options['login_redirect_type'] ?? 'custom';
            if ( 'home' === $fallback_type ) {
                $fallback_url   = home_url();
                $fallback_label = __( 'Global fallback: home page', 'lmscrafter-user-menu-redirects' );
            } elseif ( 'referrer' === $fallback_type ) {
                $fallback_url   = home_url();
                $fallback_label = __( 'Referrer is request-specific; dry-run uses its home fallback', 'lmscrafter-user-menu-redirects' );
            } elseif ( 'custom' === $fallback_type && ! empty( $options['login_redirect'] ) ) {
                $expanded       = $resolver->expand_redirect_template( (string) $options['login_redirect'], $user );
                $fallback_url   = wp_validate_redirect( esc_url_raw( $expanded ), home_url() );
                $fallback_label = __( 'Global fallback: custom login URL', 'lmscrafter-user-menu-redirects' );
            } else {
                $fallback_url   = admin_url();
                $fallback_label = __( 'WordPress default login destination', 'lmscrafter-user-menu-redirects' );
            }
        }

        $decision = $resolver->resolve_decision(
            $mode,
            $fallback_url,
            $user,
            [ 'source' => 'admin_test' ]
        );

        $steps = $decision['steps'];
        if ( empty( $decision['matched'] ) || empty( $decision['destination_valid'] ) ) {
            $steps[] = [
                'priority'       => 999999999,
                'rule_id'        => 0,
                'condition_type' => 'fallback',
                'label'          => $fallback_label,
                'status'         => 'match',
                'reason'         => 'fallback',
                'detail'         => $fallback_url,
            ];
            $matched = [
                'priority' => 999999999,
                'label'    => $fallback_label,
                'status'   => 'match',
                'detail'   => $fallback_url,
                'rule_id'  => 0,
            ];
        } else {
            $matched = [
                'priority' => (int) ( $decision['rule']['order'] ?? 0 ),
                'label'    => $decision['condition_label'],
                'status'   => 'match',
                'detail'   => $decision['url'],
                'rule_id'  => $decision['rule_id'],
            ];
        }

        $decision['steps']          = $steps;
        $decision['fallback_label'] = $fallback_label;

        wp_send_json_success( [
            'user'     => [
                'display_name' => $user->display_name,
                'email'        => $user->user_email,
                'roles'        => $user->roles,
            ],
            'steps'    => $steps,
            'matched'  => $matched,
            'decision' => $decision,
            'dry_run'  => true,
        ] );
    }
}
