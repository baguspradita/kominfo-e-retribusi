<?php
// CatatanPembayaranSampah — Fase 4B: Catatan Pembayaran Sampah (port dari eRetribusi)
// Pola standar: extends Database, method generate_list, prepared statement, JSON {"success","msg","result"}

class CatatanPembayaranSampah extends Database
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
     * Filter: kode_tagihan (required, concat A..I), tahun (optional)
     * Hanya baris yang pr.TGL_BAYAR IS NOT NULL
     */
    public function generate_list()
    {
        $params = !empty($_POST) ? $_POST : $_GET;

        $kodebank = strip_tags(trim($this->uninject($params['kode_tagihan'] ?? '')));
        $tahun    = strip_tags(trim($this->uninject($params['tahun'] ?? '')));

        if ($kodebank === '' || $kodebank === null) {
            echo '{"success":false,"msg":"Parameter Kode Tagihan Bank masih kosong!!"}';
            return;
        }

        $bind = [];
        $where = 'WHERE 1=1 ';

        // Konversi Oracle || -> MySQL CONCAT
        // (rr.A || rr.B || rr.C || rr.D || rr.E || rr.F || rr.G || rr.H || rr.I)
        if ($kodebank !== '') {
            $where .= "AND CONCAT(rr.A, rr.B, rr.C, rr.D, rr.E, rr.F, rr.G, rr.H, rr.I) LIKE :kodebank ";
            $bind['kodebank'] = $kodebank . '%';
        }
        if ($tahun !== '') {
            $where .= "AND rr.TAHUN = :tahun ";
            $bind['tahun'] = $tahun;
        }

        // Konversi Oracle DECODE -> MySQL CASE WHEN
        // Konversi Oracle || -> MySQL CONCAT di JOIN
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
        ORDER BY rr.TAHUN DESC, rr.BULAN DESC
        ";

        $result = $this->dbDataSelectAndReturnAll($sql, $bind, true);

        $rows = [];
        $i = 1;
        foreach ($result as $obj) {
            $rows[] = [
                'nomor'      => $i++,
                'tahun'      => $obj->tahun,
                'bulan'      => $obj->bulan,
                'tagihan'    => number_format($obj->tagihan, 2),
                'jml_bayar'  => number_format($obj->jml_bayar, 2),
                'denda'      => number_format($obj->denda, 2),
                'tgl_bayar'  => $obj->tanggal,
                'bank'       => $obj->bank,
                'nama'       => $obj->nama,
            ];
        }

        if (!empty($rows)) {
            echo '{"success":true,"total":' . count($rows) . ',"result":' . json_encode($rows) . '}';
        } else {
            echo '{"success":true,"total":0,"result":[],"empty":true,"msg":"Data Tidak Ditemukan"}';
        }
    }
}