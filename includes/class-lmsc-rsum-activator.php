<?php
/**
 * Plugin Activator Class
 *
 * Handles plugin activation, deactivation, and settings migration.
 *
 * @package LMSCRSUMRedirection
 * @since   3.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class LMSC_RSUM_Activator
 *
 * Manages activation, deactivation, and migration.
 *
 * @since 3.0.0
 */
class LMSC_RSUM_Activator {

    /**
     * Default plugin options.
     *
     * @since 3.0.0
     * @var array<string, mixed>
     */
    private static array $default_options = [
        'version'                => LMSC_RSUM_VERSION,
        'login_url'              => '',
        'register_url'           => '',
        'profile_url'            => '',
        'login_redirect'         => '',
        'logout_redirect'        => '',
        'register_redirect'      => '',
        'login_redirect_type'    => 'home',
        'logout_redirect_type'   => 'home',
        'first_login_redirect'   => '',
        'avatar_enabled'         => true,
        'dropdown_menu_enabled'  => false,
        'fontawesome_enabled'    => true,
        'hide_on_mobile'         => false,
        'dismiss_admin_notices'  => false,
        'avatar_size'            => 32,
        'avatar_style'           => 'circle',
        'avatar_border_width'    => 2,
        'avatar_border_color'    => '#ffffff',
        'avatar_border_type'     => 'solid',
        'avatar_gradient_start'  => '#667eea',
        'avatar_gradient_end'    => '#764ba2',
        'avatar_gradient_angle'  => '135',
        'avatar_shadow'          => false,
        'avatar_hover_effect'    => 'none',
        'avatar_glow'            => false,
        'avatar_show_name'       => false,
        'avatar_online_indicator' => 'none',
        'avatar_online_color'    => '#22c55e',
        'username_format'        => 'display_name',
        'username_prefix'        => '',
        'username_font_weight'   => '500',
        'username_color'         => '',
        'hide_admin_bar_enabled' => false,
        'hide_admin_bar_roles'   => [],
        'restrict_admin_enabled' => false,
        'restrict_admin_roles'   => [],
        'restrict_admin_redirect' => '',
        'analytics_enabled'      => false,
        'installation_reporting_enabled' => false,
        'installation_reporting_consent' => false,
        'redirect_logging_enabled' => false,
        'redirect_log_ip_enabled'  => false,
        'redirect_log_retention_days' => 30,
        'login_form'             => [],
        'custom_menu_items'      => [
            [
                'type'   => 'dashboard',
                'label'  => 'Dashboard',
                'url'    => '',
                'icon'   => 'dashboard',
                'role'   => 'edit_posts', // Anyone who can write posts
                'newtab' => false,
            ],
            [
                'type'   => 'profile',
                'label'  => 'My Profile',
                'url'    => '',
                'icon'   => 'user',
                'role'   => 'all',
                'newtab' => false,
            ],
            [
                'type'   => 'logout',
                'label'  => 'Log Out',
                'url'    => '',
                'icon'   => 'logout',
                'role'   => 'all',
                'newtab' => false,
            ],
        ],
        'role_redirects'                => [],
        'role_logout_redirects'         => [],
        'membership_redirects'          => [],
        'membership_logout_redirects'   => [],
        'user_redirects'                => [],
        'wc_product_redirects'          => [],
        'learndash_redirects'           => [],
        'learndash_group_redirects'     => [],
        'lifterlms_redirects'           => [],
        'tutorlms_redirects'            => [],
    ];

    /**
     * Plugin activation.
     *
     * @since 3.0.0
     * @return void
     */
    public static function activate(): void {
        // Migrate from old plugin if exists
        self::maybe_migrate_from_old_plugin();

        // Set default options if not exists
        if ( ! get_option( 'lmsc_rsum_options' ) ) {
            update_option( 'lmsc_rsum_options', self::$default_options );
        }

        // Store activation time
        if ( ! get_option( 'lmsc_rsum_activation_time' ) ) {
            update_option( 'lmsc_rsum_activation_time', time() );
        }

        // Create redirect log table
        require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-redirect-log.php';
        LMSC_RSUM_Redirect_Log::create_table();

        // Existing records still need retention cleanup when collection is off.
        // Scheduling cleanup does not enable logging on new installations.
        if ( ! wp_next_scheduled( 'lmsc_rsum_daily_log_prune' ) ) {
            wp_schedule_event( time(), 'daily', 'lmsc_rsum_daily_log_prune' );
        }

        // Set transient for welcome redirect
        set_transient( 'lmsc_rsum_activation_redirect', true, 30 );
    }

    /**
     * Plugin deactivation.
     *
     * @since 3.0.0
     * @return void
     */
    public static function deactivate(): void {
        wp_clear_scheduled_hook( 'lmsc_rsum_installation_report' );
        // Clear transients
        delete_transient( 'lmsc_rsum_activation_redirect' );

        // Unschedule cron jobs
        $timestamp = wp_next_scheduled( 'lmsc_rsum_daily_log_prune' );
        if ( $timestamp ) {
            wp_unschedule_event( $timestamp, 'lmsc_rsum_daily_log_prune' );
        }
    }

    /**
     * Migrate settings from the old plugin.
     *
     * @since 3.0.0
     * @return void
     */
    private static function maybe_migrate_from_old_plugin(): void {
        // First check for rsum_options (intermediate version)
        $rsum_options = get_option( 'rsum_options' );
        if ( $rsum_options && ! get_option( 'lmsc_rsum_migrated_from_rsum' ) ) {
            update_option( 'lmsc_rsum_options', $rsum_options );
            update_option( 'lmsc_rsum_migrated_from_rsum', true );
            // We can delete old options or keep them as backup. Keeping for safety.
        }

        // Then check for really old llrm options
        $old_options = get_option( 'llrm' );

        if ( ! $old_options || ! is_array( $old_options ) ) {
            return;
        }

        // Don't migrate if already done
        if ( get_option( 'lmsc_rsum_migrated_from_llrm' ) ) {
            return;
        }

        $new_options = self::$default_options;

        // Map old options to new
        $mapping = [
            'llrm_login_url'            => 'login_url',
            'llrm_register_url'         => 'register_url',
            'llrm_profile_url'          => 'profile_url',
            'llrm_login_redirection'    => 'login_redirect',
            'llrm_logout_redirection'   => 'logout_redirect',
            'llrm_register_redirection' => 'register_redirect',
            'llrm_hide_on_mobile'       => 'hide_on_mobile',
            'dismiss_admin_notices'     => 'dismiss_admin_notices',
        ];

        foreach ( $mapping as $old_key => $new_key ) {
            if ( isset( $old_options[ $old_key ] ) ) {
                $value = $old_options[ $old_key ];
                
                // Convert hide_on_mobile checkbox value to boolean
                if ( $new_key === 'hide_on_mobile' ) {
                    $value = ! empty( $value );
                }
                
                $new_options[ $new_key ] = $value;
            }
        }

        // The old plugin had no redirect type; a saved URL means "custom".
        foreach ( [ 'login', 'logout' ] as $direction ) {
            if ( ! empty( $new_options[ $direction . '_redirect' ] ) ) {
                $new_options[ $direction . '_redirect_type' ] = 'custom';
            }
        }

        // Save migrated options
        update_option( 'lmsc_rsum_options', $new_options );
        update_option( 'lmsc_rsum_migrated_from_llrm', true );
        update_option( 'lmsc_rsum_migration_date', current_time( 'mysql' ) );
    }

    /**
     * Get default options.
     *
     * @since 3.0.0
     * @return array<string, mixed>
     */
    public static function get_defaults(): array {
        return self::$default_options;
    }

    /**
     * Fill missing settings with defaults.
     *
     * Runtime, Settings, and the redirect tester all read settings through
     * this method, so a screen never shows a value the site does not use.
     *
     * @since 5.6.0
     * @param mixed $saved Stored `lmsc_rsum_options` value.
     * @return array<string, mixed>
     */
    public static function with_defaults( $saved ): array {
        $saved = is_array( $saved ) ? $saved : [];

        // Settings older than the redirect-type choice stored only a URL.
        // Defaults must not replace that URL with the home page.
        foreach ( [ 'login', 'logout' ] as $direction ) {
            if ( ! isset( $saved[ $direction . '_redirect_type' ] ) && ! empty( $saved[ $direction . '_redirect' ] ) ) {
                $saved[ $direction . '_redirect_type' ] = 'custom';
            }
        }

        return wp_parse_args( $saved, self::$default_options );
    }
}
