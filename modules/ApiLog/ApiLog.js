// ApiLog — Migrasi ke DataTables 1.10.19
// Pola standar: IIFE + MyApp.module, .off('ns').on('ns'), MyApp.ajax, MyApp.$me(), //# sourceURL=
(function () {
    // Wait for DataTableHelper and DTRender to be ready
    function waitForDependencies(callback) {
        if (window.DataTableHelper && window.DTRender) {
            callback();
        } else {
            setTimeout(function() { waitForDependencies(callback); }, 50);
        }
    }

    waitForDependencies(function() {
        MyApp.renderMainTpl();
        MyApp.loadModuleCss('style.css');

        var $panel = MyApp.$me();
        var $table = $panel.find('.table-api-log-list');
        var dtTable = null;

    function esc(value) {
        return $('<div>').text(value == null ? '' : value).html();
    }

    function statusBadge(item) {
        var code = parseInt(item.http_status, 10);
        var color = code >= 200 && code < 300 ? 'success' : 'danger';
        return '<span class="badge bg-label-' + color + '">' + esc(item.http_status || '-') + '</span>';
    }

    function loadSummary() {
        MyApp.ajax(['log', 'summary']).done(function (resp) {
            var row = resp.result || {};
            $panel.find('.total-request').text(row.total_request || 0);
            $panel.find('.total-success').text(row.total_success || 0);
            $panel.find('.total-error').text(row.total_error || 0);
            $panel.find('.avg-duration').text(row.avg_duration || 0);
        });
    }

    function reloadTable() {
        loadSummary();
        if (dtTable) dtTable.ajax.reload();
    }

    function initDataTable() {
        if (dtTable) {
            dtTable.destroy();
        }

        dtTable = DataTableHelper.init($table, {
            processing: true,
            serverSide: false,
            paging: true,
            ordering: true,
            searching: true,
            info: true,
            ajax: {
                url: 'service.php',
                type: 'POST',
                data: function (d) {
                    d.Module = MyApp.curMod;
                    d.option = 'log';
                    d.action = 'list';
                },
                dataSrc: function (resp) {
                    return resp.result || [];
                },
                error: function () {
                    showToast('Error koneksi server', 'danger');
                    return [];
                }
            },
            columns: [
                {
                    title: 'Waktu / Client',
                    width: '180px',
                    render: function (data, type, row) {
                        if (type !== 'display') return row.created_at;
                        return '<div class="fw-semibold">' + esc(row.created_at || '-') + '</div>' +
                            '<div class="text-muted small">' + esc(row.client_name || 'Public/Unknown') + '</div>';
                    }
                },
                {
                    title: 'Endpoint',
                    width: '250px',
                    render: function (data, type, row) {
                        if (type !== 'display') return row.route;
                        return '<div class="d-flex align-items-center gap-2 mb-1"><span class="badge bg-label-secondary">' + esc(row.http_method || '-') + '</span><code>/' + esc(row.route || '-') + '</code></div>' +
                            '<div class="text-muted small">IP: ' + esc(row.ip_address || '-') + '</div>';
                    }
                },
                {
                    title: 'Status',
                    width: '100px',
                    className: 'text-center',
                    render: function (data, type, row) {
                        if (type !== 'display') return row.http_status;
                        return statusBadge(row) + '<div class="text-muted small">' + esc(row.response_status || '-') + '</div>';
                    }
                },
                {
                    title: 'Durasi',
                    width: '80px',
                    className: 'text-center',
                    render: function (data, type, row) {
                        if (type !== 'display') return row.duration_ms;
                        return '<span class="fw-semibold">' + esc(row.duration_ms || 0) + '</span><div class="text-muted small">ms</div>';
                    }
                },
                {
                    title: 'User Agent',
                    width: '220px',
                    render: function (data, type, row) {
                        if (type !== 'display') return row.user_agent;
                        return '<div class="ua-text">' + esc(row.user_agent || '-') + '</div>';
                    }
                }
            ],
            drawCallback: function () {
                if ($.fn.tooltip) {
                    $panel.find('[data-bs-toggle="tooltip"]').each(function () {
                        new bootstrap.Tooltip(this);
                    });
                }
            },
            initComplete: function () {
                var $searchInput = $panel.find('.search-log');
                if ($searchInput.length) {
                    $searchInput.off('input.apilog').on('input.apilog', debounce(function () {
                        dtTable.search($(this).val()).draw();
                    }, 300));
                }
            }
        });
    }

    // Event binding (namespaced)
    $panel.off('click.apilog')
        .on('click.apilog', '.refresh-log', reloadTable);

    // Toast Notification
    function showToast(message, type) {
        var bgClass = {
            success: 'bg-success',
            danger: 'bg-danger',
            warning: 'bg-warning',
            info: 'bg-info'
        }[type] || 'bg-info';

        var iconMap = {
            success: 'bx-check-circle',
            danger: 'bx-x-circle',
            warning: 'bx-error-circle',
            info: 'bx-info-circle'
        }[type] || 'bx-info-circle';

        var toastHtml = '<div class="toast align-items-center text-white ' + bgClass + ' border-0" role="alert" aria-live="assertive" aria-atomic="true">' +
            '<div class="d-flex">' +
            '<div class="toast-body"><i class="bx ' + iconMap + ' me-2"></i>' + message + '</div>' +
            '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>' +
            '</div>' +
            '</div>';

        var $container = $('#toastContainer');
        if (!$container.length) {
            $container = $('<div id="toastContainer" class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1080;"></div>');
            $('body').append($container);
        }
        var $toast = $(toastHtml);
        $container.append($toast);
        var toast = new bootstrap.Toast($toast[0], { delay: 3000 });
        toast.show();
        $toast.on('hidden.bs.toast', function () { $(this).remove(); });
    }

    // Debounce helper
    function debounce(fn, delay) {
        var timer;
        return function () {
            var ctx = this, args = arguments;
            clearTimeout(timer);
            timer = setTimeout(function () { fn.apply(ctx, args); }, delay);
        };
    }

    // Init
    initDataTable();
    loadSummary();
    });
})();
//# sourceURL=ApiLog.js
