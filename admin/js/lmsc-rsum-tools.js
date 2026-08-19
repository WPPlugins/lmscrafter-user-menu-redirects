/*!
 * Tools tab — focused wiring for the v5 Tools card buttons.
 * Replaces the old lmsc-rsum-admin.js + lmsc-rsum-settings.js bundles
 * (~46KB total) which targeted v4 selectors that no longer exist.
 *
 * Buttons wired here:
 *   #rsum-test-redirect-btn   – redirect simulator
 *   #rsum-download-settings   – download JSON (client-side blob)
 *   #rsum-copy-settings       – copy JSON to clipboard
 *   #rsum-import-file         – file → textarea
 *   #rsum-import-settings     – POST import
 *   #rsum-reset-settings      – POST reset (with type-RESET confirmation)
 */
(function ($) {
    'use strict';
    var T = window.lmscRsumTools || {};
    if (!T.ajaxUrl) { return; }

    /* ── Redirect tester ─────────────────────────────────────────── */
    $(document).on('click', '#rsum-test-redirect-btn', function () {
        var $btn      = $(this);
        var username  = ($('#rsum-test-username').val() || '').trim();
        var mode      = $('input[name="rsum-test-mode"]:checked').val() || 'login';
        var $result   = $('#rsum-test-results');

        if (!username) {
            $result.show().html('<div class="notice notice-warning inline" style="margin:0;padding:10px 14px;"><p>' + T.i18n.enterUsername + '</p></div>');
            return;
        }

        var origLabel = $btn.text();
        $btn.prop('disabled', true).text(T.i18n.testing);
        $result.hide().empty();

        $.ajax({
            url: T.ajaxUrl,
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'lmsc_rsum_test_redirect',
                nonce: T.adminNonce,
                username: username,
                mode: mode
            }
        }).done(function (resp) {
            $btn.prop('disabled', false).text(origLabel);
            if (!resp || !resp.success) {
                $result.show().html('<div class="notice notice-error inline" style="margin:0;padding:10px 14px;"><p>' + ((resp && resp.data && resp.data.message) || T.i18n.testError) + '</p></div>');
                return;
            }
            renderTestResult(resp.data);
        }).fail(function () {
            $btn.prop('disabled', false).text(origLabel);
            $result.show().html('<div class="notice notice-error inline" style="margin:0;padding:10px 14px;"><p>' + T.i18n.testError + '</p></div>');
        });
    });

    function renderTestResult(data) {
        var $r = $('#rsum-test-results');
        var html = '<div style="padding:14px;background:#f8fafc;border:1px solid #e5e7eb;border-radius:8px;">';
        if (data.matched) {
            html += '<p style="margin:0 0 6px;font-weight:600;">' + T.i18n.wouldRedirect + ':</p>';
            html += '<p style="margin:0 0 10px;font-family:monospace;font-size:13px;color:#2563eb;word-break:break-all;">' + escapeHtml(data.matched.detail || '') + '</p>';
        }
        html += '<p style="margin:8px 0 4px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:.04em;color:#64748b;">' + T.i18n.evaluationChain + '</p>';
        html += '<ul style="margin:0;padding-left:18px;font-size:13px;line-height:1.6;">';
        (data.steps || []).forEach(function (s) {
            var isMatch = s.status === 'match';
            var isInvalid = s.status === 'invalid';
            var color = isMatch ? '#047857' : (isInvalid ? '#b45309' : '#64748b');
            var weight = (isMatch || isInvalid) ? '600' : '400';
            var prefix = isMatch ? '✓ ' : (isInvalid ? '! ' : '— ');
            html += '<li style="color:' + color + ';font-weight:' + weight + ';">' + prefix + escapeHtml(s.label) + ': ' + escapeHtml(s.detail || '') + '</li>';
        });
        html += '</ul></div>';
        $r.show().html(html);
    }

    /* ── Export / copy ───────────────────────────────────────────── */
    $(document).on('click', '#rsum-download-settings', function () {
        var data = $('#rsum-export-data').val();
        var blob = new Blob([data], { type: 'application/json' });
        var url  = URL.createObjectURL(blob);
        var a    = document.createElement('a');
        a.href     = url;
        a.download = 'lmsc-rsum-settings-' + new Date().toISOString().slice(0, 10) + '.json';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    });

    $(document).on('click', '#rsum-copy-settings', function () {
        var $btn = $(this);
        var orig = $btn.text();
        var text = $('#rsum-export-data').val();
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(function () {
                $btn.text(T.i18n.copied);
                setTimeout(function () { $btn.text(orig); }, 1500);
            });
        } else {
            $('#rsum-export-data').select();
            try { document.execCommand('copy'); $btn.text(T.i18n.copied); }
            catch (e) { /* noop */ }
            setTimeout(function () { $btn.text(orig); }, 1500);
        }
    });

    /* ── Import: file → textarea ─────────────────────────────────── */
    $(document).on('change', '#rsum-import-file', function (e) {
        var file = e.target.files && e.target.files[0];
        if (!file) { return; }
        var reader = new FileReader();
        reader.onload = function (ev) { $('#rsum-import-data').val(ev.target.result); };
        reader.readAsText(file);
    });

    /* ── Import via AJAX ─────────────────────────────────────────── */
    $(document).on('click', '#rsum-import-settings', function () {
        var $btn = $(this);
        var raw  = $('#rsum-import-data').val();
        if (!raw) { return; }

        try { JSON.parse(raw); }
        catch (e) {
            alert(T.i18n.invalidJson);
            return;
        }

        if (!confirm(T.i18n.confirmImport)) { return; }

        var orig = $btn.text();
        $btn.prop('disabled', true).text(T.i18n.importing);
        $.ajax({
            url: T.ajaxUrl,
            type: 'POST',
            data: {
                action: 'lmsc_rsum_import_settings',
                _ajax_nonce: T.importNonce,
                settings: raw
            }
        }).done(function (resp) {
            $btn.prop('disabled', false).text(orig);
            if (resp && resp.success) {
                var successData = resp.data;
                var successMessage = successData && successData.message
                    ? successData.message
                    : (typeof successData === 'string' ? successData : T.i18n.importSuccess);
                alert(successMessage);
                location.reload();
            } else {
                var errorData = resp && resp.data;
                var errorMessage = errorData && errorData.message
                    ? errorData.message
                    : (typeof errorData === 'string' ? errorData : T.i18n.importFailed);
                alert(errorMessage);
            }
        }).fail(function () {
            $btn.prop('disabled', false).text(orig);
            alert(T.i18n.importFailed);
        });
    });

    /* ── Reset via AJAX (type-RESET confirmation) ────────────────── */
    $(document).on('click', '#rsum-reset-settings', function () {
        var $btn = $(this);
        var typed = prompt(T.i18n.confirmReset);
        if (typed !== 'RESET') { return; }
        var orig = $btn.text();
        $btn.prop('disabled', true).text(T.i18n.resetting);
        $.ajax({
            url: T.ajaxUrl,
            type: 'POST',
            data: {
                action: 'lmsc_rsum_reset_settings',
                _ajax_nonce: T.resetNonce
            }
        }).done(function (resp) {
            $btn.prop('disabled', false).text(orig);
            if (resp && resp.success) {
                alert(T.i18n.resetSuccess);
                location.reload();
            } else {
                alert(T.i18n.resetFailed);
            }
        }).fail(function () {
            $btn.prop('disabled', false).text(orig);
            alert(T.i18n.resetFailed);
        });
    });

    function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
})(jQuery);
