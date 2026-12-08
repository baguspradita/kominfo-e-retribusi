<?php
// MODUL REFERENSI FASE 3 — pola standar migrasi modul retribusi (jangan diubah; copy sebagai template Fase 4)

class RetribusiTemplate extends Database
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * List data pasar untuk jsGrid
     * GET/POST parameter: pageIndex, pageSize, search (opsional)
     */
    public function template_list()
    {
        $params = !empty($_POST) ? $_POST : $_GET;

        $pageIndex = isset($params['pageIndex']) ? (int)$params['pageIndex'] : 0;
        $pageSize  = isset($params['pageSize']) ? (int)$params['pageSize'] : 20;
        $search    = isset($params['search']) ? trim($params['search']) : '';

        $bind = [];
        $where = '';
        if ($search !== '') {
            $where = ' WHERE (kodepasar LIKE :search OR pasar LIKE :search OR alamat LIKE :search)';
            $bind['search'] = "%{$search}%";
        }

        // Total count untuk paging
        $sqlCount = "SELECT COUNT(*) FROM pasar {$where}";
        $total = (int)$this->dbFwGetValue($sqlCount, $bind);

        // Data dengan pagination
        $offset = $pageIndex * $pageSize;
        $sql = "SELECT id_pasar, kodepasar, pasar, alamat
                FROM pasar {$where}
                ORDER BY id_pasar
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
     * Detail satu pasar (untuk modal detail)
     * Parameter: id (id_pasar)
     */
    public function template_detail()
    {
        $params = !empty($_POST) ? $_POST : $_GET;
        $id = isset($params['id']) ? (int)$params['id'] : 0;

        if ($id <= 0) {
            echo json_encode(['success' => false, 'msg' => 'ID pasar tidak valid', 'result' => null]);
            return;
        }

        $sql = "SELECT id_pasar, kodepasar, pasar, alamat FROM pasar WHERE id_pasar = :id";
        $row = $this->dbFwSelectAndReturnAll($sql, ['id' => $id], true);

        if ($row) {
            echo json_encode(['success' => true, 'msg' => 'OK', 'result' => $row[0]]);
        } else {
            echo json_encode(['success' => false, 'msg' => 'Data tidak ditemukan', 'result' => null]);
        }
    }

    /**
     * Public action untuk dropdown/referensi (tanpa auth module)
     */
    public function PUBLIC_template_list()
    {
        $this->template_list();
    }
}