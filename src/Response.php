<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src;

class Response
{
    public static function json($data, int $status = 200): void
    {
        $data = Hooks::filter('response.json', $data, $status, self::requestContext());
        self::hookHeaders('json');
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function redirect(string $url, int $status = 302): void
    {
        $target = Url::to($url);
        $filtered = Hooks::filter('response.redirect', $target, $status, self::requestContext());
        if (is_string($filtered) && trim($filtered) !== '') {
            $target = $filtered;
        } elseif (!is_string($filtered)) {
            error_log('[Hooks] response.redirect 的返回值不是字符串，按原跳转地址处理');
        }

        if (!self::isSafeRedirectTarget($target)) {
            error_log('[Response] 拒绝不安全的跳转地址: ' . $target);
            $target = '/';
        }

        self::hookHeaders('redirect');
        http_response_code($status);
        header('Location: ' . $target);
        exit;
    }

    /** 只放行站内路径和带 scheme 的绝对地址，挡掉协议相对地址、反斜杠和脚本类 scheme */
    public static function isSafeRedirectTarget(string $target): bool
    {
        $target = trim($target);
        if ($target === '' || preg_match('/[\x00-\x1F\x7F]/', $target)) {
            return false;
        }
        if ($target[0] === '/') {
            return !str_starts_with($target, '//') && !str_contains($target, '\\');
        }
        $scheme = parse_url($target, PHP_URL_SCHEME);
        if (!is_string($scheme) || $scheme === '') {
            return false;
        }
        return !in_array(strtolower($scheme), ['javascript', 'data', 'file', 'vbscript', 'blob'], true);
    }

    public static function view(string $template, array $data = [], string $layout = 'default'): void
    {
        if (!function_exists('t')) {
            require_once __DIR__ . '/I18n.php';
        }
        $filtered = Hooks::filter('view.data', $data, $template, $layout);
        if (is_array($filtered)) {
            $data = $filtered;
        } else {
            error_log('[Hooks] view.data 的返回值不是数组，按原始数据渲染');
        }
        extract($data);
        $templatePath = Skins::template($template);

        if ($templatePath === null) {
            self::error(500, "模板 {$template} 不存在");
            return;
        }

        ob_start();
        require $templatePath;
        $content = ob_get_clean();

        // 模板里设的 $title 也在当前作用域里，交给 Meta 拼 og:title
        Meta::setTitle(isset($title) ? (string)$title : '');

        $layoutFile = Skins::layoutFile($layout);
        if ($layoutFile === null) {
            self::error(500, "皮肤里没有 layout: {$layout}");
            return;
        }

        // 加载层必须出现在 body 最前面；模板只知道「需要」，由这里挂到
        // layout.body.start，皮肤布局无论怎么排都不会先画天空 / 头部。
        if (Loading::needed()) {
            Hooks::add('layout.body.start', static function (string $html): string {
                return $html . Loading::html();
            }, 0, 'core');
        }

        // 布局在 skins/<slug>/layouts/ 下，公共片段仍从 templates/ 取。
        // 布局渲染也进缓冲：中途抛异常（比如数据库挂了）时半截页面留在缓冲里，
        // 由全局处理器丢掉并换成干净的 500，而不是把 200 + 半截 HTML 发给访客
        ob_start();
        require $layoutFile;
        $html = (string)ob_get_clean();
        $html = Url::filterHtml($html);
        $html = (string)Hooks::filter('response.html', $html, $layout);
        $html = StaticAssets::rewriteHtml($html);

        if (Hooks::filter('response.minify', true, $layout) !== false) {
            $html = Html::minify($html);
        }

        self::hookHeaders('view');
        echo $html;
    }

    public static function viewPartial(string $template, array $data = []): string
    {
        if (!function_exists('t')) {
            require_once __DIR__ . '/I18n.php';
        }
        extract($data);
        $templatePath = Skins::template($template);

        if ($templatePath === null) {
            return '';
        }

        ob_start();
        require $templatePath;
        return ob_get_clean();
    }

    public static function error(int $code, string $message = ''): void
    {
        // 独立渲染器：不碰语言包 / 皮肤 / 数据库，报错这步自己不能再二次炸掉。
        // show() 内部会 exit —— 调用方靠这个守卫，后面不会继续执行
        ErrorPage::show($code, $message);
    }

    /**
     * 插件追加 HTTP 头（CSP、X-Robots-Tag、HSTS 这类）。
     * $kind 是 view / json / redirect，方便插件只处理其中一种。
     */
    private static function hookHeaders(string $kind): void
    {
        if (headers_sent()) {
            return;
        }

        $headers = Hooks::filter('http.headers', [], $kind);

        foreach ((array)$headers as $name => $value) {
            if (!is_string($name) || !preg_match('/^[A-Za-z0-9!#$%&\'*+.^_`|~-]+$/', $name)) {
                continue;
            }

            if (is_array($value)) {
                foreach ($value as $one) {
                    $one = self::cleanHeaderValue($one);
                    if ($one !== '') {
                        header($name . ': ' . $one, false);
                    }
                }
                continue;
            }

            $one = self::cleanHeaderValue($value);
            if ($one !== '') {
                header($name . ': ' . $one, true);
            }
        }
    }

    private static function cleanHeaderValue(mixed $value): string
    {
        if (!is_scalar($value) && $value !== null) {
            return '';
        }

        return trim(str_replace(["\r", "\n"], '', (string)$value));
    }

    /** 给出口钩子的稳定上下文：只放请求方法与路径，不塞路由 / 控制器内部对象 */
    private static function requestContext(): array
    {
        $uri = (string)($_SERVER['REQUEST_URI'] ?? '');
        $method = (string)($_SERVER['REQUEST_METHOD'] ?? '');
        if ($method === '') {
            $method = PHP_SAPI === 'cli' ? 'CLI' : 'GET';
        }

        return [
            'method' => strtoupper($method),
            'path'   => (string)(parse_url($uri, PHP_URL_PATH) ?: '/'),
            'ajax'   => !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
                && strtolower((string)$_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest',
        ];
    }
}
