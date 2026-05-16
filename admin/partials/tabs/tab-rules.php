<?php
/**
 * v5 Rules dashboard — stats cards + WP_List_Table + right sidebar.
 *
 * In scope (set by LMSC_RSUM_Rules_Controller::render_list_screen):
 *   $resolver — LMSC_RSUM_Rule_Resolver
 *   $table    — prepared LMSC_RSUM_Rules_Table
 *
 * @package LMSCRSUMRedirection
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$add_url = add_query_arg(
    [ 'page' => 'rsum-settings', 'tab' => 'rules', 'action' => 'add' ],
    admin_url( 'options-general.php' )
);

// Stats
$all_rules        = LMSC_RSUM_Rules_Repository::all();
$total_rules      = count( $all_rules );
$enabled_rules    = count( array_filter( $all_rules, fn( $r ) => ! empty( $r['enabled'] ) ) );

// Integrations detected
$types = $resolver->get_types();
$active_integrations = 0;
foreach ( $types as $t ) {
    if ( in_array( $t['group'] ?? '', [ 'core', 'advanced' ], true ) ) continue;
    if ( ! empty( $t['available'] ) && call_user_func( $t['available'] ) ) {
        $active_integrations++;
    }
}

// Fallback completeness — count of fallback fields set
$opts = get_option( 'lmsc_rsum_options', [] );
$fallbacks_set = 0;
if ( ! empty( $opts['login_redirect'] )  || ( $opts['login_redirect_type']  ?? 'custom' ) !== 'custom' ) $fallbacks_set++;
if ( ! empty( $opts['logout_redirect'] ) || ( $opts['logout_redirect_type'] ?? 'custom' ) !== 'custom' ) $fallbacks_set++;
if ( ! empty( $opts['register_redirect'] ) ) $fallbacks_set++;

// Quick setup checklist
$checklist = [
    [ 'label' => __( 'Wizard completed', 'lmscrafter-user-menu-redirects' ),     'done' => class_exists( 'LMSC_RSUM_Setup_Wizard' ) && LMSC_RSUM_Setup_Wizard::is_completed_for_current_user() ],
    [ 'label' => __( 'At least one rule added', 'lmscrafter-user-menu-redirects' ), 'done' => $total_rules > 0 ],
    [ 'label' => __( 'Login fallback configured', 'lmscrafter-user-menu-redirects' ),   'done' => ! empty( $opts['login_redirect'] )  || ( $opts['login_redirect_type']  ?? 'custom' ) !== 'custom' ],
    [ 'label' => __( 'Logout fallback configured', 'lmscrafter-user-menu-redirects' ),  'done' => ! empty( $opts['logout_redirect'] ) || ( $opts['logout_redirect_type'] ?? 'custom' ) !== 'custom' ],
];

// Detected-integrations summary (with brand chip metadata)
$detected = [];
foreach ( $types as $slug => $t ) {
    if ( in_array( $t['group'] ?? '', [ 'core', 'advanced' ], true ) ) continue;
    if ( ! empty( $t['available'] ) && call_user_func( $t['available'] ) ) {
        $detected[ $slug ] = [
            'label' => $t['label'],
            'brand' => $t['brand'] ?? null,
        ];
    }
}
?>

<!-- Stats -->
<div class="lmsc-v5-stats">
    <div class="lmsc-v5-stat" data-accent="blue">
        <div class="lmsc-v5-stat-icon"><span class="dashicons dashicons-list-view"></span></div>
        <div class="lmsc-v5-stat-body">
            <div class="lmsc-v5-stat-label"><?php esc_html_e( 'Total rules', 'lmscrafter-user-menu-redirects' ); ?></div>
            <div class="lmsc-v5-stat-number"><?php echo (int) $total_rules; ?></div>
        </div>
    </div>
    <div class="lmsc-v5-stat" data-accent="green">
        <div class="lmsc-v5-stat-icon"><span class="dashicons dashicons-yes"></span></div>
        <div class="lmsc-v5-stat-body">
            <div class="lmsc-v5-stat-label"><?php esc_html_e( 'Enabled', 'lmscrafter-user-menu-redirects' ); ?></div>
            <div class="lmsc-v5-stat-number"><?php echo (int) $enabled_rules; ?></div>
            <div class="lmsc-v5-stat-sub"><?php echo esc_html( sprintf( /* translators: %d disabled rules */ __( '%d disabled', 'lmscrafter-user-menu-redirects' ), max( 0, $total_rules - $enabled_rules ) ) ); ?></div>
        </div>
    </div>
    <div class="lmsc-v5-stat" data-accent="purple">
        <div class="lmsc-v5-stat-icon"><span class="dashicons dashicons-admin-plugins"></span></div>
        <div class="lmsc-v5-stat-body">
            <div class="lmsc-v5-stat-label"><?php esc_html_e( 'Integrations', 'lmscrafter-user-menu-redirects' ); ?></div>
            <div class="lmsc-v5-stat-number"><?php echo (int) $active_integrations; ?></div>
            <div class="lmsc-v5-stat-sub"><?php esc_html_e( 'active on this site', 'lmscrafter-user-menu-redirects' ); ?></div>
        </div>
    </div>
    <div class="lmsc-v5-stat" data-accent="amber">
        <div class="lmsc-v5-stat-icon"><span class="dashicons dashicons-admin-settings"></span></div>
        <div class="lmsc-v5-stat-body">
            <div class="lmsc-v5-stat-label"><?php esc_html_e( 'Fallbacks set', 'lmscrafter-user-menu-redirects' ); ?></div>
            <div class="lmsc-v5-stat-number"><?php echo (int) $fallbacks_set; ?>/3</div>
            <div class="lmsc-v5-stat-sub"><?php esc_html_e( 'login / logout / register', 'lmscrafter-user-menu-redirects' ); ?></div>
        </div>
    </div>
</div>

<!-- Grid: rules main + sidebar -->
<div class="lmsc-v5-grid">

    <!-- Main: rules card -->
    <div>
        <div class="lmsc-v5-card">
            <div class="lmsc-v5-card-header">
                <h3><span class="dashicons dashicons-list-view"></span> <?php esc_html_e( 'Redirect rules', 'lmscrafter-user-menu-redirects' ); ?></h3>
                <a class="button button-primary" href="<?php echo esc_url( $add_url ); ?>">
                    <span class="dashicons dashicons-plus"></span><?php esc_html_e( 'Add new rule', 'lmscrafter-user-menu-redirects' ); ?>
                </a>
            </div>
            <div class="lmsc-v5-card-body">
                <p class="description" style="margin-top:0">
                    <?php esc_html_e( 'Lower order numbers run first. The first matching rule wins. Empty URL on either column means "skip this rule for that direction".', 'lmscrafter-user-menu-redirects' ); ?>
                </p>

                <?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
                <?php if ( isset( $_GET['saved'] ) ) : ?>
                    <div class="notice notice-success is-dismissible inline"><p><?php esc_html_e( 'Rule saved.', 'lmscrafter-user-menu-redirects' ); ?></p></div>
                <?php endif; ?>
                <?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
                <?php if ( isset( $_GET['deleted'] ) ) : ?>
                    <div class="notice notice-success is-dismissible inline"><p><?php esc_html_e( 'Rule deleted.', 'lmscrafter-user-menu-redirects' ); ?></p></div>
                <?php endif; ?>

                <form method="get" class="lmsc-rules-search">
                    <input type="hidden" name="page" value="rsum-settings" />
                    <input type="hidden" name="tab"  value="rules" />
                    <?php $table->search_box( __( 'Search rules', 'lmscrafter-user-menu-redirects' ), 'lmsc-rules-search-input' ); ?>
                </form>

                <form method="post" id="lmsc-rules-list-form">
                    <?php $table->display(); ?>
                </form>
            </div>
        </div>
    </div>

    <!-- Sidebar -->
    <aside>
        <!-- Quick setup checklist -->
        <div class="lmsc-v5-card">
            <div class="lmsc-v5-card-header"><h3><span class="dashicons dashicons-flag"></span> <?php esc_html_e( 'Quick setup', 'lmscrafter-user-menu-redirects' ); ?></h3></div>
            <div class="lmsc-v5-card-body">
                <ul class="lmsc-v5-checklist">
                    <?php foreach ( $checklist as $c ) : ?>
                        <li class="<?php echo $c['done'] ? 'done' : ''; ?>">
                            <span class="lmsc-v5-check"><span class="dashicons dashicons-yes"></span></span>
                            <span class="lmsc-v5-check-text"><?php echo esc_html( $c['label'] ); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <!-- Detected integrations -->
        <div class="lmsc-v5-card">
            <div class="lmsc-v5-card-header"><h3><span class="dashicons dashicons-admin-plugins"></span> <?php esc_html_e( 'Detected integrations', 'lmscrafter-user-menu-redirects' ); ?></h3></div>
            <div class="lmsc-v5-card-body">
                <?php if ( empty( $detected ) ) : ?>
                    <p class="description" style="margin:0"><?php esc_html_e( 'No supported third-party plugins active. Core rule types (role, user, capability) still work.', 'lmscrafter-user-menu-redirects' ); ?></p>
                <?php else : ?>
                    <ul class="lmsc-v5-sidebar-brands">
                        <?php foreach ( $detected as $slug => $meta ) :
                            $brand = $meta['brand'] ?? null;
                            $color = $brand['color']    ?? '#94a3b8';
                            $init  = $brand['initials'] ?? '?';
                            ?>
                            <li>
                                <span class="brand-chip" style="background: <?php echo esc_attr( $color ); ?>;"><?php echo esc_html( $init ); ?></span>
                                <span class="brand-label" title="<?php echo esc_attr( $meta['label'] ); ?>"><?php echo esc_html( $meta['label'] ); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <p style="margin:14px 0 0">
                        <a href="<?php echo esc_url( admin_url( 'options-general.php?page=rsum-settings&tab=integrations' ) ); ?>"><?php esc_html_e( 'See all integrations →', 'lmscrafter-user-menu-redirects' ); ?></a>
                    </p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Fallback summary -->
        <div class="lmsc-v5-card">
            <div class="lmsc-v5-card-header"><h3><span class="dashicons dashicons-migrate"></span> <?php esc_html_e( 'Fallback settings', 'lmscrafter-user-menu-redirects' ); ?></h3></div>
            <div class="lmsc-v5-card-body">
                <p style="margin:0 0 6px;font-size:13px;">
                    <strong><?php esc_html_e( 'After login:', 'lmscrafter-user-menu-redirects' ); ?></strong>
                    <?php
                    $lt = $opts['login_redirect_type'] ?? 'custom';
                    if ( $lt === 'home' ) {
                        esc_html_e( 'Home page', 'lmscrafter-user-menu-redirects' );
                    } elseif ( $lt === 'referrer' ) {
                        esc_html_e( 'Previous page', 'lmscrafter-user-menu-redirects' );
                    } elseif ( ! empty( $opts['login_redirect'] ) ) {
                        echo '<code style="font-size:11px;">' . esc_html( wp_parse_url( $opts['login_redirect'], PHP_URL_PATH ) ?: $opts['login_redirect'] ) . '</code>';
                    } else {
                        echo '<em style="color:var(--v5-text-soft);">' . esc_html__( 'WordPress default', 'lmscrafter-user-menu-redirects' ) . '</em>';
                    }
                    ?>
                </p>
                <p style="margin:0;font-size:13px;">
                    <strong><?php esc_html_e( 'After logout:', 'lmscrafter-user-menu-redirects' ); ?></strong>
                    <?php
                    $lt = $opts['logout_redirect_type'] ?? 'custom';
                    if ( $lt === 'home' ) {
                        esc_html_e( 'Home page', 'lmscrafter-user-menu-redirects' );
                    } elseif ( $lt === 'login' ) {
                        esc_html_e( 'Login page', 'lmscrafter-user-menu-redirects' );
                    } elseif ( ! empty( $opts['logout_redirect'] ) ) {
                        echo '<code style="font-size:11px;">' . esc_html( wp_parse_url( $opts['logout_redirect'], PHP_URL_PATH ) ?: $opts['logout_redirect'] ) . '</code>';
                    } else {
                        echo '<em style="color:var(--v5-text-soft);">' . esc_html__( 'WordPress default', 'lmscrafter-user-menu-redirects' ) . '</em>';
                    }
                    ?>
                </p>
                <p style="margin:12px 0 0">
                    <a href="<?php echo esc_url( admin_url( 'options-general.php?page=rsum-settings&tab=settings' ) ); ?>"><?php esc_html_e( 'Edit in Settings →', 'lmscrafter-user-menu-redirects' ); ?></a>
                </p>
            </div>
        </div>
    </aside>
</div>
