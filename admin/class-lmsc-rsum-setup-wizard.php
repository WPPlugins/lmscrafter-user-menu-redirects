<?php
/**
 * Setup Wizard
 *
 * 4-step guided setup for first-time users.
 *
 * - Runs once automatically after activation (per user — completed flag stored in user_meta).
 * - Reachable any time via plugin row "Setup Wizard" link.
 * - Writes to the existing `lmsc_rsum_options` key via the existing sanitiser.
 * - Reuses the existing test-redirect AJAX endpoint for the test step.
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

    /**
     * Register all wizard hooks.
     *
     * @since 4.1.0
     */
    public function init(): void {
        add_action( 'admin_menu',                            [ $this, 'register_page' ] );
        add_action( 'admin_init',                            [ $this, 'maybe_redirect_after_activation' ], 5 );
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

        $options = get_option( 'lmsc_rsum_options', [] );
        $state   = $this->get_state();
        $goals   = $state['goals'] ?? [];
        $roles   = wp_roles()->get_names();

        // Strip admin chrome for a clean takeover look.
        $this->enqueue_assets();

        ?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php esc_html_e( 'Setup Wizard — Login Logout Menu & Redirect', 'lmscrafter-user-menu-redirects' ); ?></title>
    <?php wp_print_styles( [ 'lmsc-rsum-setup-wizard', 'dashicons' ] ); ?>
</head>
<body class="lmsc-wizard-body">
    <div class="lmsc-wizard">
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

        <ol class="lmsc-wizard-progress">
            <li data-step="1" class="active"><?php esc_html_e( 'Goals', 'lmscrafter-user-menu-redirects' ); ?></li>
            <li data-step="2"><?php esc_html_e( 'Configure', 'lmscrafter-user-menu-redirects' ); ?></li>
            <li data-step="3"><?php esc_html_e( 'Test', 'lmscrafter-user-menu-redirects' ); ?></li>
            <li data-step="4"><?php esc_html_e( 'Done', 'lmscrafter-user-menu-redirects' ); ?></li>
        </ol>

        <main class="lmsc-wizard-content">
            <?php require LMSC_RSUM_PLUGIN_DIR . 'admin/partials/wizard/step-1-goals.php'; ?>
            <?php require LMSC_RSUM_PLUGIN_DIR . 'admin/partials/wizard/step-2-configure.php'; ?>
            <?php require LMSC_RSUM_PLUGIN_DIR . 'admin/partials/wizard/step-3-test.php'; ?>
            <?php require LMSC_RSUM_PLUGIN_DIR . 'admin/partials/wizard/step-4-done.php'; ?>
        </main>
    </div>
    <?php wp_print_footer_scripts(); ?>
</body>
</html>
        <?php
        exit;
    }

    /**
     * AJAX: persist intermediate wizard state (step 1 goals) so refresh doesn't lose progress.
     */
    public function ajax_save_state(): void {
        check_ajax_referer( self::NONCE_ACTION, 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => __( 'Unauthorized', 'lmscrafter-user-menu-redirects' ) ], 403 );
        }

        $goals_raw = isset( $_POST['goals'] ) ? (array) wp_unslash( $_POST['goals'] ) : [];
        $goals     = array_map( 'sanitize_key', $goals_raw );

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

        // Mark wizard completed for this user.
        update_user_meta( get_current_user_id(), self::COMPLETED_META, time() );

        // Clear transient state.
        delete_transient( $this->state_key() );

        wp_send_json_success( [
            'redirect' => admin_url( 'options-general.php?page=rsum-settings' ),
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
     * Register wizard assets. Called from render() only — they never load on regular admin pages.
     */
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
            'adminNonce' => wp_create_nonce( 'lmsc_rsum_admin_nonce' ), // reuses existing test-redirect endpoint
            'settingsUrl'=> admin_url( 'options-general.php?page=rsum-settings' ),
            'menusUrl'   => admin_url( 'nav-menus.php' ),
            'homeUrl'    => home_url( '/' ),
            'wizardUrl'  => self::get_url(),
            'i18n'       => [
                'testing'      => __( 'Testing…', 'lmscrafter-user-menu-redirects' ),
                'saving'       => __( 'Saving…', 'lmscrafter-user-menu-redirects' ),
                'saveError'    => __( 'Save failed. Please try again.', 'lmscrafter-user-menu-redirects' ),
                'testError'    => __( 'Could not test redirect.', 'lmscrafter-user-menu-redirects' ),
                'noSelection'  => __( 'Pick at least one goal to continue (or skip).', 'lmscrafter-user-menu-redirects' ),
            ],
        ] );

        // Enqueue so wp_print_styles / wp_print_footer_scripts emits them.
        wp_enqueue_style( 'lmsc-rsum-setup-wizard' );
        wp_enqueue_style( 'dashicons' );
        wp_enqueue_script( 'lmsc-rsum-setup-wizard' );
    }
}
