<?php
/**
 * The pop-up that adds or edits one redirect.
 *
 * In scope: $rule (or null), $types (registry), and $form_errors (messages
 *           by field, when the form was not saved).
 *
 * @package LMSCRSUMRedirection
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// This view is required from a class method; its variables are method-local.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$rule_id       = (int) ( $rule['id'] ?? 0 );
$is_new        = $rule_id <= 0;
$current_type  = (string) ( $rule['condition_type'] ?? '' );
$current_value = (string) ( $rule['condition_value'] ?? '' );
$login_url     = (string) ( $rule['login_url'] ?? '' );
$logout_url    = (string) ( $rule['logout_url'] ?? '' );
$enabled       = (bool) ( $rule['enabled'] ?? true );

$current_type_meta = $types[ $current_type ] ?? [];
$value_type        = (string) ( $current_type_meta['value_type'] ?? ( '' === $current_type ? 'none' : 'text' ) );
$condition_help    = (string) ( $current_type_meta['condition_help'] ?? '' );
$value_label       = (string) ( $current_type_meta['value_label'] ?? __( 'Match details', 'lmscrafter-user-menu-redirects' ) );
$value_help        = (string) ( $current_type_meta['value_help'] ?? '' );
$value_placeholder = (string) ( $current_type_meta['value_placeholder'] ?? '' );

$groups       = [];
$group_labels = [
    'core'       => __( 'WordPress', 'lmscrafter-user-menu-redirects' ),
    'lms'        => __( 'Courses', 'lmscrafter-user-menu-redirects' ),
    'membership' => __( 'Memberships', 'lmscrafter-user-menu-redirects' ),
    'ecommerce'  => __( 'Shop', 'lmscrafter-user-menu-redirects' ),
    'advanced'   => __( 'Advanced', 'lmscrafter-user-menu-redirects' ),
    'other'      => __( 'Other', 'lmscrafter-user-menu-redirects' ),
];
foreach ( $types as $slug => $type ) {
    // Login form bridges carry existing rules into other forms; they are not
    // conditions. Conditions whose plugin is missing are listed in Help, so
    // the list here holds only what can be used now.
    $is_available = ! isset( $type['available'] ) || (bool) call_user_func( $type['available'] );
    if ( ! empty( $type['is_bridge'] ) || ( ! $is_available && $slug !== $current_type ) ) {
        continue;
    }
    $group                     = (string) ( $type['group'] ?? 'other' );
    $type['label']             = $is_available
        ? $type['label']
        /* translators: %s: rule condition whose plugin is not active. */
        : sprintf( __( '%s (plugin not active)', 'lmscrafter-user-menu-redirects' ), $type['label'] );
    $groups[ $group ][ $slug ] = $type;
}
$groups = array_merge( array_intersect_key( $group_labels, $groups ), $groups );

/** Print the error message for one field. */
$field_error = static function ( string $field ) use ( $form_errors ): void {
    if ( isset( $form_errors[ $field ] ) ) {
        echo '<p id="' . esc_attr( 'lmsc-error-' . $field ) . '" class="lra-error" role="alert">' . esc_html( $form_errors[ $field ] ) . '</p>';
    }
};
$value_attributes = sprintf(
    'id="condition_value" aria-labelledby="lmsc-rules-value-label" aria-describedby="lmsc-rules-value-help%s"%s required',
    isset( $form_errors['condition_value'] ) ? ' lmsc-error-condition_value' : '',
    isset( $form_errors['condition_value'] ) ? ' aria-invalid="true"' : ''
);
?>
<form class="lmsc-rules-form">
    <input type="hidden" name="rule_id" value="<?php echo esc_attr( (string) $rule_id ); ?>" />
    <div class="lra-head">
        <h2 class="lra-title" id="lra-popup-title"><?php echo $is_new ? esc_html__( 'Add redirect', 'lmscrafter-user-menu-redirects' ) : esc_html__( 'Edit redirect', 'lmscrafter-user-menu-redirects' ); ?></h2>
        <button type="button" class="lra-icon-button" data-close><?php LMSC_RSUM_Fields::print_icon( 'remove' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Close', 'lmscrafter-user-menu-redirects' ); ?></span></button>
    </div>

    <div class="lra-popup-body">
    <?php if ( $form_errors ) : ?>
        <div class="notice notice-error inline" role="alert"><p><?php esc_html_e( 'The redirect was not saved. Check the fields marked below.', 'lmscrafter-user-menu-redirects' ); ?></p></div>
    <?php endif; ?>

    <div class="lra-row">
        <label for="condition_type"><?php esc_html_e( 'Who is it for?', 'lmscrafter-user-menu-redirects' ); ?></label>
        <div>
            <select name="condition_type" id="condition_type" aria-describedby="lmsc-rules-condition-help" required>
                <option value="" data-value-type="none" <?php selected( $current_type, '' ); ?> disabled><?php esc_html_e( 'Choose a condition', 'lmscrafter-user-menu-redirects' ); ?></option>
                <?php foreach ( $groups as $group => $list ) : ?>
                    <?php if ( ! is_array( $list ) ) { continue; } ?>
                    <optgroup label="<?php echo esc_attr( $group_labels[ $group ] ?? ucfirst( $group ) ); ?>">
                        <?php foreach ( $list as $slug => $type ) : ?>
                            <option value="<?php echo esc_attr( $slug ); ?>"
                                    data-value-type="<?php echo esc_attr( $type['value_type'] ?? 'text' ); ?>"
                                    data-condition-help="<?php echo esc_attr( (string) ( $type['condition_help'] ?? '' ) ); ?>"
                                    data-value-label="<?php echo esc_attr( (string) ( $type['value_label'] ?? __( 'Match details', 'lmscrafter-user-menu-redirects' ) ) ); ?>"
                                    data-value-help="<?php echo esc_attr( (string) ( $type['value_help'] ?? '' ) ); ?>"
                                    data-value-placeholder="<?php echo esc_attr( (string) ( $type['value_placeholder'] ?? '' ) ); ?>"
                                    <?php selected( $current_type, $slug ); ?>><?php echo esc_html( $type['label'] ); ?></option>
                        <?php endforeach; ?>
                    </optgroup>
                <?php endforeach; ?>
            </select>
            <p id="lmsc-rules-condition-help" class="lra-muted" aria-live="polite"><?php echo esc_html( $condition_help ); ?></p>
            <?php $field_error( 'condition_type' ); ?>
        </div>
    </div>

    <div class="lra-row lmsc-rules-value-row"<?php echo 'none' === $value_type ? ' hidden' : ''; ?>>
        <span id="lmsc-rules-value-label"><?php echo esc_html( $value_label ); ?></span>
        <div>
            <div class="lmsc-rules-value-field">
                <?php // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- $value_attributes contains fixed markup only. ?>
                <?php if ( 'none' === $value_type ) : ?>
                    <input type="hidden" name="condition_value" value="" />
                <?php elseif ( 'select' === $value_type && isset( $current_type_meta['value_options'] ) ) : ?>
                    <?php $choices = (array) call_user_func( $current_type_meta['value_options'] ); ?>
                    <select name="condition_value" <?php echo $value_attributes; ?>>
                        <option value="" disabled <?php selected( isset( $choices[ $current_value ] ), false ); ?>><?php echo esc_html( empty( $choices ) ? __( 'Nothing to choose yet', 'lmscrafter-user-menu-redirects' ) : $value_placeholder ); ?></option>
                        <?php foreach ( $choices as $choice => $choice_label ) : ?>
                            <option value="<?php echo esc_attr( (string) $choice ); ?>" <?php selected( $current_value, (string) $choice ); ?>><?php echo esc_html( (string) $choice_label ); ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php elseif ( 0 === strpos( $value_type, 'autocomplete_' ) ) : ?>
                    <?php
                    $resolved_label = '' !== $current_value && is_callable( $current_type_meta['value_label_resolver'] ?? null )
                        ? html_entity_decode( (string) call_user_func( $current_type_meta['value_label_resolver'], $current_value ), ENT_QUOTES, get_bloginfo( 'charset' ) )
                        : '';
                    ?>
                    <input type="text" class="lmsc-rules-autocomplete" data-source="<?php echo esc_attr( $value_type ); ?>" value="<?php echo esc_attr( $resolved_label ); ?>" placeholder="<?php echo esc_attr( $value_placeholder ); ?>" <?php echo $value_attributes; ?> />
                    <input type="hidden" name="condition_value" value="<?php echo esc_attr( $current_value ); ?>" />
                <?php else : ?>
                    <input type="<?php echo 'email' === $value_type ? 'email' : 'text'; ?>" name="condition_value" value="<?php echo esc_attr( $current_value ); ?>" placeholder="<?php echo esc_attr( $value_placeholder ); ?>" <?php echo $value_attributes; ?> />
                <?php endif; ?>
                <?php // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </div>
            <p id="lmsc-rules-value-help" class="lra-muted" aria-live="polite"><?php echo esc_html( $value_help ); ?></p>
            <?php $field_error( 'condition_value' ); ?>
        </div>
    </div>

    <div class="lra-row">
        <label for="login_url"><?php esc_html_e( 'After login, open', 'lmscrafter-user-menu-redirects' ); ?></label>
        <div>
            <?php LMSC_RSUM_Fields::page( 'login_url', $login_url, 'login_url', __( 'Type a page name or paste a URL', 'lmscrafter-user-menu-redirects' ), 'lmsc-destination-help' ); ?>
            <?php $field_error( 'login_url' ); ?>
        </div>
    </div>

    <div class="lra-row lmsc-rules-logout-row">
        <label for="logout_url"><?php esc_html_e( 'After logout, open', 'lmscrafter-user-menu-redirects' ); ?></label>
        <div>
            <?php LMSC_RSUM_Fields::page( 'logout_url', $logout_url, 'logout_url', __( 'Type a page name or paste a URL', 'lmscrafter-user-menu-redirects' ), 'lmsc-destination-help' ); ?>
            <?php $field_error( 'logout_url' ); ?>
            <p class="lra-muted" id="lmsc-destination-help"><?php esc_html_e( 'Fill in one or both. An empty field leaves that step to the next matching rule or "Everyone else".', 'lmscrafter-user-menu-redirects' ); ?></p>
        </div>
    </div>

    <div class="lra-toggle">
        <span class="lra-switch"><input type="checkbox" role="switch" id="lmsc-rule-enabled" name="enabled" value="1" <?php checked( $enabled ); ?> /><span aria-hidden="true"></span></span>
        <span class="lra-toggle-text"><label for="lmsc-rule-enabled"><?php esc_html_e( 'Use this redirect', 'lmscrafter-user-menu-redirects' ); ?></label><span class="lra-muted"><?php esc_html_e( 'Turn it off to keep it without using it.', 'lmscrafter-user-menu-redirects' ); ?></span></span>
    </div>

    <?php require __DIR__ . '/placeholders.php'; ?>

    </div>

    <div class="lra-foot">
        <button type="submit" class="lra-button is-primary"><?php echo $is_new ? esc_html__( 'Add redirect', 'lmscrafter-user-menu-redirects' ) : esc_html__( 'Save changes', 'lmscrafter-user-menu-redirects' ); ?></button>
        <button type="button" class="lra-button" data-close><?php esc_html_e( 'Cancel', 'lmscrafter-user-menu-redirects' ); ?></button>
        <?php if ( $is_new ) : ?>
            <span class="lra-muted"><?php esc_html_e( 'You can change its place in the list afterwards.', 'lmscrafter-user-menu-redirects' ); ?></span>
        <?php else : ?>
            <a class="lra-link is-danger lra-push" data-confirm-delete
                href="<?php echo esc_url( wp_nonce_url( LMSC_RSUM_Settings::url( 'rules', [ 'action' => 'delete', 'rule_id' => (string) $rule_id ] ), 'lmsc_rsum_rule_delete_' . $rule_id ) ); ?>"
                data-title="<?php esc_attr_e( 'Delete this redirect?', 'lmscrafter-user-menu-redirects' ); ?>"
                data-message="<?php esc_attr_e( 'The people it covers follow the next matching rule or "Everyone else". This cannot be undone.', 'lmscrafter-user-menu-redirects' ); ?>"
                data-confirm="<?php esc_attr_e( 'Delete redirect', 'lmscrafter-user-menu-redirects' ); ?>"><?php esc_html_e( 'Delete redirect', 'lmscrafter-user-menu-redirects' ); ?></a>
        <?php endif; ?>
    </div>
</form>
