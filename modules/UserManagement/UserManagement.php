<?php

class UserManagement extends Database
{
    public function __construct()
    {
        parent::__construct();
    }

    public function group_list()
    {
        $sql = 'SELECT g.*, COUNT(m.group_id) AS user
                FROM `groups` AS g
                LEFT JOIN group_has_users AS m USING(group_id)
                GROUP BY g.id, g.group_id, g.description, g.active, g.isi_footer
                ORDER BY g.id';
        echo $this->dbFwSelectAndReturnAll($sql);
    }

    public function user_list()
    {
        $params = !empty($_POST) ? $_POST : $_GET;
        $groupId = $params['par1'] ?? 'all';
        $bind = array();
        $sql = 'SELECT
                    u.id uid, u.user_id, u.username, u.nama, u.active, u.email, u.nohp, u.level_id, u.isadmin,
                    uhu.id_unit_kerja, COALESCE(uhu.kode_unit_kerja, ruk.kode_unit_kerja) AS kode_unit_kerja,
                    ruk.unit_kerja,
                    GROUP_CONCAT(DISTINCT g.group_id ORDER BY g.group_id SEPARATOR ",") AS user_groups
                FROM users u
                LEFT JOIN group_has_users gu ON gu.user_id = u.user_id
                LEFT JOIN `groups` g ON g.group_id = gu.group_id
                LEFT JOIN user_has_unit uhu ON uhu.user_id = u.user_id
                LEFT JOIN reff_unit_kerja ruk ON ruk.id_unit_kerja = uhu.id_unit_kerja';

        if ($groupId !== '' && $groupId !== 'all') {
            $sql .= ' WHERE EXISTS (
                        SELECT 1 FROM group_has_users gu2
                        WHERE gu2.user_id = u.user_id AND gu2.group_id = :group_id
                    )';
            $bind['group_id'] = $groupId;
        }

        $sql .= ' GROUP BY u.id, u.user_id, u.username, u.nama, u.active, u.email, u.nohp, u.level_id, u.isadmin,
                    uhu.id_unit_kerja, uhu.kode_unit_kerja, ruk.kode_unit_kerja, ruk.unit_kerja
                  ORDER BY u.id';
        echo $this->dbFwSelectAndReturnAll($sql, $bind);
    }

    public function user_unitList()
    {
        $enabled = $this->isUserUnitEnabled();
        $sql = 'SELECT id_unit_kerja, kode_unit_kerja, unit_kerja, nama_unit_kerja_lengkap
                FROM reff_unit_kerja
                WHERE COALESCE(aktif, 1) = 1
                ORDER BY unit_kerja';
        $data = $this->dbFwSelectAndReturnAll($sql, array(), true);
        echo json_encode(array('success' => true, 'enabled' => $enabled, 'result' => $data ?: array()));
    }

    public function user_available()
    {
        $params = !empty($_POST) ? $_POST : $_GET;
        $sql = 'SELECT user_id, username, nama, email, nohp, active
                FROM users
                WHERE active = 1
                  AND user_id NOT IN (SELECT user_id FROM group_has_users WHERE group_id = :group_id)
                ORDER BY nama ASC';
        echo $this->dbFwSelectAndReturnAll($sql, $params);
    }

    public function group_add()
    {
        $params = $this->normalizePayload(!empty($_POST) ? $_POST : $_GET);
        $data = $params['data'];
        $data['active'] = $this->toBoolInt($data['active'] ?? 0);
        $data['group_id'] = $this->normalizeId($data['group_id'] ?? '');

        if ($data['group_id'] === '' || trim($data['description'] ?? '') === '') {
            $this->json(false, 'ID Grup dan Nama Grup wajib diisi');
            return;
        }

        $sql = 'INSERT INTO `groups` (group_id, description, isi_footer, active)
                VALUES (:group_id, :description, :isi_footer, :active)';
        echo $this->dbFwExecute($sql, $data);
    }

    public function group_edit()
    {
        $params = $this->normalizePayload(!empty($_POST) ? $_POST : $_GET);
        $data = $params['data'];
        $data['active'] = $this->toBoolInt($data['active'] ?? 0);
        $data['group_id'] = $this->normalizeId($data['group_id'] ?? '');

        if ($data['group_id'] === '' || trim($data['description'] ?? '') === '') {
            $this->json(false, 'ID Grup dan Nama Grup wajib diisi');
            return;
        }

        $sql = 'UPDATE `groups`
                SET group_id = :group_id,
                    description = :description,
                    isi_footer = :isi_footer,
                    active = :active
                WHERE id = :id';
        echo $this->dbFwExecute($sql, $data);
    }

    public function group_delete()
    {
        $params = $this->normalizePayload(!empty($_POST) ? $_POST : $_GET);
        $data = $params['data'];

        if (($data['group_id'] ?? '') === 'admin') {
            $this->json(false, 'Grup admin tidak boleh dihapus');
            return;
        }

        $sqlCek = 'SELECT COUNT(*) FROM group_has_users WHERE group_id = :group_id';
        $hasil = $this->dbFwGetValue($sqlCek, $data);
        if ($hasil > 0) {
            $this->json(false, 'Grup ini tidak bisa dihapus karena masih memiliki user');
            return;
        }

        $sql = 'DELETE FROM `groups` WHERE id = :id';
        echo $this->dbFwExecute($sql, $data);
    }

    public function user_addExisting()
    {
        $params = !empty($_POST) ? $_POST : $_GET;
        $params['userid'] = $this->normalizeId($params['userid'] ?? '');
        $params['group_id'] = $this->normalizeId($params['group_id'] ?? '');

        if ($params['userid'] === '' || $params['group_id'] === '') {
            $this->json(false, 'User dan grup wajib dipilih');
            return;
        }

        $sql = 'INSERT IGNORE INTO group_has_users (group_id, user_id) VALUES (:group_id, :userid)';
        echo $this->dbFwExecute($sql, $params, 'User berhasil ditambahkan ke grup');
    }

    public function user_add()
    {
        $params = $this->normalizePayload(!empty($_POST) ? $_POST : $_GET);
        $data = $this->normalizeUserData($params['data']);

        if (!$this->validateUserData($data, true)) {
            return;
        }

        $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);

        try {
            $this->dbFw->beginTransaction();

            $sql = 'INSERT INTO users
                    (user_id, username, password, nama, email, nohp, active, isadmin, level_id, param06)
                    VALUES
                    (:userid, :username, :password, :nama, :email, :nohp, :active, :isadmin, :level_id, :param06)';
            $stmt = $this->dbFw->prepare($sql);
            $stmt->execute($this->filterParams($data, array('userid', 'username', 'password', 'nama', 'email', 'nohp', 'active', 'isadmin', 'level_id', 'param06')));

            $sql = 'INSERT IGNORE INTO group_has_users (group_id, user_id) VALUES (:group_id, :userid)';
            $stmt = $this->dbFw->prepare($sql);
            $stmt->execute($this->filterParams($data, array('group_id', 'userid')));

            $this->saveUserUnit($data['userid'], $data['id_unit_kerja'] ?? null);

            $this->dbFw->commit();
            $this->json(true, 'User berhasil disimpan');
        } catch (Exception $e) {
            if ($this->dbFw->inTransaction()) {
                $this->dbFw->rollBack();
            }
            $this->json(false, $e->getMessage());
        }
    }

    public function user_edit()
    {
        $params = $this->normalizePayload(!empty($_POST) ? $_POST : $_GET);
        $data = $this->normalizeUserData($params['data'], false);

        if (!$this->validateUserData($data, false)) {
            return;
        }

        if (($data['username'] ?? '') === 'admin' && (int)$data['active'] === 0) {
            $this->json(false, 'User admin tidak boleh dinonaktifkan');
            return;
        }

        $fields = 'username = :username,
                nama = :nama,
                email = :email,
                nohp = :nohp,
                active = :active,
                isadmin = :isadmin,
                level_id = :level_id,
                param06 = :param06';
        $keys = array('username', 'nama', 'email', 'nohp', 'active', 'isadmin', 'level_id', 'param06', 'uid');

        if (($data['password'] ?? '') !== '') {
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
            $fields .= ', password = :password';
            $keys[] = 'password';
        }

        $sql = "UPDATE users SET $fields WHERE id = :uid";

        try {
            $this->dbFw->beginTransaction();
            $stmt = $this->dbFw->prepare($sql);
            $stmt->execute($this->filterParams($data, $keys));
            $this->saveUserUnit($data['userid'], $data['id_unit_kerja'] ?? null);
            $this->dbFw->commit();
            $this->json(true, 'User berhasil disimpan');
        } catch (Exception $e) {
            if ($this->dbFw->inTransaction()) {
                $this->dbFw->rollBack();
            }
            $this->json(false, $e->getMessage());
        }
    }

    public function user_password()
    {
        $params = $this->normalizePayload(!empty($_POST) ? $_POST : $_GET);
        $data = $params['data'] ?? array();
        $data['user_id'] = $this->normalizeId($data['user_id'] ?? '');
        $data['password'] = $data['password'] ?? '';

        if ($data['user_id'] === '') {
            $this->json(false, 'User tidak ditemukan');
            return;
        }

        $passwordError = $this->validatePasswordPolicy($data['password']);
        if ($passwordError !== true) {
            $this->json(false, $passwordError);
            return;
        }

        $sql = 'UPDATE users SET password = :password WHERE user_id = :user_id';
        echo $this->dbFwExecute($sql, array(
            'user_id' => $data['user_id'],
            'password' => password_hash($data['password'], PASSWORD_DEFAULT)
        ), 'Password berhasil diperbarui');
    }

    public function user_checkPassword()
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

    public function user_delete()
    {
        $params = $this->normalizePayload(!empty($_POST) ? $_POST : $_GET);
        $data = $params['data'];
        $data['user_id'] = $data['user_id'] ?? '';
        $data['group_id'] = $data['group_id'] ?? '';

        if ($data['user_id'] === 'admin') {
            $this->json(false, 'User admin tidak boleh dikeluarkan dari grup');
            return;
        }

        if ($data['user_id'] === $this->getUserLogin()) {
            $this->json(false, 'User yang sedang login tidak boleh menghapus akses dirinya sendiri');
            return;
        }

        $sql = 'DELETE FROM group_has_users WHERE user_id = :user_id AND group_id = :group_id';
        echo $this->dbFwExecute($sql, $this->filterParams($data, array('user_id', 'group_id')), 'User berhasil dikeluarkan dari grup');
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

    private function normalizeUserData($data, $isAdd = true)
    {
        $data['username'] = $this->normalizeId($data['username'] ?? '');
        $data['userid'] = $data['username'];
        $data['group_id'] = $this->normalizeId($data['group_id'] ?? '');
        $data['nama'] = trim($data['nama'] ?? '');
        $data['email'] = trim($data['email'] ?? '');
        $data['nohp'] = trim($data['nohp'] ?? '');
        $data['password'] = $data['password'] ?? '';
        $data['active'] = $this->toBoolInt($data['active'] ?? 1);
        $data['isadmin'] = $this->toBoolInt($data['isadmin'] ?? 0);
        $data['level_id'] = ($data['level_id'] ?? '') === '' ? null : (int)$data['level_id'];
        $data['id_unit_kerja'] = ($data['id_unit_kerja'] ?? '') === '' ? null : (int)$data['id_unit_kerja'];
        $data['param06'] = substr(md5($data['userid']), 0, 12);

        if (!$isAdd && isset($data['uid'])) {
            $data['uid'] = (int)$data['uid'];
        }

        return $data;
    }

    private function validateUserData($data, $isAdd)
    {
        if ($data['username'] === '' || $data['nama'] === '' || $data['email'] === '') {
            $this->json(false, 'Username, nama, dan email wajib diisi');
            return false;
        }

        if (!preg_match('/^[a-z0-9._-]+$/', $data['username'])) {
            $this->json(false, 'Username hanya boleh huruf kecil, angka, titik, underscore, dan strip');
            return false;
        }

        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $this->json(false, 'Format email tidak valid');
            return false;
        }

        if ($data['nohp'] !== '' && !preg_match('/^[0-9+\-\s]{1,16}$/', $data['nohp'])) {
            $this->json(false, 'No HP hanya boleh angka, spasi, tanda +, dan tanda - maksimal 16 karakter');
            return false;
        }

        if ($isAdd && $data['password'] === '') {
            $this->json(false, 'Password wajib diisi');
            return false;
        }

        if ($data['password'] !== '') {
            $passwordError = $this->validatePasswordPolicy($data['password']);
            if ($passwordError !== true) {
                $this->json(false, $passwordError);
                return false;
            }
        }

        if ($isAdd && $data['group_id'] === '') {
            $this->json(false, 'Group wajib dipilih');
            return false;
        }

        return true;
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

    private function saveUserUnit($userId, $unitId)
    {
        $stmt = $this->dbFw->prepare('DELETE FROM user_has_unit WHERE user_id = :user_id');
        $stmt->execute(array(':user_id' => $userId));

        if ($unitId === null || $unitId === '') {
            return;
        }

        $sql = 'INSERT INTO user_has_unit (user_id, id_unit_kerja, kode_unit_kerja)
                SELECT :user_id, id_unit_kerja, kode_unit_kerja
                FROM reff_unit_kerja
                WHERE id_unit_kerja = :id_unit_kerja';
        $stmt = $this->dbFw->prepare($sql);
        $stmt->execute(array(':user_id' => $userId, ':id_unit_kerja' => (int)$unitId));
    }

    private function normalizeId($value)
    {
        return strtolower(trim(preg_replace('/[^a-zA-Z0-9._-]/', '', (string)$value)));
    }

    private function toBoolInt($value)
    {
        return in_array($value, array(1, '1', true, 'true', 'on'), true) ? 1 : 0;
    }

    private function filterParams($params, $keys)
    {
        $result = array();
        foreach ($keys as $key) {
            $result[$key] = $params[$key] ?? null;
        }
        return $result;
    }

    private function json($success, $msg, $extra = array())
    {
        echo json_encode(array_merge(array('success' => $success, 'msg' => $msg), $extra));
    }
}
