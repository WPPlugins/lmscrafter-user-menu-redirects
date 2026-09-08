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
     * Setup caching compatibility for logged-in users.
     *
     * Tells caching plugins to exclude pages with user-specific content.
     *
     * @since 3.4.0
     * @return void
     */
    public function setup_caching_compatibility(): void {
        // Kept as a no-op for backward compatibility with sites that call this
        // method directly. Core now registers add_cache_headers() on
        // send_headers, which fires before template_redirect.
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
        $redirect_url = isset( $this->options['restrict_admin_redirect'] )
            ? esc_url_raw( (string) $this->options['restrict_admin_redirect'] )
            : '';
        $redirect_url = wp_validate_redirect( $redirect_url, home_url( '/' ) );

        // Redirecting a restricted user back into wp-admin creates a loop.
        if ( strpos( trailingslashit( $redirect_url ), trailingslashit( admin_url() ) ) === 0 ) {
            $redirect_url = home_url( '/' );
        }

        wp_safe_redirect( $redirect_url, 302, 'Login Logout Menu & Redirect' );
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
        
        // Check if we need to load styles (has menu locations or avatar enabled)
        if ( ! $avatar_enabled && ! $hide_on_mobile && ! has_nav_menu( 'primary' ) && ! has_nav_menu( 'secondary' ) ) {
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

        // Avatar border. We cap the visible ring at 3px regardless of what's saved —
        // anything thicker turns the avatar into a "thick frame" with a tiny picture inside,
        // which is the BuddyBoss anti-pattern we're trying to avoid.
        $border_width = min( 3, absint( $this->options['avatar_border_width'] ?? 2 ) );
        $border_color = $this->options['avatar_border_color'] ?? '#ffffff';
        $border_type  = $this->options['avatar_border_type'] ?? 'solid';

        // Avatar shadow
        $shadow = ! empty( $this->options['avatar_shadow'] ) 
            ? '0 2px 8px rgba(0, 0, 0, 0.1)' 
            : 'none';

        // Glow effect — kept very restrained. Anything more turns it into a purple cloud.
        $glow_enabled = ! empty( $this->options['avatar_glow'] );
        $glow_shadow = '';
        if ( $glow_enabled && $border_type === 'gradient' ) {
            $gradient_start = $this->options['avatar_gradient_start'] ?? '#667eea';
            $glow_shadow = ", 0 0 0 2px " . esc_attr( $gradient_start ) . "1f";
        } elseif ( $glow_enabled ) {
            $glow_shadow = ", 0 0 0 2px " . esc_attr( $border_color ) . "33";
        }

        // ── Kill the theme's hover/active "box" behind the circular avatar ──────
        // Themes paint backgrounds on the <li>, <a>, shell, pseudo-elements,
        // focus outlines, AND various active/open/expanded states for dropdowns.
        // Each selector below is doubled (e.g. .rsum-avatar-item.rsum-avatar-item)
        // to bump specificity above the theme's likely rule, while still being
        // valid CSS that doesn't need !important alone to win.
        $base   = 'li.rsum-avatar-item.rsum-avatar-item'; // doubled class = +1 specificity
        $states = [
            '',
            ':hover',
            ':focus',
            ':focus-within',
            ':active',
            '.current-menu-item',
            '.current-menu-item:hover',
            '.current_page_item',
            '.current-menu-ancestor',
            '.current-menu-parent',
            '.is-active',
            '.is-open',
            '.opened',
            '[aria-expanded="true"]',
            '[aria-current]',
            '.elementor-item-active',
            '.menu-item-has-children',
        ];
        $bg_targets = [];
        foreach ( $states as $s ) {
            $bg_targets[] = $base . $s;
            $bg_targets[] = $base . $s . ' > a';
            $bg_targets[] = $base . $s . ' > a:hover';
            $bg_targets[] = $base . $s . ' > a:focus';
            $bg_targets[] = $base . $s . ' > a:focus-visible';
            $bg_targets[] = $base . $s . ' > a:active';
            $bg_targets[] = $base . $s . ' > a[aria-expanded="true"]';
        }
        // Aria states often live ON the <a>, not the <li>.
        $bg_targets[] = $base . ' > a[aria-expanded="true"]';
        $bg_targets[] = $base . ' > a[aria-current]';
        $css .= implode( ",\n", $bg_targets ) . " {\n";
        $css .= "    background: transparent !important;\n";
        $css .= "    background-color: transparent !important;\n";
        $css .= "    background-image: none !important;\n";
        $css .= "    box-shadow: none !important;\n";
        $css .= "    outline: 0 !important;\n";
        $css .= "    outline-offset: 0 !important;\n";
        $css .= "    border-color: transparent !important;\n";
        $css .= "    text-decoration: none !important;\n";
        $css .= "}\n";
        // Pseudo-elements many themes use to paint a fill / underline / pill / active bar.
        $css .= "li.rsum-avatar-item > a::before,\n";
        $css .= "li.rsum-avatar-item > a::after,\n";
        $css .= "li.rsum-avatar-item::before,\n";
        $css .= "li.rsum-avatar-item::after,\n";
        $css .= "li.rsum-avatar-item.current-menu-item > a::before,\n";
        $css .= "li.rsum-avatar-item.current-menu-item > a::after,\n";
        $css .= "li.rsum-avatar-item.current-menu-item::before,\n";
        $css .= "li.rsum-avatar-item.current-menu-item::after {\n";
        $css .= "    display: none !important;\n";
        $css .= "    background: transparent !important;\n";
        $css .= "    background-image: none !important;\n";
        $css .= "    content: none !important;\n";
        $css .= "    border: 0 !important;\n";
        $css .= "    opacity: 0 !important;\n";
        $css .= "}\n";
        // Shrink-wrap the link tight to the avatar — no padding rectangle to fill.
        $css .= "li.rsum-avatar-item > a {\n";
        $css .= "    padding: 0 !important;\n";
        $css .= "    margin: 0 !important;\n";
        $css .= "    line-height: 0 !important;\n";
        $css .= "    font-size: 0 !important;\n";
        $css .= "    border-radius: 999px !important;\n";
        $css .= "    width: -moz-fit-content !important;\n";
        $css .= "    width: fit-content !important;\n";
        $css .= "    min-width: 0 !important;\n";
        $css .= "    max-width: none !important;\n";
        $css .= "}\n";

        // Lock the avatar img to a perfect square (themes sometimes set width:auto or
        // squash height in flex menu items — this is what was making the ring oval).
        $av_size = absint( $this->options['avatar_size'] ?? 36 );
        $css .= ".rsum-avatar-item .rsum-avatar {\n";
        $css .= "    width: {$av_size}px !important;\n";
        $css .= "    height: {$av_size}px !important;\n";
        $css .= "    min-width: {$av_size}px;\n";
        $css .= "    min-height: {$av_size}px;\n";
        $css .= "    max-width: {$av_size}px;\n";
        $css .= "    max-height: {$av_size}px;\n";
        $css .= "    aspect-ratio: 1 / 1;\n";
        $css .= "    object-fit: cover;\n";
        $css .= "    box-sizing: border-box;\n";
        $css .= "}\n";

        // Hexagon shape CSS — grid centering is bulletproof against theme box-sizing resets.
        if ( $avatar_style === 'hexagon' ) {
            $ring_size = $av_size + ( $border_width > 0 ? $border_width * 2 : 0 );
            $css .= ".rsum-avatar-item .rsum-avatar-wrapper {\n";
            $css .= "    position: relative !important;\n";
            $css .= "    display: grid !important;\n";
            $css .= "    place-items: center !important;\n";
            $css .= "    width: {$ring_size}px !important;\n";
            $css .= "    height: {$ring_size}px !important;\n";
            $css .= "    aspect-ratio: 1 / 1 !important;\n";
            $css .= "    box-sizing: border-box !important;\n";
            $css .= "    padding: 0 !important;\n";
            $css .= "    clip-path: polygon(50% 0%, 100% 25%, 100% 75%, 50% 100%, 0% 75%, 0% 25%);\n";
            if ( $border_type === 'gradient' && $border_width > 0 ) {
                $gradient_start = $this->options['avatar_gradient_start'] ?? '#8b5cf6';
                $gradient_end   = $this->options['avatar_gradient_end']   ?? '#06b6d4';
                $css .= "    background: linear-gradient(135deg, " . esc_attr( $gradient_start ) . ", " . esc_attr( $gradient_end ) . ");\n";
            }
            $css .= "    box-shadow: {$shadow}{$glow_shadow};\n";
            $css .= "}\n";

            $css .= ".rsum-avatar-item .rsum-avatar {\n";
            $css .= "    clip-path: polygon(50% 0%, 100% 25%, 100% 75%, 50% 100%, 0% 75%, 0% 25%);\n";
            $css .= "    border-radius: 0 !important;\n";
            $css .= "    display: block !important;\n";
            $css .= "    border: 0 !important;\n";
            $css .= "    margin: 0 !important;\n";
            $css .= "}\n";
        }
        // Gradient ring (non-hexagon) — uses grid to perfectly center the avatar.
        elseif ( $border_type === 'gradient' && $border_width > 0 ) {
            $gradient_start = $this->options['avatar_gradient_start'] ?? '#667eea';
            $gradient_end   = $this->options['avatar_gradient_end']   ?? '#764ba2';
            $gradient_angle = $this->options['avatar_gradient_angle'] ?? '135';

            $ring_size = $av_size + $border_width * 2;
            $css .= ".rsum-avatar-item .rsum-avatar-wrapper {\n";
            $css .= "    position: relative !important;\n";
            $css .= "    display: grid !important;\n";
            $css .= "    place-items: center !important;\n";
            $css .= "    width: {$ring_size}px !important;\n";
            $css .= "    height: {$ring_size}px !important;\n";
            $css .= "    aspect-ratio: 1 / 1 !important;\n";
            $css .= "    box-sizing: border-box !important;\n";
            $css .= "    padding: 0 !important;\n";
            $css .= "    background: linear-gradient({$gradient_angle}deg, " . esc_attr( $gradient_start ) . ", " . esc_attr( $gradient_end ) . ");\n";
            $css .= "    border-radius: {$border_radius} !important;\n";
            $css .= "    box-shadow: {$shadow}{$glow_shadow};\n";
            $css .= "    flex: 0 0 auto;\n";
            $css .= "}\n";

            $css .= ".rsum-avatar-item .rsum-avatar {\n";
            $css .= "    border-radius: {$border_radius} !important;\n";
            $css .= "    display: block !important;\n";
            $css .= "    border: 0 !important;\n";
            $css .= "    margin: 0 !important;\n";
            $css .= "}\n";
        } else {
            // Standard solid (or no) border. Same grid-centered wrapper for consistency.
            $wrapper_size = $av_size + ( $border_width > 0 ? $border_width * 2 : 0 );
            $css .= ".rsum-avatar-item .rsum-avatar-wrapper {\n";
            $css .= "    display: grid !important;\n";
            $css .= "    place-items: center !important;\n";
            $css .= "    width: {$wrapper_size}px !important;\n";
            $css .= "    height: {$wrapper_size}px !important;\n";
            $css .= "    aspect-ratio: 1 / 1 !important;\n";
            $css .= "    flex: 0 0 auto;\n";
            $css .= "    box-sizing: border-box !important;\n";
            $css .= "}\n";
            $css .= ".rsum-avatar-item .rsum-avatar {\n";
            $css .= "    border-radius: {$border_radius} !important;\n";
            $css .= "    display: block !important;\n";
            $css .= "    margin: 0 !important;\n";
            if ( $border_width > 0 ) {
                $css .= "    border: {$border_width}px solid " . esc_attr( $border_color ) . " !important;\n";
            } else {
                $css .= "    border: 0 !important;\n";
            }
            $shadow_with_glow = $shadow . $glow_shadow;
            $css .= "    box-shadow: {$shadow_with_glow};\n";
            $css .= "}\n";
        }

        // Avatar hover effect — v5 supports a string picker (none/scale/lift/glow/rotate).
        // Back-compat: v4 stored this as a boolean; truthy → "scale".
        $hover_raw = $this->options['avatar_hover_effect'] ?? 'none';
        if ( $hover_raw === true || $hover_raw === 1 || $hover_raw === '1' ) {
            $hover_raw = 'scale';
        }
        if ( ! in_array( $hover_raw, [ 'none', 'scale', 'lift', 'glow', 'rotate' ], true ) ) {
            $hover_raw = 'none';
        }
        if ( $hover_raw !== 'none' ) {
            $css .= ".rsum-avatar-item .rsum-avatar,\n";
            $css .= ".rsum-avatar-item .rsum-avatar-wrapper { transition: transform .25s ease, box-shadow .25s ease, filter .25s ease; }\n";
            $css .= ".rsum-avatar-item:hover .rsum-avatar,\n";
            $css .= ".rsum-avatar-item:hover .rsum-avatar-wrapper {\n";
            switch ( $hover_raw ) {
                case 'scale':
                    $css .= "    transform: scale(1.08);\n";
                    break;
                case 'lift':
                    $css .= "    transform: translateY(-2px);\n";
                    $css .= "    box-shadow: 0 8px 18px rgba(15, 23, 42, .18);\n";
                    break;
                case 'glow':
                    $glow_c = $border_type === 'gradient' ? ( $this->options['avatar_gradient_start'] ?? '#667eea' ) : $border_color;
                    $css .= "    box-shadow: 0 0 0 4px " . esc_attr( $glow_c ) . "33, 0 0 18px " . esc_attr( $glow_c ) . "66;\n";
                    break;
                case 'rotate':
                    $css .= "    transform: rotate(-3deg) scale(1.04);\n";
                    break;
            }
            $css .= "}\n";
        }

        // Shell — un-clipped positioning context.
        $css .= ".rsum-avatar-shell { position: relative; display: inline-block; line-height: 0; vertical-align: middle; }\n";
        $css .= ".rsum-avatar-shell .rsum-avatar-wrapper { display: inline-block; line-height: 0; }\n";

        // Signed-in status dot — anchored to the shell. The offset is calculated so the dot
        // sits at the avatar's bottom-right corner (not the gradient-ring's corner),
        // which is what BuddyBoss / Discord / Facebook all do.
        $online_mode = $this->options['avatar_online_indicator'] ?? 'none';
        if ( $online_mode === 'dot' && is_user_logged_in() ) {
            $online_c    = $this->options['avatar_online_color'] ?? '#22c55e';
            $avatar_size = absint( $this->options['avatar_size'] ?? 36 );
            $dot_size    = max( 8, (int) round( $avatar_size * 0.22 ) );
            // If there's a gradient ring, the wrapper has padding = border_width.
            // Push the dot inward by that much so it lands on the avatar edge.
            $inset = ( $border_type === 'gradient' && $border_width > 0 ) ? $border_width : 0;
            // Standard circle geometry: bottom-right point of inscribed square inside circle.
            // We approximate with an offset of ~12% of avatar size from the visual corner.
            $corner_offset = max( 0, (int) round( $avatar_size * 0.05 ) ) - 1;
            $css .= ".rsum-avatar-shell .rsum-avatar-dot {\n";
            $css .= "    position: absolute;\n";
            $css .= "    right: " . ( $inset + $corner_offset ) . "px;\n";
            $css .= "    bottom: " . ( $inset + $corner_offset ) . "px;\n";
            $css .= "    width: {$dot_size}px; height: {$dot_size}px; border-radius: 50%;\n";
            $css .= "    background: " . esc_attr( $online_c ) . ";\n";
            $css .= "    border: 2px solid #ffffff;\n";
            $css .= "    box-shadow: 0 1px 3px rgba(0,0,0,.18);\n";
            $css .= "    pointer-events: none;\n";
            $css .= "    z-index: 2;\n";
            $css .= "    box-sizing: border-box;\n";
            $css .= "}\n";
        }

        // Inline username beside the avatar — restore readable font-size since the
        // link's font-size was zeroed out to kill phantom whitespace boxes.
        if ( ! empty( $this->options['avatar_show_name'] ) ) {
            $css .= ".rsum-avatar-item > a { display: inline-flex !important; align-items: center !important; gap: 8px !important; }\n";
            $css .= ".rsum-avatar-name {\n";
            $css .= "    font-size: 14px !important;\n";
            $css .= "    line-height: 1 !important;\n";
            $css .= "    font-weight: 500;\n";
            $css .= "    color: inherit;\n";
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
                if ( '' === $item->url ) {
                    $item->_invalid = true;
                    return $item;
                }
                break;

            case '#rsumprofile#':
                if ( ! is_user_logged_in() ) {
                    $item->_invalid = true;
                    return $item;
                }
                $item->url = $this->get_profile_url();
                if ( '' === $item->url ) {
                    $item->_invalid = true;
                    return $item;
                }
                break;

            case '#rsumavatar#':
                if ( ! is_user_logged_in() ) {
                    $item->_invalid = true;
                    return $item;
                }
                if ( empty( $this->options['avatar_enabled'] ?? true ) ) {
                    $item->_invalid = true;
                    return $item;
                }
                $item->url     = $this->get_profile_url();
                if ( '' === $item->url ) {
                    $item->_invalid = true;
                    return $item;
                }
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
                if ( '' === $item->url ) {
                    $item->_invalid = true;
                    return $item;
                }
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
                case 'default':
                    break;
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
            $format = $this->options['username_format'] ?? 'display_name';
            $name   = $user->display_name;
            if ( $format === 'first_name' && ! empty( $user->first_name ) ) {
                $name = $user->first_name;
            } elseif ( $format === 'nickname' && ! empty( $user->nickname ) ) {
                $name = $user->nickname;
            } elseif ( $format === 'username' ) {
                $name = $user->user_login;
            }
            $prefix = isset( $this->options['username_prefix'] ) && $this->options['username_prefix'] !== ''
                ? $this->options['username_prefix'] . ' '
                : '';
            $avatar .= '<span class="rsum-avatar-name">' . esc_html( $prefix . $name ) . '</span>';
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
        if ( ( $block['blockName'] ?? '' ) !== 'core/navigation-link' ) {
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

        if ( ! empty( $item->_invalid ) || empty( $item->url ) ) {
            return '';
        }

        // Classic menu walkers copy $item->classes onto the outer <li>. Block
        // Navigation renders before this compatibility pass, so propagate the
        // same semantic classes here. Avatar/username styling and the avatar
        // dropdown's reveal selectors depend on these classes being on the
        // block's list item rather than existing only on the temporary object.
        $block_content = $this->merge_navigation_block_item_classes(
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

        $block_content = preg_replace_callback(
            '/(<a\b[^>]*>)(.*?)(<\/a>)/is',
            static fn( array $matches ): string => $matches[1] . $replacement . $matches[3],
            $block_content,
            1
        ) ?? $block_content;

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
     * Merge smart-menu classes into a Navigation Link block's outer list item.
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
    private function merge_navigation_block_item_classes( string $block_content, array $classes ): string {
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
            [ 'wp-blocks', 'wp-i18n', 'wp-dom-ready' ],
            LMSC_RSUM_VERSION,
            true
        );
        wp_set_script_translations(
            'lmsc-rsum-navigation-blocks',
            'lmscrafter-user-menu-redirects',
            LMSC_RSUM_PLUGIN_DIR . 'languages'
        );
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
                    'post_content' => serialize_blocks( $blocks ),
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
            $target = ! empty( $item['newtab'] ) ? ' target="_blank" rel="noopener noreferrer"' : '';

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
        // Form bridges emit this action from their own final callback, so their
        // accepted event can be persisted immediately.
        if ( ! in_array( $event['source'], [ 'wp-login', 'wp-logout', 'woocommerce', 'memberpress', 'lifterlms' ], true ) ) {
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

    /** Final hook for WooCommerce and MemberPress login filters. */
    public function finalize_integration_login_redirect( $redirect_to = '', $user = null ): string {
        return $this->finalize_redirect_log( 'login', (string) $redirect_to, $user, 'wp-login' );
    }

    /** Persist the final LifterLMS-native login destination. */
    public function finalize_lifterlms_login_redirect( $redirect_to = '', $user_id = 0 ): string {
        return $this->finalize_redirect_log( 'login', (string) $redirect_to, $this->get_filter_user( $user_id ), 'lifterlms' );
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
        $filter = current_filter();
        if ( $filter === 'woocommerce_login_redirect' ) {
            return 'woocommerce';
        }
        if ( $filter === 'mepr_process_login_redirect_url' ) {
            return 'memberpress';
        }
        if ( $filter === 'mepr_process_logout_redirect_url' ) {
            return 'memberpress';
        }
        if ( $filter === 'lifterlms_login_redirect' ) {
            return 'lifterlms';
        }
        return sanitize_key( $fallback ) ?: 'wp-login';
    }

    /** Normalize integration user arguments, including LifterLMS numeric IDs. */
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

    /** Whether legacy conditional arrays still own runtime behavior. */
    private function legacy_rules_are_active(): bool {
        $migration_state = get_option( 'lmsc_rsum_migration_v5_done' );
        return ! $migration_state || 'restored' === $migration_state;
    }

    /** Apply only the canonical global login fallback after v5 migration. */
    private function resolve_login_fallback( string $redirect_to, WP_User $user ): string {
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
            $referrer = wp_get_referer();
            if ( ! empty( $referrer ) && false === strpos( $referrer, 'wp-login.php' ) && false === strpos( $referrer, 'wp-admin' ) ) {
                $this->log_redirect( $user, 'login', 'global', 'Referrer', $referrer, 'wp-login' );
                return $referrer;
            }
            $url = home_url();
            $this->log_redirect( $user, 'login', 'global', 'Referrer fallback to home', $url, 'wp-login' );
            return $url;
        }

        if ( ! empty( $this->options['login_redirect'] ) ) {
            $url = $this->process_redirect_placeholders( $this->options['login_redirect'], $user->ID );
            $url = wp_validate_redirect( esc_url_raw( $url ), home_url() );
            $this->log_redirect( $user, 'login', 'global', 'Custom URL', $url, 'wp-login' );
            return $url;
        }

        return $redirect_to;
    }

    /** Apply only the canonical global logout fallback after v5 migration. */
    private function resolve_logout_fallback( string $redirect_to, WP_User $user ): string {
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
            $url = wp_login_url();
            $this->log_redirect( $user, 'logout', 'global_logout', 'Login page', $url, 'wp-logout' );
            return $url;
        }
        if ( ! empty( $this->options['logout_redirect'] ) ) {
            $url = $this->process_redirect_placeholders( $this->options['logout_redirect'], $user->ID );
            $url = wp_validate_redirect( esc_url_raw( $url ), $redirect_to );
            $this->log_redirect( $user, 'logout', 'global_logout', 'Custom URL', $url, 'wp-logout' );
            return $url;
        }
        return $redirect_to;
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
        // Only if no specific redirect was requested in the URL (e.g. via ?redirect_to=)
        // OR if the requested redirect is just the admin dashboard (default)
        if ( empty( $redirect_to ) || $redirect_to === admin_url() || $redirect_to === admin_url( 'profile.php' ) ) {
            $redirect_type = $this->options['login_redirect_type'] ?? 'custom';
            
            switch ( $redirect_type ) {
                case 'default':
                    break;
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

        if ( ! $this->legacy_rules_are_active() ) {
            return $this->resolve_login_fallback( $redirect_to, $user );
        }

        // Delegate to the main login redirect logic.
        $resolved = $this->filter_login_redirect( $redirect_to, '', $user );

        return $resolved;
    }

    /**
     * Filter LifterLMS's native login redirect.
     *
     * Unlike WordPress, WooCommerce, and MemberPress, LifterLMS supplies the
     * authenticated user's numeric ID as the second filter argument.
     *
     * @param string $redirect_to Current LifterLMS destination.
     * @param mixed  $user_id     Authenticated user ID.
     */
    public function filter_lifterlms_login_redirect( $redirect_to = '', $user_id = 0 ): string {
        $redirect_to = (string) ( $redirect_to ?? '' );
        $user        = $this->get_filter_user( $user_id );
        if ( ! ( $user instanceof WP_User ) ) {
            return $redirect_to;
        }
        return $this->filter_login_redirect( $redirect_to, '', $user );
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
            return $this->resolve_logout_fallback( $redirect_to, $user );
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
        $logout_type = $this->options['logout_redirect_type'] ?? 'custom';

        switch ( $logout_type ) {
            case 'default':
                break;
            case 'home':
                $this->log_redirect( $user, 'logout', 'global_logout', 'Home page', home_url(), 'wp-logout' );
                return home_url();
            case 'login':
                $this->log_redirect( $user, 'logout', 'global_logout', 'Login page', wp_login_url(), 'wp-logout' );
                return wp_login_url();
            case 'custom':
            default:
                if ( ! empty( $this->options['logout_redirect'] ) ) {
                    $url = $this->process_redirect_placeholders( $this->options['logout_redirect'], $user->ID );
                    $this->log_redirect( $user, 'logout', 'global_logout', 'Custom URL', $url, 'wp-logout' );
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
            // Keep the interactive dropdown outside the profile link. Links
            // nested inside another link are invalid HTML and inaccessible.
            $dropdown_html = ! empty( $this->options['dropdown_menu_enabled'] )
                ? $this->get_dropdown_menu_html()
                : '';
            $item_output = $matches[1] . $avatar_html . $matches[3] . $dropdown_html;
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
