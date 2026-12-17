<?php
// boot_env.php — nạp cấu hình .env và các hàm tiện ích cấp thấp (không phụ thuộc Composer).
// File này chỉ định nghĩa hàm, KHÔNG xuất ra bất kỳ nội dung nào.

function env_file_path(): string
{
    return dirname(__DIR__) . '/.env';
}

function env_load(): array
{
    // Lưu vào mảng nội bộ thay vì putenv() để tương thích máy chủ aaPanel có disable_functions.
    static $vars = null;
    if ($vars !== null) return $vars;
    $vars = [];
    $path = env_file_path();
    if (is_file($path)) {
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || $line[0] === ';') continue;
            $pos = strpos($line, '=');
            if ($pos === false) continue;
            $key = trim(substr($line, 0, $pos));
            $val = trim(substr($line, $pos + 1));
            if ($val !== '' && ($val[0] === '"' || $val[0] === "'")) {
                $val = substr($val, 1, -1);
            }
            $vars[$key] = $val;
        }
    }
    return $vars;
}

function env_get(string $key, mixed $default = null): mixed
{
    if (function_exists('getenv')) {
        $v = getenv($key);
        if ($v !== false && $v !== '') return $v;
    }
    $vars = env_load();
    if (array_key_exists($key, $vars) && $vars[$key] !== '') return $vars[$key];
    return $default;
}

function env_bool(string $key, bool $default = false): bool
{
    $v = env_get($key);
    if ($v === null) return $default;
    return in_array(strtolower((string)$v), ['1', 'true', 'yes', 'on'], true);
}