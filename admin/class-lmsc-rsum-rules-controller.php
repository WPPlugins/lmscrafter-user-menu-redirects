<?php
/**
 * Rules Controller: the Redirects screen. Handles list, add, edit, and delete
 * through page addresses, plus AJAX toggle and reorder. Every request carries
 * a nonce and a `manage_options` capability check.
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

    /** Nonce of the "Select several" actions. */
    const BULK_NONCE = 'lmsc_rsum_rules_bulk';

    private LMSC_RSUM_Rule_Resolver $resolver;

    public function __construct( LMSC_RSUM_Rule_Resolver $resolver ) {
        $this->resolver = $resolver;
    }

    /**
     * Resolver for the other screens.
     */
    public function get_resolver_for_tab(): LMSC_RSUM_Rule_Resolver {
        return $this->resolver;
    }

    public function init(): void {
        add_action( 'admin_init',                              [ $this, 'maybe_handle_get_actions' ] );
        add_action( 'wp_ajax_lmsc_rsum_rule_toggle',           [ $this, 'ajax_toggle' ] );
        add_action( 'wp_ajax_lmsc_rsum_rule_reorder',          [ $this, 'ajax_reorder' ] );
        add_action( 'wp_ajax_lmsc_rsum_rule_value_options',    [ $this, 'ajax_value_options' ] );
        add_action( 'wp_ajax_lmsc_rsum_rule_form',             [ $this, 'ajax_form' ] );
        add_action( 'wp_ajax_lmsc_rsum_rule_save',             [ $this, 'ajax_save' ] );
        add_action( 'admin_enqueue_scripts',                   [ $this, 'enqueue' ] );
    }

    /** Load the redirect pop-up on every LoginRoute screen, and the list on its own. */
    public function enqueue( $hook_suffix ): void {
        if ( false === strpos( (string) $hook_suffix, 'rsum-settings' ) ) {
            return;
        }
        wp_enqueue_script( 'lmsc-rsum-rule-form', LMSC_RSUM_PLUGIN_URL . 'admin/js/lmsc-rsum-rule-form.js', [ 'lmsc-rsum-admin', 'jquery-ui-autocomplete' ], LMSC_RSUM_VERSION, true );
        if ( 'rules' === LMSC_RSUM_Settings::get_current_tab() ) {
            wp_enqueue_script( 'lmsc-rsum-rules', LMSC_RSUM_PLUGIN_URL . 'admin/js/lmsc-rsum-rules.js', [ 'lmsc-rsum-rule-form', 'jquery-ui-sortable' ], LMSC_RSUM_VERSION, true );
        }
        wp_localize_script( 'lmsc-rsum-rule-form', 'lmscRsumRules', [
            'nonce' => wp_create_nonce( self::NONCE_ACTION ),
            'i18n'  => [
                'savedForLater'    => __( 'The redirect is saved. It appears in your list after you save your other changes.', 'lmscrafter-user-menu-redirects' ),
                'selectValue'      => __( 'Select a result from the suggestions.', 'lmscrafter-user-menu-redirects' ),
                'noOptions'        => __( 'No values available', 'lmscrafter-user-menu-redirects' ),
                'loadingChoices'   => __( 'Loading choices…', 'lmscrafter-user-menu-redirects' ),
                'loadChoicesError' => __( 'Could not load choices. Reload the page and try again.', 'lmscrafter-user-menu-redirects' ),
                'matchDetails'     => __( 'Match details', 'lmscrafter-user-menu-redirects' ),
                'matchPlaceholder' => __( 'Choose or enter a match…', 'lmscrafter-user-menu-redirects' ),
                'bulkDeleteTitle'  => __( 'Delete selected rules?', 'lmscrafter-user-menu-redirects' ),
                'confirmBulk'      => __( 'The people they cover follow the next matching rule or "Everyone else". This cannot be undone.', 'lmscrafter-user-menu-redirects' ),
                'deleteSelected'   => __( 'Delete selected', 'lmscrafter-user-menu-redirects' ),
                'pick'             => __( 'Select several', 'lmscrafter-user-menu-redirects' ),
                'pickDone'         => __( 'Cancel', 'lmscrafter-user-menu-redirects' ),
                'pickFirst'        => __( 'Select at least one rule first.', 'lmscrafter-user-menu-redirects' ),
                'reorderError'     => __( 'Could not save the complete rule order. Reload the page and try again.', 'lmscrafter-user-menu-redirects' ),
                'enterUsername'    => __( 'Enter a username or email first.', 'lmscrafter-user-menu-redirects' ),
                'wouldRedirect'    => __( 'They open', 'lmscrafter-user-menu-redirects' ),
                'matched'          => __( 'Match', 'lmscrafter-user-menu-redirects' ),
                'skipped'          => __( 'Skipped', 'lmscrafter-user-menu-redirects' ),
                'invalid'          => __( 'Invalid URL', 'lmscrafter-user-menu-redirects' ),
            ],
        ] );
    }

    /* ── Screen and form ───────────────────────────────────────────── */

    /** Show the Redirects screen. */
    public function render(): void {
        $resolver = $this->resolver;
        $rules    = array_values( LMSC_RSUM_Rules_Repository::all() );
        usort( $rules, static fn( $a, $b ) => [ (int) $a['order'], (int) $a['id'] ] <=> [ (int) $b['order'], (int) $b['id'] ] );
        require LMSC_RSUM_PLUGIN_DIR . 'admin/partials/screens/redirects.php';
    }

    /** Print what the last action did. */
    private function render_notices(): void {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only messages after a finished action.
        $bulk    = isset( $_GET['bulk_action'] ) ? sanitize_key( wp_unslash( (string) $_GET['bulk_action'] ) ) : '';
        $changed = absint( $_GET['bulk_changed'] ?? 0 );
        $skipped = absint( $_GET['bulk_skipped'] ?? 0 );
        $notices = [];
        if ( isset( $_GET['saved'] ) ) {
            $notices[] = [ 'success', __( 'Redirect saved.', 'lmscrafter-user-menu-redirects' ) ];
        }
        if ( isset( $_GET['deleted'] ) ) {
            $notices[] = [ 'success', __( 'Redirect deleted.', 'lmscrafter-user-menu-redirects' ) ];
        }
        // phpcs:enable WordPress.Security.NonceVerification.Recommended
        if ( 'enable' === $bulk ) {
            /* translators: %d: number of rules. */
            $notices[] = [ 'success', sprintf( _n( '%d rule turned on.', '%d rules turned on.', $changed, 'lmscrafter-user-menu-redirects' ), $changed ) ];
        } elseif ( 'disable' === $bulk ) {
            /* translators: %d: number of rules. */
            $notices[] = [ 'success', sprintf( _n( '%d rule turned off.', '%d rules turned off.', $changed, 'lmscrafter-user-menu-redirects' ), $changed ) ];
        } elseif ( 'delete' === $bulk ) {
            /* translators: %d: number of rules. */
            $notices[] = [ 'success', sprintf( _n( '%d rule deleted.', '%d rules deleted.', $changed, 'lmscrafter-user-menu-redirects' ), $changed ) ];
        }
        if ( $skipped > 0 ) {
            /* translators: %d: number of incomplete rules. */
            $notices[] = [ 'warning', sprintf( _n( '%d rule stayed off because it is incomplete.', '%d rules stayed off because they are incomplete.', $skipped, 'lmscrafter-user-menu-redirects' ), $skipped ) ];
        }
        foreach ( $notices as $notice ) {
            printf( '<div class="notice notice-%s is-dismissible inline"><p>%s</p></div>', esc_attr( $notice[0] ), esc_html( $notice[1] ) );
        }
    }

    /** What keeps a rule from running, or an empty string. */
    private function get_problem( array $rule ): string {
        $type = $this->resolver->get_types()[ $rule['condition_type'] ?? '' ] ?? null;
        if ( empty( $rule['login_url'] ) && empty( $rule['logout_url'] ) ) {
            return __( 'Choose a page to open.', 'lmscrafter-user-menu-redirects' );
        }
        if ( ! $type || ! empty( $type['is_bridge'] ) ) {
            return __( 'Choose who this is for.', 'lmscrafter-user-menu-redirects' );
        }
        if ( isset( $type['available'] ) && ! call_user_func( $type['available'] ) ) {
            return __( 'Its plugin is not active.', 'lmscrafter-user-menu-redirects' );
        }
        if ( 'none' !== ( $type['value_type'] ?? 'text' ) && '' === trim( (string) ( $rule['condition_value'] ?? '' ) ) ) {
            return __( 'Choose who this is for.', 'lmscrafter-user-menu-redirects' );
        }
        return '';
    }

    /**
     * The add / edit form, shown in a pop-up.
     *
     * @param array<string,mixed>|null $rule        Saved or submitted rule. Null starts a new one.
     * @param array<string,string>     $form_errors Messages by field.
     */
    private function get_form( ?array $rule, array $form_errors = [] ): string {
        $types = $this->resolver->get_types();
        ob_start();
        require LMSC_RSUM_PLUGIN_DIR . 'admin/partials/redirect-form.php';
        return (string) ob_get_clean();
    }

    /* ── Server-side actions ──────────────────────────────────────────── */

    /**
     * Handle delete links and changes to several rules at once.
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
            $bulk_action = sanitize_key( wp_unslash( (string) ( $_POST['bulk'] ?? '' ) ) );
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
            wp_safe_redirect( add_query_arg( [ 'page' => 'rsum-settings', 'tab' => 'rules', 'deleted' => 1 ], admin_url( 'admin.php' ) ) );
            exit;
        }
    }

    /**
     * Turn the selected rules on or off, or delete them.
     */
    private function handle_bulk_action( string $action ): void {
        check_admin_referer( self::BULK_NONCE );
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
            admin_url( 'admin.php' )
        ) );
        exit;
    }

    /**
     * Validate a rule before saving or enabling it.
     *
     * Disabled rules may be destination-free drafts, but every condition that
     * requires a value must have one before it can be stored.
     *
     * @param array<string,mixed> $rule
     * @return array<string,string>
     */
    private function validate_rule( array $rule ): array {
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

        if ( 'first_login' === $slug && '' !== trim( (string) ( $rule['logout_url'] ?? '' ) ) ) {
            $errors['logout_url'] = __( 'First Login is a login-only condition. Leave its logout destination empty.', 'lmscrafter-user-menu-redirects' );
        }

        foreach ( [ 'login_url', 'logout_url' ] as $field ) {
            $raw = trim( (string) ( $rule[ $field ] ?? '' ) );
            if ( '' !== $raw && ! LMSC_RSUM_Security::is_redirect_template( $raw ) ) {
                $errors[ $field ] = 'login_url' === $field
                    ? __( 'Choose a page, or enter a path such as /dashboard/ or a full https:// address, for the login destination.', 'lmscrafter-user-menu-redirects' )
                    : __( 'Choose a page, or enter a path such as /goodbye/ or a full https:// address, for the logout destination.', 'lmscrafter-user-menu-redirects' );
            }
        }

        if ( ! empty( $rule['enabled'] ) && empty( $rule['login_url'] ) && empty( $rule['logout_url'] ) ) {
            $errors['login_url'] = __( 'Choose a page to open after login, after logout, or both. To save it without a page, turn off "Use this redirect".', 'lmscrafter-user-menu-redirects' );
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

    /* ── AJAX endpoints ───────────────────────────────────────────────── */

    /** Only administrators may read or change redirects. */
    private function require_admin(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => __( 'Insufficient permissions.', 'lmscrafter-user-menu-redirects' ) ], 403 );
        }
    }

    /** Send the form for a new or a saved rule. */
    public function ajax_form(): void {
        check_ajax_referer( self::NONCE_ACTION, 'nonce' );
        $this->require_admin();
        $rule_id = absint( $_POST['rule_id'] ?? 0 );
        $rule    = $rule_id ? LMSC_RSUM_Rules_Repository::find( $rule_id ) : null;
        if ( $rule_id && ! $rule ) {
            wp_send_json_error( [ 'message' => __( 'This redirect no longer exists. Reload the page.', 'lmscrafter-user-menu-redirects' ) ], 404 );
        }
        wp_send_json_success( [ 'html' => $this->get_form( $rule ) ] );
    }

    /** Save the form, or send it back with the reasons why not. */
    public function ajax_save(): void {
        check_ajax_referer( self::NONCE_ACTION, 'nonce' );
        $this->require_admin();
        // phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validate_rule() checks the whole address and the repository sanitizes it.
        $text = static fn( string $key ): string => is_string( $_POST[ $key ] ?? null ) ? trim( wp_unslash( $_POST[ $key ] ) ) : '';
        $rule = [
            'id'              => absint( $text( 'rule_id' ) ),
            'condition_type'  => sanitize_key( $text( 'condition_type' ) ),
            'condition_value' => sanitize_text_field( $text( 'condition_value' ) ),
            'login_url'       => LMSC_RSUM_Security::complete_site_path( $text( 'login_url' ) ),
            'logout_url'      => LMSC_RSUM_Security::complete_site_path( $text( 'logout_url' ) ),
            'enabled'         => '' !== $text( 'enabled' ),
        ];
        // phpcs:enable

        $errors = $this->validate_rule( $rule );
        if ( $errors ) {
            wp_send_json_success( [ 'html' => $this->get_form( $rule, $errors ) ] );
        }
        $saved         = $rule['id'] ? LMSC_RSUM_Rules_Repository::find( $rule['id'] ) : null;
        $rule['order'] = $saved ? (int) $saved['order'] : LMSC_RSUM_Rules_Repository::claim_order_for_new_rule( $rule['condition_type'] );
        $id            = LMSC_RSUM_Rules_Repository::save( $rule );
        wp_send_json_success( [ 'url' => LMSC_RSUM_Settings::url( 'rules', [ 'saved' => (string) $id ] ) ] );
    }

    public function ajax_toggle(): void {
        check_ajax_referer( self::NONCE_ACTION, 'nonce' );
        $this->require_admin();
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
        $this->require_admin();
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
                [ 'message' => __( 'The rules changed in another window. Reload the page, then reorder.', 'lmscrafter-user-menu-redirects' ) ],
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
        $this->require_admin();
        $slug  = sanitize_key( wp_unslash( (string) ( $_POST['condition_type'] ?? '' ) ) );
        $types = $this->resolver->get_types();
        if ( ! isset( $types[ $slug ] ) ) {
            wp_send_json_error( [ 'message' => 'Unknown condition type' ] );
        }
        $type    = $types[ $slug ];
        $available = isset( $type['available'] ) ? (bool) call_user_func( $type['available'] ) : true;
        $options = isset( $type['value_options'] ) && is_callable( $type['value_options'] )
            ? (array) call_user_func( $type['value_options'] )
            : [];
        // The form prints these names as plain text.
        $options = array_map( static fn( $label ): string => html_entity_decode( (string) $label, ENT_QUOTES, 'UTF-8' ), $options );
        wp_send_json_success( [
            'type'       => $type['value_type'] ?? 'text',
            'available'  => $available,
            'options'    => $options,
        ] );
    }
}
