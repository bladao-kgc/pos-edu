<?php
namespace Core;

use App\Modules\Auth\AuthService;
use PDO;

final class Auth
{
    /** @var array<string,mixed>|null */
    private static ?array $user = null;

    public static function attempt(string $username, string $password): array
    {
        $user = AuthService::findByUsername($username);
        if (!$user || (int)$user['is_active'] !== 1) {
            return ['ok' => false, 'error' => 'auth.invalid'];
        }
        if (!password_verify($password, (string)$user['password_hash'])) {
            return ['ok' => false, 'error' => 'auth.invalid'];
        }
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$user['user_id'];
        $_SESSION['last_activity'] = time();
        AuthService::touchLogin((int)$user['user_id']);
        self::$user = null;
        return ['ok' => true];
    }

    public static function user(): ?array
    {
        if (self::$user !== null) return self::$user;
        $uid = (int)($_SESSION['uid'] ?? 0);
        if ($uid <= 0) return null;
        $user = AuthService::findById($uid);
        if (!$user || (int)$user['is_active'] !== 1) {
            self::logout();
            return null;
        }
        return self::$user = $user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): int
    {
        return (int)(self::user()['user_id'] ?? 0);
    }

    public static function role(): string
    {
        return (string)(self::user()['role'] ?? 'guest');
    }

    public static function is(string ...$roles): bool
    {
        return in_array(self::role(), $roles, true);
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) session_destroy();
        self::$user = null;
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            header('Location: ' . url('/login'));
            exit;
        }
    }

    /**
     * Chặn theo vai trò. Admin luôn được phép.
     * @param string[] $roles
     */
    public static function requireRole(array $roles): void
    {
        self::requireLogin();
        if (self::is('admin')) return;
        if (!in_array(self::role(), $roles, true)) {
            http_response_code(403);
            view('errors/403', ['title' => 'Không có quyền truy cập']);
            exit;
        }
    }

    public static function can(string $permission): bool
    {
        if (!self::check()) return false;
        if (self::is('admin')) return true;
        $map = [
            'manager' => [
                'approve_void', 'inventory.manage', 'reports.all', 'reports.shift', 'menu.manage',
                'order.create', 'order.payment', 'order.discount', 'table.move', 'customer.manage',
                'doc.bndh', 'doc.return', 'shift.open', 'shift.close',
            ],
            'cashier' => [
                'order.create', 'order.payment', 'order.discount', 'table.move', 'customer.manage',
                'doc.bndh', 'shift.open', 'shift.close', 'reports.shift',
            ],
        ];
        return in_array($permission, $map[self::role()] ?? [], true);
    }
}