<?php

class UserInfo extends Database
{
    public function __construct()
    {
        parent::__construct();
    }

    public function userinfo_getDataUser()
    {
        $params = array('user_id' => $this->getUserLogin());
        $sql = '
            SELECT
                u.id,
                u.user_id,
                u.username,
                u.nama,
                u.email,
                u.nohp,
                u.level_id,
                u.level_name,
                u.active,
                u.param01,
                u.param02,
                u.param03,
                u.param04,
                u.param05,
                u.param06,
                u.param07,
                u.param08,
                u.param09,
                u.param10,
                u.isadmin,
                GROUP_CONCAT(DISTINCT gu.group_id ORDER BY gu.group_id SEPARATOR ",") AS group_id,
                MAX(s.time_login) AS time_login
            FROM users u
            LEFT JOIN group_has_users gu ON gu.user_id = u.user_id
            LEFT JOIN sessions s ON s.user_id = u.user_id
            WHERE u.user_id = :user_id
            GROUP BY
                u.id, u.user_id, u.username, u.nama, u.email, u.nohp, u.level_id, u.level_name,
                u.active, u.param01, u.param02, u.param03, u.param04, u.param05,
                u.param06, u.param07, u.param08, u.param09, u.param10, u.isadmin';

        echo $this->dbFwSelectAndReturnAll($sql, $params);
    }

    public function userinfo_saveProfile()
    {
        $params = $this->normalizePayload(!empty($_POST) ? $_POST : $_GET);
        $data = $params['data'] ?? array();
        $data['user_id'] = $this->getUserLogin();
        $data['nama'] = trim($data['nama'] ?? '');
        $data['email'] = trim($data['email'] ?? '');
        $data['nohp'] = trim($data['nohp'] ?? '');

        if ($data['nama'] === '' || $data['email'] === '') {
            $this->json(false, 'Nama dan email wajib diisi');
            return;
        }

        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $this->json(false, 'Format email tidak valid');
            return;
        }

        if ($data['nohp'] !== '' && !preg_match('/^[0-9+\-\s]{1,16}$/', $data['nohp'])) {
            $this->json(false, 'No HP hanya boleh angka, spasi, tanda +, dan tanda - maksimal 16 karakter');
            return;
        }

        $sql = 'UPDATE users SET nama = :nama, email = :email, nohp = :nohp WHERE user_id = :user_id';
        echo $this->dbFwExecute(
            $sql,
            $this->filterParams($data, array('nama', 'email', 'nohp', 'user_id')),
            'Profil berhasil disimpan',
            'Profil gagal disimpan'
        );
    }

    public function userinfo_savePassword()
    {
        $params = $this->normalizePayload(!empty($_POST) ? $_POST : $_GET);
        $data = $params['data'] ?? array();
        $password = $data['password'] ?? '';
        $password2 = $data['password2'] ?? '';

        if ($password !== $password2) {
            $this->json(false, 'Konfirmasi password belum sama');
            return;
        }

        $passwordError = $this->validatePasswordPolicy($password);
        if ($passwordError !== true) {
            $this->json(false, $passwordError);
            return;
        }

        $sql = 'UPDATE users SET password = :password WHERE user_id = :user_id';
        echo $this->dbFwExecute(
            $sql,
            array(
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'user_id' => $this->getUserLogin()
            ),
            'Password berhasil diperbarui',
            'Password gagal diperbarui'
        );
    }

    public function userinfo_checkPassword()
    {
        $params = $this->normalizePayload(!empty($_POST) ? $_POST : $_GET);
        $data = $params['data'] ?? array();
        $password = $data['password'] ?? '';

        if ($password === '') {
            echo json_encode(array(
                'success' => true,
                'valid' => false,
                'msg' => 'Password wajib diisi'
            ));
            return;
        }

        $passwordError = $this->validatePasswordPolicy($password);
        echo json_encode(array(
            'success' => true,
            'valid' => $passwordError === true,
            'msg' => $passwordError === true ? 'Password memenuhi syarat' : $passwordError
        ));
    }

    private function normalizePayload($params)
    {
        if (isset($params['data']) && is_array($params['data'])) {
            $isSerialized = isset($params['data'][0]) && is_array($params['data'][0]) && isset($params['data'][0]['name']);
            if ($isSerialized) {
                $data = array();
                foreach ($params['data'] as $row) {
                    $data[$row['name']] = $row['value'];
                }
                $params['data'] = $data;
            }
        }
        return $params;
    }

    private function validatePasswordPolicy($password)
    {
        $password = (string)$password;
        $weakPasswords = array(
            '123',
            '12345',
            'admin',
            'password',
            'qwerty',
            '1q2w3e4r',
            'p@ssw0rd',
            'pass'
        );

        if (in_array(strtolower($password), $weakPasswords, true)) {
            return 'Password terlalu mudah ditebak. Gunakan kombinasi huruf besar, huruf kecil, angka, dan karakter khusus.';
        }

        if (strlen($password) < 8) {
            return 'Password minimal 8 karakter';
        }

        if (!preg_match('/[A-Z]/', $password)) {
            return 'Password harus mengandung minimal 1 huruf besar';
        }

        if (!preg_match('/[a-z]/', $password)) {
            return 'Password harus mengandung minimal 1 huruf kecil';
        }

        if (!preg_match('/[0-9]/', $password)) {
            return 'Password harus mengandung minimal 1 angka';
        }

        if (!preg_match('/[^A-Za-z0-9]/', $password)) {
            return 'Password harus mengandung minimal 1 karakter khusus';
        }

        return true;
    }

    private function filterParams($params, $keys)
    {
        $data = array();
        foreach ($keys as $key) {
            $data[$key] = $params[$key] ?? null;
        }
        return $data;
    }

    private function json($success, $msg, $extra = array())
    {
        echo json_encode(array_merge(array(
            'success' => $success,
            'msg' => $msg
        ), $extra));
    }
}
