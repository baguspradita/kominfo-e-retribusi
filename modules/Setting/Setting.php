<?php

class Setting extends Database
{

    function __construct($public = null)
    {
        $params = !empty($_POST) ? $_POST : $_GET;
        $isPublic = ($public === null)
            ? (isset($params['option']) && $params['option'] === 'PUBLIC')
            : (bool)$public;

        if ($isPublic) {
            parent::__construct(true);
        } else {
            parent::__construct();
        }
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
        return ['nama_setting','nilai_setting','keterangan','Tanggal_Input','Tanggal_Updata'];
    }

    private function ensurePrimaryKeyAvailable($data)
    {
        $primaryKey = 'nama_setting';
        if (!isset($data[$primaryKey]) || trim((string)$data[$primaryKey]) === '') {
            echo json_encode(['success' => false, 'msg' => 'Primary key wajib diisi']);
            exit;
        }

        $sql = 'SELECT COUNT(*) FROM settings WHERE nama_setting=:nama_setting';
        $exists = (int)$this->dbDataGetValue($sql, [$primaryKey => $data[$primaryKey]]);
        if ($exists > 0) {
            echo json_encode(['success' => false, 'msg' => 'Primary key ' . $data[$primaryKey] . ' sudah digunakan']);
            exit;
        }
    }

    private function buildSqlSearchingCriteria($keywords, $findField, &$params)
    {
        $arrayKata = explode(' ', strtolower($keywords));
        $queryCriteria = [];
        $i = 0;
        foreach ($arrayKata as $hasil) {
            $hasil = trim($hasil);
            if ($hasil === '') {
                continue;
            }
            $criteria = [];
            foreach ($findField as $fieldName) {
                $paramName = ':search_' . $i++;
                $criteria[] = "LOWER($fieldName) LIKE $paramName";
                $params[$paramName] = '%' . $hasil . '%';
            }
            if (!empty($criteria)) {
                $queryCriteria[] = '(' . implode(' OR ', $criteria) . ')';
            }
        }
        return implode(' AND ', $queryCriteria);
    }

    public function admin_list($return = false)
    {
        $params = isset($_POST) && count($_POST) ? $_POST : $_GET;
        $sqlParams = [];
        $sql = 'SELECT * FROM settings';
        if (isset($params['search']['value']) && trim($params['search']['value']) !== '') {
            $findField = $this->findField();
            $criteria = $this->buildSqlSearchingCriteria($params['search']['value'], $findField, $sqlParams);
            if ($criteria !== '') {
                $sql .= ' WHERE ' . $criteria;
            }
        }
        
        if (isset($params['start'])) {
            $start = (int)$params['start'];
            $limit = (int)$params['length'];
            if ($limit === -1) {
                $limit = 100000;
            }
            $sql .= " LIMIT $start,$limit ";
        }

        $arrayData = $this->dbDataSelectAndReturnAll($sql, $sqlParams, true);
        if ($return) {
            return $arrayData;
        }
        $countData = $this->dbDataGetValue('SELECT count(*) FROM settings');
        $array = array();
        $array['recordsTotal'] = $countData;
        $array['recordsFiltered'] = $countData;
        $array['draw'] = isset($params['draw']) ? (int)$params['draw'] : 1;
        $array['data'] = (array)$arrayData;
        echo json_encode($array);
    }

    public function admin_listPrint($return = false)
    {
        $data = $this->admin_list(true);
        if ($return) {
            return $data;
        }
        echo json_encode(['success' => true, 'result' => $data]);
    }

    public function admin_add()
    {
        $params = isset($_POST) && count($_POST) ? $_POST : $_GET;
        
        $this->ensurePrimaryKeyAvailable($params['data']);
        $sql = "INSERT INTO settings (nama_setting,nilai_setting,keterangan,Tanggal_Input,Tanggal_Updata) VALUES (:nama_setting,:nilai_setting,:keterangan,:Tanggal_Input,:Tanggal_Updata)";
        echo $this->dbDataExecute($sql, $params['data']);
    }

    public function admin_update()
    {
        $params = isset($_POST) && count($_POST) ? $_POST : $_GET;
        $sql = "UPDATE settings SET nilai_setting=:nilai_setting,keterangan=:keterangan,Tanggal_Input=:Tanggal_Input,Tanggal_Updata=:Tanggal_Updata WHERE nama_setting=:nama_setting";
        
        echo $this->dbDataExecute($sql, $params['data']);
    }

    public function admin_delete()
    {
        $params = isset($_POST) && count($_POST) ? $_POST : $_GET;
        $sql = "DELETE FROM settings WHERE nama_setting=:nama_setting";
        
        echo $this->dbDataExecute($sql, $params['data']);
    }

    public function admin_pdf()
    {
        $data['value'] = $this->admin_list(true);
        $data['judul'] = "Export data pdf";

        $pdf = $this->createHtml2Pdf(null, $data, 'tpl_pdf.html');
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor('System Admin');
        $pdf->SetTitle('Export PDF');
        $pdf->SetSubject('Export PDF');
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);
        $pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_RIGHT, PDF_MARGIN_TOP);
        $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
        $pdf->SetFooterMargin(PDF_MARGIN_FOOTER);
        $pdf->SetAutoPageBreak(true, PDF_MARGIN_BOTTOM);
        $pdf->AddPage();
        $pdf->writeHTML($pdf->content, true, 0, true, 0);
        $pdf->Output('export_pdf_file.pdf', 'D');
    }


}
