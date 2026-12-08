// ApiRegistry — Migrasi ke DataTables 1.10.19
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
        var $table = $panel.find('.table-api-registry');
        var dtTable = null;

    function esc(value) {
        return $('<div>').text(value == null ? '' : value).html();
    }

    function methodBadge(method) {
        var map = { GET: 'success', POST: 'primary', PUT: 'warning', PATCH: 'info', DELETE: 'danger' };
        var color = map[method] || 'secondary';
        return '<span class="badge bg-label-' + color + '">' + esc(method) + '</span>';
    }

    function authBadge(auth) {
        if (parseInt(auth, 10) === 1) {
            return '<span class="badge bg-label-warning"><i class="bx bx-lock-alt"></i> API Key</span>';
        }
        return '<span class="badge bg-label-success"><i class="bx bx-globe"></i> Public</span>';
    }

    function renderSummary(rows) {
        var protectedCount = 0;
        $.each(rows, function (_, row) {
            if (parseInt(row.auth, 10) === 1) protectedCount++;
        });
        $panel.find('.endpoint-count').text(rows.length);
        $panel.find('.protected-count').text(protectedCount);
        $panel.find('.public-count').text(rows.length - protectedCount);
    }

    function reloadTable() {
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
                    d.option = 'registry';
                    d.action = 'list';
                },
                dataSrc: function (resp) {
                    if (resp.success) {
                        var rows = resp.result || [];
                        renderSummary(rows);
                        return rows;
                    } else {
                        if (resp.msg) {
                            showToast('Gagal memuat data: ' + resp.msg, 'danger');
                        }
                        return [];
                    }
                },
                error: function () {
                    showToast('Error koneksi server', 'danger');
                    return [];
                }
            },
            columns: [
                {
                    title: 'Endpoint',
                    width: '280px',
                    render: function (data, type, row) {
                        if (type !== 'display') return row.path;
                        return '<div class="d-flex align-items-center gap-2 mb-1">' + methodBadge(row.method) + '<code>/' + esc(row.path) + '</code></div>' +
                            '<div class="text-muted small">Module: ' + esc(row.module) + '</div>';
                    }
                },
                {
                    title: 'Akses',
                    width: '100px',
                    className: 'text-center',
                    render: function (data, type, row) {
                        if (type !== 'display') return row.auth;
                        return authBadge(row.auth);
                    }
                },
                {
                    title: 'Handler',
                    width: '220px',
                    render: function (data, type, row) {
                        if (type !== 'display') return row.handler;
                        return '<div class="fw-semibold">' + esc(row.handler || '-') + '</div>' +
                            '<div class="text-muted small">' + esc(row.file || '-') + '</div>';
                    }
                },
                {
                    title: 'Required',
                    width: '150px',
                    render: function (data, type, row) {
                        if (type !== 'display') return row.required;
                        return row.required ? '<span class="badge bg-label-secondary">' + esc(row.required) + '</span>' : '<span class="text-muted">-</span>';
                    }
                },
                {
                    title: 'Status',
                    width: '80px',
                    className: 'text-center',
                    render: function (data, type, row) {
                        if (type !== 'display') return row.status;
                        return parseInt(row.status, 10) === 1 ? '<span class="badge bg-label-success">Aktif</span>' : '<span class="badge bg-label-secondary">Nonaktif</span>';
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
                var $searchInput = $panel.find('.search-registry');
                if ($searchInput.length) {
                    $searchInput.off('input.apiregistry').on('input.apiregistry', debounce(function () {
                        dtTable.search($(this).val()).draw();
                    }, 300));
                }
            }
        });
    }

    // Event binding (namespaced)
    $panel.off('click.apiregistry')
        .on('click.apiregistry', '.refresh-registry', reloadTable);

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
    });
})();
//# sourceURL=ApiRegistry.js
