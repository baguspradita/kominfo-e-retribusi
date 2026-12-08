// CatatanPembayaran — Fase 4B: Catatan Pembayaran Rusunawa
// Pola standar: IIFE + MyApp.module, .off('ns').on('ns'), MyApp.ajax, MyApp.$me(), //# sourceURL=
(function () {
    MyApp.renderMainTpl();
    MyApp.loadModuleCss('style.css');

    var $panel = MyApp.$me();
    var $overlay = $panel.find('.overlay');
    var $body = $panel.find('#body');

    // Year picker init
    $(".yearpicker").datepicker({
        format: "yyyy",
        viewMode: "years",
        minViewMode: "years",
        autoclose: true,
        todayHighlight: true
    });

    // Event binding (namespaced)
    $panel.off('click.catatanPembayaran')
        .on('click.catatanPembayaran', '#btnTampil', function () {
            var kode_tagihan = $panel.find('#kode_tagihan').val().trim();
            var tahun = $panel.find('#tahun').val().trim();
            var invoice_id = $panel.find('#invoice_id').val().trim();

            if (kode_tagihan === '') {
                showToast('Kode Tagihan Bank wajib diisi!', 'warning');
                return;
            }

            var params = {
                option: 'generate',
                action: 'list',
                kode_tagihan: kode_tagihan,
                tahun: tahun,
                invoice_id: invoice_id
            };

            $overlay.removeClass('d-none');
            MyApp.ajax(params).done(function (resp) {
                $overlay.addClass('d-none');
                if (resp.success && !resp.empty) {
                    renderResult(resp.result);
                } else {
                    showToast(resp.msg || 'Data tidak ditemukan', 'danger');
                    $body.html('');
                }
            }).fail(function () {
                $overlay.addClass('d-none');
                showToast('Error koneksi server', 'danger');
            });
        });

    function renderResult(data) {
        if (!data || data.length === 0) {
            $body.html('<div class="alert alert-info">Tidak ada data pembayaran</div>');
            return;
        }

        var first = data[0];
        var template =
            '<div style="text-align:center;font-size:13pt;font-weight:bold; text-transform: uppercase; margin-bottom: 15px;">SURAT CATATAN PEMBAYARAN</div>' +
            '<div class="box-body">' +
                '<div class="kop mb-3">' +
                    '<table class="table table-borderless">' +
                        '<tr><td>Kode Bayar</td><td>:</td><td>{{nop}}</td></tr>' +
                        '<tr><td>Alamat</td><td>:</td><td>{{alamat}}</td></tr>' +
                        '<tr><td>Nama WP SPPT</td><td>:</td><td>{{nama}}</td></tr>' +
                    '</table>' +
                '</div>' +
                '<div class="table-responsive">' +
                    '<table class="table table-striped table-bordered table-hover">' +
                        '<thead class="table-primary">' +
                            '<tr>' +
                                '<th style="width: 50px;">No</th>' +
                                '<th style="width: 80px;">Tahun</th>' +
                                '<th style="width: 80px;">Bulan</th>' +
                                '<th style="width: 150px;">Kode Tagihan</th>' +
                                '<th style="width: 130px;" class="text-end">Retribusi Sewa</th>' +
                                '<th style="width: 130px;" class="text-end">Jumlah Bayar</th>' +
                                '<th style="width: 120px;">Tanggal Bayar</th>' +
                                '<th>Bank</th>' +
                            '</tr>' +
                        '</thead>' +
                        '<tbody>' +
                            '{{#value}}' +
                                '<tr>' +
                                    '<td class="text-center">{{nomor}}</td>' +
                                    '<td class="text-center">{{tahun}}</td>' +
                                    '<td class="text-center">{{bulan}}</td>' +
                                    '<td class="text-center">{{kodebank}}</td>' +
                                    '<td class="text-end">{{pbb}}</td>' +
                                    '<td class="text-end">{{jml_bayar}}</td>' +
                                    '<td class="text-center">{{tgl_bayar}}</td>' +
                                    '<td>{{bank}}</td>' +
                                '</tr>' +
                            '{{/value}}' +
                        '</tbody>' +
                    '</table>' +
                '</div>' +
            '</div>';

        var html = Mustache.to_html(template, {
            nama: first.nama,
            nop: first.nop,
            alamat: first.alamat,
            value: data
        });
        $body.html(html);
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
})();
//# sourceURL=CatatanPembayaran.js