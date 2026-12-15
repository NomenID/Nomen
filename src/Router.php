<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src;

class Router
{
    /** @var array<string, array<string, array{handler: callable|array, middleware: string[]}>> */
    private array $routes = [];

    public function get(string $path, callable|array $handler, array $middleware = []): self
    {
        $this->routes['GET'][$path] = ['handler' => $handler, 'middleware' => $middleware];
        return $this;
    }

    public function post(string $path, callable|array $handler, array $middleware = []): self
    {
        $this->routes['POST'][$path] = ['handler' => $handler, 'middleware' => $middleware];
        return $this;
    }

    public function any(string $path, callable|array $handler, array $middleware = []): self
    {
        $this->routes['GET'][$path] = ['handler' => $handler, 'middleware' => $middleware];
        $this->routes['POST'][$path] = ['handler' => $handler, 'middleware' => $middleware];
        return $this;
    }

    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];

        if (Url::queryMode()) {
            // 没有伪静态：所有页面请求都落在 index.php 上，路径从 ?page= 里取
            $page = $_GET['page'] ?? '';
            $uri = '/' . trim(is_string($page) ? $page : '', '/');
        } else {
            $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

            // 去掉 base path
            $base = dirname($_SERVER['SCRIPT_NAME']);
            if ($base !== '/' && $base !== '\\') {
                $uri = substr($uri, strlen($base));
            }
            $uri = '/' . trim($uri, '/');
        }

        // 请求级扩展点：插件可以在这里做维护页、IP 拦截、整站跳转。
        // 返回 false = 已处理（插件自己输出响应），不再往下匹配路由。
        if (Hooks::run('request.before', [$method, $uri]) === false) {
            return;
        }

        // 尝试精确匹配
        if (isset($this->routes[$method][$uri])) {
            $this->call($this->routes[$method][$uri]);
            return;
        }

        // 尝试带参数的路由匹配
        foreach ($this->routes[$method] ?? [] as $pattern => $route) {
            if (preg_match($this->compile($pattern), $uri, $matches)) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                $this->call($route, $params);
                return;
            }
        }

        // 没有命中：给插件一次兜底机会（自定义固定链接、旧地址跳转这类）
        if (Hooks::run('route.not_found', [$method, $uri]) === false) {
            return;
        }

        Response::error(404);
    }

    /**
     * 路由模式编译：{name} 匹配一段，{path:.*} 可以匹配多段（插件静态资源用）。
     * 静态部分一律转义，别让路径里的点号、括号变成正则元字符。
     */
    private function compile(string $pattern): string
    {
        $parts = preg_split('/(\{\w+(?::[^}]+)?\})/', $pattern, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $regex = '';

        foreach ($parts as $part) {
            if (preg_match('/^\{(\w+)(?::([^}]+))?\}$/', $part, $m)) {
                $regex .= '(?P<' . $m[1] . '>' . ($m[2] ?? '[^/]+') . ')';
            } else {
                $regex .= preg_quote($part, '#');
            }
        }

        return '#^' . $regex . '$#';
    }

    private function call(array $route, array $params = []): void
    {
        if (!self::passMiddleware($route['middleware'])) {
            return;
        }

        $handler = $route['handler'];

        if (is_array($handler)) {
            [$class, $method] = $handler;
            $controller = new $class();
            call_user_func_array([$controller, $method], $params);
        } else {
            call_user_func_array($handler, $params);
        }
    }

    /**
     * 依次执行路由中间件
     *
     * 返回 false 表示请求已被中间件拦截（响应已输出，无需再进控制器）
     */
    private static function passMiddleware(array $middleware): bool
    {
        foreach ($middleware as $name) {
            // can:<ability> 或 can:<a>|<b> —— 任一能力通过即可（只认能力，不认角色）
            if (str_starts_with($name, 'can:')) {
                $abilities = array_values(array_filter(
                    array_map('trim', explode('|', substr($name, 4))),
                    static fn(string $ability): bool => $ability !== ''
                ));
                if ($abilities === [] || !Gate::canAny($abilities)) {
                    Response::error(403);
                    return false;
                }
                continue;
            }

            switch ($name) {
                case 'auth':
                    if (!Session::get('user_id')) {
                        Response::redirect('/login?redirect_to=' . urlencode($_SERVER['REQUEST_URI']));
                        return false;
                    }
                    break;

                case 'admin':
                    // 每次查库判定，不信 session 里的 role 快照（降权后旧会话仍带着 admin）。
                    // 等价于 can:admin.access，保留旧名是为了现有插件一行不用改。
                    if (!Gate::can('admin.access')) {
                        Response::error(403);
                        return false;
                    }
                    break;

                default:
                    // 名字写错时必须拒绝，不能放行
                    error_log('[Router] 未知中间件: ' . $name);
                    Response::error(500);
                    return false;
            }
        }

        return true;
    }

    public static function isAdmin(): bool
    {
        return Gate::can('admin.access');
    }
}
