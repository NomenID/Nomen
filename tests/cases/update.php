<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

use Nomen\Src\AutoUpdate;
use Nomen\Src\PackageRules;
use Nomen\Src\UpdateCheck;
use Nomen\Src\UpdatePackage;

test('自动更新只默认覆盖最后一位，第二位/第一位要显式放开', static function (): void {
    assertSame('patch', AutoUpdate::updateKind('1.7.0', '1.7.1'));
    assertSame('minor', AutoUpdate::updateKind('1.7.0', '1.8.0'));
    assertSame('major', AutoUpdate::updateKind('1.7.0', '2.0.0'));
    assertSame('none', AutoUpdate::updateKind('1.7.0', '1.7.0'));

    // 默认 scope = patch
    assertTrue(AutoUpdate::scopeAllows('1.7.0', '1.7.1'));
    assertTrue(!AutoUpdate::scopeAllows('1.7.0', '1.8.0'));
    assertTrue(!AutoUpdate::scopeAllows('1.7.0', '2.0.0'));
    assertTrue(!AutoUpdate::scopeAllows('1.7.0+qb.20261118', '1.7.1'), 'QuickBuild 永不自动更新');
    assertSame('patch', AutoUpdate::updateKind('1.21.0+qb.202612151430', '1.21.0'), '正式版接替同基础 QuickBuild');
    assertTrue(!AutoUpdate::scopeAllows('1.21.0+qb.202612151430', '1.21.0'), 'QuickBuild 升正式版也只能手动');
    assertTrue(!AutoUpdate::scopeAllows('1.20.2', '1.21.0+qb.202612151430'), '不会自动装到 QuickBuild');
});

test('优先级阈值只挡住更低级别', static function (): void {
    assertTrue(AutoUpdate::priorityAllows('security'));
    assertTrue(AutoUpdate::priorityAllows('critical'));
    assertTrue(AutoUpdate::priorityAllows('normal'));
    assertTrue(!AutoUpdate::priorityAllows('feature'), '默认最低优先级是 normal');
    assertTrue(AutoUpdate::priorityBypassesWindow('security'));
    assertTrue(AutoUpdate::priorityBypassesWindow('critical'));
    assertTrue(!AutoUpdate::priorityBypassesWindow('normal'));
});

test('维护窗口支持普通段和跨午夜', static function (): void {
    assertTrue(AutoUpdate::windowAllows('03:00-05:00', 4 * 60));
    assertTrue(!AutoUpdate::windowAllows('03:00-05:00', 5 * 60));
    assertTrue(!AutoUpdate::windowAllows('03:00-05:00', 2 * 60));

    assertTrue(AutoUpdate::windowAllows('23:00-02:00', 23 * 60 + 30));
    assertTrue(AutoUpdate::windowAllows('23:00-02:00', 60));
    assertTrue(!AutoUpdate::windowAllows('23:00-02:00', 12 * 60));
    assertTrue(AutoUpdate::windowAllows('', 12 * 60), '空窗口 = 不限');
});

test('维护窗口支持白名单和黑名单两种模式', static function (): void {
    // 白名单：只在窗口内放行
    assertTrue(AutoUpdate::windowAllowsMode('03:00-05:00', 'allow', 4 * 60));
    assertTrue(!AutoUpdate::windowAllowsMode('03:00-05:00', 'allow', 12 * 60));

    // 黑名单：窗口内不放行，其余时间放行
    assertTrue(!AutoUpdate::windowAllowsMode('09:00-18:00', 'deny', 12 * 60));
    assertTrue(AutoUpdate::windowAllowsMode('09:00-18:00', 'deny', 2 * 60));
    assertTrue(!AutoUpdate::windowAllowsMode('23:00-02:00', 'deny', 23 * 60 + 30));
    assertTrue(AutoUpdate::windowAllowsMode('23:00-02:00', 'deny', 12 * 60));

    // 空窗口：两种模式都不限制
    assertTrue(AutoUpdate::windowAllowsMode('', 'allow', 12 * 60));
    assertTrue(AutoUpdate::windowAllowsMode('', 'deny', 12 * 60));
});

test('更新包路径不允许跳出站点根目录', static function (): void {
    assertTrue(UpdatePackage::isSafeEntry('src/AutoUpdate.php'));
    assertTrue(UpdatePackage::isSafeEntry('public/assets/dist/app.js'));

    assertTrue(!UpdatePackage::isSafeEntry(''));
    assertTrue(!UpdatePackage::isSafeEntry('/etc/passwd'));
    assertTrue(!UpdatePackage::isSafeEntry('../config/installed.php'));
    assertTrue(!UpdatePackage::isSafeEntry('src/../../etc/passwd'));
    assertTrue(!UpdatePackage::isSafeEntry('C:/Windows/win.ini'));
    assertTrue(!UpdatePackage::isSafeEntry("src/a\0b.php"));
});

test('版本比较只看前三段数字', static function (): void {
    assertTrue(UpdateCheck::isNewer('1.7.1', '1.7.0'));
    assertTrue(UpdateCheck::isNewer('1.8.0', '1.7.9'));
    assertTrue(!UpdateCheck::isNewer('1.7.0', '1.7.0'));
    assertTrue(!UpdateCheck::isNewer('1.7.0', '1.7.1'));

    assertSame('1.9', UpdateCheck::branch('1.9.0'));
    assertSame('1.9', UpdateCheck::branch('1.9.0+qb.20261120'));
    assertSame('2.0', UpdateCheck::branch('2.0.0'));
});

test('版本比较正确区分正式版和 QuickBuild 预发布版', static function (): void {
    assertTrue(UpdateCheck::isStable('1.21.0'));
    assertTrue(!UpdateCheck::isStable('1.21.0+qb.202612151430'));
    assertTrue(!UpdateCheck::isStable('1.21.0-rc.1'));

    assertTrue(UpdateCheck::isNewer('1.21.0', '1.21.0+qb.202612151430'), '同基础版本正式版比 QuickBuild 新');
    assertTrue(!UpdateCheck::isNewer('1.21.0+qb.202612151430', '1.21.0'), 'QuickBuild 不能盖过正式版');
    assertTrue(UpdateCheck::isNewer('1.21.1', '1.21.0+qb.202612151430'));
    assertTrue(UpdateCheck::isNewer('1.22.0', '1.21.0+qb.202612151430'));
    assertTrue(!UpdateCheck::isNewer('1.20.9', '1.21.0+qb.202612151430'));

    assertTrue(UpdateCheck::isNewer('1.21.0+qb.202612151431', '1.21.0+qb.202612151430'), 'QuickBuild 按 UTC 时间戳比');
    assertTrue(UpdateCheck::isNewer('1.21.0+qb.202612151430', '1.21.0+qb.20261215'), '12 位时间号比旧 8 位日期号晚');
    assertTrue(UpdateCheck::isNewer('1.21.0+qb.20261216', '1.21.0+qb.202612151430'), '第二天 00:00 比前一天 14:30 晚');
    assertTrue(!UpdateCheck::isNewer('1.21.0+qb.202612151430', '1.21.0+qb.202612151430'));

    assertTrue(UpdateCheck::isNewerBase('1.21.1', '1.21.0+qb.202612151430'));
    assertTrue(!UpdateCheck::isNewerBase('1.21.0', '1.21.0+qb.202612151430'), '最低支持版本按基础版本判，同版 QuickBuild 不算低于');
});

test('发布源只把正式版当更新目标，QuickBuild 不会被下一个 QuickBuild 带走', static function (): void {
    $payload = [
        'releases' => [
            ['version' => '1.21.0', 'branch' => '1.21'],
            ['version' => '1.21.0+qb.202612151500', 'branch' => '1.21'],
            ['version' => '1.20.2', 'branch' => '1.20'],
        ],
        'support' => [
            '1.21' => ['status' => 'active'],
            '1.20' => ['status' => 'active'],
        ],
    ];

    $pick = UpdateCheck::select($payload, '1.21.0+qb.202612151430');
    assertSame('same_branch', $pick['reason']);
    assertSame('1.21.0', $pick['offer']['version'], 'QuickBuild 只提示同版本正式版');

    $pick = UpdateCheck::select($payload, '1.21.0');
    assertSame('up_to_date', $pick['reason']);
    assertSame(null, $pick['offer'], '正式版不会被更新的 QuickBuild 盖过');

    $onlyQb = ['releases' => [['version' => '1.21.0+qb.202612151500']], 'support' => ['1.21' => ['status' => 'active']]];
    $pick = UpdateCheck::select($onlyQb, '1.21.0+qb.202612151430');
    assertSame('up_to_date', $pick['reason']);
    assertSame(null, $pick['offer']);
});

test('多分支发布源：优先挑同一分支的补丁', static function (): void {
    $payload = [
        'releases' => [
            ['version' => '1.9.0', 'branch' => '1.9'],
            ['version' => '1.8.5', 'branch' => '1.8'],
        ],
        'support' => [
            '1.9' => ['status' => 'active'],
            '1.8' => ['status' => 'maintenance'],
        ],
    ];

    // 1.8.4 该拿 1.8.5，不能被 1.9.0 盖掉
    $pick = UpdateCheck::select($payload, '1.8.4');
    assertSame('same_branch', $pick['reason']);
    assertSame('1.8.5', $pick['offer']['version']);
    assertSame('maintenance', $pick['branchStatus']);

    // 1.9.0 已经最新
    $pick = UpdateCheck::select($payload, '1.9.0');
    assertSame('up_to_date', $pick['reason']);
    assertSame(null, $pick['offer']);

    // 1.9.1 比发布源还新（自建版本）也不该回退
    $pick = UpdateCheck::select($payload, '1.9.1');
    assertSame('up_to_date', $pick['reason']);
});

test('多分支发布源：停更分支给升级目标与路径', static function (): void {
    $payload = [
        'releases' => [
            ['version' => '1.9.0', 'branch' => '1.9'],
            ['version' => '1.8.5', 'branch' => '1.8'],
            ['version' => '1.7.3', 'branch' => '1.7'],
        ],
        'support' => [
            '1.9' => ['status' => 'active'],
            '1.8' => ['status' => 'maintenance'],
            '1.7' => ['status' => 'eol', 'last' => '1.7.3'],
        ],
    ];

    // 1.7.1：自己分支虽然停更，但还有最后一版 1.7.3，先把同分支的补丁装上
    $pick = UpdateCheck::select($payload, '1.7.1');
    assertSame('same_branch', $pick['reason']);
    assertSame('1.7.3', $pick['offer']['version']);

    // 到 1.7.3 之后才提示跨分支，给最近的高一级分支（1.8）和路径
    $pick = UpdateCheck::select($payload, '1.7.3');
    assertSame('eol_branch', $pick['reason']);
    assertSame('1.8.5', $pick['offer']['version']);
    assertSame(['1.8.5'], $pick['path'], '路径要按版本顺序列');

    // 1.6.x 完全不在支持表里；1.7 已经停更，直接指到 1.8
    $pick = UpdateCheck::select($payload, '1.6.2');
    assertSame('unknown_branch', $pick['reason']);
    assertSame('1.8.5', $pick['offer']['version'], '只往受支持的分支引导');
    assertSame(['1.8.5'], $pick['path']);

    // 已经停更且没有更高分支可用：只报停更，不给版本
    $only = ['releases' => [['version' => '1.7.3', 'branch' => '1.7']], 'support' => ['1.7' => ['status' => 'eol']]];
    $pick = UpdateCheck::select($only, '1.7.3');
    assertSame('up_to_date', $pick['reason']);
    assertSame('eol', $pick['branchStatus']);
});

test('多分支发布源：维护中的分支也会提示更高的次要版本', static function (): void {
    $payload = [
        'releases' => [['version' => '1.9.0', 'branch' => '1.9']],
        'support' => [
            '1.9' => ['status' => 'active'],
            '1.8' => ['status' => 'maintenance'],
        ],
    ];

    // 1.8 分支没有新补丁，但 1.9.0 是更高版本：不能装死说「已是最新」
    $pick = UpdateCheck::select($payload, '1.8.4');
    assertSame('cross_branch', $pick['reason']);
    assertSame('1.9.0', $pick['offer']['version']);
    assertSame('maintenance', $pick['branchStatus']);
    assertSame([], $pick['path'], '维护中的分支不缺中间版本，不用给路径');

    // 1.9.0 自己才是最新
    $pick = UpdateCheck::select($payload, '1.9.0');
    assertSame('up_to_date', $pick['reason']);
});

test('老格式单条发布源行为不变', static function (): void {
    $payload = ['releases' => [['version' => '1.9.0']], 'support' => []];

    $pick = UpdateCheck::select($payload, '1.8.4');
    assertSame('cross_branch', $pick['reason'], '老格式没有分支表，按全局最高走');
    assertSame('1.9.0', $pick['offer']['version']);
    assertSame('active', $pick['branchStatus']);

    $pick = UpdateCheck::select($payload, '1.9.0');
    assertSame('up_to_date', $pick['reason']);
});

test('支持表按日期判阶段：功能期 / 安全期 / 停止支持', static function (): void {
    $support = [
        '1.18' => ['status' => 'active', 'active_until' => '2026-12-20', 'security_until' => '2027-04-20'],
        '1.17' => ['status' => 'maintenance', 'active_until' => '2026-11-20', 'security_until' => '2027-03-20'],
        '1.16' => ['status' => 'active', 'active_until' => '2026-10-01', 'security_until' => '2027-02-01'],
    ];

    assertSame('active', UpdateCheck::supportStatus('1.18', $support, '2026-12-13'));
    assertSame('maintenance', UpdateCheck::supportStatus('1.18', $support, '2026-12-21'), '功能期过了降为安全支持');
    assertSame('maintenance', UpdateCheck::supportStatus('1.17', $support, '2026-12-13'));
    assertSame('maintenance', UpdateCheck::supportStatus('1.16', $support, '2027-02-01'), '到期日当天仍算支持');
    assertSame('eol', UpdateCheck::supportStatus('1.16', $support, '2027-02-02'), '安全期过了停止支持');
    assertSame('unknown', UpdateCheck::supportStatus('1.10', $support, '2026-12-13'), '不在表里就是 unknown');
});

test('支持表：显式 eol 优先于日期，没日期时用 status 兜底', static function (): void {
    $support = [
        '1.18' => ['status' => 'eol', 'active_until' => '2099-01-01', 'security_until' => '2099-06-01'],
        '1.17' => ['status' => 'maintenance'],
        '1.16' => ['status' => 'weird'],
    ];

    assertSame('eol', UpdateCheck::supportStatus('1.18', $support, '2026-12-13'), '手动终止不等到期日');
    assertSame('maintenance', UpdateCheck::supportStatus('1.17', $support, '2026-12-13'), '老格式只有 status');
    assertSame('unknown', UpdateCheck::supportStatus('1.16', $support, '2026-12-13'), '不认识的 status 当 unknown');
});

test('支持表按日期判状态后，停更分支给出升级目标', static function (): void {
    $payload = [
        'releases' => [
            ['version' => '1.19.0', 'branch' => '1.19'],
            ['version' => '1.18.3', 'branch' => '1.18'],
        ],
        'support' => [
            '1.19' => ['status' => 'active', 'active_until' => '2099-01-01', 'security_until' => '2099-06-01'],
            // 安全期已过，但 status 还写着 active：日期说了算
            '1.18' => ['status' => 'active', 'active_until' => '2000-01-01', 'security_until' => '2000-06-01'],
        ],
    ];

    $pick = UpdateCheck::select($payload, '1.18.3');
    assertSame('eol', $pick['branchStatus']);
    assertSame('eol_branch', $pick['reason']);
    assertSame('1.19.0', $pick['offer']['version']);
    assertSame(['1.19.0'], $pick['path']);
});

test('发布包排除本地编辑器目录', static function (): void {
    assertTrue(in_array('.trae', PackageRules::packExcludes(), true), '本地编辑器目录不应进入发布包');
});
