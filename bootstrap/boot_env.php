<?php
// boot_env.php — nạp cấu hình .env và các hàm tiện ích cấp thấp (không phụ thuộc Composer).
// File này chỉ định nghĩa hàm, KHÔNG xuất ra bất kỳ nội dung nào.

function env_file_path(): string
{
    return dirname(__DIR__) . '/.env';
}

function env_load(): void
{
    static $loaded = false;
    if ($loaded) return;
    $loaded = true;
    $path = env_file_path();
    if (!is_file($path)) return;
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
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
        if (getenv($key) === false) {
            putenv("$key=$val");
            $_ENV[$key] = $val;
        }
    }
}

function env_get(string $key, mixed $default = null): mixed
{
    env_load();
    $v = getenv($key);
    if ($v === false || $v === '') return $default;
    return $v;
}

function env_bool(string $key, bool $default = false): bool
{
    $v = env_get($key);
    if ($v === null) return $default;
    return in_array(strtolower((string)$v), ['1', 'true', 'yes', 'on'], true);
}