<?php
/**
 * Form Designer
 *
 * Live preview, saving, and the one-click login page of the Login form screen.
 *
 * @package LMSCRSUMRedirection
 * @since   6.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class LMSC_RSUM_Form_Designer
 *
 * @since 6.0.0
 */
final class LMSC_RSUM_Form_Designer {

    /** Nonce action for every request of the designer. */
    const ACTION = 'lmsc_rsum_form_designer';

    /** Address parameter of the preview page. */
    const PREVIEW_PARAM = 'loginroute_preview';

    /** Script handle. */
    const SCRIPT = 'lmsc-rsum-form-designer';

    /** Register the hooks. */
    public static function init(): void {
        add_action( 'wp_ajax_lmsc_rsum_form_preview', [ self::class, 'ajax_preview' ] );
        add_action( 'wp_ajax_lmsc_rsum_form_save', [ self::class, 'ajax_save' ] );
        add_action( 'wp_ajax_lmsc_rsum_form_page', [ self::class, 'ajax_create_page' ] );
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- render_preview_page() checks the nonce.
        if ( isset( $_GET[ self::PREVIEW_PARAM ] ) ) {
            add_action( 'template_redirect', [ self::class, 'render_preview_page' ], 0 );
        }
    }

    /** Load the designer on the Login form screen. */
    public static function enqueue(): void {
        wp_enqueue_media();
        wp_enqueue_script( self::SCRIPT, LMSC_RSUM_PLUGIN_URL . 'admin/js/lmsc-rsum-form-designer.js', [ 'lmsc-rsum-admin' ], LMSC_RSUM_VERSION, true );

        $defaults = [];
        foreach ( array_keys( LMSC_RSUM_Login_Form::designs() ) as $design ) {
            $defaults[ $design ] = LMSC_RSUM_Login_Form::defaults( $design );
        }
        wp_localize_script(
            self::SCRIPT,
            'lmscRsumDesigner',
            [
                'nonce'    => wp_create_nonce( self::ACTION ),
                'own'      => (object) LMSC_RSUM_Login_Form::saved(),
                'defaults' => $defaults,
                'fields'   => LMSC_RSUM_Login_Form::fields(),
                'loginUrl' => (string) ( LMSC_RSUM_Activator::with_defaults( get_option( 'lmsc_rsum_options', [] ) )['login_url'] ),
                'i18n'     => [
                    'saving'       => __( 'Saving…', 'lmscrafter-user-menu-redirects' ),
                    'saved'        => __( 'Design saved', 'lmscrafter-user-menu-redirects' ),
                    'unsaved'      => __( 'You have unsaved changes', 'lmscrafter-user-menu-redirects' ),
                    'previewError' => __( 'The preview could not load. Reload the page and try again.', 'lmscrafter-user-menu-redirects' ),
                    'picture'      => __( 'Choose a picture', 'lmscrafter-user-menu-redirects' ),
                    'usePicture'   => __( 'Use this picture', 'lmscrafter-user-menu-redirects' ),
                    'resetTitle'   => __( 'Start this design again?', 'lmscrafter-user-menu-redirects' ),
                    'resetText'    => __( 'Your words, colors, and options go back to how this design came. Nothing changes on your site until you save.', 'lmscrafter-user-menu-redirects' ),
                    'reset'        => __( 'Start again', 'lmscrafter-user-menu-redirects' ),
                    'replaceTitle' => __( 'Use the new page as your login page?', 'lmscrafter-user-menu-redirects' ),
                    /* translators: %s: address of the current login page. */
                    'replaceText'  => __( 'Your login link opens %s now. It will open the new page instead. The old page stays.', 'lmscrafter-user-menu-redirects' ),
                    'replace'      => __( 'Create page', 'lmscrafter-user-menu-redirects' ),
                    'creating'     => __( 'Creating…', 'lmscrafter-user-menu-redirects' ),
                ],
            ]
        );
    }

    /** Address of the page inside the preview frame. */
    public static function preview_url(): string {
        return add_query_arg( self::PREVIEW_PARAM, wp_create_nonce( self::ACTION ), home_url( '/' ) );
    }

    /**
     * An empty page in the site's own theme that shows only the form.
     *
     * Seeing the form with the theme's fonts and styles is the point of it, so
     * it runs the theme's head and footer like any other page.
     */
    public static function render_preview_page(): void {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput -- This line is the nonce check.
        if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( (string) wp_unslash( $_GET[ self::PREVIEW_PARAM ] ), self::ACTION ) ) {
            return;
        }
        show_admin_bar( false );
        wp_enqueue_style( LMSC_RSUM_Login_Form::HANDLE );
        nocache_headers();

        $admin  = wp_parse_url( admin_url() );
        $origin = $admin['scheme'] . '://' . $admin['host'] . ( isset( $admin['port'] ) ? ':' . $admin['port'] : '' );
        ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="robots" content="noindex" />
    <?php wp_head(); ?>
    <style>html, body { min-height: 0 !important; margin: 0 !important; } #loginroute-preview { padding: 32px 20px; }</style>
</head>
<body <?php body_class( 'loginroute-preview' ); ?>>
    <div id="loginroute-preview"><?php echo LMSC_RSUM_Login_Form::render( [], true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Every value is escaped while the form is built. ?></div>
    <script>
    (function (admin) {
        var root = document.getElementById('loginroute-preview');
        function report() { parent.postMessage({ loginroute: 'height', height: Math.ceil(root.getBoundingClientRect().height) }, admin); }
        window.addEventListener('message', function (event) {
            if (event.origin !== admin || event.source !== parent || !event.data || typeof event.data.loginroute !== 'string') { return; }
            root.innerHTML = event.data.loginroute;
            report();
        });
        new ResizeObserver(report).observe(root);
        report();
    }(<?php echo wp_json_encode( $origin ); ?>));
    </script>
    <?php wp_footer(); ?>
</body>
</html>
        <?php
        exit;
    }

    /** Check the request and return the design it carries. */
    private static function read_request(): array {
        check_ajax_referer( self::ACTION, 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => __( 'Insufficient permissions.', 'lmscrafter-user-menu-redirects' ) ], 403 );
        }
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- LMSC_RSUM_Login_Form::clean() checks every value.
        $design = isset( $_POST['design'] ) ? json_decode( (string) wp_unslash( $_POST['design'] ), true ) : [];
        return is_array( $design ) ? $design : [];
    }

    /** HTML of a design that is not saved yet. */
    public static function ajax_preview(): void {
        $own = self::read_request();
        wp_send_json_success(
            [
                'html'     => LMSC_RSUM_Login_Form::render( [], true, $own ),
                'settings' => LMSC_RSUM_Login_Form::resolve( [], $own ),
            ]
        );
    }

    /** Save the design every form starts from. */
    public static function ajax_save(): void {
        $own     = self::read_request();
        $options = get_option( 'lmsc_rsum_options', [] );
        $options = is_array( $options ) ? $options : [];

        $options['login_form'] = LMSC_RSUM_Login_Form::clean_for_saving( $own );
        update_option( 'lmsc_rsum_options', $options );
        wp_send_json_success( [ 'own' => (object) $options['login_form'] ] );
    }

    /** Save the design on screen, create a page with the form, and make it the login page. */
    public static function ajax_create_page(): void {
        $own  = self::read_request();
        $page = wp_insert_post(
            [
                'post_type'    => 'page',
                'post_status'  => 'publish',
                'post_title'   => __( 'Log in', 'lmscrafter-user-menu-redirects' ),
                'post_name'    => 'login',
                'post_content' => '<!-- wp:loginroute/login-form /-->',
            ],
            true
        );
        if ( is_wp_error( $page ) ) {
            wp_send_json_error( [ 'message' => $page->get_error_message() ], 500 );
        }

        $options = get_option( 'lmsc_rsum_options', [] );
        $options = is_array( $options ) ? $options : [];

        $options['login_form'] = LMSC_RSUM_Login_Form::clean_for_saving( $own );
        $options['login_url']  = (string) get_permalink( $page );
        update_option( 'lmsc_rsum_options', $options );
        wp_send_json_success( [ 'url' => $options['login_url'] ] );
    }

    /** Whether the page behind an address holds the LoginRoute form. */
    public static function page_has_form( string $url ): bool {
        $id = '' !== $url ? url_to_postid( $url ) : 0;
        if ( ! $id ) {
            return false;
        }
        $content = (string) get_post_field( 'post_content', $id ) . (string) get_post_meta( $id, '_elementor_data', true );
        return has_block( 'loginroute/login-form', $id )
            || false !== strpos( $content, '[' . LMSC_RSUM_Login_Form::SHORTCODE )
            || false !== strpos( $content, 'loginroute-login-form' );
    }
}
