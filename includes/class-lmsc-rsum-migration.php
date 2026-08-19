<?php
/**
 * v4 → v5 Migration
 *
 * Converts every v4 redirect setting in `lmsc_rsum_options` into entries in
 * the unified `lmsc_rsum_rules` option. Normal upgrades run once per site;
 * legacy imports can explicitly replay the idempotent migration.
 *
 * Storage:
 *   • `lmsc_rsum_options_v4_backup`    — exact copy of v4 options at first run
 *   • `lmsc_rsum_migration_v5_done`    — completion timestamp, or `restored`
 *                                        while legacy authority is intentionally held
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
    const RESTORED_SENTINEL = 'restored';

    /** Whether a rule failed exact persistence during the current run. */
    private bool $rule_write_failed = false;

    /** @var WP_Error|null Last restore failure for the AJAX response. */
    private $restore_error = null;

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
     * @return array{created:int, backed_up:bool}|WP_Error
     */
    public function run() {
        $v4 = get_option( 'lmsc_rsum_options', [] );
        if ( ! is_array( $v4 ) ) {
            $v4 = [];
        }

        $snapshot = $this->snapshot_migration_state();
        LMSC_RSUM_Rules_Repository::flush_cache();
        $this->rule_write_failed = false;

        // Always create the backup if it doesn't already exist — even on a brand-new
        // site, so that "restore" is meaningful for users who later import settings.
        $backed_up = false;
        if ( get_option( self::BACKUP_OPTION ) === false ) {
            if ( ! $this->update_option_checked( self::BACKUP_OPTION, $v4, false ) ) {
                $this->restore_migration_state( $snapshot );
                return new WP_Error(
                    'lmsc_rsum_migration_backup_write_failed',
                    __( 'Redirect rules could not be migrated safely. The migration will retry without disabling legacy redirects.', 'lmscrafter-user-menu-redirects' )
                );
            }
            $backed_up = true;
        }

        $created = $this->migrate_all( $v4 );

        // The completion flag disables legacy redirect arrays at runtime, so it
        // must be the final write and only follow exact rule/metadata readback.
        $metadata_saved = ! $this->rule_write_failed;
        if ( $metadata_saved && $created > 0 ) {
            $metadata_saved = $this->update_option_checked( self::NOTICE_OPTION, 1, false );
        }
        if ( $metadata_saved ) {
            $metadata_saved = $this->update_option_checked( self::FLAG_OPTION, time(), false );
        }

        if ( ! $metadata_saved ) {
            $restored = $this->restore_migration_state( $snapshot );
            return new WP_Error(
                'lmsc_rsum_migration_write_failed',
                $restored
                    ? __( 'Redirect rules could not be migrated safely. The migration will retry without disabling legacy redirects.', 'lmscrafter-user-menu-redirects' )
                    : __( 'Redirect-rule migration failed and its previous state could not be fully restored. Reload and verify this site before trying again.', 'lmscrafter-user-menu-redirects' )
            );
        }

        return [ 'created' => $created, 'backed_up' => $backed_up ];
    }

    /**
     * Safely replay migration after importing a legacy settings-only file.
     *
     * Previously migrated rules are replaced, while rules created or edited
     * by the administrator are preserved. The imported settings become the
     * new rollback snapshot, so Tools never restores an unrelated old site.
     *
     * @since 5.5.0
     * @param array<string,mixed> $settings Sanitised imported settings.
     * @return array{created:int,backed_up:bool}|WP_Error
     */
    public function rerun_after_import( array $settings ) {
        $removed = $this->remove_migrated_rules();
        if ( is_wp_error( $removed ) ) {
            return $removed;
        }

        if ( ! $this->update_option_checked( 'lmsc_rsum_options', $settings )
            || ! $this->update_option_checked( self::BACKUP_OPTION, $settings, false )
            || ! $this->delete_option_checked( self::FLAG_OPTION )
            || ! $this->delete_option_checked( self::NOTICE_OPTION ) ) {
            return new WP_Error(
                'lmsc_rsum_migration_prepare_failed',
                __( 'The legacy import could not prepare its migration state. No import changes were kept.', 'lmscrafter-user-menu-redirects' )
            );
        }

        $rules_before = get_option( LMSC_RSUM_Rules_Repository::OPTION_KEY, [] );
        $rules_before = is_array( $rules_before ) ? $rules_before : [];

        $result = $this->run();
        if ( is_wp_error( $result ) ) {
            return $result;
        }
        LMSC_RSUM_Rules_Repository::flush_cache();
        $rules_after = get_option( LMSC_RSUM_Rules_Repository::OPTION_KEY, [] );
        $expected_rule_count = count( $rules_before ) + (int) $result['created'];

        if ( ! is_array( $rules_after )
            || count( $rules_after ) !== $expected_rule_count
            || get_option( 'lmsc_rsum_options', null ) !== $settings
            || get_option( self::BACKUP_OPTION, null ) !== $settings
            || ! get_option( self::FLAG_OPTION )
            || ( $result['created'] > 0 && 1 !== get_option( self::NOTICE_OPTION ) ) ) {
            return new WP_Error(
                'lmsc_rsum_migration_write_failed',
                __( 'The legacy settings were not fully migrated. No import changes were kept.', 'lmscrafter-user-menu-redirects' )
            );
        }

        $result['backed_up'] = true;
        return $result;
    }

    /**
     * Record a complete v5 import without remigrating its legacy compatibility
     * fields over the authoritative imported rules collection.
     *
     * @since 5.5.0
     * The caller owns the single authoritative settings write. This method
     * records only migration metadata and verifies each persisted value.
     *
     * @param array<string,mixed> $settings Sanitised imported settings.
     * @return true|WP_Error
     */
    public function mark_full_import_complete( array $settings ) {
        $missing = new stdClass();
        if ( get_option( 'lmsc_rsum_options', $missing ) !== $settings ) {
            return new WP_Error(
                'lmsc_rsum_import_settings_unverified',
                __( 'The imported settings could not be verified. No import changes were kept.', 'lmscrafter-user-menu-redirects' )
            );
        }

        $completed_at = time();
        if ( ! $this->update_option_checked( self::BACKUP_OPTION, $settings, false )
            || ! $this->update_option_checked( self::FLAG_OPTION, $completed_at, false )
            || ! $this->delete_option_checked( self::NOTICE_OPTION ) ) {
            return new WP_Error(
                'lmsc_rsum_import_metadata_write_failed',
                __( 'The import completion state could not be saved. No import changes were kept.', 'lmscrafter-user-menu-redirects' )
            );
        }

        return true;
    }

    /**
     * Remove only untouched rules created by the v4 migration.
     *
     * @return int|WP_Error Number of removed rules, or a persistence error.
     */
    private function remove_migrated_rules() {
        $rules     = LMSC_RSUM_Rules_Repository::all();
        $remaining = [];
        $removed   = 0;

        foreach ( $rules as $id => $rule ) {
            if ( ( $rule['source'] ?? '' ) === self::MIGRATION_TAG ) {
                $removed++;
                continue;
            }
            $remaining[ $id ] = $rule;
        }

        update_option( LMSC_RSUM_Rules_Repository::OPTION_KEY, $remaining, false );
        LMSC_RSUM_Rules_Repository::flush_cache();

        $missing = new stdClass();
        if ( get_option( LMSC_RSUM_Rules_Repository::OPTION_KEY, $missing ) !== $remaining ) {
            return new WP_Error(
                'lmsc_rsum_migrated_rules_remove_failed',
                __( 'Existing migrated rules could not be replaced safely. No import changes were kept.', 'lmscrafter-user-menu-redirects' )
            );
        }

        return $removed;
    }

    /** Verify an option update by reading its exact value back. */
    private function update_option_checked( string $option_name, $value, ?bool $autoload = null ): bool {
        if ( null === $autoload ) {
            update_option( $option_name, $value );
        } else {
            update_option( $option_name, $value, $autoload );
        }

        $missing = new stdClass();
        return get_option( $option_name, $missing ) === $value;
    }

    /** Verify that an option is absent after deletion. */
    private function delete_option_checked( string $option_name ): bool {
        delete_option( $option_name );
        $missing = new stdClass();
        return get_option( $option_name, $missing ) === $missing;
    }

    /** Capture every option whose authority changes during an ordinary migration. */
    private function snapshot_migration_state(): array {
        return $this->snapshot_options( [
            LMSC_RSUM_Rules_Repository::OPTION_KEY,
            self::BACKUP_OPTION,
            self::FLAG_OPTION,
            self::NOTICE_OPTION,
        ] );
    }

    /** Capture exact existence and value for an option collection. */
    private function snapshot_options( array $option_names ): array {
        $snapshot = [];
        foreach ( $option_names as $option_name ) {
            $missing = new stdClass();
            $value   = get_option( $option_name, $missing );
            $snapshot[ $option_name ] = [
                'exists' => $value !== $missing,
                'value'  => $value,
            ];
        }
        return $snapshot;
    }

    /** Restore an ordinary migration snapshot and align the repository cache. */
    private function restore_migration_state( array $snapshot ): bool {
        $restored = true;
        foreach ( $snapshot as $option_name => $state ) {
            if ( ! empty( $state['exists'] ) ) {
                if ( ! $this->update_option_checked( (string) $option_name, $state['value'] ) ) {
                    $restored = false;
                }
                continue;
            }

            if ( ! $this->delete_option_checked( (string) $option_name ) ) {
                $restored = false;
            }
        }

        LMSC_RSUM_Rules_Repository::flush_cache();
        return $restored;
    }

    /* ── Mapping core ────────────────────────────────────────────────── */

    /** @return int number of rules created */
    private function migrate_all( array $v4 ): int {
        $created = 0;
        $stride  = $this->migration_order_stride( $v4 );

        // Each category receives a dynamically sized order range. Fixed
        // 100-wide bands let a large earlier list spill into the next category
        // and silently invert v4's precedence (for example, user #102 after
        // First Login).
        foreach ( (array) ( $v4['user_redirects'] ?? [] ) as $i => $r ) {
            if ( empty( $r['user_id'] ) || empty( $r['url'] ) ) continue;
            $value = (string) (int) $r['user_id'];
            if ( $this->insert( [
                'condition_type'  => 'user_id',
                'condition_value' => $value,
                'login_url'       => $r['url'],
                'order'           => $stride + (int) $i,
                'enabled'         => ! empty( $r['enabled'] ),
            ] ) ) {
                $created++;
            }
        }

        // 1.5. First-login redirect → first_login.
        if ( ! empty( $v4['first_login_redirect'] ) && $this->insert( [
                'condition_type'  => 'first_login',
                'condition_value' => '',
                'login_url'       => $v4['first_login_redirect'],
                'order'           => 2 * $stride,
                'enabled'         => true,
            ] ) ) {
            $created++;
        }

        // 2. WooCommerce product purchases → wc_product.
        foreach ( (array) ( $v4['wc_product_redirects'] ?? [] ) as $i => $r ) {
            if ( empty( $r['product_id'] ) || empty( $r['url'] ) ) continue;
            $value = (string) (int) $r['product_id'];
            if ( $this->insert( [
                'condition_type'  => 'wc_product',
                'condition_value' => $value,
                'login_url'       => $r['url'],
                'order'           => ( 3 * $stride ) + (int) $i,
                'enabled'         => ! empty( $r['enabled'] ),
            ] ) ) {
                $created++;
            }
        }

        // 3. LearnDash courses → learndash_course (400–499)
        foreach ( (array) ( $v4['learndash_redirects'] ?? [] ) as $i => $r ) {
            if ( empty( $r['course_id'] ) || empty( $r['url'] ) ) continue;
            $value = (string) (int) $r['course_id'];
            if ( $this->insert( [
                'condition_type'  => 'learndash_course',
                'condition_value' => $value,
                'login_url'       => $r['url'],
                'order'           => ( 4 * $stride ) + (int) $i,
                'enabled'         => ! empty( $r['enabled'] ),
            ] ) ) {
                $created++;
            }
        }

        // 4. LearnDash groups → learndash_group (500–599)
        foreach ( (array) ( $v4['learndash_group_redirects'] ?? [] ) as $i => $r ) {
            if ( empty( $r['group_id'] ) || empty( $r['url'] ) ) continue;
            $value = (string) (int) $r['group_id'];
            if ( $this->insert( [
                'condition_type'  => 'learndash_group',
                'condition_value' => $value,
                'login_url'       => $r['url'],
                'order'           => ( 5 * $stride ) + (int) $i,
                'enabled'         => ! empty( $r['enabled'] ),
            ] ) ) {
                $created++;
            }
        }

        // 5. LifterLMS → lifterlms_course (600–699)
        foreach ( (array) ( $v4['lifterlms_redirects'] ?? [] ) as $i => $r ) {
            if ( empty( $r['course_id'] ) || empty( $r['url'] ) ) continue;
            $value = (string) (int) $r['course_id'];
            if ( $this->insert( [
                'condition_type'  => 'lifterlms_course',
                'condition_value' => $value,
                'login_url'       => $r['url'],
                'order'           => ( 6 * $stride ) + (int) $i,
                'enabled'         => ! empty( $r['enabled'] ),
            ] ) ) {
                $created++;
            }
        }

        // 6. TutorLMS → tutorlms_course (700–799)
        foreach ( (array) ( $v4['tutorlms_redirects'] ?? [] ) as $i => $r ) {
            if ( empty( $r['course_id'] ) || empty( $r['url'] ) ) continue;
            $value = (string) (int) $r['course_id'];
            if ( $this->insert( [
                'condition_type'  => 'tutorlms_course',
                'condition_value' => $value,
                'login_url'       => $r['url'],
                'order'           => ( 7 * $stride ) + (int) $i,
                'enabled'         => ! empty( $r['enabled'] ),
            ] ) ) {
                $created++;
            }
        }

        // 7. Memberships → memberpress / pmpro_level / wc_membership_plan  (800–949)
        $membership_map = [
            'memberpress'    => 'memberpress',
            'pmpro'          => 'pmpro_level',
            'wc_memberships' => 'wc_membership_plan',
        ];
        $m_order = 8 * $stride;
        foreach ( $membership_map as $v4_key => $v5_type ) {
            $list = $v4['membership_redirects'][ $v4_key ] ?? [];
            if ( ! is_array( $list ) ) continue;
            foreach ( $list as $level_id => $rule ) {
                $url     = is_array( $rule ) ? ( $rule['url'] ?? '' ) : (string) $rule;
                $enabled = is_array( $rule ) ? ! empty( $rule['enabled'] ) : ! empty( $url );
                if ( empty( $url ) ) continue;
                $value = (string) (int) $level_id;
                if ( $this->insert( [
                    'condition_type'  => $v5_type,
                    'condition_value' => $value,
                    'login_url'       => $url,
                    'order'           => $m_order++,
                    'enabled'         => $enabled,
                ] ) ) {
                    $created++;
                }
            }
        }

        // 8. Role redirects (login) → user_role (1000–1099)
        foreach ( (array) ( $v4['role_redirects'] ?? [] ) as $i => $r ) {
            if ( empty( $r['role'] ) || empty( $r['url'] ) ) continue;
            $value = (string) $r['role'];
            if ( $this->insert( [
                'condition_type'  => 'user_role',
                'condition_value' => $value,
                'login_url'       => $r['url'],
                'order'           => ( 10 * $stride ) + (int) $i,
                'enabled'         => ! empty( $r['enabled'] ),
            ] ) ) {
                $created++;
            }
        }

        // 9. Role logout redirects remain direction-only. Login and logout
        // legacy arrays can have different relative orders, and combining
        // them into one unified rule would force one direction to change its
        // winner.
        foreach ( (array) ( $v4['role_logout_redirects'] ?? [] ) as $i => $r ) {
            if ( empty( $r['role'] ) || empty( $r['url'] ) ) continue;
            if ( $this->insert( [
                'condition_type'  => 'user_role',
                'condition_value' => (string) $r['role'],
                'login_url'       => '',
                'logout_url'      => $r['url'],
                'order'           => ( 10 * $stride ) + (int) $i,
                'enabled'         => ! empty( $r['enabled'] ),
            ] ) ) {
                $created++;
            }
        }

        // 10. Membership logout redirects also retain their own ordering.
        $membership_logout_order = 8 * $stride;
        foreach ( $membership_map as $v4_key => $v5_type ) {
            $list = $v4['membership_logout_redirects'][ $v4_key ] ?? [];
            if ( ! is_array( $list ) ) continue;
            foreach ( $list as $level_id => $rule ) {
                $url     = is_array( $rule ) ? ( $rule['url'] ?? '' ) : (string) $rule;
                $enabled = is_array( $rule ) ? ! empty( $rule['enabled'] ) : ! empty( $url );
                if ( empty( $url ) ) continue;
                if ( $this->insert( [
                    'condition_type'  => $v5_type,
                    'condition_value' => (string) (int) $level_id,
                    'login_url'       => '',
                    'logout_url'      => $url,
                    'order'           => $membership_logout_order++,
                    'enabled'         => $enabled,
                ] ) ) {
                    $created++;
                }
            }
        }

        return $created;
    }

    /**
     * Return an order-band width larger than every possible migrated category.
     *
     * The total number of legacy rows is a safe upper bound for any one
     * category. Retaining a minimum of 100 keeps ordinary migrations familiar
     * while making category precedence correct for arbitrarily large setups.
     */
    private function migration_order_stride( array $v4 ): int {
        $total = ! empty( $v4['first_login_redirect'] ) ? 1 : 0;

        foreach ( [
            'user_redirects',
            'wc_product_redirects',
            'learndash_redirects',
            'learndash_group_redirects',
            'lifterlms_redirects',
            'tutorlms_redirects',
            'role_redirects',
            'role_logout_redirects',
        ] as $key ) {
            $total += count( (array) ( $v4[ $key ] ?? [] ) );
        }

        foreach ( [ 'membership_redirects', 'membership_logout_redirects' ] as $key ) {
            $groups = isset( $v4[ $key ] ) && is_array( $v4[ $key ] ) ? $v4[ $key ] : [];
            foreach ( [ 'memberpress', 'pmpro', 'wc_memberships' ] as $group ) {
                $total += count( (array) ( $groups[ $group ] ?? [] ) );
            }
        }

        return max( 100, $total + 1 );
    }

    /** Stamp + save unless the same semantic rule already exists. */
    private function insert( array $data ): bool {
        if ( $this->rule_write_failed ) {
            return false;
        }

        $candidate = [
            'condition_type'  => (string) ( $data['condition_type'] ?? 'always' ),
            'condition_value' => (string) ( $data['condition_value'] ?? '' ),
            'login_url'       => (string) ( $data['login_url'] ?? '' ),
            'logout_url'      => (string) ( $data['logout_url'] ?? '' ),
            'enabled'         => ! empty( $data['enabled'] ),
        ];
        foreach ( LMSC_RSUM_Rules_Repository::all() as $existing ) {
            $signature = [
                'condition_type'  => (string) ( $existing['condition_type'] ?? 'always' ),
                'condition_value' => (string) ( $existing['condition_value'] ?? '' ),
                'login_url'       => (string) ( $existing['login_url'] ?? '' ),
                'logout_url'      => (string) ( $existing['logout_url'] ?? '' ),
                'enabled'         => ! empty( $existing['enabled'] ),
            ];
            if ( $signature === $candidate ) {
                return false;
            }
            $same_condition = $signature['condition_type'] === $candidate['condition_type']
                && $signature['condition_value'] === $candidate['condition_value']
                && $signature['enabled'] === $candidate['enabled'];
            if ( $same_condition
                && '' !== $candidate['login_url']
                && '' === $candidate['logout_url']
                && $signature['login_url'] === $candidate['login_url'] ) {
                // A prior migration pass may already have merged logout data
                // into this login rule.
                return false;
            }
            if ( $same_condition
                && '' === $candidate['login_url']
                && '' !== $candidate['logout_url']
                && $signature['logout_url'] === $candidate['logout_url'] ) {
                return false;
            }
        }

        $data['source'] = self::MIGRATION_TAG;
        $id              = LMSC_RSUM_Rules_Repository::save( $data );

        // save() preserves the repository's historical int return contract, so
        // migration performs its own exact readback before claiming success.
        LMSC_RSUM_Rules_Repository::flush_cache();
        $persisted = LMSC_RSUM_Rules_Repository::find( $id );
        $expected  = LMSC_RSUM_Rules_Repository::sanitize_rule( $data, $id );
        if ( $persisted !== $expected ) {
            $this->rule_write_failed = true;
            return false;
        }

        return true;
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
     * and hold legacy authority until a subsequent import explicitly changes it.
     */
    public function restore(): bool {
        $this->restore_error = null;
        $backup = get_option( self::BACKUP_OPTION );
        if ( $backup === false || ! is_array( $backup ) ) {
            $this->restore_error = new WP_Error(
                'lmsc_rsum_restore_backup_missing',
                __( 'No backup found to restore from.', 'lmscrafter-user-menu-redirects' )
            );
            return false;
        }

        $snapshot = $this->snapshot_options( [
            'lmsc_rsum_options',
            LMSC_RSUM_Rules_Repository::OPTION_KEY,
            self::FLAG_OPTION,
            self::NOTICE_OPTION,
        ] );

        // Restore v4 options and retain only non-migration rules. The legacy-
        // authority sentinel is written last, after every data write has exact
        // readback, so the next admin request cannot immediately re-migrate.
        $saved = $this->update_option_checked( 'lmsc_rsum_options', $backup );

        // Drop only rules created by migration; user-created/edited rules survive.
        $rules     = get_option( LMSC_RSUM_Rules_Repository::OPTION_KEY, [] );
        $rules     = is_array( $rules ) ? $rules : [];
        $remaining = [];
        foreach ( $rules as $id => $r ) {
            if ( ( $r['source'] ?? '' ) !== self::MIGRATION_TAG ) {
                $remaining[ $id ] = $r;
            }
        }

        if ( $saved ) {
            $saved = $this->update_option_checked( LMSC_RSUM_Rules_Repository::OPTION_KEY, $remaining, false );
        }
        if ( $saved ) {
            $saved = $this->delete_option_checked( self::NOTICE_OPTION );
        }
        if ( $saved ) {
            $saved = $this->update_option_checked( self::FLAG_OPTION, self::RESTORED_SENTINEL, false );
        }

        if ( ! $saved ) {
            $rolled_back = $this->restore_migration_state( $snapshot );
            $this->restore_error = new WP_Error(
                'lmsc_rsum_restore_write_failed',
                $rolled_back
                    ? __( 'The v4 backup could not be restored safely. No restore changes were kept.', 'lmscrafter-user-menu-redirects' )
                    : __( 'The v4 restore failed and its previous state could not be fully recovered. Reload and verify this site.', 'lmscrafter-user-menu-redirects' )
            );
            return false;
        }

        LMSC_RSUM_Rules_Repository::flush_cache();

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
        $message = $this->restore_error instanceof WP_Error
            ? $this->restore_error->get_error_message()
            : __( 'The v4 backup could not be restored.', 'lmscrafter-user-menu-redirects' );
        wp_send_json_error( [ 'message' => $message ] );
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

        // v5 — use the same pure decision API as runtime and the Tools tester.
        require_once LMSC_RSUM_PLUGIN_DIR . 'includes/class-lmsc-rsum-rule-resolver.php';
        $resolver = new LMSC_RSUM_Rule_Resolver();
        $v5_login  = $resolver->resolve_decision( 'login', '', $user, [ 'source' => 'migration_compare' ] );
        $v5_logout = $resolver->resolve_decision( 'logout', '', $user, [ 'source' => 'migration_compare' ] );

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
            // Keep URL fields for compatibility with existing QA callers.
            'v5_login_url'   => $v5_login['url'],
            'v5_logout_url'  => $v5_logout['url'],
            'v5_login'       => $v5_login,
            'v5_logout'      => $v5_logout,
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
