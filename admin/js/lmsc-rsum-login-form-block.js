/**
 * Login Form block. The option list comes from PHP, so the block, the
 * Elementor widget, and the designer always offer the same choices.
 */
(function (wp, data) {
    'use strict';

    var el = wp.element.createElement;
    var __ = wp.i18n.__;
    var components = wp.components;
    var editor = wp.blockEditor;
    var domain = 'lmscrafter-user-menu-redirects';

    function uses(field, design) {
        return (!field.designs || field.designs.indexOf(design) !== -1) && (!field.not_designs || field.not_designs.indexOf(design) === -1);
    }

    function MediaControl(props) {
        return el('div', { className: 'components-base-control' },
            el('span', { style: { display: 'block', marginBottom: '8px', fontWeight: 500 } }, props.label),
            el(editor.MediaUploadCheck, null,
                el(editor.MediaUpload, {
                    allowedTypes: ['image'],
                    value: Number(props.value) || undefined,
                    onSelect: function (media) { props.onChange(String(media.id)); },
                    render: function (upload) {
                        return el('div', { style: { display: 'flex', gap: '8px' } },
                            el(components.Button, { variant: 'secondary', onClick: upload.open }, props.value ? __('Change image', domain) : __('Choose image', domain)),
                            props.value ? el(components.Button, { variant: 'tertiary', isDestructive: true, onClick: function () { props.onChange(''); } }, __('Remove', domain)) : null
                        );
                    }
                })
            ),
            el('p', { style: { marginTop: '8px', fontSize: '12px', color: '#757575' } }, props.help)
        );
    }

    function control(key, field, value, set) {
        var common = {
            key: key,
            label: field.label,
            help: field.help,
            onChange: function (next) { set(key, next); },
            __nextHasNoMarginBottom: true,
            __next40pxDefaultSize: true
        };
        function make(type, extra) { return el(type, Object.assign({}, common, extra)); }

        switch (field.type) {
            case 'toggle':
                return make(components.ToggleControl, { checked: !!value });
            case 'number':
                return make(components.RangeControl, { value: value, min: field.min, max: field.max, allowReset: true });
            case 'select':
                return make(components.SelectControl, {
                    value: value,
                    options: Object.keys(field.options).map(function (option) { return { value: option, label: field.options[option] }; })
                });
            case 'image':
                return make(MediaControl, { value: value });
            default:
                return make(components.TextControl, { value: value, type: 'url' === field.type ? 'url' : 'text' });
        }
    }

    function Edit(props) {
        var own = props.attributes;
        var design = own.design || data.design;
        var inherited = data.inherited[design];

        /** A value equal to the saved design is not stored, so it keeps following it. */
        function set(key, value) {
            var next = {};
            next[key] = value === undefined || ('design' === key ? value === data.design : value === inherited[key]) ? undefined : value;
            props.setAttributes(next);
        }

        function pick(test) {
            return Object.keys(data.fields).filter(function (key) {
                var field = data.fields[key];
                return uses(field, design) && (!field.needs || valueOf(field.needs)) && test(field);
            });
        }

        function valueOf(key) { return own[key] === undefined ? inherited[key] : own[key]; }

        function controls(keys) {
            return keys.map(function (key) { return control(key, data.fields[key], valueOf(key), set); });
        }

        function panel(title, keys, open) {
            return keys.length ? el(components.PanelBody, { key: title, title: title, initialOpen: !!open }, controls(keys)) : null;
        }

        var changed = Object.keys(data.fields).filter(function (key) { return own[key] !== undefined; });

        return el(wp.element.Fragment, null,
            el(editor.InspectorControls, null,
                el(components.PanelBody, { title: __('Design', domain), initialOpen: true },
                    controls(['design']),
                    controls(pick(function (field) { return 'style' === field.group && ('image' === field.type || field.options && !field.more); })),
                    changed.length ? el(components.Button, {
                        variant: 'secondary',
                        onClick: function () {
                            var reset = {};
                            changed.forEach(function (key) { reset[key] = undefined; });
                            props.setAttributes(reset);
                        }
                    }, __('Use my saved design', domain)) : null,
                    data.designer ? el('p', { style: { marginTop: '12px' } }, el(components.ExternalLink, { href: data.designer }, __('Edit the saved design', domain))) : null
                ),
                panel(__('Words', domain), pick(function (field) { return 'words' === field.group; })),
                el(editor.PanelColorSettings, {
                    title: __('Colors', domain),
                    initialOpen: false,
                    colorSettings: pick(function (field) { return 'color' === field.type; }).map(function (key) {
                        return { label: data.fields[key].label, value: valueOf(key), onChange: function (value) { set(key, value); } };
                    })
                }),
                panel(__('Sizes and positions', domain), pick(function (field) { return 'style' === field.group && ('number' === field.type || field.options && field.more); })),
                panel(__('Options', domain), pick(function (field) { return 'options' === field.group; }))
            ),
            el('div', editor.useBlockProps(),
                el(wp.serverSideRender, { block: 'loginroute/login-form', attributes: own, httpMethod: 'POST' })
            )
        );
    }

    wp.blocks.registerBlockType('loginroute/login-form', {
        icon: el('svg', { viewBox: '0 0 24 24' },
            el('path', { fillRule: 'evenodd', d: 'M5 3.5h14A1.5 1.5 0 0 1 20.5 5v14a1.5 1.5 0 0 1-1.5 1.5H5A1.5 1.5 0 0 1 3.5 19V5A1.5 1.5 0 0 1 5 3.5zM5 5v14h14V5H5zm2 2.5h10v3H7v-3zm0 4.5h10v1.5H7V12zm0 3h6v2H7v-2z' })
        ),
        edit: Edit,
        save: function () { return null; }
    });
}(window.wp, window.lmscRsumLoginFormBlock));
