<?php
// LapPembayaranPasar — Fase 4D: Laporan Pembayaran Pasar (port dari eRetribusi)
// Pola standar: extends Database, method data_list, export_excel, PUBLIC_pasar
// prepared statement, JSON {"success","total","result"}

class LapPembayaranPasar extends Database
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
     * Filter: tahun, tgl_awal, tgl_akhir, kodepasar, nama, kodetagihan, jnsbayar
     */
    public function data_list($array = false)
    {
        $params = !empty($_POST) ? $_POST : $_GET;

        $tahun      = strip_tags(trim($this->uninject($params['tahun'] ?? '')));
        $tgl_awal   = strip_tags(trim($this->uninject($params['tgl_awal'] ?? '')));
        $tgl_akhir  = strip_tags(trim($this->uninject($params['tgl_akhir'] ?? '')));
        $kodepasar  = strip_tags(trim($this->uninject($params['kodepasar'] ?? '')));
        $nama       = strip_tags(trim($this->uninject($params['nama'] ?? '')));
        $kodetagihan = strip_tags(trim($this->uninject($params['kodetagihan'] ?? '')));
        $jnsbayar   = strip_tags(trim($this->uninject($params['jnsbayar'] ?? '')));

        $bind = [];
        $where = 'WHERE 1=1 ';

        if (!empty($kodepasar)) {
            // Bug/quirk dari sumber: REPLACE(rr.PASAR,' ','-') untuk pasar spesifik
            $special = ['Sleman-Unit-1', 'Sleman-Unit-2', 'Pasar-Jangkang', 'Tempel-Induk', 
                       'Kuliner-Godean', 'Resto-Sardjito', 'Resto-Mrican', 'Tempel-Buah'];
            if (in_array($kodepasar, $special)) {
                $where .= "AND REPLACE(rr.PASAR, ' ', '-') = :kodepasar ";
            } else {
                $where .= "AND rr.PASAR = :kodepasar ";
            }
            $bind['kodepasar'] = $kodepasar;
        }
        if (!empty($tgl_awal) || !empty($tgl_akhir)) {
            $where .= "AND DATE_FORMAT(pr.TGL_BAYAR, '%Y-%m-%d') BETWEEN :tgl_awal AND :tgl_akhir ";
            $bind['tgl_awal'] = $tgl_awal ?: '1900-01-01';
            $bind['tgl_akhir'] = $tgl_akhir ?: '9999-12-31';
        }
        if (!empty($tahun)) {
            $where .= "AND pr.TAHUNTAGIHAN = :tahun ";
            $bind['tahun'] = $tahun;
        }
        if (!empty($nama)) {
            $where .= "AND UPPER(rr.NAMA_PEDAGANG) LIKE :nama ";
            $bind['nama'] = '%' . strtoupper($nama) . '%';
        }
        if (!empty($kodetagihan)) {
            $where .= "AND pr.KODETAGIHANBANK LIKE :kodetagihan ";
            $bind['kodetagihan'] = $kodetagihan . '%';
        }
        if (!empty($jnsbayar)) {
            $where .= "AND pr.JNS_BAYAR LIKE :jnsbayar ";
            $bind['jnsbayar'] = $jnsbayar . '%';
        }

        // Konversi Oracle DECODE -> MySQL CASE WHEN
        $sql = "
        SELECT 
            rr.NAMA_PEDAGANG as nama,
            CONCAT(CONCAT(rr.PASAR, ' '), rr.NO_DASARAN) as alamat,
            pr.DENDA as denda,
            pr.TAHUNTAGIHAN as tahun,
            pr.BULANTAGIHAN as bulan,
            pr.KODETAGIHANBANK as kodebank,
            rr.TAGIHAN as tagihan,
            pr.JML_BAYAR as jml_bayar,
            pr.TGL_BAYAR as tanggal,
            rr.KIOS_1, rr.LOS, rr.LEREPAN, rr.AIR, rr.SAMPAH, rr.RESTO,
            rr.KIOS_2, rr.LISTRIK, rr.MCK, rr.PELATARAN,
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
        FROM RETRIBUSI_PASAR rr
        LEFT OUTER JOIN PEMBAYARAN_PASAR pr 
            ON pr.TAHUNTAGIHAN = rr.TAHUN
            AND pr.KODETAGIHANBANK = rr.ID_TEMPAT_USAHA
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
                'tagihan'   => number_format($obj->tagihan, 2),
                'jml_bayar' => number_format($obj->jml_bayar, 2),
                'tgl_bayar' => $obj->tanggal,
                'denda'     => number_format($obj->denda, 2),
                'bank'      => $obj->bank,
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
     * export_excel action (option=export, action=excel)
     * rowStart=7, kolom A..W: nomor, nama, alamat, tahun, bulan, kodebank, kios_1, los, pelataran, lerepan, air, sampah, resto, kios_2, listrik, mck, tagihan, denda, jml_bayar, tanggal, bank, invoice_id, jns_bayar
     * A3 = tahun berjalan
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
                $xlsExp->sheet->setCellValue("G$rowStart", number_format($data[$i]->kios_1, 2));
                $xlsExp->sheet->setCellValue("H$rowStart", number_format($data[$i]->los, 2));
                $xlsExp->sheet->setCellValue("I$rowStart", number_format($data[$i]->pelataran, 2));
                $xlsExp->sheet->setCellValue("J$rowStart", number_format($data[$i]->lerepan, 2));
                $xlsExp->sheet->setCellValue("K$rowStart", number_format($data[$i]->air, 2));
                $xlsExp->sheet->setCellValue("L$rowStart", number_format($data[$i]->sampah, 2));
                $xlsExp->sheet->setCellValue("M$rowStart", number_format($data[$i]->resto, 2));
                $xlsExp->sheet->setCellValue("N$rowStart", number_format($data[$i]->kios_2, 2));
                $xlsExp->sheet->setCellValue("O$rowStart", number_format($data[$i]->listrik, 2));
                $xlsExp->sheet->setCellValue("P$rowStart", number_format($data[$i]->mck, 2));
                $xlsExp->sheet->setCellValue("Q$rowStart", number_format($data[$i]->tagihan, 2));
                $xlsExp->sheet->setCellValue("R$rowStart", number_format($data[$i]->denda, 2));
                $xlsExp->sheet->setCellValue("S$rowStart", number_format($data[$i]->jml_bayar, 2));
                $xlsExp->sheet->setCellValue("T$rowStart", $data[$i]->tanggal);
                $xlsExp->sheet->setCellValue("U$rowStart", $data[$i]->bank);
                $xlsExp->sheet->setCellValue("V$rowStart", $data[$i]->invoice_id);
                $xlsExp->sheet->setCellValue("W$rowStart", $data[$i]->jns_bayar);
                $rowStart++;
            }

            echo $xlsExp->saveReport('Rekap_Laporan.xlsx', false);
        } else {
            echo '{"success":false,"msg":"Gagal export data"}';
        }
    }
}