<?php
/**
 * Personal details that can be used inside an address.
 *
 * @package LMSCRSUMRedirection
 * @since   6.0.0
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<details class="lra-more">
    <summary><?php esc_html_e( 'Use a member\'s name in an address', 'lmscrafter-user-menu-redirects' ); ?></summary>
    <p><?php esc_html_e( 'Each tag is replaced with the details of the person who logs in.', 'lmscrafter-user-menu-redirects' ); ?></p>
    <p class="lra-codes"><code>{{username}}</code> <code>{{user_slug}}</code> <code>{{user_id}}</code> <code>{{display_name}}</code> <code>{{home_url}}</code></p>
    <p><?php esc_html_e( 'Example:', 'lmscrafter-user-menu-redirects' ); ?> <code>{{home_url}}/members/{{user_slug}}/</code></p>
</details>
