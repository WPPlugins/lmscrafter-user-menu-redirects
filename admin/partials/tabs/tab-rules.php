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

// This view is required from a class method; its variables are method-local.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$add_url = add_query_arg(
    [ 'page' => 'rsum-settings', 'tab' => 'rules', 'action' => 'add' ],
    admin_url( 'options-general.php' )
);

// Stats
$all_rules        = LMSC_RSUM_Rules_Repository::all();
$total_rules      = count( $all_rules );
$types            = $resolver->get_types();
$is_complete_rule = static function ( array $rule ) use ( $types ): bool {
    if ( empty( $rule['login_url'] ) && empty( $rule['logout_url'] ) ) {
        return false;
    }
    $slug = (string) ( $rule['condition_type'] ?? '' );
    if ( ! isset( $types[ $slug ] ) || ! empty( $types[ $slug ]['is_bridge'] ) ) {
        return false;
    }
    if ( isset( $types[ $slug ]['available'] ) && is_callable( $types[ $slug ]['available'] ) && ! call_user_func( $types[ $slug ]['available'] ) ) {
        return false;
    }
    return 'none' === ( $types[ $slug ]['value_type'] ?? 'text' )
        || '' !== trim( (string) ( $rule['condition_value'] ?? '' ) );
};
$enabled_total    = count( array_filter( $all_rules, fn( $r ) => ! empty( $r['enabled'] ) ) );
$enabled_rules    = count( array_filter( $all_rules, fn( $r ) => ! empty( $r['enabled'] ) && $is_complete_rule( $r ) ) );
$incomplete_rules = max( 0, $enabled_total - $enabled_rules );
$draft_rules      = count( array_filter( $all_rules, fn( $r ) => empty( $r['enabled'] ) && ! $is_complete_rule( $r ) ) );
$disabled_rules   = max( 0, $total_rules - $enabled_total - $draft_rules );

$opts = get_option( 'lmsc_rsum_options', [] );

// Read-only search/filter state used by the focused toolbar below.
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filtering.
$search_term = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['s'] ) ) : '';
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filtering.
$filter_type = isset( $_GET['filter_type'] ) ? sanitize_key( wp_unslash( (string) $_GET['filter_type'] ) ) : '';

// Goal-aware quick setup checklist. Advanced rules are optional, not a first-run requirement.
$wizard_completed = class_exists( 'LMSC_RSUM_Setup_Wizard' ) && LMSC_RSUM_Setup_Wizard::is_completed_for_current_user();
$completion       = class_exists( 'LMSC_RSUM_Setup_Wizard' ) ? LMSC_RSUM_Setup_Wizard::get_completion_for_current_user() : [];
$completed_goals  = class_exists( 'LMSC_RSUM_Setup_Wizard' ) ? LMSC_RSUM_Setup_Wizard::get_completed_goals_for_current_user() : [];
$wizard_verified  = ! empty( $completion['verified'] );
$setup_label      = $wizard_verified
    ? __( 'Selected setup was verified when the wizard last ran', 'lmscrafter-user-menu-redirects' )
    : ( $wizard_completed
        ? __( 'Recheck this site with the updated setup wizard', 'lmscrafter-user-menu-redirects' )
        : __( 'Complete the guided setup', 'lmscrafter-user-menu-redirects' ) );
$checklist        = [
    [ 'label' => $setup_label, 'done' => $wizard_verified ],
];
if ( in_array( 'menu_links', $completed_goals, true ) ) {
    $checklist[] = [
        'label' => __( 'Smart Login / Logout item was verified when the wizard last ran', 'lmscrafter-user-menu-redirects' ),
        'done'  => ! empty( $completion['menu']['verified'] ),
    ];
}
if ( in_array( 'login_redirect', $completed_goals, true ) ) {
    $checklist[] = [
        'label' => __( 'After-login destination configured', 'lmscrafter-user-menu-redirects' ),
        'done'  => ! empty( $opts['login_redirect'] ) || ( $opts['login_redirect_type'] ?? 'custom' ) !== 'custom',
    ];
}
if ( in_array( 'logout_redirect', $completed_goals, true ) ) {
    $checklist[] = [
        'label' => __( 'After-logout destination configured', 'lmscrafter-user-menu-redirects' ),
        'done'  => ! empty( $opts['logout_redirect'] ) || ( $opts['logout_redirect_type'] ?? 'custom' ) !== 'custom',
    ];
}
if ( in_array( 'hide_admin_bar', $completed_goals, true ) ) {
    $checklist[] = [
        'label' => __( 'Admin bar visibility configured', 'lmscrafter-user-menu-redirects' ),
        'done'  => ! empty( $opts['hide_admin_bar_enabled'] ) && ! empty( $opts['hide_admin_bar_roles'] ),
    ];
}

// Detected-integrations summary.
$detected = [];
foreach ( $types as $slug => $t ) {
    if ( in_array( $t['group'] ?? '', [ 'core', 'advanced' ], true ) ) continue;
    if ( ! empty( $t['available'] ) && call_user_func( $t['available'] ) ) {
        $detected[ $slug ] = [
            'label' => $t['label'],
        ];
    }
}
?>

<!-- Grid: rules main + sidebar -->
<div class="lmsc-v5-grid lmsc-rules-layout">

    <!-- Main: rules card -->
    <div>
        <div class="lmsc-v5-card">
            <div class="lmsc-v5-card-header lmsc-rules-card-header">
                <div class="lmsc-rules-card-heading">
                    <h3><span class="dashicons dashicons-list-view"></span> <?php esc_html_e( 'Redirect rules', 'lmscrafter-user-menu-redirects' ); ?></h3>
                    <p><?php esc_html_e( 'Rules run from lowest order to highest. Add an after-login destination, an after-logout destination, or both.', 'lmscrafter-user-menu-redirects' ); ?></p>
                </div>
                <a class="button button-primary" href="<?php echo esc_url( $add_url ); ?>">
                    <span class="dashicons dashicons-plus"></span><?php esc_html_e( 'Add new rule', 'lmscrafter-user-menu-redirects' ); ?>
                </a>
            </div>
            <div class="lmsc-v5-card-body">
                <div class="lmsc-rules-overview" role="list" aria-label="<?php esc_attr_e( 'Rules overview', 'lmscrafter-user-menu-redirects' ); ?>">
                    <span class="lmsc-rules-overview-item is-ready" role="listitem"><i aria-hidden="true"></i><strong><?php echo (int) $enabled_rules; ?></strong> <?php esc_html_e( 'Ready', 'lmscrafter-user-menu-redirects' ); ?></span>
                    <span class="lmsc-rules-overview-item is-attention" role="listitem"><i aria-hidden="true"></i><strong><?php echo (int) $incomplete_rules; ?></strong> <?php esc_html_e( 'Needs attention', 'lmscrafter-user-menu-redirects' ); ?></span>
                    <span class="lmsc-rules-overview-item is-draft" role="listitem"><i aria-hidden="true"></i><strong><?php echo (int) $draft_rules; ?></strong> <?php esc_html_e( 'Drafts', 'lmscrafter-user-menu-redirects' ); ?></span>
                    <span class="lmsc-rules-overview-item is-disabled" role="listitem"><i aria-hidden="true"></i><strong><?php echo (int) $disabled_rules; ?></strong> <?php esc_html_e( 'Disabled', 'lmscrafter-user-menu-redirects' ); ?></span>
                    <span class="lmsc-rules-overview-total">
                        <?php
                        echo esc_html( sprintf(
                            /* translators: %d: total number of redirect rules. */
                            _n( '%d rule total', '%d rules total', $total_rules, 'lmscrafter-user-menu-redirects' ),
                            $total_rules
                        ) );
                        ?>
                    </span>
                </div>

                <?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
                <?php if ( isset( $_GET['saved'] ) ) : ?>
                    <div class="notice notice-success is-dismissible inline"><p><?php esc_html_e( 'Rule saved.', 'lmscrafter-user-menu-redirects' ); ?></p></div>
                <?php endif; ?>
                <?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
                <?php if ( isset( $_GET['deleted'] ) ) : ?>
                    <div class="notice notice-success is-dismissible inline"><p><?php esc_html_e( 'Rule deleted.', 'lmscrafter-user-menu-redirects' ); ?></p></div>
                <?php endif; ?>
                <?php
                // phpcs:disable WordPress.Security.NonceVerification.Recommended -- post-action status only.
                if ( isset( $_GET['bulk_action'] ) ) :
                    $bulk_action  = sanitize_key( $_GET['bulk_action'] );
                    $bulk_changed = absint( $_GET['bulk_changed'] ?? 0 );
                    $bulk_skipped = absint( $_GET['bulk_skipped'] ?? 0 );
                    $bulk_labels  = [
                        'enable'  => __( 'enabled', 'lmscrafter-user-menu-redirects' ),
                        'disable' => __( 'disabled', 'lmscrafter-user-menu-redirects' ),
                        'delete'  => __( 'deleted', 'lmscrafter-user-menu-redirects' ),
                    ];
                    if ( isset( $bulk_labels[ $bulk_action ] ) ) :
                        ?>
                        <div class="notice notice-success is-dismissible inline"><p>
                            <?php
                            echo esc_html( sprintf(
                                /* translators: 1: number of rules, 2: action label such as enabled. */
                                _n( '%1$d rule %2$s.', '%1$d rules %2$s.', $bulk_changed, 'lmscrafter-user-menu-redirects' ),
                                $bulk_changed,
                                $bulk_labels[ $bulk_action ]
                            ) );
                            ?>
                        </p></div>
                        <?php if ( $bulk_skipped > 0 ) : ?>
                            <div class="notice notice-warning is-dismissible inline"><p>
                                <?php
                                echo esc_html( sprintf(
                                    /* translators: %d: number of invalid rules not enabled. */
                                    _n( '%d rule was not enabled because it is incomplete.', '%d rules were not enabled because they are incomplete.', $bulk_skipped, 'lmscrafter-user-menu-redirects' ),
                                    $bulk_skipped
                                ) );
                                ?>
                            </p></div>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php endif; ?>
                <?php // phpcs:enable WordPress.Security.NonceVerification.Recommended ?>

                <form method="get" class="lmsc-rules-toolbar" role="search">
                    <input type="hidden" name="page" value="rsum-settings" />
                    <input type="hidden" name="tab"  value="rules" />
                    <label class="screen-reader-text" for="lmsc-rules-search-input"><?php esc_html_e( 'Search rules', 'lmscrafter-user-menu-redirects' ); ?></label>
                    <span class="lmsc-rules-search-field">
                        <span class="dashicons dashicons-search" aria-hidden="true"></span>
                        <input type="search" id="lmsc-rules-search-input" name="s" value="<?php echo esc_attr( $search_term ); ?>" placeholder="<?php esc_attr_e( 'Search condition, value, or destination', 'lmscrafter-user-menu-redirects' ); ?>" />
                    </span>
                    <label class="screen-reader-text" for="lmsc-rules-filter-type"><?php esc_html_e( 'Filter by condition', 'lmscrafter-user-menu-redirects' ); ?></label>
                    <select id="lmsc-rules-filter-type" name="filter_type">
                        <option value=""><?php esc_html_e( 'All conditions', 'lmscrafter-user-menu-redirects' ); ?></option>
                        <?php foreach ( $types as $slug => $type ) : ?>
                            <?php
                            if ( ! empty( $type['is_bridge'] ) || ( isset( $type['available'] ) && ! call_user_func( $type['available'] ) ) ) {
                                continue;
                            }
                            ?>
                            <option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $filter_type, $slug ); ?>><?php echo esc_html( $type['label'] ); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="button"><?php esc_html_e( 'Apply', 'lmscrafter-user-menu-redirects' ); ?></button>
                    <?php if ( '' !== $search_term || '' !== $filter_type ) : ?>
                        <a class="lmsc-rules-clear" href="<?php echo esc_url( add_query_arg( [ 'page' => 'rsum-settings', 'tab' => 'rules' ], admin_url( 'options-general.php' ) ) ); ?>"><?php esc_html_e( 'Clear', 'lmscrafter-user-menu-redirects' ); ?></a>
                    <?php endif; ?>
                </form>

                <?php if ( ! $table->is_reorder_safe() && $total_rules > 1 ) : ?>
                    <p class="description">
                        <?php esc_html_e( 'Drag ordering is available only when all rules are visible, unfiltered, on the first page, sorted by Order ascending.', 'lmscrafter-user-menu-redirects' ); ?>
                    </p>
                <?php endif; ?>

                <form method="post" id="lmsc-rules-list-form" class="<?php echo $total_rules <= 20 ? 'is-single-page' : ''; ?>" data-reorder-enabled="<?php echo $table->is_reorder_safe() && $total_rules > 1 ? '1' : '0'; ?>">
                    <input type="hidden" name="page" value="rsum-settings" />
                    <input type="hidden" name="tab" value="rules" />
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
                            <span class="lmsc-v5-check" aria-hidden="true"><?php if ( $c['done'] ) : ?><span class="dashicons dashicons-yes"></span><?php endif; ?></span>
                            <span class="lmsc-v5-check-text"><?php echo esc_html( $c['label'] ); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php if ( ! $wizard_verified ) : ?>
                    <p style="margin:14px 0 0">
                        <a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=lmsc-rsum-setup' ) ); ?>">
                            <?php esc_html_e( 'Open setup wizard', 'lmscrafter-user-menu-redirects' ); ?>
                        </a>
                    </p>
                <?php endif; ?>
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
                        <?php foreach ( $detected as $meta ) : ?>
                            <li>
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
                    } elseif ( $lt === 'custom' && ! empty( $opts['login_redirect'] ) ) {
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
                <p style="margin:6px 0 0;font-size:13px;">
                    <strong><?php esc_html_e( 'After registration:', 'lmscrafter-user-menu-redirects' ); ?></strong>
                    <?php if ( ! empty( $opts['register_redirect'] ) ) : ?>
                        <code style="font-size:11px;"><?php echo esc_html( wp_parse_url( $opts['register_redirect'], PHP_URL_PATH ) ?: $opts['register_redirect'] ); ?></code>
                    <?php else : ?>
                        <em style="color:var(--v5-text-soft);"><?php esc_html_e( 'WordPress default', 'lmscrafter-user-menu-redirects' ); ?></em>
                    <?php endif; ?>
                </p>
                <p style="margin:12px 0 0">
                    <a href="<?php echo esc_url( admin_url( 'options-general.php?page=rsum-settings&tab=settings' ) ); ?>"><?php esc_html_e( 'Edit in Settings →', 'lmscrafter-user-menu-redirects' ); ?></a>
                </p>
            </div>
        </div>
    </aside>
</div>
