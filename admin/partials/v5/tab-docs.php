<?php
/**
 * v5 Docs tab — concrete walk-throughs for the things people actually do here.
 *
 * @package LMSCRSUMRedirection
 * @since   5.0.0
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$rules_url        = admin_url( 'options-general.php?page=rsum-settings&tab=rules' );
$rules_add_url    = admin_url( 'options-general.php?page=rsum-settings&tab=rules&action=add' );
$settings_url     = admin_url( 'options-general.php?page=rsum-settings&tab=settings' );
$integrations_url = admin_url( 'options-general.php?page=rsum-settings&tab=integrations' );
$tools_url        = admin_url( 'options-general.php?page=rsum-settings&tab=tools' );
$wizard_url       = admin_url( 'admin.php?page=lmsc-rsum-setup' );
$menus_url        = admin_url( 'nav-menus.php' );
?>

<div class="lmsc-v5-docs">

    <aside class="lmsc-v5-docs-toc">
        <p class="lmsc-v5-docs-toc-title"><?php esc_html_e( 'How to', 'lmscrafter-user-menu-redirects' ); ?></p>
        <ul>
            <li><a href="#docs-add-rule"><?php esc_html_e( 'Add a redirect rule', 'lmscrafter-user-menu-redirects' ); ?></a></li>
            <li><a href="#docs-fallbacks"><?php esc_html_e( 'Set fallback redirects', 'lmscrafter-user-menu-redirects' ); ?></a></li>
            <li><a href="#docs-menu"><?php esc_html_e( 'Add login/logout to menu', 'lmscrafter-user-menu-redirects' ); ?></a></li>
            <li><a href="#docs-examples"><?php esc_html_e( 'Common examples', 'lmscrafter-user-menu-redirects' ); ?></a></li>
            <li><a href="#docs-integrations"><?php esc_html_e( 'Use with other plugins', 'lmscrafter-user-menu-redirects' ); ?></a></li>
            <li><a href="#docs-placeholders"><?php esc_html_e( 'URL placeholders', 'lmscrafter-user-menu-redirects' ); ?></a></li>
            <li><a href="#docs-test"><?php esc_html_e( 'Test a redirect', 'lmscrafter-user-menu-redirects' ); ?></a></li>
            <li><a href="#docs-admin-access"><?php esc_html_e( 'Hide admin bar', 'lmscrafter-user-menu-redirects' ); ?></a></li>
            <li><a href="#docs-backup"><?php esc_html_e( 'Restore v4 backup', 'lmscrafter-user-menu-redirects' ); ?></a></li>
            <li><a href="#docs-support"><?php esc_html_e( 'Get help', 'lmscrafter-user-menu-redirects' ); ?></a></li>
        </ul>
    </aside>

    <article class="lmsc-v5-docs-content">

        <header class="lmsc-v5-docs-hero">
            <h2><?php esc_html_e( 'How to use this plugin', 'lmscrafter-user-menu-redirects' ); ?></h2>
            <p><?php esc_html_e( 'Short, practical guides for the things you came here to do.', 'lmscrafter-user-menu-redirects' ); ?></p>
        </header>

        <!-- ── Add a rule ── -->
        <section id="docs-add-rule" class="lmsc-v5-docs-section">
            <h3><?php esc_html_e( 'Add a redirect rule', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <ol>
                <li><?php
                    printf( esc_html__( 'Open %s and click %s.', 'lmscrafter-user-menu-redirects' ),
                        '<a href="' . esc_url( $rules_url ) . '">' . esc_html__( 'Rules', 'lmscrafter-user-menu-redirects' ) . '</a>',
                        '<strong>' . esc_html__( 'Add new rule', 'lmscrafter-user-menu-redirects' ) . '</strong>' );
                ?></li>
                <li><strong><?php esc_html_e( 'When user matches', 'lmscrafter-user-menu-redirects' ); ?>:</strong> <?php esc_html_e( 'pick a condition (e.g. User Role) and a value (e.g. Subscriber).', 'lmscrafter-user-menu-redirects' ); ?></li>
                <li><strong><?php esc_html_e( 'After login, send to', 'lmscrafter-user-menu-redirects' ); ?>:</strong> <?php esc_html_e( 'paste the URL you want them on after they sign in. Leave empty to skip login.', 'lmscrafter-user-menu-redirects' ); ?></li>
                <li><strong><?php esc_html_e( 'After logout, send to', 'lmscrafter-user-menu-redirects' ); ?>:</strong> <?php esc_html_e( 'where they go after signing out. Leave empty to skip logout.', 'lmscrafter-user-menu-redirects' ); ?></li>
                <li><strong><?php esc_html_e( 'Order', 'lmscrafter-user-menu-redirects' ); ?>:</strong> <?php esc_html_e( 'lower number runs first. Default 10 is fine for most rules.', 'lmscrafter-user-menu-redirects' ); ?></li>
                <li><?php esc_html_e( 'Save. That\'s it — the rule fires on the next login.', 'lmscrafter-user-menu-redirects' ); ?></li>
            </ol>
            <p class="lmsc-v5-docs-callout">
                <?php esc_html_e( 'Rules are checked in Order. The first rule that matches wins — others are skipped.', 'lmscrafter-user-menu-redirects' ); ?>
            </p>
        </section>

        <!-- ── Fallbacks ── -->
        <section id="docs-fallbacks" class="lmsc-v5-docs-section">
            <h3><?php esc_html_e( 'Set fallback redirects', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <p><?php esc_html_e( 'Fallbacks decide where users go when no rule matches them. Set them once and forget.', 'lmscrafter-user-menu-redirects' ); ?></p>
            <ol>
                <li><?php
                    printf( esc_html__( 'Open %s.', 'lmscrafter-user-menu-redirects' ),
                        '<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings → Fallback redirects', 'lmscrafter-user-menu-redirects' ) . '</a>' );
                ?></li>
                <li><strong><?php esc_html_e( 'After login', 'lmscrafter-user-menu-redirects' ); ?>:</strong> <?php esc_html_e( 'choose Home page, A specific page (paste URL below), or Page they came from.', 'lmscrafter-user-menu-redirects' ); ?></li>
                <li><strong><?php esc_html_e( 'After logout', 'lmscrafter-user-menu-redirects' ); ?>:</strong> <?php esc_html_e( 'Home page, Login page, or A specific page.', 'lmscrafter-user-menu-redirects' ); ?></li>
                <li><strong><?php esc_html_e( 'After registration', 'lmscrafter-user-menu-redirects' ); ?>:</strong> <?php esc_html_e( 'where brand-new users land. Leave empty to use the WordPress default.', 'lmscrafter-user-menu-redirects' ); ?></li>
                <li><?php esc_html_e( 'Click Save changes.', 'lmscrafter-user-menu-redirects' ); ?></li>
            </ol>
        </section>

        <!-- ── Menu ── -->
        <section id="docs-menu" class="lmsc-v5-docs-section">
            <h3><?php esc_html_e( 'Add login/logout/register to your menu', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <ol>
                <li><?php
                    printf( esc_html__( 'Go to %s.', 'lmscrafter-user-menu-redirects' ),
                        '<a href="' . esc_url( $menus_url ) . '">' . esc_html__( 'Appearance → Menus', 'lmscrafter-user-menu-redirects' ) . '</a>' );
                ?></li>
                <li><?php esc_html_e( 'On the left, find the box called "User Menu Links".', 'lmscrafter-user-menu-redirects' ); ?></li>
                <li><?php esc_html_e( 'Tick what you need — Log In, Log Out, Register, Profile, Avatar, Username — then click Add to Menu.', 'lmscrafter-user-menu-redirects' ); ?></li>
                <li><?php esc_html_e( 'Save the menu.', 'lmscrafter-user-menu-redirects' ); ?></li>
            </ol>
            <p><?php esc_html_e( 'Items auto-hide when they don\'t apply (e.g. "Log In" disappears for users who are already logged in).', 'lmscrafter-user-menu-redirects' ); ?></p>
        </section>

        <!-- ── Examples ── -->
        <section id="docs-examples" class="lmsc-v5-docs-section">
            <h3><?php esc_html_e( 'Common examples', 'lmscrafter-user-menu-redirects' ); ?></h3>

            <p><strong><?php esc_html_e( 'Send Subscribers to a members page after login', 'lmscrafter-user-menu-redirects' ); ?></strong></p>
            <ul>
                <li><?php esc_html_e( 'Condition: User Role → Subscriber', 'lmscrafter-user-menu-redirects' ); ?></li>
                <li><?php esc_html_e( 'After login: ', 'lmscrafter-user-menu-redirects' ); ?><code><?php echo esc_html( home_url( '/members/' ) ); ?></code></li>
            </ul>

            <p><strong><?php esc_html_e( 'Send one specific person to a private dashboard', 'lmscrafter-user-menu-redirects' ); ?></strong></p>
            <ul>
                <li><?php esc_html_e( 'Condition: Specific User → search and pick the user', 'lmscrafter-user-menu-redirects' ); ?></li>
                <li><?php esc_html_e( 'After login: ', 'lmscrafter-user-menu-redirects' ); ?><code><?php echo esc_html( home_url( '/private/' ) ); ?></code></li>
            </ul>

            <p><strong><?php esc_html_e( 'Send buyers of a product to the course they unlocked', 'lmscrafter-user-menu-redirects' ); ?></strong></p>
            <ul>
                <li><?php esc_html_e( 'Condition: WooCommerce → search the product', 'lmscrafter-user-menu-redirects' ); ?></li>
                <li><?php esc_html_e( 'After login: ', 'lmscrafter-user-menu-redirects' ); ?><code><?php echo esc_html( home_url( '/course/welcome/' ) ); ?></code></li>
            </ul>

            <p><strong><?php esc_html_e( 'Send everyone home after logout', 'lmscrafter-user-menu-redirects' ); ?></strong></p>
            <ul>
                <li><?php
                    printf( esc_html__( 'No rule needed. In %s → After logout, choose Home page.', 'lmscrafter-user-menu-redirects' ),
                        '<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings', 'lmscrafter-user-menu-redirects' ) . '</a>' );
                ?></li>
            </ul>
        </section>

        <!-- ── Integrations ── -->
        <section id="docs-integrations" class="lmsc-v5-docs-section">
            <h3><?php esc_html_e( 'Use with other plugins (integrations)', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <p><?php esc_html_e( 'Install any supported plugin and its condition appears automatically in the Add Rule dropdown. No setup needed.', 'lmscrafter-user-menu-redirects' ); ?></p>

            <p><strong><?php esc_html_e( 'LMS', 'lmscrafter-user-menu-redirects' ); ?>:</strong> <?php esc_html_e( 'LearnDash (courses + groups), LifterLMS, TutorLMS, LearnPress.', 'lmscrafter-user-menu-redirects' ); ?></p>
            <p><strong><?php esc_html_e( 'Membership', 'lmscrafter-user-menu-redirects' ); ?>:</strong> <?php esc_html_e( 'MemberPress, Paid Memberships Pro, Restrict Content Pro, WooCommerce Memberships, Ultimate Member, WishList Member, MemberMouse, ProfilePress.', 'lmscrafter-user-menu-redirects' ); ?></p>
            <p><strong><?php esc_html_e( 'E-commerce', 'lmscrafter-user-menu-redirects' ); ?>:</strong> <?php esc_html_e( 'WooCommerce (product purchases + subscriptions), Easy Digital Downloads.', 'lmscrafter-user-menu-redirects' ); ?></p>
            <p><strong><?php esc_html_e( 'Login form bridges', 'lmscrafter-user-menu-redirects' ); ?>:</strong> <?php esc_html_e( 'Gravity Forms, WPForms, Elementor Pro Login. When users log in through these forms, your redirect rules still apply.', 'lmscrafter-user-menu-redirects' ); ?></p>

            <p class="lmsc-v5-docs-callout">
                <?php
                printf( esc_html__( 'See what\'s active right now on your site in the %s.', 'lmscrafter-user-menu-redirects' ),
                    '<a href="' . esc_url( $integrations_url ) . '">' . esc_html__( 'Integrations tab', 'lmscrafter-user-menu-redirects' ) . '</a>' );
                ?>
            </p>
        </section>

        <!-- ── Placeholders ── -->
        <section id="docs-placeholders" class="lmsc-v5-docs-section">
            <h3><?php esc_html_e( 'URL placeholders', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <p><?php esc_html_e( 'Drop these into any URL to personalise it per user:', 'lmscrafter-user-menu-redirects' ); ?></p>
            <table class="lmsc-v5-docs-table">
                <tbody>
                    <tr><td><code>{{username}}</code></td><td><?php esc_html_e( 'their WordPress username', 'lmscrafter-user-menu-redirects' ); ?></td></tr>
                    <tr><td><code>{{user_slug}}</code></td><td><?php esc_html_e( 'their URL-safe slug (good for author pages)', 'lmscrafter-user-menu-redirects' ); ?></td></tr>
                    <tr><td><code>{{user_id}}</code></td><td><?php esc_html_e( 'their numeric user ID', 'lmscrafter-user-menu-redirects' ); ?></td></tr>
                    <tr><td><code>{{display_name}}</code></td><td><?php esc_html_e( 'their display name', 'lmscrafter-user-menu-redirects' ); ?></td></tr>
                </tbody>
            </table>
            <p><?php esc_html_e( 'Example:', 'lmscrafter-user-menu-redirects' ); ?> <code><?php echo esc_html( home_url( '/members/{{user_slug}}/' ) ); ?></code></p>
        </section>

        <!-- ── Test ── -->
        <section id="docs-test" class="lmsc-v5-docs-section">
            <h3><?php esc_html_e( 'Test a redirect before going live', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <ol>
                <li><?php
                    printf( esc_html__( 'Open %s.', 'lmscrafter-user-menu-redirects' ),
                        '<a href="' . esc_url( $tools_url ) . '">' . esc_html__( 'Tools → Redirect tester', 'lmscrafter-user-menu-redirects' ) . '</a>' );
                ?></li>
                <li><?php esc_html_e( 'Type a username or email. Pick Login or Logout. Click Run test.', 'lmscrafter-user-menu-redirects' ); ?></li>
                <li><?php esc_html_e( 'You\'ll see exactly which rule would fire (or none if it falls through to the fallback). Nobody is actually redirected.', 'lmscrafter-user-menu-redirects' ); ?></li>
            </ol>
        </section>

        <!-- ── Admin access ── -->
        <section id="docs-admin-access" class="lmsc-v5-docs-section">
            <h3><?php esc_html_e( 'Hide admin bar (or block wp-admin) for non-admin users', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <p><?php
                printf( esc_html__( 'In %s, tick the roles you want to apply each to.', 'lmscrafter-user-menu-redirects' ),
                    '<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings → Admin access', 'lmscrafter-user-menu-redirects' ) . '</a>' );
            ?></p>
            <ul>
                <li><strong><?php esc_html_e( 'Hide admin bar', 'lmscrafter-user-menu-redirects' ); ?>:</strong> <?php esc_html_e( 'the toolbar disappears on the frontend for picked roles. Administrators are never affected.', 'lmscrafter-user-menu-redirects' ); ?></li>
                <li><strong><?php esc_html_e( 'Block wp-admin', 'lmscrafter-user-menu-redirects' ); ?>:</strong> <?php esc_html_e( 'picked roles get redirected away from /wp-admin/ to the URL you set.', 'lmscrafter-user-menu-redirects' ); ?></li>
            </ul>
        </section>

        <!-- ── v4 backup ── -->
        <section id="docs-backup" class="lmsc-v5-docs-section">
            <h3><?php esc_html_e( 'Restore your v4 settings', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <p><?php
                printf( esc_html__( 'Open %s → click Restore v4 backup. Your old settings come back and the rules created by the migration are removed. Rules you created yourself are kept.', 'lmscrafter-user-menu-redirects' ),
                    '<a href="' . esc_url( $tools_url ) . '">' . esc_html__( 'Tools', 'lmscrafter-user-menu-redirects' ) . '</a>' );
            ?></p>
        </section>

        <!-- ── Support ── -->
        <section id="docs-support" class="lmsc-v5-docs-section">
            <h3><?php esc_html_e( 'Get help', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <p>
                <a class="button button-primary" href="https://lmscrafter.com/support-center/" target="_blank" rel="noopener">
                    <span class="dashicons dashicons-sos"></span>
                    <?php esc_html_e( 'Open a support ticket', 'lmscrafter-user-menu-redirects' ); ?>
                </a>
                <a class="button" href="<?php echo esc_url( $wizard_url ); ?>" style="margin-left:6px;">
                    <span class="dashicons dashicons-controls-play"></span>
                    <?php esc_html_e( 'Re-run setup wizard', 'lmscrafter-user-menu-redirects' ); ?>
                </a>
            </p>
        </section>

    </article>
</div>
