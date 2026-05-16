<?php
/**
 * Form-login bridges.
 *
 * Some form plugins perform a login through their own controller and apply
 * their own "redirect after login" URL — bypassing the standard
 * `login_redirect` filter. This class re-routes that URL through the
 * existing v5 rule resolver so unified rules apply consistently no matter
 * which form a user signed in through.
 *
 * Plugins covered (all detection is non-loading and every hook is gated
 * on the plugin actually being present):
 *
 *   • Gravity Forms + User Registration add-on
 *   • WPForms + User Registration add-on
 *   • Elementor Pro Login widget (uses standard wp_signon → already covered
 *     by our priority-100 `login_redirect` filter; we only register a
 *     defensive fallback if the widget ever surfaces its own filter)
 *
 * @package LMSCRSUMRedirection
 * @since   5.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class LMSC_RSUM_Form_Bridges {

    private LMSC_RSUM_Rule_Resolver $resolver;

    public function __construct( LMSC_RSUM_Rule_Resolver $resolver ) {
        $this->resolver = $resolver;
    }

    public function init(): void {
        // Gravity Forms — User Registration add-on (login feed)
        if ( self::has_gravity_forms() ) {
            // Documented in the User Registration add-on; safe no-op if absent.
            add_filter( 'gform_login_redirect_url', [ $this, 'gf_login_redirect' ], 100, 4 );
            // Some versions use a different name — register both, harmless if neither fires.
            add_filter( 'gform_login_redirect',     [ $this, 'gf_login_redirect' ], 100, 4 );
        }

        // WPForms — User Registration add-on
        if ( self::has_wpforms() ) {
            add_filter( 'wpforms_user_registration_process_login_redirect', [ $this, 'wpforms_login_redirect' ], 100, 3 );
            add_filter( 'wpforms_user_registration_email_user_activation_url',   [ $this, 'wpforms_passthrough_url' ], 100 );
        }

        // Elementor Pro — Login widget
        // Most Elementor login flows go through wp_signon() → standard `login_redirect`
        // filter (already at priority 100). This filter is registered defensively in
        // case the Login widget surfaces its own redirect override in a future build.
        if ( self::has_elementor_pro() ) {
            add_filter( 'elementor_pro/forms/login/redirect_url', [ $this, 'elementor_login_redirect' ], 100, 2 );
        }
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

    public static function has_elementor_pro(): bool {
        return defined( 'ELEMENTOR_PRO_VERSION' )
            || class_exists( '\\ElementorPro\\Plugin' );
    }

    /* ── Bridge callbacks ─────────────────────────────────────────────── */

    /**
     * Gravity Forms login feed redirect.
     * Signature varies between versions ($url, $url) or ($url, $form, $feed, $user).
     * We accept all four and ignore extras.
     */
    public function gf_login_redirect( $redirect_url, $arg2 = null, $arg3 = null, $arg4 = null ): string {
        $user = $this->extract_user_from_args( [ $arg2, $arg3, $arg4 ] );
        return $this->apply_v5_resolver( (string) $redirect_url, $user );
    }

    /**
     * WPForms User Registration login redirect.
     * Signature: ($redirect_url, $form_data, $user_id).
     */
    public function wpforms_login_redirect( $redirect_url, $form_data = null, $user_id = 0 ): string {
        $user = $user_id > 0 ? get_user_by( 'id', (int) $user_id ) : null;
        return $this->apply_v5_resolver( (string) $redirect_url, $user );
    }

    /** Some WPForms paths run a URL through a "passthrough" filter — keep as-is. */
    public function wpforms_passthrough_url( $url ) {
        return $url;
    }

    /**
     * Elementor Pro Login widget redirect.
     * Signature: ($redirect_url, $record).
     */
    public function elementor_login_redirect( $redirect_url, $record = null ): string {
        return $this->apply_v5_resolver( (string) $redirect_url, wp_get_current_user() );
    }

    /* ── Core: run the URL through v5 resolver ─────────────────────────── */

    /**
     * @param string         $current_url
     * @param mixed          $user
     */
    private function apply_v5_resolver( string $current_url, $user ): string {
        if ( ! ( $user instanceof WP_User ) || $user->ID <= 0 ) {
            return $current_url;
        }
        try {
            $resolved = $this->resolver->filter_login_redirect( $current_url, '', $user );
            return is_string( $resolved ) && $resolved !== '' ? $resolved : $current_url;
        } catch ( \Throwable $e ) {
            return $current_url;
        }
    }

    /** Find a WP_User instance somewhere in a mixed args list. */
    private function extract_user_from_args( array $args ): ?WP_User {
        foreach ( $args as $a ) {
            if ( $a instanceof WP_User ) {
                return $a;
            }
        }
        $current = wp_get_current_user();
        return ( $current instanceof WP_User && $current->ID > 0 ) ? $current : null;
    }
}
