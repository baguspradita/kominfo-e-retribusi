<?php
// CLI smoke test untuk PUBLIC_dashboard_retribusi (tidak dipakai produksi)
// Usage: php tools\test_dashboard_retribusi.php [tahun]
if (PHP_SAPI !== 'cli') { exit("CLI only\n"); }

$_GET['Module'] = 'Dashboard';
$_GET['option'] = 'PUBLIC';
$_GET['action'] = 'dashboard_retribusi';
$_SERVER['HTTP_HOST'] = 'localhost'; // agar config.php memakai config.localhost.php (DB DATA terpisah)
if (isset($argv[1])) {
    $_GET['par1'] = $argv[1];
}

require_once dirname(__DIR__) . '/lib/server/class.os.php';
require_once dirname(__DIR__) . '/lib/server/class.database.php';
require_once dirname(__DIR__) . '/modules/Dashboard/Dashboard.php';

// Bypass cek sesi: konstruktor Database dengan 1 argumen = apiCall (tanpa session check)
class DashboardCli extends Dashboard
{
    function __construct()
    {
        Database::__construct(true);
    }
}

$obj = new DashboardCli();
$obj->PUBLIC_dashboard_retribusi();
echo "\n";
