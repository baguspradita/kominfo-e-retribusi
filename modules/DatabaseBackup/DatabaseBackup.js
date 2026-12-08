(function() {
    MyApp.renderMainTpl();
    MyApp.loadModuleCss('style.css');

    var root = MyApp.$me();
    var view = root.find('.database-backup-view');
    var modalEl = view.find('.backup-modal');
    var modal = null;
    var tableListLoaded = false;
    var table = null;

    if (window.bootstrap && bootstrap.Modal && modalEl.length) {
        modal = new bootstrap.Modal(modalEl[0]);
    }

    function showModal() {
        if (modal) {
            modal.show();
        } else if ($.fn.modal) {
            modalEl.modal('show');
        } else {
            modalEl.addClass('show').show().attr('aria-modal', 'true').removeAttr('aria-hidden');
            $('body').addClass('modal-open');
        }
    }

    function hideModal() {
        if (modal) {
            modal.hide();
        } else if ($.fn.modal) {
            modalEl.modal('hide');
        } else {
            modalEl.removeClass('show').hide().attr('aria-hidden', 'true').removeAttr('aria-modal');
            $('body').removeClass('modal-open');
        }
    }

    function csrf() {
        return $('meta[name="csrf-token"]').attr('content') || MyApp.csrfToken || '';
    }

    function showStatus(message, type) {
        var alertType = type || 'info';
        view.find('.backup-status')
            .removeClass('d-none alert-info alert-success alert-danger alert-warning')
            .addClass('alert-' + alertType)
            .text(message);
    }

    function hideStatus() {
        view.find('.backup-status').addClass('d-none').text('');
    }

    function postAction(action, data) {
        return $.ajax({
            url: 'service.php',
            type: 'POST',
            dataType: 'json',
            data: $.extend({ Module: MyApp.curMod, option: 'backup', action: action, _csrf_token: csrf() }, data || {})
        });
    }

    function reloadTable() {
        if (table) {
            table.ajax.reload(null, false);
        }
    }

    function actionButtons(item) {
        return '<div class="d-flex gap-1 justify-content-center">' +
            '<button type="button" class="btn btn-sm btn-label-primary download-backup" data-id="' + item.id + '" title="Download"><i class="bx bx-download"></i></button>' +
            '<button type="button" class="btn btn-sm btn-label-danger delete-backup" data-id="' + item.id + '" title="Hapus"><i class="bx bx-trash"></i></button>' +
            '</div>';
    }

    function initTable() {
        var dt = view.find('#datatable_backup_database');
        if (!dt.length || !$.fn.DataTable) {
            showStatus('Plugin DataTable belum tersedia untuk module Backup Database', 'danger');
            return;
        }

        table = DataTableHelper.init(dt, {
            processing: true,
            serverSide: false,
            ajax: {
                url: 'service.php',
                type: 'GET',
                data: function(d) {
                    d.Module = MyApp.curMod;
                    d.option = 'backup';
                    d.action = 'list';
                },
                dataSrc: function (resp) {
                    return resp.data || resp.result || [];
                }
            },
            columns: [
                {
                    data: null,
                    title: 'No',
                    width: '50px',
                    className: 'text-center',
                    orderable: false,
                    searchable: false,
                    render: function (_, __, ___, meta) {
                        var len = table.page.len();
                        return (len === -1 ? 0 : table.page() * len) + meta.row + 1;
                    }
                },
                { data: 'created_label', title: 'Hari / Tanggal / Jam', width: '200px' },
                {
                    data: 'file_name',
                    title: 'Nama File',
                    width: '220px',
                    render: function (data, type, row) {
                        if (type !== 'display') return data;
                        return '<div class="fw-semibold">' + data + '</div><small class="text-muted">' + row.backup_type + ' / ' + row.table_count + ' table</small>';
                    }
                },
                { data: 'file_size_label', title: 'Ukuran', width: '90px', className: 'text-center' },
                {
                    data: null,
                    title: 'Keterangan',
                    render: function (_, __, row) {
                        return '<div>' + (row.description || '-') + '</div><small class="text-muted">User: ' + (row.user_created || '-') + '</small>';
                    }
                },
                {
                    data: null,
                    title: 'Aksi',
                    width: '90px',
                    orderable: false,
                    searchable: false,
                    className: 'text-center',
                    render: function (_, __, row) { return actionButtons(row); }
                }
            ],
            order: [],
            drawCallback: function () {
                if ($.fn.tooltip) {
                    view.find('[data-bs-toggle="tooltip"]').each(function () {
                        new bootstrap.Tooltip(this);
                    });
                }
            },
            initComplete: function () {
                var $searchInput = view.find('.search-backup');
                if ($searchInput.length) {
                    $searchInput.off('input.databasebackup').on('input.databasebackup', debounce(function () {
                        table.search($(this).val()).draw();
                    }, 300));
                }
            }
        });
    }

    function debounce(fn, delay) {
        var timer;
        return function () {
            var ctx = this, args = arguments;
            clearTimeout(timer);
            timer = setTimeout(function () { fn.apply(ctx, args); }, delay);
        };
    }

    function loadTables() {
        if (tableListLoaded) {
            showModal();
            return;
        }
        view.find('.table-check-list').html('<div class="backup-empty">Memuat daftar table...</div>');
        MyApp.ajax(['table', 'list']).done(function(resp) {
            var rows = resp.result || [];
            var html = '';
            $.each(rows, function(_, row) {
                html += '<label class="table-check-item"><input class="form-check-input" type="checkbox" value="' + row.table_name + '"><span>' + row.table_name + '</span></label>';
            });
            view.find('.table-check-list').html(html || '<div class="backup-empty">Tidak ada table</div>');
            tableListLoaded = true;
            showModal();
        });
    }

    function runBackup(type, tables, description) {
        showStatus('Backup sedang diproses. Mohon tunggu...', 'info');
        postAction('run', { backup_type: type, tables: tables || [], description: description || '' }).done(function(resp) {
            if (resp.success) {
                showStatus(resp.msg + ' (' + resp.file_name + ', ' + resp.file_size + ')', 'success');
                reloadTable();
                hideModal();
            } else {
                showStatus(resp.msg || 'Backup gagal diproses', 'danger');
            }
        }).fail(function(xhr) {
            showStatus('Backup gagal diproses. Cek response/server log.', 'danger');
            console.log(xhr.responseText);
        });
    }

    function submitDownload(id) {
        var form = $('<form method="post" action="service.php"></form>');
        form.append('<input type="hidden" name="Module" value="' + MyApp.curMod + '">');
        form.append('<input type="hidden" name="option" value="backup">');
        form.append('<input type="hidden" name="action" value="download">');
        form.append('<input type="hidden" name="id" value="' + id + '">');
        form.append('<input type="hidden" name="_csrf_token" value="' + csrf() + '">');
        $('body').append(form);
        form.trigger('submit');
        setTimeout(function() { form.remove(); }, 1000);
    }

    root.off('.databasebackup');
    root.on('click.databasebackup', '.run-full-backup', function() {
        var description = prompt('Keterangan backup full:', 'Full backup database');
        if (description === null) return;
        runBackup('full', [], description);
    });
    root.on('click.databasebackup', '.run-custom-backup', loadTables);
    root.on('click.databasebackup', '.select-all-table', function() { view.find('.table-check-list input[type="checkbox"]').prop('checked', true); });
    root.on('click.databasebackup', '.clear-table', function() { view.find('.table-check-list input[type="checkbox"]').prop('checked', false); });
    root.on('click.databasebackup', '.process-custom-backup', function() {
        var tables = [];
        view.find('.table-check-list input:checked').each(function() { tables.push(this.value); });
        if (!tables.length) {
            alert('Pilih minimal satu table');
            return;
        }
        runBackup('custom', tables, view.find('.backup-description').val());
    });
    root.on('click.databasebackup', '.download-backup', function() { submitDownload($(this).data('id')); });
    root.on('click.databasebackup', '.delete-backup', function() {
        if (!confirm('Hapus file backup ini?')) return;
        postAction('delete', { id: $(this).data('id') }).done(function(resp) {
            showStatus(resp.msg || 'File backup dihapus', resp.success ? 'success' : 'danger');
            reloadTable();
        });
    });
    root.on('click.databasebackup', '.clean-backup', function() {
        if (!confirm('Hapus semua file dan riwayat backup database?')) return;
        postAction('clean').done(function(resp) {
            showStatus(resp.msg || 'Backup dibersihkan', resp.success ? 'success' : 'danger');
            reloadTable();
        });
    });
    root.on('click.databasebackup', '.refresh-backup', function() { hideStatus(); reloadTable(); });
    root.on('click.databasebackup', '.backup-modal [data-bs-dismiss="modal"], .backup-modal .btn-close', hideModal);

    initTable();
})();

//# sourceURL=DatabaseBackup.js
