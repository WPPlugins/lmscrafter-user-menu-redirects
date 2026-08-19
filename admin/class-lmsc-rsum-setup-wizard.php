<?php
/**
 * Setup Wizard
 *
 * 4-step guided setup for first-time users.
 *
 * - Runs once automatically after activation (per user — completed flag stored in user_meta).
 * - Reachable any time via plugin row "Setup Wizard" link.
 * - Writes to the existing `lmsc_rsum_options` key via the existing sanitiser.
 * - Verifies every selected goal before showing the completion screen.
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
    const STATE_TRANSIENT = 'lmsc_rsum_wizard_state';

    /** Goals this wizard knows how to configure. */
    const ALLOWED_GOALS = [
        'menu_links',
        'login_redirect',
        'logout_redirect',
        'hide_admin_bar',
    ];

    /** @var LMSC_RSUM_Rule_Resolver|null */
    private $rule_resolver;

    /**
     * Use the same resolver instance as the Rules screen and redirect runtime.
     *
     * The dependency remains optional for backwards compatibility with
     * extensions and DB-free tests that instantiate the wizard directly.
     *
     * @since 5.5.0
     */
    public function __construct( $rule_resolver = null ) {
        $this->rule_resolver = $rule_resolver instanceof LMSC_RSUM_Rule_Resolver ? $rule_resolver : null;
    }

    /**
     * Register all wizard hooks.
     *
     * @since 4.1.0
     */
    public function init(): void {
        add_action( 'admin_menu',                            [ $this, 'register_page' ] );
        add_action( 'admin_init',                            [ $this, 'maybe_redirect_after_activation' ], 5 );
        add_action( 'admin_enqueue_scripts',                 [ $this, 'maybe_enqueue_assets' ] );
        add_action( 'wp_ajax_lmsc_rsum_wizard_save',         [ $this, 'ajax_save' ] );
        add_action( 'wp_ajax_lmsc_rsum_wizard_save_state',   [ $this, 'ajax_save_state' ] );
    }

    /**
     * Register the wizard page as a hidden submenu (no parent menu entry).
     */
    public function register_page(): void {
        add_submenu_page(
            '',
            __( 'Setup Wizard — Login Logout Menu & Redirect', 'lmscrafter-user-menu-redirects' ),
            '',
            'manage_options',
            self::PAGE_SLUG,
            [ $this, 'render' ]
        );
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
        if ( is_network_admin() ) {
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

        $options    = get_option( 'lmsc_rsum_options', [] );
        $state      = $this->get_state();
        $completion = self::get_completion_for_current_user();
        $goals      = $state['goals'] ?? ( $completion['goals'] ?? [] );
        $roles      = wp_roles()->get_names();
        $detected_integrations = $this->get_detected_integrations();

        // The simple first-run path handles the plugin's core promise in one pass.
        if ( empty( $goals ) && empty( $completion ) ) {
            $goals = [ 'menu_links', 'login_redirect', 'logout_redirect' ];
        }

        $navigation_targets       = $this->get_navigation_targets();
        $default_navigation_target = (string) ( $completion['menu_target'] ?? '' );
        if ( '' === $default_navigation_target || ! isset( $navigation_targets[ $default_navigation_target ] ) ) {
            // Do not silently choose the first registered location: it may be
            // private, mobile-only, or otherwise unsuitable for Login/Logout.
            $default_navigation_target = '';
        }

        ?>
    <div class="lmsc-wizard" role="main">
        <header class="lmsc-wizard-header">
            <span class="lmsc-wizard-logo">
                <img src="<?php echo esc_url( LMSC_RSUM_PLUGIN_URL . 'admin/images/icon-128.png' ); ?>"
                     srcset="<?php echo esc_url( LMSC_RSUM_PLUGIN_URL . 'admin/images/icon-64.png' ); ?> 1x, <?php echo esc_url( LMSC_RSUM_PLUGIN_URL . 'admin/images/icon-128.png' ); ?> 2x"
                     alt="" width="40" height="40" />
            </span>
            <h1><?php esc_html_e( 'Login Logout Menu & Redirect — Setup', 'lmscrafter-user-menu-redirects' ); ?></h1>
            <p class="lmsc-wizard-skip">
                <a href="<?php echo esc_url( admin_url( 'options-general.php?page=rsum-settings' ) ); ?>">
                    <?php esc_html_e( 'Skip setup &rarr;', 'lmscrafter-user-menu-redirects' ); ?>
                </a>
            </p>
        </header>

        <ol class="lmsc-wizard-progress" aria-label="<?php echo esc_attr__( 'Setup progress', 'lmscrafter-user-menu-redirects' ); ?>">
            <li data-step="1" class="active" aria-current="step"><?php esc_html_e( 'Goals', 'lmscrafter-user-menu-redirects' ); ?></li>
            <li data-step="2"><?php esc_html_e( 'Configure', 'lmscrafter-user-menu-redirects' ); ?></li>
            <li data-step="3"><?php esc_html_e( 'Verify', 'lmscrafter-user-menu-redirects' ); ?></li>
            <li data-step="4"><?php esc_html_e( 'Done', 'lmscrafter-user-menu-redirects' ); ?></li>
        </ol>

        <main class="lmsc-wizard-content">
            <?php require LMSC_RSUM_PLUGIN_DIR . 'admin/partials/wizard/step-1-goals.php'; ?>
            <?php require LMSC_RSUM_PLUGIN_DIR . 'admin/partials/wizard/step-2-configure.php'; ?>
            <?php require LMSC_RSUM_PLUGIN_DIR . 'admin/partials/wizard/step-3-test.php'; ?>
            <?php require LMSC_RSUM_PLUGIN_DIR . 'admin/partials/wizard/step-4-done.php'; ?>
        </main>
    </div>
        <?php
    }

    /**
     * AJAX: persist intermediate wizard state (step 1 goals) so refresh doesn't lose progress.
     */
    public function ajax_save_state(): void {
        check_ajax_referer( self::NONCE_ACTION, 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => __( 'Unauthorized', 'lmscrafter-user-menu-redirects' ) ], 403 );
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized and allowlisted immediately by sanitize_goals().
        $goals_raw = isset( $_POST['goals'] ) ? (array) wp_unslash( $_POST['goals'] ) : [];
        $goals     = $this->sanitize_goals( $goals_raw );

        if ( empty( $goals ) ) {
            wp_send_json_error(
                [ 'message' => __( 'Pick at least one setup goal before continuing.', 'lmscrafter-user-menu-redirects' ) ],
                422
            );
        }

        $this->set_state( [ 'goals' => $goals ] );
        wp_send_json_success();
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
            $menu_result = $this->create_smart_menu_item( $menu_target );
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

        // Clear transient state.
        delete_transient( $this->state_key() );

        wp_send_json_success( [
            'redirect' => admin_url( 'options-general.php?page=rsum-settings' ),
            'goals'    => $goals,
            'checks'   => $checks,
            'menu'     => $menu_result,
            'summary'  => $this->build_completion_summary( $goals ),
            'completion_intro' => sprintf(
                /* translators: %d: number of setup goals WordPress saved and read back. */
                _n(
                    'WordPress saved and read back %d setup goal.',
                    'WordPress saved and read back %d setup goals.',
                    count( $checks ),
                    'lmscrafter-user-menu-redirects'
                ),
                count( $checks )
            ),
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
     * Has the current user completed the wizard?
     */
    public static function is_completed_for_current_user(): bool {
        return (bool) get_user_meta( get_current_user_id(), self::COMPLETED_META, true );
    }

    /**
     * Return structured completion data. Older timestamp-only completions remain valid.
     */
    public static function get_completion_for_current_user(): array {
        $value = get_user_meta( get_current_user_id(), self::COMPLETED_META, true );
        return is_array( $value ) ? $value : [];
    }

    /**
     * Return only the goals completed by the current administrator.
     */
    public static function get_completed_goals_for_current_user(): array {
        $completion = self::get_completion_for_current_user();
        return isset( $completion['goals'] ) && is_array( $completion['goals'] )
            ? array_values( array_intersect( self::ALLOWED_GOALS, $completion['goals'] ) )
            : [];
    }

    private function state_key(): string {
        return self::STATE_TRANSIENT . '_' . get_current_user_id();
    }

    private function get_state(): array {
        $state = get_transient( $this->state_key() );
        return is_array( $state ) ? $state : [];
    }

    private function set_state( array $state ): void {
        set_transient( $this->state_key(), $state, DAY_IN_SECONDS );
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
            $errors['menu_target'] = __( 'Choose the menu or theme location where the smart Login / Logout item should be added.', 'lmscrafter-user-menu-redirects' );
        }

        if ( in_array( 'login_redirect', $goals, true ) ) {
            $type = sanitize_key( (string) ( $payload['login_redirect_type'] ?? '' ) );
            if ( ! in_array( $type, [ 'default', 'custom', 'home', 'referrer' ], true ) ) {
                $errors['login_redirect_type'] = __( 'Choose a valid destination for users after login.', 'lmscrafter-user-menu-redirects' );
            } elseif ( 'custom' === $type ) {
                $url = $this->sanitize_http_url( (string) ( $payload['login_redirect'] ?? '' ) );
                if ( '' === $url ) {
                    $errors['login_redirect'] = __( 'Enter a complete http:// or https:// page URL for the custom login destination.', 'lmscrafter-user-menu-redirects' );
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
            if ( ! in_array( $type, [ 'custom', 'home', 'login' ], true ) ) {
                $errors['logout_redirect_type'] = __( 'Choose a valid destination for users after logout.', 'lmscrafter-user-menu-redirects' );
            } elseif ( 'custom' === $type ) {
                $url = $this->sanitize_http_url( (string) ( $payload['logout_redirect'] ?? '' ) );
                if ( '' === $url ) {
                    $errors['logout_redirect'] = __( 'Enter a complete http:// or https:// page URL for the custom logout destination.', 'lmscrafter-user-menu-redirects' );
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
                $errors['hide_admin_bar_roles'] = __( 'Choose at least one non-administrator role whose admin bar should be hidden.', 'lmscrafter-user-menu-redirects' );
            }
            $payload['hide_admin_bar_enabled'] = 1;
            $payload['hide_admin_bar_roles']   = $roles;
        }

        return $errors;
    }

    /**
     * Accept only complete HTTP(S) URLs.
     */
    private function sanitize_http_url( string $url ): string {
        $url    = trim( $url );
        $parsed = wp_parse_url( $url );
        if ( ! is_array( $parsed ) || empty( $parsed['host'] ) || ! in_array( strtolower( (string) ( $parsed['scheme'] ?? '' ) ), [ 'http', 'https' ], true ) ) {
            return '';
        }
        return esc_url_raw( $url, [ 'http', 'https' ] );
    }

    /**
     * Build selectable classic menu and registered theme-location targets.
     * Extensions may add block-navigation targets with the documented filter.
     *
     * @return array<string,array<string,string>>
     */
    private function get_navigation_targets(): array {
        $targets              = [];
        $registered_locations = get_registered_nav_menus();
        $assigned_locations   = get_nav_menu_locations();

        foreach ( $registered_locations as $slug => $label ) {
            $menu_id   = (int) ( $assigned_locations[ $slug ] ?? 0 );
            $menu      = $menu_id > 0 ? wp_get_nav_menu_object( $menu_id ) : false;
            $menu_name = $menu ? $menu->name : __( 'a new menu will be created', 'lmscrafter-user-menu-redirects' );
            $targets[ 'location:' . $slug ] = [
                'group' => __( 'Theme locations', 'lmscrafter-user-menu-redirects' ),
                'label' => sprintf(
                    /* translators: 1: theme menu location name, 2: assigned menu name or creation note. */
                    __( '%1$s — %2$s', 'lmscrafter-user-menu-redirects' ),
                    $label,
                    $menu_name
                ),
            ];
        }

        foreach ( wp_get_nav_menus() as $menu ) {
            $targets[ 'menu:' . (int) $menu->term_id ] = [
                'group' => __( 'Existing menus', 'lmscrafter-user-menu-redirects' ),
                'label' => $menu->name,
            ];
        }

        /**
         * Add wizard navigation targets, such as Navigation block entities.
         * A non-classic target must also handle `lmsc_rsum_wizard_create_navigation_item`.
         *
         * @param array<string,array<string,string>> $targets Target metadata keyed by stable target id.
         */
        $targets = apply_filters( 'lmsc_rsum_wizard_navigation_targets', $targets );
        return is_array( $targets ) ? $targets : [];
    }

    /**
     * Add (or find) the smart Login / Logout item and verify it exists.
     *
     * @return array<string,mixed>|WP_Error
     */
    private function create_smart_menu_item( string $target ) {
        $menu_id       = 0;
        $location_slug = '';

        if ( preg_match( '/^menu:(\d+)$/', $target, $matches ) ) {
            $menu_id = (int) $matches[1];
            if ( ! wp_get_nav_menu_object( $menu_id ) ) {
                return new WP_Error( 'lmsc_rsum_menu_missing', __( 'The selected menu no longer exists. Choose another menu and try again.', 'lmscrafter-user-menu-redirects' ) );
            }
        } elseif ( preg_match( '/^location:([a-z0-9_-]+)$/', $target, $matches ) ) {
            $location_slug = sanitize_key( $matches[1] );
            $locations     = get_registered_nav_menus();
            if ( ! isset( $locations[ $location_slug ] ) ) {
                return new WP_Error( 'lmsc_rsum_location_missing', __( 'The selected theme menu location is no longer available. Choose another location and try again.', 'lmscrafter-user-menu-redirects' ) );
            }

            $assigned = get_nav_menu_locations();
            $menu_id  = (int) ( $assigned[ $location_slug ] ?? 0 );
            if ( $menu_id <= 0 || ! wp_get_nav_menu_object( $menu_id ) ) {
                $base_name = sprintf(
                    /* translators: %s: theme menu location label. */
                    __( '%s User Menu', 'lmscrafter-user-menu-redirects' ),
                    wp_strip_all_tags( $locations[ $location_slug ] )
                );
                $menu_name = $base_name;
                $suffix    = 2;
                while ( wp_get_nav_menu_object( $menu_name ) ) {
                    $menu_name = $base_name . ' ' . $suffix;
                    $suffix++;
                }
                $created_menu = wp_create_nav_menu( $menu_name );
                if ( is_wp_error( $created_menu ) ) {
                    return $created_menu;
                }
                $menu_id = (int) $created_menu;
                $assigned[ $location_slug ] = $menu_id;
                set_theme_mod( 'nav_menu_locations', $assigned );
            }
        } else {
            /**
             * Let a Navigation-block integration create and verify its own item.
             * Return an array with at least `verified`, `target`, and `label`, or WP_Error.
             *
             * @param mixed                $result    Null until a handler supplies a result.
             * @param string               $target    Stable selector target id.
             * @param array<string,string> $item_spec Smart item's title, URL marker, and type.
             */
            $item_spec = [
                'title' => __( 'Log In | Log Out', 'lmscrafter-user-menu-redirects' ),
                'url'   => '#rsumloginlogout#',
                'type'  => 'custom',
            ];
            $external = apply_filters( 'lmsc_rsum_wizard_create_navigation_item', null, $target, $item_spec );
            if ( is_wp_error( $external ) || is_array( $external ) ) {
                return $external;
            }
            return new WP_Error( 'lmsc_rsum_navigation_unsupported', __( 'This navigation target cannot be updated automatically yet. Choose a classic menu or theme location.', 'lmscrafter-user-menu-redirects' ) );
        }

        $menu  = wp_get_nav_menu_object( $menu_id );
        $items = wp_get_nav_menu_items( $menu_id, [ 'post_status' => 'publish' ] );
        $location_verified = '' === $location_slug
            || (int) ( get_nav_menu_locations()[ $location_slug ] ?? 0 ) === $menu_id;
        if ( ! $location_verified ) {
            return new WP_Error( 'lmsc_rsum_location_verify_failed', __( 'WordPress could not verify the menu assignment for that theme location. Choose another target and try again.', 'lmscrafter-user-menu-redirects' ) );
        }
        foreach ( (array) $items as $item ) {
            if ( '#rsumloginlogout#' === (string) $item->url ) {
                return [
                    'target'        => $target,
                    'menu_id'       => $menu_id,
                    'menu_item_id'  => (int) $item->ID,
                    'location'      => $location_slug,
                    'label'         => $menu ? $menu->name : __( 'Selected menu', 'lmscrafter-user-menu-redirects' ),
                    'created'       => false,
                    'verified'      => true,
                    'editor_url'    => add_query_arg( [ 'action' => 'edit', 'menu' => $menu_id ], admin_url( 'nav-menus.php' ) ),
                ];
            }
        }

        $item_id = wp_update_nav_menu_item(
            $menu_id,
            0,
            [
                'menu-item-title'  => __( 'Log In | Log Out', 'lmscrafter-user-menu-redirects' ),
                'menu-item-url'    => '#rsumloginlogout#',
                'menu-item-status' => 'publish',
                'menu-item-type'   => 'custom',
            ]
        );
        if ( is_wp_error( $item_id ) ) {
            return $item_id;
        }

        $verified = '#rsumloginlogout#' === (string) get_post_meta( (int) $item_id, '_menu_item_url', true )
            && $location_verified;
        if ( ! $verified ) {
            return new WP_Error( 'lmsc_rsum_menu_verify_failed', __( 'WordPress created the menu item but could not verify it. Open the Menu Editor and try again.', 'lmscrafter-user-menu-redirects' ) );
        }

        return [
            'target'        => $target,
            'menu_id'       => $menu_id,
            'menu_item_id'  => (int) $item_id,
            'location'      => $location_slug,
            'label'         => $menu ? $menu->name : __( 'Selected menu', 'lmscrafter-user-menu-redirects' ),
            'created'       => true,
            'verified'      => true,
            'editor_url'    => add_query_arg( [ 'action' => 'edit', 'menu' => $menu_id ], admin_url( 'nav-menus.php' ) ),
        ];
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
                    __( 'Already present in %s; no duplicate was added.', 'lmscrafter-user-menu-redirects' ),
                    $menu_label
                );
            }
            $checks[] = [
                'label'    => __( 'Smart Login / Logout menu item', 'lmscrafter-user-menu-redirects' ),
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
                'label'    => __( 'After-login destination', 'lmscrafter-user-menu-redirects' ),
                'detail'   => $this->describe_redirect( 'login', $saved ),
                'verified' => $verified,
            ];
        }

        if ( in_array( 'logout_redirect', $goals, true ) ) {
            $type     = (string) ( $saved['logout_redirect_type'] ?? '' );
            $verified = $type === (string) ( $expected['logout_redirect_type'] ?? '' )
                && (string) ( $saved['logout_redirect'] ?? '' ) === (string) ( $expected['logout_redirect'] ?? '' )
                && ( in_array( $type, [ 'home', 'login' ], true ) || ( 'custom' === $type && ! empty( $saved['logout_redirect'] ) ) );
            $checks[] = [
                'label'    => __( 'After-logout destination', 'lmscrafter-user-menu-redirects' ),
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
                'label'    => __( 'Admin bar visibility', 'lmscrafter-user-menu-redirects' ),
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

    /**
     * Summarize ready third-party capabilities for informational onboarding UI.
     *
     * Detection is evaluated live on each wizard request and is never stored
     * as configuration or completion state.
     *
     * @since 5.5.0
     *
     * @return array<string,mixed>
     */
    private function get_detected_integrations(): array {
        $empty = [
            'product_count'       => 0,
            'feature_count'       => 0,
            'rule_condition_count'=> 0,
            'bridge_count'        => 0,
            'products'            => [],
        ];

        if ( ! $this->rule_resolver || ! method_exists( $this->rule_resolver, 'get_integration_features' ) ) {
            return $empty;
        }

        try {
            $features = $this->rule_resolver->get_integration_features();
        } catch ( \Throwable $exception ) {
            return $empty;
        }

        return $this->summarize_integration_features( is_array( $features ) ? $features : [] );
    }

    /**
     * Group ready features by product while retaining capability counts.
     *
     * @since 5.5.0
     *
     * @param array<int,array<string,mixed>> $features Resolver feature records.
     * @return array<string,mixed>
     */
    private function summarize_integration_features( array $features ): array {
        $products             = [];
        $rule_condition_count = 0;
        $bridge_count         = 0;

        foreach ( $features as $feature ) {
            if ( ! is_array( $feature ) || empty( $feature['ready'] ) ) {
                continue;
            }

            $product_key   = sanitize_key( (string) ( $feature['product_key'] ?? '' ) );
            $product_label = trim( (string) ( $feature['product_label'] ?? '' ) );
            if ( '' === $product_key || '' === $product_label ) {
                continue;
            }

            if ( ! isset( $products[ $product_key ] ) ) {
                $products[ $product_key ] = [
                    'key'                  => $product_key,
                    'label'                => $product_label,
                    'feature_count'        => 0,
                    'rule_condition_count' => 0,
                    'bridge_count'         => 0,
                ];
            }

            $products[ $product_key ]['feature_count']++;
            if ( 'login_bridge' === (string) ( $feature['kind'] ?? '' ) ) {
                $products[ $product_key ]['bridge_count']++;
                $bridge_count++;
            } else {
                $products[ $product_key ]['rule_condition_count']++;
                $rule_condition_count++;
            }
        }

        return [
            'product_count'        => count( $products ),
            'feature_count'        => $rule_condition_count + $bridge_count,
            'rule_condition_count' => $rule_condition_count,
            'bridge_count'         => $bridge_count,
            'products'             => array_values( $products ),
        ];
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

    private function build_completion_summary( array $goals ): string {
        $has_menu      = in_array( 'menu_links', $goals, true );
        $has_login     = in_array( 'login_redirect', $goals, true );
        $has_logout    = in_array( 'logout_redirect', $goals, true );
        $has_redirects = $has_login || $has_logout;
        $has_access    = in_array( 'hide_admin_bar', $goals, true );

        if ( $has_menu && ! $has_redirects && ! $has_access ) {
            return __( 'Your smart Login / Logout menu item is ready and verified.', 'lmscrafter-user-menu-redirects' );
        }
        if ( $has_redirects && ! $has_menu && ! $has_access ) {
            if ( $has_login && ! $has_logout ) {
                return __( 'Your after-login destination is saved and verified.', 'lmscrafter-user-menu-redirects' );
            }
            if ( $has_logout && ! $has_login ) {
                return __( 'Your after-logout destination is saved and verified.', 'lmscrafter-user-menu-redirects' );
            }
            return __( 'Your login and logout destinations are saved and verified.', 'lmscrafter-user-menu-redirects' );
        }
        if ( $has_access && ! $has_menu && ! $has_redirects ) {
            return __( 'Your admin bar visibility setup is saved and verified.', 'lmscrafter-user-menu-redirects' );
        }
        if ( $has_menu && $has_redirects && ! $has_access ) {
            return __( 'Your smart menu item and redirect destinations are saved and verified.', 'lmscrafter-user-menu-redirects' );
        }
        if ( $has_menu && $has_access && ! $has_redirects ) {
            return __( 'Your smart menu item and admin bar visibility are saved and verified.', 'lmscrafter-user-menu-redirects' );
        }
        if ( $has_redirects && $has_access && ! $has_menu ) {
            return __( 'Your redirect destinations and admin bar visibility are saved and verified.', 'lmscrafter-user-menu-redirects' );
        }
        return __( 'Your smart menu item, redirect destinations, and admin bar visibility are saved and verified.', 'lmscrafter-user-menu-redirects' );
    }

    /** Load wizard assets early enough for the normal WordPress admin footer. */
    public function maybe_enqueue_assets( string $hook_suffix ): void {
        if ( 'admin_page_' . self::PAGE_SLUG !== $hook_suffix ) {
            return;
        }
        $this->enqueue_assets();
    }

    /** Register wizard assets only on its hidden admin page. */
    private function enqueue_assets(): void {
        wp_register_style(
            'lmsc-rsum-setup-wizard',
            LMSC_RSUM_PLUGIN_URL . 'admin/css/lmsc-rsum-setup-wizard.css',
            [],
            LMSC_RSUM_VERSION
        );

        wp_register_script(
            'lmsc-rsum-setup-wizard',
            LMSC_RSUM_PLUGIN_URL . 'admin/js/lmsc-rsum-setup-wizard.js',
            [ 'jquery' ],
            LMSC_RSUM_VERSION,
            true
        );

        wp_localize_script( 'lmsc-rsum-setup-wizard', 'lmscRsumWizard', [
            'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
            'nonce'      => wp_create_nonce( self::NONCE_ACTION ),
            'settingsUrl'=> admin_url( 'options-general.php?page=rsum-settings' ),
            'menusUrl'   => admin_url( 'nav-menus.php' ),
            'homeUrl'    => home_url( '/' ),
            'wizardUrl'  => self::get_url(),
            'i18n'       => [
                'saving'       => __( 'Saving…', 'lmscrafter-user-menu-redirects' ),
                'saveError'    => __( 'Save failed. Please try again.', 'lmscrafter-user-menu-redirects' ),
                'noSelection'  => __( 'Pick at least one goal to continue (or skip).', 'lmscrafter-user-menu-redirects' ),
                'chooseMenu'   => __( 'Choose a menu or theme location before saving.', 'lmscrafter-user-menu-redirects' ),
                'customUrl'    => __( 'Enter a complete custom destination URL.', 'lmscrafter-user-menu-redirects' ),
                'chooseRole'   => __( 'Choose at least one non-administrator role.', 'lmscrafter-user-menu-redirects' ),
                'doneDefault'  => __( 'Your selected setup is saved and verified.', 'lmscrafter-user-menu-redirects' ),
            ],
        ] );

        // Enqueue so wp_print_styles / wp_print_footer_scripts emits them.
        wp_enqueue_style( 'lmsc-rsum-setup-wizard' );
        wp_enqueue_style( 'dashicons' );
        wp_enqueue_script( 'lmsc-rsum-setup-wizard' );
    }
}
