<?php

class SampleModule extends Database {

    function __construct() {
        parent::__construct();
    }

    public function sample_list() {
        $params = !empty($_POST) ? $_POST : $_GET;
        $sql = 'SELECT * FROM modules Limit 5';
        echo $this->dbFwSelectAndReturnAll($sql,$params);
    }

    public function sample_edit() {
        echo '{"success": true,"msg" : "Dummy Edit berhasil.."}';
    }

    public function PUBLIC_moduleList() {
        $sql  = "SELECT * FROM modules";
        echo $this->dbFwSelectAndReturnAll($sql);
    }

    public function PUBLIC_actionList() {
        $params = !empty($_POST) ? $_POST : $_GET;
        $sql  = "SELECT * FROM actions";
        echo $this->dbFwSelectAndReturnAll($sql,$params);
    }
}
