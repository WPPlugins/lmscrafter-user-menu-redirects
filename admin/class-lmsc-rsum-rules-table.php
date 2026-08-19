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
    private bool $reorder_safe = false;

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
            'condition_value' => __( 'Matches', 'lmscrafter-user-menu-redirects' ),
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

    /**
     * Keep the rule identity visible in WordPress's responsive list-table view.
     */
    protected function get_default_primary_column_name(): string {
        return 'condition';
    }

    /**
     * column_condition() already uses WP_List_Table::row_actions(), which adds
     * the responsive detail toggle. Avoid emitting a duplicate toggle beside it.
     */
    protected function handle_row_actions( $item, $column_name, $primary ): string {
        unset( $item, $column_name, $primary );
        return '';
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
        $can_drag = $this->reorder_safe && count( $this->items ) > 1;
        return '<span class="lmsc-rules-order"' . ( $can_drag ? ' title="' . esc_attr__( 'Drag to reorder', 'lmscrafter-user-menu-redirects' ) . '"' : '' ) . '>'
            . ( $can_drag ? '<span class="dashicons dashicons-move" aria-hidden="true"></span>' : '' )
            . '<span class="lmsc-rules-order-value">' . esc_html( (string) ( $item['order'] ?? 0 ) ) . '</span>'
            . '</span>';
    }

    /**
     * Drag ordering is safe only when every rule is visible in canonical order.
     */
    public function is_reorder_safe(): bool {
        return $this->reorder_safe;
    }

    public function column_condition( $item ): string {
        $types = $this->resolver->get_types();
        $slug  = (string) ( $item['condition_type'] ?? '' );
        $label = isset( $types[ $slug ]['label'] ) ? $types[ $slug ]['label'] : $slug;
        $enabled    = ! empty( $item['enabled'] );
        $incomplete = $this->is_incomplete( $item );
        $draft      = ! $enabled && $incomplete;
        $reason_id  = 'lmsc-rule-reason-' . (int) $item['id'];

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

        if ( $incomplete ) {
            $edit_label = $draft
                ? __( 'Complete draft', 'lmscrafter-user-menu-redirects' )
                : __( 'Complete rule', 'lmscrafter-user-menu-redirects' );
        } else {
            $edit_label = __( 'Edit', 'lmscrafter-user-menu-redirects' );
        }
        $row_actions = [
            'edit' => '<a href="' . esc_url( $edit_url ) . '">' . esc_html( $edit_label ) . '</a>',
        ];
        if ( ! $draft ) {
            $row_actions['toggle'] = '<a href="#" class="lmsc-rule-toggle" data-rule-id="' . (int) $item['id'] . '" data-current="' . ( $enabled ? '1' : '0' ) . '">'
                . ( $enabled ? esc_html__( 'Disable', 'lmscrafter-user-menu-redirects' ) : esc_html__( 'Enable', 'lmscrafter-user-menu-redirects' ) )
                . '</a>';
        }
        $row_actions['delete'] = '<a href="' . esc_url( $del_url ) . '" class="submitdelete lmsc-confirm-delete" '
            . 'data-lmsc-confirm-title="' . esc_attr__( 'Delete this rule?', 'lmscrafter-user-menu-redirects' ) . '" '
            . 'data-lmsc-confirm="' . esc_attr__( 'This rule will be removed permanently. You can rebuild it from the Rules tab afterwards if needed.', 'lmscrafter-user-menu-redirects' ) . '" '
            . 'data-lmsc-confirm-ok="' . esc_attr__( 'Delete rule', 'lmscrafter-user-menu-redirects' ) . '">'
            . esc_html__( 'Delete', 'lmscrafter-user-menu-redirects' ) . '</a>';

        $label_parts = array_map( 'trim', explode( ':', $label, 2 ) );
        $label_html  = '<span class="lmsc-rules-condition-source">' . esc_html( $label_parts[0] ) . '</span>';
        if ( isset( $label_parts[1] ) && '' !== $label_parts[1] ) {
            $label_html .= '<span class="lmsc-rules-condition-event">' . esc_html( $label_parts[1] ) . '</span>';
        }

        $reason_html = '';
        if ( $incomplete ) {
            $reason_html = '<span class="lmsc-rules-condition-note" id="' . esc_attr( $reason_id ) . '">'
                . '<span class="dashicons dashicons-warning" aria-hidden="true"></span>'
                . esc_html( $this->get_incomplete_reason( $item ) )
                . '</span>';
        }

        return '<strong class="lmsc-rules-condition"><a href="' . esc_url( $edit_url ) . '">' . $label_html . '</a></strong>'
             . $reason_html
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
            return '<span class="lmsc-rules-muted">' . esc_html__( 'Not set', 'lmscrafter-user-menu-redirects' ) . '</span>';
        }
        return '<code class="lmsc-rules-url">' . esc_html( $this->shorten_url( $u ) ) . '</code>';
    }

    public function column_logout_url( $item ): string {
        $u = (string) ( $item['logout_url'] ?? '' );
        if ( $u === '' ) {
            return '<span class="lmsc-rules-muted">' . esc_html__( 'Not set', 'lmscrafter-user-menu-redirects' ) . '</span>';
        }
        return '<code class="lmsc-rules-url">' . esc_html( $this->shorten_url( $u ) ) . '</code>';
    }

    public function column_status( $item ): string {
        $enabled    = ! empty( $item['enabled'] );
        $incomplete = $this->is_incomplete( $item );
        $reason     = $incomplete ? $this->get_incomplete_reason( $item ) : '';
        if ( $incomplete ) {
            $cls   = $enabled ? 'is-incomplete' : 'is-incomplete is-draft';
            $label = $enabled
                ? __( 'Needs attention', 'lmscrafter-user-menu-redirects' )
                : __( 'Draft — needs details', 'lmscrafter-user-menu-redirects' );
        } else {
            $cls   = $enabled ? 'is-enabled' : 'is-disabled';
            $label = $enabled ? __( 'Enabled', 'lmscrafter-user-menu-redirects' ) : __( 'Disabled', 'lmscrafter-user-menu-redirects' );
        }
        $described_by = '' !== $reason ? ' aria-describedby="lmsc-rule-reason-' . (int) $item['id'] . '"' : '';
        return '<span class="lmsc-rules-pill ' . esc_attr( $cls ) . '"' . $described_by . '>' . esc_html( $label ) . '</span>';
    }

    /** Whether a rule is missing data required to run. */
    private function is_incomplete( array $item ): bool {
        if ( empty( $item['login_url'] ) && empty( $item['logout_url'] ) ) {
            return true;
        }

        $types = $this->resolver->get_types();
        $slug  = (string) ( $item['condition_type'] ?? '' );
        if ( ! isset( $types[ $slug ] ) || ! empty( $types[ $slug ]['is_bridge'] ) ) {
            return true;
        }
        if ( isset( $types[ $slug ]['available'] ) && is_callable( $types[ $slug ]['available'] ) && ! call_user_func( $types[ $slug ]['available'] ) ) {
            return true;
        }

        return 'none' !== ( $types[ $slug ]['value_type'] ?? 'text' )
            && '' === trim( (string) ( $item['condition_value'] ?? '' ) );
    }

    /** Explain what must be fixed before an incomplete rule can be enabled. */
    private function get_incomplete_reason( array $item ): string {
        if ( empty( $item['login_url'] ) && empty( $item['logout_url'] ) ) {
            return __( 'Add a login or logout destination before enabling this rule.', 'lmscrafter-user-menu-redirects' );
        }

        $types = $this->resolver->get_types();
        $slug  = (string) ( $item['condition_type'] ?? '' );
        if ( ! isset( $types[ $slug ] ) || ! empty( $types[ $slug ]['is_bridge'] ) ) {
            return __( 'Choose an available rule condition before enabling this rule.', 'lmscrafter-user-menu-redirects' );
        }
        if ( isset( $types[ $slug ]['available'] ) && is_callable( $types[ $slug ]['available'] ) && ! call_user_func( $types[ $slug ]['available'] ) ) {
            return __( 'Activate the required integration before enabling this rule.', 'lmscrafter-user-menu-redirects' );
        }

        return __( 'Choose the required match before enabling this rule.', 'lmscrafter-user-menu-redirects' );
    }

    public function prepare_items(): void {
        $this->_column_headers = [ $this->get_columns(), [], $this->get_sortable_columns(), 'condition' ];

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $this->search      = isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $this->filter_type = isset( $_REQUEST['filter_type'] ) ? sanitize_key( wp_unslash( (string) $_REQUEST['filter_type'] ) ) : '';

        $rules = array_values( LMSC_RSUM_Rules_Repository::all() );

        if ( $this->filter_type !== '' ) {
            $rules = array_values( array_filter( $rules, fn( $r ) => ( $r['condition_type'] ?? '' ) === $this->filter_type ) );
        }
        if ( $this->search !== '' ) {
            $needle = strtolower( $this->search );
            $types  = $this->resolver->get_types();
            $rules  = array_values( array_filter( $rules, static function ( $r ) use ( $needle, $types ) {
                $slug        = (string) ( $r['condition_type'] ?? '' );
                $value       = (string) ( $r['condition_value'] ?? '' );
                $type        = $types[ $slug ] ?? [];
                $value_label = $value;
                if ( '' !== $value && isset( $type['value_label_resolver'] ) && is_callable( $type['value_label_resolver'] ) ) {
                    $value_label = (string) call_user_func( $type['value_label_resolver'], $value );
                } elseif ( '' !== $value && isset( $type['value_options'] ) && is_callable( $type['value_options'] ) ) {
                    $options = (array) call_user_func( $type['value_options'] );
                    if ( isset( $options[ $value ] ) ) {
                        $value_label = (string) $options[ $value ];
                    }
                }
                $hay = strtolower( (string) ( $type['label'] ?? $slug )
                                 . ' ' . $slug
                                 . ' ' . $value
                                 . ' ' . $value_label
                                 . ' ' . ( $r['login_url'] ?? '' )
                                 . ' ' . ( $r['logout_url'] ?? '' ) );
                return false !== strpos( $hay, $needle );
            } ) );
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $orderby = isset( $_REQUEST['orderby'] ) ? sanitize_key( wp_unslash( (string) $_REQUEST['orderby'] ) ) : 'order';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only table sorting.
        $requested_order = isset( $_REQUEST['order'] ) ? sanitize_key( wp_unslash( (string) $_REQUEST['order'] ) ) : '';
        $order           = 'desc' === strtolower( $requested_order ) ? 'desc' : 'asc';
        usort( $rules, function ( $a, $b ) use ( $orderby, $order ) {
            $av = $a[ $orderby ] ?? 0;
            $bv = $b[ $orderby ] ?? 0;
            $cmp = is_numeric( $av ) && is_numeric( $bv ) ? ( (int) $av <=> (int) $bv ) : strcmp( (string) $av, (string) $bv );
            return $order === 'desc' ? -$cmp : $cmp;
        } );

        $per_page    = 20;
        $total       = count( $rules );
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $current     = max( 1, absint( wp_unslash( $_REQUEST['paged'] ?? 1 ) ) );
        $this->items = array_slice( $rules, ( $current - 1 ) * $per_page, $per_page );

        $this->reorder_safe = '' === $this->search
            && '' === $this->filter_type
            && 'order' === $orderby
            && 'asc' === $order
            && 1 === $current
            && $total <= $per_page;

        $this->set_pagination_args( [
            'total_items' => $total,
            'per_page'    => $per_page,
            'total_pages' => max( 1, (int) ceil( $total / $per_page ) ),
        ] );
    }

    public function no_items(): void {
        if ( '' !== $this->search || '' !== $this->filter_type ) {
            $clear_url = add_query_arg(
                [ 'page' => 'rsum-settings', 'tab' => 'rules' ],
                admin_url( 'options-general.php' )
            );
            ?>
            <div class="lmsc-rules-empty">
                <span class="lmsc-rules-empty-icon"><span class="dashicons dashicons-search"></span></span>
                <p class="lmsc-rules-empty-title"><?php esc_html_e( 'No matching rules', 'lmscrafter-user-menu-redirects' ); ?></p>
                <p class="lmsc-rules-empty-sub"><?php esc_html_e( 'Try another search or clear the current condition filter.', 'lmscrafter-user-menu-redirects' ); ?></p>
                <a class="button" href="<?php echo esc_url( $clear_url ); ?>"><?php esc_html_e( 'Clear filters', 'lmscrafter-user-menu-redirects' ); ?></a>
            </div>
            <?php
            return;
        }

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

    /** Search and condition filters are rendered in the focused toolbar above the table. */
    public function extra_tablenav( $which ): void {
        unset( $which );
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
