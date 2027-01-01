<?php
/**
 * Settings Class
 *
 * The LoginRoute admin page: header, navigation, and one file per screen.
 *
 * @package LMSCRSUMRedirection
 * @since   3.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

require_once dirname( __DIR__ ) . '/includes/class-lmsc-rsum-navigation-destinations.php';
require_once __DIR__ . '/class-lmsc-rsum-settings-sanitiser.php';
require_once __DIR__ . '/class-lmsc-rsum-fields.php';
require_once __DIR__ . '/class-lmsc-rsum-menu-links.php';
require_once __DIR__ . '/class-lmsc-rsum-integrations.php';
require_once __DIR__ . '/class-lmsc-rsum-help.php';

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
        $this->tabs             = [
            'home'         => __( 'Home', 'lmscrafter-user-menu-redirects' ),
            'rules'        => __( 'Redirects', 'lmscrafter-user-menu-redirects' ),
            'login-form'   => __( 'Login form', 'lmscrafter-user-menu-redirects' ),
            'menu'         => __( 'Menu', 'lmscrafter-user-menu-redirects' ),
            'integrations' => __( 'Integrations', 'lmscrafter-user-menu-redirects' ),
            'settings'     => __( 'Settings', 'lmscrafter-user-menu-redirects' ),
            'tools'        => __( 'Tools', 'lmscrafter-user-menu-redirects' ),
            'docs'         => __( 'Help', 'lmscrafter-user-menu-redirects' ),
        ];
    }

    /**
     * Add admin menu.
     *
     * @since 3.0.0
     * @return void
     */
    public function add_admin_menu(): void {
        add_menu_page(
            __( 'LoginRoute', 'lmscrafter-user-menu-redirects' ),
            __( 'LoginRoute', 'lmscrafter-user-menu-redirects' ),
            'manage_options',
            'rsum-settings',
            [ $this, 'render_settings_page' ],
            'dashicons-id-alt',
            26
        );

        // The last moment before WordPress prints admin notices, when every plugin has added its own.
        add_action( 'in_admin_header', [ $this, 'remove_other_notices' ], PHP_INT_MAX );
    }

    /**
     * Keep notices of other plugins off the LoginRoute screens.
     *
     * They still appear on the Dashboard, the Plugins screen, and everywhere
     * else. The setup wizard is one short form, so it shows no notices at all.
     *
     * @since 6.0.1
     */
    public function remove_other_notices(): void {
        global $plugin_page, $wp_filter;
        $is_wizard = LMSC_RSUM_Setup_Wizard::PAGE_SLUG === $plugin_page;
        if ( 'rsum-settings' !== $plugin_page && ! $is_wizard ) {
            return;
        }

        foreach ( [ 'admin_notices', 'all_admin_notices' ] as $hook ) {
            foreach ( isset( $wp_filter[ $hook ] ) ? $wp_filter[ $hook ]->callbacks : [] as $priority => $callbacks ) {
                foreach ( $callbacks as $callback ) {
                    $object = is_array( $callback['function'] ) ? $callback['function'][0] : null;
                    $is_own = is_object( $object ) && 0 === strpos( get_class( $object ), 'LMSC_RSUM_' );
                    if ( $is_wizard || ! $is_own ) {
                        remove_action( $hook, $callback['function'], $priority );
                    }
                }
            }
        }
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
                'sanitize_callback' => [ $this, 'sanitize_submitted_options' ],
            ]
        );
    }

    /**
     * Sanitize options submitted through the Settings form.
     *
     * WordPress runs this callback for every update_option() call in wp-admin.
     * The importer, wizard, and restore sanitize their own data and verify it
     * by reading the exact value back, so a second pass that adds keys would
     * make those writes look failed.
     *
     * @since 5.6.0
     * @param mixed $input Value being saved.
     * @return array<string, mixed>
     */
    public function sanitize_submitted_options( $input ): array {
        $input = is_array( $input ) ? $input : [];
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- options.php verified the nonce before saving.
        $form = isset( $_POST['option_page'] ) ? sanitize_key( wp_unslash( $_POST['option_page'] ) ) : '';
        return 'lmsc_rsum_options_group' === $form ? $this->sanitize_options( $input ) : $input;
    }

    /**
     * Sanitize options before saving.
     *
     * @since 3.0.0
     * @param array<string, mixed> $input Raw input data.
     * @return array<string, mixed>
     */
    public function sanitize_options( array $input ): array {
        return LMSC_RSUM_Settings_Sanitiser::sanitize( $input );
    }

    /**
     * Address of one LoginRoute screen.
     *
     * @since 6.0.0
     * @param string               $tab  Screen key.
     * @param array<string,string> $args Extra address parameters.
     */
    public static function url( string $tab = 'home', array $args = [] ): string {
        return add_query_arg( [ 'page' => 'rsum-settings', 'tab' => $tab ] + $args, admin_url( 'admin.php' ) );
    }

    /**
     * Resolve the requested tab, including addresses used by earlier versions.
     *
     * @since 5.6.0
     */
    public static function get_current_tab(): string {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only screen routing.
        $tab     = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( (string) $_GET['tab'] ) ) : 'home';
        $section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( (string) $_GET['section'] ) ) : '';
        // phpcs:enable WordPress.Security.NonceVerification.Recommended
        $legacy  = [
            'general'      => 'settings',
            'appearance'   => 'menu',
            'analytics'    => 'tools',
            'redirect-log' => 'tools',
            'help'         => 'docs',
        ];
        if ( 'settings' === $tab && in_array( $section, [ 'links', 'menu' ], true ) ) {
            return 'menu';
        }
        $tab = $legacy[ $tab ] ?? $tab;
        return in_array( $tab, [ 'home', 'rules', 'login-form', 'menu', 'integrations', 'settings', 'tools', 'docs' ], true ) ? $tab : 'home';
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

        $current_tab   = self::get_current_tab();
        $this->options = LMSC_RSUM_Activator::with_defaults( get_option( 'lmsc_rsum_options', [] ) );
        ?>
        <div class="wrap lra">
            <header class="lra-header">
                <div class="lra-header-inner">
                    <div class="lra-brand">
                        <img src="<?php echo esc_url( LMSC_RSUM_PLUGIN_URL . 'admin/images/icon.svg' ); ?>" alt="" width="36" height="36" />
                        <h1><?php esc_html_e( 'LoginRoute', 'lmscrafter-user-menu-redirects' ); ?></h1>
                        <span class="lra-version"><?php echo esc_html( LMSC_RSUM_VERSION ); ?></span>
                        <div class="lra-actions">
                            <a class="lra-button" href="<?php echo esc_url( LMSC_RSUM_Setup_Wizard::get_url() ); ?>"><?php esc_html_e( 'Setup wizard', 'lmscrafter-user-menu-redirects' ); ?></a>
                            <a class="lra-button is-primary" href="<?php echo esc_url( self::url( 'rules', [ 'action' => 'add' ] ) ); ?>"><?php esc_html_e( 'Add redirect', 'lmscrafter-user-menu-redirects' ); ?></a>
                        </div>
                    </div>
                    <nav class="lra-tabs" aria-label="<?php esc_attr_e( 'LoginRoute', 'lmscrafter-user-menu-redirects' ); ?>">
                        <?php foreach ( $this->tabs as $tab => $label ) : ?>
                            <a href="<?php echo esc_url( self::url( $tab ) ); ?>"<?php echo $current_tab === $tab ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
                        <?php endforeach; ?>
                    </nav>
                </div>
            </header>
            <main class="lra-main">
                <hr class="wp-header-end">
                <?php
                // WordPress prints this by itself only under its own Settings menu.
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only message after a finished save.
                if ( isset( $_GET['settings-updated'] ) ) {
                    echo '<div class="notice notice-success is-dismissible inline"><p>' . esc_html__( 'Settings saved.', 'lmscrafter-user-menu-redirects' ) . '</p></div>';
                }
                LMSC_RSUM_Fields::page_list();
                $this->render_screen( $current_tab );
                ?>
            </main>
        </div>
        <?php
    }

    /** Show one screen. The screens read $this->options and $this->rules_controller. */
    private function render_screen( string $tab ): void {
        if ( 'rules' === $tab && $this->rules_controller ) {
            $this->rules_controller->render();
            return;
        }
        $files = [
            'home'         => 'home',
            'login-form'   => 'login-form',
            'menu'         => 'menu',
            'integrations' => 'integrations',
            'settings'     => 'settings',
            'tools'        => 'tools',
            'docs'         => 'help',
        ];
        require LMSC_RSUM_PLUGIN_DIR . 'admin/partials/screens/' . ( $files[ $tab ] ?? 'home' ) . '.php';
    }

    /** Open the settings form of one screen. */
    public static function open_form( string $screen, string $class = 'lra-stack' ): void {
        echo '<form method="post" action="options.php" class="' . esc_attr( $class ) . '" data-settings>';
        settings_fields( 'lmsc_rsum_options_group' );
        printf( '<input type="hidden" name="lmsc_rsum_options[%s]" value="%s" />', esc_attr( LMSC_RSUM_Settings_Sanitiser::V5_FORM_MARKER ), esc_attr( $screen ) );
    }
}
