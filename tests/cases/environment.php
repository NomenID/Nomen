<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

use Nomen\Src\Environment;
use Nomen\Src\ErrorPage;
use Nomen\Src\SiteHealth;

/** @return array{0: int, 1: string, 2: string} */
function environment_run_php(string $code, array $args = []): array
{
    $cmd = array_merge([PHP_BINARY], $args, ['-r', $code]);
    $proc = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($proc)) {
        throw new RuntimeException('无法启动 PHP 子进程');
    }
    $out = (string)stream_get_contents($pipes[1]);
    $err = (string)stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exit = proc_close($proc);

    return [$exit, $out, $err];
}

test('环境要求：支持 PHP 8.1.X~PHP 8.5.X', static function (): void {
    assertSame('PHP 8.1.X~PHP 8.5.X', Environment::PHP_RANGE);
    assertTrue(Environment::supportedPhp('8.1.0'));
    assertTrue(Environment::supportedPhp('8.5.13'));
    assertTrue(!Environment::supportedPhp('8.0.30'));
    assertTrue(!Environment::supportedPhp('8.6.0'));
});

test('环境要求：disable_functions 解析、去重、小写化', static function (): void {
    assertSame(['putenv', 'exec'], Environment::disabledFunctions(' putenv, EXEC, putenv ,,'));
    assertSame([], Environment::disabledFunctions(''));
});

test('环境诊断：被禁用的函数直接点名', static function (): void {
    $issues = Environment::diagnoseMessage('Call to undefined function putenv()', ['putenv'], []);
    assertSame([['type' => 'disabled_function', 'name' => 'putenv']], $issues);
});

test('环境诊断：缺失扩展从函数名识别，并保留触发函数', static function (): void {
    $issues = Environment::diagnoseMessage('Call to undefined function mb_strlen()', [], ['pdo', 'openssl']);
    assertSame([['type' => 'extension', 'name' => 'mbstring', 'function' => 'mb_strlen']], $issues);
});

test('环境诊断：缺失扩展从类名识别', static function (): void {
    $issues = Environment::diagnoseMessage('Class "ZipArchive" not found', [], ['pdo']);
    assertSame([['type' => 'extension', 'name' => 'zip', 'class' => 'ZipArchive']], $issues);
});

test('环境诊断：PDO 驱动缺失', static function (): void {
    assertSame(
        [['type' => 'extension', 'name' => 'pdo_mysql / pdo_sqlite']],
        Environment::diagnoseMessage('SQLSTATE[HY000]: General error: could not find driver', [], ['pdo'])
    );
    assertSame(
        [['type' => 'database_driver']],
        Environment::diagnoseMessage('could not find driver', [], ['pdo', 'pdo_sqlite'])
    );
});

test('环境诊断：未知函数归为缺失函数', static function (): void {
    $issues = Environment::diagnoseMessage('Call to undefined function no_such_function()', [], []);
    assertSame([['type' => 'missing_function', 'name' => 'no_such_function']], $issues);
});

test('配置报错页：显示标题、链接、禁用函数与缺失扩展', static function (): void {
    $previous = $_COOKIE['nomen_lang'] ?? null;
    $_COOKIE['nomen_lang'] = 'zh-hans';
    try {
        $html = ErrorPage::configHtml([
            ['type' => 'extension', 'name' => 'mbstring', 'function' => 'mb_strlen'],
            ['type' => 'disabled_function', 'name' => 'putenv'],
            ['type' => 'php', 'current' => '8.0.30', 'required' => Environment::PHP_RANGE],
        ]);
    } finally {
        if ($previous === null) unset($_COOKIE['nomen_lang']);
        else $_COOKIE['nomen_lang'] = $previous;
    }

    assertTrue(str_contains($html, 'Nomen 不支持当前配置'), '标题');
    assertTrue(str_contains($html, Environment::DOCS_URL), '环境要求链接');
    assertTrue(str_contains($html, 'mbstring'), '缺失扩展');
    assertTrue(str_contains($html, 'disable_functions'), '禁用函数');
    assertTrue(str_contains($html, 'putenv'), '被禁用的函数名');
    assertTrue(str_contains($html, '8.0.30'), '当前 PHP 版本');
    assertTrue(str_contains($html, Environment::PHP_RANGE), '要求的 PHP 范围');
});

test('站点健康：Nomen 支持项链接到生命周期列表', static function (): void {
    require_once dirname(__DIR__, 2) . '/src/I18n.php';

    $links = SiteHealth::supportLinks();
    assertSame(1, count($links));
    assertSame('https://nomenid.org/w/version-lifecycle', $links[0]['url']);
    assertTrue($links[0]['label'] !== '', '链接文案不能为空');
});

test('预检：必需函数被禁用时输出不支持配置并退出', static function (): void {
    $bootstrap = var_export(dirname(__DIR__, 2) . '/src/bootstrap.php', true);
    [$code, $out, $err] = environment_run_php(
        'require ' . $bootstrap . '; echo "ok";',
        ['-d', 'disable_functions=mb_strlen']
    );
    $text = $out . $err;
    assertTrue($code !== 0, '应该以非 0 退出');
    assertTrue(str_contains($text, 'Nomen does not support this configuration'), $text);
    assertTrue(str_contains($text, 'mb_strlen'), $text);
    assertTrue(str_contains($text, 'disable_functions'), $text);
});

test('预检：禁用 putenv 不再阻止启动', static function (): void {
    $bootstrap = var_export(dirname(__DIR__, 2) . '/src/bootstrap.php', true);
    [$code, $out, $err] = environment_run_php(
        'require ' . $bootstrap . '; echo "ok";',
        ['-d', 'disable_functions=putenv']
    );
    assertSame(0, $code, $err);
    assertTrue(str_contains($out, 'ok'), $out);
});
