<?php
/**
 * Public Class
 *
 * Handles all public-facing functionality including shortcodes and menu items.
 *
 * @package LMSCRSUMRedirection
 * @since   3.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

require_once dirname( __DIR__ ) . '/includes/class-lmsc-rsum-security.php';
require_once dirname( __DIR__ ) . '/includes/class-lmsc-rsum-navigation-destinations.php';

/**
 * Class LMSC_RSUM_Public
 *
 * Public functionality for menu items and shortcodes.
 *
 * @since 3.0.0
 */
class LMSC_RSUM_Public {

    /** Marks a log-out link whose destination was set on that link. */
    const EXPLICIT_LOGOUT_ARG = 'lmsc_rsum_to';

    /** Login form field that remembers the page a visitor came from. */
    const REFERRER_FIELD = 'lmsc_rsum_referrer';

    /**
     * Plugin options.
     *
     * @since  3.0.0
     * @access private
     * @var    array<string, mixed>
     */
    private array $options;

    /** @var LMSC_RSUM_Navigation_Destinations */
    private LMSC_RSUM_Navigation_Destinations $navigation_destinations;

    /** @var array<string,array<string,mixed>> legacy candidates awaiting the final resolver */
    private array $pending_redirect_logs = [];

    /** @var array<string,bool> redirect events already written during this request */
    private array $logged_redirects = [];

    /** @var WP_User|null User captured before a late integration handles logout. */
    private $logout_user = null;

    /** Whether WordPress is copying a classic menu, so smart markers must stay. */
    private bool $keep_markers = false;

    /**
     * Constructor.
     *
     * @since 3.0.0
     * @param array<string, mixed> $options Plugin options.
     */
    public function __construct( array $options ) {
        $this->options                 = $options;
        $this->navigation_destinations = new LMSC_RSUM_Navigation_Destinations( $options );
    }

    /**
     * Add Vary: Cookie header for logged-in users.
     *
     * Only sends a lightweight Vary header to help CDNs and proxy caches
     * differentiate between logged-in and logged-out responses.
     * Does NOT send no-cache/no-store headers — those would kill page caching
     * for all logged-in users across the entire site.
     *
     * @since 3.4.0
     * @return void
     */
    public function add_cache_headers(): void {
        if ( is_user_logged_in() && ! is_admin() ) {
            $vary = [];

            foreach ( headers_list() as $header ) {
                if ( stripos( $header, 'Vary:' ) !== 0 ) {
                    continue;
                }

                $values = explode( ',', trim( substr( $header, 5 ) ) );
                foreach ( $values as $value ) {
                    $value = trim( $value );
                    if ( $value !== '' ) {
                        $vary[ strtolower( $value ) ] = $value;
                    }
                }
            }

            $vary['cookie'] = 'Cookie';
            header( 'Vary: ' . implode( ', ', array_values( $vary ) ), true );
        }
    }

    /**
     * Maybe hide admin bar for specific user roles.
     *
     * Hides the WordPress admin bar on the frontend for users
     * whose roles are configured to have it hidden.
     *
     * @since 3.5.0
     * @return void
     */
    public function maybe_hide_admin_bar(): void {
        // Check if feature is enabled
        if ( empty( $this->options['hide_admin_bar_enabled'] ) ) {
            return;
        }

        // Must be logged in
        if ( ! is_user_logged_in() ) {
            return;
        }

        // Get user and their roles
        $user = wp_get_current_user();
        $user_roles = (array) $user->roles;

        // Get roles that should have admin bar hidden
        $hide_roles = $this->options['hide_admin_bar_roles'] ?? [];

        if ( empty( $hide_roles ) ) {
            return;
        }

        // Always allow users who can administer the site to see the bar,
        // including privileged custom roles.
        if ( user_can( $user, 'manage_options' ) ) {
            return;
        }

        // Check if user has any of the roles that should hide admin bar
        if ( array_intersect( $user_roles, $hide_roles ) ) {
            add_filter( 'show_admin_bar', '__return_false' );
        }
    }

    /**
     * Restrict WP Admin access for specific user roles.
     *
     * Prevents selected roles from accessing /wp-admin/ by redirecting
     * them to a configured URL or the homepage. AJAX and admin-post.php
     * requests are always allowed to prevent breaking frontend plugins.
     *
     * @since 4.0.0
     * @return void
     */
    public function maybe_restrict_admin_access(): void {
        // Must be in admin context
        if ( ! is_admin() ) {
            return;
        }

        // Always allow AJAX requests (many frontend features depend on admin-ajax.php)
        if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
            return;
        }

        // Allow admin-post.php (custom form handlers)
        if ( isset( $GLOBALS['pagenow'] ) && 'admin-post.php' === $GLOBALS['pagenow'] ) {
            return;
        }

        // Check if feature is enabled
        if ( empty( $this->options['restrict_admin_enabled'] ) ) {
            return;
        }

        // Must be logged in
        if ( ! is_user_logged_in() ) {
            return;
        }

        $user = wp_get_current_user();
        $user_roles = (array) $user->roles;

        // Never restrict users who can administer the site. Custom privileged
        // roles must not be locked out merely because their slug is not
        // literally "administrator".
        if ( user_can( $user, 'manage_options' ) ) {
            return;
        }

        $restrict_roles = $this->options['restrict_admin_roles'] ?? [];

        if ( empty( $restrict_roles ) ) {
            return;
        }

        // Check if user has a restricted role
        if ( ! array_intersect( $user_roles, $restrict_roles ) ) {
            return;
        }

        // Redirect to configured URL or homepage
        $redirect_url = $this->resolve_configured_url( (string) ( $this->options['restrict_admin_redirect'] ?? '' ), $user, home_url( '/' ) );

        // Redirecting a restricted user back into wp-admin creates a loop. The
        // saved destination can be a full URL or a path on this site.
        $target     = wp_parse_url( $redirect_url );
        $admin      = wp_parse_url( admin_url() );
        $same_host  = empty( $target['host'] ) || 0 === strcasecmp( $target['host'], (string) ( $admin['host'] ?? '' ) );
        if ( $same_host && 0 === strpos( trailingslashit( (string) ( $target['path'] ?? '/' ) ), (string) ( $admin['path'] ?? '/wp-admin/' ) ) ) {
            $redirect_url = home_url( '/' );
        }

        wp_safe_redirect( $redirect_url, 302, 'LoginRoute' );
        exit;
    }

    /**
     * Enqueue public styles (conditional).
     *
     * @since 3.3.0
     * @return void
     */
    public function enqueue_styles(): void {
        // Responsive visibility also needs styles on block themes, which may
        // have no classic menu locations and may have avatars disabled.
        $avatar_enabled = $this->options['avatar_enabled'] ?? true;
        $hide_on_mobile = ! empty( $this->options['hide_on_mobile'] );
        
        // Without a menu there is nothing to style. Block themes keep their
        // menus outside the theme's menu locations.
        $is_block_theme = function_exists( 'wp_is_block_theme' ) && wp_is_block_theme();
        if ( ! $avatar_enabled && ! $hide_on_mobile && ! $is_block_theme && empty( get_nav_menu_locations() ) ) {
            return;
        }

        // Use minified CSS in production for better performance
        $suffix = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';

        wp_enqueue_style(
            'lmsc-rsum-public',
            LMSC_RSUM_PLUGIN_URL . 'public/css/lmsc-rsum-public' . $suffix . '.css',
            [],
            LMSC_RSUM_VERSION,
            'all'
        );

        // Avatar, username, and dropdown items exist only for signed-in users,
        // so guests never download their styles.
        if ( ! is_user_logged_in() ) {
            return;
        }

        if ( ! empty( $this->options['dropdown_menu_enabled'] ) ) {
            wp_enqueue_script(
                'lmsc-rsum-account-menu',
                LMSC_RSUM_PLUGIN_URL . 'public/js/lmsc-rsum-account-menu.js',
                [],
                LMSC_RSUM_VERSION,
                true
            );
            foreach ( $this->get_dropdown_items() as $item ) {
                $icon = (string) ( $item['icon'] ?? '' );
                if ( '' === LMSC_RSUM_Icons::name( $icon ) && false !== strpos( $icon, 'dashicons' ) ) {
                    wp_enqueue_style( 'dashicons' );
                    break;
                }
            }
        }

        // Add dynamic inline styles based on user settings
        $inline_css = $this->generate_dynamic_css();
        if ( ! empty( $inline_css ) ) {
            wp_add_inline_style( 'lmsc-rsum-public', $inline_css );
        }
    }

    /**
     * Generate dynamic CSS based on appearance settings.
     *
     * The wrapper draws the ring, shadow, and shape; the image fills it. Every
     * combination of shape and border therefore uses the same few rules.
     *
     * @since  3.3.0
     * @access private
     * @return string CSS styles.
     */
    private function generate_dynamic_css(): string {
        $o       = LMSC_RSUM_Activator::with_defaults( $this->options );
        $size    = max( 16, absint( $o['avatar_size'] ) );
        $type    = (string) $o['avatar_border_type'];
        $width   = 'none' === $type ? 0 : min( 6, absint( $o['avatar_border_width'] ) );
        $hexagon = 'hexagon' === $o['avatar_style'];
        $radius  = [ 'rounded' => '8px', 'square' => '0', 'hexagon' => '0' ][ $o['avatar_style'] ] ?? '50%';
        $clip    = $hexagon ? 'polygon(50% 0%, 100% 25%, 100% 75%, 50% 100%, 0% 75%, 0% 25%)' : 'none';
        $color   = esc_attr( (string) ( 'gradient' === $type ? $o['avatar_gradient_start'] : $o['avatar_border_color'] ) );
        $fill    = $width < 1 ? 'transparent' : $color;
        if ( 'gradient' === $type && $width > 0 ) {
            $fill = sprintf( 'linear-gradient(%ddeg, %s, %s)', (int) $o['avatar_gradient_angle'], $color, esc_attr( (string) $o['avatar_gradient_end'] ) );
        }

        $shadows = [];
        if ( ! empty( $o['avatar_shadow'] ) ) {
            $shadows[] = '0 2px 8px rgba(0, 0, 0, .18)';
        }
        if ( ! empty( $o['avatar_glow'] ) ) {
            $shadows[] = "0 0 10px {$color}";
        }

        // Versions before 5.0 stored the hover effect as true or false.
        $hover = $o['avatar_hover_effect'];
        $hover = in_array( $hover, [ true, 1, '1' ], true ) ? 'scale' : (string) $hover;
        $moves = [ 'scale' => 'scale(1.08)', 'lift' => 'translateY(-2px)', 'rotate' => 'rotate(5deg)' ];
        $rules = [];

        // Themes paint hover, active, and current-item boxes behind menu links.
        // The repeated class outranks their selectors without listing them all.
        $item = 'li' . str_repeat( '.rsum-avatar-item', 4 );
        $rules["{$item}, {$item} > a"] = 'background: transparent !important; box-shadow: none !important; outline: 0 !important; border-color: transparent !important; text-decoration: none !important;';
        $rules["{$item}::before, {$item}::after, {$item} > a::before, {$item} > a::after"] = 'display: none !important; content: none !important;';
        $rules["{$item} > a"] = 'display: inline-flex !important; align-items: center !important; gap: 8px !important; width: -moz-fit-content !important; width: fit-content !important; min-width: 0 !important; max-width: none !important; margin: 0 !important; padding: 0 !important; font-size: 0 !important; line-height: 0 !important;';

        $rules['.rsum-avatar-shell'] = 'position: relative; display: inline-block; line-height: 0; vertical-align: middle;'
            // A clipped shape also clips its own shadow, so the parent casts it.
            . ( $hexagon && $shadows ? ' filter: drop-shadow(' . implode( ') drop-shadow(', $shadows ) . ');' : '' );
        $rules['.rsum-avatar-item .rsum-avatar-wrapper'] = sprintf(
            'display: block !important; box-sizing: border-box !important; width: %1$dpx !important; height: %1$dpx !important; padding: %2$dpx !important; background: %3$s; border-radius: %4$s !important; clip-path: %5$s; box-shadow: %6$s; transition: transform .2s ease, box-shadow .2s ease;',
            $size + $width * 2,
            $width,
            $fill,
            $radius,
            $clip,
            $hexagon || ! $shadows ? 'none' : implode( ', ', $shadows )
        );
        $rules['.rsum-avatar-item .rsum-avatar'] = sprintf(
            'display: block !important; box-sizing: border-box; width: %1$dpx !important; height: %1$dpx !important; min-width: %1$dpx; max-width: none; margin: 0 !important; padding: 0 !important; border: 0 !important; border-radius: %2$s !important; clip-path: %3$s; object-fit: cover;',
            $size,
            $radius,
            $clip
        );
        if ( isset( $moves[ $hover ] ) ) {
            $rules['.rsum-avatar-item > a:hover .rsum-avatar-wrapper'] = 'transform: ' . $moves[ $hover ] . ';';
        } elseif ( 'glow' === $hover ) {
            $rules['.rsum-avatar-item > a:hover .rsum-avatar-shell'] = 'filter: drop-shadow(0 0 6px ' . ( $width > 0 ? $color : 'currentColor' ) . ');';
        }
        // The link outline is removed above, so keyboard focus is shown on the avatar.
        $rules['.rsum-avatar-item > a:focus-visible .rsum-avatar-shell'] = "outline: 2px solid currentColor !important; outline-offset: 3px; border-radius: {$radius};";

        if ( 'dot' === $o['avatar_online_indicator'] ) {
            $rules['.rsum-avatar-shell .rsum-avatar-dot'] = sprintf(
                'position: absolute; right: 0; bottom: 0; box-sizing: content-box; width: %1$dpx; height: %1$dpx; border: 2px solid #fff; border-radius: 50%%; background: %2$s; pointer-events: none;',
                max( 8, (int) round( $size * 0.22 ) ),
                esc_attr( (string) $o['avatar_online_color'] )
            );
        }

        $name = 'font-weight: ' . esc_attr( (string) $o['username_font_weight'] ) . ';'
            . ( empty( $o['username_color'] ) ? '' : ' color: ' . esc_attr( (string) $o['username_color'] ) . ' !important;' );
        $rules['.rsum-username-item > a, .rsum-avatar-item .rsum-avatar-name'] = $name;
        if ( ! empty( $o['avatar_show_name'] ) ) {
            // The link hides its own text size above, so the name needs one.
            $rules['.rsum-avatar-item .rsum-avatar-name'] = 'font-size: 15px !important; line-height: 1.2 !important;';
        }

        $css = '';
        foreach ( $rules as $selector => $declarations ) {
            $css .= $selector . ' { ' . $declarations . " }\n";
        }
        return $css;
    }

    /**
     * Setup nav menu item.
     *
     * Process special menu item URLs with our keywords.
     *
     * Only a page a visitor sees gets real links. Everywhere an item is read to
     * be edited or copied (Menus, Customizer, AJAX, REST, WP-CLI) the marker
     * must stay, or saving would replace it with one user's log-out link.
     *
     * @since 3.0.0
     * @param mixed $item Menu item object.
     * @return mixed
     */
    public function setup_nav_menu_item( $item ) {
        if (
            ! is_object( $item )
            || $this->keep_markers
            || is_admin()
            || ( defined( 'REST_REQUEST' ) && REST_REQUEST )
            || ( defined( 'WP_CLI' ) && WP_CLI )
        ) {
            return $item;
        }

        // Check if URL contains our keywords
        if ( ! isset( $item->url ) || strpos( $item->url, '#lmscrsum' ) === false ) {
            // Also check for legacy keywords
            if ( strpos( $item->url ?? '', '#rsum' ) === false && strpos( $item->url ?? '', '#llrm' ) === false ) {
                return $item;
            }
        }

        // Extract keyword and redirect URL
        preg_match( '/(#(?:lmscrsum|rsum|llrm)[a-z]+#)(.*)/', $item->url, $matches );
        
        if ( empty( $matches[1] ) ) {
            return $item;
        }

        // Keep cached menu markup identical for all devices. The browser
        // applies the existing responsive visibility rule at mobile widths.
        if ( ! empty( $this->options['hide_on_mobile'] ) ) {
            $item->classes = array_values( array_unique( array_merge(
                (array) ( $item->classes ?? [] ),
                [ 'lmsc-rsum-only-desktop' ]
            ) ) );
        }

        $keyword      = $matches[1];
        $redirect_url = $matches[2] ?? '';

        // Handle %currentpage% placeholder
        if ( '%currentpage%' === $redirect_url ) {
            $redirect_url = $this->get_current_page_url();
        }

        // Normalize keyword for easier processing
        $normalized_keyword = str_replace( ['lmscrsum', 'llrm'], 'rsum', $keyword );

        // Process based on keyword
        switch ( $normalized_keyword ) {
            case '#rsumloginlogout#':
                $item = $this->process_login_logout_item( $item, $redirect_url );
                break;

            case '#rsumlogin#':
                if ( is_user_logged_in() ) {
                    $item->_lmsc_rsum_hidden = true;
                    return $item;
                }
                $item->url = $this->get_login_url( $redirect_url );
                break;

            case '#rsumlogout#':
                if ( ! is_user_logged_in() ) {
                    $item->_lmsc_rsum_hidden = true;
                    return $item;
                }
                $item->url = $this->get_logout_url( $redirect_url );
                break;

            case '#rsumregister#':
                if ( is_user_logged_in() ) {
                    $item->_lmsc_rsum_hidden = true;
                    return $item;
                }
                $item->url = $this->get_register_url();
                if ( '' === $item->url ) {
                    $item->_lmsc_rsum_hidden = true;
                    return $item;
                }
                break;

            case '#rsumprofile#':
                if ( ! is_user_logged_in() ) {
                    $item->_lmsc_rsum_hidden = true;
                    return $item;
                }
                $item = $this->apply_profile_destination( $item );
                break;

            case '#rsumavatar#':
                if ( ! is_user_logged_in() ) {
                    $item->_lmsc_rsum_hidden = true;
                    return $item;
                }
                if ( empty( $this->options['avatar_enabled'] ?? true ) ) {
                    $item->_lmsc_rsum_hidden = true;
                    return $item;
                }
                $item          = $this->apply_profile_destination( $item, ! empty( $this->options['dropdown_menu_enabled'] ) );
                $item->title   = $this->get_user_avatar();
                $avatar_classes = [ 'rsum-avatar-item' ];
                // Add dropdown class if enabled
                if ( ! empty( $this->options['dropdown_menu_enabled'] ) ) {
                    $avatar_classes[] = 'rsum-has-dropdown';
                }
                $item->classes = array_merge( (array) $item->classes, $avatar_classes );
                break;

            case '#rsumusername#':
                if ( ! is_user_logged_in() ) {
                    $item->_lmsc_rsum_hidden = true;
                    return $item;
                }
                $item          = $this->apply_profile_destination( $item );
                $item->title   = $this->get_username_display();
                $item->classes = array_merge( (array) $item->classes, [ 'rsum-username-item' ] );
                break;
        }

        $item->url = esc_url( $item->url );

        return $item;
    }

    /**
     * Point a profile-based item at the account page.
     *
     * Without an account page the item has nothing to open. It stays hidden
     * unless it is the parent of other links; see filter_nav_menu_objects().
     *
     * @since 5.6.0
     */
    private function apply_profile_destination( object $item, bool $opens_menu = false ): object {
        $item->url = $this->get_profile_url();
        if ( '' === $item->url ) {
            $item->url                     = '#';
            $item->_lmsc_rsum_hidden                = ! $opens_menu;
            $item->_lmsc_rsum_parent_only = true;
        }
        return $item;
    }

    /**
     * Remove items that do not apply to this visitor, with everything under them.
     *
     * WordPress drops items marked _invalid before any filter can see their
     * children, which would then move to the top level. These items carry their
     * own mark instead.
     *
     * @since 3.0.0
     * @param mixed $items Menu items.
     * @return mixed
     */
    public function filter_nav_menu_objects( $items ) {
        if ( ! is_array( $items ) ) {
            return $items;
        }

        $parents = [];
        foreach ( $items as $item ) {
            if ( ! empty( $item->menu_item_parent ) ) {
                $parents[ (string) $item->menu_item_parent ] = true;
            }
        }

        $hidden = [];
        foreach ( $items as $key => $item ) {
            $opens_submenu = ! empty( $item->_lmsc_rsum_parent_only ) && isset( $parents[ (string) ( $item->ID ?? '' ) ] );

            if (
                ( ! empty( $item->_lmsc_rsum_hidden ) && ! $opens_submenu )
                // An unprocessed marker is never a working link, except where the menu is being edited.
                || ( 'wp_nav_menu_objects' === current_filter() && isset( $item->url ) && $this->is_smart_menu_url( (string) $item->url ) )
            ) {
                $hidden[] = $key;
            }
        }

        return LMSC_RSUM_Menu_Visibility::remove_items_with_children( $items, $hidden );
    }

    /**
     * Add the icon chosen in the menu editor before the item's label.
     *
     * @since 5.6.0
     * @param mixed $title Menu item label.
     * @param mixed $item  Menu item object.
     * @return mixed
     */
    public function add_menu_item_icon( $title, $item = null ) {
        if ( ! is_string( $title ) || ! is_object( $item ) || ! is_numeric( $item->ID ?? null ) ) {
            return $title;
        }
        $icon = LMSC_RSUM_Icons::svg( (string) get_post_meta( (int) $item->ID, LMSC_RSUM_Menu_Visibility::ICON_META, true ) );
        return '' === $icon ? $title : $icon . $title;
    }

    /**
     * Keep smart markers while WordPress copies a classic menu into a block menu.
     *
     * @since 5.6.0
     * @param mixed $should_create Whether WordPress may create a fallback Navigation.
     * @return mixed
     */
    public function pause_for_menu_conversion( $should_create ) {
        $this->keep_markers = true;
        return $should_create;
    }

    /**
     * @since 5.6.0
     * @param mixed $value Filtered value, returned unchanged.
     * @return mixed
     */
    public function resume_after_menu_conversion( $value = null ) {
        $this->keep_markers = false;
        return $value;
    }

    /**
     * Allow the saved "After registration" domain when WordPress redirects.
     *
     * @since 5.6.0
     */
    public function trust_registration_destination(): void {
        LMSC_RSUM_Security::trust_configured_host( (string) ( $this->options['register_redirect'] ?? '' ) );
    }

    /**
     * Process login/logout toggle menu item.
     *
     * @since  3.0.0
     * @access private
     * @param object $item         Menu item.
     * @param string $redirect_url Redirect URL.
     * @return object
     */
    private function process_login_logout_item( object $item, string $redirect_url ): object {
        $redirects = explode( '|', $redirect_url );
        $login_redirect  = $redirects[0] ?? '';
        $logout_redirect = $redirects[1] ?? $login_redirect;

        // Handle %currentpage% in split redirects
        if ( '%currentpage%' === $login_redirect ) {
            $login_redirect = $this->get_current_page_url();
        }
        if ( '%currentpage%' === $logout_redirect ) {
            $logout_redirect = $this->get_current_page_url();
        }

        if ( is_user_logged_in() ) {
            $item->url = $this->get_logout_url( $logout_redirect );
            $item->title = $this->get_logout_title( $item->title );
        } else {
            $item->url = $this->get_login_url( $login_redirect );
            $item->title = $this->get_login_title( $item->title );
        }

        return $item;
    }

    /**
     * Get login URL.
     *
     * @since  3.0.0
     * @access private
     * @param string $redirect_url Redirect URL after login.
     * @return string
     */
    private function get_login_url( string $redirect_url = '' ): string {
        $destination = $this->navigation_destinations->login( $redirect_url );
        return $destination['url'];
    }

    /**
     * Get logout URL.
     *
     * @since  3.0.0
     * @access private
     * @param string $redirect_url Redirect URL after logout.
     * @return string
     */
    private function get_logout_url( string $redirect_url = '' ): string {
        // Rules and the Settings fallback are resolved by the logout_redirect
        // filter when the visitor signs out, so only a destination set on this
        // link travels in the URL. The marker separates it from the
        // redirect_to that themes and other plugins add to their own links.
        if ( '' === $redirect_url ) {
            return wp_logout_url();
        }
        return wp_logout_url( $redirect_url ) . '&amp;' . self::EXPLICIT_LOGOUT_ARG . '=1';
    }

    /**
     * Get register URL.
     *
     * @since  3.0.0
     * @access private
     * @return string
     */
    private function get_register_url(): string {
        $destination = $this->navigation_destinations->registration();
        return $destination['available'] ? $destination['url'] : '';
    }

    /**
     * Get profile URL.
     *
     * @since  3.0.0
     * @access private
     * @return string
     */
    private function get_profile_url(): string {
        $destination = $this->navigation_destinations->profile();
        return $destination['available'] ? $destination['url'] : '';
    }

    /**
     * Get current page URL.
     *
     * @since  3.0.0
     * @access private
     * @return string
     */
    private function get_current_page_url(): string {
        // REQUEST_URI keeps the query string and works with plain permalinks.
        // It already contains the subdirectory of a subdirectory install.
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by esc_url_raw() below.
        $path = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( (string) $_SERVER['REQUEST_URI'] ) : '/';
        $home = wp_parse_url( home_url() );
        $site = ( $home['scheme'] ?? 'http' ) . '://' . ( $home['host'] ?? '' ) . ( isset( $home['port'] ) ? ':' . $home['port'] : '' );

        return esc_url_raw( $site . '/' . ltrim( $path, '/' ) );
    }

    /**
     * Get login title from combined title.
     *
     * @since  3.0.0
     * @access private
     * @param string $title Combined title with | separator.
     * @return string
     */
    private function get_login_title( string $title ): string {
        $titles = explode( '|', $title );
        return trim( $titles[0] ?? $title );
    }

    /**
     * Get logout title from combined title.
     *
     * @since  3.0.0
     * @access private
     * @param string $title Combined title with | separator.
     * @return string
     */
    private function get_logout_title( string $title ): string {
        $titles = explode( '|', $title );
        return trim( $titles[1] ?? $titles[0] ?? $title );
    }

    /**
     * Get user avatar HTML for menu display.
     *
     * @since  3.3.0
     * @access private
     * @return string Avatar HTML.
     */
    private function get_user_avatar(): string {
        // Check if avatar is disabled - return empty string
        if ( empty( $this->options['avatar_enabled'] ?? true ) ) {
            return '';
        }

        $user = wp_get_current_user();
        $size = absint( $this->options['avatar_size'] ?? 32 );

        // Check for BuddyPress/BuddyBoss avatar
        if ( function_exists( 'bp_core_fetch_avatar' ) ) {
            $avatar = bp_core_fetch_avatar( [
                'item_id' => $user->ID,
                'type'    => 'thumb',
                'width'   => $size,
                'height'  => $size,
                'class'   => 'rsum-avatar',
                'alt'     => esc_attr( $user->display_name ),
            ] );
        } else {
            $avatar = get_avatar( $user->ID, $size, '', $user->display_name, [ 'class' => 'rsum-avatar' ] );
        }

        /**
         * Filter the user avatar HTML in menu.
         *
         * @since 3.3.0
         * @param string   $avatar Avatar HTML.
         * @param \WP_User $user   Current user object.
         * @param int      $size   Avatar size.
         */
        $avatar = apply_filters( 'lmsc_rsum_user_avatar', $avatar, $user, $size );

        // Always wrap. The inner .rsum-avatar-wrapper may be clip-path'd (hexagon) or
        // padded with a gradient (gradient border). The outer .rsum-avatar-shell stays
        // un-clipped so the signed-in dot can overflow the visible bounds.
        $online_mode = $this->options['avatar_online_indicator'] ?? 'none';
        $dot_html    = ( $online_mode === 'dot' && is_user_logged_in() )
            ? '<span class="rsum-avatar-dot" aria-hidden="true"></span>'
            : '';
        $avatar = '<span class="rsum-avatar-shell"><span class="rsum-avatar-wrapper">' . $avatar . '</span>' . $dot_html . '</span>';

        // Inline username next to the avatar (optional)
        if ( ! empty( $this->options['avatar_show_name'] ) && is_user_logged_in() ) {
            $avatar .= '<span class="rsum-avatar-name">' . wp_kses_post( $this->get_username_display() ) . '</span>';
        }

        return $avatar;
    }

    /**
     * Render a smart menu item inside a Navigation block.
     *
     * Classic menus pass through setup_nav_menu_item(); block themes do not,
     * so Navigation Link blocks need the same token processing at render time.
     *
     * @since 5.5.0
     * @param string $block_content Rendered block HTML.
     * @param array  $block         Parsed block data.
     * @return string
     */
    public function render_navigation_link_block( string $block_content, array $block ): string {
        $this->keep_markers = false;

        $is_submenu = 'core/navigation-submenu' === ( $block['blockName'] ?? '' );
        if ( ! $is_submenu && 'core/navigation-link' !== ( $block['blockName'] ?? '' ) ) {
            return $block_content;
        }

        $attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : [];
        $url   = isset( $attrs['url'] ) ? (string) $attrs['url'] : '';

        if ( $url === '' && preg_match( '/\shref=(?:"([^"]*)"|\'([^\']*)\')/i', $block_content, $href_match ) ) {
            $url = html_entity_decode( (string) ( $href_match[1] !== '' ? $href_match[1] : $href_match[2] ), ENT_QUOTES, get_bloginfo( 'charset' ) );
        }

        if ( ! $this->is_smart_menu_url( $url ) ) {
            return $block_content;
        }

        $item = (object) [
            'url'     => $url,
            'title'   => isset( $attrs['label'] ) ? wp_strip_all_tags( (string) $attrs['label'] ) : '',
            'classes' => [],
        ];
        $item = $this->setup_nav_menu_item( $item );

        $opens_submenu = $is_submenu && ! empty( $item->_lmsc_rsum_parent_only );
        if ( ( ! empty( $item->_lmsc_rsum_hidden ) && ! $opens_submenu ) || empty( $item->url ) ) {
            return '';
        }

        // A submenu block also contains its children. Change only its own link.
        $children = '';
        $split    = $is_submenu ? stripos( $block_content, '<ul' ) : false;
        if ( false !== $split ) {
            $children      = substr( $block_content, $split );
            $block_content = substr( $block_content, 0, $split );
        }

        // Classic menu walkers copy $item->classes onto the outer <li>. Block
        // Navigation renders before this compatibility pass, so propagate the
        // same semantic classes here. Avatar/username styling and the avatar
        // dropdown's reveal selectors depend on these classes being on the
        // block's list item rather than existing only on the temporary object.
        $block_content = self::merge_navigation_block_item_classes(
            $block_content,
            (array) $item->classes
        );

        $block_content = preg_replace_callback(
            '/\shref=(?:"[^"]*"|\'[^\']*\')/i',
            static fn() => ' href="' . esc_url( (string) $item->url ) . '"',
            $block_content,
            1
        ) ?? $block_content;

        $replacement = esc_html( (string) $item->title );
        if ( in_array( 'rsum-avatar-item', (array) $item->classes, true ) ) {
            $replacement = $this->get_user_avatar();
        }

        // Keep the theme's label element when the block printed one.
        $label_pattern = false !== strpos( $block_content, 'wp-block-navigation-item__label' )
            ? '/(<span class="wp-block-navigation-item__label">)(.*?)(<\/span>)/is'
            : '/(<a\b[^>]*>)(.*?)(<\/a>)/is';
        $block_content = preg_replace_callback(
            $label_pattern,
            static fn( array $matches ): string => $matches[1] . $replacement . $matches[3],
            $block_content,
            1
        ) ?? $block_content;

        if ( $is_submenu ) {
            return $block_content . $children;
        }

        if ( in_array( 'rsum-avatar-item', (array) $item->classes, true ) && ! empty( $this->options['dropdown_menu_enabled'] ) ) {
            $dropdown = $this->get_dropdown_menu_html();
            if ( stripos( $block_content, '</li>' ) !== false ) {
                $block_content = preg_replace( '/<\/li>\s*$/i', $dropdown . '</li>', $block_content, 1 ) ?? $block_content;
            } else {
                $block_content .= $dropdown;
            }
        }

        return $block_content;
    }

    /**
     * Merge classes into the outer list item of a Navigation block's link.
     *
     * WP_HTML_Tag_Processor was introduced after the plugin's WordPress 5.8
     * minimum, so this deliberately limits its HTML handling to the first
     * opening <li> emitted by core/navigation-link.
     *
     * @since 5.5.0
     * @param string        $block_content Rendered Navigation Link HTML.
     * @param array<mixed>  $classes       Classes derived from the smart item.
     * @return string
     */
    public static function merge_navigation_block_item_classes( string $block_content, array $classes ): string {
        $classes = array_values(
            array_unique(
                array_filter(
                    array_map(
                        static fn( $class ): string => sanitize_html_class( (string) $class ),
                        $classes
                    )
                )
            )
        );

        if ( empty( $classes ) ) {
            return $block_content;
        }

        return preg_replace_callback(
            '/<li\b[^>]*>/i',
            static function ( array $matches ) use ( $classes ): string {
                $tag      = $matches[0];
                $existing = [];

                if ( preg_match( '/\sclass=(?:"([^"]*)"|\'([^\']*)\')/i', $tag, $class_match ) ) {
                    $class_value = (string) ( $class_match[1] !== '' ? $class_match[1] : $class_match[2] );
                    $existing    = preg_split( '/\s+/', trim( html_entity_decode( $class_value, ENT_QUOTES, get_bloginfo( 'charset' ) ) ) ) ?: [];
                }

                $merged = array_values( array_unique( array_filter( array_merge( $existing, $classes ) ) ) );
                $value  = esc_attr( implode( ' ', $merged ) );

                if ( ! empty( $class_match ) ) {
                    return preg_replace( '/\sclass=(?:"[^"]*"|\'[^\']*\')/i', ' class="' . $value . '"', $tag, 1 ) ?? $tag;
                }

                return substr( $tag, 0, -1 ) . ' class="' . $value . '">';
            },
            $block_content,
            1
        ) ?? $block_content;
    }

    /**
     * Enqueue Navigation Link variations for the Site Editor.
     *
     * @since 5.5.0
     * @return void
     */
    public function enqueue_navigation_block_editor_assets(): void {
        wp_enqueue_script(
            'lmsc-rsum-navigation-blocks',
            LMSC_RSUM_PLUGIN_URL . 'admin/js/lmsc-rsum-navigation-blocks.js',
            [ 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-compose', 'wp-dom-ready', 'wp-element', 'wp-hooks', 'wp-i18n' ],
            LMSC_RSUM_VERSION,
            true
        );
        wp_localize_script( 'lmsc-rsum-navigation-blocks', 'lmscRsumIcons', LMSC_RSUM_Icons::all() );
        // Only people who can edit menus receive the role and membership names.
        if ( current_user_can( 'edit_theme_options' ) ) {
            wp_localize_script( 'lmsc-rsum-navigation-blocks', 'lmscRsumMenu', LMSC_RSUM_Menu_Visibility::get_editor_data() );
        }
        wp_set_script_translations(
            'lmsc-rsum-navigation-blocks',
            'lmscrafter-user-menu-redirects',
            LMSC_RSUM_PLUGIN_DIR . 'languages'
        );
    }

    /**
     * Show the chosen icons inside the Site Editor's canvas.
     *
     * @since 5.7.0
     * @param mixed $settings Block editor settings.
     * @return mixed
     */
    public function add_navigation_block_editor_styles( $settings ) {
        if ( is_array( $settings ) ) {
            $settings['styles'][] = [
                'css' => '.lmsc-rsum-has-icon > .wp-block-navigation-item__content::before { content: ""; display: inline-block; width: 1.15em; height: 1.15em; margin-inline-end: .4em; vertical-align: -.2em; background: currentColor; -webkit-mask: var(--lmsc-rsum-icon) center / contain no-repeat; mask: var(--lmsc-rsum-icon) center / contain no-repeat; }',
            ];
        }
        return $settings;
    }

    /**
     * Add synced Navigation entities to the wizard target selector.
     *
     * @since 5.5.0
     * @param array<string,array<string,string>> $targets Existing targets.
     * @return array<string,array<string,string>>
     */
    public function add_navigation_block_targets( array $targets ): array {
        if ( ! post_type_exists( 'wp_navigation' ) ) {
            return $targets;
        }

        $navigations = get_posts( [
            'post_type'              => 'wp_navigation',
            'post_status'            => [ 'publish', 'draft' ],
            'posts_per_page'         => 100,
            'orderby'                => 'title',
            'order'                  => 'ASC',
            'no_found_rows'          => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
        ] );

        foreach ( $navigations as $navigation ) {
            $title = get_the_title( $navigation );
            if ( $title === '' ) {
                $title = sprintf(
                    /* translators: %d: Navigation entity ID. */
                    __( 'Navigation %d', 'lmscrafter-user-menu-redirects' ),
                    (int) $navigation->ID
                );
            }
            $targets[ 'navigation:' . (int) $navigation->ID ] = [
                'group' => __( 'Site Editor navigation', 'lmscrafter-user-menu-redirects' ),
                'label' => $title,
            ];
        }

        return $targets;
    }

    /**
     * Create and verify the smart item in a synced Navigation entity.
     *
     * @since 5.5.0
     * @param mixed               $result    Result from an earlier integration.
     * @param string              $target    Stable wizard target ID.
     * @param array<string,mixed> $item_spec Requested menu item attributes.
     * @return mixed
     */
    public function create_navigation_block_item( $result, string $target, array $item_spec = [] ) {
        if ( $result !== null || ! preg_match( '/^navigation:(\d+)$/', $target, $matches ) ) {
            return $result;
        }

        $navigation_id = (int) $matches[1];
        $navigation    = get_post( $navigation_id );
        if ( ! ( $navigation instanceof WP_Post ) || $navigation->post_type !== 'wp_navigation' ) {
            return new WP_Error( 'lmsc_rsum_navigation_missing', __( 'The selected Site Editor navigation no longer exists.', 'lmscrafter-user-menu-redirects' ) );
        }
        if ( ! current_user_can( 'edit_post', $navigation_id ) ) {
            return new WP_Error( 'lmsc_rsum_navigation_forbidden', __( 'You do not have permission to edit the selected navigation.', 'lmscrafter-user-menu-redirects' ) );
        }

        $title = isset( $item_spec['title'] ) && '' !== trim( (string) $item_spec['title'] )
            ? sanitize_text_field( (string) $item_spec['title'] )
            : __( 'Log In | Log Out', 'lmscrafter-user-menu-redirects' );
        $url = isset( $item_spec['url'] ) && $this->is_smart_menu_url( (string) $item_spec['url'] )
            ? (string) $item_spec['url']
            : '#rsumloginlogout#';

        $blocks  = parse_blocks( (string) $navigation->post_content );
        $created = false;
        if ( ! $this->navigation_blocks_contain_smart_item( $blocks, $url ) ) {
            $blocks[] = [
                'blockName'    => 'core/navigation-link',
                'attrs'        => [
                    'label' => $title,
                    'url'   => $url,
                    'kind'  => 'custom',
                    'type'  => 'custom',
                ],
                'innerBlocks'  => [],
                'innerHTML'    => '',
                'innerContent' => [],
            ];

            $updated = wp_update_post(
                [
                    'ID'           => $navigation_id,
                    // wp_update_post() expects slashed data; without this the
                    // \u0026 in saved labels loses its backslash.
                    'post_content' => wp_slash( serialize_blocks( $blocks ) ),
                ],
                true
            );
            if ( is_wp_error( $updated ) ) {
                return $updated;
            }
            $created = true;
            clean_post_cache( $navigation_id );
        }

        $verified_post = get_post( $navigation_id );
        $verified      = $verified_post instanceof WP_Post
            && $this->navigation_blocks_contain_smart_item( parse_blocks( (string) $verified_post->post_content ), $url );
        if ( ! $verified ) {
            return new WP_Error( 'lmsc_rsum_navigation_verify_failed', __( 'WordPress updated the navigation but could not verify the smart item.', 'lmscrafter-user-menu-redirects' ) );
        }

        $label = get_the_title( $navigation_id );
        if ( $label === '' ) {
            $label = __( 'Selected navigation', 'lmscrafter-user-menu-redirects' );
        }

        return [
            'target'     => $target,
            'label'      => $label,
            'created'    => $created,
            'verified'   => true,
            'post_id'    => $navigation_id,
            'editor_url' => add_query_arg(
                [
                    'postId'   => $navigation_id,
                    'postType' => 'wp_navigation',
                    'canvas'   => 'edit',
                ],
                admin_url( 'site-editor.php' )
            ),
        ];
    }

    /**
     * Recursively inspect parsed Navigation blocks for the smart token.
     *
     * @param array<int,array<string,mixed>> $blocks Parsed blocks.
     */
    private function navigation_blocks_contain_smart_item( array $blocks, string $url = '#rsumloginlogout#' ): bool {
        foreach ( $blocks as $block ) {
            if ( ( $block['blockName'] ?? '' ) === 'core/navigation-link'
                && ( $block['attrs']['url'] ?? '' ) === $url ) {
                return true;
            }
            if ( ! empty( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] )
                && $this->navigation_blocks_contain_smart_item( $block['innerBlocks'], $url ) ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Whether a URL contains one of the supported smart menu tokens.
     *
     * @since 5.5.0
     * @param string $url URL to inspect.
     * @return bool
     */
    private function is_smart_menu_url( string $url ): bool {
        return strpos( $url, '#rsum' ) !== false
            || strpos( $url, '#lmscrsum' ) !== false
            || strpos( $url, '#llrm' ) !== false;
    }

    /**
     * Links shown in the account dropdown.
     *
     * @since 5.6.0
     * @return array<int,array<string,mixed>>
     */
    private function get_dropdown_items(): array {
        $items = array_filter( (array) ( $this->options['custom_menu_items'] ?? [] ), 'is_array' );
        return array_values( empty( $items ) ? LMSC_RSUM_Activator::get_defaults()['custom_menu_items'] : $items );
    }

    /** Translate the default labels; labels an administrator typed stay as they are. */
    private function translate_dropdown_label( string $label ): string {
        $defaults = [
            'Dashboard'  => __( 'Dashboard', 'lmscrafter-user-menu-redirects' ),
            'My Profile' => __( 'My Profile', 'lmscrafter-user-menu-redirects' ),
            'Log Out'    => __( 'Log Out', 'lmscrafter-user-menu-redirects' ),
        ];
        return $defaults[ $label ] ?? $label;
    }

    /**
     * Generate dropdown menu HTML for avatar.
     *
     * @since  3.4.0
     * @access private
     * @return string Dropdown menu HTML.
     */
    private function get_dropdown_menu_html(): string {
        $user = wp_get_current_user();
        
        // Get profile URL
        $profile_url = $this->get_profile_url();
        
        // Build dropdown HTML
        $html = '<div class="rsum-dropdown-menu">';
        
        // User header
        $html .= '<div class="rsum-dropdown-header">';
        $html .= '<p class="rsum-dropdown-name">' . esc_html( $user->display_name ) . '</p>';
        $html .= '<p class="rsum-dropdown-email">' . esc_html( $user->user_email ) . '</p>';
        $html .= '</div>';
        
        foreach ( $this->get_dropdown_items() as $item ) {
            $type = (string) ( $item['type'] ?? 'custom' );
            $role = (string) ( $item['role'] ?? 'all' );

            // Earlier versions stored the dashboard link for editors but showed
            // it to everyone who can write posts.
            if ( 'dashboard' === $type && 'editor' === $role ) {
                $role = 'edit_posts';
            }
            if ( '' !== $role && 'all' !== $role && ! in_array( $role, (array) $user->roles, true ) && ! current_user_can( $role ) ) {
                continue;
            }

            $url = trim( (string) ( $item['url'] ?? '' ) );
            if ( 'dashboard' === $type || '[dashboard]' === $url ) {
                $url = admin_url();
            } elseif ( 'profile' === $type || '[profile]' === $url ) {
                $url = $profile_url;
            } elseif ( 'logout' === $type || '[logout]' === $url ) {
                $url = wp_logout_url();
            } elseif ( '[home]' === $url ) {
                $url = home_url( '/' );
            }
            if ( '' === $url ) {
                continue;
            }

            $icon      = (string) ( $item['icon'] ?? '' );
            $icon_html = LMSC_RSUM_Icons::svg( $icon );
            if ( '' === $icon_html && '' !== $icon ) {
                $icon_class = false !== strpos( $icon, 'dashicons' ) ? 'dashicons ' . $icon : $icon;
                $icon_html  = '<i class="' . esc_attr( $icon_class ) . '" aria-hidden="true"></i>';
            }

            $html .= '<a href="' . esc_url( $url ) . '"'
                . ( 'logout' === $type ? ' class="rsum-logout-link"' : '' )
                . ( ! empty( $item['newtab'] ) ? ' target="_blank" rel="noopener noreferrer"' : '' ) . '>'
                . $icon_html . '<span>' . esc_html( $this->translate_dropdown_label( (string) ( $item['label'] ?? '' ) ) ) . '</span></a>';
        }

        $html .= '</div>';
        
        /**
         * Filter the dropdown menu HTML.
         *
         * @since 3.4.0
         * @param string   $html Dropdown HTML.
         * @param \WP_User $user Current user object.
         */
        return apply_filters( 'lmsc_rsum_dropdown_menu_html', $html, $user );
    }

    /**
     * Get formatted username display for menu.
     *
     * @since  3.3.0
     * @access private
     * @return string Formatted username.
     */
    private function get_username_display(): string {
        $user   = wp_get_current_user();
        $format = $this->options['username_format'] ?? 'display_name';
        $prefix = $this->options['username_prefix'] ?? '';

        // Get the appropriate name based on format
        switch ( $format ) {
            case 'first_name':
                $name = $user->first_name ?: $user->display_name;
                break;
            case 'nickname':
                $name = $user->nickname ?: $user->display_name;
                break;
            case 'username':
                $name = $user->user_login;
                break;
            default:
                $name = $user->display_name;
                break;
        }

        // Apply prefix if set
        $output = $prefix ? trim( $prefix ) . ' ' . $name : $name;

        /**
         * Filter the username display in menu.
         *
         * @since 3.3.0
         * @param string   $output Formatted output.
         * @param \WP_User $user   Current user object.
         * @param string   $format Format setting.
         * @param string   $prefix Prefix setting.
         */
        return apply_filters( 'lmsc_rsum_username_display', esc_html( $output ), $user, $format, $prefix );
    }

    /**
     * Login shortcode.
     *
     * @since 3.0.0
     * @param array<string, string>|string $atts    Shortcode attributes.
     * @param string|null                  $content Shortcode content.
     * @return string
     */
    public function shortcode_login( $atts, ?string $content = null ): string {
        if ( is_user_logged_in() ) {
            return '';
        }

        $atts = shortcode_atts( [
            'redirect' => '',
            'class'    => '',
        ], $atts, 'lmsc_rsum_login' );

        $url = $this->get_login_url( $atts['redirect'] );
        $text = $content ?: esc_html__( 'Log In', 'lmscrafter-user-menu-redirects' );
        $class = ! empty( $atts['class'] ) ? ' class="' . esc_attr( $atts['class'] ) . '"' : '';

        return sprintf( '<a href="%s"%s>%s</a>', esc_url( $url ), $class, esc_html( $text ) );
    }

    /**
     * Logout shortcode.
     *
     * @since 3.0.0
     * @param array<string, string>|string $atts    Shortcode attributes.
     * @param string|null                  $content Shortcode content.
     * @return string
     */
    public function shortcode_logout( $atts, ?string $content = null ): string {
        if ( ! is_user_logged_in() ) {
            return '';
        }

        $atts = shortcode_atts( [
            'redirect' => '',
            'class'    => '',
        ], $atts, 'lmsc_rsum_logout' );

        $url = $this->get_logout_url( $atts['redirect'] );
        $text = $content ?: esc_html__( 'Log Out', 'lmscrafter-user-menu-redirects' );
        $class = ! empty( $atts['class'] ) ? ' class="' . esc_attr( $atts['class'] ) . '"' : '';

        return sprintf( '<a href="%s"%s>%s</a>', esc_url( $url ), $class, esc_html( $text ) );
    }

    /**
     * Login/Logout toggle shortcode.
     *
     * @since 3.0.0
     * @param array<string, string>|string $atts    Shortcode attributes.
     * @param string|null                  $content Shortcode content (login|logout format).
     * @return string
     */
    public function shortcode_login_logout( $atts, ?string $content = null ): string {
        $atts = shortcode_atts( [
            'login_redirect'  => '',
            'logout_redirect' => '',
            'class'           => '',
        ], $atts, 'lmsc_rsum_login_logout' );

        // Parse content for titles
        $login_text  = esc_html__( 'Log In', 'lmscrafter-user-menu-redirects' );
        $logout_text = esc_html__( 'Log Out', 'lmscrafter-user-menu-redirects' );

        if ( $content && strpos( $content, '|' ) !== false ) {
            $parts = explode( '|', $content );
            $login_text  = trim( $parts[0] );
            $logout_text = trim( $parts[1] ?? $parts[0] );
        }

        $class = ! empty( $atts['class'] ) ? ' class="' . esc_attr( $atts['class'] ) . '"' : '';

        if ( is_user_logged_in() ) {
            $url = $this->get_logout_url( $atts['logout_redirect'] );
            return sprintf( '<a href="%s"%s>%s</a>', esc_url( $url ), $class, esc_html( $logout_text ) );
        }

        $url = $this->get_login_url( $atts['login_redirect'] );
        return sprintf( '<a href="%s"%s>%s</a>', esc_url( $url ), $class, esc_html( $login_text ) );
    }

    /**
     * Register shortcode.
     *
     * @since 3.0.0
     * @param array<string, string>|string $atts    Shortcode attributes.
     * @param string|null                  $content Shortcode content.
     * @return string
     */
    public function shortcode_register( $atts, ?string $content = null ): string {
        if ( is_user_logged_in() ) {
            return '';
        }

        $atts = shortcode_atts( [
            'class' => '',
        ], $atts, 'lmsc_rsum_register' );

        $url = $this->get_register_url();
        if ( '' === $url ) {
            return '';
        }
        $text = $content ?: esc_html__( 'Register', 'lmscrafter-user-menu-redirects' );
        $class = ! empty( $atts['class'] ) ? ' class="' . esc_attr( $atts['class'] ) . '"' : '';

        return sprintf( '<a href="%s"%s>%s</a>', esc_url( $url ), $class, esc_html( $text ) );
    }

    /**
     * Profile shortcode.
     *
     * @since 3.0.0
     * @param array<string, string>|string $atts    Shortcode attributes.
     * @param string|null                  $content Shortcode content.
     * @return string
     */
    public function shortcode_profile( $atts, ?string $content = null ): string {
        if ( ! is_user_logged_in() ) {
            return '';
        }

        $atts = shortcode_atts( [
            'class' => '',
        ], $atts, 'lmsc_rsum_profile' );

        $url = $this->get_profile_url();
        if ( '' === $url ) {
            return '';
        }
        $text = $content ?: esc_html__( 'Profile', 'lmscrafter-user-menu-redirects' );
        $class = ! empty( $atts['class'] ) ? ' class="' . esc_attr( $atts['class'] ) . '"' : '';

        return sprintf( '<a href="%s"%s>%s</a>', esc_url( $url ), $class, esc_html( $text ) );
    }

    /**
     * Process dynamic URL placeholders.
     *
     * Replaces {{username}}, {{user_slug}}, {{user_id}}, {{display_name}},
     * {{home_url}}, and {{site_url}} in redirect URLs.
     *
     * @since 3.6.0
     * @access private
     * @param string $url     The URL containing placeholders.
     * @param int    $user_id The user ID for replacement values.
     * @return string Processed URL with placeholders replaced.
     */
    private function process_redirect_placeholders( string $url, int $user_id ): string {
        if ( strpos( $url, '{{' ) === false ) {
            return $url;
        }

        $user = get_userdata( $user_id );
        if ( ! $user ) {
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

        /**
         * Filter the dynamic URL placeholder replacements.
         *
         * @since 3.6.0
         * @param array<string, string> $replacements Placeholder => value pairs.
         * @param \WP_User              $user         The user object.
         */
        $replacements = apply_filters( 'lmsc_rsum_redirect_placeholders', $replacements, $user );

        return LMSC_RSUM_Security::expand_redirect_template( $url, $replacements );
    }

    /**
     * Get redirect URL based on membership level.
     *
     * @since 3.2.0
     * @access private
     * @param int $user_id User ID to check memberships for.
     * @return string|null Redirect URL or null if no match.
     */
    private function get_membership_redirect_url( int $user_id = 0 ): ?string {
        if ( empty( $user_id ) ) {
            $user_id = get_current_user_id();
        }

        if ( empty( $user_id ) || empty( $this->options['membership_redirects'] ) ) {
            return null;
        }

        $redirects = $this->options['membership_redirects'];

        try {
            // 1. MemberPress
            if ( ! empty( $redirects['memberpress'] ) && defined( 'MEPR_VERSION' ) && class_exists( 'MeprUser' ) ) {
                $mepr_user = new \MeprUser( $user_id );
                foreach ( $redirects['memberpress'] as $product_id => $rule ) {
                    // Handle both new format {url, enabled} and legacy string format.
                    $url     = is_array( $rule ) ? ( $rule['url'] ?? '' ) : $rule;
                    $enabled = is_array( $rule ) ? ! empty( $rule['enabled'] ) : ! empty( $rule );
                    if ( $enabled && ! empty( $url ) && $mepr_user->is_active_on_membership( (int) $product_id ) ) {
                        return $url;
                    }
                }
            }

            // 2. WooCommerce Memberships
            if ( ! empty( $redirects['wc_memberships'] ) && function_exists( 'wc_memberships_is_user_member' ) ) {
                foreach ( $redirects['wc_memberships'] as $plan_id => $rule ) {
                    $url     = is_array( $rule ) ? ( $rule['url'] ?? '' ) : $rule;
                    $enabled = is_array( $rule ) ? ! empty( $rule['enabled'] ) : ! empty( $rule );
                    if ( $enabled && ! empty( $url ) && wc_memberships_is_user_member( $user_id, (int) $plan_id ) ) {
                        return $url;
                    }
                }
            }

            // 3. Paid Memberships Pro
            if ( ! empty( $redirects['pmpro'] ) && function_exists( 'pmpro_hasMembershipLevel' ) ) {
                foreach ( $redirects['pmpro'] as $level_id => $rule ) {
                    $url     = is_array( $rule ) ? ( $rule['url'] ?? '' ) : $rule;
                    $enabled = is_array( $rule ) ? ! empty( $rule['enabled'] ) : ! empty( $rule );
                    if ( $enabled && ! empty( $url ) && pmpro_hasMembershipLevel( (int) $level_id, $user_id ) ) {
                        return $url;
                    }
                }
            }
        } catch ( \Throwable $e ) {
            // Silently fail — do not crash the site for a redirect.
            return null;
        }

        return null;
    }

    /**
     * Filter registration redirect.
     *
     * @since 3.0.0
     * @param string $redirect_url Current redirect URL.
     * @return string
     */
    public function filter_registration_redirect( $redirect_url = '' ): string {
        $redirect_url = (string) ( $redirect_url ?? '' );

        if ( ! empty( $this->options['register_redirect'] ) ) {
            $this->trust_registration_destination();
            return wp_validate_redirect( LMSC_RSUM_Security::prepare_redirect_url( (string) $this->options['register_redirect'] ), $redirect_url );
        }

        return $redirect_url;
    }

    /**
     * Log a redirect event to the activity log.
     *
     * @since 4.0.0
     * @param WP_User $user             The user being redirected.
     * @param string  $redirect_type    'login' or 'logout'.
     * @param string  $rule_type        Which rule matched (e.g. 'role', 'global').
     * @param string  $rule_detail      Human-readable detail.
     * @param string  $destination_url  Where the user is going.
     * @param string  $source           Where the login came from.
     * @return void
     */
    private function log_redirect( $user, string $redirect_type, string $rule_type, string $rule_detail, string $destination_url, string $source = 'wp-login' ): void {
        if ( ! ( $user instanceof WP_User ) ) {
            return;
        }

        $source = $this->get_current_redirect_source( $source );
        $key    = $this->get_pending_log_key( $redirect_type, $user, $source );

        // Priority-99 legacy evaluation is only a candidate. The late v5
        // resolver may replace it, so defer persistence until the final filter
        // observes the accepted URL.
        $this->pending_redirect_logs[ $key ] = [
            'user_id'         => $user->ID,
            'username'        => $user->user_login,
            'redirect_type'   => $redirect_type,
            'rule_type'       => $rule_type,
            'rule_detail'     => $rule_detail,
            'destination_url' => $destination_url,
            'source'          => $source,
        ];
    }

    /**
     * Persist a structured v5 decision after the resolver accepts it.
     *
     * @since 5.5.0
     * @param array<string,mixed> $decision Resolver decision.
     * @param WP_User             $user     Redirected user.
     * @return void
     */
    public function log_resolved_rule( array $decision, WP_User $user ): void {
        if ( empty( $decision['matched'] ) || empty( $decision['destination_valid'] ) ) {
            return;
        }

        $condition = sanitize_key( (string) ( $decision['condition_type'] ?? 'rule' ) );
        $label     = (string) ( $decision['condition_label'] ?? $condition );
        $value     = (string) ( $decision['condition_value'] ?? '' );
        if ( LMSC_RSUM_Redirect_Log::is_logging_enabled() ) {
            $value = ( new LMSC_RSUM_Rule_Resolver() )->describe_value( $condition, $value );
        }
        $detail    = $value !== '' ? $label . ': ' . $value : $label;
        $source    = sanitize_key( (string) ( $decision['source'] ?? 'wp-login' ) );

        $event = [
            'user_id'         => $user->ID,
            'username'        => $user->user_login,
            'redirect_type'   => (string) ( $decision['direction'] ?? 'login' ),
            'rule_type'       => $condition !== '' ? $condition : 'rule',
            'rule_detail'     => $detail,
            'destination_url' => (string) ( $decision['url'] ?? '' ),
            'source'          => $source !== '' ? $source : 'wp-login',
        ];

        // Replace any legacy candidate, but still wait for the last redirect
        // filter so later third-party filters cannot make the activity log lie.
        // A source this plugin does not know has no last filter to wait for.
        $known_sources = array_merge( [ 'wp-login', 'wp-logout' ], array_column( LMSC_RSUM_Form_Bridges::LOGIN_FILTERS, 0 ) );
        if ( ! in_array( $event['source'], $known_sources, true ) ) {
            $this->write_redirect_log( $event );
            return;
        }

        $key = $this->get_pending_log_key( $event['redirect_type'], $user, $event['source'] );
        $this->pending_redirect_logs[ $key ] = $event;
    }

    /** Final hook for the standard login filter. */
    public function finalize_login_redirect( $redirect_to = '', $request = '', $user = null ): string {
        return $this->finalize_redirect_log( 'login', (string) $redirect_to, $user, 'wp-login' );
    }

    /** Final hook for the standard logout filter. */
    public function finalize_logout_redirect( $redirect_to = '', $request = '', $user = null ): string {
        return $this->finalize_redirect_log( 'logout', (string) $redirect_to, $user, 'wp-logout' );
    }

    /** Final hook for the login form of another plugin. */
    public function finalize_form_login_redirect( ...$args ): string {
        return $this->finalize_redirect_log( 'login', (string) $args[0], LMSC_RSUM_Form_Bridges::get_current_user( $args ), 'wp-login' );
    }

    /** Capture a logout user for integrations whose redirect filter passes only a URL. */
    public function capture_logout_user( $user_id = 0, $user = null ): void {
        if ( $user instanceof WP_User ) {
            $this->logout_user = $user;
            return;
        }
        $candidate = $user_id ? get_user_by( 'id', (int) $user_id ) : null;
        $this->logout_user = $candidate instanceof WP_User ? $candidate : null;
    }

    /** Apply legacy/global logout fallback before the late v5 MemberPress resolver. */
    public function filter_mepr_logout_redirect( $redirect_to = '' ): string {
        if ( ! ( $this->logout_user instanceof WP_User ) ) {
            return (string) $redirect_to;
        }
        return $this->filter_logout_redirect( (string) $redirect_to, '', $this->logout_user );
    }

    /** Persist the final MemberPress-native logout destination. */
    public function finalize_integration_logout_redirect( $redirect_to = '' ): string {
        return $this->finalize_redirect_log( 'logout', (string) $redirect_to, $this->logout_user, 'memberpress' );
    }

    /**
     * Persist a legacy/fallback candidate only after all redirect filters ran.
     *
     * @param 'login'|'logout' $direction
     * @param string           $final_url
     * @param mixed            $user
     * @param string           $source
     */
    private function finalize_redirect_log( string $direction, string $final_url, $user, string $source ): string {
        if ( ! ( $user instanceof WP_User ) ) {
            return $final_url;
        }

        $source = $this->get_current_redirect_source( $source );
        $key    = $this->get_pending_log_key( $direction, $user, $source );

        if ( ! isset( $this->pending_redirect_logs[ $key ] ) ) {
            return $final_url;
        }

        $event = $this->pending_redirect_logs[ $key ];
        unset( $this->pending_redirect_logs[ $key ] );
        $event['destination_url'] = $final_url;

        $fingerprint = $this->get_log_fingerprint( $event );
        if ( isset( $this->logged_redirects[ $fingerprint ] ) ) {
            return $final_url;
        }

        // Legacy first-login state is committed only when its candidate is the
        // final accepted redirect. v5 decisions commit their own effects.
        if ( ( $event['rule_type'] ?? '' ) === 'first_login' && empty( get_user_meta( $user->ID, 'lmsc_rsum_first_login', true ) ) ) {
            update_user_meta( $user->ID, 'lmsc_rsum_first_login', time() );
        }

        $this->write_redirect_log( $event );
        return $final_url;
    }

    /** @param array<string,mixed> $event */
    private function write_redirect_log( array $event ): void {
        if ( ! class_exists( 'LMSC_RSUM_Redirect_Log' ) || empty( $event['destination_url'] ) ) {
            return;
        }

        $fingerprint = $this->get_log_fingerprint( $event );
        if ( isset( $this->logged_redirects[ $fingerprint ] ) ) {
            return;
        }

        if ( LMSC_RSUM_Redirect_Log::log( $event ) ) {
            $this->logged_redirects[ $fingerprint ] = true;
        }
    }

    private function get_pending_log_key( string $direction, WP_User $user, string $source ): string {
        return sanitize_key( $direction ) . ':' . (int) $user->ID . ':' . sanitize_key( $source );
    }

    /** @param array<string,mixed> $event */
    private function get_log_fingerprint( array $event ): string {
        return md5( implode( '|', [
            (string) ( $event['redirect_type'] ?? '' ),
            (string) ( $event['user_id'] ?? 0 ),
            (string) ( $event['destination_url'] ?? '' ),
            (string) ( $event['source'] ?? '' ),
        ] ) );
    }

    private function get_current_redirect_source( string $fallback ): string {
        $source = LMSC_RSUM_Form_Bridges::get_current_source();
        if ( '' !== $source ) {
            return $source;
        }
        if ( 'mepr_process_logout_redirect_url' === current_filter() ) {
            return 'memberpress';
        }
        return sanitize_key( $fallback ) ?: 'wp-login';
    }

    /** Whether legacy conditional arrays still own runtime behavior. */
    private function legacy_rules_are_active(): bool {
        $migration_state = get_option( 'lmsc_rsum_migration_v5_done' );
        return ! $migration_state || 'restored' === $migration_state;
    }

    /** The first-login page from Settings, or an empty string when it does not apply. */
    private function resolve_first_login_page( WP_User $user ): string {
        if ( empty( $this->options['first_login_redirect'] ) || ! empty( get_user_meta( $user->ID, 'lmsc_rsum_first_login', true ) ) ) {
            return '';
        }
        // The meta is written only after this destination survives every later
        // filter; see finalize_redirect_log().
        $url = $this->resolve_configured_url( (string) $this->options['first_login_redirect'], $user, '' );
        if ( '' !== $url ) {
            $this->log_redirect( $user, 'login', 'first_login', 'First login', $url, 'wp-login' );
        }
        return $url;
    }

    /** Apply the first-login page and the global login fallback from Settings. */
    private function resolve_login_fallback( string $redirect_to, WP_User $user ): string {
        $first_login_url = $this->resolve_first_login_page( $user );
        if ( '' !== $first_login_url ) {
            return $first_login_url;
        }

        if ( $redirect_to !== '' && $redirect_to !== admin_url() && $redirect_to !== admin_url( 'profile.php' ) ) {
            return $redirect_to;
        }

        $redirect_type = $this->options['login_redirect_type'] ?? 'home';
        if ( $redirect_type === 'default' ) {
            return $redirect_to;
        }
        if ( $redirect_type === 'home' ) {
            $url = home_url();
            $this->log_redirect( $user, 'login', 'global', 'Home page', $url, 'wp-login' );
            return $url;
        }

        if ( $redirect_type === 'referrer' ) {
            $referrer = $this->get_login_referrer();
            $url      = '' !== $referrer ? $referrer : home_url();
            $this->log_redirect( $user, 'login', 'global', '' !== $referrer ? 'Referrer' : 'Referrer fallback to home', $url, 'wp-login' );
            return $url;
        }

        if ( ! empty( $this->options['login_redirect'] ) ) {
            $url = $this->resolve_configured_url( (string) $this->options['login_redirect'], $user, home_url() );
            $this->log_redirect( $user, 'login', 'global', 'Custom URL', $url, 'wp-login' );
            return $url;
        }

        return $redirect_to;
    }

    /** Apply a per-link destination, then the global logout fallback from Settings. */
    private function resolve_logout_fallback( string $redirect_to, WP_User $user, string $request = '' ): string {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- wp-login.php verified the log-out nonce before this filter.
        if ( '' !== $request && ! empty( $_REQUEST[ self::EXPLICIT_LOGOUT_ARG ] ) ) {
            $url = wp_validate_redirect( LMSC_RSUM_Security::prepare_redirect_url( $request ), '' );
            if ( '' !== $url ) {
                $this->log_redirect( $user, 'logout', 'menu_link', 'Logout link', $url, 'wp-logout' );
                return $url;
            }
        }

        $logout_type = $this->options['logout_redirect_type'] ?? 'home';
        if ( $logout_type === 'default' ) {
            return $redirect_to;
        }
        if ( $logout_type === 'home' ) {
            $url = home_url();
            $this->log_redirect( $user, 'logout', 'global_logout', 'Home page', $url, 'wp-logout' );
            return $url;
        }
        if ( $logout_type === 'login' ) {
            $url = $this->navigation_destinations->login()['url'];
            LMSC_RSUM_Security::trust_configured_host( $url );
            $this->log_redirect( $user, 'logout', 'global_logout', 'Login page', $url, 'wp-logout' );
            return $url;
        }
        if ( ! empty( $this->options['logout_redirect'] ) ) {
            $url = $this->resolve_configured_url( (string) $this->options['logout_redirect'], $user, $redirect_to );
            $this->log_redirect( $user, 'logout', 'global_logout', 'Custom URL', $url, 'wp-logout' );
            return $url;
        }
        return $redirect_to;
    }

    /** Expand and validate a destination saved in Settings. */
    private function resolve_configured_url( string $template, WP_User $user, string $fallback ): string {
        LMSC_RSUM_Security::trust_configured_host( $template );
        return wp_validate_redirect(
            LMSC_RSUM_Security::prepare_redirect_url( $this->process_redirect_placeholders( $template, $user->ID ) ),
            $fallback
        );
    }

    /**
     * Keep the visitor's previous page in the login form.
     *
     * The form posts back to wp-login.php, so by the time a login succeeds the
     * browser's referrer is the login page itself.
     *
     * @since 5.6.0
     */
    public function print_referrer_field(): void {
        if ( 'referrer' !== ( $this->options['login_redirect_type'] ?? '' ) ) {
            return;
        }
        $referrer = $this->get_login_referrer();
        if ( '' !== $referrer ) {
            printf( '<input type="hidden" name="%s" value="%s" />', esc_attr( self::REFERRER_FIELD ), esc_url( $referrer ) );
        }
    }

    /** Page the visitor came from, or an empty string when it is not usable. */
    private function get_login_referrer(): string {
        // phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- Validated as a same-site URL below.
        $referrer = isset( $_POST[ self::REFERRER_FIELD ] )
            ? wp_unslash( (string) $_POST[ self::REFERRER_FIELD ] )
            : (string) wp_get_raw_referer();
        // phpcs:enable
        $referrer = wp_validate_redirect( LMSC_RSUM_Security::prepare_redirect_url( $referrer ), '' );
        if ( '' === $referrer || false !== strpos( $referrer, 'wp-login.php' ) || false !== strpos( $referrer, 'wp-admin' ) ) {
            return '';
        }

        // Returning a signed-in member to the login page would look like a failed login.
        $login_page = untrailingslashit( (string) strtok( (string) ( $this->options['login_url'] ?? '' ), '?' ) );
        return '' !== $login_page && untrailingslashit( (string) strtok( $referrer, '?' ) ) === $login_page ? '' : $referrer;
    }

    /**
     * Filter login redirect.
     *
     * Priority-based redirect evaluation chain:
     * 1. Individual User (highest)
     * 1.5. First Login
     * 2. WooCommerce Product
     * 3. LMS Course
     * 4. Membership
     * 5. Role
     * 6. Global (lowest)
     *
     * @since 3.0.0
     * @param string           $redirect_to Default redirect URL.
     * @param string           $request     Original request URL.
     * @param WP_User|WP_Error $user        User object or error.
     * @return string
     */
    public function filter_login_redirect( $redirect_to = '', $request = '', $user = null ): string {
        $redirect_to = (string) ( $redirect_to ?? '' );
        $request     = (string) ( $request ?? '' );

        // If there's an error or no user, return default
        if ( is_wp_error( $user ) || ! ( $user instanceof WP_User ) ) {
            return $redirect_to;
        }

        // Someone who signs in while paying returns to the order.
        if ( LMSC_RSUM_Rule_Resolver::is_checkout_url( $request ) || LMSC_RSUM_Rule_Resolver::is_checkout_url( $redirect_to ) ) {
            return $redirect_to;
        }

        // Once migration succeeds, the Rules repository is authoritative.
        // Legacy arrays remain only as a rollback source; global fallbacks are
        // still read from Settings and run before the v5 resolver.
        if ( ! $this->legacy_rules_are_active() ) {
            return $this->resolve_login_fallback( $redirect_to, $user );
        }

        // 1. Individual User Rules (Priority: Highest)
        if ( ! empty( $this->options['user_redirects'] ) ) {
            foreach ( $this->options['user_redirects'] as $rule ) {
                if ( ! empty( $rule['enabled'] ) && (int) $rule['user_id'] === $user->ID && ! empty( $rule['url'] ) ) {
                    $url = $this->process_redirect_placeholders( $rule['url'], $user->ID );
                    $this->log_redirect( $user, 'login', 'individual_user', 'User #' . $user->ID, $url, 'wp-login' );
                    return wp_validate_redirect( esc_url_raw( $url ), $redirect_to );
                }
            }
        }

        // 1.5. First Login Redirect (Priority: Very High)
        if ( ! empty( $this->options['first_login_redirect'] ) ) {
            $first_login = get_user_meta( $user->ID, 'lmsc_rsum_first_login', true );
            if ( empty( $first_login ) ) {
                $url = $this->process_redirect_placeholders( $this->options['first_login_redirect'], $user->ID );
                $this->log_redirect( $user, 'login', 'first_login', 'First login', $url, 'wp-login' );
                return wp_validate_redirect( esc_url_raw( $url ), $redirect_to );
            }
        }

        // 2. WooCommerce Product & Subscription-Based (Priority: High)
        if ( class_exists( 'WooCommerce' ) && ! empty( $this->options['wc_product_redirects'] ) ) {
            $has_subscriptions = class_exists( 'WC_Subscriptions' ) && function_exists( 'wcs_user_has_subscription' );

            foreach ( $this->options['wc_product_redirects'] as $rule ) {
                if ( empty( $rule['enabled'] ) || empty( $rule['url'] ) ) {
                    continue;
                }

                // Check subscriptions first (active subscriptions take priority over one-time purchases)
                $match = false;
                if ( $has_subscriptions && wcs_user_has_subscription( $user->ID, (int) $rule['product_id'], 'active' ) ) {
                    $match = true;
                } elseif ( wc_customer_bought_product( $user->user_email, $user->ID, $rule['product_id'] ) ) {
                    $match = true;
                }

                if ( $match ) {
                    $url = $this->process_redirect_placeholders( $rule['url'], $user->ID );
                    $this->log_redirect( $user, 'login', 'woocommerce_product', 'Product #' . $rule['product_id'], $url, 'wp-login' );
                    return wp_validate_redirect( esc_url_raw( $url ), $redirect_to );
                }
            }
        }

        // 3. LMS Course-Based (Priority: Medium-High)
        // LearnDash Courses
        if ( ! empty( $this->options['learndash_redirects'] ) && class_exists( 'SFWD_LMS' ) && function_exists( 'sfwd_lms_has_access' ) ) {
            foreach ( $this->options['learndash_redirects'] as $rule ) {
                $course_id = (int) ( $rule['course_id'] ?? 0 );
                if ( $course_id <= 0 || 'sfwd-courses' !== get_post_type( $course_id ) ) {
                    continue;
                }
                if ( ! empty( $rule['enabled'] ) && ! empty( $rule['url'] ) && sfwd_lms_has_access( $course_id, $user->ID ) ) {
                    $url = $this->process_redirect_placeholders( $rule['url'], $user->ID );
                    $this->log_redirect( $user, 'login', 'learndash_course', 'Course #' . $course_id, $url, 'wp-login' );
                    return wp_validate_redirect( esc_url_raw( $url ), $redirect_to );
                }
            }
        }
        // LearnDash Groups
        if ( ! empty( $this->options['learndash_group_redirects'] ) && class_exists( 'SFWD_LMS' ) && function_exists( 'learndash_is_user_in_group' ) ) {
            foreach ( $this->options['learndash_group_redirects'] as $rule ) {
                $group_id = (int) ( $rule['group_id'] ?? 0 );
                if ( $group_id <= 0 || 'groups' !== get_post_type( $group_id ) ) {
                    continue;
                }
                if ( ! empty( $rule['enabled'] ) && ! empty( $rule['url'] ) && learndash_is_user_in_group( $user->ID, $group_id ) ) {
                    $url = $this->process_redirect_placeholders( $rule['url'], $user->ID );
                    return wp_validate_redirect( esc_url_raw( $url ), $redirect_to );
                }
            }
        }
        // LifterLMS
        if ( ! empty( $this->options['lifterlms_redirects'] ) && class_exists( 'LifterLMS' ) && function_exists( 'llms_is_user_enrolled' ) ) {
            foreach ( $this->options['lifterlms_redirects'] as $rule ) {
                if ( ! empty( $rule['enabled'] ) && ! empty( $rule['url'] ) && llms_is_user_enrolled( $user->ID, $rule['course_id'] ) ) {
                    $url = $this->process_redirect_placeholders( $rule['url'], $user->ID );
                    return wp_validate_redirect( esc_url_raw( $url ), $redirect_to );
                }
            }
        }
        // TutorLMS
        if ( ! empty( $this->options['tutorlms_redirects'] ) && function_exists( 'tutor_utils' ) ) {
            foreach ( $this->options['tutorlms_redirects'] as $rule ) {
                if ( ! empty( $rule['enabled'] ) && ! empty( $rule['url'] ) && tutor_utils()->is_enrolled( (int) $rule['course_id'], $user->ID ) ) {
                    $url = $this->process_redirect_placeholders( $rule['url'], $user->ID );
                    return wp_validate_redirect( esc_url_raw( $url ), $redirect_to );
                }
            }
        }

        // 4. Membership Based Redirection (Priority: Medium)
        $membership_url = $this->get_membership_redirect_url( $user->ID );

        if ( ! empty( $membership_url ) ) {
            $membership_url = $this->process_redirect_placeholders( $membership_url, $user->ID );
            $this->log_redirect( $user, 'login', 'membership', 'Membership redirect', $membership_url, 'wp-login' );
            return wp_validate_redirect( esc_url_raw( $membership_url ), $redirect_to );
        }

        // 5. Role Based Redirection (Priority: Medium-Low)
        if ( ! empty( $this->options['role_redirects'] ) ) {
            foreach ( $this->options['role_redirects'] as $rule ) {
                if ( ! empty( $rule['enabled'] ) && in_array( $rule['role'], (array) $user->roles, true ) && ! empty( $rule['url'] ) ) {
                    $url = $this->process_redirect_placeholders( $rule['url'], $user->ID );
                    $this->log_redirect( $user, 'login', 'role', 'Role: ' . $rule['role'], $url, 'wp-login' );
                    return wp_validate_redirect( esc_url_raw( $url ), $redirect_to );
                }
            }
        }

        // 6. Global Login Redirect (Priority: Low)
        return $this->resolve_login_fallback( $redirect_to, $user );
    }

    /**
     * Filter the destination of another plugin's login form.
     *
     * The form has already chosen a page, so only the first-login page can
     * replace it here. Redirect rules run later, in the rule resolver.
     *
     * @since 5.6.1
     * @param mixed ...$args Arguments of the filter, destination first.
     */
    public function filter_form_login_redirect( ...$args ): string {
        $redirect_to = (string) $args[0];
        $user        = LMSC_RSUM_Form_Bridges::get_current_user( $args );
        if ( null === $user ) {
            return $redirect_to;
        }
        if ( '' === $redirect_to || $this->legacy_rules_are_active() ) {
            return $this->filter_login_redirect( $redirect_to, '', $user );
        }
        if ( LMSC_RSUM_Rule_Resolver::is_checkout_url( $redirect_to ) ) {
            return $redirect_to;
        }
        $first_login_url = $this->resolve_first_login_page( $user );
        return '' !== $first_login_url ? $first_login_url : $redirect_to;
    }

    /**
     * Filter logout redirect.
     *
     * Determines where users go after logout, with role and membership awareness.
     *
     * @since 3.6.0
     * @param string $redirect_to Requested redirect URL.
     * @param string $request     Original request URL.
     * @param object $user        User object (WP_User before logout completes).
     * @return string
     */
    public function filter_logout_redirect( $redirect_to = '', $request = '', $user = null ): string {
        $redirect_to = (string) ( $redirect_to ?? '' );
        $request     = (string) ( $request ?? '' );

        if ( ! ( $user instanceof \WP_User ) ) {
            return $redirect_to;
        }

        // Once migration succeeds, only the global Settings fallback runs
        // here; the unified resolver applies conditional rules afterwards.
        if ( ! $this->legacy_rules_are_active() ) {
            return $this->resolve_logout_fallback( $redirect_to, $user, $request );
        }

        // 1. Membership-based logout redirect
        if ( ! empty( $this->options['membership_logout_redirects'] ) ) {
            $logout_redirects = $this->options['membership_logout_redirects'];

            // MemberPress
            if ( ! empty( $logout_redirects['memberpress'] ) && defined( 'MEPR_VERSION' ) && class_exists( 'MeprUser' ) ) {
                $mepr_user = new \MeprUser( $user->ID );
                foreach ( $logout_redirects['memberpress'] as $product_id => $rule ) {
                    if ( is_string( $rule ) ) {
                        $rule = [ 'url' => $rule, 'enabled' => ! empty( $rule ) ];
                    }
                    if ( ! empty( $rule['enabled'] ) && ! empty( $rule['url'] ) && $mepr_user->is_active_on_membership( (int) $product_id ) ) {
                        $url = $this->process_redirect_placeholders( $rule['url'], $user->ID );
                        $this->log_redirect( $user, 'logout', 'membership_logout', 'MemberPress #' . $product_id, $url, 'wp-logout' );
                        return wp_validate_redirect( esc_url_raw( $url ), $redirect_to );
                    }
                }
            }

            // Paid Memberships Pro
            if ( ! empty( $logout_redirects['pmpro'] ) && function_exists( 'pmpro_hasMembershipLevel' ) ) {
                foreach ( $logout_redirects['pmpro'] as $level_id => $rule ) {
                    if ( is_string( $rule ) ) {
                        $rule = [ 'url' => $rule, 'enabled' => ! empty( $rule ) ];
                    }
                    if ( ! empty( $rule['enabled'] ) && ! empty( $rule['url'] ) && pmpro_hasMembershipLevel( (int) $level_id, $user->ID ) ) {
                        $url = $this->process_redirect_placeholders( $rule['url'], $user->ID );
                        $this->log_redirect( $user, 'logout', 'membership_logout', 'PMPro Level #' . $level_id, $url, 'wp-logout' );
                        return wp_validate_redirect( esc_url_raw( $url ), $redirect_to );
                    }
                }
            }
        }

        // 2. Role-based logout redirect
        if ( ! empty( $this->options['role_logout_redirects'] ) ) {
            foreach ( $this->options['role_logout_redirects'] as $rule ) {
                if ( ! empty( $rule['enabled'] ) && in_array( $rule['role'], (array) $user->roles, true ) && ! empty( $rule['url'] ) ) {
                    $url = $this->process_redirect_placeholders( $rule['url'], $user->ID );
                    $this->log_redirect( $user, 'logout', 'role_logout', 'Role: ' . $rule['role'], $url, 'wp-logout' );
                    return wp_validate_redirect( esc_url_raw( $url ), $redirect_to );
                }
            }
        }

        // 3. Global logout redirect (fallback)
        return $this->resolve_logout_fallback( $redirect_to, $user, $request );
    }

    /**
     * Filter nav menu item output to properly render avatar HTML.
     *
     * WordPress's default menu walker escapes HTML in titles. This filter
     * replaces the escaped avatar HTML with the actual avatar for our special menu items.
     *
     * @since 3.4.0
     * Language switchers and other plugins add their own item classes, and some
     * walkers pass $args as an array, so nothing is assumed about the types.
     *
     * @param mixed $item_output The menu item's starting HTML output.
     * @param mixed $item        Menu item data object.
     * @return mixed Modified menu item output.
     */
    public function render_avatar_in_menu( $item_output, $item = null ) {
        // Check if this is an avatar menu item
        if ( ! is_string( $item_output ) || ! is_object( $item ) || ! is_array( $item->classes ?? null ) || ! in_array( 'rsum-avatar-item', $item->classes, true ) ) {
            return $item_output;
        }

        // Only for logged-in users
        if ( ! is_user_logged_in() ) {
            return $item_output;
        }

        // Get the actual avatar HTML
        $avatar_html = $this->get_user_avatar();

        if ( empty( $avatar_html ) ) {
            return $item_output;
        }

        // Keep the interactive dropdown outside the profile link. Links nested
        // inside another link are invalid HTML and inaccessible. An avatar with
        // its own submenu does not need a second one.
        $dropdown_html = ! empty( $this->options['dropdown_menu_enabled'] ) && ! in_array( 'menu-item-has-children', $item->classes, true )
            ? $this->get_dropdown_menu_html()
            : '';

        return $this->replace_link_content( $item_output, $avatar_html ) . $dropdown_html;
    }

    /** Replace what the first link contains and keep the markup around it. */
    private function replace_link_content( string $html, string $content ): string {
        return preg_replace_callback(
            '/(<a\b[^>]*>)(.*?)(<\/a>)/is',
            static fn( array $matches ): string => $matches[1] . $content . $matches[3],
            $html,
            1
        ) ?? $html;
    }

    /**
     * Filter nav menu item output to properly render username display.
     *
     * @since 3.4.0
     * @param mixed $item_output The menu item's starting HTML output.
     * @param mixed $item        Menu item data object.
     * @return mixed Modified menu item output.
     */
    public function render_username_in_menu( $item_output, $item = null ) {
        // Check if this is a username menu item
        if ( ! is_string( $item_output ) || ! is_object( $item ) || ! is_array( $item->classes ?? null ) || ! in_array( 'rsum-username-item', $item->classes, true ) ) {
            return $item_output;
        }

        // Only for logged-in users
        if ( ! is_user_logged_in() ) {
            return $item_output;
        }

        // Get the actual username
        $username_html = $this->get_username_display();

        // The walker already printed the name from the item title. Replace the
        // link only for walkers that ignore it, so icons and wrappers survive.
        if ( empty( $username_html ) || false !== strpos( $item_output, $username_html ) ) {
            return $item_output;
        }

        return $this->replace_link_content( $item_output, esc_html( $username_html ) );
    }
}
