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
    echo '用法：php code-scripts/build-dist.php [--skip-frontend] [--priority=normal] [--min-supported=1.7.0] [--notes=URL] [--feed=releases.json]', PHP_EOL, PHP_EOL;
    echo '  跑一次 vite build，再把发布用的文件打成 dist/nomen-<版本>.zip，并生成 dist/release.json', PHP_EOL;
    echo '  --skip-frontend      跳过前端构建', PHP_EOL;
    echo '  --priority           发布优先级：security / critical / normal / feature（默认 normal）', PHP_EOL;
    echo '  --min-supported      最低支持版本；低于它的站点会在后台看到停更提醒', PHP_EOL;
    echo '  --branch             这条发布属于哪个分支（默认取版本前两位，x.y）', PHP_EOL;
    echo '  --notes              更新说明链接（默认站内 /w/changelog）', PHP_EOL;
    echo '  --feed               现有发布源 JSON；给了就合并成列表格式，保留 support 表', PHP_EOL;
    exit(0);
}

// vendor/ 不在 git 里（.gitignore 的 /vendor/），在补丁 worktree 里打包很容易漏。
// 1.20.1 就是这样少了 114 个 vendor 文件：安装器检查、PHPMailer 发信、WebAuthn 登录都靠它。
$vendorMissing = [];
foreach (
    [
        'vendor/autoload.php',
        'vendor/composer/autoload_real.php',
        'vendor/phpmailer/phpmailer/src/PHPMailer.php',
        'vendor/lbuchs/webauthn/src/WebAuthn.php',
    ] as $vendorFile
) {
    if (!is_file($root . '/' . $vendorFile)) {
        $vendorMissing[] = $vendorFile;
    }
}
if ($vendorMissing !== []) {
    fwrite(STDERR, '缺 vendor/：发布包必须带 Composer 依赖，缺了这些文件：' . PHP_EOL);
    foreach ($vendorMissing as $vendorFile) {
        fwrite(STDERR, '  - ' . $vendorFile . PHP_EOL);
    }
    fwrite(STDERR, '在 worktree 里打包时，先从主工作区把 vendor/ 拷过来再重跑。' . PHP_EOL);
    exit(1);
}

$option = static function (string $name, string $default = '') use ($args): string {
    foreach ($args as $arg) {
        if (str_starts_with($arg, '--' . $name . '=')) {
            return trim(substr($arg, strlen($name) + 3));
        }
    }

    return $default;
};

$releasePriority = strtolower($option('priority', 'normal'));
if (!in_array($releasePriority, ['security', 'critical', 'normal', 'feature'], true)) {
    fwrite(STDERR, '优先级只能是 security / critical / normal / feature' . PHP_EOL);
    exit(1);
}
$minSupported = $option('min-supported');
if ($minSupported !== '' && preg_match('/^\d+(\.\d+){1,3}$/', $minSupported) !== 1) {
    fwrite(STDERR, '--min-supported 要是 x.y 或 x.y.z' . PHP_EOL);
    exit(1);
}
$releaseNotes = $option('notes', 'https://nomenid.org/w/changelog');
$releaseBranch = $option('branch');
if ($releaseBranch !== '' && preg_match('/^\d+\.\d+$/', $releaseBranch) !== 1) {
    fwrite(STDERR, '--branch 要写成 x.y（比如 1.8）' . PHP_EOL);
    exit(1);
}

if (!in_array('--skip-frontend', $args, true)) {
    $npm = PHP_OS_FAMILY === 'Windows' ? 'npm.cmd' : 'npm';
    passthru($npm . ' --prefix ' . escapeshellarg($root . '/frontend') . ' run build', $code);
    if ($code !== 0) {
        fwrite(STDERR, '前端构建失败' . PHP_EOL);
        exit(1);
    }
}

$manifest = $root . '/public/assets/dist/.vite/manifest.json';
if (!is_file($manifest)) {
    fwrite(STDERR, '没有前端产物：' . $manifest . PHP_EOL);
    exit(1);
}

if (!is_file($root . '/public/assets/dist/editor/editor.js')) {
    fwrite(STDERR, '没有编辑器产物，先在 frontend/ 跑 npm run build:editor' . PHP_EOL);
    exit(1);
}

if (!preg_match("/'version'\s*=>\s*'([^']+)'/", (string)file_get_contents($root . '/config/app.php'), $m)) {
    fwrite(STDERR, 'config/app.php 里找不到 version' . PHP_EOL);
    exit(1);
}
$version = $m[1];
if ($releaseBranch === '') {
    $releaseBranch = implode('.', array_slice(explode('.', $version), 0, 2));
}

// 插件和官方皮肤是独立仓库。默认在 plugins/、skins/ 下找；本机把源码放在仓库外时，
// 由不进 git 的 paths.local.php 指出位置（见 src/LocalPaths.php）。
$paths = is_file($root . '/paths.local.php') ? (array)(require $root . '/paths.local.php') : [];
$localPlugins = rtrim(str_replace('\\', '/', (string)($paths['plugins'] ?? '')), '/');
$localSkins = rtrim(str_replace('\\', '/', (string)($paths['skins'] ?? '')), '/');
$pluginsDir = $localPlugins === '' ? $root . '/plugins' : $localPlugins;
$skinsDir = $localSkins === '' ? $root . '/skins' : $localSkins;

$bundledPlugins = ['pages', 'open-platform', 'geoip', 'totp-qr', 'search', 'api-code', 'qr-login', 'device-login'];
$bundledSkins = ['nomen-2026', 'nomen-2027'];
foreach ($bundledPlugins as $bundled) {
    if (!is_file($pluginsDir . '/' . $bundled . '/plugin.json')) {
        fwrite(STDERR, '缺插件：' . $pluginsDir . '/' . $bundled . '（见 docs/plugin-dev/index.md）' . PHP_EOL);
        exit(1);
    }
}
foreach ($bundledSkins as $bundled) {
    if (!is_file($skinsDir . '/' . $bundled . '/skin.json')) {
        fwrite(STDERR, '缺皮肤：' . $skinsDir . '/' . $bundled . '（见 docs/skin-dev/index.md）' . PHP_EOL);
        exit(1);
    }
}

// 核心 CSS / JS 由 frontend/scripts/build-static-assets.mjs 压缩后写到
// public/assets/dist/core/，文件名带内容哈希，清单是 public/assets/dist/core-manifest.json。
// --skip-frontend 时如果源文件变了、清单过期，打出来的包就会引用旧资源，必须拦住。
$coreManifestFile = $root . '/public/assets/dist/core-manifest.json';
if (!is_file($coreManifestFile)) {
    fwrite(STDERR, '没有核心静态资源清单：' . $coreManifestFile . '（先在 frontend/ 跑 npm run build）' . PHP_EOL);
    exit(1);
}
$coreManifest = json_decode((string)file_get_contents($coreManifestFile), true);
if (!is_array($coreManifest)) {
    fwrite(STDERR, '核心静态资源清单解析失败：' . $coreManifestFile . PHP_EOL);
    exit(1);
}
$assetProblems = [];
foreach (['css', 'js'] as $assetType) {
    $sourceDir = $root . '/public/' . $assetType;
    foreach (glob($sourceDir . '/*.' . $assetType) ?: [] as $sourceFile) {
        $key = $assetType . '/' . basename($sourceFile);
        $entry = $coreManifest[$key] ?? null;
        $file = is_array($entry) ? (string)($entry['file'] ?? '') : '';
        if ($file === '') {
            $assetProblems[] = $key . ' 不在清单里';
            continue;
        }
        if ((string)($entry['source_hash'] ?? '') !== (string)md5_file($sourceFile)) {
            $assetProblems[] = $key . ' 源文件已变更，清单过期';
            continue;
        }
        if (!is_file($root . '/public/assets/dist/' . ltrim($file, '/'))) {
            $assetProblems[] = $key . ' 的产物不存在：' . $file;
        }
    }
    foreach (array_keys($coreManifest) as $key) {
        if (is_string($key) && str_starts_with($key, $assetType . '/') && !is_file($root . '/public/' . $key)) {
            $assetProblems[] = '清单里多出已删除的源文件：' . $key;
        }
    }
}
if ($assetProblems !== []) {
    fwrite(STDERR, "核心静态资源清单与源文件不一致，先在 frontend/ 重新构建：\n");
    foreach (array_unique($assetProblems) as $problem) {
        fwrite(STDERR, '  - ' . $problem . "\n");
    }
    exit(1);
}

// 「哪些文件不进包」的规则在 src/PackageRules.php，和自动更新共用一份。
// 以前这里和部署命令各写一份，加一个站点私有文件要改两处，漏一处就在下次部署时丢文件。
require_once $root . '/src/PackageRules.php';

// 源码、开发笔记、构建脚本和运行期数据都不进包
$skip = \Nomen\Src\PackageRules::packExcludes();
// 官方站自己的自定义首页模板：站点私有，永远不进包
$skip[] = 'config/home-nomenid.php';

/** @var array<string, string> $files 包内路径 => 源文件绝对路径 */
$files = [];
$walk = static function (string $dir, string $rel) use (&$walk, &$files, $skip, $bundledPlugins, $bundledSkins): void {
    foreach (scandir($dir) ?: [] as $name) {
        if ($name === '.' || $name === '..') {
            continue;
        }
        // 插件是独立仓库，plugins/<slug>/.git 不是发布内容
        if ($name === '.git' || $name === 'node_modules') {
            continue;
        }
        $path = $rel === '' ? $name : $rel . '/' . $name;
        // docs/ 下只带 .nomen 源（和代码配套）；生成的 .md 是给 GitHub 浏览用的产物，不进包；
        // 根目录的 README/INSTALL/SECURITY 源也不进
        if (str_ends_with($name, '.nomen') && !str_starts_with($path, 'docs/')) {
            continue;
        }
        if (str_starts_with($path, 'docs/') && str_ends_with($name, '.md')) {
            continue;
        }
        // plugins/、skins/ 顶层只打清单内的，本地多 clone 的（如只在个别实例部署的插件）不进包
        if ($rel === 'plugins' && $name !== 'README.md' && !in_array($name, $bundledPlugins, true)) {
            continue;
        }
        if ($rel === 'skins' && $name !== 'README.md' && !in_array($name, $bundledSkins, true)) {
            continue;
        }
        if (in_array($path, $skip, true)) {
            continue;
        }
        if (is_dir($dir . '/' . $name)) {
            $walk($dir . '/' . $name, $path);
            continue;
        }
        $files[$path] = $dir . '/' . $name;
    }
};
$walk($root, '');

// 插件 / 皮肤源码在仓库外时，按包内路径 plugins/<slug>、skins/<slug> 补进来
foreach ($bundledPlugins as $bundled) {
    $walk($pluginsDir . '/' . $bundled, 'plugins/' . $bundled);
}
foreach ($bundledSkins as $bundled) {
    $walk($skinsDir . '/' . $bundled, 'skins/' . $bundled);
}

ksort($files);

// 前置检查确认磁盘上有 vendor 还不够：以后谁往 PackageRules::DEV_ONLY 里加了 vendor 也会让包变残
if (!isset($files['vendor/autoload.php'])) {
    fwrite(STDERR, '打包清单里没有 vendor/autoload.php：PackageRules 把 vendor 排掉了？' . PHP_EOL);
    exit(1);
}

// 自动更新用它核对包内容、并在下一版清理被移除的旧文件
$packageManifest = json_encode([
    'version'  => $version,
    'built_at' => gmdate('Y-m-d\TH:i:s\Z'),
    'files'    => array_keys($files),
], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
if ($packageManifest === false) {
    fwrite(STDERR, '生成包清单失败：' . json_last_error_msg() . PHP_EOL);
    exit(1);
}

$out = $root . '/dist/nomen-' . $version . '.zip';
if (!is_dir($root . '/dist')) {
    mkdir($root . '/dist', 0777, true);
}
if (is_file($out)) {
    unlink($out);
}

$zip = new ZipArchive();
if ($zip->open($out, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    fwrite(STDERR, '打不开输出文件：' . $out . PHP_EOL);
    exit(1);
}
foreach ($files as $rel => $source) {
    $zip->addFile($source, $rel);
}
$zip->addFromString('.nomen-package.json', (string)$packageManifest);
$zip->close();

$config = is_file($root . '/config/app.php') ? require $root . '/config/app.php' : [];
$updateConfig = is_file($root . '/config/autoupdate.php') ? require $root . '/config/autoupdate.php' : [];
$downloadBase = rtrim((string)($updateConfig['download_base'] ?? 'https://dl.caellab.com/file/nomen'), '/');
$sha256 = hash_file('sha256', $out);
if (!is_string($sha256) || $sha256 === '') {
    fwrite(STDERR, '算不出发布包的 SHA-256' . PHP_EOL);
    exit(1);
}

// .sha256 旁文件和包一起发：更新端是拿这个文件比对的，停在旧包上就是「校验不通过」
if (@file_put_contents($out . '.sha256', $sha256 . ' *' . basename($out) . "\n") === false) {
    fwrite(STDERR, '写不进 ' . $out . '.sha256' . PHP_EOL);
    exit(1);
}

// 发布包签名：NOMEN_SIGNING_KEY 指私钥文件、NOMEN_SIGNING_KEY_ID 给 key_id。
// 没给就跳过，但要提醒一句——配了公钥的站点会拒绝没有 .sig 的包。
$signatureNote = '';
$signingKeyFile = (string)getenv('NOMEN_SIGNING_KEY');
if ($signingKeyFile !== '' && is_file($signingKeyFile)) {
    require_once $root . '/src/UpdateTrust.php';
    $keyId = (string)(getenv('NOMEN_SIGNING_KEY_ID') ?: 'nomen-2026');
    try {
        $envelope = \Nomen\Src\UpdateTrust::sign($out, trim((string)file_get_contents($signingKeyFile)), $keyId);
        if (file_put_contents($out . '.sig', $envelope) === false) {
            fwrite(STDERR, '写不进 ' . $out . '.sig' . PHP_EOL);
            exit(1);
        }
        $signatureNote = '，已签名（' . $keyId . '）';
    } catch (Throwable $e) {
        fwrite(STDERR, '签名失败：' . $e->getMessage() . PHP_EOL);
        exit(1);
    }
} else {
    $signatureNote = '，未签名';
    fwrite(STDERR, '提示：没有设置 NOMEN_SIGNING_KEY，这次没有生成 .sig；配了公钥的站点会拒绝这个包。' . PHP_EOL);
}

$release = [
    'version'     => $version,
    'branch'      => $releaseBranch,
    'priority'    => $releasePriority,
    'released_at' => gmdate('Y-m-d\TH:i:s\Z'),
    'download'    => $downloadBase . '/nomen-' . $version . '.zip',
    'sha256'      => $sha256,
    'min_php'     => (string)($updateConfig['min_php'] ?? '8.1'),
    'notes'       => $releaseNotes,
];
if ($minSupported !== '') {
    $release['min_supported'] = $minSupported;
}
$releaseFile = $root . '/dist/release.json';
$feedFile = $option('feed');
$payload = $release;
if ($feedFile !== '') {
    $raw = is_file($feedFile) ? file_get_contents($feedFile) : false;
    $existing = $raw === false ? null : json_decode((string)$raw, true);
    if (!is_array($existing)) {
        fwrite(STDERR, '读不了 --feed 给的发布源：' . $feedFile . PHP_EOL);
        exit(1);
    }
    // 老格式只有一条；新格式是 {"releases": [...], "support": {...}}
    $list = isset($existing['releases']) && is_array($existing['releases'])
        ? array_values(array_filter($existing['releases'], 'is_array'))
        : (isset($existing['version']) ? [$existing] : []);

    // 同分支旧的发布条目换掉，其余分支保留；新的排最前面
    $merged = [$release];
    foreach ($list as $row) {
        $rowBranch = trim((string)($row['branch'] ?? ''));
        $rowVersion = trim((string)($row['version'] ?? ''));
        if ($rowBranch === '' && preg_match('/^(\d+\.\d+)/', $rowVersion, $m) === 1) {
            $rowBranch = $m[1];
        }
        if ($rowBranch !== $releaseBranch) {
            $merged[] = $row;
        }
    }

    // 最低支持版本是全局底线：每条发布条目都带上，各分支的站点才都能读到
    $floor = $minSupported;
    if ($floor === '') {
        foreach ($merged as $row) {
            $candidate = trim((string)($row['min_supported'] ?? ''));
            if (preg_match('/^\d+(\.\d+){1,3}$/', $candidate) === 1) {
                $floor = $candidate;
                break;
            }
        }
    }
    if ($floor !== '') {
        foreach ($merged as $i => $row) {
            $merged[$i]['min_supported'] = $floor;
        }
    }

    $payload = ['releases' => $merged];
    if (isset($existing['support']) && is_array($existing['support'])) {
        $payload['support'] = $existing['support'];
    }
}
$releaseJson = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
if ($releaseJson === false || @file_put_contents($releaseFile, $releaseJson . PHP_EOL) === false) {
    fwrite(STDERR, '生成 dist/release.json 失败' . PHP_EOL);
    exit(1);
}

printf(
    '版本 %s，%d 个文件 + 包清单，%s 字节%s%s%s%s发布信息：%s%s',
    $version,
    count($files),
    number_format(filesize($out)),
    $signatureNote,
    PHP_EOL,
    $out,
    PHP_EOL,
    $releaseFile,
    PHP_EOL
);
