<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

/** 递归列出目录里的某些扩展名文件（跳过构建产物 / 第三方目录） */
function architecture_files(string $base, array $extensions, array $skipSegments = []): array
{
    $out = [];
    if (!is_dir($base)) {
        return $out;
    }

    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($it as $file) {
        if (!$file->isFile()) {
            continue;
        }
        $path = str_replace('\\', '/', $file->getPathname());
        $ext = strtolower($file->getExtension());
        if (!in_array($ext, $extensions, true)) {
            continue;
        }
        $skip = false;
        foreach ($skipSegments as $segment) {
            if (str_contains($path, $segment)) {
                $skip = true;
                break;
            }
        }
        if (!$skip) {
            $out[] = $path;
        }
    }
    sort($out);

    return $out;
}

test('架构守卫：输出走 Response，上传资源路径走 Assets', function (): void {
    $root = str_replace('\\', '/', dirname(__DIR__, 2));

    $phpFiles = [];
    foreach (['src', 'controllers', 'templates', 'public'] as $dir) {
        foreach (architecture_files($root . '/' . $dir, ['php'], ['/public/assets/', '/vendor/']) as $file) {
            $phpFiles[] = $file;
        }
    }

    $rawJsonAllowed = [
        $root . '/src/Response.php',
        $root . '/src/Api.php',
        $root . '/src/Cli/Plugin.php',
        $root . '/public/index.php',
        $root . '/public/nomen-install/lib.php',
    ];
    $locationAllowed = [
        $root . '/src/Response.php',
        $root . '/public/index.php',
    ];
    $assetPathAllowed = [
        $root . '/src/Assets.php',
        $root . '/src/IconUpload.php',
        $root . '/src/IdentityProviders.php',
        $root . '/public/nomen-install/lib.php',
    ];

    $violations = [];
    foreach ($phpFiles as $file) {
        $source = (string)file_get_contents($file);
        $rel = substr($file, strlen($root) + 1);

        if (!in_array($file, $rawJsonAllowed, true)
            && preg_match_all('/\b(?:echo|print)\s+json_encode\s*\(/i', $source, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[0] as $hit) {
                $line = substr_count(substr($source, 0, $hit[1]), "\n") + 1;
                $violations[] = "{$rel}:{$line} 直接输出 JSON，应走 Response::json()";
            }
        }

        if (!in_array($file, $locationAllowed, true)
            && preg_match_all('/header\s*\(\s*[\'"]Location\s*:/i', $source, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[0] as $hit) {
                $line = substr_count(substr($source, 0, $hit[1]), "\n") + 1;
                $violations[] = "{$rel}:{$line} 直接写 Location 头，应走 Response::redirect()";
            }
        }

        if (!in_array($file, $assetPathAllowed, true)
            && preg_match_all('#(?<!public)/assets/(?:avatars|develops|recovery)/#', $source, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[0] as $hit) {
                $line = substr_count(substr($source, 0, $hit[1]), "\n") + 1;
                $violations[] = "{$rel}:{$line} 硬编码上传资源路径，应走 Assets::url()";
            }
        }
    }

    $frontendAllowed = [
        $root . '/frontend/src/pages/install/steps/ReviewStep.vue',
    ];
    foreach (architecture_files($root . '/frontend/src', ['vue', 'js', 'ts', 'css']) as $file) {
        if (in_array($file, $frontendAllowed, true)) {
            continue;
        }
        $source = (string)file_get_contents($file);
        if (preg_match_all('#(?<!public)/assets/(?:avatars|develops|recovery)/#', $source, $m, PREG_OFFSET_CAPTURE)) {
            $rel = substr($file, strlen($root) + 1);
            foreach ($m[0] as $hit) {
                $line = substr_count(substr($source, 0, $hit[1]), "\n") + 1;
                $violations[] = "{$rel}:{$line} 前端硬编码上传资源路径，应由服务端下发 URL";
            }
        }
    }

    assertSame([], $violations, '架构守卫发现越界写法');
});

test('架构守卫：核心里的每个钩子触发点都在 HookCatalog 里登记', function (): void {
    $root = str_replace('\\', '/', dirname(__DIR__, 2));
    $catalog = require $root . '/src/HookCatalog.php';
    assertTrue(is_array($catalog) && $catalog !== [], 'HookCatalog 应存在');

    $found = [];
    $files = [];
    foreach (['src', 'controllers', 'templates', 'public'] as $dir) {
        foreach (architecture_files($root . '/' . $dir, ['php'], ['/public/assets/', '/vendor/']) as $file) {
            $files[] = $file;
        }
    }

    foreach ($files as $file) {
        $source = (string)file_get_contents($file);
        if (!preg_match_all('/(?:Hooks::(?:emit|filter|filterIsolated|run)|SecurityScreen::check)\(\s*[\'"]([a-z0-9_.]+)[\'"]/', $source, $m)) {
            continue;
        }
        foreach ($m[1] as $hook) {
            $found[$hook] = true;
        }
    }

    $unregistered = [];
    foreach (array_keys($found) as $hook) {
        if (!isset($catalog[$hook])) {
            $unregistered[] = $hook;
        }
    }
    sort($unregistered);

    $stale = [];
    foreach (array_keys($catalog) as $hook) {
        if (!isset($found[$hook])) {
            $stale[] = $hook;
        }
    }
    sort($stale);

    assertSame([], $unregistered, '这些钩子有触发点但没进 HookCatalog');
    assertSame([], $stale, '这些钩子在 HookCatalog 里但代码里已经没有触发点');
});
