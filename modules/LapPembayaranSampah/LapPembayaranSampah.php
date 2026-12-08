<?php
// LapPembayaranSampah — Fase 4D: Laporan Pembayaran Sampah (port dari eRetribusi)
// Pola standar: extends Database, method data_list, export_excel
// prepared statement, JSON {"success","total","result"}

class LapPembayaranSampah extends Database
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
     * Filter: tahun, tgl_awal, tgl_akhir, kodepasar, nama, kodetagihan
     * Note: sumber PHP memiliki filter kodepasar tapi JS tidak menggunakannya (hardcoded '')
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

        $bind = [];
        $where = 'WHERE 1=1 ';

        if (!empty($kodepasar)) {
            $where .= "AND rr.PASAR = :kodepasar ";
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
            $where .= "AND UPPER(rr.NAMA_PELANGGAN) LIKE :nama ";
            $bind['nama'] = '%' . strtoupper($nama) . '%';
        }
        if (!empty($kodetagihan)) {
            $where .= "AND pr.KODETAGIHANBANK LIKE :kodetagihan ";
            $bind['kodetagihan'] = $kodetagihan . '%';
        }

        // Konversi Oracle DECODE -> MySQL CASE WHEN
        // Oracle || (concat) -> MySQL CONCAT
        $sql = "
        SELECT 
            rr.NAMA_PELANGGAN as nama,
            pr.DENDA as denda,
            pr.TAHUNTAGIHAN as tahun,
            pr.BULANTAGIHAN as bulan,
            pr.KODETAGIHANBANK as kodebank,
            rr.RETRIBUSI as tagihan,
            pr.JML_BAYAR as jml_bayar,
            pr.TGL_BAYAR as tanggal,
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
        FROM RETRIBUSI_SAMPAH rr
        LEFT OUTER JOIN PEMBAYARAN_SAMPAH pr 
            ON pr.TAHUNTAGIHAN = rr.TAHUN
            AND pr.BULANTAGIHAN = rr.BULAN
            AND pr.KODETAGIHANBANK = CONCAT(rr.A, rr.B, rr.C, rr.D, rr.E, rr.F, rr.G, rr.H, rr.I)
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
     * export_excel action (option=export, action=excel)
     * rowStart=5, kolom A..J: nomor, nama, tahun, bulan, kodebank, tagihan, denda, jml_bayar, tanggal, bank
     */
    public function export_excel()
    {
        $params = !empty($_POST) ? $_POST : $_GET;

        $data = $this->data_list(true);

        $xlsExp = $this->createExcelExport($params['Module'], 'Template.xlsx');
        $total = count($data);

        // Remove hardcoded year row from template - AGGRESSIVE clearing
        // Check ALL rows (1-10) and ALL columns (A-Z) for "2018" or 2018
        for ($row = 1; $row <= 10; $row++) {
            for ($col = 'A'; $col !== 'K'; $col++) {
                $coord = $col . $row;
                $cell = $xlsExp->sheet->getCell($coord);
                $val = $cell->getValue();
                // Handle string "2018", numeric 2018, or formula returning 2018
                if ((is_string($val) && strpos($val, '2018') !== false) 
                    || (is_numeric($val) && $val == 2018)
                    || (is_string($val) && $val === '2018')) {
                    $cell->setValue('');
                }
            }
        }
        // Also check merged cell ranges and clear any that contain the year
        foreach ($xlsExp->sheet->getMergeCells() as $mergeRange) {
            $startCell = explode(':', $mergeRange)[0];
            $cell = $xlsExp->sheet->getCell($startCell);
            $val = $cell->getValue();
            if ((is_string($val) && strpos($val, '2018') !== false) 
                || (is_numeric($val) && $val == 2018)) {
                $cell->setValue('');
            }
        }
        // Also check header/footer
        $headerFooter = $xlsExp->sheet->getHeaderFooter();
        if ($headerFooter) {
            $oddHeader = $headerFooter->getOddHeader();
            if ($oddHeader && strpos($oddHeader, '2018') !== false) {
                $headerFooter->setOddHeader(str_replace('2018', '', $oddHeader));
            }
            $oddFooter = $headerFooter->getOddFooter();
            if ($oddFooter && strpos($oddFooter, '2018') !== false) {
                $headerFooter->setOddFooter(str_replace('2018', '', $oddFooter));
            }
        }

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
                $xlsExp->sheet->setCellValue("G$rowStart", number_format($data[$i]->denda, 2));
                $xlsExp->sheet->setCellValue("H$rowStart", number_format($data[$i]->jml_bayar, 2));
                $xlsExp->sheet->setCellValue("I$rowStart", $data[$i]->tanggal);
                $xlsExp->sheet->setCellValue("J$rowStart", $data[$i]->bank);
                $rowStart++;
            }

            // Generate descriptive filename based on filters
            $tahun      = strip_tags(trim($this->uninject($params['tahun'] ?? '')));
            $tgl_awal   = strip_tags(trim($this->uninject($params['tgl_awal'] ?? '')));
            $tgl_akhir  = strip_tags(trim($this->uninject($params['tgl_akhir'] ?? '')));
            $kodepasar  = strip_tags(trim($this->uninject($params['kodepasar'] ?? '')));
            $nama       = strip_tags(trim($this->uninject($params['nama'] ?? '')));
            $kodetagihan = strip_tags(trim($this->uninject($params['kodetagihan'] ?? '')));

            $filename_parts = ['Laporan_Pembayaran_Sampah'];
            
            if (!empty($tahun)) {
                $filename_parts[] = 'Tahun_' . $tahun;
            }
            if (!empty($tgl_awal) && !empty($tgl_akhir)) {
                $filename_parts[] = 'Periode_' . $tgl_awal . '_sd_' . $tgl_akhir;
            } elseif (!empty($tgl_awal)) {
                $filename_parts[] = 'Dari_' . $tgl_awal;
            } elseif (!empty($tgl_akhir)) {
                $filename_parts[] = 'Sampai_' . $tgl_akhir;
            }
            if (!empty($kodepasar)) {
                $filename_parts[] = 'Pasar_' . $kodepasar;
            }
            if (!empty($nama)) {
                $filename_parts[] = $this->uninject($nama);
            }
            if (!empty($kodetagihan)) {
                $filename_parts[] = 'KodeTagihan_' . $kodetagihan;
            }
            
            // Add timestamp to ensure uniqueness
            $filename_parts[] = date('Ymd_His');
            
            $filename = implode('_', $filename_parts) . '.xlsx';

            echo $xlsExp->saveReport($filename, false);
        } else {
            // Return success=true with info message instead of error
            // This prevents toast/alert on client side
            echo '{"success":true,"msg":"Tidak ada data untuk diexport","empty":true}';
        }
    }

    /**
     * Clear hardcoded year in template cells (set to empty string)
     */
    private function clearTemplateYear($sheet, $searchYear)
    {
        foreach ($sheet->getCellCollection() as $cellCoord) {
            $cell = $sheet->getCell($cellCoord);
            $value = $cell->getValue();
            if (is_string($value) && strpos($value, $searchYear) !== false) {
                $cell->setValue('');
            }
        }
    }
}