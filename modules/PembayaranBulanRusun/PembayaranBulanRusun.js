// PembayaranBulanRusun — Migrasi ke DataTables 1.10.19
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
        var $table = $panel.find('.table-pembayaran-rusun');
        var $overlay = $panel.find('.overlay');
        var dtTable = null;

    // Year picker init
    $(".yearpicker").datepicker({
        format: "yyyy",
        viewMode: "years",
        minViewMode: "years",
        autoclose: true,
        todayHighlight: true
    });

    // Load dropdown rusunawa
    loadRusunDropdown();
    loadTahunDropdown();

    // Event binding (namespaced)
    $panel.off('click.pembayaranBulanRusun')
        .on('click.pembayaranBulanRusun', '#btnTampil', function () {
            initDataTable();
        })
        .on('click.pembayaranBulanRusun', '#cetak_excel', function () {
            exportExcel();
        });

    function initDataTable() {
        var tahun = $panel.find('#cb-tahun').val().trim();
        var koderusun = $panel.find('#cb-rusun').val().trim();
        var $notif = $panel.find('#notif');

        if (tahun === '') {
            $notif.show();
            $panel.find('#message').html('<div class="alert alert-warning"><i class="bx bx-error-circle me-2"></i>Kolom <b>Tahun</b> harus terisi !!</div>');
            return;
        } else if (koderusun === '') {
            $notif.show();
            $panel.find('#message').html('<div class="alert alert-warning"><i class="bx bx-error-circle me-2"></i>Kolom <b>Rusunawa</b> harus terisi !!</div>');
            return;
        } else {
            $notif.hide();
        }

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
                    d.koderusun = koderusun;
                    d.tahun = tahun;
                },
                dataSrc: function (resp) {
                    $overlay.addClass('d-none');
                    if (resp.success && !resp.empty) {
                        return (resp.result && resp.result.data) || [];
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
                { data: 'penghuni', title: 'Nama Penghuni', width: '180px' },
                { data: 'no_dasaran', title: 'No Rusunawa', width: '130px', className: 'text-center' },
                { data: 'koderusun', title: 'Kode Rusun', width: '100px', className: 'text-center' },
                { data: 'bulan1', title: 'Januari', width: '100px', className: 'text-end', render: DTRender.number(2) },
                { data: 'bulan2', title: 'Februari', width: '90px', className: 'text-end', render: DTRender.number(2) },
                { data: 'bulan3', title: 'Maret', width: '90px', className: 'text-end', render: DTRender.number(2) },
                { data: 'bulan4', title: 'April', width: '90px', className: 'text-end', render: DTRender.number(2) },
                { data: 'bulan5', title: 'Mei', width: '90px', className: 'text-end', render: DTRender.number(2) },
                { data: 'bulan6', title: 'Juni', width: '90px', className: 'text-end', render: DTRender.number(2) },
                { data: 'bulan7', title: 'Juli', width: '90px', className: 'text-end', render: DTRender.number(2) },
                { data: 'bulan8', title: 'Agustus', width: '90px', className: 'text-end', render: DTRender.number(2) },
                { data: 'bulan9', title: 'September', width: '100px', className: 'text-end', render: DTRender.number(2) },
                { data: 'bulan10', title: 'Oktober', width: '90px', className: 'text-end', render: DTRender.number(2) },
                { data: 'bulan11', title: 'November', width: '90px', className: 'text-end', render: DTRender.number(2) },
                { data: 'bulan12', title: 'Desember', width: '90px', className: 'text-end', render: DTRender.number(2) },
                { 
                    data: 'total', 
                    title: 'Jumlah', 
                    width: '120px', 
                    className: 'text-end fw-bold', 
                    render: function (data, type, row, meta) {
                        if (type === 'display') {
                            return '<strong>' + DTRender.number(2)(data, type, row, meta) + '</strong>';
                        }
                        return DTRender.number(2)(data, type, row, meta);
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

    function exportExcel() {
        var tahun = $panel.find('#cb-tahun').val().trim();
        var koderusun = $panel.find('#cb-rusun').val().trim();
        var $notif = $panel.find('#notif');

        if (tahun === '') {
            $notif.show();
            $panel.find('#message').html('<div class="alert alert-warning"><i class="bx bx-error-circle me-2"></i>Kolom <b>Tahun</b> harus terisi !!</div>');
            return;
        } else if (koderusun === '') {
            $notif.show();
            $panel.find('#message').html('<div class="alert alert-warning"><i class="bx bx-error-circle me-2"></i>Kolom <b>Rusunawa</b> harus terisi !!</div>');
            return;
        } else {
            $notif.hide();
        }

        var params = {
            option: 'export',
            action: 'excel',
            export_type: 'stream',
            koderusun: koderusun,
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
                $cb.html('<option value="">-- Pilih Rusunawa --</option>');
                $.each(resp.result, function (i, item) {
                    $cb.append('<option value="' + item.koderusun + '">' + item.rusunawa + '</option>');
                });
            }
        });
    }

    function loadTahunDropdown() {
        MyApp.ajax({ option: 'PUBLIC', action: 'tahun' }).done(function (resp) {
            if (resp.success) {
                // Yearpicker is input, not select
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
//# sourceURL=PembayaranBulanRusun.js