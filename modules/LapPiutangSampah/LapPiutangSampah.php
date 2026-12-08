<?php
// LapPiutangSampah — Fase 4D: Laporan Piutang Sampah (port dari eRetribusi)
// Pola standar: extends Database, method data_list, export_excel
// prepared statement, JSON {"success","total","result"}

class LapPiutangSampah extends Database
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
     * Filter: bulanawal, bulanakhir, tahunawal, tahunakhir
     * Piutang = tagihan TANPA pembayaran: LEFT JOIN ... WHERE pr.JML_BAYAR IS NULL
     * Bug fix sumber: duplikat !empty($bulanawal) -> perbaiki
     * Oracle || (concat) -> MySQL CONCAT
     */
    public function data_list($array = false)
    {
        $params = !empty($_POST) ? $_POST : $_GET;

        $bulanawal  = strip_tags(trim($this->uninject($params['bulanawal'] ?? '')));
        $bulanakhir = strip_tags(trim($this->uninject($params['bulanakhir'] ?? '')));
        $tahunawal  = strip_tags(trim($this->uninject($params['tahunawal'] ?? '')));
        $tahunakhir = strip_tags(trim($this->uninject($params['tahunakhir'] ?? '')));

        $bind = [];
        $where = 'WHERE 1=1 ';

        // Bug fix: sumber memiliki duplikat !empty($bulanawal) || !empty($bulanawal)
        if (!empty($bulanawal) || !empty($bulanakhir) || !empty($tahunawal) || !empty($tahunakhir)) {
            $where .= "AND rr.BULAN BETWEEN :bulanawal AND :bulanakhir ";
            $where .= "AND rr.TAHUN BETWEEN :tahunawal AND :tahunakhir ";
            $bind['bulanawal']  = $bulanawal ?: '01';
            $bind['bulanakhir'] = $bulanakhir ?: '12';
            $bind['tahunawal']  = $tahunawal ?: '1900';
            $bind['tahunakhir'] = $tahunakhir ?: '9999';
        }

        $sql = "
        SELECT 
            rr.NAMA_PELANGGAN as nama,  
            rr.TAHUN as tahun, 
            rr.BULAN as bulan,
            CONCAT(rr.A, rr.B, rr.C, rr.D, rr.E, rr.F, rr.G, rr.H, rr.I) as kodebank, 
            rr.RETRIBUSI as tagihan, 
            pr.JML_BAYAR as jml_bayar, 
            pr.TGL_BAYAR as tanggal
        FROM RETRIBUSI_SAMPAH rr
        LEFT OUTER JOIN PEMBAYARAN_SAMPAH pr 
            ON pr.TAHUNTAGIHAN = rr.TAHUN 
            AND pr.BULANTAGIHAN = rr.BULAN
            AND pr.KODETAGIHANBANK = CONCAT(rr.A, rr.B, rr.C, rr.D, rr.E, rr.F, rr.G, rr.H, rr.I)
        $where
        AND pr.JML_BAYAR IS NULL
        ORDER BY rr.TAHUN DESC, rr.BULAN DESC, rr.NAMA_PELANGGAN
        ";

        $result = $this->dbDataSelectAndReturnAll($sql, $bind, true);

        if ($array) {
            return $result;
        }

        $rows = [];
        $i = 1;
        foreach ($result as $obj) {
            $rows[] = [
                'nomor'     => $i++,
                'tahun'     => $obj->tahun,
                'bulan'     => $obj->bulan,
                'tagihan'   => number_format($obj->tagihan, 2),
                'jml_bayar' => number_format($obj->jml_bayar, 2),
                'nama'      => $obj->nama,
                'kodebank'  => $obj->kodebank,
            ];
        }

        if (empty($rows)) {
            echo '{"success":true,"total":0,"result":[],"empty":true,"msg":"Data tidak ditemukan!!"}';
        } else {
            echo '{"success":true,"total":' . count($rows) . ',"result":' . json_encode($rows) . '}';
        }
    }

    /**
     * PUBLIC_tahun action (option=PUBLIC, action=tahun)
     * Dropdown tahun untuk filter laporan piutang sampah
     */
    public function PUBLIC_tahun()
    {
        $tahun = range(2015, (int)date('Y') + 1);
        echo json_encode(['success' => true, 'result' => $tahun]);
    }

    /**
     * export_excel action (option=export, action=excel)
     * rowStart=5, kolom A..F: nomor, nama, tahun, bulan, kodebank, tagihan
     * saveReport('Laporan_Piutang_Sampah.xlsx', false)
     */
    public function export_excel()
    {
        $params = !empty($_POST) ? $_POST : $_GET;

        $data = $this->data_list(true);

        $xlsExp = $this->createExcelExport($params['Module'], 'Template.xlsx');
        $total = count($data);

        if ($total > 0) {
            $rowStart = 5;
            for ($i = 0; $i < $total; $i++) {
                $xlsExp->sheet->insertNewRowBefore($rowStart);
                $xlsExp->sheet->setCellValue("A$rowStart", $i + 1);
                $xlsExp->sheet->setCellValue("B$rowStart", $data[$i]->nama);
                $xlsExp->sheet->setCellValue("C$rowStart", $data[$i]->tahun);
                $xlsExp->sheet->setCellValue("D$rowStart", $data[$i]->bulan);
                $xlsExp->sheet->setCellValue("E$rowStart", $data[$i]->kodebank);
                $xlsExp->sheet->setCellValue("F$rowStart", number_format($data[$i]->tagihan, 2));
                $rowStart++;
            }

            echo $xlsExp->saveReport('Laporan_Piutang_Sampah.xlsx', false);
        } else {
            echo '{"success":false,"msg":"Gagal export data"}';
        }
    }
}