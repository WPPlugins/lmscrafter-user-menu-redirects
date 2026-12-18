<?php
/**
 * Settings Sanitiser
 *
 * Validates and sanitises the plugin options array before it is saved.
 *
 * Extracted from class-lmsc-rsum-settings.php in v4.0.2 (Phase 2 refactor).
 * Behaviour is identical to the original LMSC_RSUM_Settings::sanitize_options().
 *
 * @package LMSCRSUMRedirection
 * @since   4.0.2
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

require_once dirname( __DIR__ ) . '/includes/class-lmsc-rsum-security.php';

/**
 * Class LMSC_RSUM_Settings_Sanitiser
 *
 * Pure data-validation layer for plugin options. No side effects beyond
 * what existed in v4.0.1's sanitize_options() — same fields, same rules.
 *
 * @since 4.0.2
 */
class LMSC_RSUM_Settings_Sanitiser {

    /**
     * Marker added by the v5 Settings form.
     *
     * A marker is needed because unchecked HTML checkboxes are not submitted.
     * Programmatic callers (the wizard and importer) do not send this marker,
     * so omitted keys from those callers continue to mean "leave unchanged".
     *
     * @since 5.5.0
     * @var string
     */
    const V5_FORM_MARKER = '_lmsc_rsum_v5_form';

    /**
     * Sanitise the options array.
     *
     * @since 4.0.2
     * @param array<string, mixed> $input Raw POSTed options.
     * @return array<string, mixed>       Cleaned options.
     */
    public static function sanitize( array $input ): array {
        $reporting_submitted = array_key_exists( 'installation_reporting_enabled', $input );
        $stored = get_option( 'lmsc_rsum_options', [] );
        $stored = is_array( $stored ) ? $stored : [];

        $is_v5_form = ! empty( $input[ self::V5_FORM_MARKER ] );
        unset( $input[ self::V5_FORM_MARKER ] );

        if ( $is_v5_form ) {
            // Unchecked v5 checkboxes are intentionally false.
            foreach ( [
                'hide_on_mobile',
                'avatar_enabled',
                'avatar_shadow',
                'avatar_glow',
                'avatar_show_name',
                'hide_admin_bar_enabled',
                'restrict_admin_enabled',
                'analytics_enabled',
                'redirect_logging_enabled',
                'redirect_log_ip_enabled',
                'installation_reporting_enabled',
            ] as $field ) {
                if ( ! array_key_exists( $field, $input ) ) {
                    $input[ $field ] = false;
                }
            }

            // An unselected multi-select represents an explicitly empty list.
            foreach ( [ 'hide_admin_bar_roles', 'restrict_admin_roles' ] as $field ) {
                if ( ! array_key_exists( $field, $input ) ) {
                    $input[ $field ] = [];
                }
            }
        }

        /*
         * The v5 form deliberately exposes only a subset of the historical
         * options. Seed omitted values from storage so saving Appearance or
         * Access settings cannot erase redirect rules, integrations, custom
         * menu items, privacy preferences, or future extension-owned values.
         * Unknown submitted keys are still ignored because only stored keys
         * are seeded and only known fields below are accepted from input.
         */
        foreach ( $stored as $field => $value ) {
            if ( ! array_key_exists( $field, $input ) ) {
                $input[ $field ] = $value;
            }
        }

        $sanitized = $stored;
        unset( $sanitized[ self::V5_FORM_MARKER ] );

        // Text URLs
        $url_fields = [ 'login_url', 'register_url', 'profile_url', 'login_redirect', 'logout_redirect', 'register_redirect' ];
        foreach ( $url_fields as $field ) {
            if ( ! isset( $input[ $field ] ) ) {
                $sanitized[ $field ] = '';
                continue;
            }
            $sanitized[ $field ] = in_array( $field, [ 'login_redirect', 'logout_redirect', 'register_redirect' ], true )
                ? LMSC_RSUM_Security::sanitize_redirect_template( (string) $input[ $field ] )
                : esc_url_raw( $input[ $field ], [ 'http', 'https' ] );
        }

        // Booleans
        $bool_fields = [ 'hide_on_mobile', 'dismiss_admin_notices' ];
        if ( $is_v5_form || $reporting_submitted ) {
            $sanitized['installation_reporting_enabled'] = ! empty( $input['installation_reporting_enabled'] );
            $sanitized['installation_reporting_consent'] = $sanitized['installation_reporting_enabled'];
        }
        foreach ( $bool_fields as $field ) {
            $sanitized[ $field ] = ! empty( $input[ $field ] );
        }

        // Login redirect type
        $allowed_redirect_types = [ 'default', 'custom', 'home', 'referrer' ];
        $sanitized['login_redirect_type'] = isset( $input['login_redirect_type'] ) && in_array( $input['login_redirect_type'], $allowed_redirect_types, true )
            ? $input['login_redirect_type']
            : 'custom';

        // Logout redirect type
        $allowed_logout_types = [ 'custom', 'home', 'login' ];
        $sanitized['logout_redirect_type'] = isset( $input['logout_redirect_type'] ) && in_array( $input['logout_redirect_type'], $allowed_logout_types, true )
            ? $input['logout_redirect_type']
            : 'custom';

        // First login redirect URL
        $sanitized['first_login_redirect'] = isset( $input['first_login_redirect'] )
            ? LMSC_RSUM_Security::sanitize_redirect_template( (string) $input['first_login_redirect'] )
            : '';

        // Role redirects
        $sanitized['role_redirects'] = [];
        if ( isset( $input['role_redirects'] ) && is_array( $input['role_redirects'] ) ) {
            foreach ( $input['role_redirects'] as $rule ) {
                if ( ! empty( $rule['role'] ) && ! empty( $rule['url'] ) ) {
                    $sanitized['role_redirects'][] = [
                        'role'    => sanitize_text_field( $rule['role'] ),
                        'url'     => LMSC_RSUM_Security::sanitize_redirect_template( (string) $rule['url'] ),
                        'enabled' => ! empty( $rule['enabled'] ),
                    ];
                }
            }
        }

        // Individual User Redirects
        $sanitized['user_redirects'] = [];
        if ( isset( $input['user_redirects'] ) && is_array( $input['user_redirects'] ) ) {
            foreach ( $input['user_redirects'] as $rule ) {
                if ( ! empty( $rule['user_id'] ) && ! empty( $rule['url'] ) ) {
                    $sanitized['user_redirects'][] = [
                        'user_id' => (int) $rule['user_id'],
                        'url'     => LMSC_RSUM_Security::sanitize_redirect_template( (string) $rule['url'] ),
                        'enabled' => ! empty( $rule['enabled'] ),
                    ];
                }
            }
        }

        // WooCommerce Product Redirects
        $sanitized['wc_product_redirects'] = [];
        if ( isset( $input['wc_product_redirects'] ) && is_array( $input['wc_product_redirects'] ) ) {
            foreach ( $input['wc_product_redirects'] as $rule ) {
                if ( ! empty( $rule['product_id'] ) && ! empty( $rule['url'] ) ) {
                    $sanitized['wc_product_redirects'][] = [
                        'product_id' => (int) $rule['product_id'],
                        'url'        => LMSC_RSUM_Security::sanitize_redirect_template( (string) $rule['url'] ),
                        'enabled'    => ! empty( $rule['enabled'] ),
                    ];
                }
            }
        }

        // LMS Redirects (LearnDash, LifterLMS, TutorLMS)
        $lms_types = [ 'learndash', 'lifterlms', 'tutorlms' ];
        foreach ( $lms_types as $lms ) {
            $key = "{$lms}_redirects";
            $sanitized[$key] = [];
            if ( isset( $input[$key] ) && is_array( $input[$key] ) ) {
                foreach ( $input[$key] as $rule ) {
                    if ( ! empty( $rule['course_id'] ) && ! empty( $rule['url'] ) ) {
                        $sanitized[$key][] = [
                            'course_id' => (int) $rule['course_id'],
                            'url'       => LMSC_RSUM_Security::sanitize_redirect_template( (string) $rule['url'] ),
                            'enabled'   => ! empty( $rule['enabled'] ),
                        ];
                    }
                }
            }
        }

        // LearnDash Group Redirects
        $sanitized['learndash_group_redirects'] = [];
        if ( isset( $input['learndash_group_redirects'] ) && is_array( $input['learndash_group_redirects'] ) ) {
            foreach ( $input['learndash_group_redirects'] as $rule ) {
                if ( ! empty( $rule['group_id'] ) && ! empty( $rule['url'] ) ) {
                    $sanitized['learndash_group_redirects'][] = [
                        'group_id' => (int) $rule['group_id'],
                        'url'      => LMSC_RSUM_Security::sanitize_redirect_template( (string) $rule['url'] ),
                        'enabled'  => ! empty( $rule['enabled'] ),
                    ];
                }
            }
        }

        // Membership redirects
        $sanitized['membership_redirects'] = [];
        if ( isset( $input['membership_redirects'] ) && is_array( $input['membership_redirects'] ) ) {
            foreach ( $input['membership_redirects'] as $plugin => $rules ) {
                if ( is_array( $rules ) ) {
                    foreach ( $rules as $level_id => $rule ) {
                        if ( is_array( $rule ) && ! empty( $rule['url'] ) ) {
                            $sanitized['membership_redirects'][$plugin][$level_id] = [
                                'url'     => LMSC_RSUM_Security::sanitize_redirect_template( (string) $rule['url'] ),
                                'enabled' => ! empty( $rule['enabled'] ),
                            ];
                        } elseif ( is_string( $rule ) && ! empty( $rule ) ) {
                            // Legacy string format
                            $sanitized['membership_redirects'][$plugin][$level_id] = [
                                'url'     => LMSC_RSUM_Security::sanitize_redirect_template( (string) $rule ),
                                'enabled' => true,
                            ];
                        }
                    }
                }
            }
        }

        // Role-based logout redirects
        $sanitized['role_logout_redirects'] = [];
        if ( isset( $input['role_logout_redirects'] ) && is_array( $input['role_logout_redirects'] ) ) {
            foreach ( $input['role_logout_redirects'] as $rule ) {
                if ( ! empty( $rule['role'] ) && ! empty( $rule['url'] ) ) {
                    $sanitized['role_logout_redirects'][] = [
                        'role'    => sanitize_text_field( $rule['role'] ),
                        'url'     => LMSC_RSUM_Security::sanitize_redirect_template( (string) $rule['url'] ),
                        'enabled' => ! empty( $rule['enabled'] ),
                    ];
                }
            }
        }

        // Membership-based logout redirects
        $sanitized['membership_logout_redirects'] = [];
        if ( isset( $input['membership_logout_redirects'] ) && is_array( $input['membership_logout_redirects'] ) ) {
            foreach ( $input['membership_logout_redirects'] as $plugin => $rules ) {
                if ( is_array( $rules ) ) {
                    foreach ( $rules as $level_id => $rule ) {
                        if ( is_array( $rule ) && ! empty( $rule['url'] ) ) {
                            $sanitized['membership_logout_redirects'][$plugin][$level_id] = [
                                'url'     => LMSC_RSUM_Security::sanitize_redirect_template( (string) $rule['url'] ),
                                'enabled' => ! empty( $rule['enabled'] ),
                            ];
                        } elseif ( is_string( $rule ) && ! empty( $rule ) ) {
                            $sanitized['membership_logout_redirects'][$plugin][$level_id] = LMSC_RSUM_Security::sanitize_redirect_template( (string) $rule );
                        }
                    }
                }
            }
        }

        // Custom Menu Items
        $sanitized['custom_menu_items'] = [];
        if ( isset( $input['custom_menu_items'] ) && is_array( $input['custom_menu_items'] ) ) {
            foreach ( $input['custom_menu_items'] as $item ) {
                if ( ! empty( $item['label'] ) ) { // require at least a label
                    $sanitized['custom_menu_items'][] = [
                        'type'   => sanitize_text_field( $item['type'] ?? 'custom' ),
                        'label'  => sanitize_text_field( $item['label'] ),
                        'url'    => esc_url_raw( $item['url'] ?? '' ),
                        'icon'   => sanitize_html_class( $item['icon'] ?? '' ), // Icons are often classes
                        'role'   => sanitize_text_field( $item['role'] ?? 'all' ),
                        'newtab' => ! empty( $item['newtab'] ),
                    ];
                }
            }
        }

        // Avatar enabled toggle
        $sanitized['avatar_enabled'] = ! empty( $input['avatar_enabled'] );

        // Dropdown menu enabled
        $sanitized['dropdown_menu_enabled'] = ! empty( $input['dropdown_menu_enabled'] );

        // Font Awesome enabled
        $sanitized['fontawesome_enabled'] = ! empty( $input['fontawesome_enabled'] );



        // Avatar size — wider range than v4 to feel premium
        $allowed_sizes = [ 24, 28, 32, 36, 40, 48, 56, 64, 80, 96 ];
        $sanitized['avatar_size'] = isset( $input['avatar_size'] ) && in_array( (int) $input['avatar_size'], $allowed_sizes, true )
            ? (int) $input['avatar_size']
            : 36;

        // Avatar shape — circle, rounded, square, hexagon
        $allowed_styles = [ 'circle', 'rounded', 'square', 'hexagon' ];
        $sanitized['avatar_style'] = isset( $input['avatar_style'] ) && in_array( $input['avatar_style'], $allowed_styles, true )
            ? $input['avatar_style']
            : 'circle';

        // Avatar border width 0–6
        $allowed_widths = [ 0, 1, 2, 3, 4, 5, 6 ];
        $sanitized['avatar_border_width'] = isset( $input['avatar_border_width'] ) && in_array( (int) $input['avatar_border_width'], $allowed_widths, true )
            ? (int) $input['avatar_border_width']
            : 2;

        // Avatar border color
        $sanitized['avatar_border_color'] = isset( $input['avatar_border_color'] ) ? sanitize_hex_color( $input['avatar_border_color'] ) : '#ffffff';

        // Avatar border type — none / solid / gradient
        $allowed_types = [ 'none', 'solid', 'gradient' ];
        $sanitized['avatar_border_type'] = isset( $input['avatar_border_type'] ) && in_array( $input['avatar_border_type'], $allowed_types, true )
            ? $input['avatar_border_type']
            : 'solid';

        // Gradient colors
        $sanitized['avatar_gradient_start'] = isset( $input['avatar_gradient_start'] ) ? sanitize_hex_color( $input['avatar_gradient_start'] ) : '#667eea';
        $sanitized['avatar_gradient_end']   = isset( $input['avatar_gradient_end'] )   ? sanitize_hex_color( $input['avatar_gradient_end'] )   : '#764ba2';

        // Gradient angle 0..315 in 45° steps
        $allowed_angles = [ '0', '45', '90', '135', '180', '225', '270', '315' ];
        $sanitized['avatar_gradient_angle'] = isset( $input['avatar_gradient_angle'] ) && in_array( (string) $input['avatar_gradient_angle'], $allowed_angles, true )
            ? (string) $input['avatar_gradient_angle']
            : '135';

        // Toggles (legacy two + new ones)
        $sanitized['avatar_shadow']       = ! empty( $input['avatar_shadow'] );
        $sanitized['avatar_glow']         = ! empty( $input['avatar_glow'] );
        $sanitized['avatar_show_name']    = ! empty( $input['avatar_show_name'] );

        // Hover effect — string picker (none/scale/lift/glow/rotate)
        $allowed_hovers = [ 'none', 'scale', 'lift', 'glow', 'rotate' ];
        $hover_raw = isset( $input['avatar_hover_effect'] ) ? (string) $input['avatar_hover_effect'] : '';
        // Back-compat: v4 stored this as a boolean. Map 1/true → 'scale', falsy → 'none'.
        if ( $hover_raw === '1' || $hover_raw === 'on' || $hover_raw === 'true' ) {
            $hover_raw = 'scale';
        }
        $sanitized['avatar_hover_effect'] = in_array( $hover_raw, $allowed_hovers, true ) ? $hover_raw : 'none';

        // Online indicator — none / dot
        $allowed_indicators = [ 'none', 'dot' ];
        $sanitized['avatar_online_indicator'] = isset( $input['avatar_online_indicator'] ) && in_array( $input['avatar_online_indicator'], $allowed_indicators, true )
            ? $input['avatar_online_indicator']
            : 'none';
        $sanitized['avatar_online_color'] = isset( $input['avatar_online_color'] ) ? sanitize_hex_color( $input['avatar_online_color'] ) : '#22c55e';

        // Username format (must be one of allowed values)
        $allowed_formats = [ 'display_name', 'first_name', 'nickname', 'username' ];
        $sanitized['username_format'] = isset( $input['username_format'] ) && in_array( $input['username_format'], $allowed_formats, true )
            ? $input['username_format']
            : 'display_name';

        // Username prefix (sanitize text)
        $sanitized['username_prefix'] = isset( $input['username_prefix'] ) ? sanitize_text_field( $input['username_prefix'] ) : '';

        // Username font weight
        $allowed_weights = [ 'normal', '500', '600', 'bold' ];
        $sanitized['username_font_weight'] = isset( $input['username_font_weight'] ) && in_array( $input['username_font_weight'], $allowed_weights, true )
            ? $input['username_font_weight']
            : '500';

        // Username color
        $sanitized['username_color'] = isset( $input['username_color'] ) && ! empty( $input['username_color'] ) 
            ? sanitize_hex_color( $input['username_color'] ) 
            : '';

        // Hide Admin Bar settings
        $sanitized['hide_admin_bar_enabled'] = ! empty( $input['hide_admin_bar_enabled'] );
        
        // Sanitize hide admin bar roles (must be valid role slugs)
        $sanitized['hide_admin_bar_roles'] = [];
        if ( ! empty( $input['hide_admin_bar_roles'] ) && is_array( $input['hide_admin_bar_roles'] ) ) {
            global $wp_roles;
            $valid_roles = array_keys( $wp_roles->get_names() );
            foreach ( $input['hide_admin_bar_roles'] as $role ) {
                $role = sanitize_key( $role );
                if ( in_array( $role, $valid_roles, true ) ) {
                    $sanitized['hide_admin_bar_roles'][] = $role;
                }
            }
        }

        // Restrict WP Admin Access settings
        $sanitized['restrict_admin_enabled'] = ! empty( $input['restrict_admin_enabled'] );
        $sanitized['restrict_admin_redirect'] = isset( $input['restrict_admin_redirect'] ) ? esc_url_raw( $input['restrict_admin_redirect'] ) : '';

        $sanitized['restrict_admin_roles'] = [];
        if ( ! empty( $input['restrict_admin_roles'] ) && is_array( $input['restrict_admin_roles'] ) ) {
            if ( ! isset( $wp_roles ) ) {
                global $wp_roles;
            }
            $valid_roles = array_keys( $wp_roles->get_names() );
            foreach ( $input['restrict_admin_roles'] as $role ) {
                $role = sanitize_key( $role );
                if ( in_array( $role, $valid_roles, true ) ) {
                    $sanitized['restrict_admin_roles'][] = $role;
                }
            }
        }

        // Privacy controls. Missing keys intentionally retain legacy behaviour;
        // explicit false values provide a setting-compatible opt-out.
        if ( array_key_exists( 'analytics_enabled', $input ) ) {
            $sanitized['analytics_enabled'] = ! empty( $input['analytics_enabled'] );
        }
        if ( array_key_exists( 'redirect_logging_enabled', $input ) ) {
            $sanitized['redirect_logging_enabled'] = ! empty( $input['redirect_logging_enabled'] );
        }
        if ( array_key_exists( 'redirect_log_ip_enabled', $input ) ) {
            $sanitized['redirect_log_ip_enabled'] = ! empty( $input['redirect_log_ip_enabled'] );
        }
        if ( array_key_exists( 'redirect_log_retention_days', $input ) ) {
            $sanitized['redirect_log_retention_days'] = min( 365, max( 1, absint( $input['redirect_log_retention_days'] ) ) );
        }

        // Preserve version
        $sanitized['version'] = LMSC_RSUM_VERSION;

        return $sanitized;
    }
}
