<?php
/**
 * Login Form Block
 *
 * Works in the block editor, the Site Editor, and beside Astra and Spectra
 * blocks. WordPress renders it, so the editor shows the real form.
 *
 * @package LMSCRSUMRedirection
 * @since   6.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class LMSC_RSUM_Login_Form_Block
 *
 * @since 6.0.0
 */
final class LMSC_RSUM_Login_Form_Block {

    /** Editor script handle, named in block.json. */
    const SCRIPT = 'lmsc-rsum-login-form-block';

    /** Register the block and its editor script. */
    public static function init(): void {
        wp_register_script(
            self::SCRIPT,
            LMSC_RSUM_PLUGIN_URL . 'admin/js/lmsc-rsum-login-form-block.js',
            [ 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n', 'wp-server-side-render' ],
            LMSC_RSUM_VERSION,
            true
        );
        wp_set_script_translations( self::SCRIPT, 'lmscrafter-user-menu-redirects', LMSC_RSUM_PLUGIN_DIR . 'languages' );
        add_action( 'enqueue_block_editor_assets', [ self::class, 'add_editor_data' ] );

        register_block_type(
            LMSC_RSUM_PLUGIN_DIR . 'blocks/login-form',
            [
                'attributes'      => self::attributes(),
                'render_callback' => [ self::class, 'render' ],
            ]
        );
    }

    /**
     * Every option of the form. None has a default, so a value that was never
     * set keeps following the saved design.
     *
     * @return array<string,array{type:string}>
     */
    private static function attributes(): array {
        $types = [ 'toggle' => 'boolean', 'number' => 'number' ];
        return array_map(
            static function ( array $field ) use ( $types ): array {
                return [ 'type' => $types[ $field['type'] ] ?? 'string' ];
            },
            LMSC_RSUM_Login_Form::fields()
        );
    }

    /** Give the editor the option list and the values each design starts with. */
    public static function add_editor_data(): void {
        $inherited = [];
        foreach ( array_keys( LMSC_RSUM_Login_Form::designs() ) as $design ) {
            $inherited[ $design ] = LMSC_RSUM_Login_Form::resolve( [ 'design' => $design ] );
        }
        $data = [
            'fields'    => LMSC_RSUM_Login_Form::fields(),
            'inherited' => $inherited,
            'design'    => LMSC_RSUM_Login_Form::resolve()['design'],
            'designer'  => current_user_can( 'manage_options' ) ? admin_url( 'admin.php?page=rsum-settings&tab=login-form' ) : '',
        ];
        wp_add_inline_script( self::SCRIPT, 'window.lmscRsumLoginFormBlock = ' . wp_json_encode( $data ) . ';', 'before' );
    }

    /**
     * Render the block.
     *
     * @param array<string,mixed> $attributes Values chosen in the editor.
     */
    public static function render( array $attributes ): string {
        $own = array_intersect_key( $attributes, LMSC_RSUM_Login_Form::fields() );
        if ( self::is_editor_preview() ) {
            return LMSC_RSUM_Login_Form::render( $own, true );
        }
        $form = LMSC_RSUM_Login_Form::render( $own );
        return '' === $form ? '' : sprintf( '<div %s>%s</div>', get_block_wrapper_attributes(), $form );
    }

    /** Whether the editor asked for this block on its own. */
    private static function is_editor_preview(): bool {
        global $wp;
        return defined( 'REST_REQUEST' ) && REST_REQUEST && false !== strpos( (string) ( $wp->query_vars['rest_route'] ?? '' ), '/block-renderer/' );
    }
}
