<?php
/**
 * Setup Wizard
 *
 * One page for the usual first setup: menu link, redirects, and toolbar.
 *
 * - Opens once after activation, for each administrator who has not finished it.
 * - Reachable any time from the plugin row and the settings header.
 * - Saves through the same sanitiser as the Settings tab, then reads every
 *   change back before it reports success.
 *
 * @package LMSCRSUMRedirection
 * @since   4.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class LMSC_RSUM_Setup_Wizard {

    const PAGE_SLUG       = 'lmsc-rsum-setup';
    const NONCE_ACTION    = 'lmsc_rsum_wizard';
    const COMPLETED_META  = 'lmsc_rsum_wizard_completed';

    /** Goals this wizard knows how to configure. */
    const ALLOWED_GOALS = [
        'menu_links',
        'login_redirect',
        'logout_redirect',
        'hide_admin_bar',
    ];

    /**
     * Register all wizard hooks.
     *
     * @since 4.1.0
     */
    public function init(): void {
        add_action( 'admin_menu',                            [ $this, 'register_page' ] );
        add_action( 'load-admin_page_' . self::PAGE_SLUG,    [ $this, 'set_page_title' ] );
        add_action( 'admin_init',                            [ $this, 'maybe_redirect_after_activation' ], 5 );
        add_action( 'admin_enqueue_scripts',                 [ $this, 'maybe_enqueue_assets' ] );
        add_action( 'wp_ajax_lmsc_rsum_wizard_save',         [ $this, 'ajax_save' ] );
    }

    /**
     * Register the wizard page as a hidden submenu (no parent menu entry).
     */
    public function register_page(): void {
        add_submenu_page(
            '',
            __( 'Setup wizard: LoginRoute', 'lmscrafter-user-menu-redirects' ),
            '',
            'manage_options',
            self::PAGE_SLUG,
            [ $this, 'render' ]
        );
    }

    /** WordPress has no title for a page without a parent menu, so supply one. */
    public function set_page_title(): void {
        global $title;
        $title = __( 'Setup wizard: LoginRoute', 'lmscrafter-user-menu-redirects' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
    }

    /**
     * If the activation redirect transient is set and this user hasn't completed
     * the wizard yet, send them to it. Otherwise the legacy
     * Admin::maybe_redirect_to_settings handler picks up the transient and
     * routes to the regular settings page.
     */
    public function maybe_redirect_after_activation(): void {
        if ( ! get_transient( 'lmsc_rsum_activation_redirect' ) ) {
            return;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( isset( $_GET['page'] ) && self::PAGE_SLUG === $_GET['page'] ) {
            return;
        }
        if ( is_network_admin() || wp_doing_ajax() ) {
            return;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( isset( $_GET['activate-multi'] ) ) {
            return;
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        if ( get_user_meta( get_current_user_id(), self::COMPLETED_META, true ) ) {
            // Wizard already completed for this user — let legacy redirect handle it.
            return;
        }

        delete_transient( 'lmsc_rsum_activation_redirect' );
        wp_safe_redirect( self::get_url() );
        exit;
    }

    /**
     * Render the wizard takeover screen.
     */
    public function render(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have permission to access this page.', 'lmscrafter-user-menu-redirects' ) );
        }

        $options    = LMSC_RSUM_Activator::with_defaults( get_option( 'lmsc_rsum_options', [] ) );
        $completion = self::get_completion_for_current_user();
        $goals      = $completion['goals'] ?? [ 'menu_links', 'login_redirect', 'logout_redirect' ];

        $navigation_targets = LMSC_RSUM_Menu_Links::targets();
        $menu_target        = (string) ( $completion['menu_target'] ?? '' );
        if ( ! isset( $navigation_targets[ $menu_target ] ) ) {
            // Several menus may be private or mobile-only, so choose one
            // automatically only when there is nothing to choose from.
            $menu_target = 1 === count( $navigation_targets ) ? (string) key( $navigation_targets ) : '';
        }

        require LMSC_RSUM_PLUGIN_DIR . 'admin/partials/setup-wizard.php';
    }

    /**
     * AJAX: persist final wizard selections to lmsc_rsum_options and mark completed.
     *
     * Only fields the wizard configured are touched. All other existing settings
     * are preserved by reading the current options, merging the wizard values,
     * and passing through the existing sanitiser.
     */
    public function ajax_save(): void {
        check_ajax_referer( self::NONCE_ACTION, 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => __( 'Unauthorized', 'lmscrafter-user-menu-redirects' ) ], 403 );
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- runs through the sanitiser below.
        $payload = isset( $_POST['payload'] ) ? wp_unslash( $_POST['payload'] ) : [];
        if ( ! is_array( $payload ) ) {
            wp_send_json_error( [ 'message' => __( 'Invalid payload', 'lmscrafter-user-menu-redirects' ) ] );
        }

        $goals = $this->sanitize_goals( (array) ( $payload['wizard_goals'] ?? [] ) );
        unset( $payload['wizard_goals'] );

        if ( empty( $goals ) ) {
            wp_send_json_error(
                [ 'message' => __( 'Pick at least one setup goal before saving.', 'lmscrafter-user-menu-redirects' ) ],
                422
            );
        }

        $menu_target = sanitize_text_field( (string) ( $payload['menu_target'] ?? '' ) );
        unset( $payload['menu_target'] );

        $errors = $this->validate_payload( $payload, $goals, $menu_target );
        if ( ! empty( $errors ) ) {
            wp_send_json_error(
                [
                    'message' => reset( $errors ),
                    'errors'  => $errors,
                ],
                422
            );
        }

        $menu_result = null;
        if ( in_array( 'menu_links', $goals, true ) ) {
            if ( ! current_user_can( 'edit_theme_options' ) ) {
                wp_send_json_error(
                    [ 'message' => __( 'Your account can manage plugin settings but cannot edit this site’s navigation menus.', 'lmscrafter-user-menu-redirects' ) ],
                    403
                );
            }
            $menu_result = LMSC_RSUM_Menu_Links::add( $menu_target );
            if ( is_wp_error( $menu_result ) ) {
                wp_send_json_error( [ 'message' => $menu_result->get_error_message() ], 422 );
            }
        }

        // Load sanitiser if not already loaded.
        if ( ! class_exists( 'LMSC_RSUM_Settings_Sanitiser' ) ) {
            require_once LMSC_RSUM_PLUGIN_DIR . 'admin/class-lmsc-rsum-settings-sanitiser.php';
        }

        // Merge wizard payload over existing options so untouched settings stay intact.
        $current = get_option( 'lmsc_rsum_options', [] );
        if ( ! is_array( $current ) ) {
            $current = [];
        }
        $merged    = array_merge( $current, $payload );
        $sanitized = LMSC_RSUM_Settings_Sanitiser::sanitize( $merged );

        update_option( 'lmsc_rsum_options', $sanitized );

        $saved_options = get_option( 'lmsc_rsum_options', [] );
        $saved_options = is_array( $saved_options ) ? $saved_options : [];
        $checks        = $this->build_verification_checks( $goals, $saved_options, $sanitized, $menu_result );
        foreach ( $checks as $check ) {
            if ( empty( $check['verified'] ) ) {
                wp_send_json_error(
                    [ 'message' => __( 'The setup was saved, but WordPress could not verify every change. Please review the fields and try again.', 'lmscrafter-user-menu-redirects' ) ],
                    500
                );
            }
        }

        // Keep the selected goals and navigation target as meaningful completion state.
        $completion = [
            'completed_at' => time(),
            'goals'        => $goals,
            'menu_target'  => $menu_target,
            'menu'         => $menu_result,
            'verified'     => true,
        ];
        update_user_meta( get_current_user_id(), self::COMPLETED_META, $completion );
        $stored_completion = get_user_meta( get_current_user_id(), self::COMPLETED_META, true );
        if ( ! is_array( $stored_completion ) || ( $stored_completion['goals'] ?? [] ) !== $goals || empty( $stored_completion['verified'] ) ) {
            wp_send_json_error(
                [ 'message' => __( 'The settings were saved, but the wizard could not record completion. Please try once more.', 'lmscrafter-user-menu-redirects' ) ],
                500
            );
        }

        wp_send_json_success( [
            'checks' => $checks,
            'menu'   => $menu_result,
        ] );
    }

    /* ── Helpers ───────────────────────────────────────────────────── */

    /**
     * Wizard URL (admin.php?page=...).
     */
    public static function get_url(): string {
        return admin_url( 'admin.php?page=' . self::PAGE_SLUG );
    }

    /**
     * Return structured completion data. Older timestamp-only completions remain valid.
     */
    public static function get_completion_for_current_user(): array {
        $value = get_user_meta( get_current_user_id(), self::COMPLETED_META, true );
        return is_array( $value ) ? $value : [];
    }

    /**
     * Keep only recognised, unique goal slugs.
     */
    private function sanitize_goals( array $goals ): array {
        $goals = array_map( 'sanitize_key', $goals );
        return array_values( array_unique( array_intersect( self::ALLOWED_GOALS, $goals ) ) );
    }

    /**
     * Validate goal-specific values before any option or menu is changed.
     *
     * @return array<string,string> Field-keyed errors.
     */
    private function validate_payload( array &$payload, array $goals, string $menu_target ): array {
        $errors = [];

        if ( in_array( 'menu_links', $goals, true ) && '' === $menu_target ) {
            $errors['menu_target'] = __( 'Choose the menu for the Log In / Log Out link.', 'lmscrafter-user-menu-redirects' );
        }

        if ( in_array( 'login_redirect', $goals, true ) ) {
            $type = sanitize_key( (string) ( $payload['login_redirect_type'] ?? '' ) );
            if ( ! in_array( $type, [ 'default', 'custom', 'home', 'referrer' ], true ) ) {
                $errors['login_redirect_type'] = __( 'Choose a valid destination for users after login.', 'lmscrafter-user-menu-redirects' );
            } elseif ( 'custom' === $type ) {
                $url = $this->sanitize_http_url( (string) ( $payload['login_redirect'] ?? '' ) );
                if ( '' === $url ) {
                    $errors['login_redirect'] = __( 'Choose the page to open after login, or enter a complete URL.', 'lmscrafter-user-menu-redirects' );
                } else {
                    $payload['login_redirect'] = $url;
                }
            } else {
                $payload['login_redirect'] = '';
            }
            $payload['login_redirect_type'] = $type;
        }

        if ( in_array( 'logout_redirect', $goals, true ) ) {
            $type = sanitize_key( (string) ( $payload['logout_redirect_type'] ?? '' ) );
            if ( ! in_array( $type, [ 'default', 'custom', 'home', 'login' ], true ) ) {
                $errors['logout_redirect_type'] = __( 'Choose a valid destination for users after logout.', 'lmscrafter-user-menu-redirects' );
            } elseif ( 'custom' === $type ) {
                $url = $this->sanitize_http_url( (string) ( $payload['logout_redirect'] ?? '' ) );
                if ( '' === $url ) {
                    $errors['logout_redirect'] = __( 'Choose the page to open after logout, or enter a complete URL.', 'lmscrafter-user-menu-redirects' );
                } else {
                    $payload['logout_redirect'] = $url;
                }
            } else {
                $payload['logout_redirect'] = '';
            }
            $payload['logout_redirect_type'] = $type;
        }

        if ( in_array( 'hide_admin_bar', $goals, true ) ) {
            $role_definitions = wp_roles()->roles;
            $valid_roles      = [];
            foreach ( wp_roles()->get_names() as $role_key => $_role_name ) {
                if ( empty( $role_definitions[ $role_key ]['capabilities']['manage_options'] ) ) {
                    $valid_roles[] = $role_key;
                }
            }
            $roles       = array_map( 'sanitize_key', (array) ( $payload['hide_admin_bar_roles'] ?? [] ) );
            $roles       = array_values( array_intersect( $roles, $valid_roles ) );
            if ( empty( $roles ) ) {
                $errors['hide_admin_bar_roles'] = __( 'Choose at least one role that should not see the toolbar.', 'lmscrafter-user-menu-redirects' );
            }
            $payload['hide_admin_bar_enabled'] = 1;
            $payload['hide_admin_bar_roles']   = $roles;
        }

        return $errors;
    }

    /**
     * Accept complete HTTP(S) URLs and paths on this site.
     */
    private function sanitize_http_url( string $url ): string {
        $url    = LMSC_RSUM_Security::complete_site_path( trim( $url ) );
        $parsed = wp_parse_url( $url );
        if ( ! is_array( $parsed ) || empty( $parsed['host'] ) || ! in_array( strtolower( (string) ( $parsed['scheme'] ?? '' ) ), [ 'http', 'https' ], true ) ) {
            return '';
        }
        return esc_url_raw( $url, [ 'http', 'https' ] );
    }

    /**
     * Produce goal-aware checks for the confirmation screen.
     *
     * @return array<int,array<string,mixed>>
     */
    private function build_verification_checks( array $goals, array $saved, array $expected, ?array $menu_result ): array {
        $checks = [];

        if ( in_array( 'menu_links', $goals, true ) ) {
            $menu_label = (string) ( $menu_result['label'] ?? __( 'the selected menu', 'lmscrafter-user-menu-redirects' ) );
            if ( ! empty( $menu_result['created'] ) ) {
                $menu_detail = sprintf(
                    /* translators: %s: Name of the selected classic menu or Site Editor navigation. */
                    __( 'Added to %s.', 'lmscrafter-user-menu-redirects' ),
                    $menu_label
                );
            } else {
                $menu_detail = sprintf(
                    /* translators: %s: Name of the selected classic menu or Site Editor navigation. */
                    __( 'Already in %s, so nothing was added.', 'lmscrafter-user-menu-redirects' ),
                    $menu_label
                );
            }
            $checks[] = [
                'label'    => __( 'Log In / Log Out link', 'lmscrafter-user-menu-redirects' ),
                'detail'   => $menu_detail,
                'verified' => ! empty( $menu_result['verified'] ),
            ];
        }

        if ( in_array( 'login_redirect', $goals, true ) ) {
            $type     = (string) ( $saved['login_redirect_type'] ?? '' );
            $verified = $type === (string) ( $expected['login_redirect_type'] ?? '' )
                && (string) ( $saved['login_redirect'] ?? '' ) === (string) ( $expected['login_redirect'] ?? '' )
                && ( in_array( $type, [ 'default', 'home', 'referrer' ], true ) || ( 'custom' === $type && ! empty( $saved['login_redirect'] ) ) );
            $checks[] = [
                'label'    => __( 'After login', 'lmscrafter-user-menu-redirects' ),
                'detail'   => $this->describe_redirect( 'login', $saved ),
                'verified' => $verified,
            ];
        }

        if ( in_array( 'logout_redirect', $goals, true ) ) {
            $type     = (string) ( $saved['logout_redirect_type'] ?? '' );
            $verified = $type === (string) ( $expected['logout_redirect_type'] ?? '' )
                && (string) ( $saved['logout_redirect'] ?? '' ) === (string) ( $expected['logout_redirect'] ?? '' )
                && ( in_array( $type, [ 'default', 'home', 'login' ], true ) || ( 'custom' === $type && ! empty( $saved['logout_redirect'] ) ) );
            $checks[] = [
                'label'    => __( 'After logout', 'lmscrafter-user-menu-redirects' ),
                'detail'   => $this->describe_redirect( 'logout', $saved ),
                'verified' => $verified,
            ];
        }

        if ( in_array( 'hide_admin_bar', $goals, true ) ) {
            $saved_roles    = array_values( (array) ( $saved['hide_admin_bar_roles'] ?? [] ) );
            $expected_roles = array_values( (array) ( $expected['hide_admin_bar_roles'] ?? [] ) );
            sort( $saved_roles );
            sort( $expected_roles );
            $role_names = wp_roles()->get_names();
            $selected_role_names = [];
            foreach ( $saved_roles as $role_slug ) {
                if ( isset( $role_names[ $role_slug ] ) ) {
                    $selected_role_names[] = translate_user_role( $role_names[ $role_slug ] );
                }
            }
            $checks[] = [
                'label'    => __( 'WordPress toolbar', 'lmscrafter-user-menu-redirects' ),
                'detail'   => empty( $selected_role_names )
                    ? __( 'No eligible roles selected.', 'lmscrafter-user-menu-redirects' )
                    : sprintf(
                        /* translators: %s: comma-separated WordPress role names. */
                        __( 'Hidden for: %s.', 'lmscrafter-user-menu-redirects' ),
                        implode( ', ', $selected_role_names )
                    ),
                'verified' => ! empty( $saved['hide_admin_bar_enabled'] )
                    && ! empty( $saved_roles )
                    && $saved_roles === $expected_roles,
            ];
        }

        return $checks;
    }

    private function describe_redirect( string $direction, array $saved ): string {
        $type = (string) ( $saved[ $direction . '_redirect_type' ] ?? '' );
        if ( 'home' === $type ) {
            return __( 'Home page', 'lmscrafter-user-menu-redirects' );
        }
        if ( 'default' === $type ) {
            return __( 'WordPress default', 'lmscrafter-user-menu-redirects' );
        }
        if ( 'referrer' === $type ) {
            return __( 'The page the user came from', 'lmscrafter-user-menu-redirects' );
        }
        if ( 'login' === $type ) {
            return __( 'Login page', 'lmscrafter-user-menu-redirects' );
        }
        $url    = (string) ( $saved[ $direction . '_redirect' ] ?? '' );
        $parsed = wp_parse_url( $url );
        if ( ! is_array( $parsed ) || empty( $parsed['host'] ) ) {
            return __( 'Custom destination', 'lmscrafter-user-menu-redirects' );
        }

        $host      = (string) $parsed['host'];
        $port      = isset( $parsed['port'] ) ? ':' . (int) $parsed['port'] : '';
        $path      = (string) ( $parsed['path'] ?? '/' );
        $home      = wp_parse_url( home_url( '/' ) );
        $home_host = is_array( $home ) ? (string) ( $home['host'] ?? '' ) : '';
        $display   = $host . $port . ( '' === $path ? '/' : $path );

        if ( '' !== $home_host && 0 === strcasecmp( $host, $home_host ) ) {
            return sprintf(
                /* translators: %s: path on the current website. */
                __( 'This site: %s', 'lmscrafter-user-menu-redirects' ),
                '' === $path ? '/' : $path
            );
        }

        return sprintf(
            /* translators: %s: external host and path, without query parameters. */
            __( 'External site: %s', 'lmscrafter-user-menu-redirects' ),
            $display
        );
    }

    /** Load wizard assets early enough for the normal WordPress admin footer. */
    public function maybe_enqueue_assets( string $hook_suffix ): void {
        if ( 'admin_page_' . self::PAGE_SLUG !== $hook_suffix ) {
            return;
        }
        $this->enqueue_assets();
    }

    /** Load the shared admin stylesheet and the wizard script. */
    private function enqueue_assets(): void {
        wp_enqueue_style( 'lmsc-rsum-admin', LMSC_RSUM_PLUGIN_URL . 'admin/css/lmsc-rsum-admin.css', [], LMSC_RSUM_VERSION );
        wp_enqueue_script( 'lmsc-rsum-setup-wizard', LMSC_RSUM_PLUGIN_URL . 'admin/js/lmsc-rsum-setup-wizard.js', [ 'jquery' ], LMSC_RSUM_VERSION, true );
        wp_localize_script( 'lmsc-rsum-setup-wizard', 'lmscRsumWizard', [
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( self::NONCE_ACTION ),
            'i18n'    => [
                'saving'    => __( 'Saving…', 'lmscrafter-user-menu-redirects' ),
                'saveError' => __( 'That did not work. Reload the page and try again.', 'lmscrafter-user-menu-redirects' ),
                'nothing'   => __( 'Choose at least one thing to set up.', 'lmscrafter-user-menu-redirects' ),
            ],
        ] );
    }
}
