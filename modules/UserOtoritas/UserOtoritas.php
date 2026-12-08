<?php

class UserOtoritas extends Database
{

    private $active_user_id = null;

    function __construct()
    {
        parent::__construct();
    }

    function isAllowedAction($iduser, $idgroup, $moduleid, $actionid)
    {
        $ret = 0;
        if ($actionid === '0') {
            $sql = "SELECT 1 allowed FROM group_has_modules ga
                   WHERE ga.group_id=:group_id and ga.module_id=:module_id
                   union
                   SELECT 1 allowed FROM user_has_modules ua
                   WHERE ua.user_id=:user_id and ua.module_id=:module_id_2 ";
            $stmt = $this->dbFw->prepare($sql);
            $stmt->execute(array(
                ':group_id' => $idgroup,
                ':module_id' => $moduleid,
                ':user_id' => $iduser,
                ':module_id_2' => $moduleid,
            ));
            $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $ret = count($result);
        } else {
            $sql = "SELECT 1 allowed FROM group_has_actions ga
                   WHERE ga.group_id=:group_id and ga.module_id=:module_id and ga.action_id=:action_id
                   union
                   SELECT 1 allowed FROM user_has_actions ua
                   WHERE ua.user_id=:user_id and ua.module_id=:module_id_2 and ua.action_id=:action_id_2 ";

            $stmt = $this->dbFw->prepare($sql);
            $stmt->execute(array(
                ':group_id' => $idgroup,
                ':module_id' => $moduleid,
                ':action_id' => $actionid,
                ':user_id' => $iduser,
                ':module_id_2' => $moduleid,
                ':action_id_2' => $actionid,
            ));
            $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $ret = count($result);
        }
        //echo $sql;
        return $ret;
    }

    function userotoritas_list()
    {
        $params = !empty($_POST) ? $_POST : $_GET;
        //$search = $_GET['query'];
        $gid = isset($params['par1']) ? $params['par1'] : '';
        $uid = isset($params['par2']) ? $params['par2'] : '';

        $developerWhere = SettingsHelper::isDeveloperModeEnabled()
            ? ""
            : "AND m.menu NOT LIKE '%;Developer/%' AND m.menu NOT LIKE 'Developer/%'";

        $sql = "SELECT m.module_id, m.module, m.name, m.description, m.menu,
					m.iconcls, m.icon, ifnull(a.action_id, '0') action_id,
					ifnull(a.OPTION, 'module') `option`, ifnull(a.action, 'view') action,
					ifnull(a.description, 'Otoritas untuk akses membuka module') action_desc
				FROM modules m
				LEFT JOIN actions a ON (a.module_id = m.module_id)
				WHERE m.active = 1 $developerWhere ORDER BY m.menu -- module_id
				";

        //echo $sql; exit();
        $stmt = $this->dbFw->prepare($sql);
        //$stmt = $this->dbFwSelect($sql,$params);
        $stmt->execute();
        $total = $stmt->rowCount();
        $arr_hasil = array();
        $new_module = '';
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $hasil = new stdClass();
            // ambil jika uid atau gid salah satu ada isinya
            if (!empty($gid) | !empty($uid)) {
                $hasil->selected = $this->isAllowedAction($uid, $gid, $row['module_id'], $row['action_id']);
                $hasil->module_id = $row['module_id'];
                $hasil->action_id = $row['action_id'];
            } else {
                if ($new_module !== $row['module_id']) {
                    $hasil->new_module = 1;
                    $new_module = $row['module_id'];
                }
                $hasil->module_id = $row['module_id'];
                $hasil->name = $row['name'];
                $hasil->description = $row['description'];
                $hasil->menu = $row['menu'];
                $hasil->module = $row['module'];
                $hasil->iconcls = $row['iconcls'];
                $hasil->icon = $row['icon'];
                $hasil->action_id = $row['action_id'];
                $hasil->option = $row['option'];
                $hasil->action = $row['action'];
                $hasil->action_desc = $row['action_desc'];
            }
            $arr_hasil[] = $hasil;
        }

        $data = json_encode($arr_hasil);
        $result = '{"success" : true, "total":' . $total . ', "result":' . $data . '}';
        echo $result;
    }

    function userotoritas_save()
    {
        $params = !empty($_POST) ? $_POST : $_GET;
        $jsonData = file_get_contents("php://input");
        $pdata = json_decode(stripslashes($jsonData), true);
        // jika tidak ada modul actions yg di set
        if (!$pdata) {
            $tipe = isset($params['mode']) ? $params['mode'] : '';
            $id   = isset($params['mode_id']) ? $params['mode_id'] : '';
        } else {
            $tipe = isset($pdata[0]['mode']) ? $pdata[0]['mode'] : '';
            $id = isset($pdata[0]['mode_id']) ? $pdata[0]['mode_id'] : '';
        }

        if (!in_array($tipe, array('group', 'user'), true) || $id === '') {
            echo '{"success" : false,"msg":"Parameter otoritas tidak valid"}';
            return;
        }

        $actions = array();
        $modules = array();
        if ($pdata) {
            foreach ($pdata as $data) {
                if (!isset($data['mode_id'], $data['module_id'], $data['action_id'])) {
                    continue;
                }

                if ($data['mode_id'] !== $id) {
                    continue;
                }

                $moduleId = (string)$data['module_id'];
                $actionId = (string)$data['action_id'];
                if ($actionId === '0') {
                    continue;
                }

                $actions[] = array('module_id' => $moduleId, 'action_id' => $actionId);
                $modules[$moduleId] = true;
            }
        }

        try {
            $this->dbFw->beginTransaction();

            if ($tipe === 'group') {
                $stmt = $this->dbFw->prepare("DELETE FROM group_has_actions WHERE group_id=:id");
                $stmt->execute(array(':id' => $id));
                $stmt = $this->dbFw->prepare("DELETE FROM group_has_modules WHERE group_id=:id");
                $stmt->execute(array(':id' => $id));

                $stmtAction = $this->dbFw->prepare("INSERT INTO group_has_actions(group_id, module_id, action_id) VALUES (:id, :module_id, :action_id)");
                $stmtModule = $this->dbFw->prepare("INSERT INTO group_has_modules(group_id, module_id) VALUES (:id, :module_id)");
            } else {
                $stmt = $this->dbFw->prepare("DELETE FROM user_has_actions WHERE user_id=:id");
                $stmt->execute(array(':id' => $id));
                $stmt = $this->dbFw->prepare("DELETE FROM user_has_modules WHERE user_id=:id");
                $stmt->execute(array(':id' => $id));

                $stmtAction = $this->dbFw->prepare("INSERT INTO user_has_actions(user_id, module_id, action_id) VALUES (:id, :module_id, :action_id)");
                $stmtModule = $this->dbFw->prepare("INSERT INTO user_has_modules(user_id, module_id) VALUES (:id, :module_id)");
            }

            foreach ($actions as $action) {
                $stmtAction->execute(array(
                    ':id' => $id,
                    ':module_id' => $action['module_id'],
                    ':action_id' => $action['action_id'],
                ));
            }

            foreach (array_keys($modules) as $moduleId) {
                $stmtModule->execute(array(
                    ':id' => $id,
                    ':module_id' => $moduleId,
                ));
            }

            $this->dbFw->commit();
            $result = '{"success" : true,"msg":"Berhasil menyimpan data"}';
        } catch (Exception $e) {
            if ($this->dbFw->inTransaction()) {
                $this->dbFw->rollBack();
            }
            $result = '{"success" : false,"msg":"Gagal menyimpan data otoritas"}';
        }

        echo $result;
    }

    function userotoritas_del()
    {

        $params = !empty($_POST) ? $_POST : $_GET;
        $pid_placemark = $params['id_placemark'];
        $sql = " delete FROM placemark WHERE id_placemark=:id_placemark  ";
        //echo $sql; exit();
        $stmt = $this->dbFw->prepare($sql);
        $stmt->bindParam(":id_placemark", $pid_placemark, PDO::PARAM_STR);

        if ($stmt->execute()) {
            $result = '{"success" : true,"msg":"Berhasil menghapus data"}';
        } else {
            $result = '{"success" : false,"msg":"' . implode('<br>', $stmt->errorInfo()) . '"}';
        }
        echo $result;
    }

    function userotoritas_listUserGroup()
    {

        $params = !empty($_POST) ? $_POST : $_GET;
        //$idTree = $params['idtree'];
        //$idTree = 'thetree';
        $sql = "SELECT g.group_id, g.description
                FROM `groups` g
                WHERE g.active=1
                ORDER BY g.description";
        $stmt = $this->dbFw->prepare($sql);
        $stmt->execute();
        $arr_hasil = array();
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {

            $hasil = new stdClass();
            //$hasil->id= $idTree.'.'.$row['group_id'];
            $hasil->group_id = $row['group_id'];
            //$hasil->text= '<div style="white-space:normal !important;padding-left: 3.3em   !important;padding-right: 1em  !important;">'
            //			  .$row['description'].'</div>';
            $hasil->text = $row['description'];
            $hasil->qtip = $row['description'];
            $hasil->leaf = false;

            //$hasil->icon= '';
            $sql_user = "SELECT u.user_id, u.username, u.nama FROM users u
            WHERE u.active=1 and u.user_id in (
                SELECT distinct ug.user_id
                FROM group_has_users ug
                WHERE ug.group_id=:group_id)";
            $stmt_user = $this->dbFw->prepare($sql_user);
            $stmt_user->execute(array(':group_id' => $row['group_id']));
            $arr_hasil_user = array();
            while ($row_user = $stmt_user->fetch(PDO::FETCH_ASSOC)) {
                $hasil_user = new stdClass();
                //$hasil_user->id= $idTree.'.'.$row['group_id'].'.'.$row_user['user_id'];
                $hasil_user->user_id = $row_user['user_id'];
                $hasil_user->text = $row_user['user_id'] . ' [' . $row_user['nama'] . ']';
                $hasil_user->qtip = $row_user['nama'];
                $hasil_user->leaf = true;
                //$hasil_user->icon= '';
                //$hasil_user->children = array();
                $arr_hasil_user[] =    $hasil_user;
            }

            $hasil->user_count = count($arr_hasil_user);

            if (count($arr_hasil_user) > 0) {
                /* $hasil->expanded= true; */
                $hasil->expanded = false;
            } else {
                $hasil->expanded = false;
            }
            $hasil->children = $arr_hasil_user;
            $arr_hasil[] = $hasil;
        }
        $data = json_encode($arr_hasil);

        //$result = '{"success" : true,"data":' . $data . '}';

        //echo $result;

        echo $data;
    }


    function group_simpan($status)
    {
        $params = !empty($_POST) ? $_POST : $_GET;
        $pgroup_id = $params['_group_id'];
        $pdescription = $params['_group_description'];
        $pactive = $params['_group_active'];
        if ($status == 'add') {
            $sql = "INSERT into groups (group_id, description, active) values (:group_id, :description, :active)";
            $stmt = $this->dbFw->prepare($sql);
        } else if ($status == 'edit') {
            $sql = "UPDATE groups set
                description=:description,
                active=:active
                WHERE 	id=:id and  group_id=:group_id ";
            $stmt = $this->dbFw->prepare($sql);
            $pid = $params['_id'];
            $stmt->bindParam(":id", $pid, PDO::PARAM_STR);
        }
        $stmt->bindParam(":group_id", $pgroup_id, PDO::PARAM_STR);
        $stmt->bindParam(":description", $pdescription, PDO::PARAM_STR);
        $stmt->bindParam(":active", $pactive, PDO::PARAM_STR);
        if ($stmt->execute()) {
            $result = '{"success" : true,"msg":"Berhasil menyimpan data"}';
        } else {
            $result = '{"success" : false,"msg":"' . implode('<br>', $stmt->errorInfo()) . '"}';
        }
        //$result = '{"success" : true,"msg":"Berhasil menyimpan data"}';
        echo $result;
    }

    function group_del()
    {
        $params = !empty($_POST) ? $_POST : $_GET;
        $sql = " delete FROM groups WHERE id=:id  ";
        $stmt = $this->dbFw->prepare($sql);
        $stmt->bindParam(":id", $params['id'], PDO::PARAM_STR);
        if ($stmt->execute()) {
            $result = '{"success" : true,"msg":"Berhasil menghapus data"}';
        } else {
            $result = '{"success" : false,"msg":"' . implode('<br>', $stmt->errorInfo()) . '"}';
        }
        echo $result;
    }

    function group_add()
    {
        $this->group_simpan('add');
    }

    function group_edit()
    {
        $this->group_simpan('edit');
    }

    function group_list()
    {
        $params = !empty($_POST) ? $_POST : $_GET;
        $where = '';
        $bind = array();
        if (array_key_exists('query', $params) && trim($params['query']) !== '') {
            $search = '%' . strtoupper(trim($params['query'])) . '%';
            $where = "AND (upper(group_id) LIKE :search OR upper(description) LIKE :search)";
            $bind[':search'] = $search;
        }

        $stmtTotal = $this->dbFw->prepare("SELECT COUNT(*) FROM groups a WHERE 1=1 $where");
        $stmtTotal->execute($bind);
        $total = (int)$stmtTotal->fetchColumn();
        $arr_hasil = array();
        if ($total > 0) {
            $start = isset($params['start']) ? max(0, (int)$params['start']) : 0;
            $limit = isset($params['limit']) ? max(1, (int)$params['limit']) : 25;
            $sql = "SELECT a.* FROM groups a WHERE 1=1 $where LIMIT :start, :limit";
            $stmt = $this->dbFw->prepare($sql);
            foreach ($bind as $key => $value) {
                $stmt->bindValue($key, $value, PDO::PARAM_STR);
            }
            $stmt->bindValue(':start', $start, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $hasil = new stdClass();
                $hasil->id = $row['id'];
                $hasil->group_id = $row['group_id'];
                $hasil->description = $row['description'];
                $hasil->active = $row['active'];
                $arr_hasil[] = $hasil;
            }
        }
        $data = json_encode($arr_hasil);
        $result = '{"success" : true, "total":' . $total . ', "result":' . $data . '}';
        echo $result;
    }

    function group_listUser()
    {
        $params = !empty($_POST) ? $_POST : $_GET;
        $where = "";
        $bind = array();
        if (array_key_exists('query', $params) && trim($params['query']) !== '') {
            $search = '%' . strtoupper(trim($params['query'])) . '%';
            $where = "AND (upper(a.nama) LIKE :search OR upper(a.email) LIKE :search OR upper(a.user_id) LIKE :search)";
            $bind[':search'] = $search;
        }
        $pgroup_id = isset($params['group_id']) ? $params['group_id'] : '';
        $bind[':group_id'] = $pgroup_id;
        $sqlMemberWhere = "FROM users a, group_has_users b WHERE a.user_id=b.user_id and b.group_id=:group_id $where";
        $stmtTotal = $this->dbFw->prepare("SELECT COUNT(*) $sqlMemberWhere");
        $stmtTotal->execute($bind);
        $total = (int)$stmtTotal->fetchColumn();
        $arr_hasil = array();
        if ($total > 0) {
            $start = isset($params['start']) ? max(0, (int)$params['start']) : 0;
            $limit = isset($params['limit']) ? max(1, (int)$params['limit']) : 25;
            $sql = "SELECT a.* $sqlMemberWhere LIMIT :start, :limit";
            $stmt = $this->dbFw->prepare($sql);
            foreach ($bind as $key => $value) {
                $stmt->bindValue($key, $value, PDO::PARAM_STR);
            }
            $stmt->bindValue(':start', $start, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $hasil = new stdClass();
                $hasil->id = $row['id'];
                $hasil->user_id = $row['user_id'];
                $hasil->username = $row['username'];
                $hasil->nama = $row['nama'];
                $hasil->email = $row['email'];
                $hasil->active = $row['active'];
                $hasil->isadmin = $row['isadmin'];
                $arr_hasil[] = $hasil;
            }
        }
        $data = json_encode($arr_hasil);
        $result = '{"success" : true, "total":' . $total . ', "result":' . $data . '}';
        echo $result;
    }

    function group_listUserAll()
    {
        $params = !empty($_POST) ? $_POST : $_GET;
        $where = "";
        $bind = array();
        if (array_key_exists('query', $params) && trim($params['query']) !== '') {
            $search = '%' . strtoupper(trim($params['query'])) . '%';
            $where = "AND (upper(a.nama) LIKE :search OR upper(a.email) LIKE :search OR upper(a.user_id) LIKE :search)";
            $bind[':search'] = $search;
        }
        $sqlMemberWhere = "FROM users a WHERE 1=1 $where";
        $stmtTotal = $this->dbFw->prepare("SELECT COUNT(*) $sqlMemberWhere");
        $stmtTotal->execute($bind);
        $total = (int)$stmtTotal->fetchColumn();
        $arr_hasil = array();
        if ($total > 0) {
            $start = isset($params['start']) ? max(0, (int)$params['start']) : 0;
            $limit = isset($params['limit']) ? max(1, (int)$params['limit']) : 25;
            $sql = "SELECT a.* $sqlMemberWhere LIMIT :start, :limit";
            $stmt = $this->dbFw->prepare($sql);
            foreach ($bind as $key => $value) {
                $stmt->bindValue($key, $value, PDO::PARAM_STR);
            }
            $stmt->bindValue(':start', $start, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $hasil = new stdClass();
                $hasil->id = $row['id'];
                $hasil->user_id = $row['user_id'];
                $hasil->username = $row['username'];
                $hasil->nama = $row['nama'];
                $hasil->email = $row['email'];
                $hasil->active = $row['active'];
                $hasil->isadmin = $row['isadmin'];
                $arr_hasil[] = $hasil;
            }
        }
        $data = json_encode($arr_hasil);
        $result = '{"success" : true, "total":' . $total . ', "result":' . $data . '}';
        echo $result;
    }

    function group_addUser()
    {
        $params = !empty($_POST) ? $_POST : $_GET;
        $sql = " insert into group_has_users (group_id, user_id) values (:group_id, :user_id)";
        $stmt = $this->dbFw->prepare($sql);
        $stmt->bindParam(":group_id", $params['group_id'], PDO::PARAM_STR);
        $stmt->bindParam(":user_id", $params['user_id'], PDO::PARAM_STR);
        if ($stmt->execute()) {
            $result = '{"success" : true,"msg":"Berhasil menyimpan data"}';
        } else {
            $result = '{"success" : false,"msg":"' . implode('<br>', $stmt->errorInfo()) . '"}';
        }
        echo $result;
    }

    function group_delUser()
    {
        $params = !empty($_POST) ? $_POST : $_GET;
        $sql = " delete FROM group_has_users WHERE group_id=:group_id  and user_id=:user_id";
        $stmt = $this->dbFw->prepare($sql);
        $stmt->bindParam(":group_id", $params['group_id'], PDO::PARAM_STR);
        $stmt->bindParam(":user_id", $params['user_id'], PDO::PARAM_STR);
        if ($stmt->execute()) {
            $result = '{"success" : true,"msg":"Berhasil menghapus data"}';
        } else {
            $result = '{"success" : false,"msg":"' . implode('<br>', $stmt->errorInfo()) . '"}';
        }
        echo $result;
    }
}
