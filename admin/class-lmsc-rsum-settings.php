<?php
/**
 * Settings Class
 *
 * Handles the plugin settings page with modern vertical tabbed interface.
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
 * Class LMSC_RSUM_Settings
 *
 * Registers and renders the settings page.
 *
 * @since 3.0.0
 */
class LMSC_RSUM_Settings {

    /**
     * Plugin options.
     *
     * @since  3.0.0
     * @access private
     * @var    array<string, mixed>
     */
    private array $options;

    /**
     * Settings tabs.
     *
     * @since  3.0.0
     * @access private
     * @var    array<string, string>
     */
    private array $tabs;

    /**
     * Unified-rules controller (Phase 4).
     *
     * @since 4.2.0
     * @var   LMSC_RSUM_Rules_Controller|null
     */
    private ?LMSC_RSUM_Rules_Controller $rules_controller = null;

    /**
     * Constructor.
     *
     * @since 3.0.0
     * @param array<string, mixed>            $options          Plugin options.
     * @param LMSC_RSUM_Rules_Controller|null $rules_controller Unified-rules controller (Phase 4).
     */
    public function __construct( array $options, ?LMSC_RSUM_Rules_Controller $rules_controller = null ) {
        $this->options          = $options;
        $this->rules_controller = $rules_controller;
        // v5 visible nav (Phase 7) — four polished tabs. Legacy keys remain routable
        // via the switch in render_settings_page() for direct URL backward-compat.
        $this->tabs = [
            'rules' => [
                'icon'  => 'dashicons-list-view',
                'label' => __( 'Rules', 'lmscrafter-user-menu-redirects' ),
            ],
            'settings' => [
                'icon'  => 'dashicons-admin-settings',
                'label' => __( 'Settings', 'lmscrafter-user-menu-redirects' ),
            ],
            'integrations' => [
                'icon'  => 'dashicons-admin-plugins',
                'label' => __( 'Integrations', 'lmscrafter-user-menu-redirects' ),
            ],
            'tools' => [
                'icon'  => 'dashicons-admin-tools',
                'label' => __( 'Tools', 'lmscrafter-user-menu-redirects' ),
            ],
            'docs' => [
                'icon'  => 'dashicons-book-alt',
                'label' => __( 'Documentation', 'lmscrafter-user-menu-redirects' ),
            ],
        ];
    }

    /**
     * Add admin menu.
     *
     * @since 3.0.0
     * @return void
     */
    public function add_admin_menu(): void {
        $page_hook = add_menu_page(
            __( 'Login Logout Menu & Redirect', 'lmscrafter-user-menu-redirects' ),
            __( 'Login & Redirects', 'lmscrafter-user-menu-redirects' ),
            'manage_options',
            'rsum-settings',
            [ $this, 'render_settings_page' ],
            'dashicons-id-alt',
            26
        );

        // Run after other load-screen callbacks have registered their notices,
        // but before WordPress renders admin_notices in admin-header.php.
        if ( is_string( $page_hook ) && '' !== $page_hook ) {
            add_action( 'load-' . $page_hook, [ $this, 'suppress_foreign_promotional_notices' ], PHP_INT_MAX );
        }
    }

    /**
     * Keep known third-party review and marketing prompts off this plugin's page.
     *
     * This deliberately removes exact promotional callbacks instead of hiding
     * every admin notice. WordPress recovery/security messages, Settings API
     * feedback, migration notices, and this plugin's inline errors remain
     * available to administrators.
     *
     * @since 5.5.0
     * @return void
     */
    public function suppress_foreign_promotional_notices(): void {
        global $wp_filter;

        /**
         * Filter promotional admin-notice callbacks hidden on this plugin page.
         *
         * Each entry must contain the callback class, method, and exact hook
         * priority. This contract lets a site suppress another proven marketing
         * prompt without weakening functional or security notices globally.
         *
         * @since 5.5.0
         * @param array<int,array{class:string,method:string,priority:int}> $callbacks Callback descriptors.
         */
        $promotional_callbacks = apply_filters(
            'lmsc_rsum_suppressed_promotional_notices',
            [
                [
                    'class'    => 'MeowKit_MWAI_Ratings',
                    'method'   => 'admin_notices_rating',
                    'priority' => 10,
                ],
                [
                    'class'    => 'MeowKit_MWAI_News',
                    'method'   => 'admin_notices_news',
                    'priority' => 10,
                ],
                [
                    'class'    => 'LLMS_Admin_Review',
                    'method'   => 'maybe_show_notice',
                    'priority' => 10,
                ],
                [
                    'class'    => 'LearnDash\\Hub\\Controller\\RemoteBanners',
                    'method'   => 'maybe_show_banners',
                    'priority' => 9999,
                ],
            ]
        );

        if ( ! is_array( $promotional_callbacks ) ) {
            return;
        }

        foreach ( [ 'admin_notices', 'all_admin_notices' ] as $hook_name ) {
            if (
                empty( $wp_filter[ $hook_name ] )
                || ! is_object( $wp_filter[ $hook_name ] )
                || ! isset( $wp_filter[ $hook_name ]->callbacks )
                || ! is_array( $wp_filter[ $hook_name ]->callbacks )
            ) {
                continue;
            }

            // Work from a snapshot because remove_action() mutates WP_Hook.
            $registered_callbacks = $wp_filter[ $hook_name ]->callbacks;
            foreach ( $registered_callbacks as $priority => $callbacks ) {
                if ( ! is_array( $callbacks ) ) {
                    continue;
                }

                foreach ( $callbacks as $registered ) {
                    if ( ! is_array( $registered ) || ! array_key_exists( 'function', $registered ) ) {
                        continue;
                    }

                    if ( $this->is_suppressed_promotional_callback( $registered['function'], (int) $priority, $promotional_callbacks ) ) {
                        remove_action( $hook_name, $registered['function'], (int) $priority );
                    }
                }
            }
        }
    }

    /**
     * Determine whether a registered callback matches an exact promo descriptor.
     *
     * @param mixed                                                          $callback    Registered callback.
     * @param int                                                            $priority    Registered priority.
     * @param array<int,array{class:string,method:string,priority:int}|mixed> $descriptors Suppression descriptors.
     * @return bool
     */
    private function is_suppressed_promotional_callback( $callback, int $priority, array $descriptors ): bool {
        $callback_class  = '';
        $callback_method = '';

        if ( is_array( $callback ) && 2 === count( $callback ) ) {
            $callback_class  = is_object( $callback[0] ) ? get_class( $callback[0] ) : (string) $callback[0];
            $callback_method = (string) $callback[1];
        } elseif ( is_string( $callback ) && false !== strpos( $callback, '::' ) ) {
            [ $callback_class, $callback_method ] = explode( '::', $callback, 2 );
        } else {
            return false;
        }

        $callback_class = ltrim( $callback_class, '\\' );

        foreach ( $descriptors as $descriptor ) {
            if (
                ! is_array( $descriptor )
                || empty( $descriptor['class'] )
                || empty( $descriptor['method'] )
                || ! isset( $descriptor['priority'] )
            ) {
                continue;
            }

            $expected_class = ltrim( (string) $descriptor['class'], '\\' );
            $class_matches  = $callback_class === $expected_class
                || ( class_exists( $expected_class, false ) && is_a( $callback_class, $expected_class, true ) );

            if (
                $class_matches
                && $callback_method === (string) $descriptor['method']
                && $priority === (int) $descriptor['priority']
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Register settings.
     *
     * @since 3.0.0
     * @return void
     */
    public function register_settings(): void {
        register_setting(
            'lmsc_rsum_options_group',
            'lmsc_rsum_options',
            [
                'type'              => 'array',
                'sanitize_callback' => [ $this, 'sanitize_options' ],
            ]
        );
    }

    /**
     * Sanitize options before saving.
     *
     * @since 3.0.0
     * @param array<string, mixed> $input Raw input data.
     * @return array<string, mixed>
     */
    public function sanitize_options( array $input ): array {
        // Sanitisation logic lives in class-lmsc-rsum-settings-sanitiser.php (Phase 2 refactor).
        // This forwarding shim preserves the WP Settings API callback signature and the
        // direct AJAX-save call site in class-lmsc-rsum-admin.php.
        if ( ! class_exists( 'LMSC_RSUM_Settings_Sanitiser' ) ) {
            require_once LMSC_RSUM_PLUGIN_DIR . 'admin/class-lmsc-rsum-settings-sanitiser.php';
        }
        return LMSC_RSUM_Settings_Sanitiser::sanitize( $input );
    }

    /**
     * Render the settings page.
     *
     * @since 3.0.0
     * @return void
     */
    public function render_settings_page(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        // Handle "clear analytics data" action (legacy URL still supported).
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( isset( $_GET['action'] ) && 'clear_analytics' === $_GET['action'] ) {
            check_admin_referer( 'lmsc_rsum_clear_analytics' );
            if ( ! class_exists( 'LMSC_RSUM_Analytics' ) ) {
                require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-analytics.php';
            }
            LMSC_RSUM_Analytics::clear_tracking_data();
            wp_safe_redirect( add_query_arg( [ 'page' => 'rsum-settings', 'tab' => 'analytics', 'cleared' => '1' ], admin_url( 'admin.php' ) ) );
            exit;
        }

        // Current tab — defaults to the new Rules surface.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $current_tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'rules';
        $this->options = get_option( 'lmsc_rsum_options', [] );

        // Phase 8: every legacy tab URL maps onto one of the 4 v5 tabs.
        // Old partials are no longer rendered.
        $legacy_redirect_map = [
            'general'         => 'settings',
            'appearance'      => 'settings',
            'redirect-engine' => 'rules',
            'analytics'       => 'tools',
            'redirect-log'    => 'tools',
            'help'            => 'tools',
            'getting-started' => 'rules',
        ];
        if ( isset( $legacy_redirect_map[ $current_tab ] ) ) {
            $current_tab = $legacy_redirect_map[ $current_tab ];
        }
        if ( ! array_key_exists( $current_tab, $this->tabs ) ) {
            $current_tab = 'rules';
        }
        $visible_tab        = $current_tab;
        $needs_options_form = ( $current_tab === 'settings' );

        ?>
        <div class="wrap lmsc-v5">
            <div class="lmsc-v5-wrap">

                <!-- Header -->
                <header class="lmsc-v5-header">
                    <div class="lmsc-v5-header-logo">
                        <img src="<?php echo esc_url( LMSC_RSUM_PLUGIN_URL . 'admin/images/icon-128.png' ); ?>"
                             srcset="<?php echo esc_url( LMSC_RSUM_PLUGIN_URL . 'admin/images/icon-64.png' ); ?> 1x, <?php echo esc_url( LMSC_RSUM_PLUGIN_URL . 'admin/images/icon-128.png' ); ?> 2x"
                             alt="" width="56" height="56" />
                    </div>
                    <div class="lmsc-v5-header-title">
                        <h1>
                            <span class="lmsc-v5-header-title-text"><?php esc_html_e( 'Login Logout Menu & Redirect', 'lmscrafter-user-menu-redirects' ); ?></span>
                            <span class="lmsc-v5-header-badges">
                                <span class="lmsc-v5-version-pill">v<?php echo esc_html( LMSC_RSUM_VERSION ); ?></span>
                            </span>
                        </h1>
                        <p>
                            <?php esc_html_e( 'Smart login/logout links and the right destination for every user.', 'lmscrafter-user-menu-redirects' ); ?>
                        </p>
                    </div>
                    <div class="lmsc-v5-header-actions">
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=lmsc-rsum-setup' ) ); ?>" class="button button-primary">
                            <span class="dashicons dashicons-controls-play"></span>
                            <?php esc_html_e( 'Run setup wizard', 'lmscrafter-user-menu-redirects' ); ?>
                        </a>
                    </div>
                </header>

                <!-- Tab nav -->
                <nav class="lmsc-v5-tabs" aria-label="<?php esc_attr_e( 'Login & Redirects sections', 'lmscrafter-user-menu-redirects' ); ?>">
                    <?php foreach ( $this->tabs as $tab_id => $tab ) : ?>
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=rsum-settings&tab=' . $tab_id ) ); ?>"
                           class="<?php echo $visible_tab === $tab_id ? 'active' : ''; ?>"
                           <?php echo $visible_tab === $tab_id ? 'aria-current="page"' : ''; ?>>
                            <span class="dashicons <?php echo esc_attr( $tab['icon'] ); ?>"></span>
                            <?php echo esc_html( $tab['label'] ); ?>
                        </a>
                    <?php endforeach; ?>
                </nav>

                <!-- Content -->
                <main>
                    <?php if ( $needs_options_form ) : ?>
                        <form method="post" action="options.php">
                            <?php settings_fields( 'lmsc_rsum_options_group' ); ?>
                            <input type="hidden" name="lmsc_rsum_options[_lmsc_rsum_v5_form]" value="1" />
                    <?php endif; ?>

                    <?php
                    switch ( $current_tab ) {
                        case 'settings':     $this->render_settings_v5_tab(); break;
                        case 'integrations': $this->render_integrations_tab(); break;
                        case 'tools':        $this->render_tools_tab(); break;
                        case 'docs':         $this->render_docs_tab(); break;
                        case 'rules':
                        default:             $this->render_rules_tab();
                    }
                    ?>

                    <?php if ( $needs_options_form ) : ?>
                        </form>
                    <?php endif; ?>
                </main>
            </div>
        </div>
        <?php
    }

    /**
     * v5 Settings tab — Phase 7.
     * @since 4.2.0
     */
    private function render_settings_v5_tab(): void {
        require LMSC_RSUM_PLUGIN_DIR . 'admin/partials/v5/tab-settings.php';
    }

    /**
     * v5 Integrations tab — Phase 7.
     * @since 4.2.0
     */
    private function render_integrations_tab(): void {
        require LMSC_RSUM_PLUGIN_DIR . 'admin/partials/v5/tab-integrations.php';
    }

    /**
     * Rules tab — delegates to the unified-rules controller (Phase 4).
     *
     * @since 4.2.0
     */
    private function render_rules_tab(): void {
        if ( $this->rules_controller instanceof LMSC_RSUM_Rules_Controller ) {
            $this->rules_controller->render();
            return;
        }
        echo '<div class="notice notice-error inline"><p>' . esc_html__( 'Rules controller is not initialised.', 'lmscrafter-user-menu-redirects' ) . '</p></div>';
    }

    /**
     * v5 Tools tab — Phase 7.
     *
     * @since 4.2.0
     */
    private function render_tools_tab(): void {
        require LMSC_RSUM_PLUGIN_DIR . 'admin/partials/v5/tab-tools.php';
    }

    /**
     * v5 Docs tab — Phase 10 (5th tab).
     *
     * @since 5.0.0
     */
    private function render_docs_tab(): void {
        require LMSC_RSUM_PLUGIN_DIR . 'admin/partials/v5/tab-docs.php';
    }
}
