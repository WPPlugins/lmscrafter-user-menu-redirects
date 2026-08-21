( function ( wp ) {
    'use strict';

    if ( ! wp || ! wp.blocks || ! wp.i18n || ! wp.domReady ) {
        return;
    }

    var __ = wp.i18n.__;

    wp.domReady( function () {
        if ( ! wp.blocks.getBlockType( 'core/navigation-link' ) ) {
            return;
        }

        var variations = [
            {
                name: 'lmsc-rsum-login-logout',
                title: __( 'Smart Login / Logout', 'lmscrafter-user-menu-redirects' ),
                description: __( 'Shows Login to guests and Logout to signed-in users.', 'lmscrafter-user-menu-redirects' ),
                attributes: { label: __( 'Login | Logout', 'lmscrafter-user-menu-redirects' ), url: '#rsumloginlogout#', kind: 'custom', type: 'custom' },
                icon: 'migrate'
            },
            {
                name: 'lmsc-rsum-login',
                title: __( 'Login Link', 'lmscrafter-user-menu-redirects' ),
                description: __( 'Opens the Login page shown under Login & Redirects > Settings > Default navigation URLs.', 'lmscrafter-user-menu-redirects' ),
                attributes: { label: __( 'Login', 'lmscrafter-user-menu-redirects' ), url: '#rsumlogin#', kind: 'custom', type: 'custom' },
                icon: 'unlock'
            },
            {
                name: 'lmsc-rsum-logout',
                title: __( 'Logout Link', 'lmscrafter-user-menu-redirects' ),
                description: __( 'Logs the current user out and applies the configured logout destination.', 'lmscrafter-user-menu-redirects' ),
                attributes: { label: __( 'Logout', 'lmscrafter-user-menu-redirects' ), url: '#rsumlogout#', kind: 'custom', type: 'custom' },
                icon: 'exit'
            },
            {
                name: 'lmsc-rsum-register',
                title: __( 'Register Link', 'lmscrafter-user-menu-redirects' ),
                description: __( 'Opens the configured Registration page and stays hidden when registration is unavailable.', 'lmscrafter-user-menu-redirects' ),
                attributes: { label: __( 'Register', 'lmscrafter-user-menu-redirects' ), url: '#rsumregister#', kind: 'custom', type: 'custom' },
                icon: 'admin-users'
            },
            {
                name: 'lmsc-rsum-profile',
                title: __( 'Profile Link', 'lmscrafter-user-menu-redirects' ),
                description: __( 'Opens the selected or automatically detected front-end profile / account page.', 'lmscrafter-user-menu-redirects' ),
                attributes: { label: __( 'Profile', 'lmscrafter-user-menu-redirects' ), url: '#rsumprofile#', kind: 'custom', type: 'custom' },
                icon: 'id'
            },
            {
                name: 'lmsc-rsum-avatar',
                title: __( 'User Avatar', 'lmscrafter-user-menu-redirects' ),
                description: __( 'Shows the signed-in user avatar and links it to the Profile page.', 'lmscrafter-user-menu-redirects' ),
                attributes: { label: __( 'User Avatar', 'lmscrafter-user-menu-redirects' ), url: '#rsumavatar#', kind: 'custom', type: 'custom' },
                icon: 'format-image'
            },
            {
                name: 'lmsc-rsum-username',
                title: __( 'Username', 'lmscrafter-user-menu-redirects' ),
                description: __( 'Shows the signed-in user name and links it to the Profile page.', 'lmscrafter-user-menu-redirects' ),
                attributes: { label: __( 'Username', 'lmscrafter-user-menu-redirects' ), url: '#rsumusername#', kind: 'custom', type: 'custom' },
                icon: 'admin-users'
            }
        ];

        variations.forEach( function ( variation ) {
            variation.scope = [ 'inserter' ];
            variation.isActive = function ( attributes ) {
                return attributes && attributes.url === variation.attributes.url;
            };
            wp.blocks.registerBlockVariation( 'core/navigation-link', variation );
        } );
    } );
} )( window.wp );
