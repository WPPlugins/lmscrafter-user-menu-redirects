<?php
/**
 * Wizard step 1 — pick goals.
 *
 * Loaded from LMSC_RSUM_Setup_Wizard::render(); $goals (previously-saved
 * goal slugs from the wizard state transient) is in scope.
 *
 * @package LMSCRSUMRedirection
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// This view is required from a class method; its variables are method-local.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$lmsc_rsum_step_1_integrations = is_array( $detected_integrations ?? null ) ? $detected_integrations : [];
$lmsc_rsum_step_1_products     = isset( $lmsc_rsum_step_1_integrations['products'] ) && is_array( $lmsc_rsum_step_1_integrations['products'] )
    ? array_values( $lmsc_rsum_step_1_integrations['products'] )
    : [];
$lmsc_rsum_step_1_product_count = absint( $lmsc_rsum_step_1_integrations['product_count'] ?? count( $lmsc_rsum_step_1_products ) );
$lmsc_rsum_step_1_feature_count = absint( $lmsc_rsum_step_1_integrations['feature_count'] ?? 0 );
$lmsc_rsum_step_1_product_limit = 4;
$lmsc_rsum_step_1_visible_products = array_slice( $lmsc_rsum_step_1_products, 0, $lmsc_rsum_step_1_product_limit );
$lmsc_rsum_step_1_remaining_count  = max( 0, $lmsc_rsum_step_1_product_count - count( $lmsc_rsum_step_1_visible_products ) );
$lmsc_rsum_step_1_product_summary  = sprintf(
    /* translators: %d: number of detected supported plugins. */
    _n( '%d supported plugin detected.', '%d supported plugins detected.', $lmsc_rsum_step_1_product_count, 'lmscrafter-user-menu-redirects' ),
    $lmsc_rsum_step_1_product_count
);
$lmsc_rsum_step_1_feature_summary  = sprintf(
    /* translators: %d: number of optional integration features. */
    _n( '%d optional feature available.', '%d optional features available.', $lmsc_rsum_step_1_feature_count, 'lmscrafter-user-menu-redirects' ),
    $lmsc_rsum_step_1_feature_count
);
?>
<section class="lmsc-wizard-step lmsc-wizard-step-1" data-step="1">
    <h2 tabindex="-1"><?php esc_html_e( 'What do you want to set up?', 'lmscrafter-user-menu-redirects' ); ?></h2>
    <p class="lmsc-wizard-lede"><?php esc_html_e( 'The recommended first-run setup is already selected. Remove anything you do not need.', 'lmscrafter-user-menu-redirects' ); ?></p>

    <aside class="lmsc-wizard-integration-discovery <?php echo esc_attr( $lmsc_rsum_step_1_product_count > 0 ? 'has-integrations' : 'is-empty' ); ?>" aria-labelledby="lmsc-wizard-integration-discovery-title">
        <span class="lmsc-wizard-discovery-icon dashicons dashicons-admin-plugins" aria-hidden="true"></span>
        <div class="lmsc-wizard-discovery-content">
            <h3 id="lmsc-wizard-integration-discovery-title"><?php esc_html_e( 'Supported integrations detected', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <?php if ( $lmsc_rsum_step_1_product_count > 0 ) : ?>
                <p class="lmsc-wizard-discovery-summary">
                    <?php
                    echo esc_html( $lmsc_rsum_step_1_product_summary . ' ' . $lmsc_rsum_step_1_feature_summary );
                    ?>
                </p>
                <?php if ( ! empty( $lmsc_rsum_step_1_visible_products ) ) : ?>
                    <ul class="lmsc-wizard-product-tags">
                        <?php foreach ( $lmsc_rsum_step_1_visible_products as $lmsc_rsum_step_1_product ) : ?>
                            <?php if ( ! empty( $lmsc_rsum_step_1_product['label'] ) ) : ?>
                                <li><?php echo esc_html( $lmsc_rsum_step_1_product['label'] ); ?></li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <?php if ( $lmsc_rsum_step_1_remaining_count > 0 ) : ?>
                            <li class="lmsc-wizard-product-more">
                                <?php
                                echo esc_html(
                                    sprintf(
                                        /* translators: %d: number of additional detected integrations. */
                                        __( '+%d more', 'lmscrafter-user-menu-redirects' ),
                                        $lmsc_rsum_step_1_remaining_count
                                    )
                                );
                                ?>
                            </li>
                        <?php endif; ?>
                    </ul>
                <?php endif; ?>
                <p class="lmsc-wizard-discovery-note"><?php esc_html_e( 'This wizard does not create integration rules or test third-party login forms.', 'lmscrafter-user-menu-redirects' ); ?></p>
            <?php else : ?>
                <p class="lmsc-wizard-discovery-summary"><?php esc_html_e( 'No supported third-party integrations detected. Smart menu links and core redirects still work on their own.', 'lmscrafter-user-menu-redirects' ); ?></p>
            <?php endif; ?>
        </div>
    </aside>

    <div class="lmsc-wizard-test-result is-error lmsc-wizard-goal-error" role="alert" hidden>
        <p><?php esc_html_e( 'Pick at least one goal to continue, or skip the wizard.', 'lmscrafter-user-menu-redirects' ); ?></p>
    </div>

    <form id="lmsc-wizard-goals">
        <?php
        $available_goals = [
            'menu_links'      => [
                'icon'  => 'dashicons-menu',
                'label' => __( 'Add a smart Login / Logout item to my menu', 'lmscrafter-user-menu-redirects' ),
                'desc'  => __( 'Choose a menu or theme location and add one item that switches automatically with login state.', 'lmscrafter-user-menu-redirects' ),
            ],
            'login_redirect'  => [
                'icon'  => 'dashicons-migrate',
                'label' => __( 'Redirect users after login', 'lmscrafter-user-menu-redirects' ),
                'desc'  => __( 'Send users to a specific page (or home, or the page they came from) after they log in.', 'lmscrafter-user-menu-redirects' ),
            ],
            'logout_redirect' => [
                'icon'  => 'dashicons-exit',
                'label' => __( 'Redirect users after logout', 'lmscrafter-user-menu-redirects' ),
                'desc'  => __( 'Send users to home, the login page, or a specific URL when they log out.', 'lmscrafter-user-menu-redirects' ),
            ],
            'hide_admin_bar'  => [
                'icon'  => 'dashicons-hidden',
                'label' => __( 'Hide the admin bar from non-admin users', 'lmscrafter-user-menu-redirects' ),
                'desc'  => __( 'Subscribers, customers, contributors — they don\'t need to see the toolbar.', 'lmscrafter-user-menu-redirects' ),
            ],
        ];
        foreach ( $available_goals as $slug => $g ) :
            $checked = in_array( $slug, (array) $goals, true );
            ?>
            <label class="lmsc-wizard-goal <?php echo esc_attr( $checked ? 'is-checked' : '' ); ?>">
                <input type="checkbox" name="goals[]" value="<?php echo esc_attr( $slug ); ?>" <?php checked( $checked ); ?> />
                <span class="lmsc-wizard-goal-icon dashicons <?php echo esc_attr( $g['icon'] ); ?>" aria-hidden="true"></span>
                <span class="lmsc-wizard-goal-text">
                    <strong><?php echo esc_html( $g['label'] ); ?></strong>
                    <span class="lmsc-wizard-goal-desc"><?php echo esc_html( $g['desc'] ); ?></span>
                </span>
            </label>
        <?php endforeach; ?>
    </form>

    <footer class="lmsc-wizard-actions">
        <a class="button button-link lmsc-wizard-skip-link" href="<?php echo esc_url( admin_url( 'options-general.php?page=rsum-settings' ) ); ?>">
            <?php esc_html_e( 'Skip — I\'ll configure later', 'lmscrafter-user-menu-redirects' ); ?>
        </a>
        <button type="button" class="button button-primary button-large lmsc-wizard-next" data-goto="2">
            <?php esc_html_e( 'Continue', 'lmscrafter-user-menu-redirects' ); ?>
            <span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
        </button>
    </footer>
</section>
