<?php
declare(strict_types=1);

final class AuthMiddleware
{
    public static function handle(): void
    {
        $lifetime = max(5, (int) Env::get('SESSION_LIFETIME', 30)) * 60;
        if (!empty($_SESSION['user'])) {
            $last = (int) ($_SESSION['_last_activity'] ?? time());
            if (time() - $last > $lifetime) {
                Auth::logout();
                session_start();
                Flash::set('warning', 'Tu sesión expiró por inactividad. Inicia sesión nuevamente.');
            } else {
                $_SESSION['_last_activity'] = time();
            }
        }
    }
}
