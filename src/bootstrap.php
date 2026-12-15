<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

// 统一启动：加载 .env、Composer 依赖和自动加载。Web 入口与 CLI 共用。

$root = dirname(__DIR__);

require_once __DIR__ . '/Env.php';
\Nomen\Src\Env::load($root . '/.env');

if (file_exists($root . '/vendor/autoload.php')) {
    require $root . '/vendor/autoload.php';
}

spl_autoload_register(function (string $class) use ($root) {
    $prefixes = [
        'Nomen\\Src\\' => $root . '/src/',
        'Nomen\\Controllers\\' => $root . '/controllers/',
    ];

    foreach ($prefixes as $prefix => $baseDir) {
        if (strpos($class, $prefix) === 0) {
            $file = $baseDir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (file_exists($file)) {
                require $file;
                return;
            }
        }
    }
});

// 全局兜底：未捕获异常和致命错误都走独立报错页（细节受 APP_DEBUG 控制）
\Nomen\Src\ErrorPage::register();

// 运行环境预检：PHP 版本、必需扩展、被禁用函数不满足时直接给出「不支持当前配置」页
$issues = \Nomen\Src\Environment::check($root);
if ($issues !== []) {
    \Nomen\Src\ErrorPage::configIssue($issues);
}

// 时间口径：PHP 默认 UTC，库里也存 UTC；显示时再转站点 / 用户时区
\Nomen\Src\Time::boot();

// 核心给出的 head meta，皮肤经 layout.head 钩子拿到；优先级 1，排在插件追加的内容前面
\Nomen\Src\Hooks::add(
    'layout.head',
    static fn(string $html, string $layout = 'default'): string => $html . \Nomen\Src\Meta::head($layout),
    1
);
