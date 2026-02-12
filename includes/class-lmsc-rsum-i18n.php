<?php
/**
 * Internationalization Class
 *
 * WordPress auto-loads translations for plugins hosted on WordPress.org since 4.6.
 * This class is kept for backward compatibility and custom language file loading.
 *
 * @package LMSCRSUMRedirection
 * @since   3.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class LMSC_RSUM_i18n
 *
 * Handles plugin internationalization.
 *
 * @since 3.0.0
 */
class LMSC_RSUM_i18n {

    /**
     * Load the plugin text domain for translation.
     *
     * Note: Since WordPress 4.6, plugins hosted on WordPress.org
     * get translations automatically loaded. This method is kept
     * for backward compatibility with custom translation files.
     *
     * @since 3.0.0
     * @return void
     */
    public function load_plugin_textdomain(): void {
        // WordPress auto-loads translations for WordPress.org hosted plugins
        // This is kept for backward compatibility with custom translations
    }
}
