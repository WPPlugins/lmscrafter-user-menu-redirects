<?php
/**
 * Home: what happens when someone logs in, what is still to do, and the
 * latest redirects.
 *
 * In scope: $this->options (with defaults) and $this->rules_controller.
 *
 * @package LMSCRSUMRedirection
 * @since   6.0.0
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// This view is required from a class method; its variables are method-local.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$o         = $this->options;
$resolver  = $this->rules_controller->get_resolver_for_tab();
$rules     = array_filter( LMSC_RSUM_Rules_Repository::all(), static fn( array $rule ): bool => ! empty( $rule['enabled'] ) );
$logins    = count( array_filter( $rules, static fn( array $rule ): bool => '' !== $rule['login_url'] ) );
$logouts   = count( array_filter( $rules, static fn( array $rule ): bool => '' !== $rule['logout_url'] ) );
$first     = (bool) array_filter( $rules, static fn( array $rule ): bool => 'first_login' === $rule['condition_type'] ) || '' !== $o['first_login_redirect'];
$menus     = LMSC_RSUM_Menu_Links::menus_in_use();
$has_form  = LMSC_RSUM_Form_Designer::page_has_form( (string) $o['login_url'] );
$form_name = LMSC_RSUM_Login_Form::designs()[ LMSC_RSUM_Login_Form::resolve()['design'] ]['label'];
$login     = '' !== $o['login_url'] ? LMSC_RSUM_Fields::short_url( (string) $o['login_url'] ) : '/wp-login.php';
$else      = LMSC_RSUM_Fields::describe_default( (string) $o['login_redirect_type'], (string) $o['login_redirect'] );
$else_out  = LMSC_RSUM_Fields::describe_default( (string) $o['logout_redirect_type'], (string) $o['logout_redirect'] );

$steps = [
    [
        'done'   => (bool) $menus,
        'title'  => __( 'Login link in your menu', 'lmscrafter-user-menu-redirects' ),
        /* translators: %s: names of the menus. */
        'text'   => $menus ? sprintf( __( 'In %s. Visitors see Log In, members see Log Out.', 'lmscrafter-user-menu-redirects' ), implode( ', ', $menus ) ) : __( 'One link that changes between Log In and Log Out', 'lmscrafter-user-menu-redirects' ),
        'url'    => LMSC_RSUM_Settings::url( 'menu' ),
        'action' => __( 'Add link', 'lmscrafter-user-menu-redirects' ),
    ],
    [
        'done'   => $has_form,
        'title'  => __( 'A login page in your own design', 'lmscrafter-user-menu-redirects' ),
        /* translators: %s: address of the login page. */
        'text'   => $has_form ? sprintf( __( '%s uses your login form', 'lmscrafter-user-menu-redirects' ), $login ) : __( 'People see the WordPress login screen until you create one', 'lmscrafter-user-menu-redirects' ),
        'url'    => LMSC_RSUM_Settings::url( 'login-form' ),
        'action' => __( 'Create page', 'lmscrafter-user-menu-redirects' ),
    ],
    [
        'done'   => $rules || 'home' !== $o['login_redirect_type'],
        'title'  => __( 'Redirects', 'lmscrafter-user-menu-redirects' ),
        'text'   => $rules
            /* translators: %d: number of rules. */
            ? sprintf( _n( '%d rule, and a default page for everyone else', '%d rules, and a default page for everyone else', count( $rules ), 'lmscrafter-user-menu-redirects' ), count( $rules ) )
            : __( 'Send each role, course, or membership to its own page', 'lmscrafter-user-menu-redirects' ),
        'url'    => LMSC_RSUM_Settings::url( 'rules' ),
        'action' => __( 'Set up', 'lmscrafter-user-menu-redirects' ),
    ],
    [
        'done'   => $first,
        'title'  => __( 'Welcome page for new members', 'lmscrafter-user-menu-redirects' ),
        'text'   => __( 'Shown once, on each person\'s first login', 'lmscrafter-user-menu-redirects' ),
        'url'    => LMSC_RSUM_Settings::url( 'rules' ) . '#everyone-else',
        'action' => __( 'Choose page', 'lmscrafter-user-menu-redirects' ),
    ],
];
$done = count( array_filter( array_column( $steps, 'done' ) ) );

$importer     = new LMSC_RSUM_Importer( $resolver );
$import_state = LMSC_RSUM_Importer::state();
$is_recording = LMSC_RSUM_Redirect_Log::is_logging_enabled();
$latest       = $is_recording ? LMSC_RSUM_Redirect_Log::get_entries( [ 'per_page' => 5 ] )['items'] : [];
$products     = LMSC_RSUM_Integrations::products( $resolver );
$active       = array_filter( $products, static fn( array $product ): bool => $product['ready'] );
?>
<section class="lra-card lra-pad">
    <h2 class="lra-title"><?php esc_html_e( 'What happens when someone logs in', 'lmscrafter-user-menu-redirects' ); ?></h2>
    <p class="lra-muted"><?php esc_html_e( 'This is live on your site now. Select a step to change it.', 'lmscrafter-user-menu-redirects' ); ?></p>
    <div class="lra-flow">
        <a href="<?php echo esc_url( LMSC_RSUM_Settings::url( 'login-form' ) ); ?>">
            <span><?php esc_html_e( 'They log in on', 'lmscrafter-user-menu-redirects' ); ?></span>
            <strong><?php echo esc_html( '' !== $o['login_url'] ? __( 'Your login page', 'lmscrafter-user-menu-redirects' ) : __( 'The WordPress login page', 'lmscrafter-user-menu-redirects' ) ); ?></strong>
            <span>
                <?php
                /* translators: 1: address of the login page, 2: name of the form design. */
                echo esc_html( $has_form ? sprintf( __( '%1$s with the %2$s design', 'lmscrafter-user-menu-redirects' ), $login, $form_name ) : $login );
                ?>
            </span>
        </a>
        <?php LMSC_RSUM_Fields::print_icon( 'arrow', 26 ); ?>
        <a class="is-main" href="<?php echo esc_url( LMSC_RSUM_Settings::url( 'rules' ) ); ?>">
            <span><?php esc_html_e( 'Then they open', 'lmscrafter-user-menu-redirects' ); ?></span>
            <strong>
                <?php
                /* translators: %d: number of rules. */
                echo esc_html( $logins ? sprintf( _n( 'The page from your %d redirect rule', 'The page from your %d redirect rules', $logins, 'lmscrafter-user-menu-redirects' ), $logins ) : $else );
                ?>
            </strong>
            <span>
                <?php
                /* translators: %s: page everyone else opens. */
                echo esc_html( $logins ? sprintf( __( 'Everyone else opens: %s', 'lmscrafter-user-menu-redirects' ), $else ) : __( 'The same for everyone', 'lmscrafter-user-menu-redirects' ) );
                ?>
            </span>
        </a>
        <?php LMSC_RSUM_Fields::print_icon( 'arrow', 26 ); ?>
        <a href="<?php echo esc_url( LMSC_RSUM_Settings::url( 'rules' ) . '#everyone-else' ); ?>">
            <span><?php esc_html_e( 'After logging out', 'lmscrafter-user-menu-redirects' ); ?></span>
            <strong><?php echo esc_html( $else_out ); ?></strong>
            <span>
                <?php
                /* translators: %d: number of rules. */
                echo esc_html( $logouts ? sprintf( _n( '%d rule opens another page', '%d rules open another page', $logouts, 'lmscrafter-user-menu-redirects' ), $logouts ) : __( 'The same for everyone', 'lmscrafter-user-menu-redirects' ) );
                ?>
            </span>
        </a>
    </div>
</section>

<?php foreach ( LMSC_RSUM_Importer::sources() as $source => $plugin ) : ?>
    <?php
    $found = in_array( $source, $import_state['hidden'] ?? [], true ) ? 0 : $importer->count_new( $source );
    if ( ! $found ) {
        continue;
    }
    ?>
    <section class="lra-callout">
        <?php LMSC_RSUM_Fields::print_icon( 'download', 26 ); ?>
        <div>
            <h2>
                <?php
                /* translators: 1: plugin name, 2: number of redirects. */
                echo esc_html( sprintf( _n( '%1$s has %2$d redirect you can bring over', '%1$s has %2$d redirects you can bring over', $found, 'lmscrafter-user-menu-redirects' ), $plugin['name'], $found ) );
                ?>
            </h2>
            <p><?php esc_html_e( 'You see every one before anything is saved, and you can undo it.', 'lmscrafter-user-menu-redirects' ); ?></p>
        </div>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="lra-actions">
            <?php wp_nonce_field( LMSC_RSUM_Importer::ACTION ); ?>
            <input type="hidden" name="action" value="<?php echo esc_attr( LMSC_RSUM_Importer::ACTION ); ?>" />
            <input type="hidden" name="source" value="<?php echo esc_attr( $source ); ?>" />
            <button type="submit" class="lra-button is-plain" name="task" value="hide"><?php esc_html_e( 'Not now', 'lmscrafter-user-menu-redirects' ); ?></button>
            <a class="lra-button is-dark" href="<?php echo esc_url( LMSC_RSUM_Settings::url( 'tools', [ 'from' => $source ] ) ); ?>"><?php esc_html_e( 'Review and import', 'lmscrafter-user-menu-redirects' ); ?></a>
        </form>
    </section>
<?php endforeach; ?>

<div class="lra-columns is-wide-left">
    <section class="lra-card">
        <div class="lra-head">
            <h2><?php esc_html_e( 'Your setup', 'lmscrafter-user-menu-redirects' ); ?></h2>
            <span class="lra-muted">
                <?php
                /* translators: 1: number of finished steps, 2: number of steps. */
                echo esc_html( sprintf( __( '%1$d of %2$d done', 'lmscrafter-user-menu-redirects' ), $done, count( $steps ) ) );
                ?>
            </span>
        </div>
        <ul class="lra-steps">
            <?php foreach ( $steps as $step ) : ?>
                <li class="<?php echo $step['done'] ? 'is-done' : ''; ?>">
                    <span class="lra-step-mark"><?php $step['done'] && LMSC_RSUM_Fields::print_icon( 'check', 14 ); ?><span class="screen-reader-text"><?php echo esc_html( $step['done'] ? __( 'Done', 'lmscrafter-user-menu-redirects' ) : __( 'Not done yet', 'lmscrafter-user-menu-redirects' ) ); ?></span></span>
                    <div><strong><?php echo esc_html( $step['title'] ); ?></strong><span class="lra-muted"><?php echo esc_html( $step['text'] ); ?></span></div>
                    <a class="<?php echo $step['done'] ? 'lra-link' : 'lra-button'; ?>" href="<?php echo esc_url( $step['url'] ); ?>"><?php echo esc_html( $step['done'] ? __( 'Edit', 'lmscrafter-user-menu-redirects' ) : $step['action'] ); ?><span class="screen-reader-text"> <?php echo esc_html( $step['title'] ); ?></span></a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="lra-card">
        <div class="lra-head">
            <h2><?php esc_html_e( 'Latest redirects', 'lmscrafter-user-menu-redirects' ); ?></h2>
            <?php if ( $latest ) : ?>
                <a class="lra-link" href="<?php echo esc_url( LMSC_RSUM_Settings::url( 'tools' ) . '#history' ); ?>"><?php esc_html_e( 'See all', 'lmscrafter-user-menu-redirects' ); ?></a>
            <?php endif; ?>
        </div>
        <?php if ( $latest ) : ?>
            <ul class="lra-latest">
                <?php foreach ( $latest as $entry ) : ?>
                    <li>
                        <strong><?php echo esc_html( $entry['username'] ); ?></strong>
                        <?php echo esc_html( 'logout' === $entry['redirect_type'] ? __( 'logged out', 'lmscrafter-user-menu-redirects' ) : __( 'logged in', 'lmscrafter-user-menu-redirects' ) ); ?>
                        <span class="lra-muted">
                            <?php
                            /* translators: 1: rule that matched, 2: page that opened. */
                            echo esc_html( sprintf( __( '%1$s, to %2$s', 'lmscrafter-user-menu-redirects' ), $entry['rule_detail'] ?: $entry['rule_type'], LMSC_RSUM_Fields::short_url( $entry['destination_url'] ) ) );
                            ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php elseif ( $is_recording ) : ?>
            <p class="lra-empty"><?php esc_html_e( 'Nobody has logged in or out yet. New redirects show up here.', 'lmscrafter-user-menu-redirects' ); ?></p>
        <?php else : ?>
            <div class="lra-empty">
                <p><?php esc_html_e( 'The history is off. Turn it on to see who was sent where, and why.', 'lmscrafter-user-menu-redirects' ); ?></p>
                <a class="lra-button" href="<?php echo esc_url( LMSC_RSUM_Settings::url( 'settings' ) . '#privacy' ); ?>"><?php esc_html_e( 'Turn on the history', 'lmscrafter-user-menu-redirects' ); ?></a>
            </div>
        <?php endif; ?>
    </section>
</div>

<section class="lra-card lra-pad lra-plugins">
    <div>
        <h2><?php esc_html_e( 'Works with your plugins', 'lmscrafter-user-menu-redirects' ); ?></h2>
        <p class="lra-muted"><?php esc_html_e( 'Found automatically. Nothing to connect.', 'lmscrafter-user-menu-redirects' ); ?></p>
    </div>
    <div class="lra-chips">
        <?php foreach ( $active as $product ) : ?>
            <span><?php if ( '' !== $product['logo'] ) : ?><img src="<?php echo esc_url( $product['logo'] ); ?>" alt="" width="20" height="20" /><?php endif; ?><?php echo esc_html( $product['label'] ); ?></span>
        <?php endforeach; ?>
        <a class="lra-link" href="<?php echo esc_url( LMSC_RSUM_Settings::url( 'integrations' ) ); ?>">
            <?php
            /* translators: %d: number of supported plugins. */
            echo esc_html( sprintf( __( 'All %d supported plugins', 'lmscrafter-user-menu-redirects' ), count( $products ) ) );
            ?>
        </a>
    </div>
</section>
