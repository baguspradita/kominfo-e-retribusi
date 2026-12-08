<?php
require_once dirname(__FILE__) . '/modules/DataInteropApi/Core/ApiController.php';

$controller = new ApiController(dirname(__FILE__));
$controller->handle();