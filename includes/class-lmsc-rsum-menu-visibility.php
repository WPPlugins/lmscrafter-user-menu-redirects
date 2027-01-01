<?php
/**
 * Menu Visibility Class
 *
 * Handles role-based visibility for menu items.
 *
 * @package LMSCRSUMRedirection
 * @since   3.3.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class LMSC_RSUM_Menu_Visibility
 *
 * Adds role-based visibility controls to WordPress menu items.
 *
 * @since 3.3.0
 */
class LMSC_RSUM_Menu_Visibility {

    /** Menu item meta that stores the chosen icon. */
    const ICON_META = '_lmsc_rsum_icon';

    /** Navigation blocks that carry the icon and visibility settings. */
    const BLOCKS = [ 'core/navigation-link', 'core/navigation-submenu', 'core/home-link' ];

    /** Attribute that stores both settings on those blocks. */
    const BLOCK_ATTRIBUTE = 'lmscRsum';

    /**
     * Constructor.
     *
     * @since 3.3.0
     */
    public function __construct() {
        // Add the visibility fields to menu item edit
        add_action( 'wp_nav_menu_item_custom_fields', [ $this, 'add_visibility_field' ], 10, 5 );
        
        // Save the visibility settings
        add_action( 'wp_update_nav_menu_item', [ $this, 'save_visibility_field' ], 10, 3 );
        
        // Filter menu items based on visibility rules
        add_filter( 'wp_nav_menu_objects', [ $this, 'filter_menu_items_by_role' ], 10, 2 );

        // The same two settings for the links of a Navigation block.
        add_filter( 'register_block_type_args', [ $this, 'register_block_attribute' ], 10, 2 );
        foreach ( self::BLOCKS as $name ) {
            add_filter( 'render_block_' . $name, [ $this, 'filter_navigation_block' ], 10, 2 );
        }
    }

    /**
     * Choices of "Who can see this item".
     *
     * @since 5.7.0
     * @return array<string,string> Mode => label.
     */
    public static function modes(): array {
        return [
            'all'            => __( 'Everyone (default)', 'lmscrafter-user-menu-redirects' ),
            'logged_in'      => __( 'Logged in users only', 'lmscrafter-user-menu-redirects' ),
            'logged_out'     => __( 'Logged out users only', 'lmscrafter-user-menu-redirects' ),
            'roles'          => __( 'Specific roles only', 'lmscrafter-user-menu-redirects' ),
            'capability'     => __( 'Users with capability', 'lmscrafter-user-menu-redirects' ),
            'membership'     => __( 'Membership levels only', 'lmscrafter-user-menu-redirects' ),
            'device_mobile'  => __( 'Mobile devices only', 'lmscrafter-user-menu-redirects' ),
            'device_desktop' => __( 'Desktop only', 'lmscrafter-user-menu-redirects' ),
        ];
    }

    /**
     * Everything the block editor needs to show both settings.
     *
     * @since 5.7.0
     * @return array<string,mixed>
     */
    public static function get_editor_data(): array {
        return [
            'icons'       => LMSC_RSUM_Icons::choices(),
            'modes'       => self::modes(),
            'roles'       => array_map( 'translate_user_role', wp_roles()->get_names() ),
            'memberships' => self::get_available_membership_levels(),
            // WordPress 7.0 opens menu links on a new Content tab.
            'panelGroup'  => is_wp_version_compatible( '7.0' ) ? 'content' : 'default',
        ];
    }

    /**
     * Declare the attribute, so WordPress keeps it when a menu is saved.
     *
     * @since 5.7.0
     * @param mixed $args Block type arguments.
     * @param mixed $name Block type name.
     * @return mixed
     */
    public function register_block_attribute( $args, $name ) {
        if ( is_array( $args ) && in_array( $name, self::BLOCKS, true ) ) {
            $args['attributes'] = (array) ( $args['attributes'] ?? [] );
            $args['attributes'][ self::BLOCK_ATTRIBUTE ] = [ 'type' => 'object' ];
        }
        return $args;
    }

    /**
     * Apply the icon and visibility settings to one link of a Navigation block.
     *
     * @since 5.7.0
     * @param mixed $html  Rendered block. A submenu includes its children.
     * @param mixed $block Parsed block.
     * @return mixed
     */
    public function filter_navigation_block( $html, $block ) {
        $attributes = $block['attrs'] ?? [];
        $settings   = $attributes[ self::BLOCK_ATTRIBUTE ] ?? null;
        if ( ! is_string( $html ) || '' === $html || ! is_array( $settings ) ) {
            return $html;
        }

        $attributes = array_filter( $attributes, 'is_string' );
        $settings = wp_parse_args( $settings, [ 'who' => '', 'icon' => '' ] );
        $mode     = is_string( $settings['who'] ) ? $settings['who'] : '';
        $item     = (object) [
            'ID'      => 0,
            'url'     => (string) ( $attributes['url'] ?? '' ),
            'title'   => wp_strip_all_tags( (string) ( $attributes['label'] ?? '' ) ),
            'classes' => [],
        ];
        if ( $this->is_item_hidden( $item, $mode, $settings ) ) {
            return '';
        }

        // A submenu prints its children inside itself. Change only its own link.
        $children = '';
        $split    = 'core/navigation-submenu' === $block['blockName'] ? stripos( $html, '<ul' ) : false;
        if ( false !== $split ) {
            $children = substr( $html, $split );
            $html     = substr( $html, 0, $split );
        }

        $html = LMSC_RSUM_Public::merge_navigation_block_item_classes( $html, $item->classes );
        $icon = is_string( $settings['icon'] ) ? LMSC_RSUM_Icons::svg( $settings['icon'] ) : '';

        // The member's photo takes the place of the label, as in classic menus.
        if ( '' !== $icon && false === strpos( $html, 'rsum-avatar-item' ) ) {
            $label = false !== strpos( $html, 'wp-block-navigation-item__label' )
                ? '/<span class="wp-block-navigation-item__label">/'
                : '/<a\b[^>]*>/i';
            $html  = preg_replace_callback( $label, static fn( array $match ): string => $match[0] . $icon, $html, 1 ) ?? $html;
        }

        return $html . $children;
    }

    /**
     * Remove menu items together with everything nested under them.
     *
     * WordPress prints a child whose parent is missing as a top-level item, so
     * removing only the parent would expose the links it was hiding.
     *
     * @since 5.6.0
     * @param array<int|string,object> $items  Menu items.
     * @param array<int,int|string>    $hidden Keys of the items to remove.
     * @return array<int,object>
     */
    public static function remove_items_with_children( array $items, array $hidden ): array {
        while ( ! empty( $hidden ) ) {
            $parent_ids = [];
            foreach ( $hidden as $key ) {
                $id = (string) ( $items[ $key ]->ID ?? '' );
                if ( '' !== $id && '0' !== $id ) {
                    $parent_ids[ $id ] = true;
                }
                unset( $items[ $key ] );
            }

            $hidden = [];
            foreach ( $items as $key => $item ) {
                if ( isset( $parent_ids[ (string) ( $item->menu_item_parent ?? '' ) ] ) ) {
                    $hidden[] = $key;
                }
            }
        }

        return array_values( $items );
    }

    /**
     * Get visibility meta with fallback to old keys.
     *
     * @since 3.4.0
     * @param int $item_id Menu item ID.
     * @param string $key Meta key suffix (e.g., 'mode', 'roles').
     * @return mixed Meta value.
     */
    private function get_visibility_meta( int $item_id, string $key ) {
        $meta_key = "_lmsc_rsum_visibility_$key";

        // An existing current key is authoritative, including a cleared value.
        if ( metadata_exists( 'post', $item_id, $meta_key ) ) {
            return get_post_meta( $item_id, $meta_key, true );
        }

        $legacy_key = "_rsum_visibility_$key";
        $value = get_post_meta( $item_id, $legacy_key, true );
        if ( metadata_exists( 'post', $item_id, $legacy_key ) ) {
            update_post_meta( $item_id, $meta_key, $value );
        }

        return $value;
    }

    /**
     * Add visibility field to menu item edit form.
     *
     * @since 3.3.0
     * @param int|string $item_id Menu item ID. WordPress passes it as a string.
     * @return void
     */
    public function add_visibility_field( $item_id ): void {
        $item_id = absint( $item_id );
        $icon    = (string) get_post_meta( $item_id, self::ICON_META, true );
        ?>
        <p class="field-lmsc-rsum-icon description description-wide">
            <label for="lmsc-rsum-icon-<?php echo (int) $item_id; ?>"><?php esc_html_e( 'Icon', 'lmscrafter-user-menu-redirects' ); ?></label>
            <span class="lmsc-rsum-icon-field">
                <span class="lmsc-rsum-icon-preview" aria-hidden="true"></span>
                <select id="lmsc-rsum-icon-<?php echo (int) $item_id; ?>" name="menu-item-lmsc-rsum-icon[<?php echo (int) $item_id; ?>]" class="lmsc-rsum-icon-select">
                    <option value=""><?php esc_html_e( 'No icon', 'lmscrafter-user-menu-redirects' ); ?></option>
                    <?php foreach ( LMSC_RSUM_Icons::choices() as $icon_name => $icon_label ) : ?>
                        <option value="<?php echo esc_attr( $icon_name ); ?>" <?php selected( $icon, $icon_name ); ?>><?php echo esc_html( $icon_label ); ?></option>
                    <?php endforeach; ?>
                </select>
            </span>
        </p>
        <?php
        $saved_roles = $this->get_visibility_meta( $item_id, 'roles' );
        $visibility_mode = $this->get_visibility_meta( $item_id, 'mode' );
        
        if ( ! is_array( $saved_roles ) ) {
            $saved_roles = [];
        }
        
        if ( empty( $visibility_mode ) ) {
            $visibility_mode = 'all'; // Default: visible to all
        }

        global $wp_roles;
        $roles = $wp_roles->get_names();
        ?>
        <p class="field-lmsc-rsum-visibility description description-wide">
            <label><?php esc_html_e( 'Who can see this item', 'lmscrafter-user-menu-redirects' ); ?></label>
            <select name="menu-item-lmsc-rsum-visibility-mode[<?php echo esc_attr( $item_id ); ?>]" 
                    class="lmsc-rsum-visibility-mode widefat"
                    data-item-id="<?php echo esc_attr( $item_id ); ?>">
                <?php foreach ( self::modes() as $mode => $mode_label ) : ?>
                    <option value="<?php echo esc_attr( $mode ); ?>" <?php selected( $visibility_mode, $mode ); ?>><?php echo esc_html( $mode_label ); ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <p class="field-lmsc-rsum-roles description description-wide lmsc-rsum-roles-wrapper" 
           style="<?php echo 'roles' === $visibility_mode ? '' : 'display:none;'; ?>"
           data-item-id="<?php echo esc_attr( $item_id ); ?>">
            <label><?php esc_html_e( 'Roles (none ticked = any logged-in user)', 'lmscrafter-user-menu-redirects' ); ?></label>
            <span class="lmsc-rsum-role-checkboxes">
                <?php foreach ( $roles as $role_key => $role_name ) : ?>
                    <label class="lmsc-rsum-role-label">
                        <input type="checkbox" 
                               name="menu-item-lmsc-rsum-roles[<?php echo esc_attr( $item_id ); ?>][]" 
                               value="<?php echo esc_attr( $role_key ); ?>"
                               <?php checked( in_array( $role_key, $saved_roles, true ) ); ?> />
                        <?php echo esc_html( translate_user_role( $role_name ) ); ?>
                    </label>
                <?php endforeach; ?>
            </span>
        </p>
        <?php
        // Capability field
        $saved_capability = $this->get_visibility_meta( $item_id, 'capability' );
        ?>
        <p class="field-lmsc-rsum-capability description description-wide lmsc-rsum-capability-wrapper" 
           style="<?php echo 'capability' === $visibility_mode ? '' : 'display:none;'; ?>"
           data-item-id="<?php echo esc_attr( $item_id ); ?>">
            <label><?php esc_html_e( 'Capability:', 'lmscrafter-user-menu-redirects' ); ?></label>
            <input type="text" 
                   name="menu-item-lmsc-rsum-capability[<?php echo esc_attr( $item_id ); ?>]" 
                   value="<?php echo esc_attr( $saved_capability ); ?>"
                   class="widefat"
                   placeholder="<?php esc_attr_e( 'e.g. edit_posts, manage_woocommerce', 'lmscrafter-user-menu-redirects' ); ?>" />
            <span class="description">
                <?php esc_html_e( 'Enter a WordPress capability. Only logged-in users with this capability will see this item.', 'lmscrafter-user-menu-redirects' ); ?>
            </span>
        </p>
        <?php
        // Membership levels section
        $membership_levels = self::get_available_membership_levels();
        $saved_memberships = $this->get_visibility_meta( $item_id, 'memberships' );
        if ( ! is_array( $saved_memberships ) ) {
            $saved_memberships = [];
        }
        
        if ( ! empty( $membership_levels ) ) :
        ?>
        <p class="field-lmsc-rsum-memberships description description-wide lmsc-rsum-memberships-wrapper" 
           style="<?php echo 'membership' === $visibility_mode ? '' : 'display:none;'; ?>"
           data-item-id="<?php echo esc_attr( $item_id ); ?>">
            <label><?php esc_html_e( 'Membership levels (none ticked = any logged-in user)', 'lmscrafter-user-menu-redirects' ); ?></label>
            <span class="lmsc-rsum-role-checkboxes">
                <?php foreach ( $membership_levels as $level_key => $level_name ) : ?>
                    <label class="lmsc-rsum-role-label">
                        <input type="checkbox" 
                               name="menu-item-lmsc-rsum-memberships[<?php echo esc_attr( $item_id ); ?>][]" 
                               value="<?php echo esc_attr( $level_key ); ?>"
                               <?php checked( in_array( $level_key, $saved_memberships, true ) ); ?> />
                        <?php echo esc_html( $level_name ); ?>
                    </label>
                <?php endforeach; ?>
            </span>
        </p>
        <?php else : ?>
        <p class="field-lmsc-rsum-memberships description description-wide lmsc-rsum-memberships-wrapper" 
           style="<?php echo 'membership' === $visibility_mode ? '' : 'display:none;'; ?>"
           data-item-id="<?php echo esc_attr( $item_id ); ?>">
            <span class="description">
                <?php esc_html_e( 'No membership levels found. This option works with MemberPress, Paid Memberships Pro, and WooCommerce Memberships.', 'lmscrafter-user-menu-redirects' ); ?>
            </span>
        </p>
        <?php endif;
    }

    /**
     * Save visibility field when menu item is saved.
     *
     * @since 3.3.0
     * @param int   $menu_id         Nav menu ID.
     * @param int   $menu_item_db_id Menu item ID.
     * @param array $args            Menu item data.
     * @return void
     */
    public function save_visibility_field( int $menu_id, int $menu_item_db_id, array $args ): void {
        // Check user capability
        if ( ! current_user_can( 'edit_theme_options' ) ) {
            return;
        }

        // Core verifies the menu editor's request nonce before this hook runs.
        // The per-item select marks a submitted visibility form; Customizer and
        // programmatic updates do not submit it and must preserve these settings.
        if ( ! isset( $_POST['menu-item-lmsc-rsum-visibility-mode'][ $menu_item_db_id ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
            return;
        }

        $mode = sanitize_text_field( wp_unslash( $_POST['menu-item-lmsc-rsum-visibility-mode'][ $menu_item_db_id ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if ( ! array_key_exists( $mode, self::modes() ) ) {
            return;
        }
        update_post_meta( $menu_item_db_id, '_lmsc_rsum_visibility_mode', $mode );

        // Save icon
        $icon = isset( $_POST['menu-item-lmsc-rsum-icon'][ $menu_item_db_id ] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing
            ? LMSC_RSUM_Icons::name( sanitize_key( wp_unslash( $_POST['menu-item-lmsc-rsum-icon'][ $menu_item_db_id ] ) ) ) // phpcs:ignore WordPress.Security.NonceVerification.Missing
            : '';
        if ( '' !== $icon ) {
            update_post_meta( $menu_item_db_id, self::ICON_META, $icon );
        } else {
            delete_post_meta( $menu_item_db_id, self::ICON_META );
        }

        // Save roles
        if ( isset( $_POST['menu-item-lmsc-rsum-roles'][ $menu_item_db_id ] ) && is_array( $_POST['menu-item-lmsc-rsum-roles'][ $menu_item_db_id ] ) ) { // phpcs:ignore
            $roles = array_map( 'sanitize_text_field', wp_unslash( $_POST['menu-item-lmsc-rsum-roles'][ $menu_item_db_id ] ) ); // phpcs:ignore
            update_post_meta( $menu_item_db_id, '_lmsc_rsum_visibility_roles', $roles );
        } else {
            update_post_meta( $menu_item_db_id, '_lmsc_rsum_visibility_roles', [] );
        }

        // Save capability
        if ( isset( $_POST['menu-item-lmsc-rsum-capability'][ $menu_item_db_id ] ) ) { // phpcs:ignore
            $capability = sanitize_text_field( wp_unslash( $_POST['menu-item-lmsc-rsum-capability'][ $menu_item_db_id ] ) ); // phpcs:ignore
            update_post_meta( $menu_item_db_id, '_lmsc_rsum_visibility_capability', $capability );
        } else {
            update_post_meta( $menu_item_db_id, '_lmsc_rsum_visibility_capability', '' );
        }

        // Save memberships
        if ( isset( $_POST['menu-item-lmsc-rsum-memberships'][ $menu_item_db_id ] ) && is_array( $_POST['menu-item-lmsc-rsum-memberships'][ $menu_item_db_id ] ) ) { // phpcs:ignore
            $memberships = array_map( 'sanitize_text_field', wp_unslash( $_POST['menu-item-lmsc-rsum-memberships'][ $menu_item_db_id ] ) ); // phpcs:ignore
            update_post_meta( $menu_item_db_id, '_lmsc_rsum_visibility_memberships', $memberships );
        } else {
            update_post_meta( $menu_item_db_id, '_lmsc_rsum_visibility_memberships', [] );
        }
    }

    /**
     * Filter menu items based on role visibility.
     *
     * @since 3.3.0
     * @param mixed $items Menu items.
     * @return mixed Filtered menu items.
     */
    public function filter_menu_items_by_role( $items ) {
        // Don't filter in admin
        if ( is_admin() || ! is_array( $items ) ) {
            return $items;
        }

        $hidden = [];
        foreach ( $items as $key => $item ) {
            // Items added by other plugins, such as WPML's language switcher,
            // are not posts and have text IDs. They carry no visibility rules.
            if ( ! is_object( $item ) || ! is_numeric( $item->ID ?? null ) ) {
                continue;
            }

            $mode = (string) $this->get_visibility_meta( $item->ID, 'mode' );
            if ( '' === $mode || 'all' === $mode ) {
                continue;
            }

            $settings = [
                'roles'       => $this->get_visibility_meta( $item->ID, 'roles' ),
                'capability'  => $this->get_visibility_meta( $item->ID, 'capability' ),
                'memberships' => $this->get_visibility_meta( $item->ID, 'memberships' ),
            ];
            if ( $this->is_item_hidden( $item, $mode, $settings ) ) {
                $hidden[] = $key;
            }
        }

        return self::remove_items_with_children( $items, $hidden );
    }

    /**
     * Decide whether the current visitor may see an item.
     *
     * Role, capability, and membership limits never include guests, even while
     * no choice has been made yet.
     *
     * @since 5.7.0
     * @param object              $item     Menu item. Device limits are added to its classes.
     * @param string              $mode     One of the keys of modes().
     * @param array<string,mixed> $settings Roles, capability, and memberships chosen for the item.
     * @return bool
     */
    private function is_item_hidden( object $item, string $mode, array $settings ): bool {
        if ( '' === $mode || 'all' === $mode ) {
            return false;
        }

        $chosen      = static fn( string $key ): array => array_filter( array_map( 'strval', (array) ( $settings[ $key ] ?? [] ) ) );
        $should_hide = false;

        switch ( $mode ) {
            case 'logged_in':
                $should_hide = ! is_user_logged_in();
                break;

            case 'logged_out':
                $should_hide = is_user_logged_in();
                break;

            case 'roles':
                $roles       = $chosen( 'roles' );
                $should_hide = ! is_user_logged_in()
                    || ( ! empty( $roles ) && ! array_intersect( (array) wp_get_current_user()->roles, $roles ) );
                break;

            case 'capability':
                $capability  = implode( '', $chosen( 'capability' ) );
                $should_hide = ! is_user_logged_in()
                    || ( '' !== $capability && ! current_user_can( $capability ) );
                break;

            case 'membership':
                $memberships = $chosen( 'memberships' );
                $should_hide = ! is_user_logged_in()
                    || ( ! empty( $memberships ) && ! array_intersect( $this->get_user_membership_levels( get_current_user_id() ), $memberships ) );
                break;

            case 'device_mobile':
            case 'device_desktop':
                // Device visibility is presentation, not authorization. Both
                // versions stay in the HTML, so a cached page is right on
                // every screen, and CSS decides which one shows.
                $item->classes = array_merge( (array) $item->classes, [ 'device_mobile' === $mode ? 'lmsc-rsum-only-mobile' : 'lmsc-rsum-only-desktop' ] );
                break;
        }

        /**
         * Filter whether to hide a menu item based on visibility rules.
         *
         * @since 3.3.0
         * @since 5.7.0 Also runs for Navigation block links, whose item has the ID 0.
         * @param bool   $should_hide Whether to hide the item.
         * @param object $item        Menu item object.
         * @param string $mode        Visibility mode setting.
         */
        return (bool) apply_filters( 'lmsc_rsum_hide_menu_item', $should_hide, $item, $mode );
    }

    /**
     * Get available membership levels from supported plugins.
     *
     * @since  3.3.0
     * @access private
     * @return array<string, string> Array of level_key => level_name.
     */
    private static function get_available_membership_levels(): array {
        $levels = [];

        // MemberPress
        foreach ( LMSC_RSUM_Rule_Resolver::get_memberpress_memberships() as $membership_id => $title ) {
            $levels[ 'mepr_' . $membership_id ] = '[MemberPress] ' . $title;
        }

        // Paid Memberships Pro
        if ( function_exists( 'pmpro_getAllLevels' ) ) {
            $pmpro_levels = pmpro_getAllLevels( true, true );
            foreach ( $pmpro_levels as $level ) {
                $levels[ 'pmpro_' . $level->id ] = '[PMPro] ' . $level->name;
            }
        }

        // WooCommerce Memberships
        if ( function_exists( 'wc_memberships_get_membership_plans' ) ) {
            $plans = wc_memberships_get_membership_plans();
            foreach ( $plans as $plan ) {
                $levels[ 'wcm_' . $plan->get_id() ] = '[WC Memberships] ' . $plan->get_name();
            }
        }

        return apply_filters( 'lmsc_rsum_available_membership_levels', $levels );
    }

    /**
     * Get user's active membership levels.
     *
     * @since  3.3.0
     * @access private
     * @param int $user_id User ID.
     * @return array<string> Array of membership level keys.
     */
    private function get_user_membership_levels( int $user_id ): array {
        $levels = [];

        // MemberPress
        if ( class_exists( 'MeprUser' ) ) {
            $mepr_user = new \MeprUser( $user_id );
            $active_products = $mepr_user->active_product_subscriptions();
            foreach ( $active_products as $product_id ) {
                $levels[] = 'mepr_' . $product_id;
            }
        }

        // Paid Memberships Pro
        if ( function_exists( 'pmpro_getMembershipLevelsForUser' ) ) {
            // A member can hold several levels at once since PMPro 3.0.
            foreach ( (array) pmpro_getMembershipLevelsForUser( $user_id ) as $level ) {
                if ( is_object( $level ) && isset( $level->id ) ) {
                    $levels[] = 'pmpro_' . $level->id;
                }
            }
        }

        // WooCommerce Memberships
        if ( function_exists( 'wc_memberships_get_user_active_memberships' ) ) {
            $memberships = wc_memberships_get_user_active_memberships( $user_id );
            foreach ( $memberships as $membership ) {
                $levels[] = 'wcm_' . $membership->get_plan_id();
            }
        }

        return apply_filters( 'lmsc_rsum_user_membership_levels', $levels, $user_id );
    }
}
