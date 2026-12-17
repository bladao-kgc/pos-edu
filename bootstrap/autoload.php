<?php
// bootstrap/autoload.php — autoload tối giản, không cần Composer.
// App\LoginController           -> app/LoginController.php
// App\Modules\Order\OrderService-> app/modules/Order/OrderService.php

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) return;
    $relative = substr($class, strlen($prefix));
    $direct = dirname(__DIR__) . '/app/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($direct)) {
        require_once $direct;
    }
});