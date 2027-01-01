<?php
/**
 * Smart navigation destination resolver.
 *
 * Keeps the URLs shown in Settings aligned with the URLs used by classic
 * menus, Navigation blocks, and shortcodes.
 *
 * @package LMSCRSUMRedirection
 * @since   5.5.1
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Resolve the pages opened by the plugin's smart navigation items.
 *
 * @since 5.5.1
 */
final class LMSC_RSUM_Navigation_Destinations {

    /** @var array<string,mixed> */
    private array $options;

    /**
     * @param array<string,mixed> $options Plugin options.
     */
    public function __construct( array $options ) {
        $this->options = $options;
    }

    /**
     * Resolve the page that opens before login.
     *
     * Only an explicit menu/shortcode redirect is placed in redirect_to.
     * Rules and fallback settings determine the destination after login.
     *
     * @param string $redirect_url Explicit per-link post-login destination.
     * @return array{url:string,source:string,label:string}
     */
    public function login( string $redirect_url = '' ): array {
        $custom_url = esc_url_raw( trim( (string) ( $this->options['login_url'] ?? '' ) ), [ 'http', 'https' ] );

        if ( '' !== $custom_url ) {
            $url = $custom_url;
            if ( '' !== $redirect_url ) {
                // add_query_arg() does not encode values; wp_login_url() does.
                $url = add_query_arg( 'redirect_to', rawurlencode( $redirect_url ), $url );
            }

            return [
                'url'    => $url,
                'source' => 'custom',
                'label'  => __( 'Custom login page', 'lmscrafter-user-menu-redirects' ),
            ];
        }

        return [
            'url'    => wp_login_url( $redirect_url ),
            'source' => 'wordpress',
            'label'  => __( 'WordPress login page', 'lmscrafter-user-menu-redirects' ),
        ];
    }

    /**
     * Resolve the registration page and whether the Register item can run.
     *
     * @return array{url:string,source:string,label:string,available:bool}
     */
    public function registration(): array {
        $custom_url = esc_url_raw( trim( (string) ( $this->options['register_url'] ?? '' ) ), [ 'http', 'https' ] );
        if ( '' !== $custom_url ) {
            return [
                'url'       => $custom_url,
                'source'    => 'custom',
                'label'     => __( 'Custom registration page', 'lmscrafter-user-menu-redirects' ),
                'available' => true,
            ];
        }

        $available = (bool) get_option( 'users_can_register' );
        return [
            'url'       => $available ? wp_registration_url() : '',
            'source'    => $available ? 'wordpress' : 'disabled',
            'label'     => $available
                ? __( 'WordPress registration page', 'lmscrafter-user-menu-redirects' )
                : __( 'WordPress registration is disabled', 'lmscrafter-user-menu-redirects' ),
            'available' => $available,
        ];
    }

    /**
     * Resolve the signed-in user's front-end profile or account page.
     *
     * WordPress has no native front-end profile page. An unconfigured result
     * deliberately stays empty instead of silently sending members to
     * wp-admin/profile.php.
     *
     * @param int|null $user_id User ID, or the current user when omitted.
     * @return array{url:string,source:string,label:string,available:bool}
     */
    public function profile( ?int $user_id = null ): array {
        $user_id    = null === $user_id ? get_current_user_id() : absint( $user_id );
        $custom_url = trim( (string) ( $this->options['profile_url'] ?? '' ) );

        if ( '' !== $custom_url ) {
            return $this->profile_result( $custom_url, 'custom', __( 'Custom profile page', 'lmscrafter-user-menu-redirects' ) );
        }

        if ( function_exists( 'bp_core_get_user_domain' ) ) {
            $url = (string) bp_core_get_user_domain( $user_id );
            if ( '' !== $url ) {
                return $this->profile_result( $url, 'buddypress', __( 'BuddyPress profile', 'lmscrafter-user-menu-redirects' ) );
            }
        }

        if ( function_exists( 'bbp_get_user_profile_url' ) ) {
            $url = (string) bbp_get_user_profile_url( $user_id );
            if ( '' !== $url ) {
                return $this->profile_result( $url, 'bbpress', __( 'bbPress profile', 'lmscrafter-user-menu-redirects' ) );
            }
        }

        if ( class_exists( 'WooCommerce' ) ) {
            $url = $this->published_page_url( absint( get_option( 'woocommerce_myaccount_page_id' ) ) );
            if ( '' !== $url ) {
                return $this->profile_result( $url, 'woocommerce', __( 'WooCommerce My Account', 'lmscrafter-user-menu-redirects' ) );
            }
        }

        if ( class_exists( 'MeprOptions' ) && is_callable( [ 'MeprOptions', 'fetch' ] ) ) {
            $memberpress = MeprOptions::fetch();
            $page_id     = is_object( $memberpress ) && isset( $memberpress->account_page_id )
                ? absint( $memberpress->account_page_id )
                : 0;

            if ( '' !== $this->published_page_url( $page_id ) && is_callable( [ $memberpress, 'account_page_url' ] ) ) {
                $url = (string) $memberpress->account_page_url();
                if ( '' !== $url ) {
                    return $this->profile_result( $url, 'memberpress', __( 'MemberPress Account', 'lmscrafter-user-menu-redirects' ) );
                }
            }
        }

        if ( function_exists( 'llms_get_page_id' ) && function_exists( 'llms_get_page_url' ) ) {
            // LifterLMS returns -1 when no dashboard page is configured.
            $page_id = (int) llms_get_page_id( 'myaccount' );
            if ( $page_id > 0 && '' !== $this->published_page_url( $page_id ) ) {
                $url = (string) llms_get_page_url( 'myaccount' );
                if ( '' !== $url ) {
                    return $this->profile_result( $url, 'lifterlms', __( 'LifterLMS Student Dashboard', 'lmscrafter-user-menu-redirects' ) );
                }
            }
        }

        return [
            'url'       => '',
            'source'    => 'unconfigured',
            'label'     => __( 'No front-end profile page configured', 'lmscrafter-user-menu-redirects' ),
            'available' => false,
        ];
    }

    /**
     * @param string $url    Destination URL.
     * @param string $source Stable source identifier.
     * @param string $label  Human-readable source.
     * @return array{url:string,source:string,label:string,available:bool}
     */
    private function profile_result( string $url, string $source, string $label ): array {
        $url = esc_url_raw( $url, [ 'http', 'https' ] );
        return [
            'url'       => $url,
            'source'    => '' !== $url ? $source : 'unconfigured',
            'label'     => '' !== $url ? $label : __( 'No front-end profile page configured', 'lmscrafter-user-menu-redirects' ),
            'available' => '' !== $url,
        ];
    }

    /**
     * Return a published page permalink, or an empty string.
     */
    private function published_page_url( int $page_id ): string {
        if ( $page_id < 1 || 'page' !== get_post_type( $page_id ) || 'publish' !== get_post_status( $page_id ) ) {
            return '';
        }

        $url = get_permalink( $page_id );
        return is_string( $url ) ? esc_url_raw( $url, [ 'http', 'https' ] ) : '';
    }
}
