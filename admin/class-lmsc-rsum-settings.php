<?php
/**
 * Settings Class
 *
 * Handles the plugin settings page with modern vertical tabbed interface.
 *
 * @package LMSCRSUMRedirection
 * @since   3.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class LMSC_RSUM_Settings
 *
 * Registers and renders the settings page.
 *
 * @since 3.0.0
 */
class LMSC_RSUM_Settings {

    /**
     * Plugin options.
     *
     * @since  3.0.0
     * @access private
     * @var    array<string, mixed>
     */
    private array $options;

    /**
     * Settings tabs.
     *
     * @since  3.0.0
     * @access private
     * @var    array<string, string>
     */
    private array $tabs;

    /**
     * Constructor.
     *
     * @since 3.0.0
     * @param array<string, mixed> $options Plugin options.
     */
    public function __construct( array $options ) {
        $this->options = $options;
        $this->tabs = [
            'getting-started' => [
                'icon'  => 'dashicons-welcome-learn-more',
                'label' => __( 'Getting Started', 'lmscrafter-user-menu-redirects' ),
                'desc'  => __( 'Quick setup guide and tips.', 'lmscrafter-user-menu-redirects' ),
            ],
            'general'    => [
                'icon'  => 'dashicons-admin-settings',
                'label' => __( 'General', 'lmscrafter-user-menu-redirects' ),
                'desc'  => __( 'Menu links, login URL, and registering.', 'lmscrafter-user-menu-redirects' ),
            ],
            'appearance' => [
                'icon'  => 'dashicons-admin-customizer',
                'label' => __( 'Appearance', 'lmscrafter-user-menu-redirects' ),
                'desc'  => __( 'Customize avatar and username styling.', 'lmscrafter-user-menu-redirects' ),
            ],
            'redirect-engine' => [
                'icon'  => 'dashicons-randomize',
                'label' => __( 'Redirect Engine', 'lmscrafter-user-menu-redirects' ),
                'desc'  => __( 'Smart priority-based redirect rules.', 'lmscrafter-user-menu-redirects' ),
            ],
            'analytics' => [
                'icon'  => 'dashicons-chart-bar',
                'label' => __( 'Analytics', 'lmscrafter-user-menu-redirects' ),
                'desc'  => __( 'User login statistics and reports.', 'lmscrafter-user-menu-redirects' ),
            ],
            'redirect-log' => [
                'icon'  => 'dashicons-list-view',
                'label' => __( 'Redirect Log', 'lmscrafter-user-menu-redirects' ),
                'desc'  => __( 'Live activity log of all redirect events.', 'lmscrafter-user-menu-redirects' ),
            ],
            'help' => [
                'icon'  => 'dashicons-editor-help',
                'label' => __( 'Help & Docs', 'lmscrafter-user-menu-redirects' ),
                'desc'  => __( 'Simple guides for every feature.', 'lmscrafter-user-menu-redirects' ),
            ],
            'tools' => [
                'icon'  => 'dashicons-admin-tools',
                'label' => __( 'Tools', 'lmscrafter-user-menu-redirects' ),
                'desc'  => __( 'Import, export, and reset settings.', 'lmscrafter-user-menu-redirects' ),
            ],
        ];
    }

    /**
     * Add admin menu.
     *
     * @since 3.0.0
     * @return void
     */
    public function add_admin_menu(): void {
        add_options_page(
            __( 'Login Logout Menu & Redirect', 'lmscrafter-user-menu-redirects' ),
            __( 'User Menu & Redirect', 'lmscrafter-user-menu-redirects' ),
            'manage_options',
            'rsum-settings',
            [ $this, 'render_settings_page' ]
        );
    }

    /**
     * Register settings.
     *
     * @since 3.0.0
     * @return void
     */
    public function register_settings(): void {
        register_setting(
            'lmsc_rsum_options_group',
            'lmsc_rsum_options',
            [
                'type'              => 'array',
                'sanitize_callback' => [ $this, 'sanitize_options' ],
            ]
        );
    }

    /**
     * Sanitize options before saving.
     *
     * @since 3.0.0
     * @param array<string, mixed> $input Raw input data.
     * @return array<string, mixed>
     */
    public function sanitize_options( array $input ): array {
        $sanitized = [];

        // Text URLs
        $url_fields = [ 'login_url', 'register_url', 'profile_url', 'login_redirect', 'logout_redirect', 'register_redirect' ];
        foreach ( $url_fields as $field ) {
            $sanitized[ $field ] = isset( $input[ $field ] ) ? esc_url_raw( $input[ $field ] ) : '';
        }

        // Booleans
        $bool_fields = [ 'hide_on_mobile', 'dismiss_admin_notices', 'enable_diagnostics' ];
        foreach ( $bool_fields as $field ) {
            $sanitized[ $field ] = ! empty( $input[ $field ] );
        }

        // Login redirect type
        $allowed_redirect_types = [ 'custom', 'home', 'referrer' ];
        $sanitized['login_redirect_type'] = isset( $input['login_redirect_type'] ) && in_array( $input['login_redirect_type'], $allowed_redirect_types, true )
            ? $input['login_redirect_type']
            : 'custom';

        // Logout redirect type
        $allowed_logout_types = [ 'custom', 'home', 'login' ];
        $sanitized['logout_redirect_type'] = isset( $input['logout_redirect_type'] ) && in_array( $input['logout_redirect_type'], $allowed_logout_types, true )
            ? $input['logout_redirect_type']
            : 'custom';

        // First login redirect URL
        $sanitized['first_login_redirect'] = isset( $input['first_login_redirect'] ) ? esc_url_raw( $input['first_login_redirect'] ) : '';

        // Role redirects
        $sanitized['role_redirects'] = [];
        if ( isset( $input['role_redirects'] ) && is_array( $input['role_redirects'] ) ) {
            foreach ( $input['role_redirects'] as $rule ) {
                if ( ! empty( $rule['role'] ) && ! empty( $rule['url'] ) ) {
                    $sanitized['role_redirects'][] = [
                        'role'    => sanitize_text_field( $rule['role'] ),
                        'url'     => esc_url_raw( $rule['url'] ),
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
                        'url'     => esc_url_raw( $rule['url'] ),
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
                        'url'        => esc_url_raw( $rule['url'] ),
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
                            'url'       => esc_url_raw( $rule['url'] ),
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
                        'url'      => esc_url_raw( $rule['url'] ),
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
                                'url'     => esc_url_raw( $rule['url'] ),
                                'enabled' => ! empty( $rule['enabled'] ),
                            ];
                        } elseif ( is_string( $rule ) && ! empty( $rule ) ) {
                            // Legacy string format
                            $sanitized['membership_redirects'][$plugin][$level_id] = [
                                'url'     => esc_url_raw( $rule ),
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
                        'url'     => esc_url_raw( $rule['url'] ),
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
                                'url'     => esc_url_raw( $rule['url'] ),
                                'enabled' => ! empty( $rule['enabled'] ),
                            ];
                        } elseif ( is_string( $rule ) && ! empty( $rule ) ) {
                            $sanitized['membership_logout_redirects'][$plugin][$level_id] = esc_url_raw( $rule );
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



        // Avatar size (must be one of allowed values)
        $allowed_sizes = [ 24, 32, 48, 64 ];
        $sanitized['avatar_size'] = isset( $input['avatar_size'] ) && in_array( (int) $input['avatar_size'], $allowed_sizes, true )
            ? (int) $input['avatar_size']
            : 32;

        // Avatar style (shape)
        $allowed_styles = [ 'circle', 'rounded', 'square' ];
        $sanitized['avatar_style'] = isset( $input['avatar_style'] ) && in_array( $input['avatar_style'], $allowed_styles, true )
            ? $input['avatar_style']
            : 'circle';

        // Avatar border width
        $allowed_widths = [ 0, 1, 2, 3, 4 ];
        $sanitized['avatar_border_width'] = isset( $input['avatar_border_width'] ) && in_array( (int) $input['avatar_border_width'], $allowed_widths, true )
            ? (int) $input['avatar_border_width']
            : 2;

        // Avatar border color
        $sanitized['avatar_border_color'] = isset( $input['avatar_border_color'] ) ? sanitize_hex_color( $input['avatar_border_color'] ) : '#ffffff';

        // Avatar border type (solid or gradient)
        $allowed_types = [ 'solid', 'gradient' ];
        $sanitized['avatar_border_type'] = isset( $input['avatar_border_type'] ) && in_array( $input['avatar_border_type'], $allowed_types, true )
            ? $input['avatar_border_type']
            : 'solid';

        // Gradient colors
        $sanitized['avatar_gradient_start'] = isset( $input['avatar_gradient_start'] ) ? sanitize_hex_color( $input['avatar_gradient_start'] ) : '#667eea';
        $sanitized['avatar_gradient_end'] = isset( $input['avatar_gradient_end'] ) ? sanitize_hex_color( $input['avatar_gradient_end'] ) : '#764ba2';

        // Gradient angle
        $allowed_angles = [ '0', '45', '90', '135', '180' ];
        $sanitized['avatar_gradient_angle'] = isset( $input['avatar_gradient_angle'] ) && in_array( $input['avatar_gradient_angle'], $allowed_angles, true )
            ? $input['avatar_gradient_angle']
            : '135';

        // Avatar shadow and hover
        $sanitized['avatar_shadow'] = ! empty( $input['avatar_shadow'] );
        $sanitized['avatar_hover_effect'] = ! empty( $input['avatar_hover_effect'] );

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

        // Preserve version
        $sanitized['version'] = LMSC_RSUM_VERSION;

        return $sanitized;
    }

    /**
     * Render the settings page.
     *
     * @since 3.0.0
     * @return void
     */
    public function render_settings_page(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        // Handle clear analytics data action.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( isset( $_GET['action'] ) && 'clear_analytics' === $_GET['action'] ) {
            check_admin_referer( 'lmsc_rsum_clear_analytics' );

            global $wpdb;

            $meta_keys = [
                'lmsc_rsum_login_count',
                'lmsc_rsum_last_login',
                'lmsc_rsum_first_login',
                'lmsc_rsum_migrated',
            ];

            foreach ( $meta_keys as $key ) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->usermeta} WHERE meta_key = %s", $key ) );
            }

            wp_cache_flush();

            wp_safe_redirect( add_query_arg(
                [
                    'page' => 'rsum-settings',
                    'tab'  => 'analytics',
                    'cleared' => '1',
                ],
                admin_url( 'options-general.php' )
            ) );
            exit;
        }

        // Get current tab
        $current_tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'general'; // phpcs:ignore

        if ( ! array_key_exists( $current_tab, $this->tabs ) ) {
            $current_tab = 'general';
        }

        // Refresh options
        $this->options = get_option( 'lmsc_rsum_options', [] );
        ?>
        <div class="wrap rsum-settings-wrapper">
            <h1 class="wp-heading-inline screen-reader-text"><?php esc_html_e( 'Login Logout Menu & Redirect', 'lmscrafter-user-menu-redirects' ); ?></h1>
            
            <div class="rsum-layout">
                <!-- Sidebar Navigation -->
                <aside class="rsum-sidebar">
                    <div class="rsum-branding">
                        <img src="<?php echo esc_url( LMSC_RSUM_PLUGIN_URL . 'admin/images/icon.png' ); ?>" alt="RSUM Logo" class="rsum-logo-img">
                        <div class="rsum-plugin-info">
                            <h2><?php esc_html_e( 'Login Logout Menu & Redirect', 'lmscrafter-user-menu-redirects' ); ?></h2>
                            <span class="version">v<?php echo esc_html( LMSC_RSUM_VERSION ); ?></span>
                        </div>
                    </div>

                    <nav class="rsum-nav-menu">
                        <?php foreach ( $this->tabs as $tab_id => $tab ) : ?>
                            <a href="<?php echo esc_url( admin_url( 'options-general.php?page=rsum-settings&tab=' . $tab_id ) ); ?>" 
                               class="rsum-nav-item <?php echo $current_tab === $tab_id ? 'active' : ''; ?> <?php echo $tab_id === 'redirect-engine' ? 'rsum-nav-featured' : ''; ?>">
                                <span class="dashicons <?php echo esc_attr( $tab['icon'] ); ?>"></span>
                                <div class="nav-content">
                                    <span class="nav-title"><?php echo esc_html( $tab['label'] ); ?></span>
                                    <span class="nav-desc"><?php echo esc_html( $tab['desc'] ); ?></span>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </nav>

                    <div class="rsum-support-links">
                        <h3><?php esc_html_e( 'Support', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <a href="https://lmscrafter.com/support-center/" target="_blank" class="rsum-link-item">
                            <span class="dashicons dashicons-sos"></span>
                            <?php esc_html_e( 'Submit Support Ticket', 'lmscrafter-user-menu-redirects' ); ?>
                        </a>
                        <a href="https://lmscrafter.com/all-in-one-user-menu/" target="_blank" class="rsum-link-item">
                            <span class="dashicons dashicons-book"></span>
                            <?php esc_html_e( 'Documentation', 'lmscrafter-user-menu-redirects' ); ?>
                        </a>
                    </div>
                </aside>

                <!-- Main Content Area -->
                <main class="rsum-content">
                    <?php
                    // Readonly tabs don't need a form wrapper
                    $readonly_tabs = [ 'getting-started', 'analytics', 'redirect-log', 'help' ];
                    $is_readonly   = in_array( $current_tab, $readonly_tabs, true );

                    if ( ! $is_readonly ) : ?>
                    <form method="post" action="options.php" class="rsum-form">
                        <?php settings_fields( 'lmsc_rsum_options_group' ); ?>
                    <?php endif; ?>

                        <header class="rsum-content-header">
                            <h2><?php echo esc_html( $this->tabs[ $current_tab ]['label'] ); ?></h2>
                            <?php if ( ! $is_readonly ) : ?>
                                <?php submit_button( __( 'Save Changes', 'lmscrafter-user-menu-redirects' ), 'primary', 'submit', false ); ?>
                            <?php endif; ?>
                        </header>

                        <div class="rsum-tab-container">
                            <?php
                            switch ( $current_tab ) {
                                case 'getting-started':
                                    $this->render_getting_started_tab();
                                    break;
                                case 'appearance':
                                    $this->render_appearance_tab();
                                    break;
                                case 'redirect-engine':
                                    $this->render_redirect_engine_tab();
                                    break;
                                case 'analytics':
                                    $this->render_analytics_tab();
                                    break;
                                case 'redirect-log':
                                    $this->render_redirect_log_tab();
                                    break;
                                case 'help':
                                    $this->render_help_tab();
                                    break;
                                case 'tools':
                                    $this->render_tools_tab();
                                    break;
                                default:
                                    $this->render_general_tab();
                            }
                            ?>
                        </div>
                        
                        <?php if ( ! $is_readonly ) : ?>
                        <!-- Floating Save Button for Mobile -->
                        <div class="rsum-mobile-actions">
                            <?php submit_button( __( 'Save Changes', 'lmscrafter-user-menu-redirects' ), 'primary large', 'submit', false ); ?>
                        </div>
                    </form>
                    <?php endif; ?>
                </main>
            </div>
        </div>
        <?php
    }

    /**
     * Render getting started tab (Onboarding).
     *
     * @since  3.3.0
     * @access private
     * @return void
     */
    private function render_getting_started_tab(): void {
        $admin_email = get_option( 'admin_email', '' );
        $is_subscribed = get_option( 'lmsc_rsum_email_subscribed', false );
        ?>
        <div class="rsum-section-grid">
            <!-- Welcome Card -->
            <div class="rsum-card" style="grid-column: 1 / -1; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #fff;">
                <div class="rsum-card-body" style="padding: 30px;">
                    <h2 style="color: #fff; margin: 0 0 10px 0; font-size: 24px;">
                        <?php esc_html_e( 'Login Logout Menu & Redirect', 'lmscrafter-user-menu-redirects' ); ?>
                    </h2>
                    <p style="margin: 0; font-size: 16px; opacity: 0.9;">
                        <?php esc_html_e( 'Dynamic menus, smart redirects, role-based visibility, and login analytics. All in one lightweight plugin.', 'lmscrafter-user-menu-redirects' ); ?>
                    </p>
                </div>
            </div>

            <!-- Settings Health Score -->
            <?php $this->render_health_score_card(); ?>

            <!-- Quick Setup Steps -->
            <div class="rsum-card">
                <div class="rsum-card-header">
                    <div class="icon-wrapper bg-blue">
                        <span class="dashicons dashicons-flag"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e( 'Quick Setup (3 Steps)', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'Get your user menu working in under 2 minutes.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body">
                    <div class="rsum-steps" style="display: flex; flex-direction: column; gap: 16px;">
                        <div class="rsum-step" style="display: flex; gap: 12px; align-items: flex-start;">
                            <span style="background: #2271b1; color: #fff; width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; flex-shrink: 0;">1</span>
                            <div>
                                <strong><?php esc_html_e( 'Go to Appearance → Menus', 'lmscrafter-user-menu-redirects' ); ?></strong>
                                <p style="margin: 4px 0 0; color: #666;">
                                    <?php esc_html_e( 'Find the "User Menu Links" metabox on the left side.', 'lmscrafter-user-menu-redirects' ); ?>
                                </p>
                            </div>
                        </div>
                        <div class="rsum-step" style="display: flex; gap: 12px; align-items: flex-start;">
                            <span style="background: #2271b1; color: #fff; width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; flex-shrink: 0;">2</span>
                            <div>
                                <strong><?php esc_html_e( 'Select your menu items', 'lmscrafter-user-menu-redirects' ); ?></strong>
                                <p style="margin: 4px 0 0; color: #666;">
                                    <?php esc_html_e( 'Check Login, Logout, Register, Profile, Avatar, or Username.', 'lmscrafter-user-menu-redirects' ); ?>
                                </p>
                            </div>
                        </div>
                        <div class="rsum-step" style="display: flex; gap: 12px; align-items: flex-start;">
                            <span style="background: #2271b1; color: #fff; width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; flex-shrink: 0;">3</span>
                            <div>
                                <strong><?php esc_html_e( 'Click "Add to Menu" and Save', 'lmscrafter-user-menu-redirects' ); ?></strong>
                                <p style="margin: 4px 0 0; color: #666;">
                                    <?php esc_html_e( 'That\'s it! Your menu items will auto-show/hide based on login status.', 'lmscrafter-user-menu-redirects' ); ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    <div style="margin-top: 20px;">
                        <a href="<?php echo esc_url( admin_url( 'nav-menus.php' ) ); ?>" class="button button-primary" style="display: inline-flex; align-items: center; gap: 6px;">
                            <span class="dashicons dashicons-menu" style="margin: 0;"></span>
                            <?php esc_html_e( 'Open Menu Editor', 'lmscrafter-user-menu-redirects' ); ?>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Smart Redirect Engine Feature Card -->
            <div class="rsum-card" style="grid-column: 1 / -1; border-left: 4px solid #6366f1;">
                <div class="rsum-card-header">
                    <div class="icon-wrapper" style="background: linear-gradient(135deg, #6366f1, #8b5cf6);">
                        <span class="dashicons dashicons-randomize"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e( 'Smart Redirect Engine', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'LMSCrafter\'s intelligent priority-based redirection system.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body">
                    <p style="margin: 0 0 16px; color: #475569; font-size: 14px;">
                        <?php esc_html_e( 'Unlike basic redirect plugins, our Smart Redirect Engine evaluates rules in a strict priority order. The most specific rule always wins:', 'lmscrafter-user-menu-redirects' ); ?>
                    </p>
                    <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px;">
                        <?php
                        $priorities = [
                            '1' => __( 'Individual User', 'lmscrafter-user-menu-redirects' ),
                            '2' => __( 'First Login', 'lmscrafter-user-menu-redirects' ),
                            '3' => __( 'WooCommerce', 'lmscrafter-user-menu-redirects' ),
                            '4' => __( 'LMS Course', 'lmscrafter-user-menu-redirects' ),
                            '5' => __( 'Membership', 'lmscrafter-user-menu-redirects' ),
                            '6' => __( 'Role', 'lmscrafter-user-menu-redirects' ),
                            '7' => __( 'Global', 'lmscrafter-user-menu-redirects' ),
                        ];
                        foreach ( $priorities as $num => $label ) : ?>
                            <div style="display: flex; align-items: center; gap: 6px; padding: 6px 12px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 20px; font-size: 12px;">
                                <span style="background: #6366f1; color: #fff; width: 20px; height: 20px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 10px; flex-shrink: 0;"><?php echo esc_html( $num ); ?></span>
                                <span style="color: #334155; font-weight: 500;"><?php echo esc_html( $label ); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <a href="<?php echo esc_url( admin_url( 'options-general.php?page=rsum-settings&tab=redirect-engine' ) ); ?>" class="button button-primary" style="display: inline-flex; align-items: center; gap: 6px;">
                        <span class="dashicons dashicons-randomize" style="margin: 0; font-size: 16px; width: 16px; height: 16px;"></span>
                        <?php esc_html_e( 'Configure Redirect Engine', 'lmscrafter-user-menu-redirects' ); ?>
                    </a>
                </div>
            </div>

            <!-- Supported Integrations -->
            <div class="rsum-card" style="grid-column: 1 / -1;">
                <div class="rsum-card-header">
                    <div class="icon-wrapper bg-green">
                        <span class="dashicons dashicons-admin-plugins"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e( 'Supported Integrations', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'Works seamlessly with these popular plugins for membership & LMS redirects.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body">
                    <?php
                    $integrations = [
                        [
                            'name'   => 'LearnDash',
                            'desc'   => __( 'Course & group enrollment redirects', 'lmscrafter-user-menu-redirects' ),
                            'icon'   => 'dashicons-welcome-learn-more',
                            'color'  => '#4361ee',
                            'active' => defined( 'LEARNDASH_VERSION' ),
                        ],
                        [
                            'name'   => 'TutorLMS',
                            'desc'   => __( 'Course enrollment redirects', 'lmscrafter-user-menu-redirects' ),
                            'icon'   => 'dashicons-book',
                            'color'  => '#5348e8',
                            'active' => defined( 'TUTOR_VERSION' ),
                        ],
                        [
                            'name'   => 'LifterLMS',
                            'desc'   => __( 'Course enrollment redirects', 'lmscrafter-user-menu-redirects' ),
                            'icon'   => 'dashicons-book-alt',
                            'color'  => '#2295ff',
                            'active' => class_exists( 'LifterLMS' ),
                        ],
                        [
                            'name'   => 'MemberPress',
                            'desc'   => __( 'Membership-level redirects', 'lmscrafter-user-menu-redirects' ),
                            'icon'   => 'dashicons-id-alt',
                            'color'  => '#2563eb',
                            'active' => defined( 'MEPR_VERSION' ),
                        ],
                        [
                            'name'   => 'WooCommerce Memberships',
                            'desc'   => __( 'Plan-based redirects', 'lmscrafter-user-menu-redirects' ),
                            'icon'   => 'dashicons-cart',
                            'color'  => '#9333ea',
                            'active' => class_exists( 'WC_Memberships' ),
                        ],
                        [
                            'name'   => 'Paid Memberships Pro',
                            'desc'   => __( 'Level-based redirects', 'lmscrafter-user-menu-redirects' ),
                            'icon'   => 'dashicons-shield',
                            'color'  => '#ea580c',
                            'active' => defined( 'PMPRO_VERSION' ),
                        ],
                        [
                            'name'   => 'WooCommerce',
                            'desc'   => __( 'Product purchase redirects', 'lmscrafter-user-menu-redirects' ),
                            'icon'   => 'dashicons-store',
                            'color'  => '#7f54b3',
                            'active' => class_exists( 'WooCommerce' ),
                        ],
                        [
                            'name'   => 'BuddyPress / BuddyBoss',
                            'desc'   => __( 'Profile & activity redirects', 'lmscrafter-user-menu-redirects' ),
                            'icon'   => 'dashicons-buddicons-buddypress-logo',
                            'color'  => '#d84800',
                            'active' => class_exists( 'BuddyPress' ),
                        ],
                    ];
                    ?>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 12px;">
                        <?php foreach ( $integrations as $plugin ) : ?>
                            <div style="display: flex; align-items: center; gap: 12px; padding: 14px 16px; border: 1px solid <?php echo $plugin['active'] ? '#c7d2fe' : '#e5e7eb'; ?>; border-radius: 10px; background: <?php echo $plugin['active'] ? '#eef2ff' : '#fafafa'; ?>; transition: all 0.2s;">
                                <div style="width: 36px; height: 36px; border-radius: 8px; background: #f1f5f9; color: #64748b; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                    <span class="dashicons <?php echo esc_attr( $plugin['icon'] ); ?>" style="font-size: 18px; width: 18px; height: 18px;"></span>
                                </div>
                                <div style="flex: 1; min-width: 0;">
                                    <div style="display: flex; align-items: center; gap: 6px;">
                                        <strong style="font-size: 13px; color: #1e293b;"><?php echo esc_html( $plugin['name'] ); ?></strong>
                                        <?php if ( $plugin['active'] ) : ?>
                                            <span style="font-size: 10px; background: #10b981; color: #fff; padding: 1px 6px; border-radius: 10px; font-weight: 600; line-height: 1.5;"><?php esc_html_e( 'Active', 'lmscrafter-user-menu-redirects' ); ?></span>
                                        <?php else : ?>
                                            <span style="font-size: 10px; background: #e5e7eb; color: #6b7280; padding: 1px 6px; border-radius: 10px; font-weight: 500; line-height: 1.5;"><?php esc_html_e( 'Not Detected', 'lmscrafter-user-menu-redirects' ); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <span style="font-size: 12px; color: #64748b;"><?php echo esc_html( $plugin['desc'] ); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p class="description" style="margin-top: 14px;">
                        <span class="dashicons dashicons-info" style="font-size: 14px; width: 14px; height: 14px; color: #2271b1;"></span>
                        <?php esc_html_e( 'Active plugins are automatically detected. Install & activate a plugin to enable its integration. No extra configuration needed.', 'lmscrafter-user-menu-redirects' ); ?>
                    </p>
                </div>
            </div>


            <!-- Quick Links -->
            <div class="rsum-card" style="grid-column: 1 / -1;">
                <div class="rsum-card-header">
                    <div class="icon-wrapper bg-purple">
                        <span class="dashicons dashicons-admin-links"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e( 'Quick Links', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'Jump to common tasks and resources.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body">
                    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px;">
                        <a href="<?php echo esc_url( admin_url( 'nav-menus.php' ) ); ?>" class="rsum-quick-link">
                            <span class="dashicons dashicons-menu" style="color: #2271b1;"></span>
                            <span><?php esc_html_e( 'Edit Menus', 'lmscrafter-user-menu-redirects' ); ?></span>
                        </a>
                        <a href="<?php echo esc_url( admin_url( 'options-general.php?page=rsum-settings&tab=general' ) ); ?>" class="rsum-quick-link">
                            <span class="dashicons dashicons-admin-settings" style="color: #2271b1;"></span>
                            <span><?php esc_html_e( 'Redirect Settings', 'lmscrafter-user-menu-redirects' ); ?></span>
                        </a>
                        <a href="<?php echo esc_url( admin_url( 'options-general.php?page=rsum-settings&tab=appearance' ) ); ?>" class="rsum-quick-link">
                            <span class="dashicons dashicons-art" style="color: #2271b1;"></span>
                            <span><?php esc_html_e( 'Avatar Styling', 'lmscrafter-user-menu-redirects' ); ?></span>
                        </a>
                        <a href="<?php echo esc_url( admin_url( 'options-general.php?page=rsum-settings&tab=help' ) ); ?>" class="rsum-quick-link">
                            <span class="dashicons dashicons-editor-help" style="color: #2271b1;"></span>
                            <span><?php esc_html_e( 'Help & Docs', 'lmscrafter-user-menu-redirects' ); ?></span>
                        </a>
                        <a href="https://lmscrafter.com/all-in-one-user-menu/" target="_blank" class="rsum-quick-link">
                            <span class="dashicons dashicons-book" style="color: #2271b1;"></span>
                            <span><?php esc_html_e( 'Online Docs', 'lmscrafter-user-menu-redirects' ); ?></span>
                        </a>
                        <a href="https://lmscrafter.com/support-center/" target="_blank" class="rsum-quick-link">
                            <span class="dashicons dashicons-sos" style="color: #2271b1;"></span>
                            <span><?php esc_html_e( 'Get Support', 'lmscrafter-user-menu-redirects' ); ?></span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render general tab (Links & Redirects).
     *
     * @since  3.0.0
     * @access private
     * @return void
     */
    private function render_general_tab(): void {
        ?>
        <div class="rsum-section-grid">
            <!-- Login Settings -->
            <div class="rsum-card">
                <div class="rsum-card-header">
                    <div class="icon-wrapper bg-blue">
                        <span class="dashicons dashicons-admin-users"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e( 'Login Configuration', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'Define custom login URL and where users go after logging in.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body">
                    <div class="rsum-field">
                        <label for="rsum_login_url"><?php esc_html_e( 'Custom Login Page URL', 'lmscrafter-user-menu-redirects' ); ?></label>
                        <input type="url" 
                               id="rsum_login_url" 
                               name="lmsc_rsum_options[login_url]" 
                               value="<?php echo esc_attr( $this->options['login_url'] ?? '' ); ?>" 
                               class="large-text"
                               placeholder="<?php echo esc_attr( wp_login_url() ); ?>" />
                        <span class="help-text"><?php esc_html_e( 'Leave empty to use WordPress default.', 'lmscrafter-user-menu-redirects' ); ?></span>
                    </div>

                    <div class="rsum-field" id="rsum-login-redirect-url-field">
                        <label for="rsum_login_redirect"><?php esc_html_e( 'Redirect After Login', 'lmscrafter-user-menu-redirects' ); ?></label>
                        <input type="url" 
                               id="rsum_login_redirect" 
                               name="lmsc_rsum_options[login_redirect]" 
                               value="<?php echo esc_attr( $this->options['login_redirect'] ?? '' ); ?>" 
                               class="large-text"
                               placeholder="https://example.com/dashboard/{{username}}" />
                        <span class="help-text">
                            <?php esc_html_e( 'Where to send users after they log in from a menu link.', 'lmscrafter-user-menu-redirects' ); ?>
                            <br>
                            <strong><?php esc_html_e( 'Placeholders:', 'lmscrafter-user-menu-redirects' ); ?></strong>
                            <code>{{username}}</code>, <code>{{user_slug}}</code>, <code>{{user_id}}</code>, <code>{{display_name}}</code>
                        </span>
                    </div>

                    <div class="rsum-field">
                        <label><?php esc_html_e( 'Redirect Behavior', 'lmscrafter-user-menu-redirects' ); ?></label>
                        <div class="rsum-radio-group">
                            <label style="margin-right: 15px;">
                                <input type="radio" name="lmsc_rsum_options[login_redirect_type]" value="custom" <?php checked( $this->options['login_redirect_type'] ?? 'custom', 'custom' ); ?>>
                                <?php esc_html_e( 'Custom URL (above)', 'lmscrafter-user-menu-redirects' ); ?>
                            </label>
                            <label style="margin-right: 15px;">
                                <input type="radio" name="lmsc_rsum_options[login_redirect_type]" value="home" <?php checked( $this->options['login_redirect_type'] ?? 'custom', 'home' ); ?>>
                                <?php esc_html_e( 'Home Page', 'lmscrafter-user-menu-redirects' ); ?>
                            </label>
                            <label>
                                <input type="radio" name="lmsc_rsum_options[login_redirect_type]" value="referrer" <?php checked( $this->options['login_redirect_type'] ?? 'custom', 'referrer' ); ?>>
                                <?php esc_html_e( 'Previous Page (Referrer)', 'lmscrafter-user-menu-redirects' ); ?>
                                <span class="dashicons dashicons-info" style="font-size: 14px; width: 14px; height: 14px; color: #9ca3af; cursor: help;" title="<?php esc_attr_e( 'Referrer-based redirects depend on browser headers and may not always be available. Falls back to home page.', 'lmscrafter-user-menu-redirects' ); ?>"></span>
                            </label>
                        </div>
                    </div>

                    <div class="rsum-divider"></div>

                    <div class="rsum-field">
                        <label for="rsum_first_login_redirect"><?php esc_html_e( 'First Login Redirect', 'lmscrafter-user-menu-redirects' ); ?></label>
                        <input type="url" 
                               id="rsum_first_login_redirect" 
                               name="lmsc_rsum_options[first_login_redirect]" 
                               value="<?php echo esc_attr( $this->options['first_login_redirect'] ?? '' ); ?>" 
                               class="large-text"
                               placeholder="https://example.com/welcome/" />
                        <span class="help-text">
                            <?php esc_html_e( 'Redirect new users here on their very first login (e.g., an onboarding page). Leave empty to disable.', 'lmscrafter-user-menu-redirects' ); ?>
                            <br>
                            <strong><?php esc_html_e( 'Placeholders:', 'lmscrafter-user-menu-redirects' ); ?></strong>
                            <code>{{username}}</code>, <code>{{user_slug}}</code>, <code>{{user_id}}</code>, <code>{{display_name}}</code>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Register Settings -->
            <div class="rsum-card">
                <div class="rsum-card-header">
                    <div class="icon-wrapper bg-green">
                        <span class="dashicons dashicons-welcome-write-blog"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e( 'Registration', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'Settings for new user registration.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body">
                    <div class="rsum-field">
                        <label for="rsum_register_url"><?php esc_html_e( 'Custom Register Page URL', 'lmscrafter-user-menu-redirects' ); ?></label>
                        <input type="url" 
                               id="rsum_register_url" 
                               name="lmsc_rsum_options[register_url]" 
                               value="<?php echo esc_attr( $this->options['register_url'] ?? '' ); ?>" 
                               class="large-text"
                               placeholder="<?php echo esc_attr( wp_registration_url() ); ?>" />
                    </div>

                    <div class="rsum-field">
                        <label for="rsum_register_redirect"><?php esc_html_e( 'Redirect After Registration', 'lmscrafter-user-menu-redirects' ); ?></label>
                        <input type="url" 
                               id="rsum_register_redirect" 
                               name="lmsc_rsum_options[register_redirect]" 
                               value="<?php echo esc_attr( $this->options['register_redirect'] ?? '' ); ?>" 
                               class="large-text"
                               placeholder="https://example.com/welcome/{{username}}" />
                        <span class="help-text">
                            <?php esc_html_e( 'Redirect new users here after registration.', 'lmscrafter-user-menu-redirects' ); ?>
                            <br>
                            <strong><?php esc_html_e( 'Placeholders:', 'lmscrafter-user-menu-redirects' ); ?></strong>
                            <code>{{username}}</code>, <code>{{user_slug}}</code>, <code>{{user_id}}</code>, <code>{{display_name}}</code>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Other Settings -->
            <div class="rsum-card">
                <div class="rsum-card-header">
                    <div class="icon-wrapper bg-purple">
                        <span class="dashicons dashicons-id"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e( 'Profile & Log Out', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'Profile link destination and logout behavior.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body">
                    <div class="rsum-field">
                        <label for="rsum_profile_url"><?php esc_html_e( 'Custom Profile URL', 'lmscrafter-user-menu-redirects' ); ?></label>
                        <input type="url" 
                               id="rsum_profile_url" 
                               name="lmsc_rsum_options[profile_url]" 
                               value="<?php echo esc_attr( $this->options['profile_url'] ?? '' ); ?>" 
                               class="large-text"
                               placeholder="<?php esc_html_e( 'Auto-detect (WooCommerce, etc.)', 'lmscrafter-user-menu-redirects' ); ?>" />
                    </div>

                    <div class="rsum-field" id="rsum-logout-redirect-url-field">
                        <label for="rsum_logout_redirect"><?php esc_html_e( 'Redirect After Logout', 'lmscrafter-user-menu-redirects' ); ?></label>
                        <input type="url" 
                               id="rsum_logout_redirect" 
                               name="lmsc_rsum_options[logout_redirect]" 
                               value="<?php echo esc_attr( $this->options['logout_redirect'] ?? '' ); ?>" 
                               class="large-text"
                               placeholder="<?php echo esc_attr( home_url() ); ?>" />
                        <span class="help-text">
                            <?php esc_html_e( 'Global logout redirect. Role-based and membership-based logout redirects (set in their respective tabs) take priority.', 'lmscrafter-user-menu-redirects' ); ?>
                            <br>
                            <strong><?php esc_html_e( 'Placeholders:', 'lmscrafter-user-menu-redirects' ); ?></strong>
                            <code>{{username}}</code>, <code>{{user_slug}}</code>, <code>{{user_id}}</code>, <code>{{display_name}}</code>
                        </span>
                    </div>

                    <div class="rsum-field">
                        <label><?php esc_html_e( 'Logout Redirect Behavior', 'lmscrafter-user-menu-redirects' ); ?></label>
                        <div class="rsum-radio-group">
                            <label style="margin-right: 15px;">
                                <input type="radio" name="lmsc_rsum_options[logout_redirect_type]" value="custom" <?php checked( $this->options['logout_redirect_type'] ?? 'custom', 'custom' ); ?>>
                                <?php esc_html_e( 'Custom URL (above)', 'lmscrafter-user-menu-redirects' ); ?>
                            </label>
                            <label style="margin-right: 15px;">
                                <input type="radio" name="lmsc_rsum_options[logout_redirect_type]" value="home" <?php checked( $this->options['logout_redirect_type'] ?? 'custom', 'home' ); ?>>
                                <?php esc_html_e( 'Home Page', 'lmscrafter-user-menu-redirects' ); ?>
                            </label>
                            <label>
                                <input type="radio" name="lmsc_rsum_options[logout_redirect_type]" value="login" <?php checked( $this->options['logout_redirect_type'] ?? 'custom', 'login' ); ?>>
                                <?php esc_html_e( 'Login Page', 'lmscrafter-user-menu-redirects' ); ?>
                            </label>
                        </div>
                    </div>

                    <div class="rsum-divider"></div>

                    <div class="rsum-field rsum-toggle-field">
                         <label class="rsum-toggle">
                            <input type="checkbox" 
                                   name="lmsc_rsum_options[hide_on_mobile]" 
                                   value="1" 
                                   <?php checked( ! empty( $this->options['hide_on_mobile'] ) ); ?> />
                            <span class="rsum-toggle-slider"></span>
                            <span class="label-text"><?php esc_html_e( 'Hide User Menu Links on Mobile Devices', 'lmscrafter-user-menu-redirects' ); ?></span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Avatar & Username Display -->
            <div class="rsum-card">
                <div class="rsum-card-header">
                    <div class="icon-wrapper bg-orange" style="background: #f59e0b;">
                        <span class="dashicons dashicons-admin-appearance"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e( 'Avatar & Username Display', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'Customize how user avatar and name appear in menus.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body">
                    <div class="rsum-field rsum-toggle-field">
                        <label class="rsum-toggle">
                            <input type="checkbox" 
                                   name="lmsc_rsum_options[avatar_enabled]" 
                                   value="1" 
                                   <?php checked( ! empty( $this->options['avatar_enabled'] ?? true ) ); ?> />
                            <span class="rsum-toggle-slider"></span>
                            <span class="label-text"><?php esc_html_e( 'Show Avatar in Menu', 'lmscrafter-user-menu-redirects' ); ?></span>
                        </label>
                        <span class="help-text"><?php esc_html_e( 'Display user avatar image in the menu. Disable to show username only.', 'lmscrafter-user-menu-redirects' ); ?></span>
                    </div>

                    <div class="rsum-field">
                        <label for="rsum_avatar_size"><?php esc_html_e( 'Avatar Size', 'lmscrafter-user-menu-redirects' ); ?></label>
                        <select id="rsum_avatar_size" name="lmsc_rsum_options[avatar_size]" class="regular-text">
                            <?php
                            $sizes = [ 24 => '24px', 32 => '32px (Default)', 48 => '48px', 64 => '64px' ];
                            $current_size = $this->options['avatar_size'] ?? 32;
                            foreach ( $sizes as $value => $label ) :
                            ?>
                                <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current_size, $value ); ?>>
                                    <?php echo esc_html( $label ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="help-text"><?php esc_html_e( 'Size of the user avatar in the menu.', 'lmscrafter-user-menu-redirects' ); ?></span>
                    </div>

                    <div class="rsum-field">
                        <label for="rsum_username_format"><?php esc_html_e( 'Username Format', 'lmscrafter-user-menu-redirects' ); ?></label>
                        <select id="rsum_username_format" name="lmsc_rsum_options[username_format]" class="regular-text">
                            <?php
                            $formats = [
                                'display_name' => __( 'Display Name', 'lmscrafter-user-menu-redirects' ),
                                'first_name'   => __( 'First Name', 'lmscrafter-user-menu-redirects' ),
                                'nickname'     => __( 'Nickname', 'lmscrafter-user-menu-redirects' ),
                                'username'     => __( 'Username (login)', 'lmscrafter-user-menu-redirects' ),
                            ];
                            $current_format = $this->options['username_format'] ?? 'display_name';
                            foreach ( $formats as $value => $label ) :
                            ?>
                                <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current_format, $value ); ?>>
                                    <?php echo esc_html( $label ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="rsum-field">
                        <label for="rsum_username_prefix"><?php esc_html_e( 'Username Prefix', 'lmscrafter-user-menu-redirects' ); ?></label>
                        <input type="text" 
                               id="rsum_username_prefix" 
                               name="lmsc_rsum_options[username_prefix]" 
                               value="<?php echo esc_attr( $this->options['username_prefix'] ?? '' ); ?>" 
                               class="regular-text"
                               placeholder="<?php esc_attr_e( 'e.g., Hello, or Hi', 'lmscrafter-user-menu-redirects' ); ?>" />
                        <span class="help-text"><?php esc_html_e( 'Text before the username (e.g., "Hello," becomes "Hello, John").', 'lmscrafter-user-menu-redirects' ); ?></span>
                    </div>
                </div>
            </div>

            <!-- Shortcodes & Keywords Info -->
            <div class="rsum-card">
                <div class="rsum-card-header">
                    <div class="icon-wrapper bg-gray" style="background: #6b7280;">
                        <span class="dashicons dashicons-editor-code"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e( 'Menu Keywords & Shortcodes', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'Use these codes to place items manually.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body">
                    <div class="rsum-grid-2">
                        <div>
                            <h4><?php esc_html_e( 'Menu Keywords', 'lmscrafter-user-menu-redirects' ); ?></h4>
                            <p class="description"><?php esc_html_e( 'Add as "Custom Links" in Appearance > Menus.', 'lmscrafter-user-menu-redirects' ); ?></p>
                            <ul class="rsum-code-list">
                                <li><code>#rsumlogin#</code> - <?php esc_html_e( 'Login Link', 'lmscrafter-user-menu-redirects' ); ?></li>
                                <li><code>#rsumlogout#</code> - <?php esc_html_e( 'Logout Link', 'lmscrafter-user-menu-redirects' ); ?></li>
                                <li><code>#rsumregister#</code> - <?php esc_html_e( 'Register Link', 'lmscrafter-user-menu-redirects' ); ?></li>
                                <li><code>#rsumprofile#</code> - <?php esc_html_e( 'Profile Link', 'lmscrafter-user-menu-redirects' ); ?></li>
                                <li><code>#rsumloginlogout#</code> - <?php esc_html_e( 'Smart Toggle', 'lmscrafter-user-menu-redirects' ); ?></li>
                                <li><code>#rsumavatar#</code> - <?php esc_html_e( 'User Avatar', 'lmscrafter-user-menu-redirects' ); ?></li>
                                <li><code>#rsumusername#</code> - <?php esc_html_e( 'Username', 'lmscrafter-user-menu-redirects' ); ?></li>
                            </ul>
                        </div>
                        <div>
                            <h4><?php esc_html_e( 'Shortcodes', 'lmscrafter-user-menu-redirects' ); ?></h4>
                            <p class="description"><?php esc_html_e( 'Place anywhere in your content.', 'lmscrafter-user-menu-redirects' ); ?></p>
                            <ul class="rsum-code-list">
                                <li><code>[lmsc_rsum_login]</code> - <?php esc_html_e( 'Login Link', 'lmscrafter-user-menu-redirects' ); ?></li>
                                <li><code>[lmsc_rsum_logout]</code> - <?php esc_html_e( 'Logout Link', 'lmscrafter-user-menu-redirects' ); ?></li>
                                <li><code>[lmsc_rsum_profile]</code> - <?php esc_html_e( 'Profile Link', 'lmscrafter-user-menu-redirects' ); ?></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render Custom User Menu Builder.
     *
     * @since  3.6.0
     * @access private
     * @return void
     */
    private function render_custom_menu_builder(): void {
        $items = $this->options['custom_menu_items'] ?? [];
        global $wp_roles;
        $roles = $wp_roles->get_names();
        ?>
        <!-- Custom Menu Builder -->
        <div class="rsum-card">
            <div class="rsum-card-header">
                <div class="icon-wrapper bg-blue">
                    <span class="dashicons dashicons-menu"></span>
                </div>
                <div>
                    <h3><?php esc_html_e( 'Custom User Menu Builder', 'lmscrafter-user-menu-redirects' ); ?></h3>
                    <p><?php esc_html_e( 'Add, remove, and reorder links in the user dropdown menu.', 'lmscrafter-user-menu-redirects' ); ?></p>
                </div>
            </div>
            <div class="rsum-card-body">
                <div id="rsum-menu-builder">
                    <div id="rsum-menu-items" style="margin-bottom: 15px;">
                        <?php
                        if ( ! empty( $items ) ) :
                            foreach ( $items as $index => $item ) :
                                ?>
                                <div class="rsum-menu-item" style="background:#f8f9fa; border:1px solid #ddd; padding:15px; padding-left: 40px; margin-bottom:10px; border-radius:4px; position: relative; cursor: default;">
                                    <div class="rsum-menu-drag-handle" style="position: absolute; left: 0; top: 0; bottom: 0; width: 30px; display: flex; align-items: center; justify-content: center; cursor: grab; color: #999; border-right: 1px solid #ddd; background: #f0f0f0; border-radius: 4px 0 0 4px;" title="<?php esc_attr_e( 'Drag to reorder', 'lmscrafter-user-menu-redirects' ); ?>">
                                        <span class="dashicons dashicons-menu" style="font-size: 16px;"></span>
                                    </div>
                                    <div style="display:grid; grid-template-columns: 1fr 1fr; gap:10px; margin-bottom:10px;">
                                        <div>
                                            <label><?php esc_html_e( 'Label', 'lmscrafter-user-menu-redirects' ); ?></label>
                                            <input type="text" name="lmsc_rsum_options[custom_menu_items][<?php echo esc_attr( $index ); ?>][label]" value="<?php echo esc_attr( $item['label'] ); ?>" class="widefat" required>
                                        </div>
                                        <div>
                                            <label><?php esc_html_e( 'URL', 'lmscrafter-user-menu-redirects' ); ?> <span class="description" style="font-size:11px;"><?php esc_html_e( '(Supports [home], [profile], [dashboard], [logout])', 'lmscrafter-user-menu-redirects' ); ?></span></label>
                                            <input type="text" name="lmsc_rsum_options[custom_menu_items][<?php echo esc_attr( $index ); ?>][url]" value="<?php echo esc_attr( $item['url'] ); ?>" class="widefat">
                                        </div>
                                    </div>
                                    <div style="display:grid; grid-template-columns: 1fr 1fr 1fr; gap:10px; align-items:end;">
                                        <div>
                                            <label><?php esc_html_e( 'Icon Class', 'lmscrafter-user-menu-redirects' ); ?></label>
                                            <input type="text" name="lmsc_rsum_options[custom_menu_items][<?php echo esc_attr( $index ); ?>][icon]" value="<?php echo esc_attr( $item['icon'] ); ?>" class="widefat" placeholder="dashicons-dashboard">
                                        </div>
                                        <div>
                                            <label><?php esc_html_e( 'Visibility (Role)', 'lmscrafter-user-menu-redirects' ); ?></label>
                                            <select name="lmsc_rsum_options[custom_menu_items][<?php echo esc_attr( $index ); ?>][role]" class="widefat">
                                                <option value="all" <?php selected( $item['role'], 'all' ); ?>><?php esc_html_e( 'Everyone (Logged In)', 'lmscrafter-user-menu-redirects' ); ?></option>
                                                <?php foreach ( $roles as $role_key => $role_name ) : ?>
                                                    <option value="<?php echo esc_attr( $role_key ); ?>" <?php selected( $item['role'], $role_key ); ?>><?php echo esc_html( $role_name ); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div style="display:flex; justify-content:space-between; align-items:center;">
                                            <label>
                                                <input type="checkbox" name="lmsc_rsum_options[custom_menu_items][<?php echo esc_attr( $index ); ?>][newtab]" value="1" <?php checked( ! empty( $item['newtab'] ) ); ?>>
                                                <?php esc_html_e( 'Open in new tab', 'lmscrafter-user-menu-redirects' ); ?>
                                            </label>
                                            <button type="button" class="button rsum-remove-item" style="color:#b32d2e; border-color:#b32d2e;"><?php esc_html_e( 'Remove', 'lmscrafter-user-menu-redirects' ); ?></button>
                                        </div>
                                    </div>
                                    <input type="hidden" name="lmsc_rsum_options[custom_menu_items][<?php echo esc_attr( $index ); ?>][type]" value="<?php echo esc_attr( $item['type'] ?? 'custom' ); ?>">
                                </div>
                                <?php
                            endforeach;
                        endif;
                        ?>
                    </div>
                    <button type="button" class="button button-secondary" id="rsum-add-menu-item"><?php esc_html_e( '+ Add Menu Item', 'lmscrafter-user-menu-redirects' ); ?></button>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render Appearance tab for frontend styling.
     *
     * @since  3.3.0
     * @access private
     * @return void
     */
    private function render_appearance_tab(): void {
        ?>
        <div class="rsum-section-grid">
            <?php $this->render_custom_menu_builder(); ?>

            <!-- Avatar Styling -->
            <div class="rsum-card">
                <div class="rsum-card-header">
                    <div class="icon-wrapper bg-purple">
                        <span class="dashicons dashicons-format-image"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e( 'Avatar Styling', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'Customize how the user avatar appears in menus.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body">
                    <!-- Avatar Live Preview -->
                    <div id="rsum-avatar-preview" class="rsum-avatar-live-preview">
                        <p class="rsum-preview-label"><?php esc_html_e( 'Live Preview', 'lmscrafter-user-menu-redirects' ); ?></p>
                        <?php
                        $preview_size = $this->options['avatar_size'] ?? 64;
                        $preview_style = $this->options['avatar_style'] ?? 'circle';
                        $radius = 'circle' === $preview_style ? '50%' : ( 'rounded' === $preview_style ? '8px' : '0' );
                        ?>
                        <div style="display: inline-block;">
                            <?php echo get_avatar(
                                get_current_user_id(),
                                max( 64, (int) $preview_size ),
                                '',
                                '',
                                [
                                    'class' => 'rsum-avatar-preview-img',
                                    'style' => 'border-radius: ' . esc_attr( $radius ) . '; width: 64px; height: 64px; object-fit: cover; box-shadow: 0 2px 8px rgba(0,0,0,0.12); transition: all 0.3s ease;',
                                ]
                            ); ?>
                        </div>
                        <p style="margin: 10px 0 0; font-weight: 600; color: #1d2327;"><?php echo esc_html( wp_get_current_user()->display_name ); ?></p>
                    </div>
                    <!-- Avatar Enable Toggle -->
                    <div class="rsum-field" style="padding-bottom: 15px; margin-bottom: 15px; border-bottom: 1px solid #eee;">
                        <label class="rsum-toggle-label" style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                            <input type="checkbox" 
                                   id="rsum_avatar_enabled" 
                                   name="lmsc_rsum_options[avatar_enabled]" 
                                   value="1" 
                                   <?php checked( $this->options['avatar_enabled'] ?? true ); ?>
                                   style="margin: 0;">
                            <span style="font-weight: 600;"><?php esc_html_e( 'Enable Avatar in Menu', 'lmscrafter-user-menu-redirects' ); ?></span>
                        </label>
                        <p class="description" style="margin-left: 28px;"><?php esc_html_e( 'Show user avatar when using #rsumavatar# menu item.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>

                    <div class="rsum-field">
                        <label for="rsum_avatar_size"><?php esc_html_e( 'Avatar Size', 'lmscrafter-user-menu-redirects' ); ?></label>
                        <select id="rsum_avatar_size" name="lmsc_rsum_options[avatar_size]" class="regular-text">
                            <?php
                            $sizes = [ 24 => '24px (Small)', 32 => '32px (Default)', 48 => '48px (Medium)', 64 => '64px (Large)' ];
                            $current_size = $this->options['avatar_size'] ?? 32;
                            foreach ( $sizes as $value => $label ) :
                            ?>
                                <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current_size, $value ); ?>>
                                    <?php echo esc_html( $label ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="rsum-field">
                        <label for="rsum_avatar_style"><?php esc_html_e( 'Avatar Shape', 'lmscrafter-user-menu-redirects' ); ?></label>
                        <select id="rsum_avatar_style" name="lmsc_rsum_options[avatar_style]" class="regular-text">
                            <?php
                            $styles = [
                                'circle'  => __( 'Circle (Rounded)', 'lmscrafter-user-menu-redirects' ),
                                'rounded' => __( 'Rounded Square', 'lmscrafter-user-menu-redirects' ),
                                'square'  => __( 'Square', 'lmscrafter-user-menu-redirects' ),
                            ];
                            $current_style = $this->options['avatar_style'] ?? 'circle';
                            foreach ( $styles as $value => $label ) :
                            ?>
                                <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current_style, $value ); ?>>
                                    <?php echo esc_html( $label ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="rsum-field">
                        <label for="rsum_avatar_border_width"><?php esc_html_e( 'Border Width', 'lmscrafter-user-menu-redirects' ); ?></label>
                        <select id="rsum_avatar_border_width" name="lmsc_rsum_options[avatar_border_width]" class="regular-text">
                            <?php
                            $widths = [ 0 => __( 'None', 'lmscrafter-user-menu-redirects' ), 1 => '1px', 2 => '2px', 3 => '3px', 4 => '4px' ];
                            $current_width = $this->options['avatar_border_width'] ?? 2;
                            foreach ( $widths as $value => $label ) :
                            ?>
                                <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current_width, $value ); ?>>
                                    <?php echo esc_html( $label ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="rsum-field">
                        <label for="rsum_avatar_border_type"><?php esc_html_e( 'Border Type', 'lmscrafter-user-menu-redirects' ); ?></label>
                        <select id="rsum_avatar_border_type" name="lmsc_rsum_options[avatar_border_type]" class="regular-text">
                            <?php
                            $types = [
                                'solid'    => __( 'Solid Color', 'lmscrafter-user-menu-redirects' ),
                                'gradient' => __( 'Gradient Ring', 'lmscrafter-user-menu-redirects' ),
                            ];
                            $current_type = $this->options['avatar_border_type'] ?? 'solid';
                            foreach ( $types as $value => $label ) :
                            ?>
                                <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current_type, $value ); ?>>
                                    <?php echo esc_html( $label ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="rsum-field rsum-border-solid-field" id="rsum-border-solid-options">
                        <label for="rsum_avatar_border_color"><?php esc_html_e( 'Border Color', 'lmscrafter-user-menu-redirects' ); ?></label>
                        <input type="text" 
                               id="rsum_avatar_border_color" 
                               name="lmsc_rsum_options[avatar_border_color]" 
                               value="<?php echo esc_attr( $this->options['avatar_border_color'] ?? '#ffffff' ); ?>" 
                               class="rsum-color-picker"
                               data-default-color="#ffffff" />
                    </div>

                    <div class="rsum-field rsum-border-gradient-field" id="rsum-border-gradient-options" style="<?php echo ( $current_type !== 'gradient' ) ? 'display:none;' : ''; ?>">
                        <label><?php esc_html_e( 'Gradient Colors', 'lmscrafter-user-menu-redirects' ); ?></label>
                        <p class="description" style="margin-bottom: 10px;"><?php esc_html_e( 'Create a beautiful gradient ring around the avatar.', 'lmscrafter-user-menu-redirects' ); ?></p>
                        
                        <div style="display: flex; gap: 20px; flex-wrap: wrap; margin-top: 10px;">
                            <div>
                                <label style="font-weight: normal; font-size: 12px;"><?php esc_html_e( 'Start Color', 'lmscrafter-user-menu-redirects' ); ?></label>
                                <input type="text" 
                                       id="rsum_avatar_gradient_start" 
                                       name="lmsc_rsum_options[avatar_gradient_start]" 
                                       value="<?php echo esc_attr( $this->options['avatar_gradient_start'] ?? '#667eea' ); ?>" 
                                       class="rsum-color-picker"
                                       data-default-color="#667eea" />
                            </div>
                            <div>
                                <label style="font-weight: normal; font-size: 12px;"><?php esc_html_e( 'End Color', 'lmscrafter-user-menu-redirects' ); ?></label>
                                <input type="text" 
                                       id="rsum_avatar_gradient_end" 
                                       name="lmsc_rsum_options[avatar_gradient_end]" 
                                       value="<?php echo esc_attr( $this->options['avatar_gradient_end'] ?? '#764ba2' ); ?>" 
                                       class="rsum-color-picker"
                                       data-default-color="#764ba2" />
                            </div>
                        </div>

                        <div class="rsum-field" style="margin-top: 15px;">
                            <label for="rsum_avatar_gradient_angle"><?php esc_html_e( 'Gradient Angle', 'lmscrafter-user-menu-redirects' ); ?></label>
                            <select id="rsum_avatar_gradient_angle" name="lmsc_rsum_options[avatar_gradient_angle]" class="regular-text">
                                <?php
                                $angles = [
                                    '0'   => __( 'Top to Bottom', 'lmscrafter-user-menu-redirects' ),
                                    '45'  => __( 'Diagonal ↘', 'lmscrafter-user-menu-redirects' ),
                                    '90'  => __( 'Left to Right', 'lmscrafter-user-menu-redirects' ),
                                    '135' => __( 'Diagonal ↗', 'lmscrafter-user-menu-redirects' ),
                                    '180' => __( 'Bottom to Top', 'lmscrafter-user-menu-redirects' ),
                                ];
                                $current_angle = $this->options['avatar_gradient_angle'] ?? '135';
                                foreach ( $angles as $value => $label ) :
                                ?>
                                    <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current_angle, $value ); ?>>
                                        <?php echo esc_html( $label ); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="rsum-field rsum-toggle-field">
                        <label class="rsum-toggle">
                            <input type="checkbox" 
                                   name="lmsc_rsum_options[avatar_shadow]" 
                                   value="1" 
                                   <?php checked( ! empty( $this->options['avatar_shadow'] ?? true ) ); ?> />
                            <span class="rsum-toggle-slider"></span>
                            <span class="label-text"><?php esc_html_e( 'Add Shadow Effect', 'lmscrafter-user-menu-redirects' ); ?></span>
                        </label>
                    </div>

                    <div class="rsum-field rsum-toggle-field">
                        <label class="rsum-toggle">
                            <input type="checkbox" 
                                   name="lmsc_rsum_options[avatar_hover_effect]" 
                                   value="1" 
                                   <?php checked( ! empty( $this->options['avatar_hover_effect'] ?? true ) ); ?> />
                            <span class="rsum-toggle-slider"></span>
                            <span class="label-text"><?php esc_html_e( 'Enable Hover Animation', 'lmscrafter-user-menu-redirects' ); ?></span>
                        </label>
                    </div>

                    <div class="rsum-field rsum-toggle-field">
                        <label class="rsum-toggle">
                            <input type="checkbox" 
                                   id="rsum_avatar_glow"
                                   name="lmsc_rsum_options[avatar_glow]" 
                                   value="1" 
                                   <?php checked( ! empty( $this->options['avatar_glow'] ?? false ) ); ?> />
                            <span class="rsum-toggle-slider"></span>
                            <span class="label-text"><?php esc_html_e( 'Glow Effect', 'lmscrafter-user-menu-redirects' ); ?></span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Username Styling -->
            <div class="rsum-card">
                <div class="rsum-card-header">
                    <div class="icon-wrapper bg-blue">
                        <span class="dashicons dashicons-admin-users"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e( 'Username Display', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'Customize how the username appears in menus.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body">
                    <div class="rsum-field">
                        <label for="rsum_username_format"><?php esc_html_e( 'Display Format', 'lmscrafter-user-menu-redirects' ); ?></label>
                        <select id="rsum_username_format" name="lmsc_rsum_options[username_format]" class="regular-text">
                            <?php
                            $formats = [
                                'display_name' => __( 'Display Name', 'lmscrafter-user-menu-redirects' ),
                                'first_name'   => __( 'First Name', 'lmscrafter-user-menu-redirects' ),
                                'nickname'     => __( 'Nickname', 'lmscrafter-user-menu-redirects' ),
                                'username'     => __( 'Username (login)', 'lmscrafter-user-menu-redirects' ),
                            ];
                            $current_format = $this->options['username_format'] ?? 'display_name';
                            foreach ( $formats as $value => $label ) :
                            ?>
                                <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current_format, $value ); ?>>
                                    <?php echo esc_html( $label ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="rsum-field">
                        <label for="rsum_username_prefix"><?php esc_html_e( 'Greeting Prefix', 'lmscrafter-user-menu-redirects' ); ?></label>
                        <input type="text" 
                               id="rsum_username_prefix" 
                               name="lmsc_rsum_options[username_prefix]" 
                               value="<?php echo esc_attr( $this->options['username_prefix'] ?? '' ); ?>" 
                               class="regular-text"
                               placeholder="<?php esc_attr_e( 'e.g., Hello, or Hi', 'lmscrafter-user-menu-redirects' ); ?>" />
                        <span class="help-text"><?php esc_html_e( 'Text before the name (e.g., "Hello," becomes "Hello, John").', 'lmscrafter-user-menu-redirects' ); ?></span>
                    </div>

                    <div class="rsum-field">
                        <label for="rsum_username_font_weight"><?php esc_html_e( 'Font Weight', 'lmscrafter-user-menu-redirects' ); ?></label>
                        <select id="rsum_username_font_weight" name="lmsc_rsum_options[username_font_weight]" class="regular-text">
                            <?php
                            $weights = [
                                'normal' => __( 'Normal', 'lmscrafter-user-menu-redirects' ),
                                '500'    => __( 'Medium', 'lmscrafter-user-menu-redirects' ),
                                '600'    => __( 'Semi-Bold', 'lmscrafter-user-menu-redirects' ),
                                'bold'   => __( 'Bold', 'lmscrafter-user-menu-redirects' ),
                            ];
                            $current_weight = $this->options['username_font_weight'] ?? '500';
                            foreach ( $weights as $value => $label ) :
                            ?>
                                <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current_weight, $value ); ?>>
                                    <?php echo esc_html( $label ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="rsum-field">
                        <label for="rsum_username_color"><?php esc_html_e( 'Text Color', 'lmscrafter-user-menu-redirects' ); ?></label>
                        <input type="text" 
                               id="rsum_username_color" 
                               name="lmsc_rsum_options[username_color]" 
                               value="<?php echo esc_attr( $this->options['username_color'] ?? '' ); ?>" 
                               class="rsum-color-picker"
                               data-default-color=""
                               placeholder="<?php esc_attr_e( 'Inherit from theme', 'lmscrafter-user-menu-redirects' ); ?>" />
                        <span class="help-text"><?php esc_html_e( 'Leave empty to inherit from your theme.', 'lmscrafter-user-menu-redirects' ); ?></span>
                    </div>
                </div>
            </div>

            <!-- Dropdown User Menu -->
            <div class="rsum-card" style="grid-column: 1 / -1;">
                <div class="rsum-card-header">
                    <div class="icon-wrapper bg-orange">
                        <span class="dashicons dashicons-menu-alt3"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e( 'Dropdown User Menu', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'Show a dropdown submenu when hovering over the avatar.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body">
                    <div class="rsum-field" style="margin-bottom: 15px;">
                        <label class="rsum-toggle-label" style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                            <input type="checkbox" 
                                   id="rsum_dropdown_menu_enabled" 
                                   name="lmsc_rsum_options[dropdown_menu_enabled]" 
                                   value="1" 
                                   <?php checked( $this->options['dropdown_menu_enabled'] ?? false ); ?>
                                   style="margin: 0;">
                            <span style="font-weight: 600;"><?php esc_html_e( 'Enable Dropdown Menu', 'lmscrafter-user-menu-redirects' ); ?></span>
                        </label>
                        <p class="description" style="margin-left: 28px;"><?php esc_html_e( 'When enabled, hovering over the avatar will show a dropdown with Profile, Dashboard, and Logout links.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                    <div class="notice notice-info inline" style="margin: 0;">
                        <p><?php esc_html_e( 'Dropdown links are automatically generated based on your WordPress settings. For custom links, use a WordPress menu with submenus.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
            </div>

            <!-- Hide Admin Bar by Role -->
            <div class="rsum-card" style="grid-column: 1 / -1;">
                <div class="rsum-card-header">
                    <div class="icon-wrapper bg-red">
                        <span class="dashicons dashicons-hidden"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e( 'Hide Admin Bar by Role', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'Hide the WordPress admin bar for specific user roles on the frontend.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body">
                    <div class="rsum-field" style="margin-bottom: 15px;">
                        <label class="rsum-toggle-label" style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                            <input type="checkbox" 
                                   id="rsum_hide_admin_bar_enabled" 
                                   name="lmsc_rsum_options[hide_admin_bar_enabled]" 
                                   value="1" 
                                   <?php checked( $this->options['hide_admin_bar_enabled'] ?? false ); ?>
                                   style="margin: 0;">
                            <span style="font-weight: 600;"><?php esc_html_e( 'Enable Hide Admin Bar', 'lmscrafter-user-menu-redirects' ); ?></span>
                        </label>
                        <p class="description" style="margin-left: 28px;"><?php esc_html_e( 'When enabled, the admin bar will be hidden for users with the selected roles below.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                    
                    <div class="rsum-field" id="rsum-hide-admin-bar-roles">
                        <label style="margin-bottom: 10px; display: block; font-weight: 600;"><?php esc_html_e( 'Select Roles to Hide Admin Bar:', 'lmscrafter-user-menu-redirects' ); ?></label>
                        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 10px; background: #f9f9f9; padding: 16px; border-radius: 8px;">
                            <?php
                            global $wp_roles;
                            $all_roles = $wp_roles->get_names();
                            $hidden_roles = $this->options['hide_admin_bar_roles'] ?? [];
                            foreach ( $all_roles as $role_key => $role_name ) :
                            ?>
                                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                                    <input type="checkbox" 
                                           name="lmsc_rsum_options[hide_admin_bar_roles][]" 
                                           value="<?php echo esc_attr( $role_key ); ?>" 
                                           <?php checked( in_array( $role_key, $hidden_roles, true ) ); ?>>
                                    <span><?php echo esc_html( translate_user_role( $role_name ) ); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <p class="description" style="margin-top: 10px;">
                            <span class="dashicons dashicons-info" style="font-size: 14px; width: 14px; height: 14px; color: #2271b1;"></span>
                            <?php esc_html_e( 'Note: Administrators always have access to the admin bar for security reasons. Custom roles from plugins will also appear here.', 'lmscrafter-user-menu-redirects' ); ?>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Restrict WP Admin Access -->
            <div class="rsum-card" style="grid-column: 1 / -1; border-left: 4px solid #ef4444;">
                <div class="rsum-card-header">
                    <div class="icon-wrapper" style="background: linear-gradient(135deg, #ef4444, #dc2626);">
                        <span class="dashicons dashicons-lock"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e( 'Restrict WP Admin Access', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'Block specific roles from accessing the WordPress dashboard (/wp-admin/).', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body">
                    <div class="rsum-field" style="margin-bottom: 15px;">
                        <label class="rsum-toggle-label" style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                            <input type="checkbox" 
                                   id="rsum_restrict_admin_enabled" 
                                   name="lmsc_rsum_options[restrict_admin_enabled]" 
                                   value="1" 
                                   <?php checked( $this->options['restrict_admin_enabled'] ?? false ); ?>
                                   style="margin: 0;">
                            <span style="font-weight: 600;"><?php esc_html_e( 'Enable Admin Access Restriction', 'lmscrafter-user-menu-redirects' ); ?></span>
                        </label>
                        <p class="description" style="margin-left: 28px;"><?php esc_html_e( 'Users with the selected roles will be redirected away from /wp-admin/ to the URL below.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                    
                    <div class="rsum-field" style="margin-bottom: 15px;">
                        <label style="margin-bottom: 10px; display: block; font-weight: 600;"><?php esc_html_e( 'Select Roles to Restrict:', 'lmscrafter-user-menu-redirects' ); ?></label>
                        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 10px; background: #f9f9f9; padding: 16px; border-radius: 8px;">
                            <?php
                            $restrict_roles = $this->options['restrict_admin_roles'] ?? [];
                            foreach ( $all_roles as $role_key => $role_name ) :
                                if ( 'administrator' === $role_key ) continue; // Never restrict admins
                            ?>
                                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                                    <input type="checkbox" 
                                           name="lmsc_rsum_options[restrict_admin_roles][]" 
                                           value="<?php echo esc_attr( $role_key ); ?>" 
                                           <?php checked( in_array( $role_key, $restrict_roles, true ) ); ?>>
                                    <span><?php echo esc_html( translate_user_role( $role_name ) ); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="rsum-field">
                        <label for="rsum_restrict_admin_redirect" style="font-weight: 600; display: block; margin-bottom: 6px;">
                            <?php esc_html_e( 'Redirect URL:', 'lmscrafter-user-menu-redirects' ); ?>
                        </label>
                        <input type="url" 
                               id="rsum_restrict_admin_redirect" 
                               name="lmsc_rsum_options[restrict_admin_redirect]" 
                               value="<?php echo esc_url( $this->options['restrict_admin_redirect'] ?? '' ); ?>" 
                               class="regular-text"
                               placeholder="<?php echo esc_url( home_url() ); ?>">
                        <p class="description">
                            <span class="dashicons dashicons-info" style="font-size: 14px; width: 14px; height: 14px; color: #2271b1;"></span>
                            <?php esc_html_e( 'Where restricted users will be sent. Leave empty to redirect to the homepage. AJAX requests are always allowed.', 'lmscrafter-user-menu-redirects' ); ?>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Menu Icon Support (Font Awesome) -->
            <div class="rsum-card" style="grid-column: 1 / -1;">
                <div class="rsum-card-header">
                    <div class="icon-wrapper bg-teal">
                        <span class="dashicons dashicons-star-filled"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e( 'Menu Icons (Font Awesome)', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'Add icons to your menu items using Font Awesome.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body">
                    <div class="rsum-field" style="margin-bottom: 15px;">
                        <label class="rsum-toggle-label" style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                            <input type="checkbox" 
                                   id="rsum_fontawesome_enabled" 
                                   name="lmsc_rsum_options[fontawesome_enabled]" 
                                   value="1" 
                                   <?php checked( $this->options['fontawesome_enabled'] ?? true ); ?>
                                   style="margin: 0;">
                            <span style="font-weight: 600;"><?php esc_html_e( 'Enable Font Awesome Icons', 'lmscrafter-user-menu-redirects' ); ?></span>
                        </label>
                        <p class="description" style="margin-left: 28px;"><?php esc_html_e( 'Loads Font Awesome 6 and allows you to add icons to menu items.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>

                    <div style="background: #f9f9f9; padding: 16px; border-radius: 8px; margin-top: 16px;">
                        <h4 style="margin-top: 0; margin-bottom: 12px;"><?php esc_html_e( 'How to Add Icons:', 'lmscrafter-user-menu-redirects' ); ?></h4>
                        <ol style="margin: 0; padding-left: 20px;">
                            <li style="margin-bottom: 8px;"><?php esc_html_e( 'Go to Appearance → Menus', 'lmscrafter-user-menu-redirects' ); ?></li>
                            <li style="margin-bottom: 8px;"><?php esc_html_e( 'Add or edit a menu item', 'lmscrafter-user-menu-redirects' ); ?></li>
                            <li style="margin-bottom: 8px;"><?php esc_html_e( 'In the "CSS Classes" field, add the Font Awesome class', 'lmscrafter-user-menu-redirects' ); ?></li>
                        </ol>
                        <p style="margin-top: 12px; margin-bottom: 8px;"><strong><?php esc_html_e( 'Example CSS Classes:', 'lmscrafter-user-menu-redirects' ); ?></strong></p>
                        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 8px;">
                            <code style="padding: 8px; background: #fff; border-radius: 4px;"><i class="fa-solid fa-user"></i> fa-solid fa-user</code>
                            <code style="padding: 8px; background: #fff; border-radius: 4px;"><i class="fa-solid fa-cog"></i> fa-solid fa-cog</code>
                            <code style="padding: 8px; background: #fff; border-radius: 4px;"><i class="fa-solid fa-sign-out-alt"></i> fa-solid fa-sign-out-alt</code>
                            <code style="padding: 8px; background: #fff; border-radius: 4px;"><i class="fa-solid fa-home"></i> fa-solid fa-home</code>
                        </div>
                        <p style="margin-top: 12px;">
                            <a href="https://fontawesome.com/icons" target="_blank" rel="noopener">
                                <?php esc_html_e( 'Browse all Font Awesome icons →', 'lmscrafter-user-menu-redirects' ); ?>
                            </a>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Quick Style Presets -->
            <div class="rsum-card">
                <div class="rsum-card-header">
                    <div class="icon-wrapper bg-purple">
                        <span class="dashicons dashicons-art"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e( 'Avatar Ring Styles', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'One-click presets for the ring/border around your avatar. Size and shape remain unchanged.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body">
                    <div class="rsum-presets-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 12px;">
                        <?php
                        $ring_styles = $this->get_avatar_presets();
                        foreach ( $ring_styles as $key => $preset ) :
                        ?>
                            <button type="button" 
                                    class="rsum-preset-btn" 
                                    data-preset="<?php echo esc_attr( $key ); ?>"
                                    data-border-width="<?php echo esc_attr( $preset['border_width'] ); ?>"
                                    data-border-type="<?php echo esc_attr( $preset['border_type'] ); ?>"
                                    data-border-color="<?php echo esc_attr( $preset['border_color'] ?? '#ffffff' ); ?>"
                                    data-gradient-start="<?php echo esc_attr( $preset['gradient_start'] ?? '#667eea' ); ?>"
                                    data-gradient-end="<?php echo esc_attr( $preset['gradient_end'] ?? '#764ba2' ); ?>"
                                    data-shadow="<?php echo esc_attr( $preset['shadow'] ? '1' : '0' ); ?>"
                                    data-hover="<?php echo esc_attr( ( $preset['hover'] ?? false ) ? '1' : '0' ); ?>"
                                    data-glow="<?php echo esc_attr( ( $preset['glow'] ?? false ) ? '1' : '0' ); ?>"
                                    data-glow="<?php echo esc_attr( ( $preset['glow'] ?? false ) ? '1' : '0' ); ?>">
                                <span class="rsum-preset-icon"><?php echo esc_html( $preset['icon'] ); ?></span>
                                <strong class="rsum-preset-label"><?php echo esc_html( $preset['label'] ); ?></strong>
                                <small class="rsum-preset-desc"><?php echo esc_html( $preset['desc'] ); ?></small>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <p class="description" style="margin-top: 12px;">
                        <span class="dashicons dashicons-info" style="font-size: 14px; width: 14px; height: 14px; color: #2271b1;"></span>
                        <?php esc_html_e( 'Click a preset, then save to apply. You can still customize individual settings above.', 'lmscrafter-user-menu-redirects' ); ?>
                    </p>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render role redirects tab.
     *
     * @since  3.1.0
     * @access private
     * @return void
     */
    private function render_redirect_engine_tab(): void {
        ?>
        <div class="rsum-section-grid">

            <!-- Smart Redirect Engine Hero Card -->
            <div class="rsum-card" style="grid-column: 1 / -1;">
                <div class="rsum-card-header" style="border-left: 4px solid #6366f1;">
                    <div class="icon-wrapper" style="background: linear-gradient(135deg, #6366f1, #8b5cf6);">
                        <span class="dashicons dashicons-randomize"></span>
                    </div>
                    <div>
                        <h3 style="font-size: 16px;"><?php esc_html_e( 'Smart Redirect Engine', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'Priority-based evaluation ensures the most specific rule always wins.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body">
                    <p style="margin: 0 0 14px; color: #475569; font-size: 13px; line-height: 1.6;">
                        <?php esc_html_e( 'When a user logs in, the engine checks rules from most specific to most general. The first match wins. Think of it like a funnel: if a specific rule exists for that user, it fires immediately. Otherwise, it falls through to broader rules.', 'lmscrafter-user-menu-redirects' ); ?>
                    </p>
                    <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                        <?php
                        $priorities = [
                            '1' => __( 'Individual User', 'lmscrafter-user-menu-redirects' ),
                            '2' => __( 'First Login', 'lmscrafter-user-menu-redirects' ),
                            '3' => __( 'WooCommerce', 'lmscrafter-user-menu-redirects' ),
                            '4' => __( 'LMS Course', 'lmscrafter-user-menu-redirects' ),
                            '5' => __( 'Membership', 'lmscrafter-user-menu-redirects' ),
                            '6' => __( 'Role', 'lmscrafter-user-menu-redirects' ),
                            '7' => __( 'Global', 'lmscrafter-user-menu-redirects' ),
                        ];
                        foreach ( $priorities as $num => $label ) : ?>
                            <div style="display: flex; align-items: center; gap: 5px; padding: 5px 10px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 20px; font-size: 12px;">
                                <span style="background: #6366f1; color: #fff; width: 18px; height: 18px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; font-size: 9px; flex-shrink: 0;"><?php echo esc_html( $num ); ?></span>
                                <span style="color: #334155; font-weight: 500;"><?php echo esc_html( $label ); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p style="margin: 12px 0 0; color: #64748b; font-size: 12px;">
                        <span class="dashicons dashicons-lightbulb" style="font-size: 14px; width: 14px; height: 14px; color: #f59e0b; vertical-align: text-bottom;"></span>
                        <?php esc_html_e( 'Tip: Use the Redirect Test tool in the Tools tab to see exactly which rule fires for any user.', 'lmscrafter-user-menu-redirects' ); ?>
                    </p>
                </div>
            </div>

            <!-- Accordion: Role-Based Rules -->
            <div class="rsum-accordion" style="grid-column: 1 / -1;">
                <button type="button" class="rsum-accordion-header" aria-expanded="true">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div class="icon-wrapper bg-purple" style="width: 36px; height: 36px; min-width: 36px;">
                            <span class="dashicons dashicons-groups" style="font-size: 18px; width: 18px; height: 18px;"></span>
                        </div>
                        <div>
                            <strong style="font-size: 14px; color: #1e293b;"><?php esc_html_e( 'Role-Based Rules', 'lmscrafter-user-menu-redirects' ); ?></strong>
                            <span style="display: block; font-size: 12px; color: #64748b; font-weight: 400;"><?php esc_html_e( 'Redirect users based on their WordPress role', 'lmscrafter-user-menu-redirects' ); ?></span>
                        </div>
                    </div>
                    <span class="rsum-accordion-icon dashicons dashicons-arrow-down-alt2"></span>
                </button>
                <div class="rsum-accordion-body rsum-accordion-open">
                    <?php $this->render_role_redirects_tab(); ?>
                </div>
            </div>

            <!-- Accordion: Membership Rules -->
            <div class="rsum-accordion" style="grid-column: 1 / -1;">
                <button type="button" class="rsum-accordion-header" aria-expanded="false">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div class="icon-wrapper bg-purple" style="width: 36px; height: 36px; min-width: 36px;">
                            <span class="dashicons dashicons-awards" style="font-size: 18px; width: 18px; height: 18px;"></span>
                        </div>
                        <div>
                            <strong style="font-size: 14px; color: #1e293b;"><?php esc_html_e( 'Membership Rules', 'lmscrafter-user-menu-redirects' ); ?></strong>
                            <span style="display: block; font-size: 12px; color: #64748b; font-weight: 400;"><?php esc_html_e( 'MemberPress, PMPro & WooCommerce Memberships', 'lmscrafter-user-menu-redirects' ); ?></span>
                        </div>
                    </div>
                    <span class="rsum-accordion-icon dashicons dashicons-arrow-down-alt2"></span>
                </button>
                <div class="rsum-accordion-body">
                    <?php $this->render_membership_redirects_tab(); ?>
                </div>
            </div>

            <!-- Accordion: Advanced Rules -->
            <div class="rsum-accordion" style="grid-column: 1 / -1;">
                <button type="button" class="rsum-accordion-header" aria-expanded="false">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div class="icon-wrapper bg-blue" style="width: 36px; height: 36px; min-width: 36px;">
                            <span class="dashicons dashicons-admin-links" style="font-size: 18px; width: 18px; height: 18px;"></span>
                        </div>
                        <div>
                            <strong style="font-size: 14px; color: #1e293b;"><?php esc_html_e( 'Advanced Rules', 'lmscrafter-user-menu-redirects' ); ?></strong>
                            <span style="display: block; font-size: 12px; color: #64748b; font-weight: 400;"><?php esc_html_e( 'User-specific, WooCommerce & LMS redirects', 'lmscrafter-user-menu-redirects' ); ?></span>
                        </div>
                    </div>
                    <span class="rsum-accordion-icon dashicons dashicons-arrow-down-alt2"></span>
                </button>
                <div class="rsum-accordion-body">
                    <?php $this->render_advanced_redirects_tab(); ?>
                </div>
            </div>

            <!-- Dynamic URL Placeholders (shared by all sections) -->
            <div class="rsum-card" style="grid-column: 1 / -1;">
                <div class="rsum-card-header">
                    <div class="icon-wrapper" style="background: #6366f1;">
                        <span class="dashicons dashicons-editor-code"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e( 'Dynamic URL Placeholders', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'Use these in any redirect URL. They get replaced with user data at login time.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body">
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 10px;">
                        <?php
                        $placeholders = [
                            '{{username}}'     => __( 'Login username', 'lmscrafter-user-menu-redirects' ),
                            '{{user_slug}}'    => __( 'URL-safe nicename', 'lmscrafter-user-menu-redirects' ),
                            '{{user_id}}'      => __( 'Numeric user ID', 'lmscrafter-user-menu-redirects' ),
                            '{{display_name}}' => __( 'Display name', 'lmscrafter-user-menu-redirects' ),
                            '{{home_url}}'     => __( 'Site home URL', 'lmscrafter-user-menu-redirects' ),
                            '{{site_url}}'     => __( 'WordPress URL', 'lmscrafter-user-menu-redirects' ),
                        ];
                        foreach ( $placeholders as $code => $desc ) : ?>
                            <div style="display: flex; align-items: center; gap: 10px; padding: 8px 12px; background: #f8fafc; border-radius: 8px; border: 1px solid #e2e8f0;">
                                <code style="background: #1e293b; color: #a5f3fc; padding: 3px 8px; border-radius: 4px; font-size: 12px; white-space: nowrap;"><?php echo esc_html( $code ); ?></code>
                                <span style="font-size: 13px; color: #64748b;"><?php echo esc_html( $desc ); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p class="description" style="margin-top: 12px;">
                        <strong><?php esc_html_e( 'Example:', 'lmscrafter-user-menu-redirects' ); ?></strong>
                        <code>https://example.com/members/{{user_slug}}/dashboard</code>
                    </p>
                </div>
            </div>

        </div>
        <?php
    }

    /**
     * Render role redirects (used as accordion content).
     *
     * @since  3.0.0
     * @access private
     * @return void
     */
    private function render_role_redirects_tab(): void {
        global $wp_roles;
        $all_roles = $wp_roles->get_names();
        $saved_redirects = $this->options['role_redirects'] ?? [];
        
        // Convert saved redirects to a lookup table by role
        $redirect_lookup = [];
        foreach ( $saved_redirects as $rule ) {
            if ( isset( $rule['role'] ) ) {
                $redirect_lookup[ $rule['role'] ] = $rule;
            }
        }

        // We want to show all roles, but preserve the order of saved redirects
        $ordered_roles = [];
        // First, add roles in saved order
        foreach ( $saved_redirects as $rule ) {
            if ( isset( $rule['role'] ) && isset( $all_roles[ $rule['role'] ] ) ) {
                $ordered_roles[] = $rule['role'];
            }
        }
        // Then add the rest of the roles
        foreach ( $all_roles as $role_key => $role_name ) {
            if ( ! in_array( $role_key, $ordered_roles ) ) {
                $ordered_roles[] = $role_key;
            }
        }

        // Icons mapping
        $role_icons = [
            'administrator' => 'dashicons-awards',
            'editor'        => 'dashicons-edit',
            'author'        => 'dashicons-admin-post',
            'contributor'   => 'dashicons-welcome-edit-page',
            'subscriber'    => 'dashicons-admin-users',
            'customer'      => 'dashicons-cart',
            'shop_manager'  => 'dashicons-store',
        ];
        ?>
        <div class="rsum-section-grid">
            <div class="rsum-card">
                <div class="rsum-card-header">
                    <div class="icon-wrapper bg-purple">
                        <span class="dashicons dashicons-groups"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e( 'Role Based Redirection Rules', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'Define where users go after login based on their role. Drag to prioritize (higher roles take precedence).', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body">
                    <div style="display: flex; gap: 8px; margin-bottom: 12px;">
                        <button type="button" class="button button-small rsum-bulk-toggle" data-target="#rsum-role-list" data-action="enable" style="font-size: 12px;">
                            <?php esc_html_e( 'Enable All', 'lmscrafter-user-menu-redirects' ); ?>
                        </button>
                        <button type="button" class="button button-small rsum-bulk-toggle" data-target="#rsum-role-list" data-action="disable" style="font-size: 12px;">
                            <?php esc_html_e( 'Disable All', 'lmscrafter-user-menu-redirects' ); ?>
                        </button>
                    </div>
                    <div class="rsum-role-list" id="rsum-role-list">
                        <?php 
                        foreach ( $ordered_roles as $index => $role_key ) : 
                            $rule = $redirect_lookup[ $role_key ] ?? [ 'url' => '', 'enabled' => false ];
                            $role_name = $all_roles[ $role_key ];
                            $icon = $role_icons[ $role_key ] ?? 'dashicons-admin-users';
                            $is_enabled = ! empty( $rule['enabled'] );
                            ?>
                            <div class="rsum-role-row <?php echo $is_enabled ? '' : 'disabled'; ?>" data-role="<?php echo esc_attr( $role_key ); ?>">
                                <div class="rsum-drag-handle" title="<?php esc_attr_e( 'Drag to reorder', 'lmscrafter-user-menu-redirects' ); ?>">
                                    <span class="dashicons dashicons-menu"></span>
                                </div>
                                <div class="rsum-role-icon">
                                    <span class="dashicons <?php echo esc_attr( $icon ); ?>"></span>
                                </div>
                                <div class="rsum-role-name"><?php echo esc_html( $role_name ); ?></div>
                                <div class="rsum-role-url-wrapper">
                                    <input type="hidden" name="lmsc_rsum_options[role_redirects][<?php echo esc_attr( $index ); ?>][role]" value="<?php echo esc_attr( $role_key ); ?>">
                                    <input type="url" 
                                           name="lmsc_rsum_options[role_redirects][<?php echo esc_attr( $index ); ?>][url]" 
                                           value="<?php echo esc_attr( $rule['url'] ?? '' ); ?>" 
                                           placeholder="<?php esc_attr_e( 'Enter custom redirect URL, or leave blank for default', 'lmscrafter-user-menu-redirects' ); ?>" 
                                           class="regular-text" />
                                </div>
                                <div class="rsum-toggle">
                                    <span class="rsum-toggle-label"><?php echo $is_enabled ? esc_html__( 'Enabled', 'lmscrafter-user-menu-redirects' ) : esc_html__( 'Disabled', 'lmscrafter-user-menu-redirects' ); ?></span>
                                    <label class="rsum-switch">
                                        <input type="checkbox" name="lmsc_rsum_options[role_redirects][<?php echo esc_attr( $index ); ?>][enabled]" value="1" <?php checked( $is_enabled ); ?> class="rsum-role-toggle">
                                        <span class="rsum-slider"></span>
                                    </label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="rsum-divider"></div>
                    
                    <p class="description">
                        <span class="dashicons dashicons-info" style="font-size: 14px; width: 14px; height: 14px; color: #2271b1;"></span>
                        <?php esc_html_e( 'Note: If a user has multiple roles, the redirect URL for the role that is highest in this list will be used.', 'lmscrafter-user-menu-redirects' ); ?>
                    </p>
                </div>
            </div>

            <!-- Role Based Logout Redirects -->
            <div class="rsum-card">
                <div class="rsum-card-header">
                    <div class="icon-wrapper" style="background: linear-gradient(135deg, #6366f1, #4f46e5);">
                        <span class="dashicons dashicons-migrate"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e( 'Role Based Logout Redirects', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'Define where users go after logout based on their role. Enable the roles you want to set custom logout URLs for.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body">
                    <?php 
                    $saved_logout_redirects = $this->options['role_logout_redirects'] ?? [];
                    $logout_lookup = [];
                    foreach ( $saved_logout_redirects as $rule ) {
                        if ( isset( $rule['role'] ) ) {
                            $logout_lookup[ $rule['role'] ] = $rule;
                        }
                    }

                    // Use same ordering as login redirects
                    $logout_ordered_roles = [];
                    foreach ( $saved_logout_redirects as $rule ) {
                        if ( isset( $rule['role'] ) && isset( $all_roles[ $rule['role'] ] ) ) {
                            $logout_ordered_roles[] = $rule['role'];
                        }
                    }
                    foreach ( $all_roles as $role_key => $role_name ) {
                        if ( ! in_array( $role_key, $logout_ordered_roles ) ) {
                            $logout_ordered_roles[] = $role_key;
                        }
                    }
                    ?>
                    <div class="rsum-role-list" id="rsum-logout-role-list">
                        <?php 
                        foreach ( $logout_ordered_roles as $index => $role_key ) : 
                            $rule = $logout_lookup[ $role_key ] ?? [ 'url' => '', 'enabled' => false ];
                            $role_name = $all_roles[ $role_key ];
                            $icon = $role_icons[ $role_key ] ?? 'dashicons-admin-users';
                            $is_enabled = ! empty( $rule['enabled'] );
                            ?>
                            <div class="rsum-role-row <?php echo $is_enabled ? '' : 'disabled'; ?>" data-role="<?php echo esc_attr( $role_key ); ?>">
                                <div class="rsum-drag-handle" title="<?php esc_attr_e( 'Drag to reorder', 'lmscrafter-user-menu-redirects' ); ?>">
                                    <span class="dashicons dashicons-menu"></span>
                                </div>
                                <div class="rsum-role-icon">
                                    <span class="dashicons <?php echo esc_attr( $icon ); ?>"></span>
                                </div>
                                <div class="rsum-role-name"><?php echo esc_html( $role_name ); ?></div>
                                <div class="rsum-role-url-wrapper">
                                    <input type="hidden" name="lmsc_rsum_options[role_logout_redirects][<?php echo esc_attr( $index ); ?>][role]" value="<?php echo esc_attr( $role_key ); ?>">
                                    <input type="url" 
                                           name="lmsc_rsum_options[role_logout_redirects][<?php echo esc_attr( $index ); ?>][url]" 
                                           value="<?php echo esc_attr( $rule['url'] ?? '' ); ?>" 
                                           placeholder="<?php esc_attr_e( 'Logout redirect URL (e.g., /goodbye/{{username}})', 'lmscrafter-user-menu-redirects' ); ?>" 
                                           class="regular-text" />
                                </div>
                                <div class="rsum-toggle">
                                    <span class="rsum-toggle-label"><?php echo $is_enabled ? esc_html__( 'Enabled', 'lmscrafter-user-menu-redirects' ) : esc_html__( 'Disabled', 'lmscrafter-user-menu-redirects' ); ?></span>
                                    <label class="rsum-switch">
                                        <input type="checkbox" name="lmsc_rsum_options[role_logout_redirects][<?php echo esc_attr( $index ); ?>][enabled]" value="1" <?php checked( $is_enabled ); ?> class="rsum-role-toggle">
                                        <span class="rsum-slider"></span>
                                    </label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="rsum-divider"></div>
                    
                    <p class="description">
                        <span class="dashicons dashicons-info" style="font-size: 14px; width: 14px; height: 14px; color: #dc2626;"></span>
                        <?php esc_html_e( 'Logout redirects are processed after the user logs out. If no role-based logout redirect matches, the global logout redirect (set in General tab) will be used.', 'lmscrafter-user-menu-redirects' ); ?>
                    </p>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render advanced redirects tab.
     *
     * @since  3.4.0
     * @access private
     * @return void
     */
    private function render_advanced_redirects_tab(): void {
        $user_redirects = $this->options['user_redirects'] ?? [];
        $wc_product_redirects = $this->options['wc_product_redirects'] ?? [];
        $learndash_redirects = $this->options['learndash_redirects'] ?? [];
        $learndash_group_redirects = $this->options['learndash_group_redirects'] ?? [];
        $lifterlms_redirects = $this->options['lifterlms_redirects'] ?? [];
        $tutorlms_redirects = $this->options['tutorlms_redirects'] ?? [];

        // Check for active plugins
        $is_wc_active = class_exists( 'WooCommerce' );
        $is_ld_active = class_exists( 'SFWD_LMS' );
        $is_llms_active = class_exists( 'LifterLMS' );
        $is_tutor_active = function_exists( 'tutor_utils' );
        ?>
        <div class="rsum-section-grid">
            <!-- Individual User Redirects -->
            <div class="rsum-card">
                <div class="rsum-card-header">
                    <div class="icon-wrapper bg-blue">
                        <span class="dashicons dashicons-admin-users"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e( 'Individual User Redirects', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'Set custom login redirects for specific users by username.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body">
                    <div class="rsum-adv-list" id="rsum-user-redirects">
                        <?php if ( ! empty( $user_redirects ) ) : ?>
                            <?php foreach ( $user_redirects as $index => $rule ) : 
                                $user = get_userdata( $rule['user_id'] );
                                if ( ! $user ) continue;
                                ?>
                                <div class="rsum-role-row">
                                    <div class="rsum-drag-handle"><span class="dashicons dashicons-menu"></span></div>
                                    <div class="rsum-role-icon"><span class="dashicons dashicons-admin-users"></span></div>
                                    <div class="rsum-role-name"><?php echo esc_html( $user->user_login ); ?></div>
                                    <div class="rsum-role-url-wrapper">
                                        <input type="hidden" name="lmsc_rsum_options[user_redirects][<?php echo esc_attr( $index ); ?>][user_id]" value="<?php echo esc_attr( $rule['user_id'] ); ?>">
                                        <input type="url" name="lmsc_rsum_options[user_redirects][<?php echo esc_attr( $index ); ?>][url]" value="<?php echo esc_attr( $rule['url'] ); ?>" class="regular-text" placeholder="https://example.com/dashboard/{{username}}">
                                    </div>
                                    <div class="rsum-toggle">
                                        <label class="rsum-switch">
                                            <input type="checkbox" name="lmsc_rsum_options[user_redirects][<?php echo esc_attr( $index ); ?>][enabled]" value="1" <?php checked( $rule['enabled'] ); ?>>
                                            <span class="rsum-slider"></span>
                                        </label>
                                        <button type="button" class="rsum-remove-adv-rule dashicons dashicons-no-alt"></button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <div class="rsum-adv-add-search">
                        <input type="text" id="rsum-user-search" placeholder="<?php esc_attr_e( 'Search user by name or email...', 'lmscrafter-user-menu-redirects' ); ?>">
                        <div id="rsum-user-results" class="rsum-search-results"></div>
                    </div>
                </div>
            </div>

            <!-- WooCommerce Product Redirects -->
            <div class="rsum-card <?php echo $is_wc_active ? '' : 'rsum-card-disabled'; ?>">
                <div class="rsum-card-header">
                    <div class="icon-wrapper bg-orange">
                        <span class="dashicons dashicons-cart"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e( 'WooCommerce Product Redirects', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'Redirect users if they have purchased specific products.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body">
                    <?php if ( ! $is_wc_active ) : ?>
                        <div class="rsum-notice-info">
                            <p><?php esc_html_e( 'WooCommerce is not active. Install it to use product-based redirects.', 'lmscrafter-user-menu-redirects' ); ?></p>
                        </div>
                    <?php else : ?>
                        <div class="rsum-adv-list" id="rsum-wc-redirects">
                            <?php foreach ( $wc_product_redirects as $index => $rule ) : 
                                $product = wc_get_product( $rule['product_id'] );
                                if ( ! $product ) continue;
                                ?>
                                <div class="rsum-role-row">
                                    <div class="rsum-drag-handle"><span class="dashicons dashicons-menu"></span></div>
                                    <div class="rsum-role-icon"><span class="dashicons dashicons-cart"></span></div>
                                    <div class="rsum-role-name"><?php echo esc_html( $product->get_name() ); ?></div>
                                    <div class="rsum-role-url-wrapper">
                                        <input type="hidden" name="lmsc_rsum_options[wc_product_redirects][<?php echo esc_attr( $index ); ?>][product_id]" value="<?php echo esc_attr( $rule['product_id'] ); ?>">
                                        <input type="url" name="lmsc_rsum_options[wc_product_redirects][<?php echo esc_attr( $index ); ?>][url]" value="<?php echo esc_attr( $rule['url'] ); ?>" class="regular-text" placeholder="https://example.com/thank-you/{{username}}">
                                    </div>
                                    <div class="rsum-toggle">
                                        <label class="rsum-switch">
                                            <input type="checkbox" name="lmsc_rsum_options[wc_product_redirects][<?php echo esc_attr( $index ); ?>][enabled]" value="1" <?php checked( $rule['enabled'] ); ?>>
                                            <span class="rsum-slider"></span>
                                        </label>
                                        <button type="button" class="rsum-remove-adv-rule dashicons dashicons-no-alt"></button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="rsum-adv-add-search">
                            <input type="text" id="rsum-product-search" placeholder="<?php esc_attr_e( 'Search products...', 'lmscrafter-user-menu-redirects' ); ?>">
                            <div id="rsum-product-results" class="rsum-search-results"></div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- LMS Course Redirects -->
            <div class="rsum-card <?php echo ( $is_ld_active || $is_llms_active ) ? '' : 'rsum-card-disabled'; ?>">
                <div class="rsum-card-header">
                    <div class="icon-wrapper bg-green">
                        <span class="dashicons dashicons-welcome-learn-more"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e( 'LMS Course & Group Redirects', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'Redirect students based on their enrolled LearnDash, LifterLMS, or TutorLMS courses, or LearnDash group membership.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body">
                    <?php if ( ! $is_ld_active && ! $is_llms_active && ! $is_tutor_active ) : ?>
                        <div class="rsum-notice-info">
                            <p><?php esc_html_e( 'No supported LMS found. Supports LearnDash, LifterLMS, and TutorLMS.', 'lmscrafter-user-menu-redirects' ); ?></p>
                        </div>
                    <?php else : ?>
                        <!-- LearnDash -->
                        <?php if ( $is_ld_active ) : ?>
                            <h4>LearnDash</h4>
                            <div class="rsum-adv-list" id="rsum-ld-redirects">
                                <?php foreach ( $learndash_redirects as $index => $rule ) : ?>
                                    <div class="rsum-role-row">
                                        <div class="rsum-drag-handle"><span class="dashicons dashicons-menu"></span></div>
                                        <div class="rsum-role-icon"><span class="dashicons dashicons-welcome-learn-more"></span></div>
                                        <div class="rsum-role-name"><?php echo esc_html( get_the_title( $rule['course_id'] ) ); ?></div>
                                        <div class="rsum-role-url-wrapper">
                                            <input type="hidden" name="lmsc_rsum_options[learndash_redirects][<?php echo esc_attr( $index ); ?>][course_id]" value="<?php echo esc_attr( $rule['course_id'] ); ?>">
                                            <input type="url" name="lmsc_rsum_options[learndash_redirects][<?php echo esc_attr( $index ); ?>][url]" value="<?php echo esc_attr( $rule['url'] ); ?>" class="regular-text" placeholder="https://example.com/course/{{username}}">
                                        </div>
                                        <div class="rsum-toggle">
                                            <label class="rsum-switch">
                                                <input type="checkbox" name="lmsc_rsum_options[learndash_redirects][<?php echo esc_attr( $index ); ?>][enabled]" value="1" <?php checked( $rule['enabled'] ); ?>>
                                                <span class="rsum-slider"></span>
                                            </label>
                                            <button type="button" class="rsum-remove-adv-rule dashicons dashicons-no-alt"></button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="rsum-adv-add-search">
                                <input type="text" id="rsum-ld-course-search" placeholder="<?php esc_attr_e( 'Search LearnDash courses...', 'lmscrafter-user-menu-redirects' ); ?>">
                                <div id="rsum-ld-results" class="rsum-search-results"></div>
                            </div>
                        <?php endif; ?>

                        <!-- LifterLMS -->
                        <?php if ( $is_llms_active ) : ?>
                            <h4 style="margin-top:20px;">LifterLMS</h4>
                            <div class="rsum-adv-list" id="rsum-llms-redirects">
                                <?php foreach ( $lifterlms_redirects as $index => $rule ) : ?>
                                    <div class="rsum-role-row">
                                        <div class="rsum-drag-handle"><span class="dashicons dashicons-menu"></span></div>
                                        <div class="rsum-role-icon"><span class="dashicons dashicons-welcome-learn-more"></span></div>
                                        <div class="rsum-role-name"><?php echo esc_html( get_the_title( $rule['course_id'] ) ); ?></div>
                                        <div class="rsum-role-url-wrapper">
                                            <input type="hidden" name="lmsc_rsum_options[lifterlms_redirects][<?php echo esc_attr( $index ); ?>][course_id]" value="<?php echo esc_attr( $rule['course_id'] ); ?>">
                                            <input type="url" name="lmsc_rsum_options[lifterlms_redirects][<?php echo esc_attr( $index ); ?>][url]" value="<?php echo esc_attr( $rule['url'] ); ?>" class="regular-text" placeholder="https://example.com/course/{{username}}">
                                        </div>
                                        <div class="rsum-toggle">
                                            <label class="rsum-switch">
                                                <input type="checkbox" name="lmsc_rsum_options[lifterlms_redirects][<?php echo esc_attr( $index ); ?>][enabled]" value="1" <?php checked( $rule['enabled'] ); ?>>
                                                <span class="rsum-slider"></span>
                                            </label>
                                            <button type="button" class="rsum-remove-adv-rule dashicons dashicons-no-alt"></button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="rsum-adv-add-search">
                                <input type="text" id="rsum-llms-course-search" placeholder="<?php esc_attr_e( 'Search LifterLMS courses...', 'lmscrafter-user-menu-redirects' ); ?>">
                                <div id="rsum-llms-results" class="rsum-search-results"></div>
                            </div>
                        <?php endif; ?>

                        <!-- TutorLMS -->
                        <?php if ( $is_tutor_active ) : ?>
                            <h4 style="margin-top:20px;">TutorLMS</h4>
                            <div class="rsum-adv-list" id="rsum-tutor-redirects">
                                <?php foreach ( $tutorlms_redirects as $index => $rule ) : ?>
                                    <div class="rsum-role-row">
                                        <div class="rsum-drag-handle"><span class="dashicons dashicons-menu"></span></div>
                                        <div class="rsum-role-icon"><span class="dashicons dashicons-welcome-learn-more"></span></div>
                                        <div class="rsum-role-name"><?php echo esc_html( get_the_title( $rule['course_id'] ) ); ?></div>
                                        <div class="rsum-role-url-wrapper">
                                            <input type="hidden" name="lmsc_rsum_options[tutorlms_redirects][<?php echo esc_attr( $index ); ?>][course_id]" value="<?php echo esc_attr( $rule['course_id'] ); ?>">
                                            <input type="url" name="lmsc_rsum_options[tutorlms_redirects][<?php echo esc_attr( $index ); ?>][url]" value="<?php echo esc_attr( $rule['url'] ); ?>" class="regular-text" placeholder="https://example.com/course/{{username}}">
                                        </div>
                                        <div class="rsum-toggle">
                                            <label class="rsum-switch">
                                                <input type="checkbox" name="lmsc_rsum_options[tutorlms_redirects][<?php echo esc_attr( $index ); ?>][enabled]" value="1" <?php checked( $rule['enabled'] ); ?>>
                                                <span class="rsum-slider"></span>
                                            </label>
                                            <button type="button" class="rsum-remove-adv-rule dashicons dashicons-no-alt"></button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="rsum-adv-add-search">
                                <input type="text" id="rsum-tutor-course-search" placeholder="<?php esc_attr_e( 'Search TutorLMS courses...', 'lmscrafter-user-menu-redirects' ); ?>">
                                <div id="rsum-tutor-results" class="rsum-search-results"></div>
                            </div>
                        <?php endif; ?>

                        <!-- LearnDash Groups -->
                        <?php if ( $is_ld_active ) : ?>
                            <h4 style="margin-top:20px;">LearnDash Groups</h4>
                            <div class="rsum-adv-list" id="rsum-ld-group-redirects">
                                <?php foreach ( $learndash_group_redirects as $index => $rule ) : ?>
                                    <div class="rsum-role-row">
                                        <div class="rsum-drag-handle"><span class="dashicons dashicons-menu"></span></div>
                                        <div class="rsum-role-icon"><span class="dashicons dashicons-groups"></span></div>
                                        <div class="rsum-role-name"><?php echo esc_html( get_the_title( $rule['group_id'] ) ); ?></div>
                                        <div class="rsum-role-url-wrapper">
                                            <input type="hidden" name="lmsc_rsum_options[learndash_group_redirects][<?php echo esc_attr( $index ); ?>][group_id]" value="<?php echo esc_attr( $rule['group_id'] ); ?>">
                                            <input type="url" name="lmsc_rsum_options[learndash_group_redirects][<?php echo esc_attr( $index ); ?>][url]" value="<?php echo esc_attr( $rule['url'] ); ?>" class="regular-text" placeholder="https://example.com/group/{{username}}">
                                        </div>
                                        <div class="rsum-toggle">
                                            <label class="rsum-switch">
                                                <input type="checkbox" name="lmsc_rsum_options[learndash_group_redirects][<?php echo esc_attr( $index ); ?>][enabled]" value="1" <?php checked( $rule['enabled'] ); ?>>
                                                <span class="rsum-slider"></span>
                                            </label>
                                            <button type="button" class="rsum-remove-adv-rule dashicons dashicons-no-alt"></button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="rsum-adv-add-search">
                                <input type="text" id="rsum-ld-group-search" placeholder="<?php esc_attr_e( 'Search LearnDash groups...', 'lmscrafter-user-menu-redirects' ); ?>">
                                <div id="rsum-ld-group-results" class="rsum-search-results"></div>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
    }
    /**
     * Render membership redirects tab.
     *
     * @since  3.2.0
     * @access private
     * @return void
     */
    private function render_membership_redirects_tab(): void {
        $stored_redirects = $this->options['membership_redirects'] ?? [];
        
        // Detect active plugins
        $plugins = [
            'memberpress' => [
                'name'      => 'MemberPress',
                'active'    => defined( 'MEPR_VERSION' ),
                'icon'      => 'dashicons-id-alt',
                'color'     => '#2563eb',
                'bg'        => 'linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%)',
            ],
            'wc_memberships' => [
                'name'      => 'WooCommerce Memberships',
                'active'    => class_exists( 'WC_Memberships' ),
                'icon'      => 'dashicons-cart',
                'color'     => '#9333ea',
                'bg'        => 'linear-gradient(135deg, #faf5ff 0%, #f3e8ff 100%)',
            ],
            'pmpro' => [
                'name'      => 'Paid Memberships Pro',
                'active'    => defined( 'PMPRO_VERSION' ),
                'icon'      => 'dashicons-shield',
                'color'     => '#ea580c',
                'bg'        => 'linear-gradient(135deg, #fff7ed 0%, #fed7aa 100%)',
            ],
        ];

        // Fetch levels for active plugins
        $plugin_data = [];

        if ( $plugins['memberpress']['active'] && class_exists( 'MeprProduct' ) ) {
            try {
                $products = \MeprProduct::get_all();
                $plugin_data['memberpress'] = [];
                foreach ( $products as $product ) {
                    $plugin_data['memberpress'][ $product->ID ] = $product->post_title;
                }
            } catch ( \Throwable $e ) {
                $plugin_data['memberpress'] = [];
            }
        }

        if ( $plugins['wc_memberships']['active'] && function_exists( 'wc_memberships_get_membership_plans' ) ) {
            try {
                $plans = wc_memberships_get_membership_plans();
                $plugin_data['wc_memberships'] = [];
                foreach ( $plans as $plan ) {
                    $plugin_data['wc_memberships'][ $plan->get_id() ] = $plan->get_name();
                }
            } catch ( \Throwable $e ) {
                $plugin_data['wc_memberships'] = [];
            }
        }

        if ( $plugins['pmpro']['active'] && function_exists( 'pmpro_getAllLevels' ) ) {
            try {
                $levels = pmpro_getAllLevels( true, true );
                $plugin_data['pmpro'] = [];
                foreach ( $levels as $level ) {
                    $plugin_data['pmpro'][ $level->id ] = $level->name;
                }
            } catch ( \Throwable $e ) {
                $plugin_data['pmpro'] = [];
            }
        }

        ?>
        <div class="rsum-section-grid">

            <!-- Priority Info Banner -->
            <div style="display: flex; align-items: center; gap: 12px; padding: 14px 18px; background: linear-gradient(135deg, #eff6ff 0%, #e0f2fe 100%); border-radius: 12px; border: 1px solid #bfdbfe; margin-bottom: 4px;">
                <span class="dashicons dashicons-info-outline" style="color: #2563eb; font-size: 20px; width: 20px; height: 20px; flex-shrink: 0;"></span>
                <div>
                    <strong style="color: #1e40af; font-size: 13px;"><?php esc_html_e( 'Redirect Priority:', 'lmscrafter-user-menu-redirects' ); ?></strong>
                    <span style="color: #475569; font-size: 13px;">
                        <?php esc_html_e( 'Individual User → First Login → WooCommerce Product → LMS Course → Membership → Role → Global', 'lmscrafter-user-menu-redirects' ); ?>
                    </span>
                </div>
            </div>

            <?php 
            $has_active = false;
            foreach ( $plugins as $slug => $info ) : 
                if ( ! $info['active'] ) continue;
                $has_active = true;
                $levels = $plugin_data[ $slug ] ?? [];
                ?>
                <!-- <?php echo esc_html( $info['name'] ); ?> Card -->
                <div class="rsum-card">
                    <div class="rsum-card-header" style="border-left: 4px solid <?php echo esc_attr( $info['color'] ); ?>;">
                        <div class="icon-wrapper" style="background: <?php echo esc_attr( $info['color'] ); ?>;">
                            <span class="dashicons <?php echo esc_attr( $info['icon'] ); ?>"></span>
                        </div>
                        <div>
                            <h3><?php echo esc_html( $info['name'] ); ?></h3>
                            <p><?php 
                                printf(
                                    /* translators: %d: number of membership levels found */
                                    esc_html__( '%d membership level(s) detected. Set a redirect URL for each level below.', 'lmscrafter-user-menu-redirects' ),
                                    count( $levels )
                                ); 
                            ?></p>
                        </div>
                    </div>
                    <div class="rsum-card-body" style="padding: 0;">
                        <?php if ( empty( $levels ) ) : ?>
                            <div style="padding: 24px; text-align: center; color: #94a3b8;">
                                <span class="dashicons dashicons-info-outline" style="font-size: 24px; width: 24px; height: 24px; margin-bottom: 8px; display: block;"></span>
                                <?php esc_html_e( 'No membership levels found. Create a membership product to set up redirects.', 'lmscrafter-user-menu-redirects' ); ?>
                            </div>
                        <?php else : ?>
                            <!-- Column headers -->
                            <div style="display: flex; align-items: center; padding: 10px 20px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: #94a3b8;">
                                <div style="width: 44px; flex-shrink: 0;"></div>
                                <div style="min-width: 180px; flex-shrink: 0;"><?php esc_html_e( 'Membership Level', 'lmscrafter-user-menu-redirects' ); ?></div>
                                <div style="flex: 1;"><?php esc_html_e( 'Login Redirect URL', 'lmscrafter-user-menu-redirects' ); ?></div>
                                <div style="width: 70px; text-align: center; flex-shrink: 0;"><?php esc_html_e( 'Active', 'lmscrafter-user-menu-redirects' ); ?></div>
                            </div>
                            <div class="rsum-role-list">
                                <?php foreach ( $levels as $id => $label ) : 
                                    $rule = $stored_redirects[ $slug ][ $id ] ?? [ 'url' => '', 'enabled' => false ];
                                    // Handle legacy string values
                                    if ( is_string( $rule ) ) {
                                        $rule = [ 'url' => $rule, 'enabled' => ! empty( $rule ) ];
                                    }
                                    $is_enabled = ! empty( $rule['enabled'] );
                                    ?>
                                    <div class="rsum-role-row <?php echo $is_enabled ? '' : 'disabled'; ?>">
                                        <div class="rsum-role-icon" style="background: <?php echo esc_attr( $info['color'] ); ?>12; color: <?php echo esc_attr( $info['color'] ); ?>;">
                                            <span class="dashicons <?php echo esc_attr( $info['icon'] ); ?>"></span>
                                        </div>
                                        <div class="rsum-role-name"><?php echo esc_html( $label ); ?></div>
                                        <div class="rsum-role-url-wrapper">
                                            <input type="url" 
                                                   name="lmsc_rsum_options[membership_redirects][<?php echo esc_attr( $slug ); ?>][<?php echo esc_attr( $id ); ?>][url]" 
                                                   value="<?php echo esc_attr( $rule['url'] ?? '' ); ?>" 
                                                   placeholder="<?php esc_attr_e( 'https://example.com/welcome/{{username}}', 'lmscrafter-user-menu-redirects' ); ?>" 
                                                   class="regular-text" />
                                        </div>
                                        <div class="rsum-toggle">
                                            <label class="rsum-switch">
                                                <input type="checkbox" name="lmsc_rsum_options[membership_redirects][<?php echo esc_attr( $slug ); ?>][<?php echo esc_attr( $id ); ?>][enabled]" value="1" <?php checked( $is_enabled ); ?> class="rsum-role-toggle">
                                                <span class="rsum-slider"></span>
                                            </label>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; 

            if ( ! $has_active ) : ?>
                <div class="rsum-card">
                    <div class="rsum-card-body">
                        <div style="padding: 48px; text-align: center; background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); border-radius: 12px; border: 2px dashed #cbd5e1;">
                            <span class="dashicons dashicons-plugins-checked" style="font-size: 56px; width: 56px; height: 56px; color: #94a3b8; margin-bottom: 20px; display: block;"></span>
                            <h3 style="margin: 0 0 8px 0; color: #334155; font-size: 18px; font-weight: 600;"><?php esc_html_e( 'No Membership Plugin Detected', 'lmscrafter-user-menu-redirects' ); ?></h3>
                            <p style="margin: 0 0 20px 0; color: #64748b; font-size: 14px; max-width: 480px; margin-left: auto; margin-right: auto;">
                                <?php esc_html_e( 'Install and activate one of the supported membership plugins to set up membership-based login redirects.', 'lmscrafter-user-menu-redirects' ); ?>
                            </p>
                            <div style="display: flex; justify-content: center; gap: 24px; flex-wrap: wrap;">
                                <?php foreach ( $plugins as $info ) : ?>
                                    <div style="display: flex; align-items: center; gap: 8px; padding: 8px 16px; background: white; border-radius: 8px; border: 1px solid #e2e8f0;">
                                        <span class="dashicons <?php echo esc_attr( $info['icon'] ); ?>" style="color: <?php echo esc_attr( $info['color'] ); ?>; font-size: 16px; width: 16px; height: 16px;"></span>
                                        <span style="font-size: 13px; color: #475569; font-weight: 500;"><?php echo esc_html( $info['name'] ); ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

        </div>
        <?php
    }

private function render_analytics_tab(): void {
        $analytics = new LMSC_RSUM_Analytics();
        $stats = $analytics->get_dashboard_stats();

        // Pagination
        $per_page     = 20;
        $current_page = isset( $_GET['apage'] ) ? max( 1, absint( $_GET['apage'] ) ) : 1; // phpcs:ignore
        $paged_data   = $analytics->get_users_stats_paged( $current_page, $per_page );
        $users_stats  = $paged_data['users'];
        $total_users_tracked = $paged_data['total'];
        $total_pages  = $paged_data['pages'];
        ?>
        <div class="rsum-section-grid">

            <?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            if ( isset( $_GET['cleared'] ) && '1' === $_GET['cleared'] ) : ?>
                <div style="display: flex; align-items: center; gap: 12px; padding: 14px 18px; background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%); border-radius: 12px; border: 1px solid #86efac; margin-bottom: 4px; grid-column: 1 / -1;">
                    <span class="dashicons dashicons-yes-alt" style="color: #16a34a; font-size: 20px; width: 20px; height: 20px; flex-shrink: 0;"></span>
                    <strong style="color: #166534; font-size: 13px;"><?php esc_html_e( 'All analytics data has been cleared successfully.', 'lmscrafter-user-menu-redirects' ); ?></strong>
                </div>
            <?php endif; ?>

            <!-- Overview Stats -->
            <div class="rsum-card">
                <div class="rsum-card-header">
                    <div class="icon-wrapper bg-purple">
                        <span class="dashicons dashicons-chart-bar"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e( 'Login Analytics Overview', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'Summary of user login activity across your site.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 16px; margin-bottom: 20px;">
                        <div style="background: linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%); padding: 20px; border-radius: 12px; text-align: center;">
                            <span style="font-size: 32px; font-weight: 700; color: #3730a3; display: block;"><?php echo esc_html( number_format_i18n( $stats['total_users'] ) ); ?></span>
                            <span style="font-size: 12px; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px;"><?php esc_html_e( 'Total Users', 'lmscrafter-user-menu-redirects' ); ?></span>
                        </div>
                        <div style="background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%); padding: 20px; border-radius: 12px; text-align: center;">
                            <span style="font-size: 32px; font-weight: 700; color: #334155; display: block;"><?php echo esc_html( number_format_i18n( $stats['total_logins'] ) ); ?></span>
                            <span style="font-size: 12px; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px;"><?php esc_html_e( 'Total Logins', 'lmscrafter-user-menu-redirects' ); ?></span>
                        </div>
                        <div style="background: linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%); padding: 20px; border-radius: 12px; text-align: center;">
                            <span style="font-size: 32px; font-weight: 700; color: #3730a3; display: block;"><?php echo esc_html( number_format_i18n( $stats['logged_today'] ) ); ?></span>
                            <span style="font-size: 12px; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px;"><?php esc_html_e( 'Today', 'lmscrafter-user-menu-redirects' ); ?></span>
                        </div>
                        <div style="background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%); padding: 20px; border-radius: 12px; text-align: center;">
                            <span style="font-size: 32px; font-weight: 700; color: #334155; display: block;"><?php echo esc_html( number_format_i18n( $stats['logged_week'] ) ); ?></span>
                            <span style="font-size: 12px; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px;"><?php esc_html_e( 'This Week', 'lmscrafter-user-menu-redirects' ); ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- User Login Statistics Table -->
            <div class="rsum-card">
                <div class="rsum-card-header">
                    <div class="icon-wrapper bg-green">
                        <span class="dashicons dashicons-groups"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e( 'User Login Statistics', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'Detailed login history for each user. Data tracked from plugin activation.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body" style="padding: 0;">
                    <div style="overflow-x: auto;">
                        <table class="widefat striped" style="margin: 0; border-radius: 0 0 8px 8px;">
                            <thead>
                                <tr>
                                    <th style="padding: 12px 16px;"><?php esc_html_e( 'User', 'lmscrafter-user-menu-redirects' ); ?></th>
                                    <th style="padding: 12px 16px;"><?php esc_html_e( 'Email', 'lmscrafter-user-menu-redirects' ); ?></th>
                                    <th style="padding: 12px 16px; text-align: center;"><?php esc_html_e( 'Total Logins', 'lmscrafter-user-menu-redirects' ); ?></th>
                                    <th style="padding: 12px 16px;"><?php esc_html_e( 'Last Login', 'lmscrafter-user-menu-redirects' ); ?></th>
                                    <th style="padding: 12px 16px;"><?php esc_html_e( 'First Tracked', 'lmscrafter-user-menu-redirects' ); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ( empty( $users_stats ) ) : ?>
                                    <tr>
                                        <td colspan="5" style="text-align: center; padding: 60px 40px;">
                                            <div style="width: 64px; height: 64px; margin: 0 auto 16px; background: linear-gradient(135deg, #e0e7ff, #c7d2fe); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                                <span class="dashicons dashicons-chart-line" style="font-size: 28px; width: 28px; height: 28px; color: #6366f1;"></span>
                                            </div>
                                            <p style="margin: 0 0 6px; font-size: 16px; font-weight: 600; color: #334155;"><?php esc_html_e( 'No login activity yet', 'lmscrafter-user-menu-redirects' ); ?></p>
                                            <p style="margin: 0; color: #64748b; font-size: 13px;"><?php esc_html_e( 'User login statistics will appear here automatically once users start logging in.', 'lmscrafter-user-menu-redirects' ); ?></p>
                                        </td>
                                    </tr>
                                <?php else : ?>
                                    <?php foreach ( $users_stats as $user ) : ?>
                                        <tr>
                                            <td style="padding: 12px 16px;">
                                                <div style="display: flex; align-items: center; gap: 10px;">
                                                    <?php echo get_avatar( $user['id'], 32, '', '', [ 'style' => 'border-radius: 50%;' ] ); ?>
                                                    <div>
                                                        <strong><?php echo esc_html( $user['display_name'] ?: $user['username'] ); ?></strong>
                                                        <br><small style="color: #64748b;">@<?php echo esc_html( $user['username'] ); ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td style="padding: 12px 16px;">
                                                <a href="mailto:<?php echo esc_attr( $user['email'] ); ?>"><?php echo esc_html( $user['email'] ); ?></a>
                                            </td>
                                            <td style="padding: 12px 16px; text-align: center;">
                                                <?php if ( $user['login_count'] > 0 ) : ?>
                                                    <span style="background: #dcfce7; color: #166534; padding: 4px 12px; border-radius: 12px; font-weight: 600; font-size: 13px;">
                                                        <?php echo esc_html( number_format_i18n( $user['login_count'] ) ); ?>
                                                    </span>
                                                <?php else : ?>
                                                    <span style="color: #94a3b8;">·</span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="padding: 12px 16px;">
                                                <?php if ( $user['last_login'] ) : ?>
                                                    <span title="<?php echo esc_attr( gmdate( 'Y-m-d H:i:s', $user['last_login'] ) ); ?>">
                                                        <?php echo esc_html( LMSC_RSUM_Analytics::human_time_diff( $user['last_login'] ) ); ?>
                                                    </span>
                                                <?php else : ?>
                                                    <span style="color: #94a3b8;"><?php esc_html_e( 'Never', 'lmscrafter-user-menu-redirects' ); ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="padding: 12px 16px;">
                                                <?php if ( $user['first_login'] ) : ?>
                                                    <?php echo esc_html( date_i18n( get_option( 'date_format' ), $user['first_login'] ) ); ?>
                                                <?php else : ?>
                                                    <span style="color: #94a3b8;">·</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <?php if ( $total_pages > 1 ) : ?>
                <div style="padding: 12px 16px; display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #e2e8f0;">
                    <span style="color: #64748b; font-size: 13px;">
                        <?php
                        printf(
                            /* translators: 1: total users with login data */
                            esc_html__( '%s users with login data', 'lmscrafter-user-menu-redirects' ),
                            '<strong>' . esc_html( number_format_i18n( $total_users_tracked ) ) . '</strong>'
                        );
                        ?>
                    </span>
                    <div style="display: flex; align-items: center; gap: 4px;">
                        <?php
                        $base_url = admin_url( 'options-general.php?page=rsum-settings&tab=analytics' );
                        $prev_disabled = $current_page <= 1;
                        $next_disabled = $current_page >= $total_pages;
                        ?>
                        <a href="<?php echo esc_url( add_query_arg( 'apage', 1, $base_url ) ); ?>"
                           class="button" style="padding: 0 8px; min-width: 30px;<?php echo $prev_disabled ? ' pointer-events: none; opacity: 0.4;' : ''; ?>">&laquo;</a>
                        <a href="<?php echo esc_url( add_query_arg( 'apage', max( 1, $current_page - 1 ), $base_url ) ); ?>"
                           class="button" style="padding: 0 8px; min-width: 30px;<?php echo $prev_disabled ? ' pointer-events: none; opacity: 0.4;' : ''; ?>">&lsaquo;</a>
                        <span style="padding: 0 10px; font-size: 13px; color: #475569;">
                            <?php
                            printf(
                                /* translators: 1: current page, 2: total pages */
                                esc_html__( 'Page %1$s of %2$s', 'lmscrafter-user-menu-redirects' ),
                                esc_html( $current_page ),
                                esc_html( $total_pages )
                            );
                            ?>
                        </span>
                        <a href="<?php echo esc_url( add_query_arg( 'apage', min( $total_pages, $current_page + 1 ), $base_url ) ); ?>"
                           class="button" style="padding: 0 8px; min-width: 30px;<?php echo $next_disabled ? ' pointer-events: none; opacity: 0.4;' : ''; ?>">&rsaquo;</a>
                        <a href="<?php echo esc_url( add_query_arg( 'apage', $total_pages, $base_url ) ); ?>"
                           class="button" style="padding: 0 8px; min-width: 30px;<?php echo $next_disabled ? ' pointer-events: none; opacity: 0.4;' : ''; ?>">&raquo;</a>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Info Box -->
            <div class="rsum-card">
                <div class="rsum-card-header">
                    <div class="icon-wrapper bg-blue">
                        <span class="dashicons dashicons-info"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e( 'About Analytics', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'How login tracking works.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body">
                    <ul style="margin: 0; padding-left: 20px; color: #475569;">
                        <li><?php esc_html_e( 'Login data is tracked automatically when users log in.', 'lmscrafter-user-menu-redirects' ); ?></li>
                        <li><?php esc_html_e( 'Historical data starts from when this feature was activated.', 'lmscrafter-user-menu-redirects' ); ?></li>
                        <li><?php esc_html_e( 'A dashboard widget is also available on your WordPress Dashboard.', 'lmscrafter-user-menu-redirects' ); ?></li>
                        <li><?php esc_html_e( 'All data is stored in user meta and deleted when the plugin is uninstalled.', 'lmscrafter-user-menu-redirects' ); ?></li>
                    </ul>
                </div>
            </div>

            <!-- Clear Analytics Data -->
            <div class="rsum-card" style="grid-column: 1 / -1;">
                <div class="rsum-card-header">
                    <div class="icon-wrapper bg-red">
                        <span class="dashicons dashicons-trash"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e( 'Clear Analytics Data', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'Remove all login tracking data from the database.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body">
                    <p><?php esc_html_e( 'This will permanently delete all login counts, last login timestamps, and first login records for every user. This action cannot be undone.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    <?php
                    $clear_url = wp_nonce_url(
                        admin_url( 'options-general.php?page=rsum-settings&tab=analytics&action=clear_analytics' ),
                        'lmsc_rsum_clear_analytics'
                    );
                    ?>
                    <a href="<?php echo esc_url( $clear_url ); ?>" class="button" style="color: #d63638; border-color: #d63638;" onclick="return confirm('<?php echo esc_js( __( 'Are you sure you want to clear ALL analytics data? This cannot be undone.', 'lmscrafter-user-menu-redirects' ) ); ?>');">
                        <?php esc_html_e( 'Clear All Analytics Data', 'lmscrafter-user-menu-redirects' ); ?>
                    </a>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render the Settings Health Score card.
     *
     * Gamified configuration score that shows users what's set up
     * and what actions they can take to complete their setup.
     *
     * @since  4.0.0
     * @access private
     * @return void
     */
    private function render_health_score_card(): void {
        $checks = [];
        $score  = 0;
        $total  = 0;

        // 1. Login redirect configured
        $total += 15;
        $has_login_redirect = ! empty( $this->options['login_redirect'] )
            || ( $this->options['login_redirect_type'] ?? '' ) === 'home'
            || ( $this->options['login_redirect_type'] ?? '' ) === 'referrer';
        if ( $has_login_redirect ) {
            $score += 15;
        }
        $checks[] = [
            'label'  => __( 'Login redirect configured', 'lmscrafter-user-menu-redirects' ),
            'done'   => $has_login_redirect,
            'points' => 15,
            'link'   => admin_url( 'options-general.php?page=rsum-settings&tab=redirect-engine' ),
            'action' => __( 'Set up →', 'lmscrafter-user-menu-redirects' ),
        ];

        // 2. Logout redirect configured
        $total += 15;
        $has_logout_redirect = ! empty( $this->options['logout_redirect'] )
            || ( $this->options['logout_redirect_type'] ?? '' ) === 'home'
            || ( $this->options['logout_redirect_type'] ?? '' ) === 'login';
        if ( $has_logout_redirect ) {
            $score += 15;
        }
        $checks[] = [
            'label'  => __( 'Logout redirect configured', 'lmscrafter-user-menu-redirects' ),
            'done'   => $has_logout_redirect,
            'points' => 15,
            'link'   => admin_url( 'options-general.php?page=rsum-settings&tab=redirect-engine' ),
            'action' => __( 'Set up →', 'lmscrafter-user-menu-redirects' ),
        ];

        // 3. Menu items added
        $total += 20;
        $menus = wp_get_nav_menus();
        $has_menu_items = false;
        foreach ( $menus as $menu ) {
            $items = wp_get_nav_menu_items( $menu->term_id );
            if ( is_array( $items ) ) {
                foreach ( $items as $item ) {
                    if ( strpos( $item->url ?? '', '#rsum' ) !== false ) {
                        $has_menu_items = true;
                        break 2;
                    }
                }
            }
        }
        if ( $has_menu_items ) {
            $score += 20;
        }
        $checks[] = [
            'label'  => __( 'Plugin menu items added to a nav menu', 'lmscrafter-user-menu-redirects' ),
            'done'   => $has_menu_items,
            'points' => 20,
            'link'   => admin_url( 'nav-menus.php' ),
            'action' => __( 'Add items →', 'lmscrafter-user-menu-redirects' ),
        ];

        // 4. Role-based redirect (at least one)
        $total += 15;
        $has_role_redirect = ! empty( $this->options['role_redirects'] );
        if ( $has_role_redirect ) {
            $score += 15;
        }
        $checks[] = [
            'label'  => __( 'At least one role-based redirect rule', 'lmscrafter-user-menu-redirects' ),
            'done'   => $has_role_redirect,
            'points' => 15,
            'link'   => admin_url( 'options-general.php?page=rsum-settings&tab=redirect-engine' ),
            'action' => __( 'Add rule →', 'lmscrafter-user-menu-redirects' ),
        ];

        // 5. Avatar enabled
        $total += 10;
        $avatar_on = ! empty( $this->options['avatar_enabled'] );
        if ( $avatar_on ) {
            $score += 10;
        }
        $checks[] = [
            'label'  => __( 'User avatar display enabled', 'lmscrafter-user-menu-redirects' ),
            'done'   => $avatar_on,
            'points' => 10,
            'link'   => admin_url( 'options-general.php?page=rsum-settings&tab=appearance' ),
            'action' => __( 'Enable →', 'lmscrafter-user-menu-redirects' ),
        ];

        // 6. Admin bar hidden for non-admins
        $total += 10;
        $admin_bar_hidden = ! empty( $this->options['hide_admin_bar_enabled'] ) && ! empty( $this->options['hide_admin_bar_roles'] );
        if ( $admin_bar_hidden ) {
            $score += 10;
        }
        $checks[] = [
            'label'  => __( 'Admin bar hidden for non-admin roles', 'lmscrafter-user-menu-redirects' ),
            'done'   => $admin_bar_hidden,
            'points' => 10,
            'link'   => admin_url( 'options-general.php?page=rsum-settings&tab=appearance' ),
            'action' => __( 'Configure →', 'lmscrafter-user-menu-redirects' ),
        ];

        // 7. First login redirect
        $total += 10;
        $has_first_login = ! empty( $this->options['first_login_redirect'] );
        if ( $has_first_login ) {
            $score += 10;
        }
        $checks[] = [
            'label'  => __( 'First login redirect URL set', 'lmscrafter-user-menu-redirects' ),
            'done'   => $has_first_login,
            'points' => 10,
            'link'   => admin_url( 'options-general.php?page=rsum-settings&tab=redirect-engine' ),
            'action' => __( 'Set URL →', 'lmscrafter-user-menu-redirects' ),
        ];

        // 8. Custom login/register URLs
        $total += 5;
        $has_custom_urls = ! empty( $this->options['login_url'] ) || ! empty( $this->options['register_url'] );
        if ( $has_custom_urls ) {
            $score += 5;
        }
        $checks[] = [
            'label'  => __( 'Custom login or register URLs set', 'lmscrafter-user-menu-redirects' ),
            'done'   => $has_custom_urls,
            'points' => 5,
            'link'   => admin_url( 'options-general.php?page=rsum-settings&tab=general' ),
            'action' => __( 'Set URLs →', 'lmscrafter-user-menu-redirects' ),
        ];

        $percentage = $total > 0 ? round( ( $score / $total ) * 100 ) : 0;

        // Color based on score
        if ( $percentage >= 75 ) {
            $color       = '#16a34a';
            $bg_color    = '#f0fdf4';
            $border      = '#bbf7d0';
            $label       = __( 'Great setup!', 'lmscrafter-user-menu-redirects' );
        } elseif ( $percentage >= 40 ) {
            $color       = '#d97706';
            $bg_color    = '#fffbeb';
            $border      = '#fde68a';
            $label       = __( 'Good start — keep going!', 'lmscrafter-user-menu-redirects' );
        } else {
            $color       = '#dc2626';
            $bg_color    = '#fef2f2';
            $border      = '#fecaca';
            $label       = __( 'Let\'s get you set up!', 'lmscrafter-user-menu-redirects' );
        }
        ?>
        <div class="rsum-card" style="grid-column: 1 / -1; border-left: 4px solid <?php echo esc_attr( $color ); ?>;">
            <div class="rsum-card-header">
                <div class="icon-wrapper" style="background: <?php echo esc_attr( $color ); ?>;">
                    <span class="dashicons dashicons-heart"></span>
                </div>
                <div style="flex: 1;">
                    <h3 style="display: flex; align-items: center; gap: 10px;">
                        <?php esc_html_e( 'Setup Health Score', 'lmscrafter-user-menu-redirects' ); ?>
                        <span style="background: <?php echo esc_attr( $bg_color ); ?>; color: <?php echo esc_attr( $color ); ?>; padding: 2px 12px; border-radius: 20px; font-size: 14px; font-weight: 700; border: 1px solid <?php echo esc_attr( $border ); ?>;">
                            <?php echo esc_html( $percentage ); ?>%
                        </span>
                    </h3>
                    <p><?php echo esc_html( $label ); ?></p>
                </div>
            </div>
            <div class="rsum-card-body">
                <!-- Progress bar -->
                <div style="background: #f1f5f9; border-radius: 10px; height: 10px; margin-bottom: 20px; overflow: hidden;">
                    <div style="background: <?php echo esc_attr( $color ); ?>; height: 100%; border-radius: 10px; width: <?php echo esc_attr( $percentage ); ?>%; transition: width 0.5s ease;"></div>
                </div>

                <!-- Checklist -->
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <?php foreach ( $checks as $check ) : ?>
                        <div style="display: flex; align-items: center; gap: 10px; padding: 10px 14px; background: <?php echo $check['done'] ? '#f0fdf4' : '#fafafa'; ?>; border-radius: 8px; border: 1px solid <?php echo $check['done'] ? '#bbf7d0' : '#e5e7eb'; ?>;">
                            <?php if ( $check['done'] ) : ?>
                                <span style="color: #16a34a; font-size: 18px; line-height: 1;">✓</span>
                            <?php else : ?>
                                <span style="color: #d1d5db; font-size: 18px; line-height: 1;">○</span>
                            <?php endif; ?>
                            <span style="flex: 1; font-size: 13px; color: <?php echo $check['done'] ? '#15803d' : '#374151'; ?>; font-weight: <?php echo $check['done'] ? '500' : '400'; ?>;">
                                <?php echo esc_html( $check['label'] ); ?>
                            </span>
                            <span style="font-size: 11px; color: <?php echo $check['done'] ? '#16a34a' : '#9ca3af'; ?>; font-weight: 600;">
                                +<?php echo esc_html( $check['points'] ); ?>pts
                            </span>
                            <?php if ( ! $check['done'] ) : ?>
                                <a href="<?php echo esc_url( $check['link'] ); ?>" style="font-size: 12px; color: #2271b1; text-decoration: none; font-weight: 600; white-space: nowrap;">
                                    <?php echo esc_html( $check['action'] ); ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render the Help & Docs tab.
     *
     * Plain English, task-oriented documentation right inside the plugin.
     * Organized as "How do I..." questions so users can find answers fast.
     *
     * @since  4.0.0
     * @access private
     * @return void
     */
    private function render_help_tab(): void {
        $sections = [
            [
                'icon'  => 'dashicons-menu',
                'title' => __( 'Adding Menu Items', 'lmscrafter-user-menu-redirects' ),
                'color' => '#2271b1',
                'items' => [
                    [
                        'q' => __( 'How do I add Login / Logout links to my menu?', 'lmscrafter-user-menu-redirects' ),
                        'a' => __( 'Go to <strong>Appearance → Menus</strong>. You\'ll see a box called <strong>"User Menu Links"</strong> on the left side. Check the items you want (Login, Logout, Register, Profile, Avatar, Username) and click <strong>"Add to Menu"</strong>. Save your menu. That\'s it — the plugin handles showing/hiding based on login status automatically.', 'lmscrafter-user-menu-redirects' ),
                    ],
                    [
                        'q' => __( 'How do I show a user\'s avatar in the menu?', 'lmscrafter-user-menu-redirects' ),
                        'a' => __( 'In the same <strong>"User Menu Links"</strong> box, check <strong>"Avatar"</strong> and add it to your menu. The avatar will show the user\'s Gravatar image. You can customize its size, shape, and border in the <strong>Appearance tab</strong> of this plugin\'s settings.', 'lmscrafter-user-menu-redirects' ),
                    ],
                    [
                        'q' => __( 'Can I show the logged-in user\'s name in the menu?', 'lmscrafter-user-menu-redirects' ),
                        'a' => __( 'Yes! Add the <strong>"Username"</strong> item from the "User Menu Links" box. It will display the user\'s name. You can choose the format (Display Name, First Name, Nickname, or Username) in the <strong>Appearance tab</strong>.', 'lmscrafter-user-menu-redirects' ),
                    ],
                ],
            ],
            [
                'icon'  => 'dashicons-hidden',
                'title' => __( 'Controlling Menu Visibility', 'lmscrafter-user-menu-redirects' ),
                'color' => '#7c3aed',
                'items' => [
                    [
                        'q' => __( 'How do I show a menu item only to logged-in users?', 'lmscrafter-user-menu-redirects' ),
                        'a' => __( 'Open <strong>Appearance → Menus</strong>, expand any menu item, and find the <strong>"Visibility"</strong> dropdown. Select <strong>"Logged in users only"</strong>. Save the menu. That item will now be invisible to visitors who aren\'t logged in.', 'lmscrafter-user-menu-redirects' ),
                    ],
                    [
                        'q' => __( 'How do I show a menu item only to specific roles (e.g. Subscribers)?', 'lmscrafter-user-menu-redirects' ),
                        'a' => __( 'In the same Visibility dropdown, choose <strong>"Specific roles only"</strong>. Checkboxes will appear — select the roles you want (e.g. Subscriber, Editor). Only users with those roles will see the item.', 'lmscrafter-user-menu-redirects' ),
                    ],
                    [
                        'q' => __( 'How do I show a menu item only on mobile?', 'lmscrafter-user-menu-redirects' ),
                        'a' => __( 'In the Visibility dropdown, select <strong>"Mobile devices only"</strong>. The item will only appear on phones and tablets. Use <strong>"Desktop only"</strong> for the opposite.', 'lmscrafter-user-menu-redirects' ),
                    ],
                    [
                        'q' => __( 'How do I show a menu item only during specific dates?', 'lmscrafter-user-menu-redirects' ),
                        'a' => __( 'Choose <strong>"Scheduled (date range)"</strong> from the Visibility dropdown. Set the start and/or end dates. The item will only be visible during that window. Great for sales, events, or enrollment periods.', 'lmscrafter-user-menu-redirects' ),
                    ],
                    [
                        'q' => __( 'What is "Users with capability" visibility?', 'lmscrafter-user-menu-redirects' ),
                        'a' => __( 'WordPress capabilities are fine-grained permissions (like "edit_posts" or "manage_woocommerce"). If you use a plugin like User Role Editor to create custom roles, you can show menu items based on a specific capability instead of a role. Just type the capability name in the field.', 'lmscrafter-user-menu-redirects' ),
                    ],
                ],
            ],
            [
                'icon'  => 'dashicons-randomize',
                'title' => __( 'Setting Up Redirects', 'lmscrafter-user-menu-redirects' ),
                'color' => '#6366f1',
                'items' => [
                    [
                        'q' => __( 'How do I redirect users after login?', 'lmscrafter-user-menu-redirects' ),
                        'a' => __( 'Go to the <strong>Redirect Engine tab</strong>. Under "Global Login Redirect", choose a type: <strong>Custom URL</strong> (enter any page), <strong>Home Page</strong>, or <strong>Referrer</strong> (back to the page they were on). Save changes.', 'lmscrafter-user-menu-redirects' ),
                    ],
                    [
                        'q' => __( 'How do I redirect different roles to different pages?', 'lmscrafter-user-menu-redirects' ),
                        'a' => __( 'In the <strong>Redirect Engine tab</strong>, scroll to <strong>"Role-Based Login Redirects"</strong>. Click "Add Rule", pick a role (e.g. Subscriber), enter the URL, and enable the toggle. You can add as many rules as you need — one per role.', 'lmscrafter-user-menu-redirects' ),
                    ],
                    [
                        'q' => __( 'What is "First Login Redirect"?', 'lmscrafter-user-menu-redirects' ),
                        'a' => __( 'This fires <strong>only once</strong> — the very first time a user logs in after registration. Great for onboarding: send new users to a welcome page, tutorial, or profile setup. After their first login, they\'ll get the normal redirect.', 'lmscrafter-user-menu-redirects' ),
                    ],
                    [
                        'q' => __( 'How does the priority system work?', 'lmscrafter-user-menu-redirects' ),
                        'a' => __( 'The redirect engine checks rules in order of specificity: <strong>Individual User → First Login → WooCommerce → LMS → Membership → Role → Global</strong>. The first match wins. So if a user has both a personal redirect and a role redirect, the personal one takes priority.', 'lmscrafter-user-menu-redirects' ),
                    ],
                    [
                        'q' => __( 'Can I see which redirect rule fired for a user?', 'lmscrafter-user-menu-redirects' ),
                        'a' => __( 'Yes! Two ways: The <strong>Redirect Test tool</strong> (in the Tools tab) lets you simulate a user\'s login. The <strong>Redirect Log tab</strong> shows every real redirect that fires — with the user, rule, and destination.', 'lmscrafter-user-menu-redirects' ),
                    ],
                ],
            ],
            [
                'icon'  => 'dashicons-lock',
                'title' => __( 'Security & Access Control', 'lmscrafter-user-menu-redirects' ),
                'color' => '#dc2626',
                'items' => [
                    [
                        'q' => __( 'How do I block users from accessing /wp-admin/?', 'lmscrafter-user-menu-redirects' ),
                        'a' => __( 'Go to the <strong>Appearance tab</strong> and find <strong>"Restrict WP Admin Access"</strong>. Enable it, select the roles you want to block (e.g. Subscriber, Customer), and optionally set a redirect URL. Administrators are never restricted. AJAX requests are always allowed so frontend plugins keep working.', 'lmscrafter-user-menu-redirects' ),
                    ],
                    [
                        'q' => __( 'How do I hide the admin bar for subscribers?', 'lmscrafter-user-menu-redirects' ),
                        'a' => __( 'In the <strong>Appearance tab</strong>, enable <strong>"Hide Admin Bar by Role"</strong> and check the roles you want (e.g. Subscriber). The black admin toolbar will no longer show on the frontend for those users.', 'lmscrafter-user-menu-redirects' ),
                    ],
                ],
            ],
            [
                'icon'  => 'dashicons-admin-customizer',
                'title' => __( 'Appearance & Styling', 'lmscrafter-user-menu-redirects' ),
                'color' => '#0891b2',
                'items' => [
                    [
                        'q' => __( 'Where do I customize the avatar look?', 'lmscrafter-user-menu-redirects' ),
                        'a' => __( 'The <strong>Appearance tab</strong> has all avatar settings: size (24-64px), shape (circle, rounded, square), border color, gradient borders, shadow, and hover effects. Changes apply instantly to all menus using the Avatar item.', 'lmscrafter-user-menu-redirects' ),
                    ],
                    [
                        'q' => __( 'How do I set custom Login or Register page URLs?', 'lmscrafter-user-menu-redirects' ),
                        'a' => __( 'Go to the <strong>General tab</strong>. Enter your custom URLs in the "Custom URLs" section. If you use a plugin like WooCommerce or MemberPress that provides its own login page, enter that URL there.', 'lmscrafter-user-menu-redirects' ),
                    ],
                ],
            ],
            [
                'icon'  => 'dashicons-chart-bar',
                'title' => __( 'Analytics & Logs', 'lmscrafter-user-menu-redirects' ),
                'color' => '#059669',
                'items' => [
                    [
                        'q' => __( 'Where can I see login stats?', 'lmscrafter-user-menu-redirects' ),
                        'a' => __( 'The <strong>Analytics tab</strong> shows per-user login counts, last login times, and first login dates. A summary also appears on your WordPress Dashboard.', 'lmscrafter-user-menu-redirects' ),
                    ],
                    [
                        'q' => __( 'What is the Redirect Log?', 'lmscrafter-user-menu-redirects' ),
                        'a' => __( 'The <strong>Redirect Log tab</strong> records every redirect that fires — showing the user, the rule that matched, and where they were sent. It\'s great for debugging. You can filter by date, type (login/logout), and search by username. Entries auto-delete after 30 days. You can also export to CSV.', 'lmscrafter-user-menu-redirects' ),
                    ],
                ],
            ],
            [
                'icon'  => 'dashicons-admin-tools',
                'title' => __( 'Tools & Troubleshooting', 'lmscrafter-user-menu-redirects' ),
                'color' => '#6b7280',
                'items' => [
                    [
                        'q' => __( 'How do I test redirect rules without logging out?', 'lmscrafter-user-menu-redirects' ),
                        'a' => __( 'Go to the <strong>Tools tab</strong> and use the <strong>"Redirect Test"</strong> tool. Enter any username and click Test. It simulates the redirect engine and shows you exactly which rule would match — without actually redirecting.', 'lmscrafter-user-menu-redirects' ),
                    ],
                    [
                        'q' => __( 'How do I export/import settings?', 'lmscrafter-user-menu-redirects' ),
                        'a' => __( 'In the <strong>Tools tab</strong>, use <strong>"Export Settings"</strong> to copy your settings as JSON. On another site, use <strong>"Import Settings"</strong> to paste them in. Handy for staging → production migrations.', 'lmscrafter-user-menu-redirects' ),
                    ],
                    [
                        'q' => __( 'My redirects aren\'t working — what should I check?', 'lmscrafter-user-menu-redirects' ),
                        'a' => __( '<strong>1.</strong> Use the Redirect Test tool to verify rules evaluate correctly. <strong>2.</strong> Check the Redirect Log to see if redirects are firing. <strong>3.</strong> Check for caching plugins — they can serve old pages. Try logging in via an incognito window. <strong>4.</strong> Make sure no other redirect plugin is conflicting. <strong>5.</strong> If using WooCommerce or MemberPress, our plugin works with their login forms automatically.', 'lmscrafter-user-menu-redirects' ),
                    ],
                ],
            ],
        ];
        ?>
        <div class="rsum-section-grid">
            <!-- Help intro -->
            <div class="rsum-card" style="grid-column: 1 / -1; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #fff;">
                <div class="rsum-card-body" style="padding: 30px;">
                    <h2 style="color: #fff; margin: 0 0 8px 0; font-size: 22px;">
                        <?php esc_html_e( 'Help & Documentation', 'lmscrafter-user-menu-redirects' ); ?>
                    </h2>
                    <p style="margin: 0; font-size: 15px; opacity: 0.9;">
                        <?php esc_html_e( 'Everything you need to know, in plain English. Click any question to see the answer.', 'lmscrafter-user-menu-redirects' ); ?>
                    </p>
                </div>
            </div>

            <!-- Where to Find What (Navigation Map) -->
            <div class="rsum-card" style="grid-column: 1 / -1; border-left: 4px solid #6366f1;">
                <div class="rsum-card-header">
                    <div class="icon-wrapper" style="background: linear-gradient(135deg, #6366f1, #8b5cf6);">
                        <span class="dashicons dashicons-screenoptions"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e( 'Where to Find What', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'A quick map of what each tab does.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 12px;">
                        <?php
                        $tab_map = [
                            [ 'tab' => 'general', 'icon' => 'dashicons-admin-settings', 'color' => '#2271b1', 'what' => __( 'Custom login/register/profile URLs, global redirect URLs', 'lmscrafter-user-menu-redirects' ) ],
                            [ 'tab' => 'appearance', 'icon' => 'dashicons-admin-customizer', 'color' => '#0891b2', 'what' => __( 'Avatar styling, username display, admin bar hiding, admin access restrictions', 'lmscrafter-user-menu-redirects' ) ],
                            [ 'tab' => 'redirect-engine', 'icon' => 'dashicons-randomize', 'color' => '#6366f1', 'what' => __( 'All redirect rules: global, role-based, user-based, first-login, WooCommerce, LMS, membership', 'lmscrafter-user-menu-redirects' ) ],
                            [ 'tab' => 'analytics', 'icon' => 'dashicons-chart-bar', 'color' => '#059669', 'what' => __( 'Login counts, last login times, first login dates per user', 'lmscrafter-user-menu-redirects' ) ],
                            [ 'tab' => 'redirect-log', 'icon' => 'dashicons-list-view', 'color' => '#7c3aed', 'what' => __( 'Live log of every redirect that fires, with filters and CSV export', 'lmscrafter-user-menu-redirects' ) ],
                            [ 'tab' => 'tools', 'icon' => 'dashicons-admin-tools', 'color' => '#6b7280', 'what' => __( 'Redirect test simulator, import/export settings, reset options', 'lmscrafter-user-menu-redirects' ) ],
                        ];
                        foreach ( $tab_map as $tm ) :
                        ?>
                            <a href="<?php echo esc_url( admin_url( 'options-general.php?page=rsum-settings&tab=' . $tm['tab'] ) ); ?>" style="display: flex; align-items: flex-start; gap: 12px; padding: 14px; border: 1px solid #e2e8f0; border-radius: 10px; text-decoration: none; transition: all 0.2s; background: #fff;" onmouseover="this.style.borderColor='<?php echo esc_attr( $tm['color'] ); ?>'" onmouseout="this.style.borderColor='#e2e8f0'">
                                <span class="dashicons <?php echo esc_attr( $tm['icon'] ); ?>" style="color: <?php echo esc_attr( $tm['color'] ); ?>; margin-top: 2px;"></span>
                                <div>
                                    <strong style="color: #1e293b; font-size: 13px;"><?php echo esc_html( $this->tabs[ $tm['tab'] ]['label'] ); ?></strong>
                                    <div style="color: #64748b; font-size: 12px; margin-top: 2px;"><?php echo esc_html( $tm['what'] ); ?></div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <?php foreach ( $sections as $section ) : ?>
            <div class="rsum-card" style="grid-column: 1 / -1;">
                <div class="rsum-card-header">
                    <div class="icon-wrapper" style="background: <?php echo esc_attr( $section['color'] ); ?>;">
                        <span class="dashicons <?php echo esc_attr( $section['icon'] ); ?>"></span>
                    </div>
                    <div>
                        <h3><?php echo esc_html( $section['title'] ); ?></h3>
                    </div>
                </div>
                <div class="rsum-card-body" style="padding: 0;">
                    <?php foreach ( $section['items'] as $idx => $item ) : ?>
                        <div class="rsum-help-item" style="border-bottom: 1px solid #f1f5f9;">
                            <button type="button" class="rsum-help-q" onclick="var a=this.nextElementSibling;var isOpen=a.style.maxHeight&&a.style.maxHeight!=='0px';a.style.maxHeight=isOpen?'0px':a.scrollHeight+'px';this.querySelector('.rsum-help-arrow').style.transform=isOpen?'rotate(0)':'rotate(180deg)';" style="width: 100%; text-align: left; background: none; border: none; padding: 16px 20px; cursor: pointer; display: flex; align-items: center; gap: 10px; font-size: 14px; color: #1e293b; font-weight: 500; line-height: 1.4;">
                                <span class="rsum-help-arrow" style="color: #94a3b8; font-size: 12px; transition: transform 0.2s; flex-shrink: 0;">▼</span>
                                <?php echo esc_html( $item['q'] ); ?>
                            </button>
                            <div style="max-height: 0; overflow: hidden; transition: max-height 0.3s ease; padding: 0 20px;">
                                <div style="padding: 0 0 16px 28px; color: #475569; font-size: 13px; line-height: 1.7;">
                                    <?php echo wp_kses( $item['a'], [ 'strong' => [], 'em' => [], 'br' => [], 'a' => [ 'href' => [], 'target' => [] ] ] ); ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>

            <!-- Still need help? -->
            <div class="rsum-card" style="grid-column: 1 / -1; text-align: center;">
                <div class="rsum-card-body" style="padding: 30px;">
                    <span class="dashicons dashicons-sos" style="font-size: 32px; width: 32px; height: 32px; color: #6366f1; margin-bottom: 10px;"></span>
                    <h3 style="margin: 0 0 8px;"><?php esc_html_e( 'Still need help?', 'lmscrafter-user-menu-redirects' ); ?></h3>
                    <p style="color: #64748b; margin: 0 0 16px;"><?php esc_html_e( 'Our support team is ready to help. Submit a ticket and we\'ll get back to you quickly.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    <a href="https://lmscrafter.com/support-center/" target="_blank" class="button button-primary" style="display: inline-flex; align-items: center; gap: 6px;">
                        <span class="dashicons dashicons-email" style="font-size: 16px; width: 16px; height: 16px;"></span>
                        <?php esc_html_e( 'Submit a Support Ticket', 'lmscrafter-user-menu-redirects' ); ?>
                    </a>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render the Redirect Activity Log tab.
     *
     * @since  4.0.0
     * @access private
     * @return void
     */
    private function render_redirect_log_tab(): void {
        ?>
        <div class="rsum-section-grid">

            <!-- Stats Cards Row -->
            <div class="rsum-card" style="grid-column: 1 / -1;">
                <div class="rsum-card-header">
                    <div class="icon-wrapper" style="background: linear-gradient(135deg, #6366f1, #8b5cf6);">
                        <span class="dashicons dashicons-list-view"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e( 'Redirect Activity Log', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'Live log of every redirect rule that fires. Entries older than 30 days are auto-pruned.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body">
                    <div id="rsum-log-stats" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 12px; margin-bottom: 20px;">
                        <div style="text-align: center; padding: 16px; background: #f0fdf4; border-radius: 10px; border: 1px solid #bbf7d0;">
                            <div id="rsum-stat-total" style="font-size: 24px; font-weight: 700; color: #16a34a;">—</div>
                            <div style="font-size: 12px; color: #4ade80; font-weight: 600; text-transform: uppercase;"><?php esc_html_e( 'Total', 'lmscrafter-user-menu-redirects' ); ?></div>
                        </div>
                        <div style="text-align: center; padding: 16px; background: #eff6ff; border-radius: 10px; border: 1px solid #bfdbfe;">
                            <div id="rsum-stat-logins" style="font-size: 24px; font-weight: 700; color: #2563eb;">—</div>
                            <div style="font-size: 12px; color: #60a5fa; font-weight: 600; text-transform: uppercase;"><?php esc_html_e( 'Logins Today', 'lmscrafter-user-menu-redirects' ); ?></div>
                        </div>
                        <div style="text-align: center; padding: 16px; background: #fef3c7; border-radius: 10px; border: 1px solid #fde68a;">
                            <div id="rsum-stat-logouts" style="font-size: 24px; font-weight: 700; color: #d97706;">—</div>
                            <div style="font-size: 12px; color: #fbbf24; font-weight: 600; text-transform: uppercase;"><?php esc_html_e( 'Logouts Today', 'lmscrafter-user-menu-redirects' ); ?></div>
                        </div>
                        <div style="text-align: center; padding: 16px; background: #faf5ff; border-radius: 10px; border: 1px solid #e9d5ff;">
                            <div id="rsum-stat-users7d" style="font-size: 24px; font-weight: 700; color: #7c3aed;">—</div>
                            <div style="font-size: 12px; color: #a78bfa; font-weight: 600; text-transform: uppercase;"><?php esc_html_e( 'Users (7d)', 'lmscrafter-user-menu-redirects' ); ?></div>
                        </div>
                        <div style="text-align: center; padding: 16px; background: #fff1f2; border-radius: 10px; border: 1px solid #fecdd3;">
                            <div id="rsum-stat-toprule" style="font-size: 14px; font-weight: 700; color: #e11d48; word-break: break-all;">—</div>
                            <div style="font-size: 12px; color: #fb7185; font-weight: 600; text-transform: uppercase;"><?php esc_html_e( 'Top Rule', 'lmscrafter-user-menu-redirects' ); ?></div>
                        </div>
                    </div>

                    <!-- Filters -->
                    <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; margin-bottom: 16px; padding: 16px; background: #f8fafc; border-radius: 8px; border: 1px solid #e2e8f0;">
                        <div style="flex: 1; min-width: 120px;">
                            <label style="display: block; font-size: 11px; font-weight: 600; color: #64748b; margin-bottom: 4px; text-transform: uppercase;"><?php esc_html_e( 'Type', 'lmscrafter-user-menu-redirects' ); ?></label>
                            <select id="rsum-log-filter-type" style="width: 100%;">
                                <option value=""><?php esc_html_e( 'All', 'lmscrafter-user-menu-redirects' ); ?></option>
                                <option value="login"><?php esc_html_e( 'Login', 'lmscrafter-user-menu-redirects' ); ?></option>
                                <option value="logout"><?php esc_html_e( 'Logout', 'lmscrafter-user-menu-redirects' ); ?></option>
                            </select>
                        </div>
                        <div style="flex: 2; min-width: 160px;">
                            <label style="display: block; font-size: 11px; font-weight: 600; color: #64748b; margin-bottom: 4px; text-transform: uppercase;"><?php esc_html_e( 'Search', 'lmscrafter-user-menu-redirects' ); ?></label>
                            <input type="text" id="rsum-log-filter-search" placeholder="<?php esc_attr_e( 'Username, rule, or URL...', 'lmscrafter-user-menu-redirects' ); ?>" style="width: 100%;">
                        </div>
                        <div style="min-width: 140px;">
                            <label style="display: block; font-size: 11px; font-weight: 600; color: #64748b; margin-bottom: 4px; text-transform: uppercase;"><?php esc_html_e( 'From', 'lmscrafter-user-menu-redirects' ); ?></label>
                            <input type="date" id="rsum-log-filter-from" style="width: 100%;">
                        </div>
                        <div style="min-width: 140px;">
                            <label style="display: block; font-size: 11px; font-weight: 600; color: #64748b; margin-bottom: 4px; text-transform: uppercase;"><?php esc_html_e( 'To', 'lmscrafter-user-menu-redirects' ); ?></label>
                            <input type="date" id="rsum-log-filter-to" style="width: 100%;">
                        </div>
                        <div>
                            <button type="button" id="rsum-log-filter-btn" class="button button-primary" style="height: 30px;">
                                <span class="dashicons dashicons-search" style="font-size: 14px; width: 14px; height: 14px; margin-top: 3px;"></span>
                                <?php esc_html_e( 'Filter', 'lmscrafter-user-menu-redirects' ); ?>
                            </button>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div style="display: flex; gap: 10px; margin-bottom: 16px;">
                        <button type="button" id="rsum-log-export-btn" class="button" style="display: inline-flex; align-items: center; gap: 4px;">
                            <span class="dashicons dashicons-download" style="font-size: 16px; width: 16px; height: 16px;"></span>
                            <?php esc_html_e( 'Export CSV', 'lmscrafter-user-menu-redirects' ); ?>
                        </button>
                        <button type="button" id="rsum-log-clear-btn" class="button" style="display: inline-flex; align-items: center; gap: 4px; color: #dc2626;">
                            <span class="dashicons dashicons-trash" style="font-size: 16px; width: 16px; height: 16px;"></span>
                            <?php esc_html_e( 'Clear All', 'lmscrafter-user-menu-redirects' ); ?>
                        </button>
                        <button type="button" id="rsum-log-refresh-btn" class="button" style="display: inline-flex; align-items: center; gap: 4px;">
                            <span class="dashicons dashicons-update" style="font-size: 16px; width: 16px; height: 16px;"></span>
                            <?php esc_html_e( 'Refresh', 'lmscrafter-user-menu-redirects' ); ?>
                        </button>
                    </div>

                    <!-- Log Table -->
                    <div id="rsum-log-table-wrap" style="overflow-x: auto;">
                        <table class="wp-list-table widefat fixed striped" style="min-width: 700px;">
                            <thead>
                                <tr>
                                    <th style="width: 140px;"><?php esc_html_e( 'Date/Time', 'lmscrafter-user-menu-redirects' ); ?></th>
                                    <th style="width: 100px;"><?php esc_html_e( 'User', 'lmscrafter-user-menu-redirects' ); ?></th>
                                    <th style="width: 70px;"><?php esc_html_e( 'Type', 'lmscrafter-user-menu-redirects' ); ?></th>
                                    <th style="width: 120px;"><?php esc_html_e( 'Rule', 'lmscrafter-user-menu-redirects' ); ?></th>
                                    <th><?php esc_html_e( 'Detail', 'lmscrafter-user-menu-redirects' ); ?></th>
                                    <th><?php esc_html_e( 'Destination', 'lmscrafter-user-menu-redirects' ); ?></th>
                                </tr>
                            </thead>
                            <tbody id="rsum-log-tbody">
                                <tr>
                                    <td colspan="6" style="text-align: center; padding: 40px; color: #94a3b8;">
                                        <span class="spinner is-active" style="float: none;"></span>
                                        <?php esc_html_e( 'Loading log entries...', 'lmscrafter-user-menu-redirects' ); ?>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div id="rsum-log-pagination" style="display: flex; justify-content: space-between; align-items: center; margin-top: 12px;">
                        <span id="rsum-log-showing" style="font-size: 13px; color: #64748b;"></span>
                        <div id="rsum-log-pages" style="display: flex; gap: 4px;"></div>
                    </div>
                </div>
            </div>
        </div>

        <script type="text/javascript">
        (function($) {
            'use strict';

            var currentPage = 1;

            function loadLog(page) {
                currentPage = page || 1;
                var $tbody = $('#rsum-log-tbody');

                $tbody.html('<tr><td colspan="6" style="text-align:center;padding:40px;color:#94a3b8;"><span class="spinner is-active" style="float:none;"></span> <?php echo esc_js( __( 'Loading...', 'lmscrafter-user-menu-redirects' ) ); ?></td></tr>');

                $.post(ajaxurl, {
                    action: 'lmsc_rsum_get_redirect_log',
                    nonce: '<?php echo esc_js( wp_create_nonce( 'lmsc_rsum_admin_nonce' ) ); ?>',
                    log_page: currentPage,
                    redirect_type: $('#rsum-log-filter-type').val(),
                    search: $('#rsum-log-filter-search').val(),
                    date_from: $('#rsum-log-filter-from').val(),
                    date_to: $('#rsum-log-filter-to').val()
                }, function(res) {
                    if (!res.success || !res.data.items.length) {
                        $tbody.html('<tr><td colspan="6" style="text-align:center;padding:40px;color:#94a3b8;"><?php echo esc_js( __( 'No redirect events found. Events will appear here after users log in or out.', 'lmscrafter-user-menu-redirects' ) ); ?></td></tr>');
                        $('#rsum-log-showing').text('');
                        $('#rsum-log-pages').html('');

                        // Update stats even if empty
                        if (res.data && res.data.stats) updateStats(res.data.stats);
                        return;
                    }

                    var html = '';
                    $.each(res.data.items, function(i, e) {
                        var typeBadge = e.redirect_type === 'login'
                            ? '<span style="background:#dbeafe;color:#1d4ed8;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:600;">' + e.redirect_type + '</span>'
                            : '<span style="background:#fef3c7;color:#92400e;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:600;">' + e.redirect_type + '</span>';

                        var ruleLabel = e.rule_type.replace(/_/g, ' ');
                        ruleLabel = ruleLabel.charAt(0).toUpperCase() + ruleLabel.slice(1);

                        html += '<tr>';
                        html += '<td style="font-size:12px;color:#475569;">' + e.created_at + '</td>';
                        html += '<td><strong>' + $('<span>').text(e.username).html() + '</strong></td>';
                        html += '<td>' + typeBadge + '</td>';
                        html += '<td><span style="background:#f1f5f9;padding:2px 8px;border-radius:4px;font-size:12px;font-weight:500;">' + $('<span>').text(ruleLabel).html() + '</span></td>';
                        html += '<td style="font-size:12px;color:#64748b;">' + $('<span>').text(e.rule_detail).html() + '</td>';
                        html += '<td style="font-size:12px;"><a href="' + $('<span>').text(e.destination_url).html() + '" target="_blank" style="word-break:break-all;">' + $('<span>').text(e.destination_url).html() + '</a></td>';
                        html += '</tr>';
                    });
                    $tbody.html(html);

                    // Pagination
                    var total = res.data.total;
                    var pages = res.data.pages;
                    var start = ((currentPage - 1) * 20) + 1;
                    var end = Math.min(currentPage * 20, total);
                    $('#rsum-log-showing').text(start + '–' + end + ' of ' + total + ' entries');

                    var phtml = '';
                    if (pages > 1) {
                        if (currentPage > 1) phtml += '<button type="button" class="button rsum-log-page" data-page="' + (currentPage-1) + '">‹</button>';
                        for (var p = 1; p <= Math.min(pages, 7); p++) {
                            phtml += '<button type="button" class="button rsum-log-page' + (p === currentPage ? ' button-primary' : '') + '" data-page="' + p + '">' + p + '</button>';
                        }
                        if (pages > 7) phtml += '<span style="padding:0 4px;">...</span><button type="button" class="button rsum-log-page" data-page="' + pages + '">' + pages + '</button>';
                        if (currentPage < pages) phtml += '<button type="button" class="button rsum-log-page" data-page="' + (currentPage+1) + '">›</button>';
                    }
                    $('#rsum-log-pages').html(phtml);

                    if (res.data.stats) updateStats(res.data.stats);
                });
            }

            function updateStats(s) {
                $('#rsum-stat-total').text(s.total_entries);
                $('#rsum-stat-logins').text(s.logins_today);
                $('#rsum-stat-logouts').text(s.logouts_today);
                $('#rsum-stat-users7d').text(s.unique_users_7d);
                var rule = s.top_rule.replace(/_/g, ' ');
                $('#rsum-stat-toprule').text(rule.charAt(0).toUpperCase() + rule.slice(1));
            }

            // Event handlers
            $(document).on('click', '.rsum-log-page', function() {
                loadLog(parseInt($(this).data('page')));
            });

            $('#rsum-log-filter-btn, #rsum-log-refresh-btn').on('click', function() {
                loadLog(1);
            });

            $('#rsum-log-clear-btn').on('click', function() {
                if (!confirm('<?php echo esc_js( __( 'Are you sure you want to clear the entire redirect log?', 'lmscrafter-user-menu-redirects' ) ); ?>')) return;
                $.post(ajaxurl, {
                    action: 'lmsc_rsum_clear_redirect_log',
                    nonce: '<?php echo esc_js( wp_create_nonce( 'lmsc_rsum_admin_nonce' ) ); ?>'
                }, function(res) {
                    if (res.success) loadLog(1);
                });
            });

            $('#rsum-log-export-btn').on('click', function() {
                $.post(ajaxurl, {
                    action: 'lmsc_rsum_export_redirect_log',
                    nonce: '<?php echo esc_js( wp_create_nonce( 'lmsc_rsum_admin_nonce' ) ); ?>',
                    redirect_type: $('#rsum-log-filter-type').val(),
                    date_from: $('#rsum-log-filter-from').val(),
                    date_to: $('#rsum-log-filter-to').val()
                }, function(res) {
                    if (res.success) {
                        var blob = new Blob([res.data.csv], {type: 'text/csv'});
                        var a = document.createElement('a');
                        a.href = URL.createObjectURL(blob);
                        a.download = 'redirect-log-' + new Date().toISOString().slice(0,10) + '.csv';
                        a.click();
                    }
                });
            });

            // Initial load
            loadLog(1);

        })(jQuery);
        </script>
        <?php
    }

    /**
     * Render tools tab (Import/Export/Reset).
     *
     * @since  3.4.0
     * @access private
     * @return void
     */
    private function render_tools_tab(): void {
        $export_data = wp_json_encode( $this->options, JSON_PRETTY_PRINT );
        ?>
        <div class="rsum-section-grid">

            <!-- Redirect Test Tool -->
            <div class="rsum-card" style="grid-column: 1 / -1; border-left: 4px solid #6366f1;">
                <div class="rsum-card-header">
                    <div class="icon-wrapper bg-purple">
                        <span class="dashicons dashicons-randomize"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e( 'Redirect Test', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'Simulate which redirect rule would fire for any user.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body">
                    <div style="display: flex; gap: 10px; align-items: flex-end; margin-bottom: 16px; flex-wrap: wrap;">
                        <div style="flex: 1; min-width: 200px;">
                            <label for="rsum-test-username" style="display: block; font-weight: 600; font-size: 13px; margin-bottom: 6px; color: #334155;">
                                <?php esc_html_e( 'Username or Email', 'lmscrafter-user-menu-redirects' ); ?>
                            </label>
                            <input type="text" 
                                   id="rsum-test-username" 
                                   placeholder="<?php esc_attr_e( 'e.g. admin or user@example.com', 'lmscrafter-user-menu-redirects' ); ?>"
                                   style="width: 100%; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px;" />
                        </div>
                        <div>
                            <label style="display: block; font-weight: 600; font-size: 13px; margin-bottom: 6px; color: #334155;">
                                <?php esc_html_e( 'Simulate', 'lmscrafter-user-menu-redirects' ); ?>
                            </label>
                            <div id="rsum-test-mode-toggle" style="display: inline-flex; border: 1px solid #d1d5db; border-radius: 8px; overflow: hidden;">
                                <button type="button" data-mode="login" class="rsum-test-mode active" style="padding: 10px 16px; border: none; cursor: pointer; font-size: 13px; font-weight: 600; background: #6366f1; color: #fff; transition: all 0.2s;">
                                    <?php esc_html_e( 'Login', 'lmscrafter-user-menu-redirects' ); ?>
                                </button>
                                <button type="button" data-mode="logout" class="rsum-test-mode" style="padding: 10px 16px; border: none; cursor: pointer; font-size: 13px; font-weight: 600; background: #fff; color: #64748b; transition: all 0.2s;">
                                    <?php esc_html_e( 'Logout', 'lmscrafter-user-menu-redirects' ); ?>
                                </button>
                            </div>
                        </div>
                        <button type="button" id="rsum-test-redirect-btn" class="button button-primary" style="padding: 10px 20px; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap;">
                            <span class="dashicons dashicons-search" style="font-size: 16px; width: 16px; height: 16px; margin: 0;"></span>
                            <?php esc_html_e( 'Test Redirect', 'lmscrafter-user-menu-redirects' ); ?>
                        </button>
                    </div>
                    <div id="rsum-test-results" style="display: none;"></div>
                </div>
            </div>

            <!-- Export Settings -->
            <div class="rsum-card">
                <div class="rsum-card-header">
                    <div class="icon-wrapper bg-blue">
                        <span class="dashicons dashicons-download"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e( 'Export Settings', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'Download your plugin settings as a JSON file.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body">
                    <textarea id="rsum-export-data" readonly rows="5" style="width: 100%; font-family: monospace; font-size: 12px; background: #f9f9f9; margin-bottom: 12px;"><?php echo esc_textarea( $export_data ); ?></textarea>
                    <div style="display: flex; gap: 10px;">
                        <button type="button" id="rsum-download-settings" class="button button-primary">
                            <?php esc_html_e( 'Download JSON', 'lmscrafter-user-menu-redirects' ); ?>
                        </button>
                        <button type="button" id="rsum-copy-settings" class="button">
                            <?php esc_html_e( 'Copy to Clipboard', 'lmscrafter-user-menu-redirects' ); ?>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Import Settings -->
            <div class="rsum-card">
                <div class="rsum-card-header">
                    <div class="icon-wrapper bg-green">
                        <span class="dashicons dashicons-upload"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e( 'Import Settings', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'Restore settings from a JSON file.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body">
                    <textarea id="rsum-import-data" rows="5" placeholder="<?php esc_attr_e( 'Paste JSON here...', 'lmscrafter-user-menu-redirects' ); ?>" style="width: 100%; font-family: monospace; font-size: 12px; margin-bottom: 12px;"></textarea>
                    <div style="display: flex; gap: 10px; align-items: center;">
                        <button type="button" id="rsum-import-settings" class="button button-primary">
                            <?php esc_html_e( 'Import Settings', 'lmscrafter-user-menu-redirects' ); ?>
                        </button>
                        <label class="button" style="cursor: pointer;">
                            <?php esc_html_e( 'Upload File', 'lmscrafter-user-menu-redirects' ); ?>
                            <input type="file" id="rsum-import-file" accept=".json" style="display: none;">
                        </label>
                    </div>
                    <p class="description" style="margin-top: 8px;">
                        <span class="dashicons dashicons-info" style="font-size: 14px; width: 14px; height: 14px; color: #6b7280;"></span>
                        <?php esc_html_e( 'Supported format: .json files only (exported from this plugin).', 'lmscrafter-user-menu-redirects' ); ?>
                    </p>
                </div>
            </div>

            <!-- Diagnostics & Reporting -->
            <div class="rsum-card">
                <div class="rsum-card-header">
                    <div class="icon-wrapper bg-purple">
                        <span class="dashicons dashicons-chart-bar"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e( 'Diagnostics & Reporting', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'Help improve this plugin by sharing anonymous diagnostics.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body">
                    <div class="rsum-field">
                        <label class="rsum-toggle-label">
                            <input type="hidden" name="lmsc_rsum_options[enable_diagnostics]" value="0">
                            <input type="checkbox" name="lmsc_rsum_options[enable_diagnostics]" value="1" <?php checked( ! empty( $this->options['enable_diagnostics'] ) ); ?> />
                            <?php esc_html_e( 'Send Diagnostic Data', 'lmscrafter-user-menu-redirects' ); ?>
                        </label>
                        <span class="help-text"><?php esc_html_e( 'When enabled, the plugin sends anonymous error reports and a daily heartbeat to LMSCrafter to help us proactively fix issues. No personal data is collected.', 'lmscrafter-user-menu-redirects' ); ?></span>
                    </div>
                </div>
            </div>

            <!-- Reset Settings -->
            <div class="rsum-card" style="grid-column: 1 / -1;">
                <div class="rsum-card-header">
                    <div class="icon-wrapper bg-red">
                        <span class="dashicons dashicons-trash"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e( 'Reset Settings', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'Restore all settings to defaults.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body">
                    <p><?php esc_html_e( 'This will reset all plugin settings to their defaults. This cannot be undone.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    <button type="button" id="rsum-reset-settings" class="button" style="color: #d63638; border-color: #d63638;">
                        <?php esc_html_e( 'Reset All Settings', 'lmscrafter-user-menu-redirects' ); ?>
                    </button>
                </div>
            </div>

            <!-- Uninstall Warning -->
            <div class="rsum-card" style="grid-column: 1 / -1; background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); border: 2px solid #f59e0b;">
                <div class="rsum-card-header">
                    <div class="icon-wrapper" style="background: #f59e0b;">
                        <span class="dashicons dashicons-warning" style="color: #fff;"></span>
                    </div>
                    <div>
                        <h3 style="color: #92400e;"><?php esc_html_e( '⚠️ Uninstall Warning', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p style="color: #92400e;"><?php esc_html_e( 'Important information about plugin removal.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body" style="background: rgba(255,255,255,0.7); border-radius: 0 0 12px 12px;">
                    <div style="padding: 16px; background: #fff; border-radius: 8px; border-left: 4px solid #f59e0b;">
                        <p style="margin: 0 0 12px 0; font-weight: 600; color: #92400e;">
                            <span class="dashicons dashicons-info" style="color: #f59e0b;"></span>
                            <?php esc_html_e( 'When you delete this plugin:', 'lmscrafter-user-menu-redirects' ); ?>
                        </p>
                        <ul style="margin: 0 0 12px 20px; padding: 0; color: #b45309;">
                            <li><?php esc_html_e( 'All plugin settings will be permanently removed', 'lmscrafter-user-menu-redirects' ); ?></li>
                            <li><?php esc_html_e( 'User login analytics data will be deleted', 'lmscrafter-user-menu-redirects' ); ?></li>
                            <li><?php esc_html_e( 'Role and membership redirect rules will be lost', 'lmscrafter-user-menu-redirects' ); ?></li>
                            <li><?php esc_html_e( 'Custom menu keywords will stop working', 'lmscrafter-user-menu-redirects' ); ?></li>
                        </ul>
                        <p style="margin: 0; color: #92400e;">
                            <strong><?php esc_html_e( 'Recommendation:', 'lmscrafter-user-menu-redirects' ); ?></strong>
                            <?php esc_html_e( 'Export your settings above before uninstalling if you might reinstall later.', 'lmscrafter-user-menu-redirects' ); ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Get avatar styling presets.
     *
     * @since  3.6.0
     * @access private
     * @return array<string, array<string, mixed>> Presets configuration.
     */
    private function get_avatar_presets(): array {
        return [
            'minimal' => [
                'label' => __( 'Minimalist', 'lmscrafter-user-menu-redirects' ),
                'desc'  => __( 'Thin white ring', 'lmscrafter-user-menu-redirects' ),
                'icon'  => '⚪',
                'border_width' => 2,
                'border_type' => 'solid',
                'border_color' => '#ffffff',
                'shadow' => false,
                'hover' => true,
                'glow' => false,
            ],
            'modern_blue' => [
                'label' => __( 'Modern Blue', 'lmscrafter-user-menu-redirects' ),
                'desc'  => __( 'Blue ring + shadow', 'lmscrafter-user-menu-redirects' ),
                'icon'  => '🔵',
                'border_width' => 2,
                'border_type' => 'solid',
                'border_color' => '#3b82f6',
                'shadow' => true,
                'hover' => true,
                'glow' => false,
            ],
            'dark' => [
                'label' => __( 'Dark Mode', 'lmscrafter-user-menu-redirects' ),
                'desc'  => __( 'Dark gray ring', 'lmscrafter-user-menu-redirects' ),
                'icon'  => '🌙',
                'border_width' => 3,
                'border_type' => 'solid',
                'border_color' => '#1f2937',
                'shadow' => true,
                'hover' => true,
                'glow' => false,
            ],
            'purple_gradient' => [
                'label' => __( 'Purple Haze', 'lmscrafter-user-menu-redirects' ),
                'desc'  => __( 'Purple gradient ring', 'lmscrafter-user-menu-redirects' ),
                'icon'  => '💜',
                'border_width' => 4,
                'border_type' => 'gradient',
                'gradient_start' => '#667eea',
                'gradient_end' => '#764ba2',
                'shadow' => true,
                'hover' => true,
                'glow' => false,
            ],
            'sunset' => [
                'label' => __( 'Sunset', 'lmscrafter-user-menu-redirects' ),
                'desc'  => __( 'Orange to pink ring', 'lmscrafter-user-menu-redirects' ),
                'icon'  => '🌅',
                'border_width' => 4,
                'border_type' => 'gradient',
                'gradient_start' => '#f97316',
                'gradient_end' => '#ec4899',
                'shadow' => true,
                'hover' => true,
                'glow' => false,
            ],
            'ocean' => [
                'label' => __( 'Ocean', 'lmscrafter-user-menu-redirects' ),
                'desc'  => __( 'Cyan to blue ring', 'lmscrafter-user-menu-redirects' ),
                'icon'  => '🌊',
                'border_width' => 4,
                'border_type' => 'gradient',
                'gradient_start' => '#06b6d4',
                'gradient_end' => '#3b82f6',
                'shadow' => true,
                'hover' => true,
                'glow' => false,
            ],
            'instagram' => [
                'label' => __( 'Instagram', 'lmscrafter-user-menu-redirects' ),
                'desc'  => __( 'Purple to red ring', 'lmscrafter-user-menu-redirects' ),
                'icon'  => '📸',
                'border_width' => 4,
                'border_type' => 'gradient',
                'gradient_start' => '#833ab4',
                'gradient_end' => '#fd1d1d',
                'shadow' => true,
                'hover' => true,
                'glow' => false,
            ],
            'neon_cyan' => [
                'label' => __( 'Neon Cyan', 'lmscrafter-user-menu-redirects' ),
                'desc'  => __( 'Glowing cyan ring', 'lmscrafter-user-menu-redirects' ),
                'icon'  => '💫',
                'border_width' => 3,
                'border_type' => 'gradient',
                'gradient_start' => '#00f5ff',
                'gradient_end' => '#00d4ff',
                'shadow' => true,
                'hover' => true,
                'glow' => true,
            ],
            'gold' => [
                'label' => __( 'Gold', 'lmscrafter-user-menu-redirects' ),
                'desc'  => __( 'Golden ring + glow', 'lmscrafter-user-menu-redirects' ),
                'icon'  => '👑',
                'border_width' => 3,
                'border_type' => 'solid',
                'border_color' => '#D4AF37',
                'shadow' => true,
                'hover' => true,
                'glow' => true,
            ],
            'emerald' => [
                'label' => __( 'Emerald', 'lmscrafter-user-menu-redirects' ),
                'desc'  => __( 'Green gradient ring', 'lmscrafter-user-menu-redirects' ),
                'icon'  => '💚',
                'border_width' => 4,
                'border_type' => 'gradient',
                'gradient_start' => '#10b981',
                'gradient_end' => '#059669',
                'shadow' => true,
                'hover' => true,
                'glow' => false,
            ],
            'rose' => [
                'label' => __( 'Rose', 'lmscrafter-user-menu-redirects' ),
                'desc'  => __( 'Pink gradient ring', 'lmscrafter-user-menu-redirects' ),
                'icon'  => '🌸',
                'border_width' => 4,
                'border_type' => 'gradient',
                'gradient_start' => '#f43f5e',
                'gradient_end' => '#ec4899',
                'shadow' => true,
                'hover' => true,
                'glow' => false,
            ],
        ];
    }
}
