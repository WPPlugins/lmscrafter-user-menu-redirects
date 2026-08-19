<?php
/**
 * v5 Tools tab.
 *
 * @package LMSCRSUMRedirection
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// This view is required from a class method; its variables are method-local.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$has_backup = class_exists( 'LMSC_RSUM_Migration' ) && LMSC_RSUM_Migration::get_backup_exists();
$export_payload = LMSC_RSUM_Admin::build_export_payload();
$export_json    = wp_json_encode( $export_payload, JSON_PRETTY_PRINT );
?>
<div class="lmsc-v5-tools">

    <!-- Redirect tester -->
    <div class="lmsc-v5-card">
        <div class="lmsc-v5-card-header"><h3><span class="dashicons dashicons-randomize"></span> <?php esc_html_e( 'Redirect tester', 'lmscrafter-user-menu-redirects' ); ?></h3></div>
        <div class="lmsc-v5-card-body">
            <p style="margin-top:0;"><?php esc_html_e( 'Simulate which rule will fire for a real user without actually redirecting them.', 'lmscrafter-user-menu-redirects' ); ?></p>
            <div style="display:flex;flex-direction:column;gap:10px;">
                <input type="text" id="rsum-test-username" style="width:100%;" placeholder="<?php esc_attr_e( 'username or email', 'lmscrafter-user-menu-redirects' ); ?>" />
                <div style="display:flex;gap:14px;align-items:center;flex-wrap:wrap;">
                    <label style="display:inline-flex;align-items:center;gap:4px;"><input type="radio" name="rsum-test-mode" value="login" checked> <?php esc_html_e( 'Login', 'lmscrafter-user-menu-redirects' ); ?></label>
                    <label style="display:inline-flex;align-items:center;gap:4px;"><input type="radio" name="rsum-test-mode" value="logout"> <?php esc_html_e( 'Logout', 'lmscrafter-user-menu-redirects' ); ?></label>
                    <button type="button" id="rsum-test-redirect-btn" class="button button-primary" style="margin-left:auto;"><?php esc_html_e( 'Run test', 'lmscrafter-user-menu-redirects' ); ?></button>
                </div>
            </div>
            <div id="rsum-test-results" style="display:none;margin-top:14px;"></div>
        </div>
    </div>

    <!-- Export -->
    <div class="lmsc-v5-card">
        <div class="lmsc-v5-card-header"><h3><span class="dashicons dashicons-download"></span> <?php esc_html_e( 'Export settings', 'lmscrafter-user-menu-redirects' ); ?></h3></div>
        <div class="lmsc-v5-card-body">
            <p class="description" style="margin-top:0"><?php esc_html_e( 'Download one versioned JSON file containing all plugin settings and every unified redirect rule.', 'lmscrafter-user-menu-redirects' ); ?></p>
            <textarea id="rsum-export-data" readonly rows="4" style="width:100%;font-family:monospace;font-size:12px;background:#f8fafc;border:1px solid var(--v5-border);border-radius:8px;padding:8px;"><?php echo esc_textarea( $export_json ); ?></textarea>
            <p>
                <button type="button" id="rsum-download-settings" class="button button-primary"><?php esc_html_e( 'Download JSON', 'lmscrafter-user-menu-redirects' ); ?></button>
                <button type="button" id="rsum-copy-settings" class="button" style="margin-left:6px;"><?php esc_html_e( 'Copy', 'lmscrafter-user-menu-redirects' ); ?></button>
            </p>
        </div>
    </div>

    <!-- Import -->
    <div class="lmsc-v5-card">
        <div class="lmsc-v5-card-header"><h3><span class="dashicons dashicons-upload"></span> <?php esc_html_e( 'Import settings', 'lmscrafter-user-menu-redirects' ); ?></h3></div>
        <div class="lmsc-v5-card-body">
            <p class="description" style="margin-top:0"><?php esc_html_e( 'Imports current full exports and older settings-only JSON files. A legacy import is migrated into unified rules automatically.', 'lmscrafter-user-menu-redirects' ); ?></p>
            <textarea id="rsum-import-data" rows="4" placeholder="<?php esc_attr_e( 'Paste JSON here…', 'lmscrafter-user-menu-redirects' ); ?>" style="width:100%;font-family:monospace;font-size:12px;border:1px solid var(--v5-border);border-radius:8px;padding:8px;"></textarea>
            <p>
                <button type="button" id="rsum-import-settings" class="button button-primary"><?php esc_html_e( 'Import', 'lmscrafter-user-menu-redirects' ); ?></button>
                <label class="button" style="margin-left:6px;cursor:pointer;">
                    <?php esc_html_e( 'Upload file', 'lmscrafter-user-menu-redirects' ); ?>
                    <input type="file" id="rsum-import-file" accept=".json" style="display:none;">
                </label>
            </p>
        </div>
    </div>

    <?php if ( $has_backup ) :
        $migration_ts = LMSC_RSUM_Migration::get_migration_timestamp();
        ?>
        <div class="lmsc-v5-card">
            <div class="lmsc-v5-card-header"><h3><span class="dashicons dashicons-backup"></span> <?php esc_html_e( 'v4 settings backup', 'lmscrafter-user-menu-redirects' ); ?></h3></div>
            <div class="lmsc-v5-card-body">
                <p>
                    <?php if ( $migration_ts ) {
                        /* translators: %s is the date the migration ran. */
                        printf( esc_html__( 'Backed up & migrated on %s.', 'lmscrafter-user-menu-redirects' ),
                            esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $migration_ts ) ) );
                    } else {
                        esc_html_e( 'Your v4 redirect settings have been backed up.', 'lmscrafter-user-menu-redirects' );
                    } ?>
                </p>
                <p class="description"><?php esc_html_e( 'Restore reverts settings and removes rules that were created by the migration. Rules you created yourself stay.', 'lmscrafter-user-menu-redirects' ); ?></p>
                <button type="button" id="lmsc-rsum-migration-restore" class="button" data-nonce="<?php echo esc_attr( wp_create_nonce( LMSC_RSUM_Migration::NONCE_ACTION ) ); ?>" style="color:var(--v5-primary);border-color:var(--v5-primary);">
                    <?php esc_html_e( 'Restore v4 backup', 'lmscrafter-user-menu-redirects' ); ?>
                </button>
                <script>
                (function(){
                    var btn = document.getElementById('lmsc-rsum-migration-restore');
                    if (!btn) return;
                    btn.addEventListener('click', function(){
                        var go = function () {
                            var orig = btn.innerText; btn.disabled = true; btn.innerText = '…';
                            jQuery.post(ajaxurl, { action: 'lmsc_rsum_migration_restore', nonce: btn.getAttribute('data-nonce') })
                                .done(function(resp){ btn.disabled = false; btn.innerText = orig; if (resp && resp.success){ alert(resp.data && resp.data.message || 'Restored.'); location.reload(); } else { alert(resp && resp.data && resp.data.message || 'Restore failed.'); } })
                                .fail(function(){ btn.disabled = false; btn.innerText = orig; alert('Restore failed.'); });
                        };
                        if (window.lmscConfirm) {
                            window.lmscConfirm({
                                title: '<?php echo esc_js( __( 'Restore v4 backup?', 'lmscrafter-user-menu-redirects' ) ); ?>',
                                message: '<?php echo esc_js( __( 'Your current settings will be replaced with the v4 backup and migrated rules will be removed. Rules you created yourself stay. This cannot be undone.', 'lmscrafter-user-menu-redirects' ) ); ?>',
                                confirmLabel: '<?php echo esc_js( __( 'Restore backup', 'lmscrafter-user-menu-redirects' ) ); ?>',
                                cancelLabel: '<?php echo esc_js( __( 'Cancel', 'lmscrafter-user-menu-redirects' ) ); ?>',
                                danger: true
                            }).then(function (ok) { if (ok) go(); });
                        } else {
                            if (confirm('<?php echo esc_js( __( 'Restore your v4 redirect settings and remove migrated rules? This cannot be undone.', 'lmscrafter-user-menu-redirects' ) ); ?>')) go();
                        }
                    });
                })();
                </script>
            </div>
        </div>
    <?php endif; ?>

    <!-- Reset -->
    <div class="lmsc-v5-card">
        <div class="lmsc-v5-card-header"><h3><span class="dashicons dashicons-trash"></span> <?php esc_html_e( 'Reset all settings', 'lmscrafter-user-menu-redirects' ); ?></h3></div>
        <div class="lmsc-v5-card-body">
            <p class="description" style="margin-top:0"><?php esc_html_e( 'Wipes plugin settings back to factory defaults. Rules on the Rules tab are not affected by this — delete them individually if needed.', 'lmscrafter-user-menu-redirects' ); ?></p>
            <button type="button" id="rsum-reset-settings" class="button" style="color:#b91c1c;border-color:#fecaca;"><?php esc_html_e( 'Reset settings', 'lmscrafter-user-menu-redirects' ); ?></button>
        </div>
    </div>

</div>

<!-- Advanced: redirect activity log -->
<div class="lmsc-v5-card" style="margin-top:16px;">
    <div class="lmsc-v5-card-body">
        <details class="lmsc-v5-advanced">
            <summary><span class="dashicons dashicons-list-view" style="font-size:16px;width:16px;height:16px;color:var(--v5-primary);vertical-align:-3px;margin-right:4px;"></span><?php esc_html_e( 'Redirect activity log', 'lmscrafter-user-menu-redirects' ); ?></summary>
            <div style="margin-top:12px;">
                <?php
                if ( class_exists( 'LMSC_RSUM_Redirect_Log' ) ) {
                    require LMSC_RSUM_PLUGIN_DIR . 'admin/partials/tabs/tab-redirect-log.php';
                } else {
                    echo '<p class="description">' . esc_html__( 'Redirect log is not available.', 'lmscrafter-user-menu-redirects' ) . '</p>';
                }
                ?>
            </div>
        </details>
    </div>
</div>
