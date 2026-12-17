<?php
namespace App\Modules\Auth;

use Core\Database;

final class AuthService
{
    private static function cols(bool $withPassword = true): string
    {
        $base = 'u.user_id, u.username, u.full_name, u.email, u.role, u.is_active, u.last_login_at, u.pos_terminal_no';
        return $withPassword ? $base . ', u.password_hash' : $base;
    }

    public static function findByUsername(string $username): ?array
    {
        $st = Database::pdo()->prepare('SELECT ' . self::cols() . ' FROM users u WHERE u.username = ? LIMIT 1');
        $st->execute([$username]);
        $row = $st->fetch();
        return $row ?: null;
    }

    public static function findById(int $id): ?array
    {
        $st = Database::pdo()->prepare('SELECT ' . self::cols(false) . ' FROM users u WHERE u.user_id = ? LIMIT 1');
        $st->execute([$id]);
        $row = $st->fetch();
        return $row ?: null;
    }

    public static function touchLogin(int $id): void
    {
        Database::pdo()->prepare('UPDATE users SET last_login_at = ? WHERE user_id = ?')
            ->execute([date('Y-m-d H:i:s'), $id]);
    }

    public static function all(): array
    {
        return Database::pdo()->query('SELECT ' . self::cols(false) . ' FROM users u ORDER BY u.role, u.full_name')->fetchAll();
    }

    public static function create(string $username, string $fullName, string $password, string $role, int $terminal = 1): int
    {
        $st = Database::pdo()->prepare(
            'INSERT INTO users (username, full_name, password_hash, role, pos_terminal_no, is_active, created_at)
             VALUES (?, ?, ?, ?, ?, 1, ?)'
        );
        $st->execute([$username, $fullName, password_hash($password, PASSWORD_DEFAULT), $role, $terminal, date('Y-m-d H:i:s')]);
        return (int)Database::pdo()->lastInsertId();
    }

    public static function resetPassword(int $id, string $password): void
    {
        Database::pdo()->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
    }

    public static function toggleActive(int $id): void
    {
        Database::pdo()->prepare('UPDATE users SET is_active = CASE WHEN is_active = 1 THEN 0 ELSE 1 END WHERE user_id = ?')
            ->execute([$id]);
    }
}