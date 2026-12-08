// SampleModule — Migrasi ke DataTables 1.10.19 (Contoh Template)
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

        // Custom validator untuk field
        $.validator.addMethod('moduleClass', function (value) {
            return /^[a-zA-Z]+$/.test(value);
        }, 'Nama Module hanya huruf saja (a-zA-Z) dengan CamelCase');

        $.validator.addMethod('moduleId', function (value) {
            return /^[a-z-]+$/.test(value);
        }, 'Module ID harus lowercase, pemisah tanda strip');

        var $panel = MyApp.$me();
        var $overlay = $panel.find('.overlay');
        var $tableModules = $panel.find('.table-modules');
        var dtModules = null;

    // --- Inisialisasi DataTables Modules ---
    function initModulesTable() {
        if (dtModules) {
            dtModules.destroy();
        }

        dtModules = DataTableHelper.init($tableModules, {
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
                    d.option = 'sample';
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
                { data: 'module_id', title: 'Module ID', width: '100px' },
                { data: 'module', title: 'Module Class', width: '100px' },
                { data: 'name', title: 'Name Menu', width: '120px' },
                { data: 'description', title: 'Description', width: '200px' },
                { data: 'menu', title: 'Menu', width: '100px' },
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
                    title: 'On Menu',
                    width: '50px',
                    className: 'text-center',
                    render: function (data, type, row) {
                        if (type !== 'display') return data;
                        return '<input type="checkbox" class="dt-checkbox" ' + (data == 1 || data === true ? 'checked' : '') + ' disabled>';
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
                var $searchInput = $panel.find('.search');
                if ($searchInput.length) {
                    $searchInput.off('input.samplemodule').on('input.samplemodule', debounce(function () {
                        dtModules.search($(this).val()).draw();
                    }, 300));
                }
            }
        });
    }

    // --- Load Combobox Modules ---
    function loadModulesCombobox() {
        MyApp.ajax(['PUBLIC', 'moduleList']).done(function (resp) {
            if (resp.success) {
                var cbMaster = $panel.find('.cb-modules');
                cbMaster.html('');
                var data = resp.result;
                for (var i = 0; i < data.length; i++) {
                    cbMaster.append('<option value="' + data[i].module_id + '">' + data[i].module + '</option>');
                }

                // load semua actions
                MyApp.ajax(['PUBLIC', 'actionList']).done(function (resp) {
                    if (resp.success) {
                        var listActions = resp.result;
                        // trigger onchange list combo Master pertama kali
                        cbMaster.trigger('change');

                        // event on select/change combo master
                        cbMaster.off('change.samplemodule').on('change.samplemodule', function () {
                            var cbDetail = $panel.find('.cb-actions');
                            cbDetail.html('');
                            var modSelected = $(this).val();
                            for (var i = 0; i < listActions.length; i++) {
                                if (listActions[i].module_id === modSelected) {
                                    cbDetail.append('<option value="' + listActions[i].action_id + '">' + listActions[i].action_id + '</option>');
                                }
                            }
                        });
                    }
                });
            }
        });
    }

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

    // Modal demo buttons
    $panel.find('.btnModal').off('click.samplemodule').on('click.samplemodule', function () {
        var data = {};
        data.konten = 'Data ini dikirim dari SampleModule';
        MyApp.openModuleWindow('sample-window', data);
    });

    // Init
    initModulesTable();
    loadModulesCombobox();

    // simulasi loading... hide setelah 500ms
    setTimeout(function () { $overlay.addClass('d-none'); }, 500);
    });
})();
//# sourceURL=SampleModule.js
