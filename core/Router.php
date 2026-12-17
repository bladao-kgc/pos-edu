<?php
namespace Core;

final class Router
{
    /** @var array<int, array{method:string,pattern:string,handler:mixed,middleware:array}> */
    private array $routes = [];
    private array $middleware = [];

    public function use(callable $mw): void
    {
        $this->middleware[] = $mw;
    }

    public function get(string $pattern, callable|array $handler, array $mw = []): void
    {
        $this->add('GET', $pattern, $handler, $mw);
    }

    public function post(string $pattern, callable|array $handler, array $mw = []): void
    {
        $this->add('POST', $pattern, $handler, $mw);
    }

    private function add(string $method, string $pattern, callable|array $handler, array $mw): void
    {
        $this->routes[] = ['method' => $method, 'pattern' => $pattern, 'handler' => $handler, 'middleware' => $mw];
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $base = base_path();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base)) ?: '/';
        }
        $path = '/' . trim($path, '/');

        foreach ($this->middleware as $mw) {
            $res = $mw($method, $path);
            if ($res === false) return;
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) continue;
            $params = $this->match($route['pattern'], $path);
            if ($params === null) continue;
            foreach ($route['middleware'] as $mw) {
                if (is_string($mw) && str_starts_with($mw, 'role:')) {
                    Auth::requireRole(array_map('trim', explode(',', substr($mw, 5))));
                } elseif (is_string($mw) && str_starts_with($mw, 'perm:')) {
                    Auth::requireLogin();
                    if (!Auth::can(substr($mw, 5))) {
                        http_response_code(403);
                        view('errors/403', ['title' => 'Không có quyền truy cập']);
                        exit;
                    }
                } elseif (is_callable($mw)) {
                    if ($mw(...array_values($params)) === false) return;
                }
            }
            $handler = $route['handler'];
            if (is_array($handler)) {
                [$class, $fn] = $handler;
                $obj = is_string($class) ? new $class() : $class;
                $obj->$fn(...array_values($params));
            } else {
                $handler(...array_values($params));
            }
            return;
        }
        http_response_code(404);
        view('errors/404', ['title' => 'Không tìm thấy trang']);
    }

    private function match(string $pattern, string $path): ?array
    {
        $regex = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', $pattern);
        $regex = '#^' . $regex . '$#';
        if (!preg_match($regex, $path, $m)) return null;
        return array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
    }
}