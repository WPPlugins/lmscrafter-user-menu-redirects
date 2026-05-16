<?php
/**
 * Wizard step 2 — configure fields. Each block is hidden by default and
 * revealed by JS when the matching goal was selected in step 1.
 *
 * Loaded from LMSC_RSUM_Setup_Wizard::render(); $options (current saved
 * options) and $roles (WP role names) are in scope.
 *
 * @package LMSCRSUMRedirection
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<section class="lmsc-wizard-step lmsc-wizard-step-2" data-step="2" hidden>
    <h2><?php esc_html_e( 'Configure', 'lmscrafter-user-menu-redirects' ); ?></h2>
    <p class="lmsc-wizard-lede"><?php esc_html_e( 'Just the basics — you can tune the rest in Settings later.', 'lmscrafter-user-menu-redirects' ); ?></p>

    <form id="lmsc-wizard-configure">

        <!-- Goal: login_redirect -->
        <div class="lmsc-wizard-block" data-goal="login_redirect" hidden>
            <h3><?php esc_html_e( 'After login, send users to…', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <fieldset class="lmsc-wizard-radio-group">
                <label>
                    <input type="radio" name="login_redirect_type" value="custom" <?php checked( ( $options['login_redirect_type'] ?? 'custom' ), 'custom' ); ?> />
                    <?php esc_html_e( 'A specific page', 'lmscrafter-user-menu-redirects' ); ?>
                </label>
                <label>
                    <input type="radio" name="login_redirect_type" value="home" <?php checked( ( $options['login_redirect_type'] ?? '' ), 'home' ); ?> />
                    <?php esc_html_e( 'Home page', 'lmscrafter-user-menu-redirects' ); ?>
                </label>
                <label>
                    <input type="radio" name="login_redirect_type" value="referrer" <?php checked( ( $options['login_redirect_type'] ?? '' ), 'referrer' ); ?> />
                    <?php esc_html_e( 'The page they came from', 'lmscrafter-user-menu-redirects' ); ?>
                </label>
            </fieldset>
            <div class="lmsc-wizard-url-field" data-show-when="login_redirect_type=custom">
                <label for="lmsc-wizard-login-url"><?php esc_html_e( 'Page URL', 'lmscrafter-user-menu-redirects' ); ?></label>
                <input type="url" id="lmsc-wizard-login-url" name="login_redirect"
                       value="<?php echo esc_attr( $options['login_redirect'] ?? '' ); ?>"
                       placeholder="<?php echo esc_attr( home_url( '/my-account/' ) ); ?>" />
            </div>
        </div>

        <!-- Goal: logout_redirect -->
        <div class="lmsc-wizard-block" data-goal="logout_redirect" hidden>
            <h3><?php esc_html_e( 'After logout, send users to…', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <fieldset class="lmsc-wizard-radio-group">
                <label>
                    <input type="radio" name="logout_redirect_type" value="home" <?php checked( ( $options['logout_redirect_type'] ?? 'custom' ), 'home' ); ?> />
                    <?php esc_html_e( 'Home page', 'lmscrafter-user-menu-redirects' ); ?>
                </label>
                <label>
                    <input type="radio" name="logout_redirect_type" value="login" <?php checked( ( $options['logout_redirect_type'] ?? '' ), 'login' ); ?> />
                    <?php esc_html_e( 'Login page', 'lmscrafter-user-menu-redirects' ); ?>
                </label>
                <label>
                    <input type="radio" name="logout_redirect_type" value="custom" <?php checked( ( $options['logout_redirect_type'] ?? '' ), 'custom' ); ?> />
                    <?php esc_html_e( 'A specific page', 'lmscrafter-user-menu-redirects' ); ?>
                </label>
            </fieldset>
            <div class="lmsc-wizard-url-field" data-show-when="logout_redirect_type=custom">
                <label for="lmsc-wizard-logout-url"><?php esc_html_e( 'Page URL', 'lmscrafter-user-menu-redirects' ); ?></label>
                <input type="url" id="lmsc-wizard-logout-url" name="logout_redirect"
                       value="<?php echo esc_attr( $options['logout_redirect'] ?? '' ); ?>"
                       placeholder="<?php echo esc_attr( home_url( '/' ) ); ?>" />
            </div>
        </div>

        <!-- Goal: menu_links -->
        <div class="lmsc-wizard-block" data-goal="menu_links" hidden>
            <h3><?php esc_html_e( 'Add login / logout / register links to your menu', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <p>
                <?php esc_html_e( 'Open the WordPress menu editor and look for the "User Menu Links" box. Tick the items you want and click "Add to Menu" — they switch automatically based on login state.', 'lmscrafter-user-menu-redirects' ); ?>
            </p>
            <p>
                <a class="button button-secondary" href="<?php echo esc_url( admin_url( 'nav-menus.php' ) ); ?>" target="_blank" rel="noopener">
                    <span class="dashicons dashicons-menu" aria-hidden="true"></span>
                    <?php esc_html_e( 'Open Menu Editor', 'lmscrafter-user-menu-redirects' ); ?>
                </a>
            </p>
        </div>

        <!-- Goal: hide_admin_bar -->
        <div class="lmsc-wizard-block" data-goal="hide_admin_bar" hidden>
            <h3><?php esc_html_e( 'Hide admin bar for these roles', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <p class="description">
                <?php esc_html_e( 'Administrators always see the admin bar — they\'re skipped automatically.', 'lmscrafter-user-menu-redirects' ); ?>
            </p>
            <input type="hidden" name="hide_admin_bar_enabled" value="1" />
            <div class="lmsc-wizard-roles">
                <?php
                $saved_roles = (array) ( $options['hide_admin_bar_roles'] ?? [] );
                foreach ( $roles as $role_key => $role_name ) :
                    if ( 'administrator' === $role_key ) {
                        continue;
                    }
                    $checked = in_array( $role_key, $saved_roles, true );
                    // Sensible default: pre-check Subscriber.
                    if ( empty( $saved_roles ) && 'subscriber' === $role_key ) {
                        $checked = true;
                    }
                    ?>
                    <label>
                        <input type="checkbox" name="hide_admin_bar_roles[]" value="<?php echo esc_attr( $role_key ); ?>" <?php checked( $checked ); ?> />
                        <?php echo esc_html( translate_user_role( $role_name ) ); ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="lmsc-wizard-no-goals" hidden>
            <p><?php esc_html_e( 'No goals selected. Go back and pick at least one, or skip the wizard.', 'lmscrafter-user-menu-redirects' ); ?></p>
        </div>

    </form>

    <footer class="lmsc-wizard-actions">
        <button type="button" class="button lmsc-wizard-back" data-goto="1">
            <span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span>
            <?php esc_html_e( 'Back', 'lmscrafter-user-menu-redirects' ); ?>
        </button>
        <button type="button" class="button button-primary button-large lmsc-wizard-save-and-next" data-goto="3">
            <?php esc_html_e( 'Save and test', 'lmscrafter-user-menu-redirects' ); ?>
            <span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
        </button>
    </footer>
</section>
