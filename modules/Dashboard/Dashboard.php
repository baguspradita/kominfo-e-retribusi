<?php
date_default_timezone_set('Asia/Jakarta');

class Dashboard extends Database
{
    function __construct()
    {
        parent::__construct();
    }

    public function dashboard_view()
    {
        $data = array(
            'app' => array(
                'name' => defined('APP_NAME') ? APP_NAME : 'basefw',
                'title' => $this->plainTitle(defined('APP_TITLE') ? APP_TITLE : 'BASEFW'),
                'version' => $this->get('app_version', '1.0.0'),
                'env' => $this->get('app_env', 'local'),
            ),
            'stats' => array(
                'modules' => (int)$this->dbFwGetValue('SELECT COUNT(*) FROM modules WHERE active=1'),
                'users' => (int)$this->dbFwGetValue('SELECT COUNT(*) FROM users WHERE active=1'),
                'posts' => $this->safeCount('posts', "status='published'"),
                'pending_comments' => $this->safeCount('post_comments', "status='pending'"),
            ),
            'recent_posts' => $this->recentPosts(),
            'recent_logs' => $this->recentLogs(),
            'server' => array(
                'php_version' => PHP_VERSION,
                'date' => date('Y-m-d H:i:s'),
                'timezone' => date_default_timezone_get(),
            ),
        );

        echo json_encode(array('success' => true, 'result' => $data));
    }

    private function plainTitle($title)
    {
        $title = str_ireplace(array('<br>', '<br/>', '<br />'), ' ', $title);
        return trim(preg_replace('/\s+/', ' ', strip_tags($title)));
    }
    private function safeCount($table, $where = '')
    {
        try {
            $sql = 'SELECT COUNT(*) FROM ' . $table;
            if ($where !== '') {
                $sql .= ' WHERE ' . $where;
            }
            return (int)$this->dbFwGetValue($sql);
        } catch (Exception $e) {
            return 0;
        }
    }

    private function recentPosts()
    {
        try {
            $stmt = $this->dbFw->prepare("SELECT title, status, created_at, published_at FROM posts ORDER BY created_at DESC LIMIT 5");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return array();
        }
    }

private function recentLogs()
    {
        try {
            $stmt = $this->dbFw->prepare("SELECT username, module, action, date FROM log_activity ORDER BY date DESC LIMIT 5");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return array();
        }
    }

    /**
     * PUBLIC_dashboard_retribusi action (option=PUBLIC, action=dashboard_retribusi)
     * Ringkasan retribusi per tahun (par1 = tahun, default tahun tagihan terakhir):
     * - Tagihan  = SUM tagihan pada tahun tsb
     * - Terbayar = SUM tagihan yang sudah ada pembayaran validnya (rekonsiliasi via KODETAGIHANBANK,
     *              pokok saja - denda tidak dihitung, sumber sama dengan laporan piutang)
     * Trend bulanan pembayaran (JML_BAYAR) untuk chart pada tahun terpilih
     * Tanpa auth module (PUBLIC_* prefix)
     */
    public function PUBLIC_dashboard_retribusi()
    {
        $params = !empty($_POST) ? $_POST : $_GET;
        $summary = [];
        $trend = [];
        $daftarTahun = [];

        try {
            // --- Daftar tahun yang tersedia di tabel tagihan (untuk dropdown filter) ---
            $sqlTahun = "
                SELECT DISTINCT thn FROM (
                    SELECT TAHUN as thn FROM RETRIBUSI_PASAR
                    UNION SELECT TAHUNTAGIHAN FROM RETRIBUSI_RUSUNAWA
                    UNION SELECT TAHUN FROM RETRIBUSI_SAMPAH
                ) t ORDER BY thn DESC
            ";
            $tahunRows = $this->dbDataSelectAndReturnAll($sqlTahun, null, true);
            foreach ($tahunRows as $row) {
                $t = (int)$row->thn;
                if ($t > 0) {
                    $daftarTahun[] = $t;
                }
            }

            // Tahun terpilih: par1 (validasi int), default tahun tertua? tidak -> tahun terakhir di data
            $tahunParam = isset($params['par1']) ? (int)$params['par1'] : 0;
            if ($tahunParam > 0 && in_array($tahunParam, $daftarTahun, true)) {
                $tahun = $tahunParam;
            } else {
                $tahun = !empty($daftarTahun) ? $daftarTahun[0] : (int)date('Y');
            }

            // --- PASAR ---
            // Tagihan: seluruh tagihan tahun tsb. Terbayar: tagihan yang punya pembayaran valid (pokok)
            $sqlPasarTagihan = "SELECT COALESCE(SUM(TAGIHAN),0) as total FROM RETRIBUSI_PASAR WHERE TAHUN = :tahun";
            $sqlPasarBayar = "
                SELECT COALESCE(SUM(r.TAGIHAN),0) as total
                FROM RETRIBUSI_PASAR r
                WHERE r.TAHUN = :tahun
                  AND EXISTS (
                      SELECT 1 FROM PEMBAYARAN_PASAR p
                      WHERE p.KODETAGIHANBANK = r.ID_TEMPAT_USAHA
                        AND p.TAHUNTAGIHAN    = r.TAHUN
                        AND p.BULANTAGIHAN    = r.BULAN
                        AND p.JML_BAYAR IS NOT NULL
                  )
            ";
            $pasarTagihan = (float)$this->dbDataGetValue($sqlPasarTagihan, ['tahun' => $tahun]);
            $pasarBayar = (float)$this->dbDataGetValue($sqlPasarBayar, ['tahun' => $tahun]);

            // --- RUSUNAWA ---
            $sqlRusunTagihan = "SELECT COALESCE(SUM(TAGIHANSEWA),0) as total FROM RETRIBUSI_RUSUNAWA WHERE TAHUNTAGIHAN = :tahun";
            $sqlRusunBayar = "
                SELECT COALESCE(SUM(r.TAGIHANSEWA),0) as total
                FROM RETRIBUSI_RUSUNAWA r
                WHERE r.TAHUNTAGIHAN = :tahun
                  AND EXISTS (
                      SELECT 1 FROM PEMBAYARAN_RUSUNAWA p
                      WHERE p.KODETAGIHANBANK = r.KODETAGIHANBANK
                        AND p.TAHUNTAGIHAN    = r.TAHUNTAGIHAN
                        AND p.BULANTAGIHAN    = r.BULANTAGIHAN
                        AND p.JML_BAYAR IS NOT NULL
                  )
            ";
            $rusunTagihan = (float)$this->dbDataGetValue($sqlRusunTagihan, ['tahun' => $tahun]);
            $rusunBayar = (float)$this->dbDataGetValue($sqlRusunBayar, ['tahun' => $tahun]);

            // --- SAMPAH ---
            // Kunci: KODE_TAGIHAN (13 digit) = KODETAGIHANBANK (9 digit) + 2 digit tahun + 2 digit bulan
            $sqlSampahTagihan = "SELECT COALESCE(SUM(RETRIBUSI),0) as total FROM RETRIBUSI_SAMPAH WHERE TAHUN = :tahun";
            $sqlSampahBayar = "
                SELECT COALESCE(SUM(r.RETRIBUSI),0) as total
                FROM RETRIBUSI_SAMPAH r
                WHERE r.TAHUN = :tahun
                  AND EXISTS (
                      SELECT 1 FROM PEMBAYARAN_SAMPAH p
                      WHERE p.KODETAGIHANBANK = SUBSTR(r.KODE_TAGIHAN, 1, LENGTH(r.KODE_TAGIHAN) - 4)
                        AND p.TAHUNTAGIHAN    = r.TAHUN
                        AND p.BULANTAGIHAN    = r.BULAN
                        AND p.JML_BAYAR IS NOT NULL
                  )
            ";
            $sampahTagihan = (float)$this->dbDataGetValue($sqlSampahTagihan, ['tahun' => $tahun]);
            $sampahBayar = (float)$this->dbDataGetValue($sqlSampahBayar, ['tahun' => $tahun]);

            $summary = [
                'pasar' => [
                    'tagihan' => $pasarTagihan,
                    'terbayar' => $pasarBayar,
                    'persen' => $pasarTagihan > 0 ? round(($pasarBayar / $pasarTagihan) * 100, 1) : 0
                ],
                'rusunawa' => [
                    'tagihan' => $rusunTagihan,
                    'terbayar' => $rusunBayar,
                    'persen' => $rusunTagihan > 0 ? round(($rusunBayar / $rusunTagihan) * 100, 1) : 0
                ],
                'sampah' => [
                    'tagihan' => $sampahTagihan,
                    'terbayar' => $sampahBayar,
                    'persen' => $sampahTagihan > 0 ? round(($sampahBayar / $sampahTagihan) * 100, 1) : 0
                ]
            ];

            // --- TREND: total JML_BAYAR per bulan (TAHUNTAGIHAN+BULANTAGIHAN) pada tahun terpilih ---
            $sqlTrend = "
                SELECT
                    CONCAT(TAHUNTAGIHAN, '-', LPAD(BULANTAGIHAN, 2, '0')) as periode,
                    SUM(JML_BAYAR) as total_bayar
                FROM (
                    SELECT TAHUNTAGIHAN, BULANTAGIHAN, JML_BAYAR FROM PEMBAYARAN_PASAR
                    UNION ALL
                    SELECT TAHUNTAGIHAN, BULANTAGIHAN, JML_BAYAR FROM PEMBAYARAN_RUSUNAWA
                    UNION ALL
                    SELECT TAHUNTAGIHAN, BULANTAGIHAN, JML_BAYAR FROM PEMBAYARAN_SAMPAH
                ) combined
                WHERE TAHUNTAGIHAN = :tahun
                GROUP BY TAHUNTAGIHAN, BULANTAGIHAN
                ORDER BY TAHUNTAGIHAN, BULANTAGIHAN
            ";
            $trendRows = $this->dbDataSelectAndReturnAll($sqlTrend, ['tahun' => $tahun], true);

            // Buat array 12 bulan dengan default 0
            $trendData = [];
            for ($m = 1; $m <= 12; $m++) {
                $periode = $tahun . '-' . str_pad($m, 2, '0', STR_PAD_LEFT);
                $found = false;
                foreach ($trendRows as $row) {
                    if ($row->periode === $periode) {
                        $trendData[] = (float)$row->total_bayar;
                        $found = true;
                        break;
                    }
                }
                if (!$found) {
                    $trendData[] = 0;
                }
            }

            $trend = [
                'tahun' => $tahun,
                'labels' => ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'],
                'data' => $trendData
            ];

        } catch (Exception $e) {
            // Return empty on error
            $summary = [
                'pasar' => ['tagihan' => 0, 'terbayar' => 0, 'persen' => 0],
                'rusunawa' => ['tagihan' => 0, 'terbayar' => 0, 'persen' => 0],
                'sampah' => ['tagihan' => 0, 'terbayar' => 0, 'persen' => 0]
            ];
            $tahun = (int)date('Y');
            $trend = [
                'tahun' => $tahun,
                'labels' => ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'],
                'data' => array_fill(0, 12, 0)
            ];
        }

        echo json_encode([
            'success' => true,
            'result' => [
                'summary' => $summary,
                'trend' => $trend,
                'tahun' => $tahun,
                'daftar_tahun' => $daftarTahun
            ]
        ]);
    }
}