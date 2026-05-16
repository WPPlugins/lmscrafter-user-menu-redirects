<?php
/**
 * Rules WP_List_Table.
 *
 * @package LMSCRSUMRedirection
 * @since   4.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class LMSC_RSUM_Rules_Table extends WP_List_Table {

    private LMSC_RSUM_Rule_Resolver $resolver;
    private string $search = '';
    private string $filter_type = '';

    public function __construct( LMSC_RSUM_Rule_Resolver $resolver ) {
        parent::__construct( [
            'singular' => 'lmsc_rsum_rule',
            'plural'   => 'lmsc_rsum_rules',
            'ajax'     => false,
        ] );
        $this->resolver = $resolver;
    }

    public function get_columns(): array {
        return [
            'cb'              => '<input type="checkbox" />',
            'order'           => __( 'Order', 'lmscrafter-user-menu-redirects' ),
            'condition'       => __( 'Condition', 'lmscrafter-user-menu-redirects' ),
            'condition_value' => __( 'Value', 'lmscrafter-user-menu-redirects' ),
            'login_url'       => __( 'After login', 'lmscrafter-user-menu-redirects' ),
            'logout_url'      => __( 'After logout', 'lmscrafter-user-menu-redirects' ),
            'status'          => __( 'Status', 'lmscrafter-user-menu-redirects' ),
        ];
    }

    protected function get_sortable_columns(): array {
        return [
            'order'     => [ 'order', false ],
            'condition' => [ 'condition_type', false ],
        ];
    }

    public function get_bulk_actions(): array {
        return [
            'enable'  => __( 'Enable',  'lmscrafter-user-menu-redirects' ),
            'disable' => __( 'Disable', 'lmscrafter-user-menu-redirects' ),
            'delete'  => __( 'Delete',  'lmscrafter-user-menu-redirects' ),
        ];
    }

    public function column_cb( $item ): string {
        return sprintf( '<input type="checkbox" name="rule_ids[]" value="%d" />', (int) $item['id'] );
    }

    public function column_order( $item ): string {
        return '<span class="lmsc-rules-order">' . esc_html( (string) ( $item['order'] ?? 0 ) ) . '</span>';
    }

    public function column_condition( $item ): string {
        $types = $this->resolver->get_types();
        $slug  = (string) ( $item['condition_type'] ?? '' );
        $label = isset( $types[ $slug ]['label'] ) ? $types[ $slug ]['label'] : $slug;

        $edit_url = wp_nonce_url(
            add_query_arg(
                [ 'page' => 'rsum-settings', 'tab' => 'rules', 'action' => 'edit', 'rule_id' => $item['id'] ],
                admin_url( 'options-general.php' )
            ),
            'lmsc_rsum_rule_edit_' . $item['id']
        );
        $del_url = wp_nonce_url(
            add_query_arg(
                [ 'page' => 'rsum-settings', 'tab' => 'rules', 'action' => 'delete', 'rule_id' => $item['id'] ],
                admin_url( 'options-general.php' )
            ),
            'lmsc_rsum_rule_delete_' . $item['id']
        );

        $row_actions = [
            'edit'   => '<a href="' . esc_url( $edit_url ) . '">' . esc_html__( 'Edit', 'lmscrafter-user-menu-redirects' ) . '</a>',
            'toggle' => '<a href="#" class="lmsc-rule-toggle" data-rule-id="' . (int) $item['id'] . '" data-current="' . ( ! empty( $item['enabled'] ) ? '1' : '0' ) . '">'
                        . ( ! empty( $item['enabled'] ) ? esc_html__( 'Disable', 'lmscrafter-user-menu-redirects' ) : esc_html__( 'Enable', 'lmscrafter-user-menu-redirects' ) )
                        . '</a>',
            'delete' => '<a href="' . esc_url( $del_url ) . '" class="submitdelete lmsc-confirm-delete" '
                        . 'data-lmsc-confirm-title="' . esc_attr__( 'Delete this rule?', 'lmscrafter-user-menu-redirects' ) . '" '
                        . 'data-lmsc-confirm="' . esc_attr__( 'This rule will be removed permanently. You can rebuild it from the Rules tab afterwards if needed.', 'lmscrafter-user-menu-redirects' ) . '" '
                        . 'data-lmsc-confirm-ok="' . esc_attr__( 'Delete rule', 'lmscrafter-user-menu-redirects' ) . '">'
                        . esc_html__( 'Delete', 'lmscrafter-user-menu-redirects' ) . '</a>',
        ];

        return '<strong><a href="' . esc_url( $edit_url ) . '">' . esc_html( $label ) . '</a></strong>'
             . $this->row_actions( $row_actions );
    }

    public function column_condition_value( $item ): string {
        $types = $this->resolver->get_types();
        $slug  = (string) ( $item['condition_type'] ?? '' );
        $value = (string) ( $item['condition_value'] ?? '' );

        if ( '' === $value ) {
            return '<span class="lmsc-rules-muted">—</span>';
        }
        if ( isset( $types[ $slug ]['value_label_resolver'] ) && is_callable( $types[ $slug ]['value_label_resolver'] ) ) {
            return esc_html( (string) call_user_func( $types[ $slug ]['value_label_resolver'], $value ) );
        }
        if ( isset( $types[ $slug ]['value_options'] ) && is_callable( $types[ $slug ]['value_options'] ) ) {
            $opts = (array) call_user_func( $types[ $slug ]['value_options'] );
            if ( isset( $opts[ $value ] ) ) {
                return esc_html( (string) $opts[ $value ] );
            }
        }
        return esc_html( $value );
    }

    public function column_login_url( $item ): string {
        $u = (string) ( $item['login_url'] ?? '' );
        if ( $u === '' ) {
            return '<span class="lmsc-rules-muted">—</span>';
        }
        return '<code class="lmsc-rules-url">' . esc_html( $this->shorten_url( $u ) ) . '</code>';
    }

    public function column_logout_url( $item ): string {
        $u = (string) ( $item['logout_url'] ?? '' );
        if ( $u === '' ) {
            return '<span class="lmsc-rules-muted">—</span>';
        }
        return '<code class="lmsc-rules-url">' . esc_html( $this->shorten_url( $u ) ) . '</code>';
    }

    public function column_status( $item ): string {
        $enabled = ! empty( $item['enabled'] );
        $cls     = $enabled ? 'is-enabled' : 'is-disabled';
        $label   = $enabled ? __( 'Enabled', 'lmscrafter-user-menu-redirects' ) : __( 'Disabled', 'lmscrafter-user-menu-redirects' );
        return '<span class="lmsc-rules-pill ' . $cls . '">' . esc_html( $label ) . '</span>';
    }

    public function prepare_items(): void {
        $this->_column_headers = [ $this->get_columns(), [], $this->get_sortable_columns() ];

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $this->search      = isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $this->filter_type = isset( $_REQUEST['filter_type'] ) ? sanitize_key( $_REQUEST['filter_type'] ) : '';

        $rules = array_values( LMSC_RSUM_Rules_Repository::all() );

        if ( $this->filter_type !== '' ) {
            $rules = array_values( array_filter( $rules, fn( $r ) => ( $r['condition_type'] ?? '' ) === $this->filter_type ) );
        }
        if ( $this->search !== '' ) {
            $needle = strtolower( $this->search );
            $rules  = array_values( array_filter( $rules, function ( $r ) use ( $needle ) {
                $hay = strtolower( (string) ( $r['condition_value'] ?? '' )
                                 . ' ' . ( $r['login_url'] ?? '' )
                                 . ' ' . ( $r['logout_url'] ?? '' )
                                 . ' ' . ( $r['condition_type'] ?? '' ) );
                return false !== strpos( $hay, $needle );
            } ) );
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $orderby = isset( $_REQUEST['orderby'] ) ? sanitize_key( $_REQUEST['orderby'] ) : 'order';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $order   = ( isset( $_REQUEST['order'] ) && 'desc' === strtolower( $_REQUEST['order'] ) ) ? 'desc' : 'asc';
        usort( $rules, function ( $a, $b ) use ( $orderby, $order ) {
            $av = $a[ $orderby ] ?? 0;
            $bv = $b[ $orderby ] ?? 0;
            $cmp = is_numeric( $av ) && is_numeric( $bv ) ? ( (int) $av <=> (int) $bv ) : strcmp( (string) $av, (string) $bv );
            return $order === 'desc' ? -$cmp : $cmp;
        } );

        $per_page    = 20;
        $total       = count( $rules );
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $current     = max( 1, (int) ( $_REQUEST['paged'] ?? 1 ) );
        $this->items = array_slice( $rules, ( $current - 1 ) * $per_page, $per_page );

        $this->set_pagination_args( [
            'total_items' => $total,
            'per_page'    => $per_page,
            'total_pages' => max( 1, (int) ceil( $total / $per_page ) ),
        ] );
    }

    public function no_items(): void {
        $add_url = add_query_arg(
            [ 'page' => 'rsum-settings', 'tab' => 'rules', 'action' => 'add' ],
            admin_url( 'options-general.php' )
        );
        ?>
        <div class="lmsc-rules-empty">
            <span class="lmsc-rules-empty-icon"><span class="dashicons dashicons-list-view"></span></span>
            <p class="lmsc-rules-empty-title"><?php esc_html_e( 'No rules yet', 'lmscrafter-user-menu-redirects' ); ?></p>
            <p class="lmsc-rules-empty-sub"><?php esc_html_e( 'Create your first redirect rule to send users to the right place after login or logout.', 'lmscrafter-user-menu-redirects' ); ?></p>
            <a class="button button-primary" href="<?php echo esc_url( $add_url ); ?>">
                <span class="dashicons dashicons-plus"></span>
                <?php esc_html_e( 'Add your first rule', 'lmscrafter-user-menu-redirects' ); ?>
            </a>
        </div>
        <?php
    }

    /** Override to drop the default search-box submit-button styling — keeps it inline with the tab. */
    public function extra_tablenav( $which ): void {
        if ( 'top' !== $which ) {
            return;
        }
        $types = $this->resolver->get_types();
        echo '<div class="alignleft actions">';
        echo '<label class="screen-reader-text" for="lmsc-rules-filter-type">' . esc_html__( 'Filter by condition', 'lmscrafter-user-menu-redirects' ) . '</label>';
        echo '<select id="lmsc-rules-filter-type" name="filter_type">';
        echo '<option value="">' . esc_html__( 'All conditions', 'lmscrafter-user-menu-redirects' ) . '</option>';
        foreach ( $types as $slug => $t ) {
            if ( isset( $t['available'] ) && ! call_user_func( $t['available'] ) ) {
                continue;
            }
            echo '<option value="' . esc_attr( $slug ) . '" ' . selected( $this->filter_type, $slug, false ) . '>' . esc_html( $t['label'] ) . '</option>';
        }
        echo '</select> ';
        submit_button( __( 'Filter', 'lmscrafter-user-menu-redirects' ), 'button', 'filter_action', false );
        echo '</div>';
    }

    private function shorten_url( string $url ): string {
        $home = wp_parse_url( home_url(), PHP_URL_HOST );
        $host = wp_parse_url( $url, PHP_URL_HOST );
        if ( $host && $home && $host === $home ) {
            $path = wp_parse_url( $url, PHP_URL_PATH );
            return $path ?: '/';
        }
        if ( strlen( $url ) > 60 ) {
            return substr( $url, 0, 57 ) . '…';
        }
        return $url;
    }
}
