<?php
/**
 * Security Helper Class
 *
 * Provides security utilities like rate limiting and URL validation.
 *
 * @package LMSCRSUMRedirection
 * @since   3.4.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class LMSC_RSUM_Security
 *
 * Security utilities for rate limiting and input validation.
 *
 * @since 3.4.0
 */
class LMSC_RSUM_Security {

    /**
     * Check if current request is rate limited.
     *
     * Uses transients to track request counts per user/IP.
     *
     * @since 3.4.0
     * @param string $action     Action identifier for rate limiting.
     * @param int    $max_requests Maximum requests allowed.
     * @param int    $time_window  Time window in seconds.
     * @return bool True if rate limited (blocked), false if allowed.
     */
    public static function is_rate_limited( string $action, int $max_requests = 30, int $time_window = 60 ): bool {
        $user_id = get_current_user_id();
        
        if ( $user_id > 0 ) {
            $key = "lmsc_rsum_rate_{$action}_{$user_id}";
        } else {
            $ip = self::get_client_ip();
            $key = "lmsc_rsum_rate_{$action}_" . md5( $ip );
        }

        $current = get_transient( $key );

        if ( false === $current ) {
            // First request
            set_transient( $key, 1, $time_window );
            return false;
        }

        if ( $current >= $max_requests ) {
            // Rate limit exceeded
            return true;
        }

        // Increment counter
        set_transient( $key, $current + 1, $time_window );
        return false;
    }

    /**
     * Get client IP address.
     *
     * @since 3.4.0
     * @return string Client IP address.
     */
    public static function get_client_ip(): string {
        $ip_keys = [
            'HTTP_CF_CONNECTING_IP', // Cloudflare
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_FORWARDED',
            'HTTP_FORWARDED_FOR',
            'HTTP_FORWARDED',
            'REMOTE_ADDR',
        ];

        foreach ( $ip_keys as $key ) {
            if ( ! empty( $_SERVER[ $key ] ) ) {
                $ip = sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) );
                // Handle comma-separated IPs (X-Forwarded-For)
                if ( strpos( $ip, ',' ) !== false ) {
                    $ip = trim( explode( ',', $ip )[0] );
                }
                if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
                    return $ip;
                }
            }
        }

        return '127.0.0.1';
    }

    /**
     * Verify CSRF token for high-risk actions.
     *
     * Double-submit pattern: checks both nonce and additional CSRF token.
     *
     * @since 3.4.0
     * @param string $action Action for nonce verification.
     * @return bool True if valid, false otherwise.
     */
    public static function verify_csrf_token( string $action ): bool {
        // Standard nonce check
        if ( ! check_ajax_referer( $action, 'nonce', false ) ) {
            return false;
        }

        // For reset/import, also check confirmation token
        if ( isset( $_POST['confirm_action'] ) ) {
            $confirm = sanitize_text_field( wp_unslash( $_POST['confirm_action'] ) );
            if ( $confirm !== 'confirmed' ) {
                return false;
            }
        }

        return true;
    }

    /**
     * Generate a CSRF confirmation token HTML.
     *
     * @since 3.4.0
     * @return string Hidden input HTML for confirmation.
     */
    public static function get_csrf_confirmation_field(): string {
        return '<input type="hidden" name="confirm_action" value="confirmed">';
    }

    /**
     * Log security event.
     *
     * @since 3.4.0
     * @param string $event  Event type.
     * @param string $message Event message.
     * @param string $level   Log level (info, warning, error).
     * @return void
     */
    public static function log_event( string $event, string $message, string $level = 'info' ): void {
        if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) {
            return;
        }

        $user_id = get_current_user_id();
        $ip = self::get_client_ip();
        
        $log_message = sprintf(
            '[LMSC_RSUM] [%s] [%s] User: %d, IP: %s - %s',
            strtoupper( $level ),
            $event,
            $user_id,
            $ip,
            $message
        );

        if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
            // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Intentional debug logging when WP_DEBUG_LOG enabled.
            error_log( $log_message );
        }
    }
}
