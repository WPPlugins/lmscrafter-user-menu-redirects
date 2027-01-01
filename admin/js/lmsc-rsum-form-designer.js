/*!
 * Login form screen: every change goes to the server, which sends back the
 * real form. The preview therefore always shows what visitors will see.
 */
(function (LR) {
    'use strict';

    var D = window.lmscRsumDesigner;
    var root = document.getElementById('lmsc-designer');
    var frame = root.querySelector('iframe');
    var designs = document.getElementById('lmsc-form-design');
    var status = root.querySelector('[data-status]');
    var own = Object.assign({}, D.own);  // Only what differs from the design.
    var settings = {};                   // Every value of the form on screen.
    var html = '';
    var unsaved = false;
    var timer;
    var request;

    // A brand color, logo, and picture move along to another design. Other colors and sizes belong to a design.
    var KEPT = ['accent', 'logo', 'logo_width', 'image'];

    function design() { return own.design || 'card'; }

    function uses(field) {
        return (!field.designs || field.designs.indexOf(design()) !== -1)
            && (!field.not_designs || field.not_designs.indexOf(design()) === -1);
    }

    /* Preview */
    function send() {
        if (html) { frame.contentWindow.postMessage({ loginroute: html }, new URL(frame.src).origin); }
    }

    function refresh() {
        clearTimeout(timer);
        timer = setTimeout(function () {
            if (request) { request.abort(); }
            request = LR.post('lmsc_rsum_form_preview', { nonce: D.nonce, design: JSON.stringify(own) }, function (data) {
                settings = data.settings;
                html = data.html;
                show();
                send();
            }, function (message) { LR.notice(root.querySelector('.lra-designer-panel'), message); });
        }, 200);
    }

    window.addEventListener('message', function (event) {
        if (event.source !== frame.contentWindow || !event.data || event.data.loginroute !== 'height') { return; }
        frame.style.height = Math.max(420, event.data.height) + 'px';
    });
    frame.addEventListener('load', send);

    /* Controls */
    var controls = Array.prototype.slice.call(root.querySelectorAll('[data-option]'));

    /** Show the current value of every control, except the one being typed in. */
    function show() {
        designs.value = design();
        root.querySelector('[data-design-text]').textContent = designs.selectedOptions[0].dataset.text;
        controls.forEach(function (box) {
            var key = box.dataset.option;
            var field = D.fields[key];
            var value = settings[key];
            box.hidden = !uses(field) || Boolean(field.needs && !settings[field.needs]);
            if (box.contains(document.activeElement) && document.activeElement.matches('input[type="text"], input[type="color"]')) { return; }
            if (field.type === 'image') {
                box.querySelector('[data-remove]').hidden = !value;
                return;
            }
            var input = box.querySelector('select, input:not([data-hex])');
            if (field.type === 'toggle') {
                input.checked = Boolean(value);
            } else if (field.type === 'color') {
                box.querySelector('[data-hex]').value = value;
                input.value = value;
            } else {
                input.value = value;
            }
            if (field.type === 'number') { box.querySelector('output').textContent = value + ' ' + field.unit; }
        });
    }

    function changed() {
        unsaved = true;
        status.textContent = D.i18n.unsaved;
        refresh();
    }

    function set(key, value) {
        if (value === D.defaults[design()][key]) { delete own[key]; } else { own[key] = value; }
        changed();
    }

    controls.forEach(function (box) {
        var key = box.dataset.option;
        var field = D.fields[key];
        if (field.type === 'image') {
            box.querySelector('[data-choose]').addEventListener('click', function () {
                var media = wp.media({ title: D.i18n.picture, button: { text: D.i18n.usePicture }, library: { type: 'image' }, multiple: false });
                media.on('select', function () { set(key, String(media.state().get('selection').first().id)); });
                media.open();
            });
            box.querySelector('[data-remove]').addEventListener('click', function () { set(key, ''); });
            return;
        }
        box.addEventListener('input', function (event) {
            var input = event.target;
            if (field.type === 'toggle') { set(key, input.checked); return; }
            if (field.type === 'number') {
                box.querySelector('output').textContent = input.value + ' ' + field.unit;
                set(key, Number(input.value));
                return;
            }
            if (field.type === 'color') {
                var code = input.matches('[data-hex]') && input.value[0] !== '#' ? '#' + input.value : input.value;
                if (!/^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test(code)) { return; }
                if (input.matches('[data-hex]')) { box.querySelector('[type="color"]').value = code; } else { box.querySelector('[data-hex]').value = code; }
                set(key, code.toLowerCase());
                return;
            }
            set(key, input.value);
        });
    });

    function chooseDesign(name) {
        Object.keys(own).forEach(function (key) {
            if (D.fields[key].group === 'style' && KEPT.indexOf(key) === -1) { delete own[key]; }
        });
        own.design = name;
        designs.value = name;
        changed();
    }
    designs.addEventListener('change', function () { chooseDesign(designs.value); });
    root.querySelectorAll('[data-step]').forEach(function (button) {
        button.addEventListener('click', function () {
            var total = designs.options.length;
            chooseDesign(designs.options[(designs.selectedIndex + Number(button.dataset.step) + total) % total].value);
        });
    });

    /* Computer or phone */
    root.querySelectorAll('[data-screen]').forEach(function (button) {
        button.addEventListener('click', function () {
            root.querySelectorAll('[data-screen]').forEach(function (other) { other.setAttribute('aria-pressed', other === button ? 'true' : 'false'); });
            root.querySelector('.lra-designer-stage').classList.toggle('is-phone', button.dataset.screen === 'phone');
        });
    });

    /* Save, reset, and the login page */
    root.querySelector('[data-save]').addEventListener('click', function () {
        var button = this;
        button.disabled = true;
        unsaved = false;
        status.textContent = D.i18n.saving;
        LR.post('lmsc_rsum_form_save', { nonce: D.nonce, design: JSON.stringify(own) }, function () {
            status.textContent = D.i18n.saved;
        }, function (message) {
            unsaved = true;
            status.textContent = '';
            LR.notice(root.querySelector('.lra-designer-panel'), message);
        }).always(function () { button.disabled = false; });
    });

    root.querySelector('[data-reset]').addEventListener('click', function () {
        LR.ask({ title: D.i18n.resetTitle, message: D.i18n.resetText, confirm: D.i18n.reset, danger: false }).then(function (confirmed) {
            if (!confirmed) { return; }
            own = { design: design() };
            changed();
        });
    });

    var create = document.querySelector('[data-create-page]');
    if (create) {
        create.addEventListener('click', function () {
            var question = D.loginUrl ? LR.ask({
                title: D.i18n.replaceTitle,
                message: D.i18n.replaceText.replace('%s', D.loginUrl),
                confirm: D.i18n.replace,
                danger: false
            }) : Promise.resolve(true);
            question.then(function (confirmed) {
                if (!confirmed) { return; }
                var label = create.textContent;
                create.disabled = true;
                create.textContent = D.i18n.creating;
                LR.post('lmsc_rsum_form_page', { nonce: D.nonce, design: JSON.stringify(own) }, function () {
                    unsaved = false;
                    window.location.reload();
                }, function (message) {
                    create.disabled = false;
                    create.textContent = label;
                    LR.notice(create.closest('.lra-card'), message);
                });
            });
        });
    }

    window.addEventListener('beforeunload', function (event) {
        if (unsaved) { event.preventDefault(); }
    });

    refresh();
}(window.LoginRoute));
