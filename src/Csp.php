<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src;

/**
 * CSP 响应头与每请求 nonce。
 *
 * 默认只上报不拦截（config/csp.php 的 mode），因为皮肤和插件里可能还有内联脚本，
 * 直接 enforce 会把别人的站点改坏。站长看一段时间报告再自己切过去。
 */
class Csp
{
    private static ?string $nonce = null;
    private static ?array $config = null;

    public static function nonce(): string
    {
        if (self::$nonce === null) {
            self::$nonce = rtrim(strtr(base64_encode(random_bytes(18)), '+/', '-_'), '=');
        }

        return self::$nonce;
    }

    /** off / report / enforce */
    public static function mode(): string
    {
        $mode = strtolower(trim((string)(self::config()['mode'] ?? 'report')));

        return in_array($mode, ['off', 'report', 'enforce'], true) ? $mode : 'report';
    }

    public static function enabled(): bool
    {
        return self::mode() !== 'off';
    }

    public static function policy(): string
    {
        $parts = [
            "default-src 'self'",
            // 内联脚本必须带 nonce；带 nonce 的页面里 'unsafe-inline' 会被忽略，所以不写
            self::withExtra("script-src 'self' 'nonce-" . self::nonce() . "'", 'script_src'),
            // Vue 会写行内 style，收紧这块收益很小
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: https:",
            "font-src 'self' data:",
            "media-src 'self'",
            self::withExtra("connect-src 'self'", 'connect_src'),
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "object-src 'none'",
            "form-action 'self'",
        ];

        $report = trim((string)(self::config()['report_uri'] ?? ''));
        if ($report !== '') {
            $parts[] = 'report-uri ' . $report;
        }

        return implode('; ', $parts);
    }

    public static function send(): void
    {
        if (!self::enabled() || headers_sent()) {
            return;
        }

        $header = self::mode() === 'enforce'
            ? 'Content-Security-Policy'
            : 'Content-Security-Policy-Report-Only';

        header($header . ': ' . self::policy());
    }

    /**
     * 把站点配置里的额外来源接到指定指令后面。空白和分号会破坏策略，直接跳过。
     */
    private static function withExtra(string $directive, string $key): string
    {
        $list = self::config()[$key] ?? [];
        if (!is_array($list)) {
            return $directive;
        }

        $sources = [];
        foreach ($list as $source) {
            if (!is_string($source)) {
                continue;
            }
            $source = trim($source);
            if ($source === '' || preg_match('/[\s;\r\n]/', $source)) {
                continue;
            }
            $sources[] = $source;
        }

        $sources = array_values(array_unique($sources));

        return $sources === [] ? $directive : $directive . ' ' . implode(' ', $sources);
    }

    /** @return array{mode?: string, report_uri?: string, script_src?: array, connect_src?: array} */
    private static function config(): array
    {
        if (self::$config === null) {
            $file = dirname(__DIR__) . '/config/csp.php';
            $loaded = is_file($file) ? require $file : [];
            self::$config = is_array($loaded) ? $loaded : [];
        }

        return self::$config;
    }

    /**
     * 收浏览器的违规上报。只记指令和页面地址，不落完整 URL 与请求头。
     */
    public static function receive(): void
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $rate = RateLimiter::check('csp:report:' . $ip, 60, 3600);
        if (!$rate['allowed']) {
            http_response_code(204);
            exit;
        }

        $raw = (string)file_get_contents('php://input', false, null, 0, 16384);
        $data = json_decode($raw, true);
        $report = is_array($data) ? ($data['csp-report'] ?? $data[0] ?? $data) : null;

        if (is_array($report)) {
            $directive = (string)($report['effective-directive'] ?? $report['violated-directive'] ?? '');
            $blocked = (string)($report['blocked-uri'] ?? '');
            $page = (string)($report['document-uri'] ?? '');

            // 页面地址只留站点内的路径，去掉查询串（里面可能有令牌）
            $path = (string)parse_url($page, PHP_URL_PATH);
            error_log('[CSP] ' . ($directive !== '' ? $directive : 'unknown')
                . ' blocked ' . mb_substr($blocked, 0, 120, 'UTF-8')
                . ' on ' . mb_substr($path, 0, 120, 'UTF-8'));
        }

        http_response_code(204);
        exit;
    }
}
