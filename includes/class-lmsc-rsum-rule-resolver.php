<?php
/**
 * Rule Resolver — registers v5 unified-rule condition types and hooks
 * the WordPress login/logout redirect filters immediately before the final
 * logger (after the existing v4 chain and late third-party overrides). If no v5 rules match, the
 * v4-resolved URL passes through unchanged.
 *
 * Behaviour contract for Phase 4:
 *   • If `lmsc_rsum_rules` is empty (default for every existing v4 user),
 *     this class is a no-op — v4 behaviour is preserved bit-for-bit.
 *   • If rules exist, walk them by `order` ASC; first matching rule whose
 *     directional URL (login_url for login, logout_url for logout) is
 *     non-empty wins.
 *   • All resolved URLs pass through wp_validate_redirect().
 *
 * @package LMSCRSUMRedirection
 * @since   4.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

require_once __DIR__ . '/class-lmsc-rsum-rules-repository.php';

class LMSC_RSUM_Rule_Resolver {

    /** Run after known late integration redirects while leaving one final logging slot. */
    const RUNTIME_PRIORITY = PHP_INT_MAX - 1;

    /** @var array<string, array<string,mixed>>|null memoised registry */
    private ?array $types = null;

    /** @var array<int,bool> first-login state captured before the legacy priority-99 filter */
    private array $first_login_state = [];

    /** @var WP_User|null User captured before WordPress clears logout state. */
    private $logout_user = null;

    /** @var array<string,array{decision:array<string,mixed>,user:WP_User}> */
    private array $pending_decisions = [];

    /**
     * Register filter hooks. Called from Core during plugin init.
     */
    public function init(): void {
        // Capture first-login state before the legacy v4 filter can mark it.
        // This keeps an edited v5 first-login rule authoritative at runtime.
        add_filter( 'login_redirect', [ $this, 'capture_first_login_state' ], 98, 3 );
        add_filter( 'woocommerce_login_redirect', [ $this, 'capture_first_login_state' ], 98, 2 );
        add_filter( 'mepr_process_login_redirect_url', [ $this, 'capture_first_login_state' ], 98, 2 );
        add_filter( 'lifterlms_login_redirect', [ $this, 'capture_lifterlms_first_login_state' ], 98, 2 );
        // Run after known integrations (MemberPress uses priority 999999) so
        // v5 rules remain authoritative and first-login effects are not
        // committed for a destination a later plugin immediately replaces.
        add_filter( 'login_redirect', [ $this, 'filter_login_redirect' ], self::RUNTIME_PRIORITY, 3 );
        add_filter( 'logout_redirect', [ $this, 'filter_logout_redirect' ], self::RUNTIME_PRIORITY, 3 );
        add_filter( 'woocommerce_login_redirect', [ $this, 'filter_wc_login_redirect' ], self::RUNTIME_PRIORITY, 2 );
        add_filter( 'mepr_process_login_redirect_url', [ $this, 'filter_wc_login_redirect' ], self::RUNTIME_PRIORITY, 2 );
        add_filter( 'lifterlms_login_redirect', [ $this, 'filter_lifterlms_login_redirect' ], self::RUNTIME_PRIORITY, 2 );

        // Commit effects only after every lower-priority callback has accepted
        // the resolved destination. The public logger is registered later at
        // this same priority, so it observes the committed decision.
        add_filter( 'login_redirect', [ $this, 'finalize_login_redirect' ], PHP_INT_MAX, 3 );
        add_filter( 'logout_redirect', [ $this, 'finalize_logout_redirect' ], PHP_INT_MAX, 3 );
        add_filter( 'woocommerce_login_redirect', [ $this, 'finalize_integration_login_redirect' ], PHP_INT_MAX, 2 );
        add_filter( 'mepr_process_login_redirect_url', [ $this, 'finalize_integration_login_redirect' ], PHP_INT_MAX, 2 );
        add_filter( 'lifterlms_login_redirect', [ $this, 'finalize_lifterlms_login_redirect' ], PHP_INT_MAX, 2 );

        // MemberPress may replace WordPress's normal logout redirect from a
        // late wp_logout callback and exposes only the URL to its filter.
        add_action( 'wp_logout', [ $this, 'capture_logout_user' ], 0, 2 );
        add_filter( 'mepr_process_logout_redirect_url', [ $this, 'filter_mepr_logout_redirect' ], self::RUNTIME_PRIORITY, 1 );
        add_filter( 'mepr_process_logout_redirect_url', [ $this, 'finalize_mepr_logout_redirect' ], PHP_INT_MAX, 1 );
    }

    /* ── Public hooks ─────────────────────────────────────────────────── */

    /**
     * Snapshot first-login state without changing the redirect value.
     *
     * @param mixed $redirect_to Redirect being filtered.
     * @param mixed $request     Requested redirect.
     * @param mixed $user        Authenticated user.
     */
    public function capture_first_login_state( $redirect_to = '', $request = '', $user = null ): string {
        // Two-argument integration filters pass the user in the second slot.
        $candidate = $user instanceof WP_User ? $user : ( $request instanceof WP_User ? $request : null );
        $this->capture_first_login_candidate( $candidate );
        return (string) $redirect_to;
    }

    /**
     * Snapshot first-login state for LifterLMS, whose login filter passes a
     * numeric user ID instead of a WP_User object.
     */
    public function capture_lifterlms_first_login_state( $redirect_to = '', $user_id = 0 ): string {
        $this->capture_first_login_candidate( $this->get_filter_user( $user_id ) );
        return (string) $redirect_to;
    }

    public function filter_login_redirect( $redirect_to = '', $request = '', $user = null ): string {
        return $this->resolve_deferred( 'login', (string) $redirect_to, $user, 'wp-login' );
    }

    public function filter_logout_redirect( $redirect_to = '', $request = '', $user = null ): string {
        return $this->resolve_deferred( 'logout', (string) $redirect_to, $user, 'wp-logout' );
    }

    /**
     * WooCommerce + MemberPress bridges share a 2-arg signature ($redirect, $user).
     */
    public function filter_wc_login_redirect( $redirect = '', $user = null ): string {
        $source = current_filter() === 'mepr_process_login_redirect_url' ? 'memberpress' : 'woocommerce';
        return $this->resolve_deferred( 'login', (string) $redirect, $user, $source );
    }

    /** Apply canonical login rules to LifterLMS's numeric-user-ID filter. */
    public function filter_lifterlms_login_redirect( $redirect = '', $user_id = 0 ): string {
        return $this->resolve_deferred( 'login', (string) $redirect, $this->get_filter_user( $user_id ), 'lifterlms' );
    }

    /** Capture the user before a late MemberPress logout redirect is filtered. */
    public function capture_logout_user( $user_id = 0, $user = null ): void {
        if ( $user instanceof WP_User ) {
            $this->logout_user = $user;
            return;
        }
        $candidate = $user_id ? get_user_by( 'id', (int) $user_id ) : null;
        $this->logout_user = $candidate instanceof WP_User ? $candidate : null;
    }

    /** Apply canonical logout rules to MemberPress's native logout redirect. */
    public function filter_mepr_logout_redirect( $redirect = '' ): string {
        return $this->resolve_deferred( 'logout', (string) $redirect, $this->logout_user, 'memberpress' );
    }

    /** Commit a standard WordPress login decision after the filter chain. */
    public function finalize_login_redirect( $redirect_to = '', $request = '', $user = null ): string {
        return $this->finalize_deferred( 'login', (string) $redirect_to, $user, 'wp-login' );
    }

    /** Commit a standard WordPress logout decision after the filter chain. */
    public function finalize_logout_redirect( $redirect_to = '', $request = '', $user = null ): string {
        return $this->finalize_deferred( 'logout', (string) $redirect_to, $user, 'wp-logout' );
    }

    /** Commit a WooCommerce or MemberPress login decision after its filter chain. */
    public function finalize_integration_login_redirect( $redirect = '', $user = null ): string {
        $source = current_filter() === 'mepr_process_login_redirect_url' ? 'memberpress' : 'woocommerce';
        return $this->finalize_deferred( 'login', (string) $redirect, $user, $source );
    }

    /** Commit a LifterLMS login decision after its complete filter chain. */
    public function finalize_lifterlms_login_redirect( $redirect = '', $user_id = 0 ): string {
        return $this->finalize_deferred( 'login', (string) $redirect, $this->get_filter_user( $user_id ), 'lifterlms' );
    }

    /** Commit a MemberPress-native logout decision after its filter chain. */
    public function finalize_mepr_logout_redirect( $redirect = '' ): string {
        return $this->finalize_deferred( 'logout', (string) $redirect, $this->logout_user, 'memberpress' );
    }

    /* ── Resolution core ──────────────────────────────────────────────── */

    /**
     * Evaluate enabled rules and return a pure, structured decision.
     *
     * This method never writes user meta, logs a redirect, or emits an action.
     * Admin diagnostics and runtime filters therefore share exactly the same
     * rule ordering, availability checks, evaluators, placeholder handling,
     * and URL validation without diagnostics changing user state.
     *
     * @param 'login'|'logout' $direction
     * @param string           $fallback
     * @param mixed            $user
     * @param array<string,mixed> $context Optional source/context metadata.
     * @return array<string,mixed>
     */
    public function resolve_decision( string $direction, string $fallback, $user, array $context = [] ): array {
        $direction = $direction === 'logout' ? 'logout' : 'login';
        $source    = sanitize_key( (string) ( $context['source'] ?? 'wp-login' ) );
        if ( $source === '' ) {
            $source = 'wp-login';
        }

        $decision = [
            'matched'            => false,
            'direction'          => $direction,
            'source'             => $source,
            'url'                => $fallback,
            'fallback_url'       => $fallback,
            'destination_valid'  => true,
            'used_fallback'      => true,
            'rule_id'            => 0,
            'rule'               => null,
            'condition_type'     => '',
            'condition_value'    => '',
            'condition_label'    => '',
            'effects'            => [],
            'steps'              => [],
            'reason'             => 'no_matching_rule',
        ];

        if ( ! ( $user instanceof WP_User ) ) {
            $decision['reason'] = 'invalid_user';
            return $decision;
        }

        $url_key = $direction === 'logout' ? 'logout_url' : 'login_url';
        $rules   = LMSC_RSUM_Rules_Repository::get_enabled_ordered();
        if ( empty( $rules ) ) {
            $decision['reason'] = 'no_enabled_rules';
            return $decision;
        }

        $types = $this->get_types();

        foreach ( $rules as $rule ) {
            $type_slug = (string) ( $rule['condition_type'] ?? '' );
            $type      = isset( $types[ $type_slug ] ) && is_array( $types[ $type_slug ] ) ? $types[ $type_slug ] : null;
            $step      = [
                'priority'       => (int) ( $rule['order'] ?? 0 ),
                'rule_id'        => (int) ( $rule['id'] ?? 0 ),
                'condition_type' => $type_slug,
                'label'          => $type ? (string) ( $type['label'] ?? $type_slug ) : $type_slug,
                'status'         => 'skip',
                'reason'         => '',
                'detail'         => '',
            ];

            if ( 'logout' === $direction && 'first_login' === $type_slug ) {
                $step['reason'] = 'login_only_condition';
                $step['detail'] = __( 'First Login conditions apply only after login.', 'lmscrafter-user-menu-redirects' );
                $decision['steps'][] = $step;
                continue;
            }

            $url = (string) ( $rule[ $url_key ] ?? '' );
            if ( $url === '' ) {
                $step['reason'] = 'missing_direction_url';
                $step['detail'] = $direction === 'logout'
                    ? __( 'No logout destination in this rule.', 'lmscrafter-user-menu-redirects' )
                    : __( 'No login destination in this rule.', 'lmscrafter-user-menu-redirects' );
                $decision['steps'][] = $step;
                continue;
            }

            if ( ! $type || empty( $type['evaluator'] ) || ! is_callable( $type['evaluator'] ) ) {
                $step['reason'] = 'unknown_condition';
                $step['detail'] = __( 'Condition type is unavailable.', 'lmscrafter-user-menu-redirects' );
                $decision['steps'][] = $step;
                continue;
            }

            // Skip if the integration this type belongs to isn't loaded.
            try {
                if ( isset( $type['available'] ) && is_callable( $type['available'] ) && ! call_user_func( $type['available'] ) ) {
                    $step['reason'] = 'integration_unavailable';
                    $step['detail'] = __( 'Required integration is not active.', 'lmscrafter-user-menu-redirects' );
                    $decision['steps'][] = $step;
                    continue;
                }

                $matched = (bool) call_user_func(
                    $type['evaluator'],
                    $rule['condition_value'] ?? '',
                    $user,
                    $rule
                );
            } catch ( \Throwable $e ) {
                // Defensive: a buggy third-party plugin should never crash login.
                $step['reason'] = 'evaluation_error';
                $step['detail'] = __( 'Condition could not be evaluated.', 'lmscrafter-user-menu-redirects' );
                $decision['steps'][] = $step;
                continue;
            }
            if ( ! $matched ) {
                $step['reason'] = 'condition_not_met';
                $step['detail'] = __( 'Condition did not match this user.', 'lmscrafter-user-menu-redirects' );
                $decision['steps'][] = $step;
                continue;
            }

            $processed_url = $this->expand_redirect_template( $url, $user );
            $clean_url     = esc_url_raw( $processed_url );
            $validated_url = wp_validate_redirect( $clean_url, $fallback );
            $valid_url     = $clean_url !== '' && wp_validate_redirect( $clean_url, '' ) === $clean_url;
            $effects       = [];

            if ( isset( $type['effects'] ) ) {
                try {
                    $effects = is_callable( $type['effects'] )
                        ? (array) call_user_func( $type['effects'], $rule['condition_value'] ?? '', $user, $rule )
                        : (array) $type['effects'];
                } catch ( \Throwable $e ) {
                    $effects = [];
                }
            }

            $step['status'] = $valid_url ? 'match' : 'invalid';
            $step['reason'] = $valid_url ? 'matched' : 'invalid_destination';
            $step['detail'] = $valid_url
                ? $validated_url
                : __( 'Condition matched, but its destination was invalid; the fallback will be used.', 'lmscrafter-user-menu-redirects' );
            $decision['steps'][] = $step;

            $decision['matched']           = true;
            $decision['url']               = $validated_url;
            $decision['destination_valid'] = $valid_url;
            $decision['used_fallback']     = ! $valid_url;
            $decision['rule_id']           = (int) ( $rule['id'] ?? 0 );
            $decision['rule']              = $rule;
            $decision['condition_type']    = $type_slug;
            $decision['condition_value']   = (string) ( $rule['condition_value'] ?? '' );
            $decision['condition_label']   = (string) ( $type['label'] ?? $type_slug );
            $decision['effects']           = $effects;
            $decision['reason']            = $valid_url ? 'matched' : 'invalid_destination';

            return $decision;
        }

        return $decision;
    }

    /**
     * Commit declarative effects after a valid runtime decision.
     *
     * @param array<string,mixed> $decision Decision from resolve_decision().
     * @param mixed               $user     Authenticated user.
     * @return array<int,string> Effect names committed.
     */
    public function commit_decision( array $decision, $user ): array {
        if ( ! ( $user instanceof WP_User ) || empty( $decision['matched'] ) || empty( $decision['destination_valid'] ) ) {
            return [];
        }

        $committed = [];
        $effects   = isset( $decision['effects'] ) && is_array( $decision['effects'] ) ? $decision['effects'] : [];

        if ( 'login' === ( $decision['direction'] ?? '' ) && ! empty( $effects['mark_first_login'] ) ) {
            if ( empty( get_user_meta( $user->ID, 'lmsc_rsum_first_login', true ) ) ) {
                update_user_meta( $user->ID, 'lmsc_rsum_first_login', time() );
                $committed[] = 'mark_first_login';
            }
            // Prevent a second redirect-filter pass in this request matching again,
            // including when the legacy priority-99 filter already wrote the meta.
            $this->first_login_state[ $user->ID ] = false;
        }

        return $committed;
    }

    /**
     * Runtime wrapper: decide, commit effects, and expose final metadata.
     *
     * @since 5.5.0
     * @param 'login'|'logout' $direction
     * @param string           $fallback
     * @param mixed            $user
     * @param string           $source
     */
    public function resolve_runtime( string $direction, string $fallback, $user, string $source = 'wp-login' ): string {
        $decision = $this->resolve_decision( $direction, $fallback, $user, [ 'source' => $source ] );

        if ( ! empty( $decision['matched'] ) && ! empty( $decision['destination_valid'] ) && $user instanceof WP_User ) {
            $this->commit_and_emit_decision( $decision, $user );
        }

        return (string) $decision['url'];
    }

    /**
     * Resolve a filter value now and defer effects until its finalizer sees the
     * accepted URL. This prevents a later callback from consuming First Login
     * or producing a misleading activity event for a destination it replaces.
     *
     * @since 5.5.0
     */
    public function resolve_deferred( string $direction, string $fallback, $user, string $source ): string {
        $decision = $this->resolve_decision( $direction, $fallback, $user, [ 'source' => $source ] );

        if ( $user instanceof WP_User ) {
            $key = $this->get_pending_decision_key( $direction, $user, $source );
            if ( ! empty( $decision['matched'] ) && ! empty( $decision['destination_valid'] ) ) {
                $this->pending_decisions[ $key ] = [
                    'decision' => $decision,
                    'user'     => $user,
                ];
            } else {
                unset( $this->pending_decisions[ $key ] );
            }
        }

        return (string) $decision['url'];
    }

    /**
     * Commit a pending decision only when its URL survived the filter chain.
     *
     * @since 5.5.0
     */
    public function finalize_deferred( string $direction, string $accepted_url, $user, string $source ): string {
        if ( ! ( $user instanceof WP_User ) ) {
            return $accepted_url;
        }

        $key = $this->get_pending_decision_key( $direction, $user, $source );
        if ( ! isset( $this->pending_decisions[ $key ] ) ) {
            return $accepted_url;
        }

        $pending = $this->pending_decisions[ $key ];
        unset( $this->pending_decisions[ $key ] );

        if ( (string) ( $pending['decision']['url'] ?? '' ) === $accepted_url ) {
            $this->commit_and_emit_decision( $pending['decision'], $pending['user'] );
        }

        return $accepted_url;
    }

    /** @param array<string,mixed> $decision */
    private function commit_and_emit_decision( array $decision, WP_User $user ): void {
        $decision['committed_effects'] = $this->commit_decision( $decision, $user );

        /**
         * Fires after a v5 rule has produced a valid, accepted runtime redirect.
         *
         * Consumers such as the activity logger can use the structured rule,
         * condition, source, direction, and final URL without re-evaluating it.
         * This action does not run for admin dry-runs.
         *
         * @since 5.5.0
         * @param array<string,mixed> $decision Final decision metadata.
         * @param WP_User             $user     Redirected user.
         */
        do_action( 'lmsc_rsum_redirect_resolved', $decision, $user );
    }

    private function get_pending_decision_key( string $direction, WP_User $user, string $source ): string {
        return sanitize_key( $direction ) . ':' . $user->ID . ':' . sanitize_key( $source );
    }

    /**
     * Built-in placeholder expansion. Mirrors the v4 set so URLs are
     * interchangeable between v4 settings and v5 rules.
     *
     * Public so diagnostics and integrations can construct the same fallback
     * URL as runtime without duplicating the placeholder/filter contract.
     *
     * @since 5.5.0
     */
    public function expand_redirect_template( string $url, WP_User $user ): string {
        if ( strpos( $url, '{{' ) === false ) {
            return $url;
        }
        $replacements = [
            '{{username}}'     => $user->user_login,
            '{{user_slug}}'    => $user->user_nicename,
            '{{user_id}}'      => (string) $user->ID,
            '{{display_name}}' => $user->display_name,
            '{{home_url}}'     => home_url(),
            '{{site_url}}'     => site_url(),
            '{{website_url}}'  => home_url(),
        ];
        /** Same filter name v4 uses, so existing customisations keep working. */
        $replacements = apply_filters( 'lmsc_rsum_redirect_placeholders', $replacements, $user );
        return LMSC_RSUM_Security::expand_redirect_template( $url, $replacements );
    }

    /* ── Condition type registry ──────────────────────────────────────── */

    /**
     * Return the (possibly filtered) condition-type registry.
     *
     * @return array<string, array<string,mixed>>
     */
    public function get_types(): array {
        if ( $this->types === null ) {
            $types = $this->add_builtin_ui_guidance( $this->built_in_types() );
            /**
             * Filter the condition-type registry.
             *
             * Add-ons may register new types here. Each entry MUST provide:
             *  - label      (string)
             *  - evaluator  (callable(value, WP_User, rule): bool)
             * And SHOULD provide:
             *  - available  (callable(): bool)  — gates UI visibility too
             *  - integration_key   (string)     — stable product key used when
             *                                      grouping related integration features
             *  - integration_label (string)     — human-readable product name
             *  - effects    (array|callable)     — declarative effects committed
             *                                      only after a valid runtime match
             *  - value_type (string)            — 'none' | 'text' | 'email' | 'select' |
             *                                      'autocomplete_user' | 'autocomplete_product' |
             *                                      'autocomplete_course_ld' | 'autocomplete_group_ld' |
             *                                      'autocomplete_course' | 'autocomplete_course_tutor' |
             *                                      'autocomplete_course_learnpress'
             *  - value_options (callable(): array<value,label>)  — for select
             *  - condition_help (string)            — plain-language match meaning
             *  - value_label (string)               — specific field label shown in Rules
             *  - value_help (string)                — instructions for choosing the match
             *  - value_placeholder (string)         — empty/search example for the field
             *
             * @since 4.2.0
             */
            $this->types = apply_filters( 'lmsc_rsum_condition_types', $types );
        }
        return $this->types;
    }

    /**
     * Return a safe, read-only view of every third-party integration feature.
     *
     * This is the canonical source for onboarding and integration summaries.
     * It deliberately reports detected runtime capabilities only; it does not
     * claim that an integration is configured, connected, or verified.
     *
     * @since 5.5.0
     *
     * @return array<int,array<string,mixed>>
     */
    public function get_integration_features(): array {
        $features = [];
        $catalog  = $this->integration_product_catalog();

        foreach ( $this->get_types() as $slug => $type ) {
            $group = (string) ( $type['group'] ?? 'other' );
            if ( in_array( $group, [ 'core', 'advanced' ], true ) ) {
                continue;
            }

            $ready = true;
            if ( isset( $type['available'] ) ) {
                if ( ! is_callable( $type['available'] ) ) {
                    $ready = false;
                } else {
                    try {
                        $ready = (bool) call_user_func( $type['available'] );
                    } catch ( \Throwable $exception ) {
                        // A third-party callback must never break an admin screen.
                        $ready = false;
                    }
                }
            }

            $built_in      = $catalog[ $slug ] ?? [];
            $feature_label = trim( (string) ( $type['label'] ?? $slug ) );
            $product_label = trim( (string) ( $type['integration_label'] ?? ( $built_in['label'] ?? '' ) ) );
            if ( '' === $product_label ) {
                $separator     = strpos( $feature_label, ':' );
                $product_label = false === $separator ? $feature_label : trim( substr( $feature_label, 0, $separator ) );
            }

            $product_key = sanitize_key( (string) ( $type['integration_key'] ?? ( $built_in['key'] ?? $product_label ) ) );
            if ( '' === $product_key ) {
                $product_key = sanitize_key( (string) $slug );
            }

            $features[] = [
                'feature_slug'  => (string) $slug,
                'feature_label' => $feature_label,
                'product_key'   => $product_key,
                'product_label' => $product_label,
                'group'         => $group,
                'kind'          => ! empty( $type['is_bridge'] ) ? 'login_bridge' : 'rule_condition',
                'ready'         => $ready,
                'brand'         => isset( $type['brand'] ) && is_array( $type['brand'] ) ? $type['brand'] : [],
            ];
        }

        return $features;
    }

    /**
     * Stable product identities for built-in integration features.
     *
     * Related features, such as LearnDash Course and Group conditions, share
     * one product key so summaries count the product once while retaining both
     * available capabilities.
     *
     * @since 5.5.0
     *
     * @return array<string,array{key:string,label:string}>
     */
    private function integration_product_catalog(): array {
        return [
            'wc_product'             => [ 'key' => 'woocommerce', 'label' => __( 'WooCommerce', 'lmscrafter-user-menu-redirects' ) ],
            'learndash_course'       => [ 'key' => 'learndash', 'label' => __( 'LearnDash', 'lmscrafter-user-menu-redirects' ) ],
            'learndash_group'        => [ 'key' => 'learndash', 'label' => __( 'LearnDash', 'lmscrafter-user-menu-redirects' ) ],
            'lifterlms_course'       => [ 'key' => 'lifterlms', 'label' => __( 'LifterLMS', 'lmscrafter-user-menu-redirects' ) ],
            'tutorlms_course'        => [ 'key' => 'tutor-lms', 'label' => __( 'Tutor LMS', 'lmscrafter-user-menu-redirects' ) ],
            'memberpress'            => [ 'key' => 'memberpress', 'label' => __( 'MemberPress', 'lmscrafter-user-menu-redirects' ) ],
            'pmpro_level'            => [ 'key' => 'paid-memberships-pro', 'label' => __( 'Paid Memberships Pro', 'lmscrafter-user-menu-redirects' ) ],
            'wc_membership_plan'     => [ 'key' => 'woocommerce-memberships', 'label' => __( 'WooCommerce Memberships', 'lmscrafter-user-menu-redirects' ) ],
            'rcp_level'              => [ 'key' => 'restrict-content-pro', 'label' => __( 'Restrict Content Pro', 'lmscrafter-user-menu-redirects' ) ],
            'edd_product'            => [ 'key' => 'easy-digital-downloads', 'label' => __( 'Easy Digital Downloads', 'lmscrafter-user-menu-redirects' ) ],
            'learnpress_course'      => [ 'key' => 'learnpress', 'label' => __( 'LearnPress', 'lmscrafter-user-menu-redirects' ) ],
            'um_role'                => [ 'key' => 'ultimate-member', 'label' => __( 'Ultimate Member', 'lmscrafter-user-menu-redirects' ) ],
            'wishlist_level'         => [ 'key' => 'wishlist-member', 'label' => __( 'WishList Member', 'lmscrafter-user-menu-redirects' ) ],
            'membermouse_membership' => [ 'key' => 'membermouse', 'label' => __( 'MemberMouse', 'lmscrafter-user-menu-redirects' ) ],
            'profilepress_plan'      => [ 'key' => 'profilepress', 'label' => __( 'ProfilePress', 'lmscrafter-user-menu-redirects' ) ],
            'bridge_gravity_forms'   => [ 'key' => 'gravity-forms', 'label' => __( 'Gravity Forms', 'lmscrafter-user-menu-redirects' ) ],
            'bridge_wpforms'         => [ 'key' => 'wpforms', 'label' => __( 'WPForms', 'lmscrafter-user-menu-redirects' ) ],
            'bridge_elementor_login' => [ 'key' => 'elementor-pro', 'label' => __( 'Elementor Pro', 'lmscrafter-user-menu-redirects' ) ],
        ];
    }

    /**
     * Bust the memoised registry — useful in tests.
     */
    public function flush_types_cache(): void {
        $this->types = null;
    }

    /** Record a user's first-login state at most once during this request. */
    private function capture_first_login_candidate( $candidate ): void {
        if ( $candidate instanceof WP_User && $candidate->ID > 0 && ! array_key_exists( $candidate->ID, $this->first_login_state ) ) {
            $this->first_login_state[ $candidate->ID ] = empty( get_user_meta( $candidate->ID, 'lmsc_rsum_first_login', true ) );
        }
    }

    /**
     * Normalize an integration's user argument without assuming it is a
     * WP_User. LifterLMS passes the authenticated user's numeric ID.
     */
    private function get_filter_user( $candidate ): ?WP_User {
        if ( $candidate instanceof WP_User ) {
            return $candidate;
        }
        if ( ! is_numeric( $candidate ) || (int) $candidate <= 0 ) {
            return null;
        }
        $user = get_user_by( 'id', (int) $candidate );
        return $user instanceof WP_User ? $user : null;
    }

    /**
     * Read first-login state, preferring the pre-v4 request snapshot.
     */
    private function is_first_login_candidate( WP_User $user ): bool {
        if ( array_key_exists( $user->ID, $this->first_login_state ) ) {
            return $this->first_login_state[ $user->ID ];
        }
        return empty( get_user_meta( $user->ID, 'lmsc_rsum_first_login', true ) );
    }

    /**
     * Add plain-language editor guidance to every built-in condition.
     *
     * Runtime evaluators continue to own matching behavior. This metadata is
     * the single source of truth for explaining that behavior in the Rules UI.
     *
     * @since 5.5.0
     *
     * @param array<string,array<string,mixed>> $types Condition registry.
     * @return array<string,array<string,mixed>>
     */
    private function add_builtin_ui_guidance( array $types ): array {
        $guidance = [
            'always' => [
                'condition_help'  => __( 'Runs for every signed-in user who was not handled by an earlier matching rule. Keep this fallback last.', 'lmscrafter-user-menu-redirects' ),
                'value_label'     => __( 'Match details', 'lmscrafter-user-menu-redirects' ),
                'value_help'      => __( 'No selection needed. This condition matches every signed-in user.', 'lmscrafter-user-menu-redirects' ),
                'value_placeholder' => __( 'No selection needed', 'lmscrafter-user-menu-redirects' ),
            ],
            'user_role' => [
                'condition_help'  => __( 'The rule runs when the user has the selected WordPress role.', 'lmscrafter-user-menu-redirects' ),
                'value_label'     => __( 'WordPress role', 'lmscrafter-user-menu-redirects' ),
                'value_help'      => __( 'Choose the role this rule is for, such as Subscriber, Customer, or Administrator.', 'lmscrafter-user-menu-redirects' ),
                'value_placeholder' => __( 'Choose a WordPress role…', 'lmscrafter-user-menu-redirects' ),
            ],
            'user_id' => [
                'condition_help'  => __( 'The rule runs for one exact WordPress user.', 'lmscrafter-user-menu-redirects' ),
                'value_label'     => __( 'User', 'lmscrafter-user-menu-redirects' ),
                'value_help'      => __( 'Search by name or username, then select the user from the suggestions.', 'lmscrafter-user-menu-redirects' ),
                'value_placeholder' => __( 'Search users by name or username…', 'lmscrafter-user-menu-redirects' ),
            ],
            'user_email' => [
                'condition_help'  => __( 'The rule runs when the signed-in user account has this exact email address.', 'lmscrafter-user-menu-redirects' ),
                'value_label'     => __( 'Email address', 'lmscrafter-user-menu-redirects' ),
                'value_help'      => __( 'Enter the exact email address stored on the WordPress user account.', 'lmscrafter-user-menu-redirects' ),
                'value_placeholder' => __( 'member@example.com', 'lmscrafter-user-menu-redirects' ),
            ],
            'capability' => [
                'condition_help'  => __( 'The rule runs when WordPress reports that the user has a specific capability.', 'lmscrafter-user-menu-redirects' ),
                'value_label'     => __( 'WordPress capability', 'lmscrafter-user-menu-redirects' ),
                'value_help'      => __( 'Enter an exact capability key. Use this advanced condition only when you know the capability name.', 'lmscrafter-user-menu-redirects' ),
                'value_placeholder' => __( 'Example: manage_options', 'lmscrafter-user-menu-redirects' ),
            ],
            'first_login' => [
                'condition_help'  => __( 'Runs once, after the first successful login recorded by this plugin. It never runs on logout.', 'lmscrafter-user-menu-redirects' ),
                'value_label'     => __( 'Match details', 'lmscrafter-user-menu-redirects' ),
                'value_help'      => __( 'No selection needed. The plugin tracks whether this is the user’s first login.', 'lmscrafter-user-menu-redirects' ),
                'value_placeholder' => __( 'No selection needed', 'lmscrafter-user-menu-redirects' ),
            ],
            'wc_product' => [
                'condition_help'  => __( 'The rule runs when WooCommerce confirms that the user purchased the selected product. An active subscription to the same product also counts when WooCommerce Subscriptions is active.', 'lmscrafter-user-menu-redirects' ),
                'value_label'     => __( 'WooCommerce product', 'lmscrafter-user-menu-redirects' ),
                'value_help'      => __( 'Search for and select the product the user must have purchased.', 'lmscrafter-user-menu-redirects' ),
                'value_placeholder' => __( 'Search WooCommerce products…', 'lmscrafter-user-menu-redirects' ),
            ],
            'learndash_course' => [
                'condition_help'  => __( 'The rule runs when LearnDash grants the user access to the selected course. Open courses and group-based access can also count.', 'lmscrafter-user-menu-redirects' ),
                'value_label'     => __( 'LearnDash course', 'lmscrafter-user-menu-redirects' ),
                'value_help'      => __( 'Search for and select the course the user must be able to access.', 'lmscrafter-user-menu-redirects' ),
                'value_placeholder' => __( 'Search LearnDash courses…', 'lmscrafter-user-menu-redirects' ),
            ],
            'learndash_group' => [
                'condition_help'  => __( 'The rule runs when LearnDash reports that the user belongs to the selected group.', 'lmscrafter-user-menu-redirects' ),
                'value_label'     => __( 'LearnDash group', 'lmscrafter-user-menu-redirects' ),
                'value_help'      => __( 'Search for and select the group the user must belong to.', 'lmscrafter-user-menu-redirects' ),
                'value_placeholder' => __( 'Search LearnDash groups…', 'lmscrafter-user-menu-redirects' ),
            ],
            'lifterlms_course' => [
                'condition_help'  => __( 'The rule runs when LifterLMS reports that the user is enrolled in the selected course.', 'lmscrafter-user-menu-redirects' ),
                'value_label'     => __( 'LifterLMS course', 'lmscrafter-user-menu-redirects' ),
                'value_help'      => __( 'Search for and select the course the user must be enrolled in.', 'lmscrafter-user-menu-redirects' ),
                'value_placeholder' => __( 'Search LifterLMS courses…', 'lmscrafter-user-menu-redirects' ),
            ],
            'tutorlms_course' => [
                'condition_help'  => __( 'The rule runs when Tutor LMS reports that the user is enrolled in the selected course.', 'lmscrafter-user-menu-redirects' ),
                'value_label'     => __( 'Tutor LMS course', 'lmscrafter-user-menu-redirects' ),
                'value_help'      => __( 'Search for and select the course the user must be enrolled in.', 'lmscrafter-user-menu-redirects' ),
                'value_placeholder' => __( 'Search Tutor LMS courses…', 'lmscrafter-user-menu-redirects' ),
            ],
            'memberpress' => [
                'condition_help'  => __( 'The rule runs when the user has an active membership for the selected MemberPress product.', 'lmscrafter-user-menu-redirects' ),
                'value_label'     => __( 'MemberPress membership', 'lmscrafter-user-menu-redirects' ),
                'value_help'      => __( 'Choose the membership that must be active for the user.', 'lmscrafter-user-menu-redirects' ),
                'value_placeholder' => __( 'Choose a MemberPress membership…', 'lmscrafter-user-menu-redirects' ),
            ],
            'pmpro_level' => [
                'condition_help'  => __( 'The rule runs when the user has the selected Paid Memberships Pro level.', 'lmscrafter-user-menu-redirects' ),
                'value_label'     => __( 'Membership level', 'lmscrafter-user-menu-redirects' ),
                'value_help'      => __( 'Choose the Paid Memberships Pro level the user must have.', 'lmscrafter-user-menu-redirects' ),
                'value_placeholder' => __( 'Choose a membership level…', 'lmscrafter-user-menu-redirects' ),
            ],
            'wc_membership_plan' => [
                'condition_help'  => __( 'The rule runs when WooCommerce Memberships reports that the user belongs to the selected plan.', 'lmscrafter-user-menu-redirects' ),
                'value_label'     => __( 'Membership plan', 'lmscrafter-user-menu-redirects' ),
                'value_help'      => __( 'Choose the WooCommerce Memberships plan the user must belong to.', 'lmscrafter-user-menu-redirects' ),
                'value_placeholder' => __( 'Choose a membership plan…', 'lmscrafter-user-menu-redirects' ),
            ],
            'rcp_level' => [
                'condition_help'  => __( 'The rule runs when the user has an active membership for the selected subscription level.', 'lmscrafter-user-menu-redirects' ),
                'value_label'     => __( 'Subscription level', 'lmscrafter-user-menu-redirects' ),
                'value_help'      => __( 'Choose the Restrict Content Pro subscription level the user must have.', 'lmscrafter-user-menu-redirects' ),
                'value_placeholder' => __( 'Choose a subscription level…', 'lmscrafter-user-menu-redirects' ),
            ],
            'edd_product' => [
                'condition_help'  => __( 'The rule runs when Easy Digital Downloads confirms that the user purchased the selected download.', 'lmscrafter-user-menu-redirects' ),
                'value_label'     => __( 'EDD download', 'lmscrafter-user-menu-redirects' ),
                'value_help'      => __( 'Search for and select the download the user must have purchased.', 'lmscrafter-user-menu-redirects' ),
                'value_placeholder' => __( 'Search EDD downloads…', 'lmscrafter-user-menu-redirects' ),
            ],
            'learnpress_course' => [
                'condition_help'  => __( 'The rule runs when LearnPress reports that the user is enrolled in or has finished the selected course.', 'lmscrafter-user-menu-redirects' ),
                'value_label'     => __( 'LearnPress course', 'lmscrafter-user-menu-redirects' ),
                'value_help'      => __( 'Search for and select the course the user must be enrolled in or have finished.', 'lmscrafter-user-menu-redirects' ),
                'value_placeholder' => __( 'Search LearnPress courses…', 'lmscrafter-user-menu-redirects' ),
            ],
            'um_role' => [
                'condition_help'  => __( 'The rule runs when the user’s Ultimate Member role matches the selected role.', 'lmscrafter-user-menu-redirects' ),
                'value_label'     => __( 'Ultimate Member role', 'lmscrafter-user-menu-redirects' ),
                'value_help'      => __( 'Choose the Ultimate Member role this rule is for.', 'lmscrafter-user-menu-redirects' ),
                'value_placeholder' => __( 'Choose an Ultimate Member role…', 'lmscrafter-user-menu-redirects' ),
            ],
            'wishlist_level' => [
                'condition_help'  => __( 'The rule runs when the user belongs to the selected WishList Member level.', 'lmscrafter-user-menu-redirects' ),
                'value_label'     => __( 'WishList Member level', 'lmscrafter-user-menu-redirects' ),
                'value_help'      => __( 'Choose the WishList Member level the user must belong to.', 'lmscrafter-user-menu-redirects' ),
                'value_placeholder' => __( 'Choose a membership level…', 'lmscrafter-user-menu-redirects' ),
            ],
            'membermouse_membership' => [
                'condition_help'  => __( 'The rule runs when MemberMouse reports that the user has the selected membership level.', 'lmscrafter-user-menu-redirects' ),
                'value_label'     => __( 'MemberMouse level', 'lmscrafter-user-menu-redirects' ),
                'value_help'      => __( 'Choose the MemberMouse membership level the user must have.', 'lmscrafter-user-menu-redirects' ),
                'value_placeholder' => __( 'Choose a membership level…', 'lmscrafter-user-menu-redirects' ),
            ],
            'profilepress_plan' => [
                'condition_help'  => __( 'The rule runs when the user has an active subscription to the selected ProfilePress plan.', 'lmscrafter-user-menu-redirects' ),
                'value_label'     => __( 'ProfilePress plan', 'lmscrafter-user-menu-redirects' ),
                'value_help'      => __( 'Choose the ProfilePress membership plan the user must have.', 'lmscrafter-user-menu-redirects' ),
                'value_placeholder' => __( 'Choose a membership plan…', 'lmscrafter-user-menu-redirects' ),
            ],
        ];

        foreach ( $guidance as $slug => $copy ) {
            if ( isset( $types[ $slug ] ) ) {
                $types[ $slug ] = array_merge( $types[ $slug ], $copy );
            }
        }

        return $types;
    }

    /** @return array<string, array<string,mixed>> */
    private function built_in_types(): array {
        return [
            'always' => [
                'label'      => __( 'Always (fallback)', 'lmscrafter-user-menu-redirects' ),
                'group'      => 'core',
                'value_type' => 'none',
                'available'  => '__return_true',
                'evaluator'  => '__return_true',
            ],

            'user_role' => [
                'label'      => __( 'User Role', 'lmscrafter-user-menu-redirects' ),
                'group'      => 'core',
                'value_type' => 'select',
                'value_options' => function () {
                    $out = [];
                    foreach ( wp_roles()->get_names() as $k => $name ) {
                        $out[ $k ] = translate_user_role( $name );
                    }
                    return $out;
                },
                'available'  => '__return_true',
                'evaluator'  => fn( $value, WP_User $user ) =>
                    in_array( (string) $value, (array) $user->roles, true ),
            ],

            'user_id' => [
                'label'      => __( 'Specific User', 'lmscrafter-user-menu-redirects' ),
                'group'      => 'core',
                'value_type' => 'autocomplete_user',
                'value_label_resolver' => function ( $id ) {
                    $u = get_userdata( (int) $id );
                    return $u ? "{$u->display_name} ({$u->user_login})" : '#' . (int) $id;
                },
                'available'  => '__return_true',
                'evaluator'  => fn( $value, WP_User $user ) => (int) $value === (int) $user->ID,
            ],

            'user_email' => [
                'label'      => __( 'User Email', 'lmscrafter-user-menu-redirects' ),
                'group'      => 'core',
                'value_type' => 'email',
                'available'  => '__return_true',
                'evaluator'  => fn( $value, WP_User $user ) => strcasecmp( (string) $value, $user->user_email ) === 0,
            ],

            'capability' => [
                'label'      => __( 'Capability (advanced)', 'lmscrafter-user-menu-redirects' ),
                'group'      => 'advanced',
                'value_type' => 'text',
                'available'  => '__return_true',
                'evaluator'  => fn( $value, WP_User $user ) => $value !== '' && user_can( $user, (string) $value ),
            ],

            'first_login' => [
                'label'      => __( 'First Login Only', 'lmscrafter-user-menu-redirects' ),
                'group'      => 'core',
                'value_type' => 'none',
                'available'  => '__return_true',
                // Evaluation is deliberately read-only. Runtime filters commit the
                // effect after the destination has passed URL validation.
                'evaluator'  => fn( $value, WP_User $user ) => $this->is_first_login_candidate( $user ),
                'effects'    => [ 'mark_first_login' => true ],
            ],

            'wc_product' => [
                'label'      => __( 'WooCommerce: Product Purchased', 'lmscrafter-user-menu-redirects' ),
                'group'      => 'ecommerce',
                // Woo requires a trademark licence for logo use.
                'brand'      => [ 'name_only' => true ],
                'value_type' => 'autocomplete_product',
                'value_label_resolver' => fn( $id ) => get_the_title( (int) $id ) ?: '#' . (int) $id,
                'available'  => fn() => class_exists( 'WooCommerce' ),
                'evaluator'  => function ( $value, WP_User $user ) {
                    if ( ! function_exists( 'wc_customer_bought_product' ) ) {
                        return false;
                    }
                    $product_id = (int) $value;
                    if ( class_exists( 'WC_Subscriptions' ) && function_exists( 'wcs_user_has_subscription' ) ) {
                        if ( wcs_user_has_subscription( $user->ID, $product_id, 'active' ) ) {
                            return true;
                        }
                    }
                    return (bool) wc_customer_bought_product( $user->user_email, $user->ID, $product_id );
                },
            ],

            'learndash_course' => [
                'label'      => __( 'LearnDash: Course Access', 'lmscrafter-user-menu-redirects' ),
                'group'      => 'lms',
                // LearnDash requires authorization for third-party logo use.
                'brand'      => [ 'name_only' => true ],
                'value_type' => 'autocomplete_course_ld',
                'value_label_resolver' => fn( $id ) => get_the_title( (int) $id ) ?: '#' . (int) $id,
                'available'  => fn() => class_exists( 'SFWD_LMS' ) && function_exists( 'sfwd_lms_has_access' ),
                'evaluator'  => function ( $value, WP_User $user ) {
                    $course_id = (int) $value;
                    return $course_id > 0
                        && 'sfwd-courses' === get_post_type( $course_id )
                        && sfwd_lms_has_access( $course_id, $user->ID );
                },
            ],

            'learndash_group' => [
                'label'      => __( 'LearnDash: Group Member', 'lmscrafter-user-menu-redirects' ),
                'group'      => 'lms',
                // LearnDash requires authorization for third-party logo use.
                'brand'      => [ 'name_only' => true ],
                'value_type' => 'autocomplete_group_ld',
                'value_label_resolver' => fn( $id ) => get_the_title( (int) $id ) ?: '#' . (int) $id,
                'available'  => fn() => class_exists( 'SFWD_LMS' ) && function_exists( 'learndash_is_user_in_group' ),
                'evaluator'  => function ( $value, WP_User $user ) {
                    $group_id = (int) $value;
                    return $group_id > 0
                        && 'groups' === get_post_type( $group_id )
                        && learndash_is_user_in_group( $user->ID, $group_id );
                },
            ],

            'lifterlms_course' => [
                'label'      => __( 'LifterLMS: Course Enrolled', 'lmscrafter-user-menu-redirects' ),
                'group'      => 'lms',
                'brand'      => [ 'logo' => 'lifterlms.png' ],
                'value_type' => 'autocomplete_course',
                'value_label_resolver' => fn( $id ) => get_the_title( (int) $id ) ?: '#' . (int) $id,
                'available'  => fn() => class_exists( 'LifterLMS' ) && function_exists( 'llms_is_user_enrolled' ),
                'evaluator'  => fn( $value, WP_User $user ) =>
                    llms_is_user_enrolled( $user->ID, (int) $value ),
            ],

            'tutorlms_course' => [
                'label'      => __( 'TutorLMS: Course Enrolled', 'lmscrafter-user-menu-redirects' ),
                'group'      => 'lms',
                // Tutor LMS requires written authorization for logo use.
                'brand'      => [ 'name_only' => true ],
                'value_type' => 'autocomplete_course_tutor',
                'value_label_resolver' => fn( $id ) => get_the_title( (int) $id ) ?: '#' . (int) $id,
                'available'  => fn() => function_exists( 'tutor_utils' ),
                'evaluator'  => fn( $value, WP_User $user ) =>
                    tutor_utils()->is_enrolled( (int) $value, $user->ID ),
            ],

            'memberpress' => [
                'label'      => __( 'MemberPress: Membership Active', 'lmscrafter-user-menu-redirects' ),
                'group'      => 'membership',
                'brand'      => [ 'logo' => 'memberpress.svg' ],
                'value_type' => 'select',
                'value_options' => function () {
                    if ( ! class_exists( 'MeprProduct' ) ) {
                        return [];
                    }
                    $out = [];
                    foreach ( \MeprProduct::get_all() as $p ) {
                        $out[ (string) $p->ID ] = $p->post_title;
                    }
                    return $out;
                },
                'available'  => fn() => defined( 'MEPR_VERSION' ) && class_exists( 'MeprUser' ),
                'evaluator'  => function ( $value, WP_User $user ) {
                    $mu = new \MeprUser( $user->ID );
                    return (bool) $mu->is_active_on_membership( (int) $value );
                },
            ],

            'pmpro_level' => [
                'label'      => __( 'Paid Memberships Pro: Level', 'lmscrafter-user-menu-redirects' ),
                'group'      => 'membership',
                'brand'      => [ 'logo' => 'paid-memberships-pro.png' ],
                'value_type' => 'select',
                'value_options' => function () {
                    if ( ! function_exists( 'pmpro_getAllLevels' ) ) {
                        return [];
                    }
                    $out = [];
                    foreach ( pmpro_getAllLevels( true, true ) as $lvl ) {
                        $out[ (string) $lvl->id ] = $lvl->name;
                    }
                    return $out;
                },
                'available'  => fn() => function_exists( 'pmpro_hasMembershipLevel' ),
                'evaluator'  => fn( $value, WP_User $user ) =>
                    pmpro_hasMembershipLevel( (int) $value, $user->ID ),
            ],

            'wc_membership_plan' => [
                'label'      => __( 'WooCommerce Memberships: Plan', 'lmscrafter-user-menu-redirects' ),
                'group'      => 'membership',
                // Woo requires a trademark licence for logo use.
                'brand'      => [ 'name_only' => true ],
                'value_type' => 'select',
                'value_options' => function () {
                    if ( ! function_exists( 'wc_memberships_get_membership_plans' ) ) {
                        return [];
                    }
                    $out = [];
                    foreach ( wc_memberships_get_membership_plans() as $plan ) {
                        $out[ (string) $plan->get_id() ] = $plan->get_name();
                    }
                    return $out;
                },
                'available'  => fn() => function_exists( 'wc_memberships_is_user_member' ),
                'evaluator'  => fn( $value, WP_User $user ) =>
                    wc_memberships_is_user_member( $user->ID, (int) $value ),
            ],

            'rcp_level' => [
                'label'      => __( 'Restrict Content Pro: Subscription Level', 'lmscrafter-user-menu-redirects' ),
                'group'      => 'membership',
                // The current product identity has changed and its logo terms
                // require permission, so keep this compatibility label text-only.
                'brand'      => [ 'name_only' => true ],
                'value_type' => 'select',
                'value_options' => function () {
                    if ( ! function_exists( 'rcp_get_subscription_levels' ) ) {
                        return [];
                    }
                    try {
                        $out = [];
                        foreach ( (array) rcp_get_subscription_levels( 'active' ) as $lvl ) {
                            if ( isset( $lvl->id, $lvl->name ) ) {
                                $out[ (string) $lvl->id ] = $lvl->name;
                            }
                        }
                        return $out;
                    } catch ( \Throwable $e ) {
                        return [];
                    }
                },
                'value_label_resolver' => function ( $id ) {
                    if ( ! function_exists( 'rcp_get_subscription_level' ) ) {
                        return '#' . (int) $id;
                    }
                    try {
                        $lvl = rcp_get_subscription_level( (int) $id );
                        return ( $lvl && isset( $lvl->name ) ) ? $lvl->name : '#' . (int) $id;
                    } catch ( \Throwable $e ) {
                        return '#' . (int) $id;
                    }
                },
                'available'  => fn() => function_exists( 'rcp_get_subscription_levels' ) && function_exists( 'rcp_get_customer_by_user_id' ),
                'evaluator'  => function ( $value, WP_User $user ) {
                    if ( ! function_exists( 'rcp_get_customer_by_user_id' ) ) {
                        return false;
                    }
                    try {
                        $customer = rcp_get_customer_by_user_id( $user->ID );
                        if ( ! $customer ) {
                            return false;
                        }
                        $level_id = (int) $value;
                        foreach ( (array) $customer->get_memberships( [ 'status' => 'active' ] ) as $m ) {
                            if ( is_object( $m ) && method_exists( $m, 'get_object_id' ) && (int) $m->get_object_id() === $level_id ) {
                                return true;
                            }
                        }
                    } catch ( \Throwable $e ) {
                        return false;
                    }
                    return false;
                },
            ],

            'edd_product' => [
                'label'      => __( 'Easy Digital Downloads: Download Purchased', 'lmscrafter-user-menu-redirects' ),
                'group'      => 'ecommerce',
                'brand'      => [ 'logo' => 'easy-digital-downloads.svg' ],
                'value_type' => 'autocomplete_edd_download',
                'value_label_resolver' => function ( $id ) {
                    $title = get_the_title( (int) $id );
                    return $title !== '' ? $title : '#' . (int) $id;
                },
                'available'  => fn() => function_exists( 'edd_has_user_purchased' ) && ( class_exists( 'Easy_Digital_Downloads' ) || function_exists( 'EDD' ) ),
                'evaluator'  => function ( $value, WP_User $user ) {
                    if ( ! function_exists( 'edd_has_user_purchased' ) ) {
                        return false;
                    }
                    try {
                        return (bool) edd_has_user_purchased( (int) $user->ID, (int) $value );
                    } catch ( \Throwable $e ) {
                        return false;
                    }
                },
            ],

            // ── Integration Batch 1 ───────────────────────────────────────

            'learnpress_course' => [
                'label'      => __( 'LearnPress: Course Enrolled', 'lmscrafter-user-menu-redirects' ),
                'group'      => 'lms',
                'brand'      => [ 'logo' => 'learnpress.png' ],
                'value_type' => 'autocomplete_course_learnpress',
                'value_label_resolver' => fn( $id ) => get_the_title( (int) $id ) ?: '#' . (int) $id,
                'available'  => fn() => function_exists( 'learn_press_get_course' )
                                       || class_exists( 'LearnPress' )
                                       || defined( 'LEARNPRESS_VERSION' ),
                'evaluator'  => function ( $value, WP_User $user ) {
                    try {
                        $course_id = (int) $value;
                        if ( $course_id <= 0 ) {
                            return false;
                        }
                        if ( function_exists( 'learn_press_user_has_enrolled_course' ) ) {
                            return (bool) learn_press_user_has_enrolled_course( $user->ID, $course_id );
                        }
                        if ( function_exists( 'learn_press_get_user' ) ) {
                            $lp_user = learn_press_get_user( $user->ID );
                            if ( $lp_user && method_exists( $lp_user, 'has_enrolled_course' ) ) {
                                return (bool) $lp_user->has_enrolled_course( $course_id );
                            }
                            if ( $lp_user && method_exists( $lp_user, 'has_course_status' ) ) {
                                return in_array( $lp_user->has_course_status( $course_id ), [ 'enrolled', 'finished' ], true );
                            }
                        }
                    } catch ( \Throwable $e ) {
                        return false;
                    }
                    return false;
                },
            ],

            'um_role' => [
                'label'      => __( 'Ultimate Member: Role', 'lmscrafter-user-menu-redirects' ),
                'group'      => 'membership',
                // No public brand-asset permission was found; use the name only.
                'brand'      => [ 'name_only' => true ],
                'value_type' => 'select',
                'value_options' => function () {
                    if ( ! function_exists( 'UM' ) ) {
                        return [];
                    }
                    try {
                        $um = UM();
                        if ( ! is_object( $um ) || ! is_callable( [ $um, 'roles' ] ) ) {
                            return [];
                        }
                        $role_service = $um->roles();
                        if ( ! is_object( $role_service ) || ! is_callable( [ $role_service, 'get_roles' ] ) ) {
                            return [];
                        }
                        // UM exposes both its custom roles and WordPress roles as slug => name.
                        $roles = $role_service->get_roles();
                        if ( ! is_array( $roles ) ) {
                            return [];
                        }
                        $out = [];
                        foreach ( $roles as $slug => $label ) {
                            if ( ! is_string( $slug ) || '' === $slug || ! is_string( $label ) ) {
                                continue;
                            }
                            $out[ $slug ] = '' !== $label ? $label : $slug;
                        }
                        return $out;
                    } catch ( \Throwable $e ) {
                        return [];
                    }
                },
                'available'  => fn() => function_exists( 'UM' ) || class_exists( 'um\core\Roles' ) || defined( 'UM_VERSION' ),
                'evaluator'  => function ( $value, WP_User $user ) {
                    if ( $value === '' ) {
                        return false;
                    }
                    try {
                        // UM custom roles use the um_ prefix in the WordPress user roles array.
                        $slug   = (string) $value;
                        $needle = strpos( $slug, 'um_' ) === 0 ? $slug : 'um_' . $slug;
                        if ( in_array( $needle, (array) $user->roles, true ) ) {
                            return true;
                        }
                        if ( in_array( $slug, (array) $user->roles, true ) ) {
                            return true;
                        }
                        if ( function_exists( 'UM' ) ) {
                            $um_user = UM()->user();
                            if ( $um_user && method_exists( $um_user, 'set' ) ) {
                                $um_user->set( $user->ID );
                                if ( method_exists( $um_user, 'get_role' ) ) {
                                    $current = (string) $um_user->get_role();
                                    if ( $current === $slug || $current === $needle ) {
                                        return true;
                                    }
                                }
                            }
                        }
                    } catch ( \Throwable $e ) {
                        return false;
                    }
                    return false;
                },
            ],

            'wishlist_level' => [
                'label'      => __( 'WishList Member: Level', 'lmscrafter-user-menu-redirects' ),
                'group'      => 'membership',
                'brand'      => [ 'logo' => 'wishlist-member.png' ],
                'value_type' => 'select',
                'value_options' => function () {
                    if ( ! function_exists( 'wlmapi_get_levels' ) ) {
                        return [];
                    }
                    try {
                        $resp = wlmapi_get_levels();
                        $out  = [];
                        if ( is_array( $resp ) && isset( $resp['levels']['level'] ) && is_array( $resp['levels']['level'] ) ) {
                            foreach ( $resp['levels']['level'] as $lvl ) {
                                if ( isset( $lvl['id'], $lvl['name'] ) ) {
                                    $out[ (string) $lvl['id'] ] = $lvl['name'];
                                }
                            }
                        }
                        return $out;
                    } catch ( \Throwable $e ) {
                        return [];
                    }
                },
                'available'  => fn() => function_exists( 'wlmapi_get_levels' ) || class_exists( 'WLMAPI' ) || defined( 'WLM_PLUGIN_DIR' ),
                'evaluator'  => function ( $value, WP_User $user ) {
                    if ( $value === '' ) {
                        return false;
                    }
                    try {
                        $level_id = (int) $value;
                        // Preferred: official "is user in level" helper.
                        if ( function_exists( 'wlmapi_is_user_a_member_of_level' ) ) {
                            return (bool) wlmapi_is_user_a_member_of_level( $level_id, $user->ID );
                        }
                        if ( function_exists( 'wlmapi_get_member_levels' ) ) {
                            $resp = wlmapi_get_member_levels( $user->ID );
                            if ( is_array( $resp ) && isset( $resp['member_levels']['levels']['level'] ) ) {
                                foreach ( (array) $resp['member_levels']['levels']['level'] as $lvl ) {
                                    if ( (int) ( $lvl['id'] ?? 0 ) === $level_id ) {
                                        return true;
                                    }
                                }
                            }
                        }
                    } catch ( \Throwable $e ) {
                        return false;
                    }
                    return false;
                },
            ],

            'membermouse_membership' => [
                'label'      => __( 'MemberMouse: Membership Level', 'lmscrafter-user-menu-redirects' ),
                'group'      => 'membership',
                // MemberMouse does not grant logo-use rights in its public terms.
                'brand'      => [ 'name_only' => true ],
                'value_type' => 'select',
                'value_options' => function () {
                    if ( ! class_exists( 'MM_MembershipLevel' ) ) {
                        return [];
                    }
                    try {
                        $out = [];
                        if ( method_exists( 'MM_MembershipLevel', 'getMembershipLevels' ) ) {
                            $levels = \MM_MembershipLevel::getMembershipLevels( true, false );
                            foreach ( (array) $levels as $lvl ) {
                                $id   = is_object( $lvl ) && method_exists( $lvl, 'getId' )   ? $lvl->getId()   : ( $lvl->id   ?? null );
                                $name = is_object( $lvl ) && method_exists( $lvl, 'getName' ) ? $lvl->getName() : ( $lvl->name ?? null );
                                if ( $id !== null && $name !== null ) {
                                    $out[ (string) $id ] = (string) $name;
                                }
                            }
                        }
                        return $out;
                    } catch ( \Throwable $e ) {
                        return [];
                    }
                },
                'available'  => fn() => class_exists( 'MM_MembershipLevel' ) || defined( 'MM_PLUGIN_NAME' ) || function_exists( 'mm_member_data' ),
                'evaluator'  => function ( $value, WP_User $user ) {
                    if ( $value === '' ) {
                        return false;
                    }
                    try {
                        $level_id = (int) $value;
                        if ( function_exists( 'mm_member_data' ) ) {
                            $current = mm_member_data( [ 'name' => 'membershipLevel', 'user_id' => $user->ID ] );
                            if ( (int) $current === $level_id ) {
                                return true;
                            }
                        }
                        // Multi-level (bundles) check, where available.
                        if ( class_exists( 'MM_CorePlus' ) && method_exists( 'MM_CorePlus', 'getInstance' ) ) {
                            $cp = \MM_CorePlus::getInstance();
                            if ( $cp && method_exists( $cp, 'isActiveMember' ) ) {
                                return (bool) $cp->isActiveMember( $user->ID, $level_id );
                            }
                        }
                    } catch ( \Throwable $e ) {
                        return false;
                    }
                    return false;
                },
            ],

            'profilepress_plan' => [
                'label'      => __( 'ProfilePress: Membership Plan', 'lmscrafter-user-menu-redirects' ),
                'group'      => 'membership',
                // No public brand-asset permission was found; use the name only.
                'brand'      => [ 'name_only' => true ],
                'value_type' => 'select',
                'value_options' => function () {
                    if ( ! function_exists( 'ppress_get_plans' ) && ! class_exists( 'ProfilePress\\Core\\Membership\\Models\\PlanFactory' ) ) {
                        return [];
                    }
                    try {
                        $out = [];
                        if ( function_exists( 'ppress_get_plans' ) ) {
                            foreach ( (array) ppress_get_plans() as $plan ) {
                                $id   = is_object( $plan ) ? ( $plan->id   ?? null ) : null;
                                $name = is_object( $plan ) ? ( $plan->name ?? null ) : null;
                                if ( $id !== null && $name !== null ) {
                                    $out[ (string) $id ] = (string) $name;
                                }
                            }
                        }
                        return $out;
                    } catch ( \Throwable $e ) {
                        return [];
                    }
                },
                'available'  => fn() => function_exists( 'ppress_get_plans' ) || defined( 'PPRESS_VERSION_NUMBER' ) || class_exists( 'ProfilePress\\Core\\ProfilePress' ),
                'evaluator'  => function ( $value, WP_User $user ) {
                    if ( $value === '' ) {
                        return false;
                    }
                    try {
                        $plan_id = (int) $value;
                        if ( function_exists( 'ppress_get_customer_subscriptions' ) ) {
                            $subs = ppress_get_customer_subscriptions( $user->ID );
                            foreach ( (array) $subs as $sub ) {
                                $sub_plan_id = is_object( $sub ) ? ( $sub->plan_id ?? null ) : null;
                                $is_active   = is_object( $sub ) && method_exists( $sub, 'is_active' ) ? $sub->is_active() : true;
                                if ( (int) $sub_plan_id === $plan_id && $is_active ) {
                                    return true;
                                }
                            }
                        }
                    } catch ( \Throwable $e ) {
                        return false;
                    }
                    return false;
                },
            ],

            // ── Integration Batch 2: form-login bridges ───────────────────
            // These have no rule evaluator — they hook the form plugin's own
            // post-login redirect filter and re-route it through the resolver.
            // is_bridge=true hides them from the Add/Edit Rule condition dropdown.

            'bridge_gravity_forms' => [
                'label'      => __( 'Gravity Forms: Login form bridge', 'lmscrafter-user-menu-redirects' ),
                'group'      => 'forms',
                'is_bridge'  => true,
                'brand'      => [ 'logo' => 'gravity-forms.svg' ],
                'available'  => fn() => class_exists( 'LMSC_RSUM_Form_Bridges' ) && LMSC_RSUM_Form_Bridges::has_gravity_forms() && LMSC_RSUM_Form_Bridges::has_gravity_user_registration(),
            ],

            'bridge_wpforms' => [
                'label'      => __( 'WPForms: Login form bridge', 'lmscrafter-user-menu-redirects' ),
                'group'      => 'forms',
                'is_bridge'  => true,
                'brand'      => [ 'logo' => 'wpforms.svg' ],
                'available'  => fn() => class_exists( 'LMSC_RSUM_Form_Bridges' ) && LMSC_RSUM_Form_Bridges::has_wpforms() && LMSC_RSUM_Form_Bridges::has_wpforms_user_registration(),
            ],

            'bridge_elementor_login' => [
                'label'      => __( 'Elementor Pro: Login widget bridge', 'lmscrafter-user-menu-redirects' ),
                'group'      => 'forms',
                'is_bridge'  => true,
                // Elementor requires written permission for logo use.
                'brand'      => [ 'name_only' => true ],
                'available'  => fn() => class_exists( 'LMSC_RSUM_Form_Bridges' ) && LMSC_RSUM_Form_Bridges::has_elementor_pro(),
            ],
        ];
    }
}
