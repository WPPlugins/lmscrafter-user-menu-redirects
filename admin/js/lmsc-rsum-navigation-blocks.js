/*!
 * Site Editor: account links as variations of the Navigation Link block, and
 * the icon and visibility settings for every link of a Navigation block.
 */
( function ( wp ) {
    'use strict';

    var __ = wp.i18n.__;
    var icons = window.lmscRsumIcons || {};

    /** Turn an SVG string from this plugin's icon set into an editor icon. */
    function icon( name ) {
        return wp.element.createElement( 'span', {
            className: 'lmsc-rsum-block-icon',
            style: { display: 'inline-flex' },
            dangerouslySetInnerHTML: { __html: icons[ name ] || '' }
        } );
    }

    var el = wp.element.createElement;
    var data = window.lmscRsumMenu;
    var ATTRIBUTE = 'lmscRsum';
    var BLOCKS = [ 'core/navigation-link', 'core/navigation-submenu', 'core/home-link' ];
    var AVATAR = '#rsumavatar#';

    function isMenuLink( name ) {
        return BLOCKS.indexOf( name ) !== -1;
    }

    /** Turn { value: label } into the options of a dropdown. */
    function options( choices ) {
        return Object.keys( choices ).map( function ( value ) {
            return { value: value, label: choices[ value ] };
        } );
    }

    // Keep the settings when the editor saves one of these blocks.
    wp.hooks.addFilter( 'blocks.registerBlockType', 'lmsc-rsum/menu-settings', function ( settings, name ) {
        if ( ! isMenuLink( name ) ) {
            return settings;
        }
        var attributes = Object.assign( {}, settings.attributes );
        attributes[ ATTRIBUTE ] = { type: 'object' };
        return Object.assign( {}, settings, { attributes: attributes } );
    } );

    /** Icon and "Who can see this item", in the block's sidebar. */
    function MenuSettings( props ) {
        var c = wp.components;
        var saved = props.attributes[ ATTRIBUTE ] || {};
        var who = saved.who || 'all';

        /** Save one setting, and drop the attribute when nothing is left. */
        function save( key, value ) {
            var next = Object.assign( {}, saved );
            next[ key ] = value;
            Object.keys( next ).forEach( function ( name ) {
                if ( ! next[ name ] || ! next[ name ].length || ( name === 'who' && next[ name ] === 'all' ) ) {
                    delete next[ name ];
                }
            } );
            var change = {};
            change[ ATTRIBUTE ] = Object.keys( next ).length ? next : undefined;
            props.setAttributes( change );
        }

        function checkboxes( key, choices, label ) {
            var ticked = saved[ key ] || [];
            return el( c.BaseControl, { __nextHasNoMarginBottom: true, className: 'lmsc-rsum-choices' },
                el( 'fieldset', null,
                    el( c.BaseControl.VisualLabel, { as: 'legend' }, label ),
                    options( choices ).map( function ( option ) {
                        return el( c.CheckboxControl, {
                            __nextHasNoMarginBottom: true,
                            key: option.value,
                            label: option.label,
                            checked: ticked.indexOf( option.value ) !== -1,
                            onChange: function ( checked ) {
                                save( key, checked ? ticked.concat( option.value ) : ticked.filter( function ( value ) {
                                    return value !== option.value;
                                } ) );
                            }
                        } );
                    } )
                )
            );
        }

        var details = null;
        if ( who === 'roles' ) {
            details = checkboxes( 'roles', data.roles, __( 'Roles (none ticked = any logged-in user)', 'lmscrafter-user-menu-redirects' ) );
        } else if ( who === 'membership' ) {
            details = Object.keys( data.memberships ).length
                ? checkboxes( 'memberships', data.memberships, __( 'Membership levels (none ticked = any logged-in user)', 'lmscrafter-user-menu-redirects' ) )
                : el( 'p', null, __( 'No membership levels found. This option works with MemberPress, Paid Memberships Pro, and WooCommerce Memberships.', 'lmscrafter-user-menu-redirects' ) );
        } else if ( who === 'capability' ) {
            details = el( c.TextControl, {
                __nextHasNoMarginBottom: true,
                __next40pxDefaultSize: true,
                label: __( 'Capability', 'lmscrafter-user-menu-redirects' ),
                help: __( 'Enter a WordPress capability. Only logged-in users with this capability will see this item.', 'lmscrafter-user-menu-redirects' ),
                placeholder: 'edit_posts',
                value: saved.capability || '',
                onChange: function ( value ) {
                    save( 'capability', value.trim() );
                }
            } );
        }

        return el( wp.blockEditor.InspectorControls, { group: data.panelGroup },
            el( c.PanelBody, { title: 'LoginRoute' },
                props.attributes.url === AVATAR ? null : el( c.SelectControl, {
                    __nextHasNoMarginBottom: true,
                    __next40pxDefaultSize: true,
                    label: __( 'Icon', 'lmscrafter-user-menu-redirects' ),
                    value: saved.icon || '',
                    options: [ { value: '', label: __( 'No icon', 'lmscrafter-user-menu-redirects' ) } ].concat( options( data.icons ) ),
                    onChange: function ( value ) {
                        save( 'icon', value );
                    }
                } ),
                el( c.SelectControl, {
                    __nextHasNoMarginBottom: true,
                    __next40pxDefaultSize: true,
                    label: __( 'Who can see this item', 'lmscrafter-user-menu-redirects' ),
                    value: who,
                    options: options( data.modes ),
                    onChange: function ( value ) {
                        save( 'who', value );
                    }
                } ),
                details
            )
        );
    }

    if ( data ) {
        wp.hooks.addFilter( 'editor.BlockEdit', 'lmsc-rsum/menu-settings', wp.compose.createHigherOrderComponent( function ( BlockEdit ) {
            return function ( props ) {
                return isMenuLink( props.name ) && props.isSelected
                    ? el( wp.element.Fragment, null, el( BlockEdit, props ), el( MenuSettings, props ) )
                    : el( BlockEdit, props );
            };
        }, 'withMenuSettings' ) );
    }

    // Show the chosen icon in front of the label while editing.
    wp.hooks.addFilter( 'editor.BlockListBlock', 'lmsc-rsum/menu-icon', wp.compose.createHigherOrderComponent( function ( BlockListBlock ) {
        return function ( props ) {
            var saved = isMenuLink( props.name ) && props.attributes[ ATTRIBUTE ];
            var svg = saved && props.attributes.url !== AVATAR && icons[ saved.icon ];
            if ( ! svg ) {
                return el( BlockListBlock, props );
            }
            var image = 'url("data:image/svg+xml,' + encodeURIComponent( svg.replace( '<svg', '<svg xmlns="http://www.w3.org/2000/svg"' ) ) + '")';
            var wrapper = props.wrapperProps || {};
            return el( BlockListBlock, Object.assign( {}, props, {
                className: [ props.className, 'lmsc-rsum-has-icon' ].filter( Boolean ).join( ' ' ),
                wrapperProps: Object.assign( {}, wrapper, {
                    style: Object.assign( {}, wrapper.style, { '--lmsc-rsum-icon': image } )
                } )
            } ) );
        };
    }, 'withMenuIcon' ) );

    wp.domReady( function () {
        if ( ! wp.blocks.getBlockType( 'core/navigation-link' ) ) {
            return;
        }

        [
            {
                name: 'login-logout',
                title: __( 'Smart Login / Logout', 'lmscrafter-user-menu-redirects' ),
                description: __( 'Visitors see Log In and members see Log Out.', 'lmscrafter-user-menu-redirects' ),
                label: __( 'Log In | Log Out', 'lmscrafter-user-menu-redirects' ),
                marker: '#rsumloginlogout#',
                icon: 'login'
            },
            {
                name: 'login',
                title: __( 'Login Link', 'lmscrafter-user-menu-redirects' ),
                description: __( 'Opens your login page. Only visitors see it.', 'lmscrafter-user-menu-redirects' ),
                label: __( 'Log In', 'lmscrafter-user-menu-redirects' ),
                marker: '#rsumlogin#',
                icon: 'login'
            },
            {
                name: 'logout',
                title: __( 'Logout Link', 'lmscrafter-user-menu-redirects' ),
                description: __( 'Logs the member out and follows your redirect.', 'lmscrafter-user-menu-redirects' ),
                label: __( 'Log Out', 'lmscrafter-user-menu-redirects' ),
                marker: '#rsumlogout#',
                icon: 'logout'
            },
            {
                name: 'register',
                title: __( 'Register Link', 'lmscrafter-user-menu-redirects' ),
                description: __( 'Opens your registration page. Hidden while registration is closed.', 'lmscrafter-user-menu-redirects' ),
                label: __( 'Register', 'lmscrafter-user-menu-redirects' ),
                marker: '#rsumregister#',
                icon: 'register'
            },
            {
                name: 'profile',
                title: __( 'Profile Link', 'lmscrafter-user-menu-redirects' ),
                description: __( 'Opens the account page chosen under LoginRoute > Settings.', 'lmscrafter-user-menu-redirects' ),
                label: __( 'Profile', 'lmscrafter-user-menu-redirects' ),
                marker: '#rsumprofile#',
                icon: 'user'
            },
            {
                name: 'avatar',
                title: __( 'User Avatar', 'lmscrafter-user-menu-redirects' ),
                description: __( 'Shows the member photo, with the account dropdown if it is turned on.', 'lmscrafter-user-menu-redirects' ),
                label: __( 'User Avatar', 'lmscrafter-user-menu-redirects' ),
                marker: '#rsumavatar#',
                icon: 'user'
            },
            {
                name: 'username',
                title: __( 'Username', 'lmscrafter-user-menu-redirects' ),
                description: __( 'Shows the member name and opens the account page.', 'lmscrafter-user-menu-redirects' ),
                label: __( 'Username', 'lmscrafter-user-menu-redirects' ),
                marker: '#rsumusername#',
                icon: 'user'
            }
        ].forEach( function ( item ) {
            wp.blocks.registerBlockVariation( 'core/navigation-link', {
                name: 'lmsc-rsum-' + item.name,
                title: item.title,
                description: item.description,
                attributes: { label: item.label, url: item.marker, kind: 'custom', type: 'custom' },
                icon: icon( item.icon ),
                scope: [ 'inserter' ],
                isActive: function ( attributes ) {
                    return attributes.url === item.marker;
                }
            } );
        } );
    } );
} )( window.wp );
