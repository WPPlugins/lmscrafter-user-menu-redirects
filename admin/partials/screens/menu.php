<?php
/**
 * Menu: add account links, where they open, and how they look.
 *
 * In scope: $this->options (with defaults).
 *
 * @package LMSCRSUMRedirection
 * @since   6.0.0
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// This view is required from a class method; its variables are method-local.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$o            = $this->options;
$destinations = new LMSC_RSUM_Navigation_Destinations( $o );
$targets      = LMSC_RSUM_Menu_Links::targets();
$groups       = [];
foreach ( $targets as $target => $data ) {
    $groups[ $data['group'] ][ $target ] = $data['label'];
}
$me    = wp_get_current_user();
$names = [
    'display_name' => $me->display_name,
    'first_name'   => $me->first_name ?: $me->display_name,
    'nickname'     => $me->nickname ?: $me->display_name,
    'username'     => $me->user_login,
];

// Older versions stored the hover effect as on or off.
if ( in_array( $o['avatar_hover_effect'], [ true, 1, '1' ], true ) ) {
    $o['avatar_hover_effect'] = 'scale';
}

$items = array_values( array_filter( (array) $o['custom_menu_items'], 'is_array' ) ) ?: LMSC_RSUM_Activator::get_defaults()['custom_menu_items'];
$opens = [
    'profile'   => __( 'Account page', 'lmscrafter-user-menu-redirects' ),
    'dashboard' => __( 'WordPress dashboard', 'lmscrafter-user-menu-redirects' ),
    'logout'    => __( 'Log out', 'lmscrafter-user-menu-redirects' ),
    'custom'    => __( 'A page or URL', 'lmscrafter-user-menu-redirects' ),
];
$seen_by = [
    'all'           => __( 'All members', 'lmscrafter-user-menu-redirects' ),
    'edit_posts'    => __( 'People who can write posts', 'lmscrafter-user-menu-redirects' ),
    'administrator' => translate_user_role( 'Administrator' ),
] + LMSC_RSUM_Fields::member_roles();

/** Print one link of the account dropdown. */
$dropdown_row = static function ( string $index, array $item ) use ( $opens, $seen_by ): void {
    $name = LMSC_RSUM_Fields::name( 'custom_menu_items' ) . '[' . $index . ']';
    $type = isset( $opens[ $item['type'] ?? '' ] ) ? $item['type'] : 'custom';
    $role = (string) ( $item['role'] ?? 'all' );
    $role = 'dashboard' === $type && 'editor' === $role ? 'edit_posts' : $role;
    $icon = (string) ( $item['icon'] ?? '' );
    $icon = LMSC_RSUM_Icons::name( $icon ) ?: $icon;
    // An icon class typed in an old version stays available.
    $icons = [ '' => __( 'No icon', 'lmscrafter-user-menu-redirects' ) ] + LMSC_RSUM_Icons::choices() + ( '' !== $icon && '' === LMSC_RSUM_Icons::name( $icon ) ? [ $icon => $icon ] : [] );

    /** Print one dropdown of the row. */
    $choose = static function ( string $key, string $label, array $choices, string $current, string $attribute = '' ) use ( $name ): void {
        printf( '<select name="%s[%s]" aria-label="%s" %s>', esc_attr( $name ), esc_attr( $key ), esc_attr( $label ), esc_attr( $attribute ) );
        foreach ( $choices as $value => $text ) {
            printf( '<option value="%s"%s>%s</option>', esc_attr( (string) $value ), selected( $current, (string) $value, false ), esc_html( $text ) );
        }
        echo '</select>';
    };
    ?>
    <li data-dropdown-row>
        <button type="button" class="lra-grip" data-dropdown-up title="<?php esc_attr_e( 'Move up', 'lmscrafter-user-menu-redirects' ); ?>"><?php LMSC_RSUM_Fields::print_icon( 'up', 18 ); ?><span class="screen-reader-text"><?php esc_html_e( 'Move up', 'lmscrafter-user-menu-redirects' ); ?></span></button>
        <div class="lra-fields">
            <input type="text" name="<?php echo esc_attr( $name ); ?>[label]" value="<?php echo esc_attr( (string) ( $item['label'] ?? '' ) ); ?>" aria-label="<?php esc_attr_e( 'Link text', 'lmscrafter-user-menu-redirects' ); ?>" data-dropdown-label />
            <?php
            $choose( 'type', __( 'Opens', 'lmscrafter-user-menu-redirects' ), $opens, $type, 'data-dropdown-type' );
            $choose( 'role', __( 'Who sees it', 'lmscrafter-user-menu-redirects' ), $seen_by, $role );
            $choose( 'icon', __( 'Icon', 'lmscrafter-user-menu-redirects' ), $icons, $icon, 'data-dropdown-icon' );
            ?>
            <input type="text" inputmode="url" class="is-full" name="<?php echo esc_attr( $name ); ?>[url]" value="<?php echo esc_attr( (string) ( $item['url'] ?? '' ) ); ?>" list="lmsc-rsum-pages" autocomplete="off" placeholder="<?php esc_attr_e( 'Type a page name or paste a URL', 'lmscrafter-user-menu-redirects' ); ?>" data-dropdown-url aria-label="<?php esc_attr_e( 'Page or URL', 'lmscrafter-user-menu-redirects' ); ?>" <?php echo 'custom' === $type ? '' : 'hidden'; ?> />
            <?php if ( ! empty( $item['newtab'] ) ) : ?>
                <input type="hidden" name="<?php echo esc_attr( $name ); ?>[newtab]" value="1" />
            <?php endif; ?>
        </div>
        <button type="button" class="lra-icon-button" data-dropdown-remove title="<?php esc_attr_e( 'Remove', 'lmscrafter-user-menu-redirects' ); ?>"><?php LMSC_RSUM_Fields::print_icon( 'remove', 18 ); ?><span class="screen-reader-text"><?php esc_html_e( 'Remove', 'lmscrafter-user-menu-redirects' ); ?></span></button>
    </li>
    <?php
};
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only messages after a finished action.
$added = isset( $_GET['links_added'] ) ? absint( $_GET['links_added'] ) : null;
$error = isset( $_GET['links_error'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['links_error'] ) ) : '';
// phpcs:enable WordPress.Security.NonceVerification.Recommended
?>
<div class="lra-page-head">
    <div>
        <h2 class="lra-title"><?php esc_html_e( 'Menu', 'lmscrafter-user-menu-redirects' ); ?></h2>
        <p class="lra-muted"><?php esc_html_e( 'The account links in your menu and how they look.', 'lmscrafter-user-menu-redirects' ); ?></p>
    </div>
</div>

<?php if ( null !== $added ) : ?>
    <div class="notice notice-success is-dismissible inline"><p>
        <?php
        /* translators: %d: number of links. */
        echo esc_html( $added ? sprintf( _n( '%d link added to your menu.', '%d links added to your menu.', $added, 'lmscrafter-user-menu-redirects' ), $added ) : __( 'These links were already in that menu, so nothing was added.', 'lmscrafter-user-menu-redirects' ) );
        ?>
    </p></div>
<?php elseif ( '' !== $error ) : ?>
    <div class="notice notice-error inline" role="alert"><p><?php esc_html_e( 'The links were not added. Choose a menu and at least one link, then try again.', 'lmscrafter-user-menu-redirects' ); ?></p></div>
<?php endif; ?>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="lra-card" id="lmsc-add-links">
    <?php wp_nonce_field( LMSC_RSUM_Menu_Links::ACTION ); ?>
    <input type="hidden" name="action" value="<?php echo esc_attr( LMSC_RSUM_Menu_Links::ACTION ); ?>" />
    <div class="lra-head">
        <div>
            <h3><?php esc_html_e( 'Add account links', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <p class="lra-muted">
                <?php
                printf(
                    /* translators: %s: link to the menu editor. */
                    esc_html__( 'Any link can have an icon and be limited to roles or members. Set that in %s.', 'lmscrafter-user-menu-redirects' ),
                    '<a href="' . esc_url( admin_url( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ? 'site-editor.php?path=/navigation' : 'nav-menus.php' ) ) . '">' . esc_html__( 'the menu editor', 'lmscrafter-user-menu-redirects' ) . '</a>'
                );
                ?>
            </p>
        </div>
        <?php if ( $groups ) : ?>
            <div class="lra-actions">
                <select name="menu" aria-label="<?php esc_attr_e( 'Menu', 'lmscrafter-user-menu-redirects' ); ?>" required>
                    <?php if ( count( $targets ) > 1 ) : ?>
                        <option value=""><?php esc_html_e( 'Choose a menu', 'lmscrafter-user-menu-redirects' ); ?></option>
                    <?php endif; ?>
                    <?php foreach ( $groups as $group => $choices ) : ?>
                        <optgroup label="<?php echo esc_attr( $group ); ?>">
                            <?php foreach ( $choices as $target => $label ) : ?>
                                <option value="<?php echo esc_attr( $target ); ?>"><?php echo esc_html( $label ); ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="lra-button is-primary"><?php esc_html_e( 'Add links to this menu', 'lmscrafter-user-menu-redirects' ); ?></button>
            </div>
        <?php endif; ?>
    </div>
    <?php if ( $groups ) : ?>
        <div class="lra-pick">
            <?php foreach ( LMSC_RSUM_Menu_Links::links() as $marker => $link ) : ?>
                <label><input type="checkbox" name="links[]" value="<?php echo esc_attr( $marker ); ?>" <?php checked( LMSC_RSUM_Menu_Links::LOGIN_LOGOUT === $marker ); ?> /> <span><strong><?php echo esc_html( $link['title'] ); ?></strong><span class="lra-muted"><?php echo esc_html( $link['text'] ); ?></span></span></label>
            <?php endforeach; ?>
        </div>
    <?php else : ?>
        <p class="lra-empty">
            <?php esc_html_e( 'This site has no menu yet.', 'lmscrafter-user-menu-redirects' ); ?>
            <a href="<?php echo esc_url( admin_url( 'nav-menus.php' ) ); ?>"><?php esc_html_e( 'Create a menu', 'lmscrafter-user-menu-redirects' ); ?></a>
        </p>
    <?php endif; ?>
</form>

<?php LMSC_RSUM_Settings::open_form( 'menu' ); ?>
    <section class="lra-card lra-menu-preview" aria-label="<?php esc_attr_e( 'How your menu looks', 'lmscrafter-user-menu-redirects' ); ?>">
        <div class="lra-designer-bar">
            <strong><?php esc_html_e( 'How your menu looks', 'lmscrafter-user-menu-redirects' ); ?></strong>
            <div class="lra-segments">
                <button type="button" aria-pressed="false" data-viewer="visitor"><?php esc_html_e( 'Visitor', 'lmscrafter-user-menu-redirects' ); ?></button>
                <button type="button" aria-pressed="true" data-viewer="member"><?php esc_html_e( 'Member', 'lmscrafter-user-menu-redirects' ); ?></button>
            </div>
        </div>
        <div class="lra-menu-stage">
            <div class="lra-menu-bar">
                <strong><?php echo esc_html( get_bloginfo( 'name' ) ); ?></strong>
                <span><?php esc_html_e( 'Courses', 'lmscrafter-user-menu-redirects' ); ?></span>
                <span><?php esc_html_e( 'About', 'lmscrafter-user-menu-redirects' ); ?></span>
                <span data-viewer-only="visitor" hidden><?php esc_html_e( 'Log In', 'lmscrafter-user-menu-redirects' ); ?></span>
                <span data-viewer-only="visitor" hidden><?php esc_html_e( 'Register', 'lmscrafter-user-menu-redirects' ); ?></span>
                <span class="lmsc-avatar-preview-item" data-viewer-only="member">
                    <span class="lmsc-avatar-preview-shell">
                        <span class="lmsc-avatar-preview-ring"><?php echo get_avatar( $me->ID, 96, '', '', [ 'class' => 'lmsc-avatar-preview-img' ] ); ?></span>
                        <span class="lmsc-avatar-preview-dot"></span>
                    </span>
                    <span class="lmsc-avatar-preview-name" data-names="<?php echo esc_attr( (string) wp_json_encode( $names ) ); ?>"></span>
                </span>
            </div>
            <div class="lra-menu-dropdown" data-menu-dropdown>
                <div><strong><?php echo esc_html( $me->display_name ); ?></strong><span class="lra-muted"><?php echo esc_html( $me->user_email ); ?></span></div>
                <ul></ul>
            </div>
        </div>
    </section>

    <div class="lra-columns">
        <div class="lra-stack">
            <section class="lra-card">
                <div class="lra-head">
                    <div>
                        <h3><?php esc_html_e( 'Where the links open', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p class="lra-muted"><?php esc_html_e( 'Leave a page empty and LoginRoute finds it for you.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <?php
                foreach ( [
                    'login_url'    => [ __( 'Login page', 'lmscrafter-user-menu-redirects' ), $destinations->login(), '' ],
                    'register_url' => [ __( 'Register page', 'lmscrafter-user-menu-redirects' ), $destinations->registration(), __( 'The Register link is hidden: WordPress registration is off and no page is set.', 'lmscrafter-user-menu-redirects' ) ],
                    'profile_url'  => [ __( 'Account page', 'lmscrafter-user-menu-redirects' ), $destinations->profile(), __( 'Profile, photo, and name are hidden until you choose an account page.', 'lmscrafter-user-menu-redirects' ) ],
                ] as $key => $link ) :
                    $id = 'lmsc-' . str_replace( '_', '-', $key );
                    ?>
                    <div class="lra-row">
                        <label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $link[0] ); ?></label>
                        <div>
                            <?php LMSC_RSUM_Fields::page( LMSC_RSUM_Fields::name( $key ), (string) $o[ $key ], $id, __( 'Found automatically', 'lmscrafter-user-menu-redirects' ), $id . '-help' ); ?>
                            <p class="lra-muted" id="<?php echo esc_attr( $id ); ?>-help"><?php LMSC_RSUM_Fields::opens( $link[1], $link[2] ); ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </section>

            <section class="lra-card">
                <div class="lra-head"><h3><?php esc_html_e( 'Small screens', 'lmscrafter-user-menu-redirects' ); ?></h3></div>
                <div class="lra-toggle"><?php LMSC_RSUM_Fields::toggle( 'hide_on_mobile', ! empty( $o['hide_on_mobile'] ), __( 'Hide account links on phones', 'lmscrafter-user-menu-redirects' ), __( 'Login, logout, and account items disappear on screens up to 782 pixels wide.', 'lmscrafter-user-menu-redirects' ) ); ?></div>
            </section>

            <section class="lra-card">
                <div class="lra-head">
                    <div>
                        <h3><?php esc_html_e( 'Account dropdown', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p class="lra-muted"><?php esc_html_e( 'A small menu that opens from the photo.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="lra-toggle"><?php LMSC_RSUM_Fields::toggle( 'dropdown_menu_enabled', ! empty( $o['dropdown_menu_enabled'] ), __( 'Open a dropdown from the photo', 'lmscrafter-user-menu-redirects' ), __( 'When off, the photo links to the account page.', 'lmscrafter-user-menu-redirects' ) ); ?></div>
                <div data-depends="dropdown_menu_enabled" data-values="1">
                    <ol class="lra-dropdown-rows" data-dropdown-rows>
                        <?php foreach ( $items as $index => $item ) { $dropdown_row( (string) $index, $item ); } ?>
                    </ol>
                    <template id="lmsc-dropdown-row"><?php $dropdown_row( '__index__', [ 'type' => 'custom', 'role' => 'all' ] ); ?></template>
                    <div class="lra-foot"><button type="button" class="lra-button" data-dropdown-add><?php esc_html_e( 'Add link', 'lmscrafter-user-menu-redirects' ); ?></button></div>
                </div>
            </section>
        </div>

        <div class="lra-stack">
            <section class="lra-card" id="lmsc-avatar-settings">
                <div class="lra-head"><h3><?php esc_html_e( 'Photo', 'lmscrafter-user-menu-redirects' ); ?></h3></div>
                <div class="lra-toggle"><?php LMSC_RSUM_Fields::toggle( 'avatar_enabled', ! empty( $o['avatar_enabled'] ), __( 'Show the User Avatar item', 'lmscrafter-user-menu-redirects' ), __( 'When off, the item disappears from every menu.', 'lmscrafter-user-menu-redirects' ) ); ?></div>
                <div class="lra-row">
                    <label for="lmsc-avatar-preset"><?php esc_html_e( 'Ready style', 'lmscrafter-user-menu-redirects' ); ?></label>
                    <div>
                        <select id="lmsc-avatar-preset">
                            <option value=""><?php esc_html_e( 'Choose one to fill in the options below', 'lmscrafter-user-menu-redirects' ); ?></option>
                            <option value="community"><?php esc_html_e( 'Community: round with a signed-in dot', 'lmscrafter-user-menu-redirects' ); ?></option>
                            <option value="minimal"><?php esc_html_e( 'Minimal: small and plain', 'lmscrafter-user-menu-redirects' ); ?></option>
                            <option value="bold"><?php esc_html_e( 'Bold ring', 'lmscrafter-user-menu-redirects' ); ?></option>
                            <option value="gradient"><?php esc_html_e( 'Two-color ring', 'lmscrafter-user-menu-redirects' ); ?></option>
                            <option value="hex"><?php esc_html_e( 'Hexagon', 'lmscrafter-user-menu-redirects' ); ?></option>
                        </select>
                    </div>
                </div>
                <div class="lra-row">
                    <span><?php esc_html_e( 'Shape and size', 'lmscrafter-user-menu-redirects' ); ?></span>
                    <div class="lra-fields">
                        <?php
                        LMSC_RSUM_Fields::select( $o, 'avatar_style', [
                            'circle'  => __( 'Circle', 'lmscrafter-user-menu-redirects' ),
                            'rounded' => __( 'Rounded', 'lmscrafter-user-menu-redirects' ),
                            'square'  => __( 'Square', 'lmscrafter-user-menu-redirects' ),
                            'hexagon' => __( 'Hexagon', 'lmscrafter-user-menu-redirects' ),
                        ], 'lmsc-avatar-style', __( 'Shape', 'lmscrafter-user-menu-redirects' ) );
                        $sizes = [ 24, 28, 32, 36, 40, 48, 56, 64, 80, 96 ];
                        LMSC_RSUM_Fields::select( $o, 'avatar_size', array_combine( $sizes, array_map( static fn( $size ) => $size . ' px', $sizes ) ), 'lmsc-avatar-size', __( 'Size', 'lmscrafter-user-menu-redirects' ) );
                        ?>
                    </div>
                </div>
                <div class="lra-row">
                    <span><?php esc_html_e( 'Border', 'lmscrafter-user-menu-redirects' ); ?></span>
                    <div class="lra-fields">
                        <?php
                        LMSC_RSUM_Fields::select( $o, 'avatar_border_type', [
                            'none'     => __( 'No border', 'lmscrafter-user-menu-redirects' ),
                            'solid'    => __( 'One color', 'lmscrafter-user-menu-redirects' ),
                            'gradient' => __( 'Two colors', 'lmscrafter-user-menu-redirects' ),
                        ], 'lmsc-avatar-border', __( 'Border', 'lmscrafter-user-menu-redirects' ) );
                        ?>
                        <span data-depends="avatar_border_type" data-values="solid gradient"><?php LMSC_RSUM_Fields::select( $o, 'avatar_border_width', [ 0 => '0 px', 1 => '1 px', 2 => '2 px', 3 => '3 px', 4 => '4 px', 5 => '5 px', 6 => '6 px' ], 'lmsc-avatar-border-width', __( 'Border width', 'lmscrafter-user-menu-redirects' ) ); ?></span>
                        <?php
                        foreach ( [
                            'avatar_border_color'   => [ 'solid', __( 'Border color', 'lmscrafter-user-menu-redirects' ) ],
                            'avatar_gradient_start' => [ 'gradient', __( 'First color', 'lmscrafter-user-menu-redirects' ) ],
                            'avatar_gradient_end'   => [ 'gradient', __( 'Second color', 'lmscrafter-user-menu-redirects' ) ],
                        ] as $key => $color ) {
                            printf( '<input type="color" name="%s" value="%s" aria-label="%s" title="%s" data-depends="avatar_border_type" data-values="%s" />', esc_attr( LMSC_RSUM_Fields::name( $key ) ), esc_attr( (string) $o[ $key ] ), esc_attr( $color[1] ), esc_attr( $color[1] ), esc_attr( $color[0] ) );
                        }
                        ?>
                        <span data-depends="avatar_border_type" data-values="gradient">
                            <?php
                            $angles = [ '0', '45', '90', '135', '180', '225', '270', '315' ];
                            LMSC_RSUM_Fields::select( $o, 'avatar_gradient_angle', array_combine( $angles, array_map( static fn( $angle ) => $angle . '°', $angles ) ), 'lmsc-avatar-angle', __( 'Direction of the two colors', 'lmscrafter-user-menu-redirects' ) );
                            ?>
                        </span>
                    </div>
                </div>
                <div class="lra-row">
                    <label for="lmsc-avatar-hover"><?php esc_html_e( 'Under the mouse', 'lmscrafter-user-menu-redirects' ); ?></label>
                    <div>
                        <?php
                        LMSC_RSUM_Fields::select( $o, 'avatar_hover_effect', [
                            'none'   => __( 'Nothing happens', 'lmscrafter-user-menu-redirects' ),
                            'scale'  => __( 'Grow', 'lmscrafter-user-menu-redirects' ),
                            'lift'   => __( 'Lift', 'lmscrafter-user-menu-redirects' ),
                            'glow'   => __( 'Glow', 'lmscrafter-user-menu-redirects' ),
                            'rotate' => __( 'Tilt', 'lmscrafter-user-menu-redirects' ),
                        ], 'lmsc-avatar-hover' );
                        ?>
                    </div>
                </div>
                <div class="lra-toggle"><?php LMSC_RSUM_Fields::toggle( 'avatar_shadow', ! empty( $o['avatar_shadow'] ), __( 'Soft shadow', 'lmscrafter-user-menu-redirects' ), __( 'Lifts the photo off the page.', 'lmscrafter-user-menu-redirects' ) ); ?></div>
                <div class="lra-toggle"><?php LMSC_RSUM_Fields::toggle( 'avatar_glow', ! empty( $o['avatar_glow'] ), __( 'Outer glow', 'lmscrafter-user-menu-redirects' ), __( 'A glow in the border color.', 'lmscrafter-user-menu-redirects' ) ); ?></div>
                <div class="lra-row">
                    <label for="lmsc-avatar-dot"><?php esc_html_e( 'Signed-in dot', 'lmscrafter-user-menu-redirects' ); ?></label>
                    <div class="lra-fields">
                        <?php LMSC_RSUM_Fields::select( $o, 'avatar_online_indicator', [ 'none' => __( 'Hide', 'lmscrafter-user-menu-redirects' ), 'dot' => __( 'Show', 'lmscrafter-user-menu-redirects' ) ], 'lmsc-avatar-dot' ); ?>
                        <input type="color" name="<?php echo esc_attr( LMSC_RSUM_Fields::name( 'avatar_online_color' ) ); ?>" value="<?php echo esc_attr( (string) $o['avatar_online_color'] ); ?>" aria-label="<?php esc_attr_e( 'Dot color', 'lmscrafter-user-menu-redirects' ); ?>" data-depends="avatar_online_indicator" data-values="dot" />
                    </div>
                </div>
            </section>

            <section class="lra-card">
                <div class="lra-head">
                    <div>
                        <h3><?php esc_html_e( 'Name', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p class="lra-muted"><?php esc_html_e( 'Used by the Username item and beside the photo.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="lra-toggle"><?php LMSC_RSUM_Fields::toggle( 'avatar_show_name', ! empty( $o['avatar_show_name'] ), __( 'Show the name beside the photo', 'lmscrafter-user-menu-redirects' ) ); ?></div>
                <div class="lra-row">
                    <label for="lmsc-username-format"><?php esc_html_e( 'Which name', 'lmscrafter-user-menu-redirects' ); ?></label>
                    <div>
                        <?php
                        LMSC_RSUM_Fields::select( $o, 'username_format', [
                            'display_name' => __( 'Display name', 'lmscrafter-user-menu-redirects' ),
                            'first_name'   => __( 'First name', 'lmscrafter-user-menu-redirects' ),
                            'nickname'     => __( 'Nickname', 'lmscrafter-user-menu-redirects' ),
                            'username'     => __( 'Username', 'lmscrafter-user-menu-redirects' ),
                        ], 'lmsc-username-format' );
                        ?>
                    </div>
                </div>
                <div class="lra-row">
                    <label for="lmsc-username-prefix"><?php esc_html_e( 'Text before it', 'lmscrafter-user-menu-redirects' ); ?></label>
                    <div><input type="text" id="lmsc-username-prefix" name="<?php echo esc_attr( LMSC_RSUM_Fields::name( 'username_prefix' ) ); ?>" value="<?php echo esc_attr( (string) $o['username_prefix'] ); ?>" placeholder="<?php esc_attr_e( 'Hi,', 'lmscrafter-user-menu-redirects' ); ?>" /></div>
                </div>
                <div class="lra-row">
                    <span><?php esc_html_e( 'Letters', 'lmscrafter-user-menu-redirects' ); ?></span>
                    <div class="lra-fields">
                        <?php
                        LMSC_RSUM_Fields::select( $o, 'username_font_weight', [
                            'normal' => __( 'Normal', 'lmscrafter-user-menu-redirects' ),
                            '500'    => __( 'Medium', 'lmscrafter-user-menu-redirects' ),
                            '600'    => __( 'Semi-bold', 'lmscrafter-user-menu-redirects' ),
                            'bold'   => __( 'Bold', 'lmscrafter-user-menu-redirects' ),
                        ], 'lmsc-username-weight', __( 'Weight', 'lmscrafter-user-menu-redirects' ) );
                        ?>
                        <input type="text" id="lmsc-username-color" name="<?php echo esc_attr( LMSC_RSUM_Fields::name( 'username_color' ) ); ?>" value="<?php echo esc_attr( (string) $o['username_color'] ); ?>" placeholder="<?php esc_attr_e( 'Theme color', 'lmscrafter-user-menu-redirects' ); ?>" aria-label="<?php esc_attr_e( 'Name color', 'lmscrafter-user-menu-redirects' ); ?>" pattern="#([0-9A-Fa-f]{3}|[0-9A-Fa-f]{6})" title="<?php esc_attr_e( 'A color code such as #1d4ed8, or empty for the theme color', 'lmscrafter-user-menu-redirects' ); ?>" />
                    </div>
                </div>
            </section>
        </div>
    </div>
    <div class="lra-save-bar"><?php LMSC_RSUM_Fields::save_bar(); ?></div>
</form>
