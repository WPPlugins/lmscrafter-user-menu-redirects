<?php
/**
 * Integrations
 *
 * One entry per supported plugin: its name, what it adds, and whether it is
 * active here. Home and the help page both read this list.
 *
 * @package LMSCRSUMRedirection
 * @since   6.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class LMSC_RSUM_Integrations
 *
 * @since 6.0.0
 */
final class LMSC_RSUM_Integrations {

    /**
     * Kinds of supported plugins.
     *
     * @return array<string,string>
     */
    public static function categories(): array {
        return [
            'lms'        => __( 'Courses', 'lmscrafter-user-menu-redirects' ),
            'membership' => __( 'Memberships', 'lmscrafter-user-menu-redirects' ),
            'ecommerce'  => __( 'Shop', 'lmscrafter-user-menu-redirects' ),
            'forms'      => __( 'Login forms', 'lmscrafter-user-menu-redirects' ),
            'other'      => __( 'Other', 'lmscrafter-user-menu-redirects' ),
        ];
    }

    /**
     * Every supported plugin.
     *
     * @return array<string,array{label:string,category:string,logo:string,ready:bool,by:string[],use:string}>
     */
    public static function products( LMSC_RSUM_Rule_Resolver $resolver ): array {
        $categories = self::categories();
        $products   = [];
        foreach ( $resolver->get_integration_features() as $feature ) {
            $key = $feature['product_key'];
            if ( ! isset( $products[ $key ] ) ) {
                $products[ $key ] = [
                    'label'    => $feature['product_label'],
                    'category' => isset( $categories[ $feature['group'] ] ) ? $feature['group'] : 'other',
                    'logo'     => '',
                    'ready'    => false,
                    'by'       => [],
                    'use'      => '',
                ];
            }
            if ( 'login_bridge' !== $feature['kind'] ) {
                // Types added by other code have no short name, so use the part after "Plugin:".
                $products[ $key ]['by'][] = '' !== $feature['by'] ? $feature['by'] : trim( (string) substr( (string) strrchr( ':' . $feature['feature_label'], ':' ), 1 ) );
            }
            $products[ $key ]['ready']      = $products[ $key ]['ready'] || $feature['ready'];

            $logo = (string) ( $feature['brand']['logo'] ?? '' );
            if ( '' !== $logo && basename( $logo ) === $logo && is_readable( LMSC_RSUM_PLUGIN_DIR . 'admin/images/integrations/' . $logo ) ) {
                $products[ $key ]['logo'] = LMSC_RSUM_PLUGIN_URL . 'admin/images/integrations/' . $logo;
            }
        }

        foreach ( $products as $key => $product ) {
            $products[ $key ]['use'] = $product['by']
                /* translators: %s: what a redirect can look at, such as "course or group". */
                ? sprintf( __( 'Redirect by %s', 'lmscrafter-user-menu-redirects' ), implode( __( ' or ', 'lmscrafter-user-menu-redirects' ), $product['by'] ) )
                : __( 'Your redirects work in its login form', 'lmscrafter-user-menu-redirects' );
        }
        foreach ( [ 'gravity-forms', 'wpforms' ] as $key ) {
            if ( isset( $products[ $key ] ) && ! $products[ $key ]['ready'] ) {
                $products[ $key ]['use'] = __( 'Your redirects work in its login form. Needs its User Registration add-on.', 'lmscrafter-user-menu-redirects' );
            }
        }
        return $products;
    }
}
