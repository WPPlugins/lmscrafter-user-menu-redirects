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
?>
<section class="lmsc-wizard-step lmsc-wizard-step-1" data-step="1">
    <h2><?php esc_html_e( 'What do you want to set up?', 'lmscrafter-user-menu-redirects' ); ?></h2>
    <p class="lmsc-wizard-lede"><?php esc_html_e( 'Pick one or more. We will only show the fields you actually need.', 'lmscrafter-user-menu-redirects' ); ?></p>

    <form id="lmsc-wizard-goals">
        <?php
        $available_goals = [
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
            'menu_links'      => [
                'icon'  => 'dashicons-menu',
                'label' => __( 'Add login / logout / register links to my menu', 'lmscrafter-user-menu-redirects' ),
                'desc'  => __( 'Switches automatically based on whether the visitor is logged in.', 'lmscrafter-user-menu-redirects' ),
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
            <label class="lmsc-wizard-goal <?php echo $checked ? 'is-checked' : ''; ?>">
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
