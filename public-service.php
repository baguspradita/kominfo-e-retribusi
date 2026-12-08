<?php
require_once dirname(__FILE__) . '/lib/server/class.os.php';
require_once dirname(__FILE__) . '/lib/server/class.database.php';
require_once dirname(__FILE__) . '/modules/PublicTamu/PublicTamu.php';

$publicTamu = new PublicTamu();
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'cekNomorHp') {
    $publicTamu->PUBLIC_cekNomorHp();
    exit;
}

if ($action === 'saveKunjungan') {
    $publicTamu->PUBLIC_saveKunjungan();
    exit;
}

echo json_encode(array('success' => false, 'msg' => 'Aksi publik tidak dikenal'));