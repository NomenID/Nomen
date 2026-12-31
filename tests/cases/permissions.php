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
use Nomen\Src\Hooks;
use Nomen\Src\Permissions;

/**
 * 权限判定的核心语义：组并集、deny 覆盖、默认拒绝、通配、checker、role 兼容。
 *
 * 每次造一个干净的内存库：整套逻辑都走 Database::getInstance()，测试没有站点配置可读。
 */
$permFixture = static function (): PDO {
    $pdo = new PDO('sqlite::memory:', null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $pdo->exec('CREATE TABLE users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        unid TEXT NOT NULL,
        username TEXT NOT NULL,
        email TEXT,
        email_verified INTEGER NOT NULL DEFAULT 1,
        status INTEGER NOT NULL DEFAULT 1,
        role TEXT NOT NULL DEFAULT "user"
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
    $pdo->exec('CREATE TABLE permission_groups (
        name TEXT NOT NULL PRIMARY KEY,
        label TEXT NOT NULL,
        created_by INTEGER NOT NULL DEFAULT 0,
        created_at INTEGER NOT NULL DEFAULT 0
    )');

    // 1 普通用户、2 旧版管理员、3 停用账号
    $pdo->exec("INSERT INTO users (unid, username, email, status, role) VALUES
        ('U1', 'alice', 'a@example.com', 1, 'user'),
        ('U2', 'bob',   'b@example.com', 1, 'admin'),
        ('U3', 'carol', 'c@example.com', 0, 'user')");

    Database::setInstance($pdo);
    Gate::flush();

    return $pdo;
};

test('默认拒绝：没组的用户和匿名都没有任何能力', static function () use ($permFixture): void {
    $permFixture();

    assertTrue(!Gate::userCan(1, 'users.manage'), '没授权就该拒绝');
    assertTrue(!Gate::userCan(1, 'admin.access'), '普通用户不该进后台');
    assertTrue(!Gate::userCan(0, 'admin.access'), '匿名不该有任何能力');
    assertTrue(!Gate::userCan(999, 'users.manage'), '不存在的用户也拒绝');
});

test('组授权进门，撤权出门，都在同一请求内生效', static function () use ($permFixture): void {
    $permFixture();

    Permissions::setRule('support', 'users.manage', true);
    Permissions::assignGroup(1, 'support');
    Gate::flush();

    assertTrue(Gate::userCan(1, 'users.manage'), '加组后应立刻有权限');
    assertTrue(!Gate::userCan(1, 'logs.view'), '没给的能力不能有');

    Permissions::assignGroups(1, []);
    Gate::flush();

    assertTrue(!Gate::userCan(1, 'users.manage'), '移出组后应立刻失去权限');
});

test('特权账号没验证自己的邮箱时组能力被挡住，验证后恢复', static function () use ($permFixture): void {
    $pdo = $permFixture();

    Permissions::setRule('support', 'users.manage', true);
    Permissions::assignGroup(1, 'support');
    Gate::flush();
    assertTrue(Gate::userCan(1, 'users.manage'), '默认已验证：组能力应生效');

    $pdo->exec('UPDATE users SET email_verified = 0 WHERE id = 1');
    Gate::flush();
    assertTrue(!Gate::userCan(1, 'users.manage'), '没验证邮箱的特权账号不应拿到组能力');

    $pdo->exec('UPDATE users SET email_verified = 1 WHERE id = 1');
    Gate::flush();
    assertTrue(Gate::userCan(1, 'users.manage'), '验证邮箱后组能力应恢复');
});

test('deny 盖过其它任何组的 allow', static function () use ($permFixture): void {
    $permFixture();

    // bob 在 administrator（通配 *），再进一个拒绝 logs.view 的组
    assertTrue(Gate::userCan(2, 'logs.view'), 'administrator 的 * 应覆盖全部能力');

    Permissions::setRule('auditor', 'logs.view', false);
    Permissions::assignGroup(2, 'auditor');
    Gate::flush();

    assertTrue(!Gate::userCan(2, 'logs.view'), '一组拒绝就该拒绝，哪怕别的组允许');
    assertTrue(Gate::userCan(2, 'users.manage'), '只拒绝了一个能力，其它不受影响');
});

test('组规则支持前缀通配和全通配', static function () use ($permFixture): void {
    $permFixture();

    Permissions::register('docs.manage', ['label' => 'Manage docs']);
    Permissions::register('docs.edit', ['label' => 'Edit docs']);
    Permissions::setRule('writer', 'docs.*', true);
    Permissions::assignGroup(1, 'writer');
    Gate::flush();

    assertTrue(Gate::userCan(1, 'docs.manage'));
    assertTrue(Gate::userCan(1, 'docs.edit'));
    assertTrue(!Gate::userCan(1, 'apps.manage'), '通配不该外溢到别的命名空间');
});

test('owns helper：按字段判归属，可选管理权放行', static function () use ($permFixture): void {
    $permFixture();

    Permissions::register('docs.edit', ['label' => 'Edit docs'], Permissions::owns('author_id', 'docs.manage'));
    Permissions::register('docs.manage', ['label' => 'Manage all docs']);
    Permissions::setRule('writer', 'docs.edit', true);
    Permissions::assignGroup(1, 'writer');
    Gate::flush();

    assertTrue(Gate::userCan(1, 'docs.edit', ['author_id' => 1]), '作者本人应通过');
    assertTrue(!Gate::userCan(1, 'docs.edit', ['author_id' => 99]), '别人的应拒绝');
    assertTrue(Permissions::checker('docs.edit') !== null, 'owns 注册后应有 checker');

    Permissions::setRule('writer', 'docs.manage', true);
    Gate::flush();
    assertTrue(Gate::userCan(1, 'docs.edit', ['author_id' => 99]), '有管理权的应越过归属限制');
});

test('owns helper 支持对象资源', static function () use ($permFixture): void {
    $permFixture();

    Permissions::register('note.edit', ['label' => 'Edit note'], Permissions::owns());
    Permissions::setRule('writer', 'note.edit', true);
    Permissions::assignGroup(1, 'writer');
    Gate::flush();

    $mine = (object)['user_id' => 1];
    $other = (object)['user_id' => 2];
    assertTrue(Gate::userCan(1, 'note.edit', $mine), '对象字段命中应通过');
    assertTrue(!Gate::userCan(1, 'note.edit', $other), '对象字段不命中应拒绝');
});

test('注册的 checker 只放行资源本人', static function () use ($permFixture): void {
    $permFixture();

    Permissions::register(
        'docs.edit',
        ['label' => 'Edit docs'],
        static fn(int $userId, array $doc): bool => (int)$doc['author_id'] === $userId
    );
    Permissions::setRule('writer', 'docs.edit', true);
    Permissions::assignGroup(1, 'writer');
    Gate::flush();

    assertTrue(Gate::userCan(1, 'docs.edit', ['author_id' => 1]), '作者本人应通过');
    assertTrue(!Gate::userCan(1, 'docs.edit', ['author_id' => 99]), '别人写的应拒绝');
});

test('role=admin 的旧库兜底；停用账号不吃授权', static function () use ($permFixture): void {
    $permFixture();

    // 没有组行，只有 role 快照——迁移前的老站点行为必须不变
    assertTrue(Gate::userCan(2, 'admin.access'), 'role=admin 应视同在 administrator 组');
    assertTrue(Gate::userCan(2, 'users.manage'), 'role=admin 应拿到通配能力');

    // 停用账号（status=0）即使被指派了组也不生效
    Permissions::setRule('support', 'users.manage', true);
    Permissions::assignGroup(3, 'support');
    Gate::flush();

    assertTrue(!Gate::userCan(3, 'users.manage'), '停用账号不该吃授权');
});

test('assignGroups 同步 users.role，隐式组不可指派', static function () use ($permFixture): void {
    $pdo = $permFixture();

    Permissions::assignGroups(1, ['support', 'administrator'], 2);
    Gate::flush();
    assertSame('admin', $pdo->query('SELECT role FROM users WHERE id = 1')->fetchColumn(), '进 administrator 组要同步 role');

    Permissions::assignGroups(1, ['*', 'user', 'support'], 2);
    Gate::flush();
    assertSame('user', $pdo->query('SELECT role FROM users WHERE id = 1')->fetchColumn(), '出 administrator 组要同步回 user');
    assertSame(['support'], Permissions::assignedGroups(1), '隐式组不能被写入 user_groups');
});

test('删掉后台规则就回落到 config 默认', static function () use ($permFixture): void {
    $permFixture();

    // support 在 config 里没定义 → 默认没有 users.manage
    Permissions::setRule('support', 'users.manage', true);
    Permissions::assignGroup(1, 'support');
    Gate::flush();
    assertTrue(Gate::userCan(1, 'users.manage'));

    Permissions::setRule('support', 'users.manage', null);
    Gate::flush();
    assertTrue(!Gate::userCan(1, 'users.manage'), '删掉覆盖规则应回落到默认（拒绝）');
    assertTrue(!Permissions::hasDbRule('support', 'users.manage'), '规则行应被删掉');
});

test('无效组名与隐式组不能写规则', static function () use ($permFixture): void {
    $permFixture();

    assertTrue(!Permissions::setRule('*', 'users.manage', true), '隐式组不可写规则');
    assertTrue(!Permissions::setRule('user', 'users.manage', true), '隐式组不可写规则');
    assertTrue(!Permissions::setRule('Bad Group', 'users.manage', true), '组名不合法应拒绝');
    assertTrue(Permissions::setRule('support', 'users.manage', true), '合法组名应通过');
});

test('受保护能力只认精确规则，superadmin 组始终全通', static function () use ($permFixture): void {
    $permFixture();

    assertSame(null, Permissions::groupAbility('administrator', 'updates.install'), 'administrator 的 * 不该给受保护能力');
    assertSame(null, Permissions::groupAbility('administrator', 'sudo.access'), 'administrator 默认没有 sudo.access');
    assertSame(true, Permissions::groupAbility('superadmin', 'sudo.access'), 'superadmin 组始终有 sudo.access');
    assertSame(true, Permissions::groupAbility('superadmin', 'updates.install'), 'superadmin 组始终全通');

    assertTrue(!Gate::userCan(2, 'updates.install'), 'role=admin 也拿不到受保护能力');
    assertTrue(Gate::userCan(2, 'updates.manage'), '普通能力不受影响');
});

test('受保护能力的授权只有拿到 sudo.access 的人能改', static function () use ($permFixture): void {
    $permFixture();

    assertTrue(!Permissions::setRule('administrator', 'updates.install', true, 0), '没有操作者时不能改');
    assertTrue(!Permissions::setRule('administrator', 'updates.install', true, 2), '普通管理员不能改');
    assertTrue(!Permissions::setRule('superadmin', 'users.manage', true, 2), 'superadmin 组固定，不能改规则');

    Permissions::assignGroup(1, 'superadmin', 0, true);
    Gate::flush();
    assertTrue(Permissions::setRule('administrator', 'updates.install', true, 1), 'root 可以精确授予受保护能力');
    assertTrue(Gate::userCan(2, 'updates.install'), '精确规则生效');
});

test('最后一名能开 sudo 的活跃账号不能被撤组', static function () use ($permFixture): void {
    $permFixture();

    Permissions::assignGroup(1, 'superadmin', 0, true);
    Gate::flush();
    assertSame([1], Permissions::activeRootUserIds(), '只有一名 root');
    assertTrue(Permissions::isLastRootUser(1), '应判定为最后一名');
    assertTrue(!Permissions::removeGroup(1, 'superadmin', 0, true), '最后一名不能被撤');
    assertSame(['superadmin'], Permissions::assignedGroups(1), '失败的撤组不能落库');

    Permissions::assignGroup(2, 'superadmin', 0, true);
    Gate::flush();
    assertSame(2, count(Permissions::activeRootUserIds()), '两名 root');
    assertTrue(Permissions::removeGroup(1, 'superadmin', 0, true), '有第二名 root 时允许撤');
});

test('普通管理员不能授予 superadmin，root 可以', static function () use ($permFixture): void {
    $pdo = $permFixture();

    assertTrue(!Permissions::assignGroups(1, ['superadmin'], 2), '普通管理员不能把 superadmin 发出去');
    assertTrue(!Permissions::assignGroup(1, 'superadmin', 2), '单加也不行');

    Permissions::assignGroup(2, 'superadmin', 0, true);
    Gate::flush();
    assertTrue(Permissions::assignGroup(1, 'superadmin', 2), 'root 操作者可以授予');
    assertSame('admin', $pdo->query('SELECT role FROM users WHERE id = 1')->fetchColumn(), 'superadmin 要同步 role 快照');
});

test('插件默认授权只在 config / 数据库都没写时生效', static function () use ($permFixture): void {
    $permFixture();

    Permissions::register('demo.bookmarks', ['label' => 'Bookmarks']);
    Permissions::registerDefaults('demo', [
        'demo.bookmarks' => ['user' => true, 'support' => false],
    ]);

    assertSame(true, Permissions::groupAbility('user', 'demo.bookmarks'), '隐式 user 组吃到插件默认');
    assertSame(false, Permissions::groupAbility('support', 'demo.bookmarks'));
    assertSame(true, Permissions::groupAbility('administrator', 'demo.bookmarks'), 'config 的 administrator 通配优先');

    // 后台写规则覆盖插件默认
    Permissions::setRule('support', 'demo.bookmarks', true);
    assertSame(true, Permissions::groupAbility('support', 'demo.bookmarks'), '数据库规则压过插件默认');

    // 没声明默认的组仍然是拒绝
    assertSame(null, Permissions::groupAbility('editor', 'demo.bookmarks'));
});

test('角色套用：写入 allow 规则，可被单条覆盖，隐式组与固定组拒绝', static function () use ($permFixture): void {
    $permFixture();

    assertTrue(count(Permissions::roles()) > 0, 'config 里应有预设角色');
    $role = array_key_first(Permissions::roles());

    $written = Permissions::applyRole('support', $role, 0);
    assertTrue($written > 0, '角色应写入若干能力');
    Gate::flush();

    $abilities = Permissions::roles()[$role]['abilities'];
    foreach ($abilities as $ability => $_) {
        assertSame(true, Permissions::groupAbility('support', $ability), '角色里的能力应为 allow');
    }

    // 套用后仍可单独改一条
    $first = array_key_first($abilities);
    Permissions::setRule('support', $first, false);
    assertSame(false, Permissions::groupAbility('support', $first), '套用后应能单独拒绝某条');

    assertSame(0, Permissions::applyRole('*', $role, 0), '隐式组不能套用');
    assertSame(0, Permissions::applyRole('user', $role, 0), '隐式组不能套用');
    assertSame(0, Permissions::applyRole('support', 'nonexistent-role', 0), '不存在的角色应返回 0');
});

test('abilitiesFor 只列用户拿到的能力，跳过受保护项，标注条件能力', static function () use ($permFixture): void {
    $permFixture();

    Permissions::register('docs.edit', ['label' => 'Edit docs'], Permissions::owns('author_id'));
    Permissions::setRule('support', 'logs.view', true);
    Permissions::setRule('support', 'docs.edit', true);
    Permissions::assignGroup(1, 'support');
    Gate::flush();

    $list = Gate::abilitiesFor(1);
    $byName = [];
    foreach ($list as $row) {
        $byName[$row['name']] = $row;
    }

    assert(isset($byName['logs.view']), '拿到的能力应出现在列表');
    assert(!isset($byName['users.manage']), '没拿到的能力不该出现');
    assert(!isset($byName['sudo.access']), '受保护能力不该露给用户');
    assert($byName['docs.edit']['conditional'] === true, '带 checker 的能力应标注 conditional');
    assert($byName['logs.view']['conditional'] === false, '普通能力不该标注 conditional');
});

test('查看、隐私查看、改用户、改组和权限管理是分开的能力', static function () use ($permFixture): void {
    $permFixture();

    Permissions::setRule('viewer', 'users.view', true);
    Permissions::setRule('viewer', 'users.view.private', true);
    Permissions::assignGroup(1, 'viewer');
    Gate::flush();

    assertTrue(Gate::userCan(1, 'users.view'), '仅查看组应有 users.view');
    assertTrue(Gate::userCan(1, 'users.view.private'), '显式给的隐私查看能力应生效');
    assertTrue(!Gate::userCan(1, 'users.manage'), '查看不该顺带改用户');
    assertTrue(!Gate::userCan(1, 'users.groups'), '查看不该顺带改组');
    assertTrue(!Gate::userCan(1, 'permissions.manage'), '查看不该顺带改权限规则');

    assertTrue(Gate::userCan(2, 'users.view'), 'administrator 的通配覆盖查看能力');
    assertTrue(Gate::userCan(2, 'users.view.private'), 'administrator 的通配覆盖隐私查看');
    assertTrue(Gate::userCan(2, 'users.groups'), 'administrator 的通配覆盖改组能力');
    assertTrue(Gate::userCan(2, 'permissions.manage'), 'administrator 的通配覆盖权限管理');
});

test('权限管理员只能授予自己有的能力，不能改更高权限的组', static function () use ($permFixture): void {
    $permFixture();

    Permissions::setRule('operators', 'permissions.manage', true);
    Permissions::setRule('operators', 'users.view', true);
    Permissions::assignGroup(1, 'operators');
    Gate::flush();

    assertTrue(Permissions::setRule('support', 'users.view', true, 1), '能授自己有的能力');
    assertTrue(!Permissions::setRule('support', 'logs.view', true, 1), '不能授自己没有的能力');
    assertTrue(!Permissions::setRule('support', '*', true, 1), '不能发覆盖自己没有能力的通配');
    assertTrue(!Permissions::setRule('administrator', 'logs.view', true, 1), '不能改能力超出自己的组');
    assertTrue(!Permissions::setRule('administrator', 'users.view', false, 1), '也不能削减更高权限的组');
    assertTrue(Permissions::setRule('support', 'users.view', true, 0), '无操作者的内部调用仍可用');
});

test('目标账号保护：低权限管理员不能改高权限账号或把别人提上去', static function () use ($permFixture): void {
    $permFixture();

    assertTrue(!Permissions::canManageTarget(1, 2), '普通用户管不了管理员');
    assertTrue(Permissions::canManageTarget(2, 1), '管理员可以管普通用户');

    Permissions::setRule('desk', 'users.groups', true);
    Permissions::setRule('desk', 'users.manage', true);
    Permissions::assignGroup(1, 'desk');
    Gate::flush();

    assertTrue(!Permissions::assignGroup(3, 'administrator', 1), '客服不能把别人发成管理员');
    assertTrue(!Permissions::assignGroup(2, 'desk', 1), '不能改更高权限账号的组');
    assertTrue(!Permissions::removeGroup(2, 'administrator', 1), '不能撤管理员的组');

    Permissions::assignGroup(1, 'superadmin', 0, true);
    Gate::flush();
    assertTrue(Permissions::canManageTarget(1, 2), '超级管理员能管管理员');
    assertTrue(Permissions::assignGroup(2, 'desk', 1), '超级管理员能把 desk 发给管理员');
});

test('自定义权限组：创建、改名、规则写入、空组才能删', static function () use ($permFixture): void {
    $permFixture();

    assertTrue(Permissions::createGroup('editors', 'Editors', 0), '合法名称应能创建');
    assertTrue(!Permissions::createGroup('editors', 'Again', 0), '重名不能创建');
    assertTrue(!Permissions::createGroup('administrator', 'Admins', 0), '内置组不能重名');
    assertTrue(!Permissions::createGroup('Bad Name', 'Bad', 0), '非法组名拒绝');
    assertTrue(!Permissions::createGroup('empty-label', '', 0), '空显示名拒绝');

    $groups = Permissions::groups();
    assertTrue(isset($groups['editors']) && $groups['editors']['custom'] === true, '自定义组应带 custom 标记');
    assertSame('Editors', $groups['editors']['label']);
    assertTrue(Permissions::renameGroup('editors', 'Content editors', 0), '改名应成功');
    assertSame('Content editors', Permissions::groups()['editors']['label']);

    assertTrue(Permissions::setRule('editors', 'users.view', true), '自定义组可以写规则');
    Permissions::assignGroup(1, 'editors', 0);
    Gate::flush();
    assertSame(1, Permissions::groupMemberCount('editors'));
    assertTrue(!Permissions::deleteGroup('editors', 0), '有成员的组不能删');
    assertTrue(Permissions::removeGroup(1, 'editors', 0, true), '移出成员');
    assertTrue(Permissions::deleteGroup('editors', 0), '空的自定义组可以删');
    assertTrue(!isset(Permissions::groups()['editors']), '删掉后不再出现在组清单');
    assertTrue(!Permissions::deleteGroup('administrator', 0), '内置组不能删');
    assertTrue(!Permissions::isCustomGroup('administrator'), '内置组不是自定义组');
});

test('插件用 gate.groups 动态分组，Gate::userCanAny / canAny 可用', static function () use ($permFixture): void {
    $permFixture();

    $listener = static function (array $groups, int $userId): array {
        return $userId === 1 ? array_merge($groups, ['plugin-team', 'Bad Name']) : $groups;
    };
    Hooks::add('gate.groups', $listener);
    Permissions::setRule('plugin-team', 'logs.view', true);
    Gate::flush();

    assertTrue(Gate::userCan(1, 'logs.view'), '插件补进 plugin-team 后应拿到规则');
    assertTrue(!Gate::userCan(3, 'logs.view'), '其它用户不受影响');
    assertTrue(Gate::userCanAny(1, ['users.manage', 'logs.view']), '任一能力通过即可');
    assertTrue(!Gate::userCanAny(3, ['users.manage', 'logs.view']), '都没有就拒绝');
    assertTrue(Gate::canAny(['logs.view', 'users.manage']) === false, '匿名会话不因插件组获得能力');

    Hooks::remove('gate.groups', $listener);
    Gate::flush();
    assertTrue(!Gate::userCan(1, 'logs.view'), '移除钩子后动态组消失');
});

test('permissions.changed 在规则、自定义组和用户组变更时通知插件', static function () use ($permFixture): void {
    $permFixture();

    $events = [];
    $listener = static function (string $event, array $context) use (&$events): void {
        $events[] = [$event, $context];
    };
    Hooks::add('permissions.changed', $listener);

    Permissions::setRule('support', 'users.view', true, 0);
    Permissions::createGroup('editors', 'Editors', 0);
    Permissions::renameGroup('editors', 'Content editors', 0);
    Permissions::assignGroup(1, 'editors', 0);
    Permissions::removeGroup(1, 'editors', 0, true);
    Permissions::deleteGroup('editors', 0);

    Hooks::remove('permissions.changed', $listener);

    $names = array_column($events, 0);
    assertSame(['rule', 'group.create', 'group.update', 'user.groups', 'user.groups', 'group.delete'], $names, '事件顺序与类型');
    assertSame('support', $events[0][1]['group']);
    assertSame('users.view', $events[0][1]['ability']);
    assertSame('Content editors', $events[2][1]['label']);
    assertSame('editors', $events[3][1]['group']);
    assertSame('remove', $events[4][1]['action']);
});
