<?php
return array(
    'data-interop/health' => array(
        'method' => 'GET',
        'auth' => false,
        'handler' => array('DataInteropHealthService', 'handle'),
        'file' => 'Services/DataInteropHealthService.php'
    ),
    'data-interop/example-inquiry' => array(
        'method' => 'POST',
        'auth' => true,
        'handler' => array('DataInteropExampleService', 'inquiry'),
        'file' => 'Services/DataInteropExampleService.php',
        'required' => array('kodebilling')
    )
);