<?php
declare(strict_types=1);

final class Auth
{
    private static ?array $cachedUser = null;

    public static function user(): ?array
    {
        if (self::$cachedUser !== null) {
            return self::$cachedUser;
        }
        if (empty($_SESSION['user']['cc'])) {
            return null;
        }
        self::$cachedUser = $_SESSION['user'];
        return self::$cachedUser;
    }

    public static function id(): ?string
    {
        return isset(self::user()['cc']) ? (string) self::user()['cc'] : null;
    }

    public static function role(): ?string
    {
        return isset(self::user()['codigo_rol']) ? (string) self::user()['codigo_rol'] : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function attempt(string $email, string $password): bool
    {
        $pdo = Database::connection();
        $user = (new UsuarioModel($pdo))->findByEmail(substr(trim($email), 0, 150));
        $ok = is_array($user) && (int) $user['estado_usu'] === 1 && password_verify($password, (string) $user['contra']);

        self::recordAttempt($email, is_array($user) ? (string) $user['cc'] : null, $ok);
        if (!$ok) {
            return false;
        }
        if (password_needs_rehash((string) $user['contra'], PASSWORD_ARGON2ID)) {
            $newHash = password_hash($password, PASSWORD_ARGON2ID);
            $update = $pdo->prepare('UPDATE usuario SET contra = :hash WHERE cc = :cc');
            $update->execute(['hash' => $newHash, 'cc' => $user['cc']]);
        }

        session_regenerate_id(true);
        unset($user['contra']);
        $_SESSION['user'] = $user;
        $_SESSION['_last_activity'] = time();
        $_SESSION['_created_at'] = time();
        self::$cachedUser = $user;
        return true;
    }

    private static function recordAttempt(string $email, ?string $cc, bool $success): void
    {
        try {
            $stmt = Database::connection()->prepare('INSERT INTO login_intento (correo_ingresado, cc, ip_address, user_agent, exitoso, fecha_intento) VALUES (:email, :cc, :ip, :ua, :success, NOW())');
            $stmt->execute([
                'email' => substr(trim($email), 0, 150),
                'cc' => $cc,
                'ip' => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
                'ua' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
                'success' => $success ? 1 : 0,
            ]);
        } catch (Throwable $e) {
            error_log('No fue posible registrar el intento de acceso: ' . $e->getMessage());
        }
    }

    public static function can(string $permission): bool
    {
        if (!self::check()) {
            return false;
        }
        if (self::role() === 'admin') {
            return true;
        }
        static $cache = [];
        $roleId = (int) (self::user()['id_rol'] ?? 0);
        $key = $roleId . ':' . $permission;
        if (!array_key_exists($key, $cache)) {
            $stmt = Database::connection()->prepare('SELECT 1 FROM rol_permiso rp INNER JOIN permiso_rol p ON p.id_permiso = rp.id_permiso WHERE rp.id_rol = :role AND p.clave_permiso = :permission LIMIT 1');
            $stmt->execute(['role' => $roleId, 'permission' => $permission]);
            $cache[$key] = (bool) $stmt->fetchColumn();
        }
        return $cache[$key];
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            Flash::set('warning', 'Debes iniciar sesión para continuar.');
            Controller::redirect('auth/login');
        }
    }

    public static function requireRole(array $roles): void
    {
        self::requireLogin();
        if (!in_array(self::role(), $roles, true)) {
            http_response_code(403);
            Controller::renderError(403);
            exit;
        }
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        self::$cachedUser = null;
    }
}
