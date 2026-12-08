// LoginLock — Migrasi ke DataTables 1.10.19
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
        var $overlay = $panel.find('.overlay');
        var $table = $panel.find('.table-login-lock');
        var dtTable = null;

    function statusBadge(item) {
        if (parseInt(item.locked, 10) === 1) {
            return '<span class="badge bg-label-danger">Terkunci</span>';
        }
        return '<span class="badge bg-label-warning">Belum terkunci</span>';
    }

    function waitText(item) {
        if (parseInt(item.locked, 10) !== 1) {
            return '-';
        }
        var minute = parseInt(item.wait_minutes, 10);
        return (minute > 0 ? minute : 1) + ' menit';
    }

    function renderSummary(rows, config) {
        var locked = 0;
        var warning = 0;
        $.each(rows, function (_, row) {
            if (parseInt(row.locked, 10) === 1) {
                locked++;
            } else {
                warning++;
            }
        });
        $panel.find('.locked-count').text(locked);
        $panel.find('.warning-count').text(warning);
        $panel.find('.max-failed').text(config.max_failed || 3);
        $panel.find('.lock-minutes').text(config.lock_minutes || 15);
    }

    function reloadTable() {
        if (dtTable) dtTable.ajax.reload();
    }

    // Init DataTable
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
                    d.option = 'lock';
                    d.action = 'list';
                },
                dataSrc: function (resp) {
                    $overlay.addClass('d-none');
                    if (resp.success) {
                        var rows = resp.result || [];
                        renderSummary(rows, resp.config || {});
                        return rows;
                    } else {
                        if (resp.msg) {
                            showToast('Gagal memuat data: ' + resp.msg, 'danger');
                        }
                        return [];
                    }
                },
                error: function () {
                    $overlay.addClass('d-none');
                    showToast('Error koneksi server', 'danger');
                    return [];
                },
                beforeSend: function () {
                    $overlay.removeClass('d-none');
                }
            },
            columns: [
                {
                    title: 'Status',
                    width: '90px',
                    orderable: false,
                    render: function (data, type, row) {
                        if (type !== 'display') return row.locked;
                        return statusBadge(row) + '<div class="attempt-count">' + row.attempt_count + ' gagal</div>';
                    }
                },
                {
                    title: 'IP / User Dicoba / Device',
                    width: '220px',
                    render: function (data, type, row) {
                        if (type !== 'display') return row.remote_addr || row.http_client_ip || row.http_x_forwarded_for || '-';
                        return '<strong>' + (row.remote_addr || row.http_client_ip || row.http_x_forwarded_for || '-') + '</strong>' +
                            '<div class="text-muted small">' + (row.usernames || '-') + '</div>' +
                            '<div class="ua-text">' + (row.http_user_agent || '-') + '</div>';
                    }
                },
                {
                    title: 'Waktu',
                    width: '180px',
                    render: function (data, type, row) {
                        if (type !== 'display') return row.first_failed_at;
                        return '<div>Awal: ' + row.first_failed_at + '</div>' +
                            '<div>Akhir: ' + row.last_failed_at + '</div>' +
                            '<div class="wait-text">Tunggu: ' + waitText(row) + '</div>';
                    }
                },
                {
                    title: 'Aksi',
                    width: '80px',
                    orderable: false,
                    searchable: false,
                    className: 'text-center',
                    render: function (data, type, row) {
                        if (type !== 'display') return '';
                        return '<button type="button" class="btn btn-sm btn-label-danger reset-lock" title="Reset lock login" data-ip="' + (row.remote_addr || row.http_client_ip || row.http_x_forwarded_for || '') + '" data-item=\'' + JSON.stringify(row).replace(/'/g, '&apos;') + '\'><i class="bx bx-lock-open"></i></button>';
                    }
                }
            ],
            drawCallback: function () {
                if ($.fn.tooltip) {
                    $panel.find('[data-bs-toggle="tooltip"]').each(function () {
                        new bootstrap.Tooltip(this);
                    });
                }
            }
        });
    }

    // Event binding (namespaced)
    $panel.off('click.loginlock')
        .on('click.loginlock', '.refresh-lock', function () {
            reloadTable();
        })
        .on('click.loginlock', '.clear-expired-lock', function () {
            if (!confirm('Bersihkan log gagal login yang sudah expired?')) {
                return;
            }
            $overlay.removeClass('d-none');
            MyApp.ajax(['lock', 'clearExpired']).done(function (resp) {
                $overlay.addClass('d-none');
                if (resp.success) {
                    showToast(resp.msg || 'Log expired berhasil dibersihkan', 'success');
                    reloadTable();
                } else {
                    showToast('Gagal: ' + (resp.msg || 'Unknown error'), 'danger');
                }
            }).fail(function () {
                $overlay.addClass('d-none');
                showToast('Error koneksi server', 'danger');
            });
        })
        .on('click.loginlock', '.reset-lock', function (e) {
            e.stopPropagation();
            var item = $(this).data('item');
            if (!item) {
                try {
                    item = JSON.parse($(this).attr('data-item').replace(/&apos;/g, "'"));
                } catch (ex) {
                    item = {};
                }
            }
            var identity = item.remote_addr || item.http_client_ip || item.http_x_forwarded_for || $(this).data('ip') || 'IP ini';
            if (!confirm('Reset lock login untuk ' + identity + '?')) {
                return;
            }

            $overlay.removeClass('d-none');
            MyApp.ajax({
                option: 'lock',
                action: 'reset',
                data: item
            }).done(function (resp) {
                $overlay.addClass('d-none');
                if (resp.success) {
                    showToast(resp.msg || 'Lock login berhasil direset', 'success');
                    reloadTable();
                } else {
                    showToast('Gagal: ' + (resp.msg || 'Unknown error'), 'danger');
                }
            }).fail(function () {
                $overlay.addClass('d-none');
                showToast('Error koneksi server', 'danger');
            });
        });

    // Search filter - use DataTables built-in search
    $panel.find('.search-lock').off('input.loginlock').on('input.loginlock', debounce(function () {
        if (dtTable) {
            dtTable.search($(this).val()).draw();
        }
    }, 300));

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

    // Hide overlay after initial load
    setTimeout(function () { $overlay.addClass('d-none'); }, 300);

    // Init tooltips
    var tooltipTriggerList = [].slice.call($panel.find('[data-bs-toggle="tooltip"]').get());
    tooltipTriggerList.map(function (el) { return new bootstrap.Tooltip(el); });
    });
})();
//# sourceURL=LoginLock.js
