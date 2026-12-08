// ApiClient — Migrasi ke DataTables 1.10.19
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
        var modalEl = $panel.find('.api-client-modal');
        var modal = new bootstrap.Modal(modalEl[0]);
        var editingId = null;
        var dtClient = null;
        var dtLog = null;
        var activeTab = 'client';

    function showKey(resp) {
        if (!resp.api_key) return;
        $panel.find('.api-key-value').text(resp.api_key);
        $panel.find('.api-key-alert').removeClass('d-none');
    }

    function formData() {
        return {
            id: editingId || '',
            client_name: modalEl.find('[name="client_name"]').val(),
            rate_limit_per_minute: modalEl.find('[name="rate_limit_per_minute"]').val(),
            active: modalEl.find('[name="active"]').is(':checked') ? 1 : 0,
            allowed_ips: modalEl.find('[name="allowed_ips"]').val(),
            allowed_routes: modalEl.find('[name="allowed_routes"]').val()
        };
    }

    function fillForm(item) {
        editingId = item ? item.id : null;
        modalEl.find('[name="client_name"]').val(item ? item.client_name : '');
        modalEl.find('[name="rate_limit_per_minute"]').val(item ? item.rate_limit_per_minute : 60);
        modalEl.find('[name="active"]').prop('checked', item ? parseInt(item.active, 10) === 1 : true);
        modalEl.find('[name="allowed_ips"]').val(item ? item.allowed_ips : '');
        modalEl.find('[name="allowed_routes"]').val(item ? item.allowed_routes : '*');
        $panel.find('.api-key-alert').addClass('d-none');
        modal.show();
    }

    function reloadClients() {
        if (dtClient) dtClient.ajax.reload();
    }

    function reloadLogs() {
        if (dtLog) dtLog.ajax.reload();
    }

    function initClientTable() {
        if (dtClient) {
            dtClient.destroy();
        }

        dtClient = DataTableHelper.init($panel.find('.table-api-client'), {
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
                    d.option = 'client';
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
                    title: 'Client',
                    width: '200px',
                    render: function (data, type, row) {
                        if (type !== 'display') return row.client_name;
                        var status = parseInt(row.active, 10) === 1 ? '<span class="badge bg-label-success">Aktif</span>' : '<span class="badge bg-label-secondary">Nonaktif</span>';
                        return '<div class="fw-semibold">' + row.client_name + '</div><div class="text-muted small">' + row.api_key_prefix + '...</div>' + status;
                    }
                },
                {
                    title: 'Akses',
                    width: '250px',
                    render: function (data, type, row) {
                        if (type !== 'display') return '';
                        return '<div><strong>IP:</strong> ' + (row.allowed_ips || '*') + '</div>' +
                            '<div><strong>Routes:</strong> ' + (row.allowed_routes || '*') + '</div>' +
                            '<div><strong>Rate:</strong> ' + row.rate_limit_per_minute + '/menit</div>';
                    }
                },
                { data: 'last_used_at', title: 'Terakhir', width: '130px' },
                {
                    title: 'Aksi',
                    width: '150px',
                    orderable: false,
                    searchable: false,
                    className: 'text-center',
                    render: function (data, type, row) {
                        if (type !== 'display') return '';
                        return '<div class="d-flex gap-1 justify-content-center">' +
                            '<button type="button" class="btn btn-sm btn-label-primary btn-edit-client" title="Edit" data-bs-toggle="tooltip" data-id="' + row.id + '"><i class="bx bx-edit"></i></button>' +
                            '<button type="button" class="btn btn-sm btn-label-warning btn-regenerate-key" title="Regenerate key" data-bs-toggle="tooltip" data-id="' + row.id + '"><i class="bx bx-key"></i></button>' +
                            '</div>';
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

    function initLogTable() {
        if (dtLog) {
            dtLog.destroy();
        }

        dtLog = DataTableHelper.init($panel.find('.table-api-log'), {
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
                { data: 'created_at', title: 'Waktu', width: '140px' },
                { data: 'client_name', title: 'Client', width: '130px' },
                { data: 'route', title: 'Route', width: '200px' },
                { data: 'response_status', title: 'Status', width: '90px' },
                { data: 'duration_ms', title: 'ms', width: '70px', className: 'text-center' }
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

    function regenerate(item) {
        if (!confirm('Regenerate API key untuk ' + item.client_name + '? Key lama langsung tidak berlaku.')) return;
        $overlay.removeClass('d-none');
        MyApp.ajax({ option: 'client', action: 'regenerate', data: { id: item.id } }).done(function (resp) {
            $overlay.addClass('d-none');
            if (resp.success) {
                showKey(resp);
                reloadClients();
            } else {
                showToast('Gagal: ' + (resp.msg || 'Unknown error'), 'danger');
            }
        }).fail(function () {
            $overlay.addClass('d-none');
            showToast('Error koneksi server', 'danger');
        });
    }

    // Event binding (namespaced)
    $panel.off('click.apiclient')
        .on('click.apiclient', '.add-client', function () {
            fillForm(null);
        })
        .on('click.apiclient', '.refresh-client', function () {
            reloadClients();
            reloadLogs();
        })
        .on('click.apiclient', '.save-client', function () {
            $overlay.removeClass('d-none');
            MyApp.ajax({ option: 'client', action: editingId ? 'update' : 'create', data: formData() }).done(function (resp) {
                $overlay.addClass('d-none');
                if (resp.success) {
                    showKey(resp);
                    modal.hide();
                    reloadClients();
                } else {
                    showToast('Gagal: ' + (resp.msg || 'Unknown error'), 'danger');
                }
            }).fail(function () {
                $overlay.addClass('d-none');
                showToast('Error koneksi server', 'danger');
            });
        })
        .on('click.apiclient', '.btn-edit-client', function (e) {
            e.stopPropagation();
            var rowData = dtClient.row($(this).closest('tr')).data();
            if (rowData) fillForm(rowData);
        })
        .on('click.apiclient', '.btn-regenerate-key', function (e) {
            e.stopPropagation();
            var rowData = dtClient.row($(this).closest('tr')).data();
            if (rowData) regenerate(rowData);
        });

    // Tab change handler
    $panel.find('.api-tabs button[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
        var target = $(e.target).attr('data-bs-target');
        if (target === '#api-client-log' && !dtLog) {
            initLogTable();
        }
    });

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

    // Init
    initClientTable();
    // Log table initialized when tab shown
    });
})();
//# sourceURL=ApiClient.js
