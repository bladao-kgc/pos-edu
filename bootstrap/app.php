<?php
// bootstrap/app.php — điểm khởi động chung cho web và CLI (seed/migrate)
declare(strict_types=1);

require __DIR__ . '/boot_env.php';
require __DIR__ . '/autoload.php';

date_default_timezone_set(env_get('APP_TZ', 'Asia/Ho_Chi_Minh'));
mb_internal_encoding('UTF-8');

if (env_get('APP_ENV', 'production') === 'local') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

spl_autoload_register(function (string $class): void {
    if (!str_starts_with($class, 'Core\\')) return;
    $file = dirname(__DIR__) . '/core/' . str_replace('\\', '/', substr($class, 5)) . '.php';
    if (is_file($file)) require_once $file;
});

if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => (($_SERVER['HTTPS'] ?? '') !== ''),
    ]);
    session_name('POSEDU');
    session_start();
}

require_once dirname(__DIR__) . '/core/helpers.php';
if (!function_exists('icon')) {
    require_once dirname(__DIR__) . '/app/views/partials/icons.php';
}