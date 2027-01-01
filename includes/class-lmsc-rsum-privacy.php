<?php
/**
 * Connects the plugin's own records to WordPress's privacy tools.
 *
 * @package LMSCRSUMRedirection
 * @since   5.7.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class LMSC_RSUM_Privacy {

    /** Identifies this plugin in Tools > Export and Erase Personal Data. */
    private const ID = 'lmscrafter-user-menu-redirects';

    /** Redirect records exported per request. */
    private const PER_PAGE = 100;

    /** Login data stored with the user. The rsum_ keys come from version 3. */
    private const USER_META = [
        'lmsc_rsum_login_count',
        'lmsc_rsum_last_login',
        'lmsc_rsum_first_login',
        'rsum_login_count',
        'rsum_last_login',
        'rsum_first_login',
    ];

    public static function init(): void {
        add_filter( 'wp_privacy_personal_data_exporters', [ self::class, 'register_exporter' ] );
        add_filter( 'wp_privacy_personal_data_erasers', [ self::class, 'register_eraser' ] );
        add_action( 'admin_init', [ self::class, 'suggest_policy_text' ] );

        // A deleted user's records go with the account. On a network, each site
        // keeps its own records and announces the removal separately.
        add_action( 'deleted_user', [ LMSC_RSUM_Redirect_Log::class, 'delete_for_user' ] );
        add_action( 'remove_user_from_blog', [ LMSC_RSUM_Redirect_Log::class, 'delete_for_user' ] );
    }

    /** @param array<string,mixed> $exporters */
    public static function register_exporter( $exporters ): array {
        $exporters[ self::ID ] = [
            'exporter_friendly_name' => __( 'LoginRoute records', 'lmscrafter-user-menu-redirects' ),
            'callback'               => [ self::class, 'export' ],
        ];
        return $exporters;
    }

    /** @param array<string,mixed> $erasers */
    public static function register_eraser( $erasers ): array {
        $erasers[ self::ID ] = [
            'eraser_friendly_name' => __( 'LoginRoute records', 'lmscrafter-user-menu-redirects' ),
            'callback'             => [ self::class, 'erase' ],
        ];
        return $erasers;
    }

    /**
     * Export one page of a person's records.
     *
     * @param string $email Address in the request.
     * @param int    $page  Page of records, from 1.
     * @return array{data: array<int,array<string,mixed>>, done: bool}
     */
    public static function export( $email, $page = 1 ): array {
        $user = get_user_by( 'email', (string) $email );
        if ( ! $user ) {
            return [ 'data' => [], 'done' => true ];
        }

        $page = max( 1, (int) $page );
        $data = 1 === $page ? self::export_logins( $user->ID ) : [];
        $log  = LMSC_RSUM_Redirect_Log::get_entries( [
            'user_id'  => $user->ID,
            'page'     => $page,
            'per_page' => self::PER_PAGE,
        ] );

        foreach ( $log['items'] as $entry ) {
            $data[] = [
                'group_id'    => 'lmsc-rsum-redirects',
                'group_label' => __( 'Login and logout redirects', 'lmscrafter-user-menu-redirects' ),
                'item_id'     => 'lmsc-rsum-redirect-' . (int) $entry['id'],
                'data'        => self::fields( [
                    __( 'Date', 'lmscrafter-user-menu-redirects' )        => $entry['created_at'],
                    __( 'Type', 'lmscrafter-user-menu-redirects' )        => $entry['redirect_type'],
                    __( 'Username', 'lmscrafter-user-menu-redirects' )    => $entry['username'],
                    __( 'Rule', 'lmscrafter-user-menu-redirects' )        => $entry['rule_detail'],
                    __( 'Destination', 'lmscrafter-user-menu-redirects' ) => $entry['destination_url'],
                    __( 'Login form', 'lmscrafter-user-menu-redirects' )  => $entry['source'],
                    __( 'IP address', 'lmscrafter-user-menu-redirects' )  => $entry['ip_address'],
                ] ),
            ];
        }

        return [ 'data' => $data, 'done' => $page >= $log['pages'] ];
    }

    /** @return array<int,array<string,mixed>> */
    private static function export_logins( int $user_id ): array {
        $date   = static function ( string $key ) use ( $user_id ): string {
            $time = (int) get_user_meta( $user_id, $key, true );
            return $time > 0 ? (string) wp_date( 'Y-m-d H:i:s', $time ) : '';
        };
        $fields = self::fields( [
            __( 'Number of logins', 'lmscrafter-user-menu-redirects' ) => (string) get_user_meta( $user_id, 'lmsc_rsum_login_count', true ),
            __( 'Last login', 'lmscrafter-user-menu-redirects' )       => $date( 'lmsc_rsum_last_login' ),
            __( 'First login', 'lmscrafter-user-menu-redirects' )      => $date( 'lmsc_rsum_first_login' ),
        ] );

        return empty( $fields ) ? [] : [ [
            'group_id'    => 'lmsc-rsum-logins',
            'group_label' => __( 'Logins', 'lmscrafter-user-menu-redirects' ),
            'item_id'     => 'lmsc-rsum-logins-' . $user_id,
            'data'        => $fields,
        ] ];
    }

    /**
     * Turn label => value pairs into export fields, without the empty ones.
     *
     * @param array<string,mixed> $values
     * @return array<int,array{name:string,value:string}>
     */
    private static function fields( array $values ): array {
        $fields = [];
        foreach ( $values as $name => $value ) {
            if ( '' !== (string) $value ) {
                $fields[] = [ 'name' => $name, 'value' => (string) $value ];
            }
        }
        return $fields;
    }

    /**
     * Erase a person's records.
     *
     * @param string $email Address in the request.
     * @return array<string,mixed>
     */
    public static function erase( $email ): array {
        $user    = get_user_by( 'email', (string) $email );
        $removed = false;
        $kept    = false;

        if ( $user ) {
            $deleted = LMSC_RSUM_Redirect_Log::delete_for_user( $user->ID );
            $removed = (int) $deleted > 0;
            $kept    = false === $deleted;
            foreach ( self::USER_META as $key ) {
                $removed = delete_user_meta( $user->ID, $key ) || $removed;
            }
        }

        return [
            'items_removed'  => $removed,
            'items_retained' => $kept,
            'messages'       => $kept ? [ __( 'The redirect records could not be deleted. Please try again.', 'lmscrafter-user-menu-redirects' ) ] : [],
            'done'           => true,
        ];
    }

    /** Offer wording for the site's privacy policy. */
    public static function suggest_policy_text(): void {
        if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
            return;
        }
        wp_add_privacy_policy_content(
            'LoginRoute',
            wp_kses_post( wpautop( __( 'If activity records are turned on under LoginRoute > Settings > Privacy, this site stores when you log in and log out, your username, the page you were sent to, and, if that option is on, your IP address without its last part. Redirect records are deleted automatically after the number of days set there, or when your account is deleted.', 'lmscrafter-user-menu-redirects' ) ) )
        );
    }
}
