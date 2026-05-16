<?php
/**
 * Rule Resolver — registers v5 unified-rule condition types and hooks
 * the WordPress login/logout redirect filters at priority 100 (AFTER the
 * existing v4 chain at priority 99). If no v5 rules match, the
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

    /** @var array<string, array<string,mixed>>|null memoised registry */
    private ?array $types = null;

    /**
     * Register filter hooks. Called from Core during plugin init.
     */
    public function init(): void {
        // Run AFTER the v4 priority-99 chain so v5 always gets the last word.
        add_filter( 'login_redirect',           [ $this, 'filter_login_redirect' ], 100, 3 );
        add_filter( 'logout_redirect',          [ $this, 'filter_logout_redirect' ], 100, 3 );
        // Bridges — same priority — for WC and MemberPress login flows.
        add_filter( 'woocommerce_login_redirect',         [ $this, 'filter_wc_login_redirect' ], 100, 2 );
        add_filter( 'mepr_process_login_redirect_url',    [ $this, 'filter_wc_login_redirect' ], 100, 2 );
    }

    /* ── Public hooks ─────────────────────────────────────────────────── */

    public function filter_login_redirect( $redirect_to = '', $request = '', $user = null ): string {
        return $this->resolve( 'login', (string) $redirect_to, $user );
    }

    public function filter_logout_redirect( $redirect_to = '', $request = '', $user = null ): string {
        return $this->resolve( 'logout', (string) $redirect_to, $user );
    }

    /**
     * WooCommerce + MemberPress bridges share a 2-arg signature ($redirect, $user).
     */
    public function filter_wc_login_redirect( $redirect = '', $user = null ): string {
        return $this->resolve( 'login', (string) $redirect, $user );
    }

    /* ── Resolution core ──────────────────────────────────────────────── */

    /**
     * Walk enabled rules; return the first matching URL or $fallback.
     *
     * @param 'login'|'logout' $direction
     * @param string           $fallback
     * @param mixed            $user
     */
    private function resolve( string $direction, string $fallback, $user ): string {
        if ( ! ( $user instanceof WP_User ) ) {
            return $fallback;
        }
        $url_key = $direction === 'logout' ? 'logout_url' : 'login_url';
        $rules   = LMSC_RSUM_Rules_Repository::get_enabled_ordered();
        if ( empty( $rules ) ) {
            return $fallback;
        }

        $types = $this->get_types();

        foreach ( $rules as $rule ) {
            $url = (string) ( $rule[ $url_key ] ?? '' );
            if ( $url === '' ) {
                // Rule has no URL for this direction — skip it.
                continue;
            }
            $type_slug = (string) ( $rule['condition_type'] ?? '' );
            if ( ! isset( $types[ $type_slug ] ) ) {
                continue;
            }
            $type = $types[ $type_slug ];

            // Skip if the integration this type belongs to isn't loaded.
            if ( isset( $type['available'] ) && ! call_user_func( $type['available'] ) ) {
                continue;
            }

            try {
                $matched = (bool) call_user_func(
                    $type['evaluator'],
                    $rule['condition_value'] ?? '',
                    $user,
                    $rule
                );
            } catch ( \Throwable $e ) {
                // Defensive: a buggy third-party plugin should never crash login.
                $matched = false;
            }
            if ( ! $matched ) {
                continue;
            }

            $url = $this->process_placeholders( $url, $user );
            return wp_validate_redirect( esc_url_raw( $url ), $fallback );
        }

        return $fallback;
    }

    /**
     * Built-in placeholder expansion. Mirrors the v4 set so URLs are
     * interchangeable between v4 settings and v5 rules.
     */
    private function process_placeholders( string $url, WP_User $user ): string {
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
        return str_replace(
            array_keys( $replacements ),
            array_map( 'rawurlencode', array_values( $replacements ) ),
            $url
        );
    }

    /* ── Condition type registry ──────────────────────────────────────── */

    /**
     * Return the (possibly filtered) condition-type registry.
     *
     * @return array<string, array<string,mixed>>
     */
    public function get_types(): array {
        if ( $this->types === null ) {
            $types = $this->built_in_types();
            /**
             * Filter the condition-type registry.
             *
             * Add-ons may register new types here. Each entry MUST provide:
             *  - label      (string)
             *  - evaluator  (callable(value, WP_User, rule): bool)
             * And SHOULD provide:
             *  - available  (callable(): bool)  — gates UI visibility too
             *  - value_type (string)            — 'none' | 'text' | 'email' | 'select' |
             *                                      'autocomplete_user' | 'autocomplete_product' |
             *                                      'autocomplete_course_ld' | 'autocomplete_course'
             *  - value_options (callable(): array<value,label>)  — for select
             *
             * @since 4.2.0
             */
            $this->types = apply_filters( 'lmsc_rsum_condition_types', $types );
        }
        return $this->types;
    }

    /**
     * Bust the memoised registry — useful in tests.
     */
    public function flush_types_cache(): void {
        $this->types = null;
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
                'evaluator'  => function ( $value, WP_User $user ) {
                    $first = get_user_meta( $user->ID, 'lmsc_rsum_first_login', true );
                    if ( empty( $first ) ) {
                        // Mark first login so this only fires once per user (matches v4 behaviour).
                        update_user_meta( $user->ID, 'lmsc_rsum_first_login', time() );
                        return true;
                    }
                    return false;
                },
            ],

            'wc_product' => [
                'label'      => __( 'WooCommerce: Product Purchased', 'lmscrafter-user-menu-redirects' ),
                'group'      => 'ecommerce',
                'brand'      => [ 'color' => '#7B5BA8', 'initials' => 'WC' ],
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
                'label'      => __( 'LearnDash: Course Enrolled', 'lmscrafter-user-menu-redirects' ),
                'group'      => 'lms',
                'brand'      => [ 'color' => '#ed6638', 'initials' => 'LD' ],
                'value_type' => 'autocomplete_course_ld',
                'value_label_resolver' => fn( $id ) => get_the_title( (int) $id ) ?: '#' . (int) $id,
                'available'  => fn() => class_exists( 'SFWD_LMS' ),
                'evaluator'  => fn( $value, WP_User $user ) =>
                    function_exists( 'sfwd_lms_has_access' ) && sfwd_lms_has_access( (int) $value, $user->ID ),
            ],

            'learndash_group' => [
                'label'      => __( 'LearnDash: Group Member', 'lmscrafter-user-menu-redirects' ),
                'group'      => 'lms',
                'brand'      => [ 'color' => '#ed6638', 'initials' => 'LDG' ],
                'value_type' => 'autocomplete_course_ld',
                'value_label_resolver' => fn( $id ) => get_the_title( (int) $id ) ?: '#' . (int) $id,
                'available'  => fn() => class_exists( 'SFWD_LMS' ) && function_exists( 'learndash_is_user_in_group' ),
                'evaluator'  => fn( $value, WP_User $user ) =>
                    learndash_is_user_in_group( $user->ID, (int) $value ),
            ],

            'lifterlms_course' => [
                'label'      => __( 'LifterLMS: Course Enrolled', 'lmscrafter-user-menu-redirects' ),
                'group'      => 'lms',
                'brand'      => [ 'color' => '#2295ff', 'initials' => 'LL' ],
                'value_type' => 'autocomplete_course',
                'value_label_resolver' => fn( $id ) => get_the_title( (int) $id ) ?: '#' . (int) $id,
                'available'  => fn() => class_exists( 'LifterLMS' ),
                'evaluator'  => fn( $value, WP_User $user ) =>
                    function_exists( 'llms_is_user_enrolled' ) && llms_is_user_enrolled( $user->ID, (int) $value ),
            ],

            'tutorlms_course' => [
                'label'      => __( 'TutorLMS: Course Enrolled', 'lmscrafter-user-menu-redirects' ),
                'group'      => 'lms',
                'brand'      => [ 'color' => '#cd5a59', 'initials' => 'TL' ],
                'value_type' => 'autocomplete_course',
                'value_label_resolver' => fn( $id ) => get_the_title( (int) $id ) ?: '#' . (int) $id,
                'available'  => fn() => function_exists( 'tutor_utils' ),
                'evaluator'  => fn( $value, WP_User $user ) =>
                    tutor_utils()->is_enrolled( (int) $value, $user->ID ),
            ],

            'memberpress' => [
                'label'      => __( 'MemberPress: Membership Active', 'lmscrafter-user-menu-redirects' ),
                'group'      => 'membership',
                'brand'      => [ 'color' => '#2178c5', 'initials' => 'MP' ],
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
                'brand'      => [ 'color' => '#2596be', 'initials' => 'PMP' ],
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
                'brand'      => [ 'color' => '#7B5BA8', 'initials' => 'WCM' ],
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
                'brand'      => [ 'color' => '#2196f3', 'initials' => 'RCP' ],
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
                'brand'      => [ 'color' => '#2476c2', 'initials' => 'EDD' ],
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
                'brand'      => [ 'color' => '#f2a830', 'initials' => 'LP' ],
                'value_type' => 'autocomplete_course',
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
                'brand'      => [ 'color' => '#4a5670', 'initials' => 'UM' ],
                'value_type' => 'select',
                'value_options' => function () {
                    if ( ! function_exists( 'UM' ) && ! class_exists( 'um\core\Roles' ) ) {
                        return [];
                    }
                    try {
                        $out  = [];
                        // UM stores its custom-role data in posts of type `um_role` (slug stored in post_name).
                        $posts = get_posts( [
                            'post_type'      => 'um_role',
                            'post_status'    => 'publish',
                            'posts_per_page' => 100,
                            'orderby'        => 'title',
                            'order'          => 'ASC',
                        ] );
                        foreach ( $posts as $p ) {
                            $slug = (string) $p->post_name;
                            if ( $slug === '' ) continue;
                            $out[ $slug ] = $p->post_title !== '' ? $p->post_title : $slug;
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
                        // UM stores assigned role(s) in user_meta `role_X` and in WP roles array prefixed `um_`.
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
                'brand'      => [ 'color' => '#e74c3c', 'initials' => 'WL' ],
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
                'brand'      => [ 'color' => '#5b9bd5', 'initials' => 'MM' ],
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
                'brand'      => [ 'color' => '#2271b1', 'initials' => 'PP' ],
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
                'brand'      => [ 'color' => '#f15a29', 'initials' => 'GF' ],
                'available'  => fn() => class_exists( 'LMSC_RSUM_Form_Bridges' ) && LMSC_RSUM_Form_Bridges::has_gravity_forms(),
            ],

            'bridge_wpforms' => [
                'label'      => __( 'WPForms: Login form bridge', 'lmscrafter-user-menu-redirects' ),
                'group'      => 'forms',
                'is_bridge'  => true,
                'brand'      => [ 'color' => '#e27730', 'initials' => 'WPF' ],
                'available'  => fn() => class_exists( 'LMSC_RSUM_Form_Bridges' ) && LMSC_RSUM_Form_Bridges::has_wpforms(),
            ],

            'bridge_elementor_login' => [
                'label'      => __( 'Elementor Pro: Login widget bridge', 'lmscrafter-user-menu-redirects' ),
                'group'      => 'forms',
                'is_bridge'  => true,
                'brand'      => [ 'color' => '#92003b', 'initials' => 'EL' ],
                'available'  => fn() => class_exists( 'LMSC_RSUM_Form_Bridges' ) && LMSC_RSUM_Form_Bridges::has_elementor_pro(),
            ],
        ];
    }
}
