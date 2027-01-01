<?php
/**
 * Admin Fields
 *
 * Small building blocks shared by every LoginRoute screen, so a switch or a
 * page field looks and works the same everywhere.
 *
 * @package LMSCRSUMRedirection
 * @since   6.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class LMSC_RSUM_Fields
 *
 * @since 6.0.0
 */
final class LMSC_RSUM_Fields {

    /** Line drawings used on the admin screens. */
    const ICONS = [
        'arrow'    => '<path d="M2 12h19M15 6l6 6-6 6"/>',
        'back'     => '<path d="M20 12H5M11 6l-6 6 6 6"/>',
        'check'    => '<path d="M5 12.5l4.5 4.5L19 7"/>',
        'copy'     => '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 0 1 2-2h8"/>',
        'download' => '<path d="M12 4v11M7 11l5 5 5-5M5 20h14"/>',
        'edit'     => '<path d="M4 20h4L19 9l-4-4L4 16z"/>',
        'grip'     => '<path d="M5 9h14M5 15h14"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'remove'   => '<path d="M6 6l12 12M18 6L6 18"/>',
        'up'       => '<path d="M6 15l6-6 6 6"/>',
        'warning'  => '<path d="M12 4l9 16H3zM12 10v4M12 17v.1"/>',
    ];

    /** Form field name of one option. */
    public static function name( string $key ): string {
        return 'lmsc_rsum_options[' . $key . ']';
    }

    /** Inline SVG of one of the drawings above. */
    public static function icon( string $name, int $size = 20 ): string {
        return sprintf(
            '<svg class="lra-icon" width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%2$s</svg>',
            $size,
            self::ICONS[ $name ]
        );
    }

    /** Print one of the drawings above. */
    public static function print_icon( string $name, int $size = 20 ): void {
        echo self::icon( $name, $size ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup from this class.
    }

    /**
     * Print a dropdown for one option.
     *
     * @param array<string,mixed>      $options Plugin options.
     * @param array<string|int,string> $choices Value => label.
     */
    public static function select( array $options, string $key, array $choices, string $id, string $label = '' ): void {
        printf(
            '<select id="%s" name="%s"%s>',
            esc_attr( $id ),
            esc_attr( self::name( $key ) ),
            '' !== $label ? ' aria-label="' . esc_attr( $label ) . '"' : ''
        );
        foreach ( $choices as $value => $text ) {
            printf( '<option value="%s"%s>%s</option>', esc_attr( (string) $value ), selected( (string) ( $options[ $key ] ?? '' ), (string) $value, false ), esc_html( $text ) );
        }
        echo '</select>';
    }

    /** Print a page field that suggests published pages. */
    public static function page( string $name, string $value, string $id, string $placeholder = '', string $described_by = '' ): void {
        printf(
            '<input type="text" inputmode="url" id="%s" name="%s" value="%s" placeholder="%s" list="lmsc-rsum-pages" autocomplete="off"%s />',
            esc_attr( $id ),
            esc_attr( $name ),
            esc_attr( $value ),
            esc_attr( $placeholder ),
            '' !== $described_by ? ' aria-describedby="' . esc_attr( $described_by ) . '"' : ''
        );
    }

    /** Print the page suggestions once per screen. */
    public static function page_list(): void {
        echo '<datalist id="lmsc-rsum-pages">';
        foreach ( get_pages( [ 'post_status' => 'publish', 'sort_column' => 'post_title' ] ) as $page ) {
            printf( '<option value="%s">%s</option>', esc_url( (string) get_permalink( $page ) ), esc_html( get_the_title( $page ) ) );
        }
        echo '</datalist>';
    }

    /** Print a switch. */
    public static function toggle( string $key, bool $on, string $title, string $help = '' ): void {
        $id = 'lmsc-' . str_replace( '_', '-', $key );
        printf(
            '<span class="lra-switch"><input type="checkbox" role="switch" id="%1$s" name="%2$s" value="1"%3$s%4$s /><span aria-hidden="true"></span></span><span class="lra-toggle-text"><label for="%1$s">%5$s</label>%6$s</span>',
            esc_attr( $id ),
            esc_attr( self::name( $key ) ),
            checked( $on, true, false ),
            '' !== $help ? ' aria-describedby="' . esc_attr( $id ) . '-help"' : '',
            esc_html( $title ),
            '' !== $help ? '<span class="lra-muted" id="' . esc_attr( $id ) . '-help">' . esc_html( $help ) . '</span>' : ''
        );
    }

    /** Print role checkboxes. People who manage the site are never locked out, so they are not offered. */
    public static function roles( string $key, array $chosen ): void {
        echo '<div class="lra-roles">';
        foreach ( self::member_roles() as $role => $name ) {
            printf(
                '<label class="lra-check"><input type="checkbox" name="%s[]" value="%s"%s /> %s</label>',
                esc_attr( self::name( $key ) ),
                esc_attr( $role ),
                checked( in_array( $role, $chosen, true ), true, false ),
                esc_html( $name )
            );
        }
        echo '</div>';
    }

    /**
     * Roles that cannot manage the site.
     *
     * @return array<string,string> Role => translated name.
     */
    public static function member_roles(): array {
        $roles = [];
        foreach ( wp_roles()->roles as $key => $role ) {
            if ( empty( $role['capabilities']['manage_options'] ) ) {
                $roles[ $key ] = translate_user_role( $role['name'] );
            }
        }
        return $roles;
    }

    /** Print the save button and the "unsaved" note of a settings screen. */
    public static function save_bar(): void {
        printf(
            '<div class="lra-save"><button type="submit" class="lra-button is-primary">%s</button><span class="lra-muted" role="status" data-unsaved="%s">%s</span></div>',
            esc_html__( 'Save changes', 'lmscrafter-user-menu-redirects' ),
            esc_attr__( 'You have unsaved changes', 'lmscrafter-user-menu-redirects' ),
            esc_html__( 'All changes saved', 'lmscrafter-user-menu-redirects' )
        );
    }

    /** Print where a menu link opens right now. */
    public static function opens( array $page, string $hidden_message = '' ): void {
        if ( isset( $page['available'] ) && ! $page['available'] ) {
            echo '<span class="lra-opens is-hidden">' . esc_html( $hidden_message ) . '</span>';
            return;
        }
        printf(
            '<span class="lra-opens">%s <a href="%s" target="_blank" rel="noopener noreferrer">%s<span class="screen-reader-text"> %s</span></a></span>',
            /* translators: %s: which page is used, for example "WooCommerce My Account". */
            esc_html( sprintf( __( '%s:', 'lmscrafter-user-menu-redirects' ), $page['label'] ) ),
            esc_url( $page['url'] ),
            esc_html( self::short_url( $page['url'] ) ),
            esc_html__( '(opens in a new tab)', 'lmscrafter-user-menu-redirects' )
        );
    }

    /** An address without this site's own domain, or "Home page" for the front page. */
    public static function short_url( string $url ): string {
        $home = (string) wp_parse_url( home_url(), PHP_URL_HOST );
        if ( '' === $home || $home !== (string) wp_parse_url( $url, PHP_URL_HOST ) ) {
            return (string) preg_replace( '#^https?://#', '', str_replace( [ '{{home_url}}', '{{site_url}}', '{{website_url}}' ], '', $url ) );
        }
        $path  = rawurldecode( (string) wp_parse_url( $url, PHP_URL_PATH ) );
        $query = (string) wp_parse_url( $url, PHP_URL_QUERY );
        if ( '' === $query && untrailingslashit( $path ) === untrailingslashit( (string) wp_parse_url( home_url(), PHP_URL_PATH ) ) ) {
            return __( 'Home page', 'lmscrafter-user-menu-redirects' );
        }
        return '' === $query ? $path : $path . '?' . $query;
    }

    /** One of the "Everyone else" settings in a few words. */
    public static function describe_default( string $type, string $url ): string {
        $labels = [
            'home'     => __( 'Home page', 'lmscrafter-user-menu-redirects' ),
            'login'    => __( 'Login page', 'lmscrafter-user-menu-redirects' ),
            'referrer' => __( 'The page they came from', 'lmscrafter-user-menu-redirects' ),
        ];
        if ( isset( $labels[ $type ] ) ) {
            return $labels[ $type ];
        }
        if ( 'custom' !== $type || '' === $url ) {
            return __( 'WordPress default', 'lmscrafter-user-menu-redirects' );
        }
        $page = url_to_postid( $url );
        return $page ? html_entity_decode( get_the_title( $page ), ENT_QUOTES, 'UTF-8' ) : self::short_url( $url );
    }
}
