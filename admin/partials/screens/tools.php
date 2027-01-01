<?php
/**
 * Tools: import from another plugin, the redirect history, and copies of the
 * setup.
 *
 * In scope: $this->options (with defaults) and $this->rules_controller.
 *
 * @package LMSCRSUMRedirection
 * @since   6.0.0
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// This view is required from a class method; its variables are method-local.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$importer = new LMSC_RSUM_Importer( $this->rules_controller->get_resolver_for_tab() );
$sources  = LMSC_RSUM_Importer::sources();
$previews = array_map( [ $importer, 'preview' ], array_combine( array_keys( $sources ), array_keys( $sources ) ) );
$undo     = LMSC_RSUM_Importer::state()['undo'] ?? null;

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only screen state and messages.
$from     = isset( $_GET['from'] ) ? sanitize_key( wp_unslash( (string) $_GET['from'] ) ) : '';
$imported = isset( $_GET['imported'] ) ? absint( $_GET['imported'] ) : null;
$undone   = isset( $_GET['import_undone'] );
// phpcs:enable WordPress.Security.NonceVerification.Recommended
if ( ! isset( $sources[ $from ] ) ) {
    // Start with a plugin that has something to offer.
    $from = (string) ( array_key_first( array_filter( $previews ) ) ?? 'loginwp' );
}
$rows       = $previews[ $from ];
$importable = array_filter( $rows, static fn( array $row ): bool => in_array( $row['status'], [ 'new', 'differs' ], true ) );
$ticked     = count( wp_list_filter( $rows, [ 'status' => 'new' ] ) );
$results    = [
    'new'     => __( 'New', 'lmscrafter-user-menu-redirects' ),
    'same'    => __( 'You have this already', 'lmscrafter-user-menu-redirects' ),
    'differs' => __( 'Yours is different', 'lmscrafter-user-menu-redirects' ),
    'blocked' => __( 'Cannot be copied', 'lmscrafter-user-menu-redirects' ),
];

$is_recording = LMSC_RSUM_Redirect_Log::is_logging_enabled();
$has_log      = $is_recording || LMSC_RSUM_Redirect_Log::get_stats()['total_entries'] > 0;
$keep         = max( 1, (int) $this->options['redirect_log_retention_days'] );
?>
<div class="lra-page-head">
    <div>
        <h2 class="lra-title"><?php esc_html_e( 'Tools', 'lmscrafter-user-menu-redirects' ); ?></h2>
        <p class="lra-muted"><?php esc_html_e( 'Move from another plugin, see what happened, and copy your setup.', 'lmscrafter-user-menu-redirects' ); ?></p>
    </div>
</div>

<?php if ( $undone ) : ?>
    <div class="notice notice-success is-dismissible inline"><p><?php esc_html_e( 'The import was undone. Everything you changed afterwards is still there.', 'lmscrafter-user-menu-redirects' ); ?></p></div>
<?php elseif ( 0 === $imported ) : ?>
    <div class="notice notice-warning inline"><p><?php esc_html_e( 'Nothing was selected, so nothing was imported.', 'lmscrafter-user-menu-redirects' ); ?></p></div>
<?php elseif ( is_array( $undo ) && isset( $sources[ $undo['source'] ] ) ) : ?>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="lra-callout is-good">
        <?php wp_nonce_field( LMSC_RSUM_Importer::ACTION ); ?>
        <input type="hidden" name="action" value="<?php echo esc_attr( LMSC_RSUM_Importer::ACTION ); ?>" />
        <?php LMSC_RSUM_Fields::print_icon( 'check', 26 ); ?>
        <div>
            <h3>
                <?php
                /* translators: 1: number of redirects, 2: plugin name. */
                echo esc_html( sprintf( _n( '%1$d redirect came over from %2$s', '%1$d redirects came over from %2$s', $undo['count'], 'lmscrafter-user-menu-redirects' ), $undo['count'], $sources[ $undo['source'] ]['name'] ) );
                ?>
            </h3>
            <p>
                <?php
                echo esc_html( '' !== $undo['plugin']
                    /* translators: %s: plugin name. */
                    ? sprintf( __( '%s is off now. Undo takes the import back and turns it on again.', 'lmscrafter-user-menu-redirects' ), $sources[ $undo['source'] ]['name'] )
                    : __( 'Undo takes the import back. Your own later changes stay.', 'lmscrafter-user-menu-redirects' ) );
                ?>
            </p>
        </div>
        <div class="lra-actions">
            <button type="submit" class="lra-button is-plain" name="task" value="keep"><?php esc_html_e( 'Keep it', 'lmscrafter-user-menu-redirects' ); ?></button>
            <button type="submit" class="lra-button" name="task" value="undo"><?php esc_html_e( 'Undo import', 'lmscrafter-user-menu-redirects' ); ?></button>
            <a class="lra-button is-dark" href="<?php echo esc_url( LMSC_RSUM_Settings::url( 'rules' ) ); ?>"><?php esc_html_e( 'See your redirects', 'lmscrafter-user-menu-redirects' ); ?></a>
        </div>
    </form>
<?php endif; ?>

<section class="lra-card" id="import">
    <div class="lra-head">
        <div>
            <h3><?php esc_html_e( 'Move from another plugin', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <p class="lra-muted"><?php esc_html_e( 'Check what comes over. Nothing changes until you import.', 'lmscrafter-user-menu-redirects' ); ?></p>
        </div>
        <form method="get" class="lra-actions">
            <input type="hidden" name="page" value="rsum-settings" />
            <input type="hidden" name="tab" value="tools" />
            <label for="lmsc-import-from"><?php esc_html_e( 'From', 'lmscrafter-user-menu-redirects' ); ?></label>
            <select id="lmsc-import-from" name="from" data-submit>
                <?php foreach ( $sources as $source => $plugin ) : ?>
                    <option value="<?php echo esc_attr( $source ); ?>" <?php selected( $from, $source ); ?>>
                        <?php
                        $found = count( $previews[ $source ] );
                        echo esc_html( $found
                            /* translators: 1: plugin name, 2: number of settings found. */
                            ? sprintf( __( '%1$s (%2$d found)', 'lmscrafter-user-menu-redirects' ), $plugin['name'], $found )
                            /* translators: %s: plugin name. */
                            : sprintf( __( '%s (nothing found)', 'lmscrafter-user-menu-redirects' ), $plugin['name'] ) );
                        ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <noscript><button type="submit" class="lra-button"><?php esc_html_e( 'Show', 'lmscrafter-user-menu-redirects' ); ?></button></noscript>
        </form>
    </div>

    <?php if ( ! $rows ) : ?>
        <p class="lra-empty">
            <?php
            /* translators: %s: plugin name. */
            echo esc_html( sprintf( __( 'This site has no saved redirects from %s. If you use it on another site, install LoginRoute there and import on that site.', 'lmscrafter-user-menu-redirects' ), $sources[ $from ]['name'] ) );
            ?>
        </p>
    <?php else : ?>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="lmsc-import-form">
            <?php wp_nonce_field( LMSC_RSUM_Importer::ACTION ); ?>
            <input type="hidden" name="action" value="<?php echo esc_attr( LMSC_RSUM_Importer::ACTION ); ?>" />
            <input type="hidden" name="source" value="<?php echo esc_attr( $from ); ?>" />
            <div class="lra-scroll">
                <table class="lra-table lra-import">
                    <thead>
                        <tr>
                            <th scope="col"><?php esc_html_e( 'Use', 'lmscrafter-user-menu-redirects' ); ?></th>
                            <th scope="col"><?php esc_html_e( 'Who', 'lmscrafter-user-menu-redirects' ); ?></th>
                            <th scope="col"><?php esc_html_e( 'After login', 'lmscrafter-user-menu-redirects' ); ?></th>
                            <th scope="col"><?php esc_html_e( 'After logout', 'lmscrafter-user-menu-redirects' ); ?></th>
                            <th scope="col"><?php esc_html_e( 'Result', 'lmscrafter-user-menu-redirects' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $rows as $key => $row ) : ?>
                            <tr>
                                <td><input type="checkbox" name="rows[]" value="<?php echo esc_attr( $key ); ?>" aria-label="<?php echo esc_attr( $row['who'] ); ?>" <?php checked( 'new' === $row['status'] ); ?> <?php disabled( ! isset( $importable[ $key ] ) ); ?> /></td>
                                <th scope="row"><strong><?php echo esc_html( $row['who'] ); ?></strong><span class="lra-muted"><?php echo esc_html( $row['kind'] ); ?></span></th>
                                <?php foreach ( [ 'login', 'logout' ] as $direction ) : ?>
                                    <td><?php echo '' === $row[ $direction ] ? '<span class="lra-muted">' . esc_html__( 'Not set', 'lmscrafter-user-menu-redirects' ) . '</span>' : esc_html( LMSC_RSUM_Fields::short_url( $row[ $direction ] ) ); ?></td>
                                <?php endforeach; ?>
                                <td>
                                    <strong class="lra-result is-<?php echo esc_attr( $row['status'] ); ?>"><?php echo esc_html( $results[ $row['status'] ] ); ?></strong>
                                    <span class="lra-muted"><?php echo esc_html( 'differs' === $row['status'] ? __( 'Tick it to replace yours.', 'lmscrafter-user-menu-redirects' ) : $row['note'] ); ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ( $importable ) : ?>
                <div class="lra-foot is-split">
                    <?php if ( LMSC_RSUM_Importer::can_turn_off( $from ) ) : ?>
                        <label class="lra-check"><input type="checkbox" name="turn_off" value="1" <?php checked( $sources[ $from ]['turn_off'] ); ?> />
                            <?php
                            echo esc_html( $sources[ $from ]['turn_off']
                                /* translators: %s: plugin name. */
                                ? sprintf( __( 'Turn off %s afterwards, so only one plugin redirects', 'lmscrafter-user-menu-redirects' ), $sources[ $from ]['name'] )
                                /* translators: %s: plugin name. */
                                : sprintf( __( 'Turn off %s afterwards. It also styles your WordPress login page, which then looks standard again', 'lmscrafter-user-menu-redirects' ), $sources[ $from ]['name'] ) );
                            ?>
                        </label>
                    <?php else : ?>
                        <span></span>
                    <?php endif; ?>
                    <button type="submit" class="lra-button is-primary" name="task" value="import"><span><?php esc_html_e( 'Import selected', 'lmscrafter-user-menu-redirects' ); ?> (<span data-import-count><?php echo esc_html( (string) $ticked ); ?></span>)</span></button>
                </div>
            <?php endif; ?>
        </form>
    <?php endif; ?>
</section>

<section class="lra-card" id="history">
    <div class="lra-head">
        <div>
            <h3><?php esc_html_e( 'Redirect history', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <p class="lra-muted">
                <?php
                /* translators: %d: number of days records are kept. */
                echo esc_html( sprintf( _n( 'Who was sent where, and why. Deleted after %d day.', 'Who was sent where, and why. Deleted after %d days.', $keep, 'lmscrafter-user-menu-redirects' ), $keep ) );
                ?>
            </p>
        </div>
        <?php if ( $has_log ) : ?>
            <form id="lmsc-log-filter" class="lra-actions" role="search">
                <input type="search" id="lmsc-log-search" placeholder="<?php esc_attr_e( 'Search', 'lmscrafter-user-menu-redirects' ); ?>" aria-label="<?php esc_attr_e( 'Search by person, rule, or page', 'lmscrafter-user-menu-redirects' ); ?>" />
                <select id="lmsc-log-type" aria-label="<?php esc_attr_e( 'What to show', 'lmscrafter-user-menu-redirects' ); ?>">
                    <option value=""><?php esc_html_e( 'Logins and logouts', 'lmscrafter-user-menu-redirects' ); ?></option>
                    <option value="login"><?php esc_html_e( 'Logins', 'lmscrafter-user-menu-redirects' ); ?></option>
                    <option value="logout"><?php esc_html_e( 'Logouts', 'lmscrafter-user-menu-redirects' ); ?></option>
                </select>
                <button type="button" class="lra-button" id="lmsc-log-export"><?php esc_html_e( 'Download CSV', 'lmscrafter-user-menu-redirects' ); ?></button>
            </form>
        <?php endif; ?>
    </div>

    <?php if ( ! $is_recording ) : ?>
        <p class="lra-empty">
            <?php esc_html_e( 'The history is off, so new redirects are not listed.', 'lmscrafter-user-menu-redirects' ); ?>
            <a href="<?php echo esc_url( LMSC_RSUM_Settings::url( 'settings' ) . '#privacy' ); ?>"><?php esc_html_e( 'Turn it on', 'lmscrafter-user-menu-redirects' ); ?></a>
        </p>
    <?php endif; ?>

    <?php if ( $has_log ) : ?>
        <div class="lra-scroll">
            <table class="lra-table lra-log">
                <thead>
                    <tr>
                        <th scope="col"><?php esc_html_e( 'When', 'lmscrafter-user-menu-redirects' ); ?></th>
                        <th scope="col"><?php esc_html_e( 'Who', 'lmscrafter-user-menu-redirects' ); ?></th>
                        <th scope="col"><?php esc_html_e( 'What', 'lmscrafter-user-menu-redirects' ); ?></th>
                        <th scope="col"><?php esc_html_e( 'Rule', 'lmscrafter-user-menu-redirects' ); ?></th>
                        <th scope="col"><?php esc_html_e( 'Opened', 'lmscrafter-user-menu-redirects' ); ?></th>
                    </tr>
                </thead>
                <tbody aria-live="polite"></tbody>
            </table>
        </div>
        <div class="lra-foot is-split">
            <span class="lra-fields is-inline">
                <label for="lmsc-log-from"><?php esc_html_e( 'From', 'lmscrafter-user-menu-redirects' ); ?></label><input type="date" id="lmsc-log-from" />
                <label for="lmsc-log-to"><?php esc_html_e( 'To', 'lmscrafter-user-menu-redirects' ); ?></label><input type="date" id="lmsc-log-to" />
            </span>
            <span class="lra-actions">
                <span class="lra-muted" data-log-range></span>
                <button type="button" class="lra-button" data-log-step="-1" hidden><?php esc_html_e( 'Previous', 'lmscrafter-user-menu-redirects' ); ?></button>
                <button type="button" class="lra-button" data-log-step="1" hidden><?php esc_html_e( 'Next', 'lmscrafter-user-menu-redirects' ); ?></button>
                <button type="button" class="lra-link is-danger" id="lmsc-log-clear"><?php esc_html_e( 'Clear history', 'lmscrafter-user-menu-redirects' ); ?></button>
            </span>
        </div>
    <?php endif; ?>
</section>

<div class="lra-thirds" id="copy">
    <section class="lra-card lra-pad">
        <h3><?php esc_html_e( 'Save a copy', 'lmscrafter-user-menu-redirects' ); ?></h3>
        <p class="lra-muted"><?php esc_html_e( 'One file with every rule, setting, and your form design.', 'lmscrafter-user-menu-redirects' ); ?></p>
        <button type="button" class="lra-button" id="lmsc-export-download" data-export="<?php echo esc_attr( (string) wp_json_encode( LMSC_RSUM_Admin::build_export_payload() ) ); ?>"><?php esc_html_e( 'Download file', 'lmscrafter-user-menu-redirects' ); ?></button>
    </section>
    <section class="lra-card lra-pad">
        <h3><?php esc_html_e( 'Load a copy', 'lmscrafter-user-menu-redirects' ); ?></h3>
        <p class="lra-muted"><?php esc_html_e( 'Replaces the setup on this site. You are asked first.', 'lmscrafter-user-menu-redirects' ); ?></p>
        <label class="lra-button lra-file"><input type="file" id="lmsc-import-file" accept=".json,application/json" /><?php esc_html_e( 'Choose file', 'lmscrafter-user-menu-redirects' ); ?></label>
    </section>
    <section class="lra-card lra-pad">
        <h3><?php esc_html_e( 'Start again', 'lmscrafter-user-menu-redirects' ); ?></h3>
        <p class="lra-muted"><?php esc_html_e( 'Puts every setting and your form design back to the default. Your rules stay.', 'lmscrafter-user-menu-redirects' ); ?></p>
        <button type="button" class="lra-button is-danger" id="lmsc-reset"><?php esc_html_e( 'Reset LoginRoute', 'lmscrafter-user-menu-redirects' ); ?></button>
    </section>
    <?php if ( LMSC_RSUM_Migration::get_backup_exists() && LMSC_RSUM_Migration::has_v4_redirects() ) : ?>
        <section class="lra-card lra-pad">
            <h3><?php esc_html_e( 'Version 4 backup', 'lmscrafter-user-menu-redirects' ); ?></h3>
            <p class="lra-muted">
                <?php
                $migrated_at = LMSC_RSUM_Migration::get_migration_timestamp();
                echo esc_html( $migrated_at
                    /* translators: %s: date of the upgrade. */
                    ? sprintf( __( 'Your settings from before the upgrade on %s.', 'lmscrafter-user-menu-redirects' ), wp_date( get_option( 'date_format' ), $migrated_at ) )
                    : __( 'Your settings from before the upgrade.', 'lmscrafter-user-menu-redirects' ) );
                ?>
            </p>
            <button type="button" class="lra-button" id="lmsc-restore"><?php esc_html_e( 'Restore backup', 'lmscrafter-user-menu-redirects' ); ?></button>
        </section>
    <?php endif; ?>
</div>
