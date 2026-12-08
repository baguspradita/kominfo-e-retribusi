<?php
// PembayaranBulanPasar — Fase 4B: Laporan Bulanan Pembayaran Pasar (port dari eRetribusi)
// Pola standar: extends Database, method data_list, export_excel, PUBLIC_pasar, PUBLIC_tahun
// prepared statement, JSON {"success","msg","result"}

class PembayaranBulanPasar extends Database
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
     * Parameter: tahun, kodepasar
     * Return pivot 12 bulan
     */
    public function data_list($array = false)
    {
        $params = !empty($_POST) ? $_POST : $_GET;

        $tahun    = strip_tags(trim($this->uninject($params['tahun'] ?? '')));
        $th_str   = strip_tags(trim(substr($params['tahun'] ?? '', 2, 2)));
        $kodepasar = strip_tags(trim($this->uninject($params['kodepasar'] ?? '')));

        if ($tahun === '' || $kodepasar === '') {
            if (!$array) {
                echo '{"success":false,"total":0,"result":null,"msg":"Parameter Tahun dan Pasar wajib diisi!!"}';
            }
            return [];
        }

        $bind = [];
        $where = 'WHERE 1=1 ';

        // Bug/quirk dari sumber: REPLACE(rp.PASAR,' ','-') untuk pasar spesifik
        if ($kodepasar !== '') {
            $special = ['Sleman-Unit-1', 'Pasar-Jangkang', 'Tempel-Induk', 'Kuliner-Godean', 
                       'Resto-Sardjito', 'Resto-Mrican', 'Sleman-Unit-2', 'Tempel-Buah'];
            if (in_array($kodepasar, $special)) {
                $where .= " AND REPLACE(rp.PASAR, ' ', '-') = :kodepasar ";
            } else {
                $where .= " AND rp.PASAR = :kodepasar ";
            }
            $bind['kodepasar'] = $kodepasar;
        }
        if ($tahun !== '') {
            $where .= " AND rp.TAHUN = :tahun ";
            $bind['tahun'] = $tahun;
        }

        // Query utama: data pedagang
        // SUBSTR(rp.ID_TEMPAT_USAHA, 0, 12) Oracle -> SUBSTR(rp.ID_TEMPAT_USAHA, 1, 12) MySQL
        $sql = "
        SELECT DISTINCT
            rp.NO_DASARAN AS no_dasaran,
            rp.NAMA_PEDAGANG AS nama_pedagang,
            rp.PASAR AS pasar,
            SUBSTR(rp.ID_TEMPAT_USAHA, 1, 12) as kode
        FROM RETRIBUSI_PASAR rp
        $where
        ORDER BY rp.NO_DASARAN
        ";

        $result = $this->dbDataSelectAndReturnAll($sql, $bind, true);

        $rows = [];

        foreach ($result as $val) {
            $tagihan = [];

            // 12 query per bulan (pertahankan perilaku sumber)
            for ($x = 1; $x <= 12; $x++) {
                $bulan_str = str_pad($x, 2, "0", STR_PAD_LEFT);
                // KODETAGIHANBANK = SUBSTR(kode, 0, 12) + th_str + bulan (Oracle 0-based -> MySQL 1-based)
                $kode_tagihan = substr($val->kode, 0, 12) . $th_str . $bulan_str;
                
                $sql_bulan = "
                    SELECT p1.JML_BAYAR AS jumlah 
                    FROM PEMBAYARAN_PASAR p1 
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
     * PUBLIC_pasar action (option=PUBLIC, action=pasar)
     * Dropdown pasar dari tabel master pasar (Framework DB)
     */
    public function PUBLIC_pasar()
    {
        $sql = "SELECT kodepasar, pasar FROM pasar ORDER BY pasar";
        $result = $this->dbFwSelectAndReturnAll($sql, null, true);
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

        $xlsExp = $this->createExcelExport('PembayaranBulanPasar', 'Template.xlsx');

        $xlsExp->sheet->setCellValue("A3", date("d/m/Y"));

        $total = count($data);
        if ($total > 0) {
            $rowStart = 9;
            $total_bulan = array_fill(1, 12, 0);
            $total_tagihan = 0;
            
            for ($i = 0; $i < $total; $i++) {
                $xlsExp->sheet->insertNewRowBefore($rowStart);
                $xlsExp->sheet->setCellValue("A$rowStart", $i + 1);
                $xlsExp->sheet->setCellValue("B$rowStart", $data[$i]->nama_pedagang);
                $xlsExp->sheet->setCellValue("C$rowStart", $data[$i]->no_dasaran);
                $xlsExp->sheet->setCellValue("D$rowStart", $data[$i]->pasar);
                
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