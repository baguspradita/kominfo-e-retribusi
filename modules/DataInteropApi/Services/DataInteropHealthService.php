<?php
require_once dirname(__DIR__) . '/Core/ApiResponse.php';

class DataInteropHealthService
{
    public function handle($request, $client = null)
    {
        return ApiResponse::success(array(
            'service' => 'DataInteropApi',
            'time' => date('c')
        ), 'API aktif');
    }
}