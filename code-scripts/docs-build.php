#!/usr/bin/env php
<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

$root = dirname(__DIR__);
$args = array_slice($argv, 1);

if (in_array('--help', $args, true) || in_array('-h', $args, true)) {
    echo '用法：php code-scripts/docs-build.php [--check] [--bin=<nomencode>]', PHP_EOL, PHP_EOL;
    echo '  把 .nomen 源生成同名 .md（README.nomen 和 docs/ 下的手写文档）', PHP_EOL;
    echo '  --check   只比对，不改文件；有差异退出码 1', PHP_EOL;
    echo '  --bin=    指定 nomencode 可执行文件；默认读 NOMENCODE_BIN，再找 ../NomenCode/build/', PHP_EOL;
    exit(0);
}

$check = in_array('--check', $args, true);
$bin = '';
foreach ($args as $arg) {
    if (str_starts_with($arg, '--bin=')) {
        $bin = trim(substr($arg, 6));
    }
}
if ($bin === '') {
    $bin = (string)getenv('NOMENCODE_BIN');
}
if ($bin === '') {
    foreach ([
        dirname($root) . '/NomenCode/build/nomencode.exe',
        dirname($root) . '/NomenCode/build/nomencode',
        $root . '/build/nomencode.exe',
        $root . '/build/nomencode',
    ] as $candidate) {
        if (is_file($candidate)) {
            $bin = $candidate;
            break;
        }
    }
}
if ($bin === '') {
    $bin = 'nomencode';
}
$probe = [];
exec(escapeshellarg($bin) . ' version 2>&1', $probe, $probeCode);
if ($probeCode !== 0) {
    fwrite(STDERR, '找不到可用的 nomencode：' . $bin . PHP_EOL);
    fwrite(STDERR, '用 --bin= 或 NOMENCODE_BIN 指定可执行文件。' . PHP_EOL);
    exit(2);
}

$sources = [];
foreach (['README.nomen', 'INSTALL.nomen', 'SECURITY.nomen'] as $name) {
    if (is_file($root . '/' . $name)) {
        $sources[] = $name;
    }
}
$docsDir = $root . '/docs';
if (is_dir($docsDir)) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($docsDir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        if (strtolower($file->getExtension()) !== 'nomen') {
            continue;
        }
        $sources[] = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
    }
}
sort($sources);

$changed = [];
foreach ($sources as $rel) {
    $source = $root . '/' . $rel;
    $target = preg_replace('/\.nomen$/', '.md', $source);
    $sourceContent = (string)file_get_contents($source);
    if (str_starts_with($sourceContent, '<!-- docgen: plain markdown')) {
        // docgen 生成的参考手册是纯 markdown 内容（源是代码注释），原样复制成 .md，去掉标记行
        $md = preg_replace('/^<!-- docgen: plain markdown.*\R/', '', $sourceContent, 1);
    } else {
        $tmp = $target . '.docs-build.tmp';
        $output = [];
        exec(escapeshellarg($bin) . ' md ' . escapeshellarg($source) . ' -o ' . escapeshellarg($tmp) . ' 2>&1', $output, $code);
        if ($code !== 0) {
            @unlink($tmp);
            fwrite(STDERR, '转换失败：' . $rel . PHP_EOL . implode(PHP_EOL, $output) . PHP_EOL);
            exit(1);
        }
        $md = (string)file_get_contents($tmp);
        // nomencode md 会把任务列表的 [ ] 转义成 \[ \]，GitHub 上就不再渲染勾选框
        $md = preg_replace('/^([ \t]*[-*+] )\\\\\[([ xX])\\\\\]/m', '$1[$2]', $md);
        @unlink($tmp);
    }
    if (is_file($target) && (string)file_get_contents($target) === $md) {
        continue;
    }
    $changed[] = substr($target, strlen($root) + 1);
    if (!$check) {
        file_put_contents($target, $md);
    }
}

if ($changed) {
    if ($check) {
        echo '有 ', count($changed), ' 个和 .nomen 源不一致：', PHP_EOL;
    } else {
        echo '已更新 ', count($changed), ' 个文件：', PHP_EOL;
    }
    foreach ($changed as $rel) {
        echo '  - ', $rel, PHP_EOL;
    }
} else {
    echo '文档已是最新。', PHP_EOL;
}

exit($check && $changed ? 1 : 0);
