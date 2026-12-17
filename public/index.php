<?php
// public/index.php — Front Controller (kiến trúc 3 tầng: presentation -> logic -> data)
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap/app.php';

use Core\Auth;
use Core\Router;

$router = new Router();

$router->use(function (string $method, string $path) {
    if (in_array($path, ['/login'], true)) return true;
    if (!Auth::check()) {
        if (str_starts_with($path, '/api/') || $method === 'POST') {
            http_response_code(401);
            if (str_starts_with($path, '/api/')) json_out(['error' => 'unauthenticated'], 401);
            redirect('/login');
        }
        redirect('/login');
    }
    $_SESSION['last_activity'] = time();
    return true;
});

require dirname(__DIR__) . '/routes/web.php';

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');