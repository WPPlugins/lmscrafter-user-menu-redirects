/*!
 * Menu screen: the live menu preview and the account dropdown editor.
 */
(function () {
    'use strict';

    var form = document.querySelector('form[data-settings]');
    var icons = window.lmscRsumIcons;
    var viewer = 'member';

    function control(key) { return form.elements['lmsc_rsum_options[' + key + ']']; }

    function value(key) {
        var field = control(key);
        return field.type === 'checkbox' ? (field.checked ? '1' : '') : field.value;
    }

    function changed() { form.dispatchEvent(new Event('lra:changed')); update(); }

    /* Avatar preview */
    var ring = form.querySelector('.lmsc-avatar-preview-ring');
    var hexagon = 'polygon(50% 0%, 100% 25%, 100% 75%, 50% 100%, 0% 75%, 0% 25%)';

    function updatePreview() {
        var preview = form.querySelector('.lmsc-avatar-preview-item');
        var image = ring && ring.querySelector('img');
        var dot = form.querySelector('.lmsc-avatar-preview-dot');
        if (!preview || !image) { return; }

        var size = parseInt(value('avatar_size'), 10) || 36;
        var shape = value('avatar_style');
        var border = value('avatar_border_type');
        var width = border === 'none' ? 0 : parseInt(value('avatar_border_width'), 10) || 0;
        var color = border === 'gradient' ? value('avatar_gradient_start') : value('avatar_border_color');
        var radius = { circle: '50%', rounded: '8px' }[shape] || '0';
        var shadows = [];
        if (value('avatar_shadow')) { shadows.push('0 2px 8px rgba(0,0,0,.18)'); }
        if (value('avatar_glow')) { shadows.push('0 0 10px ' + color); }

        ring.parentNode.hidden = !value('avatar_enabled');
        preview.dataset.hover = value('avatar_hover_effect');
        ring.style.cssText = 'padding:' + width + 'px;border-radius:' + radius + ';box-shadow:' + (shape !== 'hexagon' && shadows.join(',') || 'none')
            + ';background:' + (border === 'gradient'
                ? 'linear-gradient(' + value('avatar_gradient_angle') + 'deg,' + value('avatar_gradient_start') + ',' + value('avatar_gradient_end') + ')'
                : value('avatar_border_color'))
            + ';clip-path:' + (shape === 'hexagon' ? hexagon : 'none');
        image.style.cssText = 'width:' + size + 'px;height:' + size + 'px;border-radius:' + radius
            + ';clip-path:' + (shape === 'hexagon' ? hexagon : 'none');

        // A clipped shape also clips its own shadow, so the parent casts it.
        ring.parentNode.style.filter = shape === 'hexagon' && shadows.length ? 'drop-shadow(' + shadows.join(') drop-shadow(') + ')' : '';

        var dotSize = Math.max(8, Math.round(size * 0.22));
        dot.hidden = value('avatar_online_indicator') !== 'dot';
        dot.style.cssText = 'width:' + dotSize + 'px;height:' + dotSize + 'px;background:' + value('avatar_online_color');

        var name = form.querySelector('.lmsc-avatar-preview-name');
        name.hidden = !value('avatar_show_name');
        name.textContent = (value('username_prefix').trim() + ' ' + JSON.parse(name.dataset.names)[value('username_format')]).trim();
        name.style.fontWeight = value('username_font_weight');
        name.style.color = value('username_color');
    }

    var presets = {
        community: { avatar_size: '40', avatar_style: 'circle', avatar_border_type: 'solid', avatar_border_width: '2', avatar_border_color: '#ffffff', avatar_shadow: true, avatar_glow: false, avatar_hover_effect: 'lift', avatar_online_indicator: 'dot', avatar_online_color: '#22c55e' },
        minimal: { avatar_size: '32', avatar_style: 'circle', avatar_border_type: 'none', avatar_shadow: false, avatar_glow: false, avatar_hover_effect: 'none', avatar_online_indicator: 'none' },
        bold: { avatar_size: '48', avatar_style: 'circle', avatar_border_type: 'solid', avatar_border_width: '3', avatar_border_color: '#2563eb', avatar_shadow: true, avatar_glow: false, avatar_hover_effect: 'scale', avatar_online_indicator: 'none' },
        gradient: { avatar_size: '40', avatar_style: 'circle', avatar_border_type: 'gradient', avatar_border_width: '2', avatar_gradient_start: '#3b82f6', avatar_gradient_end: '#06b6d4', avatar_gradient_angle: '135', avatar_shadow: true, avatar_glow: false, avatar_hover_effect: 'lift', avatar_online_indicator: 'none' },
        hex: { avatar_size: '48', avatar_style: 'hexagon', avatar_border_type: 'gradient', avatar_border_width: '2', avatar_gradient_start: '#10b981', avatar_gradient_end: '#2563eb', avatar_gradient_angle: '90', avatar_shadow: false, avatar_glow: false, avatar_hover_effect: 'scale', avatar_online_indicator: 'none' }
    };
    var presetSelect = document.getElementById('lmsc-avatar-preset');
    presetSelect.addEventListener('change', function () {
        var preset = presets[presetSelect.value] || {};
        Object.keys(preset).forEach(function (key) {
            var field = control(key);
            if (field.type === 'checkbox') { field.checked = preset[key]; } else { field.value = preset[key]; }
        });
    });

    /* Account dropdown editor */
    var rows = form.querySelector('[data-dropdown-rows]');
    var nextIndex = rows.children.length;

    form.querySelector('[data-dropdown-add]').addEventListener('click', function () {
        var holder = document.createElement('ol');
        holder.innerHTML = document.getElementById('lmsc-dropdown-row').innerHTML.replace(/__index__/g, String(nextIndex++));
        var row = holder.firstElementChild;
        rows.appendChild(row);
        row.querySelector('input[type="text"]').focus();
        changed();
    });

    rows.addEventListener('click', function (event) {
        var row = event.target.closest('[data-dropdown-row]');
        if (event.target.closest('[data-dropdown-remove]')) {
            row.remove();
            changed();
        } else if (event.target.closest('[data-dropdown-up]') && row.previousElementSibling) {
            rows.insertBefore(row, row.previousElementSibling);
            // PHP reads rows in document order, so names do not need renumbering.
            event.target.closest('[data-dropdown-up]').focus();
            changed();
        }
    });

    rows.addEventListener('change', function (event) {
        if (event.target.matches('[data-dropdown-type]')) {
            event.target.closest('[data-dropdown-row]').querySelector('[data-dropdown-url]').hidden = event.target.value !== 'custom';
        }
    });

    /* Preview of the dropdown, and what visitors see instead */
    var dropdown = form.querySelector('[data-menu-dropdown]');

    function updateDropdown() {
        var list = dropdown.querySelector('ul');
        dropdown.hidden = viewer !== 'member' || !value('dropdown_menu_enabled') || !value('avatar_enabled');
        list.replaceChildren.apply(list, Array.prototype.map.call(rows.children, function (row) {
            var item = document.createElement('li');
            // Icons are our own drawings, never text from the form.
            item.innerHTML = icons[row.querySelector('[data-dropdown-icon]').value] || '';
            item.appendChild(document.createTextNode(row.querySelector('[data-dropdown-label]').value));
            return item;
        }));
        form.querySelectorAll('[data-viewer-only]').forEach(function (element) { element.hidden = element.dataset.viewerOnly !== viewer; });
    }

    form.querySelectorAll('[data-viewer]').forEach(function (button) {
        button.addEventListener('click', function () {
            viewer = button.dataset.viewer;
            form.querySelectorAll('[data-viewer]').forEach(function (other) { other.setAttribute('aria-pressed', other === button ? 'true' : 'false'); });
            updateDropdown();
        });
    });

    function update() {
        updatePreview();
        updateDropdown();
    }
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    update();
}());
