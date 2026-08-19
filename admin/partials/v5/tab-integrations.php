<?php
/**
 * v5 Integrations tab — read-only status of every condition-type that
 * maps to a third-party plugin. Each integration group renders as its
 * own card for clearer hierarchy.
 *
 * In scope (set by render_settings_page):
 *   $this->rules_controller   — controller exposing the resolver
 *
 * @package LMSCRSUMRedirection
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// This view is required from a class method; its variables are method-local.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$resolver = $this->rules_controller ? $this->rules_controller->get_resolver_for_tab() : null;
if ( ! $resolver instanceof LMSC_RSUM_Rule_Resolver ) {
    echo '<div class="lmsc-v5-card"><div class="lmsc-v5-card-body">' . esc_html__( 'Resolver unavailable.', 'lmscrafter-user-menu-redirects' ) . '</div></div>';
    return;
}

// Group condition types by their integration. Skip "core"/"advanced" — those
// are not third-party plugin integrations.
$types = $resolver->get_types();
$feature_status = [];
foreach ( $resolver->get_integration_features() as $integration_feature ) {
    $feature_slug = (string) ( $integration_feature['feature_slug'] ?? '' );
    if ( '' !== $feature_slug ) {
        $feature_status[ $feature_slug ] = $integration_feature;
    }
}
$by_group = [];
foreach ( $types as $slug => $t ) {
    $g = $t['group'] ?? 'other';
    if ( in_array( $g, [ 'core', 'advanced' ], true ) ) continue;
    $by_group[ $g ][ $slug ] = $t;
}

// Count rules per condition_type.
$rule_counts = [];
foreach ( LMSC_RSUM_Rules_Repository::all() as $r ) {
    $ct = (string) ( $r['condition_type'] ?? '' );
    if ( $ct === '' ) continue;
    $rule_counts[ $ct ] = ( $rule_counts[ $ct ] ?? 0 ) + 1;
}

/**
 * Group meta — label and accent dot color.
 * Dot colours mirror common brand association for the category.
 */
$group_meta = [
    'ecommerce'   => [ 'label' => __( 'E-commerce',         'lmscrafter-user-menu-redirects' ), 'dot' => '#7B5BA8' ],
    'lms'         => [ 'label' => __( 'LMS',                'lmscrafter-user-menu-redirects' ), 'dot' => '#ed6638' ],
    'membership'  => [ 'label' => __( 'Membership',         'lmscrafter-user-menu-redirects' ), 'dot' => '#2178c5' ],
    'forms'       => [ 'label' => __( 'Login form bridges', 'lmscrafter-user-menu-redirects' ), 'dot' => '#f59e0b' ],
    'other'       => [ 'label' => __( 'Other',              'lmscrafter-user-menu-redirects' ), 'dot' => '#94a3b8' ],
];

// Compute group-level active counts up front (used in the group header pill).
$group_active = [];
$group_total  = [];
foreach ( $by_group as $g => $list ) {
    $active_n = 0;
    foreach ( array_keys( $list ) as $slug ) {
        if ( ! empty( $feature_status[ $slug ]['ready'] ) ) {
            $active_n++;
        }
    }
    $group_active[ $g ] = $active_n;
    $group_total[ $g ]  = count( $list );
}

/**
 * Describe why an integration feature is not ready without assuming that its
 * base plugin is absent. Form bridges can also require a registration add-on.
 *
 * @return array{meta:string,status:string,title:string}
 */
$get_inactive_state = static function ( string $slug, array $type ): array {
    if ( class_exists( 'LMSC_RSUM_Form_Bridges' ) ) {
        if ( 'bridge_gravity_forms' === $slug && LMSC_RSUM_Form_Bridges::has_gravity_forms() ) {
            return [
                'meta'   => __( 'Activate the Gravity Forms User Registration add-on to enable this bridge.', 'lmscrafter-user-menu-redirects' ),
                'status' => __( 'Needs add-on', 'lmscrafter-user-menu-redirects' ),
                'title'  => __( 'Gravity Forms is detected, but its User Registration add-on is not active.', 'lmscrafter-user-menu-redirects' ),
            ];
        }
        if ( 'bridge_wpforms' === $slug && LMSC_RSUM_Form_Bridges::has_wpforms() ) {
            return [
                'meta'   => __( 'Activate the WPForms User Registration add-on to enable this bridge.', 'lmscrafter-user-menu-redirects' ),
                'status' => __( 'Needs add-on', 'lmscrafter-user-menu-redirects' ),
                'title'  => __( 'WPForms is detected, but its User Registration add-on is not active.', 'lmscrafter-user-menu-redirects' ),
            ];
        }
    }

    if ( 'bridge_elementor_login' === $slug ) {
        return [
            'meta'   => __( 'Install or activate Elementor Pro to enable its Login widget bridge.', 'lmscrafter-user-menu-redirects' ),
            'status' => __( 'Not detected', 'lmscrafter-user-menu-redirects' ),
            'title'  => __( 'Elementor Pro was not detected.', 'lmscrafter-user-menu-redirects' ),
        ];
    }

    if ( ! empty( $type['is_bridge'] ) ) {
        return [
            'meta'   => __( 'Activate the required login-form plugin and registration component.', 'lmscrafter-user-menu-redirects' ),
            'status' => __( 'Not detected', 'lmscrafter-user-menu-redirects' ),
            'title'  => __( 'The components required for this login bridge were not detected.', 'lmscrafter-user-menu-redirects' ),
        ];
    }

    return [
        'meta'   => __( 'Install or activate the required plugin to use this rule condition.', 'lmscrafter-user-menu-redirects' ),
        'status' => __( 'Not detected', 'lmscrafter-user-menu-redirects' ),
        'title'  => __( 'The plugin required for this rule condition was not detected.', 'lmscrafter-user-menu-redirects' ),
    ];
};

/**
 * Return a locally bundled, explicitly mapped brand logo URL.
 *
 * Missing, invalid, and deliberately name-only brands render without a mark;
 * this view never falls back to generated initials or generic pictograms.
 */
$get_brand_logo_url = static function ( array $type ): string {
    $filename = (string) ( $type['brand']['logo'] ?? '' );
    if ( '' === $filename || basename( $filename ) !== $filename || ! preg_match( '/\.(?:gif|jpe?g|png|svg)$/i', $filename ) ) {
        return '';
    }

    $relative_path = 'admin/images/integrations/' . $filename;
    if ( ! is_readable( LMSC_RSUM_PLUGIN_DIR . $relative_path ) ) {
        return '';
    }

    return LMSC_RSUM_PLUGIN_URL . $relative_path;
};
?>

<p class="lmsc-v5-integrations-intro">
    <span class="dashicons dashicons-info"></span>
    <span><?php esc_html_e( 'Rule-condition integrations add choices to the Rules tab. Login form bridges automatically apply your existing rules to supported form logins. Some bridges require the form plugin’s User Registration add-on.', 'lmscrafter-user-menu-redirects' ); ?></span>
</p>

<?php foreach ( $by_group as $g => $list ) :
    $meta   = $group_meta[ $g ] ?? [ 'label' => ucfirst( $g ), 'dot' => '#94a3b8' ];
    $active = (int) ( $group_active[ $g ] ?? 0 );
    $total  = (int) ( $group_total[ $g ]  ?? 0 );

    // Split each group into active / inactive — active gets full cards, inactive gets compact chips.
    $active_items   = [];
    $inactive_items = [];
    foreach ( $list as $slug => $t ) {
        $is_active = ! empty( $feature_status[ $slug ]['ready'] );
        if ( $is_active ) {
            $active_items[ $slug ]   = $t;
        } else {
            $inactive_items[ $slug ] = $t;
        }
    }
    ?>
    <section class="lmsc-v5-integrations-group">
        <header class="lmsc-v5-integrations-group-header">
            <span class="lmsc-v5-integrations-group-dot" style="background: <?php echo esc_attr( $meta['dot'] ); ?>;"></span>
            <h4 class="lmsc-v5-integrations-group-title"><?php echo esc_html( $meta['label'] ); ?></h4>
            <span class="lmsc-v5-integrations-group-count <?php echo $active > 0 ? 'has-active' : ''; ?>">
                <?php
                echo esc_html(
                    sprintf(
                        /* translators: 1: ready integration features, 2: total integration features in this group. */
                        __( '%1$d of %2$d ready', 'lmscrafter-user-menu-redirects' ),
                        $active,
                        $total
                    )
                );
                ?>
            </span>
        </header>

        <?php if ( ! empty( $active_items ) ) : ?>
            <div class="lmsc-v5-integrations">
                <?php foreach ( $active_items as $slug => $t ) :
                    $count     = (int) ( $rule_counts[ $slug ] ?? 0 );
                    $is_bridge = ! empty( $t['is_bridge'] );
                    $logo_url  = $get_brand_logo_url( $t );
                    ?>
                    <div class="lmsc-v5-integration is-active <?php echo '' !== $logo_url ? 'has-logo' : 'is-name-only'; ?>">
                        <?php if ( '' !== $logo_url ) : ?>
                            <span class="lmsc-v5-integration-logo" aria-hidden="true">
                                <img src="<?php echo esc_url( $logo_url ); ?>" alt="">
                            </span>
                        <?php endif; ?>
                        <div class="lmsc-v5-integration-body">
                            <div class="lmsc-v5-integration-name"><?php echo esc_html( $t['label'] ); ?></div>
                            <div class="lmsc-v5-integration-meta <?php echo $count > 0 ? 'has-rules' : ''; ?>">
                                <?php if ( $is_bridge ) {
                                    esc_html_e( 'Applies your existing rules to supported form logins.', 'lmscrafter-user-menu-redirects' );
                                } elseif ( $count > 0 ) {
                                    echo esc_html(
                                        sprintf(
                                            /* translators: %d: number of rules. */
                                            _n( '%d rule using this', '%d rules using this', $count, 'lmscrafter-user-menu-redirects' ),
                                            $count
                                        )
                                    );
                                } else {
                                    esc_html_e( 'Ready to use in a new rule.', 'lmscrafter-user-menu-redirects' );
                                } ?>
                            </div>
                        </div>
                        <span class="lmsc-v5-integration-status is-on" title="<?php echo esc_attr( $is_bridge ? __( 'Login bridge ready', 'lmscrafter-user-menu-redirects' ) : __( 'Rule condition ready', 'lmscrafter-user-menu-redirects' ) ); ?>">
                            <?php esc_html_e( 'Ready', 'lmscrafter-user-menu-redirects' ); ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ( ! empty( $inactive_items ) ) : ?>
            <?php if ( ! empty( $active_items ) ) : ?>
                <p class="lmsc-v5-integrations-divider"><?php esc_html_e( 'Not ready yet', 'lmscrafter-user-menu-redirects' ); ?></p>
            <?php endif; ?>
            <div class="lmsc-v5-integrations">
                <?php foreach ( $inactive_items as $slug => $t ) :
                    $inactive_state = $get_inactive_state( (string) $slug, $t );
                    $logo_url       = $get_brand_logo_url( $t );
                    ?>
                    <div class="lmsc-v5-integration is-inactive <?php echo '' !== $logo_url ? 'has-logo' : 'is-name-only'; ?>" title="<?php echo esc_attr( $inactive_state['title'] ); ?>">
                        <?php if ( '' !== $logo_url ) : ?>
                            <span class="lmsc-v5-integration-logo" aria-hidden="true">
                                <img src="<?php echo esc_url( $logo_url ); ?>" alt="">
                            </span>
                        <?php endif; ?>
                        <div class="lmsc-v5-integration-body">
                            <div class="lmsc-v5-integration-name"><?php echo esc_html( $t['label'] ); ?></div>
                            <div class="lmsc-v5-integration-meta">
                                <?php echo esc_html( $inactive_state['meta'] ); ?>
                            </div>
                        </div>
                        <span class="lmsc-v5-integration-status is-off">
                            <?php echo esc_html( $inactive_state['status'] ); ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php endforeach; ?>
