<?php
// LapCatatanPembayaran — Fase 4D: Laporan Catatan Pembayaran Rusunawa (port dari eRetribusi)
// Pola standar: extends Database, method data_list, export_excel, generate_list (alias), PUBLIC_rusun
// prepared statement, JSON {"success","total","result"} untuk data_list, {"success","msg","result"} untuk generate_list

class LapCatatanPembayaran extends Database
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
     * Filter: tahun, tgl_awal, tgl_akhir, koderusun, nama, kodetagihan, jnsbayar
     */
    public function data_list($array = false)
    {
        $params = !empty($_POST) ? $_POST : $_GET;

        $tahun     = strip_tags(trim($this->uninject($params['tahun'] ?? '')));
        $tgl_awal  = strip_tags(trim($this->uninject($params['tgl_awal'] ?? '')));
        $tgl_akhir = strip_tags(trim($this->uninject($params['tgl_akhir'] ?? '')));
        $koderusun = strip_tags(trim($this->uninject($params['koderusun'] ?? '')));
        $nama      = strip_tags(trim($this->uninject($params['nama'] ?? '')));
        $kodetagihan = strip_tags(trim($this->uninject($params['kodetagihan'] ?? '')));
        $jnsbayar  = strip_tags(trim($this->uninject($params['jnsbayar'] ?? '')));

        $bind = [];
        $where = 'WHERE 1=1 ';

        if (!empty($koderusun)) {
            $where .= "AND rr.KODERUSUN = :koderusun ";
            $bind['koderusun'] = $koderusun;
        }
        if (!empty($tgl_awal) || !empty($tgl_akhir)) {
            $where .= "AND DATE_FORMAT(pr.TGL_BAYAR, '%Y-%m-%d') BETWEEN :tgl_awal AND :tgl_akhir ";
            $bind['tgl_awal'] = $tgl_awal ?: '1900-01-01';
            $bind['tgl_akhir'] = $tgl_akhir ?: '9999-12-31';
        }
        if (!empty($tahun)) {
            $where .= "AND rr.TAHUNTAGIHAN = :tahun ";
            $bind['tahun'] = $tahun;
        }
        if (!empty($nama)) {
            $where .= "AND UPPER(rr.PENGHUNI) LIKE :nama ";
            $bind['nama'] = '%' . strtoupper($nama) . '%';
        }
        if (!empty($kodetagihan)) {
            $where .= "AND rr.KODETAGIHANBANK LIKE :kodetagihan ";
            $bind['kodetagihan'] = $kodetagihan . '%';
        }
        if (!empty($jnsbayar)) {
            $where .= "AND pr.JNS_BAYAR LIKE :jnsbayar ";
            $bind['jnsbayar'] = $jnsbayar . '%';
        }

        // Konversi Oracle DECODE -> MySQL CASE WHEN
        // TO_CHAR(col,'YYYY-MM-DD') -> DATE_FORMAT(col,'%Y-%m-%d')
        $sql = "
        SELECT 
            rr.PENGHUNI as nama,
            CONCAT(CONCAT(rr.RUSUNAWA, ' '), rr.KODEALAMAT) as alamat,
            rr.KODEREGASSET as nop,
            pr.DENDA as denda,
            rr.TAHUNTAGIHAN as tahun,
            rr.BULANTAGIHAN as bulan,
            rr.KODETAGIHANBANK as kodebank,
            rr.TAGIHANSEWA as pbb,
            pr.JML_BAYAR as jml_bayar,
            pr.TGL_BAYAR as tanggal,
            pr.JNS_BAYAR as jns_bayar,
            pr.INVOICE_ID as invoice_id,
            CASE pr.KODE_BANK
                WHEN '014' THEN 'BANK BCA'
                WHEN '008' THEN 'BANK MANDIRI'
                WHEN '009' THEN 'BANK BNI'
                WHEN '427' THEN 'BANK BNI SYARIAH'
                WHEN '002' THEN 'BANK BRI'
                WHEN '451' THEN 'BANK SYARIAH MANDIRI'
                WHEN '022' THEN 'BANK CIMB NIAGA'
                WHEN '147' THEN 'BANK MUAMALAT'
                WHEN '422' THEN 'BANK BRI SYARIAH'
                WHEN '200' THEN 'BANK TABUNGAN NEGARA (BTN)'
                WHEN '013' THEN 'PERMATA BANK'
                WHEN '011' THEN 'BANK DANAMON'
                WHEN '016' THEN 'BANK BII MAYBANK'
                WHEN '426' THEN 'BANK MEGA'
                WHEN '441' THEN 'BANK BUKOPIN'
                WHEN '536' THEN 'BANK BCA SYARIAH'
                WHEN '213' THEN 'BANK TABUNGAN PENSIUNAN NASIONAL (BTPN)'
                WHEN '112' THEN 'BPD DIY'
                ELSE ''
            END as bank
        FROM RETRIBUSI_RUSUNAWA rr
        LEFT OUTER JOIN PEMBAYARAN_RUSUNAWA pr 
            ON pr.TAHUNTAGIHAN = rr.TAHUNTAGIHAN
            AND pr.BULANTAGIHAN = rr.BULANTAGIHAN
            AND pr.KODETAGIHANBANK = rr.KODETAGIHANBANK
        $where
        AND pr.TGL_BAYAR IS NOT NULL
        ORDER BY pr.TGL_BAYAR DESC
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
                'pbb'       => number_format($obj->pbb, 2),
                'jml_bayar' => number_format($obj->jml_bayar, 2),
                'tgl_bayar' => $obj->tanggal,
                'denda'     => number_format($obj->denda, 2),
                'bank'      => $obj->bank,
                'nama'      => $obj->nama,
                'alamat'    => $obj->alamat,
                'nop'       => $obj->nop,
                'kodebank'  => $obj->kodebank,
                'invoice_id'=> $obj->invoice_id,
                'jns_bayar' => $obj->jns_bayar,
            ];
        }

        if (empty($rows)) {
            echo '{"success":true,"total":0,"result":[],"empty":true,"msg":"Data tidak ditemukan!!"}';
        } else {
            echo '{"success":true,"total":' . count($rows) . ',"result":' . json_encode($rows) . '}';
        }
    }

    /**
     * generate_list action (option=generate, action=list) — alias ke data_list
     * DB terdaftar action generate_list, implementasi sebagai alias agar action tidak mati
     */
    public function generate_list()
    {
        $this->data_list();
    }

    /**
     * PUBLIC_rusun action (option=PUBLIC, action=rusun)
     * Dropdown rusunawa dari tabel rusunawa (DB FW)
     */
    public function PUBLIC_rusun()
    {
        $sql = "SELECT koderusun, rusunawa FROM rusunawa ORDER BY rusunawa";
        $result = $this->dbFwSelectAndReturnAll($sql, null, true);
        echo json_encode(['success' => true, 'result' => $result ?: []]);
    }

    /**
     * export_excel action (option=export, action=excel)
     * rowStart=5, kolom A..N: nomor, nama, alamat, nop, tahun, bulan, kodebank, pbb, denda, jml_bayar, tanggal, bank, invoice_id, jns_bayar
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
                $xlsExp->sheet->setCellValue("C$rowStart", $data[$i]->alamat);
                $xlsExp->sheet->setCellValue("D$rowStart", $data[$i]->nop);
                $xlsExp->sheet->setCellValue("E$rowStart", $data[$i]->tahun);
                $xlsExp->sheet->setCellValue("F$rowStart", $data[$i]->bulan);
                $xlsExp->sheet->setCellValue("G$rowStart", $data[$i]->kodebank);
                $xlsExp->sheet->setCellValue("H$rowStart", number_format($data[$i]->pbb, 2));
                $xlsExp->sheet->setCellValue("I$rowStart", number_format($data[$i]->denda, 2));
                $xlsExp->sheet->setCellValue("J$rowStart", number_format($data[$i]->jml_bayar, 2));
                $xlsExp->sheet->setCellValue("K$rowStart", $data[$i]->tanggal);
                $xlsExp->sheet->setCellValue("L$rowStart", $data[$i]->bank);
                $xlsExp->sheet->setCellValue("M$rowStart", $data[$i]->invoice_id);
                $xlsExp->sheet->setCellValue("N$rowStart", $data[$i]->jns_bayar);
                $rowStart++;
            }

            echo $xlsExp->saveReport('Rekap_Laporan_', true);
        } else {
            echo '{"success":false,"msg":"Gagal export data"}';
        }
    }
}