<?php
/**
 * Help: a searchable list of topics.
 *
 * In scope: $this->rules_controller.
 *
 * @package LMSCRSUMRedirection
 * @since   6.0.0
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// This view is required from a class method; its variables are method-local.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$topics = ( new LMSC_RSUM_Help( $this->rules_controller->get_resolver_for_tab() ) )->topics();
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen routing.
$current = isset( $_GET['topic'] ) ? sanitize_key( wp_unslash( (string) $_GET['topic'] ) ) : ( isset( $_GET['tab'] ) && 'integrations' === $_GET['tab'] ? 'plugins' : 'start' );
$current = isset( $topics[ $current ] ) ? $current : 'start';
$allowed = [ 'a' => [ 'href' => [] ], 'strong' => [], 'code' => [], 'img' => [ 'src' => [], 'alt' => [], 'width' => [], 'height' => [] ] ];
?>
<div class="lra-page-head">
    <div>
        <h2 class="lra-title"><?php esc_html_e( 'Help', 'lmscrafter-user-menu-redirects' ); ?></h2>
        <p class="lra-muted"><?php esc_html_e( 'Short steps for every feature, and what each option does.', 'lmscrafter-user-menu-redirects' ); ?></p>
    </div>
</div>

<div class="lra-help">
    <nav aria-label="<?php esc_attr_e( 'Help topics', 'lmscrafter-user-menu-redirects' ); ?>">
        <input type="search" placeholder="<?php esc_attr_e( 'Search help', 'lmscrafter-user-menu-redirects' ); ?>" aria-label="<?php esc_attr_e( 'Search help', 'lmscrafter-user-menu-redirects' ); ?>" />
        <?php foreach ( $topics as $key => $topic ) : ?>
            <a href="<?php echo esc_url( LMSC_RSUM_Settings::url( 'docs', [ 'topic' => $key ] ) ); ?>" data-topic="<?php echo esc_attr( $key ); ?>"<?php echo $key === $current ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $topic['title'] ); ?></a>
        <?php endforeach; ?>
        <p class="lra-muted" data-no-results hidden><?php esc_html_e( 'Nothing found. Try another word.', 'lmscrafter-user-menu-redirects' ); ?></p>
    </nav>

    <div>
        <?php foreach ( $topics as $key => $topic ) : ?>
            <article class="lra-card" id="lmsc-help-<?php echo esc_attr( $key ); ?>"<?php echo $key === $current ? '' : ' hidden'; ?>>
                <?php foreach ( $topic['parts'] as $index => $part ) : ?>
                    <div class="lra-help-part">
                        <?php if ( 0 === $index ) : ?>
                            <h2><?php echo esc_html( $topic['title'] ); ?></h2>
                            <p><?php echo esc_html( $topic['intro'] ); ?></p>
                        <?php endif; ?>
                        <?php if ( ! empty( $part['heading'] ) ) : ?>
                            <h3><?php echo esc_html( $part['heading'] ); ?></h3>
                        <?php endif; ?>
                        <?php foreach ( $part['text'] ?? [] as $text ) : ?>
                            <p><?php echo wp_kses( $text, $allowed ); ?></p>
                        <?php endforeach; ?>
                        <?php if ( ! empty( $part['steps'] ) ) : ?>
                            <ol class="lra-help-steps">
                                <?php foreach ( $part['steps'] as $step ) : ?>
                                    <li><span><?php echo wp_kses( $step, $allowed ); ?></span></li>
                                <?php endforeach; ?>
                            </ol>
                        <?php endif; ?>
                        <?php if ( ! empty( $part['why'] ) ) : ?>
                            <div class="lra-why">
                                <strong><?php esc_html_e( 'Why it helps', 'lmscrafter-user-menu-redirects' ); ?></strong>
                                <?php foreach ( $part['why'] as $text ) : ?>
                                    <p><?php echo esc_html( $text ); ?></p>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php if ( ! empty( $part['table'] ) ) : ?>
                        <div class="lra-scroll">
                            <table class="lra-table <?php echo count( $part['table'] ) > 2 ? 'has-default' : ''; ?> <?php echo esc_attr( $part['class'] ?? '' ); ?>">
                                <thead><tr><?php foreach ( $part['table'] as $heading ) : ?><th scope="col"><?php echo esc_html( $heading ); ?></th><?php endforeach; ?></tr></thead>
                                <tbody>
                                    <?php foreach ( $part['rows'] as $row ) : ?>
                                        <tr>
                                            <th scope="row"><?php echo '<span>' . wp_kses( array_shift( $row ), $allowed ) . '</span>'; ?></th>
                                            <?php foreach ( $row as $cell ) : ?>
                                                <td><?php echo wp_kses( $cell, $allowed ); ?></td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
                <div class="lra-foot is-split">
                    <span class="lra-muted"><?php esc_html_e( 'Still stuck?', 'lmscrafter-user-menu-redirects' ); ?></span>
                    <a class="lra-button" href="https://lmscrafter.com/support-center/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Ask for help', 'lmscrafter-user-menu-redirects' ); ?></a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</div>
