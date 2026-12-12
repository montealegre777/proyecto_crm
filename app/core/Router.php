<?php
declare(strict_types=1);

final class Router
{
    public function dispatch(array $routes, string $route, string $method): void
    {
        $definition = $routes[$route] ?? null;
        if (!$definition || !in_array($method, $definition['methods'] ?? ['GET'], true)) {
            Controller::renderError(404);
            return;
        }
        $GLOBALS['currentRoute'] = $route;
        $GLOBALS['currentView'] = $route;
        try {
            $allowedRoles = $definition['roles'] ?? null;
            if (is_array($allowedRoles)) {
                Auth::requireRole($allowedRoles);
            }
            if (!empty($definition['permission']) && !Auth::can($definition['permission'])) {
                Controller::renderError(403);
                return;
            }
            $class = $definition['controller'];
            $action = $definition['action'];
            (new $class())->{$action}($route);
        } catch (Throwable $e) {
            error_log(sprintf('[CRM] %s %s: %s in %s:%d', $method, $route, $e->getMessage(), $e->getFile(), $e->getLine()));
            if (APP_DEBUG) {
                http_response_code(500);
                echo '<main style="font-family:system-ui;padding:2rem"><h1>Error de aplicación</h1><pre>' . e($e->getMessage()) . '</pre></main>';
            } else {
                Controller::renderError(500);
            }
        }
    }
}
