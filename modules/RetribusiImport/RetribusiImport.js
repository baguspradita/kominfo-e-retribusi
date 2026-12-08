// RetribusiImport — Migrasi ke DataTables 1.10.19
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
        var $table = $panel.find('.table-retribusi-import');
        var $overlay = $panel.find('.overlay');
        var $formUpload = $panel.find('#form-upload');
        var $uploadResult = $panel.find('#upload-result');
        var $fileInput = $panel.find('#file-upload');
        var $btnExport = $panel.find('#btn-export');
        var maxH = MyApp.getContentHeight() - 250;
        var dtTable = null;

    // Event binding (namespaced)
    $panel.off('click.retribusiImport')
        .on('click.retribusiImport', '.btn-refresh', function () {
            if (dtTable) {
                dtTable.ajax.reload();
            }
        })
        .on('click.retribusiImport', '.search-input', function (e) {
            e.stopPropagation();
        })
        .on('input.retribusiImport', '.search-input', debounce(function () {
            if (dtTable) {
                dtTable.search($(this).val()).draw();
            }
        }, 300))
        .on('submit.retribusiImport', '#form-upload', function (e) {
            e.preventDefault();
            uploadFile();
        })
        .on('click.retribusiImport', '#btn-export', function () {
            exportExcel();
        });

    // Init DataTable
    initDataTable();

    function initDataTable() {
        if (dtTable) {
            dtTable.destroy();
        }

        dtTable = DataTableHelper.init($table, {
            paging: true,
            searching: true,
            ordering: true,
            info: true,
            serverSide: false,
            ajax: {
                url: 'service.php',
                type: 'POST',
                data: function (d) {
                    d.Module = MyApp.curMod;
                    d.option = 'data';
                    d.action = 'list';
                },
                dataSrc: function (resp) {
                    $overlay.addClass('d-none');
                    if (resp.success && !resp.empty) {
                        var r = resp.result;
                        return (r && Array.isArray(r.data)) ? r.data : (Array.isArray(r) ? r : []);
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
                    data: 'KODETAGIHANBANK',
                    title: 'No',
                    width: '80px',
                    className: 'text-center',
                    render: function (data, type, row, meta) {
                        if (type === 'display') {
                            return '<span class="fw-semibold text-primary">' + (row.KODETAGIHANBANK || '-') + '</span>';
                        }
                        return row.KODETAGIHANBANK || '';
                    }
                },
                { data: 'NAMA', title: 'Nama', width: '200px' },
                { data: 'TEMPAT', title: 'Tempat', width: '150px' },
                { data: 'TAHUNTAGIHAN', title: 'Tahun', width: '80px', className: 'text-center' },
                { data: 'BULANTAGIHAN', title: 'Bulan', width: '80px', className: 'text-center' },
                { 
                    data: 'TAGIHAN', 
                    title: 'Tagihan', 
                    width: '120px', 
                    className: 'text-end', 
                    render: DTRender.number(2) 
                },
                { 
                    data: 'STATUS_PEMBAYARAN', 
                    title: 'Status', 
                    width: '100px', 
                    className: 'text-center',
                    render: function (data, type, row, meta) {
                        if (type !== 'display') return data;
                        return data == 1
                            ? '<span class="badge bg-label-success">Lunas</span>'
                            : '<span class="badge bg-label-warning">Belum Bayar</span>';
                    }
                },
                { data: 'TGL_JATUH_TEMPO', title: 'Jatuh Tempo', width: '120px', className: 'text-center' }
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

    // --- Upload File ---
    function uploadFile() {
        var file = $fileInput[0].files[0];
        if (!file) {
            showToast('Pilih file terlebih dahulu', 'warning');
            return;
        }

        var formData = new FormData();
        formData.append('file', file);

        $overlay.removeClass('d-none');
        $uploadResult.hide().html('');

        $.ajax({
            url: MyApp.rootPath() + 'service.php?Module=RetribusiImport&option=upload&action=file',
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            cache: false
        }).done(function (resp) {
            $overlay.addClass('d-none');
            try {
                var data = typeof resp === 'string' ? JSON.parse(resp) : resp;
                if (data.success) {
                    var result = data.result || {};
                    var msg = 'Import selesai: ' + (result.inserted || 0) + ' baris diinsert, ' + (result.skipped || 0) + ' diskip';
                    $uploadResult.removeClass('alert-danger alert-success alert-warning alert-info')
                        .addClass('alert alert-success')
                        .html('<i class="bx bx-check-circle me-2"></i>' + msg)
                        .show();
                    showToast(data.msg || msg, 'success');
                    $fileInput.val('');
                    if (dtTable) {
                        dtTable.ajax.reload();
                    }
                } else {
                    $uploadResult.removeClass('alert-danger alert-success alert-warning alert-info')
                        .addClass('alert alert-danger')
                        .html('<i class="bx bx-x-circle me-2"></i>' + (data.msg || 'Import gagal'))
                        .show();
                    showToast(data.msg || 'Import gagal', 'danger');
                }
            } catch (e) {
                $uploadResult.removeClass('alert-danger alert-success alert-warning alert-info')
                    .addClass('alert alert-danger')
                    .html('<i class="bx bx-x-circle me-2"></i>Response tidak valid: ' + resp)
                    .show();
                showToast('Response server tidak valid', 'danger');
            }
        }).fail(function () {
            $overlay.addClass('d-none');
            $uploadResult.removeClass('alert-danger alert-success alert-warning alert-info')
                .addClass('alert alert-danger')
                .html('<i class="bx bx-x-circle me-2"></i>Error koneksi server')
                .show();
            showToast('Error koneksi server', 'danger');
        });
    }

    // --- Export Excel ---
    function exportExcel() {
        $overlay.removeClass('d-none');
        var params = {
            option: 'export',
            action: 'excel',
            export_type: 'stream'
        };
        MyApp.ajax(params).done(function (resp) {
            $overlay.addClass('d-none');
            try {
                var data = typeof resp === 'string' ? JSON.parse(resp) : resp;
                if (data.success && data.filename) {
                    window.location = MyApp.rootPath() + data.filename;
                } else {
                    showToast('Gagal export: ' + (data.msg || 'Unknown error'), 'danger');
                }
            } catch (e) {
                showToast('Response server tidak valid', 'danger');
            }
        }).fail(function () {
            $overlay.addClass('d-none');
            showToast('Error koneksi server', 'danger');
        });
    }

    // --- Debounce helper ---
    function debounce(fn, delay) {
        var timer;
        return function () {
            var ctx = this, args = arguments;
            clearTimeout(timer);
            timer = setTimeout(function () { fn.apply(ctx, args); }, delay);
        };
    }

    // --- Toast Notification (Bootstrap 5 Sneat) ---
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

    // Hide overlay after initial load
    setTimeout(function () { $overlay.addClass('d-none'); }, 300);

    // Init tooltips
    var tooltipTriggerList = [].slice.call($panel.find('[data-bs-toggle="tooltip"]').get());
    tooltipTriggerList.map(function (el) { return new bootstrap.Tooltip(el); });
    });
})();
//# sourceURL=RetribusiImport.js