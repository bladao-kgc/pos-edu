<?php
// database/install.php — CLI: tạo bảng + nạp dữ liệu mẫu (idempotent).
// Cách dùng: php database/install.php [--fresh]
//   --fresh : xoá dữ liệu cũ (bảng nghiệp vụ) rồi nạp lại toàn bộ.
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require dirname(__DIR__) . '/bootstrap/app.php';

use Core\Database;

$pdo = Database::pdo();
$driver = Database::driver();
$fresh = in_array('--fresh', $argv, true);

// CREATE TABLE IF NOT EXISTS → luôn chạy được. Với SQLite, phần CREATE INDEX
// phải bỏ qua vì index đã tồn tại sau lần cài đầu tiên.
$sqlSplit = static function (string $sql): array {
    $parts = [];
    foreach (preg_split('/;\s*\n/', $sql) as $stmt) {
        $stmt = trim($stmt);
        if ($stmt !== '') $parts[] = $stmt;
    }
    return $parts;
};

echo "POS EDU — cài đặt CSDL (" . $driver . ")\n";

// 1) Schema
$schemaFile = __DIR__ . '/schema.sql';
$schema = (string)file_get_contents($schemaFile);
if ($driver === 'mysql') {
    foreach ($sqlSplit($schema) as $stmt) {
        try {
            $pdo->exec($stmt);
        } catch (PDOException $ex) {
            // Bảng đã tồn tại hoặc index trùng khi chạy lại trên CSDL cũ
            if (!preg_match('/(already exists|Duplicate key name)/i', $ex->getMessage())) {
                throw $ex;
            }
        }
    }
} else {
    // SQLite: chuyển tối giản các kiểu dữ liệu MySQL sang SQLite
    $schema = preg_replace('/\) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;/', ');', $schema);
    $schema = preg_replace('/ENUM\([^)]*\)/', 'TEXT', $schema);
    $schema = preg_replace('/AUTO_INCREMENT/', '', $schema);
    $schema = preg_replace('/INT UNSIGNED AUTO_INCREMENT PRIMARY KEY/', 'INTEGER PRIMARY KEY AUTOINCREMENT', $schema);
    $schema = preg_replace('/INT UNSIGNED/', 'INTEGER', $schema);
    $schema = preg_replace('/DECIMAL\(\d+,\d+\)/', 'NUMERIC', $schema);
    $schema = preg_replace('/TINYINT\(1\)/', 'INTEGER', $schema);
    $schema = preg_replace('/VARCHAR\(\d+\)/', 'TEXT', $schema);
    $schema = preg_replace('/^SET NAMES utf8mb4;$/m', '', $schema);
    $schema = preg_replace('/CREATE INDEX IF NOT EXISTS/', 'CREATE INDEX IF NOT EXISTS', $schema);
    $schema = preg_replace('/CREATE INDEX /', 'CREATE INDEX IF NOT EXISTS ', $schema);
    foreach ($sqlSplit($schema) as $stmt) {
        try {
            $pdo->exec($stmt);
        } catch (PDOException $ex) {
            if (!preg_match('/already exists/i', $ex->getMessage())) {
                throw $ex;
            }
        }
    }
}
echo "  ✓ Đã tạo cấu trúc bảng\n";

// 2) Dữ liệu mẫu
if ($fresh) {
    $tables = ['sale_items', 'sales', 'shifts', 'recipe', 'modifiers', 'menu_items', 'categories', 'ingredients', 'dining_tables', 'areas', 'customers', 'users'];
    switch ($driver) {
    case 'mysql':
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($tables as $t) $pdo->exec("DELETE FROM $t");
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        break;
    case 'sqlite':
        // Xoá theo thứ tự con → cha, không cần tắt kiểm tra khoá ngoại
        $pdo->exec('PRAGMA foreign_keys = OFF');
        foreach ($tables as $t) $pdo->exec("DELETE FROM $t");
        $hasSeq = $pdo->query("SELECT name FROM sqlite_master WHERE name = 'sqlite_sequence'")->fetchColumn();
        if ($hasSeq) {
            $pdo->exec("DELETE FROM sqlite_sequence WHERE name IN ('" . implode("','", $tables) . "')");
        }
        $pdo->exec('PRAGMA foreign_keys = ON');
        break;
}
echo "  ✓ Đã xoá dữ liệu cũ (--fresh)\n";
}

// 3) Nạp dữ liệu mẫu — kiểm tra lại sau khi reset, không chạy seed nếu CSDL đã có người dùng
$seedCnt = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
if ($seedCnt > 0) {
    echo "  • Dữ liệu đã tồn tại ($seedCnt tài khoản). Dùng --fresh để nạp lại.\n";
} else {
    $seed = require __DIR__ . '/seed.php';
    if ($driver === 'mysql') $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    $seed($pdo);
    if ($driver === 'mysql') $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    echo "  ✓ Đã nạp dữ liệu mẫu\n";
}

echo "\nHoàn tất. Đăng nhập: admin / manager / cashier — mật khẩu Abc@12345\n";