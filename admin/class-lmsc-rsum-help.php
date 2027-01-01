<?php
/**
 * Help
 *
 * The help topics shown inside the plugin. Every topic has short steps, a
 * reason to use the feature, and a table of every option. Option tables for
 * the login form and the rule types are built from the real lists, so a new
 * option can never be missing here.
 *
 * @package LMSCRSUMRedirection
 * @since   6.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class LMSC_RSUM_Help
 *
 * @since 6.0.0
 */
final class LMSC_RSUM_Help {

    /** @var LMSC_RSUM_Rule_Resolver */
    private LMSC_RSUM_Rule_Resolver $resolver;

    /** @param LMSC_RSUM_Rule_Resolver $resolver Knows every rule type and supported plugin. */
    public function __construct( LMSC_RSUM_Rule_Resolver $resolver ) {
        $this->resolver = $resolver;
    }

    /** Link to one LoginRoute screen. */
    private static function link( string $tab, string $label, array $args = [] ): string {
        return '<a href="' . esc_url( LMSC_RSUM_Settings::url( $tab, $args ) ) . '">' . esc_html( $label ) . '</a>';
    }

    /** Link to another admin page. */
    private static function admin_link( string $path, string $label ): string {
        return '<a href="' . esc_url( admin_url( $path ) ) . '">' . esc_html( $label ) . '</a>';
    }

    /**
     * Every topic, in the order of the list on the left.
     *
     * @return array<string,array{title:string,intro:string,parts:array<int,array<string,mixed>>}>
     */
    public function topics(): array {
        return [
            'start'     => $this->start(),
            'menu'      => $this->menu(),
            'redirects' => $this->redirects(),
            'form'      => $this->form(),
            'elementor' => $this->elementor(),
            'block'     => $this->block(),
            'photo'     => $this->photo(),
            'move'      => $this->move(),
            'access'    => $this->access(),
            'privacy'   => $this->privacy(),
            'tools'     => $this->tools(),
            'plugins'   => $this->plugins(),
            'problems'  => $this->problems(),
        ];
    }

    /** Headings of a table that explains options. */
    private static function option_headings(): array {
        return [ __( 'Option', 'lmscrafter-user-menu-redirects' ), __( 'What it does', 'lmscrafter-user-menu-redirects' ), __( 'Default', 'lmscrafter-user-menu-redirects' ) ];
    }

    private function start(): array {
        return [
            'title' => __( 'Start here', 'lmscrafter-user-menu-redirects' ),
            'intro' => __( 'Four steps give your members a login link, a login page, and the right page after login.', 'lmscrafter-user-menu-redirects' ),
            'parts' => [
                [
                    'steps' => [
                        /* translators: %s: link to the Menu screen. */
                        sprintf( __( 'Open %s, choose your menu, and add the Log In | Log Out link.', 'lmscrafter-user-menu-redirects' ), self::link( 'menu', __( 'Menu', 'lmscrafter-user-menu-redirects' ) ) ),
                        /* translators: %s: link to the Login form screen. */
                        sprintf( __( 'Open %s, pick a design, and select <strong>Create a login page for me</strong>.', 'lmscrafter-user-menu-redirects' ), self::link( 'login-form', __( 'Login form', 'lmscrafter-user-menu-redirects' ) ) ),
                        /* translators: %s: link to the Redirects screen. */
                        sprintf( __( 'Open %s and choose the page everyone opens after login. Add a redirect for a role, course, or membership that needs its own page.', 'lmscrafter-user-menu-redirects' ), self::link( 'rules', __( 'Redirects', 'lmscrafter-user-menu-redirects' ) ) ),
                        __( 'Type a real username under <strong>Try it</strong> on the same screen to see where that person lands.', 'lmscrafter-user-menu-redirects' ),
                    ],
                    'why'   => [
                        __( 'WordPress sends everyone to its dashboard after login, which confuses members. With LoginRoute, each person opens the page they came for.', 'lmscrafter-user-menu-redirects' ),
                        __( 'Example: an online academy sends students to their courses, teachers to grading, and new students to a welcome page once.', 'lmscrafter-user-menu-redirects' ),
                    ],
                ],
                [
                    'heading' => __( 'Where to find things', 'lmscrafter-user-menu-redirects' ),
                    'table'   => [ __( 'Screen', 'lmscrafter-user-menu-redirects' ), __( 'What you do there', 'lmscrafter-user-menu-redirects' ) ],
                    'rows'    => [
                        [ self::link( 'home', __( 'Home', 'lmscrafter-user-menu-redirects' ) ), __( 'See what happens when someone logs in, what is still to set up, and the latest redirects.', 'lmscrafter-user-menu-redirects' ) ],
                        [ self::link( 'rules', __( 'Redirects', 'lmscrafter-user-menu-redirects' ) ), __( 'Choose the page each person opens after login and logout, and test it.', 'lmscrafter-user-menu-redirects' ) ],
                        [ self::link( 'login-form', __( 'Login form', 'lmscrafter-user-menu-redirects' ) ), __( 'Design the login form and put it on your site.', 'lmscrafter-user-menu-redirects' ) ],
                        [ self::link( 'menu', __( 'Menu', 'lmscrafter-user-menu-redirects' ) ), __( 'Add account links to a menu, choose where they open, and style the photo, name, and dropdown.', 'lmscrafter-user-menu-redirects' ) ],
                        [ self::link( 'integrations', __( 'Integrations', 'lmscrafter-user-menu-redirects' ) ), __( 'See the plugins LoginRoute works with, and which ones are active on this site.', 'lmscrafter-user-menu-redirects' ) ],
                        [ self::link( 'settings', __( 'Settings', 'lmscrafter-user-menu-redirects' ) ), __( 'Keep members out of the WordPress backend and decide what is recorded.', 'lmscrafter-user-menu-redirects' ) ],
                        [ self::link( 'tools', __( 'Tools', 'lmscrafter-user-menu-redirects' ) ), __( 'Move from another plugin, read the redirect history, and copy your setup.', 'lmscrafter-user-menu-redirects' ) ],
                    ],
                ],
            ],
        ];
    }

    private function menu(): array {
        $visitors = __( 'Visitors', 'lmscrafter-user-menu-redirects' );
        $members  = __( 'Members', 'lmscrafter-user-menu-redirects' );
        $empty    = __( 'Found for you', 'lmscrafter-user-menu-redirects' );
        $modes    = [
            'all'            => __( 'Nothing is hidden.', 'lmscrafter-user-menu-redirects' ),
            'logged_in'      => __( 'Visitors do not see the link.', 'lmscrafter-user-menu-redirects' ),
            'logged_out'     => __( 'Members do not see the link. Use it for "Join now".', 'lmscrafter-user-menu-redirects' ),
            'roles'          => __( 'Only people with one of the roles you tick see it.', 'lmscrafter-user-menu-redirects' ),
            'capability'     => __( 'Only people who can do one thing in WordPress see it, for example edit_posts.', 'lmscrafter-user-menu-redirects' ),
            'membership'     => __( 'Only people with one of the membership levels you tick see it.', 'lmscrafter-user-menu-redirects' ),
            'device_mobile'  => __( 'The link shows on screens up to 782 pixels wide.', 'lmscrafter-user-menu-redirects' ),
            'device_desktop' => __( 'The link shows on wider screens.', 'lmscrafter-user-menu-redirects' ),
        ];
        $who_rows = [];
        foreach ( LMSC_RSUM_Menu_Visibility::modes() as $mode => $label ) {
            $who_rows[] = [ esc_html( $label ), $modes[ $mode ] ?? '' ];
        }

        return [
            'title' => __( 'Login link in your menu', 'lmscrafter-user-menu-redirects' ),
            'intro' => __( 'One link shows Log In to visitors and Log Out to members. You can also add Register, Profile, a photo, and a name.', 'lmscrafter-user-menu-redirects' ),
            'parts' => [
                [
                    'steps' => [
                        /* translators: %s: link to the Menu screen. */
                        sprintf( __( 'Open %s.', 'lmscrafter-user-menu-redirects' ), self::link( 'menu', __( 'Menu', 'lmscrafter-user-menu-redirects' ) ) ),
                        __( 'Tick the links you want and choose the menu.', 'lmscrafter-user-menu-redirects' ),
                        __( 'Select <strong>Add links to this menu</strong>.', 'lmscrafter-user-menu-redirects' ),
                        /* translators: 1: link to the classic menu editor, 2: link to the Site Editor. */
                        sprintf( __( 'To move a link or change its words, open it in %1$s, or in %2$s with a block theme.', 'lmscrafter-user-menu-redirects' ), self::admin_link( 'nav-menus.php', __( 'Appearance > Menus', 'lmscrafter-user-menu-redirects' ) ), self::admin_link( 'site-editor.php?path=/navigation', __( 'Appearance > Editor > Navigation', 'lmscrafter-user-menu-redirects' ) ) ),
                    ],
                    'why'   => [
                        __( 'Without it, members look for a way in and a way out. A Log Out link that is still there after logging out looks broken.', 'lmscrafter-user-menu-redirects' ),
                        __( 'Example: a membership site shows Log In and Join to visitors, and a photo with an account dropdown to members.', 'lmscrafter-user-menu-redirects' ),
                    ],
                ],
                [
                    'heading' => __( 'Links you can add', 'lmscrafter-user-menu-redirects' ),
                    'table'   => [ __( 'Link', 'lmscrafter-user-menu-redirects' ), __( 'Who sees it', 'lmscrafter-user-menu-redirects' ), __( 'What it opens', 'lmscrafter-user-menu-redirects' ) ],
                    'rows'    => [
                        [ __( 'Log In | Log Out', 'lmscrafter-user-menu-redirects' ), __( 'Everyone. The words change with the person.', 'lmscrafter-user-menu-redirects' ), __( 'The login page, or logs the member out', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Log In', 'lmscrafter-user-menu-redirects' ), $visitors, __( 'The login page', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Log Out', 'lmscrafter-user-menu-redirects' ), $members, __( 'Logs out, then follows your redirects', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Register', 'lmscrafter-user-menu-redirects' ), __( 'Visitors, while your site accepts new accounts', 'lmscrafter-user-menu-redirects' ), __( 'The register page', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Profile', 'lmscrafter-user-menu-redirects' ), $members, __( 'The account page', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'User Avatar', 'lmscrafter-user-menu-redirects' ), $members, __( 'The account page, or the account dropdown', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Username', 'lmscrafter-user-menu-redirects' ), $members, __( 'The account page', 'lmscrafter-user-menu-redirects' ) ],
                    ],
                ],
                [
                    'heading' => __( 'Every option: where the links open', 'lmscrafter-user-menu-redirects' ),
                    'table'   => self::option_headings(),
                    'rows'    => [
                        [ __( 'Login page', 'lmscrafter-user-menu-redirects' ), __( 'The page behind Log In. Empty uses the WordPress login page. "Create a login page for me" fills it in.', 'lmscrafter-user-menu-redirects' ), __( 'WordPress login page', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Register page', 'lmscrafter-user-menu-redirects' ), __( 'The page behind Register. Empty uses WordPress registration. The link is hidden while registration is off and no page is set.', 'lmscrafter-user-menu-redirects' ), __( 'WordPress registration', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Account page', 'lmscrafter-user-menu-redirects' ), __( 'The page behind Profile, the photo, and the name. Empty looks for BuddyPress, bbPress, WooCommerce, MemberPress, or LifterLMS. Without one, those links are hidden.', 'lmscrafter-user-menu-redirects' ), $empty ],
                        [ __( 'Hide account links on phones', 'lmscrafter-user-menu-redirects' ), __( 'When on, every LoginRoute link disappears on screens up to 782 pixels wide. Use it when your phone menu already has a login button.', 'lmscrafter-user-menu-redirects' ), __( 'Off', 'lmscrafter-user-menu-redirects' ) ],
                    ],
                ],
                [
                    'heading' => __( 'Icons and who can see a link', 'lmscrafter-user-menu-redirects' ),
                    'text'    => [ __( 'These two settings work for every link in your menu, not only for LoginRoute links. In Appearance > Menus, open the link. In a block theme, select the link in the navigation and use the LoginRoute panel on the right.', 'lmscrafter-user-menu-redirects' ) ],
                    'table'   => [ __( 'Who can see this item', 'lmscrafter-user-menu-redirects' ), __( 'What happens', 'lmscrafter-user-menu-redirects' ) ],
                    'rows'    => $who_rows,
                ],
                [
                    'heading' => __( 'Links inside pages and posts', 'lmscrafter-user-menu-redirects' ),
                    'text'    => [ __( 'Paste one of these into a Shortcode block. The words between the tags are the link text. Every one accepts class="" for your own styles.', 'lmscrafter-user-menu-redirects' ) ],
                    'table'   => [ __( 'Shortcode', 'lmscrafter-user-menu-redirects' ), __( 'What it shows', 'lmscrafter-user-menu-redirects' ) ],
                    'class'   => 'is-code',
                    'rows'    => [
                        [ '<code>[lmsc_rsum_login_logout]Sign in|Sign out[/lmsc_rsum_login_logout]</code>', __( 'A login or logout link. Add login_redirect="/courses/" or logout_redirect="/goodbye/" to open a page afterwards when no rule matches.', 'lmscrafter-user-menu-redirects' ) ],
                        [ '<code>[lmsc_rsum_login redirect="/courses/"]Sign in[/lmsc_rsum_login]</code>', __( 'A login link for visitors. redirect is optional.', 'lmscrafter-user-menu-redirects' ) ],
                        [ '<code>[lmsc_rsum_logout]Sign out[/lmsc_rsum_logout]</code>', __( 'A logout link for members. redirect is optional.', 'lmscrafter-user-menu-redirects' ) ],
                        [ '<code>[lmsc_rsum_register]Join[/lmsc_rsum_register]</code>', __( 'A registration link for visitors.', 'lmscrafter-user-menu-redirects' ) ],
                        [ '<code>[lmsc_rsum_profile]My account[/lmsc_rsum_profile]</code>', __( 'An account link for members.', 'lmscrafter-user-menu-redirects' ) ],
                    ],
                ],
            ],
        ];
    }

    private function redirects(): array {
        $conditions = [];
        foreach ( $this->resolver->get_types() as $type ) {
            if ( empty( $type['is_bridge'] ) ) {
                $conditions[] = [ esc_html( $type['label'] ), (string) ( $type['condition_help'] ?? '' ) ];
            }
        }
        return [
            'title' => __( 'Redirects', 'lmscrafter-user-menu-redirects' ),
            'intro' => __( 'Send each role, person, course, membership, or buyer to their own page after login and logout.', 'lmscrafter-user-menu-redirects' ),
            'parts' => [
                [
                    'steps' => [
                        /* translators: %s: link to the new redirect form. */
                        sprintf( __( 'Select %s.', 'lmscrafter-user-menu-redirects' ), self::link( 'rules', __( 'Add redirect', 'lmscrafter-user-menu-redirects' ), [ 'action' => 'add' ] ) ),
                        __( 'Choose who it is for, such as a role, a course, a membership, or a product they bought.', 'lmscrafter-user-menu-redirects' ),
                        __( 'Choose the page to open after login, after logout, or both. Type a page name and pick it from the list.', 'lmscrafter-user-menu-redirects' ),
                        __( 'Save. Drag the redirect by its handle if it must run before another one.', 'lmscrafter-user-menu-redirects' ),
                        __( 'Type a real username under <strong>Try it</strong> to see the page and the reason.', 'lmscrafter-user-menu-redirects' ),
                    ],
                    'why'   => [
                        __( 'People reach what they paid for in one step, and ask for help less often.', 'lmscrafter-user-menu-redirects' ),
                        __( 'Example: a shop that sells a course sends buyers of "Web Design Workbook" to that course, VIP members to their lounge, and everyone else to My account.', 'lmscrafter-user-menu-redirects' ),
                    ],
                ],
                [
                    'heading' => __( 'How the page is chosen', 'lmscrafter-user-menu-redirects' ),
                    'text'    => [
                        __( 'Rules are checked from the top, and the first match decides. Put narrow rules, such as one person or one course, above broad ones, such as a role. When a matching rule has no page for login or logout, the next match decides, and then "Everyone else".', 'lmscrafter-user-menu-redirects' ),
                        __( 'Someone who logs in while paying stays at the checkout, so the order is not interrupted.', 'lmscrafter-user-menu-redirects' ),
                    ],
                    'class'   => 'has-address',
                    'table'   => [ __( 'Goal', 'lmscrafter-user-menu-redirects' ), __( 'Who is it for?', 'lmscrafter-user-menu-redirects' ), __( 'After login, open', 'lmscrafter-user-menu-redirects' ) ],
                    'rows'    => [
                        [ __( 'Students land on their courses', 'lmscrafter-user-menu-redirects' ), __( 'User Role: Subscriber', 'lmscrafter-user-menu-redirects' ), '/courses/' ],
                        [ __( 'Buyers open what they bought', 'lmscrafter-user-menu-redirects' ), __( 'WooCommerce: Product Purchased', 'lmscrafter-user-menu-redirects' ), '/course/welcome/' ],
                        [ __( 'New members see a welcome page once', 'lmscrafter-user-menu-redirects' ), __( 'First Login Only', 'lmscrafter-user-menu-redirects' ), '/welcome/' ],
                        [ __( 'Each member opens their own profile', 'lmscrafter-user-menu-redirects' ), __( 'Always', 'lmscrafter-user-menu-redirects' ), '/members/{{user_slug}}/' ],
                    ],
                ],
                [
                    'heading' => __( 'Every option: one redirect', 'lmscrafter-user-menu-redirects' ),
                    'table'   => self::option_headings(),
                    'rows'    => [
                        [ __( 'Who is it for?', 'lmscrafter-user-menu-redirects' ), __( 'The kind of person. Choices for a plugin appear while that plugin is active. The next table lists them all.', 'lmscrafter-user-menu-redirects' ), __( 'Nothing chosen', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'After login, open', 'lmscrafter-user-menu-redirects' ), __( 'The page they see after login. Empty leaves login to the next matching rule.', 'lmscrafter-user-menu-redirects' ), __( 'Empty', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'After logout, open', 'lmscrafter-user-menu-redirects' ), __( 'The page they see after logout. Empty leaves logout to the next matching rule.', 'lmscrafter-user-menu-redirects' ), __( 'Empty', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Use this redirect', 'lmscrafter-user-menu-redirects' ), __( 'When off, the redirect stays in your list but does nothing.', 'lmscrafter-user-menu-redirects' ), __( 'On', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Order', 'lmscrafter-user-menu-redirects' ), __( 'Drag the handle, or select it and press the up or down arrow key. A new redirect goes to the end, before an "Always" rule.', 'lmscrafter-user-menu-redirects' ), __( 'Last', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Select several', 'lmscrafter-user-menu-redirects' ), __( 'Shows checkboxes, so you can turn rules on or off or delete them together.', 'lmscrafter-user-menu-redirects' ), __( 'Hidden', 'lmscrafter-user-menu-redirects' ) ],
                    ],
                ],
                [
                    'heading' => __( 'Who a redirect can be for', 'lmscrafter-user-menu-redirects' ),
                    'table'   => [ __( 'Choice', 'lmscrafter-user-menu-redirects' ), __( 'When it matches', 'lmscrafter-user-menu-redirects' ) ],
                    'rows'    => $conditions,
                ],
                [
                    'heading' => __( 'Every option: everyone else', 'lmscrafter-user-menu-redirects' ),
                    'table'   => self::option_headings(),
                    'rows'    => [
                        [ __( 'After login', 'lmscrafter-user-menu-redirects' ), __( 'Home page; a specific page; the page they came from; or WordPress default, which is the dashboard. Someone who was asked to log in to open a page always returns to that page.', 'lmscrafter-user-menu-redirects' ), __( 'Home page', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'First login', 'lmscrafter-user-menu-redirects' ), __( 'A page each person sees once, the first time they log in. A matching rule goes first.', 'lmscrafter-user-menu-redirects' ), __( 'No welcome page', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'After logout', 'lmscrafter-user-menu-redirects' ), __( 'Home page; login page; a specific page; or WordPress default, which is the WordPress login page.', 'lmscrafter-user-menu-redirects' ), __( 'Home page', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'After registration', 'lmscrafter-user-menu-redirects' ), __( 'The page people see after they create an account on the WordPress registration page.', 'lmscrafter-user-menu-redirects' ), __( 'WordPress default', 'lmscrafter-user-menu-redirects' ) ],
                    ],
                ],
                [
                    'heading' => __( 'Use a member\'s name in an address', 'lmscrafter-user-menu-redirects' ),
                    'text'    => [ __( 'Put a tag in any address, and it is replaced with the details of the person who logs in.', 'lmscrafter-user-menu-redirects' ) ],
                    'table'   => [ __( 'Tag', 'lmscrafter-user-menu-redirects' ), __( 'Replaced with', 'lmscrafter-user-menu-redirects' ) ],
                    'rows'    => [
                        [ '<code>{{username}}</code>', __( 'The WordPress username', 'lmscrafter-user-menu-redirects' ) ],
                        [ '<code>{{user_slug}}</code>', __( 'The web address version of the username', 'lmscrafter-user-menu-redirects' ) ],
                        [ '<code>{{user_id}}</code>', __( 'The user ID number', 'lmscrafter-user-menu-redirects' ) ],
                        [ '<code>{{display_name}}</code>', __( 'The display name', 'lmscrafter-user-menu-redirects' ) ],
                        [ '<code>{{home_url}}</code>', __( 'The address of this site', 'lmscrafter-user-menu-redirects' ) ],
                        [ '<code>{{site_url}}</code>', __( 'The address of the WordPress installation', 'lmscrafter-user-menu-redirects' ) ],
                    ],
                ],
            ],
        ];
    }

    /** One table per tab of the designer, from the form's own option list. */
    private function form_option_parts(): array {
        $designs = LMSC_RSUM_Login_Form::designs();
        $groups  = [
            'words'   => __( 'Every option: Words', 'lmscrafter-user-menu-redirects' ),
            'style'   => __( 'Every option: Style', 'lmscrafter-user-menu-redirects' ),
            'options' => __( 'Every option: Options', 'lmscrafter-user-menu-redirects' ),
        ];
        $parts   = [];
        foreach ( $groups as $group => $heading ) {
            $rows = [];
            foreach ( wp_list_filter( LMSC_RSUM_Login_Form::fields(), [ 'group' => $group ] ) as $field ) {
                $text = $field['help'];
                if ( ! empty( $field['designs'] ) ) {
                    /* translators: %s: names of form designs. */
                    $text .= ' ' . sprintf( __( 'Only in: %s.', 'lmscrafter-user-menu-redirects' ), implode( ', ', wp_list_pluck( array_intersect_key( $designs, array_flip( $field['designs'] ) ), 'label' ) ) );
                } elseif ( ! empty( $field['not_designs'] ) ) {
                    /* translators: %s: names of form designs. */
                    $text .= ' ' . sprintf( __( 'Not in: %s.', 'lmscrafter-user-menu-redirects' ), implode( ', ', wp_list_pluck( array_intersect_key( $designs, array_flip( $field['not_designs'] ) ), 'label' ) ) );
                }
                $rows[] = [ esc_html( $field['label'] ), $text, $this->describe_form_default( $field ) ];
            }
            $parts[] = [
                'heading' => $heading,
                'table'   => [ __( 'Option', 'lmscrafter-user-menu-redirects' ), __( 'What it does', 'lmscrafter-user-menu-redirects' ), __( 'Default in Card', 'lmscrafter-user-menu-redirects' ) ],
                'rows'    => $rows,
            ];
        }
        return $parts;
    }

    /** Default of one form option in words. */
    private function describe_form_default( array $field ): string {
        $default = $field['default'];
        if ( 'toggle' === $field['type'] ) {
            return $default ? __( 'On', 'lmscrafter-user-menu-redirects' ) : __( 'Off', 'lmscrafter-user-menu-redirects' );
        }
        if ( 'select' === $field['type'] ) {
            return $field['options'][ $default ];
        }
        return '' === $default ? __( 'Empty', 'lmscrafter-user-menu-redirects' ) : $default . ( isset( $field['unit'] ) ? ' ' . $field['unit'] : '' );
    }

    private function form(): array {
        $designs = [];
        foreach ( LMSC_RSUM_Login_Form::designs() as $name => $design ) {
            $designs[] = [ esc_html( $design['label'] ), $design['text'], '<code>design="' . esc_html( $name ) . '"</code>' ];
        }
        return [
            'title' => __( 'Login form', 'lmscrafter-user-menu-redirects' ),
            'intro' => __( 'Put a login form in your own design on any page. Choose from 10 designs and change every word, color, and size.', 'lmscrafter-user-menu-redirects' ),
            'parts' => array_merge(
                [
                    [
                        'steps' => [
                            /* translators: %s: link to the Login form screen. */
                            sprintf( __( 'Open %s and choose a design. The arrows go to the next one.', 'lmscrafter-user-menu-redirects' ), self::link( 'login-form', __( 'Login form', 'lmscrafter-user-menu-redirects' ) ) ),
                            __( 'Write your own words under <strong>Words</strong>, and set your logo, picture, and colors under <strong>Style</strong>. The preview shows the form in your own theme.', 'lmscrafter-user-menu-redirects' ),
                            __( 'Check the form under <strong>Phone</strong>, then select <strong>Save design</strong>.', 'lmscrafter-user-menu-redirects' ),
                            __( 'Select <strong>Create a login page for me</strong>. Your login link opens the new page from now on.', 'lmscrafter-user-menu-redirects' ),
                        ],
                        'why'   => [
                            __( 'You design the form once, here. Every LoginRoute form on your site uses that design, and you can still change a single form in Elementor, the block editor, or its shortcode.', 'lmscrafter-user-menu-redirects' ),
                            __( 'Members log in on a page that looks like your site, not like WordPress. A wrong password brings them back to the same page with a clear message.', 'lmscrafter-user-menu-redirects' ),
                            __( 'Example: a school puts the Split design on its login page, with a photo of its campus on the left.', 'lmscrafter-user-menu-redirects' ),
                        ],
                    ],
                    [
                        'heading' => __( 'The 10 designs', 'lmscrafter-user-menu-redirects' ),
                        'text'    => [ __( 'Your words, button color, logo, and picture move along when you switch. Other colors and sizes start fresh, because they belong to a design.', 'lmscrafter-user-menu-redirects' ) ],
                        'table'   => [ __( 'Design', 'lmscrafter-user-menu-redirects' ), __( 'How it looks', 'lmscrafter-user-menu-redirects' ), __( 'In the shortcode', 'lmscrafter-user-menu-redirects' ) ],
                        'rows'    => $designs,
                    ],
                ],
                $this->form_option_parts(),
                [
                    [
                        'heading' => __( 'Use the shortcode', 'lmscrafter-user-menu-redirects' ),
                        'text'    => [
                            __( '<code>[loginroute_form]</code> shows your saved design. In Divi, paste it into a Text or Code module. Every other builder, widget, or popup that accepts shortcodes works too. Add any option to change one form only, for example:', 'lmscrafter-user-menu-redirects' ),
                            '<code>[loginroute_form design="dark" title="Members" accent="#0c7a6b" show_register="no" redirect="/courses/"]</code>',
                            /* translators: %s: list of option names. */
                            sprintf( __( 'Options: %s.', 'lmscrafter-user-menu-redirects' ), '<code>' . implode( '</code> <code>', array_keys( LMSC_RSUM_Login_Form::fields() ) ) . '</code>' ),
                        ],
                    ],
                ]
            ),
        ];
    }

    private function elementor(): array {
        $on_page = __( 'Your saved design', 'lmscrafter-user-menu-redirects' );
        return [
            'title' => __( 'Login form in Elementor', 'lmscrafter-user-menu-redirects' ),
            'intro' => __( 'Put a login form on any Elementor page and style every part of it.', 'lmscrafter-user-menu-redirects' ),
            'parts' => [
                [
                    'steps' => [
                        __( 'Open your page with Elementor.', 'lmscrafter-user-menu-redirects' ),
                        __( 'Search for <strong>LoginRoute Login Form</strong> and drag it onto the page.', 'lmscrafter-user-menu-redirects' ),
                        __( 'Under <strong>Content</strong>, choose a design and write your own words.', 'lmscrafter-user-menu-redirects' ),
                        __( 'Under <strong>Style</strong>, set colors, fonts, corners, and spacing. Sizes can differ per device.', 'lmscrafter-user-menu-redirects' ),
                        /* translators: %s: link to the Menu screen. */
                        sprintf( __( 'Select <strong>Publish</strong>. To use the page as your login page, choose it under %s > Login page.', 'lmscrafter-user-menu-redirects' ), self::link( 'menu', __( 'Menu', 'lmscrafter-user-menu-redirects' ) ) ),
                    ],
                    'why'   => [
                        __( 'Members log in on a page you designed yourself, and the form follows your redirects. It can sit beside any other widget.', 'lmscrafter-user-menu-redirects' ),
                        __( 'Example: a course site puts the form next to the course details. Each student then opens their own course.', 'lmscrafter-user-menu-redirects' ),
                    ],
                ],
                [
                    'heading' => __( 'Every option', 'lmscrafter-user-menu-redirects' ),
                    'text'    => [
                        /* translators: %s: link to the Login form topic. */
                        sprintf( __( 'The widget has every option of the login form, explained in %s. An option you leave alone follows your saved design, so one change there updates every form. These belong to Elementor only:', 'lmscrafter-user-menu-redirects' ), self::link( 'docs', __( 'Login form', 'lmscrafter-user-menu-redirects' ), [ 'topic' => 'form' ] ) ),
                    ],
                    'table'   => self::option_headings(),
                    'rows'    => [
                        [ __( 'Border and box shadow', 'lmscrafter-user-menu-redirects' ), __( 'Any border and shadow for the box, in place of the three ready shadows.', 'lmscrafter-user-menu-redirects' ), $on_page ],
                        [ __( 'Heading, text, label, field, button, and link font', 'lmscrafter-user-menu-redirects' ), __( 'Font, size, weight, and spacing of each part. Global fonts work.', 'lmscrafter-user-menu-redirects' ), __( 'The fonts of your theme', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Border of the active field', 'lmscrafter-user-menu-redirects' ), __( 'The line around the field someone is typing in.', 'lmscrafter-user-menu-redirects' ), __( 'The button color', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Button under the mouse', 'lmscrafter-user-menu-redirects' ), __( 'Color of the button and its text while the mouse is on it.', 'lmscrafter-user-menu-redirects' ), __( 'A little darker', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Yes, No, As in the design', 'lmscrafter-user-menu-redirects' ), __( 'Every on/off option has a third choice that keeps what the design does.', 'lmscrafter-user-menu-redirects' ), __( 'As in the design', 'lmscrafter-user-menu-redirects' ) ],
                    ],
                ],
            ],
        ];
    }

    private function block(): array {
        return [
            'title' => __( 'Login form in Gutenberg, Astra and Spectra', 'lmscrafter-user-menu-redirects' ),
            'intro' => __( 'Astra and Spectra use the WordPress block editor, so one block works in all of them.', 'lmscrafter-user-menu-redirects' ),
            'parts' => [
                [
                    'steps' => [
                        __( 'Open your page in the block editor.', 'lmscrafter-user-menu-redirects' ),
                        __( 'Type <strong>/login form</strong> on an empty line, or select <strong>+</strong> and search for Login Form.', 'lmscrafter-user-menu-redirects' ),
                        __( 'Choose a design on the right. Open Words, Colors, Sizes and positions, or Options to change this form.', 'lmscrafter-user-menu-redirects' ),
                        __( 'To place it in a Spectra or Kadence column, add the block inside that column.', 'lmscrafter-user-menu-redirects' ),
                        __( 'Publish the page.', 'lmscrafter-user-menu-redirects' ),
                    ],
                    'why'   => [
                        __( 'You see the real form while you edit, in your own theme, without a page builder.', 'lmscrafter-user-menu-redirects' ),
                        __( 'Example: put the One line design at the top of a course page, so students log in without leaving it. They return to the same page when no redirect matches and you set that page under Options.', 'lmscrafter-user-menu-redirects' ),
                    ],
                ],
                [
                    'heading' => __( 'Every option', 'lmscrafter-user-menu-redirects' ),
                    'text'    => [
                        /* translators: %s: link to the Login form topic. */
                        sprintf( __( 'The block has the same options as the designer, explained in %s. These belong to the block only:', 'lmscrafter-user-menu-redirects' ), self::link( 'docs', __( 'Login form', 'lmscrafter-user-menu-redirects' ), [ 'topic' => 'form' ] ) ),
                    ],
                    'table'   => self::option_headings(),
                    'rows'    => [
                        [ __( 'Use my saved design', 'lmscrafter-user-menu-redirects' ), __( 'Appears after you change something. It removes the changes of this form, so it follows your saved design again.', 'lmscrafter-user-menu-redirects' ), __( 'Following the saved design', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Wide width and full width', 'lmscrafter-user-menu-redirects' ), __( 'Gives the form more room in themes that support it. Raise Width as well.', 'lmscrafter-user-menu-redirects' ), __( 'Content width', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Margin', 'lmscrafter-user-menu-redirects' ), __( 'Space above and below the form, under Dimensions.', 'lmscrafter-user-menu-redirects' ), __( 'Your theme', 'lmscrafter-user-menu-redirects' ) ],
                    ],
                ],
            ],
        ];
    }

    private function photo(): array {
        $off = __( 'Off', 'lmscrafter-user-menu-redirects' );
        return [
            'title' => __( 'Photo and account dropdown', 'lmscrafter-user-menu-redirects' ),
            'intro' => __( 'Show members their own photo and name in the menu, with a dropdown for the pages they use most.', 'lmscrafter-user-menu-redirects' ),
            'parts' => [
                [
                    'steps' => [
                        /* translators: %s: link to the Menu screen. */
                        sprintf( __( 'Open %s, tick <strong>User Avatar</strong>, and add it to your menu.', 'lmscrafter-user-menu-redirects' ), self::link( 'menu', __( 'Menu', 'lmscrafter-user-menu-redirects' ) ) ),
                        __( 'Under <strong>Photo</strong>, choose a ready style or set the shape, size, and border yourself.', 'lmscrafter-user-menu-redirects' ),
                        __( 'Turn on <strong>Open a dropdown from the photo</strong> and list your links.', 'lmscrafter-user-menu-redirects' ),
                        __( 'Look at the preview at the top, then save.', 'lmscrafter-user-menu-redirects' ),
                    ],
                    'why'   => [
                        __( 'Members see at a glance that they are logged in, and reach their courses, orders, and profile from any page.', 'lmscrafter-user-menu-redirects' ),
                        __( 'Example: My courses, My orders, and Log out for everyone, and Dashboard only for people who write posts.', 'lmscrafter-user-menu-redirects' ),
                    ],
                ],
                [
                    'heading' => __( 'Every option: photo', 'lmscrafter-user-menu-redirects' ),
                    'table'   => self::option_headings(),
                    'rows'    => [
                        [ __( 'Show the User Avatar item', 'lmscrafter-user-menu-redirects' ), __( 'When off, the photo disappears from every menu.', 'lmscrafter-user-menu-redirects' ), __( 'On', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Ready style', 'lmscrafter-user-menu-redirects' ), __( 'Fills in the options below it: Community, Minimal, Bold ring, Two-color ring, or Hexagon. Nothing changes on your site until you save.', 'lmscrafter-user-menu-redirects' ), __( 'None', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Shape and size', 'lmscrafter-user-menu-redirects' ), __( 'Circle, rounded, square, or hexagon, from 24 to 96 pixels.', 'lmscrafter-user-menu-redirects' ), __( 'Circle, 32 px', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Border', 'lmscrafter-user-menu-redirects' ), __( 'No border, one color, or two colors that blend in the direction you choose. Up to 6 pixels wide.', 'lmscrafter-user-menu-redirects' ), __( 'White, 2 px', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Under the mouse', 'lmscrafter-user-menu-redirects' ), __( 'The photo grows, lifts, glows, or tilts while the mouse is on it.', 'lmscrafter-user-menu-redirects' ), __( 'Nothing happens', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Soft shadow', 'lmscrafter-user-menu-redirects' ), __( 'A gentle shadow that lifts the photo off the page.', 'lmscrafter-user-menu-redirects' ), $off ],
                        [ __( 'Outer glow', 'lmscrafter-user-menu-redirects' ), __( 'A glow in the border color.', 'lmscrafter-user-menu-redirects' ), $off ],
                        [ __( 'Signed-in dot', 'lmscrafter-user-menu-redirects' ), __( 'A small dot on the photo, in your color. It tells people they are logged in. It does not show who else is online.', 'lmscrafter-user-menu-redirects' ), __( 'Hide', 'lmscrafter-user-menu-redirects' ) ],
                    ],
                ],
                [
                    'heading' => __( 'Every option: name', 'lmscrafter-user-menu-redirects' ),
                    'table'   => self::option_headings(),
                    'rows'    => [
                        [ __( 'Show the name beside the photo', 'lmscrafter-user-menu-redirects' ), __( 'When on, the name sits next to the photo. The Username item always shows the name.', 'lmscrafter-user-menu-redirects' ), $off ],
                        [ __( 'Which name', 'lmscrafter-user-menu-redirects' ), __( 'Display name, first name, nickname, or username.', 'lmscrafter-user-menu-redirects' ), __( 'Display name', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Text before it', 'lmscrafter-user-menu-redirects' ), __( 'For example "Hi,".', 'lmscrafter-user-menu-redirects' ), __( 'Empty', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Letters', 'lmscrafter-user-menu-redirects' ), __( 'How bold the name is, and its color. An empty color follows your theme.', 'lmscrafter-user-menu-redirects' ), __( 'Medium, theme color', 'lmscrafter-user-menu-redirects' ) ],
                    ],
                ],
                [
                    'heading' => __( 'Every option: account dropdown', 'lmscrafter-user-menu-redirects' ),
                    'table'   => self::option_headings(),
                    'rows'    => [
                        [ __( 'Open a dropdown from the photo', 'lmscrafter-user-menu-redirects' ), __( 'When on, the photo opens a small menu with the member\'s name, email, and your links. When off, the photo links to the account page.', 'lmscrafter-user-menu-redirects' ), $off ],
                        [ __( 'Link text', 'lmscrafter-user-menu-redirects' ), __( 'The words people see. A link without text is not saved.', 'lmscrafter-user-menu-redirects' ), __( 'Dashboard, My Profile, Log Out', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Opens', 'lmscrafter-user-menu-redirects' ), __( 'The account page, the WordPress dashboard, a logout, or any page or URL.', 'lmscrafter-user-menu-redirects' ), __( 'A page or URL', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Who sees it', 'lmscrafter-user-menu-redirects' ), __( 'All members, people who can write posts, or one role. Everyone else does not see the link.', 'lmscrafter-user-menu-redirects' ), __( 'All members', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Icon', 'lmscrafter-user-menu-redirects' ), __( 'One of 20 icons in front of the words.', 'lmscrafter-user-menu-redirects' ), __( 'No icon', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Order', 'lmscrafter-user-menu-redirects' ), __( 'The arrow moves a link up.', 'lmscrafter-user-menu-redirects' ), __( 'As added', 'lmscrafter-user-menu-redirects' ) ],
                    ],
                ],
            ],
        ];
    }

    private function move(): array {
        return [
            'title' => __( 'Move from LoginPress or LoginWP', 'lmscrafter-user-menu-redirects' ),
            'intro' => __( 'Bring your redirects over in a minute. LoginWP was called Peter\'s Login Redirect before.', 'lmscrafter-user-menu-redirects' ),
            'parts' => [
                [
                    'steps' => [
                        /* translators: %s: link to the Tools screen. */
                        sprintf( __( 'Open %s. LoginRoute looks for saved redirects by itself. It also finds them when the other plugin is switched off but not deleted.', 'lmscrafter-user-menu-redirects' ), self::link( 'tools', __( 'Tools', 'lmscrafter-user-menu-redirects' ) ) ),
                        __( 'Choose LoginWP or LoginPress under <strong>From</strong>.', 'lmscrafter-user-menu-redirects' ),
                        __( 'Read the list. Untick what you do not want.', 'lmscrafter-user-menu-redirects' ),
                        __( 'Keep <strong>Turn off</strong> ticked, so two plugins do not redirect at the same time, and select <strong>Import selected</strong>.', 'lmscrafter-user-menu-redirects' ),
                        /* translators: %s: link to the Redirects screen. */
                        sprintf( __( 'Test a few real usernames under %s > Try it. If something is wrong, select <strong>Undo import</strong>.', 'lmscrafter-user-menu-redirects' ), self::link( 'rules', __( 'Redirects', 'lmscrafter-user-menu-redirects' ) ) ),
                    ],
                    'why'   => [
                        __( 'You do not have to copy addresses by hand, and no member lands on a wrong page while you switch.', 'lmscrafter-user-menu-redirects' ),
                        __( 'Example: a shop with 30 role and customer redirects in LoginWP checks the list, imports it, and adds course redirects that LoginWP had no place for.', 'lmscrafter-user-menu-redirects' ),
                    ],
                ],
                [
                    'heading' => __( 'What comes over', 'lmscrafter-user-menu-redirects' ),
                    'table'   => [ __( 'In the other plugin', 'lmscrafter-user-menu-redirects' ), __( 'In LoginRoute', 'lmscrafter-user-menu-redirects' ) ],
                    'rows'    => [
                        [ __( 'LoginWP: username, role, and capability', 'lmscrafter-user-menu-redirects' ), __( 'One redirect each, in the same order. People come first, because LoginWP checks them first. A rule that was off stays off.', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'LoginWP: all other users', 'lmscrafter-user-menu-redirects' ), __( 'After login and After logout under Everyone else.', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'LoginWP: after registration', 'lmscrafter-user-menu-redirects' ), __( 'After registration under Everyone else.', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'LoginWP: tags such as {{username}} and {{website_url}}', 'lmscrafter-user-menu-redirects' ), __( 'The matching LoginRoute tag.', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'LoginPress: redirects per person, role, LearnDash group, and LifterLMS course', 'lmscrafter-user-menu-redirects' ), __( 'One redirect each.', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'LoginPress: logo, background picture, and colors of the login page', 'lmscrafter-user-menu-redirects' ), __( 'Your login form design.', 'lmscrafter-user-menu-redirects' ) ],
                    ],
                ],
                [
                    'heading' => __( 'What the results mean', 'lmscrafter-user-menu-redirects' ),
                    'table'   => [ __( 'Result', 'lmscrafter-user-menu-redirects' ), __( 'What happens', 'lmscrafter-user-menu-redirects' ) ],
                    'rows'    => [
                        [ __( 'New', 'lmscrafter-user-menu-redirects' ), __( 'Ticked for you. It is added when you import.', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'You have this already', 'lmscrafter-user-menu-redirects' ), __( 'The same redirect exists, so nothing is added twice.', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Yours is different', 'lmscrafter-user-menu-redirects' ), __( 'You already send the same people somewhere else. Yours stays unless you tick it.', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Cannot be copied', 'lmscrafter-user-menu-redirects' ), __( 'LoginRoute has no exact match. The reason is next to it, and the other plugin keeps its rule.', 'lmscrafter-user-menu-redirects' ) ],
                    ],
                ],
                [
                    'heading' => __( 'Every option', 'lmscrafter-user-menu-redirects' ),
                    'table'   => self::option_headings(),
                    'rows'    => [
                        [ __( 'From', 'lmscrafter-user-menu-redirects' ), __( 'The plugin to read. The number shows how much was found.', 'lmscrafter-user-menu-redirects' ), __( 'The plugin with saved redirects', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Turn off afterwards', 'lmscrafter-user-menu-redirects' ), __( 'Switches the other plugin off after the import. Nothing in it is deleted. LoginPress also styles the WordPress login page, so it stays on unless you tick this.', 'lmscrafter-user-menu-redirects' ), __( 'On for LoginWP, off for LoginPress', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Undo import', 'lmscrafter-user-menu-redirects' ), __( 'Removes what came over, brings back what was replaced, and turns the other plugin on again if the import turned it off. Changes you made afterwards stay.', 'lmscrafter-user-menu-redirects' ), __( 'Available after an import', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Keep it', 'lmscrafter-user-menu-redirects' ), __( 'Hides the message about the import. You can no longer undo it.', 'lmscrafter-user-menu-redirects' ), __( 'Available after an import', 'lmscrafter-user-menu-redirects' ) ],
                    ],
                ],
            ],
        ];
    }

    private function access(): array {
        $off = __( 'Off', 'lmscrafter-user-menu-redirects' );
        return [
            'title' => __( 'Backend access', 'lmscrafter-user-menu-redirects' ),
            'intro' => __( 'Keep members on your site and out of the WordPress backend.', 'lmscrafter-user-menu-redirects' ),
            'parts' => [
                [
                    'steps' => [
                        /* translators: %s: link to the Settings screen. */
                        sprintf( __( 'Open %s.', 'lmscrafter-user-menu-redirects' ), self::link( 'settings', __( 'Settings', 'lmscrafter-user-menu-redirects' ) ) ),
                        __( 'Turn on <strong>Hide the black toolbar</strong> and tick the roles, for example Subscriber and Customer.', 'lmscrafter-user-menu-redirects' ),
                        __( 'Turn on <strong>Block /wp-admin/</strong>, tick the roles, and choose the page they see instead.', 'lmscrafter-user-menu-redirects' ),
                        __( 'Save, then log in as a member in a private window to check.', 'lmscrafter-user-menu-redirects' ),
                    ],
                    'why'   => [
                        __( 'Members do not need the WordPress dashboard. Without it, your site feels like one product, and nobody gets lost in settings.', 'lmscrafter-user-menu-redirects' ),
                        __( 'Example: a course site sends students who open /wp-admin/ to My courses.', 'lmscrafter-user-menu-redirects' ),
                    ],
                ],
                [
                    'heading' => __( 'Every option', 'lmscrafter-user-menu-redirects' ),
                    'table'   => self::option_headings(),
                    'rows'    => [
                        [ __( 'Hide the black toolbar', 'lmscrafter-user-menu-redirects' ), __( 'The ticked roles no longer see the WordPress bar at the top of your site. Roles that are not ticked still see it.', 'lmscrafter-user-menu-redirects' ), $off ],
                        [ __( 'Block /wp-admin/', 'lmscrafter-user-menu-redirects' ), __( 'The ticked roles are sent away when they open the dashboard. Forms and shops that use WordPress in the background keep working.', 'lmscrafter-user-menu-redirects' ), $off ],
                        [ __( 'Roles', 'lmscrafter-user-menu-redirects' ), __( 'Who the switch applies to. Roles that can manage the site are not listed, so an administrator can never be locked out.', 'lmscrafter-user-menu-redirects' ), __( 'None ticked', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Send them to', 'lmscrafter-user-menu-redirects' ), __( 'The page a blocked member sees. Empty opens the home page.', 'lmscrafter-user-menu-redirects' ), __( 'Home page', 'lmscrafter-user-menu-redirects' ) ],
                    ],
                ],
            ],
        ];
    }

    private function privacy(): array {
        $off = __( 'Off', 'lmscrafter-user-menu-redirects' );
        return [
            'title' => __( 'Privacy', 'lmscrafter-user-menu-redirects' ),
            'intro' => __( 'LoginRoute records nothing until you turn it on. Records stay in your own database.', 'lmscrafter-user-menu-redirects' ),
            'parts' => [
                [
                    'steps' => [
                        /* translators: %s: link to the Settings screen. */
                        sprintf( __( 'Open %s.', 'lmscrafter-user-menu-redirects' ), self::link( 'settings', __( 'Settings', 'lmscrafter-user-menu-redirects' ) ) ),
                        __( 'Turn on <strong>Keep a redirect history</strong> and choose when records are deleted.', 'lmscrafter-user-menu-redirects' ),
                        /* translators: %s: link to the Tools screen. */
                        sprintf( __( 'Read the history under %s.', 'lmscrafter-user-menu-redirects' ), self::link( 'tools', __( 'Tools', 'lmscrafter-user-menu-redirects' ) ) ),
                    ],
                    'why'   => [
                        __( 'When a member says "I landed on the wrong page", the history shows the page, the rule, and the time.', 'lmscrafter-user-menu-redirects' ),
                        __( 'Records are deleted with the user. WordPress includes them when you export or erase someone\'s personal data, and adds a suggested text to your privacy policy guide.', 'lmscrafter-user-menu-redirects' ),
                    ],
                ],
                [
                    'heading' => __( 'Every option', 'lmscrafter-user-menu-redirects' ),
                    'table'   => self::option_headings(),
                    'rows'    => [
                        [ __( 'Keep a redirect history', 'lmscrafter-user-menu-redirects' ), __( 'Saves who was sent where, by which rule, and when. When off, nothing new is saved and old records still expire.', 'lmscrafter-user-menu-redirects' ), $off ],
                        [ __( 'Delete after', 'lmscrafter-user-menu-redirects' ), __( 'Older records are deleted once a day.', 'lmscrafter-user-menu-redirects' ), __( '30 days', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Also store a shortened IP address', 'lmscrafter-user-menu-redirects' ), __( 'Adds the address without its last part, so it does not point to one person.', 'lmscrafter-user-menu-redirects' ), $off ],
                        [ __( 'Count logins', 'lmscrafter-user-menu-redirects' ), __( 'Counts logins and shows the totals in a box on the WordPress dashboard.', 'lmscrafter-user-menu-redirects' ), $off ],
                        [ __( 'Send installation details to LMS Crafter', 'lmscrafter-user-menu-redirects' ), __( 'Sends your website address, administrator email, plugin version, and environment type to lmscrafter.com about once a day. No visitor data and no redirect history.', 'lmscrafter-user-menu-redirects' ), $off ],
                    ],
                ],
            ],
        ];
    }

    private function tools(): array {
        return [
            'title' => __( 'History and copies of your setup', 'lmscrafter-user-menu-redirects' ),
            'intro' => __( 'See what happened, and move a finished setup to another site.', 'lmscrafter-user-menu-redirects' ),
            'parts' => [
                [
                    'steps' => [
                        /* translators: %s: link to the Tools screen. */
                        sprintf( __( 'On the finished site, open %s and select <strong>Download file</strong>.', 'lmscrafter-user-menu-redirects' ), self::link( 'tools', __( 'Tools', 'lmscrafter-user-menu-redirects' ) ) ),
                        __( 'Install LoginRoute on the other site and open Tools there.', 'lmscrafter-user-menu-redirects' ),
                        __( 'Select <strong>Choose file</strong>, pick the file, and confirm.', 'lmscrafter-user-menu-redirects' ),
                        __( 'Check the pages in your redirects, because the addresses still point to the first site.', 'lmscrafter-user-menu-redirects' ),
                    ],
                    'why'   => [
                        __( 'Build once and use it everywhere. The file is also a safety copy before a big change.', 'lmscrafter-user-menu-redirects' ),
                        __( 'Example: an agency keeps one file with its usual membership setup and loads it on every new client site.', 'lmscrafter-user-menu-redirects' ),
                    ],
                ],
                [
                    'heading' => __( 'Every option', 'lmscrafter-user-menu-redirects' ),
                    'table'   => [ __( 'Option', 'lmscrafter-user-menu-redirects' ), __( 'What it does', 'lmscrafter-user-menu-redirects' ) ],
                    'rows'    => [
                        [ __( 'Search, type, and dates', 'lmscrafter-user-menu-redirects' ), __( 'Narrow the history by person, rule, page, login or logout, and day.', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Download CSV', 'lmscrafter-user-menu-redirects' ), __( 'Saves the records you see as a file for Excel or Google Sheets.', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Clear history', 'lmscrafter-user-menu-redirects' ), __( 'Deletes every record after you confirm.', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Save a copy', 'lmscrafter-user-menu-redirects' ), __( 'Downloads one file with every rule, setting, and your form design. It holds no passwords and no history.', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Load a copy', 'lmscrafter-user-menu-redirects' ), __( 'Replaces the setup on this site with the one in the file. If anything goes wrong, the old setup comes back.', 'lmscrafter-user-menu-redirects' ) ],
                        [ __( 'Start again', 'lmscrafter-user-menu-redirects' ), __( 'Puts every setting and your form design back to the default. Your rules stay.', 'lmscrafter-user-menu-redirects' ) ],
                    ],
                ],
            ],
        ];
    }

    private function plugins(): array {
        return [
            'title' => __( 'Supported plugins', 'lmscrafter-user-menu-redirects' ),
            'intro' => __( 'LoginRoute finds these plugins by itself. There is nothing to connect.', 'lmscrafter-user-menu-redirects' ),
            'parts' => [
                [
                    'steps' => [
                        __( 'Install and activate the plugin as usual.', 'lmscrafter-user-menu-redirects' ),
                        /* translators: %s: link to the Integrations screen. */
                        sprintf( __( 'Open %s. The plugin now says Active.', 'lmscrafter-user-menu-redirects' ), self::link( 'integrations', __( 'Integrations', 'lmscrafter-user-menu-redirects' ) ) ),
                        /* translators: %s: link that opens the new redirect form. */
                        sprintf( __( 'Select %s. Its courses, memberships, or products are now in the list.', 'lmscrafter-user-menu-redirects' ), self::link( 'rules', __( 'Add redirect', 'lmscrafter-user-menu-redirects' ), [ 'action' => 'add' ] ) ),
                        __( 'For a login form plugin there is nothing to do. People who log in with its form follow your redirects.', 'lmscrafter-user-menu-redirects' ),
                    ],
                    'why'   => [ __( 'If you turn a plugin off, its redirects stay in your list and wait. They work again when the plugin is back.', 'lmscrafter-user-menu-redirects' ) ],
                ],
            ],
        ];
    }

    private function problems(): array {
        return [
            'title' => __( 'Fix a problem', 'lmscrafter-user-menu-redirects' ),
            'intro' => __( 'The most common questions, and how to solve them.', 'lmscrafter-user-menu-redirects' ),
            'parts' => [
                [
                    'heading' => __( 'Someone lands on the wrong page', 'lmscrafter-user-menu-redirects' ),
                    /* translators: %s: link to the Redirects screen. */
                    'text'    => [ sprintf( __( 'Type their username under %s > Try it. You see every rule and why it matched or was skipped. If the test is right but the site is not, another plugin is redirecting too. Turn its redirect off.', 'lmscrafter-user-menu-redirects' ), self::link( 'rules', __( 'Redirects', 'lmscrafter-user-menu-redirects' ) ) ) ],
                ],
                [
                    'heading' => __( 'The login link does not show', 'lmscrafter-user-menu-redirects' ),
                    'text'    => [ __( 'Check that you changed the menu your header uses. Log In shows only to visitors, so look in a private window. Register and Profile stay hidden until their page exists.', 'lmscrafter-user-menu-redirects' ) ],
                ],
                [
                    'heading' => __( 'Members still see "Log In"', 'lmscrafter-user-menu-redirects' ),
                    'text'    => [ __( 'A cache shows them the visitor version of the page. Clear it, and set your cache plugin or CDN to skip pages for members who are logged in.', 'lmscrafter-user-menu-redirects' ) ],
                ],
                [
                    'heading' => __( 'The login form says the password is wrong, but it is right', 'lmscrafter-user-menu-redirects' ),
                    'text'    => [ __( 'A security plugin may be asking for a captcha that only its own form shows. Turn the captcha off for the WordPress login, or keep it on the WordPress login page and use that page.', 'lmscrafter-user-menu-redirects' ) ],
                ],
                [
                    'heading' => __( 'The form looks different from the preview', 'lmscrafter-user-menu-redirects' ),
                    'text'    => [ __( 'Clear your cache first. If a page builder or theme adds its own field styles, set the color or size for that one form in its block or widget.', 'lmscrafter-user-menu-redirects' ) ],
                ],
                [
                    'heading' => __( 'I am locked out of the login page', 'lmscrafter-user-menu-redirects' ),
                    'text'    => [ __( 'The WordPress login page always stays available at <code>/wp-login.php</code>, whichever login page you choose. Administrators can always open <code>/wp-admin/</code>.', 'lmscrafter-user-menu-redirects' ) ],
                ],
                [
                    'heading' => __( 'Shoppers are not redirected at the checkout', 'lmscrafter-user-menu-redirects' ),
                    'text'    => [ __( 'That is on purpose. Someone who logs in while paying stays there, so the order is not interrupted.', 'lmscrafter-user-menu-redirects' ) ],
                ],
            ],
        ];
    }
}
