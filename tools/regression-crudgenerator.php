<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "Forbidden";
    exit(1);
}

try {
    require_once dirname(__DIR__) . '/lib/server/class.os.php';
    require_once dirname(__DIR__) . '/lib/server/class.database.php';
    require_once dirname(__DIR__) . '/modules/CrudGenerator/CrudGenerator.php';
} catch (Throwable $e) {
    echo 'bootstrap failed: ' . $e->getMessage() . PHP_EOL;
    exit(1);
}

$root = dirname(__DIR__);
echo 'start     CRUD generator regression' . PHP_EOL;
$moduleId = 'zz-crud-regression';
$moduleClass = 'RegressionCrud';
$table = 'zz_crud_regression';
$moduleDir = $root . DIRECTORY_SEPARATOR . 'modules' . DIRECTORY_SEPARATOR . $moduleClass;

try {
    $pdo = new PDO(DB_FW_DRIVER . ':dbname=' . DB_FW_NAME . ';host=' . DB_FW_HOST, DB_FW_USER, DB_FW_PASSWORD, array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ));
    echo 'ok        database connection' . PHP_EOL;
} catch (Throwable $e) {
    echo 'database failed: ' . $e->getMessage() . PHP_EOL;
    exit(1);
}

cleanup($pdo, $moduleId, $table, $moduleDir);
echo 'ok        initial cleanup' . PHP_EOL;

$pdo->exec("CREATE TABLE `$table` (
    kode VARCHAR(30) NOT NULL,
    nama VARCHAR(100) NOT NULL,
    id_unit_kerja INT NULL,
    PRIMARY KEY (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
echo 'ok        temporary table created' . PHP_EOL;

$stmt = $pdo->prepare("INSERT INTO modules (module_id, module, name, description, menu, iconcls, icon, active, onmenu)
    VALUES (:module_id, :module, 'Regression CRUD', 'Temporary regression module', '025;Developer/', 'test', 'test', 1, 0)");
$stmt->execute(array(':module_id' => $moduleId, ':module' => $moduleClass));
echo 'ok        temporary module registered' . PHP_EOL;

$sessionId = bin2hex(random_bytes(16));
$_COOKIE[COOKIE_KEY] = $sessionId;
$stmt = $pdo->prepare("INSERT INTO sessions (username, session_id, user_id, ip_address, user_agent, time_login, time_updated, time_logout)
    VALUES ('admin', :session_id, 'admin', '127.0.0.1', 'crud-regression', NOW(), NOW(), ADDTIME(NOW(), '0:15'))");
$stmt->execute(array(':session_id' => $sessionId));
echo 'ok        temporary session created' . PHP_EOL;
$osCheck = new Os();
echo 'ok        session bootstrap ' . ($osCheck->session_exist() ? 'valid' : 'invalid') . PHP_EOL;

$_POST = array(
    'data' => array(
        'modul' => $moduleId,
        'tabel' => $table,
        'public_read' => 1,
        'export_data' => 1,
        'unit_scope' => 1,
    ),
);
$_GET = array();

echo 'start     instantiate generator' . PHP_EOL;
$generator = new CrudGenerator();
echo 'ok        generator instantiated' . PHP_EOL;
ob_start();
$generator->generator_generate();
$raw = ob_get_clean();
echo 'ok        generator executed' . PHP_EOL;
$response = json_decode($raw, true);

$checks = array();
$checks[] = check(!empty($response['success']), 'generator_generate success');
$checks[] = check(is_file($moduleDir . DIRECTORY_SEPARATOR . $moduleClass . '.php'), 'generated PHP exists');
$checks[] = check(is_file($moduleDir . DIRECTORY_SEPARATOR . $moduleClass . '.js'), 'generated JS exists');
$checks[] = check(is_file($moduleDir . DIRECTORY_SEPARATOR . $moduleClass . '.html'), 'generated HTML exists');
$checks[] = check(is_file($moduleDir . DIRECTORY_SEPARATOR . 'template' . DIRECTORY_SEPARATOR . 'tpl_pdf.html'), 'generated print template exists');

$php = file_get_contents($moduleDir . DIRECTORY_SEPARATOR . $moduleClass . '.php');
$js = file_get_contents($moduleDir . DIRECTORY_SEPARATOR . $moduleClass . '.js');
$html = file_get_contents($moduleDir . DIRECTORY_SEPARATOR . $moduleClass . '.html');

$checks[] = check(strpos($php, 'ensurePrimaryKeyAvailable') !== false, 'manual primary key duplicate guard generated');
$checks[] = check(strpos($php, 'applyUnitScope') !== false, 'unit scope logic generated');
$checks[] = check(strpos($php, 'PUBLIC_list') !== false && strpos($php, 'PUBLIC_detail') !== false, 'public read methods generated');
$checks[] = check(strpos($js, "var enableExport = 'true' === 'true';") !== false, 'export flag generated');
$checks[] = check(strpos($html, 'data-primary-key="1"') !== false, 'manual primary key input marked');

$lintOutput = array();
$lintExit = 0;
exec('"' . PHP_BINARY . '" -l "' . $moduleDir . DIRECTORY_SEPARATOR . $moduleClass . '.php"', $lintOutput, $lintExit);
$checks[] = check($lintExit === 0, 'generated PHP syntax valid');

$failed = array_filter($checks, function ($item) {
    return !$item['ok'];
});

foreach ($checks as $item) {
    echo ($item['ok'] ? 'ok        ' : 'failed    ') . $item['name'] . PHP_EOL;
}

cleanup($pdo, $moduleId, $table, $moduleDir, $sessionId);

if (!empty($failed)) {
    echo 'Raw response: ' . $raw . PHP_EOL;
    echo implode(PHP_EOL, $lintOutput) . PHP_EOL;
    exit(1);
}

exit(0);

function check($ok, $name)
{
    return array('ok' => (bool)$ok, 'name' => $name);
}

function cleanup(PDO $pdo, $moduleId, $table, $moduleDir, $sessionId = '')
{
    if ($sessionId !== '') {
        $stmt = $pdo->prepare("DELETE FROM sessions WHERE session_id=:session_id");
        $stmt->execute(array(':session_id' => $sessionId));
    }
    $stmt = $pdo->prepare("DELETE FROM group_has_actions WHERE module_id=:module_id");
    $stmt->execute(array(':module_id' => $moduleId));
    $stmt = $pdo->prepare("DELETE FROM group_has_modules WHERE module_id=:module_id");
    $stmt->execute(array(':module_id' => $moduleId));
    $stmt = $pdo->prepare("DELETE FROM actions WHERE module_id=:module_id");
    $stmt->execute(array(':module_id' => $moduleId));
    $stmt = $pdo->prepare("DELETE FROM modules WHERE module_id=:module_id");
    $stmt->execute(array(':module_id' => $moduleId));
    $pdo->exec("DROP TABLE IF EXISTS `$table`");

    if (is_dir($moduleDir)) {
        removeDir($moduleDir);
    }
}

function removeDir($dir)
{
    $items = scandir($dir);
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $path = $dir . DIRECTORY_SEPARATOR . $item;
        if (is_dir($path)) {
            removeDir($path);
        } else {
            unlink($path);
        }
    }
    rmdir($dir);
}
