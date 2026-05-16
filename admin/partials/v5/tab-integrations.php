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

$resolver = $this->rules_controller ? $this->rules_controller->get_resolver_for_tab() : null;
if ( ! $resolver instanceof LMSC_RSUM_Rule_Resolver ) {
    echo '<div class="lmsc-v5-card"><div class="lmsc-v5-card-body">' . esc_html__( 'Resolver unavailable.', 'lmscrafter-user-menu-redirects' ) . '</div></div>';
    return;
}

// Group condition types by their integration. Skip "core"/"advanced" — those
// are not third-party plugin integrations.
$types = $resolver->get_types();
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
 * Group meta — label, accent dot color, fallback icon.
 * Dot colours mirror common brand association for the category.
 */
$group_meta = [
    'ecommerce'   => [ 'label' => __( 'E-commerce',         'lmscrafter-user-menu-redirects' ), 'dot' => '#7B5BA8' ],
    'lms'         => [ 'label' => __( 'LMS',                'lmscrafter-user-menu-redirects' ), 'dot' => '#ed6638' ],
    'membership'  => [ 'label' => __( 'Membership',         'lmscrafter-user-menu-redirects' ), 'dot' => '#2178c5' ],
    'forms'       => [ 'label' => __( 'Login form bridges', 'lmscrafter-user-menu-redirects' ), 'dot' => '#f59e0b' ],
    'other'       => [ 'label' => __( 'Other',              'lmscrafter-user-menu-redirects' ), 'dot' => '#94a3b8' ],
];

/**
 * Find a real brand-logo file for an integration if the user has dropped one in.
 *
 * Looks under `admin/images/integrations/{slug}.{svg|png}` — first .svg, then .png.
 * Returns the public URL or null. This lets site owners ship the real logos
 * (legitimately sourced from each plugin's brand assets) and have the UI use them
 * automatically; the letter-badge fallback fires when no file is present.
 *
 * @param string $slug condition-type slug (e.g. wc_product, learndash_course).
 * @return string|null
 */
$find_brand_asset = static function ( string $slug ): ?string {
    $slug_safe = preg_replace( '/[^a-z0-9_\-]/i', '', $slug );
    if ( $slug_safe === '' ) {
        return null;
    }
    $base_dir = LMSC_RSUM_PLUGIN_DIR . 'admin/images/integrations/';
    $base_url = LMSC_RSUM_PLUGIN_URL . 'admin/images/integrations/';
    foreach ( [ 'svg', 'png' ] as $ext ) {
        if ( file_exists( $base_dir . $slug_safe . '.' . $ext ) ) {
            return $base_url . $slug_safe . '.' . $ext;
        }
    }
    return null;
};

/**
 * Render a brand badge — uses a real logo image if one exists, otherwise
 * falls back to a premium gradient letter chip.
 */
$render_brand_badge = static function ( $brand, $active, $asset_url = null ) {
    $color    = isset( $brand['color'] )    ? $brand['color']    : '#9ca3af';
    $initials = isset( $brand['initials'] ) ? $brand['initials'] : '?';
    if ( $asset_url ) {
        // SVG → assume monochrome white glyph (our shipped icons) → brand-color chip background.
        // PNG/JPG → assume real coloured logo → flat white chip so the logo reads.
        $ext   = strtolower( pathinfo( wp_parse_url( $asset_url, PHP_URL_PATH ) ?: $asset_url, PATHINFO_EXTENSION ) );
        $is_svg = ( $ext === 'svg' );
        if ( $is_svg ) {
            $bg = $active ? $color : '#e5e7eb';
            return sprintf(
                '<div class="lmsc-v5-integration-icon" style="background:%1$s;"><img src="%2$s" alt="" style="width:60%%;height:60%%;%3$s" /></div>',
                esc_attr( $bg ),
                esc_url( $asset_url ),
                $active ? '' : 'opacity:.6;'
            );
        }
        // Raster logo — show on white plate.
        return sprintf(
            '<div class="lmsc-v5-integration-icon" style="background:#fff;border:1px solid %1$s;padding:6px;"><img src="%2$s" alt="" style="%3$s" /></div>',
            esc_attr( $active ? '#e2e8f0' : '#e5e7eb' ),
            esc_url( $asset_url ),
            $active ? '' : 'filter:grayscale(.5);opacity:.7;'
        );
    }
    // Letter-badge fallback — gradient surface, white initials.
    $bg = $active ? $color   : '#e5e7eb';
    $fg = $active ? '#ffffff' : '#9ca3af';
    return sprintf(
        '<div class="lmsc-v5-integration-icon" style="background:%1$s;color:%2$s;">%3$s</div>',
        esc_attr( $bg ),
        esc_attr( $fg ),
        esc_html( $initials )
    );
};

// Compute group-level active counts up front (used in the group header pill).
$group_active = [];
$group_total  = [];
foreach ( $by_group as $g => $list ) {
    $active_n = 0;
    foreach ( $list as $t ) {
        if ( isset( $t['available'] ) && call_user_func( $t['available'] ) ) {
            $active_n++;
        }
    }
    $group_active[ $g ] = $active_n;
    $group_total[ $g ]  = count( $list );
}
?>

<p class="lmsc-v5-integrations-intro">
    <span class="dashicons dashicons-info"></span>
    <span><?php esc_html_e( 'Integrations are detected automatically. Install any of the supported plugins and its condition types become available in the Rules tab — no extra setup needed.', 'lmscrafter-user-menu-redirects' ); ?></span>
</p>

<?php foreach ( $by_group as $g => $list ) :
    $meta   = $group_meta[ $g ] ?? [ 'label' => ucfirst( $g ), 'dot' => '#94a3b8' ];
    $active = (int) ( $group_active[ $g ] ?? 0 );
    $total  = (int) ( $group_total[ $g ]  ?? 0 );

    // Split each group into active / inactive — active gets full cards, inactive gets compact chips.
    $active_items   = [];
    $inactive_items = [];
    foreach ( $list as $slug => $t ) {
        $is_active = isset( $t['available'] ) ? (bool) call_user_func( $t['available'] ) : true;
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
                /* translators: 1: active count, 2: total in group */
                printf( esc_html__( '%1$d of %2$d active', 'lmscrafter-user-menu-redirects' ), $active, $total );
                ?>
            </span>
        </header>

        <?php if ( ! empty( $active_items ) ) : ?>
            <div class="lmsc-v5-integrations">
                <?php foreach ( $active_items as $slug => $t ) :
                    $count = (int) ( $rule_counts[ $slug ] ?? 0 );
                    $brand = $t['brand'] ?? null;
                    $asset = $find_brand_asset( $slug );
                    ?>
                    <div class="lmsc-v5-integration is-active">
                        <?php
                        if ( $brand || $asset ) {
                            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- helper handles escaping per attribute
                            echo $render_brand_badge( $brand, true, $asset );
                        } else {
                            echo '<div class="lmsc-v5-integration-icon"><span class="dashicons dashicons-admin-plugins"></span></div>';
                        }
                        ?>
                        <div class="lmsc-v5-integration-body">
                            <div class="lmsc-v5-integration-name"><?php echo esc_html( $t['label'] ); ?></div>
                            <div class="lmsc-v5-integration-meta <?php echo $count > 0 ? 'has-rules' : ''; ?>">
                                <?php if ( $count > 0 ) {
                                    /* translators: %d is the number of rules. */
                                    printf( esc_html( _n( '%d rule using this', '%d rules using this', $count, 'lmscrafter-user-menu-redirects' ) ), $count );
                                } else {
                                    esc_html_e( 'No rules using this yet', 'lmscrafter-user-menu-redirects' );
                                } ?>
                            </div>
                        </div>
                        <span class="lmsc-v5-integration-status is-on" title="<?php esc_attr_e( 'Plugin detected and ready', 'lmscrafter-user-menu-redirects' ); ?>">
                            <?php esc_html_e( 'Active', 'lmscrafter-user-menu-redirects' ); ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ( ! empty( $inactive_items ) ) : ?>
            <?php if ( ! empty( $active_items ) ) : ?>
                <p class="lmsc-v5-integrations-divider"><?php esc_html_e( 'Available to install', 'lmscrafter-user-menu-redirects' ); ?></p>
            <?php endif; ?>
            <div class="lmsc-v5-integrations">
                <?php foreach ( $inactive_items as $slug => $t ) :
                    $brand = $t['brand'] ?? null;
                    $asset = $find_brand_asset( $slug );
                    ?>
                    <div class="lmsc-v5-integration is-inactive" title="<?php echo esc_attr__( 'Install the plugin to use this condition', 'lmscrafter-user-menu-redirects' ); ?>">
                        <?php
                        if ( $brand || $asset ) {
                            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- helper handles escaping per attribute
                            echo $render_brand_badge( $brand, false, $asset );
                        } else {
                            echo '<div class="lmsc-v5-integration-icon"><span class="dashicons dashicons-admin-plugins"></span></div>';
                        }
                        ?>
                        <div class="lmsc-v5-integration-body">
                            <div class="lmsc-v5-integration-name"><?php echo esc_html( $t['label'] ); ?></div>
                            <div class="lmsc-v5-integration-meta">
                                <?php esc_html_e( 'Install the plugin to enable', 'lmscrafter-user-menu-redirects' ); ?>
                            </div>
                        </div>
                        <span class="lmsc-v5-integration-status is-off">
                            <?php esc_html_e( 'Not installed', 'lmscrafter-user-menu-redirects' ); ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php endforeach; ?>
