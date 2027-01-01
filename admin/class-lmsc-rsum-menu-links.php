<?php
/**
 * Menu Links
 *
 * Finds the site's menus and adds LoginRoute links to them. The setup wizard
 * and the Menu screen both use it.
 *
 * @package LMSCRSUMRedirection
 * @since   6.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class LMSC_RSUM_Menu_Links
 *
 * @since 6.0.0
 */
final class LMSC_RSUM_Menu_Links {

    /** Nonce action and admin-post action of the "Add account links" form. */
    const ACTION = 'lmsc_rsum_add_menu_links';

    /** Marker of the link that changes between Log In and Log Out. */
    const LOGIN_LOGOUT = '#rsumloginlogout#';

    /** Register the form handler. */
    public static function init(): void {
        add_action( 'admin_post_' . self::ACTION, [ self::class, 'handle_request' ] );
    }

    /** Add the chosen links to the chosen menu. */
    public static function handle_request(): void {
        check_admin_referer( self::ACTION );
        if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'edit_theme_options' ) ) {
            wp_die( esc_html__( 'Insufficient permissions.', 'lmscrafter-user-menu-redirects' ) );
        }
        $target = isset( $_POST['menu'] ) ? sanitize_text_field( wp_unslash( $_POST['menu'] ) ) : '';
        $links  = isset( $_POST['links'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['links'] ) ) : [];
        $added  = 0;
        $failed = '' === $target || ! $links;
        foreach ( $failed ? [] : $links as $link ) {
            $result = self::add( $target, $link );
            $failed = $failed || is_wp_error( $result );
            $added += ! is_wp_error( $result ) && ! empty( $result['created'] ) ? 1 : 0;
        }
        wp_safe_redirect( LMSC_RSUM_Settings::url( 'menu', $failed ? [ 'links_error' => '1' ] : [ 'links_added' => (string) $added ] ) );
        exit;
    }

    /**
     * Links that can be added to a menu.
     *
     * @return array<string,array{title:string,text:string}> Marker => name and who sees it.
     */
    public static function links(): array {
        return [
            self::LOGIN_LOGOUT => [
                'title' => __( 'Log In | Log Out', 'lmscrafter-user-menu-redirects' ),
                'text'  => __( 'Changes with the person looking at it', 'lmscrafter-user-menu-redirects' ),
            ],
            '#rsumregister#'   => [
                'title' => __( 'Register', 'lmscrafter-user-menu-redirects' ),
                'text'  => __( 'Visitors only', 'lmscrafter-user-menu-redirects' ),
            ],
            '#rsumprofile#'    => [
                'title' => __( 'Profile', 'lmscrafter-user-menu-redirects' ),
                'text'  => __( 'Members only', 'lmscrafter-user-menu-redirects' ),
            ],
            '#rsumavatar#'     => [
                'title' => __( 'User Avatar', 'lmscrafter-user-menu-redirects' ),
                'text'  => __( 'Members only', 'lmscrafter-user-menu-redirects' ),
            ],
            '#rsumusername#'   => [
                'title' => __( 'Username', 'lmscrafter-user-menu-redirects' ),
                'text'  => __( 'Members only', 'lmscrafter-user-menu-redirects' ),
            ],
        ];
    }

    /**
     * Menus, theme menu locations, and Site Editor navigations.
     *
     * @return array<string,array<string,string>>
     */
    public static function targets(): array {
        $targets              = [];
        $registered_locations = get_registered_nav_menus();
        $assigned_locations   = get_nav_menu_locations();

        foreach ( $registered_locations as $slug => $label ) {
            $menu_id   = (int) ( $assigned_locations[ $slug ] ?? 0 );
            $menu      = $menu_id > 0 ? wp_get_nav_menu_object( $menu_id ) : false;
            $menu_name = $menu ? $menu->name : __( 'a new menu will be created', 'lmscrafter-user-menu-redirects' );
            $targets[ 'location:' . $slug ] = [
                'group' => __( 'Theme locations', 'lmscrafter-user-menu-redirects' ),
                'label' => sprintf(
                    /* translators: 1: theme menu location name, 2: assigned menu name or creation note. */
                    __( '%1$s (%2$s)', 'lmscrafter-user-menu-redirects' ),
                    $label,
                    $menu_name
                ),
            ];
        }

        foreach ( wp_get_nav_menus() as $menu ) {
            $targets[ 'menu:' . (int) $menu->term_id ] = [
                'group' => __( 'Existing menus', 'lmscrafter-user-menu-redirects' ),
                'label' => $menu->name,
            ];
        }

        /**
         * Add wizard navigation targets, such as Navigation block entities.
         * A non-classic target must also handle `lmsc_rsum_wizard_create_navigation_item`.
         *
         * @param array<string,array<string,string>> $targets Target metadata keyed by stable target id.
         */
        $targets = apply_filters( 'lmsc_rsum_wizard_navigation_targets', $targets );
        return is_array( $targets ) ? $targets : [];
    }

    /**
     * Add one link to a menu, or find the one that is already there.
     *
     * @param string $target Target ID from targets().
     * @param string $url    Marker from links().
     * @return array<string,mixed>|WP_Error
     */
    public static function add( string $target, string $url = self::LOGIN_LOGOUT ) {
        $title = self::links()[ $url ]['title'] ?? '';
        if ( '' === $title ) {
            return new WP_Error( 'lmsc_rsum_link_unknown', __( 'Choose one of the listed links.', 'lmscrafter-user-menu-redirects' ) );
        }

        $menu_id       = 0;
        $location_slug = '';

        if ( preg_match( '/^menu:(\d+)$/', $target, $matches ) ) {
            $menu_id = (int) $matches[1];
            if ( ! wp_get_nav_menu_object( $menu_id ) ) {
                return new WP_Error( 'lmsc_rsum_menu_missing', __( 'The selected menu no longer exists. Choose another menu and try again.', 'lmscrafter-user-menu-redirects' ) );
            }
        } elseif ( preg_match( '/^location:([a-z0-9_-]+)$/', $target, $matches ) ) {
            $location_slug = sanitize_key( $matches[1] );
            $locations     = get_registered_nav_menus();
            if ( ! isset( $locations[ $location_slug ] ) ) {
                return new WP_Error( 'lmsc_rsum_location_missing', __( 'The selected theme menu location is no longer available. Choose another location and try again.', 'lmscrafter-user-menu-redirects' ) );
            }

            $assigned = get_nav_menu_locations();
            $menu_id  = (int) ( $assigned[ $location_slug ] ?? 0 );
            if ( $menu_id <= 0 || ! wp_get_nav_menu_object( $menu_id ) ) {
                $base_name = sprintf(
                    /* translators: %s: theme menu location label. */
                    __( '%s User Menu', 'lmscrafter-user-menu-redirects' ),
                    wp_strip_all_tags( $locations[ $location_slug ] )
                );
                $menu_name = $base_name;
                $suffix    = 2;
                while ( wp_get_nav_menu_object( $menu_name ) ) {
                    $menu_name = $base_name . ' ' . $suffix;
                    $suffix++;
                }
                $created_menu = wp_create_nav_menu( $menu_name );
                if ( is_wp_error( $created_menu ) ) {
                    return $created_menu;
                }
                $menu_id = (int) $created_menu;
                $assigned[ $location_slug ] = $menu_id;
                set_theme_mod( 'nav_menu_locations', $assigned );
            }
        } else {
            /**
             * Let a Navigation-block integration create and verify its own item.
             * Return an array with at least `verified`, `target`, and `label`, or WP_Error.
             *
             * @param mixed                $result    Null until a handler supplies a result.
             * @param string               $target    Stable selector target id.
             * @param array<string,string> $item_spec Smart item's title, URL marker, and type.
             */
            $item_spec = [
                'title' => $title,
                'url'   => $url,
                'type'  => 'custom',
            ];
            $external = apply_filters( 'lmsc_rsum_wizard_create_navigation_item', null, $target, $item_spec );
            if ( is_wp_error( $external ) || is_array( $external ) ) {
                return $external;
            }
            return new WP_Error( 'lmsc_rsum_navigation_unsupported', __( 'This navigation target cannot be updated automatically yet. Choose a classic menu or theme location.', 'lmscrafter-user-menu-redirects' ) );
        }

        $menu  = wp_get_nav_menu_object( $menu_id );
        $items = wp_get_nav_menu_items( $menu_id, [ 'post_status' => 'publish' ] );
        $location_verified = '' === $location_slug
            || (int) ( get_nav_menu_locations()[ $location_slug ] ?? 0 ) === $menu_id;
        if ( ! $location_verified ) {
            return new WP_Error( 'lmsc_rsum_location_verify_failed', __( 'WordPress could not verify the menu assignment for that theme location. Choose another target and try again.', 'lmscrafter-user-menu-redirects' ) );
        }
        foreach ( (array) $items as $item ) {
            if ( $url === (string) $item->url ) {
                return [
                    'target'        => $target,
                    'menu_id'       => $menu_id,
                    'menu_item_id'  => (int) $item->ID,
                    'location'      => $location_slug,
                    'label'         => $menu ? $menu->name : __( 'Selected menu', 'lmscrafter-user-menu-redirects' ),
                    'created'       => false,
                    'verified'      => true,
                    'editor_url'    => add_query_arg( [ 'action' => 'edit', 'menu' => $menu_id ], admin_url( 'nav-menus.php' ) ),
                ];
            }
        }

        $item_id = wp_update_nav_menu_item(
            $menu_id,
            0,
            [
                'menu-item-title'  => $title,
                'menu-item-url'    => $url,
                'menu-item-status' => 'publish',
                'menu-item-type'   => 'custom',
            ]
        );
        if ( is_wp_error( $item_id ) ) {
            return $item_id;
        }

        $verified = $url === (string) get_post_meta( (int) $item_id, '_menu_item_url', true )
            && $location_verified;
        if ( ! $verified ) {
            return new WP_Error( 'lmsc_rsum_menu_verify_failed', __( 'WordPress created the menu item but could not verify it. Open the Menu Editor and try again.', 'lmscrafter-user-menu-redirects' ) );
        }

        return [
            'target'        => $target,
            'menu_id'       => $menu_id,
            'menu_item_id'  => (int) $item_id,
            'location'      => $location_slug,
            'label'         => $menu ? $menu->name : __( 'Selected menu', 'lmscrafter-user-menu-redirects' ),
            'created'       => true,
            'verified'      => true,
            'editor_url'    => add_query_arg( [ 'action' => 'edit', 'menu' => $menu_id ], admin_url( 'nav-menus.php' ) ),
        ];
    }

    /**
     * Names of the menus that already hold a LoginRoute link.
     *
     * @return string[]
     */
    public static function menus_in_use(): array {
        $names = [];
        foreach ( wp_get_nav_menus() as $menu ) {
            foreach ( (array) wp_get_nav_menu_items( $menu->term_id ) as $item ) {
                if ( is_object( $item ) && preg_match( '/^#(rsum|lmscrsum|llrm)/', (string) $item->url ) ) {
                    $names[] = $menu->name;
                    break;
                }
            }
        }
        // Block themes keep a menu in its own post, or directly in the header.
        foreach ( get_posts( [ 'post_type' => [ 'wp_navigation', 'wp_template_part' ], 'post_status' => 'publish', 'numberposts' => 50, 's' => '#rsum' ] ) as $post ) {
            if ( false !== strpos( $post->post_content, '#rsum' ) ) {
                $names[] = '' !== $post->post_title ? $post->post_title : __( 'Navigation', 'lmscrafter-user-menu-redirects' );
            }
        }
        return array_values( array_unique( $names ) );
    }
}
