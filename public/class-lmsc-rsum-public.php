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

/**
 * Class LMSC_RSUM_Public
 *
 * Public functionality for menu items and shortcodes.
 *
 * @since 3.0.0
 */
class LMSC_RSUM_Public {

    /**
     * Plugin options.
     *
     * @since  3.0.0
     * @access private
     * @var    array<string, mixed>
     */
    private array $options;

    /**
     * Constructor.
     *
     * @since 3.0.0
     * @param array<string, mixed> $options Plugin options.
     */
    public function __construct( array $options ) {
        $this->options = $options;
    }

    /**
     * Setup caching compatibility for logged-in users.
     *
     * Tells caching plugins to exclude pages with user-specific content.
     *
     * @since 3.4.0
     * @return void
     */
    public function setup_caching_compatibility(): void {
        // Only apply for logged-in users who will see personalized content
        if ( ! is_user_logged_in() ) {
            return;
        }

        // Add Vary: Cookie header so caches can differentiate logged-in vs logged-out responses.
        // We do NOT set aggressive no-cache headers — those destroy site performance.
        // Caching plugins (WP Rocket, LiteSpeed, etc.) already handle logged-in users properly.
        add_action( 'send_headers', [ $this, 'add_cache_headers' ] );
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
            header( 'Vary: Cookie' );
        }
    }

    /**
     * Add URI patterns to exclude from WP Rocket cache.
     *
     * @since 3.4.0
     * @param array<int, string> $uris URIs to reject.
     * @return array<int, string>
     */
    public function cache_reject_uri( array $uris ): array {
        // Only exclude pages that actually use our dynamic menu content.
        // WP Rocket handles logged-in user caching separately via its own settings.
        return $uris;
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

        // Always allow administrators to see admin bar (security measure)
        if ( in_array( 'administrator', $user_roles, true ) ) {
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

        // Never restrict administrators
        if ( in_array( 'administrator', $user_roles, true ) ) {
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
        $redirect_url = $this->options['restrict_admin_redirect'] ?? '';
        if ( empty( $redirect_url ) ) {
            $redirect_url = home_url();
        }

        wp_safe_redirect( esc_url_raw( $redirect_url ) );
        exit;
    }

    /**
     * Enqueue public styles (conditional).
     *
     * @since 3.3.0
     * @return void
     */
    public function enqueue_styles(): void {
        // Only load CSS if avatar is enabled or we're on a page with menus
        $avatar_enabled = $this->options['avatar_enabled'] ?? true;
        
        // Check if we need to load styles (has menu locations or avatar enabled)
        if ( ! $avatar_enabled && ! has_nav_menu( 'primary' ) && ! has_nav_menu( 'secondary' ) ) {
            // Still check for any registered menu location
            $locations = get_nav_menu_locations();
            if ( empty( $locations ) ) {
                return; // No menus, no need for styles
            }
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

        // Font Awesome: Check if enabled in settings
        // Note: External CDN removed per WordPress.org guidelines
        // Users can load Font Awesome via their theme or a dedicated plugin
        $fontawesome_enabled = $this->options['fontawesome_enabled'] ?? true;
        if ( $fontawesome_enabled ) {
            // Check if Font Awesome is already registered by theme
            if ( ! wp_style_is( 'font-awesome', 'registered' ) && ! wp_style_is( 'fontawesome', 'registered' ) ) {
                // Font Awesome must be provided by theme or user
                // We cannot load external CDN per WordPress.org guidelines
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
     * @since  3.3.0
     * @access private
     * @return string CSS styles.
     */
    private function generate_dynamic_css(): string {
        $css = '';

        // Avatar shape
        $avatar_style = $this->options['avatar_style'] ?? 'circle';
        switch ( $avatar_style ) {
            case 'circle':
                $border_radius = '50%';
                break;
            case 'rounded':
                $border_radius = '8px';
                break;
            case 'square':
            case 'hexagon': // Hexagon uses clip-path
                $border_radius = '0';
                break;
            default:
                $border_radius = '50%';
                break;
        }

        // Avatar border
        $border_width = absint( $this->options['avatar_border_width'] ?? 2 );
        $border_color = $this->options['avatar_border_color'] ?? '#ffffff';
        $border_type = $this->options['avatar_border_type'] ?? 'solid';

        // Avatar shadow
        $shadow = ! empty( $this->options['avatar_shadow'] ) 
            ? '0 2px 8px rgba(0, 0, 0, 0.1)' 
            : 'none';

        // Glow effect
        $glow_enabled = ! empty( $this->options['avatar_glow'] );
        $glow_shadow = '';
        if ( $glow_enabled && $border_type === 'gradient' ) {
            $gradient_start = $this->options['avatar_gradient_start'] ?? '#667eea';
            $glow_shadow = ", 0 0 20px " . esc_attr( $gradient_start ) . "80, 0 0 40px " . esc_attr( $gradient_start ) . "40";
        } elseif ( $glow_enabled ) {
            $glow_shadow = ", 0 0 15px " . esc_attr( $border_color ) . "80";
        }

        // Hexagon shape CSS
        if ( $avatar_style === 'hexagon' ) {
            $css .= ".rsum-avatar-item .rsum-avatar-wrapper {\n";
            $css .= "    position: relative;\n";
            $css .= "    display: inline-block;\n";
            $css .= "    clip-path: polygon(50% 0%, 100% 25%, 100% 75%, 50% 100%, 0% 75%, 0% 25%);\n";
            if ( $border_type === 'gradient' ) {
                $gradient_start = $this->options['avatar_gradient_start'] ?? '#8b5cf6';
                $gradient_end = $this->options['avatar_gradient_end'] ?? '#06b6d4';
                $css .= "    background: linear-gradient(135deg, " . esc_attr( $gradient_start ) . ", " . esc_attr( $gradient_end ) . ");\n";
                $css .= "    padding: 4px;\n";
            }
            $css .= "}\n";

            $css .= ".rsum-avatar-item .rsum-avatar {\n";
            $css .= "    clip-path: polygon(50% 0%, 100% 25%, 100% 75%, 50% 100%, 0% 75%, 0% 25%);\n";
            $css .= "    border-radius: 0 !important;\n";
            $css .= "    display: block;\n";
            $css .= "}\n";
        }
        // Build avatar CSS based on border type
        elseif ( $border_type === 'gradient' && $border_width > 0 ) {
            // Gradient ring using pseudo-element technique
            $gradient_start = $this->options['avatar_gradient_start'] ?? '#667eea';
            $gradient_end = $this->options['avatar_gradient_end'] ?? '#764ba2';
            $gradient_angle = $this->options['avatar_gradient_angle'] ?? '135';

            // Container for gradient ring
            $css .= ".rsum-avatar-item .rsum-avatar-wrapper {\n";
            $css .= "    position: relative;\n";
            $css .= "    display: inline-block;\n";
            $css .= "    padding: {$border_width}px;\n";
            $css .= "    background: linear-gradient({$gradient_angle}deg, " . esc_attr( $gradient_start ) . ", " . esc_attr( $gradient_end ) . ");\n";
            $css .= "    border-radius: {$border_radius};\n";
            $css .= "    box-shadow: {$shadow}{$glow_shadow};\n";
            $css .= "}\n";

            $css .= ".rsum-avatar-item .rsum-avatar {\n";
            $css .= "    border-radius: {$border_radius} !important;\n";
            $css .= "    display: block;\n";
            $css .= "    border: none !important;\n";
            $css .= "}\n";
        } else {
            // Standard solid border
            $css .= ".rsum-avatar-item .rsum-avatar {\n";
            $css .= "    border-radius: {$border_radius} !important;\n";
            if ( $border_width > 0 ) {
                $css .= "    border: {$border_width}px solid " . esc_attr( $border_color ) . ";\n";
            }
            $shadow_with_glow = $shadow . $glow_shadow;
            $css .= "    box-shadow: {$shadow_with_glow};\n";
            $css .= "}\n";
        }

        // Avatar hover effect
        if ( ! empty( $this->options['avatar_hover_effect'] ) ) {
            $css .= ".rsum-avatar-item:hover .rsum-avatar,\n";
            $css .= ".rsum-avatar-item:hover .rsum-avatar-wrapper {\n";
            $css .= "    transform: scale(1.05);\n";
            $css .= "}\n";
            $css .= ".rsum-avatar-item:hover .rsum-avatar {\n";
            $css .= "    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);\n";
            $css .= "}\n";
        }

        // Username styling
        $font_weight = $this->options['username_font_weight'] ?? '500';
        $username_color = $this->options['username_color'] ?? '';

        $css .= ".rsum-username-item a {\n";
        $css .= "    font-weight: {$font_weight};\n";
        if ( ! empty( $username_color ) ) {
            $css .= "    color: " . esc_attr( $username_color ) . " !important;\n";
        }
        $css .= "}\n";

        return $css;
    }

    /**
     * Setup nav menu item.
     *
     * Process special menu item URLs with our keywords.
     *
     * @since 3.0.0
     * @param object $item Menu item object.
     * @return object
     */
    public function setup_nav_menu_item( object $item ): object {
        global $pagenow;

        // Don't process on nav-menus.php or during AJAX
        if ( 'nav-menus.php' === $pagenow || ( defined( 'DOING_AJAX' ) && DOING_AJAX ) ) {
            return $item;
        }

        // Check if URL contains our keywords
        if ( ! isset( $item->url ) || strpos( $item->url, '#lmscrsum' ) === false ) {
            // Also check for legacy keywords
            if ( strpos( $item->url ?? '', '#rsum' ) === false && strpos( $item->url ?? '', '#llrm' ) === false ) {
                return $item;
            }
        }

        // Check mobile visibility
        if ( ! empty( $this->options['hide_on_mobile'] ) && wp_is_mobile() ) {
            $item->_invalid = true;
            return $item;
        }

        // Extract keyword and redirect URL
        preg_match( '/(#(?:lmscrsum|rsum|llrm)[a-z]+#)(.*)/', $item->url, $matches );
        
        if ( empty( $matches[1] ) ) {
            return $item;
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
                    $item->_invalid = true;
                    return $item;
                }
                $item->url = $this->get_login_url( $redirect_url );
                break;

            case '#rsumlogout#':
                if ( ! is_user_logged_in() ) {
                    $item->_invalid = true;
                    return $item;
                }
                $item->url = $this->get_logout_url( $redirect_url );
                break;

            case '#rsumregister#':
                if ( is_user_logged_in() ) {
                    $item->_invalid = true;
                    return $item;
                }
                $item->url = $this->get_register_url();
                break;

            case '#rsumprofile#':
                if ( ! is_user_logged_in() ) {
                    $item->_invalid = true;
                    return $item;
                }
                $item->url = $this->get_profile_url();
                break;

            case '#rsumavatar#':
                if ( ! is_user_logged_in() ) {
                    $item->_invalid = true;
                    return $item;
                }
                $item->url     = $this->get_profile_url();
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
                    $item->_invalid = true;
                    return $item;
                }
                $item->url     = $this->get_profile_url();
                $item->title   = $this->get_username_display();
                $item->classes = array_merge( (array) $item->classes, [ 'rsum-username-item' ] );
                break;
        }

        $item->url = esc_url( $item->url );

        return $item;
    }

    /**
     * Filter nav menu objects to remove invalid items.
     *
     * @since 3.0.0
     * @param array<object> $items Menu items.
     * @return array<object>
     */
    public function filter_nav_menu_objects( array $items ): array {
        foreach ( $items as $key => $item ) {
            // Remove items marked as invalid
            if ( ! empty( $item->_invalid ) ) {
                unset( $items[ $key ] );
                continue;
            }

            // Remove items that still have unprocessed keywords
            if ( isset( $item->url ) && ( strpos( $item->url, '#rsum' ) !== false || strpos( $item->url, '#llrm' ) !== false ) ) {
                unset( $items[ $key ] );
            }
        }

        return array_values( $items );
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
        // Use global redirect if set and no per-item redirect
        if ( empty( $redirect_url ) && ! empty( $this->options['login_redirect'] ) ) {
            $redirect_url = $this->options['login_redirect'];
        }

        // Use custom login URL if set
        if ( ! empty( $this->options['login_url'] ) ) {
            $url = $this->options['login_url'];
            if ( ! empty( $redirect_url ) ) {
                $url = add_query_arg( 'redirect_to', urlencode( $redirect_url ), $url );
            }
            return $url;
        }

        return wp_login_url( $redirect_url );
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
        $user_id = get_current_user_id();

        // If no per-item redirect is specified, check role/membership logout redirects
        if ( empty( $redirect_url ) && $user_id ) {
            $user = wp_get_current_user();

            // 1. Role-based logout redirect
            if ( ! empty( $this->options['role_logout_redirects'] ) ) {
                foreach ( $this->options['role_logout_redirects'] as $rule ) {
                    if ( ! empty( $rule['enabled'] ) && in_array( $rule['role'], (array) $user->roles, true ) && ! empty( $rule['url'] ) ) {
                        $redirect_url = $this->process_redirect_placeholders( $rule['url'], $user_id );
                        break;
                    }
                }
            }

            // 2. Membership-based logout redirect (only if no role match)
            if ( empty( $redirect_url ) && ! empty( $this->options['membership_logout_redirects'] ) ) {
                $logout_redirects = $this->options['membership_logout_redirects'];
                $found_membership = false;

                // MemberPress
                if ( ! $found_membership && ! empty( $logout_redirects['memberpress'] ) && defined( 'MEPR_VERSION' ) && class_exists( 'MeprUser' ) ) {
                    $mepr_user = new \MeprUser( $user_id );
                    foreach ( $logout_redirects['memberpress'] as $product_id => $rule ) {
                        if ( is_string( $rule ) ) {
                            $rule = [ 'url' => $rule, 'enabled' => ! empty( $rule ) ];
                        }
                        if ( ! empty( $rule['enabled'] ) && ! empty( $rule['url'] ) && $mepr_user->is_active_on_membership( (int) $product_id ) ) {
                            $redirect_url = $this->process_redirect_placeholders( $rule['url'], $user_id );
                            $found_membership = true;
                            break;
                        }
                    }
                }

                // PMPro
                if ( ! $found_membership && ! empty( $logout_redirects['pmpro'] ) && function_exists( 'pmpro_hasMembershipLevel' ) ) {
                    foreach ( $logout_redirects['pmpro'] as $level_id => $rule ) {
                        if ( is_string( $rule ) ) {
                            $rule = [ 'url' => $rule, 'enabled' => ! empty( $rule ) ];
                        }
                        if ( ! empty( $rule['enabled'] ) && ! empty( $rule['url'] ) && pmpro_hasMembershipLevel( (int) $level_id, $user_id ) ) {
                            $redirect_url = $this->process_redirect_placeholders( $rule['url'], $user_id );
                            break;
                        }
                    }
                }
            }
        }

        // 3. Global logout redirect (fallback)
        if ( empty( $redirect_url ) ) {
            $logout_type = $this->options['logout_redirect_type'] ?? 'custom';

            switch ( $logout_type ) {
                case 'home':
                    $redirect_url = home_url();
                    break;
                case 'login':
                    $redirect_url = wp_login_url();
                    break;
                case 'custom':
                default:
                    if ( ! empty( $this->options['logout_redirect'] ) ) {
                        $redirect_url = $this->options['logout_redirect'];
                    }
                    break;
            }
        }

        return wp_logout_url( $redirect_url );
    }

    /**
     * Get register URL.
     *
     * @since  3.0.0
     * @access private
     * @return string
     */
    private function get_register_url(): string {
        if ( ! empty( $this->options['register_url'] ) ) {
            return $this->options['register_url'];
        }

        return wp_registration_url();
    }

    /**
     * Get profile URL.
     *
     * @since  3.0.0
     * @access private
     * @return string
     */
    private function get_profile_url(): string {
        // Use custom profile URL if set
        if ( ! empty( $this->options['profile_url'] ) ) {
            return $this->options['profile_url'];
        }

        // Check for BuddyPress
        if ( function_exists( 'bp_core_get_user_domain' ) ) {
            return bp_core_get_user_domain( get_current_user_id() );
        }

        // Check for bbPress
        if ( function_exists( 'bbp_get_user_profile_url' ) ) {
            return bbp_get_user_profile_url( get_current_user_id() );
        }

        // Check for WooCommerce
        if ( class_exists( 'WooCommerce' ) ) {
            $page_id = get_option( 'woocommerce_myaccount_page_id' );
            if ( $page_id ) {
                return get_permalink( $page_id );
            }
        }

        // Default to WordPress profile edit page
        return get_edit_user_link();
    }

    /**
     * Get current page URL.
     *
     * @since  3.0.0
     * @access private
     * @return string
     */
    private function get_current_page_url(): string {
        global $wp;
        return home_url( add_query_arg( [], $wp->request ) );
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

        // Wrap in gradient container if gradient border is enabled
        $border_type = $this->options['avatar_border_type'] ?? 'solid';
        if ( $border_type === 'gradient' ) {
            $avatar = '<span class="rsum-avatar-wrapper">' . $avatar . '</span>';
        }

        // Add dropdown menu if enabled
        $dropdown_enabled = $this->options['dropdown_menu_enabled'] ?? false;
        if ( $dropdown_enabled && is_user_logged_in() ) {
            $avatar = $avatar . $this->get_dropdown_menu_html();
        }

        return $avatar;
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
        
        // Render Custom Menu Items
        $menu_items = $this->options['custom_menu_items'] ?? [];
        
        // Fallback for empty init (e.g. before saving settings)
        // This mirrors the defaults in activator
        if ( empty( $menu_items ) ) {
            $menu_items = [ 
                [ 'url' => '[dashboard]', 'role' => 'editor', 'label' => 'Dashboard', 'icon' => 'dashicons-dashboard', 'type' => 'dashboard' ],
                [ 'url' => '[profile]', 'role' => 'all', 'label' => 'My Profile', 'icon' => 'dashicons-admin-users', 'type' => 'profile' ],
                [ 'url' => '[logout]', 'role' => 'all', 'label' => 'Log Out', 'icon' => 'dashicons-migrate', 'type' => 'logout' ],
            ];
        }

        foreach ( $menu_items as $item ) {
            // Check visibility
            if ( isset( $item['role'] ) && $item['role'] !== 'all' ) {
                // If specific role required
                // For Dashboard link type, check 'edit_posts' cap for backward compatibility and sensibleness
                if ( $item['type'] === 'dashboard' ) {
                    if ( ! current_user_can( 'edit_posts' ) ) continue;
                } else {
                     if ( ! in_array( $item['role'], (array) $user->roles, true ) && ! current_user_can( $item['role'] ) ) continue;
                }
            }

            // Url processing
            $url = $item['url'] ?? '';
            // Placeholders
            if ( $item['type'] === 'dashboard' || trim( $url ) === '[dashboard]' ) $url = admin_url();
            elseif ( $item['type'] === 'profile' || trim( $url ) === '[profile]' ) $url = $profile_url;
            elseif ( $item['type'] === 'logout' || trim( $url ) === '[logout]' ) $url = wp_logout_url( home_url() );
            elseif ( trim( $url ) === '[home]' ) $url = home_url();

            if ( empty( $url ) ) continue;

            // Target
            $target = ! empty( $item['newtab'] ) ? ' target="_blank"' : '';

            $html .= '<a href="' . esc_url( $url ) . '"' . $target . '>';
            
            // Icon
            if ( ! empty( $item['icon'] ) ) {
                // Check if dashicon or fontawesome
                if ( strpos( $item['icon'], 'dashicons' ) !== false ) {
                     $html .= '<span class="dashicons ' . esc_attr( $item['icon'] ) . '" style="margin-right:8px; line-height:20px;"></span>';
                } else {
                     $html .= '<i class="' . esc_attr( $item['icon'] ) . '"></i>';
                }
            }
            
            $html .= esc_html( $item['label'] );
            $html .= '</a>';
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
        ];

        /**
         * Filter the dynamic URL placeholder replacements.
         *
         * @since 3.6.0
         * @param array<string, string> $replacements Placeholder => value pairs.
         * @param \WP_User              $user         The user object.
         */
        $replacements = apply_filters( 'lmsc_rsum_redirect_placeholders', $replacements, $user );

        return str_replace(
            array_keys( $replacements ),
            array_map( 'rawurlencode', array_values( $replacements ) ),
            $url
        );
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
            return wp_validate_redirect( esc_url_raw( $this->options['register_redirect'] ), $redirect_url );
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
        if ( ! class_exists( 'LMSC_RSUM_Redirect_Log' ) ) {
            return;
        }

        LMSC_RSUM_Redirect_Log::log( [
            'user_id'         => $user->ID,
            'username'        => $user->user_login,
            'redirect_type'   => $redirect_type,
            'rule_type'       => $rule_type,
            'rule_detail'     => $rule_detail,
            'destination_url' => $destination_url,
            'source'          => $source,
        ] );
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
                // Mark first login so this redirect only fires once.
                // This is set here explicitly so it doesn't depend on the analytics class.
                update_user_meta( $user->ID, 'lmsc_rsum_first_login', time() );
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
        if ( ! empty( $this->options['learndash_redirects'] ) && class_exists( 'SFWD_LMS' ) ) {
            foreach ( $this->options['learndash_redirects'] as $rule ) {
                if ( ! empty( $rule['enabled'] ) && ! empty( $rule['url'] ) && sfwd_lms_has_access( $rule['course_id'], $user->ID ) ) {
                    $url = $this->process_redirect_placeholders( $rule['url'], $user->ID );
                    $this->log_redirect( $user, 'login', 'learndash_course', 'Course #' . $rule['course_id'], $url, 'wp-login' );
                    return wp_validate_redirect( esc_url_raw( $url ), $redirect_to );
                }
            }
        }
        // LearnDash Groups
        if ( ! empty( $this->options['learndash_group_redirects'] ) && class_exists( 'SFWD_LMS' ) && function_exists( 'learndash_is_user_in_group' ) ) {
            foreach ( $this->options['learndash_group_redirects'] as $rule ) {
                if ( ! empty( $rule['enabled'] ) && ! empty( $rule['url'] ) && learndash_is_user_in_group( $user->ID, (int) $rule['group_id'] ) ) {
                    $url = $this->process_redirect_placeholders( $rule['url'], $user->ID );
                    return wp_validate_redirect( esc_url_raw( $url ), $redirect_to );
                }
            }
        }
        // LifterLMS
        if ( ! empty( $this->options['lifterlms_redirects'] ) && class_exists( 'LifterLMS' ) ) {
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
        // Only if no specific redirect was requested in the URL (e.g. via ?redirect_to=)
        // OR if the requested redirect is just the admin dashboard (default)
        if ( empty( $redirect_to ) || $redirect_to === admin_url() || $redirect_to === admin_url( 'profile.php' ) ) {
            $redirect_type = $this->options['login_redirect_type'] ?? 'custom';
            
            switch ( $redirect_type ) {
                case 'home':
                    $this->log_redirect( $user, 'login', 'global', 'Home page', home_url(), 'wp-login' );
                    return home_url();
                
                case 'referrer':
                    // Try to get referrer from request or server
                    $referrer = wp_get_referer();
                    if ( ! empty( $referrer ) && false === strpos( $referrer, 'wp-login.php' ) && false === strpos( $referrer, 'wp-admin' ) ) {
                        $this->log_redirect( $user, 'login', 'global', 'Referrer', $referrer, 'wp-login' );
                        return $referrer;
                    }
                    // Fallback to home if referrer is invalid (like wp-login.php)
                    $this->log_redirect( $user, 'login', 'global', 'Referrer fallback to home', home_url(), 'wp-login' );
                    return home_url();

                case 'custom':
                default:
                    if ( ! empty( $this->options['login_redirect'] ) ) {
                        $url = $this->process_redirect_placeholders( $this->options['login_redirect'], $user->ID );
                        $this->log_redirect( $user, 'login', 'global', 'Custom URL', $url, 'wp-login' );
                        return wp_validate_redirect( esc_url_raw( $url ), home_url() );
                    }
                    break;
            }
        }

        return $redirect_to;
    }

    /**
     * Filter WooCommerce login redirect.
     *
     * WooCommerce processes logins via its own form handler and applies
     * the 'woocommerce_login_redirect' filter instead of the standard
     * 'login_redirect'. This method bridges the gap so our redirect rules
     * also apply to WooCommerce My Account logins.
     *
     * @since 3.7.2
     * @param string  $redirect The redirect URL from WooCommerce.
     * @param WP_User $user     The authenticated user object.
     * @return string
     */
    public function filter_wc_login_redirect( $redirect = '', $user = null ): string {
        $redirect = (string) ( $redirect ?? '' );

        if ( ! ( $user instanceof \WP_User ) ) {
            return $redirect;
        }

        // Delegate to the main login redirect logic.
        // Pass the WooCommerce redirect as the default $redirect_to so
        // it is respected if no plugin-specific rule matches.
        $resolved = $this->filter_login_redirect( $redirect, '', $user );

        return $resolved;
    }

    /**
     * Filter MemberPress login redirect.
     *
     * MemberPress processes logins via its own form handler and applies
     * the 'mepr_process_login_redirect_url' filter instead of the standard
     * 'login_redirect'. This method bridges the gap so our redirect rules
     * also apply to MemberPress Account page logins.
     *
     * @since 3.7.2
     * @param string  $redirect_to The redirect URL from MemberPress.
     * @param WP_User $user        The authenticated user object.
     * @return string
     */
    public function filter_mepr_login_redirect( $redirect_to = '', $user = null ): string {
        $redirect_to = (string) ( $redirect_to ?? '' );

        if ( ! ( $user instanceof \WP_User ) ) {
            return $redirect_to;
        }

        // Delegate to the main login redirect logic.
        $resolved = $this->filter_login_redirect( $redirect_to, '', $user );

        return $resolved;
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
                        $this->log_redirect( $user, 'logout', 'membership_logout', 'MemberPress #' . $product_id, $url, 'wp-login' );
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
                        $this->log_redirect( $user, 'logout', 'membership_logout', 'PMPro Level #' . $level_id, $url, 'wp-login' );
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
                    $this->log_redirect( $user, 'logout', 'role_logout', 'Role: ' . $rule['role'], $url, 'wp-login' );
                    return wp_validate_redirect( esc_url_raw( $url ), $redirect_to );
                }
            }
        }

        // 3. Global logout redirect (fallback)
        $logout_type = $this->options['logout_redirect_type'] ?? 'custom';

        switch ( $logout_type ) {
            case 'home':
                $this->log_redirect( $user, 'logout', 'global_logout', 'Home page', home_url(), 'wp-login' );
                return home_url();
            case 'login':
                $this->log_redirect( $user, 'logout', 'global_logout', 'Login page', wp_login_url(), 'wp-login' );
                return wp_login_url();
            case 'custom':
            default:
                if ( ! empty( $this->options['logout_redirect'] ) ) {
                    $url = $this->process_redirect_placeholders( $this->options['logout_redirect'], $user->ID );
                    $this->log_redirect( $user, 'logout', 'global_logout', 'Custom URL', $url, 'wp-login' );
                    return wp_validate_redirect( esc_url_raw( $url ), $redirect_to );
                }
                break;
        }

        return $redirect_to;
    }

    /**
     * Filter nav menu item output to properly render avatar HTML.
     *
     * WordPress's default menu walker escapes HTML in titles. This filter
     * replaces the escaped avatar HTML with the actual avatar for our special menu items.
     *
     * @since 3.4.0
     * @param string   $item_output The menu item's starting HTML output.
     * @param \WP_Post $item        Menu item data object.
     * @param int      $depth       Depth of menu item.
     * @param \stdClass $args       An object of wp_nav_menu() arguments.
     * @return string Modified menu item output.
     */
    public function render_avatar_in_menu( string $item_output, \WP_Post $item, int $depth, \stdClass $args ): string {
        // Check if this is an avatar menu item
        if ( ! is_array( $item->classes ) || ! in_array( 'rsum-avatar-item', $item->classes, true ) ) {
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

        // The title may have been escaped - replace the link text content with actual avatar
        // Find the link text between <a...> and </a>
        $pattern = '/(<a[^>]*>)([^<]*(?:(?!<\/a>)<[^<]*)*?)(<\/a>)/i';
        
        if ( preg_match( $pattern, $item_output, $matches ) ) {
            // Replace the inner content with avatar HTML
            $item_output = $matches[1] . $avatar_html . $matches[3];
        }

        return $item_output;
    }

    /**
     * Filter nav menu item output to properly render username display.
     *
     * @since 3.4.0
     * @param string   $item_output The menu item's starting HTML output.
     * @param \WP_Post $item        Menu item data object.
     * @param int      $depth       Depth of menu item.
     * @param \stdClass $args       An object of wp_nav_menu() arguments.
     * @return string Modified menu item output.
     */
    public function render_username_in_menu( string $item_output, \WP_Post $item, int $depth, \stdClass $args ): string {
        // Check if this is a username menu item
        if ( ! is_array( $item->classes ) || ! in_array( 'rsum-username-item', $item->classes, true ) ) {
            return $item_output;
        }

        // Only for logged-in users
        if ( ! is_user_logged_in() ) {
            return $item_output;
        }

        // Get the actual username
        $username_html = $this->get_username_display();

        if ( empty( $username_html ) ) {
            return $item_output;
        }

        // Replace the link text content with username
        $pattern = '/(<a[^>]*>)([^<]*(?:(?!<\/a>)<[^<]*)*?)(<\/a>)/i';
        
        if ( preg_match( $pattern, $item_output, $matches ) ) {
            $item_output = $matches[1] . esc_html( $username_html ) . $matches[3];
        }

        return $item_output;
    }
}
