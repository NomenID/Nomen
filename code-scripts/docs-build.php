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
    echo '用法：php code-scripts/docs-build.php [--check] [--bin=<nomencode>] [--workers=<n>]', PHP_EOL, PHP_EOL;
    echo '  把 .nomen 源生成同名 .md（README.nomen 和 docs/ 下的手写文档）', PHP_EOL;
    echo '  --check      只比对，不改文件；有差异退出码 1', PHP_EOL;
    echo '  --bin=       指定 nomencode 可执行文件；默认读 NOMENCODE_BIN，再找 ../NomenCode/build/', PHP_EOL;
    echo '  --workers=   并行转换进程数，默认 32；也可用 DOCS_BUILD_WORKERS 环境变量', PHP_EOL;
    exit(0);
}

$check = in_array('--check', $args, true);
$bin = '';
$workers = 0;
foreach ($args as $arg) {
    if (str_starts_with($arg, '--bin=')) {
        $bin = trim(substr($arg, 6));
    } elseif (str_starts_with($arg, '--workers=')) {
        $workers = max(1, (int)substr($arg, 10));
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
if ($workers <= 0) {
    $workers = (int)getenv('DOCS_BUILD_WORKERS');
}
if ($workers <= 0) {
    $workers = 32;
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

// 分成两类：docgen（纯 markdown，直接复制）和 NomenCode（要跑转换器）
$changed = [];
$copies = [];
$jobs = [];
foreach ($sources as $rel) {
    $source = $root . '/' . $rel;
    $target = preg_replace('/\.nomen$/', '.md', $source);
    $sourceContent = (string)file_get_contents($source);
    if (str_starts_with($sourceContent, '<!-- docgen: plain markdown')) {
        $copies[$rel] = [$target, preg_replace('/^<!-- docgen: plain markdown.*\R/', '', $sourceContent, 1)];
    } else {
        $jobs[$rel] = [$source, $target, $target . '.docs-build.tmp'];
    }
}

foreach ($copies as $rel => [$target, $md]) {
    if (is_file($target) && (string)file_get_contents($target) === $md) {
        continue;
    }
    $changed[] = substr($target, strlen($root) + 1);
    if (!$check) {
        file_put_contents($target, $md);
    }
}

// 并行跑 nomencode：最多 $workers 个子进程同时在跑，完成一个补一个
$queue = array_keys($jobs);
$running = [];
$shared = [];
$progress = 0;
$total = count($queue);
$progressStep = max(1, (int)floor($total / 10));
while ($queue || $running) {
    while (count($running) < $workers && $queue) {
        $rel = array_shift($queue);
        [$source, $target, $tmp] = $jobs[$rel];
        $cmd = escapeshellarg($bin) . ' md ' . escapeshellarg($source) . ' -o ' . escapeshellarg($tmp);
        $pipes = [];
        $proc = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (!is_resource($proc)) {
            fwrite(STDERR, '无法启动转换进程：' . $rel . PHP_EOL);
            exit(1);
        }
        $running[$rel] = ['proc' => $proc, 'pipes' => $pipes, 'target' => $target, 'tmp' => $tmp];
    }
    foreach ($running as $rel => $r) {
        $st = proc_get_status($r['proc']);
        if ($st['running']) {
            continue;
        }
        $out = trim((string)stream_get_contents($r['pipes'][1]) . (string)stream_get_contents($r['pipes'][2]));
        fclose($r['pipes'][1]);
        fclose($r['pipes'][2]);
        proc_close($r['proc']);
        // Windows 上 proc_close/proc_get_status 的退出码偶发不可靠（-1），
        // 以「tmp 文件真的产出了」为准，产不出再同步重试一次，还不行才算失败。
        $ok = is_file($r['tmp']) && filesize($r['tmp']) > 0;
        if (!$ok) {
            [$source, , $tmp] = $jobs[$rel];
            $retryOut = [];
            $retryCode = 0;
            exec(escapeshellarg($bin) . ' md ' . escapeshellarg($source) . ' -o ' . escapeshellarg($tmp) . ' 2>&1', $retryOut, $retryCode);
            $ok = is_file($r['tmp']) && filesize($r['tmp']) > 0;
            if (!$ok) {
                @unlink($r['tmp']);
                fwrite(STDERR, '转换失败：' . $rel . PHP_EOL . ($out !== '' ? $out . PHP_EOL : '') . ($retryOut ? implode(PHP_EOL, $retryOut) . PHP_EOL : ''));
                exit(1);
            }
        }
        $md = (string)file_get_contents($r['tmp']);
        @unlink($r['tmp']);
        // nomencode md 会把任务列表的 [ ] 转义成 \[ \]，GitHub 上就不再渲染勾选框
        $md = preg_replace('/^([ \t]*[-*+] )\\\\\[([ xX])\\\\\]/m', '$1[$2]', $md);
        if (!(is_file($r['target']) && (string)file_get_contents($r['target']) === $md)) {
            $changed[] = substr($r['target'], strlen($root) + 1);
            if (!$check) {
                file_put_contents($r['target'], $md);
            }
        }
        unset($running[$rel]);
        $progress++;
        if ($progress % $progressStep === 0 && $total > 10) {
            fwrite(STDERR, '  ... ' . $progress . '/' . $total . PHP_EOL);
        }
    }
    if ($running) {
        usleep(2000);
    }
}

sort($changed);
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
