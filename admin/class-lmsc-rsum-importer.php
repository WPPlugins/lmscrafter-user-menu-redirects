<?php
/**
 * Importer
 *
 * Brings redirects over from LoginWP and LoginPress. It reads what those
 * plugins saved, so it also works after they were switched off.
 *
 * @package LMSCRSUMRedirection
 * @since   6.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class LMSC_RSUM_Importer
 *
 * @since 6.0.0
 */
final class LMSC_RSUM_Importer {

    /** Nonce action and admin-post action for both the import and the undo. */
    const ACTION = 'lmsc_rsum_import_from';

    /** Option holding the last import (for Undo) and dismissed suggestions. */
    const STATE_OPTION = 'lmsc_rsum_importer';

    /** Tags that mean "go back to the page before login" in other plugins. */
    const BACK_TAGS = [ 'http_referer', 'current_page', 'previous_page' ];

    /** @var LMSC_RSUM_Rule_Resolver */
    private LMSC_RSUM_Rule_Resolver $resolver;

    /** @param LMSC_RSUM_Rule_Resolver $resolver Knows every rule type and its values. */
    public function __construct( LMSC_RSUM_Rule_Resolver $resolver ) {
        $this->resolver = $resolver;
    }

    /** Register the form handlers. */
    public function init(): void {
        add_action( 'admin_post_' . self::ACTION, [ $this, 'handle_request' ] );
    }

    /**
     * Plugins that can be imported from.
     *
     * @return array<string,array{name:string,plugin:string,turn_off:bool}>
     */
    public static function sources(): array {
        return [
            'loginwp'    => [
                'name'     => 'LoginWP',
                'plugin'   => 'peters-login-redirect/wplogin_redirect.php',
                'turn_off' => true,
            ],
            'loginpress' => [
                'name'     => 'LoginPress',
                'plugin'   => 'loginpress/loginpress.php',
                // LoginPress also styles the WordPress login page, so that stays the owner's choice.
                'turn_off' => false,
            ],
        ];
    }

    /** Whether a source plugin is active on this site. */
    public static function is_active( string $source ): bool {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
        return is_plugin_active( self::sources()[ $source ]['plugin'] );
    }

    /**
     * Saved importer state.
     *
     * @return array{undo?:array<string,mixed>,hidden?:string[]}
     */
    public static function state(): array {
        $state = get_option( self::STATE_OPTION, [] );
        return is_array( $state ) ? $state : [];
    }

    /**
     * Everything a source holds, compared with what LoginRoute already has.
     *
     * Each row: key, who, kind, login, logout, status (new, same, differs, or
     * blocked), note, and the change it makes.
     *
     * @return array<string,array<string,mixed>>
     */
    public function preview( string $source ): array {
        $rows = 'loginwp' === $source ? $this->read_loginwp() : ( 'loginpress' === $source ? $this->read_loginpress() : [] );
        $keyed = [];
        foreach ( $rows as $row ) {
            $row           = $this->compare( $row );
            $row['key']    = substr( md5( $row['kind'] . '|' . $row['who'] . '|' . wp_json_encode( $row['rule'] ?? $row['options'] ?? '' ) ), 0, 12 );
            $keyed[ $row['key'] ] = $row;
        }
        return $keyed;
    }

    /** Number of redirects that could be brought over now. */
    public function count_new( string $source ): int {
        return count( wp_list_filter( $this->preview( $source ), [ 'status' => 'new' ] ) );
    }

    /* ── Reading ──────────────────────────────────────────────────────── */

    /**
     * LoginWP keeps every rule in one table.
     *
     * @return array<int,array<string,mixed>>
     */
    private function read_loginwp(): array {
        global $wpdb;
        $table = $wpdb->prefix . 'login_redirects';
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Reads another plugin's own table, whose name is built from the site prefix.
        if ( $table !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) {
            return [];
        }
        $saved = (array) $wpdb->get_results( "SELECT * FROM `{$table}`", ARRAY_A );
        // phpcs:enable

        // LoginWP checks people first, then roles, then capabilities, whatever their numbers say.
        $priority = [ 'user' => 0, 'role' => 1, 'level' => 2 ];
        usort(
            $saved,
            static function ( array $a, array $b ) use ( $priority ): int {
                return [ $priority[ $a['rul_type'] ] ?? 3, (int) $a['rul_order'], (string) $a['rul_value'] ]
                    <=> [ $priority[ $b['rul_type'] ] ?? 3, (int) $b['rul_order'], (string) $b['rul_value'] ];
            }
        );

        $off  = array_map( 'absint', (array) get_option( 'loginwp_disabled_rules', [] ) );
        $rows = [];
        foreach ( $saved as $entry ) {
            $login  = trim( (string) $entry['rul_url'] );
            $logout = trim( (string) $entry['rul_url_logout'] );
            if ( '' === $login && '' === $logout ) {
                continue;
            }
            $value = (string) $entry['rul_value'];
            switch ( $entry['rul_type'] ) {
                case 'user':
                    $user = get_user_by( 'login', $value );
                    $row  = $this->rule_row( 'user_id', $user ? (string) $user->ID : '', $value, $login, $logout );
                    break;
                case 'role':
                    $row = $this->rule_row( 'user_role', wp_roles()->is_role( $value ) ? $value : '', $value, $login, $logout );
                    break;
                case 'level':
                    $row = $this->rule_row( 'capability', $value, $value, $login, $logout );
                    break;
                case 'all':
                    $row = $this->everyone_row( $login, $logout );
                    break;
                case 'register':
                    $row = $this->registration_row( $login );
                    break;
                default:
                    $row = [
                        'who'    => '' !== $value ? $value : (string) $entry['rul_type'],
                        'kind'   => __( 'LoginWP Pro condition', 'lmscrafter-user-menu-redirects' ),
                        'login'  => $login,
                        'logout' => $logout,
                        'note'   => __( 'Add it by hand with Add redirect.', 'lmscrafter-user-menu-redirects' ),
                        'status' => 'blocked',
                    ];
            }

            $meta = json_decode( (string) ( $entry['meta_data'] ?? '' ), true );
            if ( 'true' === ( $meta['first_login_condition']['value'] ?? '' ) && isset( $row['rule'] ) ) {
                $row['status'] = 'blocked';
                $row['note']   = __( 'It runs only at the first login of this group. LoginRoute has one welcome page for everyone.', 'lmscrafter-user-menu-redirects' );
            }
            if ( isset( $row['rule'] ) ) {
                $row['rule']['enabled'] = ! in_array( (int) ( $entry['id'] ?? 0 ), $off, true );
            }
            $rows[] = $row;
        }
        return $rows;
    }

    /**
     * LoginPress keeps redirects per role, group, and course in options, and
     * per person in user fields. Its login page design is a fourth option.
     *
     * @return array<int,array<string,mixed>>
     */
    private function read_loginpress(): array {
        $rows  = [];
        $users = get_users(
            [
                'number'     => 200,
                // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Runs only while an administrator looks at the import.
                'meta_query' => [
                    'relation' => 'OR',
                    [ 'key' => 'loginpress_login_redirects_url', 'value' => '', 'compare' => '!=' ],
                    [ 'key' => 'loginpress_logout_redirects_url', 'value' => '', 'compare' => '!=' ],
                ],
            ]
        );
        foreach ( $users as $user ) {
            $rows[] = $this->rule_row(
                'user_id',
                (string) $user->ID,
                $user->user_login,
                (string) get_user_meta( $user->ID, 'loginpress_login_redirects_url', true ),
                (string) get_user_meta( $user->ID, 'loginpress_logout_redirects_url', true )
            );
        }

        foreach ( [
            'loginpress_redirects_group' => [ 'learndash_group' => 'groups' ],
            'loginpress_redirects_llms'  => [ 'lifterlms_course' => 'course' ],
            'loginpress_redirects_role'  => [],
        ] as $option => $types ) {
            foreach ( (array) get_option( $option, [] ) as $name => $urls ) {
                $login  = trim( (string) ( $urls['login'] ?? '' ) );
                $logout = trim( (string) ( $urls['logout'] ?? '' ) );
                if ( '' === $login && '' === $logout ) {
                    continue;
                }
                $type  = 'user_role';
                $value = wp_roles()->is_role( (string) $name ) ? (string) $name : '';
                foreach ( $types as $candidate => $post_type ) {
                    $type  = $candidate;
                    $value = $this->find_post( (string) $name, $post_type );
                    if ( '' !== $value ) {
                        break;
                    }
                }
                $rows[] = $this->rule_row( $type, $value, (string) $name, $login, $logout );
            }
        }

        $design = $this->read_loginpress_design();
        if ( $design ) {
            $rows[] = [
                'who'     => __( 'Login form design', 'lmscrafter-user-menu-redirects' ),
                'kind'    => __( 'Logo, colors, and picture', 'lmscrafter-user-menu-redirects' ),
                'login'   => '',
                'logout'  => '',
                'options' => [ 'login_form' => $design ],
            ];
        }
        return $rows;
    }

    /** The parts of a LoginPress design that LoginRoute's form also has. */
    private function read_loginpress_design(): array {
        $saved = get_option( 'loginpress_customization', [] );
        $saved = is_array( $saved ) ? array_filter( $saved, 'is_scalar' ) : [];
        $map   = [
            'logo'         => 'setting_logo',
            'logo_width'   => 'customize_logo_width',
            'image'        => 'setting_background',
            'accent'       => 'custom_button_color',
            'on'           => 'button_text_color',
            'bg'           => 'form_background_color',
            'text_color'   => 'textfield_label_color',
            'field_bg'     => 'textfield_background_color',
            'width'        => 'customize_form_width',
            'radius'       => 'customize_form_radius',
            'field_radius' => 'textfield_radius',
        ];
        $design = [];
        foreach ( $map as $ours => $theirs ) {
            $value = trim( (string) ( $saved[ $theirs ] ?? '' ) );
            if ( '' !== $value ) {
                $design[ $ours ] = 'px' === substr( $value, -2 ) ? substr( $value, 0, -2 ) : $value;
            }
        }
        if ( ! empty( $saved['setting_logo_display'] ) ) {
            unset( $design['logo'], $design['logo_width'] );
        }
        if ( ! $design ) {
            return [];
        }
        // A form in front of a picture is what LoginPress draws. The width there is the card, not the picture.
        $design['design'] = empty( $design['image'] ) ? 'card' : 'glass';
        if ( 'glass' === $design['design'] ) {
            unset( $design['width'] );
        }
        $clean = LMSC_RSUM_Login_Form::clean_for_saving( $design );
        return count( $clean ) > 1 ? $clean : [];
    }

    /** ID of a group, course, or membership saved by ID, address name, or title. */
    private function find_post( string $name, string $post_type ): string {
        if ( ! post_type_exists( $post_type ) ) {
            return '';
        }
        if ( preg_match( '/(\d+)$/', $name, $match ) && $post_type === get_post_type( (int) $match[1] ) ) {
            return $match[1];
        }
        foreach ( [ 'name' => sanitize_title( $name ), 'title' => $name ] as $field => $value ) {
            $found = get_posts( [ 'post_type' => $post_type, 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', $field => $value ] );
            if ( $found ) {
                return (string) $found[0];
            }
        }
        return '';
    }

    /* ── Translating ──────────────────────────────────────────────────── */

    /** One rule for a person, role, capability, group, or course. */
    private function rule_row( string $type, string $value, string $name, string $login, string $logout ): array {
        $types = $this->resolver->get_types();
        $row   = [
            'who'    => $name,
            'kind'   => (string) ( $types[ $type ]['label'] ?? $type ),
            'login'  => $login,
            'logout' => $logout,
        ];
        if ( '' === $value || ! isset( $types[ $type ] ) || ( isset( $types[ $type ]['available'] ) && ! call_user_func( $types[ $type ]['available'] ) ) ) {
            return $row + [ 'status' => 'blocked', 'note' => __( 'LoginRoute could not find it on this site.', 'lmscrafter-user-menu-redirects' ) ];
        }

        $row['who'] = $this->resolver->describe_value( $type, $value );
        $row['who'] = '' === $row['who'] ? $name : $row['who'];
        $urls       = [ 'login' => $this->translate( $login ), 'logout' => $this->translate( $logout ) ];
        foreach ( $urls as $direction => $url ) {
            $row[ $direction ] = $url['shown'];
        }
        foreach ( $urls as $url ) {
            if ( '' !== $url['error'] || $url['back'] ) {
                return $row + [
                    'status' => 'blocked',
                    'note'   => $url['back'] ? __( 'LoginRoute offers "the page they came from" for everyone, not for one rule.', 'lmscrafter-user-menu-redirects' ) : $url['error'],
                ];
            }
        }
        $row['rule'] = [
            'condition_type'  => $type,
            'condition_value' => $value,
            'login_url'       => $urls['login']['url'],
            'logout_url'      => $urls['logout']['url'],
            'enabled'         => true,
        ];
        return $row;
    }

    /** "All other users" becomes the Everyone else settings. */
    private function everyone_row( string $login, string $logout ): array {
        $row     = [
            'who'    => __( 'Everyone else', 'lmscrafter-user-menu-redirects' ),
            'kind'   => __( 'When no rule matches', 'lmscrafter-user-menu-redirects' ),
            'login'  => $login,
            'logout' => $logout,
        ];
        $options = [];
        foreach ( [ 'login' => $login, 'logout' => $logout ] as $direction => $address ) {
            $url               = $this->translate( $address );
            $row[ $direction ] = $url['shown'];
            if ( '' !== $url['error'] || ( $url['back'] && 'logout' === $direction ) ) {
                return $row + [ 'status' => 'blocked', 'note' => '' !== $url['error'] ? $url['error'] : __( 'The logout page uses a tag that works only in the other plugin.', 'lmscrafter-user-menu-redirects' ) ];
            }
            if ( $url['back'] ) {
                $options['login_redirect_type'] = 'referrer';
            } elseif ( '' !== $url['url'] ) {
                $options[ $direction . '_redirect_type' ] = 'custom';
                $options[ $direction . '_redirect' ]      = $url['url'];
            }
        }
        return $row + [ 'options' => $options ];
    }

    /** The page opened after someone registers. */
    private function registration_row( string $address ): array {
        $url = $this->translate( $address );
        $row = [
            'who'    => __( 'New accounts', 'lmscrafter-user-menu-redirects' ),
            'kind'   => __( 'After registration', 'lmscrafter-user-menu-redirects' ),
            'login'  => $url['shown'],
            'logout' => '',
        ];
        return '' !== $url['error'] || $url['back']
            ? $row + [ 'status' => 'blocked', 'note' => $url['error'] ]
            : $row + [ 'options' => [ 'register_redirect' => $url['url'] ] ];
    }

    /**
     * Turn another plugin's address, tags included, into one LoginRoute uses.
     *
     * @return array{url:string,shown:string,back:bool,error:string} "shown" is what the preview table prints.
     */
    private function translate( string $address ): array {
        $address = trim( $address );
        $result  = [ 'url' => '', 'shown' => $address, 'back' => false, 'error' => '' ];
        if ( '' === $address ) {
            return $result;
        }

        $same    = [ 'username' => '{{username}}', 'user_id' => '{{user_id}}', 'userslug' => '{{user_slug}}', 'user_slug' => '{{user_slug}}', 'website_url' => '{{home_url}}', 'homeurl' => '{{home_url}}', 'siteurl' => '{{site_url}}' ];
        $unknown = '';
        $address = (string) preg_replace( '/\[variable\](.*?)\[\/variable\]/i', '{{$1}}', $address );
        $address = (string) preg_replace_callback(
            '/\{\{\s*(.*?)\s*\}\}/s',
            static function ( array $match ) use ( $same, &$result, &$unknown ): string {
                $tag = strtolower( $match[1] );
                if ( isset( $same[ $tag ] ) ) {
                    return $same[ $tag ];
                }
                if ( preg_match( '/^postid-(\d+)$/', $tag, $post ) && get_permalink( (int) $post[1] ) ) {
                    return (string) get_permalink( (int) $post[1] );
                }
                if ( in_array( $tag, LMSC_RSUM_Importer::BACK_TAGS, true ) ) {
                    $result['back'] = true;
                }
                $unknown = $match[0];
                return $match[0];
            },
            $address
        );

        if ( $result['back'] ) {
            $result['shown'] = LMSC_RSUM_Fields::describe_default( 'referrer', '' );
            return $result;
        }
        if ( '' !== $unknown ) {
            /* translators: %s: a tag such as {{course}} used by another plugin. */
            $result['error'] = sprintf( __( 'LoginRoute does not know the tag %s.', 'lmscrafter-user-menu-redirects' ), $unknown );
            return $result;
        }

        // Both plugins also accept an address without the site in front.
        if ( ! preg_match( '/^([a-z][a-z0-9+.-]*:|\/\/|\{\{(home|site)_url\}\})/i', $address ) ) {
            $address = '/' . ltrim( $address, '/' );
        }
        $address = LMSC_RSUM_Security::complete_site_path( $address );
        if ( ! LMSC_RSUM_Security::is_redirect_template( $address ) ) {
            $result['error'] = __( 'This is not a valid web address.', 'lmscrafter-user-menu-redirects' );
            return $result;
        }
        $result['url']   = LMSC_RSUM_Security::sanitize_redirect_template( $address );
        $result['shown'] = $result['url'];
        return $result;
    }

    /** Compare one row with the rules and settings already in LoginRoute. */
    private function compare( array $row ): array {
        $row += [ 'note' => '', 'status' => 'new' ];
        if ( 'blocked' === $row['status'] ) {
            return $row;
        }

        if ( isset( $row['rule'] ) ) {
            $same_person = null;
            foreach ( LMSC_RSUM_Rules_Repository::all() as $rule ) {
                if ( $rule['condition_type'] !== $row['rule']['condition_type'] || (string) $rule['condition_value'] !== $row['rule']['condition_value'] ) {
                    continue;
                }
                if ( $rule['login_url'] === $row['rule']['login_url'] && $rule['logout_url'] === $row['rule']['logout_url'] ) {
                    $row['status'] = 'same';
                    return $row;
                }
                $same_person = $same_person ?? $rule;
            }
            if ( $same_person ) {
                $row['status']  = 'differs';
                $row['replace'] = (int) $same_person['id'];
            }
            return $row;
        }

        $current  = get_option( 'lmsc_rsum_options', [] );
        $current  = is_array( $current ) ? $current : [];
        $defaults = LMSC_RSUM_Activator::get_defaults();
        $changed  = false;
        $same     = true;
        foreach ( $row['options'] as $key => $value ) {
            $now     = $current[ $key ] ?? $defaults[ $key ] ?? '';
            $same    = $same && $now === $value;
            $changed = $changed || ( $now !== $value && $now !== ( $defaults[ $key ] ?? '' ) );
        }
        $row['status'] = $same ? 'same' : ( $changed ? 'differs' : 'new' );
        return $row;
    }

    /* ── Writing ──────────────────────────────────────────────────────── */

    /**
     * Bring the chosen rows over and remember how to undo it.
     *
     * @param string   $source   Source plugin.
     * @param string[] $keys     Row keys chosen on the screen.
     * @param bool     $turn_off Switch the source plugin off afterwards.
     * @return int Number of rows brought over.
     */
    public function import( string $source, array $keys, bool $turn_off ): int {
        $rows = array_intersect_key( $this->preview( $source ), array_flip( $keys ) );
        $undo = [ 'source' => $source, 'time' => time(), 'count' => 0, 'created' => [], 'rules' => [], 'options' => [], 'plugin' => '' ];

        $options = get_option( 'lmsc_rsum_options', [] );
        $options = is_array( $options ) ? $options : [];
        foreach ( $rows as $row ) {
            if ( ! in_array( $row['status'], [ 'new', 'differs' ], true ) ) {
                continue;
            }
            $undo['count']++;
            if ( isset( $row['options'] ) ) {
                foreach ( $row['options'] as $key => $value ) {
                    $undo['options'][ $key ] = $options[ $key ] ?? null;
                    $options[ $key ]         = $value;
                }
                continue;
            }
            $rule = $row['rule'] + [ 'source' => $source ];
            if ( isset( $row['replace'] ) ) {
                $before          = LMSC_RSUM_Rules_Repository::find( $row['replace'] );
                $undo['rules'][] = $before;
                LMSC_RSUM_Rules_Repository::save( array_merge( (array) $before, $rule ) );
                continue;
            }
            $rule['order']     = LMSC_RSUM_Rules_Repository::claim_order_for_new_rule( $rule['condition_type'] );
            $undo['created'][] = LMSC_RSUM_Rules_Repository::save( $rule );
        }
        $this->put_people_first( $undo['created'] );
        if ( $undo['options'] ) {
            update_option( 'lmsc_rsum_options', $options );
        }

        $plugin = self::sources()[ $source ]['plugin'];
        if ( $turn_off && self::can_turn_off( $source ) ) {
            deactivate_plugins( $plugin );
            $undo['plugin'] = $plugin;
        }

        $state             = self::state();
        $state['undo']     = $undo;
        $state['hidden'][] = $source;
        $state['hidden']   = array_values( array_unique( $state['hidden'] ) );
        update_option( self::STATE_OPTION, $state, false );
        return $undo['count'];
    }

    /**
     * Move imported rules for one person above every broader rule.
     *
     * LoginWP and LoginPress always check people first. Below a role rule,
     * a rule for one member of that role would never be reached.
     *
     * @param int[] $created IDs of the imported rules.
     */
    private function put_people_first( array $created ): void {
        $people = static function ( array $rule ): bool {
            return in_array( $rule['condition_type'], [ 'user_id', 'user_email' ], true );
        };
        $rules  = array_values( LMSC_RSUM_Rules_Repository::all() );
        usort( $rules, static fn( array $a, array $b ): int => [ $a['order'], $a['id'] ] <=> [ $b['order'], $b['id'] ] );

        $first = 0;
        while ( isset( $rules[ $first ] ) && $people( $rules[ $first ] ) ) {
            $first++;
        }
        $move  = array_filter( $rules, static fn( array $rule ): bool => $people( $rule ) && in_array( $rule['id'], $created, true ) );
        $stay  = array_diff_key( $rules, $move );
        $above = array_filter( $stay, static fn( int $index ): bool => $index < $first, ARRAY_FILTER_USE_KEY );
        $order = array_merge( $above, $move, array_diff_key( $stay, $above ) );

        $map = [];
        foreach ( $order as $index => $rule ) {
            $map[ (int) $rule['id'] ] = ( $index + 1 ) * 10;
        }
        if ( $map ) {
            LMSC_RSUM_Rules_Repository::reorder( $map );
        }
    }

    /** Whether this person can switch the source plugin off on this site. */
    public static function can_turn_off( string $source ): bool {
        $plugin = self::sources()[ $source ]['plugin'];
        return self::is_active( $source ) && ! is_plugin_active_for_network( $plugin ) && current_user_can( 'deactivate_plugin', $plugin );
    }

    /** Take back the last import, leaving every later change alone. */
    public function undo(): bool {
        $state = self::state();
        $undo  = $state['undo'] ?? null;
        if ( ! is_array( $undo ) ) {
            return false;
        }

        foreach ( $undo['created'] as $id ) {
            LMSC_RSUM_Rules_Repository::delete( (int) $id );
        }
        foreach ( $undo['rules'] as $rule ) {
            LMSC_RSUM_Rules_Repository::save( (array) $rule );
        }
        if ( $undo['options'] ) {
            $options = get_option( 'lmsc_rsum_options', [] );
            $options = is_array( $options ) ? $options : [];
            foreach ( $undo['options'] as $key => $value ) {
                if ( null === $value ) {
                    unset( $options[ $key ] );
                } else {
                    $options[ $key ] = $value;
                }
            }
            update_option( 'lmsc_rsum_options', $options );
        }
        if ( '' !== $undo['plugin'] && current_user_can( 'activate_plugin', $undo['plugin'] ) ) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
            activate_plugin( $undo['plugin'], '', false, true );
        }

        unset( $state['undo'] );
        $state['hidden'] = array_values( array_diff( $state['hidden'] ?? [], [ $undo['source'] ] ) );
        update_option( self::STATE_OPTION, $state, false );
        return true;
    }

    /** Import, undo, keep the import for good, or hide the suggestion on Home. */
    public function handle_request(): void {
        check_admin_referer( self::ACTION );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Insufficient permissions.', 'lmscrafter-user-menu-redirects' ) );
        }
        $source = isset( $_POST['source'] ) ? sanitize_key( wp_unslash( $_POST['source'] ) ) : '';
        $task   = isset( $_POST['task'] ) ? sanitize_key( wp_unslash( $_POST['task'] ) ) : '';
        $page   = [ 'page' => 'rsum-settings', 'tab' => 'tools' ];

        if ( 'undo' === $task ) {
            $page['import_undone'] = (int) $this->undo();
        } elseif ( 'keep' === $task ) {
            $state = self::state();
            unset( $state['undo'] );
            update_option( self::STATE_OPTION, $state, false );
        } elseif ( isset( self::sources()[ $source ] ) && 'hide' === $task ) {
            $state             = self::state();
            $state['hidden'][] = $source;
            $state['hidden']   = array_values( array_unique( $state['hidden'] ) );
            update_option( self::STATE_OPTION, $state, false );
            $page['tab'] = 'home';
        } elseif ( isset( self::sources()[ $source ] ) && 'import' === $task ) {
            $keys             = isset( $_POST['rows'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['rows'] ) ) : [];
            $page['from']     = $source;
            $page['imported'] = $this->import( $source, $keys, ! empty( $_POST['turn_off'] ) );
        }

        wp_safe_redirect( add_query_arg( $page, admin_url( 'admin.php' ) ) );
        exit;
    }
}
