<?php
class PublicTamu extends Database
{
    function __construct()
    {
        parent::__construct(true);
    }

    public function PUBLIC_cekNomorHp()
    {
        $params = !empty($_POST) ? $_POST : $_GET;
        $no_hp = trim($params['no_hp'] ?? '');

        if ($no_hp === '') {
            echo json_encode(array('success' => false, 'msg' => 'Nomor HP harus diisi', 'result' => array()));
            return;
        }

        $sql = 'SELECT * FROM tamu WHERE no_hp=:no_hp LIMIT 1';
        $stmt = $this->dbFw->prepare($sql);
        $stmt->execute(array(':no_hp' => $no_hp));
        $dataUser = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$dataUser) {
            echo json_encode(array('success' => false, 'msg' => 'Data belum ada, silakan lengkapi form', 'result' => array('no_hp' => $no_hp)));
            return;
        }

        echo json_encode(array('success' => true, 'msg' => 'Data ditemukan', 'result' => $dataUser));
    }

    public function PUBLIC_saveKunjungan()
    {
        $params = !empty($_POST) ? $_POST : $_GET;
        $type_tamu = trim($params['type_tamu'] ?? 'new');
        $no_hp = trim($params['no_hp2'] ?? '');
        $nama = trim($params['nama'] ?? '');
        $instansi = trim($params['instansi'] ?? '');
        $keterangan = trim($params['keterangan'] ?? '');
        $keperluan = trim($params['keperluan'] ?? '');
        $catatan = trim($params['catatan'] ?? '');
        $grupnb = (int)($params['grupnb'] ?? 1);
        $opd = trim($params['opd'] ?? '');
        $path_ktp = trim($params['path-ktp'] ?? '');
        $path_wajah = trim($params['path-wajah'] ?? '');

        if ($no_hp === '' || $nama === '' || $keperluan === '') {
            echo json_encode(array('success' => false, 'msg' => 'Nomor HP, nama, dan keperluan wajib diisi'));
            return;
        }

        try {
            $this->dbFw->beginTransaction();

            if ($type_tamu === 'new') {
                $sql = 'INSERT INTO tamu (nama, no_hp, instansi, keterangan_asal, path_ktp, path_wajah)
                        VALUES (:nama, :no_hp, :instansi, :keterangan, :path_ktp, :path_wajah)';
                $stmt = $this->dbFw->prepare($sql);
                $stmt->execute(array(
                    ':nama' => $nama,
                    ':no_hp' => $no_hp,
                    ':instansi' => $instansi,
                    ':keterangan' => $keterangan,
                    ':path_ktp' => $path_ktp,
                    ':path_wajah' => $path_wajah,
                ));
                $id_tamu = $this->dbFw->lastInsertId();
            } else {
                $id_tamu = (int)$type_tamu;
                $sql = 'UPDATE tamu SET nama=:nama, instansi=:instansi, keterangan_asal=:keterangan, tgl_edit=NOW() WHERE id=:id';
                $stmt = $this->dbFw->prepare($sql);
                $stmt->execute(array(
                    ':nama' => $nama,
                    ':instansi' => $instansi,
                    ':keterangan' => $keterangan,
                    ':id' => $id_tamu,
                ));
            }

            $ip_address = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? ($_SERVER['REMOTE_ADDR'] ?? '');
            $sql = 'INSERT INTO kunjungan (opd, id_tamu, kepentingan, Catatan, rombongan, ip_address)
                    VALUES (:opd, :id_tamu, :keperluan, :catatan, :grupnb, :ip_address)';
            $stmt = $this->dbFw->prepare($sql);
            $stmt->execute(array(
                ':opd' => $opd,
                ':id_tamu' => $id_tamu,
                ':keperluan' => $keperluan,
                ':catatan' => $catatan,
                ':grupnb' => max(1, $grupnb),
                ':ip_address' => $ip_address,
            ));

            $this->dbFw->commit();
            echo json_encode(array('success' => true, 'msg' => 'Data berhasil disimpan'));
        } catch (Exception $e) {
            if ($this->dbFw->inTransaction()) {
                $this->dbFw->rollBack();
            }
            echo json_encode(array('success' => false, 'msg' => 'Data gagal disimpan: ' . $e->getMessage()));
        }
    }
}