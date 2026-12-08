<?php

class CodeModule extends Database {

    function __construct() {
        parent::__construct();
    }

    public function module_list() {
        $params = !empty($_POST) ? $_POST : $_GET;
        $sql = 'SELECT * FROM modules Limit 40';
        echo $this->dbFwSelectAndReturnAll($sql, $params);
    }

    public function action_list() {
        $params = !empty($_POST) ? $_POST : $_GET;
        $sql = 'SELECT * FROM actions WHERE module_id=:par1';
        echo $this->dbFwSelectAndReturnAll($sql, $params);
    }
    public function insert_module() {
        $params = !empty($_POST) ? $_POST : $_GET;
        if($params["data"]["onmenu"]=="true"){
            $params["data"]["onmenu"]=1;
        }
        if($params["data"]["active"]=="true"){
            $params["data"]["active"]=1;
        }
        $sql = "INSERT INTO modules(module_id,module,name,description,menu,iconcls,icon,active,onmenu) 
            VALUES(:module_id,:module,:name,:description,:menu,:iconcls,:icon,:active,:onmenu)";
        //echo $this->debugSql($sql,$params["data"]);
        //print_r($params["data"]["onmenu"]);exit();
        echo $this->dbDataExecute($sql,$params["data"]);
    }

    public function insert_action() {
        $params = !empty($_POST) ? $_POST : $_GET;
        $params["data"]["log"] = 1;
        $sql = "INSERT INTO actions(module_id,action_id,`option`,`action`,description,`log`) 
            VALUES(:module_id,:action_id,:option,:action,:description,:log)";
        //echo $this->debugSql($sql,$params["data"]);exit();
        //print_r($params["data"]["onmenu"]);exit();
        echo $this->dbDataExecute($sql,$params["data"]);
    }

    private function normalizeBool(&$data, $field) {
        $value = isset($data[$field]) ? $data[$field] : 0;
        $data[$field] = ($value === true || $value === 'true' || $value === '1' || $value === 1) ? 1 : 0;
    }

    public function module_edit() {
        $params = !empty($_POST) ? $_POST : $_GET;
        $data = isset($params['data']) ? $params['data'] : array();
        $this->normalizeBool($data, 'active');
        $this->normalizeBool($data, 'onmenu');

        if (empty($data['module_id'])) {
            echo json_encode(array('success' => false, 'msg' => 'module_id wajib diisi'));
            return;
        }

        $sql = "UPDATE modules SET
                    module=:module,
                    name=:name,
                    description=:description,
                    menu=:menu,
                    iconcls=:iconcls,
                    icon=:icon,
                    active=:active,
                    onmenu=:onmenu
                WHERE module_id=:module_id";
        echo $this->dbFwExecute($sql, $data, 'Module berhasil diupdate', 'Module gagal diupdate');
    }

    public function action_edit() {
        $params = !empty($_POST) ? $_POST : $_GET;
        $data = isset($params['data']) ? $params['data'] : array();
        $this->normalizeBool($data, 'log');

        if (empty($data['module_id']) || empty($data['action_id'])) {
            echo json_encode(array('success' => false, 'msg' => 'module_id dan action_id wajib diisi'));
            return;
        }

        $sql = "UPDATE actions SET
                    `option`=:option,
                    `action`=:action,
                    description=:description,
                    `log`=:log
                WHERE module_id=:module_id AND action_id=:action_id";
        echo $this->dbFwExecute($sql, $data, 'Action berhasil diupdate', 'Action gagal diupdate');
    }

    public function module_delete() {
        echo json_encode(array('success' => false, 'msg' => 'Hapus module dari CodeModule belum diaktifkan demi keamanan'));
    }

    public function action_delete() {
        echo json_encode(array('success' => false, 'msg' => 'Hapus action dari CodeModule belum diaktifkan demi keamanan'));
    }

}
