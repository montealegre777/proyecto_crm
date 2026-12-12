<?php
declare(strict_types=1);

$scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
$basePath = rtrim($scriptDirectory, '/');
if ($basePath === '.' || $basePath === '/') $basePath = '';
define('BASE_URL', $basePath);

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

require dirname(__DIR__) . '/app/bootstrap.php';
foreach (glob(dirname(__DIR__) . '/app/controllers/*.php') as $controllerFile) require_once $controllerFile;

$routes = require dirname(__DIR__) . '/app/config/routes.php';
$route = trim((string) ($_GET['view'] ?? ''), '/');
if ($route === '') {
    $requestPath = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
    $scriptBase = trim($basePath, '/');
    if ($scriptBase !== '' && str_starts_with($requestPath, $scriptBase)) {
        $requestPath = trim(substr($requestPath, strlen($scriptBase)), '/');
    }
    $route = $requestPath !== '' ? $requestPath : 'publico/index';
}

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if ($method === 'HEAD') $method = 'GET';
(new Router())->dispatch($routes, $route, $method);
