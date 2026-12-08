<?php

class SampleUpload extends Database
{
    private $uploadDir;
    private $uploadUrl = 'upload/sample-upload/';

    function __construct()
    {
        parent::__construct();
        $this->uploadDir = dirname(dirname(dirname(__FILE__))) . DIRECTORY_SEPARATOR . 'upload' . DIRECTORY_SEPARATOR . 'sample-upload' . DIRECTORY_SEPARATOR;
        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0755, true);
        }
    }

    public function sampleupload_config()
    {
        echo json_encode(array('success' => true, 'result' => SettingsHelper::getFileUploadConfig()));
    }

    public function sampleupload_list()
    {
        $files = array();
        $items = glob($this->uploadDir . '*');

        if ($items === false) {
            $items = array();
        }

        foreach ($items as $path) {
            if (!is_file($path)) {
                continue;
            }

            $name = basename($path);
            $files[] = array(
                'name' => $name,
                'url' => $this->uploadUrl . rawurlencode($name),
                'type' => strtoupper(pathinfo($name, PATHINFO_EXTENSION)),
                'size' => filesize($path),
                'size_label' => $this->formatBytes(filesize($path)),
                'modified' => filemtime($path),
                'modified_label' => date('d-m-Y H:i', filemtime($path))
            );
        }

        usort($files, function($a, $b) {
            return $b['modified'] - $a['modified'];
        });

        echo json_encode(array('success' => true, 'result' => $files));
    }

    public function sampleupload_upload()
    {
        if (!isset($_FILES['sample_file']) || !is_array($_FILES['sample_file'])) {
            echo json_encode(array('success' => false, 'msg' => 'File upload tidak ditemukan'));
            return;
        }

        $file = $_FILES['sample_file'];
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(array('success' => false, 'msg' => $this->uploadErrorMessage($file['error'] ?? UPLOAD_ERR_NO_FILE)));
            return;
        }

        $params = isset($_POST) && count($_POST) ? $_POST : $_GET;
        $type = isset($params['upload_type']) && $params['upload_type'] === 'foto' ? 'foto' : 'file';
        $validation = SettingsHelper::validateFileUpload($file, $type);

        if (!$validation['success']) {
            echo json_encode($validation);
            return;
        }

        $originalName = $this->sanitizeFileName($file['name']);
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $baseName = pathinfo($originalName, PATHINFO_FILENAME);
        $safeName = $baseName . '-' . date('YmdHis') . '-' . substr(md5(uniqid('', true)), 0, 6) . ($extension ? '.' . $extension : '');
        $target = $this->uploadDir . $safeName;

        if (!move_uploaded_file($file['tmp_name'], $target)) {
            echo json_encode(array('success' => false, 'msg' => 'Gagal memindahkan file upload'));
            return;
        }

        echo json_encode(array(
            'success' => true,
            'msg' => 'File berhasil diupload',
            'result' => array(
                'name' => $safeName,
                'url' => $this->uploadUrl . rawurlencode($safeName),
                'size' => filesize($target),
                'size_label' => $this->formatBytes(filesize($target))
            )
        ));
    }

    public function sampleupload_delete()
    {
        $params = isset($_POST) && count($_POST) ? $_POST : $_GET;
        $name = isset($params['file_name']) ? basename($params['file_name']) : '';

        if ($name === '') {
            echo json_encode(array('success' => false, 'msg' => 'Nama file tidak ditemukan'));
            return;
        }

        $target = realpath($this->uploadDir . $name);
        $base = realpath($this->uploadDir);

        if (!$target || !$base || strpos($target, $base) !== 0 || !is_file($target)) {
            echo json_encode(array('success' => false, 'msg' => 'File tidak valid'));
            return;
        }

        if (!unlink($target)) {
            echo json_encode(array('success' => false, 'msg' => 'File gagal dihapus'));
            return;
        }

        echo json_encode(array('success' => true, 'msg' => 'File berhasil dihapus'));
    }

    private function sanitizeFileName($name)
    {
        $name = basename($name);
        $name = preg_replace('/[^a-zA-Z0-9._-]+/', '-', $name);
        $name = trim($name, '.-');
        return $name === '' ? 'sample-upload' : $name;
    }

    private function formatBytes($bytes)
    {
        $bytes = (int)$bytes;
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1048576) {
            return round($bytes / 1024, 1) . ' KB';
        }
        return round($bytes / 1048576, 1) . ' MB';
    }

    private function uploadErrorMessage($code)
    {
        $messages = array(
            UPLOAD_ERR_INI_SIZE => 'Ukuran file melebihi upload_max_filesize server',
            UPLOAD_ERR_FORM_SIZE => 'Ukuran file melebihi batas form',
            UPLOAD_ERR_PARTIAL => 'File hanya terupload sebagian',
            UPLOAD_ERR_NO_FILE => 'Belum ada file yang dipilih',
            UPLOAD_ERR_NO_TMP_DIR => 'Folder temporary upload tidak tersedia',
            UPLOAD_ERR_CANT_WRITE => 'Server gagal menulis file',
            UPLOAD_ERR_EXTENSION => 'Upload dibatalkan oleh ekstensi PHP'
        );

        return isset($messages[$code]) ? $messages[$code] : 'Upload gagal';
    }
}
