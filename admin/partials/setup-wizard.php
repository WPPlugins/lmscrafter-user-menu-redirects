<?php
/**
 * Setup wizard: one form, then a confirmation.
 *
 * In scope (set by LMSC_RSUM_Setup_Wizard::render):
 *   $options             Current options, merged with defaults.
 *   $goals               Parts that start switched on.
 *   $navigation_targets  Menus and theme locations that can take the link.
 *   $menu_target         Selected menu target, or an empty string.
 *
 * @package LMSCRSUMRedirection
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// This view is required from a class method; its variables are method-local.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$settings_url     = admin_url( 'admin.php?page=rsum-settings' );
$uses_site_editor = function_exists( 'wp_is_block_theme' ) && wp_is_block_theme();
$target_groups    = [];
foreach ( $navigation_targets as $value => $target ) {
    $target_groups[ $target['group'] ?? __( 'Navigation', 'lmscrafter-user-menu-redirects' ) ][ $value ] = $target['label'] ?? $value;
}

/** Open one switchable part of the form. */
$open_part = static function ( string $goal, string $title, string $description ) use ( $goals ): void {
    ?>
    <section class="lra-toggle lmsc-wizard-part">
        <span class="lra-switch lmsc-wizard-switch"><input type="checkbox" role="switch" id="lmsc-wizard-goal-<?php echo esc_attr( $goal ); ?>" name="wizard_goals[]" value="<?php echo esc_attr( $goal ); ?>" <?php checked( in_array( $goal, $goals, true ) ); ?> /><span aria-hidden="true"></span></span>
        <span class="lra-toggle-text"><label for="lmsc-wizard-goal-<?php echo esc_attr( $goal ); ?>"><?php echo esc_html( $title ); ?></label><span class="lra-muted"><?php echo esc_html( $description ); ?></span></span>
        <div class="lra-toggle-more lmsc-wizard-fields">
    <?php
};
$close_part = static function (): void {
    echo '</div></section>';
};

/** Print a destination selector with a page or URL field for "A specific page". */
$destination = static function ( string $direction, string $label, array $choices ) use ( $options ): void {
    $type = (string) $options[ $direction . '_redirect_type' ];
    $url  = (string) $options[ $direction . '_redirect' ];
    $id   = 'lmsc-wizard-' . $direction;
    ?>
    <label for="<?php echo esc_attr( $id ); ?>-type"><?php echo esc_html( $label ); ?></label>
    <select id="<?php echo esc_attr( $id ); ?>-type" name="<?php echo esc_attr( $direction ); ?>_redirect_type" data-destination>
        <?php foreach ( $choices as $value => $choice ) : ?>
            <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $type, $value ); ?>><?php echo esc_html( $choice ); ?></option>
        <?php endforeach; ?>
    </select>
    <input type="text" inputmode="url" name="<?php echo esc_attr( $direction ); ?>_redirect" value="<?php echo esc_attr( $url ); ?>" list="lmsc-rsum-pages" autocomplete="off"
           placeholder="<?php esc_attr_e( 'Type a page name or paste a URL', 'lmscrafter-user-menu-redirects' ); ?>" aria-label="<?php esc_attr_e( 'Page or URL', 'lmscrafter-user-menu-redirects' ); ?>" <?php echo 'custom' === $type ? '' : 'hidden'; ?> />
    <?php
};
?>
<div class="lra lra-wizard">
    <header>
        <img src="<?php echo esc_url( LMSC_RSUM_PLUGIN_URL . 'admin/images/icon.svg' ); ?>" alt="" width="40" height="40" />
        <h1><?php esc_html_e( 'Set up LoginRoute', 'lmscrafter-user-menu-redirects' ); ?></h1>
        <a class="lra-button lra-push" href="<?php echo esc_url( $settings_url ); ?>"><?php esc_html_e( 'Skip setup', 'lmscrafter-user-menu-redirects' ); ?></a>
    </header>
    <hr class="wp-header-end">

    <form id="lmsc-wizard-form" class="lra-card" novalidate>
        <div class="lra-head"><div>
            <h2><?php esc_html_e( 'What do you want to set up?', 'lmscrafter-user-menu-redirects' ); ?></h2>
            <p class="lra-muted"><?php esc_html_e( 'You can change all of this later.', 'lmscrafter-user-menu-redirects' ); ?></p>
        </div></div>

        <?php
        $open_part(
            'menu_links',
            __( 'Add a Log In / Log Out link to my menu', 'lmscrafter-user-menu-redirects' ),
            __( 'Visitors see Log In. Signed-in members see Log Out.', 'lmscrafter-user-menu-redirects' )
        );
        ?>
        <?php if ( ! empty( $target_groups ) ) : ?>
            <label for="lmsc-wizard-menu"><?php esc_html_e( 'Menu', 'lmscrafter-user-menu-redirects' ); ?></label>
            <select id="lmsc-wizard-menu" name="menu_target">
                <option value=""><?php esc_html_e( 'Choose a menu', 'lmscrafter-user-menu-redirects' ); ?></option>
                <?php foreach ( $target_groups as $group => $targets ) : ?>
                    <optgroup label="<?php echo esc_attr( $group ); ?>">
                        <?php foreach ( $targets as $value => $label ) : ?>
                            <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $menu_target, $value ); ?>><?php echo esc_html( $label ); ?></option>
                        <?php endforeach; ?>
                    </optgroup>
                <?php endforeach; ?>
            </select>
        <?php else : ?>
            <p>
                <?php esc_html_e( 'This site has no menu yet. Create one, then reload this page.', 'lmscrafter-user-menu-redirects' ); ?>
                <a href="<?php echo esc_url( admin_url( $uses_site_editor ? 'site-editor.php?path=/navigation' : 'nav-menus.php?action=edit&menu=0' ) ); ?>"><?php esc_html_e( 'Create a menu', 'lmscrafter-user-menu-redirects' ); ?></a>
            </p>
        <?php endif; ?>
        <?php
        $close_part();

        $open_part(
            'login_redirect',
            __( 'Choose where people go after login', 'lmscrafter-user-menu-redirects' ),
            __( 'Applies to everyone. Add redirects for roles, courses, or memberships afterwards.', 'lmscrafter-user-menu-redirects' )
        );
        $destination( 'login', __( 'Send them to', 'lmscrafter-user-menu-redirects' ), [
            'home'     => __( 'Home page', 'lmscrafter-user-menu-redirects' ),
            'custom'   => __( 'A specific page', 'lmscrafter-user-menu-redirects' ),
            'referrer' => __( 'The page they came from', 'lmscrafter-user-menu-redirects' ),
            'default'  => __( 'WordPress default', 'lmscrafter-user-menu-redirects' ),
        ] );
        $close_part();

        $open_part(
            'logout_redirect',
            __( 'Choose where people go after logout', 'lmscrafter-user-menu-redirects' ),
            __( 'WordPress shows its own login screen unless you pick a page.', 'lmscrafter-user-menu-redirects' )
        );
        $destination( 'logout', __( 'Send them to', 'lmscrafter-user-menu-redirects' ), [
            'home'    => __( 'Home page', 'lmscrafter-user-menu-redirects' ),
            'login'   => __( 'Login page', 'lmscrafter-user-menu-redirects' ),
            'custom'  => __( 'A specific page', 'lmscrafter-user-menu-redirects' ),
            'default' => __( 'WordPress default', 'lmscrafter-user-menu-redirects' ),
        ] );
        $close_part();

        $open_part(
            'hide_admin_bar',
            __( 'Hide the WordPress toolbar from members', 'lmscrafter-user-menu-redirects' ),
            __( 'Administrators always keep it.', 'lmscrafter-user-menu-redirects' )
        );
        ?>
        <div class="lra-roles" role="group" aria-label="<?php esc_attr_e( 'Hide it for', 'lmscrafter-user-menu-redirects' ); ?>">
            <?php
            $hidden_roles = (array) $options['hide_admin_bar_roles'] ?: [ 'subscriber', 'customer' ];
            foreach ( LMSC_RSUM_Fields::member_roles() as $role => $role_name ) :
                ?>
                <label class="lra-check"><input type="checkbox" name="hide_admin_bar_roles[]" value="<?php echo esc_attr( $role ); ?>" <?php checked( in_array( $role, $hidden_roles, true ) ); ?> /> <?php echo esc_html( $role_name ); ?></label>
            <?php endforeach; ?>
        </div>
        <?php $close_part(); ?>

        <?php LMSC_RSUM_Fields::page_list(); ?>

        <div class="lra-foot">
            <button type="submit" class="lra-button is-primary"><?php esc_html_e( 'Save setup', 'lmscrafter-user-menu-redirects' ); ?></button>
            <p class="lra-error lmsc-wizard-error" role="alert" hidden></p>
        </div>
    </form>

    <div id="lmsc-wizard-done" class="lra-card" hidden>
        <div class="lra-head"><div>
            <h2 tabindex="-1"><?php esc_html_e( 'Your setup is saved', 'lmscrafter-user-menu-redirects' ); ?></h2>
            <p class="lra-muted"><?php esc_html_e( 'Open your site in a private window to see it as a visitor.', 'lmscrafter-user-menu-redirects' ); ?></p>
        </div></div>
        <ul class="lra-test-steps lra-wizard-checks lmsc-wizard-checks"></ul>
        <div class="lra-foot">
            <a class="lra-button is-primary" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View site', 'lmscrafter-user-menu-redirects' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'lmscrafter-user-menu-redirects' ); ?></span></a>
            <a class="lra-button" id="lmsc-wizard-edit-menu" href="<?php echo esc_url( admin_url( 'nav-menus.php' ) ); ?>" hidden><?php esc_html_e( 'Edit menu', 'lmscrafter-user-menu-redirects' ); ?></a>
            <a class="lra-button" href="<?php echo esc_url( $settings_url . '&tab=rules&action=add' ); ?>"><?php esc_html_e( 'Add a redirect for a role or course', 'lmscrafter-user-menu-redirects' ); ?></a>
            <a class="lra-link" href="<?php echo esc_url( $settings_url ); ?>"><?php esc_html_e( 'Go to LoginRoute', 'lmscrafter-user-menu-redirects' ); ?></a>
        </div>
    </div>
</div>
