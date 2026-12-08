<?php
// CatatanPembayaranPasar — Fase 4B: Catatan Pembayaran Pasar (port dari eRetribusi)
// Pola standar: extends Database, method generate_list, prepared statement, JSON {"success","msg","result"}

class CatatanPembayaranPasar extends Database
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
     * Filter: kode_tagihan (required, prefix ID_TEMPAT_USAHA), tahun (optional)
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

        if ($kodebank !== '') {
            $where .= "AND rr.ID_TEMPAT_USAHA LIKE :kodebank ";
            $bind['kodebank'] = $kodebank . '%';
        }
        if ($tahun !== '') {
            $where .= "AND pr.TAHUNTAGIHAN = :tahun ";
            $bind['tahun'] = $tahun;
        }

        // Konversi Oracle DECODE -> MySQL CASE WHEN
        $sql = "
        SELECT 
            rr.NAMA_PEDAGANG as nama,
            CONCAT(rr.PASAR, ' ', rr.NO_DASARAN) as alamat,
            pr.DENDA as denda,
            rr.TAHUN as tahun,
            rr.BULAN as bulan,
            pr.KODETAGIHANBANK as kodebank,
            rr.TAGIHAN as tagihan,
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
        FROM RETRIBUSI_PASAR rr
        LEFT JOIN PEMBAYARAN_PASAR pr 
            ON pr.TAHUNTAGIHAN = rr.TAHUN
            AND pr.KODETAGIHANBANK = rr.ID_TEMPAT_USAHA
        $where
        ORDER BY rr.TAHUN DESC, rr.BULAN DESC
        ";

        $result = $this->dbDataSelectAndReturnAll($sql, $bind, true);

        $rows = [];
        $i = 1;
        foreach ($result as $obj) {
            $rows[] = [
                'nomor'      => $i++,
                'tahun'      => $obj->tahun,
                'bulan'      => str_pad($obj->bulan, 2, "0", STR_PAD_LEFT),
                'tagihan'    => number_format($obj->tagihan, 2),
                'jml_bayar'  => number_format($obj->jml_bayar, 2),
                'tgl_bayar'  => $obj->tanggal,
                'bank'       => $obj->bank,
                'nama'       => $obj->nama,
                'alamat'     => $obj->alamat,
            ];
        }

        if (!empty($rows)) {
            echo '{"success":true,"total":' . count($rows) . ',"result":' . json_encode($rows) . '}';
        } else {
            echo '{"success":true,"total":0,"result":[],"empty":true,"msg":"Data Tidak Ditemukan"}';
        }
    }
}