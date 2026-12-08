// Module generated oleh CrudGenerator — pola DataTables seragam (mengikuti CodeModule)
// IIFE + MyApp.module, .off('ns').on('ns'), MyApp.ajax, MyApp.$me(), //# sourceURL=
(function () {
    function waitForDependencies(callback) {
        if (window.DataTableHelper && window.DTRender) {
            callback();
        } else {
            setTimeout(function () { waitForDependencies(callback); }, 50);
        }
    }

    waitForDependencies(function () {
        MyApp.renderMainTpl();

        var $panel = MyApp.$me();
        var $overlay = $panel.find('.overlay');
        var $table = $panel.find('.table-generated');
        var $modal = $panel.find('#myModal');
        var $form = $panel.find('#form_input');
        var dtTable = null;
        var formMode = 'add';
        var enableExport = true;
        var exportColumns = [{ title: 'Nama Setting', field: 'nama_setting' },{ title: 'Nilai Setting', field: 'nilai_setting' },{ title: 'Keterangan', field: 'keterangan' },{ title: 'Tanggal Input', field: 'Tanggal_Input' },{ title: 'Tanggal Updata', field: 'Tanggal_Updata' }];

        // --- Inisialisasi DataTables ---
        function initDataTable() {
            if (dtTable) {
                dtTable.destroy();
            }

            dtTable = DataTableHelper.init($table, {
                processing: true,
                serverSide: true,
                ajax: {
                    url: 'service.php',
                    type: 'POST',
                    data: function (d) {
                        d.Module = MyApp.curMod;
                        d.option = 'admin';
                        d.action = 'list';
                    },
                    error: function () {
                        $overlay.addClass('d-none');
                        showToast('Error koneksi server', 'danger');
                    },
                    beforeSend: function () {
                        $overlay.removeClass('d-none');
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
                        render: function (data, type, row, meta) {
                            if (type !== 'display') return '';
                            var len = dtTable.page.len();
                            return (len === -1 ? 0 : dtTable.page() * len) + meta.row + 1;
                        }
                    },
                    {
                        data: null,
                        title: 'Aksi',
                        width: '90px',
                        orderable: false,
                        searchable: false,
                        className: 'text-center',
                        render: function (data, type, row) {
                            if (type !== 'display') return '';
                            return '<div class="d-flex gap-1 justify-content-center">' +
                                '<button type="button" class="btn btn-sm btn-label-info btUpdate" title="Edit" data-bs-toggle="tooltip"><i class="bx bx-edit"></i></button>' +
                                '<button type="button" class="btn btn-sm btn-label-danger btHapus" title="Hapus" data-bs-toggle="tooltip"><i class="bx bx-trash"></i></button>' +
                                '</div>';
                        }
                    },
                    { data: 'nama_setting', title: 'Nama Setting' },
                    { data: 'nilai_setting', title: 'Nilai Setting' },
                    { data: 'keterangan', title: 'Keterangan' },
                    { data: 'Tanggal_Input', title: 'Tanggal Input' },
                    { data: 'Tanggal_Updata', title: 'Tanggal Updata' },
                ],
                order: [],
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
                        $searchInput.off('input.generated').on('input.generated', debounce(function () {
                            dtTable.search($(this).val()).draw();
                        }, 300));
                    }
                }
            });
        }

        // --- Export helpers ---
        function exportFileName(ext) {
            return MyApp.curMod + '-' + new Date().format('yyyymmdd-HHMMss') + '.' + ext;
        }

        function buildSeparatedValue(rows) {
            var escapeCell = function (value) {
                value = value == null ? '' : String(value);
                value = value.replace(/"/g, '""');
                return '"' + value + '"';
            };
            var lines = [
                exportColumns.map(function (col) {
                    return escapeCell(col.title);
                }).join('\t')
            ];
            $.each(rows, function (_, row) {
                lines.push(exportColumns.map(function (col) {
                    return escapeCell(row[col.field]);
                }).join('\t'));
            });
            return lines.join('\n');
        }

        function downloadText(filename, content, type) {
            var blob = new Blob([content], { type: type });
            var url = URL.createObjectURL(blob);
            var link = document.createElement('a');
            link.href = url;
            link.download = filename;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            URL.revokeObjectURL(url);
        }

        function loadPrintRows(callback) {
            MyApp.ajax({ option: 'admin', action: 'listPrint' }).done(function (resp) {
                if (resp.success) {
                    callback(resp.result || []);
                }
            });
        }

        function exportData(type) {
            if (type === 'pdf') {
                window.open('service.php?Module=' + encodeURIComponent(MyApp.curMod) + '&option=admin&action=pdf', '_blank');
                return;
            }
            if (type === 'print') {
                printHal();
                return;
            }
            loadPrintRows(function (rows) {
                var content = buildSeparatedValue(rows);
                if (type === 'copy' && navigator.clipboard) {
                    navigator.clipboard.writeText(content);
                    showToast('Data berhasil disalin', 'success');
                    return;
                }
                downloadText(exportFileName('xls'), content, 'application/vnd.ms-excel;charset=utf-8');
            });
        }

        function printHal() {
            MyApp.ajax({ option: 'admin', action: 'listPrint' }).done(function (resp) {
                if (!resp.success) return;
                MyApp.loadModuleFile('template/tpl_pdf.html', function (tpl) {
                    var data2 = [];
                    for (var i = 0; i < resp.result.length; i++) {
                        data2[i]={};data2[i].nama_setting = resp.result[i].nama_setting;data2[i].nilai_setting = resp.result[i].nilai_setting;data2[i].keterangan = resp.result[i].keterangan;data2[i].Tanggal_Input = resp.result[i].Tanggal_Input;data2[i].Tanggal_Updata = resp.result[i].Tanggal_Updata;
                    }
                    var rendered = Mustache.render(tpl, { value: data2, judul: 'Data Print' });
                    var win = window.open('', 'Title', 'toolbar=no, location=no, directories=no, status=no, menubar=no, scrollbars=yes, resizable=yes, width=1200, height=600');
                    win.document.body.innerHTML = rendered;
                    win.print();
                });
            });
        }

        // --- Modal Add/Edit ---
        function openFormModal(mode, data) {
            formMode = mode;
            $form[0].reset();
            $form.find('[data-primary-key="1"]').prop('readonly', mode === 'edit');
            if (mode === 'edit' && data) {
                MyApp.setFormValues($form, data);
                $form.find('[data-primary-key="1"]').prop('readonly', true);
                $modal.find('.modal-title-text').text('Edit Data');
                $modal.find('.modal-header').removeClass('bg-label-primary').addClass('bg-label-info');
            } else {
                $modal.find('.modal-title-text').text('Tambah Data');
                $modal.find('.modal-header').removeClass('bg-label-info').addClass('bg-label-primary');
            }
            $modal.modal('show');
        }

        function hapus(dataForm) {
            $overlay.removeClass('d-none');
            MyApp.ajax({ option: 'admin', action: 'delete', data: dataForm }).done(function (resp) {
                $overlay.addClass('d-none');
                showToast(resp.msg || (resp.success ? 'Data berhasil dihapus' : 'Gagal menghapus'), resp.success ? 'success' : 'danger');
                if (resp.success && dtTable) dtTable.ajax.reload(null, false);
            }).fail(function () {
                $overlay.addClass('d-none');
                showToast('Error koneksi server', 'danger');
            });
        }

        // --- Event binding (namespaced) ---
        $panel.off('click.generated')
            .on('click.generated', '.btn-add', function () {
                openFormModal('add');
            })
            .on('click.generated', '.btn-refresh', function () {
                if (dtTable) dtTable.ajax.reload();
            })
            .on('click.generated', '.btUpdate', function (e) {
                e.stopPropagation();
                var rowData = dtTable.row($(this).closest('tr')).data();
                if (rowData) openFormModal('edit', rowData);
            })
            .on('click.generated', '.btHapus', function (e) {
                e.stopPropagation();
                var rowData = dtTable.row($(this).closest('tr')).data();
                if (!rowData) return;
                if (!confirm('Apakah anda yakin ingin menghapus data ' + (rowData['nama_setting'] || ''))) return;
                hapus(rowData);
            })
            .on('click.generated', '.btExport', function () {
                exportData($(this).data('export'));
            });

        // --- Form submit ---
        $form.off('submit.generated').on('submit.generated', function (e) {
            e.preventDefault();
            if (!this.checkValidity()) {
                e.stopPropagation();
                $(this).addClass('was-validated');
                return;
            }
            var dataForm = MyApp.getFormValues($form);
            $overlay.removeClass('d-none');
            MyApp.ajax({
                option: 'admin',
                action: formMode === 'add' ? 'add' : 'update',
                data: dataForm
            }).done(function (resp) {
                $overlay.addClass('d-none');
                if (resp.success) {
                    showToast(resp.msg || 'Data berhasil disimpan', 'success');
                    $modal.modal('hide');
                    if (dtTable) dtTable.ajax.reload(null, false);
                } else {
                    showToast('Gagal: ' + (resp.msg || 'Unknown error'), 'danger');
                }
            }).fail(function () {
                $overlay.addClass('d-none');
                showToast('Error koneksi server', 'danger');
            });
        });

        // --- Toast Notification ---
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

        // --- Init ---
        if (enableExport) {
            $panel.find('.dt-export-menu').show();
        }
        initDataTable();

        setTimeout(function () { $overlay.addClass('d-none'); }, 500);

        // Init tooltips
        var tooltipTriggerList = [].slice.call($panel.find('[data-bs-toggle="tooltip"]').get());
        tooltipTriggerList.map(function (el) { return new bootstrap.Tooltip(el); });
    });
})();
//# sourceURL=Setting.js
