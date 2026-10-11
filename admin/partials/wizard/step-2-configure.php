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

// This view is required from a class method; its variables are method-local.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$destination_pages = get_pages( [
    'post_status' => 'publish',
    'sort_column' => 'post_title',
    'sort_order'  => 'ASC',
] );
$role_definitions = wp_roles()->roles;
$lmsc_rsum_uses_site_editor = false;
if ( function_exists( 'wp_is_block_theme' ) ) {
    // Call indirectly because wp_is_block_theme() was added in WordPress 5.9,
    // while the plugin's classic-menu workflow still supports WordPress 5.8.
    $lmsc_rsum_block_theme_detector = 'wp_is_block_theme';
    $lmsc_rsum_uses_site_editor     = (bool) $lmsc_rsum_block_theme_detector();
}

$lmsc_rsum_step_2_integrations = is_array( $detected_integrations ?? null ) ? $detected_integrations : [];
$lmsc_rsum_step_2_products     = isset( $lmsc_rsum_step_2_integrations['products'] ) && is_array( $lmsc_rsum_step_2_integrations['products'] )
    ? array_values( $lmsc_rsum_step_2_integrations['products'] )
    : [];
$lmsc_rsum_step_2_product_count = absint( $lmsc_rsum_step_2_integrations['product_count'] ?? count( $lmsc_rsum_step_2_products ) );
$lmsc_rsum_step_2_rule_count    = absint( $lmsc_rsum_step_2_integrations['rule_condition_count'] ?? 0 );
$lmsc_rsum_step_2_bridge_count  = absint( $lmsc_rsum_step_2_integrations['bridge_count'] ?? 0 );
?>
<section class="lmsc-wizard-step lmsc-wizard-step-2" data-step="2" hidden>
    <h2 tabindex="-1"><?php esc_html_e( 'Configure the basics', 'lmscrafter-user-menu-redirects' ); ?></h2>
    <p class="lmsc-wizard-lede"><?php esc_html_e( 'Choose where the smart menu item appears and where users should land. Add conditional redirects later from Rules.', 'lmscrafter-user-menu-redirects' ); ?></p>

    <div class="lmsc-wizard-test-result is-error lmsc-wizard-config-error" role="alert" hidden><p></p></div>

    <form id="lmsc-wizard-configure">

        <!-- Goal: menu_links -->
        <div class="lmsc-wizard-block" data-goal="menu_links" hidden>
            <h3><?php esc_html_e( 'Add one smart Login / Logout menu item', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <p>
                <?php esc_html_e( 'Logged-out visitors see Log In; logged-in visitors see Log Out. If the item is already present, the wizard reuses it instead of adding a duplicate.', 'lmscrafter-user-menu-redirects' ); ?>
            </p>

            <?php if ( ! empty( $navigation_targets ) ) : ?>
                <label for="lmsc-wizard-menu-target"><strong><?php esc_html_e( 'Menu or theme location', 'lmscrafter-user-menu-redirects' ); ?></strong></label>
                <select id="lmsc-wizard-menu-target" name="menu_target" class="regular-text">
                    <option value=""><?php esc_html_e( 'Choose where to add it…', 'lmscrafter-user-menu-redirects' ); ?></option>
                    <?php
                    $target_groups = [];
                    foreach ( $navigation_targets as $target_value => $target_meta ) {
                        $target_groups[ $target_meta['group'] ?? __( 'Navigation', 'lmscrafter-user-menu-redirects' ) ][ $target_value ] = $target_meta;
                    }
                    foreach ( $target_groups as $group_label => $group_targets ) :
                        ?>
                        <optgroup label="<?php echo esc_attr( $group_label ); ?>">
                            <?php foreach ( $group_targets as $target_value => $target_meta ) : ?>
                                <option value="<?php echo esc_attr( $target_value ); ?>" <?php selected( $default_navigation_target, $target_value ); ?>>
                                    <?php echo esc_html( $target_meta['label'] ?? $target_value ); ?>
                                </option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select>
                <p class="description">
                    <?php esc_html_e( 'Choose the menu or saved navigation used by your header. An empty classic-theme location creates a menu automatically.', 'lmscrafter-user-menu-redirects' ); ?>
                </p>
            <?php else : ?>
                <div class="lmsc-wizard-no-goals">
                        <?php if ( $lmsc_rsum_uses_site_editor ) : ?>
                        <?php esc_html_e( 'No saved Site Editor navigation is available yet. Create and save a Navigation, then re-run this wizard. To finish only the redirect setup now, go back and deselect the smart-menu goal.', 'lmscrafter-user-menu-redirects' ); ?>
                    <?php else : ?>
                        <?php esc_html_e( 'No classic menu or registered theme location is available yet. Create a menu, then re-run this wizard. To finish only the redirect setup now, go back and deselect the smart-menu goal.', 'lmscrafter-user-menu-redirects' ); ?>
                    <?php endif; ?>
                </div>
                <p>
                    <a class="button button-secondary" href="<?php echo esc_url( $lmsc_rsum_uses_site_editor ? admin_url( 'site-editor.php?path=/navigation' ) : admin_url( 'nav-menus.php?action=edit&menu=0' ) ); ?>" target="_blank" rel="noopener">
                        <span class="dashicons dashicons-admin-appearance" aria-hidden="true"></span>
                        <?php $lmsc_rsum_uses_site_editor ? esc_html_e( 'Open Site Editor', 'lmscrafter-user-menu-redirects' ) : esc_html_e( 'Create a menu', 'lmscrafter-user-menu-redirects' ); ?>
                        <span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'lmscrafter-user-menu-redirects' ); ?></span>
                    </a>
                </p>
            <?php endif; ?>
        </div>

        <!-- Goal: login_redirect -->
        <div class="lmsc-wizard-block" data-goal="login_redirect" hidden>
            <h3><?php esc_html_e( 'After login, send users to…', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <?php
            $login_redirect_type = (string) ( $options['login_redirect_type'] ?? 'custom' );
            if ( 'custom' === $login_redirect_type && empty( $options['login_redirect'] ) ) {
                $login_redirect_type = 'home';
            }
            ?>
            <fieldset class="lmsc-wizard-radio-group">
                <legend class="screen-reader-text"><?php esc_html_e( 'Choose the destination after login', 'lmscrafter-user-menu-redirects' ); ?></legend>
                <label>
                    <input type="radio" name="login_redirect_type" value="default" <?php checked( $login_redirect_type, 'default' ); ?> />
                    <?php esc_html_e( 'WordPress default (requested page or Dashboard)', 'lmscrafter-user-menu-redirects' ); ?>
                </label>
                <label>
                    <input type="radio" name="login_redirect_type" value="home" <?php checked( $login_redirect_type, 'home' ); ?> />
                    <?php esc_html_e( 'Home page', 'lmscrafter-user-menu-redirects' ); ?>
                </label>
                <label>
                    <input type="radio" name="login_redirect_type" value="referrer" <?php checked( $login_redirect_type, 'referrer' ); ?> />
                    <?php esc_html_e( 'The page they came from', 'lmscrafter-user-menu-redirects' ); ?>
                </label>
                <label>
                    <input type="radio" name="login_redirect_type" value="custom" <?php checked( $login_redirect_type, 'custom' ); ?> />
                    <?php esc_html_e( 'A specific page', 'lmscrafter-user-menu-redirects' ); ?>
                </label>
            </fieldset>
            <div class="lmsc-wizard-url-field" data-show-when="login_redirect_type=custom">
                <label for="lmsc-wizard-login-page"><?php esc_html_e( 'Choose a published page', 'lmscrafter-user-menu-redirects' ); ?></label>
                <select id="lmsc-wizard-login-page" class="regular-text lmsc-wizard-page-select" data-url-target="lmsc-wizard-login-url">
                    <option value=""><?php esc_html_e( 'Use a custom URL…', 'lmscrafter-user-menu-redirects' ); ?></option>
                    <?php foreach ( $destination_pages as $page ) :
                        $page_url = get_permalink( $page );
                        ?>
                        <option value="<?php echo esc_url( $page_url ); ?>" <?php selected( (string) ( $options['login_redirect'] ?? '' ), $page_url ); ?>><?php echo esc_html( get_the_title( $page ) ); ?></option>
                    <?php endforeach; ?>
                </select>
                <label for="lmsc-wizard-login-url"><?php esc_html_e( 'Or enter a complete URL', 'lmscrafter-user-menu-redirects' ); ?></label>
                <input type="url" id="lmsc-wizard-login-url" name="login_redirect"
                       value="<?php echo esc_attr( $options['login_redirect'] ?? '' ); ?>"
                       placeholder="<?php echo esc_attr( home_url( '/my-account/' ) ); ?>"
                       <?php echo 'custom' === $login_redirect_type ? 'required' : ''; ?> />
            </div>
        </div>

        <!-- Goal: logout_redirect -->
        <div class="lmsc-wizard-block" data-goal="logout_redirect" hidden>
            <h3><?php esc_html_e( 'After logout, send users to…', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <?php
            $logout_redirect_type = (string) ( $options['logout_redirect_type'] ?? 'custom' );
            if ( 'custom' === $logout_redirect_type && empty( $options['logout_redirect'] ) ) {
                $logout_redirect_type = 'home';
            }
            ?>
            <fieldset class="lmsc-wizard-radio-group">
                <legend class="screen-reader-text"><?php esc_html_e( 'Choose the destination after logout', 'lmscrafter-user-menu-redirects' ); ?></legend>
                <label>
                    <input type="radio" name="logout_redirect_type" value="home" <?php checked( $logout_redirect_type, 'home' ); ?> />
                    <?php esc_html_e( 'Home page', 'lmscrafter-user-menu-redirects' ); ?>
                </label>
                <label>
                    <input type="radio" name="logout_redirect_type" value="login" <?php checked( $logout_redirect_type, 'login' ); ?> />
                    <?php esc_html_e( 'Login page', 'lmscrafter-user-menu-redirects' ); ?>
                </label>
                <label>
                    <input type="radio" name="logout_redirect_type" value="custom" <?php checked( $logout_redirect_type, 'custom' ); ?> />
                    <?php esc_html_e( 'A specific page', 'lmscrafter-user-menu-redirects' ); ?>
                </label>
            </fieldset>
            <div class="lmsc-wizard-url-field" data-show-when="logout_redirect_type=custom">
                <label for="lmsc-wizard-logout-page"><?php esc_html_e( 'Choose a published page', 'lmscrafter-user-menu-redirects' ); ?></label>
                <select id="lmsc-wizard-logout-page" class="regular-text lmsc-wizard-page-select" data-url-target="lmsc-wizard-logout-url">
                    <option value=""><?php esc_html_e( 'Use a custom URL…', 'lmscrafter-user-menu-redirects' ); ?></option>
                    <?php foreach ( $destination_pages as $page ) :
                        $page_url = get_permalink( $page );
                        ?>
                        <option value="<?php echo esc_url( $page_url ); ?>" <?php selected( (string) ( $options['logout_redirect'] ?? '' ), $page_url ); ?>><?php echo esc_html( get_the_title( $page ) ); ?></option>
                    <?php endforeach; ?>
                </select>
                <label for="lmsc-wizard-logout-url"><?php esc_html_e( 'Or enter a complete URL', 'lmscrafter-user-menu-redirects' ); ?></label>
                <input type="url" id="lmsc-wizard-logout-url" name="logout_redirect"
                       value="<?php echo esc_attr( $options['logout_redirect'] ?? '' ); ?>"
                       placeholder="<?php echo esc_attr( home_url( '/' ) ); ?>"
                       <?php echo 'custom' === $logout_redirect_type ? 'required' : ''; ?> />
            </div>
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
                    if ( ! empty( $role_definitions[ $role_key ]['capabilities']['manage_options'] ) ) {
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

        <?php if ( $lmsc_rsum_step_2_product_count > 0 ) : ?>
            <details class="lmsc-wizard-integration-details">
                <summary>
                    <span><?php esc_html_e( 'Optional integrations found on this site', 'lmscrafter-user-menu-redirects' ); ?></span>
                    <span class="lmsc-wizard-integration-count">
                        <?php
                        echo esc_html(
                            sprintf(
                                /* translators: %d: number of detected supported plugins. */
                                _n( '%d plugin', '%d plugins', $lmsc_rsum_step_2_product_count, 'lmscrafter-user-menu-redirects' ),
                                $lmsc_rsum_step_2_product_count
                            )
                        );
                        ?>
                    </span>
                </summary>
                <div class="lmsc-wizard-integration-details-body">
                    <p><?php esc_html_e( 'These integrations can add conditions to advanced redirect rules or carry those rules into supported login forms. They are not part of this basic setup.', 'lmscrafter-user-menu-redirects' ); ?></p>

                    <ul class="lmsc-wizard-integration-products">
                        <?php foreach ( $lmsc_rsum_step_2_products as $lmsc_rsum_step_2_product ) : ?>
                            <?php
                            if ( empty( $lmsc_rsum_step_2_product['label'] ) ) {
                                continue;
                            }
                            $lmsc_rsum_step_2_product_rule_count   = absint( $lmsc_rsum_step_2_product['rule_condition_count'] ?? 0 );
                            $lmsc_rsum_step_2_product_bridge_count = absint( $lmsc_rsum_step_2_product['bridge_count'] ?? 0 );
                            $lmsc_rsum_step_2_product_features     = [];
                            if ( $lmsc_rsum_step_2_product_rule_count > 0 ) {
                                $lmsc_rsum_step_2_product_features[] = sprintf(
                                    /* translators: %d: number of rule conditions provided by an integration. */
                                    _n( '%d rule condition', '%d rule conditions', $lmsc_rsum_step_2_product_rule_count, 'lmscrafter-user-menu-redirects' ),
                                    $lmsc_rsum_step_2_product_rule_count
                                );
                            }
                            if ( $lmsc_rsum_step_2_product_bridge_count > 0 ) {
                                $lmsc_rsum_step_2_product_features[] = sprintf(
                                    /* translators: %d: number of login form bridges provided by an integration. */
                                    _n( '%d login form bridge', '%d login form bridges', $lmsc_rsum_step_2_product_bridge_count, 'lmscrafter-user-menu-redirects' ),
                                    $lmsc_rsum_step_2_product_bridge_count
                                );
                            }
                            ?>
                            <li>
                                <span class="lmsc-wizard-integration-product-copy">
                                    <strong><?php echo esc_html( $lmsc_rsum_step_2_product['label'] ); ?></strong>
                                    <span>
                                        <?php
                                        echo ! empty( $lmsc_rsum_step_2_product_features )
                                            ? esc_html( implode( ', ', $lmsc_rsum_step_2_product_features ) )
                                            : esc_html__( 'Supported integration detected', 'lmscrafter-user-menu-redirects' );
                                        ?>
                                    </span>
                                </span>
                                <span class="lmsc-wizard-status-badge"><?php esc_html_e( 'Detected', 'lmscrafter-user-menu-redirects' ); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <div class="lmsc-wizard-integration-totals" role="group" aria-label="<?php esc_attr_e( 'Detected integration capabilities', 'lmscrafter-user-menu-redirects' ); ?>">
                        <span>
                            <strong><?php echo esc_html( $lmsc_rsum_step_2_rule_count ); ?></strong>
                            <?php echo esc_html( _n( 'rule condition', 'rule conditions', $lmsc_rsum_step_2_rule_count, 'lmscrafter-user-menu-redirects' ) ); ?>
                        </span>
                        <span>
                            <strong><?php echo esc_html( $lmsc_rsum_step_2_bridge_count ); ?></strong>
                            <?php echo esc_html( _n( 'login form bridge', 'login form bridges', $lmsc_rsum_step_2_bridge_count, 'lmscrafter-user-menu-redirects' ) ); ?>
                        </span>
                    </div>
                    <p class="lmsc-wizard-integration-guidance"><?php esc_html_e( 'Finish this basic setup first. You can add integration-specific rules afterward.', 'lmscrafter-user-menu-redirects' ); ?></p>
                </div>
            </details>
        <?php endif; ?>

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
            <?php esc_html_e( 'Save and verify', 'lmscrafter-user-menu-redirects' ); ?>
            <span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
        </button>
    </footer>
</section>
