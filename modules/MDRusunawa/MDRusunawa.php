<?php
// MDRusunawa — Fase 4A: modul CRUD rusunawa (port dari eRetribusi)
// Pola standar: extends Database, method {option}_{action}, prepared statement, JSON {"success","msg","result"}

class MDRusunawa extends Database
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * List data rusunawa untuk jsGrid (data_list action)
     * GET/POST parameter: pageIndex, pageSize, search (opsional)
     */
    public function data_list()
    {
        $params = !empty($_POST) ? $_POST : $_GET;

        $pageIndex = isset($params['pageIndex']) ? max(1, (int)$params['pageIndex']) : 1;
        $pageSize  = isset($params['pageSize']) ? (int)$params['pageSize'] : 20;
        $search    = isset($params['search']) ? trim($params['search']) : '';

        $bind = [];
        $where = '';
        if ($search !== '') {
            $where = ' WHERE (koderusun LIKE :search1 OR rusunawa LIKE :search2 OR alamat LIKE :search3)';
            $searchVal = "%{$search}%";
            $bind['search1'] = $searchVal;
            $bind['search2'] = $searchVal;
            $bind['search3'] = $searchVal;
        }

        // Total count untuk paging
        $sqlCount = "SELECT COUNT(*) FROM rusunawa {$where}";
        $total = (int)$this->dbFwGetValue($sqlCount, $bind);

        // Data dengan pagination
        $offset = ($pageIndex - 1) * $pageSize;
        $sql = "SELECT id_rusunawa, koderusun, rusunawa, alamat
                FROM rusunawa {$where}
                ORDER BY id_rusunawa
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
     * Save data rusunawa (save_data action) - INSERT flag=1 / UPDATE flag=0
     * Tabel rusunawa TIDAK punya auto_increment (tidak ada PK/auto).
     * Saat INSERT, id_rusunawa harus diisi eksplisit: SELECT COALESCE(MAX(id_rusunawa),0)+1 FROM rusunawa
     */
    public function save_data()
    {
        $params = !empty($_POST) ? $_POST : $_GET;

        $flag = $params['flag'] ?? '';

        if ($flag === '1') {
            // INSERT: generate id_rusunawa manual (MAX+1) karena tidak ada auto_increment
            // id manual sesuai struktur §11.1 yang tidak memakai auto_increment
            $nextId = (int)$this->dbFwGetValue("SELECT COALESCE(MAX(id_rusunawa),0)+1 FROM rusunawa");
            $params['id_rusunawa'] = $nextId;

            $sql = "INSERT INTO rusunawa (id_rusunawa, koderusun, rusunawa, alamat)
                    VALUES (:id_rusunawa, :koderusun, :rusunawa, :alamat)";

            if ($this->dbFwExecute($sql, $params)) {
                $result = ['id_rusunawa' => $nextId];
                echo json_encode(['success' => true, 'msg' => 'Data Berhasil Disimpan', 'result' => $result]);
            } else {
                echo json_encode(['success' => false, 'msg' => 'Gagal menyimpan data']);
            }
        } elseif ($flag === '0') {
            // UPDATE
            $sql = "UPDATE rusunawa SET koderusun=:koderusun, rusunawa=:rusunawa, alamat=:alamat
                    WHERE id_rusunawa=:id_rusunawa";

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
     * Delete data rusunawa (delete_data action)
     */
    public function delete_data()
    {
        $param = !empty($_POST) ? $_POST : $_GET;
        $params = $param['data'] ?? $param;

        $sql = "DELETE FROM rusunawa WHERE id_rusunawa=:id_rusunawa";

        if ($this->dbFwExecute($sql, $params)) {
            echo json_encode(['success' => true, 'msg' => 'Data Berhasil Dihapus']);
        } else {
            echo json_encode(['success' => false, 'msg' => 'Gagal menghapus data']);
        }
    }

    /**
     * Public action untuk dropdown/referensi modul lain (tanpa auth module)
     */
    public function PUBLIC_data_list()
    {
        $this->data_list();
    }
}