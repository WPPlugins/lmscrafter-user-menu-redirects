<?php
/**
 * LoginRoute Login Form widget for Elementor
 *
 * Loaded only when Elementor asks for widgets. Colors and sizes are CSS
 * controls, so global colors and per-device values work.
 *
 * @package LMSCRSUMRedirection
 * @since   6.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;

/**
 * Class LMSC_RSUM_Login_Form_Elementor
 *
 * @since 6.0.0
 */
class LMSC_RSUM_Login_Form_Elementor extends \Elementor\Widget_Base {

    /** Element every color and size variable is set on. */
    const BOX = '{{WRAPPER}} .lr-login .lr-login__box';

    /** Widget name saved in Elementor pages. */
    public function get_name() {
        return 'loginroute-login-form';
    }

    /** Name in the widget panel. */
    public function get_title() {
        return esc_html__( 'LoginRoute Login Form', 'lmscrafter-user-menu-redirects' );
    }

    /** Icon in the widget panel. */
    public function get_icon() {
        return 'eicon-lock-user';
    }

    /** Panel section. */
    public function get_categories() {
        return [ 'general' ];
    }

    /** Words that find the widget. */
    public function get_keywords() {
        return [ 'login', 'log in', 'sign in', 'form', 'user', 'account', 'loginroute' ];
    }

    /** Styles needed by the widget. */
    public function get_style_depends() {
        return [ LMSC_RSUM_Login_Form::HANDLE ];
    }

    /** Scripts needed by the widget. */
    public function get_script_depends() {
        return [ LMSC_RSUM_Login_Form::HANDLE ];
    }

    /** The output depends on who is looking, so Elementor must not cache it. */
    protected function is_dynamic_content(): bool {
        return true;
    }

    /** All controls, built from the form's own option list. */
    protected function register_controls() {
        $this->section( 'design', __( 'Design', 'lmscrafter-user-menu-redirects' ), Controls_Manager::TAB_CONTENT, [ 'design', 'image', 'image_side', 'logo' ] );
        $this->section( 'words', __( 'Words', 'lmscrafter-user-menu-redirects' ), Controls_Manager::TAB_CONTENT, $this->keys( 'words' ) );
        $this->section( 'options', __( 'Options', 'lmscrafter-user-menu-redirects' ), Controls_Manager::TAB_CONTENT, $this->keys( 'options' ) );

        $box    = self::BOX;
        $parts  = '{{WRAPPER}} .lr-login ';
        $button = $parts . '.lr-login__button.lr-login__button';

        $this->section(
            'box',
            __( 'Box', 'lmscrafter-user-menu-redirects' ),
            Controls_Manager::TAB_STYLE,
            [ 'width', 'align', 'padding', 'gap', 'bg', 'radius', 'shadow' ],
            function () use ( $box ): void {
                $this->add_group_control( Group_Control_Border::get_type(), [ 'name' => 'box_border', 'selector' => $box ] );
                $this->add_group_control( Group_Control_Box_Shadow::get_type(), [ 'name' => 'box_shadow', 'selector' => $box ] );
            }
        );
        $this->section(
            'heading',
            __( 'Logo and heading', 'lmscrafter-user-menu-redirects' ),
            Controls_Manager::TAB_STYLE,
            [ 'logo_width', 'head_align', 'text_color', 'muted', 'title_size' ],
            function () use ( $parts ): void {
                $this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'title_type', 'label' => __( 'Heading font', 'lmscrafter-user-menu-redirects' ), 'selector' => $parts . '.lr-login__title' ] );
                $this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'text_type', 'label' => __( 'Text font', 'lmscrafter-user-menu-redirects' ), 'selector' => $parts . '.lr-login__text' ] );
            }
        );
        $this->section(
            'fields',
            __( 'Fields', 'lmscrafter-user-menu-redirects' ),
            Controls_Manager::TAB_STYLE,
            [ 'text_size', 'field_height', 'field_radius', 'field_bg', 'line' ],
            function () use ( $parts ): void {
                $this->add_control( 'focus_line', [ 'label' => __( 'Border of the active field', 'lmscrafter-user-menu-redirects' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ $parts . '.lr-login__control:focus-within' => 'border-color: {{VALUE}};' ] ] );
                $this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'label_type', 'label' => __( 'Label font', 'lmscrafter-user-menu-redirects' ), 'selector' => $parts . '.lr-login__label' ] );
                $this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'input_type', 'label' => __( 'Field font', 'lmscrafter-user-menu-redirects' ), 'selector' => $parts . '.lr-login__input.lr-login__input' ] );
            }
        );
        $this->section(
            'button',
            __( 'Button and links', 'lmscrafter-user-menu-redirects' ),
            Controls_Manager::TAB_STYLE,
            [ 'accent', 'on', 'link', 'button_width' ],
            function () use ( $button, $parts ): void {
                $this->add_control( 'button_hover', [ 'label' => __( 'Button under the mouse', 'lmscrafter-user-menu-redirects' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ $button . ':hover' => 'background: {{VALUE}}; filter: none;' ] ] );
                $this->add_control( 'button_hover_text', [ 'label' => __( 'Button text under the mouse', 'lmscrafter-user-menu-redirects' ), 'type' => Controls_Manager::COLOR, 'selectors' => [ $button . ':hover' => 'color: {{VALUE}};' ] ] );
                $this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'button_type', 'label' => __( 'Button font', 'lmscrafter-user-menu-redirects' ), 'selector' => $button ] );
                $this->add_group_control( Group_Control_Typography::get_type(), [ 'name' => 'link_type', 'label' => __( 'Link font', 'lmscrafter-user-menu-redirects' ), 'selector' => $parts . '.lr-login__link.lr-login__link' ] );
            }
        );
    }

    /** Option names of one group. */
    private function keys( string $group ): array {
        return array_keys( wp_list_filter( LMSC_RSUM_Login_Form::fields(), [ 'group' => $group ] ) );
    }

    /** One panel section with the named options and, if given, extra controls. */
    private function section( string $id, string $label, string $tab, array $keys, ?callable $extra = null ): void {
        $this->start_controls_section( 'section_' . $id, [ 'label' => esc_html( $label ), 'tab' => $tab ] );
        foreach ( $keys as $key ) {
            $this->add_option( $key, LMSC_RSUM_Login_Form::fields()[ $key ] );
        }
        if ( $extra ) {
            $extra();
        }
        $this->end_controls_section();
    }

    /** Turn one option of the form into an Elementor control. */
    private function add_option( string $key, array $field ): void {
        $saved   = LMSC_RSUM_Login_Form::saved() + wp_list_pluck( LMSC_RSUM_Login_Form::fields(), 'default' );
        $control = [
            'label'       => esc_html( $field['label'] ),
            'description' => esc_html( $field['help'] ),
        ];

        $condition = [];
        if ( ! empty( $field['designs'] ) ) {
            $condition['design'] = $field['designs'];
        }
        if ( ! empty( $field['not_designs'] ) ) {
            $condition['design!'] = $field['not_designs'];
        }
        if ( 'logo' === ( $field['needs'] ?? '' ) ) {
            $condition['logo[url]!'] = '';
        } elseif ( 'show_remember' === ( $field['needs'] ?? '' ) ) {
            $condition['show_remember!'] = 'no';
        }
        if ( $condition ) {
            $control['condition'] = $condition;
        }

        switch ( $field['type'] ) {
            case 'number':
                $this->add_responsive_control(
                    $key,
                    $control + [
                        'type'       => Controls_Manager::SLIDER,
                        'size_units' => [ 'px' ],
                        'range'      => [ 'px' => [ 'min' => $field['min'], 'max' => $field['max'] ] ],
                        'selectors'  => [ self::BOX => '--lr-' . $field['var'] . ': {{SIZE}}{{UNIT}};' ],
                    ]
                );
                return;
            case 'color':
                $control += [ 'type' => Controls_Manager::COLOR, 'selectors' => [ self::BOX => '--lr-' . $field['var'] . ': {{VALUE}};' ] ];
                if ( 'accent' === $key ) {
                    // Rendering again picks readable colors for the button text and links.
                    $control['render_type'] = 'template';
                }
                break;
            case 'image':
                $control += [ 'type' => Controls_Manager::MEDIA, 'media_types' => [ 'image' ], 'default' => $this->media( (string) $saved[ $key ] ), 'dynamic' => [ 'active' => true ] ];
                break;
            case 'toggle':
                // Some designs switch this on or off themselves, so leave room for "as designed".
                $control += [
                    'type'    => Controls_Manager::SELECT,
                    'default' => '',
                    'options' => [
                        ''    => esc_html__( 'As in the design', 'lmscrafter-user-menu-redirects' ),
                        'yes' => esc_html__( 'Yes', 'lmscrafter-user-menu-redirects' ),
                        'no'  => esc_html__( 'No', 'lmscrafter-user-menu-redirects' ),
                    ],
                ];
                break;
            case 'select':
                $control += [ 'type' => Controls_Manager::SELECT, 'options' => $field['options'] ];
                if ( 'style' === $field['group'] ) {
                    $control['options'] = [ '' => esc_html__( 'As in the design', 'lmscrafter-user-menu-redirects' ) ] + $field['options'];
                    $control['default'] = '';
                } else {
                    $control['default'] = $saved[ $key ];
                }
                break;
            case 'url':
                $control += [ 'type' => Controls_Manager::URL, 'options' => false, 'default' => [ 'url' => $saved[ $key ] ], 'dynamic' => [ 'active' => true ] ];
                break;
            default:
                $control += [ 'type' => Controls_Manager::TEXT, 'label_block' => true, 'default' => $saved[ $key ], 'dynamic' => [ 'active' => true ] ];
        }
        $this->add_control( $key, $control );
    }

    /** Saved picture in the shape Elementor's media control uses. */
    private function media( string $image ): array {
        if ( ! ctype_digit( $image ) ) {
            return [ 'url' => $image, 'id' => '' ];
        }
        return [ 'url' => (string) wp_get_attachment_image_url( (int) $image, 'large' ), 'id' => (int) $image ];
    }

    /** Print the form with the values that are not plain CSS. */
    protected function render() {
        $settings = $this->get_settings_for_display();
        $own      = [];
        foreach ( LMSC_RSUM_Login_Form::fields() as $key => $field ) {
            $value = $settings[ $key ] ?? null;
            if ( null === $value || 'number' === $field['type'] || ( 'color' === $field['type'] && 'accent' !== $key ) ) {
                continue;
            }
            if ( in_array( $field['type'], [ 'image', 'url' ], true ) ) {
                $value = is_array( $value ) ? (string) ( ! empty( $value['id'] ) ? $value['id'] : ( $value['url'] ?? '' ) ) : '';
            } elseif ( '' === $value && 'text' !== $field['type'] ) {
                continue;
            }
            $own[ $key ] = $value;
        }

        // A global color is stored as a reference, which Elementor prints as a CSS variable.
        $global = (string) ( $this->get_settings( '__globals__' )['accent'] ?? '' );
        if ( preg_match( '/[?&]id=([a-z0-9_-]+)/i', $global, $match ) ) {
            $own['accent'] = 'var(--e-global-color-' . $match[1] . ')';
        }

        $elementor = \Elementor\Plugin::$instance;
        $preview   = $elementor->editor->is_edit_mode() || $elementor->preview->is_preview_mode();
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Every value is escaped while the form is built.
        echo LMSC_RSUM_Login_Form::render( $own, $preview );
    }
}
