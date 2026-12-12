<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/helpers/view.php';
require_once __DIR__ . '/helpers/flash.php';
require_once __DIR__ . '/helpers/formato.php';
require_once __DIR__ . '/helpers/validar.php';

foreach (['Database','Csrf','Model','Controller','Auth','Router'] as $class) {
    $file = __DIR__ . '/core/' . $class . '.php';
    if (is_file($file)) require_once $file;
}
require_once __DIR__ . '/middleware/AuthMiddleware.php';
require_once __DIR__ . '/middleware/RolMiddleware.php';
foreach (glob(__DIR__ . '/models/*.php') as $modelFile) require_once $modelFile;

$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
$lifetime = max(5, (int) Env::get('SESSION_LIFETIME', 30)) * 60;
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
session_set_cookie_params(['lifetime' => $lifetime, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
AuthMiddleware::handle();
