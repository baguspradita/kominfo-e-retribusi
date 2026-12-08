<?php
class ApiResponse
{
    public static function success($data = array(), $message = 'OK', $status = '00', $httpStatus = 200)
    {
        return array(
            'http_status' => $httpStatus,
            'body' => array(
                'success' => true,
                'status' => $status,
                'message' => $message,
                'data' => $data
            )
        );
    }

    public static function error($message, $status = '99', $httpStatus = 400, $data = array())
    {
        return array(
            'http_status' => $httpStatus,
            'body' => array(
                'success' => false,
                'status' => $status,
                'message' => $message,
                'data' => $data
            )
        );
    }

    public static function send($response)
    {
        $httpStatus = isset($response['http_status']) ? (int)$response['http_status'] : 200;
        $body = isset($response['body']) ? $response['body'] : $response;
        http_response_code($httpStatus);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($body, JSON_UNESCAPED_SLASHES);
        exit;
    }
}