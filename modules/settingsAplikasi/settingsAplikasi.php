<?php

class settingsAplikasi extends Database
{
    private $allowedKeys = [
        'app_name',
        'app_title',
        'app_version',
        'app_env',
        'public_front_enabled',
        'developer_mode_enabled',
        'session_idle_timeout_minutes',
        'login_max_failed_attempts',
        'login_lock_minutes',
        'captcha_provider',
        'captcha_enabled',
        'captcha_site_key',
        'captcha_secret_key',
        'user_unit_enabled',
        'user_unit_field',
        'allowed_file_types',
        'max_file_size',
        'allowed_photo_types',
        'post_comments_enabled'
    ];

    function __construct()
    {
        parent::__construct();
        $this->seedDefaults();
    }

    private function seedDefaults()
    {
        try {
            $defaults = [
                'app_name'                     => 'BASEFW',
                'app_title'                    => '<strong style="color: #42757a">BASEFW</strong><br><span style="font-size: 18px;">Base Framework</span>',
                'app_version'                  => '1.0.0',
                'app_env'                      => 'local',
                'public_front_enabled'         => '1',
                'developer_mode_enabled'       => '1',
                'session_idle_timeout_minutes' => '90',
                'login_max_failed_attempts'    => '3',
                'login_lock_minutes'           => '15',
                'captcha_provider'   => 'math',
                'captcha_enabled'    => '1',
                'captcha_site_key'   => '',
                'captcha_secret_key' => '',
                'user_unit_enabled'  => '0',
                'user_unit_field'    => 'id_unit_kerja',
                'allowed_file_types' => 'pdf,doc,docx',
                'max_file_size'      => '2048',
                'allowed_photo_types'=> 'jpg,jpeg,png',
                'post_comments_enabled' => '1'
            ];
            $sql = "INSERT IGNORE INTO settings (nama_setting, nilai_setting, keterangan, Tanggal_Input, Tanggal_Updata)
                    VALUES (:key, :val, :keterangan, NOW(), NOW())";
            $stmt = $this->dbFw->prepare($sql);
            foreach ($defaults as $k => $v) {
                $stmt->execute([':key' => $k, ':val' => $v, ':keterangan' => $this->getSettingLabel($k)]);
            }
        } catch (Exception $e) {
        }
    }

    private function getSettingLabel($key)
    {
        $labels = [
            'app_name' => 'Nama aplikasi',
            'app_title' => 'Judul aplikasi',
            'app_version' => 'Versi aplikasi',
            'app_env' => 'Environment aplikasi',
            'public_front_enabled' => 'Aktifkan halaman depan publik',
            'developer_mode_enabled' => 'Aktifkan mode developer',
            'session_idle_timeout_minutes' => 'Durasi idle session dalam menit sebelum pengguna otomatis logout',
            'login_max_failed_attempts' => 'Maksimal salah input password sebelum login dikunci sementara',
            'login_lock_minutes' => 'Durasi tunggu dalam menit setelah salah password melebihi batas',
            'captcha_provider' => 'Provider captcha',
            'captcha_enabled' => 'Aktif/nonaktif captcha login',
            'captcha_site_key' => 'Site key captcha',
            'captcha_secret_key' => 'Secret key captcha',
            'user_unit_enabled' => 'Aktifkan pembatasan data berdasarkan unit user',
            'user_unit_field' => 'Nama kolom default untuk unit scope pada tabel data',
            'allowed_file_types' => 'Tipe file upload',
            'allowed_photo_types' => 'Tipe foto upload',
            'max_file_size' => 'Ukuran upload KB',
            'post_comments_enabled' => 'Aktifkan komentar public untuk post'
        ];

        return isset($labels[$key]) ? $labels[$key] : $key;
    }

    private function getValues()
    {
        try {
            $placeholders = implode(',', array_fill(0, count($this->allowedKeys), '?'));
            $order = implode(',', array_fill(0, count($this->allowedKeys), '?'));
            $stmt = $this->dbFw->prepare(
                "SELECT nama_setting, nilai_setting FROM settings
                 WHERE nama_setting IN ($placeholders)
                 ORDER BY FIELD(nama_setting, $order)"
            );
            $stmt->execute(array_merge($this->allowedKeys, $this->allowedKeys));
            $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (Exception $e) {
            $rows = [];
        }

        $result = [];
        foreach ($this->allowedKeys as $key) {
            $result[$key] = isset($rows[$key]) ? $rows[$key] : '';
        }
        return $result;
    }

    public function settings_get()
    {
        $data = $this->getValues();
        echo json_encode(['success' => true, 'result' => $data]);
    }

    public function settings_save()
    {
        $params = isset($_POST) && count($_POST) ? $_POST : $_GET;
        $existingValues = $this->getValues();
        $provider = strtolower(trim($params['captcha_provider'] ?? ($existingValues['captcha_provider'] ?? 'math')));
        $site = trim($params['captcha_site_key'] ?? '');
        $secret = trim($params['captcha_secret_key'] ?? '');

        if ($site === '' || $site === '__KEEP_EXISTING__') {
            $site = $existingValues['captcha_site_key'] ?? '';
        }

        if ($secret === '' || $secret === '__KEEP_EXISTING__') {
            $secret = $existingValues['captcha_secret_key'] ?? '';
        }

        $allowedProviders = ['text', 'math', 'recaptcha'];
        if (!in_array($provider, $allowedProviders, true)) {
            echo json_encode(['success' => false, 'msg' => 'Tipe captcha tidak dikenal']);
            return;
        }
        if ($this->normalizeBool($params['captcha_enabled'] ?? '0') === '1' && $provider === 'recaptcha' && ($site === '' || $secret === '')) {
            echo json_encode(['success' => false, 'msg' => 'Site key dan secret key wajib diisi untuk reCAPTCHA']);
            return;
        }

        $appEnv = strtolower(trim($params['app_env'] ?? ($existingValues['app_env'] ?? 'local')));
        if (!in_array($appEnv, ['local', 'development', 'staging', 'production'], true)) {
            echo json_encode(['success' => false, 'msg' => 'Environment aplikasi tidak dikenal']);
            return;
        }

        $payload = [];
        foreach ($this->allowedKeys as $key) {
            $payload[$key] = isset($params[$key]) ? trim((string)$params[$key]) : ($existingValues[$key] ?? '');
        }

        foreach (['public_front_enabled', 'developer_mode_enabled', 'captcha_enabled', 'user_unit_enabled', 'post_comments_enabled'] as $key) {
            $payload[$key] = $this->normalizeBool($payload[$key] ?? '0');
        }

        foreach (['session_idle_timeout_minutes', 'login_max_failed_attempts', 'login_lock_minutes', 'max_file_size'] as $key) {
            $payload[$key] = $this->normalizeInt($payload[$key] ?? '', $existingValues[$key] ?? 1, 1);
        }

        $payload['app_env'] = $appEnv;
        $payload['captcha_provider'] = $provider;
        $payload['captcha_site_key'] = $site;
        $payload['captcha_secret_key'] = $secret;

        try {
            $sql = "INSERT INTO settings (nama_setting, nilai_setting, keterangan, Tanggal_Input, Tanggal_Updata)
                VALUES (?, ?, ?, NOW(), NOW())
                ON DUPLICATE KEY UPDATE nilai_setting = VALUES(nilai_setting), keterangan = VALUES(keterangan), Tanggal_Updata = NOW()";
            $stmt = $this->dbFw->prepare($sql);
            foreach ($payload as $k => $v) {
                $stmt->execute([$k, $v, $this->getSettingLabel($k)]);
            }
            echo json_encode(['success' => true, 'msg' => 'Settings aplikasi tersimpan', 'result' => $payload]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'msg' => $e->getMessage()]);
        }
    }

    private function normalizeBool($value)
    {
        return in_array((string)$value, ['1', 'true', 'on', 'yes'], true) ? '1' : '0';
    }

    private function normalizeInt($value, $default, $min = 1)
    {
        if (!is_numeric($value)) {
            $value = $default;
        }

        $value = (int)$value;
        return (string)($value < $min ? (int)$default : $value);
    }

    private function get_userId()
    {
        $user = new os;
        $userData = $user->getUserData();
        $userDataArr = json_decode($userData);
        return $userDataArr->user_id;
    }

    private function findField()
    {
        return ["nama_setting", "nilai_setting", "keterangan", "Tanggal_Input", "Tanggal_Updata"];
    }

    private function buildSqlSearchingCriteria($keywords, $findField)
    {
        $arrayKata = explode(' ', $keywords);
        $queryCriteria = [];
        foreach ($arrayKata as $hasil) {
            if (trim($hasil) == '') continue;
            $criteria = [];
            foreach ($findField as $fieldName) {
                $criteria[] = "LOWER($fieldName) like '%$hasil%'";
            }
            $queryCriteria[] = "(" . implode(" OR ", $criteria) . ")";
        }
        return implode(" AND ", $queryCriteria);
    }

    public function PUBLIC_list($return = false)
    {
        return $this->settings_list($return);
    }

    public function settings_list($return = false)
    {
        $sql = "SELECT nama_setting, nilai_setting, keterangan, Tanggal_Input, Tanggal_Updata
                FROM settings
                ORDER BY nama_setting";

        try {
            $stmt = $this->dbFw->prepare($sql);
            $stmt->execute();
            $arrayData = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $arrayData = [];
        }

        if ($return) {
            return $arrayData;
        }

        $array = [];
        $array['recordsTotal'] = count($arrayData);
        $array['recordsFiltered'] = count($arrayData);
        $array['draw'] = isset($_POST['draw']) ? intval($_POST['draw']) : 1;
        $array['data'] = $arrayData;
        echo json_encode($array);
    }

    public function PUBLIC_listPrint($return = false)
    {
        return $this->settings_listPrint($return);
    }

    public function settings_listPrint($return = false)
    {
        $sql = "SELECT nama_setting, nilai_setting, keterangan, Tanggal_Input, Tanggal_Updata
                FROM settings
                ORDER BY nama_setting";

        try {
            $stmt = $this->dbFw->prepare($sql);
            $stmt->execute();
            $arrayData = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $arrayData = [];
        }

        echo json_encode(['success' => true, 'result' => $arrayData]);
    }

    public function PUBLIC_add()
    {
        return $this->settings_add();
    }

    public function settings_add()
    {
        $params = isset($_POST) && count($_POST) ? $_POST : $_GET;
        $data = isset($params['data']) ? $params['data'] : [];

        $namaSetting  = trim($data['nama_setting'] ?? '');
        $nilaiSetting = trim($data['nilai_setting'] ?? '');
        $keterangan   = trim($data['keterangan'] ?? '');

        if (empty($namaSetting)) {
            echo json_encode(['success' => false, 'msg' => 'Nama setting wajib diisi']);
            return;
        }

        try {
            $sql = "INSERT INTO settings (nama_setting, nilai_setting, keterangan, Tanggal_Input, Tanggal_Updata)
                    VALUES (:nama_setting, :nilai_setting, :keterangan, NOW(), NOW())";
            $stmt = $this->dbFw->prepare($sql);
            $stmt->execute([
                ':nama_setting'  => $namaSetting,
                ':nilai_setting' => $nilaiSetting,
                ':keterangan'    => $keterangan
            ]);
            echo json_encode(['success' => true, 'msg' => 'Data berhasil ditambahkan']);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'msg' => $e->getMessage()]);
        }
    }

    public function PUBLIC_update()
    {
        return $this->settings_update();
    }

    public function settings_update()
    {
        $params = isset($_POST) && count($_POST) ? $_POST : $_GET;
        if (!isset($params['data'])) {
            echo json_encode(['success' => false, 'msg' => 'Data tidak ditemukan']);
            return;
        }

        try {
            $sql = "UPDATE settings 
                    SET nilai_setting = :nilai_setting,
                        keterangan    = :keterangan,
                        Tanggal_Updata = NOW()
                    WHERE nama_setting = :nama_setting";

            $stmt = $this->dbFw->prepare($sql);
            $stmt->execute([
                ':nilai_setting' => $params['data']['nilai_setting'] ?? '',
                ':keterangan'    => $params['data']['keterangan'] ?? '',
                ':nama_setting'   => $params['data']['nama_setting']
            ]);

            echo json_encode(['success' => true, 'msg' => 'Data berhasil diupdate']);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'msg' => $e->getMessage()]);
        }
    }

    public function PUBLIC_delete()
    {
        echo json_encode(['success' => false, 'msg' => 'Hapus data tidak diijinkan untuk konfigurasi ini']);
    }

    public function PUBLIC_pdf()
    {
        date_default_timezone_set('Asia/Jakarta');
        $dataList = $this->PUBLIC_list(true);
        $no = 1;
        foreach ($dataList as &$row) {
            $row['no'] = $no++;
        }
        unset($row);

        $data['value']   = $dataList;
        $data['judul']   = "settings Aplikasi";
        $data['tanggal'] = date('d-m-Y H:i:s');

        $rootPath = dirname(dirname(dirname(__FILE__)));
        require_once($rootPath . '/lib/Mustache/Autoloader.php');
        Mustache_Autoloader::register();

        $tplPath = dirname(__FILE__) . '/template/tpl_pdf.html';
        $content = file_get_contents($tplPath);

        $mus  = new Mustache_Engine;
        $html = $mus->render($content, $data);

        require_once $rootPath . '/vendor/autoload.php';

        $mpdf = new \Mpdf\Mpdf([
            'mode'        => 'utf-8',
            'format'      => 'A4',
            'orientation' => 'P'
        ]);

        $mpdf->SetCreator('System Admin');
        $mpdf->SetAuthor('System Admin');
        $mpdf->SetTitle('settings Aplikasi');
        $mpdf->SetSubject('Export settingsAplikasi ke PDF');
        $mpdf->WriteHTML($html);

        $mpdf->Output('settingsAplikasi.pdf', 'D');
    }
}

