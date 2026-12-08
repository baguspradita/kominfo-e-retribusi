// MDRertibusi — Migrasi ke DataTables 1.10.19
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
        var $table = $panel.find('.table-retribusi');
        var $overlay = $panel.find('.overlay');
        var $modal = $panel.find('#modalRetribusi');
        var $form = $panel.find('#formRetribusi');
        var $modalDetail = $panel.find('#modalDetailRetribusi');
        var $modalConfirm = $panel.find('#modalConfirmDelete');
        var currentDeleteId = null;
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
                    d.option = 'data';
                    d.action = 'list';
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
                { data: 'id', visible: false },
                { data: 'retribusi', title: 'Nama Retribusi', width: '80%' },
                {
                    data: null,
                    title: 'Aksi',
                    width: '20%',
                    orderable: false,
                    searchable: false,
                    className: 'text-center',
                    render: function (data, type, row) {
                        if (type !== 'display') return '';
                        return '<div class="d-flex gap-1 justify-content-center">' +
                            '<button type="button" class="btn btn-sm btn-label-primary btn-detail" title="Detail" data-bs-toggle="tooltip" data-id="' + row.id + '"><i class="bx bx-show"></i></button>' +
                            '<button type="button" class="btn btn-sm btn-label-info btn-edit" title="Edit" data-bs-toggle="tooltip" data-id="' + row.id + '"><i class="bx bx-edit"></i></button>' +
                            '<button type="button" class="btn btn-sm btn-label-danger btn-delete" title="Hapus" data-bs-toggle="tooltip" data-id="' + row.id + '"><i class="bx bx-trash"></i></button>' +
                            '</div>';
                    }
                }
            ],
            order: [[1, 'asc']],
            drawCallback: function () {
                if ($.fn.tooltip) {
                    $panel.find('[data-bs-toggle="tooltip"]').each(function () {
                        new bootstrap.Tooltip(this);
                    });
                }
            },
            initComplete: function () {
                var $searchInput = $panel.find('.search-input');
                if ($searchInput.length) {
                    $searchInput.off('input.mdretribusi').on('input.mdretribusi', debounce(function () {
                        dtTable.search($(this).val()).draw();
                    }, 300));
                }
            }
        });
    }

    // --- Event binding (namespaced) ---
    $panel.off('click.mdretribusi')
        .on('click.mdretribusi', '.btn-refresh', function () {
            if (dtTable) dtTable.ajax.reload();
        })
        .on('click.mdretribusi', '.btn-add', function () {
            openAddModal();
        })
        .on('click.mdretribusi', '.btn-detail', function (e) {
            e.stopPropagation();
            var id = $(this).data('id');
            var rowData = dtTable.row($(this).closest('tr')).data();
            if (rowData) openDetailModal(rowData);
        })
        .on('click.mdretribusi', '.btn-edit', function (e) {
            e.stopPropagation();
            var rowData = dtTable.row($(this).closest('tr')).data();
            if (rowData) openEditModal(rowData);
        })
        .on('click.mdretribusi', '.btn-delete', function (e) {
            e.stopPropagation();
            var rowData = dtTable.row($(this).closest('tr')).data();
            if (rowData) openConfirmDelete(rowData);
        });

    // --- Form submit (Add/Edit) ---
    $form.off('submit.mdretribusi').on('submit.mdretribusi', function (e) {
        e.preventDefault();
        if (!this.checkValidity()) {
            e.stopPropagation();
            $(this).addClass('was-validated');
            return;
        }

        var formData = {
            flag: $form.find('.flag').val(),
            id: $form.find('.id').val(),
            retribusi: $form.find('.retribusi').val()
        };

        $overlay.removeClass('d-none');
        MyApp.ajax(['save', 'data', formData]).done(function (resp) {
            $overlay.addClass('d-none');
            if (resp.success) {
                showToast(resp.msg || 'Data berhasil disimpan', 'success');
                $modal.modal('hide');
                if (dtTable) dtTable.ajax.reload();
            } else {
                showToast('Gagal menyimpan: ' + (resp.msg || 'Unknown error'), 'danger');
            }
        }).fail(function () {
            $overlay.addClass('d-none');
            showToast('Error koneksi server', 'danger');
        });
    });

    // --- Modal Add ---
    function openAddModal() {
        $form[0].reset();
        $form.removeClass('was-validated');
        $form.find('.id').val('');
        $form.find('.flag').val('1');
        $modal.find('.modal-title-text').text('Tambah Retribusi');
        $modal.find('.modal-header').removeClass('bg-label-info').addClass('bg-label-primary');
        $modal.modal('show');
    }

    // --- Modal Edit ---
    function openEditModal(item) {
        $form[0].reset();
        $form.removeClass('was-validated');
        $form.find('.id').val(item.id);
        $form.find('.flag').val('0');
        $form.find('.retribusi').val(item.retribusi);
        $modal.find('.modal-title-text').text('Edit Retribusi');
        $modal.find('.modal-header').removeClass('bg-label-primary').addClass('bg-label-info');
        $modal.modal('show');
    }

    // --- Modal Detail ---
    function openDetailModal(item) {
        $panel.find('.detail-id').text(item.id || '-');
        $panel.find('.detail-retribusi').text(item.retribusi || '-');

        var modalEl = document.getElementById('modalDetailRetribusi');
        if (window.bootstrap && window.bootstrap.Modal) {
            var modal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
            modal.show();
        } else {
            $('#modalDetailRetribusi').modal('show');
        }
    }

    // --- Modal Confirm Delete ---
    function openConfirmDelete(item) {
        currentDeleteId = item.id;
        $modalConfirm.find('.delete-retribusi-name').text(item.retribusi || 'data ini');
        $modalConfirm.modal('show');
    }

    // --- Confirm Delete Action ---
    $modalConfirm.off('click.mdretribusi').on('click.mdretribusi', '.btn-confirm-delete', function () {
        if (!currentDeleteId) return;

        $overlay.removeClass('d-none');
        MyApp.ajax(['delete', 'data', { data: { id: currentDeleteId } }]).done(function (resp) {
            $overlay.addClass('d-none');
            if (resp.success) {
                showToast(resp.msg || 'Data berhasil dihapus', 'success');
                $modalConfirm.modal('hide');
                if (dtTable) dtTable.ajax.reload();
            } else {
                showToast('Gagal menghapus: ' + (resp.msg || 'Unknown error'), 'danger');
            }
            currentDeleteId = null;
        }).fail(function () {
            $overlay.addClass('d-none');
            showToast('Error koneksi server', 'danger');
            currentDeleteId = null;
        });
    });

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
//# sourceURL=MDRertibusi.js
