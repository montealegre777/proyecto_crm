<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/Env.php';
Env::load(dirname(__DIR__, 2) . '/.env');

date_default_timezone_set((string) Env::get('APP_TIMEZONE', 'America/Bogota'));

if (!defined('APP_NAME')) {
    define('APP_NAME', (string) Env::get('APP_NAME', 'CRM Mantenimiento'));
}
if (!defined('APP_ENV')) {
    define('APP_ENV', (string) Env::get('APP_ENV', 'local'));
}
if (!defined('APP_DEBUG')) {
    define('APP_DEBUG', Env::bool('APP_DEBUG', false));
}
