<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src;

use Nomen\Src\NomenCode\Blocks;
use Nomen\Src\NomenCode\Engine;
use Nomen\Src\NomenCode\Html;
use Nomen\Src\NomenCode\Templates;

/**
 * NomenCode 3.7：控制行、原生行内 / 块级语法、模板展开、安全 HTML、语言分层。
 *
 * 控制行一行一条，`@name|key=value|...`；插件登记过的名字才会被当成指令，其余 @ 开头的
 * 文本原样保留。`@redirect` 是核心自带的指令，状态码写法与 C 版一致，由 NomenCode::redirect() 归一。
 * 原生行内用 `{b}...{/b}` / `{link:...}`，块级用 `::` 开头。
 * `{{Name|arg}}` 从 nomencode.template 钩子取正文展开，`{{{name|default}}}` 取调用参数。
 * Markdown / wikitext 兼容不在核心，由插件自己的渲染器处理；HTML 按白名单过滤后可以写。
 * `<offnomen>...</offnomen>` 里的内容不解析，标签本身从输出里去掉。
 * 装了 NomenCode 可执行文件可以在 config/nomencode.php 里切到 C 解析，缓存和行为仍是这一层。
 */
class NomenCode
{
    public const LANGUAGE_VERSION = '3.7';

    private const CACHE_VERSION = 5;

    private const DEFAULT_TTL = 3600;

    private const RENDER_TTL = 3600;

    private const RENDER_CACHE_VERSION = 7;

    private const LINK_TTL = 3600;

    private const LINK_CACHE_VERSION = 1;

    /** @var array<string, array{bare: bool, strip: bool}> */
    private static array $registered = [];

    /** @var array<string, array{bare: bool, strip: bool}>|null */
    private static ?array $resolved = null;

    /** @var array<string, callable> */
    private static array $tags = [];

    /** @var array<string, callable> */
    private static array $functions = [];

    /** @var array<string, mixed>|null */
    private static ?array $config = null;

    /**
     * @param array{bare?: bool, strip?: bool} $options bare 允许不带 @；strip 默认把控制行从正文移除
     */
    public static function register(string $name, array $options = []): void
    {
        $name = strtolower(trim($name));
        if (!preg_match('/^[a-z][a-z0-9_-]*$/', $name)) {
            error_log('[nomencode] 指令名不合法：' . $name);
            return;
        }

        self::$registered[$name] = [
            'bare'  => !empty($options['bare']),
            'strip' => ($options['strip'] ?? true) !== false,
        ];
        self::$resolved = null;
    }

    /** 指令的别名，给插件作者一个和标签 / 函数一致的入口。 */
    public static function registerDirective(string $name, array $options = []): void
    {
        self::register($name, $options);
    }

    /** 注册原生标签：{name}内容{/name}。回调返回字符串按纯文本转义，返回 ['html' => ...] 原样输出。 */
    public static function registerTag(string $name, callable $handler): void
    {
        $name = strtolower(trim($name));
        if (!preg_match('/^[a-z][a-z0-9-]*$/', $name)) {
            error_log('[nomencode] 标签名不合法：' . $name);
            return;
        }

        self::$tags[$name] = $handler;
    }

    /** 注册原生函数：{name:arg|arg}。返回值规则和 registerTag 一样。 */
    public static function registerFunction(string $name, callable $handler): void
    {
        $name = strtolower(trim($name));
        if (!preg_match('/^[a-z][a-z0-9-]*$/', $name)) {
            error_log('[nomencode] 函数名不合法：' . $name);
            return;
        }

        self::$functions[$name] = $handler;
    }

    /** @return array<string, callable> */
    public static function tags(): array
    {
        $map = self::$tags;
        $extra = Hooks::filter('nomencode.tags', []);

        foreach ((array)$extra as $name => $handler) {
            if (!is_string($name) || !is_callable($handler)) {
                continue;
            }
            $name = strtolower(trim($name));
            if ($name !== '' && preg_match('/^[a-z][a-z0-9-]*$/', $name)) {
                $map[$name] = $handler;
            }
        }

        ksort($map);

        return $map;
    }

    /** @return array<string, callable> */
    public static function functions(): array
    {
        $map = self::$functions;
        $extra = Hooks::filter('nomencode.functions', []);

        foreach ((array)$extra as $name => $handler) {
            if (!is_string($name) || !is_callable($handler)) {
                continue;
            }
            $name = strtolower(trim($name));
            if ($name !== '' && preg_match('/^[a-z][a-z0-9-]*$/', $name)) {
                $map[$name] = $handler;
            }
        }

        ksort($map);

        return $map;
    }

    public static function tag(string $name): ?callable
    {
        return self::tags()[strtolower(trim($name))] ?? null;
    }

    public static function function(string $name): ?callable
    {
        return self::functions()[strtolower(trim($name))] ?? null;
    }

    /** @return array<string, array{bare: bool, strip: bool}> */
    public static function directives(): array
    {
        if (self::$resolved !== null) {
            return self::$resolved;
        }

        $map = ['redirect' => ['bare' => false, 'strip' => true]] + self::$registered;
        $extra = Hooks::filter('nomencode.directives', []);

        foreach ((array)$extra as $key => $value) {
            if (is_int($key) && is_string($value)) {
                $name = $value;
                $options = [];
            } elseif (is_string($key) && is_array($value)) {
                $name = $key;
                $options = $value;
            } else {
                continue;
            }

            $name = strtolower(trim($name));
            if ($name === '' || !preg_match('/^[a-z][a-z0-9_-]*$/', $name)) {
                continue;
            }

            $map[$name] = [
                'bare'  => !empty($options['bare']),
                'strip' => ($options['strip'] ?? true) !== false,
            ];
        }

        ksort($map);

        return self::$resolved = $map;
    }

    /** @return array<string, mixed> */
    public static function config(): array
    {
        if (self::$config !== null) {
            return self::$config;
        }

        $file = dirname(__DIR__) . '/config/nomencode.php';
        $config = is_file($file) ? require $file : [];

        return self::$config = array_replace([
            'engine'          => 'php',
            'socket'          => '',
            'endpoint'        => '',
            'binary'          => '',
            'templates'       => true,
            'template_depth'  => 16,
            'timeout'         => 1.5,
            'html'            => true,
            'redirect_status' => 301,
        ], is_array($config) ? $config : []);
    }

    /** 版本页显示用：PHP 版是语言版本，C 版直接读二进制自己的版本。 */
    public static function versionLabel(): string
    {
        if (!Engine::isActive()) {
            return self::LANGUAGE_VERSION . ' (PHP Edition)';
        }

        return (Engine::version() ?? self::LANGUAGE_VERSION) . ' (C Edition)';
    }

    /**
     * 解析一条正文，结果会被缓存（默认一小时）；插件可以用
     * nomencode.cache.ttl / nomencode.cache.key / nomencode.parse 接管。
     *
     * @param array<string, mixed> $context
     * @return array{text: string, directives: array<int, array{name: string, args: array<string, string>, positional: array<int, string>, raw: string, line: int}>, escaped?: array<string, string>}
     */
    public static function parse(string $text, array $context = []): array
    {
        $text = self::expandTemplates($text, $context);
        $ttl = (int)Hooks::filter('nomencode.cache.ttl', self::DEFAULT_TTL, $context);
        $key = 'nomencode:parse:v' . self::CACHE_VERSION . ':' . self::signature() . ':'
            . self::templateSignature() . ':' . sha1($text);
        $key = (string)Hooks::filter('nomencode.cache.key', $key, $text, $context);

        $parsed = $ttl > 0 ? Cache::get($key) : null;
        if (!is_array($parsed) || !isset($parsed['text'], $parsed['directives'])) {
            $parsed = self::parseNow($text);
            if ($ttl > 0) {
                Cache::put($key, $parsed, $ttl);
            }
        }

        $filtered = Hooks::filter('nomencode.parse', $parsed, $context);

        return is_array($filtered) ? $filtered : $parsed;
    }

    /**
     * @param array{text?: string, directives?: array} $parsed
     * @return array{name: string, args: array<string, string>, positional: array<int, string>, raw: string, line: int}|null
     */
    public static function first(array $parsed, string $name): ?array
    {
        foreach ((array)($parsed['directives'] ?? []) as $directive) {
            if (is_array($directive) && (string)($directive['name'] ?? '') === $name) {
                return $directive;
            }
        }

        return null;
    }

    /**
     * 取 `@redirect` 的目标和状态码，写法与 C 版一致。
     *
     * target 写成 `target=` 或第一个位置参数；状态码认 `code=` / `status=` /
     * `permanent` / `temporary`，位置参数里的 301 / 302 也算；`way=` 是 Pages 早期的写法，
     * 仍然认。都没写时用 $default，再退回 config/nomencode.php 的 redirect_status（默认 301）。
     *
     * @param array{text?: string, directives?: array} $parsed
     * @return array{target: string, status: int}|null
     */
    public static function redirect(array $parsed, ?int $default = null): ?array
    {
        $directive = self::first($parsed, 'redirect');
        if ($directive === null) {
            return null;
        }

        $args = (array)($directive['args'] ?? []);
        $positional = array_values((array)($directive['positional'] ?? []));

        $target = trim((string)($args['target'] ?? ''));
        if ($target === '' && $positional !== []) {
            $target = trim((string)array_shift($positional));
        }

        if ($target === '') {
            return null;
        }

        $status = null;
        foreach ($args as $key => $value) {
            if (strtolower((string)$key) === 'target') {
                continue;
            }
            $status = self::redirectCode($value) ?? $status;
        }
        foreach ($positional as $value) {
            $status = self::redirectCode($value) ?? $status;
        }

        $status ??= $default ?? (int)(self::config()['redirect_status'] ?? 301);
        if (!in_array($status, [301, 302], true)) {
            $status = 301;
        }

        return ['target' => $target, 'status' => $status];
    }

    private static function redirectCode(mixed $value): ?int
    {
        $value = is_string($value) ? strtolower(trim($value)) : $value;

        return match ($value) {
            '301', 'permanent', 301 => 301,
            '302', 'temporary', 302 => 302,
            default => null,
        };
    }

    /**
     * 渲染成 HTML。只认原生 `{}` / `::` 语法；链接解析和整段 HTML 都带缓存，
     * 插件可以用 nomencode.* 钩子接管。
     *
     * @param array<string, mixed> $context
     */
    public static function render(string $text, array $context = []): string
    {
        $text = self::expandTemplates($text, $context);
        $ttl = (int)Hooks::filter('nomencode.render.cache.ttl', self::RENDER_TTL, $context);
        $key = 'nomencode:render:v' . self::RENDER_CACHE_VERSION . ':' . self::LANGUAGE_VERSION . ':'
            . self::extensionSignature() . ':' . self::templateSignature() . ':'
            . (Engine::isActive() ? 'c' : 'php') . ':' . I18n::locale() . ':'
            . sha1($text) . ':' . self::contextHash($context);
        $key = (string)Hooks::filter('nomencode.render.cache.key', $key, $text, $context);

        $html = $ttl > 0 ? Cache::get($key) : null;
        if (!is_string($html)) {
            $parsed = self::parseNow($text, !Engine::isActive(), Engine::isActive());
            // 裸 HTML / ::html 必须走 PHP 的白名单过滤，C 进程只负责转义
            $needsPhp = str_contains($text, '::html')
                || preg_match('/<\/?[A-Za-z][A-Za-z0-9-]*(?:\s|\/?>)/', $text) === 1;
            if (!$needsPhp && Engine::isActive() && !str_contains($text, '{{')) {
                $html = Engine::render(
                    (string)$parsed['text'],
                    Engine::linkMap((string)$parsed['text'], $context)
                );
            }

            if (!is_string($html)) {
                if (Engine::isActive()) {
                    $parsed = self::parseNow($text, true);
                }
                $renderer = new Blocks($context, (array)($parsed['escaped'] ?? []));
                $html = $renderer->render((string)$parsed['text']);
            }

            if ($ttl > 0) {
                Cache::put($key, $html, $ttl);
            }
        }

        $filtered = Hooks::filter('nomencode.render', $html, $context);

        return is_string($filtered) ? $filtered : $html;
    }

    /** 纯文本：给 CLI、日志、通知这类放不下 HTML 的地方用。 */
    public static function renderText(string $text, array $context = []): string
    {
        $html = self::render($text, $context);
        $html = (string)preg_replace('#<(br|/p|/li|/h[1-6]|/tr|/dd|/dt|/blockquote)>#i', "\n", $html);
        $plain = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = (string)preg_replace('/[ \t]+/', ' ', $plain);
        $plain = (string)preg_replace('/\n{3,}/', "\n\n", $plain);

        return trim($plain);
    }

    /**
     * 二三级标题。id 和 Blocks 渲染出来的一致，Pages 之类的文档渲染器可以直接做目录。
     *
     * @param array<string, mixed> $context
     * @return array<int, array{level: int, id: string, text: string}>
     */
    public static function outline(string $text, array $context = []): array
    {
        $parsed = self::parse($text, $context);
        $lines = explode("\n", (string)($parsed['text'] ?? ''));
        $toc = [];
        $anchors = [];
        $inCode = false;
        $inHtml = false;
        $rawEnd = null;

        foreach ($lines as $line) {
            $trimmed = trim($line);

            if ($rawEnd !== null) {
                if (($rawEnd === 'blank' && $trimmed === '')
                    || ($rawEnd === 'pre' && preg_match('/<\/pre\s*>/i', $line) === 1)
                    || ($rawEnd === 'comment' && str_contains($line, '-->'))) {
                    $rawEnd = null;
                }
                continue;
            }

            if ($inCode || $inHtml) {
                if (preg_match('/^::end\s*$/', $trimmed)) {
                    $inCode = false;
                    $inHtml = false;
                }
                continue;
            }
            if (preg_match('/^::code(?:\s|$)/', $trimmed)) {
                $inCode = true;
                continue;
            }
            if (preg_match('/^::html\s*$/', $trimmed)) {
                $inHtml = true;
                continue;
            }
            if ((bool)(self::config()['html'] ?? true) && ($block = Html::block($line)) !== null) {
                $rawEnd = $block['end'] === 'line' ? null : $block['end'];
                continue;
            }
            if (!preg_match('/^(:{2,6})\s+(.+?)\s*$/', $trimmed, $match)) {
                continue;
            }

            $level = strlen($match[1]);
            if ($level < 2 || $level > 3) {
                continue;
            }

            $plain = Blocks::headingText($match[2]);
            $base = Blocks::slug($plain);
            $id = $base;
            $index = 0;
            while (isset($anchors[$id])) {
                $index++;
                $id = $base . '-' . $index;
            }
            $anchors[$id] = true;
            $toc[] = ['level' => $level, 'id' => $id, 'text' => $plain];
        }

        return $toc;
    }

    /**
     * 内部链接：plugin:slug 走内置规则，站内路径直接用；其余交给 nomencode.link。
     * 解析不到返回 null，渲染层会显示红链。
     *
     * @param array<string, mixed> $context
     */
    public static function resolveLink(string $target, array $context = []): ?string
    {
        $target = trim($target);
        if ($target === '') {
            return null;
        }

        if (preg_match('/^plugin:([a-z0-9_-]+)$/i', $target, $m)) {
            $slug = strtolower($m[1]);
            $manifest = Plugins::all()[$slug] ?? null;
            if ($manifest === null) {
                return null;
            }
            $homepage = trim((string)($manifest['homepage'] ?? ''));
            if ($homepage !== '' && self::safeLink($homepage)) {
                return $homepage;
            }

            return '/special/plugins#plugin-' . rawurlencode($slug);
        }

        if (str_starts_with($target, '//')) {
            return null;
        }

        if (str_starts_with($target, '/') || str_starts_with($target, '#') || str_starts_with($target, '?')) {
            return $target;
        }

        $ttl = (int)Hooks::filter('nomencode.link.cache.ttl', self::LINK_TTL, $target, $context);
        $key = 'nomencode:link:v' . self::LINK_CACHE_VERSION . ':' . I18n::locale() . ':'
            . sha1($target . '|' . self::contextHash($context));
        $key = (string)Hooks::filter('nomencode.link.cache.key', $key, $target, $context);

        $cached = $ttl > 0 ? Cache::get($key) : null;
        if (is_array($cached) && array_key_exists('url', $cached)) {
            return is_string($cached['url']) ? $cached['url'] : null;
        }

        $url = Hooks::filter('nomencode.link', null, $target, $context);
        $url = is_string($url) && self::safeLink($url) ? $url : null;

        if ($ttl > 0) {
            Cache::put($key, ['url' => $url], $ttl);
        }

        return $url;
    }

    /** 模板正文变了，旧解析 / 渲染缓存就不该继续命中。 */
    private static function templateSignature(): string
    {
        $signature = Hooks::filter('nomencode.template.signature', '');

        return is_string($signature) && $signature !== '' ? substr(sha1($signature), 0, 10) : 'none';
    }

    /** @param array<string, mixed> $context */
    private static function expandTemplates(string $text, array $context): string
    {
        if (!str_contains($text, '{{') || self::config()['templates'] === false) {
            return $text;
        }

        try {
            return (new Templates((int)self::config()['template_depth']))->expand($text, $context);
        } catch (\Throwable $e) {
            error_log('[nomencode] 模板展开失败：' . $e->getMessage());

            return $text;
        }
    }

    /** 注册过的标签 / 函数变了，旧渲染缓存就不该继续命中。 */
    private static function extensionSignature(): string
    {
        return substr(sha1(
            implode(',', array_keys(self::tags())) . '|' . implode(',', array_keys(self::functions()))
        ), 0, 10);
    }

    /** @param array<string, mixed> $context */
    private static function contextHash(array $context): string
    {
        $safe = [];
        foreach ($context as $key => $value) {
            if (is_scalar($value) || $value === null || is_array($value)) {
                $safe[$key] = $value;
            }
        }

        return substr(sha1((string)json_encode($safe)), 0, 12);
    }

    private static function safeLink(string $url): bool
    {
        $url = trim($url);
        if ($url === '' || str_starts_with($url, '//')) {
            return false;
        }

        if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $url)) {
            return (bool)preg_match('/^(https?|mailto):/i', $url);
        }

        return str_starts_with($url, '/') || str_starts_with($url, '#') || str_starts_with($url, '?');
    }

    /**
     * @return array{text: string, directives: array<int, array{name: string, args: array<string, string>, positional: array<int, string>, raw: string, line: int}>, escaped: array<string, string>}
     */
    private static function parseNow(string $text, bool $keepEscapes = false, bool $restoreTags = false): array
    {
        $escaped = [];
        $text = (string)preg_replace_callback(
            '/<offnomen\b[^>]*>(.*?)<\/offnomen>/is',
            static function (array $m) use (&$escaped, $restoreTags): string {
                $token = "\x02NOMENCODE" . count($escaped) . "\x03";
                $escaped[$token] = $restoreTags ? $m[0] : $m[1];

                return $token;
            },
            $text
        ) ?? $text;

        $directives = [];
        $out = [];
        $defs = self::directives();
        $inFence = false;
        $inCode = false;
        $inHtml = null;

        foreach (preg_split('/\R/u', $text) ?: [] as $index => $line) {
            $trimmed = trim($line);

            // 裸 HTML 块里的 @ 也是内容，不当指令
            if ($inHtml !== null) {
                if (($inHtml === 'blank' && $trimmed === '')
                    || ($inHtml === 'pre' && preg_match('/<\/pre\s*>/i', $line) === 1)
                    || ($inHtml === 'comment' && str_contains($line, '-->'))) {
                    $inHtml = null;
                }
                $out[] = $line;
                continue;
            }

            // 原生代码块里的 @ 只是代码，不当指令
            if ($inCode) {
                if (preg_match('/^::end\s*$/', $trimmed)) {
                    $inCode = false;
                }
                $out[] = $line;
                continue;
            }

            if (preg_match('/^::code(?:\s|$)/', $trimmed)) {
                $inCode = true;
                $out[] = $line;
                continue;
            }

            if (preg_match('/^(```|~~~)/', $trimmed)) {
                $inFence = !$inFence;
                $out[] = $line;
                continue;
            }

            if ($inFence) {
                $out[] = $line;
                continue;
            }

            if ((bool)(self::config()['html'] ?? true) && ($block = Html::block($line)) !== null) {
                $inHtml = $block['end'] === 'line' ? null : $block['end'];
                $out[] = $line;
                continue;
            }

            $name = null;
            $rawArgs = '';

            // 缩进四格是代码块，不把里面的 @ 当指令
            if (!preg_match('/^( {4}|\t)/', $line)) {
                if (preg_match('/^@([a-z][a-z0-9_.-]*)(.*)$/i', $trimmed, $m)) {
                    $name = strtolower($m[1]);
                    $rawArgs = $m[2];
                } else {
                    foreach ($defs as $defName => $options) {
                        if (empty($options['bare'])) {
                            continue;
                        }
                        if (preg_match('/^' . preg_quote($defName, '/') . '(\||$)/i', $trimmed)) {
                            $name = $defName;
                            $rawArgs = substr($trimmed, strlen($defName));
                            break;
                        }
                    }
                }
            }

            if ($name !== null && isset($defs[$name]) && ($rawArgs === '' || str_starts_with($rawArgs, '|'))) {
                $args = self::args($rawArgs);
                $directives[] = [
                    'name'       => $name,
                    'args'       => $args['named'],
                    'positional' => $args['positional'],
                    'raw'        => $trimmed,
                    'line'       => $index + 1,
                ];

                if ($defs[$name]['strip']) {
                    continue;
                }
            }

            $out[] = $line;
        }

        $text = implode("\n", $out);
        if ($escaped !== [] && !$keepEscapes) {
            $text = strtr($text, $escaped);
        }

        return ['text' => $text, 'directives' => $directives, 'escaped' => $escaped];
    }

    /**
     * @return array{named: array<string, string>, positional: array<int, string>}
     */
    private static function args(string $raw): array
    {
        $named = [];
        $positional = [];

        foreach (explode('|', ltrim($raw, '|')) as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }

            if (preg_match('/^([a-z][a-z0-9_-]*)\s*=\s*(.*)$/i', $part, $m)) {
                $value = trim($m[2]);
                if (strlen($value) >= 2) {
                    $first = $value[0];
                    $last = $value[strlen($value) - 1];
                    if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                        $value = substr($value, 1, -1);
                    }
                }
                $named[strtolower($m[1])] = $value;
                continue;
            }

            $positional[] = $part;
        }

        return ['named' => $named, 'positional' => $positional];
    }

    private static function signature(): string
    {
        $defs = self::directives();
        if ($defs === []) {
            return 'none';
        }

        return substr(sha1((string)json_encode($defs)), 0, 12);
    }
}
