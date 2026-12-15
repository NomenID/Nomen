<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src\Cli;

use Nomen\Src\UpdateTrust;

/**
 * 发版第一步：把版本号、自检、打包、tag 串成一条。
 *
 *   php bin/nomen release:prepare 1.13.0
 *   php bin/nomen release:prepare 1.13.0 --skin=1.1.2 --priority=security
 *   php bin/nomen release:prepare 1.13.0 --dry-run
 *
 * 只做本地能确定的事，不推送、不建 Release、不碰线上。远端分发在 release:publish。
 *
 * 版本号本来散在三处（config/app.php、策略源 signed_from、skin.json），这里一次改完；
 * 自检四项任一红了就停，不会打出半个包。
 */
final class ReleasePrepare
{
    private const CHECKS = [
        'syntax'   => 'PHP 语法',
        'tests'    => '单元测试',
        'frontend' => '前端测试',
        'docgen'   => '配置文档一致性',
        'docs'     => '文档产物一致性',
        'i18n'     => '多语言键完整性',
    ];

    public static function run(array $args): int
    {
        $opt = self::parse($args);
        if ($opt === null) {
            return 1;
        }

        $root = dirname(__DIR__, 2);
        $version = $opt['version'];

        $current = self::appVersion($root);
        if ($current === $version && !$opt['force']) {
            fwrite(STDERR, '版本号已经是 ' . $version . ' 了。要重发同一个版本号，加 --force。' . PHP_EOL);
            fwrite(STDERR, '（重发要记得清 CDN 缓存，同名 zip 会被旧缓存命中）' . PHP_EOL);

            return 1;
        }

        if ($opt['dry_run']) {
            self::plan($root, $current, $opt);

            return 0;
        }

        $dirty = self::dirtyFiles($root);
        if ($dirty !== [] && !$opt['allow_dirty']) {
            fwrite(STDERR, '工作区还有没提交的改动，先处理掉再发版（或用 --allow-dirty）：' . PHP_EOL);
            foreach (array_slice($dirty, 0, 12) as $file) {
                fwrite(STDERR, '  ' . $file . PHP_EOL);
            }
            if (count($dirty) > 12) {
                fwrite(STDERR, '  …还有 ' . (count($dirty) - 12) . ' 个' . PHP_EOL);
            }

            return 1;
        }

        // ---------- 1/6 版本号 ----------
        self::step('1/6', '改版本号');
        if (!self::writeAppVersion($root, $version)) {
            return 1;
        }
        echo '  config/app.php → ' . $version . PHP_EOL;

        $policySource = $root . '/data/update-policy.source.json';
        if (is_file($policySource)) {
            $data = json_decode((string)file_get_contents($policySource), true);
            if (is_array($data)) {
                $data['signed_from'] = $version;
                file_put_contents($policySource, json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n");
                echo '  update-policy.source.json → signed_from ' . $version . PHP_EOL;
            }
        } else {
            echo '  （没有策略源文件，跳过 signed_from）' . PHP_EOL;
        }

        $skinRepo = $opt['skin_repo'] !== '' ? $opt['skin_repo'] : dirname($root) . '-Skins/nomen-2026';
        if ($opt['skin'] !== '') {
            if (!self::writeSkinVersion($skinRepo, $opt['skin'])) {
                return 1;
            }
        }

        // ---------- 2/6 文档 ----------
        self::step('2/6', '重新生成配置文档');
        [$code, $out] = self::exec(self::php() . ' code-scripts/docgen.php', $root);
        if ($code !== 0) {
            fwrite(STDERR, $out . PHP_EOL);
            fwrite(STDERR, 'docgen 失败，停在这里' . PHP_EOL);

            return 1;
        }
        echo '  docs/config 已同步' . PHP_EOL;

        [$code, $out] = self::exec(self::php() . ' code-scripts/docs-build.php', $root);
        if ($code !== 0) {
            fwrite(STDERR, $out . PHP_EOL);
            fwrite(STDERR, 'docs-build 失败，停在这里' . PHP_EOL);

            return 1;
        }
        echo '  README / docs 已同步' . PHP_EOL;

        // ---------- 3/6 自检 ----------
        if ($opt['skip_checks']) {
            self::step('3/6', '自检（--skip-checks，跳过）');
        } else {
            self::step('3/6', '自检');
            if (!self::checks($root)) {
                fwrite(STDERR, PHP_EOL . '自检没过，没打包。修完重跑同一条命令即可（版本号已是 ' . $version . '，加 --force）。' . PHP_EOL);

                return 1;
            }
        }

        // ---------- 4/6 打包 ----------
        self::step('4/6', '打包 + 签名');
        $build = self::php() . ' code-scripts/build-dist.php'
            . ' --priority=' . escapeshellarg($opt['priority']);
        if ($opt['min_supported'] !== '') {
            $build .= ' --min-supported=' . escapeshellarg($opt['min_supported']);
        }
        if ($opt['notes'] !== '') {
            $build .= ' --notes=' . escapeshellarg($opt['notes']);
        }
        if ($opt['feed'] !== '') {
            $build .= ' --feed=' . escapeshellarg($opt['feed']);
        }
        if ($opt['skip_frontend']) {
            $build .= ' --skip-frontend';
        }

        [$code, $out] = self::exec($build, $root);
        echo $out . PHP_EOL;
        if ($code !== 0) {
            fwrite(STDERR, '打包失败' . PHP_EOL);

            return 1;
        }

        $zip = $root . '/dist/nomen-' . $version . '.zip';
        if (!self::verifyArtifacts($zip)) {
            return 1;
        }

        // ---------- 5/6 策略重签 ----------
        self::step('5/6', '重签更新策略');
        if (is_file($policySource)) {
            [$code, $out] = self::exec(self::php() . ' bin/nomen policy:sign', $root);
            echo $out . PHP_EOL;
            if ($code !== 0) {
                fwrite(STDERR, '策略签名失败（包已打好）。补签：NOMEN_SIGNING_KEY=… php bin/nomen policy:sign' . PHP_EOL);

                return 1;
            }
        } else {
            echo '  跳过' . PHP_EOL;
        }

        // ---------- 6/6 提交与 tag ----------
        if ($opt['no_commit']) {
            self::step('6/6', '提交与 tag（--no-commit，跳过）');
        } else {
            self::step('6/6', '提交与 tag');
            if (!self::commitCore($root, $version)) {
                return 1;
            }
            if ($opt['skin'] !== '' && is_dir($skinRepo)) {
                self::commitSkin($skinRepo, $opt['skin']);
                echo '  皮肤 ' . $opt['skin'] . ' 已提交、已打 tag' . PHP_EOL;
            }
        }

        self::summary($root, $version, $opt);

        return 0;
    }

    /** @return array<string, mixed>|null */
    private static function parse(array $args): ?array
    {
        $opt = [
            'version'       => '',
            'skin'          => '',
            'skin_repo'     => (string)(\Nomen\Src\Env::get('NOMEN_SKIN_REPO') ?: ''),
            'priority'      => 'normal',
            'min_supported' => '',
            'notes'         => '',
            'feed'          => '',
            'skip_frontend' => false,
            'skip_checks'   => false,
            'no_commit'     => false,
            'dry_run'       => false,
            'allow_dirty'   => false,
            'force'         => false,
        ];

        foreach ($args as $arg) {
            if (str_starts_with($arg, '--')) {
                $name = substr($arg, 2);
                $value = '';
                if (str_contains($name, '=')) {
                    [$name, $value] = explode('=', $name, 2);
                }
                switch ($name) {
                    case 'skin':
                        $opt['skin'] = $value;
                        break;
                    case 'skin-repo':
                        $opt['skin_repo'] = $value;
                        break;
                    case 'priority':
                        $opt['priority'] = strtolower($value);
                        break;
                    case 'min-supported':
                        $opt['min_supported'] = $value;
                        break;
                    case 'notes':
                        $opt['notes'] = $value;
                        break;
                    case 'feed':
                        $opt['feed'] = $value;
                        break;
                    case 'skip-frontend':
                        $opt['skip_frontend'] = true;
                        break;
                    case 'skip-checks':
                        $opt['skip_checks'] = true;
                        break;
                    case 'no-commit':
                        $opt['no_commit'] = true;
                        break;
                    case 'dry-run':
                        $opt['dry_run'] = true;
                        break;
                    case 'allow-dirty':
                        $opt['allow_dirty'] = true;
                        break;
                    case 'force':
                        $opt['force'] = true;
                        break;
                    default:
                        fwrite(STDERR, '不认识的参数：--' . $name . PHP_EOL);

                        return null;
                }
                continue;
            }
            if ($opt['version'] === '') {
                $opt['version'] = $arg;
            }
        }

        if ($opt['version'] === '') {
            fwrite(STDERR, '用法：php bin/nomen release:prepare <版本号> [选项]' . PHP_EOL . PHP_EOL);
            fwrite(STDERR, '  版本号        1.13.0，或快照版 1.13.0+qb.202612021430' . PHP_EOL);
            fwrite(STDERR, '  --skin=x.y.z  同时升默认皮肤版本（默认不动）' . PHP_EOL);
            fwrite(STDERR, '  --priority=   security / critical / normal / feature' . PHP_EOL);
            fwrite(STDERR, '  --min-supported=x.y.z  低于它的站点会提示停更' . PHP_EOL);
            fwrite(STDERR, '  --notes=URL   更新说明链接，默认站内 changelog' . PHP_EOL);
            fwrite(STDERR, '  --feed=文件   现有发布源 JSON，合并成列表格式并保留 support 表' . PHP_EOL);
            fwrite(STDERR, '  --skip-frontend  跳过前端构建（dist 已是最新时）' . PHP_EOL);
            fwrite(STDERR, '  --skip-checks    跳过自检（不建议）' . PHP_EOL);
            fwrite(STDERR, '  --no-commit      只改文件、打包，不 commit 不 tag' . PHP_EOL);
            fwrite(STDERR, '  --dry-run        只打印这次会做什么' . PHP_EOL);
            fwrite(STDERR, '  --allow-dirty    工作区有别的改动也继续' . PHP_EOL);
            fwrite(STDERR, '  --force          版本号相同也继续（重发）' . PHP_EOL);

            return null;
        }

        if (preg_match('/^\d+\.\d+\.\d+(\+qb\.(\d{8}|\d{12}))?$/', $opt['version']) !== 1) {
            fwrite(STDERR, '版本号要写成 x.y.z 或 x.y.z+qb.YYYYMMDDHHMM（旧快照 YYYYMMDD 也接受）：' . $opt['version'] . PHP_EOL);

            return null;
        }
        if ($opt['skin'] !== '' && preg_match('/^\d+\.\d+\.\d+$/', $opt['skin']) !== 1) {
            fwrite(STDERR, '皮肤版本号要写成 x.y.z：' . $opt['skin'] . PHP_EOL);

            return null;
        }
        if (!in_array($opt['priority'], ['security', 'critical', 'normal', 'feature'], true)) {
            fwrite(STDERR, '--priority 只能是 security / critical / normal / feature' . PHP_EOL);

            return null;
        }

        return $opt;
    }

    private static function plan(string $root, string $current, array $opt): void
    {
        $version = $opt['version'];
        $skinRepo = $opt['skin_repo'] !== '' ? $opt['skin_repo'] : dirname($root) . '-Skins/nomen-2026';

        echo '即将发布 ' . $current . ' → ' . $version . PHP_EOL . PHP_EOL;
        echo '  改版本号' . PHP_EOL;
        echo '    config/app.php                  ' . $current . ' → ' . $version . PHP_EOL;
        echo '    data/update-policy.source.json  signed_from → ' . $version . PHP_EOL;
        if ($opt['skin'] !== '') {
            echo '    ' . basename($skinRepo) . '/skin.json      ' . self::skinVersion($skinRepo) . ' → ' . $opt['skin'] . PHP_EOL;
        }
        echo PHP_EOL . '  然后依次' . PHP_EOL;
        echo '    docgen 重新生成 docs/config' . PHP_EOL;
        echo '    ' . ($opt['skip_checks'] ? '跳过自检' : '自检：语法 / 测试 / 前端测试 / docgen / i18n') . PHP_EOL;
        echo '    打包（' . ($opt['skip_frontend'] ? '不重建前端' : '先 vite build') . '，优先级 ' . $opt['priority'] . '）+ 签名' . PHP_EOL;
        echo '    重签更新策略' . PHP_EOL;
        echo '    ' . ($opt['no_commit'] ? '不提交' : 'commit + tag v' . $version) . PHP_EOL . PHP_EOL;

        $dirty = self::dirtyFiles($root);
        if ($dirty !== []) {
            echo '  注意：工作区有 ' . count($dirty) . ' 个未提交改动' . ($opt['allow_dirty'] ? '（已允许）' : '，正式跑会被拦下') . PHP_EOL;
        }

        $home = (string)(getenv('USERPROFILE') ?: getenv('HOME') ?: '');
        if ($home === '' || !is_file($home . '/.zcode/user-docs/nomen-versions/' . $version . '.md')) {
            echo PHP_EOL . '  提醒：还没写版本页源文件 ~/.zcode/user-docs/nomen-versions/' . $version . '.md' . PHP_EOL;
            echo '  （Release 正文和站内版本页都用它，release:sync-site 要读）' . PHP_EOL;
        }
    }

    private static function checks(string $root): bool
    {
        $results = [];

        $files = self::exec('git ls-files "*.php"', $root)[1];
        $bad = [];
        $list = array_filter(array_map('trim', explode("\n", $files)));
        if ($list !== []) {
            $cmd = '';
            foreach ($list as $file) {
                $cmd .= 'php -l ' . escapeshellarg($root . '/' . $file) . ' >/dev/null 2>&1 || echo ' . escapeshellarg($file) . ';';
            }
            $out = self::exec($cmd, $root)[1];
            $bad = array_filter(array_map('trim', explode("\n", $out)));
        }
        $results['syntax'] = [count($bad) === 0, count($bad) . ' 个文件报错'];

        [$code, $out] = self::exec(self::php() . ' tests/run.php', $root);
        $results['tests'] = [$code === 0, $code === 0 ? '全过' : self::tail($out, 12)];

        [$code, $out] = self::exec('node tests/frontend/run.mjs', $root);
        $results['frontend'] = [$code === 0, $code === 0 ? '全过' : self::tail($out, 12)];

        [$code, $out] = self::exec(self::php() . ' code-scripts/docgen.php --check', $root);
        $results['docgen'] = [$code === 0, $code === 0 ? '一致' : self::tail($out, 6)];

        [$code, $out] = self::exec(self::php() . ' code-scripts/docs-build.php --check', $root);
        $results['docs'] = [$code === 0, $code === 0 ? '一致' : self::tail($out, 6)];

        [$code, $out] = self::exec(self::php() . ' docs-internal/i18n/extract.php --check', $root);
        $results['i18n'] = [$code === 0, $code === 0 ? '齐全' : self::tail($out, 6)];

        $ok = true;
        foreach (self::CHECKS as $key => $label) {
            [$pass, $detail] = $results[$key];
            $ok = $ok && $pass;
            echo '  ' . ($pass ? 'OK  ' : 'FAIL') . ' ' . $label . '  ' . $detail . PHP_EOL;
        }

        return $ok;
    }

    private static function verifyArtifacts(string $zip): bool
    {
        if (!is_file($zip)) {
            fwrite(STDERR, '没找到 ' . $zip . PHP_EOL);

            return false;
        }

        $sha = hash_file('sha256', $zip);
        $sidecar = trim((string)@file_get_contents($zip . '.sha256'));
        if ($sidecar === '' || !str_starts_with($sidecar, $sha)) {
            fwrite(STDERR, '.sha256 与包不一致（旁文件：' . $sidecar . '）' . PHP_EOL);

            return false;
        }

        $sig = @file_get_contents($zip . '.sig');
        if ($sig === false || trim((string)$sig) === '') {
            fwrite(STDERR, '没有 .sig。配了公钥的站点会拒绝这个包；' . PHP_EOL);
            fwrite(STDERR, '要么设 NOMEN_SIGNING_KEY 重打，要么自觉放弃签名。' . PHP_EOL);

            return false;
        }

        $result = UpdateTrust::verify($zip, (string)$sig);
        if (!$result['ok']) {
            fwrite(STDERR, '验签不过：' . $result['reason'] . PHP_EOL);

            return false;
        }

        echo '  包 ' . basename($zip) . ' ' . number_format((int)filesize($zip)) . ' 字节' . PHP_EOL;
        echo '  sha256 ' . substr($sha, 0, 16) . '…  签名已验' . PHP_EOL;

        return true;
    }

    private static function commitCore(string $root, string $version): bool
    {
        $tag = 'v' . $version;
        [$code] = self::exec('git rev-parse -q --verify refs/tags/' . escapeshellarg($tag), $root);
        if ($code === 0) {
            fwrite(STDERR, 'tag ' . $tag . ' 已经存在，换个版本号（或先删掉旧 tag）' . PHP_EOL);

            return false;
        }

        $add = 'git add config/app.php docs/config/app.md docs README.md';
        self::exec($add, $root);

        [$code, $out] = self::exec(
            'git commit -q -m ' . escapeshellarg('chore(release): ' . $version),
            $root
        );
        if ($code !== 0) {
            fwrite(STDERR, '提交失败：' . $out . PHP_EOL);

            return false;
        }

        [$code, $out] = self::exec(
            'git tag -a ' . escapeshellarg($tag) . ' -m ' . escapeshellarg('版本号 ' . $version),
            $root
        );
        if ($code !== 0) {
            fwrite(STDERR, '打 tag 失败：' . $out . PHP_EOL);

            return false;
        }

        $head = trim(self::exec('git rev-parse --short HEAD', $root)[1]);
        echo '  提交 ' . $head . '，tag ' . $tag . PHP_EOL;

        return true;
    }

    private static function commitSkin(string $repo, string $version): void
    {
        $tag = 'v' . $version;
        self::exec('git add skin.json', $repo);
        [$code] = self::exec('git commit -q -m ' . escapeshellarg('chore(release): ' . $version), $repo);
        if ($code !== 0) {
            return;
        }
        self::exec('git tag -a ' . escapeshellarg($tag) . ' -m ' . escapeshellarg('版本号 ' . $version), $repo);
    }

    private static function summary(string $root, string $version, array $opt): void
    {
        $zip = $root . '/dist/nomen-' . $version . '.zip';

        echo PHP_EOL . '本地准备完了：' . $version . PHP_EOL;
        echo '  ' . $zip . PHP_EOL;
        echo '  ' . $zip . '.sha256' . PHP_EOL;
        echo '  ' . $zip . '.sig' . PHP_EOL;
        echo PHP_EOL . '还没推、没建 Release、没动线上。下一步：' . PHP_EOL;
        echo '  php bin/nomen release:publish ' . $version . ' --dry-run' . PHP_EOL;
    }

    private static function step(string $index, string $title): void
    {
        echo PHP_EOL . '[' . $index . '] ' . $title . PHP_EOL;
    }

    private static function appVersion(string $root): string
    {
        $s = (string)@file_get_contents($root . '/config/app.php');
        if (preg_match("/'version'\s*=>\s*'([^']*)'/", $s, $m) === 1) {
            return $m[1];
        }

        return '';
    }

    private static function writeAppVersion(string $root, string $version): bool
    {
        $file = $root . '/config/app.php';
        $s = (string)file_get_contents($file);
        $new = preg_replace("/('version'\s*=>\s*')[^']*(')/", '${1}' . $version . '${2}', $s, 1, $count);
        if ($new === null || $count !== 1) {
            fwrite(STDERR, 'config/app.php 里找不到 version' . PHP_EOL);

            return false;
        }

        return file_put_contents($file, $new) !== false;
    }

    private static function skinVersion(string $repo): string
    {
        $file = $repo . '/skin.json';
        if (!is_file($file)) {
            return '';
        }
        $data = json_decode((string)file_get_contents($file), true);

        return is_array($data) ? (string)($data['version'] ?? '') : '';
    }

    private static function writeSkinVersion(string $repo, string $version): bool
    {
        $file = $repo . '/skin.json';
        if (!is_file($file)) {
            fwrite(STDERR, '找不到皮肤仓库：' . $repo . PHP_EOL);

            return false;
        }

        $s = (string)file_get_contents($file);
        $new = preg_replace('/("version"\s*:\s*")[^"]*(")/', '${1}' . $version . '${2}', $s, 1, $count);
        if ($new === null || $count !== 1) {
            fwrite(STDERR, 'skin.json 里找不到 version' . PHP_EOL);

            return false;
        }
        if (file_put_contents($file, $new) === false) {
            return false;
        }

        echo '  ' . basename($repo) . '/skin.json → ' . $version . PHP_EOL;

        return true;
    }

    /** @return array<int, string> */
    private static function dirtyFiles(string $root): array
    {
        $out = self::exec('git status --porcelain', $root)[1];

        return array_values(array_filter(array_map('trim', explode("\n", $out))));
    }

    private static function php(): string
    {
        return escapeshellarg(PHP_BINARY);
    }

    /**
     * @return array{0: int, 1: string}
     */
    private static function exec(string $cmd, string $cwd): array
    {
        $out = [];
        $code = 0;
        $full = 'cd ' . escapeshellarg($cwd) . ' && ' . $cmd . ' 2>&1';
        @exec($full, $out, $code);

        return [$code, implode("\n", $out)];
    }

    private static function tail(string $text, int $lines): string
    {
        $all = array_values(array_filter(explode("\n", $text), static fn(string $l): bool => trim($l) !== ''));

        return implode(' | ', array_slice($all, -$lines));
    }
}
