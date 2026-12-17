<?php
namespace Core;

use PDO;
use PDOException;

/**
 * Kết nối CSDL PDO.
 * POS_DB_DRIVER=mysql (aaPanel mặc định) hoặc sqlite (chạy thử không cần MySQL).
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) return self::$pdo;
        $driver = strtolower((string)env_get('POS_DB_DRIVER', 'mysql'));
        try {
            if ($driver === 'sqlite') {
                $path = env_get('POS_SQLITE_PATH', dirname(__DIR__) . '/storage/pos.sqlite');
                if (!is_dir(dirname($path))) @mkdir(dirname($path), 0775, true);
                self::$pdo = new PDO('sqlite:' . $path, null, null, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);
                self::$pdo->exec('PRAGMA foreign_keys = ON');
                self::$pdo->exec('PRAGMA journal_mode = WAL');
            } else {
                $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                    env_get('POS_DB_HOST', '127.0.0.1'),
                    env_get('POS_DB_PORT', '3306'),
                    env_get('POS_DB_NAME', 'pos_edu'));
                self::$pdo = new PDO($dsn, (string)env_get('POS_DB_USER', 'root'), (string)env_get('POS_DB_PASS', ''), [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
            }
        } catch (PDOException $e) {
            http_response_code(500);
            $msg = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            echo "<div style='font-family:sans-serif;max-width:720px;margin:60px auto;padding:24px;border:2px solid #d92d20;border-radius:12px'>"
                . "<h2 style='color:#d92d20;margin-top:0'>Không kết nối được cơ sở dữ liệu</h2>"
                . "<p>Kiểm tra các biến <code>POS_DB_*</code> trong file <code>.env</code>, sau đó chạy <code>php database/install.php</code>.</p>"
                . "<pre style='background:#f4f6fa;padding:12px;border-radius:8px;white-space:pre-wrap'>$msg</pre></div>";
            exit;
        }
        if (self::$pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
            self::$pdo->exec("SET time_zone = '+07:00'");
        }
        return self::$pdo;
    }

    public static function driver(): string
    {
        return self::pdo()->getAttribute(PDO::ATTR_DRIVER_NAME);
    }
}
