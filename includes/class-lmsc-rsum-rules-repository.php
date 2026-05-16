<?php
/**
 * Rules Repository — CRUD wrapper around the new v5 unified rules option.
 *
 * Rules are stored in the `lmsc_rsum_rules` option (separate from v4's
 * `lmsc_rsum_options`) so v4 settings are NEVER touched by the v5 UI.
 *
 * Schema for one rule:
 *   [
 *     'id'              => int,        // microtime-derived unique id
 *     'condition_type'  => string,     // slug from the condition-type registry
 *     'condition_value' => string,     // value (id, slug, free text — type-specific)
 *     'login_url'       => string,     // redirect-after-login URL (empty → don't intercept)
 *     'logout_url'      => string,     // redirect-after-logout URL (empty → don't intercept)
 *     'order'           => int,        // ascending = higher priority
 *     'enabled'         => bool,
 *   ]
 *
 * @package LMSCRSUMRedirection
 * @since   4.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class LMSC_RSUM_Rules_Repository {

    const OPTION_KEY = 'lmsc_rsum_rules';

    /** @var array<int, array<string,mixed>>|null in-process cache */
    private static ?array $cache = null;

    /**
     * Return all rules, keyed by id.
     *
     * @return array<int, array<string,mixed>>
     */
    public static function all(): array {
        if ( self::$cache === null ) {
            $stored = get_option( self::OPTION_KEY, [] );
            if ( ! is_array( $stored ) ) {
                $stored = [];
            }
            self::$cache = $stored;
        }
        return self::$cache;
    }

    /**
     * Return enabled rules sorted by `order` ASC, then by id ASC for stability.
     *
     * @return array<int, array<string,mixed>>
     */
    public static function get_enabled_ordered(): array {
        $rules = array_filter( self::all(), fn( $r ) => ! empty( $r['enabled'] ) );
        uasort( $rules, function ( $a, $b ) {
            $oa = (int) ( $a['order'] ?? 0 );
            $ob = (int) ( $b['order'] ?? 0 );
            if ( $oa === $ob ) {
                return (int) ( $a['id'] ?? 0 ) <=> (int) ( $b['id'] ?? 0 );
            }
            return $oa <=> $ob;
        } );
        return $rules;
    }

    /**
     * Get one rule by id, or null.
     *
     * @param int $id
     * @return array<string,mixed>|null
     */
    public static function find( int $id ): ?array {
        $rules = self::all();
        return $rules[ $id ] ?? null;
    }

    /**
     * Insert or update a rule. Returns the stored id.
     *
     * @param array<string,mixed> $data
     * @return int
     */
    public static function save( array $data ): int {
        $rules = self::all();
        $id    = isset( $data['id'] ) ? (int) $data['id'] : 0;

        if ( $id <= 0 || ! isset( $rules[ $id ] ) ) {
            // New rule — generate id from microtime (collision-resistant for human input rate).
            $id = (int) ( microtime( true ) * 1000 );
            // Avoid collision if user is mashing the save button.
            while ( isset( $rules[ $id ] ) ) {
                $id++;
            }
        }

        $sanitized = self::sanitize_rule( $data, $id );
        $rules[ $id ] = $sanitized;

        update_option( self::OPTION_KEY, $rules, false ); // autoload = no — resolver loads on demand
        self::$cache = $rules;

        return $id;
    }

    /**
     * Toggle a rule's enabled flag.
     *
     * @param int  $id
     * @param bool $enabled
     * @return bool true if a rule was updated.
     */
    public static function set_enabled( int $id, bool $enabled ): bool {
        $rules = self::all();
        if ( ! isset( $rules[ $id ] ) ) {
            return false;
        }
        $rules[ $id ]['enabled'] = $enabled;
        update_option( self::OPTION_KEY, $rules, false );
        self::$cache = $rules;
        return true;
    }

    /**
     * Delete a rule.
     */
    public static function delete( int $id ): bool {
        $rules = self::all();
        if ( ! isset( $rules[ $id ] ) ) {
            return false;
        }
        unset( $rules[ $id ] );
        update_option( self::OPTION_KEY, $rules, false );
        self::$cache = $rules;
        return true;
    }

    /**
     * Update only the `order` field on a set of rules (used by drag-drop reorder).
     *
     * @param array<int,int> $id_to_order   Map of rule_id => new order.
     */
    public static function reorder( array $id_to_order ): void {
        $rules = self::all();
        foreach ( $id_to_order as $id => $order ) {
            $id = (int) $id;
            if ( isset( $rules[ $id ] ) ) {
                $rules[ $id ]['order'] = (int) $order;
            }
        }
        update_option( self::OPTION_KEY, $rules, false );
        self::$cache = $rules;
    }

    /**
     * Validate and sanitise one rule before storage.
     *
     * @param array<string,mixed> $data
     */
    public static function sanitize_rule( array $data, int $id ): array {
        $source = '';
        if ( isset( $data['source'] ) && is_string( $data['source'] ) ) {
            $source = sanitize_key( $data['source'] );
        }
        return [
            'id'              => $id,
            'condition_type'  => sanitize_key( $data['condition_type'] ?? 'always' ),
            'condition_value' => is_scalar( $data['condition_value'] ?? '' )
                                  ? sanitize_text_field( (string) ( $data['condition_value'] ?? '' ) )
                                  : '',
            'login_url'       => esc_url_raw( $data['login_url'] ?? '' ),
            'logout_url'      => esc_url_raw( $data['logout_url'] ?? '' ),
            'order'           => isset( $data['order'] ) ? max( 0, (int) $data['order'] ) : 10,
            'enabled'         => ! empty( $data['enabled'] ),
            'source'          => $source,
        ];
    }

    /**
     * Bust the in-process cache. Useful from tests or when the option is
     * mutated externally.
     */
    public static function flush_cache(): void {
        self::$cache = null;
    }
}
