// CodeModule — Migrasi ke DataTables 1.10.19
// Pola: IIFE + MyApp.module, .off('ns').on('ns'), MyApp.ajax, MyApp.$me(), //# sourceURL=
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
        MyApp.$me('.overlay').hide();

        var $panel = MyApp.$me();
        var $overlay = $panel.find('.overlay');

        // Table elements
        var $tableModules = $panel.find('.table-modules');
        var $tableActions = $panel.find('.table-actions');
        var dtModules = null;
        var dtActions = null;

        // Selected module for actions
        var selectedModuleId = null;
        var selectedModuleData = null;

        // Modals & Forms
        var $modalModule = $panel.find('#modalModule');
        var $formModule = $panel.find('#formModule');
        var $modalAction = $panel.find('#modalAction');
        var $formAction = $panel.find('#formAction');
        var $modalConfirmModule = $panel.find('#modalConfirmDeleteModule');
        var $modalConfirmAction = $panel.find('#modalConfirmDeleteAction');

        var currentDeleteModuleId = null;
        var currentDeleteActionId = null;

        // Validators (mirip jsGrid)
        $.validator.addMethod('moduleClass', function (value) {
            return /^[a-zA-Z]+$/.test(value);
        }, 'Nama Module hanya huruf saja (a-zA-Z) dengan CamelCase');

        $.validator.addMethod('moduleId', function (value) {
            return /^[a-z-]+$/.test(value);
        }, 'Module ID harus lowercase, pemisah tanda strip');

        $.validator.addMethod('actionId', function (value) {
            return /^[a-zA-Z_]+$/.test(value);
        }, 'Action ID harus huruf abjad dengan pemisah underscore');

    // --- Inisialisasi DataTables Modules ---
    function initModulesTable() {
        if (dtModules) {
            dtModules.destroy();
        }

        dtModules = DataTableHelper.init($tableModules, {
            processing: true,
            serverSide: false,
            ajax: {
                url: 'service.php',
                type: 'POST',
                data: function (d) {
                    d.Module = MyApp.curMod;
                    d.option = 'module';
                    d.action = 'list';
                },
                dataSrc: function (resp) {
                    $overlay.addClass('d-none');
                    if (resp.success) {
                        return resp.result || [];
                    } else {
                        showToast('Gagal memuat module: ' + (resp.msg || 'Unknown error'), 'danger');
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
                { data: 'module_id', title: 'Module ID', width: '80px' },
                { data: 'module', title: 'Module Class', width: '80px' },
                { data: 'name', title: 'Nama Menu', width: '150px' },
                { data: 'description', title: 'Description', width: '190px' },
                { data: 'menu', title: 'Folder Menu', width: '100px' },
                { data: 'icon', title: 'Icon', width: '80px' },
                { data: 'iconcls', title: 'Icon Class', width: '100px' },
                {
                    data: 'active',
                    title: 'Aktif',
                    width: '50px',
                    className: 'text-center',
                    render: function (data, type, row) {
                        if (type !== 'display') return data;
                        return '<input type="checkbox" class="dt-checkbox" ' + (data == 1 || data === true ? 'checked' : '') + ' disabled>';
                    }
                },
                {
                    data: 'onmenu',
                    title: 'Menu',
                    width: '50px',
                    className: 'text-center',
                    render: function (data, type, row) {
                        if (type !== 'display') return data;
                        return '<input type="checkbox" class="dt-checkbox" ' + (data == 1 || data === true ? 'checked' : '') + ' disabled>';
                    }
                },
                {
                    data: null,
                    title: 'Aksi',
                    width: '70px',
                    orderable: false,
                    searchable: false,
                    className: 'text-center',
                    render: function (data, type, row) {
                        if (type !== 'display') return '';
                        return '<div class="d-flex gap-1 justify-content-center">' +
                            '<button type="button" class="btn btn-sm btn-label-primary btn-edit-module" title="Edit" data-bs-toggle="tooltip" data-id="' + row.module_id + '"><i class="bx bx-edit"></i></button>' +
                            '<button type="button" class="btn btn-sm btn-label-danger btn-delete-module" title="Hapus" data-bs-toggle="tooltip" data-id="' + row.module_id + '"><i class="bx bx-trash"></i></button>' +
                            '</div>';
                    }
                }
            ],
            order: [[0, 'asc']],
            pageLength: 20,
            lengthMenu: [[20, 50, 100, -1], [20, 50, 100, 'Semua']],
            drawCallback: function () {
                if ($.fn.tooltip) {
                    $panel.find('[data-bs-toggle="tooltip"]').each(function () {
                        new bootstrap.Tooltip(this);
                    });
                }
                // Restore row selection
                if (selectedModuleId) {
                    var rowIdx = dtModules.rows(function (idx, data, node) {
                        return data.module_id === selectedModuleId;
                    }).indexes()[0];
                    if (rowIdx !== undefined) {
                        $(dtModules.row(rowIdx).node()).addClass('selected2');
                    }
                }
            },
            initComplete: function () {
                var $searchInput = $panel.find('.search-module');
                if ($searchInput.length) {
                    $searchInput.off('input.codemodule').on('input.codemodule', debounce(function () {
                        dtModules.search($(this).val()).draw();
                    }, 300));
                }
            }
        });
    }

    // --- Inisialisasi DataTables Actions ---
    function initActionsTable() {
        if (dtActions) {
            dtActions.destroy();
        }

        dtActions = DataTableHelper.init($tableActions, {
            processing: true,
            serverSide: false,
            ajax: {
                url: 'service.php',
                type: 'POST',
                data: function (d) {
                    d.Module = MyApp.curMod;
                    d.option = 'action';
                    d.action = 'list';
                    d.module_id = selectedModuleId || '';
                },
                dataSrc: function (resp) {
                    $overlay.addClass('d-none');
                    if (resp.success) {
                        return resp.result || [];
                    } else {
                        showToast('Gagal memuat aksi: ' + (resp.msg || 'Unknown error'), 'danger');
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
                { data: 'module_id', title: 'Module ID', width: '100px', visible: false },
                {
                    data: 'action_id',
                    title: 'Action ID',
                    width: '120px',
                    render: function (data, type, row) {
                        if (type !== 'display') return data;
                        return '<span class="fw-semibold text-primary">' + (data || '-') + '</span>';
                    }
                },
                { data: 'option', title: 'Option', width: '80px' },
                { data: 'action', title: 'Action', width: '80px' },
                { data: 'description', title: 'Description', width: '250px' },
                {
                    data: 'log',
                    title: 'Log',
                    width: '50px',
                    className: 'text-center',
                    render: function (data, type, row) {
                        if (type !== 'display') return data;
                        return '<input type="checkbox" class="dt-checkbox" ' + (data == 1 || data === true ? 'checked' : '') + ' disabled>';
                    }
                },
                {
                    data: null,
                    title: 'Aksi',
                    width: '70px',
                    orderable: false,
                    searchable: false,
                    className: 'text-center',
                    render: function (data, type, row) {
                        if (type !== 'display') return '';
                        return '<div class="d-flex gap-1 justify-content-center">' +
                            '<button type="button" class="btn btn-sm btn-label-info btn-edit-action" title="Edit" data-bs-toggle="tooltip" data-id="' + row.action_id + '"><i class="bx bx-edit"></i></button>' +
                            '<button type="button" class="btn btn-sm btn-label-danger btn-delete-action" title="Hapus" data-bs-toggle="tooltip" data-id="' + row.action_id + '"><i class="bx bx-trash"></i></button>' +
                            '</div>';
                    }
                }
            ],
            order: [[1, 'asc']],
            pageLength: 20,
            lengthMenu: [[20, 50, 100, -1], [20, 50, 100, 'Semua']],
            drawCallback: function () {
                if ($.fn.tooltip) {
                    $panel.find('[data-bs-toggle="tooltip"]').each(function () {
                        new bootstrap.Tooltip(this);
                    });
                }
            },
            initComplete: function () {
                var $searchInput = $panel.find('.search-action');
                if ($searchInput.length) {
                    $searchInput.off('input.codeaction').on('input.codeaction', debounce(function () {
                        dtActions.search($(this).val()).draw();
                    }, 300));
                }
            }
        });
    }

    // --- Event binding (namespaced) ---
    $panel.off('click.codemodule')

        // Modules events
        .on('click.codemodule', '.btn-refresh', function () {
            if (dtModules) dtModules.ajax.reload();
        })
        .on('click.codemodule', '.btn-add-module', function () {
            openModuleModal('add');
        })
        .on('click.codemodule', '.btn-edit-module', function (e) {
            e.stopPropagation();
            var rowData = dtModules.row($(this).closest('tr')).data();
            if (rowData) openModuleModal('edit', rowData);
        })
        .on('click.codemodule', '.btn-delete-module', function (e) {
            e.stopPropagation();
            var rowData = dtModules.row($(this).closest('tr')).data();
            if (rowData) openConfirmDeleteModule(rowData);
        })

        // Actions events
        .on('click.codemodule', '.btn-add-action', function () {
            if (selectedModuleId) {
                openActionModal('add');
            }
        })
        .on('click.codemodule', '.btn-edit-action', function (e) {
            e.stopPropagation();
            var rowData = dtActions.row($(this).closest('tr')).data();
            if (rowData) openActionModal('edit', rowData);
        })
        .on('click.codemodule', '.btn-delete-action', function (e) {
            e.stopPropagation();
            var rowData = dtActions.row($(this).closest('tr')).data();
            if (rowData) openConfirmDeleteAction(rowData);
        })

        // Row click on modules table -> load actions
        .on('click.codemodule', '.table-modules tbody tr', function (e) {
            if ($(e.target).closest('button').length) return; // Skip if clicking action button

            var rowData = dtModules.row(this).data();
            if (!rowData) return;

            // Update UI selection
            $panel.find('.table-modules tbody tr').removeClass('selected2');
            $(this).addClass('selected2');

            selectedModuleId = rowData.module_id;
            selectedModuleData = rowData;

            // Enable actions toolbar
            $panel.find('.btn-add-action').prop('disabled', false);
            $panel.find('.search-action').prop('disabled', false);

            // Reload actions table with selected module_id
            if (dtActions) {
                $overlay.removeClass('d-none');
                dtActions.ajax.reload(function () {
                    $overlay.addClass('d-none');
                });
            } else {
                initActionsTable();
            }
        });

    // --- Form Module Submit ---
    $formModule.off('submit.codemodule').on('submit.codemodule', function (e) {
        e.preventDefault();
        if (!this.checkValidity()) {
            e.stopPropagation();
            $(this).addClass('was-validated');
            return;
        }

        var formData = {
            option: $formModule.find('.module-flag').val() == 1 ? 'insert' : 'module',
            action: $formModule.find('.module-flag').val() == 1 ? 'module' : 'edit',
            data: {
                module_id: $formModule.find('.module_id').val(),
                module: $formModule.find('.module').val(),
                name: $formModule.find('.name').val(),
                description: $formModule.find('.description').val(),
                menu: $formModule.find('.menu').val(),
                icon: $formModule.find('.icon').val(),
                iconcls: $formModule.find('.iconcls').val(),
                active: $formModule.find('.active').is(':checked') ? 1 : 0,
                onmenu: $formModule.find('.onmenu').is(':checked') ? 1 : 0
            }
        };

        $overlay.removeClass('d-none');
        MyApp.ajax(formData).done(function (resp) {
            $overlay.addClass('d-none');
            if (resp.success) {
                showToast(resp.msg || 'Module berhasil disimpan', 'success');
                $modalModule.modal('hide');
                if (dtModules) dtModules.ajax.reload();
            } else {
                showToast('Gagal menyimpan: ' + (resp.msg || 'Unknown error'), 'danger');
            }
        }).fail(function () {
            $overlay.addClass('d-none');
            showToast('Error koneksi server', 'danger');
        });
    });

    // --- Form Action Submit ---
    $formAction.off('submit.codemodule').on('submit.codemodule', function (e) {
        e.preventDefault();
        if (!this.checkValidity()) {
            e.stopPropagation();
            $(this).addClass('was-validated');
            return;
        }

        var formData = {
            option: $formAction.find('.action-flag').val() == 1 ? 'insert' : 'action',
            action: $formAction.find('.action-flag').val() == 1 ? 'action' : 'edit',
            data: {
                module_id: $formAction.find('.action_module_id').val(),
                action_id: $formAction.find('.action_id').val(),
                option: $formAction.find('.option').val(),
                action: $formAction.find('.action').val(),
                description: $formAction.find('.description').val(),
                log: $formAction.find('.log').is(':checked') ? 1 : 0
            }
        };

        $overlay.removeClass('d-none');
        MyApp.ajax(formData).done(function (resp) {
            $overlay.addClass('d-none');
            if (resp.success) {
                showToast(resp.msg || 'Aksi berhasil disimpan', 'success');
                $modalAction.modal('hide');
                if (dtActions) dtActions.ajax.reload();
            } else {
                showToast('Gagal menyimpan: ' + (resp.msg || 'Unknown error'), 'danger');
            }
        }).fail(function () {
            $overlay.addClass('d-none');
            showToast('Error koneksi server', 'danger');
        });
    });

    // --- Modal Module (Add/Edit) ---
    function openModuleModal(mode, data) {
        $formModule[0].reset();
        $formModule.removeClass('was-validated');

        if (mode === 'edit' && data) {
            $formModule.find('.module-id-hidden').val(data.module_id);
            $formModule.find('.module-flag').val('0');
            $formModule.find('.module_id').val(data.module_id).prop('readonly', true);
            $formModule.find('.module').val(data.module);
            $formModule.find('.name').val(data.name);
            $formModule.find('.description').val(data.description || '');
            $formModule.find('.menu').val(data.menu || '');
            $formModule.find('.icon').val(data.icon || '');
            $formModule.find('.iconcls').val(data.iconcls || '');
            $formModule.find('.active').prop('checked', data.active == 1 || data.active === true);
            $formModule.find('.onmenu').prop('checked', data.onmenu == 1 || data.onmenu === true);

            $modalModule.find('.modal-title-text').text('Edit Module');
            $modalModule.find('.modal-header').removeClass('bg-label-primary').addClass('bg-label-info');
        } else {
            $formModule.find('.module-id-hidden').val('');
            $formModule.find('.module-flag').val('1');
            $formModule.find('.module_id').prop('readonly', false);
            $formModule.find('.active').prop('checked', true);
            $formModule.find('.onmenu').prop('checked', true);

            $modalModule.find('.modal-title-text').text('Tambah Module');
            $modalModule.find('.modal-header').removeClass('bg-label-info').addClass('bg-label-primary');
        }
        $modalModule.modal('show');
    }

    // --- Modal Action (Add/Edit) ---
    function openActionModal(mode, data) {
        $formAction[0].reset();
        $formAction.removeClass('was-validated');

        if (mode === 'edit' && data) {
            $formAction.find('.action-id-hidden').val(data.action_id);
            $formAction.find('.action-flag').val('0');
            $formAction.find('.action_module_id').val(data.module_id);
            $formAction.find('.action_id').val(data.action_id).prop('readonly', true);
            $formAction.find('.option').val(data.option);
            $formAction.find('.action').val(data.action);
            $formAction.find('.description').val(data.description || '');
            $formAction.find('.log').prop('checked', data.log == 1 || data.log === true);

            $modalAction.find('.modal-title-text').text('Edit Aksi');
            $modalAction.find('.modal-header').removeClass('bg-label-primary').addClass('bg-label-info');
        } else {
            $formAction.find('.action-id-hidden').val('');
            $formAction.find('.action-flag').val('1');
            $formAction.find('.action_module_id').val(selectedModuleId);
            $formAction.find('.action_id').prop('readonly', false);
            $formAction.find('.log').prop('checked', false);

            $modalAction.find('.modal-title-text').text('Tambah Aksi');
            $modalAction.find('.modal-header').removeClass('bg-label-primary').addClass('bg-label-info');
        }
        $modalAction.modal('show');
    }

    // --- Confirm Delete Module ---
    function openConfirmDeleteModule(item) {
        currentDeleteModuleId = item.module_id;
        $modalConfirmModule.find('.delete-module-name').text(item.name || item.module || 'module ini');
        $modalConfirmModule.modal('show');
    }

    $modalConfirmModule.off('click.codemodule').on('click.codemodule', '.btn-confirm-delete-module', function () {
        if (!currentDeleteModuleId) return;

        $overlay.removeClass('d-none');
        MyApp.ajax({
            option: 'module',
            action: 'delete',
            data: { module_id: currentDeleteModuleId }
        }).done(function (resp) {
            $overlay.addClass('d-none');
            if (resp.success) {
                showToast(resp.msg || 'Module berhasil dihapus', 'success');
                $modalConfirmModule.modal('hide');
                if (dtModules) dtModules.ajax.reload();
                // Also reload actions if deleted module was selected
                if (selectedModuleId === currentDeleteModuleId) {
                    selectedModuleId = null;
                    selectedModuleData = null;
                    $panel.find('.btn-add-action').prop('disabled', true);
                    $panel.find('.search-action').prop('disabled', true);
                    if (dtActions) dtActions.clear().draw();
                }
            } else {
                showToast('Gagal menghapus: ' + (resp.msg || 'Unknown error'), 'danger');
            }
            currentDeleteModuleId = null;
        }).fail(function () {
            $overlay.addClass('d-none');
            showToast('Error koneksi server', 'danger');
            currentDeleteModuleId = null;
        });
    });

    // --- Confirm Delete Action ---
    function openConfirmDeleteAction(item) {
        currentDeleteActionId = item.action_id;
        $modalConfirmAction.find('.delete-action-name').text(item.action_id || 'aksi ini');
        $modalConfirmAction.modal('show');
    }

    $modalConfirmAction.off('click.codemodule').on('click.codemodule', '.btn-confirm-delete-action', function () {
        if (!currentDeleteActionId) return;

        $overlay.removeClass('d-none');
        MyApp.ajax({
            option: 'action',
            action: 'delete',
            data: {
                module_id: selectedModuleId,
                action_id: currentDeleteActionId
            }
        }).done(function (resp) {
            $overlay.addClass('d-none');
            if (resp.success) {
                showToast(resp.msg || 'Aksi berhasil dihapus', 'success');
                $modalConfirmAction.modal('hide');
                if (dtActions) dtActions.ajax.reload();
            } else {
                showToast('Gagal menghapus: ' + (resp.msg || 'Unknown error'), 'danger');
            }
            currentDeleteActionId = null;
        }).fail(function () {
            $overlay.addClass('d-none');
            showToast('Error koneksi server', 'danger');
            currentDeleteActionId = null;
        });
    });

    // --- Sidebar toggle refresh ---
    $('.sidebar-toggle, .layout-menu-toggle').off('click.codemodule').on('click.codemodule', function () {
        setTimeout(function () {
            if (dtModules) dtModules.columns.adjust().draw();
            if (dtActions) dtActions.columns.adjust().draw();
        }, 300);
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

    // Initialize
    initModulesTable();
    // Actions table initialized when module selected

    // Init tooltips
    var tooltipTriggerList = [].slice.call($panel.find('[data-bs-toggle="tooltip"]').get());
    tooltipTriggerList.map(function (el) { return new bootstrap.Tooltip(el); });
    });
})();
//# sourceURL=CodeModule.js