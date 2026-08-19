<?php
/**
 * Wizard step 3 — display the save endpoint's verification result.
 *
 * @package LMSCRSUMRedirection
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// This view is required from a class method; its variables are method-local.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

?>
<section class="lmsc-wizard-step lmsc-wizard-step-3" data-step="3" hidden>
    <h2><?php esc_html_e( 'Saved and verified', 'lmscrafter-user-menu-redirects' ); ?></h2>
    <p class="lmsc-wizard-lede">
        <?php esc_html_e( 'WordPress checked each selected setup goal. Review the result before finishing.', 'lmscrafter-user-menu-redirects' ); ?>
    </p>

    <div id="lmsc-wizard-save-result" class="lmsc-wizard-test-result" role="status" aria-live="polite"></div>

    <footer class="lmsc-wizard-actions">
        <button type="button" class="button lmsc-wizard-back" data-goto="2">
            <span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span>
            <?php esc_html_e( 'Back', 'lmscrafter-user-menu-redirects' ); ?>
        </button>
        <button type="button" class="button button-primary button-large lmsc-wizard-next" data-goto="4">
            <?php esc_html_e( 'Finish setup', 'lmscrafter-user-menu-redirects' ); ?>
            <span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
        </button>
    </footer>
</section>
