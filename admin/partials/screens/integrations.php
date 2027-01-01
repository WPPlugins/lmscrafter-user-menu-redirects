<?php
/**
 * Integrations: every supported plugin, and which ones are active here.
 *
 * In scope: $this (LMSC_RSUM_Settings).
 *
 * @package LMSCRSUMRedirection
 * @since   6.0.1
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// This view is required from a class method; its variables are method-local.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$products = LMSC_RSUM_Integrations::products( $this->rules_controller->get_resolver_for_tab() );
$active   = wp_list_filter( $products, [ 'ready' => true ] );
?>
<div class="lra-page-head">
    <div>
        <h2 class="lra-title"><?php esc_html_e( 'Integrations', 'lmscrafter-user-menu-redirects' ); ?></h2>
        <p class="lra-muted"><?php esc_html_e( 'LoginRoute finds these plugins by itself. There is nothing to connect.', 'lmscrafter-user-menu-redirects' ); ?></p>
    </div>
    <span class="lra-muted">
        <?php
        /* translators: 1: number of active plugins, 2: number of supported plugins. */
        echo esc_html( sprintf( __( '%1$d of %2$d active on this site', 'lmscrafter-user-menu-redirects' ), count( $active ), count( $products ) ) );
        ?>
    </span>
</div>

<?php foreach ( LMSC_RSUM_Integrations::categories() as $category => $label ) : ?>
    <?php
    $group = wp_list_filter( $products, [ 'category' => $category ] );
    if ( ! $group ) {
        continue;
    }
    // Active plugins first, each half in its usual order.
    $group = array_merge( wp_list_filter( $group, [ 'ready' => true ] ), wp_list_filter( $group, [ 'ready' => false ] ) );
    ?>
    <section class="lra-card">
        <div class="lra-head"><h3><?php echo esc_html( $label ); ?></h3></div>
        <ul class="lra-integrations">
            <?php foreach ( $group as $product ) : ?>
                <li>
                    <?php if ( '' !== $product['logo'] ) : ?>
                        <img src="<?php echo esc_url( $product['logo'] ); ?>" alt="" width="40" height="40" />
                    <?php endif; ?>
                    <div>
                        <strong><?php echo esc_html( $product['label'] ); ?></strong>
                        <span class="lra-muted"><?php echo esc_html( $product['use'] ); ?></span>
                    </div>
                    <span class="lra-tag<?php echo $product['ready'] ? ' is-on' : ''; ?>"><?php echo $product['ready'] ? esc_html__( 'Active', 'lmscrafter-user-menu-redirects' ) : esc_html__( 'Not active', 'lmscrafter-user-menu-redirects' ); ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endforeach; ?>

<section class="lra-card lra-pad lra-plugins">
    <div>
        <h3><?php esc_html_e( 'Your login form works in every builder', 'lmscrafter-user-menu-redirects' ); ?></h3>
        <p class="lra-muted"><?php esc_html_e( 'Elementor has a widget. Gutenberg, Astra, and Spectra use the Login Form block. Divi and other builders use the shortcode.', 'lmscrafter-user-menu-redirects' ); ?></p>
    </div>
    <a class="lra-button" href="<?php echo esc_url( LMSC_RSUM_Settings::url( 'login-form' ) . '#lmsc-form-place' ); ?>"><?php esc_html_e( 'Open login form', 'lmscrafter-user-menu-redirects' ); ?></a>
</section>
