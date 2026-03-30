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
        
        // Add custom CSS for the visibility field
        add_action( 'admin_head-nav-menus.php', [ $this, 'add_admin_styles' ] );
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
        // Try new key
        $value = get_post_meta( $item_id, "_lmsc_rsum_visibility_$key", true );
        
        // Fallback to old key if empty
        if ( empty( $value ) ) {
            $value = get_post_meta( $item_id, "_rsum_visibility_$key", true );
            
            // Migrate if found
            if ( ! empty( $value ) ) {
                update_post_meta( $item_id, "_lmsc_rsum_visibility_$key", $value );
                // Optional: delete old meta? Keep for safety.
            }
        }
        
        return $value;
    }

    /**
     * Add visibility field to menu item edit form.
     *
     * @since 3.3.0
     * @param int      $item_id Menu item ID.
     * @param \WP_Post $item    Menu item data object.
     * @param int      $depth   Depth of menu item.
     * @param array    $args    Menu item args.
     * @param int      $id      Nav menu ID.
     * @return void
     */
    public function add_visibility_field( int $item_id, \WP_Post $item, int $depth, $args = null, int $id = 0 ): void {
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
            <label><?php esc_html_e( 'Visibility', 'lmscrafter-user-menu-redirects' ); ?></label>
            <select name="menu-item-lmsc-rsum-visibility-mode[<?php echo esc_attr( $item_id ); ?>]" 
                    class="lmsc-rsum-visibility-mode widefat"
                    data-item-id="<?php echo esc_attr( $item_id ); ?>">
                <option value="all" <?php selected( $visibility_mode, 'all' ); ?>>
                    <?php esc_html_e( 'Everyone (default)', 'lmscrafter-user-menu-redirects' ); ?>
                </option>
                <option value="logged_in" <?php selected( $visibility_mode, 'logged_in' ); ?>>
                    <?php esc_html_e( 'Logged in users only', 'lmscrafter-user-menu-redirects' ); ?>
                </option>
                <option value="logged_out" <?php selected( $visibility_mode, 'logged_out' ); ?>>
                    <?php esc_html_e( 'Logged out users only', 'lmscrafter-user-menu-redirects' ); ?>
                </option>
                <option value="roles" <?php selected( $visibility_mode, 'roles' ); ?>>
                    <?php esc_html_e( 'Specific roles only', 'lmscrafter-user-menu-redirects' ); ?>
                </option>
                <option value="capability" <?php selected( $visibility_mode, 'capability' ); ?>>
                    <?php esc_html_e( 'Users with capability', 'lmscrafter-user-menu-redirects' ); ?>
                </option>
                <option value="membership" <?php selected( $visibility_mode, 'membership' ); ?>>
                    <?php esc_html_e( 'Membership levels only', 'lmscrafter-user-menu-redirects' ); ?>
                </option>
                <option value="device_mobile" <?php selected( $visibility_mode, 'device_mobile' ); ?>>
                    <?php esc_html_e( 'Mobile devices only', 'lmscrafter-user-menu-redirects' ); ?>
                </option>
                <option value="device_desktop" <?php selected( $visibility_mode, 'device_desktop' ); ?>>
                    <?php esc_html_e( 'Desktop only', 'lmscrafter-user-menu-redirects' ); ?>
                </option>
                <option value="schedule" <?php selected( $visibility_mode, 'schedule' ); ?>>
                    <?php esc_html_e( 'Scheduled (date range)', 'lmscrafter-user-menu-redirects' ); ?>
                </option>
            </select>
        </p>
        <p class="field-lmsc-rsum-roles description description-wide lmsc-rsum-roles-wrapper" 
           style="<?php echo 'roles' === $visibility_mode ? '' : 'display:none;'; ?>"
           data-item-id="<?php echo esc_attr( $item_id ); ?>">
            <label><?php esc_html_e( 'Select Roles:', 'lmscrafter-user-menu-redirects' ); ?></label>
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
            <span class="description" style="color: #999; font-size: 11px;">
                <?php esc_html_e( 'Enter a WordPress capability. Only logged-in users with this capability will see this item.', 'lmscrafter-user-menu-redirects' ); ?>
            </span>
        </p>
        <?php
        // Schedule fields
        $schedule_start = $this->get_visibility_meta( $item_id, 'schedule_start' );
        $schedule_end = $this->get_visibility_meta( $item_id, 'schedule_end' );
        ?>
        <p class="field-lmsc-rsum-schedule description description-wide lmsc-rsum-schedule-wrapper" 
           style="<?php echo 'schedule' === $visibility_mode ? '' : 'display:none;'; ?>"
           data-item-id="<?php echo esc_attr( $item_id ); ?>">
            <label><?php esc_html_e( 'Visible From:', 'lmscrafter-user-menu-redirects' ); ?></label>
            <input type="datetime-local" 
                   name="menu-item-lmsc-rsum-schedule-start[<?php echo esc_attr( $item_id ); ?>]" 
                   value="<?php echo esc_attr( $schedule_start ); ?>"
                   class="widefat" />
            <label style="margin-top: 6px; display: block;"><?php esc_html_e( 'Visible Until:', 'lmscrafter-user-menu-redirects' ); ?></label>
            <input type="datetime-local" 
                   name="menu-item-lmsc-rsum-schedule-end[<?php echo esc_attr( $item_id ); ?>]" 
                   value="<?php echo esc_attr( $schedule_end ); ?>"
                   class="widefat" />
            <span class="description" style="color: #999; font-size: 11px; margin-top: 4px; display: block;">
                <?php
                    printf(
                        /* translators: %s: WordPress timezone string */
                        esc_html__( 'Uses your WordPress timezone (%s). Leave a field empty for open-ended.', 'lmscrafter-user-menu-redirects' ),
                        esc_html( wp_timezone_string() )
                    );
                ?>
            </span>
        </p>
        <?php
        // Membership levels section
        $membership_levels = $this->get_available_membership_levels();
        $saved_memberships = $this->get_visibility_meta( $item_id, 'memberships' );
        if ( ! is_array( $saved_memberships ) ) {
            $saved_memberships = [];
        }
        
        if ( ! empty( $membership_levels ) ) :
        ?>
        <p class="field-lmsc-rsum-memberships description description-wide lmsc-rsum-memberships-wrapper" 
           style="<?php echo 'membership' === $visibility_mode ? '' : 'display:none;'; ?>"
           data-item-id="<?php echo esc_attr( $item_id ); ?>">
            <label><?php esc_html_e( 'Select Membership Levels:', 'lmscrafter-user-menu-redirects' ); ?></label>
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
            <span class="description" style="color: #999;">
                <?php esc_html_e( 'No membership plugins detected. Install MemberPress, Paid Memberships Pro, or WooCommerce Memberships.', 'lmscrafter-user-menu-redirects' ); ?>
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

        // Save visibility mode
        if ( isset( $_POST['menu-item-lmsc-rsum-visibility-mode'][ $menu_item_db_id ] ) ) { // phpcs:ignore
            $mode = sanitize_text_field( wp_unslash( $_POST['menu-item-lmsc-rsum-visibility-mode'][ $menu_item_db_id ] ) ); // phpcs:ignore
            $allowed_modes = [ 'all', 'logged_in', 'logged_out', 'roles', 'capability', 'membership', 'device_mobile', 'device_desktop', 'schedule' ];
            if ( in_array( $mode, $allowed_modes, true ) ) {
                update_post_meta( $menu_item_db_id, '_lmsc_rsum_visibility_mode', $mode );
            }
        } else {
            delete_post_meta( $menu_item_db_id, '_lmsc_rsum_visibility_mode' );
        }

        // Save roles
        if ( isset( $_POST['menu-item-lmsc-rsum-roles'][ $menu_item_db_id ] ) && is_array( $_POST['menu-item-lmsc-rsum-roles'][ $menu_item_db_id ] ) ) { // phpcs:ignore
            $roles = array_map( 'sanitize_text_field', wp_unslash( $_POST['menu-item-lmsc-rsum-roles'][ $menu_item_db_id ] ) ); // phpcs:ignore
            update_post_meta( $menu_item_db_id, '_lmsc_rsum_visibility_roles', $roles );
        } else {
            delete_post_meta( $menu_item_db_id, '_lmsc_rsum_visibility_roles' );
        }

        // Save capability
        if ( isset( $_POST['menu-item-lmsc-rsum-capability'][ $menu_item_db_id ] ) ) { // phpcs:ignore
            $capability = sanitize_text_field( wp_unslash( $_POST['menu-item-lmsc-rsum-capability'][ $menu_item_db_id ] ) ); // phpcs:ignore
            update_post_meta( $menu_item_db_id, '_lmsc_rsum_visibility_capability', $capability );
        } else {
            delete_post_meta( $menu_item_db_id, '_lmsc_rsum_visibility_capability' );
        }

        // Save schedule dates
        if ( isset( $_POST['menu-item-lmsc-rsum-schedule-start'][ $menu_item_db_id ] ) ) { // phpcs:ignore
            $start = sanitize_text_field( wp_unslash( $_POST['menu-item-lmsc-rsum-schedule-start'][ $menu_item_db_id ] ) ); // phpcs:ignore
            update_post_meta( $menu_item_db_id, '_lmsc_rsum_visibility_schedule_start', $start );
        } else {
            delete_post_meta( $menu_item_db_id, '_lmsc_rsum_visibility_schedule_start' );
        }
        if ( isset( $_POST['menu-item-lmsc-rsum-schedule-end'][ $menu_item_db_id ] ) ) { // phpcs:ignore
            $end = sanitize_text_field( wp_unslash( $_POST['menu-item-lmsc-rsum-schedule-end'][ $menu_item_db_id ] ) ); // phpcs:ignore
            update_post_meta( $menu_item_db_id, '_lmsc_rsum_visibility_schedule_end', $end );
        } else {
            delete_post_meta( $menu_item_db_id, '_lmsc_rsum_visibility_schedule_end' );
        }

        // Save memberships
        if ( isset( $_POST['menu-item-lmsc-rsum-memberships'][ $menu_item_db_id ] ) && is_array( $_POST['menu-item-lmsc-rsum-memberships'][ $menu_item_db_id ] ) ) { // phpcs:ignore
            $memberships = array_map( 'sanitize_text_field', wp_unslash( $_POST['menu-item-lmsc-rsum-memberships'][ $menu_item_db_id ] ) ); // phpcs:ignore
            update_post_meta( $menu_item_db_id, '_lmsc_rsum_visibility_memberships', $memberships );
        } else {
            delete_post_meta( $menu_item_db_id, '_lmsc_rsum_visibility_memberships' );
        }
    }

    /**
     * Filter menu items based on role visibility.
     *
     * @since 3.3.0
     * @param array $items Menu items.
     * @param array $args  Menu arguments.
     * @return array Filtered menu items.
     */
    public function filter_menu_items_by_role( array $items, $args ): array {
        // Don't filter in admin
        if ( is_admin() ) {
            return $items;
        }

        foreach ( $items as $key => $item ) {
            $visibility_mode = $this->get_visibility_meta( $item->ID, 'mode' );
            
            // Default to 'all' if not set
            if ( empty( $visibility_mode ) || 'all' === $visibility_mode ) {
                continue;
            }

            $should_hide = false;

            switch ( $visibility_mode ) {
                case 'logged_in':
                    if ( ! is_user_logged_in() ) {
                        $should_hide = true;
                    }
                    break;

                case 'logged_out':
                    if ( is_user_logged_in() ) {
                        $should_hide = true;
                    }
                    break;

                case 'roles':
                    $allowed_roles = $this->get_visibility_meta( $item->ID, 'roles' );
                    if ( ! is_array( $allowed_roles ) || empty( $allowed_roles ) ) {
                        continue 2;
                    }

                    if ( ! is_user_logged_in() ) {
                        $should_hide = true;
                    } else {
                        $user = wp_get_current_user();
                        $user_roles = $user->roles;
                        $has_role = ! empty( array_intersect( $user_roles, $allowed_roles ) );
                        if ( ! $has_role ) {
                            $should_hide = true;
                        }
                    }
                    break;

                case 'capability':
                    $required_cap = $this->get_visibility_meta( $item->ID, 'capability' );
                    if ( empty( $required_cap ) ) {
                        continue 2;
                    }
                    if ( ! is_user_logged_in() || ! current_user_can( $required_cap ) ) {
                        $should_hide = true;
                    }
                    break;

                case 'membership':
                    $allowed_memberships = $this->get_visibility_meta( $item->ID, 'memberships' );
                    if ( ! is_array( $allowed_memberships ) || empty( $allowed_memberships ) ) {
                        continue 2;
                    }

                    if ( ! is_user_logged_in() ) {
                        $should_hide = true;
                    } else {
                        $user_memberships = $this->get_user_membership_levels( get_current_user_id() );
                        $has_membership = ! empty( array_intersect( $user_memberships, $allowed_memberships ) );
                        if ( ! $has_membership ) {
                            $should_hide = true;
                        }
                    }
                    break;

                case 'device_mobile':
                    if ( ! wp_is_mobile() ) {
                        $should_hide = true;
                    }
                    break;

                case 'device_desktop':
                    if ( wp_is_mobile() ) {
                        $should_hide = true;
                    }
                    break;

                case 'schedule':
                    $schedule_start = $this->get_visibility_meta( $item->ID, 'schedule_start' );
                    $schedule_end   = $this->get_visibility_meta( $item->ID, 'schedule_end' );

                    if ( empty( $schedule_start ) && empty( $schedule_end ) ) {
                        continue 2; // No schedule set, show item
                    }

                    $now = current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested

                    if ( ! empty( $schedule_start ) ) {
                        $start_time = strtotime( $schedule_start, $now );
                        if ( false !== $start_time && $now < $start_time ) {
                            $should_hide = true;
                        }
                    }

                    if ( ! $should_hide && ! empty( $schedule_end ) ) {
                        $end_time = strtotime( $schedule_end, $now );
                        if ( false !== $end_time && $now > $end_time ) {
                            $should_hide = true;
                        }
                    }
                    break;
            }

            /**
             * Filter whether to hide a menu item based on visibility rules.
             *
             * @since 3.3.0
             * @param bool   $should_hide     Whether to hide the item.
             * @param object $item            Menu item object.
             * @param string $visibility_mode Visibility mode setting.
             */
            if ( apply_filters( 'lmsc_rsum_hide_menu_item', $should_hide, $item, $visibility_mode ) ) {
                unset( $items[ $key ] );
            }
        }

        return array_values( $items );
    }

    /**
     * Add admin styles for the visibility fields.
     *
     * Note: Styles and scripts are now enqueued via class-lmsc-rsum-admin.php
     * using lmsc-rsum-nav-menus.css and lmsc-rsum-nav-menus.js files.
     *
     * @since 3.3.0
     * @return void
     */
    public function add_admin_styles(): void {
        // Styles and scripts are enqueued in LMSC_RSUM_Admin::enqueue_styles() and enqueue_scripts()
    }

    /**
     * Get available membership levels from supported plugins.
     *
     * @since  3.3.0
     * @access private
     * @return array<string, string> Array of level_key => level_name.
     */
    private function get_available_membership_levels(): array {
        $levels = [];

        // MemberPress
        if ( class_exists( 'MeprProduct' ) ) {
            $products = \MeprProduct::get_all();
            foreach ( $products as $product ) {
                $levels[ 'mepr_' . $product->ID ] = '[MemberPress] ' . $product->post_title;
            }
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
        if ( function_exists( 'pmpro_getMembershipLevelForUser' ) ) {
            $level = pmpro_getMembershipLevelForUser( $user_id );
            if ( $level ) {
                $levels[] = 'pmpro_' . $level->id;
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
