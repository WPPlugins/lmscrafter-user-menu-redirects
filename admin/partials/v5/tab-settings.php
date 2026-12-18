<?php
/**
 * v5 Settings tab — consolidated practical settings.
 * In scope (set by render_settings_page before the form wrapper is opened):
 *   $this->options   — current plugin options array
 *
 * Form fields use the SAME names as v4 so the existing sanitiser keeps working.
 *
 * @package LMSCRSUMRedirection
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// This view is required from a class method; its variables are method-local.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$o = is_array( $this->options ) ? $this->options : [];
$roles = wp_roles()->get_names();
$role_definitions = wp_roles()->roles;
$destination_pages = get_pages( [
    'post_status' => 'publish',
    'sort_column' => 'post_title',
    'sort_order'  => 'ASC',
] );

$saved_login_url    = trim( (string) ( $o['login_url'] ?? '' ) );
$saved_register_url = trim( (string) ( $o['register_url'] ?? '' ) );
$saved_profile_url  = trim( (string) ( $o['profile_url'] ?? '' ) );

$navigation_destinations = new LMSC_RSUM_Navigation_Destinations( $o );
$login_destination       = $navigation_destinations->login();
$register_destination    = $navigation_destinations->registration();
$profile_destination     = $navigation_destinations->profile();

// Avatar defaults — merge into $o so the form has values even on a fresh install.
$avatar_defaults = [
    'avatar_enabled'          => true,
    'avatar_size'             => 36,
    'avatar_style'            => 'circle',
    'avatar_border_type'      => 'solid',
    'avatar_border_width'     => 2,
    'avatar_border_color'     => '#ffffff',
    'avatar_gradient_start'   => '#667eea',
    'avatar_gradient_end'     => '#764ba2',
    'avatar_gradient_angle'   => '135',
    'avatar_shadow'           => true,
    'avatar_glow'             => false,
    'avatar_hover_effect'     => 'scale',
    'avatar_online_indicator' => 'none',
    'avatar_online_color'     => '#22c55e',
    'avatar_show_name'        => false,
];
foreach ( $avatar_defaults as $k => $v ) {
    if ( ! array_key_exists( $k, $o ) ) {
        $o[ $k ] = $v;
    }
}
?>
<div class="lmsc-v5-card lmsc-v5-navigation-card">
    <div class="lmsc-v5-card-header">
        <h3><span class="dashicons dashicons-admin-links"></span> <?php esc_html_e( 'Default navigation URLs', 'lmscrafter-user-menu-redirects' ); ?></h3>
    </div>
    <div class="lmsc-v5-card-body">
        <p class="lmsc-v5-navigation-intro">
            <?php esc_html_e( 'These destinations are used when visitors click the plugin\'s Login, Register, Profile, Avatar, or Username menu items. They are separate from the after-login and after-logout redirects below.', 'lmscrafter-user-menu-redirects' ); ?>
        </p>

        <?php if ( ! $profile_destination['available'] ) : ?>
            <div class="lmsc-v5-navigation-warning" role="alert">
                <span class="dashicons dashicons-warning" aria-hidden="true"></span>
                <div>
                    <strong><?php esc_html_e( 'Choose a front-end profile or account page before adding profile links.', 'lmscrafter-user-menu-redirects' ); ?></strong>
                    <p><?php esc_html_e( 'Until a destination is configured or detected, the Profile, Avatar, and Username items stay hidden instead of sending members into WordPress admin.', 'lmscrafter-user-menu-redirects' ); ?></p>
                </div>
            </div>
        <?php endif; ?>

        <table class="form-table lmsc-v5-navigation-table" role="presentation">
            <tr>
                <th scope="row"><label for="lmsc-rsum-login-url"><?php esc_html_e( 'Login page URL', 'lmscrafter-user-menu-redirects' ); ?></label></th>
                <td>
                    <div class="lmsc-v5-url-status-row">
                        <span class="lmsc-v5-url-status <?php echo '' !== $saved_login_url ? 'is-custom' : 'is-default'; ?>">
                            <?php echo '' !== $saved_login_url ? esc_html__( 'Custom URL', 'lmscrafter-user-menu-redirects' ) : esc_html__( 'WordPress default', 'lmscrafter-user-menu-redirects' ); ?>
                        </span>
                    </div>
                    <input type="url" id="lmsc-rsum-login-url" name="lmsc_rsum_options[login_url]" value="<?php echo esc_attr( $saved_login_url ); ?>" class="regular-text" placeholder="<?php echo esc_attr( wp_login_url() ); ?>" aria-describedby="lmsc-rsum-login-url-help lmsc-rsum-login-url-current" />
                    <p id="lmsc-rsum-login-url-help" class="description"><?php esc_html_e( 'Used by the Login and Login / Logout menu items. Leave blank to use the standard WordPress login page.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    <p id="lmsc-rsum-login-url-current" class="lmsc-v5-current-url">
                        <span><?php esc_html_e( 'Currently opens:', 'lmscrafter-user-menu-redirects' ); ?></span>
                        <a href="<?php echo esc_url( $login_destination['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $login_destination['url'] ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'lmscrafter-user-menu-redirects' ); ?></span></a>
                    </p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="lmsc-rsum-register-url"><?php esc_html_e( 'Registration page URL', 'lmscrafter-user-menu-redirects' ); ?></label></th>
                <td>
                    <div class="lmsc-v5-url-status-row">
                        <?php if ( '' !== $saved_register_url ) : ?>
                            <span class="lmsc-v5-url-status is-custom"><?php esc_html_e( 'Custom URL', 'lmscrafter-user-menu-redirects' ); ?></span>
                        <?php elseif ( $register_destination['available'] ) : ?>
                            <span class="lmsc-v5-url-status is-default"><?php esc_html_e( 'WordPress default', 'lmscrafter-user-menu-redirects' ); ?></span>
                        <?php else : ?>
                            <span class="lmsc-v5-url-status is-warning"><?php esc_html_e( 'WordPress registration is disabled', 'lmscrafter-user-menu-redirects' ); ?></span>
                        <?php endif; ?>
                    </div>
                    <input type="url" id="lmsc-rsum-register-url" name="lmsc_rsum_options[register_url]" value="<?php echo esc_attr( $saved_register_url ); ?>" class="regular-text" placeholder="<?php echo esc_attr( wp_registration_url() ); ?>" aria-describedby="lmsc-rsum-register-url-help lmsc-rsum-register-url-current" />
                    <p id="lmsc-rsum-register-url-help" class="description"><?php esc_html_e( 'Used by the Register menu item. Leave blank to use WordPress registration. When WordPress registration is disabled and no custom URL is set, the Register item stays hidden.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    <p id="lmsc-rsum-register-url-current" class="lmsc-v5-current-url">
                        <?php if ( $register_destination['available'] ) : ?>
                            <span><?php esc_html_e( 'Currently opens:', 'lmscrafter-user-menu-redirects' ); ?></span>
                            <a href="<?php echo esc_url( $register_destination['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $register_destination['url'] ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'lmscrafter-user-menu-redirects' ); ?></span></a>
                        <?php else : ?>
                            <span><?php esc_html_e( 'Register links are currently hidden.', 'lmscrafter-user-menu-redirects' ); ?></span>
                        <?php endif; ?>
                    </p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="lmsc-rsum-profile-url"><?php esc_html_e( 'Profile / account page URL', 'lmscrafter-user-menu-redirects' ); ?></label></th>
                <td>
                    <div class="lmsc-v5-url-status-row">
                        <?php if ( '' !== $saved_profile_url ) : ?>
                            <span class="lmsc-v5-url-status is-custom"><?php esc_html_e( 'Custom page selected', 'lmscrafter-user-menu-redirects' ); ?></span>
                        <?php elseif ( ! $profile_destination['available'] ) : ?>
                            <span class="lmsc-v5-url-status is-warning"><?php esc_html_e( 'No page configured', 'lmscrafter-user-menu-redirects' ); ?></span>
                        <?php else : ?>
                            <span class="lmsc-v5-url-status is-detected">
                                <?php
                                /* translators: %s: detected profile/account provider, such as WooCommerce My Account. */
                                printf( esc_html__( 'Automatically detected: %s', 'lmscrafter-user-menu-redirects' ), esc_html( $profile_destination['label'] ) );
                                ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <input type="url" id="lmsc-rsum-profile-url" name="lmsc_rsum_options[profile_url]" value="<?php echo esc_attr( $saved_profile_url ); ?>" class="regular-text" placeholder="https://example.com/my-account/" aria-describedby="lmsc-rsum-profile-url-help lmsc-rsum-profile-url-current" />
                    <p id="lmsc-rsum-profile-url-help" class="description"><?php esc_html_e( 'Choose any front-end account or profile page, such as a LearnDash dashboard, WooCommerce My Account, MemberPress Account, LifterLMS Student Dashboard, or another page. Leave blank to auto-detect supported account pages; if none is found, Profile, Avatar, and Username stay hidden.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    <p id="lmsc-rsum-profile-url-current" class="lmsc-v5-current-url">
                        <?php if ( $profile_destination['available'] ) : ?>
                            <span><?php esc_html_e( 'Currently opens:', 'lmscrafter-user-menu-redirects' ); ?></span>
                            <a href="<?php echo esc_url( $profile_destination['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $profile_destination['url'] ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'lmscrafter-user-menu-redirects' ); ?></span></a>
                        <?php else : ?>
                            <span><?php esc_html_e( 'Profile, Avatar, and Username links are currently hidden.', 'lmscrafter-user-menu-redirects' ); ?></span>
                        <?php endif; ?>
                    </p>
                </td>
            </tr>
        </table>
    </div>
</div>

<div class="lmsc-v5-card">
    <div class="lmsc-v5-card-header"><h3><span class="dashicons dashicons-migrate"></span> <?php esc_html_e( 'Fallback redirects', 'lmscrafter-user-menu-redirects' ); ?></h3></div>
    <div class="lmsc-v5-card-body">
        <p class="description" style="margin-bottom:14px;"><?php esc_html_e( 'After login and After logout apply when no matching Rule supplies that destination. After registration is a separate destination for newly created accounts.', 'lmscrafter-user-menu-redirects' ); ?></p>

        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><?php esc_html_e( 'After login', 'lmscrafter-user-menu-redirects' ); ?></th>
                <td>
                    <fieldset class="lmsc-v5-radio-group">
                        <label><input type="radio" name="lmsc_rsum_options[login_redirect_type]" value="default"  <?php checked( $o['login_redirect_type'] ?? '', 'default' ); ?>><?php esc_html_e( 'WordPress default', 'lmscrafter-user-menu-redirects' ); ?></label>
                        <label><input type="radio" name="lmsc_rsum_options[login_redirect_type]" value="custom"   <?php checked( $o['login_redirect_type'] ?? 'custom', 'custom' ); ?>><?php esc_html_e( 'A specific page', 'lmscrafter-user-menu-redirects' ); ?></label>
                        <label><input type="radio" name="lmsc_rsum_options[login_redirect_type]" value="home"     <?php checked( $o['login_redirect_type'] ?? '', 'home' ); ?>><?php esc_html_e( 'Home page', 'lmscrafter-user-menu-redirects' ); ?></label>
                        <label><input type="radio" name="lmsc_rsum_options[login_redirect_type]" value="referrer" <?php checked( $o['login_redirect_type'] ?? '', 'referrer' ); ?>><?php esc_html_e( 'Page they came from', 'lmscrafter-user-menu-redirects' ); ?></label>
                    </fieldset>
                    <input type="url" name="lmsc_rsum_options[login_redirect]" value="<?php echo esc_attr( $o['login_redirect'] ?? '' ); ?>" class="regular-text" style="margin-top:8px;" placeholder="https://example.com/dashboard/" list="lmsc-rsum-login-pages" />
                    <datalist id="lmsc-rsum-login-pages">
                        <?php foreach ( $destination_pages as $page ) : ?>
                            <option value="<?php echo esc_url( get_permalink( $page ) ); ?>"><?php echo esc_html( get_the_title( $page ) ); ?></option>
                        <?php endforeach; ?>
                    </datalist>
                    <p class="description"><?php esc_html_e( 'For a specific page, start typing its title or paste any complete URL.', 'lmscrafter-user-menu-redirects' ); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e( 'After logout', 'lmscrafter-user-menu-redirects' ); ?></th>
                <td>
                    <fieldset class="lmsc-v5-radio-group">
                        <label><input type="radio" name="lmsc_rsum_options[logout_redirect_type]" value="custom" <?php checked( $o['logout_redirect_type'] ?? 'custom', 'custom' ); ?>><?php esc_html_e( 'A specific page', 'lmscrafter-user-menu-redirects' ); ?></label>
                        <label><input type="radio" name="lmsc_rsum_options[logout_redirect_type]" value="home"   <?php checked( $o['logout_redirect_type'] ?? '', 'home' ); ?>><?php esc_html_e( 'Home page', 'lmscrafter-user-menu-redirects' ); ?></label>
                        <label><input type="radio" name="lmsc_rsum_options[logout_redirect_type]" value="login"  <?php checked( $o['logout_redirect_type'] ?? '', 'login' ); ?>><?php esc_html_e( 'Login page', 'lmscrafter-user-menu-redirects' ); ?></label>
                    </fieldset>
                    <input type="url" name="lmsc_rsum_options[logout_redirect]" value="<?php echo esc_attr( $o['logout_redirect'] ?? '' ); ?>" class="regular-text" style="margin-top:8px;" placeholder="<?php echo esc_attr( home_url( '/' ) ); ?>" list="lmsc-rsum-logout-pages" />
                    <datalist id="lmsc-rsum-logout-pages">
                        <?php foreach ( $destination_pages as $page ) : ?>
                            <option value="<?php echo esc_url( get_permalink( $page ) ); ?>"><?php echo esc_html( get_the_title( $page ) ); ?></option>
                        <?php endforeach; ?>
                    </datalist>
                    <p class="description"><?php esc_html_e( 'For a specific page, start typing its title or paste any complete URL.', 'lmscrafter-user-menu-redirects' ); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e( 'After registration', 'lmscrafter-user-menu-redirects' ); ?></th>
                <td>
                    <input type="url" name="lmsc_rsum_options[register_redirect]" value="<?php echo esc_attr( $o['register_redirect'] ?? '' ); ?>" class="regular-text" placeholder="https://example.com/welcome/" />
                    <p class="description"><?php esc_html_e( 'Where new users land after creating an account. Leave empty to use WordPress default.', 'lmscrafter-user-menu-redirects' ); ?></p>
                </td>
            </tr>
        </table>
    </div>
</div>

<div class="lmsc-v5-card">
    <div class="lmsc-v5-card-header"><h3><span class="dashicons dashicons-menu"></span> <?php esc_html_e( 'Menu integration', 'lmscrafter-user-menu-redirects' ); ?></h3></div>
    <div class="lmsc-v5-card-body">
        <p class="description" style="margin-bottom:14px;">
            <?php esc_html_e( 'Add smart Login / Logout / Register / Profile / Avatar / Username items in Appearance → Menus or as Navigation Link variations in the Site Editor.', 'lmscrafter-user-menu-redirects' ); ?>
        </p>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><?php esc_html_e( 'Mobile', 'lmscrafter-user-menu-redirects' ); ?></th>
                <td><label><input type="checkbox" name="lmsc_rsum_options[hide_on_mobile]" value="1" <?php checked( ! empty( $o['hide_on_mobile'] ) ); ?>> <?php esc_html_e( 'Hide plugin menu items on mobile devices', 'lmscrafter-user-menu-redirects' ); ?></label></td>
            </tr>
        </table>
    </div>
</div>

<div class="lmsc-v5-card lmsc-v5-avatar-card" id="lmsc-avatar-settings">
    <div class="lmsc-v5-card-header">
        <h3><span class="dashicons dashicons-admin-users"></span> <?php esc_html_e( 'Avatar style', 'lmscrafter-user-menu-redirects' ); ?></h3>
        <span class="lmsc-v5-card-subtitle"><?php esc_html_e( 'Used by the Avatar menu item ( #rsumavatar# )', 'lmscrafter-user-menu-redirects' ); ?></span>
    </div>
    <div class="lmsc-v5-card-body">
        <p class="description" style="margin-bottom:14px;">
            <?php esc_html_e( 'Polish the menu avatar — shape, border, hover, and an optional signed-in indicator. Changes appear live in the preview on the right.', 'lmscrafter-user-menu-redirects' ); ?>
        </p>

        <div class="lmsc-avatar-grid">
            <!-- Left: controls -->
            <div class="lmsc-avatar-controls">

                <!-- Enable + presets -->
                <div class="lmsc-avatar-row">
                    <label class="lmsc-avatar-toggle">
                        <input type="checkbox" name="lmsc_rsum_options[avatar_enabled]" value="1" <?php checked( ! empty( $o['avatar_enabled'] ) ); ?> data-av="enabled">
                        <span><?php esc_html_e( 'Show avatar in nav menus', 'lmscrafter-user-menu-redirects' ); ?></span>
                    </label>
                </div>

                <div class="lmsc-avatar-row">
                    <span class="lmsc-avatar-label"><?php esc_html_e( 'Quick presets', 'lmscrafter-user-menu-redirects' ); ?></span>
                    <div class="lmsc-avatar-presets" role="group" aria-label="<?php esc_attr_e( 'Style presets', 'lmscrafter-user-menu-redirects' ); ?>">
                        <button type="button" class="lmsc-avatar-preset is-recommended" data-preset="buddyboss"><?php esc_html_e( 'BuddyBoss (recommended)', 'lmscrafter-user-menu-redirects' ); ?></button>
                        <button type="button" class="lmsc-avatar-preset" data-preset="minimal"><?php esc_html_e( 'Minimal', 'lmscrafter-user-menu-redirects' ); ?></button>
                        <button type="button" class="lmsc-avatar-preset" data-preset="bold"><?php esc_html_e( 'Bold ring', 'lmscrafter-user-menu-redirects' ); ?></button>
                        <button type="button" class="lmsc-avatar-preset" data-preset="gradient"><?php esc_html_e( 'Gradient', 'lmscrafter-user-menu-redirects' ); ?></button>
                        <button type="button" class="lmsc-avatar-preset" data-preset="hex"><?php esc_html_e( 'Hexagon', 'lmscrafter-user-menu-redirects' ); ?></button>
                    </div>
                    <p class="description" style="margin:6px 0 0;font-size:11.5px;"><?php esc_html_e( 'Clicking a preset fills the fields below — click "Save changes" at the bottom to apply on the front end.', 'lmscrafter-user-menu-redirects' ); ?></p>
                </div>

                <!-- Size + shape -->
                <div class="lmsc-avatar-row lmsc-avatar-row-2col">
                    <div>
                        <span class="lmsc-avatar-label"><?php esc_html_e( 'Size', 'lmscrafter-user-menu-redirects' ); ?></span>
                        <select name="lmsc_rsum_options[avatar_size]" data-av="size">
                            <?php foreach ( [ 24, 28, 32, 36, 40, 48, 56, 64, 80, 96 ] as $s ) : ?>
                                <option value="<?php echo (int) $s; ?>" <?php selected( (int) $o['avatar_size'], $s ); ?>><?php echo (int) $s; ?> px</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <span class="lmsc-avatar-label"><?php esc_html_e( 'Shape', 'lmscrafter-user-menu-redirects' ); ?></span>
                        <div class="lmsc-avatar-shape-picker">
                            <?php foreach ( [
                                'circle'  => __( 'Circle',  'lmscrafter-user-menu-redirects' ),
                                'rounded' => __( 'Rounded', 'lmscrafter-user-menu-redirects' ),
                                'square'  => __( 'Square',  'lmscrafter-user-menu-redirects' ),
                                'hexagon' => __( 'Hexagon', 'lmscrafter-user-menu-redirects' ),
                            ] as $val => $lab ) : ?>
                                <label class="lmsc-avatar-shape" title="<?php echo esc_attr( $lab ); ?>">
                                    <input type="radio" name="lmsc_rsum_options[avatar_style]" value="<?php echo esc_attr( $val ); ?>" <?php checked( $o['avatar_style'], $val ); ?> data-av="shape">
                                    <span class="lmsc-avatar-shape-thumb lmsc-shape-<?php echo esc_attr( $val ); ?>"></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Border -->
                <div class="lmsc-avatar-row">
                    <span class="lmsc-avatar-label"><?php esc_html_e( 'Border', 'lmscrafter-user-menu-redirects' ); ?></span>
                    <div class="lmsc-avatar-segmented" role="radiogroup">
                        <?php foreach ( [ 'none' => __( 'None', 'lmscrafter-user-menu-redirects' ), 'solid' => __( 'Solid', 'lmscrafter-user-menu-redirects' ), 'gradient' => __( 'Gradient', 'lmscrafter-user-menu-redirects' ) ] as $val => $lab ) : ?>
                            <label>
                                <input type="radio" name="lmsc_rsum_options[avatar_border_type]" value="<?php echo esc_attr( $val ); ?>" <?php checked( $o['avatar_border_type'], $val ); ?> data-av="border-type">
                                <span><?php echo esc_html( $lab ); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="lmsc-avatar-row lmsc-avatar-row-2col" data-show-when-border="solid gradient">
                    <div>
                        <span class="lmsc-avatar-label"><?php esc_html_e( 'Border width', 'lmscrafter-user-menu-redirects' ); ?></span>
                        <select name="lmsc_rsum_options[avatar_border_width]" data-av="border-width">
                            <?php foreach ( [ 0, 1, 2, 3, 4, 5, 6 ] as $w ) : ?>
                                <option value="<?php echo (int) $w; ?>" <?php selected( (int) $o['avatar_border_width'], $w ); ?>><?php echo (int) $w; ?> px</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div data-show-when-border="solid">
                        <span class="lmsc-avatar-label"><?php esc_html_e( 'Border color', 'lmscrafter-user-menu-redirects' ); ?></span>
                        <input type="color" name="lmsc_rsum_options[avatar_border_color]" value="<?php echo esc_attr( $o['avatar_border_color'] ); ?>" data-av="border-color">
                    </div>
                </div>

                <div class="lmsc-avatar-row" data-show-when-border="gradient">
                    <span class="lmsc-avatar-label"><?php esc_html_e( 'Gradient', 'lmscrafter-user-menu-redirects' ); ?></span>
                    <div class="lmsc-avatar-gradient-row">
                        <input type="color" name="lmsc_rsum_options[avatar_gradient_start]" value="<?php echo esc_attr( $o['avatar_gradient_start'] ); ?>" data-av="grad-start" title="<?php esc_attr_e( 'Start', 'lmscrafter-user-menu-redirects' ); ?>">
                        <input type="color" name="lmsc_rsum_options[avatar_gradient_end]"   value="<?php echo esc_attr( $o['avatar_gradient_end'] ); ?>"   data-av="grad-end"   title="<?php esc_attr_e( 'End', 'lmscrafter-user-menu-redirects' ); ?>">
                        <select name="lmsc_rsum_options[avatar_gradient_angle]" data-av="grad-angle">
                            <?php foreach ( [ '0', '45', '90', '135', '180', '225', '270', '315' ] as $a ) : ?>
                                <option value="<?php echo esc_attr( $a ); ?>" <?php selected( (string) $o['avatar_gradient_angle'], $a ); ?>><?php echo esc_html( $a ); ?>°</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Effects -->
                <div class="lmsc-avatar-row">
                    <span class="lmsc-avatar-label"><?php esc_html_e( 'Effects', 'lmscrafter-user-menu-redirects' ); ?></span>
                    <div class="lmsc-avatar-effects">
                        <label class="lmsc-avatar-toggle">
                            <input type="checkbox" name="lmsc_rsum_options[avatar_shadow]" value="1" <?php checked( ! empty( $o['avatar_shadow'] ) ); ?> data-av="shadow">
                            <span><?php esc_html_e( 'Soft shadow', 'lmscrafter-user-menu-redirects' ); ?></span>
                        </label>
                        <label class="lmsc-avatar-toggle">
                            <input type="checkbox" name="lmsc_rsum_options[avatar_glow]" value="1" <?php checked( ! empty( $o['avatar_glow'] ) ); ?> data-av="glow">
                            <span><?php esc_html_e( 'Outer glow', 'lmscrafter-user-menu-redirects' ); ?></span>
                        </label>
                    </div>
                </div>

                <div class="lmsc-avatar-row">
                    <span class="lmsc-avatar-label"><?php esc_html_e( 'Hover animation', 'lmscrafter-user-menu-redirects' ); ?></span>
                    <select name="lmsc_rsum_options[avatar_hover_effect]" data-av="hover">
                        <?php foreach ( [
                            'none'   => __( 'None',           'lmscrafter-user-menu-redirects' ),
                            'scale'  => __( 'Scale up',       'lmscrafter-user-menu-redirects' ),
                            'lift'   => __( 'Lift + shadow',  'lmscrafter-user-menu-redirects' ),
                            'glow'   => __( 'Glow pulse',     'lmscrafter-user-menu-redirects' ),
                            'rotate' => __( 'Subtle rotate',  'lmscrafter-user-menu-redirects' ),
                        ] as $val => $lab ) : ?>
                            <option value="<?php echo esc_attr( $val ); ?>" <?php selected( $o['avatar_hover_effect'], $val ); ?>><?php echo esc_html( $lab ); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Signed-in indicator -->
                <div class="lmsc-avatar-row lmsc-avatar-row-2col">
                    <div>
                        <span class="lmsc-avatar-label"><?php esc_html_e( 'Signed-in status dot', 'lmscrafter-user-menu-redirects' ); ?></span>
                        <select name="lmsc_rsum_options[avatar_online_indicator]" data-av="online">
                            <option value="none" <?php selected( $o['avatar_online_indicator'], 'none' ); ?>><?php esc_html_e( 'Hide', 'lmscrafter-user-menu-redirects' ); ?></option>
                            <option value="dot"  <?php selected( $o['avatar_online_indicator'], 'dot' ); ?>><?php esc_html_e( 'Show coloured dot', 'lmscrafter-user-menu-redirects' ); ?></option>
                        </select>
                    </div>
                    <div data-show-when-online="dot">
                        <span class="lmsc-avatar-label"><?php esc_html_e( 'Dot color', 'lmscrafter-user-menu-redirects' ); ?></span>
                        <input type="color" name="lmsc_rsum_options[avatar_online_color]" value="<?php echo esc_attr( $o['avatar_online_color'] ); ?>" data-av="online-color">
                    </div>
                </div>

                <!-- Inline username -->
                <div class="lmsc-avatar-row">
                    <label class="lmsc-avatar-toggle">
                        <input type="checkbox" name="lmsc_rsum_options[avatar_show_name]" value="1" <?php checked( ! empty( $o['avatar_show_name'] ) ); ?> data-av="show-name">
                        <span><?php esc_html_e( 'Show user name next to avatar', 'lmscrafter-user-menu-redirects' ); ?></span>
                    </label>
                    <p class="description" style="margin:6px 0 0;"><?php esc_html_e( 'Uses the format and prefix set in Advanced options below.', 'lmscrafter-user-menu-redirects' ); ?></p>
                </div>
            </div>

            <!-- Right: live preview -->
            <aside class="lmsc-avatar-preview-pane">
                <span class="lmsc-avatar-preview-title"><?php esc_html_e( 'Live preview', 'lmscrafter-user-menu-redirects' ); ?></span>
                <div class="lmsc-avatar-preview-frame">
                    <ul class="lmsc-avatar-preview-menu" role="presentation">
                        <li><span><?php esc_html_e( 'Home', 'lmscrafter-user-menu-redirects' ); ?></span></li>
                        <li><span><?php esc_html_e( 'Courses', 'lmscrafter-user-menu-redirects' ); ?></span></li>
                        <li class="lmsc-avatar-preview-item">
                            <span class="lmsc-avatar-preview-wrap">
                                <span class="lmsc-avatar-preview-dot" hidden></span>
                                <span class="lmsc-avatar-preview-img" aria-hidden="true">
                                    <?php
                                    $current = wp_get_current_user();
                                    if ( $current && $current->exists() ) {
                                        echo get_avatar( $current->ID, 96, '', '', [ 'class' => 'lmsc-avatar-preview-real' ] );
                                    } else {
                                        echo '<span class="lmsc-avatar-preview-fallback">U</span>';
                                    }
                                    ?>
                                </span>
                            </span>
                            <span class="lmsc-avatar-preview-name" hidden>
                                <?php
                                $display = $current && $current->exists() ? $current->display_name : __( 'You', 'lmscrafter-user-menu-redirects' );
                                $prefix  = isset( $o['username_prefix'] ) && $o['username_prefix'] !== '' ? $o['username_prefix'] . ' ' : '';
                                echo esc_html( $prefix . $display );
                                ?>
                            </span>
                        </li>
                    </ul>
                </div>
                <p class="lmsc-avatar-preview-note"><?php esc_html_e( 'This mirrors how your avatar will look in a typical horizontal menu. Save changes to apply on the front-end.', 'lmscrafter-user-menu-redirects' ); ?></p>
            </aside>
        </div>
    </div>
</div>

<div class="lmsc-v5-card">
    <div class="lmsc-v5-card-header"><h3><span class="dashicons dashicons-hidden"></span> <?php esc_html_e( 'Admin access', 'lmscrafter-user-menu-redirects' ); ?></h3></div>
    <div class="lmsc-v5-card-body">
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><?php esc_html_e( 'Hide admin bar', 'lmscrafter-user-menu-redirects' ); ?></th>
                <td>
                    <label><input type="checkbox" name="lmsc_rsum_options[hide_admin_bar_enabled]" value="1" <?php checked( ! empty( $o['hide_admin_bar_enabled'] ) ); ?>> <?php esc_html_e( 'Enable for selected roles (administrators are always exempt)', 'lmscrafter-user-menu-redirects' ); ?></label>
                    <div class="lmsc-v5-roles" style="margin-top:10px;">
                        <?php
                        $saved = (array) ( $o['hide_admin_bar_roles'] ?? [] );
                        foreach ( $roles as $rk => $rn ) :
                            if ( ! empty( $role_definitions[ $rk ]['capabilities']['manage_options'] ) ) continue; ?>
                            <label><input type="checkbox" name="lmsc_rsum_options[hide_admin_bar_roles][]" value="<?php echo esc_attr( $rk ); ?>" <?php checked( in_array( $rk, $saved, true ) ); ?>> <?php echo esc_html( translate_user_role( $rn ) ); ?></label>
                        <?php endforeach; ?>
                    </div>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e( 'Block wp-admin', 'lmscrafter-user-menu-redirects' ); ?></th>
                <td>
                    <label><input type="checkbox" name="lmsc_rsum_options[restrict_admin_enabled]" value="1" <?php checked( ! empty( $o['restrict_admin_enabled'] ) ); ?>> <?php esc_html_e( 'Block wp-admin access for selected roles', 'lmscrafter-user-menu-redirects' ); ?></label>
                    <div class="lmsc-v5-roles" style="margin-top:10px;">
                        <?php
                        $saved_r = (array) ( $o['restrict_admin_roles'] ?? [] );
                        foreach ( $roles as $rk => $rn ) :
                            if ( ! empty( $role_definitions[ $rk ]['capabilities']['manage_options'] ) ) continue; ?>
                            <label><input type="checkbox" name="lmsc_rsum_options[restrict_admin_roles][]" value="<?php echo esc_attr( $rk ); ?>" <?php checked( in_array( $rk, $saved_r, true ) ); ?>> <?php echo esc_html( translate_user_role( $rn ) ); ?></label>
                        <?php endforeach; ?>
                    </div>
                    <input type="url" name="lmsc_rsum_options[restrict_admin_redirect]" value="<?php echo esc_attr( $o['restrict_admin_redirect'] ?? '' ); ?>" class="regular-text" style="margin-top:8px;" placeholder="<?php echo esc_attr( home_url( '/' ) ); ?>" />
                    <p class="description"><?php esc_html_e( 'Where to send users who try to load wp-admin. AJAX and form handlers are always allowed.', 'lmscrafter-user-menu-redirects' ); ?></p>
                </td>
            </tr>
        </table>
    </div>
</div>

<div class="lmsc-v5-card">
    <div class="lmsc-v5-card-body">
        <details class="lmsc-v5-advanced">
            <summary><?php esc_html_e( 'Advanced options', 'lmscrafter-user-menu-redirects' ); ?></summary>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php esc_html_e( 'First login redirect', 'lmscrafter-user-menu-redirects' ); ?></th>
                    <td>
                        <input type="url" name="lmsc_rsum_options[first_login_redirect]" value="<?php echo esc_attr( $o['first_login_redirect'] ?? '' ); ?>" class="regular-text" placeholder="https://example.com/welcome/" />
                        <p class="description"><?php esc_html_e( "Simple one-time fallback for a user's first login. A matching enabled rule on the Rules tab, including First Login Only, takes priority. Leave this empty if Rules fully own first-login routing.", 'lmscrafter-user-menu-redirects' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Username format (menu)', 'lmscrafter-user-menu-redirects' ); ?></th>
                    <td>
                        <select name="lmsc_rsum_options[username_format]">
                            <?php foreach ( [ 'display_name' => __( 'Display name', 'lmscrafter-user-menu-redirects' ), 'first_name' => __( 'First name', 'lmscrafter-user-menu-redirects' ), 'nickname' => __( 'Nickname', 'lmscrafter-user-menu-redirects' ), 'username' => __( 'Username', 'lmscrafter-user-menu-redirects' ) ] as $val => $lab ) : ?>
                                <option value="<?php echo esc_attr( $val ); ?>" <?php selected( $o['username_format'] ?? 'display_name', $val ); ?>><?php echo esc_html( $lab ); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="text" name="lmsc_rsum_options[username_prefix]" value="<?php echo esc_attr( $o['username_prefix'] ?? '' ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Optional prefix, e.g. Hi,', 'lmscrafter-user-menu-redirects' ); ?>" style="margin-left:6px;max-width:200px;" />
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Private activity data', 'lmscrafter-user-menu-redirects' ); ?></th>
                    <td>
                        <?php
                        // Missing keys mean an installation upgraded from a
                        // version where tracking was always active. Reflect
                        // that existing behaviour until the administrator
                        // explicitly saves a preference. Fresh installs store
                        // the opt-in defaults during activation.
                        $analytics_enabled = array_key_exists( 'analytics_enabled', $o ) ? ! empty( $o['analytics_enabled'] ) : true;
                        $logging_enabled   = array_key_exists( 'redirect_logging_enabled', $o ) ? ! empty( $o['redirect_logging_enabled'] ) : true;
                        ?>
                        <label style="display:block;margin-bottom:8px;">
                            <input type="checkbox" name="lmsc_rsum_options[analytics_enabled]" value="1" <?php checked( $analytics_enabled ); ?>>
                            <?php esc_html_e( 'Record login counts and last-login times for the administrator dashboard', 'lmscrafter-user-menu-redirects' ); ?>
                        </label>
                        <label style="display:block;margin-bottom:8px;">
                            <input type="checkbox" name="lmsc_rsum_options[redirect_logging_enabled]" value="1" <?php checked( $logging_enabled ); ?>>
                            <?php esc_html_e( 'Record redirect activity (user, matched rule and destination)', 'lmscrafter-user-menu-redirects' ); ?>
                        </label>
                        <label style="display:block;margin-bottom:8px;">
                            <input type="checkbox" name="lmsc_rsum_options[redirect_log_ip_enabled]" value="1" <?php checked( ! empty( $o['redirect_log_ip_enabled'] ) ); ?>>
                            <?php esc_html_e( 'Also store a masked IP address in redirect activity', 'lmscrafter-user-menu-redirects' ); ?>
                        </label>
                        <label>
                            <?php esc_html_e( 'Delete redirect activity after', 'lmscrafter-user-menu-redirects' ); ?>
                            <input type="number" name="lmsc_rsum_options[redirect_log_retention_days]" value="<?php echo esc_attr( (string) ( $o['redirect_log_retention_days'] ?? 30 ) ); ?>" min="1" max="365" class="small-text">
                            <?php esc_html_e( 'days', 'lmscrafter-user-menu-redirects' ); ?>
                        </label>
                        <p class="description"><?php esc_html_e( 'These activity records stay on this WordPress site. Optional installation reporting is configured separately below.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </td>
                </tr>
            </table>
        </details>
    </div>
</div>

<div class="lmsc-v5-card">
    <div class="lmsc-v5-card-header"><h3><?php esc_html_e( 'Installation reporting', 'lmscrafter-user-menu-redirects' ); ?></h3></div><div class="lmsc-v5-card-body">
    <label><input type="checkbox" name="lmsc_rsum_options[installation_reporting_enabled]" value="1" <?php checked( LMSC_RSUM_Telemetry::enabled() ); ?>> <?php esc_html_e( 'Share this website address and its administrator email with LMS Crafter.', 'lmscrafter-user-menu-redirects' ); ?></label>
    <p><?php esc_html_e( 'Sent to lmscrafter.com in the background, with the plugin version and environment needed to identify the installation. No redirect history or visitor activity is sent. Reporting stays off until you enable this option and save. Disable it to stop reporting.', 'lmscrafter-user-menu-redirects' ); ?></p>
</div></div>

<div class="lmsc-v5-submit-bar">
    <span class="description"><?php esc_html_e( 'Changes are saved across all sections at once.', 'lmscrafter-user-menu-redirects' ); ?></span>
    <?php submit_button( __( 'Save changes', 'lmscrafter-user-menu-redirects' ), 'primary', 'submit', false ); ?>
</div>

<script>
(function () {
    var card = document.getElementById('lmsc-avatar-settings');
    if ( ! card ) return;

    var $$ = function ( sel, root ) { return Array.prototype.slice.call( ( root || card ).querySelectorAll( sel ) ); };
    var $  = function ( sel, root ) { return ( root || card ).querySelector( sel ); };

    function val( av ) {
        var el = $('[data-av="' + av + '"]:checked') || $('[data-av="' + av + '"]');
        if ( ! el ) return '';
        return el.type === 'checkbox' ? el.checked : el.value;
    }

    function setVal( av, v ) {
        var els = $$('[data-av="' + av + '"]');
        els.forEach( function ( el ) {
            if ( el.type === 'checkbox' ) {
                el.checked = !! v;
            } else if ( el.type === 'radio' ) {
                el.checked = ( el.value === String( v ) );
            } else {
                el.value = v;
            }
        });
    }

    var SHAPE_RADIUS = { circle: '50%', rounded: '22%', square: '4px', hexagon: '50%' };

    function applyPreview() {
        var preview = $('.lmsc-avatar-preview-wrap');
        var img     = $('.lmsc-avatar-preview-img');
        var dot     = $('.lmsc-avatar-preview-dot');
        var name    = $('.lmsc-avatar-preview-name');
        if ( ! preview || ! img ) return;

        var enabled    = !! val('enabled');
        var size       = parseInt( val('size'), 10 ) || 36;
        var shape      = val('shape') || 'circle';
        var borderType = val('border-type') || 'solid';
        var borderW    = parseInt( val('border-width'), 10 ) || 0;
        var borderC    = val('border-color') || '#ffffff';
        var gradStart  = val('grad-start') || '#667eea';
        var gradEnd    = val('grad-end')   || '#764ba2';
        var gradAngle  = val('grad-angle') || '135';
        var shadow     = !! val('shadow');
        var glow       = !! val('glow');
        var hover      = val('hover') || 'none';
        var online     = val('online') || 'none';
        var onlineC    = val('online-color') || '#22c55e';
        var showName   = !! val('show-name');

        preview.style.opacity = enabled ? '1' : '0.45';

        img.style.width  = size + 'px';
        img.style.height = size + 'px';
        img.style.borderRadius = SHAPE_RADIUS[ shape ];
        img.style.overflow = 'hidden';
        img.style.display  = 'inline-block';
        img.style.position = 'relative';
        img.style.background = '#e2e8f0';
        img.style.boxSizing  = 'border-box';
        img.style.transition = 'transform .25s ease, box-shadow .25s ease, filter .25s ease';

        if ( shape === 'hexagon' ) {
            img.style.clipPath = 'polygon(50% 0%, 100% 25%, 100% 75%, 50% 100%, 0% 75%, 0% 25%)';
            img.style.borderRadius = '0';
        } else {
            img.style.clipPath = '';
        }

        if ( borderType === 'none' || borderW === 0 ) {
            img.style.border = '0 none';
            img.style.boxShadow = '';
            preview.style.padding = '0';
            preview.style.background = '';
        } else if ( borderType === 'solid' ) {
            img.style.border = borderW + 'px solid ' + borderC;
            preview.style.padding = '0';
            preview.style.background = '';
        } else {
            // Gradient ring fakery: pad + gradient background on wrapper
            img.style.border = '0 none';
            preview.style.padding = borderW + 'px';
            preview.style.background = 'linear-gradient(' + gradAngle + 'deg, ' + gradStart + ', ' + gradEnd + ')';
            preview.style.borderRadius = SHAPE_RADIUS[ shape ];
            if ( shape === 'hexagon' ) {
                preview.style.clipPath = 'polygon(50% 0%, 100% 25%, 100% 75%, 50% 100%, 0% 75%, 0% 25%)';
                preview.style.borderRadius = '0';
            } else {
                preview.style.clipPath = '';
            }
            preview.style.display = 'inline-block';
        }

        var shadows = [];
        if ( shadow ) shadows.push('0 3px 10px rgba(15,23,42,.20)');
        if ( glow ) {
            var glowC = ( borderType === 'gradient' ? gradStart : borderC );
            shadows.push('0 0 0 3px ' + glowC + '33', '0 0 10px ' + glowC + '33');
        }
        img.style.boxShadow = shadows.join(', ');

        // Online dot
        if ( online === 'dot' ) {
            dot.hidden = false;
            dot.style.background  = onlineC;
            dot.style.width       = Math.max( 8, Math.round( size * 0.28 ) ) + 'px';
            dot.style.height      = Math.max( 8, Math.round( size * 0.28 ) ) + 'px';
            dot.style.borderRadius = '50%';
            dot.style.border      = '2px solid #ffffff';
            dot.style.position    = 'absolute';
            dot.style.right       = '-2px';
            dot.style.bottom      = '-2px';
            dot.style.boxShadow   = '0 1px 2px rgba(0,0,0,.2)';
            preview.style.position = 'relative';
        } else {
            dot.hidden = true;
        }

        // Inline name
        name.hidden = ! showName;

        // Hover effect — preview when hovering the chip
        preview.dataset.hover = hover;
    }

    // Conditional fields (border-type-aware, online-indicator-aware)
    function applyConditional() {
        var borderType = val('border-type');
        $$('[data-show-when-border]').forEach( function ( el ) {
            var rules = el.getAttribute('data-show-when-border').split(/\s+/);
            el.style.display = rules.indexOf( borderType ) >= 0 ? '' : 'none';
        });
        var online = val('online');
        $$('[data-show-when-online]').forEach( function ( el ) {
            var rules = el.getAttribute('data-show-when-online').split(/\s+/);
            el.style.display = rules.indexOf( online ) >= 0 ? '' : 'none';
        });
    }

    // Presets — restrained, refined defaults. Each is a complete "look" the user can
    // start from and then tweak. Colours stay in tasteful ranges to avoid neon vibes.
    var PRESETS = {
        buddyboss: { size: '40', shape: 'circle',  'border-type': 'solid',    'border-width': '2', 'border-color': '#ffffff', shadow: true,  glow: false, hover: 'lift',   online: 'dot',  'online-color': '#22c55e' },
        minimal:   { size: '32', shape: 'circle',  'border-type': 'none',     'border-width': '0', 'border-color': '#ffffff', shadow: false, glow: false, hover: 'none',   online: 'none' },
        bold:      { size: '44', shape: 'circle',  'border-type': 'solid',    'border-width': '3', 'border-color': '#2563eb', shadow: true,  glow: false, hover: 'scale',  online: 'none' },
        gradient:  { size: '40', shape: 'circle',  'border-type': 'gradient', 'border-width': '2', 'grad-start': '#3b82f6', 'grad-end': '#06b6d4', 'grad-angle': '135', shadow: true, glow: false, hover: 'lift', online: 'none' },
        hex:       { size: '44', shape: 'hexagon', 'border-type': 'gradient', 'border-width': '2', 'grad-start': '#10b981', 'grad-end': '#2563eb', 'grad-angle': '90',  shadow: true, glow: false, hover: 'scale', online: 'none' }
    };

    $$('.lmsc-avatar-preset').forEach( function ( btn ) {
        btn.addEventListener('click', function () {
            var key = btn.getAttribute('data-preset');
            var p   = PRESETS[ key ];
            if ( ! p ) return;
            // Make sure the avatar is enabled when applying a preset
            setVal( 'enabled', true );
            Object.keys( p ).forEach( function ( k ) { setVal( k, p[ k ] ); });
            // Visual feedback — keep the button label intact, just mark it active.
            $$('.lmsc-avatar-preset').forEach( function ( b ) { b.classList.remove('is-active'); });
            btn.classList.add('is-active');
            applyConditional();
            applyPreview();

            // Soft toast inside the card so users know exactly what to do next.
            var toast = card.querySelector('.lmsc-avatar-toast');
            if ( ! toast ) {
                toast = document.createElement('div');
                toast.className = 'lmsc-avatar-toast';
                btn.closest('.lmsc-avatar-row').appendChild( toast );
            }
            toast.innerHTML = '<span class="dashicons dashicons-yes-alt"></span> '
                + '<strong>' + ( btn.textContent || 'Preset' ).trim() + '</strong> '
                + 'preset applied — scroll to the bottom and click <em>Save changes</em> to apply on the front end.';
            toast.classList.add('is-visible');

            // Briefly pulse the Save button so the next step is obvious.
            var save = document.querySelector('.lmsc-v5-submit-bar .button-primary');
            if ( save ) {
                save.classList.add('lmsc-pulse');
                setTimeout(function(){ save.classList.remove('lmsc-pulse'); }, 2500);
            }
        });
    });

    // Wire everything
    $$('[data-av]').forEach( function ( el ) {
        el.addEventListener( el.type === 'color' ? 'input' : 'change', function () {
            applyConditional();
            applyPreview();
        });
    });

    applyConditional();
    applyPreview();
})();
</script>
