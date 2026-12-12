<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src\Cli;

use Nomen\Src\Database;
use Nomen\Src\Installer\Database as InstallDb;
use Nomen\Src\Report;
use Nomen\Src\Sudo;
use Nomen\Src\Time;
use Nomen\Src\Unid;
use Nomen\Src\Upgrade as AppUpgrade;
use PDO;
use PDOException;

class Migrate
{
    public static function run(array $args): int
    {
        $root = dirname(__DIR__, 2);

        // 与 Web 入口一致：.env 或 config/installed.php 任一在就算装过
        if (!file_exists($root . '/.env') && !file_exists($root . '/config/installed.php')) {
            fwrite(STDERR, '还没装：先跑 php bin/nomen install' . PHP_EOL);
            return 1;
        }

        $config = require $root . '/config/app.php';

        try {
            $pdo = Database::connect($config['db']);
            Database::setInstance($pdo);
        } catch (\Throwable $e) {
            fwrite(STDERR, '连不上数据库：' . $e->getMessage() . PHP_EOL);
            return 1;
        }

        // 升级前库里记的版本；新装站点这里是 null，安装器自己报过，不重复报
        $previous = AppUpgrade::storedVersion($pdo);

        // 老版本存的是服务器本地墙钟，新版本统一 UTC：升级时一次性平移。
        // 必须在任何新写入之前做，否则新写的 UTC 会被再减一次时区偏移。
        if (Time::legacyConversionNeeded($pdo)) {
            $zone = Time::legacyZone();
            if ($zone === null) {
                fwrite(STDERR, 'config/time.php 的 legacy_timezone / timezone 不是合法时区，升级中止。' . PHP_EOL);
                return 1;
            }

            echo '时间口径：把历史数据从 ', $zone->getName(), ' 转成 UTC', PHP_EOL;
            if (!in_array($zone->getName(), ['UTC', '+00:00', 'Etc/UTC'], true)) {
                echo '  先备份数据库……', PHP_EOL;
                if (Backup::run([]) !== 0) {
                    fwrite(STDERR, '  数据库备份失败，时间转换中止（数据没动）。' . PHP_EOL);
                    return 1;
                }
            }

            $rows = Time::convertLegacy($pdo, $zone, static function (string $line): void {
                echo '  ', $line, PHP_EOL;
            });
            Time::markLegacyConverted($pdo, $rows, $zone->getName());
            echo '  完成：', $rows, ' 行', PHP_EOL;
        }

        InstallDb::createMigrationsTable($pdo);

        $driver = $pdo->dialect()->driver();
        $done = $pdo->query('SELECT filename FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
        $files = glob($root . '/database/migrations/*.sql') ?: [];
        sort($files);

        $applied = 0;
        foreach ($files as $file) {
            $name = basename($file);
            if (!InstallDb::migrationApplies($name, $driver)) {
                continue;
            }

            // 旧版迁移文件不带方言后缀，改名后已经跑过的那条别重复执行
            $legacy = (string)preg_replace('/\.(mysql|sqlite)\.sql$/', '.sql', $name);
            if (in_array($name, $done, true) || in_array($legacy, $done, true)) {
                continue;
            }

            echo '  应用 ', $name, ' ... ';
            try {
                // 迁移里的 DDL 没有跨语句事务可依赖；出错就停，别继续往后跑。
                foreach (Sql::splitStatements((string)file_get_contents($file)) as $statement) {
                    $pdo->exec($statement);
                }
                $pdo->prepare('INSERT INTO schema_migrations (filename, applied_at) VALUES (?, NOW())')
                    ->execute([$name]);
            } catch (PDOException $e) {
                echo '失败', PHP_EOL;
                fwrite(STDERR, '  ' . $e->getMessage() . PHP_EOL);
                fwrite(STDERR, '  这个文件可能只跑了一半，核对后再手动补上。' . PHP_EOL);
                return 1;
            }

            echo 'ok', PHP_EOL;
            $applied++;
        }

        $backfilled = Unid::backfill($pdo);
        if ($backfilled > 0) {
            echo '  补齐 UNID：', $backfilled, ' 行', PHP_EOL;
        }

        AppUpgrade::record($pdo, (string)($config['version'] ?? ''));

        // 只有「库里记过一个更老的版本」才算升级；回退代码、原地重跑迁移都不报
        if ($previous !== null && version_compare($previous, (string)($config['version'] ?? ''), '<')) {
            Report::upgrade();
        }

        echo $applied === 0 ? '没有待应用的迁移。' : '应用了 ' . $applied . ' 个迁移。', PHP_EOL;
        echo '库记录的应用版本已更新为 ', AppUpgrade::codeVersion(), '。', PHP_EOL;

        // 没有超级管理员就把 id 最小的活跃管理员提上来；没有管理员只 warning，不拦住升级
        $sudo = Sudo::bootstrap($pdo);
        if ($sudo['status'] === 'promoted') {
            echo '  超级管理员：把 ', $sudo['promoted']['username'], ' 提成了 superadmin。', PHP_EOL;
        } elseif ($sudo['status'] === 'no_admin') {
            echo '  警告：没有可用的管理员账号，超级管理员未创建。先 promote 一个管理员，再跑一次 migrate。', PHP_EOL;
        } elseif ($sudo['status'] === 'error') {
            echo '  警告：超级管理员引导失败：', (string)($sudo['error'] ?? 'unknown'), PHP_EOL;
        }

        return 0;
    }
}
