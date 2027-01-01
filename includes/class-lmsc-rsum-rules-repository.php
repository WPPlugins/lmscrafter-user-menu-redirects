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

require_once __DIR__ . '/class-lmsc-rsum-security.php';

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
            // Fill in fields that a damaged or hand-edited entry lacks.
            $blank       = [ 'id' => 0, 'order' => 0, 'enabled' => false, 'condition_type' => '', 'condition_value' => '', 'login_url' => '', 'logout_url' => '' ];
            self::$cache = array_map(
                static fn( array $rule ): array => $rule + $blank,
                array_filter( is_array( $stored ) ? $stored : [], 'is_array' )
            );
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
            $id = self::generate_id( $rules );
        }

        $sanitized = self::sanitize_rule( $data, $id );
        $rules[ $id ] = $sanitized;

        update_option( self::OPTION_KEY, $rules, false ); // autoload = no — resolver loads on demand
        self::$cache = $rules;

        return $id;
    }

    /**
     * Return all rules in a portable JSON-friendly list.
     *
     * The option is keyed by rule ID for fast lookups. Exporting it as a list
     * avoids JSON object/array ambiguity while retaining each rule's `id`.
     *
     * @since 5.5.0
     * @return array<int, array<string,mixed>>
     */
    public static function export_all(): array {
        return array_values( self::all() );
    }

    /**
     * Replace the complete rules collection with a sanitised import.
     *
     * IDs are retained when valid and unique. Missing, invalid, or duplicate
     * IDs receive a fresh ID so malformed imports cannot overwrite another
     * rule within the same payload.
     *
     * @since 5.5.0
     * @param array<mixed> $imported_rules Rules decoded from an export file.
     * @return int Number of rules stored.
     */
    public static function replace_all( array $imported_rules ): int {
        $result = self::replace_all_checked( $imported_rules );
        return is_wp_error( $result ) ? 0 : $result;
    }

    /**
     * Replace the complete rules collection and verify the persisted value.
     *
     * `update_option()` returns false both when a write fails and when the
     * requested value is unchanged. Read-back verification distinguishes
     * those cases and, importantly, never lets the in-process cache claim a
     * failed import was stored.
     *
     * @since 5.5.0
     * @param array<mixed> $imported_rules Rules decoded from an export file.
     * @return int|WP_Error Number of rules stored, or a persistence error.
     */
    public static function replace_all_checked( array $imported_rules ) {
        $rules = [];

        foreach ( $imported_rules as $key => $data ) {
            if ( ! is_array( $data ) ) {
                continue;
            }

            $id = isset( $data['id'] ) ? (int) $data['id'] : ( is_numeric( $key ) ? (int) $key : 0 );
            if ( $id <= 0 || isset( $rules[ $id ] ) ) {
                $id = self::generate_id( $rules );
            }

            $rules[ $id ] = self::sanitize_rule( $data, $id );
        }

        update_option( self::OPTION_KEY, $rules, false );

        $missing   = new stdClass();
        $persisted = get_option( self::OPTION_KEY, $missing );
        if ( $persisted !== $rules ) {
            // Keep runtime reads aligned with storage even when persistence
            // failed. A non-array stored value is treated as an empty ruleset
            // by all(), so leave the cache cold in that case.
            self::$cache = is_array( $persisted ) ? $persisted : null;
            return new WP_Error(
                'lmsc_rsum_rules_write_failed',
                __( 'The imported redirect rules could not be saved. No import changes were kept.', 'lmscrafter-user-menu-redirects' )
            );
        }

        self::$cache = $persisted;

        return count( $rules );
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
     * Return the order value for a new rule and renumber the others around it.
     *
     * New rules run after existing ones but before a trailing "Always"
     * fallback, so adding a rule never leaves it unreachable.
     *
     * @since 5.6.0
     */
    public static function claim_order_for_new_rule( string $condition_type ): int {
        $rules = array_values( self::all() );
        usort( $rules, static fn( $a, $b ) => [ (int) ( $a['order'] ?? 0 ), (int) ( $a['id'] ?? 0 ) ] <=> [ (int) ( $b['order'] ?? 0 ), (int) ( $b['id'] ?? 0 ) ] );

        $position = count( $rules );
        while ( 'always' !== $condition_type && $position > 0 && 'always' === ( $rules[ $position - 1 ]['condition_type'] ?? '' ) ) {
            $position--;
        }

        $map = [];
        foreach ( $rules as $index => $rule ) {
            $map[ (int) $rule['id'] ] = ( $index + ( $index >= $position ? 2 : 1 ) ) * 10;
        }
        if ( ! empty( $map ) ) {
            self::reorder( $map );
        }

        return ( $position + 1 ) * 10;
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
            'login_url'       => LMSC_RSUM_Security::sanitize_redirect_template( (string) ( $data['login_url'] ?? '' ) ),
            'logout_url'      => LMSC_RSUM_Security::sanitize_redirect_template( (string) ( $data['logout_url'] ?? '' ) ),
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

    /**
     * Generate an ID that is unique within a supplied collection.
     *
     * @param array<int, array<string,mixed>> $rules Existing rules.
     */
    private static function generate_id( array $rules ): int {
        // Millisecond IDs preserve the established storage format and ordering.
        $id = (int) ( microtime( true ) * 1000 );
        while ( isset( $rules[ $id ] ) ) {
            $id++;
        }
        return $id;
    }
}
