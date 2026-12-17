<?php
// bootstrap/autoload.php — autoload tối giản, không cần Composer.
// App\LoginController           -> app/LoginController.php
// App\Modules\Order\OrderService-> app/modules/Order/OrderService.php

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) return;
    $relative = substr($class, strlen($prefix));
    $relative = str_replace('\\', '/', $relative);
    $direct = dirname(__DIR__) . '/app/' . $relative . '.php';
    // Thư mục thật là app/modules (chữ thường) — Linux phân biệt hoa/thường.
    if (!is_file($direct) && str_starts_with($relative, 'Modules/')) {
        $direct = dirname(__DIR__) . '/app/modules/' . substr($relative, strlen('Modules/')) . '.php';
    }
    if (is_file($direct)) {
        require_once $direct;
    }
});