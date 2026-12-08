<?php
// LapPiutangPasar — Fase 4D: Laporan Piutang Pasar (port dari eRetribusi)
// Pola standar: extends Database, method data_list, export_excel, PUBLIC_pasar
// prepared statement, JSON {"success","total","result"}

class LapPiutangPasar extends Database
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
     * Bug fix sumber: duplikat !empty($bulanawal) -> perbaiki ke !empty($bulanawal) || !empty($bulanakhir)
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
        // Diperbaiki: !empty($bulanawal) || !empty($bulanakhir) || !empty($tahunawal) || !empty($tahunakhir)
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
            rr.NAMA_PEDAGANG AS nama,
            CONCAT(CONCAT(rr.PASAR, ' '), rr.NO_DASARAN) AS alamat,
            rr.TAHUN AS tahun,
            rr.BULAN AS bulan,
            rr.ID_TEMPAT_USAHA AS kodebank,
            rr.TAGIHAN AS tagihan,
            pr.JML_BAYAR AS jml_bayar,
            rr.KIOS_1,
            rr.LOS,
            rr.LEREPAN,
            rr.AIR,
            rr.SAMPAH,
            rr.RESTO,
            rr.KIOS_2,
            rr.LISTRIK,
            rr.MCK,
            rr.PELATARAN,
            rr.PHPTD 
        FROM RETRIBUSI_PASAR rr
        LEFT OUTER JOIN PEMBAYARAN_PASAR pr 
            ON pr.TAHUNTAGIHAN = rr.TAHUN
            AND pr.KODETAGIHANBANK = rr.ID_TEMPAT_USAHA
        $where
        AND pr.JML_BAYAR IS NULL
        ORDER BY rr.TAHUN DESC, rr.BULAN DESC, rr.NAMA_PEDAGANG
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
                'alamat'    => $obj->alamat,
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
     * PUBLIC_pasar action (option=PUBLIC, action=pasar)
     * Dropdown pasar dari tabel pasar (DB FW)
     */
    public function PUBLIC_pasar()
    {
        $sql = "SELECT kodepasar, pasar FROM pasar ORDER BY pasar";
        $result = $this->dbFwSelectAndReturnAll($sql, null, true);
        echo json_encode(['success' => true, 'result' => $result ?: []]);
    }

    /**
     * PUBLIC_tahun action (option=PUBLIC, action=tahun)
     * Dropdown tahun untuk filter laporan piutang pasar
     */
    public function PUBLIC_tahun()
    {
        $tahun = range(2015, (int)date('Y') + 1);
        echo json_encode(['success' => true, 'result' => $tahun]);
    }

    /**
     * export_excel action (option=export, action=excel)
     * rowStart=7, kolom A..G: nomor, nama, alamat, tahun, bulan, kodebank, tagihan
     * A3 = tahun berjalan
     * saveReport('Laporan_Piutang_Pasar.xlsx', false)
     */
    public function export_excel()
    {
        $params = !empty($_POST) ? $_POST : $_GET;
        $tahun = date("Y");

        $data = $this->data_list(true);

        $xlsExp = $this->createExcelExport($params['Module'], 'Template.xlsx');
        $total = count($data);

        $xlsExp->sheet->setCellValue("A3", $tahun);

        if ($total > 0) {
            $rowStart = 7;
            for ($i = 0; $i < $total; $i++) {
                $xlsExp->sheet->insertNewRowBefore($rowStart);
                $xlsExp->sheet->setCellValue("A$rowStart", $i + 1);
                $xlsExp->sheet->setCellValue("B$rowStart", $data[$i]->nama);
                $xlsExp->sheet->setCellValue("C$rowStart", $data[$i]->alamat);
                $xlsExp->sheet->setCellValue("D$rowStart", $data[$i]->tahun);
                $xlsExp->sheet->setCellValue("E$rowStart", $data[$i]->bulan);
                $xlsExp->sheet->setCellValue("F$rowStart", $data[$i]->kodebank);
                $xlsExp->sheet->setCellValue("G$rowStart", number_format($data[$i]->tagihan, 2));
                $rowStart++;
            }

            echo $xlsExp->saveReport('Laporan_Piutang_Pasar.xlsx', false);
        } else {
            echo '{"success":false,"msg":"Gagal export data"}';
        }
    }
}