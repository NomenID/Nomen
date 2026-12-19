<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

use Nomen\Src\Database;
use Nomen\Src\Gate;
use Nomen\Src\Password;
use Nomen\Src\Permissions;
use Nomen\Src\RateLimiter;
use Nomen\Src\Sudo;
use Nomen\Src\Sudo\Commander;
use Nomen\Src\TOTP;

/**
 * sudo 引导、密码复核、命令解析和命令闸门。
 */
$sudoFixture = static function (array $users = []): PDO {
    $pdo = new PDO('sqlite::memory:', null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $pdo->exec('CREATE TABLE users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        unid TEXT NOT NULL DEFAULT "",
        username TEXT NOT NULL,
        email TEXT,
        display_name TEXT,
        status INTEGER NOT NULL DEFAULT 1,
        role TEXT NOT NULL DEFAULT "user",
        password_hash TEXT NOT NULL DEFAULT "",
        created_at TEXT NOT NULL DEFAULT "",
        created_by INTEGER,
        last_login_at TEXT,
        country TEXT,
        birth_date TEXT,
        gender TEXT
    )');
    $pdo->exec('CREATE TABLE user_groups (
        user_id INTEGER NOT NULL,
        grp TEXT NOT NULL,
        granted_by INTEGER NOT NULL DEFAULT 0,
        granted_at INTEGER NOT NULL DEFAULT 0,
        PRIMARY KEY (user_id, grp)
    )');
    $pdo->exec('CREATE TABLE group_rules (
        grp TEXT NOT NULL,
        ability TEXT NOT NULL,
        allowed INTEGER NOT NULL DEFAULT 1,
        updated_at INTEGER NOT NULL DEFAULT 0,
        PRIMARY KEY (grp, ability)
    )');
    $pdo->exec('CREATE TABLE app_meta (
        k TEXT PRIMARY KEY,
        v TEXT NOT NULL
    )');
    $pdo->exec('CREATE TABLE user_totp_secrets (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        secret TEXT NOT NULL,
        verified INTEGER NOT NULL DEFAULT 0
    )');
    $pdo->exec('CREATE TABLE activity_logs (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        unid TEXT NOT NULL,
        actor_type TEXT NOT NULL DEFAULT "user",
        actor_id INTEGER,
        actor_username TEXT,
        action TEXT NOT NULL,
        category TEXT NOT NULL,
        level TEXT NOT NULL DEFAULT "blue",
        target_type TEXT,
        target_id TEXT,
        target_name TEXT,
        summary TEXT,
        changes TEXT,
        ip_address TEXT,
        user_agent TEXT,
        device_name TEXT,
        created_at TEXT NOT NULL DEFAULT ""
    )');

    $insert = $pdo->prepare(
        'INSERT INTO users (id, unid, username, email, status, role) VALUES (:id, :unid, :username, :email, :status, :role)'
    );
    foreach ($users as $id => $user) {
        $insert->execute([
            ':id'       => $id,
            ':unid'     => 'U' . $id,
            ':username' => $user[0],
            ':email'    => $user[0] . '@example.com',
            ':status'   => $user[1],
            ':role'     => $user[2],
        ]);
    }

    Database::setInstance($pdo);
    Gate::flush();

    return $pdo;
};

test('引导：把 id 最小的活跃管理员提成 superadmin，重复跑不换人', static function () use ($sudoFixture): void {
    $pdo = $sudoFixture([
        1 => ['alice', 1, 'user'],
        2 => ['bob', 1, 'admin'],
        5 => ['old-admin', 1, 'admin'],
        6 => ['disabled-admin', 0, 'admin'],
    ]);

    $result = Sudo::bootstrap($pdo);
    assertSame('promoted', $result['status']);
    assertSame('bob', $result['promoted']['username'], '应选 id 最小的活跃管理员');
    assertSame('admin', $pdo->query('SELECT role FROM users WHERE id = 2')->fetchColumn());
    assertSame(1, (int)$pdo->query("SELECT COUNT(*) FROM user_groups WHERE user_id = 2 AND grp = 'superadmin'")->fetchColumn());
    assertSame(1, (int)$pdo->query("SELECT COUNT(*) FROM app_meta WHERE k = 'sudo_bootstrapped'")->fetchColumn());

    $again = Sudo::bootstrap($pdo);
    assertSame('done', $again['status'], '第二次应直接跳过');
    assertSame(1, (int)$pdo->query("SELECT COUNT(*) FROM user_groups WHERE grp = 'superadmin'")->fetchColumn(), '不重复加人');
});

test('引导：没有管理员时只 warning，之后补上管理员还能再试', static function () use ($sudoFixture): void {
    $pdo = $sudoFixture([
        1 => ['alice', 1, 'user'],
        2 => ['bob', 1, 'user'],
    ]);

    $result = Sudo::bootstrap($pdo);
    assertSame('no_admin', $result['status']);
    assertSame(0, (int)$pdo->query("SELECT COUNT(*) FROM app_meta WHERE k = 'sudo_bootstrapped'")->fetchColumn(), '没管理员时不能写完成标记');

    $pdo->exec("UPDATE users SET role = 'admin' WHERE id = 2");
    $again = Sudo::bootstrap($pdo);
    assertSame('promoted', $again['status'], '补上管理员后应能再试');
    assertSame('bob', $again['promoted']['username']);
});

test('引导：已经有 root 时只记标记，不再加人', static function () use ($sudoFixture): void {
    $pdo = $sudoFixture([
        1 => ['alice', 1, 'user'],
        2 => ['bob', 1, 'admin'],
    ]);
    $pdo->exec("INSERT INTO user_groups (user_id, grp) VALUES (1, 'superadmin')");

    $result = Sudo::bootstrap($pdo);
    assertSame('exists', $result['status']);
    assertSame(0, (int)$pdo->query("SELECT COUNT(*) FROM user_groups WHERE grp = 'superadmin' AND user_id = 2")->fetchColumn());
    assertSame(1, (int)$pdo->query("SELECT COUNT(*) FROM app_meta WHERE k = 'sudo_bootstrapped'")->fetchColumn());
});

test('密码复核只认当前密码和启用账号', static function () use ($sudoFixture): void {
    $pdo = $sudoFixture([
        1 => ['alice', 1, 'user'],
        2 => ['bob', 0, 'user'],
    ]);

    $config = require dirname(__DIR__, 2) . '/config/app.php';
    $hash = Password::hash('correct123', (string)($config['pepper'] ?? ''));
    $pdo->prepare('UPDATE users SET password_hash = :h WHERE id = 1')->execute([':h' => $hash]);
    $pdo->prepare('UPDATE users SET password_hash = :h WHERE id = 2')->execute([':h' => $hash]);

    assertTrue(Sudo::verifyPassword(1, 'correct123'), '正确密码应通过');
    assertTrue(!Sudo::verifyPassword(1, 'wrong123'), '错误密码应拒绝');
    assertTrue(!Sudo::verifyPassword(2, 'correct123'), '停用账号应拒绝');
});

test('命令解析支持引号，拒绝未闭合引号和 shell 语法', static function (): void {
    assertSame(['user', 'show', 'bob smith'], Commander::tokenize('user show "bob smith"'));
    assertSame(['logs', 'clear', '--before=2026-12-01'], Commander::tokenize("logs clear --before=2026-12-01"));

    try {
        Commander::tokenize('user show "bob');
        throw new RuntimeException('未闭合引号应抛异常');
    } catch (InvalidArgumentException $e) {
        // 预期
    }

    $commander = new Commander(1, 'alice', true);
    $result = $commander->run('user list | head');
    assertSame('err', $result['lines'][0]['class'], 'shell 语法应拒绝');
});

test('help 不需要 sudo，普通命令需要 sudo', static function () use ($sudoFixture): void {
    $sudoFixture([1 => ['alice', 1, 'user']]);

    $help = (new Commander(1, 'alice', false))->run('help');
    assertTrue(!$help['sudoRequired'], 'help 是公共命令');

    $list = (new Commander(1, 'alice', false))->run('user list');
    assertTrue($list['sudoRequired'], '没提权时普通命令应要求 sudo');

    $elevated = (new Commander(1, 'alice', true))->run('user list');
    assertTrue(!$elevated['sudoRequired'], 'CLI 提权后能跑');
    assertSame('ok', $elevated['lines'][0]['class']);
});

test('sudo 单独执行只排队，终端不再收密码', static function () use ($sudoFixture): void {
    $sudoFixture([1 => ['alice', 1, 'admin']]);

    $commander = new Commander(1, 'alice', false);
    $result = $commander->run('sudo');
    assertSame(null, $result['prompt'], 'Web 终端不再请求密码');
    assertSame('auth', $commander->pending()['kind'], '应记下等待验证');

    $elevated = new Commander(1, 'alice', true);
    $again = $elevated->run('sudo');
    assertSame('ok', $again['lines'][0]['class'], '已提权时应提示会话已开');
});

test('经典提示默认念到第一次验证成功为止', static function () use ($sudoFixture): void {
    $sudoFixture([1 => ['alice', 1, 'admin']]);

    $first = (new Commander(1, 'alice', false))->run('sudo');
    assertSame(6, count($first['lines']), '首次应带三句提示（含一个空行）');
    assertTrue(!Sudo::lectureSeen(1), '只是显示过，不能算成功');

    $second = (new Commander(1, 'alice', false))->run('sudo');
    assertSame(6, count($second['lines']), '还没验证成功就继续念');

    Sudo::markLectureShown(1);
    assertTrue(!Sudo::lectureSeen(1), 'until_success 模式下显示过不算数');

    Sudo::markLectureSuccess(1);
    $third = (new Commander(1, 'alice', false))->run('sudo');
    assertSame(0, count($third['lines']), '成功之后不再念');
});

test('sudo -v 未提权时只排队，不会把 -v 当命令执行', static function () use ($sudoFixture): void {
    $sudoFixture([1 => ['alice', 1, 'admin']]);

    $commander = new Commander(1, 'alice', false);
    $result = $commander->run('sudo -v');
    assertSame(null, $result['prompt'], 'Web 终端不再请求密码');
    assertSame('', $commander->pending()['line'], '验证通过后不应再执行 -v');
});

test('有待验证的 sudo 请求时，公共命令照常执行', static function () use ($sudoFixture): void {
    $sudoFixture([1 => ['alice', 1, 'admin']]);

    $commander = new Commander(1, 'alice', false);
    $commander->run('sudo');
    assertSame('auth', $commander->pending()['kind']);

    $help = $commander->run('help');
    assertTrue(!$help['sudoRequired'], 'help 不该被待验证状态挡住');
    assertSame(null, $commander->pending(), '待验证状态应被清掉');

    $list = $commander->run('user list');
    assertTrue($list['sudoRequired'], '普通命令仍要求验证');
});

test('验证链接：签发、复用，TOTP 或密码复核后开启会话', static function () use ($sudoFixture): void {
    $pdo = $sudoFixture([1 => ['alice', 1, 'admin']]);
    RateLimiter::reset('sudo:1:web');
    $_SESSION = [];

    $request = Sudo::requestAuthorize(1);
    assertTrue(strlen($request['token']) >= 32, '应签发随机 token');
    assertTrue(str_contains($request['url'], '/admin/sudo/authorize'), '链接指向验证页');
    assertSame($request['token'], Sudo::authorizeRequest(1)['token'], '没被用掉的链接应复用');
    assertTrue(!Sudo::verifyAuthorize(1, 'wrong-token', 'password', 'x')['ok'], 'token 不对不通过');

    $secret = TOTP::generateSecret();
    $pdo->prepare('INSERT INTO user_totp_secrets (user_id, secret, verified) VALUES (1, :s, 1)')
        ->execute([':s' => $secret]);
    assertSame(['totp'], Sudo::authorizeMethods(1), '没设密码时只列 TOTP');

    $code = TOTP::getCode($secret);
    $wrong = $code === '000000' ? '111111' : '000000';
    assertTrue(!Sudo::verifyAuthorize(1, $request['token'], 'totp', $wrong)['ok'], '错码不通过');

    assertTrue(Sudo::verifyAuthorize(1, $request['token'], 'totp', $code)['ok'], '正确 TOTP 应通过');
    assertTrue(Sudo::active(1), '通过后会话应激活');
    assertSame(null, Sudo::authorizeRequest(1), '用过的链接作废');

    $_SESSION = [];
    $config = require dirname(__DIR__, 2) . '/config/app.php';
    $hash = Password::hash('correct123', (string)($config['pepper'] ?? ''));
    $pdo->prepare('UPDATE users SET password_hash = :h WHERE id = 1')->execute([':h' => $hash]);
    assertTrue(in_array('password', Sudo::authorizeMethods(1), true), '设了密码就列密码');

    $request = Sudo::requestAuthorize(1);
    assertTrue(!Sudo::verifyAuthorize(1, $request['token'], 'password', 'nope')['ok'], '错密码不通过');
    assertTrue(Sudo::verifyAuthorize(1, $request['token'], 'password', 'correct123')['ok'], '密码应能复核');

    $_SESSION = [];
});

test('改密码分两步：第一遍只存哈希，第二遍不一致就作废', static function () use ($sudoFixture): void {
    $sudoFixture([1 => ['alice', 1, 'admin']]);

    $commander = new Commander(1, 'alice', true);
    $first = $commander->run('user passwd alice');
    assertSame('secret', $first['prompt']['kind']);
    assertSame('new', $commander->pending()['stage']);

    $second = $commander->run('Password123');
    assertSame('secret', $second['prompt']['kind']);
    assertSame('confirm', $commander->pending()['stage']);
    assertTrue(!isset($commander->pending()['password']), '不能把明文密码放进 pending');
    assertTrue(isset($commander->pending()['first_hash']), '只存第一次输入的哈希');

    $mismatch = $commander->run('Password456');
    assertSame('err', $mismatch['lines'][0]['class']);
    assertSame(null, $commander->pending(), '不一致就清掉 pending');
});
