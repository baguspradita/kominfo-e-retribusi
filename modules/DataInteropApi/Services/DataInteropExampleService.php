<?php
require_once dirname(dirname(dirname(__DIR__))) . '/lib/server/class.database.php';
require_once dirname(__DIR__) . '/Core/ApiResponse.php';

class DataInteropExampleService extends Database
{
    public function __construct()
    {
        parent::__construct(true);
    }

    public function inquiry($request, $client = null)
    {
        $body = $request->body();
        return ApiResponse::success(array(
            'kodebilling' => $body['kodebilling'],
            'client' => $client ? $client['client_name'] : null,
            'note' => 'Contoh service. Ganti dengan query prepared statement sesuai kebutuhan sistem.'
        ), 'Contoh inquiry berhasil');
    }
}