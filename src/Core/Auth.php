<?php
declare(strict_types=1);

namespace HumanAI\Core;

final class Auth
{
    public static function attempt(string $email, string $password): bool
    {
        $user = Database::one(
            'SELECT * FROM users WHERE email = ? AND is_active = 1 LIMIT 1',
            [$email]
        );
        if (!$user || !password_verify($password, $user['password_hash'])) {
            return false;
        }
        self::login((int) $user['id']);
        return true;
    }

    public static function login(int $userId): void
    {
        session_regenerate_id(true);
        $_SESSION['uid'] = $userId;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    public static function check(): bool
    {
        return !empty($_SESSION['uid']);
    }

    public static function id(): ?int
    {
        return isset($_SESSION['uid']) ? (int) $_SESSION['uid'] : null;
    }

    /** @return array<string,mixed>|null */
    public static function user(): ?array
    {
        $id = self::id();
        if (!$id) {
            return null;
        }
        static $cache = null;
        if ($cache && (int) $cache['id'] === $id) {
            return $cache;
        }
        $cache = Database::one('SELECT id, tenant_id, name, email, role, is_active FROM users WHERE id = ?', [$id]);
        return $cache;
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            Flash::set('warning', 'Please sign in to continue.');
            Response::redirect(App::url('/login'));
        }
    }

    public static function requireAdmin(): void
    {
        self::requireLogin();
        $u = self::user();
        if (!$u || $u['role'] !== 'admin') {
            Response::abort(403, 'Admins only.');
        }
    }
}
