<?php
// RetribusiImport — Fase 4C: modul import retribusi umum dari Excel
// Pola standar: extends Database, method data_list, upload_file, read_excel, export_excel
// prepared statement, JSON {"success","msg","result"}

class RetribusiImport extends Database
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * data_list action (option=data, action=list)
     * Paging + search (NAMA, KODETAGIHANBANK) dari RETRIBUSI_UMUM (dbData)
     * Response format jsGrid: {"success":true,"msg":"OK","result":{"data":[...],"itemsCount":N}}
     */
    public function data_list()
    {
        $params = !empty($_POST) ? $_POST : $_GET;

        $pageIndex = isset($params['pageIndex']) ? (int)$params['pageIndex'] : 0;
        $pageSize  = isset($params['pageSize']) ? (int)$params['pageSize'] : 20;
        $search    = isset($params['search']) ? trim($params['search']) : '';

        $bind = [];
        $where = '';
        if ($search !== '') {
            $where = ' WHERE (NAMA LIKE :search OR KODETAGIHANBANK LIKE :search)';
            $bind['search'] = "%{$search}%";
        }

        // Total count untuk paging
        $sqlCount = "SELECT COUNT(*) FROM RETRIBUSI_UMUM {$where}";
        $total = (int)$this->dbDataGetValue($sqlCount, $bind);

        // Data dengan pagination
        $offset = $pageIndex * $pageSize;
        $sql = "SELECT NAMA, TEMPAT, KODETAGIHANBANK, TAHUNTAGIHAN, BULANTAGIHAN, TAGIHAN, STATUS_PEMBAYARAN, TGL_JATUH_TEMPO
                FROM RETRIBUSI_UMUM {$where}
                ORDER BY KODETAGIHANBANK
                LIMIT :limit OFFSET :offset";
        $bind['limit'] = $pageSize;
        $bind['offset'] = $offset;

        $rows = $this->dbDataSelectAndReturnAll($sql, $bind, true);

        // Format response untuk jsGrid: { data: [...], itemsCount: N }
        $result = [
            'data' => $rows ?: [],
            'itemsCount' => $total
        ];
        echo json_encode(['success' => true, 'msg' => 'OK', 'result' => $result]);
    }

    /**
     * upload_file action (option=upload, action=file)
     * Terima $_FILES['file'] (Excel .xlsx), simpan ke folder Template/ dengan nama unik
     * Guard ekstensi (.xlsx/.xls) & max 5MB
     * Panggil read_excel helper
     */
    public function upload_file()
    {
        $maxSize = 5 * 1024 * 1024; // 5MB
        $allowedExt = ['xlsx', 'xls'];

        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            $errCode = $_FILES['file']['error'] ?? -1;
            $messages = [
                UPLOAD_ERR_INI_SIZE => 'File melebihi batas ukuran server (php.ini)',
                UPLOAD_ERR_FORM_SIZE => 'File melebihi batas ukuran form (MAX_FILE_SIZE)',
                UPLOAD_ERR_PARTIAL => 'Upload file tidak lengkap',
                UPLOAD_ERR_NO_FILE => 'Tidak ada file yang diupload',
                UPLOAD_ERR_NO_TMP_DIR => 'Folder temporary tidak ditemukan',
                UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file ke disk',
                UPLOAD_ERR_EXTENSION => 'Upload dihentikan oleh ekstensi PHP',
            ];
            echo json_encode([
                'success' => false,
                'msg' => 'Upload gagal: ' . ($messages[$errCode] ?? "Kode error: $errCode")
            ]);
            return;
        }

        $file = $_FILES['file'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowedExt)) {
            echo json_encode([
                'success' => false,
                'msg' => 'Ekstensi file tidak diizinkan. Hanya .xlsx dan .xls yang diperbolehkan.'
            ]);
            return;
        }

        if ($file['size'] > $maxSize) {
            echo json_encode([
                'success' => false,
                'msg' => 'Ukuran file terlalu besar. Maksimal 5MB.'
            ]);
            return;
        }

        $modulePath = $this->getModulePath();
        $uploadDir = $modulePath . '/Template/';
        $uploadDir = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $uploadDir);

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        if (!is_writable($uploadDir)) {
            echo json_encode([
                'success' => false,
                'msg' => 'Folder upload tidak writable: ' . $uploadDir
            ]);
            return;
        }

        $safeName = preg_replace('/[^a-zA-Z0-9_\-.]/', '_', $file['name']);
        $uniqueName = date('YmdHis') . '-' . $safeName;
        $destPath = $uploadDir . $uniqueName;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            echo json_encode([
                'success' => false,
                'msg' => 'Gagal memindahkan file ke folder upload.'
            ]);
            return;
        }

        // Panggil helper read_excel
        $result = $this->read_excel($uniqueName);

        // Hapus file setelah diproses (optional, tapi lebih bersih)
        @unlink($destPath);

        echo json_encode($result);
    }

    /**
     * Helper: baca Excel dan INSERT ke RETRIBUSI_UMUM
     * Baris data mulai baris 5 (kolom B=NAMA, C=TEMPAT, D=KODETAGIHANBANK, E=TAHUNTAGIHAN, F=BULANTAGIHAN, G=TAGIHAN)
     * Skip baris dengan KODETAGIHANBANK kosong
     * Prepared statement WAJIB
     * Return ringkasan: total dibaca, inserted, skipped
     */
    protected function read_excel($fileName)
    {
        $modulePath = $this->getModulePath();
        $filePath = $modulePath . '/Template/' . $fileName;
        $filePath = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $filePath);

        if (!file_exists($filePath)) {
            return [
                'success' => false,
                'msg' => 'File tidak ditemukan: ' . $fileName,
                'result' => ['read' => 0, 'inserted' => 0, 'skipped' => 0]
            ];
        }

        try {
            require_once 'C:/xampp/htdocs/magang2/basefw/lib/phpexcel/PHPExcel.php';
            require_once 'C:/xampp/htdocs/magang2/basefw/lib/phpexcel/PHPExcel/IOFactory.php';

            $objReader = PHPExcel_IOFactory::createReader('Excel2007');
            $objPHPExcel = $objReader->load($filePath);
            $sheet = $objPHPExcel->getActiveSheet();
            $highestRow = $sheet->getHighestRow();

            $inserted = 0;
            $skipped = 0;
            $read = 0;

            // Data mulai baris 5 sesuai sumber
            for ($row = 5; $row <= $highestRow; $row++) {
                $kodeTagihanBank = trim($sheet->getCell('D' . $row)->getValue());

                // Skip jika KODETAGIHANBANK kosong
                if ($kodeTagihanBank === '' || $kodeTagihanBank === null) {
                    $skipped++;
                    continue;
                }

                $read++;

                $nama = trim($sheet->getCell('B' . $row)->getValue());
                $tempat = trim($sheet->getCell('C' . $row)->getValue());
                $tahunTagihan = trim($sheet->getCell('E' . $row)->getValue());
                $bulanTagihan = trim($sheet->getCell('F' . $row)->getValue());
                $tagihan = $sheet->getCell('G' . $row)->getValue();

                // Validasi minimal
                if ($nama === '' || $tahunTagihan === '' || $bulanTagihan === '') {
                    $skipped++;
                    continue;
                }

                // Tanggal jatuh tempo: gunakan hari ini (MySQL date format)
                $tglJatuhTempo = date('Y-m-d');

                $sql = "INSERT INTO RETRIBUSI_UMUM (NAMA, TEMPAT, KODETAGIHANBANK, TAHUNTAGIHAN, BULANTAGIHAN, TAGIHAN, STATUS_PEMBAYARAN, TGL_JATUH_TEMPO)
                        VALUES (:nama, :tempat, :kode, :tahun, :bulan, :tagihan, 0, :tgl)";

                $bind = [
                    'nama' => $nama,
                    'tempat' => $tempat,
                    'kode' => $kodeTagihanBank,
                    'tahun' => $tahunTagihan,
                    'bulan' => $bulanTagihan,
                    'tagihan' => $tagihan,
                    'tgl' => $tglJatuhTempo
                ];

                if ($this->dbDataExecute($sql, $bind)) {
                    $inserted++;
                } else {
                    $skipped++;
                }
            }

            $objPHPExcel->disconnectWorksheets();
            unset($objPHPExcel);

            $msg = "Import selesai: {$inserted} baris diinsert, {$skipped} diskip (total dibaca: {$read})";
            return [
                'success' => true,
                'msg' => $msg,
                'result' => [
                    'read' => $read,
                    'inserted' => $inserted,
                    'skipped' => $skipped
                ]
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'msg' => 'Error membaca Excel: ' . $e->getMessage(),
                'result' => ['read' => 0, 'inserted' => 0, 'skipped' => 0]
            ];
        }
    }

    /**
     * export_excel action (option=export, action=excel)
     * Export RETRIBUSI_UMUM ke Excel menggunakan Template.xlsx
     * Mapping kolom: B=NAMA, C=TEMPAT, D=KODETAGIHANBANK, E=TAHUNTAGIHAN, F=BULANTAGIHAN, G=TAGIHAN, H=STATUS_PEMBAYARAN, I=TGL_JATUH_TEMPO
     * Mulai row 6 (seperti pola PembayaranBulanPasar)
     */
    public function export_excel()
    {
        $params = !empty($_POST) ? $_POST : $_GET;

        // Ambil data via data_list internal (array=true)
        $data = $this->data_list(true);

        $xlsExp = $this->createExcelExport('RetribusiImport', 'Template.xlsx');
        $total = count($data);

        if ($total > 0) {
            $rowStart = 6;
            for ($i = 0; $i < $total; $i++) {
                $row = $data[$i];
                $xlsExp->sheet->insertNewRowBefore($rowStart);

                // Mapping kolom sesuai RETRIBUSI_UMUM
                // Template.xlsx kolom: A=No, B=NAMA, C=TEMPAT, D=KODETAGIHANBANK, E=TAHUNTAGIHAN, F=BULANTAGIHAN, G=TAGIHAN, H=STATUS_PEMBAYARAN, I=TGL_JATUH_TEMPO
                $xlsExp->sheet->setCellValue("A{$rowStart}", $i + 1);
                $xlsExp->sheet->setCellValue("B{$rowStart}", $row->NAMA ?? '');
                $xlsExp->sheet->setCellValue("C{$rowStart}", $row->TEMPAT ?? '');
                $xlsExp->sheet->setCellValue("D{$rowStart}", $row->KODETAGIHANBANK ?? '');
                $xlsExp->sheet->setCellValue("E{$rowStart}", $row->TAHUNTAGIHAN ?? '');
                $xlsExp->sheet->setCellValue("F{$rowStart}", $row->BULANTAGIHAN ?? '');
                $xlsExp->sheet->setCellValue("G{$rowStart}", $row->TAGIHAN ?? 0);
                $xlsExp->sheet->setCellValue("H{$rowStart}", $row->STATUS_PEMBAYARAN ?? 0);

                // Format tanggal
                $tglJatuhTempo = $row->TGL_JATUH_TEMPO ?? '';
                if ($tglJatuhTempo) {
                    $xlsExp->sheet->setCellValue("I{$rowStart}", $tglJatuhTempo);
                    $xlsExp->sheet->getStyle("I{$rowStart}")->getNumberFormat()->setFormatCode('YYYY-MM-DD');
                }

                $rowStart++;
            }

            echo $xlsExp->saveReport('Retribusi_Umum_Export_', false);
        } else {
            echo '{"success":false,"msg":"Tidak ada data untuk diexport"}';
        }
    }
}