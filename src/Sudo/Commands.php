<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src\Sudo;

use Nomen\Src\ActivityLog;
use Nomen\Src\AutoUpdate;
use Nomen\Src\Cache;
use Nomen\Src\Database;
use Nomen\Src\Hooks;
use Nomen\Src\I18n;
use Nomen\Src\Password;
use Nomen\Src\Permissions;
use Nomen\Src\Schedule;
use Nomen\Src\Settings;
use Nomen\Src\Sudo;
use Nomen\Src\UserDeletion;

/**
 * sudo 终端的内置命令。命令名和参数保持英文，说明文字走 i18n。
 *
 * 所有 handler 的签名：fn(Commander $shell, array $args, array $flags): array
 * 返回 Commander::result() 的结构；需要二次输入时用 $shell->setPending() + prompt。
 */
final class Commands
{
    public static function registry(int $actorId = 0): array
    {
        $registry = [
            'help' => [
                'usage'       => 'help [command]',
                'description' => 'List commands or show one command',
                'public'      => true,
                'run'         => [self::class, 'help'],
            ],
            'whoami' => [
                'usage'       => 'whoami',
                'description' => 'Show the current account, groups and sudo state',
                'public'      => true,
                'run'         => [self::class, 'whoami'],
            ],
            'status' => [
                'usage'       => 'status',
                'description' => 'Show site, user, update and schedule status',
                'run'         => [self::class, 'status'],
            ],
            'version' => [
                'usage'       => 'version',
                'description' => 'Alias for status',
                'hidden'      => true,
                'run'         => [self::class, 'status'],
            ],
            'user' => [
                'usage'       => 'user <command>',
                'description' => 'Manage accounts',
                'run'         => [self::class, 'userHelp'],
            ],
            'user.list' => [
                'usage'       => 'user list [--search=] [--limit=50]',
                'description' => 'List accounts',
                'run'         => [self::class, 'userList'],
            ],
            'user.show' => [
                'usage'       => 'user show <account>',
                'description' => 'Show one account',
                'run'         => [self::class, 'userShow'],
            ],
            'user.passwd' => [
                'usage'       => 'user passwd <account>',
                'description' => 'Set a new password (asks twice, never echoes)',
                'run'         => [self::class, 'userPasswd'],
            ],
            'user.enable' => [
                'usage'       => 'user enable <account...>',
                'description' => 'Enable accounts',
                'run'         => [self::class, 'userEnable'],
            ],
            'user.disable' => [
                'usage'       => 'user disable <account...>',
                'description' => 'Disable accounts',
                'run'         => [self::class, 'userDisable'],
            ],
            'user.promote' => [
                'usage'       => 'user promote <account...>',
                'description' => 'Grant the administrator group',
                'run'         => [self::class, 'userPromote'],
            ],
            'user.demote' => [
                'usage'       => 'user demote <account...>',
                'description' => 'Revoke the administrator group',
                'run'         => [self::class, 'userDemote'],
            ],
            'user.grant-superadmin' => [
                'usage'       => 'user grant-superadmin <account...>',
                'description' => 'Grant the super administrator group',
                'run'         => [self::class, 'userGrantSuper'],
            ],
            'user.revoke-superadmin' => [
                'usage'       => 'user revoke-superadmin <account...>',
                'description' => 'Revoke the super administrator group',
                'run'         => [self::class, 'userRevokeSuper'],
            ],
            'user.delete' => [
                'usage'       => 'user delete <account...> [--yes]',
                'description' => 'Delete accounts (asks for yes unless --yes)',
                'run'         => [self::class, 'userDelete'],
            ],
            'group' => [
                'usage'       => 'group <command>',
                'description' => 'Manage permission groups',
                'run'         => [self::class, 'groupHelp'],
            ],
            'group.list' => [
                'usage'       => 'group list',
                'description' => 'List groups and members',
                'run'         => [self::class, 'groupList'],
            ],
            'group.assign' => [
                'usage'       => 'group assign <account> <group...>',
                'description' => 'Add an account to groups',
                'run'         => [self::class, 'groupAssign'],
            ],
            'group.remove' => [
                'usage'       => 'group remove <account> <group...>',
                'description' => 'Remove an account from groups',
                'run'         => [self::class, 'groupRemove'],
            ],
            'logs' => [
                'usage'       => 'logs <command>',
                'description' => 'Inspect and clear activity logs',
                'run'         => [self::class, 'logsHelp'],
            ],
            'logs.list' => [
                'usage'       => 'logs list [--level=] [--action=] [--limit=30]',
                'description' => 'List recent activity log entries',
                'run'         => [self::class, 'logsList'],
            ],
            'logs.clear' => [
                'usage'       => 'logs clear --before=YYYY-MM-DD | --all [--yes]',
                'description' => 'Delete activity log entries',
                'run'         => [self::class, 'logsClear'],
            ],
            'logs.delete' => [
                'usage'       => 'logs delete <unid> [--yes]',
                'description' => 'Delete one activity log entry',
                'run'         => [self::class, 'logsDelete'],
            ],
            'update' => [
                'usage'       => 'update status|check|run|reset',
                'description' => 'Inspect, check and install updates',
                'run'         => [self::class, 'updateStatus'],
            ],
            'update.status' => [
                'usage'       => 'update status',
                'description' => 'Show update status',
                'hidden'      => true,
                'run'         => [self::class, 'updateStatus'],
            ],
            'update.check' => [
                'usage'       => 'update check',
                'description' => 'Check for a new version without installing',
                'run'         => [self::class, 'updateCheck'],
            ],
            'update.run' => [
                'usage'       => 'update run',
                'description' => 'Queue an update and install it on the next heartbeat',
                'run'         => [self::class, 'updateRun'],
            ],
            'update.reset' => [
                'usage'       => 'update reset',
                'description' => 'Clear the failed-update memory',
                'run'         => [self::class, 'updateReset'],
            ],
            'schedule' => [
                'usage'       => 'schedule list|run [task]',
                'description' => 'Inspect and run scheduled tasks',
                'run'         => [self::class, 'scheduleList'],
            ],
            'schedule.list' => [
                'usage'       => 'schedule list',
                'description' => 'List scheduled tasks',
                'hidden'      => true,
                'run'         => [self::class, 'scheduleList'],
            ],
            'schedule.run' => [
                'usage'       => 'schedule run <task>',
                'description' => 'Queue a task for the next heartbeat',
                'run'         => [self::class, 'scheduleRun'],
            ],
            'cache' => [
                'usage'       => 'cache clear',
                'description' => 'Clear the site cache',
                'run'         => [self::class, 'cacheHelp'],
            ],
            'cache.clear' => [
                'usage'       => 'cache clear',
                'description' => 'Clear the site cache',
                'run'         => [self::class, 'cacheClear'],
            ],
            'doctor' => [
                'usage'       => 'doctor',
                'description' => 'Run the built-in site check',
                'run'         => [self::class, 'doctor'],
            ],
        ];

        return Hooks::filter('sudo.commands', $registry, $actorId);
    }

    // =============== 公共 ===============

    public static function help(Commander $shell, array $args, array $flags): array
    {
        $registry = self::registry($shell->actorId());
        $topic = strtolower((string)($args[0] ?? ''));

        if ($topic === 'sudo') {
            return Commander::result([
                Commander::line(I18n::t('sudo — enter or refresh sudo mode'), 'ok'),
                Commander::line('  ' . self::pad('sudo', 34) . I18n::t('Start Nomen Sudo Mode'), 'out'),
                Commander::line('  ' . self::pad('sudo -v', 34) . I18n::t('Refresh an active session'), 'out'),
                Commander::line('  ' . self::pad('sudo -k', 34) . I18n::t('Leave sudo mode'), 'out'),
                Commander::line('  ' . self::pad('sudo <command>', 34) . I18n::t('Run one command after verification'), 'out'),
            ]);
        }

        if ($topic !== '') {
            $topic = ['users' => 'user', 'groups' => 'group', 'tasks' => 'schedule'][$topic] ?? $topic;
            $lines = [];
            foreach ($registry as $name => $meta) {
                if ($name === $topic || str_starts_with($name, $topic . '.')) {
                    $lines[] = Commander::line(
                        '  ' . self::pad((string)($meta['usage'] ?? $name), 42) . I18n::t((string)($meta['description'] ?? '')),
                        'out'
                    );
                }
            }

            return $lines === []
                ? Commander::error(I18n::t('No help for {:name}.', ['name' => $topic]))
                : Commander::result(array_merge([Commander::line(I18n::t('Usage'), 'ok')], $lines));
        }

        $lines = [Commander::line(I18n::t('Commands'), 'ok')];
        foreach ($registry as $name => $meta) {
            if (str_contains($name, '.') || !empty($meta['hidden'])) {
                continue;
            }
            $lines[] = Commander::line(
                '  ' . self::pad((string)($meta['usage'] ?? $name), 42) . I18n::t((string)($meta['description'] ?? '')),
                'out'
            );
        }
        $lines[] = Commander::line('');
        $lines[] = Commander::line(I18n::t('Run help <command> for details. Flags use --name=value.'), 'dim');

        return Commander::result($lines);
    }

    public static function whoami(Commander $shell, array $args, array $flags): array
    {
        $groups = Permissions::assignedGroups($shell->actorId());
        $active = $shell->active();

        $lines = [
            Commander::line(I18n::t('user: {:name}', ['name' => $shell->actorName()]), 'out'),
            Commander::line(I18n::t('groups: {:groups}', ['groups' => implode(', ', $groups) ?: '—']), 'out'),
            Commander::line(
                $active
                    ? ($shell->elevated()
                        ? I18n::t('Nomen Sudo Mode: active (CLI)')
                        : I18n::t('Nomen Sudo Mode: active'))
                    : I18n::t('Nomen Sudo Mode: not active'),
                $active ? 'ok' : 'warn'
            ),
            Commander::line(
                Sudo::isRoot($shell->actorId()) ? I18n::t('sudo.access: yes') : I18n::t('sudo.access: no'),
                Sudo::isRoot($shell->actorId()) ? 'ok' : 'err'
            ),
        ];

        return Commander::result($lines);
    }

    public static function status(Commander $shell, array $args, array $flags): array
    {
        $root = dirname(__DIR__, 2);
        $config = require $root . '/config/app.php';
        $db = Database::getInstance();

        $total = (int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $disabled = (int)$db->query('SELECT COUNT(*) FROM users WHERE status != 1')->fetchColumn();
        $roots = count(Permissions::activeRootUserIds());

        $update = AutoUpdate::status();
        $updateState = (string)($update['latest'] ?? '') !== ''
            ? I18n::t('current {:current}, latest {:latest}', [
                'current' => (string)($update['currentVersion'] ?? ''),
                'latest'  => (string)$update['latest'],
            ])
            : I18n::t('current {:current}, no newer version known', ['current' => (string)($update['currentVersion'] ?? '')]);

        $schedule = Schedule::status();
        $scheduleState = !$schedule['ready']
            ? I18n::t('Not installed')
            : (($schedule['lastTick'] ?? 0) > 0
                ? I18n::t('ready, last heartbeat {:time}', ['time' => self::fmtTime((int)$schedule['lastTick'])])
                : I18n::t('ready, no heartbeat yet'));

        return Commander::result([
            Commander::line('Nomen ' . (string)($config['version'] ?? '') . ' · PHP ' . PHP_VERSION . ' · ' . Database::dialectFor($db)->driver(), 'ok'),
            Commander::line(I18n::t('Users: {:total} ({:disabled} disabled)', ['total' => $total, 'disabled' => $disabled]), 'out'),
            Commander::line(I18n::t('Super administrators: {:count}', ['count' => $roots]), 'out'),
            Commander::line(I18n::t('Update: {:state}', ['state' => $updateState]), 'out'),
            Commander::line(I18n::t('Schedule: {:state}', ['state' => $scheduleState]), 'out'),
        ]);
    }

    public static function userHelp(Commander $shell, array $args, array $flags): array
    {
        return self::help($shell, ['user'], $flags);
    }

    public static function groupHelp(Commander $shell, array $args, array $flags): array
    {
        return self::help($shell, ['group'], $flags);
    }

    public static function logsHelp(Commander $shell, array $args, array $flags): array
    {
        return self::help($shell, ['logs'], $flags);
    }

    public static function cacheHelp(Commander $shell, array $args, array $flags): array
    {
        return self::help($shell, ['cache'], $flags);
    }

    // =============== 用户 ===============

    public static function userList(Commander $shell, array $args, array $flags): array
    {
        $limit = self::intFlag($flags, 'limit', 50, 1, 200);
        $search = trim((string)($flags['search'] ?? ''));

        $sql = 'SELECT id, username, email, status, role, created_at FROM users';
        $params = [];
        if ($search !== '') {
            $sql .= ' WHERE LOWER(username) LIKE :q OR LOWER(email) LIKE :q2 OR unid = :unid';
            $params = [':q' => '%' . strtolower($search) . '%', ':q2' => '%' . strtolower($search) . '%', ':unid' => $search];
        }
        $sql .= ' ORDER BY id DESC LIMIT ' . $limit;

        $stmt = Database::getInstance()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        if ($rows === []) {
            return Commander::result([Commander::line(I18n::t('No accounts found.'), 'dim')]);
        }

        $groups = self::groupsFor(array_map(static fn(array $row): int => (int)$row['id'], $rows));
        $table = [];
        foreach ($rows as $row) {
            $id = (int)$row['id'];
            $table[] = [
                (string)$row['username'],
                (int)$row['status'] === 1 ? I18n::t('Normal') : I18n::t('Disabled'),
                self::roleLabel($row, $groups[$id] ?? []),
                implode(', ', $groups[$id] ?? []) ?: '—',
                self::fmtSqlTime((string)$row['created_at']),
            ];
        }

        return Commander::result(array_merge(
            [Commander::line(I18n::t('Users'), 'ok')],
            self::table([I18n::t('Username'), I18n::t('Status'), I18n::t('Role'), I18n::t('Groups'), I18n::t('{:label} (UTC)', ['label' => I18n::t('Created')])], $table)
        ));
    }

    public static function userShow(Commander $shell, array $args, array $flags): array
    {
        $user = self::findUser((string)($args[0] ?? ''));
        if ($user === null) {
            return Commander::error(I18n::t('User not found') . ': ' . (string)($args[0] ?? ''));
        }

        $groups = Permissions::assignedGroups((int)$user['id']);
        $creator = '—';
        if ((int)($user['created_by'] ?? 0) > 0) {
            $stmt = Database::getInstance()->prepare('SELECT username FROM users WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => (int)$user['created_by']]);
            $creator = (string)($stmt->fetchColumn() ?: '—');
        }

        return Commander::result([
            Commander::line('username: ' . $user['username'], 'ok'),
            Commander::line('unid: ' . $user['unid']),
            Commander::line('email: ' . (($user['email'] ?? '') !== '' ? $user['email'] : '—')),
            Commander::line('status: ' . ((int)$user['status'] === 1 ? I18n::t('Normal') : I18n::t('Disabled'))),
            Commander::line('role: ' . self::roleLabel($user, $groups)),
            Commander::line('groups: ' . (implode(', ', $groups) ?: '—')),
            Commander::line('created: ' . self::fmtSqlTime((string)$user['created_at'])),
            Commander::line('created by: ' . $creator),
            Commander::line('last login: ' . self::fmtSqlTime((string)($user['last_login_at'] ?? ''))),
            Commander::line(
                'sudo.access: ' . (Sudo::isRoot((int)$user['id']) ? I18n::t('Yes') : I18n::t('No')),
                Sudo::isRoot((int)$user['id']) ? 'ok' : 'out'
            ),
        ]);
    }

    public static function userPasswd(Commander $shell, array $args, array $flags): array
    {
        $user = self::findUser((string)($args[0] ?? ''));
        if ($user === null) {
            return Commander::error(I18n::t('User not found') . ': ' . (string)($args[0] ?? ''));
        }

        $label = I18n::t('New password for {:name}:', ['name' => $user['username']]);
        $shell->setPending([
            'kind'        => 'secret',
            'command'     => 'user.passwd',
            'stage'       => 'new',
            'target_id'   => (int)$user['id'],
            'target_name' => (string)$user['username'],
            'label'       => $label,
        ]);

        return Commander::result(
            [Commander::line(I18n::t('Changing password for {:name}.', ['name' => $user['username']]), 'dim')],
            ['prompt' => ['kind' => 'secret', 'label' => $label]]
        );
    }

    /** 密钥输入的下一步：改密码要输两遍。 */
    public static function secretInput(Commander $shell, array $pending, string $value): array
    {
        if (($pending['command'] ?? '') !== 'user.passwd') {
            return Commander::error(I18n::t('This prompt is no longer valid.'));
        }

        $targetId = (int)($pending['target_id'] ?? 0);
        $name = (string)($pending['target_name'] ?? '');

        if (($pending['stage'] ?? '') === 'new') {
            if (!self::passwordOk($value)) {
                return Commander::error(I18n::t('New password needs 8+ characters with letters and digits'));
            }

            $label = I18n::t('Retype the new password for {:name}:', ['name' => $name]);
            $shell->setPending([
                'kind'        => 'secret',
                'command'     => 'user.passwd',
                'stage'       => 'confirm',
                'target_id'   => $targetId,
                'target_name' => $name,
                'first_hash'  => hash('sha256', $value),
                'label'       => $label,
            ]);

            return Commander::result(
                [Commander::line(I18n::t('Retype the new password.'), 'dim')],
                ['prompt' => ['kind' => 'secret', 'label' => $label]]
            );
        }

        if (!hash_equals((string)($pending['first_hash'] ?? ''), hash('sha256', $value))) {
            return Commander::error(I18n::t('The two passwords do not match.'));
        }

        $config = require dirname(__DIR__, 2) . '/config/app.php';
        $db = Database::getInstance();
        $db->prepare('UPDATE users SET password_hash = :p WHERE id = :id')
            ->execute([':p' => Password::hash($value, (string)($config['pepper'] ?? '')), ':id' => $targetId]);

        // 密码换了，之前发出去的令牌跟着失效
        $db->prepare('UPDATE oauth_access_tokens SET revoked = 1 WHERE user_id = :u')->execute([':u' => $targetId]);
        $db->prepare('UPDATE oauth_refresh_tokens SET revoked = 1 WHERE user_id = :u')->execute([':u' => $targetId]);

        self::log('admin.password_reset', $shell, $targetId, $name, I18n::t('Reset the password for {:name}', ['name' => $name]));

        return Commander::result([Commander::line(I18n::t('Password updated for {:name}.', ['name' => $name]), 'ok')]);
    }

    public static function userEnable(Commander $shell, array $args, array $flags): array
    {
        return self::setStatus($shell, $args, true);
    }

    public static function userDisable(Commander $shell, array $args, array $flags): array
    {
        return self::setStatus($shell, $args, false);
    }

    public static function userPromote(Commander $shell, array $args, array $flags): array
    {
        return self::setAdmin($shell, $args, true);
    }

    public static function userDemote(Commander $shell, array $args, array $flags): array
    {
        return self::setAdmin($shell, $args, false);
    }

    public static function userGrantSuper(Commander $shell, array $args, array $flags): array
    {
        return self::setSuper($shell, $args, true);
    }

    public static function userRevokeSuper(Commander $shell, array $args, array $flags): array
    {
        return self::setSuper($shell, $args, false);
    }

    public static function userDelete(Commander $shell, array $args, array $flags): array
    {
        if ($args === []) {
            return self::usage('user delete <account...> [--yes]');
        }

        [$users, $errors] = self::collectUsers($args);
        if ($errors !== []) {
            return Commander::error(implode("\n", $errors));
        }

        $ids = array_keys($users);
        $rootIds = Permissions::activeRootUserIds();
        $deletingRoots = array_intersect($ids, $rootIds);
        if (count($rootIds) - count($deletingRoots) < 1) {
            return Commander::error(I18n::t('This would remove the last super administrator.'));
        }

        $names = array_map(static fn(array $user): string => (string)$user['username'], $users);
        $label = I18n::t(
            'Delete {:count} account(s): {:names}. Type yes to continue.',
            ['count' => count($users), 'names' => implode(', ', $names)]
        );

        if (empty($flags['yes'])) {
            $shell->setPending([
                'kind'    => 'confirm',
                'command' => 'user.delete',
                'args'    => $args,
                'flags'   => [],
                'label'   => $label,
            ]);

            return Commander::result(Commander::text($label), ['prompt' => ['kind' => 'confirm', 'label' => $label]]);
        }

        $lines = [];
        foreach ($users as $user) {
            $id = (int)$user['id'];
            if ($id === $shell->actorId()) {
                $lines[] = Commander::line(I18n::t('You cannot delete your own account'), 'err');
                continue;
            }
            if (Permissions::isLastRootUser($id)) {
                $lines[] = Commander::line(I18n::t('The last super administrator cannot be deleted.'), 'err');
                continue;
            }

            try {
                UserDeletion::delete(Database::getInstance(), $user, $shell->actorId(), $shell->actorName());
            } catch (\Nomen\Src\UserDeletionBlocked $e) {
                $lines[] = Commander::line($e->getMessage(), 'err');
                continue;
            }
            $lines[] = Commander::line(I18n::t('Deleted {:name}.', ['name' => $user['username']]), 'ok');
        }

        return Commander::result($lines);
    }

    // =============== 组 ===============

    public static function groupList(Commander $shell, array $args, array $flags): array
    {
        $table = [];
        foreach (Permissions::groups() as $name => $group) {
            if ($group['implicit']) {
                continue;
            }
            $table[] = [
                (string)$name,
                I18n::t((string)$group['label']),
                (string)Permissions::groupMemberCount((string)$name),
                Permissions::groupsHaveRoot([(string)$name]) ? I18n::t('Yes') : I18n::t('No'),
                $name === Permissions::SUPERADMIN_GROUP ? I18n::t(' (fixed)') : '',
            ];
        }

        return Commander::result(array_merge(
            [Commander::line(I18n::t('Permission groups'), 'ok')],
            self::table([I18n::t('Group'), I18n::t('Label'), I18n::t('Users'), I18n::t('Nomen Sudo Mode'), ''], $table)
        ));
    }

    public static function groupAssign(Commander $shell, array $args, array $flags): array
    {
        return self::setGroups($shell, $args, true);
    }

    public static function groupRemove(Commander $shell, array $args, array $flags): array
    {
        return self::setGroups($shell, $args, false);
    }

    // =============== 日志 ===============

    public static function logsList(Commander $shell, array $args, array $flags): array
    {
        $limit = self::intFlag($flags, 'limit', 30, 1, 200);
        $filter = [];
        if (isset($flags['level'])) {
            $filter['level'] = (string)$flags['level'];
        }
        if (isset($flags['action'])) {
            $filter['action'] = (string)$flags['action'];
        }

        $result = ActivityLog::listFor($filter, 1, $limit);
        $items = $result['items'] ?? [];
        if ($items === []) {
            return Commander::result([Commander::line(I18n::t('No log entries.'), 'dim')]);
        }

        $table = [];
        foreach ($items as $row) {
            $table[] = [
                self::fmtSqlTime((string)($row['created_at'] ?? '')),
                (string)($row['actor_username'] ?? $row['actor_type'] ?? '—'),
                (string)($row['action'] ?? ''),
                self::shorten((string)($row['summary'] ?? ''), 60),
            ];
        }

        return Commander::result(array_merge(
            [Commander::line(I18n::t('Activity log'), 'ok')],
            self::table([I18n::t('{:label} (UTC)', ['label' => I18n::t('Time')]), I18n::t('Actor'), I18n::t('Action'), I18n::t('Summary')], $table)
        ));
    }

    public static function logsClear(Commander $shell, array $args, array $flags): array
    {
        $all = !empty($flags['all']);
        $before = trim((string)($flags['before'] ?? ''));

        if (!$all && $before === '') {
            return self::usage('logs clear --before=YYYY-MM-DD | --all [--yes]');
        }
        if (!$all) {
            if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $before, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
                return Commander::error(I18n::t('Invalid date: use YYYY-MM-DD (UTC).'));
            }
        }

        $label = $all
            ? I18n::t('Delete all activity logs. Type yes to continue.')
            : I18n::t('Delete activity logs before {:date} (UTC). Type yes to continue.', ['date' => $before]);

        if (empty($flags['yes'])) {
            $shell->setPending([
                'kind'    => 'confirm',
                'command' => 'logs.clear',
                'args'    => $args,
                'flags'   => $all ? ['all' => true] : ['before' => $before],
                'label'   => $label,
            ]);

            return Commander::result(Commander::text($label), ['prompt' => ['kind' => 'confirm', 'label' => $label]]);
        }

        $count = $all ? ActivityLog::purgeAll() : ActivityLog::purgeBefore($before);
        self::log('sudo.logs_clear', $shell, 0, '', I18n::t('Cleared {:count} activity log entries', ['count' => $count]), [
            'mode'  => $all ? 'all' : 'before',
            'value' => $all ? '—' : $before,
        ]);

        return Commander::result([Commander::line(I18n::t('Deleted {:count} log entries.', ['count' => $count]), 'ok')]);
    }

    public static function logsDelete(Commander $shell, array $args, array $flags): array
    {
        $unid = trim((string)($args[0] ?? ''));
        if ($unid === '') {
            return self::usage('logs delete <unid> [--yes]');
        }

        if (empty($flags['yes'])) {
            $label = I18n::t('Delete activity log entry {:unid}. Type yes to continue.', ['unid' => $unid]);
            $shell->setPending([
                'kind'    => 'confirm',
                'command' => 'logs.delete',
                'args'    => [$unid],
                'flags'   => [],
                'label'   => $label,
            ]);

            return Commander::result(Commander::text($label), ['prompt' => ['kind' => 'confirm', 'label' => $label]]);
        }

        if (!ActivityLog::deleteByUnid($unid)) {
            return Commander::error(I18n::t('Log entry not found: {:unid}', ['unid' => $unid]));
        }

        self::log('sudo.logs_clear', $shell, 0, '', I18n::t('Deleted log entry {:unid}.', ['unid' => $unid]), ['unid' => $unid]);

        return Commander::result([Commander::line(I18n::t('Deleted log entry {:unid}.', ['unid' => $unid]), 'ok')]);
    }

    // =============== 更新 / 排程 / 缓存 ===============

    public static function updateStatus(Commander $shell, array $args, array $flags): array
    {
        $status = AutoUpdate::status();
        $lines = [
            Commander::line(I18n::t('Current version: {:version}', ['version' => (string)($status['currentVersion'] ?? '')]), 'ok'),
            Commander::line(I18n::t('Latest known: {:version}', ['version' => (string)($status['latest'] ?? '') ?: '—'])),
            Commander::line(I18n::t('Automatic updates: {:state}', ['state' => !empty($status['enabled']) ? I18n::t('On') : I18n::t('Off')])),
            Commander::line(I18n::t('Next check: {:time}', ['time' => self::fmtTime((int)($status['nextCheckAt'] ?? 0))])),
            Commander::line(I18n::t('Inside update window: {:state}', ['state' => !empty($status['inWindow']) ? I18n::t('Yes') : I18n::t('No')])),
        ];

        if (!empty($status['pending'])) {
            $lines[] = Commander::line(I18n::t('Pending: {:version}', ['version' => (string)$status['pending']]), 'warn');
        }
        if (!empty($status['lastCheckError'])) {
            $lines[] = Commander::line(I18n::t('Last check error: {:message}', ['message' => (string)$status['lastCheckError']]), 'err');
        }

        return Commander::result($lines);
    }

    public static function updateCheck(Commander $shell, array $args, array $flags): array
    {
        $result = AutoUpdate::check(false, true);
        $status = (string)($result['status'] ?? 'unknown');
        $class = $status === 'error' ? 'err' : ($status === 'update' ? 'warn' : 'ok');

        return Commander::result([
            Commander::line(I18n::t('Check result: {:status}', ['status' => $status]), $class),
            Commander::line(I18n::t('Current version: {:version}', ['version' => (string)($result['current'] ?? '')])),
            Commander::line(I18n::t('Latest known: {:version}', ['version' => (string)($result['latest'] ?? '') ?: '—'])),
            Commander::line((string)($result['message'] ?? '')),
        ]);
    }

    public static function updateRun(Commander $shell, array $args, array $flags): array
    {
        $result = AutoUpdate::requestManual($shell->actorId());
        if (empty($result['success'])) {
            return Commander::error((string)($result['message'] ?? I18n::t('Could not queue the update.')));
        }

        self::log('admin.update_manual', $shell, 0, '', I18n::t('Queued an update to {:version}', ['version' => (string)($result['version'] ?? '')]));

        return Commander::result([
            Commander::line((string)($result['message'] ?? I18n::t('Update queued.')), 'ok'),
            Commander::line(I18n::t('Version: {:version}', ['version' => (string)($result['version'] ?? '')])),
        ]);
    }

    public static function updateReset(Commander $shell, array $args, array $flags): array
    {
        AutoUpdate::resetFailure();
        self::log('admin.update_reset', $shell, 0, '', I18n::t('Cleared the failed-update memory'));

        return Commander::result([Commander::line(I18n::t('Failed-update memory cleared. The next check will try again.'), 'ok')]);
    }

    public static function scheduleList(Commander $shell, array $args, array $flags): array
    {
        $status = Schedule::status();
        if (empty($status['ready'])) {
            return Commander::result([Commander::line(I18n::t('Scheduled tasks table is not ready. Run migrate.'), 'warn')]);
        }

        $table = [];
        foreach ($status['tasks'] as $task) {
            $every = (string)($task['every'] ?? '');
            if ($every === '' && (string)($task['dailyAt'] ?? '') !== '') {
                $every = I18n::t('Daily at {:time}', ['time' => (string)$task['dailyAt']]);
            }
            $table[] = [
                (string)$task['id'],
                $every !== '' ? $every : '—',
                self::fmtTime((int)($task['nextRun'] ?? 0)),
                self::fmtTime((int)($task['lastRun'] ?? 0)),
                !empty($task['running']) ? I18n::t('Running') : ((string)($task['status'] ?? '') ?: '—'),
            ];
        }

        return Commander::result(array_merge(
            [Commander::line(I18n::t('Scheduled tasks'), 'ok')],
            self::table([I18n::t('Task'), I18n::t('Schedule'), I18n::t('{:label} (UTC)', ['label' => I18n::t('Next run')]), I18n::t('{:label} (UTC)', ['label' => I18n::t('Last run')]), I18n::t('Status')], $table)
        ));
    }

    public static function scheduleRun(Commander $shell, array $args, array $flags): array
    {
        $task = trim((string)($args[0] ?? ''));
        if ($task === '') {
            return self::usage('schedule run <task>');
        }
        if (!Schedule::requestNow($task)) {
            return Commander::error(I18n::t('No such task, or the schedule table is not ready.'));
        }

        self::log('admin.schedule_run', $shell, 0, '', I18n::t('Queued scheduled task {:task}', ['task' => $task]));

        return Commander::result([Commander::line(I18n::t('Queued {:task} for the next heartbeat.', ['task' => $task]), 'ok')]);
    }

    public static function cacheClear(Commander $shell, array $args, array $flags): array
    {
        $result = Cache::flush();
        Settings::forgetCache();

        if (empty($result['supported'])) {
            return Commander::result([Commander::line(I18n::t('Cache backend does not support a full clear ({:backend}).', ['backend' => (string)($result['backend'] ?? '')]), 'warn')]);
        }

        self::log('admin.cache_clear', $shell, 0, '', I18n::t('Cleared {:count} cache entries ({:backend}).', [
            'count'   => (int)($result['deleted'] ?? 0),
            'backend' => (string)($result['backend'] ?? ''),
        ]));

        return Commander::result([Commander::line(I18n::t('Cleared {:count} cache entries ({:backend}).', [
            'count'   => (int)($result['deleted'] ?? 0),
            'backend' => (string)($result['backend'] ?? ''),
        ]), 'ok')]);
    }

    public static function doctor(Commander $shell, array $args, array $flags): array
    {
        ob_start();
        $code = \Nomen\Src\Cli\Doctor::run([]);
        $output = (string)ob_get_clean();

        $lines = Commander::text(trim($output) !== '' ? $output : I18n::t('Doctor produced no output.'));
        if ($code !== 0) {
            $lines[] = Commander::line(I18n::t('Some checks did not pass.'), 'warn');
        }

        return Commander::result($lines);
    }

    // =============== 内部 ===============

    private static function setStatus(Commander $shell, array $args, bool $enable): array
    {
        if ($args === []) {
            return self::usage('user ' . ($enable ? 'enable' : 'disable') . ' <account...>');
        }

        [$users, $errors] = self::collectUsers($args);
        if ($errors !== []) {
            return Commander::error(implode("\n", $errors));
        }

        $db = Database::getInstance();
        $lines = [];
        foreach ($users as $user) {
            $id = (int)$user['id'];
            $name = (string)$user['username'];

            if (!$enable && $id === $shell->actorId()) {
                $lines[] = Commander::line(I18n::t('You cannot disable your own account'), 'err');
                continue;
            }
            if (!$enable && Permissions::isLastRootUser($id)) {
                $lines[] = Commander::line(I18n::t('The last super administrator cannot be disabled.'), 'err');
                continue;
            }

            $newStatus = $enable ? 1 : 0;
            if ((int)$user['status'] === $newStatus) {
                $lines[] = Commander::line(
                    $enable
                        ? I18n::t('{:name} is already enabled.', ['name' => $name])
                        : I18n::t('{:name} is already disabled.', ['name' => $name]),
                    'dim'
                );
                continue;
            }

            $db->prepare('UPDATE users SET status = :s WHERE id = :id')->execute([':s' => $newStatus, ':id' => $id]);
            self::log($enable ? 'admin.user_enable' : 'admin.user_disable', $shell, $id, $name, I18n::t('{:action} user {:name}', [
                'action' => $enable ? I18n::t('Enabled') : I18n::t('Disabled'),
                'name'   => $name,
            ]), ['status' => ['old' => $enable ? 0 : 1, 'new' => $newStatus]]);
            Hooks::run('admin.user.status_changed', [$id, $newStatus, $shell->actorId()]);

            $lines[] = Commander::line(
                $enable
                    ? I18n::t('{:name} is now enabled.', ['name' => $name])
                    : I18n::t('{:name} is now disabled.', ['name' => $name]),
                'ok'
            );
        }

        return Commander::result($lines);
    }

    private static function setAdmin(Commander $shell, array $args, bool $grant): array
    {
        if ($args === []) {
            return self::usage('user ' . ($grant ? 'promote' : 'demote') . ' <account...>');
        }

        [$users, $errors] = self::collectUsers($args);
        if ($errors !== []) {
            return Commander::error(implode("\n", $errors));
        }

        $lines = [];
        foreach ($users as $user) {
            $id = (int)$user['id'];
            $name = (string)$user['username'];
            $has = in_array(Permissions::ADMIN_GROUP, Permissions::assignedGroups($id), true);

            if ($grant && $has) {
                $lines[] = Commander::line(I18n::t('{:name} is already an administrator.', ['name' => $name]), 'dim');
                continue;
            }
            if (!$grant && !$has) {
                $lines[] = Commander::line(I18n::t('{:name} is not an administrator.', ['name' => $name]), 'dim');
                continue;
            }

            $ok = $grant
                ? Permissions::assignGroup($id, Permissions::ADMIN_GROUP, $shell->actorId())
                : Permissions::removeGroup($id, Permissions::ADMIN_GROUP, $shell->actorId());

            if (!$ok) {
                $lines[] = Commander::line(I18n::t('Could not change {:name}: the last super administrator must keep sudo access.', ['name' => $name]), 'err');
                continue;
            }

            self::log($grant ? 'admin.role_grant' : 'admin.role_revoke', $shell, $id, $name, I18n::t('{:action}: {:name}', [
                'action' => $grant ? I18n::t('Administrator role granted') : I18n::t('Administrator role revoked'),
                'name'   => $name,
            ]));
            Hooks::run('admin.user.role_changed', [$id, $grant ? 'admin' : 'user', $shell->actorId()]);

            $lines[] = Commander::line(I18n::t('{:action}: {:name}', [
                'action' => $grant ? I18n::t('Administrator role granted') : I18n::t('Administrator role revoked'),
                'name'   => $name,
            ]), 'ok');
        }

        return Commander::result($lines);
    }

    private static function setSuper(Commander $shell, array $args, bool $grant): array
    {
        if ($args === []) {
            return self::usage('user ' . ($grant ? 'grant-superadmin' : 'revoke-superadmin') . ' <account...>');
        }

        [$users, $errors] = self::collectUsers($args);
        if ($errors !== []) {
            return Commander::error(implode("\n", $errors));
        }

        $lines = [];
        foreach ($users as $user) {
            $id = (int)$user['id'];
            $name = (string)$user['username'];
            $has = in_array(Permissions::SUPERADMIN_GROUP, Permissions::assignedGroups($id), true);

            if ($grant && $has) {
                $lines[] = Commander::line(I18n::t('{:name} is already a super administrator.', ['name' => $name]), 'dim');
                continue;
            }
            if (!$grant && !$has) {
                $lines[] = Commander::line(I18n::t('{:name} is not a super administrator.', ['name' => $name]), 'dim');
                continue;
            }

            $ok = $grant
                ? Permissions::assignGroup($id, Permissions::SUPERADMIN_GROUP, $shell->actorId())
                : Permissions::removeGroup($id, Permissions::SUPERADMIN_GROUP, $shell->actorId());

            if (!$ok) {
                $lines[] = Commander::line(I18n::t('Could not change {:name}: the last super administrator must keep sudo access.', ['name' => $name]), 'err');
                continue;
            }

            self::log($grant ? 'sudo.superadmin_grant' : 'sudo.superadmin_revoke', $shell, $id, $name, I18n::t('{:action}: {:name}', [
                'action' => $grant ? I18n::t('Granted super administrator') : I18n::t('Revoked super administrator'),
                'name'   => $name,
            ]));

            $lines[] = Commander::line(I18n::t('{:action}: {:name}', [
                'action' => $grant ? I18n::t('Granted super administrator') : I18n::t('Revoked super administrator'),
                'name'   => $name,
            ]), 'ok');
        }

        return Commander::result($lines);
    }

    private static function setGroups(Commander $shell, array $args, bool $assign): array
    {
        $account = (string)array_shift($args);
        $groupNames = $args;

        if ($account === '' || $groupNames === []) {
            return self::usage('group ' . ($assign ? 'assign' : 'remove') . ' <account> <group...>');
        }

        $user = self::findUser($account);
        if ($user === null) {
            return Commander::error(I18n::t('User not found') . ': ' . $account);
        }

        $userId = (int)$user['id'];
        $lines = [];
        foreach ($groupNames as $group) {
            $group = strtolower(trim((string)$group));
            if (!Permissions::validGroupName($group) || in_array($group, Permissions::IMPLICIT_GROUPS, true)) {
                $lines[] = Commander::line(I18n::t('Invalid group: {:name}', ['name' => $group]), 'err');
                continue;
            }

            $ok = $assign
                ? Permissions::assignGroup($userId, $group, $shell->actorId())
                : Permissions::removeGroup($userId, $group, $shell->actorId());

            if (!$ok) {
                $lines[] = Commander::line(I18n::t('Could not change group {:group} for {:name}.', ['group' => $group, 'name' => $user['username']]), 'err');
                continue;
            }

            if ($group === Permissions::SUPERADMIN_GROUP) {
                self::log($assign ? 'sudo.superadmin_grant' : 'sudo.superadmin_revoke', $shell, $userId, (string)$user['username'], I18n::t('{:action}: {:name}', [
                    'action' => $assign ? I18n::t('Granted super administrator') : I18n::t('Revoked super administrator'),
                    'name'   => (string)$user['username'],
                ]));
            } else {
                self::log('admin.user_groups', $shell, $userId, (string)$user['username'], I18n::t('Updated groups for {:name}', ['name' => (string)$user['username']]), [
                    'group'  => $group,
                    'action' => $assign ? 'add' : 'remove',
                ]);
            }

            $lines[] = Commander::line(I18n::t('{:action} {:group} for {:name}.', [
                'action' => $assign ? I18n::t('Added') : I18n::t('Removed'),
                'group'  => $group,
                'name'   => (string)$user['username'],
            ]), 'ok');
        }

        return Commander::result($lines);
    }

    /** @return array{0: array<int, array>, 1: string[]} */
    private static function collectUsers(array $accounts): array
    {
        $users = [];
        $errors = [];

        foreach ($accounts as $account) {
            $account = trim((string)$account);
            if ($account === '') {
                continue;
            }
            $user = self::findUser($account);
            if ($user === null) {
                $errors[] = I18n::t('User not found') . ': ' . $account;
                continue;
            }
            $users[(int)$user['id']] = $user;
        }

        return [$users, $errors];
    }

    private static function findUser(string $account): ?array
    {
        $account = trim($account);
        if ($account === '') {
            return null;
        }

        $stmt = Database::getInstance()->prepare(
            'SELECT id, unid, username, email, display_name, status, role, created_at, created_by,
                    last_login_at, country, birth_date, gender
             FROM users
             WHERE LOWER(username) = LOWER(:u) OR LOWER(email) = LOWER(:e) OR unid = :unid
             LIMIT 1'
        );
        $stmt->execute([':u' => $account, ':e' => $account, ':unid' => $account]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /** @return array<int, string[]> */
    private static function groupsFor(array $userIds): array
    {
        if ($userIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($userIds), '?'));
        $stmt = Database::getInstance()->prepare(
            'SELECT user_id, grp FROM user_groups WHERE user_id IN (' . $placeholders . ') ORDER BY grp'
        );
        $stmt->execute($userIds);

        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $out[(int)$row['user_id']][] = (string)$row['grp'];
        }

        return $out;
    }

    private static function roleLabel(array $user, array $groups): string
    {
        if (in_array(Permissions::SUPERADMIN_GROUP, $groups, true)) {
            return 'superadmin';
        }

        return ($user['role'] ?? '') === 'admin' ? 'administrator' : 'user';
    }

    private static function log(string $action, Commander $shell, int $targetId, string $targetName, string $summary, array $changes = [], string $category = ActivityLog::CAT_ADMIN): void
    {
        $opts = [
            'action'         => $action,
            'category'       => $category,
            'actor_type'     => 'admin',
            'actor_id'       => $shell->actorId(),
            'actor_username' => $shell->actorName(),
            'summary'        => $summary,
            'changes'        => $changes,
        ];

        if ($targetId > 0) {
            $opts['target_type'] = 'user';
            $opts['target_id'] = $targetId;
            $opts['target_name'] = $targetName;
        }

        ActivityLog::record($opts);
    }

    private static function usage(string $usage): array
    {
        return Commander::error(I18n::t('Usage: {:usage}', ['usage' => $usage]));
    }

    private static function intFlag(array $flags, string $key, int $default, int $min, int $max): int
    {
        if (!array_key_exists($key, $flags)) {
            return $default;
        }

        return max($min, min($max, (int)$flags[$key]));
    }

    private static function passwordOk(string $password): bool
    {
        return strlen($password) >= 8
            && preg_match('/[A-Za-z]/', $password) === 1
            && preg_match('/\d/', $password) === 1;
    }

    /** @return array<int, array{0: string, 1: string}> */
    private static function table(array $headers, array $rows): array
    {
        $widths = [];
        foreach ($headers as $i => $header) {
            $widths[$i] = self::width((string)$header);
        }
        foreach ($rows as $row) {
            foreach ($row as $i => $cell) {
                $widths[$i] = max($widths[$i] ?? 0, self::width((string)$cell));
            }
        }

        $line = '';
        foreach ($headers as $i => $header) {
            $line .= self::pad((string)$header, $widths[$i]) . '  ';
        }
        $out = [Commander::line(rtrim($line), 'ok')];

        foreach ($rows as $row) {
            $line = '';
            foreach ($row as $i => $cell) {
                $line .= self::pad((string)$cell, $widths[$i]) . '  ';
            }
            $out[] = Commander::line(rtrim($line), 'out');
        }

        return $out;
    }

    private static function width(string $text): int
    {
        return function_exists('mb_strwidth') ? mb_strwidth($text) : strlen($text);
    }

    private static function pad(string $text, int $width): string
    {
        return $text . str_repeat(' ', max(0, $width - self::width($text)));
    }

    private static function shorten(string $text, int $limit): string
    {
        if (function_exists('mb_strlen') && mb_strlen($text) > $limit) {
            return mb_substr($text, 0, $limit - 1) . '…';
        }
        if (strlen($text) > $limit) {
            return substr($text, 0, $limit - 3) . '...';
        }

        return $text;
    }

    private static function fmtTime(int $timestamp): string
    {
        return $timestamp > 0 ? gmdate('Y-m-d H:i', $timestamp) . ' UTC' : '—';
    }

    private static function fmtSqlTime(string $utc): string
    {
        if (trim($utc) === '') {
            return '—';
        }
        $timestamp = strtotime($utc . ' UTC');

        return $timestamp !== false ? self::fmtTime($timestamp) : $utc;
    }
}
