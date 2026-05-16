<?php
/**
 * Add / edit one rule.
 *
 * In scope: $rule_id, $rule (or null), $types (registry), $resolver.
 *
 * @package LMSCRSUMRedirection
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$is_new        = empty( $rule );
$current_type  = $rule['condition_type']  ?? 'always';
$current_value = $rule['condition_value'] ?? '';
$login_url     = $rule['login_url']       ?? '';
$logout_url    = $rule['logout_url']      ?? '';
$order         = (int) ( $rule['order']   ?? 10 );
$enabled       = (bool) ( $rule['enabled'] ?? true );

$current_type_meta = $types[ $current_type ] ?? [];
$value_type        = $current_type_meta['value_type'] ?? 'text';
?>
<div class="lmsc-rules-wrap lmsc-rules-edit">
    <h2>
        <a class="lmsc-rules-back" href="<?php echo esc_url( add_query_arg( [ 'page' => 'rsum-settings', 'tab' => 'rules' ], admin_url( 'options-general.php' ) ) ); ?>">
            <span class="dashicons dashicons-arrow-left-alt2"></span>
            <?php esc_html_e( 'Back to rules', 'lmscrafter-user-menu-redirects' ); ?>
        </a>
    </h2>
    <h1><?php echo $is_new ? esc_html__( 'Add new rule', 'lmscrafter-user-menu-redirects' ) : esc_html__( 'Edit rule', 'lmscrafter-user-menu-redirects' ); ?></h1>

    <form method="post" action="<?php echo esc_url( add_query_arg( [ 'page' => 'rsum-settings', 'tab' => 'rules', 'action' => 'save' ], admin_url( 'options-general.php' ) ) ); ?>" class="lmsc-rules-form">
        <?php wp_nonce_field( LMSC_RSUM_Rules_Controller::NONCE_ACTION . '_save' ); ?>
        <input type="hidden" name="rule_id" value="<?php echo (int) ( $rule_id ?? 0 ); ?>" />

        <table class="form-table" role="presentation">
            <tbody>

                <tr>
                    <th scope="row"><label for="condition_type"><?php esc_html_e( 'When user matches', 'lmscrafter-user-menu-redirects' ); ?></label></th>
                    <td>
                        <select name="condition_type" id="condition_type" class="lmsc-rules-condition-type">
                            <?php
                            $groups = [];
                            foreach ( $types as $slug => $t ) {
                                // Bridge integrations (Phase: Integration Batch 2) re-route a
                                // form plugin's own login redirect through the resolver —
                                // they aren't selectable as rule conditions.
                                if ( ! empty( $t['is_bridge'] ) ) {
                                    continue;
                                }
                                $g = $t['group'] ?? 'other';
                                $groups[ $g ][ $slug ] = $t;
                            }
                            $group_labels = [
                                'core'        => __( 'Core', 'lmscrafter-user-menu-redirects' ),
                                'advanced'    => __( 'Advanced', 'lmscrafter-user-menu-redirects' ),
                                'woocommerce' => __( 'WooCommerce', 'lmscrafter-user-menu-redirects' ),
                                'ecommerce'   => __( 'E-commerce', 'lmscrafter-user-menu-redirects' ),
                                'lms'         => __( 'LMS', 'lmscrafter-user-menu-redirects' ),
                                'membership'  => __( 'Membership', 'lmscrafter-user-menu-redirects' ),
                                'other'       => __( 'Other', 'lmscrafter-user-menu-redirects' ),
                            ];
                            foreach ( $groups as $g => $list ) :
                                ?>
                                <optgroup label="<?php echo esc_attr( $group_labels[ $g ] ?? ucfirst( $g ) ); ?>">
                                    <?php foreach ( $list as $slug => $t ) :
                                        $avail = isset( $t['available'] ) ? (bool) call_user_func( $t['available'] ) : true;
                                        $label = $t['label'];
                                        if ( ! $avail ) {
                                            $label .= ' (' . esc_html__( 'not detected', 'lmscrafter-user-menu-redirects' ) . ')';
                                        }
                                        ?>
                                        <option value="<?php echo esc_attr( $slug ); ?>"
                                                data-value-type="<?php echo esc_attr( $t['value_type'] ?? 'text' ); ?>"
                                                <?php disabled( ! $avail && $slug !== $current_type ); ?>
                                                <?php selected( $current_type, $slug ); ?>>
                                            <?php echo esc_html( $label ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>

                <tr class="lmsc-rules-value-row">
                    <th scope="row"><label for="condition_value"><?php esc_html_e( 'Value', 'lmscrafter-user-menu-redirects' ); ?></label></th>
                    <td>
                        <div class="lmsc-rules-value-field" data-current-value="<?php echo esc_attr( (string) $current_value ); ?>">
                            <?php
                            // Server-render the initial field for the current type.
                            if ( $value_type === 'none' ) :
                                ?>
                                <em class="lmsc-rules-muted"><?php esc_html_e( 'No value required for this condition.', 'lmscrafter-user-menu-redirects' ); ?></em>
                                <input type="hidden" name="condition_value" value="" />
                            <?php elseif ( $value_type === 'select' && isset( $current_type_meta['value_options'] ) ) :
                                $opts = (array) call_user_func( $current_type_meta['value_options'] );
                                ?>
                                <select name="condition_value">
                                    <?php foreach ( $opts as $k => $label ) : ?>
                                        <option value="<?php echo esc_attr( (string) $k ); ?>" <?php selected( (string) $current_value, (string) $k ); ?>>
                                            <?php echo esc_html( (string) $label ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            <?php elseif ( $value_type === 'email' ) : ?>
                                <input type="email" name="condition_value" value="<?php echo esc_attr( (string) $current_value ); ?>" class="regular-text" />
                            <?php elseif ( in_array( $value_type, [ 'autocomplete_user', 'autocomplete_product', 'autocomplete_course_ld', 'autocomplete_course' ], true ) ) :
                                $label = '';
                                if ( $current_value !== '' && isset( $current_type_meta['value_label_resolver'] ) && is_callable( $current_type_meta['value_label_resolver'] ) ) {
                                    $label = (string) call_user_func( $current_type_meta['value_label_resolver'], $current_value );
                                }
                                ?>
                                <input type="text" class="regular-text lmsc-rules-autocomplete" data-source="<?php echo esc_attr( $value_type ); ?>" value="<?php echo esc_attr( $label ); ?>" />
                                <input type="hidden" name="condition_value" value="<?php echo esc_attr( (string) $current_value ); ?>" />
                            <?php else : ?>
                                <input type="text" name="condition_value" value="<?php echo esc_attr( (string) $current_value ); ?>" class="regular-text" />
                            <?php endif; ?>
                        </div>
                        <p class="description"><?php esc_html_e( 'What this rule looks at to decide whether it should fire.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </td>
                </tr>

                <tr>
                    <th scope="row"><label for="login_url"><?php esc_html_e( 'After login, send to', 'lmscrafter-user-menu-redirects' ); ?></label></th>
                    <td>
                        <input type="url" name="login_url" id="login_url" class="large-text" value="<?php echo esc_attr( $login_url ); ?>" placeholder="https://example.com/welcome/" />
                        <p class="description">
                            <?php esc_html_e( 'Leave empty to let this rule skip the login redirect.', 'lmscrafter-user-menu-redirects' ); ?>
                            <?php esc_html_e( 'Placeholders:', 'lmscrafter-user-menu-redirects' ); ?>
                            <code>{{username}}</code>, <code>{{user_id}}</code>, <code>{{display_name}}</code>, <code>{{home_url}}</code>
                        </p>
                    </td>
                </tr>

                <tr>
                    <th scope="row"><label for="logout_url"><?php esc_html_e( 'After logout, send to', 'lmscrafter-user-menu-redirects' ); ?></label></th>
                    <td>
                        <input type="url" name="logout_url" id="logout_url" class="large-text" value="<?php echo esc_attr( $logout_url ); ?>" placeholder="<?php echo esc_attr( home_url( '/' ) ); ?>" />
                        <p class="description"><?php esc_html_e( 'Leave empty to let this rule skip the logout redirect.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </td>
                </tr>

                <tr>
                    <th scope="row"><label for="order"><?php esc_html_e( 'Order', 'lmscrafter-user-menu-redirects' ); ?></label></th>
                    <td>
                        <input type="number" name="order" id="order" value="<?php echo (int) $order; ?>" min="0" step="1" style="width: 90px;" />
                        <p class="description"><?php esc_html_e( 'Lower numbers run first.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </td>
                </tr>

                <tr>
                    <th scope="row"><?php esc_html_e( 'Status', 'lmscrafter-user-menu-redirects' ); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="enabled" value="1" <?php checked( $enabled ); ?> />
                            <?php esc_html_e( 'Enabled', 'lmscrafter-user-menu-redirects' ); ?>
                        </label>
                    </td>
                </tr>

            </tbody>
        </table>

        <p class="submit">
            <?php submit_button( $is_new ? __( 'Create rule', 'lmscrafter-user-menu-redirects' ) : __( 'Save changes', 'lmscrafter-user-menu-redirects' ), 'primary', 'submit', false ); ?>
            <a class="button" href="<?php echo esc_url( add_query_arg( [ 'page' => 'rsum-settings', 'tab' => 'rules' ], admin_url( 'options-general.php' ) ) ); ?>">
                <?php esc_html_e( 'Cancel', 'lmscrafter-user-menu-redirects' ); ?>
            </a>
        </p>
    </form>
</div>
