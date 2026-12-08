// RetribusiTemplate — Migrasi ke DataTables 1.10.19 (Read-only Demo)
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
        var $table = $panel.find('.table-retribusi-template');
        var $overlay = $panel.find('.overlay');
        var $modalDetail = $panel.find('#modalDetailPasar');
        var dtTable = null;

    // --- Inisialisasi DataTables ---
    function initDataTable() {
        if (dtTable) {
            dtTable.destroy();
        }

        dtTable = DataTableHelper.init($table, {
            processing: true,
            serverSide: false,
            ajax: {
                url: 'service.php',
                type: 'POST',
                data: function (d) {
                    d.Module = MyApp.curMod;
                    d.option = 'template';
                    d.action = 'list';
                    d.search = d.search || '';
                },
                dataSrc: function (resp) {
                    $overlay.addClass('d-none');
                    if (resp.success) {
                        if (resp.data) {
                            return resp.data;
                        } else if (resp.result) {
                            var r = resp.result;
                            return (r && Array.isArray(r.data)) ? r.data : (Array.isArray(r) ? r : []);
                        }
                    } else {
                        if (resp.msg) {
                            showToast('Gagal memuat data: ' + resp.msg, 'danger');
                        }
                    }
                    return [];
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
                { data: 'id_pasar', visible: false },
                {
                    data: 'kodepasar',
                    title: 'Kode',
                    width: '100px',
                    render: function (data, type, row) {
                        if (type !== 'display') return data;
                        return '<span class="fw-semibold text-primary">' + (data || '-') + '</span>';
                    }
                },
                { data: 'pasar', title: 'Nama Pasar', width: '200px' },
                { data: 'alamat', title: 'Alamat', width: '300px' },
                {
                    data: null,
                    title: 'Aksi',
                    width: '100px',
                    orderable: false,
                    searchable: false,
                    className: 'text-center',
                    render: function (data, type, row) {
                        if (type !== 'display') return '';
                        return '<div class="d-flex gap-1 justify-content-center">' +
                            '<button type="button" class="btn btn-sm btn-label-primary btn-detail" title="Detail" data-bs-toggle="tooltip" data-id="' + row.id_pasar + '"><i class="bx bx-show"></i></button>' +
                            '<button type="button" class="btn btn-sm btn-label-info btn-edit" title="Edit (demo)" data-bs-toggle="tooltip" data-id="' + row.id_pasar + '"><i class="bx bx-edit"></i></button>' +
                            '<button type="button" class="btn btn-sm btn-label-danger btn-delete" title="Hapus (demo)" data-bs-toggle="tooltip" data-id="' + row.id_pasar + '"><i class="bx bx-trash"></i></button>' +
                            '</div>';
                    }
                }
            ],
            order: [[2, 'asc']],
            drawCallback: function () {
                if ($.fn.tooltip) {
                    $panel.find('[data-bs-toggle="tooltip"]').each(function () {
                        new bootstrap.Tooltip(this);
                    });
                }
            }
        });
    }

    // --- Event binding (namespaced) ---
    $panel.off('click.retribusiTemplate')
        .on('click.retribusiTemplate', '.btn-refresh', function () {
            if (dtTable) dtTable.ajax.reload();
        })
        .on('click.retribusiTemplate', '.search-input', function (e) {
            e.stopPropagation();
        })
        .on('input.retribusiTemplate', '.search-input', debounce(function () {
            if (dtTable) {
                dtTable.search($(this).val()).draw();
            }
        }, 300))
        .on('click.retribusiTemplate', '.btn-detail', function (e) {
            e.stopPropagation();
            var rowData = dtTable.row($(this).closest('tr')).data();
            if (rowData) openDetailModal(rowData);
        })
        .on('click.retribusiTemplate', '.btn-edit', function (e) {
            e.stopPropagation();
            var rowData = dtTable.row($(this).closest('tr')).data();
            if (rowData) {
                showToast('Edit untuk ' + rowData.pasar + ' (demo - belum diimplementasikan)', 'info');
            }
        })
        .on('click.retribusiTemplate', '.btn-delete', function (e) {
            e.stopPropagation();
            var rowData = dtTable.row($(this).closest('tr')).data();
            if (rowData) {
                if (confirm('Hapus data pasar ' + rowData.pasar + '? (Demo - tidak benar-benar dihapus)')) {
                    showToast('Delete untuk ' + rowData.pasar + ' (demo - belum diimplementasikan)', 'warning');
                }
            }
        });

    // --- Open Detail Modal ---
    function openDetailModal(item) {
        MyApp.ajax(['template', 'detail', { id: item.id_pasar }]).done(function (resp) {
            if (resp.success && resp.result) {
                var d = resp.result;
                $panel.find('.detail-kodepasar').text(d.kodepasar || '-');
                $panel.find('.detail-pasar').text(d.pasar || '-');
                $panel.find('.detail-alamat').text(d.alamat || '-');

                var modalEl = document.getElementById('modalDetailPasar');
                if (window.bootstrap && window.bootstrap.Modal) {
                    var modal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
                    modal.show();
                } else {
                    $('#modalDetailPasar').modal('show');
                }
            } else {
                showToast('Gagal memuat detail: ' + (resp.msg || 'Unknown error'), 'danger');
            }
        });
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

    // --- Debounce helper ---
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
//# sourceURL=RetribusiTemplate.js
