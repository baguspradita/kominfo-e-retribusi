<?php
class ApiRequest
{
    private $route;
    private $method;
    private $headers;
    private $rawBody;
    private $body;

    public function __construct($route, $method, $headers, $rawBody)
    {
        $this->route = trim($route, '/');
        $this->method = strtoupper($method);
        $this->headers = $headers;
        $this->rawBody = $rawBody;
        $this->body = array();

        if ($rawBody !== '') {
            $decoded = json_decode($rawBody, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $this->body = $decoded;
            }
        }
    }

    public function route() { return $this->route; }
    public function method() { return $this->method; }
    public function body() { return $this->body; }
    public function rawBody() { return $this->rawBody; }

    public function header($name, $default = '')
    {
        $needle = strtolower($name);
        foreach ($this->headers as $key => $value) {
            if (strtolower($key) === $needle) {
                return $value;
            }
        }
        return $default;
    }

    public function ip() { return $_SERVER['REMOTE_ADDR'] ?? ''; }
    public function userAgent() { return $_SERVER['HTTP_USER_AGENT'] ?? ''; }
}