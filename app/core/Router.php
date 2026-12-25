<?php
/**
 * Простой роутер: сопоставляет METHOD + регулярное выражение пути
 * с контроллером и действием.
 */

class Router
{
    private array $routes = [];

    public function add(string $method, string $pattern, string $controller, string $action): void
    {
        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $pattern,
            'controller' => $controller,
            'action' => $action,
        ];
    }

    public function dispatch(string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            $pattern = '#^' . $route['pattern'] . '$#u';
            if (preg_match($pattern, $path, $matches)) {
                array_shift($matches);

                // Числовые параметры (id) приводим к int, остальные декодируем.
                $params = array_map(
                    static fn(string $m): int|string => preg_match('/^\d+$/', $m) ? (int)$m : urldecode($m),
                    $matches
                );

                $controllerClass = $route['controller'] . 'Controller';
                $controllerFile = dirname(__DIR__) . '/controllers/' . $controllerClass . '.php';

                if (!is_file($controllerFile)) {
                    ErrorHandler::log("Controller file not found: $controllerClass");
                    break;
                }

                require_once $controllerFile;
                if (!class_exists($controllerClass)) {
                    ErrorHandler::log("Controller class not found: $controllerClass");
                    break;
                }

                $controller = new $controllerClass();
                $action = $route['action'];
                if (!method_exists($controller, $action)) {
                    ErrorHandler::log("Action not found: $controllerClass::$action");
                    break;
                }

                call_user_func_array([$controller, $action], $params);
                return;
            }
        }

        http_response_code(404);
        View::render('errors/404', ['title' => '404 — Страница не найдена']);
    }
}
