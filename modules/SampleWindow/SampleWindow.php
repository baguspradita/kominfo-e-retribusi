<?php

class SampleWindow extends Database {

    function __construct() {
        parent::__construct();
    }

    function PUBLIC_sample() {
        $params = !empty($_POST) ? $_POST : $_GET;
        $sql = 'SELECT * FROM modules Limit 5';
        echo $this->dbFwSelectAndReturnAll($sql,$params);
    }

}
