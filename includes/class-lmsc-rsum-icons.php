<?php
/**
 * SVG icon set for menu items and the account dropdown.
 *
 * Icons are inline SVG drawn with currentColor, so they follow the theme's link
 * color and need no icon font.
 *
 * @package LMSCRSUMRedirection
 * @since   5.6.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class LMSC_RSUM_Icons {

    /** Icon name => SVG shapes on a 24 x 24 grid. */
    const SHAPES = [
        'login'       => '<path d="M14 4h4a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-4M10 16l4-4-4-4M14 12H4"/>',
        'logout'      => '<path d="M10 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h4M16 16l4-4-4-4M20 12H10"/>',
        'user'        => '<circle cx="12" cy="8" r="4"/><path d="M4 20c0-3.5 3.6-6 8-6s8 2.5 8 6"/>',
        'register'    => '<circle cx="10" cy="8" r="4"/><path d="M2.5 20c0-3.5 3.4-6 7.5-6s7.5 2.5 7.5 6M19 7v6M16 10h6"/>',
        'dashboard'   => '<rect x="4" y="4" width="7" height="9" rx="1.5"/><rect x="13" y="4" width="7" height="5" rx="1.5"/><rect x="4" y="15" width="7" height="5" rx="1.5"/><rect x="13" y="11" width="7" height="9" rx="1.5"/>',
        'home'        => '<path d="M4 11l8-7 8 7v8a1 1 0 0 1-1 1h-4v-6H9v6H5a1 1 0 0 1-1-1z"/>',
        'courses'     => '<path d="M12 6C10 4.6 7.4 4 4 4v14c3.4 0 6 .6 8 2 2-1.4 4.6-2 8-2V4c-3.4 0-6 .6-8 2zM12 6v14"/>',
        'certificate' => '<circle cx="12" cy="9" r="5"/><path d="M9 13.5L8 21l4-2 4 2-1-7.5"/>',
        'cart'        => '<circle cx="9" cy="20" r="1"/><circle cx="17" cy="20" r="1"/><path d="M3 4h2l2.5 11h10L20 7H6"/>',
        'orders'      => '<path d="M5 8h14l1 12H4zM9 11V7a3 3 0 0 1 6 0v4"/>',
        'billing'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h4"/>',
        'settings'    => '<path d="M4 7h9M19 7h1M4 17h1M11 17h9"/><circle cx="16" cy="7" r="2.5"/><circle cx="8" cy="17" r="2.5"/>',
        'download'    => '<path d="M12 4v11M7 11l5 5 5-5M5 20h14"/>',
        'calendar'    => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M8 3v4M16 3v4"/>',
        'mail'        => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M4 7l8 6 8-6"/>',
        'bell'        => '<path d="M6 16V11a6 6 0 0 1 12 0v5l2 2H4zM10 21h4"/>',
        'heart'       => '<path d="M12 20S4 15 4 9.5A4.3 4.3 0 0 1 12 7a4.3 4.3 0 0 1 8 2.5C20 15 12 20 12 20z"/>',
        'star'        => '<path d="M12 4l2.5 5.2 5.5.8-4 4 1 5.7-5-2.7-5 2.7 1-5.7-4-4 5.5-.8z"/>',
        'lock'        => '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
        'help'        => '<circle cx="12" cy="12" r="8.5"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.7.3-1 .9-1 1.7M12 16.5v.1"/>',
    ];

    /** Dashicon classes stored by earlier versions. */
    const LEGACY = [
        'dashicons-dashboard'   => 'dashboard',
        'dashicons-admin-users' => 'user',
        'dashicons-migrate'     => 'logout',
        'dashicons-admin-home'  => 'home',
        'dashicons-cart'        => 'cart',
        'dashicons-lock'        => 'lock',
        'dashicons-email'       => 'mail',
        'dashicons-book'        => 'courses',
        'dashicons-heart'       => 'heart',
    ];

    /** Map a stored icon to a built-in name, or an empty string. */
    public static function name( string $icon ): string {
        $icon = self::LEGACY[ $icon ] ?? $icon;
        return isset( self::SHAPES[ $icon ] ) ? $icon : '';
    }

    /** Return inline SVG for a built-in icon, or an empty string. */
    public static function svg( string $icon ): string {
        $name = self::name( $icon );
        if ( '' === $name ) {
            return '';
        }
        // Many themes and the editor fill every SVG; the inline style keeps these outlined.
        return '<svg class="lmsc-rsum-icon" style="fill:none" width="18" height="18" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
            . self::SHAPES[ $name ] . '</svg>';
    }

    /** Every icon as inline SVG, for the menu editors. */
    public static function all(): array {
        return array_combine( array_keys( self::SHAPES ), array_map( [ self::class, 'svg' ], array_keys( self::SHAPES ) ) );
    }

    /** @return array<string,string> Icon name => translated label. */
    public static function choices(): array {
        return [
            'login'       => __( 'Log in', 'lmscrafter-user-menu-redirects' ),
            'logout'      => __( 'Log out', 'lmscrafter-user-menu-redirects' ),
            'user'        => __( 'Profile', 'lmscrafter-user-menu-redirects' ),
            'register'    => __( 'Register', 'lmscrafter-user-menu-redirects' ),
            'dashboard'   => __( 'Dashboard', 'lmscrafter-user-menu-redirects' ),
            'home'        => __( 'Home', 'lmscrafter-user-menu-redirects' ),
            'courses'     => __( 'Courses', 'lmscrafter-user-menu-redirects' ),
            'certificate' => __( 'Certificate', 'lmscrafter-user-menu-redirects' ),
            'cart'        => __( 'Cart', 'lmscrafter-user-menu-redirects' ),
            'orders'      => __( 'Orders', 'lmscrafter-user-menu-redirects' ),
            'billing'     => __( 'Billing', 'lmscrafter-user-menu-redirects' ),
            'settings'    => __( 'Settings', 'lmscrafter-user-menu-redirects' ),
            'download'    => __( 'Downloads', 'lmscrafter-user-menu-redirects' ),
            'calendar'    => __( 'Calendar', 'lmscrafter-user-menu-redirects' ),
            'mail'        => __( 'Messages', 'lmscrafter-user-menu-redirects' ),
            'bell'        => __( 'Notifications', 'lmscrafter-user-menu-redirects' ),
            'heart'       => __( 'Favorites', 'lmscrafter-user-menu-redirects' ),
            'star'        => __( 'Star', 'lmscrafter-user-menu-redirects' ),
            'lock'        => __( 'Members only', 'lmscrafter-user-menu-redirects' ),
            'help'        => __( 'Help', 'lmscrafter-user-menu-redirects' ),
        ];
    }
}
