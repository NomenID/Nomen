<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src;

/**
 * 权限体系的登记处：能力注册、组定义合并、user_groups / group_rules 两张表的数据访问。
 *
 * 设计对应三个参考系统：
 * - 能力由核心和插件声明式注册（Flarum 式，Permissions::register）
 * - 组与默认授权写在 config/permissions.php（MediaWiki 式 $wgGroupPermissions）
 * - 判定只认能力不认角色（WordPress 式），判定本身在 Gate 里
 *
 * 合并次序：后台写进 group_rules 的规则覆盖 config 默认；判定取用户所有组的并集，
 * 任一组显式 deny 一律拒绝（Gate 负责）。本类只管数据，不做判定。
 */
final class Permissions
{
    /** @var array<string, array{label: string, description: string, checker: ?callable, core: bool}> */
    private static array $abilities = [];
    private static bool $coreRegistered = false;
    /** @var array<string, array<string, bool>>|null grp => ability => allowed（数据库规则，按请求缓存） */
    private static ?array $dbRules = null;
    /** @var array<string, string>|null 后台建的自定义组：组名 => 显示名（按请求缓存） */
    private static ?array $dbGroups = null;
    /**
     * 插件在清单 permissions 里声明的默认授权：ability => group => allowed。
     * 优先级最低——数据库规则和 config/permissions.php 都能盖掉它，插件升级换默认值时
     * 站长改过的站点不会被悄悄改回去。
     *
     * @var array<string, array<string, bool>>
     */
    private static array $defaults = [];

    /** 组名的规矩和插件 slug 一致：小写字母、数字、连字符 */
    private const GROUP_RE = '/^[a-z][a-z0-9-]{0,63}$/';
    public const IMPLICIT_GROUPS = ['*', 'user'];
    public const ADMIN_GROUP = 'administrator';
    public const SUPERADMIN_GROUP = 'superadmin';

    /**
     * 只有精确规则能给这些能力，通配 * 不算。
     *
     * 这样 administrator 的 * 不会顺手拿到它们；超级管理员（或拿到 sudo.access 的人）
     * 仍然可以在权限网格里精确授予某个组，站长想放宽就放宽。
     *
     * @var string[]
     */
    public const PROTECTED_ABILITIES = [
        'sudo.access',
        'updates.install',
        'schedule.run',
        'logs.clear',
        'users.delete.any',
    ];

    /**
     * 插件注册一个能力（boot() 里调）。
     *
     * $meta: label（词典键）、description（词典键）。
     * $checker: fn(int $userId, mixed ...$context): bool —— 带上下文的判定回调，
     *           比如「这条记录是不是当前用户的」。不传就只看组授权。
     */
    public static function register(string $ability, array $meta = [], ?callable $checker = null): void
    {
        if (!preg_match('/^[a-z][a-z0-9.]*$/', $ability) || strlen($ability) > 128) {
            error_log('[Permissions] 能力名只能用小写字母、数字和点：' . $ability);
            return;
        }

        self::$abilities[$ability] = [
            'label'       => (string)($meta['label'] ?? $ability),
            'description' => (string)($meta['description'] ?? ''),
            'checker'     => $checker,
            'core'        => false,
        ];
    }

    /**
     * 归属判定 checker：资源的某个字段等于当前用户时放行。
     * 结果传给 register() 的第三个参数，判定时由 Gate 带资源回调。
     *
     * $overrideAbility 可选：持有该能力的人不受归属限制，例如能 manage all 的也能 edit any。
     * 这个能力走完整判定，会再过一遍 gate.check；别让它指回自己。
     */
    public static function owns(string $field = 'user_id', ?string $overrideAbility = null): callable
    {
        return static function (int $userId, mixed $resource) use ($field, $overrideAbility): bool {
            if ($overrideAbility !== null && Gate::userCan($userId, $overrideAbility)) {
                return true;
            }
            if (is_array($resource)) {
                return array_key_exists($field, $resource) && (int)$resource[$field] === $userId;
            }
            if (is_object($resource)) {
                return isset($resource->$field) && (int)$resource->$field === $userId;
            }
            return false;
        };
    }

    /** @return array<string, array{label: string, description: string, checker: ?callable, core: bool}> */
    public static function abilities(): array
    {
        self::registerCore();
        return self::$abilities;
    }

    /**
     * 登记一个能力的默认授权（插件清单 permissions 的 "defaults"）。
     *
     * 能力必须先用 register() 注册过；隐式组 * / user 也允许写。
     * 这里只写「建议」，真正生效要等 groupAbility() 走到最后一步。
     *
     * @param array<string, array<string, bool>> $map ability => group => allowed
     */
    public static function registerDefaults(string $owner, array $map): void
    {
        self::registerCore();

        foreach ($map as $ability => $groups) {
            $ability = (string)$ability;

            if (!isset(self::$abilities[$ability])) {
                error_log('[Permissions] ' . $owner . ' 给未注册的能力 ' . $ability . ' 写默认授权');
                continue;
            }
            if (!is_array($groups)) {
                error_log('[Permissions] ' . $owner . ' 的 ' . $ability . ' 默认授权必须是「组 => 允许」对象');
                continue;
            }

            foreach ($groups as $group => $allowed) {
                $group = (string)$group;
                if ($group !== '*' && $group !== 'user' && !self::validGroupName($group)) {
                    error_log('[Permissions] ' . $owner . ' 的默认授权里有非法组名：' . $group);
                    continue;
                }

                if (isset(self::$defaults[$ability][$group]) && self::$defaults[$ability][$group] !== (bool)$allowed) {
                    error_log('[Permissions] ' . $owner . ' 和能力 ' . $ability . ' 的默认授权冲突，先登记者优先');
                    continue;
                }

                self::$defaults[$ability][$group] = (bool)$allowed;
            }
        }
    }

    /** @return array<string, array<string, bool>> */
    public static function defaults(): array
    {
        return self::$defaults;
    }

    public static function has(string $ability): bool
    {
        return isset(self::abilities()[$ability]);
    }

    /** 受保护能力：只有精确规则能给，通配符不算。 */
    public static function isProtectedAbility(string $ability): bool
    {
        return in_array($ability, self::PROTECTED_ABILITIES, true);
    }

    /** 当前操作者能不能改受保护能力的授权（有 sudo.access 就行）。 */
    public static function canManageProtected(int $actorId): bool
    {
        return $actorId > 0 && Gate::userCan($actorId, 'sudo.access');
    }

    /** 某能力注册过的动态判定回调；没注册返回 null。 */
    public static function checker(string $ability): ?callable
    {
        return self::abilities()[$ability]['checker'] ?? null;
    }

    /** config/permissions.php 原文。文件缺失时给最小默认（administrator 全通）。 */
    public static function config(): array
    {
        $file = dirname(__DIR__) . '/config/permissions.php';
        $config = is_file($file) ? require $file : [];

        $groups = (array)($config['groups'] ?? []);
        $groups += [
            '*'            => ['label' => 'Everyone', 'implicit' => true, 'abilities' => []],
            'user'         => ['label' => 'Signed-in users', 'implicit' => true, 'abilities' => []],
            self::ADMIN_GROUP => ['label' => 'Administrators', 'abilities' => ['*']],
        ];

        // 超级管理员组是固定角色：始终全通，不走权限网格，站点配置也覆盖不了。
        // 老站点的 config 里没有这一段，这里补上；升级后第一次进后台就能用。
        $groups[self::SUPERADMIN_GROUP] = [
            'label'     => 'Super administrators',
            'implicit'  => false,
            'abilities' => ['*'],
        ];

        // 受保护能力不在这里补 deny：groupAbility() 对它们只认精确规则，
        // 通配 * 本来就不给，Gate 再按「没有组允许 = 拒绝」兜底。
        // 补显式 false 反而会变成 deny，把同时属于 superadmin 的人也一起挡掉。
        return ['groups' => $groups, 'roles' => (array)($config['roles'] ?? [])];
    }

    /**
     * 后台「套用角色」用的预设能力包：role => {label, abilities}。
     * 老站点 config 没有 roles 段就返回空数组，网格里不显示入口。
     *
     * @return array<string, array{name: string, label: string, abilities: array<string, bool>}>
     */
    public static function roles(): array
    {
        $out = [];
        foreach (self::config()['roles'] as $name => $def) {
            $name = (string)$name;
            $def = (array)$def;
            $out[$name] = [
                'name'      => $name,
                'label'     => (string)($def['label'] ?? $name),
                'abilities' => self::normalizeAbilities($def['abilities'] ?? []),
            ];
        }
        return $out;
    }

    /**
     * 把一个角色的能力套用到组上：逐条写成 allow 规则。
     * 只加不删，套用后站长仍可在网格里单独改；走 setRule 以复用隐式组、固定组、
     * 受保护能力和操作者权限的校验。返回实际写入的条数。
     */
    public static function applyRole(string $group, string $role, int $actorId = 0): int
    {
        $abilities = self::roles()[$role]['abilities'] ?? null;
        if ($abilities === null || !self::validGroupName($group) || in_array($group, self::IMPLICIT_GROUPS, true)) {
            return 0;
        }

        $written = 0;
        foreach ($abilities as $ability => $allowed) {
            if ($allowed && self::setRule($group, $ability, true, $actorId)) {
                $written++;
            }
        }
        if ($written > 0) {
            Hooks::run('permissions.changed', ['role', [
                'group' => $group, 'role' => $role, 'written' => $written, 'actor_id' => $actorId,
            ]]);
        }
        return $written;
    }

    /**
     * 网格与判定共用的组清单：config 里的组 + 数据库里出现过但 config 没写的组
     * （站长在后台建了组却忘了写配置，也能正常工作）。
     *
     * @return array<string, array{name: string, label: string, implicit: bool, abilities: array<string, bool>}>
     */
    public static function groups(): array
    {
        $out = [];

        foreach (self::config()['groups'] as $name => $def) {
            $out[(string)$name] = [
                'name'      => (string)$name,
                'label'     => (string)($def['label'] ?? $name),
                'implicit'  => !empty($def['implicit']) || in_array($name, self::IMPLICIT_GROUPS, true),
                'abilities' => self::normalizeAbilities($def['abilities'] ?? []),
                'custom'    => false,
            ];
        }

        foreach (self::dbGroups() as $grp => $label) {
            if (!isset($out[$grp])) {
                $out[$grp] = ['name' => $grp, 'label' => $label, 'implicit' => false, 'abilities' => [], 'custom' => true];
            }
        }

        foreach (array_keys(self::dbRules()) as $grp) {
            if (!isset($out[$grp])) {
                $out[$grp] = ['name' => $grp, 'label' => $grp, 'implicit' => false, 'abilities' => [], 'custom' => false];
            }
        }

        foreach (self::distinctAssignedGroups() as $grp) {
            if (!isset($out[$grp])) {
                $out[$grp] = ['name' => $grp, 'label' => $grp, 'implicit' => false, 'abilities' => [], 'custom' => false];
            }
        }

        ksort($out);
        return $out;
    }

    /**
     * 某组对某能力的授权，没规定过返回 null。
     * 数据库规则优先于 config 默认。
     */
    public static function groupAbility(string $group, string $ability): ?bool
    {
        // 受保护能力只认精确规则：administrator 的 * 拿不到，插件默认值也不算。
        // superadmin 组例外，它始终全通。
        if (self::isProtectedAbility($ability)) {
            if ($group === self::SUPERADMIN_GROUP) {
                return true;
            }

            $db = self::dbRules()[$group] ?? [];
            if (array_key_exists($ability, $db)) {
                return $db[$ability];
            }

            $def = self::config()['groups'][$group] ?? null;
            if ($def !== null) {
                $abilities = self::normalizeAbilities($def['abilities'] ?? []);
                if (array_key_exists($ability, $abilities)) {
                    return $abilities[$ability];
                }
            }

            // 不写 = 没表态，交给 Gate 的默认拒绝；不能返回 false，
            // 否则「deny 盖过一切」会把同一用户其它组的 allow 也压掉。
            return null;
        }

        $db = self::dbRules()[$group] ?? [];

        // 数据库里有这条就听数据库的（覆盖 config，后台是显式操作）
        if (array_key_exists($ability, $db)) {
            return $db[$ability];
        }

        // 数据库里允许的通配前缀（x.* / *）也按覆盖算
        $wild = self::matchWildcard($db, $ability);
        if ($wild !== null) {
            return $wild;
        }

        $def = self::config()['groups'][$group] ?? null;
        if ($def !== null) {
            $abilities = self::normalizeAbilities($def['abilities'] ?? []);
            if (array_key_exists($ability, $abilities)) {
                return $abilities[$ability];
            }

            $wild = self::matchWildcard($abilities, $ability);
            if ($wild !== null) {
                return $wild;
            }
        }

        // 最后才看插件声明的默认值：站点配置和后台规则永远压得住它
        return self::$defaults[$ability][$group] ?? null;
    }

    /** 后台网格的角标用：这条授权是不是被数据库规则覆盖过（区别于 config 默认）。 */
    public static function hasDbRule(string $group, string $ability): bool
    {
        $db = self::dbRules()[$group] ?? [];

        if (array_key_exists($ability, $db)) {
            return true;
        }

        return self::matchWildcard($db, $ability) !== null;
    }

    /**
     * 后台网格写一条规则；$allowed 传 null 表示删掉规则、回落到 config 默认。
     * 隐式组（* / user）不可写：它们表达的是「谁都在 / 已登录」，不是可指派的身份。
     */
    public static function setRule(string $group, string $ability, ?bool $allowed, int $actorId = 0): bool
    {
        if (!self::validGroupName($group) || in_array($group, self::IMPLICIT_GROUPS, true)) {
            return false;
        }
        if ($group === self::SUPERADMIN_GROUP) {
            // 固定组：不改规则，成员靠用户页或 sudo 命令指派
            return false;
        }
        if (!preg_match('/^[a-z][a-z0-9.*]*$/', $ability) || strlen($ability) > 128) {
            return false;
        }
        if ($actorId > 0) {
            if (!Gate::userCan($actorId, 'permissions.manage')) {
                return false;
            }
            if (!self::canManageGroup($actorId, $group)) {
                return false;
            }
            if ($allowed === true && !self::actorCoversAbilityPattern($actorId, $ability)) {
                return false;
            }
        }
        if (self::isProtectedAbility($ability) && !self::canManageProtected($actorId)) {
            // 没拿到 sudo.access 的人不能把受保护能力发给任何组（包括自己）
            return false;
        }

        $db = Database::getInstance();

        if ($allowed === null) {
            $stmt = $db->prepare('DELETE FROM group_rules WHERE grp = :g AND ability = :a');
            $stmt->execute([':g' => $group, ':a' => $ability]);
        } else {
            self::upsert($db, $group, $ability, $allowed);
        }

        self::$dbRules = null;
        Gate::flush();
        Hooks::run('permissions.changed', ['rule', [
            'group' => $group, 'ability' => $ability, 'allowed' => $allowed, 'actor_id' => $actorId,
        ]]);

        return true;
    }

    /** =============== 用户与组（user_groups 表） =============== */

    /** @return string[] 用户被显式指派的组（不含隐式组，不含 role 兜底） */
    public static function assignedGroups(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

        $db = Database::getInstance();
        try {
            $stmt = $db->prepare('SELECT grp FROM user_groups WHERE user_id = :u ORDER BY grp');
            $stmt->execute([':u' => $userId]);
            return $stmt->fetchAll(\PDO::FETCH_COLUMN);
        } catch (\Throwable $e) {
            // 迁移还没跑（两表不存在）：当它没有组，别把整个站点拖挂
            return [];
        }
    }

    /**
     * 全量替换某用户的组（后台用户详情页用）。
     * 隐式组不可指派；administrator 组同步进 users.role，保持两套写法一致。
     */
    public static function assignGroups(int $userId, array $groups, int $grantedBy = 0): bool
    {
        $groups = array_values(array_unique(array_filter(
            array_map('strval', $groups),
            static fn(string $g): bool => self::validGroupName($g) && !in_array($g, self::IMPLICIT_GROUPS, true)
        )));

        $hasSuper = in_array(self::SUPERADMIN_GROUP, $groups, true);
        if ($hasSuper && !self::canManageProtected($grantedBy)) {
            // 只有已经拿到 sudo.access 的人才能把 superadmin 发出去
            return false;
        }

        if ($grantedBy > 0) {
            if (!Gate::userCan($grantedBy, 'users.groups')) {
                return false;
            }
            if (!self::canManageTarget($grantedBy, $userId)) {
                return false;
            }
            $added = array_diff($groups, self::assignedGroups($userId));
            foreach ($added as $group) {
                if (!self::canGrantGroup($grantedBy, (string)$group)) {
                    return false;
                }
            }
        }
        $before = self::assignedGroups($userId);

        // 最后一名能开 sudo 的活跃账号不能因为改组而失去这个身份
        if (!self::groupsHaveRoot($groups) && self::isLastRootUser($userId)) {
            return false;
        }

        $isAdmin = in_array(self::ADMIN_GROUP, $groups, true) || $hasSuper;

        $db = Database::getInstance();
        $db->beginTransaction();

        try {
            $db->prepare('DELETE FROM user_groups WHERE user_id = :u')->execute([':u' => $userId]);

            $stmt = $db->prepare('INSERT INTO user_groups (user_id, grp, granted_by) VALUES (:u, :g, :b)');
            foreach ($groups as $group) {
                $stmt->execute([':u' => $userId, ':g' => $group, ':b' => $grantedBy]);
            }

            // role 是兼容快照：OAuth 令牌路径、老插件都还在看它
            $db->prepare('UPDATE users SET role = :r WHERE id = :u')
                ->execute([':r' => $isAdmin ? 'admin' : 'user', ':u' => $userId]);

            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            return false;
        }

        Gate::flush();
        if ($before !== $groups) {
            Hooks::run('permissions.changed', ['user.groups', [
                'user_id' => $userId, 'groups' => $groups, 'old_groups' => $before, 'actor_id' => $grantedBy,
            ]]);
        }
        return true;
    }

    /**
     * 单独加一个组。只加这一行，**不重算 role**（除非加的就是 administrator）——
     * 否则「给管理员加个客服组」会顺手把他降级。
     */
    public static function assignGroup(int $userId, string $group, int $grantedBy = 0, bool $force = false): bool
    {
        if (!self::validGroupName($group) || in_array($group, self::IMPLICIT_GROUPS, true)) {
            return false;
        }
        if ($group === self::SUPERADMIN_GROUP && !$force && !self::canManageProtected($grantedBy)) {
            return false;
        }
        if (!$force && $grantedBy > 0) {
            if (!Gate::userCan($grantedBy, 'users.groups')) {
                return false;
            }
            if (!self::canManageTarget($grantedBy, $userId)) {
                return false;
            }
            if (!self::canGrantGroup($grantedBy, $group)) {
                return false;
            }
        }

        try {
            $db = Database::getInstance();
            self::insertGroupRow($db, $userId, $group, $grantedBy);

            if ($group === self::ADMIN_GROUP || $group === self::SUPERADMIN_GROUP) {
                $db->prepare('UPDATE users SET role = :r WHERE id = :u')
                    ->execute([':r' => 'admin', ':u' => $userId]);
            }
        } catch (\Throwable $e) {
            return false;
        }

        Gate::flush();
        Hooks::run('permissions.changed', ['user.groups', [
            'user_id' => $userId, 'group' => $group, 'action' => 'add', 'actor_id' => $grantedBy,
        ]]);
        return true;
    }

    /** 单独移出一个组；只有移出 administrator / superadmin 时才重算 role 快照。 */
    public static function removeGroup(int $userId, string $group, int $actorId = 0, bool $force = false): bool
    {
        $current = self::assignedGroups($userId);

        if ($group === self::SUPERADMIN_GROUP) {
            if (!in_array($group, $current, true)) {
                return true;
            }
            if (!$force && !self::canManageProtected($actorId)) {
                return false;
            }
        }

        if (!$force && $actorId > 0) {
            if (!Gate::userCan($actorId, 'users.groups')) {
                return false;
            }
            if (!self::canManageTarget($actorId, $userId)) {
                return false;
            }
        }

        $remaining = array_values(array_diff($current, [$group]));
        if (!self::groupsHaveRoot($remaining) && self::isLastRootUser($userId)) {
            // 移出以后没人能开 sudo 了，拒绝
            return false;
        }

        try {
            $db = Database::getInstance();
            $db->prepare('DELETE FROM user_groups WHERE user_id = :u AND grp = :g')
                ->execute([':u' => $userId, ':g' => $group]);

            if ($group === self::ADMIN_GROUP || $group === self::SUPERADMIN_GROUP) {
                $stillAdmin = in_array(self::ADMIN_GROUP, $remaining, true)
                    || in_array(self::SUPERADMIN_GROUP, $remaining, true);
                $db->prepare('UPDATE users SET role = :r WHERE id = :u')
                    ->execute([':r' => $stillAdmin ? 'admin' : 'user', ':u' => $userId]);
            }
        } catch (\Throwable $e) {
            return false;
        }

        Gate::flush();
        Hooks::run('permissions.changed', ['user.groups', [
            'user_id' => $userId, 'group' => $group, 'action' => 'remove', 'actor_id' => $actorId,
        ]]);
        return true;
    }

    /** 这些组里有没有能开 sudo 的（组名任一命中即算）。 */
    public static function groupsHaveRoot(array $groups): bool
    {
        foreach ($groups as $group) {
            if (self::groupAbility((string)$group, 'sudo.access') === true) {
                return true;
            }
        }

        return false;
    }

    /** 当前配置下能拿到 sudo.access 的组（含默认的 superadmin）。 */
    public static function rootCapableGroups(): array
    {
        $out = [];
        foreach (self::groups() as $name => $_) {
            if (self::groupAbility((string)$name, 'sudo.access') === true) {
                $out[] = (string)$name;
            }
        }

        return $out;
    }

    /**
     * 还能登录、且拿得到 sudo.access 的用户 id。
     * 用来保护「最后一名 root」——superadmin 被全体移除、或者被停用之前先问这里。
     *
     * @return int[]
     */
    public static function activeRootUserIds(): array
    {
        $groups = self::rootCapableGroups();
        if ($groups === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($groups), '?'));
        $sql = 'SELECT DISTINCT u.id FROM users u LEFT JOIN user_groups g ON g.user_id = u.id '
            . 'WHERE u.status = 1 AND (g.grp IN (' . $placeholders . ')';
        $params = $groups;

        // role=admin 的旧库兜底也算 administrator 组
        if (in_array(self::ADMIN_GROUP, $groups, true)) {
            $sql .= " OR u.role = 'admin'";
        }
        $sql .= ')';

        try {
            $stmt = Database::getInstance()->prepare($sql);
            $stmt->execute($params);
            return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
        } catch (\Throwable $e) {
            return [];
        }
    }

    /** 这个人是不是最后一个还能开 sudo 的活跃账号。 */
    public static function isLastRootUser(int $userId): bool
    {
        if ($userId <= 0 || !Gate::userCan($userId, 'sudo.access')) {
            return false;
        }

        return count(self::activeRootUserIds()) <= 1;
    }

    /** @return string[] 数据库里被指派过的组名（网格与 groups() 用） */
    public static function distinctAssignedGroups(): array
    {
        try {
            return Database::getInstance()
                ->query('SELECT DISTINCT grp FROM user_groups ORDER BY grp')
                ->fetchAll(\PDO::FETCH_COLUMN);
        } catch (\Throwable $e) {
            return [];
        }
    }

    /** 某组的成员数（网格页显示用）。 */
    public static function groupMemberCount(string $group): int
    {
        try {
            $stmt = Database::getInstance()->prepare('SELECT COUNT(*) FROM user_groups WHERE grp = :g');
            $stmt->execute([':g' => $group]);
            return (int)$stmt->fetchColumn();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public static function validGroupName(string $group): bool
    {
        return (bool)preg_match(self::GROUP_RE, $group);
    }

    /** 这个组是不是后台建的自定义组（不是 config 里的内置组）。 */
    public static function isCustomGroup(string $group): bool
    {
        return array_key_exists($group, self::dbGroups());
    }

    /**
     * 操作者能不能把这个组发给别人：组名义上有的能力，操作者自己都得有。
     * 受保护能力不能被通配带出来，所以这里按每个已注册能力展开判断。
     */
    public static function canGrantGroup(int $actorId, string $group): bool
    {
        if ($actorId <= 0) {
            return true;
        }
        if (!self::validGroupName($group) || in_array($group, self::IMPLICIT_GROUPS, true)) {
            return false;
        }
        foreach (self::abilities() as $ability => $_meta) {
            $ability = (string)$ability;
            if (self::groupAbility($group, $ability) === true && !Gate::userCan($actorId, $ability)) {
                return false;
            }
        }

        return true;
    }

    /** 操作者能不能改这个组的规则（组当前已有的能力不能超出操作者自己的）。 */
    public static function canManageGroup(int $actorId, string $group): bool
    {
        return $actorId <= 0 || self::canGrantGroup($actorId, $group);
    }

    /** 操作者能不能管理目标账号：目标已有的能力必须都被操作者覆盖。 */
    public static function canManageTarget(int $actorId, int $targetId): bool
    {
        if ($actorId <= 0) {
            return true;
        }
        if ($targetId <= 0) {
            return false;
        }
        if ($actorId === $targetId) {
            return true;
        }
        foreach (self::abilities() as $ability => $_meta) {
            $ability = (string)$ability;
            if (Gate::userCan($targetId, $ability) && !Gate::userCan($actorId, $ability)) {
                return false;
            }
        }

        return true;
    }

    /** 后台新建一个自定义组。 */
    public static function createGroup(string $name, string $label, int $actorId = 0): bool
    {
        $name = strtolower(trim($name));
        $label = trim($label);

        if ($actorId > 0 && !Gate::userCan($actorId, 'permissions.manage')) {
            return false;
        }
        if (!self::validGroupName($name) || in_array($name, self::IMPLICIT_GROUPS, true)) {
            return false;
        }
        if ($name === self::SUPERADMIN_GROUP || $name === self::ADMIN_GROUP) {
            return false;
        }
        if ($label === '' || mb_strlen($label, 'UTF-8') > 100) {
            return false;
        }
        if (isset(self::config()['groups'][$name]) || array_key_exists($name, self::dbGroups())) {
            return false;
        }

        try {
            self::writeGroupRow($name, $label, $actorId);
        } catch (\Throwable $e) {
            return false;
        }

        self::$dbGroups = null;
        Gate::flush();
        Hooks::run('permissions.changed', ['group.create', [
            'group' => $name, 'label' => $label, 'actor_id' => $actorId,
        ]]);
        return true;
    }

    /** 改自定义组的显示名。 */
    public static function renameGroup(string $name, string $label, int $actorId = 0): bool
    {
        $label = trim($label);

        if ($actorId > 0 && !Gate::userCan($actorId, 'permissions.manage')) {
            return false;
        }
        if (!self::isCustomGroup($name) || isset(self::config()['groups'][$name])) {
            return false;
        }
        if ($label === '' || mb_strlen($label, 'UTF-8') > 100) {
            return false;
        }

        try {
            self::writeGroupRow($name, $label, $actorId);
        } catch (\Throwable $e) {
            return false;
        }

        self::$dbGroups = null;
        Gate::flush();
        Hooks::run('permissions.changed', ['group.update', [
            'group' => $name, 'label' => $label, 'actor_id' => $actorId,
        ]]);
        return true;
    }

    /** 删除自定义组：只能删空组，内置组和固定组不能删。 */
    public static function deleteGroup(string $name, int $actorId = 0): bool
    {
        if ($actorId > 0 && !Gate::userCan($actorId, 'permissions.manage')) {
            return false;
        }
        if (!self::isCustomGroup($name) || isset(self::config()['groups'][$name])) {
            return false;
        }
        if (self::groupMemberCount($name) > 0) {
            return false;
        }

        $db = Database::getInstance();
        $db->beginTransaction();
        try {
            $db->prepare('DELETE FROM group_rules WHERE grp = :g')->execute([':g' => $name]);
            $db->prepare('DELETE FROM permission_groups WHERE name = :g')->execute([':g' => $name]);
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            return false;
        }

        self::$dbGroups = null;
        Gate::flush();
        Hooks::run('permissions.changed', ['group.delete', [
            'group' => $name, 'actor_id' => $actorId,
        ]]);
        return true;
    }

    /** 清掉按请求缓存的数据库规则。Gate::flush() 会连带调用；测试也用它隔离用例。 */
    public static function flush(): void
    {
        self::$dbRules = null;
        self::$dbGroups = null;
    }

    // =============== 内部 ===============

    /** 核心内置能力：按后台现有功能拆。label 是词典键，渲染时按语言翻。 */
    private static function registerCore(): void
    {
        if (self::$coreRegistered) {
            return;
        }
        self::$coreRegistered = true;

        $core = [
            'admin.access'      => ['Access the admin panel'],
            'permissions.manage' => ['View and change permission groups and rules'],
            'users.view'        => ['View the user list and basic profiles'],
            'users.view.private' => ['View private account details: email, date of birth, country, gender and IP addresses'],
            'users.groups'      => ['Change user group membership and administrator status'],
            'users.manage'      => ['Create, enable, disable and manage accounts'],
            'users.delete'      => ['Delete accounts you created within the last 3 days'],
            'users.delete.any'  => ['Delete any account, regardless of who created it or when'],
            'apps.manage'       => ['Manage OAuth apps'],
            'identities.manage' => ['Manage sign-in methods'],
            'mounts.manage'     => ['Manage endpoint paths'],
            'recovery.review'   => ['Review recovery requests'],
            'logs.view'         => ['View and export activity logs'],
            'logs.clear'        => ['Delete activity log entries'],
            'site-health.view'  => ['View site health'],
            'settings.manage'   => ['Change site settings and clear cache'],
            'schedule.run'      => ['Run scheduled tasks immediately'],
            'updates.manage'    => ['Check for updates and view update status'],
            'updates.install'   => ['Install updates and reset failed update records'],
            'homepage.manage'   => ['Edit the home page'],
            'plugins.manage'    => ['Manage plugins'],
            'sudo.access'       => ['Open the sudo terminal and approve privileged operations'],
        ];

        foreach ($core as $name => [$description]) {
            self::$abilities[$name] = [
                'label'       => $name,
                'description' => $description,
                'checker'     => null,
                'core'        => true,
            ];
        }
    }

    /**
     * @param array<string, bool> $rules
     */
    private static function matchWildcard(array $rules, string $ability): ?bool
    {
        $best = null;
        $bestLen = -1;

        foreach ($rules as $pattern => $allowed) {
            if ($pattern === $ability) {
                continue; // 精确匹配在调用方已处理
            }
            if ($pattern === '*') {
                if ($bestLen < 0) {
                    $best = (bool)$allowed;
                    $bestLen = 0;
                }
                continue;
            }
            if (str_ends_with($pattern, '.*')) {
                $prefix = substr($pattern, 0, -1); // 'users.' 形式
                if (str_starts_with($ability, $prefix) && strlen($prefix) > $bestLen) {
                    $best = (bool)$allowed;
                    $bestLen = strlen($prefix);
                }
            }
        }

        return $best;
    }

    /** @param array<string, bool> $rules */
    private static function normalizeAbilities(mixed $abilities): array
    {
        $out = [];
        foreach ((array)$abilities as $name => $value) {
            if (is_int($name)) {
                // ['users.manage', 'logs.view'] 简写
                $out[(string)$value] = true;
            } elseif (is_string($name)) {
                $out[$name] = (bool)$value;
            }
        }

        return $out;
    }

    /** @return array<string, array<string, bool>> */
    private static function dbRules(): array
    {
        if (self::$dbRules !== null) {
            return self::$dbRules;
        }

        $out = [];
        try {
            foreach (Database::getInstance()->query('SELECT grp, ability, allowed FROM group_rules') as $row) {
                $out[(string)$row['grp']][(string)$row['ability']] = (bool)(int)$row['allowed'];
            }
        } catch (\Throwable $e) {
            // 迁移没跑：当没有覆盖规则
        }

        return self::$dbRules = $out;
    }

    /** @return array<string, string> */
    private static function dbGroups(): array
    {
        if (self::$dbGroups !== null) {
            return self::$dbGroups;
        }

        $out = [];
        try {
            foreach (Database::getInstance()->query('SELECT name, label FROM permission_groups ORDER BY name') as $row) {
                $out[(string)$row['name']] = (string)$row['label'];
            }
        } catch (\Throwable $e) {
            // 迁移没跑：没有自定义组
        }

        return self::$dbGroups = $out;
    }

    /** 操作者能不能把带这个能力模式的 allow 规则发出去。通配展开到当前已注册的能力。 */
    private static function actorCoversAbilityPattern(int $actorId, string $ability): bool
    {
        if ($ability === '*') {
            foreach (self::abilities() as $name => $_meta) {
                $name = (string)$name;
                if (self::isProtectedAbility($name)) {
                    continue;
                }
                if (!Gate::userCan($actorId, $name)) {
                    return false;
                }
            }
            return true;
        }

        if (str_ends_with($ability, '.*')) {
            $prefix = substr($ability, 0, -1);
            foreach (self::abilities() as $name => $_meta) {
                $name = (string)$name;
                if (self::isProtectedAbility($name)) {
                    continue;
                }
                if (str_starts_with($name, $prefix) && !Gate::userCan($actorId, $name)) {
                    return false;
                }
            }
            return true;
        }

        return Gate::userCan($actorId, $ability);
    }

    /** 写自定义组行。MySQL 与 SQLite 的 upsert 语法不同。 */
    private static function writeGroupRow(string $name, string $label, int $actorId): void
    {
        $db = Database::getInstance();
        if ($db->getAttribute(\PDO::ATTR_DRIVER_NAME) === 'mysql') {
            $stmt = $db->prepare(
                'INSERT INTO permission_groups (name, label, created_by) VALUES (:n, :l, :b) '
                . 'ON DUPLICATE KEY UPDATE label = VALUES(label)'
            );
        } else {
            $stmt = $db->prepare(
                'INSERT INTO permission_groups (name, label, created_by) VALUES (:n, :l, :b) '
                . 'ON CONFLICT(name) DO UPDATE SET label = excluded.label'
            );
        }
        $stmt->execute([':n' => $name, ':l' => $label, ':b' => $actorId]);
    }

    /** 写一行组归属，重复指派不报错。MySQL 与 SQLite 的 upsert 语法不同。 */
    private static function insertGroupRow(\PDO $db, int $userId, string $group, int $grantedBy): void
    {
        if ($db->getAttribute(\PDO::ATTR_DRIVER_NAME) === 'mysql') {
            $stmt = $db->prepare(
                'INSERT INTO user_groups (user_id, grp, granted_by) VALUES (:u, :g, :b) '
                . 'ON DUPLICATE KEY UPDATE grp = grp'
            );
        } else {
            $stmt = $db->prepare(
                'INSERT INTO user_groups (user_id, grp, granted_by) VALUES (:u, :g, :b) '
                . 'ON CONFLICT(user_id, grp) DO NOTHING'
            );
        }

        $stmt->execute([':u' => $userId, ':g' => $group, ':b' => $grantedBy]);
    }

    /** MySQL 的 upsert 语法（ON DUPLICATE KEY）和 SQLite 的（ON CONFLICT）不一样。 */
    private static function upsert(\PDO $db, string $group, string $ability, bool $allowed): \PDOStatement
    {
        if ($db->getAttribute(\PDO::ATTR_DRIVER_NAME) === 'mysql') {
            $stmt = $db->prepare(
                'INSERT INTO group_rules (grp, ability, allowed) VALUES (:g, :a, :v) '
                . 'ON DUPLICATE KEY UPDATE allowed = VALUES(allowed)'
            );
            $stmt->execute([':g' => $group, ':a' => $ability, ':v' => (int)$allowed]);
        } else {
            $stmt = $db->prepare(
                'INSERT INTO group_rules (grp, ability, allowed) VALUES (:g, :a, :v) '
                . 'ON CONFLICT(grp, ability) DO UPDATE SET allowed = excluded.allowed'
            );
            $stmt->execute([':g' => $group, ':a' => $ability, ':v' => (int)$allowed]);
        }

        return $stmt;
    }
}
