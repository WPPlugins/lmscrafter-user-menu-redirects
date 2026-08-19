<?php
/**
 * Partial extracted from class-lmsc-rsum-settings.php in Phase 2 (v4.0.2).
 *
 * Loaded via `require` from within an instance method of LMSC_RSUM_Settings,
 * so `$this`, `$this->options`, and helper methods are in scope.
 *
 * Content is byte-identical to the v4.0.1 method body — no behaviour change.
 *
 * @package LMSCRSUMRedirection
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// This view is required from a class method; its variables are method-local.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>
        <div class="rsum-section-grid">

            <!-- Stats Cards Row -->
            <div class="rsum-card" style="grid-column: 1 / -1;">
                <div class="rsum-card-header">
                    <div class="icon-wrapper" style="background: linear-gradient(135deg, #6366f1, #8b5cf6);">
                        <span class="dashicons dashicons-list-view"></span>
                    </div>
                    <div>
                        <h3><?php esc_html_e( 'Redirect Activity Log', 'lmscrafter-user-menu-redirects' ); ?></h3>
                        <p><?php esc_html_e( 'Live log of every redirect rule that fires. Entries older than 30 days are auto-pruned.', 'lmscrafter-user-menu-redirects' ); ?></p>
                    </div>
                </div>
                <div class="rsum-card-body">
                    <div id="rsum-log-stats" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 12px; margin-bottom: 20px;">
                        <div style="text-align: center; padding: 16px; background: #f0fdf4; border-radius: 10px; border: 1px solid #bbf7d0;">
                            <div id="rsum-stat-total" style="font-size: 24px; font-weight: 700; color: #16a34a;">—</div>
                            <div style="font-size: 12px; color: #4ade80; font-weight: 600; text-transform: uppercase;"><?php esc_html_e( 'Total', 'lmscrafter-user-menu-redirects' ); ?></div>
                        </div>
                        <div style="text-align: center; padding: 16px; background: #eff6ff; border-radius: 10px; border: 1px solid #bfdbfe;">
                            <div id="rsum-stat-logins" style="font-size: 24px; font-weight: 700; color: #2563eb;">—</div>
                            <div style="font-size: 12px; color: #60a5fa; font-weight: 600; text-transform: uppercase;"><?php esc_html_e( 'Logins Today', 'lmscrafter-user-menu-redirects' ); ?></div>
                        </div>
                        <div style="text-align: center; padding: 16px; background: #fef3c7; border-radius: 10px; border: 1px solid #fde68a;">
                            <div id="rsum-stat-logouts" style="font-size: 24px; font-weight: 700; color: #d97706;">—</div>
                            <div style="font-size: 12px; color: #fbbf24; font-weight: 600; text-transform: uppercase;"><?php esc_html_e( 'Logouts Today', 'lmscrafter-user-menu-redirects' ); ?></div>
                        </div>
                        <div style="text-align: center; padding: 16px; background: #faf5ff; border-radius: 10px; border: 1px solid #e9d5ff;">
                            <div id="rsum-stat-users7d" style="font-size: 24px; font-weight: 700; color: #7c3aed;">—</div>
                            <div style="font-size: 12px; color: #a78bfa; font-weight: 600; text-transform: uppercase;"><?php esc_html_e( 'Users (7d)', 'lmscrafter-user-menu-redirects' ); ?></div>
                        </div>
                        <div style="text-align: center; padding: 16px; background: #fff1f2; border-radius: 10px; border: 1px solid #fecdd3;">
                            <div id="rsum-stat-toprule" style="font-size: 14px; font-weight: 700; color: #e11d48; word-break: break-all;">—</div>
                            <div style="font-size: 12px; color: #fb7185; font-weight: 600; text-transform: uppercase;"><?php esc_html_e( 'Top Rule', 'lmscrafter-user-menu-redirects' ); ?></div>
                        </div>
                    </div>

                    <!-- Filters -->
                    <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; margin-bottom: 16px; padding: 16px; background: #f8fafc; border-radius: 8px; border: 1px solid #e2e8f0;">
                        <div style="flex: 1; min-width: 120px;">
                            <label style="display: block; font-size: 11px; font-weight: 600; color: #64748b; margin-bottom: 4px; text-transform: uppercase;"><?php esc_html_e( 'Type', 'lmscrafter-user-menu-redirects' ); ?></label>
                            <select id="rsum-log-filter-type" style="width: 100%;">
                                <option value=""><?php esc_html_e( 'All', 'lmscrafter-user-menu-redirects' ); ?></option>
                                <option value="login"><?php esc_html_e( 'Login', 'lmscrafter-user-menu-redirects' ); ?></option>
                                <option value="logout"><?php esc_html_e( 'Logout', 'lmscrafter-user-menu-redirects' ); ?></option>
                            </select>
                        </div>
                        <div style="flex: 2; min-width: 160px;">
                            <label style="display: block; font-size: 11px; font-weight: 600; color: #64748b; margin-bottom: 4px; text-transform: uppercase;"><?php esc_html_e( 'Search', 'lmscrafter-user-menu-redirects' ); ?></label>
                            <input type="text" id="rsum-log-filter-search" placeholder="<?php esc_attr_e( 'Username, rule, or URL...', 'lmscrafter-user-menu-redirects' ); ?>" style="width: 100%;">
                        </div>
                        <div style="min-width: 140px;">
                            <label style="display: block; font-size: 11px; font-weight: 600; color: #64748b; margin-bottom: 4px; text-transform: uppercase;"><?php esc_html_e( 'From', 'lmscrafter-user-menu-redirects' ); ?></label>
                            <input type="date" id="rsum-log-filter-from" style="width: 100%;">
                        </div>
                        <div style="min-width: 140px;">
                            <label style="display: block; font-size: 11px; font-weight: 600; color: #64748b; margin-bottom: 4px; text-transform: uppercase;"><?php esc_html_e( 'To', 'lmscrafter-user-menu-redirects' ); ?></label>
                            <input type="date" id="rsum-log-filter-to" style="width: 100%;">
                        </div>
                        <div>
                            <button type="button" id="rsum-log-filter-btn" class="button button-primary" style="height: 38px; display: inline-flex; align-items: center; gap: 4px;">
                                <span class="dashicons dashicons-search" style="font-size: 14px; width: 14px; height: 14px;"></span>
                                <?php esc_html_e( 'Filter', 'lmscrafter-user-menu-redirects' ); ?>
                            </button>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div style="display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 16px;">
                        <button type="button" id="rsum-log-export-btn" class="button" style="display: inline-flex; align-items: center; gap: 4px;">
                            <span class="dashicons dashicons-download" style="font-size: 16px; width: 16px; height: 16px;"></span>
                            <?php esc_html_e( 'Export CSV', 'lmscrafter-user-menu-redirects' ); ?>
                        </button>
                        <button type="button" id="rsum-log-clear-btn" class="button" style="display: inline-flex; align-items: center; gap: 4px; color: #dc2626;">
                            <span class="dashicons dashicons-trash" style="font-size: 16px; width: 16px; height: 16px;"></span>
                            <?php esc_html_e( 'Clear All', 'lmscrafter-user-menu-redirects' ); ?>
                        </button>
                        <button type="button" id="rsum-log-refresh-btn" class="button" style="display: inline-flex; align-items: center; gap: 4px;">
                            <span class="dashicons dashicons-update" style="font-size: 16px; width: 16px; height: 16px;"></span>
                            <?php esc_html_e( 'Refresh', 'lmscrafter-user-menu-redirects' ); ?>
                        </button>
                    </div>

                    <!-- Log Table -->
                    <div id="rsum-log-table-wrap" style="overflow-x: auto;">
                        <table class="wp-list-table widefat fixed striped" style="min-width: 700px;">
                            <thead>
                                <tr>
                                    <th style="width: 140px;"><?php esc_html_e( 'Date/Time', 'lmscrafter-user-menu-redirects' ); ?></th>
                                    <th style="width: 100px;"><?php esc_html_e( 'User', 'lmscrafter-user-menu-redirects' ); ?></th>
                                    <th style="width: 70px;"><?php esc_html_e( 'Type', 'lmscrafter-user-menu-redirects' ); ?></th>
                                    <th style="width: 120px;"><?php esc_html_e( 'Rule', 'lmscrafter-user-menu-redirects' ); ?></th>
                                    <th><?php esc_html_e( 'Detail', 'lmscrafter-user-menu-redirects' ); ?></th>
                                    <th><?php esc_html_e( 'Destination', 'lmscrafter-user-menu-redirects' ); ?></th>
                                </tr>
                            </thead>
                            <tbody id="rsum-log-tbody">
                                <tr>
                                    <td colspan="6" style="text-align: center; padding: 40px; color: #94a3b8;">
                                        <span class="spinner is-active" style="float: none;"></span>
                                        <?php esc_html_e( 'Loading log entries...', 'lmscrafter-user-menu-redirects' ); ?>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div id="rsum-log-pagination" style="display: flex; justify-content: space-between; align-items: center; margin-top: 12px;">
                        <span id="rsum-log-showing" style="font-size: 13px; color: #64748b;"></span>
                        <div id="rsum-log-pages" style="display: flex; gap: 4px;"></div>
                    </div>
                </div>
            </div>
        </div>

        <script type="text/javascript">
        (function($) {
            'use strict';

            var currentPage = 1;

            function loadLog(page) {
                currentPage = page || 1;
                var $tbody = $('#rsum-log-tbody');

                $tbody.html('<tr><td colspan="6" style="text-align:center;padding:40px;color:#94a3b8;"><span class="spinner is-active" style="float:none;"></span> <?php echo esc_js( __( 'Loading...', 'lmscrafter-user-menu-redirects' ) ); ?></td></tr>');

                $.post(ajaxurl, {
                    action: 'lmsc_rsum_get_redirect_log',
                    nonce: '<?php echo esc_js( wp_create_nonce( 'lmsc_rsum_admin_nonce' ) ); ?>',
                    log_page: currentPage,
                    redirect_type: $('#rsum-log-filter-type').val(),
                    search: $('#rsum-log-filter-search').val(),
                    date_from: $('#rsum-log-filter-from').val(),
                    date_to: $('#rsum-log-filter-to').val()
                }, function(res) {
                    if (!res.success || !res.data.items.length) {
                        $tbody.html('<tr><td colspan="6" style="text-align:center;padding:40px;color:#94a3b8;"><?php echo esc_js( __( 'No redirect events found. Events will appear here after users log in or out.', 'lmscrafter-user-menu-redirects' ) ); ?></td></tr>');
                        $('#rsum-log-showing').text('');
                        $('#rsum-log-pages').html('');

                        // Update stats even if empty
                        if (res.data && res.data.stats) updateStats(res.data.stats);
                        return;
                    }

                    var html = '';
                    $.each(res.data.items, function(i, e) {
                        var typeBadge = e.redirect_type === 'login'
                            ? '<span style="background:#dbeafe;color:#1d4ed8;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:600;">' + e.redirect_type + '</span>'
                            : '<span style="background:#fef3c7;color:#92400e;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:600;">' + e.redirect_type + '</span>';

                        var ruleLabel = e.rule_type.replace(/_/g, ' ');
                        ruleLabel = ruleLabel.charAt(0).toUpperCase() + ruleLabel.slice(1);

                        html += '<tr>';
                        html += '<td style="font-size:12px;color:#475569;">' + e.created_at + '</td>';
                        html += '<td><strong>' + $('<span>').text(e.username).html() + '</strong></td>';
                        html += '<td>' + typeBadge + '</td>';
                        html += '<td><span style="background:#f1f5f9;padding:2px 8px;border-radius:4px;font-size:12px;font-weight:500;">' + $('<span>').text(ruleLabel).html() + '</span></td>';
                        html += '<td style="font-size:12px;color:#64748b;">' + $('<span>').text(e.rule_detail).html() + '</td>';
                        html += '<td style="font-size:12px;"><a href="' + $('<span>').text(e.destination_url).html() + '" target="_blank" style="word-break:break-all;">' + $('<span>').text(e.destination_url).html() + '</a></td>';
                        html += '</tr>';
                    });
                    $tbody.html(html);

                    // Pagination
                    var total = res.data.total;
                    var pages = res.data.pages;
                    var start = ((currentPage - 1) * 20) + 1;
                    var end = Math.min(currentPage * 20, total);
                    $('#rsum-log-showing').text(start + '–' + end + ' of ' + total + ' entries');

                    var phtml = '';
                    if (pages > 1) {
                        if (currentPage > 1) phtml += '<button type="button" class="button rsum-log-page" data-page="' + (currentPage-1) + '">‹</button>';
                        for (var p = 1; p <= Math.min(pages, 7); p++) {
                            phtml += '<button type="button" class="button rsum-log-page' + (p === currentPage ? ' button-primary' : '') + '" data-page="' + p + '">' + p + '</button>';
                        }
                        if (pages > 7) phtml += '<span style="padding:0 4px;">...</span><button type="button" class="button rsum-log-page" data-page="' + pages + '">' + pages + '</button>';
                        if (currentPage < pages) phtml += '<button type="button" class="button rsum-log-page" data-page="' + (currentPage+1) + '">›</button>';
                    }
                    $('#rsum-log-pages').html(phtml);

                    if (res.data.stats) updateStats(res.data.stats);
                });
            }

            function updateStats(s) {
                $('#rsum-stat-total').text(s.total_entries);
                $('#rsum-stat-logins').text(s.logins_today);
                $('#rsum-stat-logouts').text(s.logouts_today);
                $('#rsum-stat-users7d').text(s.unique_users_7d);
                var rule = s.top_rule.replace(/_/g, ' ');
                $('#rsum-stat-toprule').text(rule.charAt(0).toUpperCase() + rule.slice(1));
            }

            // Event handlers
            $(document).on('click', '.rsum-log-page', function() {
                loadLog(parseInt($(this).data('page')));
            });

            $('#rsum-log-filter-btn, #rsum-log-refresh-btn').on('click', function() {
                loadLog(1);
            });

            $('#rsum-log-clear-btn').on('click', function() {
                if (!confirm('<?php echo esc_js( __( 'Are you sure you want to clear the entire redirect log?', 'lmscrafter-user-menu-redirects' ) ); ?>')) return;
                $.post(ajaxurl, {
                    action: 'lmsc_rsum_clear_redirect_log',
                    nonce: '<?php echo esc_js( wp_create_nonce( 'lmsc_rsum_admin_nonce' ) ); ?>'
                }, function(res) {
                    if (res.success) loadLog(1);
                });
            });

            $('#rsum-log-export-btn').on('click', function() {
                $.post(ajaxurl, {
                    action: 'lmsc_rsum_export_redirect_log',
                    nonce: '<?php echo esc_js( wp_create_nonce( 'lmsc_rsum_admin_nonce' ) ); ?>',
                    redirect_type: $('#rsum-log-filter-type').val(),
                    date_from: $('#rsum-log-filter-from').val(),
                    date_to: $('#rsum-log-filter-to').val()
                }, function(res) {
                    if (res.success) {
                        var blob = new Blob([res.data.csv], {type: 'text/csv'});
                        var a = document.createElement('a');
                        a.href = URL.createObjectURL(blob);
                        a.download = 'redirect-log-' + new Date().toISOString().slice(0,10) + '.csv';
                        a.click();
                    }
                });
            });

            // Initial load
            loadLog(1);

        })(jQuery);
        </script>
        <?php
