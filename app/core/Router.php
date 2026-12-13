<?php
declare(strict_types=1);

class Router
{
    private array $routes = [];

    public function get(string $pattern, string $handler): void
    {
        $this->addRoute('GET', $pattern, $handler);
    }

    public function post(string $pattern, string $handler): void
    {
        $this->addRoute('POST', $pattern, $handler);
    }

    private function addRoute(string $method, string $pattern, string $handler): void
    {
        $regex = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '(?P<$1>[^/]+)', $pattern);
        $regex = '#^' . $regex . '$#';
        $this->routes[$method][] = [
            'pattern' => $pattern,
            'regex'   => $regex,
            'handler' => $handler,
        ];
    }

    public function dispatch(string $requestUri, string $requestMethod): void
    {
        $path = parse_url($requestUri, PHP_URL_PATH) ?: '/';

        // Hapus prefix base path (misal /AmanahFund/public atau /AmanahFund)
        if (BASE_PATH_URL !== '' && str_starts_with($path, BASE_PATH_URL)) {
            $path = substr($path, strlen(BASE_PATH_URL));
        } elseif (str_starts_with($path, '/AmanahFund')) {
            $path = substr($path, strlen('/AmanahFund'));
        }

        $path = '/' . trim($path, '/');
        if ($path === '') {
            $path = '/';
        }

        $method = strtoupper($requestMethod);
        foreach ($this->routes[$method] ?? [] as $route) {
            if (preg_match($route['regex'], $path, $matches)) {
                [$controllerName, $action] = explode('@', $route['handler']);
                $controllerFile = APP_PATH . '/controllers/' . $controllerName . '.php';
                if (!is_file($controllerFile)) {
                    throw new RuntimeException("Controller tidak ditemukan: {$controllerName}");
                }
                require_once $controllerFile;
                $controller = new $controllerName();

                $params = [];
                foreach ($matches as $key => $value) {
                    if (is_string($key)) {
                        $params[] = $value;
                    }
                }

                $controller->$action(...$params);
                return;
            }
        }

        http_response_code(404);
        $pageTitle = 'Halaman Tidak Ditemukan (404)';
        require APP_PATH . '/views/errors/404.php';
    }
}
