<?php
/**
 * Wizard step 4 — done.
 *
 * @package LMSCRSUMRedirection
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// This view is required from a class method; its variables are method-local.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$lmsc_rsum_step_4_integrations = is_array( $detected_integrations ?? null ) ? $detected_integrations : [];
$lmsc_rsum_step_4_products     = isset( $lmsc_rsum_step_4_integrations['products'] ) && is_array( $lmsc_rsum_step_4_integrations['products'] )
    ? array_values( $lmsc_rsum_step_4_integrations['products'] )
    : [];
$lmsc_rsum_step_4_product_count = absint( $lmsc_rsum_step_4_integrations['product_count'] ?? count( $lmsc_rsum_step_4_products ) );
$lmsc_rsum_step_4_feature_count = absint( $lmsc_rsum_step_4_integrations['feature_count'] ?? 0 );
$lmsc_rsum_step_4_visible_products = array_slice( $lmsc_rsum_step_4_products, 0, 4 );
$lmsc_rsum_step_4_remaining_count  = max( 0, $lmsc_rsum_step_4_product_count - count( $lmsc_rsum_step_4_visible_products ) );
$lmsc_rsum_step_4_product_summary  = sprintf(
    /* translators: %d: number of detected supported plugins. */
    _n( '%d supported plugin detected.', '%d supported plugins detected.', $lmsc_rsum_step_4_product_count, 'lmscrafter-user-menu-redirects' ),
    $lmsc_rsum_step_4_product_count
);
$lmsc_rsum_step_4_feature_summary  = sprintf(
    /* translators: %d: number of optional integration features. */
    _n( '%d optional integration feature available.', '%d optional integration features available.', $lmsc_rsum_step_4_feature_count, 'lmscrafter-user-menu-redirects' ),
    $lmsc_rsum_step_4_feature_count
);
?>
<section class="lmsc-wizard-step lmsc-wizard-step-4" data-step="4" hidden>
    <div class="lmsc-wizard-done-icon">
        <span class="dashicons dashicons-yes" aria-hidden="true"></span>
    </div>

    <h2 tabindex="-1"><?php esc_html_e( 'Setup complete', 'lmscrafter-user-menu-redirects' ); ?></h2>
    <p class="lmsc-wizard-lede" id="lmsc-wizard-done-summary">
        <?php esc_html_e( 'Your selected setup is saved. Review what WordPress checked below.', 'lmscrafter-user-menu-redirects' ); ?>
    </p>

    <section class="lmsc-wizard-completion-card" aria-labelledby="lmsc-wizard-saved-setup-title">
        <div class="lmsc-wizard-completion-card-heading">
            <span class="dashicons dashicons-saved" aria-hidden="true"></span>
            <h3 id="lmsc-wizard-saved-setup-title"><?php esc_html_e( 'Saved setup', 'lmscrafter-user-menu-redirects' ); ?></h3>
        </div>
        <p id="lmsc-wizard-completion-intro" class="lmsc-wizard-completion-intro" hidden></p>
        <ul id="lmsc-wizard-done-checks" class="lmsc-wizard-verification-list lmsc-wizard-done-checks" hidden></ul>
        <p class="lmsc-wizard-verification-scope"><?php esc_html_e( 'Saved and checked means WordPress read the selected settings back. It does not simulate a live login or logout.', 'lmscrafter-user-menu-redirects' ); ?></p>
    </section>

    <section class="lmsc-wizard-next-steps" aria-labelledby="lmsc-wizard-next-steps-title">
        <div class="lmsc-wizard-next-steps-heading">
            <div>
                <p class="lmsc-wizard-eyebrow"><?php esc_html_e( 'Optional', 'lmscrafter-user-menu-redirects' ); ?></p>
                <h3 id="lmsc-wizard-next-steps-title"><?php esc_html_e( 'Integration next steps', 'lmscrafter-user-menu-redirects' ); ?></h3>
            </div>
            <?php if ( $lmsc_rsum_step_4_product_count > 0 ) : ?>
                <span class="lmsc-wizard-status-badge"><?php esc_html_e( 'Detected', 'lmscrafter-user-menu-redirects' ); ?></span>
            <?php endif; ?>
        </div>

        <?php if ( $lmsc_rsum_step_4_product_count > 0 ) : ?>
            <p>
                <?php
                echo esc_html( $lmsc_rsum_step_4_product_summary . ' ' . $lmsc_rsum_step_4_feature_summary );
                ?>
            </p>
            <?php if ( ! empty( $lmsc_rsum_step_4_visible_products ) ) : ?>
                <ul class="lmsc-wizard-product-tags">
                    <?php foreach ( $lmsc_rsum_step_4_visible_products as $lmsc_rsum_step_4_product ) : ?>
                        <?php if ( ! empty( $lmsc_rsum_step_4_product['label'] ) ) : ?>
                            <li><?php echo esc_html( $lmsc_rsum_step_4_product['label'] ); ?></li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <?php if ( $lmsc_rsum_step_4_remaining_count > 0 ) : ?>
                        <li class="lmsc-wizard-product-more">
                            <?php
                            echo esc_html(
                                sprintf(
                                    /* translators: %d: number of additional detected integrations. */
                                    __( '+%d more', 'lmscrafter-user-menu-redirects' ),
                                    $lmsc_rsum_step_4_remaining_count
                                )
                            );
                            ?>
                        </li>
                    <?php endif; ?>
                </ul>
                <p class="lmsc-wizard-next-steps-note"><?php esc_html_e( 'Review the available conditions and login form bridges before adding an advanced rule.', 'lmscrafter-user-menu-redirects' ); ?></p>
            <?php endif; ?>
        <?php else : ?>
            <p><?php esc_html_e( 'No supported third-party integrations were detected during setup. Core menu and redirect features do not depend on them.', 'lmscrafter-user-menu-redirects' ); ?></p>
        <?php endif; ?>

        <div class="lmsc-wizard-next-step-actions">
            <a class="button" href="<?php echo esc_url( admin_url( 'options-general.php?page=rsum-settings&tab=integrations' ) ); ?>">
                <span class="dashicons dashicons-admin-plugins" aria-hidden="true"></span>
                <?php echo $lmsc_rsum_step_4_product_count > 0 ? esc_html__( 'Review integrations', 'lmscrafter-user-menu-redirects' ) : esc_html__( 'View supported integrations', 'lmscrafter-user-menu-redirects' ); ?>
            </a>
            <?php if ( $lmsc_rsum_step_4_product_count > 0 ) : ?>
                <a class="button" href="<?php echo esc_url( admin_url( 'options-general.php?page=rsum-settings&tab=rules&action=add' ) ); ?>">
                    <span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
                    <?php esc_html_e( 'Add an advanced rule', 'lmscrafter-user-menu-redirects' ); ?>
                </a>
            <?php endif; ?>
        </div>
    </section>

    <div class="lmsc-wizard-done-actions" role="group" aria-label="<?php esc_attr_e( 'Setup actions', 'lmscrafter-user-menu-redirects' ); ?>">
        <a class="button button-primary button-large" href="<?php echo esc_url( admin_url( 'options-general.php?page=rsum-settings' ) ); ?>">
            <span class="dashicons dashicons-admin-settings" aria-hidden="true"></span>
            <?php esc_html_e( 'Open Settings', 'lmscrafter-user-menu-redirects' ); ?>
        </a>
        <a class="button" id="lmsc-wizard-edit-menu" href="<?php echo esc_url( admin_url( 'nav-menus.php' ) ); ?>"
           data-classic-label="<?php echo esc_attr__( 'Edit menu', 'lmscrafter-user-menu-redirects' ); ?>"
           data-block-label="<?php echo esc_attr__( 'Edit Site Editor navigation', 'lmscrafter-user-menu-redirects' ); ?>">
            <span class="dashicons dashicons-menu" aria-hidden="true"></span>
            <span class="lmsc-wizard-edit-navigation-label"><?php esc_html_e( 'Edit navigation', 'lmscrafter-user-menu-redirects' ); ?></span>
        </a>
        <a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener">
            <span class="dashicons dashicons-admin-site-alt3" aria-hidden="true"></span>
            <?php esc_html_e( 'View Site', 'lmscrafter-user-menu-redirects' ); ?>
            <span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'lmscrafter-user-menu-redirects' ); ?></span>
        </a>
    </div>

    <p class="lmsc-wizard-rerun-hint">
        <a href="<?php echo esc_url( LMSC_RSUM_Setup_Wizard::get_url() ); ?>">
            <?php esc_html_e( 'Re-run the wizard', 'lmscrafter-user-menu-redirects' ); ?>
        </a>
    </p>
</section>
