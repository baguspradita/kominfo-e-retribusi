<?php
// CatatanPembayaran — Fase 4B: Catatan Pembayaran Rusunawa (port dari eRetribusi)
// Pola standar: extends Database, method generate_list, prepared statement, JSON {"success","msg","result"}

class CatatanPembayaran extends Database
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
     * generate_list action (option=generate, action=list)
     * Filter: kode_tagihan (required, prefix KODETAGIHANBANK), tahun (optional), invoice_id (optional)
     */
    public function generate_list()
    {
        $params = !empty($_POST) ? $_POST : $_GET;

        $kodebank = strip_tags(trim($this->uninject($params['kode_tagihan'] ?? '')));
        $tahun    = strip_tags(trim($this->uninject($params['tahun'] ?? '')));
        $invoice_id = strip_tags(trim($this->uninject($params['invoice_id'] ?? '')));

        if ($kodebank === '' || $kodebank === null) {
            echo '{"success":false,"msg":"Parameter Kode Tagihan Bank masih kosong!!"}';
            return;
        }

        $bind = [];
        $where = 'WHERE 1=1 ';

        if ($kodebank !== '') {
            $where .= "AND rr.KODETAGIHANBANK LIKE :kodebank ";
            $bind['kodebank'] = $kodebank . '%';
        }
        if ($tahun !== '') {
            $where .= "AND rr.TAHUNTAGIHAN = :tahun ";
            $bind['tahun'] = $tahun;
        }
        if ($invoice_id !== '') {
            $where .= "AND pr.INVOICE_ID = :invoice_id ";
            $bind['invoice_id'] = $invoice_id;
        }

        // Konversi Oracle DECODE -> MySQL CASE WHEN
        // SUBSTR(..., 0, n) Oracle (0-based) -> SUBSTR(..., 1, n) MySQL (1-based)
        $sql = "
        SELECT 
            rr.PENGHUNI as nama,
            CONCAT(rr.RUSUNAWA, ' ', rr.KODEALAMAT) as alamat,
            rr.KODEREGASSET as nop,
            rr.TAHUNTAGIHAN as tahun,
            rr.BULANTAGIHAN as bulan,
            rr.KODETAGIHANBANK as kodebank,
            rr.TAGIHANSEWA as pbb,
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
        FROM RETRIBUSI_RUSUNAWA rr
        LEFT OUTER JOIN PEMBAYARAN_RUSUNAWA pr 
            ON pr.TAHUNTAGIHAN = rr.TAHUNTAGIHAN
            AND pr.BULANTAGIHAN = rr.BULANTAGIHAN
            AND pr.KODETAGIHANBANK = rr.KODETAGIHANBANK
        $where
        ORDER BY rr.TAHUNTAGIHAN DESC, rr.BULANTAGIHAN DESC
        ";

        $result = $this->dbDataSelectAndReturnAll($sql, $bind, true);

        $rows = [];
        $i = 1;
        foreach ($result as $obj) {
            $rows[] = [
                'nomor'     => $i++,
                'tahun'     => $obj->tahun,
                'bulan'     => $obj->bulan,
                'kodebank'  => $obj->kodebank,
                'pbb'       => number_format($obj->pbb, 2),
                'jml_bayar' => number_format($obj->jml_bayar, 2),
                'tgl_bayar' => $obj->tanggal,
                'bank'      => $obj->bank,
                'nama'      => $obj->nama,
                'alamat'    => $obj->alamat,
                'nop'       => $obj->nop,
            ];
        }

        if (empty($rows)) {
            echo '{"success":true,"total":0,"result":[],"empty":true,"msg":"Data Tidak Ditemukan"}';
        } else {
            echo '{"success":true,"total":' . count($rows) . ',"result":' . json_encode($rows) . '}';
        }
    }
}