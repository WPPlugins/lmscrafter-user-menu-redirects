<?php
/**
 * v4 → v5 Migration
 *
 * Converts every v4 redirect setting in `lmsc_rsum_options` into entries in
 * the unified `lmsc_rsum_rules` option. Runs once per site, gated by a flag
 * option. Never deletes v4 options — purely additive.
 *
 * Storage:
 *   • `lmsc_rsum_options_v4_backup`    — exact copy of v4 options at first run
 *   • `lmsc_rsum_migration_v5_done`    — timestamp flag (presence = done)
 *   • `lmsc_rsum_migration_v5_notice`  — 1 while the success notice is pending dismissal
 *
 * Rules created by this migration carry source='v4_migration' so the
 * restore path can identify them.
 *
 * @package LMSCRSUMRedirection
 * @since   4.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class LMSC_RSUM_Migration {

    const FLAG_OPTION     = 'lmsc_rsum_migration_v5_done';
    const BACKUP_OPTION   = 'lmsc_rsum_options_v4_backup';
    const NOTICE_OPTION   = 'lmsc_rsum_migration_v5_notice';
    const NONCE_ACTION    = 'lmsc_rsum_migration';
    const MIGRATION_TAG   = 'v4_migration';

    public function init(): void {
        add_action( 'admin_init',                                       [ $this, 'maybe_run' ], 7 );
        add_action( 'admin_notices',                                    [ $this, 'maybe_show_notice' ] );
        add_action( 'wp_ajax_lmsc_rsum_migration_dismiss',              [ $this, 'ajax_dismiss_notice' ] );
        add_action( 'wp_ajax_lmsc_rsum_migration_restore',              [ $this, 'ajax_restore' ] );
        add_action( 'wp_ajax_lmsc_rsum_migration_compare',              [ $this, 'ajax_compare' ] );
    }

    /* ── Trigger ─────────────────────────────────────────────────────── */

    public function maybe_run(): void {
        if ( get_option( self::FLAG_OPTION ) ) {
            return;
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $this->run();
    }

    /**
     * Idempotent migration entry point.
     *
     * @return array{created:int, backed_up:bool}
     */
    public function run(): array {
        $v4 = get_option( 'lmsc_rsum_options', [] );
        if ( ! is_array( $v4 ) ) {
            $v4 = [];
        }

        // Always create the backup if it doesn't already exist — even on a brand-new
        // site, so that "restore" is meaningful for users who later import settings.
        $backed_up = false;
        if ( get_option( self::BACKUP_OPTION ) === false ) {
            update_option( self::BACKUP_OPTION, $v4, false );
            $backed_up = true;
        }

        $created = $this->migrate_all( $v4 );

        update_option( self::FLAG_OPTION, time(), false );
        if ( $created > 0 ) {
            update_option( self::NOTICE_OPTION, 1, false );
        }

        return [ 'created' => $created, 'backed_up' => $backed_up ];
    }

    /* ── Mapping core ────────────────────────────────────────────────── */

    /** @return int number of rules created */
    private function migrate_all( array $v4 ): int {
        $created = 0;

        // Snapshot existing rules so the dedupe check sees the pre-migration set.
        $existing_snapshot = LMSC_RSUM_Rules_Repository::all();

        // 1. Individual user redirects → user_id  (order 100–199)
        foreach ( (array) ( $v4['user_redirects'] ?? [] ) as $i => $r ) {
            if ( empty( $r['user_id'] ) || empty( $r['url'] ) ) continue;
            $value = (string) (int) $r['user_id'];
            if ( $this->find_existing( $existing_snapshot, 'user_id', $value ) ) continue;
            $this->insert( [
                'condition_type'  => 'user_id',
                'condition_value' => $value,
                'login_url'       => $r['url'],
                'order'           => 100 + (int) $i,
                'enabled'         => ! empty( $r['enabled'] ),
            ] );
            $created++;
        }

        // 1.5. First-login redirect → first_login  (order 200)
        if ( ! empty( $v4['first_login_redirect'] ) && ! $this->find_existing( $existing_snapshot, 'first_login', '' ) ) {
            $this->insert( [
                'condition_type'  => 'first_login',
                'condition_value' => '',
                'login_url'       => $v4['first_login_redirect'],
                'order'           => 200,
                'enabled'         => true,
            ] );
            $created++;
        }

        // 2. WooCommerce product purchases → wc_product  (order 300–399)
        foreach ( (array) ( $v4['wc_product_redirects'] ?? [] ) as $i => $r ) {
            if ( empty( $r['product_id'] ) || empty( $r['url'] ) ) continue;
            $value = (string) (int) $r['product_id'];
            if ( $this->find_existing( $existing_snapshot, 'wc_product', $value ) ) continue;
            $this->insert( [
                'condition_type'  => 'wc_product',
                'condition_value' => $value,
                'login_url'       => $r['url'],
                'order'           => 300 + (int) $i,
                'enabled'         => ! empty( $r['enabled'] ),
            ] );
            $created++;
        }

        // 3. LearnDash courses → learndash_course (400–499)
        foreach ( (array) ( $v4['learndash_redirects'] ?? [] ) as $i => $r ) {
            if ( empty( $r['course_id'] ) || empty( $r['url'] ) ) continue;
            $value = (string) (int) $r['course_id'];
            if ( $this->find_existing( $existing_snapshot, 'learndash_course', $value ) ) continue;
            $this->insert( [
                'condition_type'  => 'learndash_course',
                'condition_value' => $value,
                'login_url'       => $r['url'],
                'order'           => 400 + (int) $i,
                'enabled'         => ! empty( $r['enabled'] ),
            ] );
            $created++;
        }

        // 4. LearnDash groups → learndash_group (500–599)
        foreach ( (array) ( $v4['learndash_group_redirects'] ?? [] ) as $i => $r ) {
            if ( empty( $r['group_id'] ) || empty( $r['url'] ) ) continue;
            $value = (string) (int) $r['group_id'];
            if ( $this->find_existing( $existing_snapshot, 'learndash_group', $value ) ) continue;
            $this->insert( [
                'condition_type'  => 'learndash_group',
                'condition_value' => $value,
                'login_url'       => $r['url'],
                'order'           => 500 + (int) $i,
                'enabled'         => ! empty( $r['enabled'] ),
            ] );
            $created++;
        }

        // 5. LifterLMS → lifterlms_course (600–699)
        foreach ( (array) ( $v4['lifterlms_redirects'] ?? [] ) as $i => $r ) {
            if ( empty( $r['course_id'] ) || empty( $r['url'] ) ) continue;
            $value = (string) (int) $r['course_id'];
            if ( $this->find_existing( $existing_snapshot, 'lifterlms_course', $value ) ) continue;
            $this->insert( [
                'condition_type'  => 'lifterlms_course',
                'condition_value' => $value,
                'login_url'       => $r['url'],
                'order'           => 600 + (int) $i,
                'enabled'         => ! empty( $r['enabled'] ),
            ] );
            $created++;
        }

        // 6. TutorLMS → tutorlms_course (700–799)
        foreach ( (array) ( $v4['tutorlms_redirects'] ?? [] ) as $i => $r ) {
            if ( empty( $r['course_id'] ) || empty( $r['url'] ) ) continue;
            $value = (string) (int) $r['course_id'];
            if ( $this->find_existing( $existing_snapshot, 'tutorlms_course', $value ) ) continue;
            $this->insert( [
                'condition_type'  => 'tutorlms_course',
                'condition_value' => $value,
                'login_url'       => $r['url'],
                'order'           => 700 + (int) $i,
                'enabled'         => ! empty( $r['enabled'] ),
            ] );
            $created++;
        }

        // 7. Memberships → memberpress / pmpro_level / wc_membership_plan  (800–949)
        $membership_map = [
            'memberpress'    => 'memberpress',
            'pmpro'          => 'pmpro_level',
            'wc_memberships' => 'wc_membership_plan',
        ];
        $m_order = 800;
        foreach ( $membership_map as $v4_key => $v5_type ) {
            $list = $v4['membership_redirects'][ $v4_key ] ?? [];
            if ( ! is_array( $list ) ) continue;
            foreach ( $list as $level_id => $rule ) {
                $url     = is_array( $rule ) ? ( $rule['url'] ?? '' ) : (string) $rule;
                $enabled = is_array( $rule ) ? ! empty( $rule['enabled'] ) : ! empty( $url );
                if ( empty( $url ) ) continue;
                $value = (string) (int) $level_id;
                if ( $this->find_existing( $existing_snapshot, $v5_type, $value ) ) continue;
                $this->insert( [
                    'condition_type'  => $v5_type,
                    'condition_value' => $value,
                    'login_url'       => $url,
                    'order'           => $m_order++,
                    'enabled'         => $enabled,
                ] );
                $created++;
            }
        }

        // 8. Role redirects (login) → user_role (1000–1099)
        foreach ( (array) ( $v4['role_redirects'] ?? [] ) as $i => $r ) {
            if ( empty( $r['role'] ) || empty( $r['url'] ) ) continue;
            $value = (string) $r['role'];
            if ( $this->find_existing( $existing_snapshot, 'user_role', $value ) ) continue;
            $this->insert( [
                'condition_type'  => 'user_role',
                'condition_value' => $value,
                'login_url'       => $r['url'],
                'order'           => 1000 + (int) $i,
                'enabled'         => ! empty( $r['enabled'] ),
            ] );
            $created++;
        }

        // 9. Role logout redirects → merge into the matching user_role rule's logout_url,
        //    or create a logout-only rule if no login rule for that role exists.
        foreach ( (array) ( $v4['role_logout_redirects'] ?? [] ) as $i => $r ) {
            if ( empty( $r['role'] ) || empty( $r['url'] ) ) continue;
            if ( $this->merge_logout( 'user_role', (string) $r['role'], $r['url'], 1000 + (int) $i, ! empty( $r['enabled'] ) ) ) {
                $created++;
            }
        }

        // 10. Membership logout redirects → merge into matching membership rules.
        foreach ( $membership_map as $v4_key => $v5_type ) {
            $list = $v4['membership_logout_redirects'][ $v4_key ] ?? [];
            if ( ! is_array( $list ) ) continue;
            foreach ( $list as $level_id => $rule ) {
                $url     = is_array( $rule ) ? ( $rule['url'] ?? '' ) : (string) $rule;
                if ( empty( $url ) ) continue;
                if ( $this->merge_logout( $v5_type, (string) (int) $level_id, $url, $m_order++, true ) ) {
                    $created++;
                }
            }
        }

        return $created;
    }

    /**
     * Find an existing rule by condition_type + condition_value in a snapshot.
     */
    private function find_existing( array $rules, string $type, string $value ): ?array {
        foreach ( $rules as $r ) {
            if ( ( $r['condition_type'] ?? '' ) === $type
                 && (string) ( $r['condition_value'] ?? '' ) === $value ) {
                return $r;
            }
        }
        return null;
    }

    /**
     * Try to extend an existing rule with a logout URL. If the existing rule already
     * has a logout URL, do nothing. If no matching login rule exists, create a
     * logout-only rule (login_url empty).
     *
     * @return bool true if a new rule was created (for the created counter).
     */
    private function merge_logout( string $type, string $value, string $logout_url, int $order_if_new, bool $enabled ): bool {
        $rules = LMSC_RSUM_Rules_Repository::all();
        foreach ( $rules as $id => $r ) {
            if ( ( $r['condition_type'] ?? '' ) !== $type ) continue;
            if ( (string) ( $r['condition_value'] ?? '' ) !== $value ) continue;
            if ( ! empty( $r['logout_url'] ) ) {
                return false; // already has a logout URL, leave alone
            }
            $r['logout_url'] = $logout_url;
            LMSC_RSUM_Rules_Repository::save( $r );
            return false; // not a new rule, just extended
        }
        $this->insert( [
            'condition_type'  => $type,
            'condition_value' => $value,
            'login_url'       => '',
            'logout_url'      => $logout_url,
            'order'           => $order_if_new,
            'enabled'         => $enabled,
        ] );
        return true;
    }

    /** Stamp + save. */
    private function insert( array $data ): void {
        $data['source'] = self::MIGRATION_TAG;
        LMSC_RSUM_Rules_Repository::save( $data );
    }

    /* ── Notice + dismiss ─────────────────────────────────────────────── */

    public function maybe_show_notice(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        if ( ! get_option( self::NOTICE_OPTION ) ) {
            return;
        }
        $rules_url = admin_url( 'options-general.php?page=rsum-settings&tab=rules' );
        ?>
        <div class="notice notice-success is-dismissible" id="lmsc-rsum-migration-notice">
            <p>
                <strong><?php esc_html_e( 'Your redirect rules have been upgraded into the new Rules list.', 'lmscrafter-user-menu-redirects' ); ?></strong>
                <?php esc_html_e( 'Everything still works.', 'lmscrafter-user-menu-redirects' ); ?>
                <a href="<?php echo esc_url( $rules_url ); ?>" style="margin-left:6px;"><?php esc_html_e( 'View Rules →', 'lmscrafter-user-menu-redirects' ); ?></a>
            </p>
        </div>
        <script>
        jQuery(function($){
            $('#lmsc-rsum-migration-notice').on('click','.notice-dismiss',function(){
                $.post(ajaxurl, {
                    action: 'lmsc_rsum_migration_dismiss',
                    nonce: '<?php echo esc_js( wp_create_nonce( self::NONCE_ACTION ) ); ?>'
                });
            });
        });
        </script>
        <?php
    }

    public function ajax_dismiss_notice(): void {
        check_ajax_referer( self::NONCE_ACTION, 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => 'Unauthorized' ], 403 );
        }
        delete_option( self::NOTICE_OPTION );
        wp_send_json_success();
    }

    /* ── Restore ─────────────────────────────────────────────────────── */

    /**
     * Restore v4 options from backup; remove v5 rules created by this migration;
     * clear the migration flag so a fresh migration can run.
     */
    public function restore(): bool {
        $backup = get_option( self::BACKUP_OPTION );
        if ( $backup === false || ! is_array( $backup ) ) {
            return false;
        }

        // Restore v4 options.
        update_option( 'lmsc_rsum_options', $backup );

        // Drop only rules created by migration; user-created/edited rules survive.
        $rules     = LMSC_RSUM_Rules_Repository::all();
        $remaining = [];
        foreach ( $rules as $id => $r ) {
            if ( ( $r['source'] ?? '' ) !== self::MIGRATION_TAG ) {
                $remaining[ $id ] = $r;
            }
        }
        update_option( 'lmsc_rsum_rules', $remaining, false );
        LMSC_RSUM_Rules_Repository::flush_cache();

        delete_option( self::FLAG_OPTION );
        delete_option( self::NOTICE_OPTION );

        return true;
    }

    public function ajax_restore(): void {
        check_ajax_referer( self::NONCE_ACTION, 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => 'Unauthorized' ], 403 );
        }
        $ok = $this->restore();
        if ( $ok ) {
            wp_send_json_success( [ 'message' => __( 'v4 settings restored. Reload to see the result.', 'lmscrafter-user-menu-redirects' ) ] );
        }
        wp_send_json_error( [ 'message' => __( 'No backup found to restore from.', 'lmscrafter-user-menu-redirects' ) ] );
    }

    /* ── Compare helper (admin-only, hidden) ──────────────────────────── */

    /**
     * AJAX: compare which v5 rule (if any) would fire for a user, versus
     * the relevant v4 settings that would have matched. Useful for QA.
     */
    public function ajax_compare(): void {
        check_ajax_referer( self::NONCE_ACTION, 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => 'Unauthorized' ], 403 );
        }
        $username = sanitize_text_field( wp_unslash( $_POST['username'] ?? '' ) );
        $user     = get_user_by( 'login', $username );
        if ( ! $user ) {
            $user = get_user_by( 'email', $username );
        }
        if ( ! ( $user instanceof WP_User ) ) {
            wp_send_json_error( [ 'message' => __( 'User not found.', 'lmscrafter-user-menu-redirects' ) ] );
        }

        // v5 — walk the resolver directly.
        require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-rule-resolver.php';
        $resolver = new LMSC_RSUM_Rule_Resolver();
        $v5_login_url  = $resolver->filter_login_redirect( '', '', $user );
        $v5_logout_url = $resolver->filter_logout_redirect( '', '', $user );

        // v4 — list the legacy settings the user would have triggered, for context.
        $v4_opts = get_option( 'lmsc_rsum_options', [] );
        $v4_matches = [];
        foreach ( (array) ( $v4_opts['user_redirects'] ?? [] ) as $r ) {
            if ( ! empty( $r['enabled'] ) && (int) ( $r['user_id'] ?? 0 ) === $user->ID ) {
                $v4_matches[] = [ 'kind' => 'user_redirects',  'url' => $r['url'] ?? '' ];
            }
        }
        foreach ( (array) ( $v4_opts['role_redirects'] ?? [] ) as $r ) {
            if ( ! empty( $r['enabled'] ) && in_array( $r['role'] ?? '', (array) $user->roles, true ) ) {
                $v4_matches[] = [ 'kind' => 'role_redirects', 'role' => $r['role'], 'url' => $r['url'] ?? '' ];
            }
        }

        wp_send_json_success( [
            'user'           => [ 'login' => $user->user_login, 'id' => $user->ID, 'roles' => $user->roles ],
            'v5_login_url'   => $v5_login_url,
            'v5_logout_url'  => $v5_logout_url,
            'v4_matches'     => $v4_matches,
            'rules_count'    => count( LMSC_RSUM_Rules_Repository::all() ),
            'migration_flag' => (int) ( get_option( self::FLAG_OPTION ) ?: 0 ),
        ] );
    }

    /* ── Public introspection (used by Tools tab) ─────────────────────── */

    public static function get_backup_exists(): bool {
        return get_option( self::BACKUP_OPTION ) !== false;
    }

    public static function get_migration_timestamp(): int {
        return (int) ( get_option( self::FLAG_OPTION ) ?: 0 );
    }
}
