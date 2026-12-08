// LapPiutangRusunawa — Migrasi ke DataTables 1.10.19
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
        var $table = $panel.find('.table-lap-piutang-rusun');
        var dtTable = null;

    // Load dropdown tahun (Tahun Awal & Tahun Akhir)
    loadTahunDropdown();

    // Event binding (namespaced)
    $panel.off('click.lapPiutangRusunawa')
        .on('click.lapPiutangRusunawa', '#btnTampil', function () {
            initDataTable();
        })
        .on('click.lapPiutangRusunawa', '#cetak_excel', function () {
            exportExcel();
        });

    function initDataTable() {
        var bulanawal = $panel.find('#bulanawal').val().trim();
        var bulanakhir = $panel.find('#bulanakhir').val().trim();
        var tahunawal = $panel.find('#tahunawal').val().trim();
        var tahunakhir = $panel.find('#tahunakhir').val().trim();

        if (dtTable) {
            dtTable.destroy();
        }

        dtTable = DataTableHelper.init($table, {
            paging: true,
            pageLength: 20,
            searching: true,
            ordering: true,
            info: true,
            serverSide: false,
            // Scroll-x hanya pada elemen tabel (token t): search/info/pagination di luar wrapper scroll
            dom: "<'row dt-top'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6'f>>r<'div.table-responsive't><'row dt-bottom'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
            ajax: {
                url: 'service.php',
                type: 'POST',
                data: function (d) {
                    d.Module = MyApp.curMod;
                    d.option = 'data';
                    d.action = 'list';
                    d.bulanawal = bulanawal;
                    d.bulanakhir = bulanakhir;
                    d.tahunawal = tahunawal;
                    d.tahunakhir = tahunakhir;
                },
                dataSrc: function (resp) {
                    $overlay.addClass('d-none');
                    if (resp.success && !resp.empty) {
                        return resp.result || [];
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
                { data: 'nomor', title: 'No', width: '40px', className: 'text-center', render: DTRender.index() },
                { data: 'nama', title: 'Nama', width: '150px' },
                { data: 'alamat', title: 'Alamat', width: '200px' },
                { data: 'tahun', title: 'Tahun', width: '60px', className: 'text-center' },
                { data: 'bulan', title: 'Bulan', width: '60px', className: 'text-center' },
                { data: 'kodebank', title: 'Kode Tagihan Bank', width: '120px' },
                { data: 'tagihan', title: 'Tagihan (Piutang)', width: '110px', className: 'text-end', render: DTRender.number(2) }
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

    function exportExcel() {
        var bulanawal = $panel.find('#bulanawal').val().trim();
        var bulanakhir = $panel.find('#bulanakhir').val().trim();
        var tahunawal = $panel.find('#tahunawal').val().trim();
        var tahunakhir = $panel.find('#tahunakhir').val().trim();

        var params = {
            option: 'export',
            action: 'excel',
            export_type: 'stream',
            bulanawal: bulanawal,
            bulanakhir: bulanakhir,
            tahunawal: tahunawal,
            tahunakhir: tahunakhir
        };

        $overlay.removeClass('d-none');
        MyApp.ajax(params).done(function (resp) {
            $overlay.addClass('d-none');
            if (resp.success && resp.filename) {
                window.location = MyApp.rootPath() + resp.filename;
            } else {
                showToast('Gagal export: ' + (resp.msg || 'Unknown error'), 'danger');
            }
        }).fail(function () {
            $overlay.addClass('d-none');
            showToast('Error koneksi server', 'danger');
        });
    }

    function loadTahunDropdown() {
        MyApp.ajax({ option: 'PUBLIC', action: 'tahun' }).done(function (resp) {
            if (resp.success && resp.result) {
                var opts = '';
                $.each(resp.result, function (i, t) {
                    opts += '<option value="' + t + '">' + t + '</option>';
                });
                $panel.find('#tahunawal, #tahunakhir').append(opts);
            }
        });
    }

    // Toast Notification (Bootstrap 5 Sneat)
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
    });
})();
//# sourceURL=LapPiutangRusunawa.js