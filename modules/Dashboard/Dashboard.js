(function() {
    MyApp.renderMainTpl();
    MyApp.loadModuleCss('style.css?v=20260910-retribusi-only');

    function numberFormat(val) {
        if (val === null || val === undefined || val === '') return '0';
        return Number(val).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function renderTahunFilter(tahunAktif, daftarTahun) {
        var root = MyApp.$me();
        var $sel = root.find('#retribusi-tahun');
        if (!$sel.length) return;
        var list = (daftarTahun && daftarTahun.length) ? daftarTahun : [tahunAktif];
        var cur = $sel.val();
        $sel.empty();
        $.each(list, function(_, t) {
            $sel.append($('<option>').val(t).text(t));
        });
        $sel.val(tahunAktif || cur || list[0]);
    }

    function renderRetribusiSummary(data) {
        var root = MyApp.$me();
        var summary = data.summary || {};
        var trend = data.trend || {};

        var tahunTerpilih = data.tahun || trend.tahun || '';
        renderTahunFilter(tahunTerpilih, data.daftar_tahun);
        root.find('#retribusi-tahun-badge').text(tahunTerpilih || '-');
        root.find('#retribusi-trend-tahun').text(tahunTerpilih || '-');

        var pasarTagihan = summary.pasar ? summary.pasar.tagihan : 0;
        var pasarTerbayar = summary.pasar ? summary.pasar.terbayar : 0;
        var pasarPersen = summary.pasar ? summary.pasar.persen : 0;

        var rusunTagihan = summary.rusunawa ? summary.rusunawa.tagihan : 0;
        var rusunTerbayar = summary.rusunawa ? summary.rusunawa.terbayar : 0;
        var rusunPersen = summary.rusunawa ? summary.rusunawa.persen : 0;

        var sampahTagihan = summary.sampah ? summary.sampah.tagihan : 0;
        var sampahTerbayar = summary.sampah ? summary.sampah.terbayar : 0;
        var sampahPersen = summary.sampah ? summary.sampah.persen : 0;

        root.find('.retribusi-pasar-tagihan').text(numberFormat(pasarTagihan));
        root.find('.retribusi-pasar-terbayar').text(numberFormat(pasarTerbayar));
        root.find('.retribusi-pasar-progress').css('width', pasarPersen + '%');
        root.find('.retribusi-pasar-persen').text(pasarPersen + '%');

        root.find('.retribusi-rusunawa-tagihan').text(numberFormat(rusunTagihan));
        root.find('.retribusi-rusunawa-terbayar').text(numberFormat(rusunTerbayar));
        root.find('.retribusi-rusunawa-progress').css('width', rusunPersen + '%');
        root.find('.retribusi-rusunawa-persen').text(rusunPersen + '%');

        root.find('.retribusi-sampah-tagihan').text(numberFormat(sampahTagihan));
        root.find('.retribusi-sampah-terbayar').text(numberFormat(sampahTerbayar));
        root.find('.retribusi-sampah-progress').css('width', sampahPersen + '%');
        root.find('.retribusi-sampah-persen').text(sampahPersen + '%');

        initRetribusiChart(trend);
    }

    function initRetribusiChart(trend) {
        var container = document.getElementById('retribusiTrendChart');
        if (!container) return;

        if (window.retribusiChartInstance) {
            window.retribusiChartInstance.destroy();
            window.retribusiChartInstance = null;
        }

        var labels = trend.labels || ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        var data = trend.data || [];
        var tahun = trend.tahun || new Date().getFullYear();

        if (typeof Highcharts !== 'undefined') {
            window.retribusiChartInstance = Highcharts.chart(container, {
                chart: { type: 'area', height: 280 },
                title: { text: null },
                xAxis: { categories: labels },
                yAxis: {
                    title: { text: 'Total Pembayaran' },
                    labels: {
                        formatter: function () { return numberFormat(this.value); }
                    }
                },
                legend: { enabled: true },
                tooltip: {
                    valueDecimals: 2,
                    formatter: function () {
                        return '<b>' + this.x + ' ' + tahun + '</b><br/>' + this.series.name + ': Rp ' + numberFormat(this.y);
                    }
                },
                plotOptions: {
                    area: {
                        fillOpacity: 0.1,
                        marker: { radius: 4 }
                    }
                },
                series: [{ name: 'Pembayaran', data: data, color: '#2f7dba', lineWidth: 2 }],
                credits: { enabled: false }
            });
        } else if (typeof ApexCharts !== 'undefined') {
            var chartOptions = {
                chart: { type: 'area', height: 280 },
                series: [{ name: 'Pembayaran', data: data }],
                xaxis: { categories: labels },
                yaxis: {
                    labels: {
                        formatter: function(val) { return numberFormat(val); }
                    }
                },
                tooltip: {
                    y: { formatter: function(val) { return 'Rp ' + numberFormat(val); } }
                },
                colors: ['#2f7dba'],
                fill: { type: 'gradient', opacity: 0.1 },
                stroke: { curve: 'smooth', width: 2 }
            };
            window.retribusiChartInstance = new ApexCharts(container, chartOptions);
            window.retribusiChartInstance.render();
        } else {
            container.parentNode.innerHTML += '<div class="text-center text-muted py-4">Chart library tidak tersedia.</div>';
        }
    }

    function loadRetribusi(tahun) {
        var param = { option: 'PUBLIC', action: 'dashboard_retribusi' };
        if (tahun) param.par1 = tahun;
        MyApp.ajax(param).done(function(resp) {
            if (resp.success && resp.result) {
                renderRetribusiSummary(resp.result);
            }
        });
    }

    loadRetribusi();

    MyApp.$me().off('change', '#retribusi-tahun').on('change', '#retribusi-tahun', function() {
        loadRetribusi($(this).val());
    });
}());
//# sourceURL=Dashboard.js