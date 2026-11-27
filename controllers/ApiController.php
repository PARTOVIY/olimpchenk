<?php
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../core/Route.php';
use Core\Route;

class ApiController
{
    private static $routeCache = [];

    public function handleRequest($endpoint, $method, $input)
    {
        $segments = explode('/', $endpoint);
        $version = $segments[0] ?? 'v1';
        $resource = $segments[1] ?? '';

        // Валидация (только буквы, цифры, подчёркивание)
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $resource) || !preg_match('/^[a-zA-Z0-9_]+$/', $version)) {
            throw new Exception('Invalid API resource or version', 400);
        }

        $apiClass = $this->loadApiClass($version, $resource);
        if (!$apiClass) {
            throw new Exception('API endpoint not found', 404);
        }

        $path = '/' . implode('/', array_slice($segments, 2));
        if ($path === '/') {
            $path = '/';
        }

        $routeInfo = $this->findRoute($apiClass, $method, $path);
        if (!$routeInfo) {
            throw new Exception('Route not found', 404);
        }

        // Применяем middleware
        $this->applyMiddleware($apiClass, $routeInfo, $resource);

        $params = $routeInfo['params'];
        if ($method === 'GET') {
            $params = array_merge($params, $_GET);
        }

        $handler = $routeInfo['handler'];
        return $apiClass->$handler($params, $input);
    }

    private function findRoute($apiClass, $method, $path)
    {
        $className = get_class($apiClass);
        if (!isset(self::$routeCache[$className])) {
            self::$routeCache[$className] = $this->buildRouteMap($apiClass);
        }
        $routeMap = self::$routeCache[$className];

        // 1. Сначала ищем среди статических маршрутов
        foreach ($routeMap as $route) {
            if ($route['method'] !== $method) continue;
            if ($route['is_static'] && $route['static_path'] === $path) {
                return [
                    'handler' => $route['handler'],
                    'params' => [],
                    'middleware' => $route['middleware']
                ];
            }
        }

        // 2. Затем среди динамических (с параметрами)
        foreach ($routeMap as $route) {
            if ($route['method'] !== $method) continue;
            if (!$route['is_static'] && preg_match($route['regex'], $path, $matches)) {
                $params = [];
                foreach ($matches as $key => $value) {
                    if (is_string($key)) $params[$key] = $value;
                }
                return [
                    'handler' => $route['handler'],
                    'params' => $params,
                    'middleware' => $route['middleware']
                ];
            }
        }

        return null;
    }

    private function buildRouteMap($apiClass)
    {
        $reflection = new ReflectionClass($apiClass);
        $routeMap = [];
        foreach ($reflection->getMethods() as $method) {
            $attributes = $method->getAttributes(Route::class);
            foreach ($attributes as $attribute) {
                $route = $attribute->newInstance();
                $is_static = strpos($route->pattern, '{') === false;
                $item = [
                    'method' => $route->method,
                    'is_static' => $is_static,
                    'handler' => $method->getName(),
                    'middleware' => $route->middleware,
                ];
                if ($is_static) {
                    $item['static_path'] = $route->pattern; // точный путь для быстрого сравнения
                } else {
                    // Преобразуем параметры в регулярное выражение
                    $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', $route->pattern);
                    $item['regex'] = '#^' . $pattern . '$#';
                }
                $routeMap[] = $item;
            }
        }
        return $routeMap;
    }

    private function applyMiddleware($apiClass, $routeInfo, $resource)
    {
        $middlewareConfig = $routeInfo['middleware'] ?? [];
        if (empty($middlewareConfig) && isset($this->routes[$resource]['middleware'])) {
            $middlewareConfig = $this->routes[$resource]['middleware'];
        }

        if (!empty($middlewareConfig)) {
            $middleware = new AuthMiddleware($middlewareConfig);
            $middleware->checkAccess();
        }
    }

    private function loadApiClass($version, $resource)
    {
        $apiFile = __DIR__ . "/../api/{$version}/{$resource}.php";
        if (!file_exists($apiFile)) {
            return null;
        }
        require_once $apiFile;
        $className = ucfirst($resource) . 'Api' . ucfirst($version);
        if (class_exists($className)) {
            return new $className();
        }
        return null;
    }
}