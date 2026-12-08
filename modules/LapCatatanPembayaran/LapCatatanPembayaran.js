// LapCatatanPembayaran — Migrasi ke DataTables 1.10.19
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
        var $table = $panel.find('.table-lap-catatan-pembayaran');
        var dtTable = null;

    // Date picker init
    $(".datepicker").datepicker({
        format: "yyyy-mm-dd",
        autoclose: true,
        todayHighlight: true
    });

    // Load dropdown rusunawa
    loadRusunDropdown();

    // Event binding (namespaced)
    $panel.off('click.lapCatatanPembayaran')
        .on('click.lapCatatanPembayaran', '#btnTampil', function () {
            initDataTable();
        })
        .on('click.lapCatatanPembayaran', '#cetak_excel', function () {
            exportExcel();
        });

    function initDataTable() {
        var tgl_awal = $panel.find('#tgl_awal').val().trim();
        var tgl_akhir = $panel.find('#tgl_akhir').val().trim();
        var tahun = '';
        var koderusun = $panel.find('#cb-rusun').val().trim();
        var jnsbayar = $panel.find('#jnsbayar').val().trim();
        var nama = $panel.find('#nama').val().trim();
        var kodetagihan = $panel.find('#kodetagihan').val().trim();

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
                    d.tgl_awal = tgl_awal;
                    d.tgl_akhir = tgl_akhir;
                    d.koderusun = koderusun;
                    d.jnsbayar = jnsbayar;
                    d.nama = nama;
                    d.kodetagihan = kodetagihan;
                    d.tahun = tahun;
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
                { data: 'nama', title: 'Nama', width: '120px' },
                { data: 'alamat', title: 'Alamat', width: '150px' },
                { data: 'nop', title: 'NOP', width: '100px' },
                { data: 'tahun', title: 'Tahun', width: '60px', className: 'text-center' },
                { data: 'bulan', title: 'Bulan', width: '60px', className: 'text-center' },
                { data: 'kodebank', title: 'Kode Tagihan Bank', width: '110px' },
                { data: 'pbb', title: 'Tagihan (PBB)', width: '100px', className: 'text-end', render: DTRender.number(2) },
                { data: 'denda', title: 'Denda', width: '100px', className: 'text-end', render: DTRender.number(2) },
                { data: 'jml_bayar', title: 'Jumlah Bayar', width: '110px', className: 'text-end', render: DTRender.number(2) },
                { data: 'tgl_bayar', title: 'Tanggal Bayar', width: '100px', className: 'text-center' },
                { data: 'bank', title: 'Nama Bank', width: '140px' }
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
        var tgl_awal = $panel.find('#tgl_awal').val().trim();
        var tgl_akhir = $panel.find('#tgl_akhir').val().trim();
        var tahun = '';
        var koderusun = $panel.find('#cb-rusun').val().trim();
        var jnsbayar = $panel.find('#jnsbayar').val().trim();
        var nama = $panel.find('#nama').val().trim();
        var kodetagihan = $panel.find('#kodetagihan').val().trim();

        var params = {
            option: 'export',
            action: 'excel',
            export_type: 'stream',
            tgl_awal: tgl_awal,
            tgl_akhir: tgl_akhir,
            koderusun: koderusun,
            jnsbayar: jnsbayar,
            nama: nama,
            kodetagihan: kodetagihan,
            tahun: tahun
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

    function loadRusunDropdown() {
        MyApp.ajax({ option: 'PUBLIC', action: 'rusun' }).done(function (resp) {
            if (resp.success) {
                var $cb = $panel.find('.cb-rusun');
                $cb.html('<option value="">Semua Rusun</option>');
                $.each(resp.result, function (i, item) {
                    $cb.append('<option value="' + item.koderusun + '">' + item.rusunawa + '</option>');
                });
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
//# sourceURL=LapCatatanPembayaran.js