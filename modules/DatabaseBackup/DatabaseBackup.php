<?php
class DatabaseBackup extends Database
{
    private $backupDir;

    public function __construct()
    {
        parent::__construct();
        $this->backupDir = dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'backups' . DIRECTORY_SEPARATOR . 'database';
        if (!is_dir($this->backupDir)) {
            mkdir($this->backupDir, 0777, true);
        }
    }

    public function backup_list()
    {
        $params = !empty($_POST) ? $_POST : $_GET;
        $sql = 'SELECT id, backup_type, file_name, file_size, table_count, description, user_created, created_at
                FROM backup_database ORDER BY created_at DESC, id DESC';
        $rows = $this->dbFwSelectAndReturnAll($sql, array(), true);
        $data = array();
        foreach (($rows ?: array()) as $row) {
            $item = (array)$row;
            $item['file_size_label'] = $this->formatBytes((int)$item['file_size']);
            $item['created_label'] = $this->formatDateLabel($item['created_at']);
            $data[] = $item;
        }

        echo json_encode(array(
            'draw' => isset($params['draw']) ? (int)$params['draw'] : 1,
            'recordsTotal' => count($data),
            'recordsFiltered' => count($data),
            'data' => $data
        ));
    }

    public function table_list()
    {
        $sql = 'SELECT TABLE_NAME AS table_name
                FROM information_schema.TABLES
                WHERE TABLE_SCHEMA = :schema AND TABLE_TYPE = "BASE TABLE"
                ORDER BY TABLE_NAME';
        $rows = $this->dbFwSelectAndReturnAll($sql, array('schema' => DB_DATA_NAME), true);
        echo json_encode(array('success' => true, 'result' => $rows ?: array()));
    }

    public function backup_run()
    {
        @set_time_limit(0);
        $params = !empty($_POST) ? $_POST : $_GET;
        $type = isset($params['backup_type']) ? strtolower(trim($params['backup_type'])) : 'full';
        $description = isset($params['description']) ? trim($params['description']) : '';
        $tables = $this->normalizeTables(isset($params['tables']) ? $params['tables'] : array());

        if (!in_array($type, array('full', 'custom'), true)) {
            $this->json(false, 'Tipe backup tidak valid');
            return;
        }

        if ($type === 'custom' && count($tables) === 0) {
            $this->json(false, 'Pilih minimal satu table untuk custom backup');
            return;
        }

        $validTables = $this->validTableNames();
        if ($type === 'full') {
            $tables = array();
        } else {
            foreach ($tables as $table) {
                if (!in_array($table, $validTables, true)) {
                    $this->json(false, 'Table tidak valid: ' . $table);
                    return;
                }
            }
        }

        $prefix = $type === 'full' ? 'full' : 'custom';
        $stamp = date('Ymd_His');
        $safeUser = preg_replace('/[^a-zA-Z0-9_-]/', '', $this->currentUser());
        $baseName = 'db_' . DB_DATA_NAME . '_' . $prefix . '_' . $stamp . '_' . ($safeUser ?: 'system');
        $sqlFile = $this->backupDir . DIRECTORY_SEPARATOR . $baseName . '.sql';
        $gzFile = $sqlFile . '.gz';

        $dumpResult = $this->runMysqlDump($sqlFile, $tables);
        if (!$dumpResult['success']) {
            if (is_file($sqlFile)) {
                unlink($sqlFile);
            }
            $this->json(false, $dumpResult['msg']);
            return;
        }

        $compressed = $this->compressSql($sqlFile, $gzFile);
        if (!$compressed) {
            if (is_file($sqlFile)) {
                unlink($sqlFile);
            }
            $this->json(false, 'Gagal melakukan kompresi file backup');
            return;
        }
        if (is_file($sqlFile)) {
            unlink($sqlFile);
        }

        $fileSize = is_file($gzFile) ? filesize($gzFile) : 0;
        $tableCount = $type === 'full' ? count($validTables) : count($tables);
        $fileName = basename($gzFile);
        $relativePath = 'storage/backups/database/' . $fileName;
        $tablesJson = $type === 'full' ? json_encode(array('*')) : json_encode(array_values($tables));

        $sql = 'INSERT INTO backup_database
                    (backup_type, file_name, file_path, file_size, table_count, tables_json, description, user_created, created_at)
                VALUES
                    (:backup_type, :file_name, :file_path, :file_size, :table_count, :tables_json, :description, :user_created, NOW())';
        $stmt = $this->dbFw->prepare($sql);
        $stmt->execute(array(
            ':backup_type' => $type,
            ':file_name' => $fileName,
            ':file_path' => $relativePath,
            ':file_size' => $fileSize,
            ':table_count' => $tableCount,
            ':tables_json' => $tablesJson,
            ':description' => $description,
            ':user_created' => $this->currentUser()
        ));

        echo json_encode(array(
            'success' => true,
            'msg' => 'Backup database berhasil dibuat',
            'file_name' => $fileName,
            'file_size' => $this->formatBytes($fileSize)
        ));
    }

    public function backup_delete()
    {
        $params = !empty($_POST) ? $_POST : $_GET;
        $id = isset($params['id']) ? (int)$params['id'] : 0;
        if ($id <= 0) {
            $this->json(false, 'ID backup tidak valid');
            return;
        }

        $row = $this->findBackup($id);
        if (!$row) {
            $this->json(false, 'Data backup tidak ditemukan');
            return;
        }

        $this->deleteBackupFile($row['file_name']);
        $stmt = $this->dbFw->prepare('DELETE FROM backup_database WHERE id=:id');
        $stmt->execute(array(':id' => $id));
        $this->json(true, 'File backup berhasil dihapus');
    }

    public function backup_clean()
    {
        $rows = $this->dbFwSelectAndReturnAll('SELECT id, file_name FROM backup_database', array(), true);
        foreach (($rows ?: array()) as $row) {
            $data = (array)$row;
            $this->deleteBackupFile($data['file_name']);
        }
        $this->dbFw->exec('DELETE FROM backup_database');
        $this->json(true, 'Semua file backup berhasil dibersihkan');
    }

    public function backup_download()
    {
        $params = !empty($_POST) ? $_POST : $_GET;
        $id = isset($params['id']) ? (int)$params['id'] : 0;
        $row = $this->findBackup($id);
        if (!$row) {
            header('HTTP/1.1 404 Not Found');
            echo 'File backup tidak ditemukan';
            return;
        }

        $path = $this->safeBackupPath($row['file_name']);
        if ($path === '' || !is_file($path)) {
            header('HTTP/1.1 404 Not Found');
            echo 'File backup tidak ditemukan';
            return;
        }

        header('Content-Type: application/gzip');
        header('Content-Disposition: attachment; filename="' . basename($path) . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
    }

    private function runMysqlDump($outputFile, $tables)
    {
        $mysqldump = $this->findMysqlDump();
        if ($mysqldump === '') {
            return array('success' => false, 'msg' => 'mysqldump tidak ditemukan di server');
        }

        $command = array(
            escapeshellarg($mysqldump),
            '--host=' . escapeshellarg(DB_DATA_HOST),
            '--user=' . escapeshellarg(DB_DATA_USER),
            '--default-character-set=utf8mb4',
            '--single-transaction',
            '--routines',
            '--triggers'
        );

        if (DB_DATA_PASSWORD !== '') {
            $command[] = '--password=' . escapeshellarg(DB_DATA_PASSWORD);
        }

        $command[] = escapeshellarg(DB_DATA_NAME);
        foreach ($tables as $table) {
            $command[] = escapeshellarg($table);
        }

        $commandText = implode(' ', $command) . ' > ' . escapeshellarg($outputFile) . ' 2>&1';
        exec($commandText, $output, $code);
        if ($code !== 0 || !is_file($outputFile) || filesize($outputFile) === 0) {
            $message = 'Gagal menjalankan mysqldump';
            if (!empty($output)) {
                $message .= ': ' . implode(' ', array_slice($output, 0, 3));
            }
            return array('success' => false, 'msg' => $message);
        }

        return array('success' => true, 'msg' => 'ok');
    }

    private function findMysqlDump()
    {
        $candidates = array(
            'mysqldump',
            'C:\\laragon\\bin\\mysql\\mysql-8.0.30-winx64\\bin\\mysqldump.exe',
            'C:\\xampp\\mysql\\bin\\mysqldump.exe'
        );

        foreach ($candidates as $candidate) {
            if ($candidate === 'mysqldump') {
                return $candidate;
            }
            if (is_file($candidate)) {
                return $candidate;
            }
        }
        return '';
    }

    private function compressSql($sqlFile, $gzFile)
    {
        $data = file_get_contents($sqlFile);
        if ($data === false) {
            return false;
        }
        $gz = gzencode($data, 6);
        if ($gz === false) {
            return false;
        }
        return file_put_contents($gzFile, $gz) !== false;
    }

    private function validTableNames()
    {
        $sql = 'SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=:schema AND TABLE_TYPE="BASE TABLE"';
        $rows = $this->dbFwSelectAndReturnAll($sql, array('schema' => DB_DATA_NAME), true);
        $tables = array();
        foreach (($rows ?: array()) as $row) {
            $data = (array)$row;
            $tables[] = $data['TABLE_NAME'];
        }
        return $tables;
    }

    private function normalizeTables($tables)
    {
        if (is_string($tables)) {
            $decoded = json_decode($tables, true);
            if (is_array($decoded)) {
                $tables = $decoded;
            } else {
                $tables = explode(',', $tables);
            }
        }
        if (!is_array($tables)) {
            return array();
        }
        $result = array();
        foreach ($tables as $table) {
            $table = trim((string)$table);
            if ($table !== '' && preg_match('/^[A-Za-z0-9_]+$/', $table)) {
                $result[] = $table;
            }
        }
        return array_values(array_unique($result));
    }

    private function currentUser()
    {
        $os = new Os();
        return $os->getUserLogin();
    }

    private function findBackup($id)
    {
        $stmt = $this->dbFw->prepare('SELECT * FROM backup_database WHERE id=:id LIMIT 1');
        $stmt->execute(array(':id' => $id));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: false;
    }

    private function safeBackupPath($fileName)
    {
        $fileName = basename((string)$fileName);
        if (!preg_match('/^[A-Za-z0-9_.-]+\.sql\.gz$/', $fileName)) {
            return '';
        }
        $path = realpath($this->backupDir . DIRECTORY_SEPARATOR . $fileName);
        $base = realpath($this->backupDir);
        if ($path === false || $base === false || strpos($path, $base) !== 0) {
            return '';
        }
        return $path;
    }

    private function deleteBackupFile($fileName)
    {
        $path = $this->safeBackupPath($fileName);
        if ($path !== '' && is_file($path)) {
            unlink($path);
        }
    }

    private function formatBytes($bytes)
    {
        $bytes = (int)$bytes;
        if ($bytes >= 1073741824) {
            return round($bytes / 1073741824, 2) . ' GB';
        }
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 2) . ' KB';
        }
        return $bytes . ' B';
    }

    private function formatDateLabel($value)
    {
        if (!$value) {
            return '-';
        }
        $time = strtotime($value);
        if (!$time) {
            return $value;
        }
        $days = array('Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu');
        return $days[(int)date('w', $time)] . ', ' . date('d-m-Y H:i:s', $time);
    }

    private function json($success, $msg)
    {
        echo json_encode(array('success' => $success, 'msg' => $msg));
    }
}
