<?php
declare(strict_types=1);

class Auth
{
    private const REMEMBER_COOKIE = 'BE_REMEMBER';

    public static function startSecureSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        session_name('BE_SESSID');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_start();

        // Enforce idle timeout for authenticated admin sessions
        if (isset($_SESSION['admin_user']['last_activity'])) {
            if ((time() - (int) $_SESSION['admin_user']['last_activity']) > SESSION_IDLE_TIMEOUT) {
                self::logout(false);
                Helpers::setFlash('warning', 'Your admin session timed out due to inactivity. Please log in again.');
                return;
            }
            $_SESSION['admin_user']['last_activity'] = time();
        }
    }

    public static function isRateLimited(string $identifier): bool
    {
        $ip = Helpers::clientIp();
        $windowStart = date('Y-m-d H:i:s', time() - (LOGIN_LOCKOUT_MINUTES * 60));

        $count = (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM login_attempts
             WHERE success = 0 AND attempted_at >= ? AND (ip_address = ? OR identifier = ?)',
            [$windowStart, $ip, $identifier]
        );

        return $count >= LOGIN_MAX_ATTEMPTS;
    }

    public static function login(string $identifier, string $password, bool $remember = false): array
    {
        $identifier = trim($identifier);
        $ip = Helpers::clientIp();

        if (self::isRateLimited($identifier)) {
            return ['success' => false, 'message' => 'Too many failed login attempts. Please wait ' . LOGIN_LOCKOUT_MINUTES . ' minutes before trying again.'];
        }

        $user = Database::fetch(
            'SELECT u.*, r.name AS role_name, r.slug AS role_slug
             FROM admin_users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE (u.username = ? OR u.email = ?) LIMIT 1',
            [$identifier, $identifier]
        );

        if (!$user || !password_verify($password, $user['password_hash'])) {
            Database::insert(
                'INSERT INTO login_attempts (identifier, ip_address, success) VALUES (?, ?, 0)',
                [$identifier, $ip]
            );
            return ['success' => false, 'message' => 'Invalid username/email or password.'];
        }

        if ($user['status'] !== 'active') {
            return ['success' => false, 'message' => 'This admin account is disabled. Contact the Super Admin.'];
        }

        Database::insert(
            'INSERT INTO login_attempts (identifier, ip_address, success) VALUES (?, ?, 1)',
            [$identifier, $ip]
        );

        // Rehash if algorithm/cost updated
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            Database::execute('UPDATE admin_users SET password_hash = ? WHERE id = ?', [$newHash, $user['id']]);
        }

        self::establishSession($user);

        Database::execute(
            'UPDATE admin_users SET last_login_at = NOW(), last_login_ip = ? WHERE id = ?',
            [$ip, $user['id']]
        );

        if ($remember) {
            self::setRememberCookie((int) $user['id']);
        }

        self::logActivity((int) $user['id'], 'login', 'admin_user', (int) $user['id'], 'Admin signed in');

        return ['success' => true, 'user' => $_SESSION['admin_user']];
    }

    private static function establishSession(array $user): void
    {
        session_regenerate_id(true);
        $perms = Database::fetchAll(
            'SELECT p.slug
             FROM permissions p
             INNER JOIN role_permissions rp ON rp.permission_id = p.id
             WHERE rp.role_id = ?',
            [(int) $user['role_id']]
        );

        $_SESSION['admin_user'] = [
            'id'            => (int) $user['id'],
            'username'      => $user['username'],
            'email'         => $user['email'],
            'full_name'     => $user['full_name'],
            'role_id'       => (int) $user['role_id'],
            'role_name'     => $user['role_name'],
            'role_slug'     => $user['role_slug'],
            'permissions'   => array_column($perms, 'slug'),
            'last_activity' => time(),
        ];
    }

    private static function setRememberCookie(int $userId): void
    {
        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $expiresAt = date('Y-m-d H:i:s', time() + (REMEMBER_ME_DAYS * 86400));

        Database::execute(
            'UPDATE admin_users SET remember_token_hash = ?, remember_expires_at = ? WHERE id = ?',
            [$tokenHash, $expiresAt, $userId]
        );

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

        setcookie(self::REMEMBER_COOKIE, $userId . ':' . $token, [
            'expires'  => time() + (REMEMBER_ME_DAYS * 86400),
            'path'     => '/',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    public static function checkRememberMe(): void
    {
        if (self::check() || empty($_COOKIE[self::REMEMBER_COOKIE])) {
            return;
        }

        $parts = explode(':', (string) $_COOKIE[self::REMEMBER_COOKIE], 2);
        if (count($parts) !== 2) {
            return;
        }

        [$userId, $token] = $parts;
        if (!ctype_digit($userId) || $token === '') {
            return;
        }

        $user = Database::fetch(
            'SELECT u.*, r.name AS role_name, r.slug AS role_slug
             FROM admin_users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.id = ? AND u.status = "active" AND u.remember_expires_at > NOW() LIMIT 1',
            [(int) $userId]
        );

        if (!$user || empty($user['remember_token_hash'])) {
            return;
        }

        if (hash_equals($user['remember_token_hash'], hash('sha256', $token))) {
            self::establishSession($user);
            self::setRememberCookie((int) $user['id']);
            Database::execute('UPDATE admin_users SET last_login_at = NOW(), last_login_ip = ? WHERE id = ?', [Helpers::clientIp(), (int) $user['id']]);
        }
    }

    public static function check(): bool
    {
        return !empty($_SESSION['admin_user']['id']);
    }

    public static function user(): ?array
    {
        return $_SESSION['admin_user'] ?? null;
    }

    public static function id(): ?int
    {
        return isset($_SESSION['admin_user']['id']) ? (int) $_SESSION['admin_user']['id'] : null;
    }

    public static function hasPermission(string $permission): bool
    {
        $user = self::user();
        if (!$user) {
            return false;
        }
        if ($user['role_slug'] === 'super_admin') {
            return true;
        }
        return in_array($permission, $user['permissions'] ?? [], true);
    }

    public static function requireAuth(): void
    {
        self::checkRememberMe();
        if (!self::check()) {
            Helpers::setFlash('warning', 'Please log in to access the admin dashboard.');
            Helpers::redirect(Helpers::adminUrl('login.php'));
        }
    }

    public static function requirePermission(string $permission): void
    {
        self::requireAuth();
        if (!self::hasPermission($permission)) {
            http_response_code(403);
            echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Access Denied</title></head><body style="font-family:sans-serif;padding:2rem;"><h1>403 - Access Denied</h1><p>Your account role does not have permission to access this module.</p><p><a href="' . Helpers::e(Helpers::adminUrl('dashboard.php')) . '">Return to Dashboard</a></p></body></html>';
            exit;
        }
    }

    public static function logout(bool $log = true): void
    {
        $userId = self::id();
        if ($userId !== null) {
            if ($log) {
                self::logActivity($userId, 'logout', 'admin_user', $userId, 'Admin signed out');
            }
            try {
                Database::execute('UPDATE admin_users SET remember_token_hash = NULL, remember_expires_at = NULL WHERE id = ?', [$userId]);
            } catch (Throwable) {
                // Ignore DB error during logout
            }
        }

        unset($_SESSION['admin_user']);
        setcookie(self::REMEMBER_COOKIE, '', time() - 3600, '/');
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function logActivity(?int $adminUserId, string $action, ?string $entityType = null, ?int $entityId = null, ?string $description = null): void
    {
        try {
            Database::insert(
                'INSERT INTO activity_logs (admin_user_id, action, entity_type, entity_id, description, ip_address)
                 VALUES (?, ?, ?, ?, ?, ?)',
                [$adminUserId, $action, $entityType, $entityId, $description, Helpers::clientIp()]
            );
        } catch (Throwable $e) {
            error_log('Activity log failed: ' . $e->getMessage());
        }
    }
}
