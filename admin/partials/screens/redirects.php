<?php
/**
 * Redirects: the rules, the pages for everyone else, and the tester.
 *
 * In scope (set by LMSC_RSUM_Rules_Controller::render_list_screen):
 *   $resolver LMSC_RSUM_Rule_Resolver
 *   $rules    Rules in the order they run.
 *
 * @package LMSCRSUMRedirection
 * @since   6.0.0
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// This view is required from a class method; its variables are method-local.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$o       = LMSC_RSUM_Activator::with_defaults( get_option( 'lmsc_rsum_options', [] ) );
$types   = $resolver->get_types();
$add_url = LMSC_RSUM_Settings::url( 'rules', [ 'action' => 'add' ] );

/** Print where a rule leads. */
$destination = static function ( string $url ): void {
    echo '' === $url
        ? '<span class="lra-muted" title="' . esc_attr__( 'The next matching rule or "Everyone else" decides', 'lmscrafter-user-menu-redirects' ) . '">' . esc_html__( 'Default', 'lmscrafter-user-menu-redirects' ) . '</span>'
        : '<span title="' . esc_attr( $url ) . '">' . esc_html( LMSC_RSUM_Fields::short_url( $url ) ) . '</span>';
};
?>
<div class="lra-page-head">
    <div>
        <h2 class="lra-title"><?php esc_html_e( 'Redirects', 'lmscrafter-user-menu-redirects' ); ?></h2>
        <p class="lra-muted"><?php esc_html_e( 'Choose where each person goes after they log in or out.', 'lmscrafter-user-menu-redirects' ); ?></p>
    </div>
</div>

<?php $this->render_notices(); ?>

<div class="lra-columns is-wide-left">
    <div class="lra-stack">
        <section class="lra-card" id="lmsc-rules">
            <div class="lra-head">
                <div>
                    <h3><?php esc_html_e( 'Rules', 'lmscrafter-user-menu-redirects' ); ?></h3>
                    <p class="lra-muted"><?php esc_html_e( 'Checked from the top. The first match decides.', 'lmscrafter-user-menu-redirects' ); ?></p>
                </div>
                <div class="lra-actions">
                    <?php if ( count( $rules ) > 3 ) : ?>
                        <input type="search" id="lmsc-rules-search" placeholder="<?php esc_attr_e( 'Search rules', 'lmscrafter-user-menu-redirects' ); ?>" aria-label="<?php esc_attr_e( 'Search rules', 'lmscrafter-user-menu-redirects' ); ?>" />
                    <?php endif; ?>
                    <a class="lra-button is-primary" href="<?php echo esc_url( $add_url ); ?>"><?php esc_html_e( 'Add redirect', 'lmscrafter-user-menu-redirects' ); ?></a>
                </div>
            </div>

            <?php if ( ! $rules ) : ?>
                <div class="lra-empty is-center">
                    <strong><?php esc_html_e( 'No rules yet', 'lmscrafter-user-menu-redirects' ); ?></strong>
                    <p><?php esc_html_e( 'Everyone follows the pages below. Add a redirect to send a role, course, or membership somewhere else.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    <a class="lra-button" href="<?php echo esc_url( $add_url ); ?>"><?php esc_html_e( 'Add your first redirect', 'lmscrafter-user-menu-redirects' ); ?></a>
                </div>
            <?php else : ?>
                <form method="post" id="lmsc-rules-form" action="<?php echo esc_url( LMSC_RSUM_Settings::url( 'rules' ) ); ?>">
                    <?php wp_nonce_field( LMSC_RSUM_Rules_Controller::BULK_NONCE ); ?>
                    <div class="lra-scroll">
                        <table class="lra-table lra-rules">
                            <thead>
                                <tr>
                                    <th scope="col" class="lra-rules-pick" hidden><input type="checkbox" data-pick-all aria-label="<?php esc_attr_e( 'Select all rules', 'lmscrafter-user-menu-redirects' ); ?>" /></th>
                                    <th scope="col"><?php esc_html_e( 'Order', 'lmscrafter-user-menu-redirects' ); ?></th>
                                    <th scope="col"><?php esc_html_e( 'Who', 'lmscrafter-user-menu-redirects' ); ?></th>
                                    <th scope="col"><?php esc_html_e( 'After login', 'lmscrafter-user-menu-redirects' ); ?></th>
                                    <th scope="col"><?php esc_html_e( 'After logout', 'lmscrafter-user-menu-redirects' ); ?></th>
                                    <th scope="col"><?php esc_html_e( 'On', 'lmscrafter-user-menu-redirects' ); ?></th>
                                    <th scope="col"><?php esc_html_e( 'Edit', 'lmscrafter-user-menu-redirects' ); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ( $rules as $index => $rule ) : ?>
                                    <?php
                                    $id      = (int) $rule['id'];
                                    $type    = (string) ( $types[ $rule['condition_type'] ]['label'] ?? $rule['condition_type'] );
                                    $match   = $resolver->describe_value( $rule['condition_type'], (string) $rule['condition_value'] );
                                    $who     = '' === $match ? $type : $match;
                                    $problem = $this->get_problem( $rule );
                                    ?>
                                    <tr data-rule="<?php echo esc_attr( (string) $id ); ?>">
                                        <td class="lra-rules-pick" hidden><input type="checkbox" name="rule_ids[]" value="<?php echo esc_attr( (string) $id ); ?>" aria-label="<?php echo esc_attr( $who ); ?>" /></td>
                                        <td>
                                            <?php if ( count( $rules ) > 1 ) : ?>
                                                <button type="button" class="lra-grip" title="<?php esc_attr_e( 'Drag to change the order, or press the up and down arrow keys', 'lmscrafter-user-menu-redirects' ); ?>"><?php LMSC_RSUM_Fields::print_icon( 'grip', 18 ); ?><span data-position><?php echo esc_html( (string) ( $index + 1 ) ); ?></span></button>
                                            <?php else : ?>
                                                <span data-position>1</span>
                                            <?php endif; ?>
                                        </td>
                                        <th scope="row">
                                            <strong><?php echo esc_html( $who ); ?></strong>
                                            <?php if ( '' !== $match ) : ?>
                                                <span class="lra-muted"><?php echo esc_html( $type ); ?></span>
                                            <?php endif; ?>
                                            <?php if ( '' !== $problem ) : ?>
                                                <span class="lra-problem"><?php LMSC_RSUM_Fields::print_icon( 'warning', 16 ); ?><?php echo esc_html( $problem ); ?></span>
                                            <?php endif; ?>
                                        </th>
                                        <td data-label="<?php esc_attr_e( 'After login', 'lmscrafter-user-menu-redirects' ); ?>"><?php $destination( (string) $rule['login_url'] ); ?></td>
                                        <td data-label="<?php esc_attr_e( 'After logout', 'lmscrafter-user-menu-redirects' ); ?>"><?php $destination( (string) $rule['logout_url'] ); ?></td>
                                        <td>
                                            <?php if ( '' !== $problem && empty( $rule['enabled'] ) ) : ?>
                                                <span class="lra-tag"><?php esc_html_e( 'Draft', 'lmscrafter-user-menu-redirects' ); ?></span>
                                            <?php else : ?>
                                                <span class="lra-switch"><input type="checkbox" role="switch" data-rule-switch <?php checked( ! empty( $rule['enabled'] ) ); ?> aria-label="<?php echo esc_attr( $who ); ?>" /><span aria-hidden="true"></span></span>
                                            <?php endif; ?>
                                        </td>
                                        <td><a class="lra-icon-button" href="<?php echo esc_url( LMSC_RSUM_Settings::url( 'rules', [ 'action' => 'edit', 'rule_id' => (string) $id ] ) ); ?>"><?php LMSC_RSUM_Fields::print_icon( 'edit' ); ?><span class="screen-reader-text"><?php echo esc_html( __( 'Edit', 'lmscrafter-user-menu-redirects' ) . ' ' . $who ); ?></span></a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <p class="lra-empty" data-no-results hidden><?php esc_html_e( 'No rule matches your search.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    <div class="lra-foot">
                        <?php if ( count( $rules ) > 1 ) : ?>
                            <span class="lra-muted" data-rules-hint><?php esc_html_e( 'Drag a rule by its handle to change the order.', 'lmscrafter-user-menu-redirects' ); ?></span>
                            <button type="button" class="lra-link" data-pick><?php esc_html_e( 'Select several', 'lmscrafter-user-menu-redirects' ); ?></button>
                            <div class="lra-actions" data-bulk hidden>
                                <button type="submit" class="lra-button" name="bulk" value="enable"><?php esc_html_e( 'Turn on', 'lmscrafter-user-menu-redirects' ); ?></button>
                                <button type="submit" class="lra-button" name="bulk" value="disable"><?php esc_html_e( 'Turn off', 'lmscrafter-user-menu-redirects' ); ?></button>
                                <button type="submit" class="lra-button is-danger" name="bulk" value="delete"><?php esc_html_e( 'Delete', 'lmscrafter-user-menu-redirects' ); ?></button>
                            </div>
                        <?php endif; ?>
                    </div>
                </form>
            <?php endif; ?>
        </section>

        <?php LMSC_RSUM_Settings::open_form( 'redirects', 'lra-card' ); ?>
            <div class="lra-head" id="everyone-else">
                <div>
                    <h3><?php esc_html_e( 'Everyone else', 'lmscrafter-user-menu-redirects' ); ?></h3>
                    <p class="lra-muted"><?php esc_html_e( 'Used when no rule matches.', 'lmscrafter-user-menu-redirects' ); ?></p>
                </div>
            </div>
            <div class="lra-row">
                <label for="lmsc-login-type"><?php esc_html_e( 'After login', 'lmscrafter-user-menu-redirects' ); ?></label>
                <div>
                    <div class="lra-fields">
                        <?php
                        LMSC_RSUM_Fields::select( $o, 'login_redirect_type', [
                            'home'     => __( 'Home page', 'lmscrafter-user-menu-redirects' ),
                            'custom'   => __( 'A specific page', 'lmscrafter-user-menu-redirects' ),
                            'referrer' => __( 'The page they came from', 'lmscrafter-user-menu-redirects' ),
                            'default'  => __( 'WordPress default', 'lmscrafter-user-menu-redirects' ),
                        ], 'lmsc-login-type' );
                        ?>
                        <label class="lra-grow" data-depends="login_redirect_type" data-values="custom"><span class="screen-reader-text"><?php esc_html_e( 'Page to open after login', 'lmscrafter-user-menu-redirects' ); ?></span>
                            <?php LMSC_RSUM_Fields::page( LMSC_RSUM_Fields::name( 'login_redirect' ), (string) $o['login_redirect'], 'lmsc-login-page', __( 'Type a page name or paste a URL', 'lmscrafter-user-menu-redirects' ) ); ?>
                        </label>
                    </div>
                    <p class="lra-muted"><?php esc_html_e( 'Someone who was asked to log in to open a page still returns to that page.', 'lmscrafter-user-menu-redirects' ); ?></p>
                </div>
            </div>
            <div class="lra-row">
                <label for="lmsc-first-login"><?php esc_html_e( 'First login', 'lmscrafter-user-menu-redirects' ); ?></label>
                <div>
                    <?php LMSC_RSUM_Fields::page( LMSC_RSUM_Fields::name( 'first_login_redirect' ), (string) $o['first_login_redirect'], 'lmsc-first-login', __( 'No welcome page', 'lmscrafter-user-menu-redirects' ), 'lmsc-first-login-help' ); ?>
                    <p class="lra-muted" id="lmsc-first-login-help"><?php esc_html_e( 'A page each person sees once. Empty skips it.', 'lmscrafter-user-menu-redirects' ); ?></p>
                </div>
            </div>
            <div class="lra-row">
                <label for="lmsc-logout-type"><?php esc_html_e( 'After logout', 'lmscrafter-user-menu-redirects' ); ?></label>
                <div class="lra-fields">
                    <?php
                    LMSC_RSUM_Fields::select( $o, 'logout_redirect_type', [
                        'home'    => __( 'Home page', 'lmscrafter-user-menu-redirects' ),
                        'login'   => __( 'Login page', 'lmscrafter-user-menu-redirects' ),
                        'custom'  => __( 'A specific page', 'lmscrafter-user-menu-redirects' ),
                        'default' => __( 'WordPress default', 'lmscrafter-user-menu-redirects' ),
                    ], 'lmsc-logout-type' );
                    ?>
                    <label class="lra-grow" data-depends="logout_redirect_type" data-values="custom"><span class="screen-reader-text"><?php esc_html_e( 'Page to open after logout', 'lmscrafter-user-menu-redirects' ); ?></span>
                        <?php LMSC_RSUM_Fields::page( LMSC_RSUM_Fields::name( 'logout_redirect' ), (string) $o['logout_redirect'], 'lmsc-logout-page', __( 'Type a page name or paste a URL', 'lmscrafter-user-menu-redirects' ) ); ?>
                    </label>
                </div>
            </div>
            <div class="lra-row">
                <label for="lmsc-register-page"><?php esc_html_e( 'After registration', 'lmscrafter-user-menu-redirects' ); ?></label>
                <div>
                    <?php LMSC_RSUM_Fields::page( LMSC_RSUM_Fields::name( 'register_redirect' ), (string) $o['register_redirect'], 'lmsc-register-page', __( 'WordPress default', 'lmscrafter-user-menu-redirects' ), 'lmsc-register-help' ); ?>
                    <p class="lra-muted" id="lmsc-register-help"><?php esc_html_e( 'For accounts created on the WordPress registration page.', 'lmscrafter-user-menu-redirects' ); ?></p>
                </div>
            </div>
            <?php require dirname( __DIR__ ) . '/placeholders.php'; ?>
            <div class="lra-foot"><?php LMSC_RSUM_Fields::save_bar(); ?></div>
        </form>
    </div>

    <section class="lra-card lra-pad lra-sticky" id="lmsc-test">
        <div>
            <h3><?php esc_html_e( 'Try it', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <p class="lra-muted"><?php esc_html_e( 'See where someone lands, without logging in as them.', 'lmscrafter-user-menu-redirects' ); ?></p>
        </div>
        <form id="lmsc-test-form" class="lra-stack is-tight">
            <div>
                <label for="lmsc-test-user"><?php esc_html_e( 'Username or email', 'lmscrafter-user-menu-redirects' ); ?></label>
                <input type="text" id="lmsc-test-user" autocomplete="off" />
            </div>
            <div class="lra-fields">
                <select id="lmsc-test-mode" aria-label="<?php esc_attr_e( 'What they do', 'lmscrafter-user-menu-redirects' ); ?>">
                    <option value="login"><?php esc_html_e( 'Logs in', 'lmscrafter-user-menu-redirects' ); ?></option>
                    <option value="logout"><?php esc_html_e( 'Logs out', 'lmscrafter-user-menu-redirects' ); ?></option>
                </select>
                <button type="submit" class="lra-button"><?php esc_html_e( 'Test', 'lmscrafter-user-menu-redirects' ); ?></button>
            </div>
        </form>
        <div id="lmsc-test-result" role="status" hidden></div>
    </section>
</div>
