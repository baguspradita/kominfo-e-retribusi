<?php
error_reporting(0);
ini_set('max_execution_time', 95000);
class DataInteropApi extends Database {

    function __construct() {
        parent::__construct(true);
    }

    public function uninject($string) {
       $string = stripslashes(strip_tags(str_replace(' ', '-', $string))); 
       return preg_replace('/[^A-Za-z0-9\-]/', '', $string);
    }

    private function _stringDistinct($string, $delimiter=', ', $delimiterResturn = ', ') {
        $hasil = new stdClass();
        $arrInstansi = explode($delimiter, $string);
        $arrInstansiDistinct = array_unique($arrInstansi);
        $hasil->count = count($arrInstansiDistinct);
        $hasil->string = implode($delimiterResturn, $arrInstansiDistinct);
        return $hasil;
    }
    public function RetribusiRusunawa($params) {
        $params = (array) $params;
        // print_r($params);

        $kodebank = $params['kode_tagihan'];
        $tahun = $params['tahun'];

        $sql2 = "SELECT rr.tahun, rr.bulan, rr.kodebank, rr.pbb, pr.tanggal, pr.bank, rr.nama FROM retribusi_rusun rr
        LEFT OUTER JOIN pembayaran_rusun pr ON pr.tahun=rr.tahun 
        AND pr.bulan=rr.bulan 
        AND pr.kodebank=rr.kodebank

        WHERE rr.kodebank LIKE '$kodebank%' AND rr.tahun='$tahun'
        -- WHERE rr.kodebank LIKE '212%' AND rr.tahun='2018n'

        ORDER BY rr.bulan ASC
        ";

        $sql = "
        SELECT rr.PENGHUNI as nama, CONCAT(CONCAT(rr.RUSUNAWA, ' '), rr.KODEALAMAT) as alamat, rr.KODEREGASSET as nop, rr.TAHUNTAGIHAN as tahun, rr.BULANTAGIHAN as bulan, rr.KODETAGIHANBANK as kodebank, rr.TAGIHANSEWA as pbb, pr.JML_BAYAR as jml_bayar, pr.TGL_BAYAR as tanggal, 
            DECODE(pr.KODE_BANK, 
            014,'BANK BCA',
            008,'BANK MANDIRI',
            009,'BANK BNI',
            427,'BANK BNI SYARIAH',
            002,'BANK BRI',
            451,'BANK SYARIAH MANDIRI',
            022,'BANK CIMB NIAGA',
            022,'BANK CIMB NIAGA SYARIAH',
            147,'BANK MUAMALAT',
            422,'BANK BRI SYARIAH',
            200,'BANK TABUNGAN NEGARA (BTN)',
            013,'PERMATA BANK',
            011,'BANK DANAMON',
            016,'BANK BII MAYBANK',
            426,'BANK MEGA',
            441,'BANK BUKOPIN',
            536,'BANK BCA SYARIAH',
            213,'BANK TABUNGAN PENSIUNAN NASIONAL (BTPN)',
            112,'BPD DIY','') as bank
        FROM RETRIBUSI_RUSUNAWA rr
        LEFT OUTER JOIN PEMBAYARAN_RUSUNAWA pr ON pr.TAHUNTAGIHAN=rr.TAHUNTAGIHAN 
        and pr.BULANTAGIHAN=rr.BULANTAGIHAN 
        and pr.KODETAGIHANBANK=rr.KODETAGIHANBANK

        WHERE rr.KODETAGIHANBANK LIKE '$kodebank%' AND rr.TAHUNTAGIHAN = '$tahun'

        order by rr.BULANTAGIHAN asc
        ";
        // echo $sql; exit();
        // $result =  $this->dbFwSelectAndReturnAll($sql, null, true);
        $result =  $this->dbDataSelectAndReturnAll($sql, null, true);

        $i=1;
        foreach ($result as $obj) {
            //$no_reg = $obj->no_reg;
            // $nomor = $obj->$i;
            // $obj2 = clone $obj;
            $rows[] = array(
                'nomor'=>$i,
                'tahun'=>$obj->tahun,
                'bulan'=>$obj->bulan,
                'pbb'=>number_format($obj->pbb,2),
                'jml_bayar'=>number_format($obj->jml_bayar,2),
                'tgl_bayar'=>$obj->tanggal,
                'bank'=>$obj->bank,
                );
            $i++;
        }

        $data['nop'] = $result[0]->nop;
        $data['nama'] = $result[0]->nama;
        $data['alamat'] = $result[0]->alamat;
        $data['tahun'] = $tahun;
        $data['value'] = $rows;

        $htmlTpl = "tpl_pdf.html";
        $cssTpl  = "tpl_pdf.css";

        $html = $this->createHtmlExport();
        $html->addCssFile($cssTpl);
        $html->addHtmlFile($htmlTpl, $data);
        
        echo $html->returnHtml();
    }

    public function cekPajak($params) {
        $params = (array) $params;
        // print_r($params);

        $kd_jns_op = $params['kode'];
        $tahun = $params['tahun'];

        $sql = "SELECT nm_wp_sppt NAMA_WP, get_alamat_objek_pajak2(a.kd_propinsi||a.kd_dati2||a.kd_kecamatan||a.kd_kelurahan||a.kd_blok||a.no_urut||a.kd_jns_op)
            ALAMAT_OP, nvl(JML_SPPT_YG_DIBAYAR,0) POKOK, nvl(DENDA_SPPT,0) DENDA, TGL_PEMBAYARAN_SPPT TGL_BAYAR
            FROM SPPT a, PEMBAYARAN_SPPT b
            WHERE 
            a.kd_propinsi||a.kd_dati2||a.kd_kecamatan||a.kd_kelurahan||a.kd_blok||a.no_urut||a.kd_jns_op='$kd_jns_op'
            and a.thn_pajak_sppt='$tahun' 
            and a.kd_propinsi=b.kd_propinsi(+)
            and a.kd_dati2=b.kd_dati2(+)
            and a.kd_kecamatan=b.kd_kecamatan(+)
            and a.kd_kelurahan=b.kd_kelurahan(+)
            and a.kd_blok=b.kd_blok(+)
            and a.no_urut=b.no_urut(+)
            and a.kd_jns_op=b.kd_jns_op(+)
            and a.thn_pajak_sppt=b.thn_pajak_sppt(+)
        ";
        // echo $sql; exit();
        // $result =  $this->dbFwSelectAndReturnAll($sql, null, true);
        $result = $this->dbDataSelectAndReturnAll($sql, null);
        print_r($result);

    }

    public function catatanPembayaran($params) {
        $params = (array) $params;
        // print_r($params);

        $kd_jns_op = $params['kode'];

        $sql = "SELECT b.thn_pajak_sppt TAHUN, to_char(b.tgl_jatuh_tempo_sppt,'DD-MM-YYYY') TGL_JATUH_TEMPO,b.pbb_yg_harus_dibayar_sppt POKOK,
        bphtb_get_bank(a.kd_kanwil_bank,a.kd_kppbb_bank,a.kd_bank_tunggal,a.kd_bank_persepsi,a.kd_tp)
        nama_bank,to_char(a.tgl_pembayaran_sppt,'DD-MM-YYYY') TGL_BAYAR, a.jml_sppt_yg_dibayar DIBAYAR, a.denda_sppt DENDA
        FROM pembayaran_sppt a, sppt b
        WHERE a.kd_propinsi(+)=b.kd_propinsi
        and a.kd_kecamatan(+)=b.kd_kecamatan
        and a.kd_kelurahan(+)=b.kd_kelurahan
        and a.kd_blok(+)=b.kd_blok
        and a.no_urut(+)=b.no_urut
        and a.kd_jns_op(+)=b.kd_jns_op
        and a.thn_pajak_sppt(+)=b.thn_pajak_sppt
        and b.kd_propinsi||b.kd_dati2||b.kd_kecamatan||b.kd_kelurahan||b.kd_blok||b.no_urut||b.kd_jns_op='$kd_jns_op'
        and status_pembayaran_sppt<>2
        and b.thn_pajak_sppt>(to_number(to_char(sysdate, 'YYYY'))-25)
        and to_number(b.thn_pajak_sppt)<(select thn_pajak_sppt from tahun_berlaku)
        order by b.thn_pajak_sppt desc
        ";
        // echo $sql; exit();
        // $result =  $this->dbFwSelectAndReturnAll($sql, null, true);
        $result = $this->dbDataSelectAndReturnAll($sql, null);
        print_r($result);

    }

    function sumRusunawa($params) {
        $params = (array) $params;
        // print_r($params);exit();

        if ($params['filter'] == 'tahun') {
            // $where = "AND to_number(rr.TAHUNTAGIHAN)=".$params['tahun_ini'];
            $where = "AND to_char(pr.TGL_BAYAR, 'YYYY')=".$params['tahun_ini'];
        } else if ($params['filter'] == 'bulan') {
            // $where = "AND to_number(rr.BULANTAGIHAN)=".$params['bulanini'];
            $where = "AND to_char(pr.TGL_BAYAR, 'MM')=".$params['bulanini'];
        }else{
            $where = "AND (TO_CHAR(pr.TGL_BAYAR,'YYYY-MM-DD')  BETWEEN '".$params['awal']."' and '".$params['akhir']."')";
        }

        $sql = "SELECT sum(pr.JML_BAYAR) as jml_bayar, sum(rr.TAGIHANSEWA) as tagihan 
        FROM RETRIBUSI_RUSUNAWA rr
        LEFT OUTER JOIN PEMBAYARAN_RUSUNAWA pr ON pr.TAHUNTAGIHAN=rr.TAHUNTAGIHAN 
        and pr.BULANTAGIHAN=rr.BULANTAGIHAN 
        and pr.KODETAGIHANBANK=rr.KODETAGIHANBANK

        WHERE 1=1  $where

        order by pr.TGL_BAYAR desc";

        // print_r($sql);exit();

        $result =  $this->dbDataSelectAndReturnAll($sql, null, true);
        return $result;
        // print_r($result);

    }

    function sumPasar($params) {
        $params = (array) $params;
        // print_r($params);exit();

        if ($params['filter'] == 'tahun') {
            // $where = "AND to_number(rr.TAHUN)=".$params['tahun_ini'];
            $where = "AND to_char(pr.TGL_BAYAR, 'YYYY')=".$params['tahun_ini'];
        } else if ($params['filter'] == 'bulan') {
            // $where = "AND to_number(rr.BULAN)=".$params['bulanini'];
            $where = "AND to_char(pr.TGL_BAYAR, 'MM')=".$params['bulanini'];
        }else{
            $where = "AND (TO_CHAR(pr.TGL_BAYAR,'YYYY-MM-DD')  BETWEEN '".$params['awal']."' and '".$params['akhir']."')";
        }

        $sql = "SELECT sum(pr.JML_BAYAR) as jml_bayar, sum(rr.TAGIHAN) as tagihan 
        FROM RETRIBUSI_PASAR rr
        LEFT OUTER JOIN PEMBAYARAN_PASAR pr ON pr.TAHUNTAGIHAN=rr.TAHUN 
 
        and pr.KODETAGIHANBANK=rr.ID_TEMPAT_USAHA

        WHERE 1=1 $where 

        order by pr.TGL_BAYAR desc";

        // print_r($sql);exit();

        $result =  $this->dbDataSelectAndReturnAll($sql, null, true);
        return $result;
        // print_r($result);

    }

    function sumSampah($params) {
        $params = (array) $params;
        // print_r($params);exit();

        if ($params['filter'] == 'tahun') {
            // $where = "AND to_number(rr.TAHUN)=".$params['tahun_ini'];
            $where = "AND to_char(pr.TGL_BAYAR, 'YYYY')=".$params['tahun_ini'];
        } else if ($params['filter'] == 'bulan') {
            // $where = "AND to_number(rr.BULAN)=".$params['bulanini'];
            $where = "AND to_char(pr.TGL_BAYAR, 'MM')=".$params['bulanini'];
        } else {
            $where = "AND (TO_CHAR(pr.TGL_BAYAR,'YYYY-MM-DD')  BETWEEN '".$params['awal']."' and '".$params['akhir']."')";
        }

        $sql = "SELECT sum(pr.JML_BAYAR) as jml_bayar, sum(rr.RETRIBUSI) as tagihan 
            
        FROM RETRIBUSI_SAMPAH rr
        LEFT OUTER JOIN PEMBAYARAN_SAMPAH pr ON pr.TAHUNTAGIHAN=rr.TAHUN 
        and pr.BULANTAGIHAN=rr.BULAN
        and pr.KODETAGIHANBANK=(rr.A || rr.B || rr.C || rr.D || rr.E || rr.F || rr.G || rr.H || rr.I)

        WHERE 1=1 $where

        order by pr.TGL_BAYAR desc";

        $result =  $this->dbDataSelectAndReturnAll($sql, null, true);
        return $result;
        // print_r($result);

    }

    public function dashEretribusi($params) {
        $params = (array) $params;
        $type = isset($params['type']) ? $params['type'] : 'html';
        $export_type = isset($params['export_type']) ? $params['export_type'] : 'stream';
        // print_r($params);
        $tahun_ini = date('Y'); // Tahunan ini
        $bulan_ini = date('m'); // Tahunan ini
        $hari_ini = date("Y-m-d"); // Hari ini
        // print_r($tahun_ini);exit();

        $tahun_awal = date('Y-m-d', mktime(0, 0, 0, 1, 1, $tahun_ini));
        $tahun_akhir = date('Y-m-d', mktime(0, 0, 0, 12, 31, $tahun_ini));

        $tgl_pertama = date('Y-m-01', strtotime($hari_ini));
        $tgl_terakhir = date('Y-m-t', strtotime($hari_ini));
        // $bln_sebelum = date('Y-m-01', strtotime($hari_ini. '- 1 month'));
        $bln_sebelum = date('Y-m-t', strtotime($hari_ini. '- 1 month'));

        // SUM TAHUN
        $tahunini['awal'] = $tahun_awal;
        $tahunini['akhir'] = $tahun_akhir;
        $tahunini['tahun_ini'] = $tahun_ini;
        $tahunini['filter'] = 'tahun';

        $sumRusunawaTahun = $this->sumRusunawa($tahunini);
        $sumPasarTahun = $this->sumPasar($tahunini);
        $sumSampahTahun = $this->sumSampah($tahunini);

        $sumTahun['rusunawa'] = $sumRusunawaTahun[0]->jml_bayar;
        $sumTahun['pasar'] = $sumPasarTahun[0]->jml_bayar;
        $sumTahun['sampah'] = $sumSampahTahun[0]->jml_bayar;

        // print_r($sumTahun);exit();

        $sum_harus_bayar = $sumRusunawaTahun[0]->tagihan + $sumPasarTahun[0]->tagihan + $sumSampahTahun[0]->tagihan;
        $sum_dibayar = $sumRusunawaTahun[0]->jml_bayar + $sumPasarTahun[0]->jml_bayar + $sumSampahTahun[0]->jml_bayar;

        $dibayarTahun = array();
        array_push($dibayarTahun, intval($sumRusunawaTahun[0]->jml_bayar), intval($sumPasarTahun[0]->jml_bayar), intval($sumSampahTahun[0]->jml_bayar));

        $sumTagihanTahun = array();
        array_push($sumTagihanTahun, intval($sumRusunawaTahun[0]->tagihan), intval($sumPasarTahun[0]->tagihan), intval($sumSampahTahun[0]->tagihan));

        // SUM BULAN
        $bulanini['awal'] = $tgl_pertama;
        $bulanini['akhir'] = $tgl_terakhir;
        $bulanini['filter'] = '';

        $sumRusunawaBulan = $this->sumRusunawa($bulanini);
        $sumPasarBulan = $this->sumPasar($bulanini);
        $sumSampahBulan = $this->sumSampah($bulanini);

        // exit();

        $sumBulan['rusunawa'] = $sumRusunawaBulan[0]->jml_bayar;
        $sumBulan['pasar'] = $sumPasarBulan[0]->jml_bayar;
        $sumBulan['sampah'] = $sumSampahBulan[0]->jml_bayar;

        $sum_bulan_dibayar = $sumRusunawaBulan[0]->jml_bayar + $sumRusunawaBulan[0]->jml_bayar + $sumRusunawaBulan[0]->jml_bayar;
        // $sum_bulan_tagihan = $sumRusunawaBulan[0]->tagihan + $sumRusunawaBulan[0]->tagihan + $sumRusunawaBulan[0]->tagihan;

        // SUM ALL BULAN
        $bulaninisum['awal'] = $tgl_pertama;
        $bulaninisum['akhir'] = $tgl_terakhir;
        $bulaninisum['bulanini'] = $bulan_ini;
        $bulaninisum['filter'] = 'bulan';

        $sumAllRusunawaBulan = $this->sumRusunawa($bulaninisum);
        $sumAllPasarBulan = $this->sumPasar($bulaninisum);
        $sumAllSampahBulan = $this->sumSampah($bulaninisum);

        // $sum_bulan_dibayar = $sumAllRusunawaBulan[0]->jml_bayar + $sumAllRusunawaBulan[0]->jml_bayar + $sumAllRusunawaBulan[0]->jml_bayar;
        $sum_bulan_tagihan = $sumAllRusunawaBulan[0]->tagihan + $sumAllRusunawaBulan[0]->tagihan + $sumAllRusunawaBulan[0]->tagihan;

        // SUM BULAN LALU
        $bulanlalu['awal'] = $tahun_awal;
        $bulanlalu['akhir'] = $bln_sebelum;
        $bulanlalu['filter'] = '';

        $sumRusunawaBulanLalu = $this->sumRusunawa($bulanlalu);
        $sumPasarBulanLalu = $this->sumPasar($bulanlalu);
        $sumSampahBulanLalu = $this->sumSampah($bulanlalu);

        $sumBulanLalu['rusunawa'] = $sumRusunawaBulanLalu[0]->jml_bayar;
        $sumBulanLalu['pasar'] = $sumPasarBulanLalu[0]->jml_bayar;
        $sumBulanLalu['sampah'] = $sumSampahBulanLalu[0]->jml_bayar;

        // SUM HARI INI
        $hariini['awal'] = $hari_ini;
        $hariini['akhir'] = $hari_ini;
        $hariini['filter'] = '';

        $sumRusunawaNow = $this->sumRusunawa($hariini);
        $sumPasarNow = $this->sumPasar($hariini);
        $sumSampahNow = $this->sumSampah($hariini);

        $sumNow['rusunawa'] = $sumRusunawaNow[0]->jml_bayar;
        $sumNow['pasar'] = $sumPasarNow[0]->jml_bayar;
        $sumNow['sampah'] = $sumSampahNow[0]->jml_bayar;

        $today = getdate();
        $tahun=$today['year'];
        $bulan=$today['mon'];
        $hari=$today['mday'];
        $months = array(1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember');


        $data['sumTahun'] = $sumTahun;
        $data['sumBulan'] = $sumBulan;
        $data['sumBulanLalu'] = $sumBulanLalu;
        $data['sumNow'] = $sumNow;
        $data['bulan'] = $months[$bulan];
        if ($bulan == 1) {
            $data['bulanLalu'] = $months[$bulan];
        } else {
            $data['bulanLalu'] = $months[$bulan-1];
        }
        
        // $data['bulanLalu'] = $months[$bulan-1];
        $data['tahun'] = $tahun;
        $data['sum_harus_bayar'] = $sum_harus_bayar;
        $data['sum_dibayar'] = $sum_dibayar;
        $data['sum_bulan_tagihan'] = $sum_bulan_tagihan;
        $data['sum_bulan_dibayar'] = $sum_bulan_dibayar;
        $data['ket'] = ['RUSUNAWA','PASAR', 'SAMPAH'];
        $data['harus_dibayar'] = $sumTagihanTahun;
        $data['dibayar'] = $dibayarTahun;


        // print_r($data);exit();

        echo json_encode($data);

        // $htmlTpl = "dashRetribusi.html";
        // $cssTpl = "asset/bootstrap.min.css";
        // // $cssTpl = "asset/components.css";

        // if ($type === 'html') {
        //     $html = $this->createHtmlExport();
        //     $html->addCssFile($cssTpl);
        //     $html->addHtmlFile($htmlTpl, $data);
        //     // echo $html->returnHtml(); exit;
        //     if ($export_type === 'stream') {
        //         echo $html->returnHtml();
        //         exit();
        //     } else {
        //         $html->saveHtml("Dashboard E-Retribusi.html");
        //     }
        //     //echo $html->returnHtml();
        //     //exit;
        // } elseif ($type === 'pdf') {
        //     $pdf = $this->createHtml2Pdf();
        //     $pdf->setPageSize(210, 330, 'L'); // width, height, orientation = [P]ortrait [L]anscape
        //     $pdf->setMargins(7, 7, 10, 15); // left, right, top, bottom (milimeter)
        //     // Tanda | untuk mengatur posisi text -> Left|Center|Right (lih. doc. mPDF)
        //     $pdf->addCssFile($cssTpl);
        //     $pdf->addHtmlFile($htmlTpl, $data);
        //     $pdf->savePdf("Biodata Lengkap Pegawai.pdf", true, $export_type);
        // }

    }

    public function retribusi_inquiry($params) {
        $params = (array) $params;
        // print_r($params);exit();
        if(!isset($params['kodebilling'])){
            echo '{"status" : "93", "message":"Transaksi tidak dapat diselesaikan, melanggar aturan database"}';
            exit();
        }

        $kode = $params['kodebilling'];

        $kodebpd = substr($kode, 0, 4);

        if ($kodebpd == '0202') {
            $kodebilling = substr($kode, 4);
        } else {
            $kodebilling = $kode;
        }
        // print_r($kode);exit();
        $kodd = array("0215", "0202", "0211", "0217", "0220");
        if (!in_array($kodebpd, $kodd)){
            echo '{"status" : "31", "message":"Transaksi ditolak karena kode bank tidak dikenal"}';
            exit(); 
        }

        //rusunawa
        //0215422142001
        //{"kodebpd":"0215","kodebilling":"1234564501"}
        //{"kodebilling":"0215123454501"}
        if ($kodebpd == '0215') {
            // $kodetagihan = substr($kodebilling, 0, -2);
            $sql = "SELECT
                        rr.PENGHUNI AS nama,
                        rr.TAHUNTAGIHAN AS tahun,
                        rr.BULANTAGIHAN AS bulan,
                        rr.KODETAGIHANBANK AS kodebilling,
                        rr.TAGIHANSEWA AS total_tagihan,
                        rr.STATUS_PEMBAYARAN AS status_pembayaran,
                        CONCAT(rr.RUSUNAWA, rr.KODEALAMAT) AS alamatwr,
                        rr.TAHUNTAGIHAN,
                        TO_CHAR( rr.TGL_JATUH_TEMPO, 'DD-MM-YYYY' ) as tgl_jatuh_tempo,
                        rr.BULANTAGIHAN,
                        rr.KODETAGIHANBANK,
                        get_denda_retribusi (rr.TAGIHANSEWA, nvl(pr.JML_BAYAR,0), to_number(to_char( rr.TGL_JATUH_TEMPO, 'MM' )), to_number(to_char( rr.TGL_JATUH_TEMPO, 'YYYY' )), to_number( to_char( SYSDATE, 'MM' )), to_number( to_char( SYSDATE, 'YYYY' )), 0, 0, 0, to_number( to_char( rr.TGL_JATUH_TEMPO, 'DD' )), to_number( to_char( SYSDATE, 'DD' ))) DENDA
                    FROM
                        RETRIBUSI_RUSUNAWA rr 
                        LEFT OUTER JOIN PEMBAYARAN_RUSUNAWA pr ON pr.TAHUNTAGIHAN=rr.TAHUNTAGIHAN 
                        and pr.BULANTAGIHAN=rr.BULANTAGIHAN 
                        and pr.KODETAGIHANBANK=rr.KODETAGIHANBANK
                    WHERE
                        rr.KODETAGIHANBANK = '".$kodebilling."'
                        ";

            $result = $this->dbDataSelectAndReturnAll($sql, null, true);

            // print_r($sql); exit;
            $rows = array();
            $data = array();
            $total_pokok = 0;
            $total_denda = 0;
            $total_tagihan = 0;
            foreach ($result as $obj) {
                // $obj1 = clone $obj;
                $obj1 = new stdClass;
                $obj2 = new stdClass;
                // print_r($obj);exit();
                $sql_tagihan = "SELECT
                        pr.BULANTAGIHAN AS bulan
                    FROM
                        PEMBAYARAN_RUSUNAWA pr 
                    WHERE
                        pr.TAHUNTAGIHAN =  ".$obj->tahuntagihan."
                        AND pr.KODETAGIHANBANK =  ".$obj->kodetagihanbank."
                        
                    ORDER BY pr.BULANTAGIHAN DESC
                        ";
                
                $tagihan = $this->dbDataSelectAndReturnAll($sql_tagihan, null, true);
                

                if (isset($params['action']) == "json") {
                    $obj1->bulan = $obj->bulantagihan;
                    $obj1->tahun = $obj->tahuntagihan;
                    $obj1->tgl_jatuh_tempo = $obj->tgl_jatuh_tempo;
                    $obj1->pokok = intval($obj->total_tagihan);
                    $obj1->denda = intval($obj->denda);
                    $obj1->total = intval($obj->total_tagihan) + intval($obj->denda);
                    $obj1->jns_tagihan = 'objek';
                    $data[] = $obj1;

                    $total_pokok += $obj1->pokok;
                    $total_denda += $obj1->denda;
                    $total_tagihan += $obj1->total;
                } else {
                    if (!$tagihan) {
                        $obj1->bulan = $obj->bulantagihan;
                        $obj1->tahun = $obj->tahuntagihan;
                        $obj1->tgl_jatuh_tempo = $obj->tgl_jatuh_tempo;
                        $obj1->pokok = intval($obj->total_tagihan);
                        $obj1->denda = intval($obj->denda);
                        $obj1->total = intval($obj->total_tagihan) + intval($obj->denda);
                        $obj1->jns_tagihan = 'objek';
                        $data[] = $obj1;

                        $total_pokok += $obj1->pokok;
                        $total_denda += $obj1->denda;
                        $total_tagihan += $obj1->total;
                    } else {
                        echo '{"status" : "88", "message":"Tagihan sudah terbayar"}';
                        exit();
                    }

                }

                $obj2->kodebilling = $obj->kodebilling;
                $obj2->kodewr = '';
                $obj2->namawr = $obj->nama;
                $obj2->alamatwr = $obj->alamatwr;
                $obj2->alamatobjek = $obj->alamatwr;
                $obj2->jns_retribusi = 'RUSUNAWA';

                $obj2->tagihan = $data;

                $obj2->periode_awal = '';
                $obj2->periode_akhir = '';
                $obj2->total_pokok = $total_pokok;
                $obj2->total_denda = $total_denda;
                $obj2->total_tagihan = $total_tagihan;

                $rows = $obj2;
            }

            // print_r($total_pokok);exit();
            // print_r($rows);exit();

            $total = count($result);
            if ($total > 0) {
                $hasil = json_encode($rows);
                if (isset($params['action']) == "json") {
                    $hasilnya = json_decode($hasil);
                    return $hasilnya;
                } else {
                    echo '{"status" : "00", "message":"Tagihan ditemukan", "result":' . $hasil . '}';
                    exit();
                }
            } else {
                echo '{"status" : "87","message":"Transaksi ditolak karena no tagihan tidak ada"}';
                exit();
            }

        } 

        //sampah
        //1013304512001
        //{"kodebpd":"0202","kodebilling":"123456789"}
        //{"kodebilling":"02021234567894501"}
        if ($kodebpd == '0202') {

            // $kodetagihan = substr($kodebilling, 0, -4);

            $tahunbulan = substr($kode, 13, 4); 

            // sebelumnya digunakan <= '2308' tetapi kembali aktif untuk bulan 092025 - 102025
            // tidak dipergunakan lagi
            if($tahunbulan >= '1701'){

                //edit 09 2025
                $curl = curl_init();

                curl_setopt_array($curl, array(
                  CURLOPT_URL => 'https://persampahan.slemankab.go.id/api/inquiry',
                  CURLOPT_RETURNTRANSFER => true,
                  CURLOPT_ENCODING => '',
                  CURLOPT_MAXREDIRS => 10,
                  CURLOPT_TIMEOUT => 0,
                  CURLOPT_FOLLOWLOCATION => true,
                  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                  CURLOPT_CUSTOMREQUEST => 'POST',
                  CURLOPT_POSTFIELDS =>'{
                "kodebilling": "'.$kode.'"
                }',
                  CURLOPT_HTTPHEADER => array(
                    'Authorization: Bearer aFU5vJZb7MnUv0XpkQDBftAc69xjgjLf',
                    'Content-Type: application/json',
                    'User-Agent: curl/7.64.0',   // samakan dengan curl CLI
                    'Accept: */*',               // default CLI
                    'Connection: keep-alive'     // default CLI
                  ),
                ));

                $response = curl_exec($curl);

                curl_close($curl);

                if (isset($params['action']) == "json") {
                    $hasilnya = json_decode($response);
                    return $hasilnya->result->tagihan;
                } else {
                    echo $response;
                    exit();
                }

                //----------------------------------------------

                // $curl = curl_init();

                // curl_setopt_array($curl, array(
                //   CURLOPT_URL => 'https://persampahan.slemankab.go.id/api/inquiry',
                //   CURLOPT_RETURNTRANSFER => true,
                //   CURLOPT_ENCODING => '',
                //   CURLOPT_MAXREDIRS => 10,
                //   CURLOPT_TIMEOUT => 0,
                //   CURLOPT_FOLLOWLOCATION => true,
                //   CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                //   CURLOPT_CUSTOMREQUEST => 'POST',
                //   CURLOPT_POSTFIELDS =>'{
                // "kodebilling": "'.$kode.'"
                // }',
                //   CURLOPT_HTTPHEADER => array(
                //     'Authorization: Bearer aFU5vJZb7MnUv0XpkQDBftAc69xjgjLf',
                //     'Content-Type: application/json'
                //   ),
                // ));

                // $response = curl_exec($curl);

                // curl_close($curl);

                // if (isset($params['action']) == "json") {
                //     $hasilnya = json_decode($response);
                //     return $hasilnya->result->tagihan;
                // } else {
                //     echo $response;
                //     exit();
                // }
            }else{
            
                //dipake untuk 2024 02 keatas

                $sql = "SELECT
                            rr.NAMA_PELANGGAN AS nama,
                            ( rr.A || rr.B || rr.C || rr.D || rr.E || rr.F || rr.G || rr.H || rr.I || SUBSTR(rr.TAHUN, -2) || rr.BULAN) AS kodebilling,
                            rr.RETRIBUSI AS total_tagihan,
                            rr.STATUS_PEMBAYARAN AS status_pembayaran,
                            rr.ALAMAT AS alamatwr,
                            TO_CHAR( rr.TGL_JATUH_TEMPO, 'DD-MM-YYYY' ) as tgl_jatuh_tempo,
                            rr.TAHUN,
                            rr.BULAN,
                            get_denda_retribusi (rr.RETRIBUSI, nvl(pr.JML_BAYAR, 0), to_number(to_char( rr.TGL_JATUH_TEMPO, 'MM' )), to_number(to_char( rr.TGL_JATUH_TEMPO, 'YYYY' )), to_number( to_char( SYSDATE, 'MM' )), to_number( to_char( SYSDATE, 'YYYY' )), 0, 0, 0, to_number( to_char( rr.TGL_JATUH_TEMPO, 'DD' )), to_number( to_char( SYSDATE, 'DD' ))) DENDA
                        FROM
                            RETRIBUSI_SAMPAH rr 
                            LEFT OUTER JOIN PEMBAYARAN_SAMPAH pr ON pr.TAHUNTAGIHAN=rr.TAHUN 
                            and pr.BULANTAGIHAN=rr.BULAN
                            and pr.KODETAGIHANBANK=(rr.A || rr.B || rr.C || rr.D || rr.E || rr.F || rr.G || rr.H || rr.I)
                        WHERE
                            ( rr.A || rr.B || rr.C || rr.D || rr.E || rr.F || rr.G || rr.H || rr.I || SUBSTR(rr.TAHUN, -2) || rr.BULAN) = '".$kodebilling."'
                            ";

                $result = $this->dbDataSelectAndReturnAll($sql, null, true);

                // print_r($sql); exit;
                $rows = array();
                $data = array();
                $total_pokok = 0;
                $total_denda = 0;
                $total_tagihan = 0;
                foreach ($result as $obj) {
                    // $obj2 = clone $obj;
                    $obj1 = new stdClass;
                    $obj2 = new stdClass;
                    // print_r($obj);exit();
                    $sql_tagihan = "SELECT
                            pr.BULANTAGIHAN AS bulan
                        FROM
                            PEMBAYARAN_SAMPAH pr 
                        WHERE
                            pr.TAHUNTAGIHAN =  ".$obj->tahun."
                            AND pr.BULANTAGIHAN = ".$obj->bulan."
                            AND (pr.KODETAGIHANBANK || SUBSTR(pr.TAHUNTAGIHAN, -2) || pr.BULANTAGIHAN)=  ".$obj->kodebilling."
                            
                        ORDER BY pr.BULANTAGIHAN DESC
                            ";
                    
                    $tagihan = $this->dbDataSelectAndReturnAll($sql_tagihan, null, true);
                    // print_r($tagihan);

                    if (isset($params['action']) == "json") {
                        $obj1->bulan = $obj->bulan;
                        $obj1->tahun = $obj->tahun;
                        $obj1->tgl_jatuh_tempo = $obj->tgl_jatuh_tempo;
                        $obj1->pokok = intval($obj->total_tagihan);
                        if($tahunbulan == '2401'){
                            //denda bulan januari 2024 dikali dua
                            $obj1->denda = intval($obj->denda)*2;
                        }else{
                            $obj1->denda = intval($obj->denda);
                        }
                        $obj1->total = intval($obj->total_tagihan) + intval($obj1->denda);
                        $obj1->jns_tagihan = 'objek';
                        $data[] = $obj1;

                        $total_pokok += $obj1->pokok;
                        $total_denda += $obj1->denda;
                        $total_tagihan += $obj1->total;
                    } else {
                        if (!$tagihan) {
                            $obj1->bulan = $obj->bulan;
                            $obj1->tahun = $obj->tahun;
                            $obj1->tgl_jatuh_tempo = $obj->tgl_jatuh_tempo;
                            $obj1->pokok = intval($obj->total_tagihan);
                            if($tahunbulan == '2401'){
                                //denda bulan januari 2024 dikali dua
                                $obj1->denda = intval($obj->denda)*2;
                            }else{
                                $obj1->denda = intval($obj->denda);
                            }
                            $obj1->total = intval($obj->total_tagihan) + intval($obj1->denda);
                            $obj1->jns_tagihan = 'objek';
                            $data[] = $obj1;

                            $total_pokok += $obj1->pokok;
                            $total_denda += $obj1->denda;
                            $total_tagihan += $obj1->total;
                        } else {
                            echo '{"status" : "88", "message":"Tagihan sudah terbayar"}';
                            exit();
                        }
                    }

                    $obj2->kodebilling = $kodebpd.''.$obj->kodebilling;
                    $obj2->kodewr = '';
                    $obj2->namawr = $obj->nama;
                    $obj2->alamatwr = $obj->alamatwr;
                    $obj2->alamatobjek = '';
                    $obj2->jns_retribusi = 'SAMPAH';

                    $obj2->tagihan = $data;

                    $obj2->periode_awal = '';
                    $obj2->periode_akhir = '';
                    $obj2->total_pokok = $total_pokok;
                    $obj2->total_denda = $total_denda;
                    $obj2->total_tagihan = $total_tagihan;

                    $rows = $obj2;
                }
                // print_r($params);exit();

                $total = count($result);
                if ($total > 0) {
                    $hasil = json_encode($rows);
                    if (isset($params['action']) == "json") {
                        $hasilnya = json_decode($hasil);
                        return $hasilnya;
                    } else {
                        echo '{"status" : "00", "message":"Tagihan ditemukan", "result":' . $hasil . '}';
                        exit();
                    }
                } else {
                    echo '{"status" : "87","message":"Transaksi ditolak karena no tagihan tidak ada"}';
                    exit();
                }

                //dipake untuk 2024 02
            }



        }

        //pasar 
        //0211050020052001
        //{"kodebpd":"0211","kodebilling":"1234564501"}
        //{"kodebilling":"0211123456784501"}
        if ($kodebpd == '0211') {
            // $kodetagihan = substr($kodebilling, 0, -2);
            $sql = "SELECT
                        rr.NAMA_PEDAGANG AS nama,
                        rr.ID_TEMPAT_USAHA AS kodebilling,
                        rr.TAGIHAN AS total_tagihan,
                        rr.STATUS_PEMBAYARAN AS status_pembayaran,
                        CONCAT(CONCAT(rr.PASAR, ' '), rr.NO_DASARAN) AS alamatobjek,
                        rr.NO_DASARAN AS alamatwr,
                        TO_CHAR( rr.TGL_JATUH_TEMPO, 'DD-MM-YYYY' ) as tgl_jatuh_tempo,
                        rr.TAHUN,
                        rr.BULAN,
                        rr.ID_TEMPAT_USAHA,
                        get_denda_retribusi (rr.TAGIHAN, nvl(pr.JML_BAYAR, 0), to_number(to_char( rr.TGL_JATUH_TEMPO, 'MM' )), to_number(to_char( rr.TGL_JATUH_TEMPO, 'YYYY' )), to_number( to_char( SYSDATE, 'MM' )), to_number( to_char( SYSDATE, 'YYYY' )), 0, 0, 0, to_number( to_char( rr.TGL_JATUH_TEMPO, 'DD' )), to_number( to_char( SYSDATE, 'DD' ))) DENDA
                    FROM
                        RETRIBUSI_PASAR rr 
                        LEFT OUTER JOIN PEMBAYARAN_PASAR pr ON pr.TAHUNTAGIHAN=rr.TAHUN 
                        and pr.KODETAGIHANBANK=rr.ID_TEMPAT_USAHA
                    WHERE
                        rr.ID_TEMPAT_USAHA = '".$kodebilling."'
                        ";

            $result = $this->dbDataSelectAndReturnAll($sql, null, true);

            // print_r($result); exit;
            $rows = array();
            $data = array();
            $total_pokok = 0;
            $total_denda = 0;
            $total_tagihan = 0;
            foreach ($result as $obj) {
                // $obj2 = clone $obj;
                $obj1 = new stdClass;
                $obj2 = new stdClass;
                // print_r($obj);exit();
                $sql_tagihan = "SELECT
                        pr.BULANTAGIHAN AS bulan
                    FROM
                        PEMBAYARAN_PASAR pr 
                    WHERE
                        pr.TAHUNTAGIHAN =  ".$obj->tahun."
                        AND pr.KODETAGIHANBANK =  ".$obj->id_tempat_usaha."
                        
                    ORDER BY pr.BULANTAGIHAN DESC
                        ";
                
                $tagihan = $this->dbDataSelectAndReturnAll($sql_tagihan, null, true);

                

                if (isset($params['action']) == "json") {
                    $obj1->bulan = str_pad($obj->bulan, 2, "0", STR_PAD_LEFT);
                    $obj1->tahun = $obj->tahun;
                    $obj1->tgl_jatuh_tempo = $obj->tgl_jatuh_tempo;
                    $obj1->pokok = intval($obj->total_tagihan);
                    $obj1->denda = intval($obj->denda);
                    $obj1->total = intval($obj->total_tagihan) + intval($obj->denda);
                    $obj1->jns_tagihan = 'objek';
                    $data[] = $obj1;

                    $total_pokok += $obj1->pokok;
                    $total_denda += $obj1->denda;
                    $total_tagihan += $obj1->total;
                } else {
                    if (!$tagihan) {
                        $obj1->bulan = str_pad($obj->bulan, 2, "0", STR_PAD_LEFT);
                        $obj1->tahun = $obj->tahun;
                        $obj1->tgl_jatuh_tempo = $obj->tgl_jatuh_tempo;
                        $obj1->pokok = intval($obj->total_tagihan);
                        $obj1->denda = intval($obj->denda);
                        $obj1->total = intval($obj->total_tagihan) + intval($obj->denda);
                        $obj1->jns_tagihan = 'objek';
                        $data[] = $obj1;

                        $total_pokok += $obj1->pokok;
                        $total_denda += $obj1->denda;
                        $total_tagihan += $obj1->total;
                    } else {
                        echo '{"status" : "88", "message":"Tagihan sudah terbayar"}';
                        exit();
                    }
                }

                $obj2->kodebilling = $obj->kodebilling;
                $obj2->kodewr = '';
                $obj2->namawr = $obj->nama;
                $obj2->alamatwr = $obj->alamatobjek;
                $obj2->alamatobjek = $obj->alamatobjek;
                $obj2->jns_retribusi = 'PASAR';

                $obj2->tagihan = $data;

                $obj2->periode_awal = '';
                $obj2->periode_akhir = '';
                $obj2->total_pokok = $total_pokok;
                $obj2->total_denda = $total_denda;
                $obj2->total_tagihan = $total_tagihan;

                $rows = $obj2;
            }
            // print_r($rows);exit();

            $total = count($result);
            if ($total > 0) {
                $hasil = json_encode($rows);
                if (isset($params['action']) == "json") {
                    $hasilnya = json_decode($hasil);
                    return $hasilnya;
                } else {
                    echo '{"status" : "00", "message":"Tagihan ditemukan", "result":' . $hasil . '}';
                    exit();
                }
                // echo '{"status" : "00", "message":"Tagihan ditemukan", "result":' . $hasil . '}';
                // exit();
            } else {
                echo '{"status" : "87","message":"Transaksi ditolak karena no tagihan tidak ada"}';
                exit();
            }
        }


        //parkir 
        //{"kodebilling":"021702171510700010002"}
        if ($kodebpd == '0217') {
            $curl = curl_init();
            curl_setopt_array($curl, array(
                CURLOPT_URL => "https://interop.slemankab.go.id/api/xzwp6",
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => "",
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => "POST",
                CURLOPT_POSTFIELDS => "kodebilling=".$kodebilling,
                CURLOPT_HTTPHEADER => array(
                    "Authorization: Basic OWQzZWR5bTI6aExxS0ZTQ2lzdmkwODFGbjRmcUdFSUFYVWFNSGRkcks=",
                    "content-type: application/x-www-form-urlencoded"
                ),
            ));

            $response = curl_exec($curl);
            $err = curl_error($curl);

            curl_close($curl);

            if ($err) {
                echo '{"status" : "96", "message":"Transaksi ditolak karena terjadi error di host (database) "}';
                exit();
            } else {
                echo $response;
                exit();
            }
        }


        //kir kendaraan
        if ($kodebpd == '0220') {
             $curl = curl_init(); 
             curl_setopt_array($curl, array( 
             CURLOPT_URL => "http://sikresno.slemankab.go.id/kantor/knoynom/cek_data.php", 
             CURLOPT_RETURNTRANSFER => true, 
             CURLOPT_ENCODING => "", 
             CURLOPT_MAXREDIRS => 10, 
             CURLOPT_TIMEOUT => 30, 
             CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1, 
             CURLOPT_CUSTOMREQUEST => "POST", 
             CURLOPT_POSTFIELDS => 
            "apikeb=2bd92d89743d63ad419182bcd801c25132f765fd&kodebilling=$kode", 
             CURLOPT_HTTPHEADER => array( 
             "Authorization: Basic PlaceYourBasicAuthorizationCodeHere", 
             "content-type: application/x-www-form-urlencoded" 
             ), 
            )); 
            $response = curl_exec($curl); 
            $err = curl_error($curl); 
            curl_close($curl); 
            if ($err) { 
             echo "cURL Error #:" . $err; 
            } else { 
                echo $response;
                // $jsonres = json_decode($response);
                // // UNTUK MEMBUAT FORMAT BIAR SAMA
                
                // $total_pokok = 0;
                // $total_denda = 0;
                // $total_tagihan = 0;
                // $obj1 = new stdClass;
                // $obj2 = new stdClass;
                // $obj3 = new stdClass;

                // //data tagihan :
                // $obj3->bulan = '';
                // $obj3->tahun = '';
                // $obj3->tgl_jatuh_tempo = '';
                // $obj3->pokok = intval($jsonres->data[0]->total_pokok);
                // $obj3->denda = intval($jsonres->data[0]->total_denda);
                // $obj3->total = intval($jsonres->data[0]->total_tagihan);
                // $obj3->jns_tagihan = 'objek';
                // //end

                // $data = array($obj3);

                //     $obj2->kodebilling = $jsonres->data[0]->kodebilling;
                //     $obj2->kodewr = $jsonres->data[0]->kodewr;
                //     $obj2->namawr = $jsonres->data[0]->namawr;
                //     $obj2->alamatwr = $jsonres->data[0]->alamatwr;
                //     $obj2->alamatobjek = $jsonres->data[0]->alamatobjek;
                //     $obj2->jns_retribusi = $jsonres->data[0]->jns_retribusi;

                //     $obj2->tagihan = $data;

                //     $obj2->periode_awal = '';
                //     $obj2->periode_akhir = '';
                //     $obj2->total_pokok = intval($jsonres->data[0]->total_pokok);
                //     $obj2->total_denda = intval($jsonres->data[0]->total_denda);
                //     $obj2->total_tagihan = intval($jsonres->data[0]->total_tagihan);

                //     $rows = $obj2;
                //     // print_r(json_encode($rows)); 
                //     echo '{"status" : "00", "message":"Tagihan ditemukan", "result":' . json_encode($rows) . '}';
                
             //
            } 
        }

    }

    public function retribusi_payment($params, $returnArray = false, $isQris = false) {
        $params = (array) $params;
        // print_r($params);exit;

        if(!isset($params['kodebilling'])){
            echo '{"status" : "93", "message":"Transaksi tidak dapat diselesaikan, melanggar aturan database"}';
            exit();
        }

        $kode = $params['kodebilling'];

        $kodebpd = substr($kode, 0, 4);

        if ($kodebpd == '0202') {
            $kodebilling = substr($kode, 4);
        } else {
            $kodebilling = $kode;
        }

        if (substr($kodebilling, -4, 2) == '45') {
            $tahun = "19".substr($kodebilling, -4, 2);
        } else {
            $tahun = "20".substr($kodebilling, -4, 2);
        }

        $bulan = substr($kodebilling, -2);

        // print_r($tahun);exit();
        $kodd = array("0215", "0202", "0211", "0217", "0220");
        if (!in_array($kodebpd, $kodd)){
            echo '{"status" : "31", "message":"Transaksi ditolak karena kode bank tidak dikenal"}';
            exit(); 
        }

        $jml_bayar = $params['total_tagihan'];
        $tgl_bayar = $params['tanggal'];

        $no_struk = $params['no_struk'];

        $merchant = $params['merchant'];
        $bank = $params['bank'];

        //Rusunawa
        //{"kodebpd":"0215","kodebilling":"1234564501","tahun":"1945","bulan":"01","jml_bayar":"1000","tgl_bayar":"13-12-2020","denda":"0","merchant":"6010","bank":"112"}
        //{"kodebilling":"0215123454501","total_tagihan":"1100","tanggal":"20201222202900","no_struk":"","merchant":"6010","bank":"112"}
        if ($kodebpd == '0215') {

            $sqlcek = "SELECT rr.KODETAGIHANBANK, rr.TAGIHANSEWA  FROM RETRIBUSI_RUSUNAWA rr WHERE rr.KODETAGIHANBANK = '".$kodebilling."'";
            $cek =  $this->dbDataSelectAndReturnAll($sqlcek, null, true);

            if ($cek) {

                $sqlcekbayar = "SELECT rr.KODETAGIHANBANK FROM PEMBAYARAN_RUSUNAWA rr WHERE rr.KODETAGIHANBANK = '".$kodebilling."'";
                $cekbayar =  $this->dbDataSelectAndReturnAll($sqlcekbayar, null, true);

                if ($cekbayar) {
                    echo '{"status" : "88", "message":"Tagihan sudah terbayar"}';
                    exit();
                } else {
                    $denda = $params['total_tagihan'] - $cek[0]->tagihansewa;

                    if($isQris){
                        $jenis_bayar = 'QRIS';
                        $invoice_id = $params['invoice_id'];
                    }else{
                        $jenis_bayar = '';
                        $invoice_id = '';
                    }

                    $sql = "INSERT INTO PEMBAYARAN_RUSUNAWA (
                                TAHUNTAGIHAN,
                                BULANTAGIHAN,
                                KODETAGIHANBANK,
                                JML_BAYAR,
                                TGL_BAYAR,
                                DENDA,
                                TGL_REKAM_BAYAR,
                                KD_MERCHANT,
                                PEMBAYARAN_KE,
                                KODE_BANK,
                                INVOICE_ID,
                                NO_STRUK,
                                JNS_BAYAR
                            )
                            VALUES
                                ( '".$tahun."',
                                    '".$bulan."',
                                    '".$kodebilling."',
                                    '".$jml_bayar."',
                                    TO_DATE( '".$tgl_bayar."', 'YYYYMMDDHH24:MI:SS' ),
                                    '".$denda."',
                                    SYSDATE,
                                    '".$merchant."',
                                    '1',
                                    '".$bank."',
                                    '".$invoice_id."',
                                    '".$no_struk."',
                                    '".$jenis_bayar."')";
                    $sql_update = "UPDATE RETRIBUSI_RUSUNAWA 
                                    SET STATUS_PEMBAYARAN = 1 
                                    WHERE
                                        KODETAGIHANBANK = '".$kodebilling."' 
                                        AND TAHUNTAGIHAN = '".$tahun."' 
                                        AND BULANTAGIHAN = '".$bulan."'";

                    // echo $sql;exit();
                    $res = $this->dbDataExecute($sql, null);
                    $this->dbDataExecute($sql_update, null);

                    $respon = json_decode($res);

                    $params["action"] = "json";
                    $inquiry = $this->retribusi_inquiry($params);
                    // print_r($inquiry);exit();

                    if ($respon->success) {
                        if ($returnArray) {
                            return json_decode('{"status" : "00", "message":"Transaksi berhasil dilaksanakan","data":'.json_encode($inquiry).'}');
                        } else {
                            echo '{"status" : "00", "message":"Transaksi berhasil dilaksanakan","data":'.json_encode($inquiry).'}';
                            exit();
                        }
                    }else{
                        echo '{"status" : "96", "message":"Transaksi ditolak karena terjadi error di host (database) "}';
                        exit();
                    }
                }

            }else{
                echo '{"status" : "87","message":"Transaksi ditolak karena no tagihan tidak ada"}';
                exit();
            }
        } 

        //Sampah
        //1013304512001
        //{"kodebpd":"0202","kodebilling":"123456789","tahun":"1945","bulan":"01","jml_bayar":"1000","tgl_bayar":"13-12-2020","denda":"10","merchant":"6010","bank":"112"}
        //{"kodebilling":"02021234567894501","total_tagihan":"11000","tanggal":"20201222202900","no_struk":"","merchant":"6010","bank":"112"}
        if ($kodebpd == '0202') {

            $tahunbulan = substr($kode, 13, 4);
            // sebelumnya digunakan <= '2308' tetapi kembali aktif untuk bulan 092025 - 102025
            // tidak dipergunakan lagi
            if($tahunbulan >= '1701'){

                //edit 21 08 2025
                $curl = curl_init();

                curl_setopt_array($curl, array(
                  CURLOPT_URL => 'https://persampahan.slemankab.go.id/api/payment-request',
                  CURLOPT_RETURNTRANSFER => true,
                  CURLOPT_ENCODING => '',
                  CURLOPT_MAXREDIRS => 10,
                  CURLOPT_TIMEOUT => 0,
                  CURLOPT_FOLLOWLOCATION => true,
                  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                  CURLOPT_CUSTOMREQUEST => 'POST',
                  CURLOPT_POSTFIELDS =>'{
                "kodebilling": "'.$kode.'",
                "total_tagihan": "'.$jml_bayar.'",
                "tanggal": "'.$tgl_bayar.'",
                "no_struk": "'.$no_struk.'",
                "merchant": "'.$merchant.'",
                "bank": "'.$bank.'"
                }',
                  CURLOPT_HTTPHEADER => array(
                    'Authorization: Bearer aFU5vJZb7MnUv0XpkQDBftAc69xjgjLf',
                    'Content-Type: application/json',
                    'User-Agent: curl/7.64.0',   // samakan dengan curl CLI
                    'Accept: */*',               // default CLI
                    'Connection: keep-alive'     // default CLI
                  ),
                ));

                $response = curl_exec($curl);

                curl_close($curl);
                echo $response;

                //----------------------------------------------

                // $curl = curl_init();

                // curl_setopt_array($curl, array(
                //   CURLOPT_URL => 'https://persampahan.slemankab.go.id/api/payment-request',
                //   CURLOPT_RETURNTRANSFER => true,
                //   CURLOPT_ENCODING => '',
                //   CURLOPT_MAXREDIRS => 10,
                //   CURLOPT_TIMEOUT => 0,
                //   CURLOPT_FOLLOWLOCATION => true,
                //   CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                //   CURLOPT_CUSTOMREQUEST => 'POST',
                //   CURLOPT_POSTFIELDS =>'{
                // "kodebilling": "'.$kode.'",
                // "total_tagihan": "'.$jml_bayar.'",
                // "tanggal": "'.$tgl_bayar.'",
                // "no_struk": "'.$no_struk.'",
                // "merchant": "'.$merchant.'",
                // "bank": "'.$bank.'"
                // }',
                //   CURLOPT_HTTPHEADER => array(
                //     'Authorization: Bearer aFU5vJZb7MnUv0XpkQDBftAc69xjgjLf',
                //     'Content-Type: application/json'
                //   ),
                // ));

                // $response = curl_exec($curl);

                // curl_close($curl);
                // echo $response;

            } else {

            //dipake untuk 2024 02
            

                $sqlcek = "SELECT RETRIBUSI  FROM RETRIBUSI_SAMPAH WHERE ( A || B || C || D || E || F || G || H || I || SUBSTR(TAHUN, -2) || BULAN)  = '".$kodebilling."'";
                $cek =  $this->dbDataSelectAndReturnAll($sqlcek, null, true);

                if ($cek) {

                    
                    $sqlcekbayar = "SELECT rr.KODETAGIHANBANK FROM PEMBAYARAN_SAMPAH rr WHERE (rr.KODETAGIHANBANK || SUBSTR(rr.TAHUNTAGIHAN, -2) || rr.BULANTAGIHAN) = '".$kodebilling."'";
                    $cekbayar =  $this->dbDataSelectAndReturnAll($sqlcekbayar, null, true);

                    if ($cekbayar) {
                        echo '{"status" : "88", "message":"Tagihan sudah terbayar"}';
                        exit();
                    } else {
                        $kodebilling = substr($kodebilling, 0, -4);
                        $denda = $params['total_tagihan'] - $cek[0]->retribusi;

                        $sql = "INSERT INTO PEMBAYARAN_SAMPAH (
                                    TAHUNTAGIHAN,
                                    BULANTAGIHAN,
                                    KODETAGIHANBANK,
                                    JML_BAYAR,
                                    TGL_BAYAR,
                                    DENDA,
                                    TGL_REKAM_BAYAR,
                                    KD_MERCHANT,
                                    PEMBAYARAN_KE,
                                    KODE_BANK
                                )
                                VALUES
                                    ( '".$tahun."',
                                        '".$bulan."',
                                        '".$kodebilling."',
                                        '".$jml_bayar."',
                                        TO_DATE( '".$tgl_bayar."', 'YYYYMMDDHH24:MI:SS' ),
                                        '".$denda."',
                                        SYSDATE,
                                        '".$merchant."',
                                        '1',
                                        '".$bank."')";
                        $sql_update = "UPDATE RETRIBUSI_SAMPAH 
                                        SET STATUS_PEMBAYARAN = 1 
                                        WHERE
                                            ( A || B || C || D || E || F || G || H || I ) = '".$kodebilling."' 
                                            AND TAHUN = '".$tahun."' 
                                            AND BULAN = '".$bulan."'";

                        // echo $sql;exit();
                        $res = $this->dbDataExecute($sql, null);
                        $this->dbDataExecute($sql_update, null);

                        $respon = json_decode($res);

                        $params["action"] = "json";
                        $inquiry = $this->retribusi_inquiry($params);
                        // print_r($inquiry);exit();

                        if ($respon->success) {
                            echo '{"status" : "00", "message":"Transaksi berhasil dilaksanakan","data":'.json_encode($inquiry).'}';
                            exit();
                        }else{
                            echo '{"status" : "96", "message":"Transaksi ditolak karena terjadi error di host (database) "}';
                            exit();
                        }

                    }

                }else{
                    echo '{"status" : "87","message":"Transaksi ditolak karena no tagihan tidak ada"}';
                    exit();
                }

            //dipake untuk 2024 02

            }
        }

        //Pasar 
        //{"kodebpd":"0211","kodebilling":"1234564501","tahun":"1945","bulan":"01","jml_bayar":"1000","tgl_bayar":"13-12-2020","denda":"10","merchant":"6010","bank":"112"}
        //{"kodebilling":"0211123456784501","total_tagihan":"1100","tanggal":"20201222202900","no_struk":"","merchant":"6010","bank":"112"}
        if ($kodebpd == '0211') {

            $sqlcek = "SELECT rr.ID_TEMPAT_USAHA, rr.TAGIHAN  FROM RETRIBUSI_PASAR rr WHERE rr.ID_TEMPAT_USAHA = '".$kodebilling."'";
            $cek =  $this->dbDataSelectAndReturnAll($sqlcek, null, true);

            if ($cek) {

                $sqlcekbayar = "SELECT rr.KODETAGIHANBANK FROM PEMBAYARAN_PASAR rr WHERE rr.KODETAGIHANBANK = '".$kodebilling."'";
                $cekbayar =  $this->dbDataSelectAndReturnAll($sqlcekbayar, null, true);

                if ($cekbayar) {
                    echo '{"status" : "88", "message":"Tagihan sudah terbayar"}';
                    exit();
                } else {
                    $denda = $params['total_tagihan'] - $cek[0]->tagihan;

                    if($isQris){
                        $jenis_bayar = 'QRIS';
                        $invoice_id = $params['invoice_id'];
                    }else{
                        $jenis_bayar = '';
                        $invoice_id = '';
                    }

                    $sql = "INSERT INTO PEMBAYARAN_PASAR (
                                TAHUNTAGIHAN,
                                BULANTAGIHAN,
                                KODETAGIHANBANK,
                                JML_BAYAR,
                                TGL_BAYAR,
                                DENDA,
                                TGL_REKAM_BAYAR,
                                KD_MERCHANT,
                                PEMBAYARAN_KE,
                                INVOICE_ID,
                                JNS_BAYAR,
                                NO_STRUK,
                                KODE_BANK
                            )
                            VALUES
                                ( '".$tahun."',
                                    '".$bulan."',
                                    '".$kodebilling."',
                                    '".$jml_bayar."',
                                    TO_DATE( '".$tgl_bayar."', 'YYYYMMDDHH24:MI:SS' ),
                                    '".$denda."',
                                    SYSDATE,
                                    '".$merchant."',
                                    '1',
                                    '".$invoice_id."',
                                    '".$jenis_bayar."',
                                    '".$no_struk."',
                                    '".$bank."')";
                    $sql_update = "UPDATE RETRIBUSI_PASAR 
                                    SET STATUS_PEMBAYARAN = 1 
                                    WHERE
                                        ID_TEMPAT_USAHA = '".$kodebilling."' 
                                        AND TAHUN = '".$tahun."' 
                                        AND BULAN = '".intval($bulan)."'";

                    // echo $sql;exit();
                    $res = $this->dbDataExecute($sql, null);
                    $this->dbDataExecute($sql_update, null);

                    $respon = json_decode($res);

                    $params["action"] = "json";
                    $inquiry = $this->retribusi_inquiry($params);
                    // print_r($inquiry);exit();

                    if ($respon->success) {
                        if ($returnArray) {
                            return json_decode('{"status" : "00", "message":"Transaksi berhasil dilaksanakan","data":'.json_encode($inquiry).'}');
                        } else {
                            echo '{"status" : "00", "message":"Transaksi berhasil dilaksanakan","data":'.json_encode($inquiry).'}';
                            exit();
                        }
                    }else{
                        echo '{"status" : "96", "message":"Transaksi ditolak karena terjadi error di host (database) "}';
                        exit();
                    }

                    // if ($respon->success) {
                    //     echo '{"status" : "00", "message":"Transaksi berhasil dilaksanakan"}';
                    //     exit();
                    // }else{
                    //     echo '{"status" : "96", "message":"Transaksi ditolak karena terjadi error di host (database) "}';
                    //     exit();
                    // }
                }

            }else{
                echo '{"status" : "87","message":"Transaksi ditolak karena no tagihan tidak ada"}';
                exit();
            }
        }


        //Parkir 
        //{"kodebilling": "02171510700010002","total_tagihan": "2727000","tanggal": "20200924123600","no_struk": "916143329648","merchant": "6010","bank": "112"}
        if ($kodebpd == '0217') {
            $curl = curl_init();
            curl_setopt_array($curl, array(
                CURLOPT_URL => "https://interop.slemankab.go.id/api/x9nb6",
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => "",
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => "POST",
                CURLOPT_POSTFIELDS => "kodebilling=".$kodebilling."&total_tagihan=".$jml_bayar."&tanggal=".$tgl_bayar."&no_struk=".$no_struk."&merchant=".$merchant."&bank=".$bank."",
                CURLOPT_HTTPHEADER => array(
                    "Authorization: Basic OWQzZWR5bTI6aExxS0ZTQ2lzdmkwODFGbjRmcUdFSUFYVWFNSGRkcks=",
                    "content-type: application/x-www-form-urlencoded"
                ),
            ));

            $response = curl_exec($curl);
            $err = curl_error($curl);

            curl_close($curl);

            if ($err) {
                echo '{"status" : "96", "message":"Transaksi ditolak karena terjadi error di host (database) "}';
                exit();
            } else {
                echo $response;
                exit();
            }

        }
        
        //Kir Kendaraan
        if ($kodebpd == '0220') {

            $params = (array) $params;

            if(!isset($params['kodebilling'])){
                echo '{"status" : "93", "message":"Transaksi tidak dapat diselesaikan, melanggar aturan database"}';
                    exit();
                }
                $kode = $params['kodebilling'];
                $jml_bayar = $params['total_tagihan'];
                $tgl_bayar = $params['tanggal'];
                $no_struk = $params['no_struk'];
                $merchant = $params['merchant'];
                $bank = $params['bank'];
            
                 $curl = curl_init(); 
                 curl_setopt_array($curl, array( 
                 CURLOPT_URL => "http://sikresno.slemankab.go.id/kantor/knoynom/bayar_kir.php", 
                 CURLOPT_RETURNTRANSFER => true, 
                 CURLOPT_ENCODING => "", 
                 CURLOPT_MAXREDIRS => 10, 
                 CURLOPT_TIMEOUT => 30, 
                 CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1, 
                 CURLOPT_CUSTOMREQUEST => "POST", 
                 CURLOPT_POSTFIELDS => 
                 "apikeb=2bd92d89743d63ad419182bcd801c25132f765fd&kodebilling=$kode&total_tagihan=$jml_bayar&tanggal_bayar=$tgl_bayar&bank=&bank&merchant=$merchant&no_struk=$no_struk", 
                 CURLOPT_HTTPHEADER => array( 
                 "Authorization: Basic PlaceYourBasicAuthorizationCodeHere", 
                 "content-type: application/x-www-form-urlencoded" 
                 ), 
                )); 
                $response = curl_exec($curl); 
                $err = curl_error($curl); 
                curl_close($curl); 
                if ($err) { 
                 echo "cURL Error #:" . $err; 
                } else { 
                    echo $response; 
                }  
        }

    }

    public function retribusi_reversal($params) {
        $params = (array) $params;
        // print_r($params);exit();

        if(!isset($params['kodebilling'])){
            echo '{"status" : "93", "message":"Transaksi tidak dapat diselesaikan, melanggar aturan database"}';
            exit();
        }

        $kode = $params['kodebilling'];

        $kodebpd = substr($kode, 0, 4);

        if ($kodebpd == '0202') {
            $kodebilling = substr($kode, 4);
        } else {
            $kodebilling = $kode;
        }

        if (substr($kodebilling, -4, 2) == '45') {
            $tahun = "19".substr($kodebilling, -4, 2);
        } else {
            $tahun = "20".substr($kodebilling, -4, 2);
        }

        $kodd = array("0215", "0202", "0211", "0217");
        if (!in_array($kodebpd, $kodd)){
            echo '{"status" : "31", "message":"Transaksi ditolak karena kode bank tidak dikenal"}';
            exit(); 
        }
        
        
        $bulan = substr($kodebilling, -2);

        $no_struk = $params['no_struk'];

        // $kodebpd = $params['kodebpd'];
        // $kodebilling = $params['kodebilling'];
        // $tahun = $params['tahun'];
        // $bulan = $params['bulan'];

        //rusunawa
        //{"kodebilling":"0215123454501","no_struk":""}
        //{"kodebpd":"0215","kodebilling":"1234564501","tahun":"1945","bulan":"01"}
        if ($kodebpd == '0215') {

            $sqlcek = "SELECT rr.KODETAGIHANBANK FROM PEMBAYARAN_RUSUNAWA rr WHERE rr.KODETAGIHANBANK = '".$kodebilling."'";
            $cek =  $this->dbDataSelectAndReturnAll($sqlcek, null, true);

            if ($cek) {
                $sql = "DELETE FROM PEMBAYARAN_RUSUNAWA
                        WHERE
                            KODETAGIHANBANK = '".$kodebilling."' 
                            AND TAHUNTAGIHAN = '".$tahun."' 
                            AND BULANTAGIHAN = '".$bulan."'";
                $sql_update = "UPDATE RETRIBUSI_RUSUNAWA 
                                SET STATUS_PEMBAYARAN = 0 
                                WHERE
                                    KODETAGIHANBANK = '".$kodebilling."' 
                                    AND TAHUNTAGIHAN = '".$tahun."' 
                                    AND BULANTAGIHAN = '".$bulan."'";

                // print_r($sql_update);exit();

                $res = $this->dbDataExecute($sql, null);
                $this->dbDataExecute($sql_update, null);

                $respon = json_decode($res);

                if ($respon->success) {
                    echo '{"status" : "00", "message":"Transaksi berhasil dilaksanakan"}';
                    exit();
                }else{
                    echo '{"status" : "96", "message":"Transaksi ditolak karena terjadi error di host (database) "}';
                    exit();
                }
            }else{
                echo '{"status" : "87","message":"Transaksi ditolak karena no tagihan tidak ada"}';
                exit();
            }

        } 

        //sampah
        //1013304512001
        //{"kodebpd":"0202","kodebilling":"123456789","tahun":"1945","bulan":"01"}
        //{"kodebilling":"02021234567894501","no_struk":""}
        if ($kodebpd == '0202') {

            


            $tahunbulan = substr($kode, 13, 4);
            // sebelumnya digunakan <= '2308' tetapi kembali aktif untuk bulan 092025 - 102025
            // tidak dipergunakan lagi
            if($tahunbulan >= '1701'){

                //edit 21 08 2025
                $curl = curl_init();

                curl_setopt_array($curl, array(
                  CURLOPT_URL => 'https://persampahan.slemankab.go.id/api/reversal-request',
                  CURLOPT_RETURNTRANSFER => true,
                  CURLOPT_ENCODING => '',
                  CURLOPT_MAXREDIRS => 10,
                  CURLOPT_TIMEOUT => 0,
                  CURLOPT_FOLLOWLOCATION => true,
                  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                  CURLOPT_CUSTOMREQUEST => 'POST',
                  CURLOPT_POSTFIELDS =>'{
                "kodebilling": "'.$kode.'",
                "no_struk": "'.$no_struk.'"
                }',
                  CURLOPT_HTTPHEADER => array(
                    'Authorization: Bearer aFU5vJZb7MnUv0XpkQDBftAc69xjgjLf',
                    'Content-Type: application/json',
                    'User-Agent: curl/7.64.0',   // samakan dengan curl CLI
                    'Accept: */*',               // default CLI
                    'Connection: keep-alive'     // default CLI
                  ),
                ));

                $response = curl_exec($curl);

                curl_close($curl);
                echo $response;
                //----------------------------------------------

                // $curl = curl_init();

                // curl_setopt_array($curl, array(
                //   CURLOPT_URL => 'https://persampahan.slemankab.go.id/api/reversal-request',
                //   CURLOPT_RETURNTRANSFER => true,
                //   CURLOPT_ENCODING => '',
                //   CURLOPT_MAXREDIRS => 10,
                //   CURLOPT_TIMEOUT => 0,
                //   CURLOPT_FOLLOWLOCATION => true,
                //   CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                //   CURLOPT_CUSTOMREQUEST => 'POST',
                //   CURLOPT_POSTFIELDS =>'{
                // "kodebilling": "'.$kode.'",
                // "no_struk": "'.$no_struk.'"
                // }',
                //   CURLOPT_HTTPHEADER => array(
                //     'Authorization: Bearer aFU5vJZb7MnUv0XpkQDBftAc69xjgjLf',
                //     'Content-Type: application/json'
                //   ),
                // ));

                // $response = curl_exec($curl);

                // curl_close($curl);
                // echo $response;

            } else {

            

            //dipake untuk 2024 02

                $kodebilling = substr($kodebilling, 0, -4);

                $sqlcek = "SELECT rr.KODETAGIHANBANK FROM PEMBAYARAN_SAMPAH rr WHERE rr.KODETAGIHANBANK = '".$kodebilling."'";
                $cek =  $this->dbDataSelectAndReturnAll($sqlcek, null, true);

                if ($cek) {
                    $sql = "DELETE FROM PEMBAYARAN_SAMPAH
                            WHERE
                                KODETAGIHANBANK = '".$kodebilling."' 
                                AND TAHUNTAGIHAN = '".$tahun."' 
                                AND BULANTAGIHAN = '".$bulan."'";
                    $sql_update = "UPDATE RETRIBUSI_SAMPAH 
                                    SET STATUS_PEMBAYARAN = 0 
                                    WHERE
                                        ( A || B || C || D || E || F || G || H || I ) = '".$kodebilling."' 
                                        AND TAHUN = '".$tahun."' 
                                        AND BULAN = '".$bulan."'";

                    // print_r($sql_update);exit();

                    $res = $this->dbDataExecute($sql, null);
                    $this->dbDataExecute($sql_update, null);

                    $respon = json_decode($res);

                    if ($respon->success) {
                        echo '{"status" : "00", "message":"Transaksi berhasil dilaksanakan"}';
                        exit();
                    }else{
                        echo '{"status" : "96", "message":"Transaksi ditolak karena terjadi error di host (database) "}';
                        exit();
                    }
                }else{
                    echo '{"status" : "87","message":"Transaksi ditolak karena no tagihan tidak ada"}';
                    exit();
                }
            //dipake untuk 2024 02
            }

        }

        //pasar 
        //{"kodebpd":"0211","kodebilling":"1234564501","tahun":"1945","bulan":"01"}
        //{"kodebilling":"0211123456784501","no_struk":""}
        if ($kodebpd == '0211') {

            $sqlcek = "SELECT rr.KODETAGIHANBANK FROM PEMBAYARAN_PASAR rr WHERE rr.KODETAGIHANBANK = '".$kodebilling."'";
            $cek =  $this->dbDataSelectAndReturnAll($sqlcek, null, true);

            if ($cek) {
                $sql = "DELETE FROM PEMBAYARAN_PASAR
                        WHERE
                            KODETAGIHANBANK = '".$kodebilling."' 
                            AND TAHUNTAGIHAN = '".$tahun."' 
                            AND BULANTAGIHAN = '".$bulan."'";
                $sql_update = "UPDATE RETRIBUSI_PASAR 
                                SET STATUS_PEMBAYARAN = 0 
                                WHERE
                                    ID_TEMPAT_USAHA = '".$kodebilling."' 
                                    AND TAHUN = '".$tahun."' 
                                    AND BULAN = '".intval($bulan)."'";

                // print_r($sql_update);exit();

                $res = $this->dbDataExecute($sql, null);
                $this->dbDataExecute($sql_update, null);

                $respon = json_decode($res);

                if ($respon->success) {
                    echo '{"status" : "00", "message":"Transaksi berhasil dilaksanakan"}';
                    exit();
                }else{
                    echo '{"status" : "96", "message":"Transaksi ditolak karena terjadi error di host (database) "}';
                    exit();
                }
            }else{
                echo '{"status" : "87","message":"Transaksi ditolak karena no tagihan tidak ada"}';
                exit();
            }
        }
        
        
        //parkir 
        //{"kodebilling": "02171510700010002","no_struk": "916143329648"}
        if ($kodebpd == '0217') {
            $curl = curl_init();
            curl_setopt_array($curl, array(
                CURLOPT_URL => "https://interop.slemankab.go.id/api/x2w56",
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => "",
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => "POST",
                CURLOPT_POSTFIELDS => "kodebilling=".$kodebilling."&no_struk=".$no_struk."",
                CURLOPT_HTTPHEADER => array(
                    "Authorization: Basic OWQzZWR5bTI6aExxS0ZTQ2lzdmkwODFGbjRmcUdFSUFYVWFNSGRkcks=",
                    "content-type: application/x-www-form-urlencoded"
                ),
            ));

            $response = curl_exec($curl);
            $err = curl_error($curl);

            curl_close($curl);

            if ($err) {
                echo '{"status" : "96", "message":"Transaksi ditolak karena terjadi error di host (database) "}';
                exit();
            } else {
                echo $response;
                exit();
            }

        }
        

    }

    public function retribusi_connection($params) {
        $params = (array) $params;
        // print_r($params);exit();

        $connected = @fsockopen("192.168.90.39", 22); 
        //website, port  (try 80 or 443)
        if ($connected){
            $is_conn = true; //action when connected
            fclose($connected);
            echo '{"status":"00","message":"Success"}';
        }else{
            $is_conn = false; //action in connection failure
            echo '{"status":"99","message":"Failure"}';
        }
        // return $is_conn;
        // print_r($is_conn);exit();
    }

    public function PembayaranSppt($params) {
        $params = (array) $params;
        // print_r($params);exit();

        $nop = $params['nop'];

        $data =  array();
        $sql = "SELECT
                    SPPT.THN_PAJAK_SPPT,
                    PEMBAYARAN_SPPT.PEMBAYARAN_SPPT_KE,
                    TO_CHAR( SPPT.TGL_JATUH_TEMPO_SPPT, 'DD-MM-YYYY' ) AS TGL_JATUH_TEMPO_SPPT,
                    SPPT.PBB_YG_HARUS_DIBAYAR_SPPT,
                    PEMBAYARAN_SPPT.JML_SPPT_YG_DIBAYAR,
                    TO_CHAR( PEMBAYARAN_SPPT.TGL_PEMBAYARAN_SPPT, 'DD-MM-YYYY' ) AS TGL_PEMBAYARAN_SPPT
                FROM
                    SPPT
                    LEFT JOIN PEMBAYARAN_SPPT ON PEMBAYARAN_SPPT.kd_propinsi = SPPT.kd_propinsi 
                    AND PEMBAYARAN_SPPT.kd_dati2 = SPPT.kd_dati2 
                    AND PEMBAYARAN_SPPT.kd_kecamatan = SPPT.kd_kecamatan 
                    AND PEMBAYARAN_SPPT.kd_kelurahan = SPPT.kd_kelurahan 
                    AND PEMBAYARAN_SPPT.kd_blok = SPPT.kd_blok 
                    AND PEMBAYARAN_SPPT.no_urut = SPPT.no_urut 
                    AND PEMBAYARAN_SPPT.kd_jns_op = SPPT.kd_jns_op 
                    AND PEMBAYARAN_SPPT.THN_PAJAK_SPPT = SPPT.THN_PAJAK_SPPT 
                WHERE
                    SPPT.kd_propinsi || SPPT.kd_dati2 || SPPT.kd_kecamatan || SPPT.kd_kelurahan || SPPT.kd_blok || SPPT.no_urut || SPPT.kd_jns_op = '$nop' 
                ORDER BY
                    SPPT.THN_PAJAK_SPPT DESC
                    ";

        $result =  $this->dbDataSelectAndReturnAll($sql, null, true);

        $data['list_pembayaran'] = $result;


        $sql_total = "SELECT
                    SUM(SPPT.PBB_YG_HARUS_DIBAYAR_SPPT) AS TOTAL_PBB_BELUM_BAYAR,
                    SUM(PEMBAYARAN_SPPT.JML_SPPT_YG_DIBAYAR) AS TOTAL_PBB_BAYAR
                FROM
                    SPPT
                    LEFT JOIN PEMBAYARAN_SPPT ON PEMBAYARAN_SPPT.kd_propinsi = SPPT.kd_propinsi 
                    AND PEMBAYARAN_SPPT.kd_dati2 = SPPT.kd_dati2 
                    AND PEMBAYARAN_SPPT.kd_kecamatan = SPPT.kd_kecamatan 
                    AND PEMBAYARAN_SPPT.kd_kelurahan = SPPT.kd_kelurahan 
                    AND PEMBAYARAN_SPPT.kd_blok = SPPT.kd_blok 
                    AND PEMBAYARAN_SPPT.no_urut = SPPT.no_urut 
                    AND PEMBAYARAN_SPPT.kd_jns_op = SPPT.kd_jns_op 
                    AND PEMBAYARAN_SPPT.THN_PAJAK_SPPT = SPPT.THN_PAJAK_SPPT 
                WHERE
                    SPPT.kd_propinsi || SPPT.kd_dati2 || SPPT.kd_kecamatan || SPPT.kd_kelurahan || SPPT.kd_blok || SPPT.no_urut || SPPT.kd_jns_op = '$nop'
                    ";

        $result_total =  $this->dbDataSelectAndReturnAll($sql_total, null, true);

        $data['total_pembayaran'] = $result_total;
        
        // print_r($result);exit();
        
        echo '{"success" : "true", "result":'.json_encode($data, JSON_NUMERIC_CHECK).'}';
        exit();
        
    }

    public function RetribusiPasarbyDate($params) {
        $params = (array) $params;
        // print_r($params);
        date_default_timezone_set('Asia/Jakarta');
        $date = date("h");
        $date = "12";

        $tgl_awal = strip_tags(trim($this->uninject($params['tgl_awal'])));
        $tgl_akhir = strip_tags(trim($this->uninject($params['tgl_akhir'])));

        $sql = "
        SELECT rr.NAMA_PEDAGANG as nama, CONCAT(CONCAT(rr.PASAR, ' '), rr.NO_DASARAN) as alamat, rr.NO_DASARAN as no_dasaran, pr.DENDA as denda, rr.TAHUN as tahun, pr.BULANTAGIHAN as bulan, pr.KODETAGIHANBANK as kodebank, rr.TAGIHAN as tagihan, pr.JML_BAYAR as jml_bayar, pr.TGL_BAYAR as tanggal, 
            DECODE(pr.KODE_BANK, 
            600725,'BANK SLEMAN',
                        014,'BANK BCA',
            008,'BANK MANDIRI',
            009,'BANK BNI',
            427,'BANK BNI SYARIAH',
            002,'BANK BRI',
            451,'BANK SYARIAH MANDIRI',
            022,'BANK CIMB NIAGA',
            022,'BANK CIMB NIAGA SYARIAH',
            147,'BANK MUAMALAT',
            422,'BANK BRI SYARIAH',
            200,'BANK TABUNGAN NEGARA (BTN)',
            013,'PERMATA BANK',
            011,'BANK DANAMON',
            016,'BANK BII MAYBANK',
            426,'BANK MEGA',
            441,'BANK BUKOPIN',
            536,'BANK BCA SYARIAH',
            213,'BANK TABUNGAN PENSIUNAN NASIONAL (BTPN)',
            112,'BPD DIY','') as bank
        FROM RETRIBUSI_PASAR rr
        LEFT OUTER JOIN PEMBAYARAN_PASAR pr ON pr.TAHUNTAGIHAN=rr.TAHUN 
 
        and pr.KODETAGIHANBANK=rr.ID_TEMPAT_USAHA

        WHERE 1=1 AND (TO_CHAR(pr.TGL_BAYAR,'YYYY-MM-DD')  BETWEEN '".$tgl_awal."' and '".$tgl_akhir."') AND pr.TGL_BAYAR is not null

        order by pr.TGL_BAYAR desc
        ";
        // echo $sql; exit();
        // $result =  $this->dbFwSelectAndReturnAll($sql, null, true);
        // print_r($result);exit();

        
        if ($date >= '12' && $date <= '15') {
            echo  $this->dbDataSelectAndReturnAll($sql, null);
        }else{
            echo '{"success" : false, "msg":"Waktu akses sudah habis!!"}';exit();
        }
    }

    public function QrisPayment($params) {
        $params = (array) $params;

        date_default_timezone_set('Asia/Jakarta');
        $date = date("Ymdhis");

        // {"nmid": "ID112XXXXXXXXXX",
        // "terminal_label": "A01",
        // "amount": "10000.00",
        // "type_qr": "2",
        // "type_tip": "",
        // "value_tip": "",
        // "invoice_id": "1Xabc2Os71Jm",
        // "trx_date": "21-12-2021 16:45",
        // "qr_status": "COMPLETED"}

        $amount = $params["amount"];
        $invoice_id = $params["invoice_id"];
        $trx_date = $params["trx_date"];

        $nmid = strip_tags(trim($this->uninject($params['nmid'])));
        $terminal_label = strip_tags(trim($this->uninject($params['terminal_label'])));
        $amount = $params['amount'];
        $invoice_id = strip_tags(trim($this->uninject($params['invoice_id'])));

        $sqlcek = "SELECT * FROM VA_BANK WHERE CUSTCODE = '".$invoice_id."'";
        $cek =  $this->dbDataSelectAndReturnAll($sqlcek, null, true);

        if ($cek) {

            $date2 = date_create($trx_date);
            $trx_date = date_format($date2,"Ymdhis");

            // print_r($date2);exit;

            if($cek[0]->kode_pajak == '01'){
                // PBB

                $nop = substr($cek[0]->id_pajak, 0, 18);
                $thn_pajak = substr($cek[0]->id_pajak, -4);

                $sqlcekdata = " SELECT
                    b.thn_pajak_sppt,
                    b.kd_propinsi || b.kd_dati2 || b.kd_kecamatan || b.kd_kelurahan || b.kd_blok || b.no_urut || b.kd_jns_op nop,
                    b.kd_propinsi, b.kd_dati2, b.kd_kecamatan, b.kd_kelurahan, b.kd_blok, b.no_urut, b.kd_jns_op,
                    b.pbb_yg_harus_dibayar_sppt pokok,
                    get_denda (
                        pbb_yg_harus_dibayar_sppt,
                        GET_AZP_JML_BAYAR (
                            b.kd_propinsi || b.kd_dati2 || b.kd_kecamatan || b.kd_kelurahan || b.kd_blok || b.no_urut || b.kd_jns_op,
                            b.thn_pajak_sppt 
                        ),
                        to_number( TO_CHAR( tgl_jatuh_tempo_sppt, 'MM' ) ),
                        to_number( TO_CHAR( tgl_jatuh_tempo_sppt, 'YYYY' ) ),
                        to_number(
                        TO_CHAR( SYSDATE, 'MM' )),
                        to_number(
                        TO_CHAR( SYSDATE, 'YYYY' )),
                        pot_denda,
                        bln_denda,
                        thn_denda 
                    ) DENDA,
                    b.status_pembayaran_sppt 
                FROM
                    pembayaran_sppt a,
                    sppt b 
                WHERE
                    a.kd_propinsi ( + ) = b.kd_propinsi 
                    AND a.kd_kecamatan ( + ) = b.kd_kecamatan 
                    AND a.kd_kelurahan ( + ) = b.kd_kelurahan 
                    AND a.kd_blok ( + ) = b.kd_blok 
                    AND a.no_urut ( + ) = b.no_urut 
                    AND a.kd_jns_op ( + ) = b.kd_jns_op 
                    AND a.thn_pajak_sppt ( + ) = b.thn_pajak_sppt 
                    AND status_pembayaran_sppt <> 2 
                    AND to_number( b.thn_pajak_sppt ) > 2012 
                    AND to_number( b.thn_pajak_sppt ) < ( SELECT thn_pajak_sppt FROM tahun_berlaku ) 
                    AND b.kd_propinsi || b.kd_dati2 || b.kd_kecamatan || b.kd_kelurahan || b.kd_blok || b.no_urut || b.kd_jns_op = '".$nop."' 
                    AND to_number( b.thn_pajak_sppt ) = '".$thn_pajak."'";
                $cekdata =  $this->dbDataSelectAndReturnAll($sqlcekdata, null, true);

                // print_r($cekdata);exit;

                if ($cekdata) {

                    $sqlcekbayar = "SELECT JML_SPPT_YG_DIBAYAR FROM PEMBAYARAN_SPPT WHERE KD_PROPINSI || KD_DATI2 || KD_KECAMATAN || KD_KELURAHAN || KD_BLOK || NO_URUT || KD_JNS_OP = '".$nop."' AND THN_PAJAK_SPPT = '".$thn_pajak."'";
                    $cekbayar =  $this->dbDataSelectAndReturnAll($sqlcekbayar, null, true);

                    if ($cekbayar) {
                        echo '{"status" : "88", "message":"Tagihan sudah terbayar"}';
                        exit();
                    } else {

                        // print_r($cekdata);exit;

                        $sql = "INSERT INTO PEMBAYARAN_SPPT (
                                    KD_PROPINSI,
                                    KD_DATI2,
                                    KD_KECAMATAN,
                                    KD_KELURAHAN,
                                    KD_BLOK,
                                    NO_URUT,
                                    KD_JNS_OP,
                                    THN_PAJAK_SPPT,
                                    PEMBAYARAN_SPPT_KE,
                                    KD_KANWIL_BANK,
                                    KD_KPPBB_BANK,
                                    KD_BANK_TUNGGAL,
                                    KD_BANK_PERSEPSI,
                                    KD_TP,
                                    DENDA_SPPT,
                                    JML_SPPT_YG_DIBAYAR,
                                    TGL_PEMBAYARAN_SPPT,
                                    TGL_REKAM_BYR_SPPT,
                                    KD_MERCHANT,
                                    KD_TP1,
                                    NIP_REKAM_BYR_SPPT,
                                    SLM_SECRET,
                                    JNS_BAYAR
                                )
                                VALUES
                                    ( '".$cekdata[0]->kd_propinsi."',
                                        '".$cekdata[0]->kd_dati2."',
                                        '".$cekdata[0]->kd_kecamatan."',
                                        '".$cekdata[0]->kd_kelurahan."',
                                        '".$cekdata[0]->kd_blok."',
                                        '".$cekdata[0]->no_urut."',
                                        '".$cekdata[0]->kd_jns_op."',
                                        '".$cekdata[0]->thn_pajak_sppt."',
                                        '1',
                                        '10',
                                        '13',
                                        '01',
                                        '01',
                                        '01',
                                        '".$cekdata[0]->denda."',
                                        '".$amount."',
                                        TO_DATE( '".$trx_date."', 'YYYYMMDDHH24:MI:SS' ),
                                        SYSDATE,
                                        '6010',
                                        'Bank BPD DIY',
                                        '112',
                                        '".$invoice_id."',
                                        'QRIS')";

                        // echo $sql;exit();
                        $res = $this->dbDataExecute($sql, null);
                        $respon = json_decode($res);

                        if ($respon->success) {

                            $sql_update = "update sppt
                                set status_pembayaran_sppt=1
                                where kd_propinsi||kd_dati2||kd_kecamatan||kd_kelurahan||kd_blok||no_urut||kd_jns_op= '".$cekdata[0]->nop."'
                                and thn_pajak_sppt = '".$cekdata[0]->thn_pajak_sppt."'";
                            $this->dbDataExecute($sql_update, null);


                            $sql_update_va = "UPDATE VA_BANK 
                                SET STATUS = 1, PAR_JSON = '".json_encode($params)."'
                                WHERE CUSTCODE = '".$invoice_id."'";

                            $this->dbDataExecute($sql_update_va, null);
       
                            echo '{"status" : "00", "message":"Transaksi berhasil dilaksanakan"}';
                            exit();

                        }else{
                            echo '{"status" : "96", "message":"Transaksi ditolak karena terjadi error di host (database) "}';
                            exit();
                        }
                    }

                }else{
                    echo '{"status" : "87","message":"Transaksi ditolak karena no tagihan tidak ada"}';
                    exit();
                }


            } else if($cek[0]->kode_pajak == '03') {
                // BPHTB

                $curl = curl_init();
                curl_setopt_array($curl, array(
                    CURLOPT_URL => "https://interop.slemankab.go.id/api/6d3ex?idbilling=".$cek[0]->id_pajak."&token=".$cek[0]->token."&kode_bank=112",
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => "",
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 30,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST => "GET",
                    CURLOPT_HTTPHEADER => array(
                        "Authorization: Basic cmZmdWltOTU6MWptOHNQbGRpUU5MSENvSkI2SENSQUptcEp5RXpoZzk="
                    ),
                ));

                $response = curl_exec($curl);
                $err = curl_error($curl);

                curl_close($response);

                $sql_update = "UPDATE VA_BANK 
                    SET STATUS = 1, PAR_JSON = '".json_encode($params)."'
                    WHERE CUSTCODE = '".$invoice_id."'";

                $this->dbDataExecute($sql_update, null);

                if ($err) {
                    echo '{"status" : "04", "message":"'.$err.'"}';exit();
                } else {
                    $sql_update = "UPDATE VA_BANK 
                        SET STATUS = 1, PAR_JSON = '".json_encode($params)."'
                        WHERE CUSTCODE = '".$invoice_id."'";

                    $this->dbDataExecute($sql_update, null);

                    echo '{"status" : "00", "message":"SUCCESS"}';exit();
                }



            } else if($cek[0]->kode_pajak == '04' || $cek[0]->kode_pajak == '05'){
                // 04 = RUSUNAWA, 05 = PASAR

                $par = array(
                'kodebilling'=>$cek[0]->id_pajak,
                'total_tagihan'=>$amount,
                'tanggal'=>$trx_date,
                'no_struk'=>'',
                'merchant'=>'6010',
                'bank'=>'112',
                'invoice_id'=>$invoice_id,
                );

                $res = $this->retribusi_payment($par, true, true);

                if ($res->status == '00') {
                    $sql_update = "UPDATE VA_BANK 
                        SET STATUS = 1, PAR_JSON = '".json_encode($params)."'
                        WHERE CUSTCODE = '".$invoice_id."'";

                    $this->dbDataExecute($sql_update, null);

                    echo '{"status" : "00", "message":"SUCCESS"}';exit();
                } else {
                    echo $res;exit();
                }

            }   

        } else {

            echo '{"status" : "87","message":"Bill not ready / Data not found"}';
            exit();

        }
        

    }

    public function pbb_inquiry($params){
        $params = (array) $params;
        // print_r($params);exit();

        //{"kodebilling": "3404050003005777702022"}

        if(!isset($params['kodebilling'])){
            echo '{"status" : "93", "message":"Transaksi tidak dapat diselesaikan, melanggar aturan database"}';
            exit();
        }

        // date_default_timezone_set('Asia/Jakarta');
        // $tahun = date("Y");

        $kode = $params['kodebilling'];

        $kd_propinsi = substr($kode, 0, 2);
        $kd_dati2 = substr($kode, 2, 2);
        $kd_kecamatan = substr($kode, 4, 3);
        $kd_kelurahan = substr($kode, 7, 3);
        $kd_blok = substr($kode, 10, 3);
        $no_urut = substr($kode, 13, 4);
        $kd_jns_op = substr($kode, 17, 1);
        $thn_pajak_sppt = substr($kode, 18, 4);

        // print_r($kd_propinsi);echo " | "; print_r($kd_dati2);echo " | "; print_r($kd_kecamatan);echo " | "; print_r($kd_kelurahan);echo " | "; print_r($kd_blok);echo " | "; print_r($no_urut);echo " | "; print_r($kd_jns_op);echo " | "; print_r($thn_pajak_sppt); exit();

        // $sql="WITH pembayaran_total AS (
        //             SELECT 
        //                 NVL(SUM(p.jml_sppt_yg_dibayar), 0) AS total
        //             FROM pembayaran_sppt p
        //             WHERE p.kd_propinsi = '$kd_propinsi'
        //               AND p.kd_dati2 = '$kd_dati2'
        //               AND p.kd_kecamatan = '$kd_kecamatan'
        //               AND p.kd_kelurahan = '$kd_kelurahan'
        //               AND p.kd_blok = '$kd_blok'
        //               AND p.no_urut = '$no_urut'
        //               AND p.kd_jns_op = '$kd_jns_op'
        //               AND p.thn_pajak_sppt = '$thn_pajak_sppt'
        //         ),

        //         denda_calculation AS (
        //             SELECT 
        //                 a.kd_propinsi || a.kd_dati2 || a.kd_kecamatan || a.kd_kelurahan || a.kd_blok || a.no_urut || a.kd_jns_op AS kodebilling,
        //                 a.NM_WP_SPPT AS namawr,
        //                 a.JLN_WP_SPPT AS alamatwr,
        //                 GET_ALAMATOP(a.kd_kecamatan, a.kd_kelurahan, a.kd_blok, a.no_urut, a.kd_jns_op) AS alamatop,
        //                 'PBB' AS jns_retribusi,
        //                 a.thn_pajak_sppt AS tahun, 
        //                 a.pbb_yg_harus_dibayar_sppt AS pokok,
        //                 p.total AS jml_sppt_yg_dibayar,
        //                 get_denda(a.pbb_yg_harus_dibayar_sppt, p.total, 
        //                           EXTRACT(MONTH FROM a.tgl_jatuh_tempo_sppt),
        //                           EXTRACT(YEAR FROM a.tgl_jatuh_tempo_sppt), 
        //                           EXTRACT(MONTH FROM SYSDATE),
        //                           EXTRACT(YEAR FROM SYSDATE), 
        //                           a.pot_denda, 
        //                           a.bln_denda, 
        //                           a.thn_denda,
        //                           EXTRACT(DAY FROM a.tgl_jatuh_tempo_sppt), 
        //                           EXTRACT(DAY FROM SYSDATE)
        //                 ) AS DENDA,
        //                 a.tgl_jatuh_tempo_sppt,
        //                 a.pot_denda,
        //                 a.bln_denda,
        //                 a.thn_denda
        //             FROM sppt a
        //             CROSS JOIN pembayaran_total p
        //             WHERE a.kd_propinsi = '$kd_propinsi'
        //               AND a.kd_dati2 = '$kd_dati2'
        //               AND a.kd_kecamatan = '$kd_kecamatan'
        //               AND a.kd_kelurahan = '$kd_kelurahan'
        //               AND a.kd_blok = '$kd_blok'
        //               AND a.no_urut = '$no_urut'
        //               AND a.kd_jns_op = '$kd_jns_op'
        //               AND a.thn_pajak_sppt = '$thn_pajak_sppt'
        //               AND a.status_pembayaran_sppt <> 2
        //               AND TO_NUMBER(a.thn_pajak_sppt) <= EXTRACT(YEAR FROM SYSDATE)
        //         )

        //         SELECT 
        //             denda_calculation.DENDA,
        //             denda_calculation.pokok,
        //             denda_calculation.pokok + denda_calculation.DENDA AS TOTAL,
        //             denda_calculation.*
        //         FROM denda_calculation
        //         ";


        $sql = "WITH pembayaran_total AS (
                    SELECT /*+ MATERIALIZE */
                        kd_propinsi, kd_dati2, kd_kecamatan, kd_kelurahan, kd_blok, no_urut, kd_jns_op, thn_pajak_sppt,
                        SUM(p.jml_sppt_yg_dibayar) AS total_bayar
                    FROM pembayaran_sppt p
                    WHERE p.kd_propinsi = '$kd_propinsi'
                      AND p.kd_dati2 = '$kd_dati2'
                      AND p.kd_kecamatan = '$kd_kecamatan'
                      AND p.kd_kelurahan = '$kd_kelurahan'
                      AND p.kd_blok = '$kd_blok'
                      AND p.no_urut = '$no_urut'
                      AND p.kd_jns_op = '$kd_jns_op'
                      AND p.thn_pajak_sppt = '$thn_pajak_sppt'
                    GROUP BY kd_propinsi, kd_dati2, kd_kecamatan, kd_kelurahan, kd_blok, no_urut, kd_jns_op, thn_pajak_sppt
                )
                SELECT 
                    a.kd_propinsi || a.kd_dati2 || a.kd_kecamatan || a.kd_kelurahan || a.kd_blok || a.no_urut || a.kd_jns_op AS kodebilling,
                    a.NM_WP_SPPT AS namawr,
                    a.JLN_WP_SPPT AS alamatwr,
                    -- PENGGANTI FUNCTION GET_ALAMATOP (Lebih Cepat!)
                    COALESCE(
                        dop.jalan_op || ' RT=' || dop.rt_op || ' RW=' || dop.rw_op,
                        (SELECT h.jalan_op || ' RT=' || h.rt_op || ' RW=' || h.rw_op 
                         FROM hist_dat_objek_pajak h 
                         WHERE h.kd_kecamatan = a.kd_kecamatan 
                           AND h.kd_kelurahan = a.kd_kelurahan 
                           AND h.kd_blok = a.kd_blok 
                           AND h.no_urut = a.no_urut 
                           AND h.kd_jns_op = a.kd_jns_op 
                           AND ROWNUM=1)
                    ) AS alamatop,
                    'PBB' AS jns_retribusi,
                    a.thn_pajak_sppt AS tahun, 
                    a.pbb_yg_harus_dibayar_sppt AS pokok,
                    NVL(p.total_bayar, 0) AS jml_sppt_yg_dibayar,
                    -- Perhitungan Denda
                    get_denda(a.pbb_yg_harus_dibayar_sppt, NVL(p.total_bayar, 0), 
                              TO_NUMBER(TO_CHAR(a.tgl_jatuh_tempo_sppt, 'MM')), 
                              TO_NUMBER(TO_CHAR(a.tgl_jatuh_tempo_sppt, 'YYYY')), 
                              TO_NUMBER(TO_CHAR(SYSDATE, 'MM')), 
                              TO_NUMBER(TO_CHAR(SYSDATE, 'YYYY')), 
                              a.pot_denda, a.bln_denda, a.thn_denda,
                              TO_NUMBER(TO_CHAR(a.tgl_jatuh_tempo_sppt, 'DD')), 
                              TO_NUMBER(TO_CHAR(SYSDATE, 'DD'))
                    ) AS DENDA,
                    -- Perhitungan Total
                    a.pbb_yg_harus_dibayar_sppt + get_denda(
                        a.pbb_yg_harus_dibayar_sppt, NVL(p.total_bayar, 0), 
                        TO_NUMBER(TO_CHAR(a.tgl_jatuh_tempo_sppt, 'MM')), 
                        TO_NUMBER(TO_CHAR(a.tgl_jatuh_tempo_sppt, 'YYYY')), 
                        TO_NUMBER(TO_CHAR(SYSDATE, 'MM')), 
                        TO_NUMBER(TO_CHAR(SYSDATE, 'YYYY')), 
                        a.pot_denda, a.bln_denda, a.thn_denda,
                        TO_NUMBER(TO_CHAR(a.tgl_jatuh_tempo_sppt, 'DD')), 
                        TO_NUMBER(TO_CHAR(SYSDATE, 'DD'))
                    ) AS TOTAL,
                    a.*
                FROM SPPT a
                -- JOIN UNTUK PEMBAYARAN (Gantikan Cross Join yang lama)
                LEFT JOIN pembayaran_total p ON 
                       a.kd_propinsi = p.kd_propinsi 
                   AND a.kd_dati2 = p.kd_dati2 
                   AND a.kd_kecamatan = p.kd_kecamatan 
                   AND a.kd_kelurahan = p.kd_kelurahan 
                   AND a.kd_blok = p.kd_blok 
                   AND a.no_urut = p.no_urut 
                   AND a.kd_jns_op = p.kd_jns_op 
                   AND a.thn_pajak_sppt = p.thn_pajak_sppt
                -- JOIN UNTUK ALAMAT OP (Gantikan Function)
                LEFT JOIN DAT_OBJEK_PAJAK dop ON 
                       dop.kd_propinsi = a.kd_propinsi
                   AND dop.kd_dati2 = a.kd_dati2
                   AND dop.kd_kecamatan = a.kd_kecamatan
                   AND dop.kd_kelurahan = a.kd_kelurahan
                   AND dop.kd_blok = a.kd_blok
                   AND dop.no_urut = a.no_urut
                   AND dop.kd_jns_op = a.kd_jns_op
                WHERE a.kd_propinsi = '$kd_propinsi'
                  AND a.kd_dati2 = '$kd_dati2'
                  AND a.kd_kecamatan = '$kd_kecamatan'
                  AND a.kd_kelurahan = '$kd_kelurahan'
                  AND a.kd_blok = '$kd_blok'
                  AND a.no_urut = '$no_urut'
                  AND a.kd_jns_op = '$kd_jns_op'
                  AND a.thn_pajak_sppt = '$thn_pajak_sppt'
                  AND a.status_pembayaran_sppt <> 2
                  AND a.THN_PAJAK_SPPT < (SELECT TO_CHAR(MAX(THN_PAJAK_SPPT)) FROM TAHUN_BERLAKU)

            ";

        // print_r($sql); exit;

        $result = $this->dbDataSelectAndReturnAll($sql, null, true);

        // print_r($result); exit;

        $rows = array();
        $data = array();
        $total_pokok = 0;
        $total_denda = 0;
        $total_tagihan = 0;
        foreach ($result as $obj) {
            // $obj1 = clone $obj;
            $obj1 = new stdClass;
            $obj2 = new stdClass;
            // print_r($obj->tgl_jatuh_tempo_sppt);exit();

            $date = DateTime::createFromFormat("d-M-y", $obj->tgl_jatuh_tempo_sppt);
            $formattedDate = $date->format("d-m-Y");

            if (isset($params['action']) == "json") {
                $obj1->bulan = '';
                $obj1->tahun = $obj->tahun;
                $obj1->tgl_jatuh_tempo = $formattedDate;
                $obj1->pokok = intval($obj->pokok);
                $obj1->denda = intval($obj->denda);
                $obj1->total = intval($obj->total);
                $obj1->jns_tagihan = 'objek';
                $data[] = $obj1;

                $total_pokok += $obj1->pokok;
                $total_denda += $obj1->denda;
                $total_tagihan += $obj1->total;
            } else {
                if ($obj->jml_sppt_yg_dibayar == 0) {
                    $obj1->bulan = '';
                    $obj1->tahun = $obj->tahun;
                    $obj1->tgl_jatuh_tempo = $formattedDate;
                    $obj1->pokok = intval($obj->pokok);
                    $obj1->denda = intval($obj->denda);
                    $obj1->total = intval($obj->total);
                    $obj1->jns_tagihan = 'objek';
                    $data[] = $obj1;

                    $total_pokok += $obj1->pokok;
                    $total_denda += $obj1->denda;
                    $total_tagihan += $obj1->total;
                } else {
                    echo '{"status" : "88", "message":"Tagihan sudah terbayar"}';
                    exit();
                }

            }

            $obj2->kodebilling = $obj->kodebilling;
            $obj2->kodewr = '';
            $obj2->namawr = $obj->namawr;
            $obj2->alamatwr = $obj->alamatwr;
            $obj2->alamatobjek = $obj->alamatop;
            $obj2->jns_retribusi = $obj->jns_retribusi;

            $obj2->tagihan = $data;

            $obj2->periode_awal = '';
            $obj2->periode_akhir = '';
            $obj2->total_pokok = $total_pokok;
            $obj2->total_denda = $total_denda;
            $obj2->total_tagihan = $total_tagihan;

            $rows = $obj2;
        }

        // print_r($total_pokok);exit();
        // print_r($rows);exit();

        $total = count($result);
        if ($total > 0) {
            $hasil = json_encode($rows);
            if (isset($params['action']) == "json") {
                $hasilnya = json_decode($hasil);
                return $hasilnya;
            } else {
                echo '{"status" : "00", "message":"Tagihan ditemukan", "result":' . $hasil . '}';
                exit();
            }
        } else {
            echo '{"status" : "87","message":"Transaksi ditolak karena no tagihan tidak ada"}';
            exit();
        }

    }


    public function pbb_payment($params, $returnArray = false, $isQris = false) {
        $params = (array) $params;
        // print_r($params);exit;

        //{"kodebilling": "3404050003005777702022","total_tagihan":"148","tanggal":"20201222202900","no_struk":"9876554","merchant":"123","bank":"002"}

        if(!isset($params['kodebilling'])){
            echo '{"status" : "93", "message":"Transaksi tidak dapat diselesaikan, melanggar aturan database"}';
            exit();
        }

        // date_default_timezone_set('Asia/Jakarta');
        // $tahun = date("Y");

        $kode = $params['kodebilling'];
        $kodebilling = $params['kodebilling'];

        $kd_propinsi = substr($kode, 0, 2);
        $kd_dati2 = substr($kode, 2, 2);
        $kd_kecamatan = substr($kode, 4, 3);
        $kd_kelurahan = substr($kode, 7, 3);
        $kd_blok = substr($kode, 10, 3);
        $no_urut = substr($kode, 13, 4);
        $kd_jns_op = substr($kode, 17, 1);
        $thn_pajak_sppt = substr($kode, 18, 4);

        $total_tagihan = $params['total_tagihan'];
        $tgl_bayar = $params['tanggal'];

        $no_struk = $params['no_struk'];

        $merchant = $params['merchant'];
        $bank = $params['bank'];


        $sqlbank = "SELECT 
                        kd_kanwil, kd_kppbb, kd_bank_tunggal, kd_bank_persepsi, kd_tp, nm_tp, jns_bayar
                    FROM tempat_pembayaran
                    WHERE kode_bank = '$bank'";

        $datasql =  $this->dbDataSelectAndReturnAll($sqlbank, null, true);

        if ($datasql) {
            $databank = $datasql;
        }else{
            echo '{"status" : "31", "message":"Transaksi ditolak karena kode bank tidak dikenal"}';
            exit();
        }

        $sqlcek = "WITH pembayaran_total AS (
                    SELECT 
                        NVL(SUM(p.jml_sppt_yg_dibayar), 0) AS total
                    FROM pembayaran_sppt p
                    WHERE p.kd_propinsi = '$kd_propinsi'
                      AND p.kd_dati2 = '$kd_dati2'
                      AND p.kd_kecamatan = '$kd_kecamatan'
                      AND p.kd_kelurahan = '$kd_kelurahan'
                      AND p.kd_blok = '$kd_blok'
                      AND p.no_urut = '$no_urut'
                      AND p.kd_jns_op = '$kd_jns_op'
                      AND p.thn_pajak_sppt = '$thn_pajak_sppt'
                ),

                denda_calculation AS (
                    SELECT 
                        
                        a.thn_pajak_sppt AS tahun, 
                        a.pbb_yg_harus_dibayar_sppt AS pokok,
                                p.total AS jml_sppt_yg_dibayar,
                        get_denda(a.pbb_yg_harus_dibayar_sppt, p.total, 
                                  EXTRACT(MONTH FROM a.tgl_jatuh_tempo_sppt),
                                  EXTRACT(YEAR FROM a.tgl_jatuh_tempo_sppt), 
                                  EXTRACT(MONTH FROM SYSDATE),
                                  EXTRACT(YEAR FROM SYSDATE), 
                                  a.pot_denda, 
                                  a.bln_denda, 
                                  a.thn_denda,
                                  EXTRACT(DAY FROM a.tgl_jatuh_tempo_sppt), 
                                  EXTRACT(DAY FROM SYSDATE)
                        ) AS DENDA
                    FROM sppt a
                    CROSS JOIN pembayaran_total p
                    WHERE a.kd_propinsi = '$kd_propinsi'
                      AND a.kd_dati2 = '$kd_dati2'
                      AND a.kd_kecamatan = '$kd_kecamatan'
                      AND a.kd_kelurahan = '$kd_kelurahan'
                      AND a.kd_blok = '$kd_blok'
                      AND a.no_urut = '$no_urut'
                      AND a.kd_jns_op = '$kd_jns_op'
                      AND a.thn_pajak_sppt = '$thn_pajak_sppt'
                      AND a.status_pembayaran_sppt <> 2
                      AND TO_NUMBER(a.thn_pajak_sppt) <= EXTRACT(YEAR FROM SYSDATE)
                )

                SELECT 
                    denda_calculation.*
                FROM denda_calculation";
        $cek =  $this->dbDataSelectAndReturnAll($sqlcek, null, true);

        // print_r($cek);exit;
        if ($cek) {

            $sqlcekbayar = "SELECT 
                        p.jml_sppt_yg_dibayar
                    FROM pembayaran_sppt p
                    WHERE p.kd_propinsi = '$kd_propinsi'
                      AND p.kd_dati2 = '$kd_dati2'
                      AND p.kd_kecamatan = '$kd_kecamatan'
                      AND p.kd_kelurahan = '$kd_kelurahan'
                      AND p.kd_blok = '$kd_blok'
                      AND p.no_urut = '$no_urut'
                      AND p.kd_jns_op = '$kd_jns_op'
                      AND p.thn_pajak_sppt = '$thn_pajak_sppt'";

            $cekbayar =  $this->dbDataSelectAndReturnAll($sqlcekbayar, null, true);

            if ($cekbayar) {
                echo '{"status" : "88", "message":"Tagihan sudah terbayar"}';
                exit();
            } else {

                $sql = "INSERT INTO PEMBAYARAN_SPPT (
                                    KD_PROPINSI,
                                    KD_DATI2,
                                    KD_KECAMATAN,
                                    KD_KELURAHAN,
                                    KD_BLOK,
                                    NO_URUT,
                                    KD_JNS_OP,
                                    THN_PAJAK_SPPT,
                                    PEMBAYARAN_SPPT_KE,
                                    KD_KANWIL_BANK,
                                    KD_KPPBB_BANK,
                                    KD_BANK_TUNGGAL,
                                    KD_BANK_PERSEPSI,
                                    KD_TP,
                                    DENDA_SPPT,
                                    JML_SPPT_YG_DIBAYAR,
                                    TGL_PEMBAYARAN_SPPT,
                                    TGL_REKAM_BYR_SPPT,
                                    KD_MERCHANT,
                                    KD_TP1,
                                    NIP_REKAM_BYR_SPPT,
                                    SLM_SECRET,
                                    JNS_BAYAR
                                )
                                VALUES
                                    ( '".$kd_propinsi."',
                                        '".$kd_dati2."',
                                        '".$kd_kecamatan."',
                                        '".$kd_kelurahan."',
                                        '".$kd_blok."',
                                        '".$no_urut."',
                                        '".$kd_jns_op."',
                                        '".$thn_pajak_sppt."',
                                        '1',
                                        '".$databank[0]->kd_kanwil."',
                                        '".$databank[0]->kd_kppbb."',
                                        '".$databank[0]->kd_bank_tunggal."',
                                        '".$databank[0]->kd_bank_persepsi."',
                                        '".$databank[0]->kd_tp."',
                                        '".$cek[0]->denda."',
                                        '".$total_tagihan."',
                                        TO_DATE( '".$tgl_bayar."', 'YYYYMMDDHH24:MI:SS' ),
                                        SYSDATE,
                                        '".$merchant."',
                                        '".$databank[0]->nm_tp."',
                                        '".$bank."',
                                        '".$no_struk."',
                                        '".$databank[0]->jns_bayar."')";


                // echo $sql;exit();
                $res = $this->dbDataExecute($sql, null);

                $respon = json_decode($res);

                $params["action"] = "json";
                $inquiry = $this->pbb_inquiry($params);
                // print_r($inquiry);exit();

                if ($respon->success) {

                    $sql_update = "update sppt p
                                set p.status_pembayaran_sppt=1
                                WHERE p.kd_propinsi = '$kd_propinsi'
                                  AND p.kd_dati2 = '$kd_dati2'
                                  AND p.kd_kecamatan = '$kd_kecamatan'
                                  AND p.kd_kelurahan = '$kd_kelurahan'
                                  AND p.kd_blok = '$kd_blok'
                                  AND p.no_urut = '$no_urut'
                                  AND p.kd_jns_op = '$kd_jns_op'
                                  AND p.thn_pajak_sppt = '$thn_pajak_sppt'";
                            $this->dbDataExecute($sql_update, null);


                    if ($returnArray) {
                        return json_decode('{"status" : "00", "message":"Transaksi berhasil dilaksanakan","data":'.json_encode($inquiry).'}');
                    } else {
                        echo '{"status" : "00", "message":"Transaksi berhasil dilaksanakan","data":'.json_encode($inquiry).'}';
                        exit();
                    }
                }else{
                    echo '{"status" : "96", "message":"Transaksi ditolak karena terjadi error di host (database) "}';
                    exit();
                }
            }

        }else{
            echo '{"status" : "87","message":"Transaksi ditolak karena no tagihan tidak ada"}';
            exit();
        }

    }

    public function pbb_reversal($params) {
        $params = (array) $params;
        // print_r($params);exit();

        //{"kodebilling": "3404050003005777702022","no_struk":"9876554"}

        if(!isset($params['kodebilling'])){
            echo '{"status" : "93", "message":"Transaksi tidak dapat diselesaikan, melanggar aturan database"}';
            exit();
        }

        // date_default_timezone_set('Asia/Jakarta');
        // $tahun = date("Y");

        $kode = $params['kodebilling'];

        $kd_propinsi = substr($kode, 0, 2);
        $kd_dati2 = substr($kode, 2, 2);
        $kd_kecamatan = substr($kode, 4, 3);
        $kd_kelurahan = substr($kode, 7, 3);
        $kd_blok = substr($kode, 10, 3);
        $no_urut = substr($kode, 13, 4);
        $kd_jns_op = substr($kode, 17, 1);
        $thn_pajak_sppt = substr($kode, 18, 4);

        $no_struk = $params['no_struk'];

        $where = '';

        if(isset($params['no_struk']) && !empty($params['no_struk'])){
           $where = "OR slm_secret = '$no_struk'"; 
        }


        $sqlcek = "SELECT thn_pajak_sppt, slm_secret FROM pembayaran_sppt 
                    WHERE kd_propinsi = '$kd_propinsi'
                      AND kd_dati2 = '$kd_dati2'
                      AND kd_kecamatan = '$kd_kecamatan'
                      AND kd_kelurahan = '$kd_kelurahan'
                      AND kd_blok = '$kd_blok'
                      AND no_urut = '$no_urut'
                      AND kd_jns_op = '$kd_jns_op'
                      AND thn_pajak_sppt = '$thn_pajak_sppt' $where";

        $cek =  $this->dbDataSelectAndReturnAll($sqlcek, null, true);

        // print_r($cek);exit();

        if(isset($params['no_struk']) && !empty($params['no_struk'])){
            if ($params['no_struk'] != $cek[0]->slm_secret) {
                echo '{"status" : "03","message":"Transaksi ditolak karena no struk salah"}';
                exit();
            }
        }

        if ($cek) {
            $sql = "DELETE FROM pembayaran_sppt
                    WHERE kd_propinsi = '$kd_propinsi'
                      AND kd_dati2 = '$kd_dati2'
                      AND kd_kecamatan = '$kd_kecamatan'
                      AND kd_kelurahan = '$kd_kelurahan'
                      AND kd_blok = '$kd_blok'
                      AND no_urut = '$no_urut'
                      AND kd_jns_op = '$kd_jns_op'
                      AND thn_pajak_sppt = '$thn_pajak_sppt'";

            // print_r($sql_update);exit();

            $res = $this->dbDataExecute($sql, null);

            $respon = json_decode($res);

            if ($respon->success) {

                $sql_update = "update sppt p
                                set p.status_pembayaran_sppt=0
                                WHERE p.kd_propinsi = '$kd_propinsi'
                                  AND p.kd_dati2 = '$kd_dati2'
                                  AND p.kd_kecamatan = '$kd_kecamatan'
                                  AND p.kd_kelurahan = '$kd_kelurahan'
                                  AND p.kd_blok = '$kd_blok'
                                  AND p.no_urut = '$no_urut'
                                  AND p.kd_jns_op = '$kd_jns_op'
                                  AND p.thn_pajak_sppt = '$thn_pajak_sppt'";
                $this->dbDataExecute($sql_update, null);


                echo '{"status" : "00", "message":"Transaksi berhasil dilaksanakan"}';
                exit();
            }else{
                echo '{"status" : "96", "message":"Transaksi ditolak karena terjadi error di host (database) "}';
                exit();
            }
        }else{
            echo '{"status" : "87","message":"Transaksi ditolak karena no tagihan tidak ada"}';
            exit();
        }

    }


    public function pbb_rekonsiliasi($params){
        $params = (array) $params;
        // print_r($params);exit();

        if(!isset($params['tanggal'])){
            echo '{"status" : "93", "message":"Transaksi tidak dapat diselesaikan, melanggar aturan database"}';
            exit();
        }

        $tanggal = $params['tanggal'];

        if (!empty($params['bank'])) {
            $bank = $params['bank'];

            $sqlbank = "SELECT 
                            jns_bayar
                        FROM tempat_pembayaran
                        WHERE kode_bank = '$bank'";

            $datasql =  $this->dbDataGetValue($sqlbank, null, true);

            if ($datasql) {
                $jns_bayar = $datasql;
            }else{
                echo '{"status" : "31", "message":"Transaksi ditolak karena kode bank tidak dikenal"}';
                exit();
            }
        }else{
            $jns_bayar = "BRIMO";
        }


        if (!$this->isValidDateFormat($tanggal)) {
            echo '{"status" : "21", "message":"Format tanggal tidak valid atau tidak sesuai"}';
            exit();
        }

        // print_r($params);exit();

        $sql = "SELECT P.KD_PROPINSI || P.KD_DATI2 || P.KD_KECAMATAN || P.KD_KELURAHAN || P.KD_BLOK || P.NO_URUT || P.KD_JNS_OP AS KODEBILLING, 
                P.THN_PAJAK_SPPT, P.JML_SPPT_YG_DIBAYAR, P.KD_MERCHANT, P.SLM_SECRET AS NO_STRUK,  
                TO_CHAR(P.TGL_PEMBAYARAN_SPPT, 'DD-MM-YYYY HH24:MI:SS') AS TGL_PEMBAYARAN_SPPT, 
                TO_CHAR(P.TGL_REKAM_BYR_SPPT, 'DD-MM-YYYY HH24:MI:SS') AS TGL_REKAM_BYR_SPPT
                FROM PEMBAYARAN_SPPT P
                WHERE 
                TO_CHAR(P.TGL_PEMBAYARAN_SPPT,'YYYYMMDD') = '$tanggal'
                AND P.JNS_BAYAR = '".$jns_bayar."'";

        $result = $this->dbDataSelectAndReturnAll($sql, null, true);

        $rows = array();
        foreach ($result as $obj) {
            $obj2 = new stdClass;
            // print_r($obj->tgl_pembayaran_sppt);exit();

            $obj2->kodebilling = $obj->kodebilling;
            $obj2->thn_pajak_sppt = $obj->thn_pajak_sppt;
            $obj2->jml_sppt_yg_dibayar = $obj->jml_sppt_yg_dibayar;
            $obj2->no_struk = $obj->no_struk;
            $obj2->kd_merchant = $obj->kd_merchant;
            $obj2->tgl_pembayaran_sppt = $obj->tgl_pembayaran_sppt;
            $obj2->tgl_rekam_byr_sppt = $obj->tgl_rekam_byr_sppt;

            $rows[] = $obj2;
        }

        // print_r($rows);exit();

        $total = count($result);
        if ($total > 0) {
            $hasil = json_encode($rows);
            if (isset($params['action']) == "json") {
                $hasilnya = json_decode($hasil);
                return $hasilnya;
            } else {
                echo '{"status" : "00", "message":"Tagihan ditemukan", "result":' . $hasil . '}';
                exit();
            }
        } else {
            echo '{"status" : "87","message":"Tidak ada pembayaran di tanggal tersebut"}';
            exit();
        }

    }

    function isValidDateFormat($date) {
        // Cek apakah string sesuai dengan format YYYYMMDD
        if (preg_match('/^\d{4}\d{2}\d{2}$/', $date)) {
            // Memisahkan tahun, bulan, dan hari dari string
            $year = substr($date, 0, 4);
            $month = substr($date, 4, 2);
            $day = substr($date, 6, 2);
            
            // Memastikan bahwa tanggal yang dibentuk valid
            return checkdate($month, $day, $year);
        }
        
        // Jika tidak sesuai dengan format YYYYMMDD, kembalikan false
        return false;
    }

  }
