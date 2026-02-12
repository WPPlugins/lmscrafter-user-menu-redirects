<?php
/**
 * LMSCrafter User Menu & Redirects
 *
 * @package           RSUMRedirections
 * @author            LMS Crafter LTD
 * @copyright         2026 LMS Crafter LTD
 * @license           GPL-2.0-or-later
 *
 * @wordpress-plugin
 * Plugin Name:       LMSCrafter User Menu & Redirects
 * Plugin URI:        https://lmscrafter.com/all-in-one-user-menu/
 * Description:       Add customizable login, logout, register, and profile menu items with smart redirections. Includes user avatar, username display, and role-based menu visibility.
 * Version:           3.5.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            LMS Crafter LTD
 * Author URI:        https://lmscrafter.com/about-us/
 * Support URI:       https://lmscrafter.com/support-center/
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       lmscrafter-user-menu-redirects
 * Domain Path:       /languages
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die;
}

/**
 * Current plugin version.
 */
define( 'LMSC_RSUM_VERSION', '3.5.0' );

/**
 * Plugin directory path.
 */
define( 'LMSC_RSUM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/**
 * Plugin directory URL.
 */
define( 'LMSC_RSUM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Plugin basename.
 */
define( 'LMSC_RSUM_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Minimum PHP version required.
 */
define( 'LMSC_RSUM_MIN_PHP_VERSION', '7.4' );

/**
 * Minimum WordPress version required.
 */
define( 'LMSC_RSUM_MIN_WP_VERSION', '5.8' );

/**
 * Check PHP version compatibility.
 *
 * @since 3.0.0
 * @return bool Whether PHP version is compatible.
 */
function lmsc_rsum_check_php_version(): bool {
    return version_compare( PHP_VERSION, LMSC_RSUM_MIN_PHP_VERSION, '>=' );
}

/**
 * Check WordPress version compatibility.
 *
 * @since 3.0.0
 * @return bool Whether WordPress version is compatible.
 */
function lmsc_rsum_check_wp_version(): bool {
    return version_compare( get_bloginfo( 'version' ), LMSC_RSUM_MIN_WP_VERSION, '>=' );
}

/**
 * Display admin notice for incompatible PHP version.
 *
 * @since 3.0.0
 * @return void
 */
function lmsc_rsum_php_version_notice(): void {
    $message = sprintf(
        /* translators: 1: Plugin name, 2: Required PHP version, 3: Current PHP version */
        esc_html__( '%1$s requires PHP version %2$s or higher. You are running version %3$s. Please upgrade PHP to use this plugin.', 'lmscrafter-user-menu-redirects' ),
        '<strong>LMSCrafter User Menu & Redirects</strong>',
        LMSC_RSUM_MIN_PHP_VERSION,
        PHP_VERSION
    );
    printf( '<div class="notice notice-error"><p>%s</p></div>', wp_kses_post( $message ) );
}

/**
 * Display admin notice for incompatible WordPress version.
 *
 * @since 3.0.0
 * @return void
 */
function lmsc_rsum_wp_version_notice(): void {
    $message = sprintf(
        /* translators: 1: Plugin name, 2: Required WordPress version */
        esc_html__( '%1$s requires WordPress version %2$s or higher. Please upgrade WordPress to use this plugin.', 'lmscrafter-user-menu-redirects' ),
        '<strong>LMSCrafter User Menu & Redirects</strong>',
        LMSC_RSUM_MIN_WP_VERSION
    );
    printf( '<div class="notice notice-error"><p>%s</p></div>', wp_kses_post( $message ) );
}

/**
 * Deactivate plugin if requirements not met.
 *
 * @since 3.0.0
 * @return void
 */
function lmsc_rsum_deactivate_self(): void {
    deactivate_plugins( LMSC_RSUM_PLUGIN_BASENAME );
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    if ( isset( $_GET['activate'] ) ) {
        unset( $_GET['activate'] );
    }
}

/**
 * Initialize the plugin after checking requirements.
 *
 * @since 3.0.0
 * @return void
 */
function lmsc_rsum_init(): void {
    // Check PHP version
    if ( ! lmsc_rsum_check_php_version() ) {
        add_action( 'admin_notices', 'lmsc_rsum_php_version_notice' );
        add_action( 'admin_init', 'lmsc_rsum_deactivate_self' );
        return;
    }

    // Check WordPress version
    if ( ! lmsc_rsum_check_wp_version() ) {
        add_action( 'admin_notices', 'lmsc_rsum_wp_version_notice' );
        add_action( 'admin_init', 'lmsc_rsum_deactivate_self' );
        return;
    }

    // Load dependencies
    require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-loader.php';
    require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-i18n.php';
    require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-core.php';

    // Initialize the plugin
    $plugin = new LMSC_RSUM_Core();
    $plugin->run();
}

/**
 * Plugin activation hook.
 *
 * @since 3.0.0
 * @return void
 */
function lmsc_rsum_activate(): void {
    require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-activator.php';
    LMSC_RSUM_Activator::activate();
}

/**
 * Plugin deactivation hook.
 *
 * @since 3.0.0
 * @return void
 */
function lmsc_rsum_deactivate(): void {
    require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-activator.php';
    LMSC_RSUM_Activator::deactivate();
}

// Register activation and deactivation hooks
register_activation_hook( __FILE__, 'lmsc_rsum_activate' );
register_deactivation_hook( __FILE__, 'lmsc_rsum_deactivate' );

// Initialize plugin on plugins_loaded hook
add_action( 'plugins_loaded', 'lmsc_rsum_init' );
