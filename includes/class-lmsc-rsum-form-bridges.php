<?php
/**
 * Login forms of other plugins.
 *
 * Some plugins sign people in through their own form and never run the
 * standard `login_redirect` filter. This class lists those forms in one place,
 * so redirect rules, the first-login page, and the activity log treat every
 * form the same way.
 *
 * Forms that post to wp-login.php or run `login_redirect` themselves need no
 * entry here: LearnDash, Paid Memberships Pro, ProfilePress, and the Elementor
 * Pro Login widget.
 *
 * @package LMSCRSUMRedirection
 * @since   5.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class LMSC_RSUM_Form_Bridges {

    /**
     * Filters that receive a form's destination after login:
     * hook => [ source, position of the user (object or ID) in its arguments ].
     *
     * @since 5.6.1
     */
    public const LOGIN_FILTERS = [
        'woocommerce_login_redirect'                       => [ 'woocommerce', 1 ],
        'mepr_process_login_redirect_url'                  => [ 'memberpress', 1 ],
        'lifterlms_login_redirect'                         => [ 'lifterlms', 1 ],
        'learn-press/login-redirect'                       => [ 'learnpress', 1 ],
        'rcp_login_redirect_url'                           => [ 'restrict-content', 1 ],
        'edd_login_redirect'                               => [ 'edd', 1 ],
        'gform_user_registration_login_redirect_url'       => [ 'gravity-forms', 1 ],
        'wpforms_user_registration_process_login_redirect' => [ 'wpforms', 2 ],
        'user_registration_login_redirect'                 => [ 'user-registration', 1 ],
        'wpum_redirect_after_login'                        => [ 'wp-user-manager', 1 ],
        'wpuf_login_redirect'                              => [ 'wp-user-frontend', 1 ],
        'lmsc_rsum_tutor_login_redirect'                   => [ 'tutorlms', 1 ],
        'lmsc_rsum_um_login_redirect'                      => [ 'ultimate-member', 1 ],
    ];

    /**
     * Forms that redirect without a filter. Each of these actions runs right
     * before the redirect and passes the user ID first. The value is the
     * filter from the list above that this class runs in their place.
     *
     * @since 5.6.1
     */
    private const LOGIN_ACTIONS = [
        'tutor_after_login_success'   => 'lmsc_rsum_tutor_login_redirect',
        'um_on_login_before_redirect' => 'lmsc_rsum_um_login_redirect',
    ];

    public function init(): void {
        foreach ( array_keys( self::LOGIN_ACTIONS ) as $action ) {
            add_action( $action, [ $this, 'filter_next_redirect' ] );
        }

        // Easy Digital Downloads stops checking the submitted address as soon
        // as this filter is used, so the check is done here instead.
        add_filter( 'edd_login_redirect', [ $this, 'validate_destination' ], PHP_INT_MAX );
    }

    /**
     * Run the missing login filter on the redirect that follows.
     *
     * @since 5.6.1
     * @param int $user_id Signed-in user.
     */
    public function filter_next_redirect( $user_id ): void {
        $hook   = self::LOGIN_ACTIONS[ current_action() ];
        $filter = static function ( $location ) use ( &$filter, $hook, $user_id ) {
            remove_filter( 'wp_redirect', $filter );
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- Prefixed in LOGIN_ACTIONS.
            return apply_filters( $hook, $location, $user_id );
        };
        add_filter( 'wp_redirect', $filter );
    }

    /** Keep a submitted address on an allowed domain. */
    public function validate_destination( $url ): string {
        return wp_validate_redirect( (string) $url, home_url( '/' ) );
    }

    /** Name of the login form whose filter is running, or an empty string. */
    public static function get_current_source(): string {
        return self::LOGIN_FILTERS[ (string) current_filter() ][0] ?? '';
    }

    /**
     * The user who signed in, read from the arguments of the running filter.
     *
     * @param array<int,mixed> $args Every argument of the filter, destination first.
     */
    public static function get_current_user( array $args ): ?WP_User {
        $position = self::LOGIN_FILTERS[ (string) current_filter() ][1] ?? 1;
        $user     = $args[ $position ] ?? null;
        if ( is_numeric( $user ) && (int) $user > 0 ) {
            $user = get_user_by( 'id', (int) $user );
        }
        return $user instanceof WP_User && $user->ID > 0 ? $user : null;
    }

    /* ── Detection helpers (non-loading) ─────────────────────────────── */

    public static function has_gravity_forms(): bool {
        return class_exists( 'GFCommon' ) || class_exists( 'GFAPI' ) || defined( 'GF_MIN_WP_VERSION' );
    }

    public static function has_gravity_user_registration(): bool {
        return class_exists( 'GF_User_Registration' )
            || class_exists( 'GFUser' )
            || defined( 'GF_USER_REGISTRATION_VERSION' );
    }

    public static function has_wpforms(): bool {
        return defined( 'WPFORMS_VERSION' )
            || function_exists( 'wpforms' )
            || class_exists( '\\WPForms\\WPForms' );
    }

    public static function has_wpforms_user_registration(): bool {
        return class_exists( '\\WPFormsUserRegistration\\Plugin' )
            || defined( 'WPFORMS_USER_REGISTRATION_VERSION' );
    }

    /** User Registration & Membership by WPEverest. */
    public static function has_user_registration(): bool {
        return defined( 'UR_VERSION' );
    }

    public static function has_wp_user_manager(): bool {
        return defined( 'WPUM_VERSION' );
    }

    public static function has_wp_user_frontend(): bool {
        return defined( 'WPUF_VERSION' );
    }

    /** Runs the standard login filter, so it needs no hook of its own. */
    public static function has_theme_my_login(): bool {
        return defined( 'THEME_MY_LOGIN_VERSION' );
    }

    public static function has_elementor_pro(): bool {
        return defined( 'ELEMENTOR_PRO_VERSION' )
            || class_exists( '\\ElementorPro\\Plugin' );
    }
}
