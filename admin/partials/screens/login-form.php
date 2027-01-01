<?php
/**
 * Login form: choose a design, change it with a live preview, and put it on
 * the site.
 *
 * In scope: $this->options (with defaults).
 *
 * @package LMSCRSUMRedirection
 * @since   6.0.0
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// This view is required from a class method; its variables are method-local.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$fields    = LMSC_RSUM_Login_Form::fields();
$groups    = [
    'words'   => __( 'Words', 'lmscrafter-user-menu-redirects' ),
    'style'   => __( 'Style', 'lmscrafter-user-menu-redirects' ),
    'options' => __( 'Options', 'lmscrafter-user-menu-redirects' ),
];
$login_url = (string) $this->options['login_url'];
$has_form  = LMSC_RSUM_Form_Designer::page_has_form( $login_url );
$page_id   = $has_form ? url_to_postid( $login_url ) : 0;

/** Print the control of one option. The script fills in the values. */
$control = static function ( string $key, array $field ): void {
    $id   = 'lmsc-form-' . str_replace( '_', '-', $key );
    $help = '<span class="lra-muted" id="' . esc_attr( $id ) . '-help">' . esc_html( $field['help'] ) . '</span>';
    echo '<div class="lra-control is-' . esc_attr( $field['type'] ) . '" data-option="' . esc_attr( $key ) . '">';
    // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- $help is escaped above.
    switch ( $field['type'] ) {
        case 'toggle':
            printf(
                '<span class="lra-switch"><input type="checkbox" role="switch" id="%1$s" aria-describedby="%1$s-help" /><span aria-hidden="true"></span></span><span class="lra-toggle-text"><label for="%1$s">%2$s</label>%3$s</span>',
                esc_attr( $id ),
                esc_html( $field['label'] ),
                $help
            );
            break;
        case 'color':
            printf(
                '<label for="%1$s">%2$s</label><span class="lra-color"><input type="text" maxlength="7" spellcheck="false" aria-label="%3$s" data-hex /><input type="color" id="%1$s" /></span>',
                esc_attr( $id ),
                esc_html( $field['label'] ),
                /* translators: %s: name of a color option. */
                esc_attr( sprintf( __( '%s: color code', 'lmscrafter-user-menu-redirects' ), $field['label'] ) )
            );
            break;
        case 'number':
            printf(
                '<label for="%1$s">%2$s</label><output for="%1$s"></output><input type="range" id="%1$s" min="%3$d" max="%4$d" />',
                esc_attr( $id ),
                esc_html( $field['label'] ),
                (int) $field['min'],
                (int) $field['max']
            );
            break;
        case 'select':
            printf( '<label for="%s">%s</label><select id="%s">', esc_attr( $id ), esc_html( $field['label'] ), esc_attr( $id ) );
            foreach ( $field['options'] as $value => $label ) {
                printf( '<option value="%s">%s</option>', esc_attr( $value ), esc_html( $label ) );
            }
            echo '</select>';
            break;
        case 'image':
            printf(
                '<span class="lra-label">%1$s</span><span class="lra-fields"><button type="button" class="lra-button" data-choose>%2$s</button><button type="button" class="lra-button is-plain" data-remove hidden>%3$s</button></span>%4$s',
                esc_html( $field['label'] ),
                /* translators: %s: "Logo" or "Picture". */
                esc_html( sprintf( __( 'Choose %s', 'lmscrafter-user-menu-redirects' ), strtolower( $field['label'] ) ) ),
                esc_html__( 'Remove', 'lmscrafter-user-menu-redirects' ),
                $help
            );
            break;
        default:
            printf(
                '<label for="%1$s">%2$s</label><input type="text" id="%1$s"%3$s aria-describedby="%1$s-help" />%4$s',
                esc_attr( $id ),
                esc_html( $field['label'] ),
                'url' === $field['type'] ? ' inputmode="url" list="lmsc-rsum-pages" autocomplete="off" placeholder="' . esc_attr__( 'Follow the Redirects page', 'lmscrafter-user-menu-redirects' ) . '"' : '',
                $help
            );
    }
    // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
    echo '</div>';
};
?>
<div class="lra-page-head">
    <div>
        <h2 class="lra-title"><?php esc_html_e( 'Login form', 'lmscrafter-user-menu-redirects' ); ?></h2>
        <p class="lra-muted"><?php esc_html_e( 'Design it once here. Every LoginRoute form on your site uses this design.', 'lmscrafter-user-menu-redirects' ); ?></p>
    </div>
</div>

<div class="lra-designer" id="lmsc-designer">
    <section class="lra-card lra-designer-panel" aria-label="<?php esc_attr_e( 'Form settings', 'lmscrafter-user-menu-redirects' ); ?>">
        <div class="lra-designer-controls">
            <div class="lra-control is-select">
                <label for="lmsc-form-design"><?php esc_html_e( 'Design', 'lmscrafter-user-menu-redirects' ); ?></label>
                <span class="lra-fields is-tight">
                    <select id="lmsc-form-design">
                        <?php foreach ( LMSC_RSUM_Login_Form::designs() as $design => $data ) : ?>
                            <option value="<?php echo esc_attr( $design ); ?>" data-text="<?php echo esc_attr( $data['text'] ); ?>"><?php echo esc_html( $data['label'] ); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="button" class="lra-button is-square" data-step="-1" aria-label="<?php esc_attr_e( 'Previous design', 'lmscrafter-user-menu-redirects' ); ?>"><?php LMSC_RSUM_Fields::print_icon( 'back', 18 ); ?></button>
                    <button type="button" class="lra-button is-square is-flipped" data-step="1" aria-label="<?php esc_attr_e( 'Next design', 'lmscrafter-user-menu-redirects' ); ?>"><?php LMSC_RSUM_Fields::print_icon( 'back', 18 ); ?></button>
                </span>
                <span class="lra-muted" data-design-text></span>
            </div>

            <div class="lra-segments" role="tablist" aria-label="<?php esc_attr_e( 'Form settings', 'lmscrafter-user-menu-redirects' ); ?>">
                <?php foreach ( $groups as $group => $label ) : ?>
                    <button type="button" role="tab" id="lmsc-tab-<?php echo esc_attr( $group ); ?>" aria-controls="lmsc-panel-<?php echo esc_attr( $group ); ?>" aria-selected="<?php echo 'words' === $group ? 'true' : 'false'; ?>"<?php echo 'words' === $group ? '' : ' tabindex="-1"'; ?>><?php echo esc_html( $label ); ?></button>
                <?php endforeach; ?>
            </div>

            <?php foreach ( $groups as $group => $label ) : ?>
                <?php $in_group = wp_list_filter( $fields, [ 'group' => $group ] ); ?>
                <div role="tabpanel" class="lra-designer-group" id="lmsc-panel-<?php echo esc_attr( $group ); ?>" aria-labelledby="lmsc-tab-<?php echo esc_attr( $group ); ?>"<?php echo 'words' === $group ? '' : ' hidden'; ?>>
                    <?php
                    foreach ( $in_group as $key => $field ) {
                        if ( empty( $field['more'] ) ) {
                            $control( $key, $field );
                        }
                    }
                    $more = wp_list_filter( $in_group, [ 'more' => true ] );
                    ?>
                    <?php if ( $more ) : ?>
                        <details class="lra-designer-more">
                            <summary><?php echo esc_html( 'words' === $group ? __( 'More words', 'lmscrafter-user-menu-redirects' ) : __( 'More colors and sizes', 'lmscrafter-user-menu-redirects' ) ); ?></summary>
                            <div class="lra-designer-group">
                                <?php
                                foreach ( $more as $key => $field ) {
                                    $control( $key, $field );
                                }
                                ?>
                            </div>
                        </details>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="lra-foot">
            <button type="button" class="lra-button is-primary" data-save><?php esc_html_e( 'Save design', 'lmscrafter-user-menu-redirects' ); ?></button>
            <button type="button" class="lra-button is-plain" data-reset><?php esc_html_e( 'Reset', 'lmscrafter-user-menu-redirects' ); ?></button>
            <span class="lra-muted" role="status" data-status></span>
        </div>
    </section>

    <section class="lra-card lra-designer-preview" aria-label="<?php esc_attr_e( 'Live preview', 'lmscrafter-user-menu-redirects' ); ?>">
        <div class="lra-designer-bar">
            <strong><?php esc_html_e( 'Live preview', 'lmscrafter-user-menu-redirects' ); ?></strong>
            <div class="lra-segments">
                <button type="button" aria-pressed="true" data-screen="wide"><?php esc_html_e( 'Computer', 'lmscrafter-user-menu-redirects' ); ?></button>
                <button type="button" aria-pressed="false" data-screen="phone"><?php esc_html_e( 'Phone', 'lmscrafter-user-menu-redirects' ); ?></button>
            </div>
        </div>
        <div class="lra-designer-stage">
            <iframe title="<?php esc_attr_e( 'Preview of your login form', 'lmscrafter-user-menu-redirects' ); ?>" src="<?php echo esc_url( LMSC_RSUM_Form_Designer::preview_url() ); ?>"></iframe>
        </div>
    </section>
</div>

<section class="lra-card lra-pad" id="lmsc-form-place">
    <div class="lra-head is-bare">
        <div>
            <h3><?php esc_html_e( 'Put it on your site', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <p class="lra-muted"><?php esc_html_e( 'You can still change a single form where you add it. Every form follows your redirects.', 'lmscrafter-user-menu-redirects' ); ?></p>
        </div>
        <?php if ( $page_id ) : ?>
            <div class="lra-actions">
                <a class="lra-button" href="<?php echo esc_url( $login_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View login page', 'lmscrafter-user-menu-redirects' ); ?></a>
                <a class="lra-button" href="<?php echo esc_url( (string) get_edit_post_link( $page_id, 'raw' ) ); ?>"><?php esc_html_e( 'Edit login page', 'lmscrafter-user-menu-redirects' ); ?></a>
            </div>
        <?php else : ?>
            <button type="button" class="lra-button is-primary" data-create-page><?php esc_html_e( 'Create a login page for me', 'lmscrafter-user-menu-redirects' ); ?></button>
        <?php endif; ?>
    </div>
    <div class="lra-places">
        <div>
            <strong><?php esc_html_e( 'Elementor', 'lmscrafter-user-menu-redirects' ); ?></strong>
            <p class="lra-muted"><?php esc_html_e( 'Search for the LoginRoute Login Form widget. Colors, fonts, and spacing are in its Style tab.', 'lmscrafter-user-menu-redirects' ); ?></p>
            <a class="lra-link" href="<?php echo esc_url( LMSC_RSUM_Settings::url( 'docs', [ 'topic' => 'elementor' ] ) ); ?>"><?php esc_html_e( 'Show me how', 'lmscrafter-user-menu-redirects' ); ?></a>
        </div>
        <div>
            <strong><?php esc_html_e( 'Gutenberg, Astra and Spectra', 'lmscrafter-user-menu-redirects' ); ?></strong>
            <p class="lra-muted"><?php esc_html_e( 'Add the Login Form block in the block editor. It works beside your Spectra blocks.', 'lmscrafter-user-menu-redirects' ); ?></p>
            <a class="lra-link" href="<?php echo esc_url( LMSC_RSUM_Settings::url( 'docs', [ 'topic' => 'block' ] ) ); ?>"><?php esc_html_e( 'Show me how', 'lmscrafter-user-menu-redirects' ); ?></a>
        </div>
        <div>
            <strong><?php esc_html_e( 'Divi and other builders', 'lmscrafter-user-menu-redirects' ); ?></strong>
            <p class="lra-muted"><?php esc_html_e( 'Paste this shortcode into a Text or Code module, a page, a widget, or a popup.', 'lmscrafter-user-menu-redirects' ); ?></p>
            <div class="lra-copy"><code>[<?php echo esc_html( LMSC_RSUM_Login_Form::SHORTCODE ); ?>]</code><button type="button" data-copy="[<?php echo esc_attr( LMSC_RSUM_Login_Form::SHORTCODE ); ?>]"><?php LMSC_RSUM_Fields::print_icon( 'copy', 16 ); ?><span><?php esc_html_e( 'Copy', 'lmscrafter-user-menu-redirects' ); ?></span></button></div>
        </div>
    </div>
</section>
