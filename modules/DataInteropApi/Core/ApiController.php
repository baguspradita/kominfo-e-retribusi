<?php
require_once dirname(__FILE__) . '/ApiRequest.php';
require_once dirname(__FILE__) . '/ApiResponse.php';
require_once dirname(__FILE__) . '/ApiAuth.php';
require_once dirname(__FILE__) . '/ApiLogger.php';
require_once dirname(__FILE__) . '/ApiValidator.php';

class ApiController
{
    private $root;
    private $moduleDir;

    public function __construct($root)
    {
        $this->root = rtrim($root, DIRECTORY_SEPARATOR);
        $this->moduleDir = $this->root . DIRECTORY_SEPARATOR . 'modules' . DIRECTORY_SEPARATOR . 'DataInteropApi';
    }

    public function handle()
    {
        $start = microtime(true);
        $client = null;
        $request = $this->request();
        $routes = require $this->moduleDir . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'routes.php';
        $routeKey = $request->route();

        if (!isset($routes[$routeKey])) {
            ApiResponse::send(ApiResponse::error('Endpoint API tidak ditemukan', 'NOT_FOUND', 404));
        }

        $route = $routes[$routeKey];
        $expectedMethod = strtoupper($route['method'] ?? 'GET');
        if ($request->method() !== $expectedMethod) {
            ApiResponse::send(ApiResponse::error('HTTP method tidak sesuai', 'METHOD_NOT_ALLOWED', 405));
        }

        if (!empty($route['auth'])) {
            $auth = ApiAuth::authenticate($request, $routeKey);
            if (!$auth['ok']) {
                $client = isset($auth['client']) ? $auth['client'] : null;
                $this->logAndSend($request, $client, $auth['response'], $start);
            }
            $client = $auth['client'];
        }

        if (!empty($route['required'])) {
            $validation = ApiValidator::validateRequired($request->body(), $route['required']);
            if ($validation) {
                $this->logAndSend($request, $client, $validation, $start);
            }
        }

        $file = realpath($this->moduleDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $route['file']));
        $moduleDir = realpath($this->moduleDir);
        if ($file === false || strpos($file, $moduleDir) !== 0) {
            $this->logAndSend($request, $client, ApiResponse::error('Handler API tidak valid', 'HANDLER_INVALID', 500), $start);
        }

        require_once $file;
        $handler = $route['handler'];
        $class = $handler[0];
        $method = $handler[1];
        if (!class_exists($class) || !method_exists($class, $method)) {
            $this->logAndSend($request, $client, ApiResponse::error('Handler API tidak ditemukan', 'HANDLER_NOT_FOUND', 500), $start);
        }

        try {
            $obj = new $class();
            $response = $obj->$method($request, $client);
            if (!is_array($response) || !isset($response['body'])) {
                $response = ApiResponse::success($response ?: array());
            }
        } catch (Exception $e) {
            $response = ApiResponse::error('Terjadi error pada API', 'SERVER_ERROR', 500);
        }

        $this->logAndSend($request, $client, $response, $start);
    }

    private function request()
    {
        $headers = function_exists('getallheaders') ? getallheaders() : array();
        $route = isset($_GET['route']) ? $_GET['route'] : $this->routeFromUri();
        return new ApiRequest($route, $_SERVER['REQUEST_METHOD'] ?? 'GET', $headers, file_get_contents('php://input'));
    }

    private function routeFromUri()
    {
        if (!empty($_SERVER['PATH_INFO'])) {
            return trim($_SERVER['PATH_INFO'], '/');
        }
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
        $script = $_SERVER['SCRIPT_NAME'] ?? '/api.php';
        $base = rtrim(str_replace('\\', '/', dirname($script)), '/');
        $prefix = $base . '/api.php';
        if (strpos($uri, $prefix) === 0) {
            return trim(substr($uri, strlen($prefix)), '/');
        }
        return '';
    }

    private function logAndSend($request, $client, $response, $start)
    {
        $durationMs = (int)round((microtime(true) - $start) * 1000);
        ApiLogger::log($request, $client, $response, $durationMs);
        ApiResponse::send($response);
    }
}