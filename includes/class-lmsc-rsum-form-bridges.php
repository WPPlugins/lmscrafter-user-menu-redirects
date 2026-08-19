<?php
/**
 * Form-login bridges.
 *
 * Some form plugins perform a login through their own controller and apply
 * their own "redirect after login" URL — bypassing the standard
 * `login_redirect` filter. This class re-routes that URL through the
 * existing v5 rule resolver so unified rules apply to supported login forms.
 *
 * Plugins covered (all detection is non-loading and every hook is gated
 * on the plugin actually being present):
 *
 *   • Gravity Forms + User Registration add-on
 *   • WPForms + User Registration add-on
 *   • Elementor Pro Login widget uses standard wp_signon and is already
 *     covered by the canonical WordPress `login_redirect` filter.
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
        // Register unconditionally so plugin load order cannot suppress a
        // bridge. These callbacks are inert unless the other plugin fires its
        // documented filter.
        add_filter( 'gform_user_registration_login_redirect_url', [ $this, 'gf_login_redirect' ], LMSC_RSUM_Rule_Resolver::RUNTIME_PRIORITY, 2 );
        add_filter( 'gform_user_registration_login_redirect_url', [ $this, 'gf_finalize_login_redirect' ], PHP_INT_MAX, 2 );

        add_filter( 'wpforms_user_registration_process_login_redirect', [ $this, 'wpforms_login_redirect' ], LMSC_RSUM_Rule_Resolver::RUNTIME_PRIORITY, 3 );
        add_filter( 'wpforms_user_registration_process_login_redirect', [ $this, 'wpforms_finalize_login_redirect' ], PHP_INT_MAX, 3 );

        // Elementor Pro Login uses wp_signon() and WordPress's standard
        // login_redirect filter, already covered by the canonical resolver.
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
     * Signature: ($login_redirect, $sign_on_user).
     */
    public function gf_login_redirect( $redirect_url, $sign_on = null ): string {
        return $this->apply_v5_resolver( (string) $redirect_url, $sign_on, 'gravity-forms' );
    }

    /**
     * WPForms User Registration login redirect.
     * Signature: ($redirect_url, $form_data, $user_id).
     */
    public function wpforms_login_redirect( $redirect_url, $form_data = null, $user_id = 0 ): string {
        $user = $user_id > 0 ? get_user_by( 'id', (int) $user_id ) : null;
        return $this->apply_v5_resolver( (string) $redirect_url, $user, 'wpforms' );
    }

    /** Commit a Gravity Forms decision only after the final URL is known. */
    public function gf_finalize_login_redirect( $redirect_url, $sign_on = null ): string {
        return $this->finalize_v5_resolver( (string) $redirect_url, $sign_on, 'gravity-forms' );
    }

    /** Commit a WPForms decision only after the final URL is known. */
    public function wpforms_finalize_login_redirect( $redirect_url, $form_data = null, $user_id = 0 ): string {
        $user = $user_id > 0 ? get_user_by( 'id', (int) $user_id ) : null;
        return $this->finalize_v5_resolver( (string) $redirect_url, $user, 'wpforms' );
    }

    /* ── Core: run the URL through v5 resolver ─────────────────────────── */

    /**
     * @param string         $current_url
     * @param mixed          $user
     * @param string         $source
     */
    private function apply_v5_resolver( string $current_url, $user, string $source ): string {
        if ( ! ( $user instanceof WP_User ) || $user->ID <= 0 ) {
            return $current_url;
        }
        try {
            $resolved = $this->resolver->resolve_deferred( 'login', $current_url, $user, $source );
            return is_string( $resolved ) && $resolved !== '' ? $resolved : $current_url;
        } catch ( \Throwable $e ) {
            return $current_url;
        }
    }

    /** Commit a deferred form decision when its URL survived later filters. */
    private function finalize_v5_resolver( string $current_url, $user, string $source ): string {
        if ( ! ( $user instanceof WP_User ) || $user->ID <= 0 ) {
            return $current_url;
        }
        try {
            return $this->resolver->finalize_deferred( 'login', $current_url, $user, $source );
        } catch ( \Throwable $e ) {
            return $current_url;
        }
    }

}
