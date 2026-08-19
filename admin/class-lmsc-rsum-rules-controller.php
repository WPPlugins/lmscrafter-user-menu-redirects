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

require_once dirname( __DIR__ ) . '/includes/class-lmsc-rsum-security.php';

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
        // Tools reuses the rules confirmation dialog for destructive actions.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen routing.
        $active_tab = sanitize_key( wp_unslash( (string) ( $_GET['tab'] ?? 'rules' ) ) );
        if ( ! in_array( $active_tab, [ 'rules', 'tools' ], true ) ) {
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
                'searchGroup'    => __( 'Search groups…', 'lmscrafter-user-menu-redirects' ),
                'searchDownload' => __( 'Search downloads…', 'lmscrafter-user-menu-redirects' ),
                'confirmDelete' => __( 'Delete this rule?', 'lmscrafter-user-menu-redirects' ),
                'saving'        => __( 'Saving…', 'lmscrafter-user-menu-redirects' ),
                'saved'         => __( 'Saved.', 'lmscrafter-user-menu-redirects' ),
                'saveError'     => __( 'Could not save.', 'lmscrafter-user-menu-redirects' ),
                'enable'        => __( 'Enable', 'lmscrafter-user-menu-redirects' ),
                'disable'       => __( 'Disable', 'lmscrafter-user-menu-redirects' ),
                'enabled'       => __( 'Enabled', 'lmscrafter-user-menu-redirects' ),
                'disabled'      => __( 'Disabled', 'lmscrafter-user-menu-redirects' ),
                'selectValue'   => __( 'Select a result from the suggestions.', 'lmscrafter-user-menu-redirects' ),
                'noOptions'     => __( 'No values available', 'lmscrafter-user-menu-redirects' ),
                'noValue'       => __( 'No selection needed for this condition.', 'lmscrafter-user-menu-redirects' ),
                'loadingChoices' => __( 'Loading choices…', 'lmscrafter-user-menu-redirects' ),
                'loadChoicesError' => __( 'Could not load choices. Reload the page and try again.', 'lmscrafter-user-menu-redirects' ),
                'matchDetails'  => __( 'Match details', 'lmscrafter-user-menu-redirects' ),
                'matchHelp'     => __( 'Choose or enter the exact detail this rule should match.', 'lmscrafter-user-menu-redirects' ),
                'matchPlaceholder' => __( 'Choose or enter a match…', 'lmscrafter-user-menu-redirects' ),
                'confirmBulk'   => __( 'Delete the selected rules permanently?', 'lmscrafter-user-menu-redirects' ),
                'bulkDeleteTitle' => __( 'Delete selected rules?', 'lmscrafter-user-menu-redirects' ),
                'deleteSelected'  => __( 'Delete selected', 'lmscrafter-user-menu-redirects' ),
                'cancel'          => __( 'Cancel', 'lmscrafter-user-menu-redirects' ),
                'reorderError'  => __( 'Could not save the complete rule order. Reload the page and try again.', 'lmscrafter-user-menu-redirects' ),
            ],
        ] );
    }

    /**
     * Top-level entry from the settings router. Dispatches list / add / edit.
     */
    public function render(): void {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( (string) $_GET['action'] ) ) : 'list';
        switch ( $action ) {
            case 'add':
                $this->render_edit_screen( 0 );
                break;
            case 'edit':
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                $id    = isset( $_GET['rule_id'] ) ? absint( wp_unslash( $_GET['rule_id'] ) ) : 0;
                $nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
                if ( ! wp_verify_nonce( $nonce, 'lmsc_rsum_rule_edit_' . $id ) && $id !== 0 ) {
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

        $form_errors = [];
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only, user-scoped transient lookup.
        if ( isset( $_GET['validation'] ) ) {
            $draft = get_transient( $this->form_transient_key() );
            delete_transient( $this->form_transient_key() );
            if ( is_array( $draft ) ) {
                $draft_rule_id = (int) ( $draft['payload']['id'] ?? 0 );
                if ( $draft_rule_id === $rule_id ) {
                    $rule        = is_array( $draft['payload'] ?? null ) ? $draft['payload'] : $rule;
                    $form_errors = is_array( $draft['errors'] ?? null ) ? $draft['errors'] : [];
                }
            }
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
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- routing only; mutations verify their own nonce below.
        $page = sanitize_key( wp_unslash( (string) ( $_GET['page'] ?? $_POST['page'] ?? '' ) ) );
        if ( 'rsum-settings' !== $page ) {
            return;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- routing only; mutations verify their own nonce below.
        $tab = sanitize_key( wp_unslash( (string) ( $_GET['tab'] ?? $_POST['tab'] ?? '' ) ) );
        if ( 'rules' !== $tab ) {
            return;
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] ) {
            $bulk_action = sanitize_key( wp_unslash( (string) ( $_POST['action'] ?? '-1' ) ) );
            if ( '-1' === $bulk_action || '' === $bulk_action ) {
                $bulk_action = sanitize_key( wp_unslash( (string) ( $_POST['action2'] ?? '-1' ) ) );
            }
            if ( in_array( $bulk_action, [ 'enable', 'disable', 'delete' ], true ) ) {
                $this->handle_bulk_action( $bulk_action );
            }
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $action = sanitize_key( wp_unslash( (string) ( $_GET['action'] ?? '' ) ) );

        if ( 'delete' === $action ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $id = absint( wp_unslash( $_GET['rule_id'] ?? 0 ) );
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
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- scalarized here and sanitized below before use.
        $condition_value = isset( $_POST['condition_value'] ) ? wp_unslash( $_POST['condition_value'] ) : '';
        if ( is_array( $condition_value ) ) {
            $condition_value = reset( $condition_value );
        }

        // These remain raw until validate_rule() checks the complete HTTP(S)
        // template; the repository sanitizes them before persistence.
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $login_url_raw = trim( wp_unslash( (string) ( $_POST['login_url'] ?? '' ) ) );
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $logout_url_raw = trim( wp_unslash( (string) ( $_POST['logout_url'] ?? '' ) ) );
        $payload        = [
            'id'              => absint( wp_unslash( $_POST['rule_id'] ?? 0 ) ),
            'condition_type'  => sanitize_key( wp_unslash( (string) ( $_POST['condition_type'] ?? 'always' ) ) ),
            'condition_value' => sanitize_text_field( (string) $condition_value ),
            'login_url'       => $login_url_raw,
            'logout_url'      => $logout_url_raw,
            'order'           => absint( wp_unslash( $_POST['order'] ?? 10 ) ),
            'enabled'         => ! empty( $_POST['enabled'] ),
        ];

        $errors = $this->validate_rule( $payload, [
            'login_url'  => $login_url_raw,
            'logout_url' => $logout_url_raw,
        ] );
        if ( ! empty( $errors ) ) {
            set_transient(
                $this->form_transient_key(),
                [
                    'payload' => $payload,
                    'errors'  => $errors,
                ],
                5 * MINUTE_IN_SECONDS
            );
            wp_safe_redirect( $this->get_edit_url( (int) $payload['id'], true ) );
            exit;
        }

        $id = LMSC_RSUM_Rules_Repository::save( $payload );
        wp_safe_redirect( add_query_arg(
            [ 'page' => 'rsum-settings', 'tab' => 'rules', 'saved' => $id ],
            admin_url( 'options-general.php' )
        ) );
        exit;
    }

    /**
     * Process WP_List_Table bulk actions with its built-in nonce.
     */
    private function handle_bulk_action( string $action ): void {
        check_admin_referer( 'bulk-lmsc_rsum_rules' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Insufficient permissions.', 'lmscrafter-user-menu-redirects' ) );
        }

        $raw_ids = isset( $_POST['rule_ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['rule_ids'] ) ) : [];
        $ids     = array_values( array_unique( array_filter( $raw_ids ) ) );
        $changed = 0;
        $skipped = 0;

        foreach ( $ids as $id ) {
            if ( 'delete' === $action ) {
                $changed += LMSC_RSUM_Rules_Repository::delete( $id ) ? 1 : 0;
                continue;
            }

            $enabled = 'enable' === $action;
            if ( $enabled ) {
                $rule = LMSC_RSUM_Rules_Repository::find( $id );
                $candidate = $rule;
                if ( $candidate ) {
                    $candidate['enabled'] = true;
                }
                if ( ! $candidate || ! empty( $this->validate_rule( $candidate ) ) ) {
                    $skipped++;
                    continue;
                }
            }
            $changed += LMSC_RSUM_Rules_Repository::set_enabled( $id, $enabled ) ? 1 : 0;
        }

        wp_safe_redirect( add_query_arg(
            [
                'page'         => 'rsum-settings',
                'tab'          => 'rules',
                'bulk_action'  => $action,
                'bulk_changed' => $changed,
                'bulk_skipped' => $skipped,
            ],
            admin_url( 'options-general.php' )
        ) );
        exit;
    }

    /**
     * Validate a rule before saving or enabling it.
     *
     * Disabled rules may be destination-free drafts, but every condition that
     * requires a value must have one before it can be stored.
     *
     * @param array<string,mixed>  $rule
     * @param array<string,string> $raw_urls Original submitted URL strings.
     * @return array<string,string>
     */
    private function validate_rule( array $rule, array $raw_urls = [] ): array {
        $errors = [];
        $types  = $this->resolver->get_types();
        $slug   = sanitize_key( (string) ( $rule['condition_type'] ?? '' ) );

        if ( ! isset( $types[ $slug ] ) || ! empty( $types[ $slug ]['is_bridge'] ) ) {
            $errors['condition_type'] = __( 'Choose a valid rule condition.', 'lmscrafter-user-menu-redirects' );
            return $errors;
        }

        $type       = $types[ $slug ];
        $value_type = (string) ( $type['value_type'] ?? 'text' );
        $value      = trim( (string) ( $rule['condition_value'] ?? '' ) );

        if ( 'none' !== $value_type && '' === $value ) {
            $errors['condition_value'] = __( 'Choose or enter the value this condition should match.', 'lmscrafter-user-menu-redirects' );
        } elseif ( 'email' === $value_type && ! is_email( $value ) ) {
            $errors['condition_value'] = __( 'Enter a valid email address for this condition.', 'lmscrafter-user-menu-redirects' );
        } elseif ( '' !== $value ) {
            $object_error = $this->validate_condition_object_id( $slug, $value );
            if ( '' !== $object_error ) {
                $errors['condition_value'] = $object_error;
            }
        }

        if ( ! empty( $rule['enabled'] ) && isset( $type['available'] ) && ! call_user_func( $type['available'] ) ) {
            $errors['condition_type'] = __( 'This condition cannot be enabled because its required integration is not active.', 'lmscrafter-user-menu-redirects' );
        }

        if ( 'first_login' === $slug && '' !== trim( (string) ( $raw_urls['logout_url'] ?? ( $rule['logout_url'] ?? '' ) ) ) ) {
            $errors['logout_url'] = __( 'First Login is a login-only condition. Leave its logout destination empty.', 'lmscrafter-user-menu-redirects' );
        }

        foreach ( [ 'login_url', 'logout_url' ] as $field ) {
            $raw = trim( (string) ( $raw_urls[ $field ] ?? ( $rule[ $field ] ?? '' ) ) );
            if ( '' !== $raw && ! $this->is_valid_rule_url( $raw ) ) {
                $errors[ $field ] = 'login_url' === $field
                    ? __( 'Enter a complete http:// or https:// URL, or a supported URL template, for the login destination.', 'lmscrafter-user-menu-redirects' )
                    : __( 'Enter a complete http:// or https:// URL, or a supported URL template, for the logout destination.', 'lmscrafter-user-menu-redirects' );
            }
        }

        if ( ! empty( $rule['enabled'] ) && empty( $rule['login_url'] ) && empty( $rule['logout_url'] ) ) {
            $errors['login_url'] = __( 'An enabled rule needs at least one login or logout destination. Add a URL or disable the rule while drafting it.', 'lmscrafter-user-menu-redirects' );
        }

        return $errors;
    }

    /** Reject stale or forged LearnDash autocomplete IDs before persistence. */
    private function validate_condition_object_id( string $slug, string $value ): string {
        $post_types = [
            'learndash_course' => 'sfwd-courses',
            'learndash_group'  => 'groups',
        ];
        if ( ! isset( $post_types[ $slug ] ) ) {
            return '';
        }

        $id = preg_match( '/^[1-9][0-9]*$/D', $value ) ? (int) $value : 0;
        if ( $id > 0 && $post_types[ $slug ] === get_post_type( $id ) ) {
            return '';
        }

        return 'learndash_group' === $slug
            ? __( 'Choose a valid LearnDash group from the suggestions.', 'lmscrafter-user-menu-redirects' )
            : __( 'Choose a valid LearnDash course from the suggestions.', 'lmscrafter-user-menu-redirects' );
    }

    private function is_valid_rule_url( string $url ): bool {
        $test_url = strtr( $url, [
            '{{home_url}}'    => 'https://example.com',
            '{{site_url}}'    => 'https://example.com',
            '{{website_url}}' => 'https://example.com',
            '{{username}}'    => 'sample-user',
            '{{user_slug}}'   => 'sample-user',
            '{{user_id}}'     => '123',
            '{{display_name}}' => 'Sample%20User',
        ] );
        $parsed   = wp_parse_url( $test_url );
        return is_array( $parsed )
            && ! empty( $parsed['host'] )
            && in_array( strtolower( (string) ( $parsed['scheme'] ?? '' ) ), [ 'http', 'https' ], true )
            && '' !== LMSC_RSUM_Security::sanitize_redirect_template( $url );
    }

    private function form_transient_key(): string {
        return 'lmsc_rsum_rule_form_' . get_current_user_id();
    }

    private function get_edit_url( int $rule_id, bool $validation = false ): string {
        $args = [
            'page'    => 'rsum-settings',
            'tab'     => 'rules',
            'action'  => $rule_id > 0 ? 'edit' : 'add',
        ];
        if ( $rule_id > 0 ) {
            $args['rule_id'] = $rule_id;
            $args['_wpnonce'] = wp_create_nonce( 'lmsc_rsum_rule_edit_' . $rule_id );
        }
        if ( $validation ) {
            $args['validation'] = 1;
        }
        return add_query_arg( $args, admin_url( 'options-general.php' ) );
    }

    /* ── AJAX endpoints ───────────────────────────────────────────────── */

    public function ajax_toggle(): void {
        check_ajax_referer( self::NONCE_ACTION, 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => 'Unauthorized' ], 403 );
        }
        $id      = absint( wp_unslash( $_POST['rule_id'] ?? 0 ) );
        $enabled = ! empty( $_POST['enabled'] );

        if ( $enabled ) {
            $rule = LMSC_RSUM_Rules_Repository::find( $id );
            if ( ! $rule ) {
                wp_send_json_error( [ 'message' => __( 'Rule not found.', 'lmscrafter-user-menu-redirects' ) ], 404 );
            }
            $rule['enabled'] = true;
            $errors = $this->validate_rule( $rule );
            if ( ! empty( $errors ) ) {
                wp_send_json_error( [ 'message' => reset( $errors ), 'errors' => $errors ], 422 );
            }
        }
        $ok      = LMSC_RSUM_Rules_Repository::set_enabled( $id, $enabled );
        if ( ! $ok ) {
            wp_send_json_error( [ 'message' => __( 'Rule not found.', 'lmscrafter-user-menu-redirects' ) ], 404 );
        }
        wp_send_json_success( [ 'enabled' => $enabled ] );
    }

    public function ajax_reorder(): void {
        check_ajax_referer( self::NONCE_ACTION, 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => 'Unauthorized' ], 403 );
        }
        $raw_order = isset( $_POST['order'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['order'] ) ) : [];
        $ids       = array_values( array_filter( $raw_order ) );
        $all_ids   = array_map( 'intval', array_keys( LMSC_RSUM_Rules_Repository::all() ) );
        $unique    = array_values( array_unique( $ids ) );
        $sorted    = $unique;
        $all_sorted = $all_ids;
        sort( $sorted, SORT_NUMERIC );
        sort( $all_sorted, SORT_NUMERIC );

        if ( count( $ids ) !== count( $unique ) || $sorted !== $all_sorted ) {
            wp_send_json_error(
                [ 'message' => __( 'The complete rule order is required. Clear filters and show all rules before reordering.', 'lmscrafter-user-menu-redirects' ) ],
                422
            );
        }

        $map = [];
        foreach ( $ids as $idx => $id ) {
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
