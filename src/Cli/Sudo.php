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
use Nomen\Src\Permissions;
use Nomen\Src\Sudo as SudoMode;
use Nomen\Src\Sudo\Commander;
use PDO;

/**
 * `php bin/nomen sudo`：和后台终端同一套命令引擎的 REPL。
 *
 * CLI 本来就有服务器权限，这里再做一次密码复核是为了「以谁的身份操作、记谁的账」。
 * 进来后提示符直接是 #，`sudo -k` 退出。
 */
class Sudo
{
    public static function run(array $args): int
    {
        $as = '';
        $command = null;

        for ($i = 0; $i < count($args); $i++) {
            $arg = (string)$args[$i];
            if ($arg === '--help' || $arg === '-h') {
                self::usage();
                return 0;
            }
            if ($arg === '--as' && isset($args[$i + 1])) {
                $as = (string)$args[++$i];
                continue;
            }
            if (str_starts_with($arg, '--as=')) {
                $as = substr($arg, 5);
                continue;
            }
            if ($arg === '--command' && isset($args[$i + 1])) {
                $command = (string)$args[++$i];
                continue;
            }
            if (str_starts_with($arg, '--command=')) {
                $command = substr($arg, 10);
                continue;
            }

            fwrite(STDERR, '未知参数：' . $arg . PHP_EOL);
            self::usage();
            return 1;
        }

        $config = require dirname(__DIR__, 2) . '/config/app.php';

        try {
            $db = Database::connect($config['db']);
            Database::setInstance($db);
        } catch (\Throwable $e) {
            fwrite(STDERR, '连不上数据库：' . $e->getMessage() . PHP_EOL);
            return 1;
        }

        $user = self::resolveUser($db, $as);
        if ($user === null) {
            return 1;
        }

        fwrite(STDOUT, 'Nomen sudo · ' . SudoMode::host() . PHP_EOL);
        fwrite(STDOUT, '账号：' . $user['username'] . PHP_EOL);

        if (!SudoMode::lectureSeen((int)$user['id'])) {
            fwrite(STDOUT, PHP_EOL);
            fwrite(STDOUT, '我们信任您已经从站点管理员那里了解了日常注意事项。' . PHP_EOL);
            fwrite(STDOUT, '总结起来无外乎这三点：' . PHP_EOL);
            fwrite(STDOUT, '  #1）尊重别人的隐私。' . PHP_EOL);
            fwrite(STDOUT, '  #2）输入前要先考虑（后果和风险）。' . PHP_EOL);
            fwrite(STDOUT, '  #3）权力越大，责任越大。' . PHP_EOL);
            fwrite(STDOUT, PHP_EOL);
        }

        $ok = false;
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $password = Terminal::hidden('  密码');
            if (SudoMode::verifyPassword((int)$user['id'], $password)) {
                $ok = true;
                break;
            }
            fwrite(STDERR, '  密码不对。' . PHP_EOL);
        }

        if (!$ok) {
            fwrite(STDERR, '  三次都没过，已退出。' . PHP_EOL);
            return 1;
        }

        SudoMode::markLectureSeen((int)$user['id']);

        $commander = new Commander((int)$user['id'], (string)$user['username'], true);

        if ($command !== null) {
            return self::runOne($commander, $command) ? 0 : 1;
        }

        $prompt = $user['username'] . '@' . SudoMode::host() . ':~# ';
        fwrite(STDOUT, '输入 help 看命令，exit 退出。' . PHP_EOL);

        while (true) {
            $line = Terminal::readline($prompt);
            if ($line === null) {
                fwrite(STDOUT, PHP_EOL);
                break;
            }

            $trimmed = trim($line);
            if ($trimmed === '') {
                continue;
            }
            if (in_array($trimmed, ['exit', 'quit'], true)) {
                break;
            }
            if (preg_match('/^sudo\s+-(k|K)$/', $trimmed) === 1) {
                fwrite(STDOUT, 'Sudo session ended.' . PHP_EOL);
                break;
            }

            $result = $commander->run($line);
            self::render($result);

            if (!empty($result['clear'])) {
                Terminal::clear();
            }
            if (!empty($result['close'])) {
                break;
            }

            while (($promptInfo = $result['prompt'] ?? null) !== null) {
                $kind = (string)($promptInfo['kind'] ?? '');
                $label = (string)($promptInfo['label'] ?? '');

                if ($kind === 'password') {
                    // CLI 进来时已经验过密码，不应该再出现
                    fwrite(STDERR, '意外的密码提示，已退出。' . PHP_EOL);
                    return 1;
                }

                $value = $kind === 'secret'
                    ? Terminal::hidden($label)
                    : Terminal::readline($label . ' ');

                if ($value === null) {
                    return 0;
                }

                $result = $commander->run($value);
                self::render($result);

                if (!empty($result['clear'])) {
                    Terminal::clear();
                }
                if (!empty($result['close'])) {
                    return 0;
                }
            }
        }

        return 0;
    }

    private static function runOne(Commander $commander, string $command): bool
    {
        $result = $commander->run($command);
        $failed = self::render($result);

        while (($promptInfo = $result['prompt'] ?? null) !== null) {
            $kind = (string)($promptInfo['kind'] ?? '');
            $label = (string)($promptInfo['label'] ?? '');

            if ($kind === 'password') {
                fwrite(STDERR, '意外的密码提示，已退出。' . PHP_EOL);
                return false;
            }

            $value = $kind === 'secret'
                ? Terminal::hidden($label)
                : Terminal::readline($label . ' ');

            if ($value === null) {
                return !$failed;
            }

            $result = $commander->run($value);
            $failed = self::render($result) || $failed;
        }

        return !$failed;
    }

    /** @return bool 有错误输出时为 true */
    private static function render(array $result): bool
    {
        $failed = false;
        foreach ((array)($result['lines'] ?? []) as $line) {
            $class = (string)($line['class'] ?? 'out');
            if ($class === 'err') {
                $failed = true;
            }
            fwrite(STDOUT, Terminal::color((string)($line['text'] ?? ''), $class) . PHP_EOL);
        }

        if (!empty($result['sudoRequired'])) {
            fwrite(STDOUT, Terminal::color('需要 sudo。先运行 sudo。', 'warn') . PHP_EOL);
            $failed = true;
        }

        return $failed;
    }

    private static function resolveUser(PDO $db, string $account): ?array
    {
        if ($account === '') {
            $rootIds = Permissions::activeRootUserIds();
            if ($rootIds === []) {
                fwrite(STDERR, '没有可用的超级管理员。先在服务器上跑：' . PHP_EOL);
                fwrite(STDERR, '  php bin/nomen user:grant-superadmin <账号>' . PHP_EOL);
                return null;
            }

            if (count($rootIds) === 1) {
                $stmt = $db->prepare('SELECT id, username FROM users WHERE id = :id AND status = 1 LIMIT 1');
                $stmt->execute([':id' => $rootIds[0]]);
                $user = $stmt->fetch();
                if ($user) {
                    return $user;
                }
            }

            $account = (string)Terminal::readline('SuperAdmin 账号: ');
        }

        $user = self::findUser($db, $account);
        if ($user === null) {
            fwrite(STDERR, '找不到账号：' . $account . PHP_EOL);
            return null;
        }
        if ((int)$user['status'] !== 1) {
            fwrite(STDERR, '这个账号已被停用。' . PHP_EOL);
            return null;
        }
        if (!SudoMode::isRoot((int)$user['id'])) {
            fwrite(STDERR, '这个账号没有 sudo.access（不是超级管理员）。' . PHP_EOL);
            return null;
        }

        return $user;
    }

    private static function findUser(PDO $db, string $account): ?array
    {
        $stmt = $db->prepare(
            'SELECT id, username, status FROM users
             WHERE LOWER(username) = LOWER(:u) OR LOWER(email) = LOWER(:e) OR unid = :unid
             LIMIT 1'
        );
        $stmt->execute([':u' => $account, ':e' => $account, ':unid' => $account]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    private static function usage(): void
    {
        fwrite(STDOUT, '用法：php bin/nomen sudo [--as <账号>] [--command "<命令>"]' . PHP_EOL . PHP_EOL);
        fwrite(STDOUT, '  --as <账号>        用哪个超级管理员身份操作；不填时只有一名时自动选' . PHP_EOL);
        fwrite(STDOUT, '  --command <命令>   只跑一条命令，不进入 REPL' . PHP_EOL . PHP_EOL);
        fwrite(STDOUT, '  命令和后台终端一致：user / group / logs / update / schedule / cache / doctor' . PHP_EOL);
        fwrite(STDOUT, '  REPL 里 exit 或 sudo -k 退出。' . PHP_EOL);
    }
}
