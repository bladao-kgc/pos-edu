<?php
// core/helpers.php — hàm dùng chung cho view và controller
use Core\Auth;
use Core\Database;

if (!function_exists('env_get')) {
    require_once __DIR__ . '/../bootstrap/boot_env.php';
}

function t(string $key, array $params = []): string
{
    static $dict = null;
    if ($dict === null) {
        $lang = $_SESSION['lang'] ?? env_get('APP_DEFAULT_LANG', 'vi');
        $file = dirname(__DIR__) . '/lang/' . $lang . '.php';
        $fallback = dirname(__DIR__) . '/lang/vi.php';
        $dict = is_file($file) ? require $file : [];
        $vi = is_file($fallback) ? require $fallback : [];
        $dict += $vi;
    }
    $text = $dict[$key] ?? $key;
    foreach ($params as $k => $v) {
        $text = str_replace(':' . $k, (string)$v, $text);
    }
    return $text;
}

function current_lang(): string
{
    return (string)($_SESSION['lang'] ?? env_get('APP_DEFAULT_LANG', 'vi'));
}

function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money(mixed $amount, bool $withSymbol = true): string
{
    $n = (float)($amount ?? 0);
    $s = number_format($n, 0, ',', '.');
    return $withSymbol ? $s . ' ₫' : $s;
}

function num(mixed $n, int $dec = 0): string
{
    return number_format((float)($n ?? 0), $dec, ',', '.');
}

/** Base path: '' khi chạy ở root, '/pos' khi cài trong thư mục con */
function base_path(): string
{
    $p = rtrim((string)env_get('APP_BASE_PATH', ''), '/');
    if ($p === '') {
        $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        return $dir === '/' ? '' : $dir;
    }
    return $p;
}

function url(string $path = '/'): string
{
    if ($path === '' || $path[0] !== '/') $path = '/' . $path;
    return base_path() . $path;
}

function asset(string $path): string
{
    $path = ltrim($path, '/');
    $full = dirname(__DIR__) . '/public/' . $path;
    $v = is_file($full) ? filemtime($full) : time();
    return base_path() . '/assets/' . $path . '?v=' . $v;
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function old(string $key, mixed $default = ''): mixed
{
    return $_SESSION['_old'][$key] ?? $default;
}

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function flashes(): array
{
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $token = $_POST['_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        view('errors/419', ['title' => 'Phiên làm việc hết hạn']);
        exit;
    }
}

function json_out(mixed $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function view(string $name, array $data = []): void
{
    $file = dirname(__DIR__) . '/app/views/' . $name . '.php';
    if (!is_file($file)) {
        http_response_code(500);
        echo 'View not found: ' . e($name);
        return;
    }
    extract($data, EXTR_SKIP);
    require $file;
}

/** Render view bên trong layout chính (có sidebar, header) */
function layout(string $name, array $data = [], string $layoutName = 'layouts/app'): void
{
    $file = dirname(__DIR__) . '/app/views/' . $name . '.php';
    if (!is_file($file)) {
        http_response_code(500);
        echo 'View not found: ' . e($name);
        return;
    }
    extract($data, EXTR_SKIP);
    ob_start();
    require $file;
    $content = ob_get_clean();
    require dirname(__DIR__) . '/app/views/' . $layoutName . '.php';
}

/** Xoá toàn bộ dữ liệu các bảng nghiệp vụ và đưa bộ đếm ID về 1 (dùng cho cài đặt --fresh / đặt lại dữ liệu mẫu). */
function reset_tables_for_seed(array $tables): void
{
    $pdo = db();
    $driver = Database::driver();
    if ($driver === 'mysql') {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($tables as $t) {
            $pdo->exec("DELETE FROM $t");
            // MariaDB/MySQL không tự đặt lại AUTO_INCREMENT khi DELETE → đặt lại để ID mẫu luôn bắt đầu từ 1.
            try {
                $pdo->exec("ALTER TABLE $t AUTO_INCREMENT = 1");
            } catch (\Throwable $e) {
                // bỏ qua nếu bảng không cho phép đặt lại
            }
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        return;
    }
    $pdo->exec('PRAGMA foreign_keys = OFF');
    foreach ($tables as $t) $pdo->exec("DELETE FROM $t");
    $hasSeq = (bool)$pdo->query("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name='sqlite_sequence'")->fetchColumn();
    if ($hasSeq) $pdo->exec("DELETE FROM sqlite_sequence WHERE name IN ('" . implode("','", $tables) . "')");
    $pdo->exec('PRAGMA foreign_keys = ON');
}

function db(): PDO
{
    return Database::pdo();
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

/** Sinh mã chứng từ: tiền tố + ngày + số thứ tự 4 chữ số */
function doc_no(string $prefix, string $table, string $column): string
{
    $day = date('ymd');
    $pattern = $prefix . $day . '%';
    $st = db()->prepare("SELECT $column FROM $table WHERE $column LIKE ? ORDER BY $column DESC LIMIT 1");
    $st->execute([$pattern]);
    $last = (string)($st->fetchColumn() ?: '');
    $n = $last ? (int)substr($last, -4) + 1 : 1;
    return $prefix . $day . str_pad((string)$n, 4, '0', STR_PAD_LEFT);
}

function user_fullname(): string
{
    return (string)(Auth::user()['full_name'] ?? '');
}

function dashboard_url(): string
{
    return url('/dashboard');
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function input(string $key, mixed $default = null): mixed
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function int_input(string $key, int $default = 0): int
{
    return (int)input($key, $default);
}

function role_label(string $role): string
{
    return match ($role) {
        'admin' => t('role.admin'),
        'manager' => t('role.manager'),
        'cashier' => t('role.cashier'),
        default => $role,
    };
}

function table_status_label(string $status): string
{
    return match ($status) {
        'free' => t('table.free'),
        'occupied' => t('table.occupied'),
        'reserved' => t('table.reserved'),
        'merged' => t('table.merged'),
        default => $status,
    };
}

function payment_label(string $type): string
{
    return match ($type) {
        'cash' => t('pay.cash'),
        'card_domestic' => t('pay.card_domestic'),
        'card_intl' => t('pay.card_intl'),
        'transfer' => t('pay.transfer'),
        'room' => t('pay.room'),
        default => $type,
    };
}

function status_label(string $s): string
{
    return match ($s) {
        'open' => t('sale.status.open'),
        'paid' => t('sale.status.paid'),
        'void' => t('sale.status.void'),
        'returned' => t('sale.status.returned'),
        'pending' => t('sale.status.pending'),
        default => $s,
    };
}

function qr_svg(string $text, int $size = 96): string
{
    // QR dạng ảnh mô phỏng (không thay thế mã QR thật) – dùng SVG tự sinh từ hash để hiển thị chứng từ.
    $hash = hash('sha256', $text);
    $cells = 21;
    $cellSize = $size / $cells;
    $svg = "<svg xmlns='http://www.w3.org/2000/svg' width='$size' height='$size' viewBox='0 0 $size $size'>";
    $svg .= "<rect width='$size' height='$size' fill='#fff'/>";
    for ($y = 0; $y < $cells; $y++) {
        for ($x = 0; $x < $cells; $x++) {
            $bit = hexdec($hash[($x + $y * $cells) % 64]) & 1;
            $finder = (
                ($x < 7 && $y < 7) || ($x >= $cells - 7 && $y < 7) || ($x < 7 && $y >= $cells - 7)
                || (($x < 7 && $y < 7) && false)
            );
            if ($finder) {
                $border = ($x === 0 || $y === 0 || $x === 6 || $y === 6 || $x === $cells - 1 || $y === $cells - 1 || $x === $cells - 7 || $y === $cells - 7);
                $inner = ($x >= 2 && $x <= 4 && $y >= 2 && $y <= 4) || ($x >= $cells - 5 && $x <= $cells - 3 && $y >= 2 && $y <= 4) || ($x >= 2 && $x <= 4 && $y >= $cells - 5 && $y <= $cells - 3);
                $bit = $border || $inner ? 1 : 0;
            }
            if ($bit) {
                $svg .= sprintf("<rect x='%.2f' y='%.2f' width='%.2f' height='%.2f' fill='#0A84FF'/>",
                    $x * $cellSize, $y * $cellSize, $cellSize, $cellSize);
            }
        }
    }
    return $svg . '</svg>';
}