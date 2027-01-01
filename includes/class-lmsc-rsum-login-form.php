<?php
/**
 * Login Form
 *
 * One list of options drives every place the form can be used: the shortcode,
 * the block, the Elementor widget, the designer, and the help page.
 *
 * @package LMSCRSUMRedirection
 * @since   6.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class LMSC_RSUM_Login_Form
 *
 * @since 6.0.0
 */
final class LMSC_RSUM_Login_Form {

    /** Shortcode tag. */
    const SHORTCODE = 'loginroute_form';

    /** Style and script handle. */
    const HANDLE = 'lmsc-rsum-login-form';

    /** Hidden field that names the page holding the form. */
    const PAGE_FIELD = 'lmsc_rsum_form_page';

    /** Address parameter that carries a failed login back to the form. */
    const RESULT_PARAM = 'loginroute';

    /** Error codes that must not reveal whether an account exists. */
    const CREDENTIAL_ERRORS = [ 'invalid_username', 'invalid_email', 'incorrect_password', 'invalidcombo', 'authentication_failed' ];

    /** @var array<string,array<string,mixed>>|null */
    private static ?array $fields = null;

    /** Register the form's hooks. */
    public static function init(): void {
        self::register_assets();
        add_shortcode( self::SHORTCODE, [ self::class, 'shortcode' ] );
        add_action( 'wp_enqueue_scripts', [ self::class, 'enqueue_early' ] );
        // After every redirect rule, so a failed login is the only thing handled here.
        add_filter( 'login_redirect', [ self::class, 'return_failed_login' ], 100000, 3 );
    }

    /**
     * The 10 designs, with the values that make each one look the way it does.
     *
     * @return array<string,array{label:string,text:string,defaults:array<string,mixed>}>
     */
    public static function designs(): array {
        $dark_ink = '#14204d';
        return [
            'clean'     => [
                'label'    => __( 'Clean', 'lmscrafter-user-menu-redirects' ),
                'text'     => __( 'No box. Sits straight on your page.', 'lmscrafter-user-menu-redirects' ),
                'defaults' => [ 'width' => 380, 'padding' => 0, 'radius' => 0, 'shadow' => 'none' ],
            ],
            'card'      => [
                'label'    => __( 'Card', 'lmscrafter-user-menu-redirects' ),
                'text'     => __( 'A white card with a soft shadow.', 'lmscrafter-user-menu-redirects' ),
                'defaults' => [],
            ],
            'underline' => [
                'label'    => __( 'Underlined', 'lmscrafter-user-menu-redirects' ),
                'text'     => __( 'Plain fields with a line below them.', 'lmscrafter-user-menu-redirects' ),
                'defaults' => [ 'width' => 380, 'radius' => 4, 'field_radius' => 4, 'shadow' => 'none', 'accent' => '#1c2033', 'link' => '#1c2033', 'line' => '#1c2033' ],
            ],
            'floating'  => [
                'label'    => __( 'Floating labels', 'lmscrafter-user-menu-redirects' ),
                'text'     => __( 'Labels sit on the edge of each field.', 'lmscrafter-user-menu-redirects' ),
                'defaults' => [ 'radius' => 16, 'field_radius' => 9, 'gap' => 22, 'shadow' => 'soft', 'accent' => '#0c7a6b', 'link' => '#0b6a5d', 'line' => '#0c7a6b' ],
            ],
            'soft'      => [
                'label'    => __( 'Soft', 'lmscrafter-user-menu-redirects' ),
                'text'     => __( 'Warm color and fully rounded fields.', 'lmscrafter-user-menu-redirects' ),
                'defaults' => [ 'padding' => 34, 'radius' => 32, 'field_radius' => 30, 'shadow' => 'none', 'head_align' => 'center', 'show_icons' => true, 'accent' => '#c2410c', 'link' => '#a8370a', 'bg' => '#fdeee6', 'text_color' => '#3b1d10', 'muted' => '#74503f', 'line' => '#ffffff' ],
            ],
            'dark'      => [
                'label'    => __( 'Dark', 'lmscrafter-user-menu-redirects' ),
                'text'     => __( 'A dark card for light or dark pages.', 'lmscrafter-user-menu-redirects' ),
                'defaults' => [ 'shadow' => 'none', 'show_icons' => true, 'accent' => '#8b9cff', 'on' => '#0f1222', 'link' => '#a9b6ff', 'bg' => '#121522', 'text_color' => '#f3f5ff', 'muted' => '#aab1cc', 'field_bg' => '#1b1f31', 'line' => '#454d6e' ],
            ],
            'banner'    => [
                'label'    => __( 'Banner', 'lmscrafter-user-menu-redirects' ),
                'text'     => __( 'The heading sits on a curved color band.', 'lmscrafter-user-menu-redirects' ),
                'defaults' => [ 'head_align' => 'center', 'accent' => '#6d28d9', 'link' => '#5f1fc2' ],
            ],
            'split'     => [
                'label'    => __( 'Split with picture', 'lmscrafter-user-menu-redirects' ),
                'text'     => __( 'Your picture on one side, the form on the other.', 'lmscrafter-user-menu-redirects' ),
                'defaults' => [ 'width' => 860, 'padding' => 40, 'radius' => 20 ],
            ],
            'glass'     => [
                'label'    => __( 'Glass over picture', 'lmscrafter-user-menu-redirects' ),
                'text'     => __( 'A see-through card on top of your picture.', 'lmscrafter-user-menu-redirects' ),
                'defaults' => [ 'width' => 860, 'padding' => 30, 'radius' => 20, 'field_radius' => 12, 'shadow' => 'none', 'accent' => $dark_ink, 'link' => $dark_ink, 'text_color' => $dark_ink, 'muted' => '#33406f', 'line' => '#ffffff' ],
            ],
            'line'      => [
                'label'    => __( 'One line', 'lmscrafter-user-menu-redirects' ),
                'text'     => __( 'Both fields and the button in one row, without a heading.', 'lmscrafter-user-menu-redirects' ),
                'defaults' => [ 'width' => 860, 'padding' => 20, 'radius' => 14, 'gap' => 12, 'shadow' => 'none', 'show_remember' => false ],
            ],
        ];
    }

    /**
     * Every option of the form.
     *
     * `group` decides the tab, `var` the CSS variable a value feeds, and
     * `designs` the designs that use the option.
     *
     * @return array<string,array<string,mixed>>
     */
    public static function fields(): array {
        if ( null !== self::$fields ) {
            return self::$fields;
        }

        $designs      = wp_list_pluck( self::designs(), 'label' );
        $text         = [ 'type' => 'text', 'group' => 'words' ];
        $color        = [ 'type' => 'color', 'group' => 'style' ];
        $size         = [ 'type' => 'number', 'group' => 'style', 'unit' => 'px' ];
        $switch       = [ 'type' => 'toggle', 'group' => 'options' ];
        $pictures     = [ 'split', 'glass' ];
        $more         = [ 'more' => true ];

        self::$fields = [
            'design'               => [ 'type' => 'select', 'group' => 'design', 'default' => 'card', 'options' => $designs, 'label' => __( 'Design', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'The layout and starting colors. Your words and your button color stay when you change it.', 'lmscrafter-user-menu-redirects' ) ],

            'title'                => $text + [ 'default' => __( 'Welcome back', 'lmscrafter-user-menu-redirects' ), 'not_designs' => [ 'line' ], 'label' => __( 'Heading', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'The large line at the top. Empty hides it.', 'lmscrafter-user-menu-redirects' ) ],
            'text'                 => $text + [ 'default' => __( 'Log in to your account.', 'lmscrafter-user-menu-redirects' ), 'not_designs' => [ 'line' ], 'label' => __( 'Text under the heading', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'One short sentence. Empty hides it.', 'lmscrafter-user-menu-redirects' ) ],
            'label_user'           => $text + [ 'default' => __( 'Username or email', 'lmscrafter-user-menu-redirects' ), 'label' => __( 'Username label', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'The name of the first field.', 'lmscrafter-user-menu-redirects' ) ],
            'label_password'       => $text + [ 'default' => __( 'Password', 'lmscrafter-user-menu-redirects' ), 'label' => __( 'Password label', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'The name of the second field.', 'lmscrafter-user-menu-redirects' ) ],
            'button'               => $text + [ 'default' => __( 'Log in', 'lmscrafter-user-menu-redirects' ), 'label' => __( 'Button', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'The words on the button.', 'lmscrafter-user-menu-redirects' ) ],
            'panel_title'          => $text + [ 'default' => __( 'Pick up where you left off', 'lmscrafter-user-menu-redirects' ), 'designs' => [ 'split' ], 'label' => __( 'Words on the picture', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'A large line over the picture. Empty hides it.', 'lmscrafter-user-menu-redirects' ) ],
            'panel_text'           => $text + [ 'default' => '', 'designs' => [ 'split' ], 'label' => __( 'Smaller words on the picture', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'A second line over the picture.', 'lmscrafter-user-menu-redirects' ) ],
            'remember_label'       => $text + $more + [ 'default' => __( 'Remember me', 'lmscrafter-user-menu-redirects' ), 'label' => __( 'Remember me', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'The words beside the checkbox.', 'lmscrafter-user-menu-redirects' ) ],
            'forgot_label'         => $text + $more + [ 'default' => __( 'Forgot password?', 'lmscrafter-user-menu-redirects' ), 'label' => __( 'Forgot password link', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'The link that sends a password reset email.', 'lmscrafter-user-menu-redirects' ) ],
            'register_text'        => $text + $more + [ 'default' => __( 'New here?', 'lmscrafter-user-menu-redirects' ), 'not_designs' => [ 'line' ], 'label' => __( 'Text before the sign-up link', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'Shown in front of the sign-up link.', 'lmscrafter-user-menu-redirects' ) ],
            'register_label'       => $text + $more + [ 'default' => __( 'Create an account', 'lmscrafter-user-menu-redirects' ), 'label' => __( 'Sign-up link', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'Opens your registration page.', 'lmscrafter-user-menu-redirects' ) ],
            'placeholder_user'     => $text + $more + [ 'default' => '', 'label' => __( 'Hint in the username field', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'Light text that disappears when someone types.', 'lmscrafter-user-menu-redirects' ) ],
            'placeholder_password' => $text + $more + [ 'default' => '', 'label' => __( 'Hint in the password field', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'Light text that disappears when someone types.', 'lmscrafter-user-menu-redirects' ) ],

            'image'                => [ 'type' => 'image', 'group' => 'style', 'default' => '', 'designs' => $pictures, 'label' => __( 'Picture', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'Your own photo. Without one, a drawn landscape is shown.', 'lmscrafter-user-menu-redirects' ) ],
            'image_side'           => [ 'type' => 'select', 'group' => 'style', 'default' => 'left', 'designs' => [ 'split' ], 'options' => [ 'left' => __( 'Left', 'lmscrafter-user-menu-redirects' ), 'right' => __( 'Right', 'lmscrafter-user-menu-redirects' ) ], 'label' => __( 'Picture side', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'On phones the picture always sits on top.', 'lmscrafter-user-menu-redirects' ) ],
            'logo'                 => [ 'type' => 'image', 'group' => 'style', 'default' => '', 'not_designs' => [ 'line' ], 'label' => __( 'Logo', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'Shown above the heading.', 'lmscrafter-user-menu-redirects' ) ],
            'logo_width'           => $size + [ 'default' => 120, 'min' => 30, 'max' => 320, 'var' => 'logo', 'needs' => 'logo', 'label' => __( 'Logo width', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'The height follows by itself.', 'lmscrafter-user-menu-redirects' ) ],
            'accent'               => $color + [ 'default' => '#3f5bf6', 'var' => 'accent', 'label' => __( 'Buttons and links', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'Your brand color. Button text and links adjust so they stay easy to read.', 'lmscrafter-user-menu-redirects' ) ],
            'bg'                   => $color + [ 'default' => '#ffffff', 'var' => 'bg', 'not_designs' => [ 'clean' ], 'label' => __( 'Background', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'The color behind the form.', 'lmscrafter-user-menu-redirects' ) ],
            'text_color'           => $color + [ 'default' => '#1c2033', 'var' => 'text', 'label' => __( 'Text', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'Heading, labels, and what people type.', 'lmscrafter-user-menu-redirects' ) ],
            'field_bg'             => $color + [ 'default' => '#ffffff', 'var' => 'field', 'not_designs' => [ 'underline', 'floating' ], 'label' => __( 'Field background', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'The color inside the fields.', 'lmscrafter-user-menu-redirects' ) ],
            'width'                => $size + [ 'default' => 400, 'min' => 260, 'max' => 1200, 'var' => 'width', 'label' => __( 'Width', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'The widest the form gets. It shrinks to fit small screens.', 'lmscrafter-user-menu-redirects' ) ],
            'radius'               => $size + [ 'default' => 18, 'min' => 0, 'max' => 48, 'var' => 'radius', 'not_designs' => [ 'clean' ], 'label' => __( 'Rounded corners', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'The corners of the box. 0 makes them square.', 'lmscrafter-user-menu-redirects' ) ],
            'text_size'            => $size + [ 'default' => 15, 'min' => 12, 'max' => 24, 'var' => 'size', 'label' => __( 'Text size', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'Labels, fields, links, and the button.', 'lmscrafter-user-menu-redirects' ) ],

            'on'                   => $color + $more + [ 'default' => '#ffffff', 'var' => 'on', 'label' => __( 'Button text', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'Chosen for you from the button color until you set it.', 'lmscrafter-user-menu-redirects' ) ],
            'link'                 => $color + $more + [ 'default' => '#2f49dd', 'var' => 'link', 'label' => __( 'Links', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'Chosen for you from the button color until you set it.', 'lmscrafter-user-menu-redirects' ) ],
            'muted'                => $color + $more + [ 'default' => '#596079', 'var' => 'muted', 'label' => __( 'Smaller text', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'The line under the heading, icons, and the sign-up text.', 'lmscrafter-user-menu-redirects' ) ],
            'line'                 => $color + $more + [ 'default' => '#cfd5e3', 'var' => 'line', 'label' => __( 'Field border', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'The line around each field.', 'lmscrafter-user-menu-redirects' ) ],
            'title_size'           => $size + $more + [ 'default' => 25, 'min' => 16, 'max' => 56, 'var' => 'title', 'not_designs' => [ 'line' ], 'label' => __( 'Heading size', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'The size of the large line.', 'lmscrafter-user-menu-redirects' ) ],
            'padding'              => $size + $more + [ 'default' => 32, 'min' => 0, 'max' => 80, 'var' => 'pad', 'label' => __( 'Space inside the box', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'Between the edge of the box and the form.', 'lmscrafter-user-menu-redirects' ) ],
            'gap'                  => $size + $more + [ 'default' => 18, 'min' => 6, 'max' => 40, 'var' => 'gap', 'label' => __( 'Space between rows', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'Between the heading, fields, and button.', 'lmscrafter-user-menu-redirects' ) ],
            'field_height'         => $size + $more + [ 'default' => 48, 'min' => 36, 'max' => 72, 'var' => 'height', 'label' => __( 'Field and button height', 'lmscrafter-user-menu-redirects' ), 'help' => __( '44 or more is comfortable on phones.', 'lmscrafter-user-menu-redirects' ) ],
            'field_radius'         => $size + $more + [ 'default' => 10, 'min' => 0, 'max' => 40, 'var' => 'corner', 'label' => __( 'Rounded fields and button', 'lmscrafter-user-menu-redirects' ), 'help' => __( '0 makes them square.', 'lmscrafter-user-menu-redirects' ) ],
            'shadow'               => [ 'type' => 'select', 'group' => 'style', 'more' => true, 'default' => 'strong', 'not_designs' => [ 'clean' ], 'options' => [ 'none' => __( 'None', 'lmscrafter-user-menu-redirects' ), 'soft' => __( 'Soft', 'lmscrafter-user-menu-redirects' ), 'strong' => __( 'Strong', 'lmscrafter-user-menu-redirects' ) ], 'label' => __( 'Shadow', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'The shadow around the box.', 'lmscrafter-user-menu-redirects' ) ],
            'head_align'           => [ 'type' => 'select', 'group' => 'style', 'more' => true, 'default' => 'left', 'options' => [ 'left' => __( 'Left', 'lmscrafter-user-menu-redirects' ), 'center' => __( 'Center', 'lmscrafter-user-menu-redirects' ) ], 'not_designs' => [ 'line' ], 'label' => __( 'Heading position', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'Where the logo, heading, and text sit.', 'lmscrafter-user-menu-redirects' ) ],
            'align'                => [ 'type' => 'select', 'group' => 'style', 'more' => true, 'default' => 'center', 'options' => [ 'left' => __( 'Left', 'lmscrafter-user-menu-redirects' ), 'center' => __( 'Center', 'lmscrafter-user-menu-redirects' ), 'right' => __( 'Right', 'lmscrafter-user-menu-redirects' ) ], 'label' => __( 'Form position', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'Where the form sits when the page is wider than the form.', 'lmscrafter-user-menu-redirects' ) ],
            'button_width'         => [ 'type' => 'select', 'group' => 'style', 'more' => true, 'default' => 'full', 'options' => [ 'full' => __( 'Full width', 'lmscrafter-user-menu-redirects' ), 'auto' => __( 'As wide as its words', 'lmscrafter-user-menu-redirects' ) ], 'not_designs' => [ 'line' ], 'label' => __( 'Button width', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'How much room the button takes.', 'lmscrafter-user-menu-redirects' ) ],

            'redirect'             => [ 'type' => 'url', 'group' => 'options', 'default' => '', 'label' => __( 'Open this page after login', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'Used when none of your redirects match. Empty follows the Redirects page.', 'lmscrafter-user-menu-redirects' ) ],
            'signed_in'            => [ 'type' => 'select', 'group' => 'options', 'default' => 'greeting', 'options' => [ 'greeting' => __( 'A greeting with a log out button', 'lmscrafter-user-menu-redirects' ), 'hide' => __( 'Nothing', 'lmscrafter-user-menu-redirects' ) ], 'label' => __( 'People who are logged in see', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'They have no use for the form itself.', 'lmscrafter-user-menu-redirects' ) ],
            'show_remember'        => $switch + [ 'default' => true, 'label' => __( 'Remember me', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'Keeps people logged in for 14 days instead of 2.', 'lmscrafter-user-menu-redirects' ) ],
            'remember_checked'     => $switch + [ 'default' => false, 'needs' => 'show_remember', 'label' => __( 'Remember me is ticked', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'People can still untick it.', 'lmscrafter-user-menu-redirects' ) ],
            'show_forgot'          => $switch + [ 'default' => true, 'label' => __( 'Forgot password link', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'Opens the password reset page.', 'lmscrafter-user-menu-redirects' ) ],
            'show_register'        => $switch + [ 'default' => true, 'label' => __( 'Sign-up link', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'Shown only while your site accepts new accounts.', 'lmscrafter-user-menu-redirects' ) ],
            'show_eye'             => $switch + [ 'default' => true, 'label' => __( 'Show password button', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'Lets people check what they typed.', 'lmscrafter-user-menu-redirects' ) ],
            'show_icons'           => $switch + [ 'default' => false, 'label' => __( 'Icons in the fields', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'A person and a lock in front of the fields.', 'lmscrafter-user-menu-redirects' ) ],
            'show_labels'          => $switch + [ 'default' => true, 'not_designs' => [ 'floating' ], 'label' => __( 'Labels above the fields', 'lmscrafter-user-menu-redirects' ), 'help' => __( 'When off, the labels move inside the fields and screen readers still read them.', 'lmscrafter-user-menu-redirects' ) ],
        ];

        return self::$fields;
    }

    /** Whether a design uses an option. */
    public static function uses( string $key, string $design ): bool {
        $field = self::fields()[ $key ] ?? [];
        return ( empty( $field['designs'] ) || in_array( $design, $field['designs'], true ) )
            && ( empty( $field['not_designs'] ) || ! in_array( $design, $field['not_designs'], true ) );
    }

    /**
     * Starting values of one design.
     *
     * @return array<string,mixed>
     */
    public static function defaults( string $design = 'card' ): array {
        $designs  = self::designs();
        $design   = isset( $designs[ $design ] ) ? $design : 'card';
        $defaults = array_merge( wp_list_pluck( self::fields(), 'default' ), $designs[ $design ]['defaults'] );
        return array_merge( $defaults, [ 'design' => $design ] );
    }

    /** Design saved on the Login form screen, holding only what was changed. */
    public static function saved(): array {
        $options = get_option( 'lmsc_rsum_options', [] );
        $saved   = is_array( $options ) ? ( $options['login_form'] ?? [] ) : [];
        return is_array( $saved ) ? self::clean( $saved ) : [];
    }

    /**
     * Keep known options with valid values.
     *
     * @param array<string,mixed> $input Raw values.
     * @return array<string,mixed>
     */
    public static function clean( array $input ): array {
        $clean = [];
        foreach ( self::fields() as $key => $field ) {
            if ( ! array_key_exists( $key, $input ) || null === $input[ $key ] || is_array( $input[ $key ] ) ) {
                continue;
            }
            $value = $input[ $key ];
            switch ( $field['type'] ) {
                case 'toggle':
                    $value = is_bool( $value ) ? $value : wp_validate_boolean( strtolower( trim( (string) $value ) ) === 'no' ? false : $value );
                    break;
                case 'number':
                    if ( ! is_numeric( $value ) ) {
                        continue 2;
                    }
                    $value = (int) min( $field['max'], max( $field['min'], round( (float) $value ) ) );
                    break;
                case 'select':
                    $value = (string) $value;
                    if ( ! isset( $field['options'][ $value ] ) ) {
                        continue 2;
                    }
                    break;
                case 'color':
                    $value = self::clean_color( (string) $value );
                    if ( '' === $value ) {
                        continue 2;
                    }
                    break;
                case 'image':
                    $value = is_numeric( $value ) ? (string) absint( $value ) : esc_url_raw( (string) $value, [ 'http', 'https' ] );
                    $value = '0' === $value ? '' : $value;
                    break;
                case 'url':
                    $value = esc_url_raw( trim( (string) $value ), [ 'http', 'https' ] );
                    break;
                default:
                    $value = sanitize_text_field( (string) $value );
            }
            $clean[ $key ] = $value;
        }
        return $clean;
    }

    /**
     * Values to store: only those that differ from the chosen design.
     *
     * @param array<string,mixed> $input Raw values.
     * @return array<string,mixed>
     */
    public static function clean_for_saving( array $input ): array {
        $clean    = self::clean( $input );
        $defaults = self::defaults( (string) ( $clean['design'] ?? 'card' ) );
        foreach ( $clean as $key => $value ) {
            if ( 'design' !== $key && $value === $defaults[ $key ] ) {
                unset( $clean[ $key ] );
            }
        }
        return $clean;
    }

    /** Accept hex, rgb, hsl, and theme color variables. */
    private static function clean_color( string $color ): string {
        $color = trim( $color );
        return preg_match( '/^(#[0-9a-f]{3,8}|(rgb|hsl)a?\([\d\s.,%\/]+\)|var\(--[a-z0-9_-]+\))$/i', $color ) ? $color : '';
    }

    /**
     * Combine the saved design with the choices made for one form.
     *
     * A form that uses another design than the saved one keeps the saved words,
     * options, and brand color. The other colors and sizes belong to the saved
     * design, so they stay behind.
     *
     * @param array<string,mixed>      $own   Choices made for this form.
     * @param array<string,mixed>|null $saved Saved design, or null to read it.
     * @return array<string,mixed>
     */
    public static function resolve( array $own = [], ?array $saved = null ): array {
        $saved  = null === $saved ? self::saved() : self::clean( $saved );
        $own    = self::clean( $own );
        $design = (string) ( $own['design'] ?? $saved['design'] ?? 'card' );
        $fields = self::fields();

        if ( ( $saved['design'] ?? 'card' ) !== $design ) {
            foreach ( array_keys( $saved ) as $key ) {
                if ( 'style' === $fields[ $key ]['group'] && ! in_array( $key, [ 'accent', 'logo', 'logo_width', 'image' ], true ) ) {
                    unset( $saved[ $key ] );
                }
            }
        }

        $chosen   = array_merge( $saved, $own );
        $defaults = self::defaults( $design );
        $settings = array_merge( $defaults, $chosen, [ 'design' => $design ] );

        // A value the design has no place for, such as a heading in One line.
        foreach ( $fields as $key => $field ) {
            if ( in_array( $field['type'], [ 'text', 'image' ], true ) && ! self::uses( $key, $design ) ) {
                $settings[ $key ] = '';
            }
        }

        if ( $settings['accent'] !== $defaults['accent'] ) {
            if ( ! isset( $chosen['on'] ) ) {
                $settings['on'] = self::contrast( $settings['accent'], '#ffffff' ) >= 4.5 || self::contrast( $settings['accent'], '#ffffff' ) >= self::contrast( $settings['accent'], '#14171f' ) ? '#ffffff' : '#14171f';
            }
            if ( ! isset( $chosen['link'] ) ) {
                $settings['link'] = self::readable( $settings['accent'], $settings['bg'] );
            }
        }

        /**
         * Filter the final values of one login form.
         *
         * @since 6.0.0
         * @param array<string,mixed> $settings Values by option name.
         */
        return array_merge( $settings, self::clean( (array) apply_filters( 'lmsc_rsum_login_form_settings', $settings ) ) );
    }

    /** Red, green, and blue of a hex color, or null for any other notation. */
    private static function rgb( string $color ): ?array {
        $hex = ltrim( $color, '#' );
        if ( '#' !== substr( $color, 0, 1 ) || ! ctype_xdigit( $hex ) ) {
            return null;
        }
        if ( strlen( $hex ) < 6 ) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        return array_map( 'hexdec', str_split( substr( $hex, 0, 6 ), 2 ) );
    }

    /** WCAG contrast ratio. Colors that cannot be read count as readable. */
    private static function contrast( string $one, string $two ): float {
        $light = [];
        foreach ( [ $one, $two ] as $color ) {
            $rgb = self::rgb( $color );
            if ( null === $rgb ) {
                return 21.0;
            }
            $linear  = array_map(
                static function ( $channel ) {
                    $channel /= 255;
                    return $channel <= 0.03928 ? $channel / 12.92 : pow( ( $channel + 0.055 ) / 1.055, 2.4 );
                },
                $rgb
            );
            $light[] = 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
        }
        return ( max( $light ) + 0.05 ) / ( min( $light ) + 0.05 );
    }

    /** Move a color toward black or white until it can be read on a background. */
    private static function readable( string $color, string $background ): string {
        $rgb = self::rgb( $color );
        if ( null === $rgb || self::contrast( $color, $background ) >= 4.5 ) {
            return $color;
        }
        $toward = self::contrast( $background, '#ffffff' ) > self::contrast( $background, '#000000' ) ? 255 : 0;
        for ( $step = 1; $step <= 10; $step++ ) {
            $mixed = '#';
            foreach ( $rgb as $channel ) {
                $mixed .= sprintf( '%02x', (int) round( $channel + ( $toward - $channel ) * $step / 10 ) );
            }
            if ( self::contrast( $mixed, $background ) >= 4.5 ) {
                return $mixed;
            }
        }
        return $color;
    }

    /** Register the style and script once. */
    private static function register_assets(): void {
        $suffix = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';
        wp_register_style( self::HANDLE, LMSC_RSUM_PLUGIN_URL . 'public/css/lmsc-rsum-login-form' . $suffix . '.css', [], LMSC_RSUM_VERSION );
        wp_register_script( self::HANDLE, LMSC_RSUM_PLUGIN_URL . 'public/js/lmsc-rsum-login-form.js', [], LMSC_RSUM_VERSION, true );
        wp_localize_script(
            self::HANDLE,
            'lmscRsumLoginForm',
            [
                'show' => __( 'Show password', 'lmscrafter-user-menu-redirects' ),
                'hide' => __( 'Hide password', 'lmscrafter-user-menu-redirects' ),
            ]
        );
    }

    /** Put the style in the page head when the page content holds the shortcode. */
    public static function enqueue_early(): void {
        $post = is_singular() ? get_post() : null;
        if ( $post instanceof WP_Post && has_shortcode( $post->post_content, self::SHORTCODE ) ) {
            wp_enqueue_style( self::HANDLE );
        }
    }

    /**
     * [loginroute_form design="card" title="Members" accent="#0c7a6b"]
     *
     * @param array<string,string>|string $atts Any option of the form.
     */
    public static function shortcode( $atts ): string {
        return self::render( is_array( $atts ) ? $atts : [] );
    }

    /**
     * HTML of the form.
     *
     * @param array<string,mixed>      $own     Choices made for this form.
     * @param bool                     $preview Show the form to people who are logged in, without letting it submit.
     * @param array<string,mixed>|null $saved   Design to start from, or null for the saved one.
     */
    public static function render( array $own = [], bool $preview = false, ?array $saved = null ): string {
        $settings = self::resolve( $own, $saved );
        $member   = ! $preview && is_user_logged_in();
        if ( $member && 'hide' === $settings['signed_in'] ) {
            return '';
        }

        $design  = (string) $settings['design'];
        $classes = [
            'lr-login',
            'lr-login--' . $design,
            'lr-login--shadow-' . $settings['shadow'],
            'lr-login--at-' . $settings['align'],
            'lr-login--head-' . $settings['head_align'],
            'lr-login--button-' . $settings['button_width'],
        ];
        if ( 'split' === $design && 'right' === $settings['image_side'] ) {
            $classes[] = 'lr-login--picture-right';
        }
        if ( ! $settings['show_labels'] && self::uses( 'show_labels', $design ) ) {
            $classes[] = 'lr-login--no-labels';
        }

        $html  = self::styles_for_late_forms();
        $html .= sprintf( '<div class="%s" style="%s"%s>', esc_attr( implode( ' ', $classes ) ), esc_attr( self::variables( $settings ) ), $preview ? ' inert' : '' );
        $html .= '<div class="lr-login__box">' . self::picture( $settings ) . '<div class="lr-login__panel">';
        $html .= $member ? self::member( $settings ) : self::form( $settings, $preview );
        $html .= '</div></div></div>';

        wp_enqueue_script( self::HANDLE );
        return $html;
    }

    /** The values of one form as CSS variables. */
    private static function variables( array $settings ): string {
        $css = '';
        foreach ( self::fields() as $key => $field ) {
            if ( ! empty( $field['var'] ) && self::uses( $key, (string) $settings['design'] ) ) {
                $css .= '--lr-' . $field['var'] . ':' . $settings[ $key ] . ( $field['unit'] ?? '' ) . ';';
            }
        }
        return $css;
    }

    /** A form in a footer or widget is found after the page head was printed. */
    private static function styles_for_late_forms(): string {
        wp_enqueue_style( self::HANDLE );
        if ( ! did_action( 'wp_head' ) || doing_action( 'wp_head' ) || wp_style_is( self::HANDLE, 'done' ) ) {
            return '';
        }
        ob_start();
        wp_print_styles( self::HANDLE );
        return (string) ob_get_clean();
    }

    /** Picture beside or behind the form. */
    private static function picture( array $settings ): string {
        if ( ! self::uses( 'image', (string) $settings['design'] ) ) {
            return '';
        }
        $image = self::image( (string) $settings['image'], 'lr-login__image', '' );
        $words = '';
        if ( '' !== $settings['panel_title'] . $settings['panel_text'] ) {
            $words = '<div class="lr-login__words">'
                . ( '' !== $settings['panel_title'] ? '<p class="lr-login__words-title">' . esc_html( $settings['panel_title'] ) . '</p>' : '' )
                . ( '' !== $settings['panel_text'] ? '<p class="lr-login__words-text">' . esc_html( $settings['panel_text'] ) . '</p>' : '' )
                . '</div>';
        }
        return '<div class="lr-login__picture' . ( '' !== $image ? ' has-photo' : '' ) . '">' . ( '' !== $image ? $image : self::scene( 'glass' === $settings['design'] ) ) . $words . '</div>';
    }

    /** An uploaded picture by ID, or any picture by address. */
    private static function image( string $image, string $class, string $alt ): string {
        if ( '' === $image ) {
            return '';
        }
        if ( ctype_digit( $image ) ) {
            return wp_get_attachment_image( (int) $image, 'large', false, [ 'class' => $class, 'alt' => $alt ] );
        }
        return sprintf( '<img class="%s" src="%s" alt="%s" />', esc_attr( $class ), esc_url( $image ), esc_attr( $alt ) );
    }

    /** Drawn landscape that stands in until a photo is chosen. */
    private static function scene( bool $wide ): string {
        return $wide
            ? '<svg class="lr-login__image" viewBox="0 0 860 530" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false"><path fill="#8fd0e8" d="M0 0h860v530H0z"/><circle cx="716" cy="132" r="54" fill="#fff0c2"/><path fill="#3d8fb3" d="M0 330l130-128 96 92 150-176 168 190 122-118 194 170v170H0z"/><path fill="#236a8e" d="M0 402c150-62 270-24 430 6s290 8 430-46v168H0z"/><path fill="#143f5c" d="M0 468c180-44 340 2 500 8s250-14 360-40v94H0z"/></svg>'
            : '<svg class="lr-login__image" viewBox="0 0 400 520" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false"><path fill="#20306b" d="M0 0h400v520H0z"/><circle cx="332" cy="214" r="40" fill="#f7c873"/><path fill="#3f5bf6" d="M0 330L90 236l70 66 92-112 148 142v188H0z"/><path fill="#7f93ff" d="M0 398c70-46 128-20 196 6s132 18 204-26v142H0z"/><path fill="#16224f" d="M0 452c90-34 170 4 250 10s110-10 150-24v82H0z"/></svg>';
    }

    /** Logo, heading, and the text below it. */
    private static function head( array $settings, string $title, string $text ): string {
        $html  = self::image( (string) $settings['logo'], 'lr-login__logo', (string) get_bloginfo( 'name' ) );
        $html .= '' !== $title ? '<h2 class="lr-login__title">' . esc_html( $title ) . '</h2>' : '';
        $html .= '' !== $text ? '<p class="lr-login__text">' . esc_html( $text ) . '</p>' : '';
        return '' !== $html ? '<div class="lr-login__head">' . $html . '</div>' : '';
    }

    /** What someone who is already logged in sees. */
    private static function member( array $settings ): string {
        $user    = wp_get_current_user();
        $options = LMSC_RSUM_Activator::with_defaults( get_option( 'lmsc_rsum_options', [] ) );
        $account = ( new LMSC_RSUM_Navigation_Destinations( $options ) )->profile( $user->ID );
        $buttons = '';
        if ( $account['available'] ) {
            $buttons .= sprintf( '<a class="lr-login__button" href="%s">%s</a>', esc_url( $account['url'] ), esc_html__( 'My account', 'lmscrafter-user-menu-redirects' ) );
        }
        $buttons .= sprintf(
            '<a class="%s" href="%s">%s</a>',
            $account['available'] ? 'lr-login__link' : 'lr-login__button',
            esc_url( wp_logout_url() ),
            esc_html__( 'Log out', 'lmscrafter-user-menu-redirects' )
        );
        /* translators: %s: name of the person who is logged in. */
        $title = sprintf( __( 'Hello, %s', 'lmscrafter-user-menu-redirects' ), $user->display_name );
        return self::head( $settings, $title, __( 'You are logged in.', 'lmscrafter-user-menu-redirects' ) )
            . '<div class="lr-login__member">' . $buttons . '</div>';
    }

    /** The form itself. */
    private static function form( array $settings, bool $preview ): string {
        $id          = wp_unique_id( 'lr-login-' );
        $options     = LMSC_RSUM_Activator::with_defaults( get_option( 'lmsc_rsum_options', [] ) );
        $message     = $preview ? '' : self::message();
        $with_labels = $settings['show_labels'] || ! self::uses( 'show_labels', (string) $settings['design'] );

        $html  = self::head( $settings, (string) $settings['title'], (string) $settings['text'] );
        $html .= '' !== $message ? sprintf( '<div class="lr-login__message" id="%s-message" role="alert">%s</div>', esc_attr( $id ), esc_html( $message ) ) : '';
        $html .= sprintf( '<form class="lr-login__form" id="%s" action="%s" method="post">', esc_attr( $id ), esc_url( site_url( 'wp-login.php', 'login_post' ) ) );

        // The same filters as wp_login_form(), so plugins that extend it also work here.
        $args  = [ 'form_id' => $id, 'id_username' => $id . '-user', 'id_password' => $id . '-password', 'redirect' => (string) $settings['redirect'] ];
        $html .= $preview ? '' : (string) apply_filters( 'login_form_top', '', $args ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core filter.

        $described = '' !== $message ? sprintf( ' aria-describedby="%s-message"', esc_attr( $id ) ) : '';
        $html     .= '<div class="lr-login__fields">';
        foreach ( [ 'user' => [ 'log', 'text', 'username' ], 'password' => [ 'pwd', 'password', 'current-password' ] ] as $name => $input ) {
            $label = (string) $settings[ 'label_' . $name ];
            $hint  = (string) $settings[ 'placeholder_' . $name ];
            $html .= '<div class="lr-login__field">';
            $html .= sprintf( '<label class="lr-login__label" for="%1$s-%2$s">%3$s</label>', esc_attr( $id ), esc_attr( $name ), esc_html( $label ) );
            $html .= '<div class="lr-login__control">' . ( $settings['show_icons'] ? self::icon( $name ) : '' );
            $html .= sprintf(
                '<input class="lr-login__input" id="%1$s-%2$s" type="%3$s" name="%4$s" autocomplete="%5$s" placeholder="%6$s"%7$s%8$s required />',
                esc_attr( $id ),
                esc_attr( $name ),
                esc_attr( $input[1] ),
                esc_attr( $input[0] ),
                esc_attr( $input[2] ),
                esc_attr( '' === $hint && ! $with_labels ? $label : $hint ),
                'user' === $name ? ' autocapitalize="off" spellcheck="false"' : '',
                $described
            );
            if ( 'password' === $name && $settings['show_eye'] ) {
                // The script reveals the button, because it does nothing without one.
                $html .= sprintf( '<button class="lr-login__eye" type="button" aria-label="%s"%s>%s</button>', esc_attr__( 'Show password', 'lmscrafter-user-menu-redirects' ), $preview ? '' : ' hidden', self::icon( 'eye' ) );
            }
            $html .= '</div></div>';
        }
        $html .= '</div>';
        $html .= $preview ? '' : (string) apply_filters( 'login_form_middle', '', $args ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core filter.

        $extras = '';
        if ( $settings['show_remember'] ) {
            $extras .= sprintf( '<label class="lr-login__remember"><input type="checkbox" name="rememberme" value="forever"%s /><span>%s</span></label>', checked( $settings['remember_checked'], true, false ), esc_html( $settings['remember_label'] ) );
        }
        if ( $settings['show_forgot'] && '' !== $settings['forgot_label'] ) {
            $extras .= sprintf( '<a class="lr-login__link" href="%s">%s</a>', esc_url( wp_lostpassword_url() ), esc_html( $settings['forgot_label'] ) );
        }
        $html .= '' !== $extras ? '<div class="lr-login__extras">' . $extras . '</div>' : '';
        $html .= sprintf( '<button class="lr-login__button" type="submit" name="wp-submit" value="1">%s</button>', esc_html( $settings['button'] ) );
        $html .= $preview ? '' : self::hidden_fields( $settings, $options );
        $html .= $preview ? '' : (string) apply_filters( 'login_form_bottom', '', $args ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core filter.

        $register = ( new LMSC_RSUM_Navigation_Destinations( $options ) )->registration();
        if ( $settings['show_register'] && '' !== $settings['register_label'] && ( $preview || $register['available'] ) ) {
            $html .= sprintf(
                '<p class="lr-login__register">%s<a class="lr-login__link" href="%s">%s</a></p>',
                '' !== $settings['register_text'] ? '<span>' . esc_html( $settings['register_text'] ) . '</span> ' : '',
                esc_url( $register['url'] ),
                esc_html( $settings['register_label'] )
            );
        }
        return $html . '</form>';
    }

    /** Where the form is, and where to go next. */
    private static function hidden_fields( array $settings, array $options ): string {
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Escaped below and validated as a same-site address when it is used.
        $path = isset( $_SERVER['REQUEST_URI'] ) ? remove_query_arg( [ self::RESULT_PARAM ], wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
        $html = sprintf( '<input type="hidden" name="%s" value="%s" />', esc_attr( self::PAGE_FIELD ), esc_attr( esc_url_raw( $path ) ) );

        // Someone sent to this page by a protected page goes back there.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput -- Validated as a safe address on the next line.
        $asked = isset( $_GET['redirect_to'] ) && is_string( $_GET['redirect_to'] ) ? wp_unslash( $_GET['redirect_to'] ) : '';
        $next  = wp_validate_redirect( LMSC_RSUM_Security::prepare_redirect_url( $asked ), '' );
        if ( '' === $next && '' !== $settings['redirect'] ) {
            $next = LMSC_RSUM_Security::complete_site_path( (string) $settings['redirect'] );
        }
        $html .= '' !== $next ? sprintf( '<input type="hidden" name="redirect_to" value="%s" />', esc_url( $next ) ) : '';

        ob_start();
        ( new LMSC_RSUM_Public( $options ) )->print_referrer_field();
        return $html . ob_get_clean();
    }

    /** Small line drawings used inside the fields. */
    private static function icon( string $name ): string {
        $paths = [
            'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 20c0-3.5 3.6-6 8-6s8 2.5 8 6"/>',
            'password' => '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
            'eye'      => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="2.8"/><path class="lr-login__slash" d="M4 20L20 4"/>',
        ];
        return '<svg class="lr-login__icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
    }

    /**
     * Send a failed login back to the page that holds the form.
     *
     * wp-login.php runs this filter for failed logins too, right before it
     * would show its own form.
     *
     * @param string           $redirect_to Destination chosen so far.
     * @param string           $request     Destination asked for.
     * @param WP_User|WP_Error $user        Result of the login.
     * @return string
     */
    public static function return_failed_login( $redirect_to, $request = '', $user = null ) {
        // phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- A login has no nonce, and the address is validated as same-site below.
        if ( ! is_wp_error( $user ) || ! $user->has_errors() || empty( $_POST[ self::PAGE_FIELD ] ) || ! is_string( $_POST[ self::PAGE_FIELD ] ) ) {
            return $redirect_to;
        }
        $page = wp_validate_redirect( LMSC_RSUM_Security::prepare_redirect_url( self::absolute( wp_unslash( $_POST[ self::PAGE_FIELD ] ) ) ), '' );
        // phpcs:enable
        if ( '' === $page ) {
            return $redirect_to;
        }

        $code = (string) $user->get_error_code();
        if ( in_array( $code, self::CREDENTIAL_ERRORS, true ) ) {
            $result = 'failed';
        } elseif ( in_array( $code, [ 'empty_username', 'empty_password' ], true ) ) {
            $result = 'empty';
        } else {
            // Messages from security plugins, such as "Try again in 20 minutes".
            // They stay on the server, so a link can never put words on the page.
            $result = strtolower( wp_generate_password( 20, false ) );
            set_transient( 'lmsc_rsum_msg_' . $result, wp_strip_all_tags( $user->get_error_message() ), 10 * MINUTE_IN_SECONDS );
        }

        nocache_headers();
        wp_safe_redirect( add_query_arg( self::RESULT_PARAM, $result, $page ) );
        exit;
    }

    /** Complete a path such as /members/?tab=2 with this site's own host. */
    private static function absolute( string $path ): string {
        if ( '' === $path || '/' !== $path[0] || '/' === ( $path[1] ?? '' ) ) {
            return $path;
        }
        $home = wp_parse_url( home_url() );
        return ( $home['scheme'] ?? 'https' ) . '://' . ( $home['host'] ?? '' ) . ( isset( $home['port'] ) ? ':' . $home['port'] : '' ) . $path;
    }

    /** Message about the last login from this form. */
    private static function message(): string {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Chooses one of our own messages.
        $result = isset( $_GET[ self::RESULT_PARAM ] ) && is_string( $_GET[ self::RESULT_PARAM ] ) ? sanitize_key( wp_unslash( $_GET[ self::RESULT_PARAM ] ) ) : '';
        if ( '' === $result ) {
            return '';
        }
        if ( 'failed' === $result ) {
            return __( 'That username or password is not right. Please try again.', 'lmscrafter-user-menu-redirects' );
        }
        if ( 'empty' === $result ) {
            return __( 'Enter your username and your password.', 'lmscrafter-user-menu-redirects' );
        }
        $message = get_transient( 'lmsc_rsum_msg_' . $result );
        return is_string( $message ) ? $message : '';
    }
}
