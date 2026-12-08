<?php
// MDRertibusi — Fase 4A: modul CRUD retribusi (port dari eRetribusi)
// Pola standar: extends Database, method {option}_{action}, prepared statement, JSON {"success","msg","result"}
// Tabel md_retribusi dibuat via migrasi 2026_09_03_md_retribusi_table_module.sql
// id tanpa auto_increment (konsisten gaya §11); isi manual MAX+1

class MDRertibusi extends Database
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * List data retribusi untuk jsGrid (data_list action)
     * GET/POST parameter: pageIndex, pageSize, search (opsional)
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
            $where = ' WHERE (retribusi LIKE :search)';
            $bind['search'] = "%{$search}%";
        }

        // Total count untuk paging
        $sqlCount = "SELECT COUNT(*) FROM md_retribusi {$where}";
        $total = (int)$this->dbFwGetValue($sqlCount, $bind);

        // Data dengan pagination
        $offset = $pageIndex * $pageSize;
        $sql = "SELECT id, retribusi
                FROM md_retribusi {$where}
                ORDER BY id
                LIMIT :limit OFFSET :offset";
        $bind['limit'] = $pageSize;
        $bind['offset'] = $offset;

        $rows = $this->dbFwSelectAndReturnAll($sql, $bind, true);

        // Format response untuk jsGrid: { data: [...], itemsCount: N }
        $result = [
            'data' => $rows ?: [],
            'itemsCount' => $total
        ];
        echo json_encode(['success' => true, 'msg' => 'OK', 'result' => $result]);
    }

    /**
     * Save data retribusi (save_data action) - INSERT flag=1 / UPDATE flag=0
     * Tabel md_retribusi TIDAK punya auto_increment (tidak ada PK/auto).
     * Saat INSERT, id harus diisi eksplisit: SELECT COALESCE(MAX(id),0)+1 FROM md_retribusi
     */
    public function save_data()
    {
        $params = !empty($_POST) ? $_POST : $_GET;

        $flag = $params['flag'] ?? '';

        if ($flag === '1') {
            // INSERT: generate id manual (MAX+1) karena tidak ada auto_increment
            // id manual sesuai struktur §11.1 yang tidak memakai auto_increment
            $nextId = (int)$this->dbFwGetValue("SELECT COALESCE(MAX(id),0)+1 FROM md_retribusi");
            $params['id'] = $nextId;

            $sql = "INSERT INTO md_retribusi (id, retribusi)
                    VALUES (:id, :retribusi)";

            if ($this->dbFwExecute($sql, $params)) {
                $result = ['id' => $nextId];
                echo json_encode(['success' => true, 'msg' => 'Data Berhasil Disimpan', 'result' => $result]);
            } else {
                echo json_encode(['success' => false, 'msg' => 'Gagal menyimpan data']);
            }
        } elseif ($flag === '0') {
            // UPDATE
            $sql = "UPDATE md_retribusi SET retribusi=:retribusi
                    WHERE id=:id";

            if ($this->dbFwExecute($sql, $params)) {
                echo json_encode(['success' => true, 'msg' => 'Data Berhasil Diperbarui']);
            } else {
                echo json_encode(['success' => false, 'msg' => 'Gagal memperbarui data']);
            }
        } else {
            echo json_encode(['success' => false, 'msg' => 'Flag tidak valid']);
        }
    }

    /**
     * Delete data retribusi (delete_data action)
     */
    public function delete_data()
    {
        $param = !empty($_POST) ? $_POST : $_GET;
        $params = $param['data'] ?? $param;

        $sql = "DELETE FROM md_retribusi WHERE id=:id";

        if ($this->dbFwExecute($sql, $params)) {
            echo json_encode(['success' => true, 'msg' => 'Data Berhasil Dihapus']);
        } else {
            echo json_encode(['success' => false, 'msg' => 'Gagal menghapus data']);
        }
    }
}