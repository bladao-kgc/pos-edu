<?php
// Router script cho `php -S` — chỉ chuyển request không trỏ tới file tĩnh sang index.php
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$file = __DIR__ . '/public' . $path;
if ($path !== '/' && is_file($file)) {
    return false;               // để PHP built-in server tự trả file tĩnh
}
require __DIR__ . '/public/index.php';