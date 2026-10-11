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

// This view is required from a class method; its variables are method-local.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$rules_url        = admin_url( 'admin.php?page=rsum-settings&tab=rules' );
$rules_add_url    = admin_url( 'admin.php?page=rsum-settings&tab=rules&action=add' );
$settings_url     = admin_url( 'admin.php?page=rsum-settings&tab=settings' );
$integrations_url = admin_url( 'admin.php?page=rsum-settings&tab=integrations' );
$tools_url        = admin_url( 'admin.php?page=rsum-settings&tab=tools' );
$wizard_url       = admin_url( 'admin.php?page=lmsc-rsum-setup' );
$menus_url        = admin_url( 'nav-menus.php' );
$site_editor_url  = admin_url( 'site-editor.php?path=/navigation' );
?>

<div class="lmsc-v5-docs">

    <aside class="lmsc-v5-docs-toc">
        <p class="lmsc-v5-docs-toc-title"><?php esc_html_e( 'How to', 'lmscrafter-user-menu-redirects' ); ?></p>
        <ul>
            <li><a href="#docs-quick-start"><?php esc_html_e( 'Start with one smart menu item', 'lmscrafter-user-menu-redirects' ); ?></a></li>
            <li><a href="#docs-setup"><?php esc_html_e( 'Complete guided setup', 'lmscrafter-user-menu-redirects' ); ?></a></li>
            <li><a href="#docs-menu-destinations"><?php esc_html_e( 'Set menu destinations', 'lmscrafter-user-menu-redirects' ); ?></a></li>
            <li><a href="#docs-add-rule"><?php esc_html_e( 'Add a redirect rule', 'lmscrafter-user-menu-redirects' ); ?></a></li>
            <li><a href="#docs-manage-rules"><?php esc_html_e( 'Manage existing rules', 'lmscrafter-user-menu-redirects' ); ?></a></li>
            <li><a href="#docs-fallbacks"><?php esc_html_e( 'Set fallback redirects', 'lmscrafter-user-menu-redirects' ); ?></a></li>
            <li><a href="#docs-menu"><?php esc_html_e( 'Add login/logout to menu', 'lmscrafter-user-menu-redirects' ); ?></a></li>
            <li><a href="#docs-examples"><?php esc_html_e( 'Common examples', 'lmscrafter-user-menu-redirects' ); ?></a></li>
            <li><a href="#docs-integrations"><?php esc_html_e( 'Use with other plugins', 'lmscrafter-user-menu-redirects' ); ?></a></li>
            <li><a href="#docs-placeholders"><?php esc_html_e( 'URL placeholders', 'lmscrafter-user-menu-redirects' ); ?></a></li>
            <li><a href="#docs-test"><?php esc_html_e( 'Test a redirect', 'lmscrafter-user-menu-redirects' ); ?></a></li>
            <li><a href="#docs-admin-access"><?php esc_html_e( 'Hide admin bar', 'lmscrafter-user-menu-redirects' ); ?></a></li>
            <li><a href="#docs-backup"><?php esc_html_e( 'Restore v4 backup', 'lmscrafter-user-menu-redirects' ); ?></a></li>
            <li><a href="#docs-shortcodes"><?php esc_html_e( 'Use links in page content', 'lmscrafter-user-menu-redirects' ); ?></a></li>
            <li><a href="#docs-troubleshooting"><?php esc_html_e( 'Troubleshoot links and caching', 'lmscrafter-user-menu-redirects' ); ?></a></li>
            <li><a href="#docs-support"><?php esc_html_e( 'Get help', 'lmscrafter-user-menu-redirects' ); ?></a></li>
        </ul>
    </aside>

    <article class="lmsc-v5-docs-content">

        <header class="lmsc-v5-docs-hero">
            <h2><?php esc_html_e( 'How to use this plugin', 'lmscrafter-user-menu-redirects' ); ?></h2>
            <p><?php esc_html_e( 'Smart login/logout menus for classic and block themes, with conditional redirects for roles, courses, memberships, and purchases.', 'lmscrafter-user-menu-redirects' ); ?></p>
        </header>

        <section id="docs-quick-start" class="lmsc-v5-docs-section">
            <h3><?php esc_html_e( 'Start with one smart menu item', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <ol>
                <li><?php esc_html_e( 'Run guided setup, or add Smart Login / Logout from User Menu Links in Appearance → Menus. In a block theme, use the plugin variation in Site Editor → Navigation instead of a normal Page or Custom Link.', 'lmscrafter-user-menu-redirects' ); ?></li>
                <li><?php esc_html_e( 'Save the navigation used by your header. Guests see Login; signed-in users see Logout. You do not need an advanced redirect rule for this.', 'lmscrafter-user-menu-redirects' ); ?></li>
                <li><?php esc_html_e( 'Open the site in a separate guest session, sign in, and then log out. Confirm the visible links and actual destinations. The wizard verifies saved settings; it does not perform those authentication steps.', 'lmscrafter-user-menu-redirects' ); ?></li>
            </ol>
        </section>

        <!-- ── Guided setup ── -->
        <section id="docs-setup" class="lmsc-v5-docs-section">
            <h3><?php esc_html_e( 'Complete the guided setup', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <ol>
                <li><?php
                    /* translators: %1$s: Setup wizard admin link. */
                    printf( esc_html__( 'Open the %1$s.', 'lmscrafter-user-menu-redirects' ),
                        '<a href="' . esc_url( $wizard_url ) . '">' . esc_html__( 'setup wizard', 'lmscrafter-user-menu-redirects' ) . '</a>' );
                ?></li>
                <li><?php esc_html_e( 'Choose the core goals you need: a smart Login / Logout menu item, an after-login destination, an after-logout destination, or admin-bar visibility.', 'lmscrafter-user-menu-redirects' ); ?></li>
                <li><?php esc_html_e( 'When the wizard opens, it checks the live site and shows the rule-condition integrations and supported login-form bridges that are ready. This is a read-only summary: it does not activate or configure third-party plugins, and it does not create integration rules.', 'lmscrafter-user-menu-redirects' ); ?></li>
                <li><?php esc_html_e( 'Configure the selected goals, then choose Save and verify. Review the verification results before finishing.', 'lmscrafter-user-menu-redirects' ); ?></li>
            </ol>
            <p class="lmsc-v5-docs-callout">
                <?php esc_html_e( 'Advanced redirect rules are optional after setup. The smart menu item and fallback destinations work without them; add condition-based rules later only when different users need different destinations.', 'lmscrafter-user-menu-redirects' ); ?>
            </p>
        </section>

        <!-- ── Smart-menu destinations ── -->
        <section id="docs-menu-destinations" class="lmsc-v5-docs-section">
            <h3><?php esc_html_e( 'Set the pages opened by menu links', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <p><?php esc_html_e( 'Do this before adding Profile, Avatar, Username, or Register to a navigation. These are the pages a visitor opens when clicking a menu item; they are different from the after-login and after-logout destinations.', 'lmscrafter-user-menu-redirects' ); ?></p>
            <ol>
                <li><?php
                    /* translators: %1$s: linked plugin Settings screen. */
                    printf( esc_html__( 'Open %1$s. The Default navigation URLs card is the first card on the page.', 'lmscrafter-user-menu-redirects' ),
                        '<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Login & Redirects → Settings', 'lmscrafter-user-menu-redirects' ) . '</a>' );
                ?></li>
                <li><strong><?php esc_html_e( 'Login page URL', 'lmscrafter-user-menu-redirects' ); ?>:</strong> <?php esc_html_e( 'used by Login and by Smart Login / Logout while a visitor is signed out. Leave blank for the WordPress login page.', 'lmscrafter-user-menu-redirects' ); ?></li>
                <li><strong><?php esc_html_e( 'Registration page URL', 'lmscrafter-user-menu-redirects' ); ?>:</strong> <?php esc_html_e( 'used by Register. Leave blank for WordPress registration. If WordPress registration is disabled and no custom page is set, Register stays hidden.', 'lmscrafter-user-menu-redirects' ); ?></li>
                <li><strong><?php esc_html_e( 'Profile / account page URL', 'lmscrafter-user-menu-redirects' ); ?>:</strong> <?php esc_html_e( 'shared by Profile, User Avatar, Username, and the avatar dropdown profile link. Choose any front-end page, including a LearnDash dashboard or another member area. Leave blank to auto-detect BuddyPress, bbPress, WooCommerce, MemberPress, or LifterLMS.', 'lmscrafter-user-menu-redirects' ); ?></li>
                <li><?php esc_html_e( 'Read the “Currently opens” line under each field, then save changes. If no front-end Profile page is configured or detected, profile-based items stay hidden instead of opening WordPress admin.', 'lmscrafter-user-menu-redirects' ); ?></li>
            </ol>
            <p class="lmsc-v5-docs-callout">
                <?php esc_html_e( 'Menu destination: where the link itself opens. Redirect destination: where WordPress sends the user after login, logout, or registration. Configure them separately.', 'lmscrafter-user-menu-redirects' ); ?>
            </p>
        </section>

        <!-- ── Add a rule ── -->
        <section id="docs-add-rule" class="lmsc-v5-docs-section">
            <h3><?php esc_html_e( 'Add a redirect rule', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <ol>
                <li><?php
                    /* translators: 1: Rules admin link, 2: Add new rule button label. */
                    printf( esc_html__( 'Open %1$s and click %2$s.', 'lmscrafter-user-menu-redirects' ),
                        '<a href="' . esc_url( $rules_url ) . '">' . esc_html__( 'Rules', 'lmscrafter-user-menu-redirects' ) . '</a>',
                        '<strong>' . esc_html__( 'Add new rule', 'lmscrafter-user-menu-redirects' ) . '</strong>' );
                ?></li>
                <li><strong><?php esc_html_e( 'When user matches', 'lmscrafter-user-menu-redirects' ); ?>:</strong> <?php esc_html_e( 'pick a condition, such as User Role. The next field changes to name exactly what you need to choose, such as WordPress role, WooCommerce product, LearnDash course, or MemberPress membership.', 'lmscrafter-user-menu-redirects' ); ?></li>
                <li><strong><?php esc_html_e( 'After login / After logout', 'lmscrafter-user-menu-redirects' ); ?>:</strong> <?php esc_html_e( 'add a published page or a complete same-site HTTP(S) URL for either direction or both. An empty destination makes this rule skip that direction. External hosts must be explicitly allowed by WordPress.', 'lmscrafter-user-menu-redirects' ); ?></li>
                <li><strong><?php esc_html_e( 'Order', 'lmscrafter-user-menu-redirects' ); ?>:</strong> <?php esc_html_e( 'lower numbers run first. Put specific rules before broad rules, and place Always (fallback) last.', 'lmscrafter-user-menu-redirects' ); ?></li>
                <li><strong><?php esc_html_e( 'Status', 'lmscrafter-user-menu-redirects' ); ?>:</strong> <?php esc_html_e( 'an enabled rule needs at least one destination. Uncheck Enabled to save a destination-free draft while you finish it later.', 'lmscrafter-user-menu-redirects' ); ?></li>
                <li><?php esc_html_e( 'Save the rule. First Login Only applies to login and never redirects logout.', 'lmscrafter-user-menu-redirects' ); ?></li>
            </ol>
            <p><?php esc_html_e( 'Read the plain-language “The rule runs when…” explanation under the condition. For user, product, course, group, and download searches, choose a result from the suggestions. Typed text alone is not saved as the selected match.', 'lmscrafter-user-menu-redirects' ); ?></p>
            <p class="lmsc-v5-docs-callout">
                <?php esc_html_e( 'Only enabled rules with active requirements run. For login or logout, a rule without a destination for that direction is skipped. The first matching rule with a valid destination wins.', 'lmscrafter-user-menu-redirects' ); ?>
            </p>
            <p><a class="button button-primary" href="<?php echo esc_url( $rules_add_url ); ?>"><?php esc_html_e( 'Add new rule', 'lmscrafter-user-menu-redirects' ); ?></a></p>
        </section>

        <!-- ── Manage rules ── -->
        <section id="docs-manage-rules" class="lmsc-v5-docs-section">
            <h3><?php esc_html_e( 'Manage existing rules', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <p><?php esc_html_e( 'Use the Rules toolbar to search condition names, values, and destinations, or narrow the list to one condition. Row actions let you edit, enable, disable, or delete a rule; bulk actions apply to selected rows.', 'lmscrafter-user-menu-redirects' ); ?></p>
            <table class="lmsc-v5-docs-table">
                <tbody>
                    <tr><td><strong><?php esc_html_e( 'Ready', 'lmscrafter-user-menu-redirects' ); ?></strong></td><td><?php esc_html_e( 'Enabled, complete, and available to match.', 'lmscrafter-user-menu-redirects' ); ?></td></tr>
                    <tr><td><strong><?php esc_html_e( 'Disabled', 'lmscrafter-user-menu-redirects' ); ?></strong></td><td><?php esc_html_e( 'Complete but paused until you enable it.', 'lmscrafter-user-menu-redirects' ); ?></td></tr>
                    <tr><td><strong><?php esc_html_e( 'Draft — needs details', 'lmscrafter-user-menu-redirects' ); ?></strong></td><td><?php esc_html_e( 'Disabled and missing a destination, required match selection, or active integration.', 'lmscrafter-user-menu-redirects' ); ?></td></tr>
                    <tr><td><strong><?php esc_html_e( 'Needs attention', 'lmscrafter-user-menu-redirects' ); ?></strong></td><td><?php esc_html_e( 'Marked enabled but cannot run until the visible issue is fixed.', 'lmscrafter-user-menu-redirects' ); ?></td></tr>
                </tbody>
            </table>
            <p><?php esc_html_e( 'Drag the Order handle when every rule is visible, unfiltered, on page one, sorted by Order ascending, and the list contains no more than 20 rules. Otherwise edit the Order number inside a rule. On narrow screens, expand a row to see every destination and status detail.', 'lmscrafter-user-menu-redirects' ); ?></p>
        </section>

        <!-- ── Fallbacks ── -->
        <section id="docs-fallbacks" class="lmsc-v5-docs-section">
            <h3><?php esc_html_e( 'Set fallback redirects', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <p><?php esc_html_e( 'Login and logout fallbacks decide where users go when no enabled rule both matches and supplies a destination for that direction. After registration is configured separately for newly created accounts.', 'lmscrafter-user-menu-redirects' ); ?></p>
            <ol>
                <li><?php
                    /* translators: %1$s: linked plugin screen. */
                    printf( esc_html__( 'Open %1$s.', 'lmscrafter-user-menu-redirects' ),
                        '<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Login & Redirects → Settings → Fallback redirects', 'lmscrafter-user-menu-redirects' ) . '</a>' );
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
            <p><?php
                /* translators: %1$s: linked plugin Settings screen. */
                printf( esc_html__( 'First review %1$s so Login, Register, Profile, Avatar, and Username open the pages you expect.', 'lmscrafter-user-menu-redirects' ),
                    '<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Login & Redirects → Settings → Default navigation URLs', 'lmscrafter-user-menu-redirects' ) . '</a>' );
            ?></p>
            <p><strong><?php esc_html_e( 'Classic themes', 'lmscrafter-user-menu-redirects' ); ?></strong></p>
            <ol>
                <li><?php
                    /* translators: %s: Appearance Menus link. */
                    printf( esc_html__( 'Go to %1$s.', 'lmscrafter-user-menu-redirects' ),
                        '<a href="' . esc_url( $menus_url ) . '">' . esc_html__( 'Appearance → Menus', 'lmscrafter-user-menu-redirects' ) . '</a>' );
                ?></li>
                <li><?php esc_html_e( 'On the left, find the box called "User Menu Links". Use these smart items rather than a normal Page or Custom Link; their destinations update automatically when plugin settings change.', 'lmscrafter-user-menu-redirects' ); ?></li>
                <li><?php esc_html_e( 'For one item that switches automatically, choose Log In | Log Out. You can also add separate Log In, Log Out, Register, Profile, User Avatar, or Username items.', 'lmscrafter-user-menu-redirects' ); ?></li>
                <li><?php esc_html_e( 'Save the menu.', 'lmscrafter-user-menu-redirects' ); ?></li>
            </ol>
            <p><strong><?php esc_html_e( 'Block themes', 'lmscrafter-user-menu-redirects' ); ?></strong></p>
            <ol>
                <li><?php
                    /* translators: %1$s: linked plugin screen. */
                    printf( esc_html__( 'Open %1$s.', 'lmscrafter-user-menu-redirects' ),
                        '<a href="' . esc_url( $site_editor_url ) . '">' . esc_html__( 'Appearance → Editor → Navigation', 'lmscrafter-user-menu-redirects' ) . '</a>' );
                ?></li>
                <li><?php esc_html_e( 'Insert a Navigation Link, then choose the plugin variation Smart Login / Logout, Login, Logout, Register, Profile, User Avatar, or Username. Do not substitute a normal Page link when you need dynamic behavior.', 'lmscrafter-user-menu-redirects' ); ?></li>
                <li><?php esc_html_e( 'Save the Navigation. The setup wizard can also add and verify Smart Login / Logout in a saved Navigation.', 'lmscrafter-user-menu-redirects' ); ?></li>
            </ol>
            <p><?php esc_html_e( 'Items auto-hide when they do not apply. Login hides for signed-in users; Logout and profile-based items hide for guests; Register hides when registration is unavailable; profile-based items hide until a front-end Profile page is configured or detected.', 'lmscrafter-user-menu-redirects' ); ?></p>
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
                    /* translators: %s: Settings admin link. */
                    printf( esc_html__( 'No rule needed. In %1$s → After logout, choose Home page.', 'lmscrafter-user-menu-redirects' ),
                        '<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings', 'lmscrafter-user-menu-redirects' ) . '</a>' );
                ?></li>
            </ul>
        </section>

        <!-- ── Integrations ── -->
        <section id="docs-integrations" class="lmsc-v5-docs-section">
            <h3><?php esc_html_e( 'Use with other plugins (integrations)', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <p><?php esc_html_e( 'Ready rule-condition integrations appear in the condition selector. Readiness is checked from the plugins and required components currently loaded on the site. Conditions whose requirements are unavailable are marked not detected and cannot be enabled.', 'lmscrafter-user-menu-redirects' ); ?></p>
            <p><?php esc_html_e( 'The setup wizard shows the ready integrations it finds during onboarding, but the summary is informational. Configure third-party plugins separately, then create any optional integration-specific redirect rules in Rules.', 'lmscrafter-user-menu-redirects' ); ?></p>

            <p><strong><?php esc_html_e( 'LMS', 'lmscrafter-user-menu-redirects' ); ?>:</strong> <?php esc_html_e( 'LearnDash (courses + groups), LifterLMS, TutorLMS, LearnPress.', 'lmscrafter-user-menu-redirects' ); ?></p>
            <p><?php esc_html_e( 'LearnDash Course Access follows LearnDash access rules, including open courses and access inherited through a group. It is broader than direct enrolment.', 'lmscrafter-user-menu-redirects' ); ?></p>
            <p><strong><?php esc_html_e( 'Membership', 'lmscrafter-user-menu-redirects' ); ?>:</strong> <?php esc_html_e( 'MemberPress, Paid Memberships Pro, Restrict Content Pro, WooCommerce Memberships, Ultimate Member, WishList Member, MemberMouse, ProfilePress.', 'lmscrafter-user-menu-redirects' ); ?></p>
            <p><strong><?php esc_html_e( 'E-commerce', 'lmscrafter-user-menu-redirects' ); ?>:</strong> <?php esc_html_e( 'WooCommerce (product purchases + subscriptions), Easy Digital Downloads.', 'lmscrafter-user-menu-redirects' ); ?></p>
            <p><?php esc_html_e( 'When WooCommerce Subscriptions is active, Product Purchased also recognizes an active subscription for the selected product.', 'lmscrafter-user-menu-redirects' ); ?></p>
            <p><?php esc_html_e( 'Ordered rules run on standard WordPress login and logout redirects. The plugin also supports the native WooCommerce, MemberPress, and LifterLMS login redirect filters, plus MemberPress native logout.', 'lmscrafter-user-menu-redirects' ); ?></p>
            <p><strong><?php esc_html_e( 'Login form bridges', 'lmscrafter-user-menu-redirects' ); ?>:</strong> <?php esc_html_e( 'Gravity Forms, WPForms, and Elementor Pro Login do not add conditions. They pass supported form logins through your existing redirect rules. Gravity Forms and WPForms also require their User Registration add-ons.', 'lmscrafter-user-menu-redirects' ); ?></p>

            <p class="lmsc-v5-docs-callout">
                <?php
                /* translators: %s: Integrations tab link. */
                printf( esc_html__( 'See what is ready right now on your site in the %1$s.', 'lmscrafter-user-menu-redirects' ),
                    '<a href="' . esc_url( $integrations_url ) . '">' . esc_html__( 'Integrations tab', 'lmscrafter-user-menu-redirects' ) . '</a>' );
                ?>
            </p>
        </section>

        <!-- ── Placeholders ── -->
        <section id="docs-placeholders" class="lmsc-v5-docs-section">
            <h3><?php esc_html_e( 'URL placeholders', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <p><?php esc_html_e( 'Use user placeholders inside an HTTP(S) URL. URL-base placeholders expand to a complete site URL and should appear at the start of the template.', 'lmscrafter-user-menu-redirects' ); ?></p>
            <table class="lmsc-v5-docs-table">
                <tbody>
                    <tr><td><code>{{username}}</code></td><td><?php esc_html_e( 'their WordPress username', 'lmscrafter-user-menu-redirects' ); ?></td></tr>
                    <tr><td><code>{{user_slug}}</code></td><td><?php esc_html_e( 'their URL-safe slug (good for author pages)', 'lmscrafter-user-menu-redirects' ); ?></td></tr>
                    <tr><td><code>{{user_id}}</code></td><td><?php esc_html_e( 'their numeric user ID', 'lmscrafter-user-menu-redirects' ); ?></td></tr>
                    <tr><td><code>{{display_name}}</code></td><td><?php esc_html_e( 'their display name', 'lmscrafter-user-menu-redirects' ); ?></td></tr>
                    <tr><td><code>{{home_url}}</code></td><td><?php esc_html_e( 'the complete public home URL', 'lmscrafter-user-menu-redirects' ); ?></td></tr>
                    <tr><td><code>{{site_url}}</code></td><td><?php esc_html_e( 'the complete WordPress installation URL', 'lmscrafter-user-menu-redirects' ); ?></td></tr>
                    <tr><td><code>{{website_url}}</code></td><td><?php esc_html_e( 'a compatibility alias for the complete public home URL', 'lmscrafter-user-menu-redirects' ); ?></td></tr>
                </tbody>
            </table>
            <p><?php esc_html_e( 'Example:', 'lmscrafter-user-menu-redirects' ); ?> <code>{{home_url}}/members/{{user_slug}}/</code></p>
        </section>

        <!-- ── Test ── -->
        <section id="docs-test" class="lmsc-v5-docs-section">
            <h3><?php esc_html_e( 'Test a redirect before going live', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <ol>
                <li><?php
                    /* translators: %1$s: linked plugin screen. */
                    printf( esc_html__( 'Open %1$s.', 'lmscrafter-user-menu-redirects' ),
                        '<a href="' . esc_url( $tools_url ) . '">' . esc_html__( 'Tools → Redirect tester', 'lmscrafter-user-menu-redirects' ) . '</a>' );
                ?></li>
                <li><?php esc_html_e( 'Type a username or email. Pick Login or Logout. Click Run test.', 'lmscrafter-user-menu-redirects' ); ?></li>
                <li><?php esc_html_e( 'The result shows the winning rule or fallback and the full evaluation chain. This is a dry run: nobody is redirected and First Login state is not consumed.', 'lmscrafter-user-menu-redirects' ); ?></li>
            </ol>
        </section>

        <!-- ── Admin access ── -->
        <section id="docs-admin-access" class="lmsc-v5-docs-section">
            <h3><?php esc_html_e( 'Hide admin bar (or block wp-admin) for non-admin users', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <p><?php
                /* translators: %s: Settings Admin access link. */
                printf( esc_html__( 'In %1$s, tick the roles you want to apply each to.', 'lmscrafter-user-menu-redirects' ),
                    '<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Login & Redirects → Settings → Admin access', 'lmscrafter-user-menu-redirects' ) . '</a>' );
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
                /* translators: %s: Tools tab link. */
                printf( esc_html__( 'Open %1$s → click Restore v4 backup. Your old settings come back and the rules created by the migration are removed. Rules you created yourself are kept.', 'lmscrafter-user-menu-redirects' ),
                    '<a href="' . esc_url( $tools_url ) . '">' . esc_html__( 'Tools', 'lmscrafter-user-menu-redirects' ) . '</a>' );
            ?></p>
        </section>

        <!-- ── Support ── -->
        <section id="docs-shortcodes" class="lmsc-v5-docs-section">
            <h3><?php esc_html_e( 'Use login/logout links in page content', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <p><?php esc_html_e( 'Add a Shortcode block and use the smart toggle below. These shortcodes create links, not login forms. Custom labels go between the opening and closing tags; there is no text attribute.', 'lmscrafter-user-menu-redirects' ); ?></p>
            <p><code>[lmsc_rsum_login_logout]Sign In|Sign Out[/lmsc_rsum_login_logout]</code></p>
            <p><code>[lmsc_rsum_login redirect="/my-account/"]Sign In[/lmsc_rsum_login]</code></p>
            <p><?php esc_html_e( 'The smart toggle supports login_redirect, logout_redirect, and class. Individual Login and Logout shortcodes support redirect and class. Register and Profile support class and use the Default navigation URLs.', 'lmscrafter-user-menu-redirects' ); ?></p>
            <p><code>[lmsc_rsum_logout]</code> <code>[lmsc_rsum_register]</code> <code>[lmsc_rsum_profile]</code></p>
        </section>

        <section id="docs-troubleshooting" class="lmsc-v5-docs-section">
            <h3><?php esc_html_e( 'Troubleshoot links and caching', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <ul>
                <li><?php esc_html_e( 'Missing menu item: confirm you saved the menu or Navigation block actually used by the theme header. Use the plugin smart item rather than a static Custom Link.', 'lmscrafter-user-menu-redirects' ); ?></li>
                <li><?php esc_html_e( 'Missing Register or Profile: check Default navigation URLs. Unavailable registration and account destinations are hidden deliberately.', 'lmscrafter-user-menu-redirects' ); ?></li>
                <li><?php esc_html_e( 'Unexpected redirect: check rule order, enabled state, Matches, and the destination for the relevant login or logout direction. Use the redirect tester, then verify a real authentication flow.', 'lmscrafter-user-menu-redirects' ); ?></li>
                <li><?php esc_html_e( 'Old Login link or wrong user: clear the page cache and configure the cache/CDN to bypass authenticated sessions. Do not serve a shared guest page to signed-in users. Compare separate guest and signed-in sessions.', 'lmscrafter-user-menu-redirects' ); ?></li>
                <li><?php esc_html_e( 'Switching plugins: record existing destinations, configure this plugin on staging, and disable overlapping redirect handlers before testing. JSON import supports exports from this plugin, not competitor settings.', 'lmscrafter-user-menu-redirects' ); ?></li>
            </ul>
        </section>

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
            <p><a href="https://wordpress.org/support/plugin/lmscrafter-user-menu-redirects/reviews/#new-post" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Share an honest review on WordPress.org', 'lmscrafter-user-menu-redirects' ); ?></a></p>
            <p><?php esc_html_e( 'Feedback is optional and does not affect support.', 'lmscrafter-user-menu-redirects' ); ?></p>
        </section>

    </article>
</div>
