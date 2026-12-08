<?php
date_default_timezone_set('Asia/Jakarta');

class CrudGenerator extends Database
{
    function __construct()
    {
        parent::__construct();
    }

    public function generator_getModul()
    {
        $sql = "SELECT * FROM modules ORDER BY module_id";
        echo $this->dbFwSelectAndReturnAll($sql);
    }

    public function generator_getTable()
    {
        $sql = "SELECT table_name AS TABLE_NAME FROM information_schema.tables WHERE table_schema=:schema ORDER BY table_name";
        echo $this->dbDataSelectAndReturnAll($sql, array('schema' => DB_DATA_NAME));
    }

    private function get_module_info($modul)
    {
        $sql = "SELECT * FROM modules WHERE module_id=:module_id";
        return $this->dbFwSelectAndReturnAll($sql, array('module_id' => $modul), true);
    }

    private function get_table_field($tabel)
    {
        $sql = "SELECT COLUMN_NAME, COLUMN_KEY, EXTRA
                FROM INFORMATION_SCHEMA.COLUMNS
                WHERE TABLE_SCHEMA=:schema AND TABLE_NAME=:table
                ORDER BY ORDINAL_POSITION";
        return $this->dbDataSelectAndReturnAll($sql, array('schema' => DB_DATA_NAME, 'table' => $tabel), true);
    }

    private function ensureModuleDirectory($module)
    {
        $dir = 'modules/' . $module;
        if (!file_exists($dir)) {
            mkdir($dir, 0777, true);
        }
        return $dir;
    }

    private function labelFromColumn($column)
    {
        $camel = str_replace('_', '', ucwords($column, '_'));
        preg_match_all('/((?:^|[A-Z])[a-z]+)/', $camel, $matches);
        return trim(implode(' ', $matches[0])) ?: $column;
    }

    private function hasField($tableField, $fieldName)
    {
        foreach ($tableField as $field) {
            if (strtolower($field->COLUMN_NAME) === strtolower($fieldName)) {
                return true;
            }
        }
        return false;
    }

    private function getKeyInfo($tableField)
    {
        $hasStandardId = false;
        $primaryKey = '';
        foreach ($tableField as $field) {
            $column = $field->COLUMN_NAME;
            if (strtolower($column) === 'id') {
                $hasStandardId = true;
                $primaryKey = $column;
                break;
            }
            if ($primaryKey === '' && strtoupper($field->COLUMN_KEY ?? '') === 'PRI') {
                $primaryKey = $column;
            }
        }

        if ($primaryKey === '' && !empty($tableField)) {
            $primaryKey = $tableField[0]->COLUMN_NAME;
        }

        return array(
            'primary_key' => $primaryKey,
            'has_standard_id' => $hasStandardId,
            'manual_primary_key' => !$hasStandardId,
        );
    }

    private function generate_html($modulInfo, $tableField, $keyInfo, $withUnitScope = false)
    {
        $html = file_get_contents('modules/CrudGenerator/template/template.html');
        $html = str_replace('<!--judul-module-->', $modulInfo->name, $html);
        $th = '';
        $formInput = '';
        foreach ($tableField as $tabel) {
            $column = $tabel->COLUMN_NAME;
            $label = $this->labelFromColumn($column);
            $isStandardId = $keyInfo['has_standard_id'] && $column === $keyInfo['primary_key'];
            $isUnitScopeField = $withUnitScope && $column === 'id_unit_kerja';

            if ($isStandardId) {
                $formInput .= '<input type="hidden" name="' . $column . '">';
                continue;
            }

            if ($isUnitScopeField) {
                continue;
            }

            $pkAttrs = $keyInfo['manual_primary_key'] && $column === $keyInfo['primary_key']
                ? ' data-primary-key="1"'
                : '';
            $th .= '<th data-class="expand">' . $label . '</th>';
            $formInput .= '<div class="form-group">
                    <label class="form-label"><strong>' . $label . '</strong></label>
                    <div>
                        <input type="text" class="form-control" name="' . $column . '"' . $pkAttrs . '>
                    </div>
                </div>';
        }
        $html = str_replace('<!--th-tabel-->', $th, $html);
        $html = str_replace('<!--form-input-field-->', $formInput, $html);
        $dir = $this->ensureModuleDirectory($modulInfo->module);
        file_put_contents($dir . '/' . $modulInfo->module . '.html', $html);
    }

    private function generate_js($modulInfo, $tableField, $keyInfo, $withExport, $withUnitScope = false)
    {
        $js = file_get_contents('modules/CrudGenerator/template/template.js');
        $js = str_replace('SampleModule', $modulInfo->module, $js);
        $js = str_replace('/*source-url*/', $modulInfo->module, $js);
        $exportColumns = array();
        $columns = '';
        $perulanganTabelPrint = 'data2[i]={};';
        $validatorRules = '';
        $validatorMessages = '';
        foreach ($tableField as $tabel) {
            $column = $tabel->COLUMN_NAME;
            $label = $this->labelFromColumn($column);
            $isStandardId = $keyInfo['has_standard_id'] && $column === $keyInfo['primary_key'];
            if (!$isStandardId && !($withUnitScope && $column === 'id_unit_kerja')) {
                $columns .= "{ data: '" . $column . "', title: '" . addslashes($label) . "' },\n                    ";
                $exportColumns[] = "{ title: '" . addslashes($label) . "', field: '" . addslashes($column) . "' }";
                $validatorRules .= $column . ": 'required',";
                $validatorMessages .= $column . ": 'Silahkan Isi Data " . $label . "',";
            }
            $perulanganTabelPrint .= 'data2[i].' . $column . ' = resp.result[i].' . $column . ';';
        }

        $js = str_replace('/*<!--datatable-collumn-->*/', $columns, $js);
        $js = str_replace('/*datatable-export-enabled*/', $withExport ? 'true' : 'false', $js);
        $js = str_replace('/*datatable-export-columns*/', implode(',', $exportColumns), $js);
        $js = str_replace('/*perulangan-tabel-print*/', $perulanganTabelPrint, $js);
        $js = str_replace('/*untuk-nomor*/', $keyInfo['primary_key'], $js);
        $js = str_replace('/*validator-rules*/', $validatorRules, $js);
        $js = str_replace('/*validator-messages*/', $validatorMessages, $js);
        $dir = $this->ensureModuleDirectory($modulInfo->module);
        file_put_contents($dir . '/' . $modulInfo->module . '.js', $js);
    }

    private function generate_php($modulInfo, $tableField, $keyInfo, $namaTabel, $withPublicRead, $withUnitScope = false)
    {
        $php = file_get_contents('modules/CrudGenerator/template/template.php');
        $php = str_replace('namamodulclass', $modulInfo->module, $php);

        $fieldArr = array();
        $addField = array();
        $addFieldValue = array();
        $setUpdate = array();
        $primaryKey = $keyInfo['primary_key'];
        $where = $primaryKey . '=:' . $primaryKey;
        foreach ($tableField as $tabel) {
            $column = $tabel->COLUMN_NAME;
            $isStandardId = $keyInfo['has_standard_id'] && $column === $primaryKey;
            if (!$isStandardId) {
                $addField[] = $column;
                $addFieldValue[] = ':' . $column;
            }
            if (!$isStandardId && !($withUnitScope && $column === 'id_unit_kerja')) {
                $fieldArr[] = "'" . $column . "'";
            }
            if (!$isStandardId && $column !== $primaryKey && !($withUnitScope && $column === 'id_unit_kerja')) {
                $setUpdate[] = $column . '=:' . $column;
            }
        }

        $publicMethods = '';
        if ($withPublicRead) {
            $publicMethods = "
    public function PUBLIC_list()
    {
        echo json_encode(['success' => true, 'result' => $this->admin_list(true)]);
    }

    public function PUBLIC_detail()
    {
        \$params = !empty(\$_POST) ? \$_POST : \$_GET;
        \$id = \$params['id'] ?? '';
        \$sql = 'SELECT * FROM namatabel WHERE whereKondisi LIMIT 1';
        \$stmt = \$this->dbDataQuery(\$sql, [':$primaryKey' => \$id]);
        \$row = \$stmt ? \$stmt->fetch(PDO::FETCH_ASSOC) : false;
        echo json_encode(['success' => (bool)\$row, 'result' => \$row]);
    }
";
        }

        $php = str_replace('/*array-field*/', implode(',', $fieldArr), $php);
        $php = str_replace('namatabel', $namaTabel, $php);
        $php = str_replace('tablefield', implode(',', $addField), $php);
        $php = str_replace('addFieldValue', implode(',', $addFieldValue), $php);
        $php = str_replace('setUpdate', implode(',', $setUpdate), $php);
        $php = str_replace('whereKondisi', $where, $php);
        $php = str_replace('/*untuk-nomor*/', $primaryKey, $php);
        $php = str_replace('/*manual-pk-duplicate-check*/', $keyInfo['manual_primary_key'] ? "\$this->ensurePrimaryKeyAvailable(\$params['data']);" : '', $php);
        $php = str_replace('/*public-read-methods*/', $publicMethods, $php);
        $php = str_replace('/*unit-scope-list*/', $withUnitScope ? "\$sql = \$this->applyUnitScope(\$sql, \$sqlParams, 'id_unit_kerja');" : '', $php);
        $php = str_replace('/*unit-scope-count*/', $withUnitScope ? "\$countParams = [];\n        \$countSql = \$this->applyUnitScope('SELECT count(*) FROM {$namaTabel}', \$countParams, 'id_unit_kerja');\n        \$countData = \$this->dbDataGetValue(\$countSql, \$countParams);" : "\$countData = \$this->dbDataGetValue('SELECT count(*) FROM {$namaTabel}');", $php);
        $php = str_replace('/*unit-scope-add*/', $withUnitScope ? "if (!\$this->fillUnitScopeData(\$params['data'], 'id_unit_kerja')) {\n            echo json_encode(['success' => false, 'msg' => 'Unit user belum terpasang']);\n            return;\n        }" : '', $php);
        $php = str_replace('/*unit-scope-write*/', $withUnitScope ? "\$sql = \$this->applyUnitScope(\$sql, \$params['data'], 'id_unit_kerja');" : '', $php);
        $dir = $this->ensureModuleDirectory($modulInfo->module);
        file_put_contents($dir . '/' . $modulInfo->module . '.php', $php);
    }

    private function generate_tpl_print($modulInfo, $tableField)
    {
        $tpl = file_get_contents('modules/CrudGenerator/template/tpl-print.html');
        $thead = '';
        $record = '';
        foreach ($tableField as $tabel) {
            $thead .= '<th>' . $tabel->COLUMN_NAME . '</th>';
            $record .= '<td>{{' . $tabel->COLUMN_NAME . '}}</td>';
        }
        $tpl = str_replace('<!--thead-tabel-->', $thead, $tpl);
        $tpl = str_replace('<!--mustache-record-->', $record, $tpl);

        $dir = $this->ensureModuleDirectory($modulInfo->module) . '/template';
        if (!file_exists($dir)) {
            mkdir($dir, 0777, true);
        }
        file_put_contents($dir . '/tpl_pdf.html', $tpl);
    }

    private function register_generated_actions($modulInfo)
    {
        $actions = array(
            array('admin_list', 'admin', 'list', 'Daftar data'),
            array('admin_listPrint', 'admin', 'listPrint', 'Daftar data untuk print'),
            array('admin_add', 'admin', 'add', 'Tambah data'),
            array('admin_update', 'admin', 'update', 'Update data'),
            array('admin_delete', 'admin', 'delete', 'Hapus data'),
            array('admin_pdf', 'admin', 'pdf', 'Export PDF'),
        );

        $sqlAction = "INSERT INTO actions (module_id, action_id, `option`, `action`, description, log)
                      VALUES (:module_id, :action_id, :option_name, :action_name, :description, :log)
                      ON DUPLICATE KEY UPDATE `option`=VALUES(`option`), `action`=VALUES(`action`), description=VALUES(description), log=VALUES(log)";
        $stmtAction = $this->dbFw->prepare($sqlAction);

        $sqlGroup = "INSERT INTO group_has_actions (group_id, module_id, action_id)
                     SELECT 'admin', :module_id, :action_id
                     WHERE NOT EXISTS (
                        SELECT 1 FROM group_has_actions
                        WHERE group_id='admin' AND module_id=:module_id_check AND action_id=:action_id_check
                     )";
        $stmtGroup = $this->dbFw->prepare($sqlGroup);

        foreach ($actions as $action) {
            $stmtAction->execute(array(
                ':module_id' => $modulInfo->module_id,
                ':action_id' => $action[0],
                ':option_name' => $action[1],
                ':action_name' => $action[2],
                ':description' => $action[3],
                ':log' => 1,
            ));
            $stmtGroup->execute(array(
                ':module_id' => $modulInfo->module_id,
                ':action_id' => $action[0],
                ':module_id_check' => $modulInfo->module_id,
                ':action_id_check' => $action[0],
            ));
        }

        $sqlModule = "INSERT INTO group_has_modules (group_id, module_id)
                      SELECT 'admin', :module_id
                      WHERE NOT EXISTS (SELECT 1 FROM group_has_modules WHERE group_id='admin' AND module_id=:module_id_check)";
        $stmtModule = $this->dbFw->prepare($sqlModule);
        $stmtModule->execute(array(':module_id' => $modulInfo->module_id, ':module_id_check' => $modulInfo->module_id));
    }

    public function generator_generate()
    {
        $params = !empty($_POST) ? $_POST : $_GET;
        $data = $params['data'] ?? array();
        $moduleId = $data['modul'] ?? '';
        $table = $data['tabel'] ?? '';
        $withPublicRead = !empty($data['public_read']);
        $withExport = !empty($data['export_data']);
        $withUnitScope = !empty($data['unit_scope']);

        if ($moduleId === '' || $table === '') {
            echo json_encode(array('success' => false, 'msg' => 'Modul dan tabel wajib dipilih'));
            return;
        }

        $moduleInfo = $this->get_module_info($moduleId);
        if (empty($moduleInfo)) {
            echo json_encode(array('success' => false, 'msg' => 'Data modul tidak ditemukan'));
            return;
        }
        $tableField = $this->get_table_field($table);
        if (empty($tableField)) {
            echo json_encode(array('success' => false, 'msg' => 'Field tabel tidak ditemukan'));
            return;
        }
        if ($withUnitScope && !$this->hasField($tableField, 'id_unit_kerja')) {
            echo json_encode(array('success' => false, 'msg' => 'Unit Scope membutuhkan kolom id_unit_kerja pada tabel'));
            return;
        }

        $keyInfo = $this->getKeyInfo($tableField);

        $this->generate_html($moduleInfo[0], $tableField, $keyInfo, $withUnitScope);
        $this->generate_js($moduleInfo[0], $tableField, $keyInfo, $withExport, $withUnitScope);
        $this->generate_php($moduleInfo[0], $tableField, $keyInfo, $table, $withPublicRead, $withUnitScope);
        $this->generate_tpl_print($moduleInfo[0], $tableField);
        $this->register_generated_actions($moduleInfo[0]);

        echo json_encode(array('success' => true, 'msg' => 'Module berhasil digenerate dengan action admin/private'));
    }
}
