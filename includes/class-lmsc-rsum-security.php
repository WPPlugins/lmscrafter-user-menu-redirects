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

    /** Built-in placeholders that expand to a complete URL rather than a path value. */
    const URL_BASE_PLACEHOLDERS = [ '{{home_url}}', '{{site_url}}', '{{website_url}}' ];

    /** @var array<string,true> Destination hosts an administrator configured, trusted for this request. */
    private static array $trusted_hosts = [];

    /**
     * Allow the host of an administrator-configured destination in this request.
     *
     * WordPress rejects redirects to other domains unless the host is listed in
     * `allowed_redirect_hosts`. Destinations saved in Rules and Settings require
     * manage_options, so their literal host is trusted, but only while the
     * request that uses that destination is running. A host that contains a
     * placeholder is never trusted.
     *
     * @since 5.6.0
     * @param string $template Saved destination, before placeholders are expanded.
     */
    public static function trust_configured_host( string $template ): void {
        $host = wp_parse_url( $template, PHP_URL_HOST );
        if ( ! is_string( $host ) || '' === $host || false !== strpos( $host, '{' ) ) {
            return;
        }
        if ( empty( self::$trusted_hosts ) ) {
            add_filter( 'allowed_redirect_hosts', [ __CLASS__, 'filter_allowed_redirect_hosts' ] );
        }
        self::$trusted_hosts[ $host ] = true;
    }

    /**
     * @since 5.6.0
     * @param mixed $hosts Hosts WordPress already allows.
     * @return array<int,string>
     */
    public static function filter_allowed_redirect_hosts( $hosts ): array {
        return array_values( array_unique( array_merge( (array) $hosts, array_keys( self::$trusted_hosts ) ) ) );
    }

    /**
     * Prepare a destination for wp_validate_redirect() and wp_safe_redirect().
     *
     * wp_sanitize_redirect() percent-encodes non-ASCII characters, so a page
     * such as /لوحة/ stays valid instead of failing a strict comparison later.
     *
     * @since 5.6.0
     */
    public static function prepare_redirect_url( string $url ): string {
        $url = esc_url_raw( $url, [ 'http', 'https' ] );
        return '' === $url ? '' : wp_sanitize_redirect( $url );
    }

    /**
     * Sanitize an HTTP(S) redirect template without destroying {{placeholders}}.
     *
     * @since 5.5.0
     */
    public static function sanitize_redirect_template( string $url ): string {
        $url = trim( $url );
        if ( '' === $url ) {
            return '';
        }

        preg_match_all( '/\{\{[a-z][a-z0-9_]*\}\}/i', $url, $matches );
        $protect = [];
        $restore = [];
        foreach ( array_values( array_unique( $matches[0] ?? [] ) ) as $index => $placeholder ) {
            $is_base  = in_array( strtolower( $placeholder ), self::URL_BASE_PLACEHOLDERS, true )
                && 0 === strpos( $url, $placeholder );
            $sentinel = $is_base
                ? 'https://lmsc-rsum-placeholder-' . $index . '.invalid'
                : 'lmsc-rsum-placeholder-' . $index;
            $protect[ $placeholder ] = $sentinel;
            $restore[ $sentinel ]    = $placeholder;
        }

        $sanitized = esc_url_raw( strtr( $url, $protect ), [ 'http', 'https' ] );
        return '' === $sanitized ? '' : strtr( $sanitized, $restore );
    }

    /**
     * Whether an address, with or without {{placeholders}}, leads to a web page.
     *
     * @since 6.0.0
     */
    public static function is_redirect_template( string $url ): bool {
        $test_url = strtr( $url, [
            '{{home_url}}'     => 'https://example.com',
            '{{site_url}}'     => 'https://example.com',
            '{{website_url}}'  => 'https://example.com',
            '{{username}}'     => 'sample-user',
            '{{user_slug}}'    => 'sample-user',
            '{{user_id}}'      => '123',
            '{{display_name}}' => 'Sample%20User',
        ] );
        $parsed   = wp_parse_url( $test_url );
        return is_array( $parsed )
            && ! empty( $parsed['host'] )
            && in_array( strtolower( (string) ( $parsed['scheme'] ?? '' ) ), [ 'http', 'https' ], true )
            && '' !== self::sanitize_redirect_template( $url );
    }

    /**
     * Expand redirect placeholders, keeping URL-base values intact and
     * encoding user-controlled values for safe use in a path or query.
     *
     * @param array<string,mixed> $replacements Placeholder => value pairs.
     * @since 5.5.0
     */
    public static function expand_redirect_template( string $url, array $replacements ): string {
        foreach ( $replacements as $placeholder => $value ) {
            $placeholder = (string) $placeholder;
            $value       = (string) $value;
            $is_base     = in_array( strtolower( $placeholder ), self::URL_BASE_PLACEHOLDERS, true )
                && 0 === strpos( $url, $placeholder );
            $url = str_replace( $placeholder, $is_base ? $value : rawurlencode( $value ), $url );
        }
        return $url;
    }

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

        // A fixed window: the counter restarts $time_window seconds after its
        // first request instead of being extended by every later request.
        $now    = time();
        $window = get_transient( $key );
        if ( ! is_array( $window ) || $now - (int) ( $window['start'] ?? 0 ) >= $time_window ) {
            $window = [ 'start' => $now, 'count' => 0 ];
        }

        if ( $window['count'] >= $max_requests ) {
            return true;
        }

        $window['count']++;
        set_transient( $key, $window, max( 1, $time_window - ( $now - $window['start'] ) ) );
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

    /**
     * Turn a path such as /dashboard/ into a complete URL on this site.
     *
     * @since 5.6.0
     */
    public static function complete_site_path( string $url ): string {
        return '' !== $url && '/' === $url[0] && '/' !== ( $url[1] ?? '' ) ? home_url( $url ) : $url;
    }
}
