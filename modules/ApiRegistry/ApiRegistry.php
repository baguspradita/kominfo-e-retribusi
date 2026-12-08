<?php
class ApiRegistry extends Database
{
    public function __construct()
    {
        parent::__construct();
    }

    public function registry_list()
    {
        $routes = $this->collectRoutes();
        echo json_encode(array('success' => true, 'result' => $routes));
    }

    private function collectRoutes()
    {
        $baseDir = dirname(__DIR__);
        $files = glob($baseDir . '/*/Config/routes.php');
        $rows = array();

        foreach ($files as $file) {
            $module = basename(dirname(dirname($file)));
            $routes = include $file;
            if (!is_array($routes)) {
                continue;
            }

            foreach ($routes as $path => $config) {
                if (!is_array($config)) {
                    continue;
                }

                $handler = isset($config['handler']) && is_array($config['handler'])
                    ? implode('::', $config['handler'])
                    : (isset($config['handler']) ? (string)$config['handler'] : '-');

                $rows[] = array(
                    'module' => $module,
                    'method' => strtoupper($config['method'] ?? 'GET'),
                    'path' => $path,
                    'auth' => !empty($config['auth']) ? 1 : 0,
                    'handler' => $handler,
                    'file' => $config['file'] ?? '',
                    'required' => isset($config['required']) && is_array($config['required']) ? implode(', ', $config['required']) : '',
                    'status' => isset($config['active']) && !$config['active'] ? 0 : 1
                );
            }
        }

        usort($rows, function ($a, $b) {
            $left = $a['module'] . '/' . $a['path'];
            $right = $b['module'] . '/' . $b['path'];
            return strcmp($left, $right);
        });

        return $rows;
    }
}
