<?php
/**
 * Add / edit one rule.
 *
 * In scope: $rule_id, $rule (or null), $types (registry), $resolver,
 *           $form_errors (validation messages from the previous submission).
 *
 * @package LMSCRSUMRedirection
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// This view is required from a class method; its variables are method-local.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$is_new        = (int) $rule_id <= 0;
$current_type  = $rule['condition_type']  ?? 'always';
$current_value = $rule['condition_value'] ?? '';
$login_url     = $rule['login_url']       ?? '';
$logout_url    = $rule['logout_url']      ?? '';
$order         = (int) ( $rule['order']   ?? 10 );
$enabled       = (bool) ( $rule['enabled'] ?? true );
$destination_pages = get_pages( [
    'post_status' => 'publish',
    'sort_column' => 'post_title',
    'sort_order'  => 'ASC',
] );

$current_type_meta = $types[ $current_type ] ?? [];
$value_type        = (string) ( $current_type_meta['value_type'] ?? 'text' );
$condition_help    = (string) ( $current_type_meta['condition_help'] ?? __( 'Choose the condition that describes which users this rule should match.', 'lmscrafter-user-menu-redirects' ) );
$value_label       = (string) ( $current_type_meta['value_label'] ?? __( 'Match details', 'lmscrafter-user-menu-redirects' ) );
$value_help        = (string) ( $current_type_meta['value_help'] ?? __( 'Choose or enter the exact detail this rule should match.', 'lmscrafter-user-menu-redirects' ) );
$value_placeholder = (string) ( $current_type_meta['value_placeholder'] ?? __( 'Choose or enter a match…', 'lmscrafter-user-menu-redirects' ) );
$value_has_error   = isset( $form_errors['condition_value'] );
$value_describedby = 'lmsc-rules-value-help' . ( $value_has_error ? ' lmsc-rules-value-error' : '' );
?>
<div class="lmsc-rules-wrap lmsc-rules-edit">
    <h2>
        <a class="lmsc-rules-back" href="<?php echo esc_url( add_query_arg( [ 'page' => 'rsum-settings', 'tab' => 'rules' ], admin_url( 'admin.php' ) ) ); ?>">
            <span class="dashicons dashicons-arrow-left-alt2"></span>
            <?php esc_html_e( 'Back to rules', 'lmscrafter-user-menu-redirects' ); ?>
        </a>
    </h2>
    <h1><?php echo $is_new ? esc_html__( 'Add new rule', 'lmscrafter-user-menu-redirects' ) : esc_html__( 'Edit rule', 'lmscrafter-user-menu-redirects' ); ?></h1>

    <?php if ( ! empty( $form_errors ) ) : ?>
        <div class="notice notice-error inline" role="alert">
            <p><strong><?php esc_html_e( 'This rule was not saved. Fix the following:', 'lmscrafter-user-menu-redirects' ); ?></strong></p>
            <ul>
                <?php foreach ( $form_errors as $error ) : ?>
                    <li><?php echo esc_html( $error ); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?php echo esc_url( add_query_arg( [ 'page' => 'rsum-settings', 'tab' => 'rules', 'action' => 'save' ], admin_url( 'admin.php' ) ) ); ?>" class="lmsc-rules-form">
        <?php wp_nonce_field( LMSC_RSUM_Rules_Controller::NONCE_ACTION . '_save' ); ?>
        <input type="hidden" name="rule_id" value="<?php echo (int) ( $rule_id ?? 0 ); ?>" />

        <table class="form-table" role="presentation">
            <tbody>

                <tr>
                    <th scope="row"><label for="condition_type"><?php esc_html_e( 'When user matches', 'lmscrafter-user-menu-redirects' ); ?></label></th>
                    <td>
                        <select name="condition_type" id="condition_type" class="lmsc-rules-condition-type" aria-describedby="lmsc-rules-condition-help" required>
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
                                                data-condition-help="<?php echo esc_attr( (string) ( $t['condition_help'] ?? __( 'Choose the condition that describes which users this rule should match.', 'lmscrafter-user-menu-redirects' ) ) ); ?>"
                                                data-value-label="<?php echo esc_attr( (string) ( $t['value_label'] ?? __( 'Match details', 'lmscrafter-user-menu-redirects' ) ) ); ?>"
                                                data-value-help="<?php echo esc_attr( (string) ( $t['value_help'] ?? __( 'Choose or enter the exact detail this rule should match.', 'lmscrafter-user-menu-redirects' ) ) ); ?>"
                                                data-value-placeholder="<?php echo esc_attr( (string) ( $t['value_placeholder'] ?? __( 'Choose or enter a match…', 'lmscrafter-user-menu-redirects' ) ) ); ?>"
                                                <?php disabled( ! $avail && $slug !== $current_type ); ?>
                                                <?php selected( $current_type, $slug ); ?>>
                                            <?php echo esc_html( $label ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                        <p id="lmsc-rules-condition-help" class="description" aria-live="polite"><?php echo esc_html( $condition_help ); ?></p>
                    </td>
                </tr>

                <tr class="lmsc-rules-value-row"<?php echo 'none' === $value_type ? ' hidden' : ''; ?>>
                    <th scope="row"><span id="lmsc-rules-value-label"><?php echo esc_html( $value_label ); ?></span></th>
                    <td>
                        <div class="lmsc-rules-value-field" data-current-value="<?php echo esc_attr( (string) $current_value ); ?>">
                            <?php
                            // Server-render the initial field for the current type.
                            if ( $value_type === 'none' ) :
                                ?>
                                <em class="lmsc-rules-muted"><?php esc_html_e( 'No selection needed for this condition.', 'lmscrafter-user-menu-redirects' ); ?></em>
                                <input type="hidden" name="condition_value" value="" />
                            <?php elseif ( $value_type === 'select' && isset( $current_type_meta['value_options'] ) ) :
                                $opts = (array) call_user_func( $current_type_meta['value_options'] );
                                $has_current_option = array_key_exists( (string) $current_value, $opts );
                                ?>
                                <select name="condition_value" id="condition_value" aria-labelledby="lmsc-rules-value-label" aria-describedby="<?php echo esc_attr( $value_describedby ); ?>" <?php echo $value_has_error ? 'aria-invalid="true" ' : ''; ?>required>
                                    <?php if ( empty( $opts ) ) : ?>
                                        <option value="" disabled selected><?php esc_html_e( 'No values available', 'lmscrafter-user-menu-redirects' ); ?></option>
                                    <?php else : ?>
                                        <option value="" disabled<?php echo ! $has_current_option ? ' selected' : ''; ?>><?php echo esc_html( $value_placeholder ); ?></option>
                                    <?php endif; ?>
                                    <?php foreach ( $opts as $k => $label ) : ?>
                                        <option value="<?php echo esc_attr( (string) $k ); ?>" <?php selected( (string) $current_value, (string) $k ); ?>>
                                            <?php echo esc_html( (string) $label ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            <?php elseif ( $value_type === 'email' ) : ?>
                                <input type="email" name="condition_value" id="condition_value" value="<?php echo esc_attr( (string) $current_value ); ?>" class="regular-text" placeholder="<?php echo esc_attr( $value_placeholder ); ?>" aria-labelledby="lmsc-rules-value-label" aria-describedby="<?php echo esc_attr( $value_describedby ); ?>" <?php echo $value_has_error ? 'aria-invalid="true" ' : ''; ?>required />
                            <?php elseif ( in_array( $value_type, [ 'autocomplete_user', 'autocomplete_product', 'autocomplete_course_ld', 'autocomplete_group_ld', 'autocomplete_course', 'autocomplete_course_tutor', 'autocomplete_course_learnpress', 'autocomplete_edd_download' ], true ) ) :
                                $label = '';
                                if ( $current_value !== '' && isset( $current_type_meta['value_label_resolver'] ) && is_callable( $current_type_meta['value_label_resolver'] ) ) {
                                    $label = (string) call_user_func( $current_type_meta['value_label_resolver'], $current_value );
                                }
                                ?>
                                <input type="text" id="condition_value" class="regular-text lmsc-rules-autocomplete" data-source="<?php echo esc_attr( $value_type ); ?>" value="<?php echo esc_attr( $label ); ?>" placeholder="<?php echo esc_attr( $value_placeholder ); ?>" aria-labelledby="lmsc-rules-value-label" aria-describedby="<?php echo esc_attr( $value_describedby ); ?>" <?php echo $value_has_error ? 'aria-invalid="true" ' : ''; ?>required />
                                <input type="hidden" name="condition_value" value="<?php echo esc_attr( (string) $current_value ); ?>" />
                            <?php else : ?>
                                <input type="text" name="condition_value" id="condition_value" value="<?php echo esc_attr( (string) $current_value ); ?>" class="regular-text" placeholder="<?php echo esc_attr( $value_placeholder ); ?>" aria-labelledby="lmsc-rules-value-label" aria-describedby="<?php echo esc_attr( $value_describedby ); ?>" <?php echo $value_has_error ? 'aria-invalid="true" ' : ''; ?>required />
                            <?php endif; ?>
                        </div>
                        <p id="lmsc-rules-value-help" class="description" aria-live="polite"><?php echo esc_html( $value_help ); ?></p>
                        <?php if ( $value_has_error ) : ?>
                            <p id="lmsc-rules-value-error" class="lmsc-rules-field-error" role="alert"><?php echo esc_html( (string) $form_errors['condition_value'] ); ?></p>
                        <?php endif; ?>
                    </td>
                </tr>

                <tr>
                    <th scope="row"><label for="login_url"><?php esc_html_e( 'After login, send to', 'lmscrafter-user-menu-redirects' ); ?></label></th>
                    <td>
                        <input type="text" inputmode="url" name="login_url" id="login_url" class="large-text" value="<?php echo esc_attr( $login_url ); ?>" placeholder="https://example.com/welcome/" list="lmsc-rsum-rule-pages" />
                        <p class="description">
                            <?php esc_html_e( 'Leave empty to let this rule skip the login redirect.', 'lmscrafter-user-menu-redirects' ); ?>
                            <?php esc_html_e( 'Choose a published page or use a complete same-site HTTP(S) URL; external hosts must be explicitly allowed by WordPress.', 'lmscrafter-user-menu-redirects' ); ?>
                            <?php esc_html_e( 'Both destination fields support:', 'lmscrafter-user-menu-redirects' ); ?>
                            <code>{{username}}</code>, <code>{{user_slug}}</code>, <code>{{user_id}}</code>, <code>{{display_name}}</code>, <code>{{home_url}}</code>, <code>{{site_url}}</code>, <code>{{website_url}}</code>.
                            <?php esc_html_e( 'Start templates that use a URL-base placeholder with that placeholder.', 'lmscrafter-user-menu-redirects' ); ?>
                        </p>
                    </td>
                </tr>

                <tr class="lmsc-rules-logout-row">
                    <th scope="row"><label for="logout_url"><?php esc_html_e( 'After logout, send to', 'lmscrafter-user-menu-redirects' ); ?></label></th>
                    <td>
                        <input type="text" inputmode="url" name="logout_url" id="logout_url" class="large-text" value="<?php echo esc_attr( $logout_url ); ?>" placeholder="<?php echo esc_attr( home_url( '/' ) ); ?>" list="lmsc-rsum-rule-pages" />
                        <p class="description"><?php esc_html_e( 'Leave empty to let this rule skip the logout redirect. Choose a published page or use a complete same-site HTTP(S) URL; external hosts must be explicitly allowed by WordPress.', 'lmscrafter-user-menu-redirects' ); ?></p>
                        <datalist id="lmsc-rsum-rule-pages">
                            <?php foreach ( $destination_pages as $page ) : ?>
                                <option value="<?php echo esc_url( get_permalink( $page ) ); ?>"><?php echo esc_html( get_the_title( $page ) ); ?></option>
                            <?php endforeach; ?>
                        </datalist>
                    </td>
                </tr>

                <tr class="lmsc-rules-login-only-note" hidden>
                    <th scope="row"><?php esc_html_e( 'Logout destination', 'lmscrafter-user-menu-redirects' ); ?></th>
                    <td><p class="description"><?php esc_html_e( 'First Login runs only after login, so it cannot redirect a logout.', 'lmscrafter-user-menu-redirects' ); ?></p></td>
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
                        <p class="description"><?php esc_html_e( 'Enabled rules need at least one login or logout destination. Disable the rule if you want to save it as a draft.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </td>
                </tr>

            </tbody>
        </table>

        <p class="submit">
            <?php submit_button( $is_new ? __( 'Create rule', 'lmscrafter-user-menu-redirects' ) : __( 'Save changes', 'lmscrafter-user-menu-redirects' ), 'primary', 'submit', false ); ?>
            <a class="button" href="<?php echo esc_url( add_query_arg( [ 'page' => 'rsum-settings', 'tab' => 'rules' ], admin_url( 'admin.php' ) ) ); ?>">
                <?php esc_html_e( 'Cancel', 'lmscrafter-user-menu-redirects' ); ?>
            </a>
        </p>
    </form>
</div>
