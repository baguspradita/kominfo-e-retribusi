<?php
// PembayaranBulanRusun — Fase 4B: Laporan Bulanan Pembayaran Rusunawa (port dari eRetribusi)
// Pola standar: extends Database, method data_list, export_excel, PUBLIC_rusun, PUBLIC_tahun
// prepared statement, JSON {"success","msg","result"}

class PembayaranBulanRusun extends Database
{
    public function __construct()
    {
        parent::__construct();
    }

    public function uninject($string) {
       $string = stripslashes(strip_tags(str_replace(' ', '-', $string))); 
       return preg_replace('/[^A-Za-z0-9\-]/', '', $string);
    }

    /**
     * data_list action (option=data, action=list)
     * Parameter: tahun, koderusun
     * Return pivot 12 bulan
     * Menggunakan ROW_NUMBER() OVER (PARTITION BY ...) - MySQL 8 support
     */
    public function data_list($array = false)
    {
        $params = !empty($_POST) ? $_POST : $_GET;

        $tahun     = strip_tags(trim($this->uninject($params['tahun'] ?? '')));
        $th_str    = strip_tags(trim(substr($params['tahun'] ?? '', 2, 2)));
        $koderusun = strip_tags(trim($this->uninject($params['koderusun'] ?? '')));

        if ($tahun === '' || $koderusun === '') {
            if (!$array) {
                echo '{"success":false,"total":0,"result":null,"msg":"Parameter Tahun dan Rusunawa wajib diisi!!"}';
            }
            return [];
        }

        // Query utama: data penghuni unik (rn=1)
        // SUBSTR(rp.KODETAGIHANBANK, 0, 9) Oracle -> SUBSTR(rp.KODETAGIHANBANK, 1, 9) MySQL
        // SUBSTR(rp.KODEALAMAT, 1, 5), TO_NUMBER(SUBSTR(rp.KODEALAMAT, 7, 2)) -> MySQL compatible
        $sql = "
        SELECT s.* FROM (
            SELECT DISTINCT
                rp.KODEALAMAT AS no_dasaran,
                rp.PENGHUNI AS penghuni,
                rp.KODERUSUN AS koderusun,
                ROW_NUMBER() OVER (PARTITION BY rp.KODEALAMAT ORDER BY rp.PENGHUNI DESC) AS rn,
                SUBSTR(rp.KODETAGIHANBANK, 1, 9) AS kode
            FROM RETRIBUSI_RUSUNAWA rp 
            WHERE rp.TAHUNTAGIHAN = :tahun
                AND rp.KODERUSUN = :koderusun
            ORDER BY SUBSTR(rp.KODEALAMAT, 1, 5), CAST(SUBSTR(rp.KODEALAMAT, 7, 2) AS UNSIGNED)
        ) s WHERE s.rn = 1
        ";

        $bind = [
            'tahun' => $tahun,
            'koderusun' => $koderusun
        ];

        $result = $this->dbDataSelectAndReturnAll($sql, $bind, true);

        $rows = [];

        foreach ($result as $val) {
            $tagihan = [];

            // 12 query per bulan (pertahankan perilaku sumber)
            for ($x = 1; $x <= 12; $x++) {
                $bulan_str = str_pad($x, 2, "0", STR_PAD_LEFT);
                // KODETAGIHANBANK = SUBSTR(kode, 0, 9) + th_str + bulan (Oracle 0-based -> MySQL 1-based)
                $kode_tagihan = substr($val->kode, 0, 9) . $th_str . $bulan_str;
                
                $sql_bulan = "
                    SELECT p1.JML_BAYAR AS jumlah 
                    FROM PEMBAYARAN_RUSUNAWA p1 
                    WHERE p1.TAHUNTAGIHAN = :tahun
                    AND p1.KODETAGIHANBANK = :kode_tagihan
                ";
                $bulan_params = [
                    'tahun' => $tahun,
                    'kode_tagihan' => $kode_tagihan
                ];

                $bulan_result = $this->dbDataSelectAndReturnAll($sql_bulan, $bulan_params, true);
                if (count($bulan_result) == 1) {
                    $tagihan[] = $bulan_result[0]->jumlah;
                } else {
                    $tagihan[] = 0;
                }
            }

            $val->bulan1  = $tagihan[0];
            $val->bulan2  = $tagihan[1];
            $val->bulan3  = $tagihan[2];
            $val->bulan4  = $tagihan[3];
            $val->bulan5  = $tagihan[4];
            $val->bulan6  = $tagihan[5];
            $val->bulan7  = $tagihan[6];
            $val->bulan8  = $tagihan[7];
            $val->bulan9  = $tagihan[8];
            $val->bulan10 = $tagihan[9];
            $val->bulan11 = $tagihan[10];
            $val->bulan12 = $tagihan[11];

            $val->total = array_sum($tagihan);

            $rows[] = $val;
        }

        if ($array) {
            return $rows;
        }

        if (empty($rows)) {
            echo '{"success":true,"total":0,"result":[],"empty":true,"msg":"Data tidak ditemukan!!"}';
        } else {
            // Format response untuk jsGrid: { data: [...], itemsCount: N }
            $result_data = [
                'data' => $rows,
                'itemsCount' => count($rows)
            ];
            echo json_encode(['success' => true, 'msg' => 'OK', 'result' => $result_data]);
        }
    }

    /**
     * PUBLIC_rusun action (option=PUBLIC, action=rusun)
     * Dropdown rusunawa dari data RETRIBUSI_RUSUNAWA (distinct KODERUSUN, RUSUNAWA)
     */
    public function PUBLIC_rusun()
    {
        $sql = "SELECT DISTINCT KODERUSUN as koderusun, RUSUNAWA as rusunawa FROM RETRIBUSI_RUSUNAWA ORDER BY RUSUNAWA";
        $result = $this->dbDataSelectAndReturnAll($sql, null, true);
        echo json_encode(['success' => true, 'result' => $result ?: []]);
    }

    /**
     * PUBLIC_tahun action (option=PUBLIC, action=tahun)
     * Dropdown tahun
     */
    public function PUBLIC_tahun()
    {
        $tahun = ['2015','2016','2017','2018','2019','2020','2021','2022','2023','2024'];
        echo '{"success":true,"result":' . json_encode($tahun) . '}';
    }

    /**
     * export_excel action (option=export, action=excel)
     * Panggil data_list internal untuk isi excel
     */
    public function export_excel()
    {
        $params = !empty($_POST) ? $_POST : $_GET;

        $data = $this->data_list(true);

        // Nama rusun untuk header
        $rusun_map = [
            'MG' => 'MRANGGEN',
            'GM' => 'GEMAWANG',
            'DB' => 'DABAG',
            'JK' => 'JONGKE'
        ];
        $rusun = $rusun_map[$params['koderusun']] ?? $params['koderusun'];

        $xlsExp = $this->createExcelExport('PembayaranBulanRusun', 'Template.xlsx');

        $xlsExp->sheet->setCellValue("A2", "DATA E-RETRIBUSI RUSUNAWA " . $rusun);
        $xlsExp->sheet->setCellValue("A3", "TAHUN " . date("Y"));

        $total = count($data);
        if ($total > 0) {
            $rowStart = 9;
            $total_bulan = array_fill(1, 12, 0);
            $total_tagihan = 0;
            
            for ($i = 0; $i < $total; $i++) {
                $xlsExp->sheet->insertNewRowBefore($rowStart);
                $xlsExp->sheet->setCellValue("A$rowStart", $i + 1);
                $xlsExp->sheet->setCellValue("B$rowStart", $data[$i]->penghuni);
                $xlsExp->sheet->setCellValue("C$rowStart", $data[$i]->no_dasaran);
                $xlsExp->sheet->setCellValue("D$rowStart", $data[$i]->koderusun);
                
                for ($b = 1; $b <= 12; $b++) {
                    $col = chr(ord('E') + $b - 1);
                    $val = $data[$i]->{'bulan' . $b};
                    $xlsExp->sheet->setCellValue("{$col}$rowStart", number_format($val, 2));
                    $total_bulan[$b] += $val;
                }
                
                $xlsExp->sheet->setCellValue("Q$rowStart", number_format($data[$i]->total, 2));
                $total_tagihan += $data[$i]->total;
                $rowStart++;
            }

            $rowTotal = $rowStart;
            
            for ($b = 1; $b <= 12; $b++) {
                $col = chr(ord('E') + $b - 1);
                $xlsExp->sheet->setCellValue("{$col}$rowTotal", number_format($total_bulan[$b], 2));
            }

            $xlsExp->sheet->setCellValue("Q$rowTotal", number_format($total_tagihan, 2));
            $xlsExp->sheet->setCellValue("A$rowTotal", "Total");
            $xlsExp->sheet->mergeCells("A$rowTotal:D$rowTotal");

            echo $xlsExp->saveReport('Rekap_Laporan.xlsx', false);
        } else {
            echo '{"success":false,"msg":"Gagal export data"}';
        }
    }
}