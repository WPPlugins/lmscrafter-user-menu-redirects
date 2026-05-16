<?php
/**
 * Rules Controller — orchestrates the "Rules" tab inside the existing
 * settings page. Handles list / add / edit / delete via GET actions, plus
 * AJAX toggle and reorder. All authenticated AJAX endpoints carry a nonce
 * and `manage_options` capability check.
 *
 * @package LMSCRSUMRedirection
 * @since   4.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class LMSC_RSUM_Rules_Controller {

    const NONCE_ACTION = 'lmsc_rsum_rules';

    private LMSC_RSUM_Rule_Resolver $resolver;
    /** Cached, set in render(). */
    private ?LMSC_RSUM_Rules_Table $table = null;

    public function __construct( LMSC_RSUM_Rule_Resolver $resolver ) {
        $this->resolver = $resolver;
    }

    /**
     * Accessor used by the v5 Integrations tab partial (Phase 7).
     */
    public function get_resolver_for_tab(): LMSC_RSUM_Rule_Resolver {
        return $this->resolver;
    }

    public function init(): void {
        add_action( 'admin_init',                              [ $this, 'maybe_handle_get_actions' ] );
        add_action( 'wp_ajax_lmsc_rsum_rule_toggle',           [ $this, 'ajax_toggle' ] );
        add_action( 'wp_ajax_lmsc_rsum_rule_reorder',          [ $this, 'ajax_reorder' ] );
        add_action( 'wp_ajax_lmsc_rsum_rule_value_options',    [ $this, 'ajax_value_options' ] );
        add_action( 'admin_enqueue_scripts',                   [ $this, 'enqueue' ] );
    }

    /**
     * Enqueue rules JS+CSS only on our settings page.
     */
    public function enqueue( $hook_suffix ): void {
        if ( strpos( (string) $hook_suffix, 'rsum-settings' ) === false ) {
            return;
        }
        wp_enqueue_style(
            'lmsc-rsum-rules',
            LMSC_RSUM_PLUGIN_URL . 'admin/css/lmsc-rsum-rules.css',
            [],
            LMSC_RSUM_VERSION
        );
        wp_enqueue_script(
            'lmsc-rsum-rules',
            LMSC_RSUM_PLUGIN_URL . 'admin/js/lmsc-rsum-rules.js',
            [ 'jquery', 'jquery-ui-sortable', 'jquery-ui-autocomplete' ],
            LMSC_RSUM_VERSION,
            true
        );
        wp_localize_script( 'lmsc-rsum-rules', 'lmscRsumRules', [
            'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
            'nonce'      => wp_create_nonce( self::NONCE_ACTION ),
            'adminNonce' => wp_create_nonce( 'lmsc_rsum_admin_nonce' ), // existing user/product/course search endpoints
            'i18n'       => [
                'searchUser'     => __( 'Search users…', 'lmscrafter-user-menu-redirects' ),
                'searchProduct'  => __( 'Search products…', 'lmscrafter-user-menu-redirects' ),
                'searchCourse'   => __( 'Search courses…', 'lmscrafter-user-menu-redirects' ),
                'searchDownload' => __( 'Search downloads…', 'lmscrafter-user-menu-redirects' ),
                'confirmDelete' => __( 'Delete this rule?', 'lmscrafter-user-menu-redirects' ),
                'saving'        => __( 'Saving…', 'lmscrafter-user-menu-redirects' ),
                'saved'         => __( 'Saved.', 'lmscrafter-user-menu-redirects' ),
                'saveError'     => __( 'Could not save.', 'lmscrafter-user-menu-redirects' ),
            ],
        ] );
    }

    /**
     * Top-level entry from the settings router. Dispatches list / add / edit.
     */
    public function render(): void {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $action = isset( $_GET['action'] ) ? sanitize_key( $_GET['action'] ) : 'list';
        switch ( $action ) {
            case 'add':
                $this->render_edit_screen( 0 );
                break;
            case 'edit':
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                $id = isset( $_GET['rule_id'] ) ? (int) $_GET['rule_id'] : 0;
                if ( ! wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'lmsc_rsum_rule_edit_' . $id ) && $id !== 0 ) {
                    // Allow direct edit links from rendered table rows that DO carry the nonce,
                    // and "Add new" without nonce. If we get here it's a hand-typed URL.
                    wp_die( esc_html__( 'Invalid request.', 'lmscrafter-user-menu-redirects' ) );
                }
                $this->render_edit_screen( $id );
                break;
            case 'save':
                // Should have been intercepted on admin_init and exited there.
                // If we got here, the redirect failed — show a friendly notice.
                echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Rule saved.', 'lmscrafter-user-menu-redirects' ) . '</p></div>';
                $this->render_list_screen();
                break;
            case 'list':
            default:
                $this->render_list_screen();
        }
    }

    /* ── List + edit screens ───────────────────────────────────────────── */

    private function render_list_screen(): void {
        $this->table = new LMSC_RSUM_Rules_Table( $this->resolver );
        $this->table->prepare_items();
        $resolver = $this->resolver;
        $table    = $this->table;
        require LMSC_RSUM_PLUGIN_DIR . 'admin/partials/tabs/tab-rules.php';
    }

    private function render_edit_screen( int $rule_id ): void {
        $rule = $rule_id > 0 ? LMSC_RSUM_Rules_Repository::find( $rule_id ) : null;
        if ( $rule_id > 0 && $rule === null ) {
            echo '<div class="notice notice-error"><p>' . esc_html__( 'Rule not found.', 'lmscrafter-user-menu-redirects' ) . '</p></div>';
            return;
        }
        $types    = $this->resolver->get_types();
        $resolver = $this->resolver;
        require LMSC_RSUM_PLUGIN_DIR . 'admin/partials/rules/edit-rule.php';
    }

    /* ── Server-side actions ──────────────────────────────────────────── */

    /**
     * Handle non-AJAX delete links and the save POST from the edit form.
     */
    public function maybe_handle_get_actions(): void {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( ! isset( $_GET['page'] ) || 'rsum-settings' !== $_GET['page'] ) {
            return;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( ! isset( $_GET['tab'] ) || 'rules' !== $_GET['tab'] ) {
            return;
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $action = sanitize_key( $_GET['action'] ?? '' );

        if ( 'delete' === $action ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $id = (int) ( $_GET['rule_id'] ?? 0 );
            check_admin_referer( 'lmsc_rsum_rule_delete_' . $id );
            LMSC_RSUM_Rules_Repository::delete( $id );
            wp_safe_redirect( add_query_arg( [ 'page' => 'rsum-settings', 'tab' => 'rules', 'deleted' => 1 ], admin_url( 'options-general.php' ) ) );
            exit;
        }

        // Save POST must be handled BEFORE the page callback prints any HTML, otherwise
        // wp_safe_redirect cannot set the Location header. admin_init fires earlier
        // than the options-general.php?page= page-render, so this is the right hook.
        if ( 'save' === $action && isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] ) {
            $this->handle_save();
            // handle_save() always exits, but be paranoid.
            exit;
        }
    }

    /**
     * Handle the POST from the Add/Edit form. Wired to admin_init via maybe_handle_get_actions.
     */
    private function handle_save(): void {
        check_admin_referer( self::NONCE_ACTION . '_save' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Insufficient permissions.', 'lmscrafter-user-menu-redirects' ) );
        }
        $payload = [
            'id'              => (int) ( $_POST['rule_id'] ?? 0 ),
            'condition_type'  => sanitize_key( $_POST['condition_type'] ?? 'always' ),
            'condition_value' => is_array( $_POST['condition_value'] ?? null )
                                  ? sanitize_text_field( (string) reset( $_POST['condition_value'] ) )
                                  : sanitize_text_field( wp_unslash( (string) ( $_POST['condition_value'] ?? '' ) ) ),
            'login_url'       => esc_url_raw( wp_unslash( (string) ( $_POST['login_url'] ?? '' ) ) ),
            'logout_url'      => esc_url_raw( wp_unslash( (string) ( $_POST['logout_url'] ?? '' ) ) ),
            'order'           => (int) ( $_POST['order'] ?? 10 ),
            'enabled'         => ! empty( $_POST['enabled'] ),
        ];
        $id = LMSC_RSUM_Rules_Repository::save( $payload );
        wp_safe_redirect( add_query_arg(
            [ 'page' => 'rsum-settings', 'tab' => 'rules', 'saved' => $id ],
            admin_url( 'options-general.php' )
        ) );
        exit;
    }

    /* ── AJAX endpoints ───────────────────────────────────────────────── */

    public function ajax_toggle(): void {
        check_ajax_referer( self::NONCE_ACTION, 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => 'Unauthorized' ], 403 );
        }
        $id      = (int) ( $_POST['rule_id'] ?? 0 );
        $enabled = ! empty( $_POST['enabled'] );
        $ok      = LMSC_RSUM_Rules_Repository::set_enabled( $id, $enabled );
        if ( ! $ok ) {
            wp_send_json_error( [ 'message' => 'Rule not found' ], 404 );
        }
        wp_send_json_success( [ 'enabled' => $enabled ] );
    }

    public function ajax_reorder(): void {
        check_ajax_referer( self::NONCE_ACTION, 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => 'Unauthorized' ], 403 );
        }
        $raw_order = isset( $_POST['order'] ) ? (array) wp_unslash( $_POST['order'] ) : [];
        $map = [];
        foreach ( $raw_order as $idx => $id ) {
            $map[ (int) $id ] = (int) $idx * 10 + 10;
        }
        LMSC_RSUM_Rules_Repository::reorder( $map );
        wp_send_json_success();
    }

    public function ajax_value_options(): void {
        check_ajax_referer( self::NONCE_ACTION, 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => 'Unauthorized' ], 403 );
        }
        $slug  = sanitize_key( $_POST['condition_type'] ?? '' );
        $types = $this->resolver->get_types();
        if ( ! isset( $types[ $slug ] ) ) {
            wp_send_json_error( [ 'message' => 'Unknown condition type' ] );
        }
        $type    = $types[ $slug ];
        $available = isset( $type['available'] ) ? (bool) call_user_func( $type['available'] ) : true;
        $options = isset( $type['value_options'] ) && is_callable( $type['value_options'] )
            ? (array) call_user_func( $type['value_options'] )
            : [];
        wp_send_json_success( [
            'type'       => $type['value_type'] ?? 'text',
            'available'  => $available,
            'options'    => $options,
        ] );
    }
}
