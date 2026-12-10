<?php
namespace App\Core;

use App\Models\Database;
use PDO;

class Auth {
    private static ?int $verifiedUserId = null;

    public static function startSession(): void {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            $config = require __DIR__ . '/../../config/app.php';
            if (Database::driver() === 'pgsql') {
                session_set_save_handler(new DbSessionHandler(86400), true);
            }
            if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
                ini_set('session.cookie_secure', '1');
            }
            ini_set('session.cookie_httponly', '1');
            ini_set('session.cookie_samesite', 'Lax');
            session_name($config['session_name']);
            session_start();
        }
    }

    public static function check(): bool {
        self::startSession();
        if (empty($_SESSION['user_id']) || empty($_SESSION['user_role'])) {
            return false;
        }

        $uid = (int)$_SESSION['user_id'];
        if (self::$verifiedUserId !== $uid) {
            try {
                $db = Database::getConnection();
                $stmt = $db->prepare("
                    SELECT u.id, u.username, u.full_name, u.email, u.role, u.phone, u.status,
                           COALESCE(r.base_portal, u.role) AS base_portal,
                           COALESCE(r.name, u.role) AS role_name,
                           COALESCE(r.status, 'active') AS role_status
                    FROM users u
                    LEFT JOIN roles r ON r.slug = u.role
                    WHERE u.id = ?
                    LIMIT 1
                ");
                $stmt->execute([$uid]);
                $live = $stmt->fetch();

                if (!$live || $live['status'] !== 'active' || $live['role_status'] !== 'active') {
                    $_SESSION = [];
                    self::$verifiedUserId = null;
                    return false;
                }

                $_SESSION['username'] = $live['username'];
                $_SESSION['full_name'] = $live['full_name'];
                $_SESSION['email'] = $live['email'];
                $_SESSION['user_role'] = $live['base_portal'];
                $_SESSION['user_role_slug'] = $live['role'];
                $_SESSION['user_role_name'] = $live['role_name'];
                $_SESSION['phone'] = $live['phone'];
                self::$verifiedUserId = $uid;
            } catch (\Throwable $e) {
                return !empty($_SESSION['user_id']) && !empty($_SESSION['user_role']);
            }
        }

        return true;
    }

    public static function user(): ?array {
        self::startSession();
        if (!self::check()) {
            return null;
        }

        return [
            'id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'],
            'full_name' => $_SESSION['full_name'],
            'name' => $_SESSION['full_name'],
            'email' => $_SESSION['email'],
            'role' => $_SESSION['user_role'],
            'role_slug' => $_SESSION['user_role_slug'] ?? $_SESSION['user_role'],
            'role_name' => $_SESSION['user_role_name'] ?? ucfirst((string)$_SESSION['user_role']),
            'phone' => $_SESSION['phone'] ?? '',
        ];
    }

    public static function id(): ?int {
        self::startSession();
        return $_SESSION['user_id'] ?? null;
    }

    public static function role(): ?string {
        self::startSession();
        return $_SESSION['user_role'] ?? null;
    }

    public static function hasRole($roles): bool {
        if (!self::check()) {
            return false;
        }
        $userRole = self::role();
        $roleSlug = $_SESSION['user_role_slug'] ?? $userRole;
        if (is_array($roles)) {
            return in_array($userRole, $roles, true) || in_array($roleSlug, $roles, true);
        }
        return $userRole === $roles || $roleSlug === $roles;
    }

    public static function requireRole($roles): void {
        self::startSession();
        if (!self::check()) {
            Response::redirect(url('login') . '?redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
            exit;
        }

        if (!self::hasRole($roles)) {
            Response::redirect(url('unauthorized'));
            exit;
        }
    }

    public static function login(string $username, string $password): bool {
        self::startSession();
        $db = Database::getConnection();

        $stmt = $db->prepare("
            SELECT u.*,
                   COALESCE(r.base_portal, u.role) AS base_portal,
                   COALESCE(r.name, u.role) AS role_name,
                   COALESCE(r.status, 'active') AS role_status
            FROM users u
            LEFT JOIN roles r ON r.slug = u.role
            WHERE u.username = ? OR u.email = ?
            LIMIT 1
        ");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            if ($user['status'] !== 'active') {
                Audit::log('FAILED_LOGIN_INACTIVE_USER', 'users', (string)$user['id'], "Blocked login for inactive user {$user['username']}");
                return false;
            }
            if ($user['role_status'] !== 'active') {
                Audit::log('FAILED_LOGIN_INACTIVE_ROLE', 'users', (string)$user['id'], "Blocked login for user {$user['username']} because role '{$user['role']}' is inactive");
                return false;
            }

            // Regenerate session ID for security
            if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
                session_regenerate_id(true);
            }

            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['user_role'] = $user['base_portal'];
            $_SESSION['user_role_slug'] = $user['role'];
            $_SESSION['user_role_name'] = $user['role_name'];
            $_SESSION['phone'] = $user['phone'];
            self::$verifiedUserId = (int)$user['id'];

            Audit::log('USER_LOGIN', 'users', (string)$user['id'], "User {$user['username']} ({$user['role']}) logged in successfully");

            return true;
        }

        Audit::log('FAILED_LOGIN_ATTEMPT', 'users', null, "Failed login attempt for username: $username");
        return false;
    }

    public static function logout(): void {
        self::startSession();
        if (!empty($_SESSION['user_id'])) {
            Audit::log('USER_LOGOUT', 'users', (string)$_SESSION['user_id'], "User logged out");
        }
        self::$verifiedUserId = null;
        $_SESSION = [];
        if (!headers_sent() && ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }
}
