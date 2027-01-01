<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src;

use DateTimeZone;
use Nomen\Controllers\DeviceController;
use PDO;

/**
 * 用户/管理员活动日志。
 *
 * 写入永远不抛异常：日志失败不能连带把正常请求打挂。
 * 敏感值（密码、各类哈希与密钥、验证码、令牌）一律不入库，见 SENSITIVE。
 */
class ActivityLog
{
    public const CAT_AUTH     = 'auth';
    public const CAT_PROFILE  = 'profile';
    public const CAT_SECURITY = 'security';
    public const CAT_DEVICE   = 'device';
    public const CAT_OAUTH    = 'oauth';
    public const CAT_DEV      = 'developer';
    public const CAT_ACCOUNT  = 'account';
    public const CAT_RECOVERY = 'recovery';
    public const CAT_FAMILY   = 'family';
    public const CAT_ADMIN    = 'admin';
    public const CAT_PAGES    = 'pages';
    public const CAT_BOTKEY   = 'botkey';
    public const CAT_SYSTEM   = 'system';

    /**
     * 日志颜色，不是 info / warning 那套等级：
     * white 是日常高频事件，blue 是普通改动，amber 是要留意的失败，red 是动权限 / 删账号这类。
     */
    public const LEVEL_WHITE = 'white';
    public const LEVEL_BLUE  = 'blue';
    public const LEVEL_AMBER = 'amber';
    public const LEVEL_RED   = 'red';

    public const LEVELS = [
        self::LEVEL_WHITE => 'Nomen White',
        self::LEVEL_BLUE  => 'Nomen Blue',
        self::LEVEL_AMBER => 'Nomen Amber',
        self::LEVEL_RED   => 'Nomen Red',
    ];

    /**
     * 没列出来的动作按 blue。白色只给纯噪音（文档重定向命中、彩蛋看过）；
     * 登录 / 授权 / 更新这类带安全或状态信息的动作走蓝档。
     * 插件可以用 activity.levels 钩子补自己的动作。
     */
    private const ACTION_LEVELS = [
        'pages.redirect'                  => self::LEVEL_WHITE,
        'newyear.seen'                    => self::LEVEL_WHITE,

        'auth.login_failed'               => self::LEVEL_AMBER,
        'auth.2fa_failed'                 => self::LEVEL_AMBER,
        'security.email_change_requested' => self::LEVEL_AMBER,
        'security.email_changed'          => self::LEVEL_AMBER,
        'profile.birth_date_changed'      => self::LEVEL_AMBER,
        'family.child_profile_updated'    => self::LEVEL_AMBER,
        'security.email_removed'          => self::LEVEL_AMBER,
        'security.totp_disable'           => self::LEVEL_AMBER,
        'security.recovery_code_used'     => self::LEVEL_AMBER,
        'security.recovery_codes_delete'  => self::LEVEL_AMBER,
        'security.2fa_policy'             => self::LEVEL_AMBER,
        'security.temp_key_used'          => self::LEVEL_AMBER,
        'recovery.submit'                 => self::LEVEL_AMBER,
        'recovery.approved'               => self::LEVEL_AMBER,
        'recovery.rejected'               => self::LEVEL_AMBER,
        'recovery.completed'              => self::LEVEL_AMBER,
        'account.appeal_submit'           => self::LEVEL_AMBER,
        'account.appeal_approved'         => self::LEVEL_AMBER,
        'account.appeal_rejected'         => self::LEVEL_AMBER,
        'account.appeal_closed'           => self::LEVEL_AMBER,
        'account.appeal_blocked'          => self::LEVEL_AMBER,
        'account.appeal_unblocked'        => self::LEVEL_AMBER,
        'account.delete'                  => self::LEVEL_AMBER,
        'admin.user_disable'              => self::LEVEL_AMBER,
        'admin.user_mail_policy'          => self::LEVEL_AMBER,
        'admin.user_2fa_policy'           => self::LEVEL_AMBER,
        'admin.password_reset'            => self::LEVEL_AMBER,
        'admin.app_reset_secret'          => self::LEVEL_AMBER,
        'system.update_failed'            => self::LEVEL_AMBER,
        'system.update_manual_failed'     => self::LEVEL_AMBER,

        'admin.user_delete'               => self::LEVEL_RED,
        'admin.role_grant'                => self::LEVEL_RED,
        'admin.role_revoke'               => self::LEVEL_RED,
        'admin.user_groups'               => self::LEVEL_RED,
        'admin.permission_allow'          => self::LEVEL_RED,
        'admin.permission_deny'           => self::LEVEL_RED,
        'admin.permission_reset'          => self::LEVEL_RED,
        'admin.permission_role'           => self::LEVEL_RED,
        'admin.permission_group_create'   => self::LEVEL_RED,
        'admin.permission_group_update'   => self::LEVEL_RED,
        'admin.permission_group_delete'   => self::LEVEL_RED,

        'sudo.auth'                       => self::LEVEL_BLUE,
        'sudo.authorize_requested'        => self::LEVEL_BLUE,
        'sudo.authorize_cancelled'        => self::LEVEL_AMBER,
        'sudo.authorize_expired'          => self::LEVEL_AMBER,
        'sudo.auth_failed'                => self::LEVEL_AMBER,
        'sudo.rate_limited'               => self::LEVEL_AMBER,
        'sudo.run'                        => self::LEVEL_AMBER,
        'sudo.bootstrap'                  => self::LEVEL_BLUE,

        'sudo.denied'                     => self::LEVEL_RED,
        'sudo.bootstrap_skipped'          => self::LEVEL_RED,
        'sudo.logs_clear'                 => self::LEVEL_RED,
        'sudo.user_delete'                => self::LEVEL_RED,
        'sudo.superadmin_grant'           => self::LEVEL_RED,
        'sudo.superadmin_revoke'          => self::LEVEL_RED,
    ];


    public const CATEGORIES = [
        self::CAT_AUTH     => 'Sign-in & account',
        self::CAT_PROFILE  => 'Profile',
        self::CAT_SECURITY => 'Security',
        self::CAT_DEVICE   => 'Device',
        self::CAT_OAUTH    => 'App authorization',
        self::CAT_DEV      => 'Open Platform',
        self::CAT_ACCOUNT  => 'Account deletion',
        self::CAT_RECOVERY => 'Account recovery',
        self::CAT_FAMILY   => 'Family',
        self::CAT_ADMIN    => 'Admin action',
        self::CAT_PAGES    => 'Page',
        self::CAT_BOTKEY   => 'Bot keys',
        self::CAT_SYSTEM   => 'System',
    ];

    public const CATEGORY_ICONS = [
        self::CAT_AUTH     => 'login',
        self::CAT_PROFILE  => 'user',
        self::CAT_SECURITY => 'shield-check',
        self::CAT_DEVICE   => 'monitor',
        self::CAT_OAUTH    => 'link',
        self::CAT_DEV      => 'puzzle',
        self::CAT_ACCOUNT  => 'trash',
        self::CAT_RECOVERY => 'lifebuoy',
        self::CAT_FAMILY   => 'family',
        self::CAT_ADMIN    => 'shield',
        self::CAT_PAGES    => 'file',
        self::CAT_BOTKEY   => 'key',
        self::CAT_SYSTEM   => 'refresh',
    ];

    public const ACTIONS = [
        'auth.register'                   => 'Account created',
        'auth.login'                      => 'Signed in',
        'auth.login_failed'               => 'Sign-in failed',
        'auth.logout'                     => 'Sign out',
        'auth.2fa_passed'                 => 'Two-step verification passed',
        'auth.2fa_failed'                 => 'Two-step verification failed',

        'profile.update'                  => 'Edit profile',
        'profile.avatar'                  => 'Change avatar',
        'profile.gender_changed'          => 'Change gender',
        'profile.birth_date_changed'      => 'Change date of birth',

        'pages.create'                    => 'Create page',
        'pages.update'                    => 'Edit page',
        'pages.delete'                    => 'Delete page',
        'pages.approve'                   => 'Approve page change',
        'pages.reject'                    => 'Reject page change',
        'pages.restore'                   => 'Restore page version',
        'pages.nav'                       => 'Change docs navigation',
        'pages.redirect'                  => 'Docs redirect hit',
        'pages.import'                    => 'Import docs',

        'security.password_change'        => 'Change password',
        'security.password_reset'         => 'Reset password with code',
        'security.email_change_requested' => 'Request an email change',
        'security.email_changed'          => 'Email change applied',
        'security.email_added'            => 'Add email',
        'security.email_removed'          => 'Remove email',
        'security.email_verified'         => 'Email verification complete',
        'security.totp_enable'            => 'Bind authenticator app',
        'security.totp_disable'           => 'Unbind authenticator app',
        'security.recovery_codes_generate' => 'Generate recovery codes',
        'security.recovery_codes_delete'   => 'Delete recovery codes',
        'security.recovery_code_used'     => 'Use a recovery code',
        'security.2fa_policy'             => 'Change two-step verification policy',
        'security.biometric_add'          => 'Bind biometrics',
        'security.biometric_remove'       => 'Delete biometric',
        'security.temp_key_create'        => 'Create temp key',
        'security.temp_key_delete'        => 'Delete temp key',
        'security.temp_key_used'          => 'Sign in with a temp key',
        'security.notification_settings'  => 'Change notification preferences',

        'device.trust'                    => 'Trust new device',
        'device.revoke'                   => 'Remove device',
        'device.revoke_all'               => 'Revoke all other devices',

        'oauth.authorize'                 => 'Authorized apps',
        'oauth.authorize_silent'          => 'Quick sign-in for authorized apps',
        'oauth.revoke'                    => 'Revoke app authorization',
        'oauth.token_issued'              => 'Token exchange',

        'developer.register'              => 'Join the Open Platform',
        'developer.profile_update'        => 'Update developer profile',
        'developer.app_create'            => 'Create app',
        'developer.app_update'            => 'Update app',
        'developer.app_reset_secret'      => 'Reset app secret',
        'developer.app_delete'            => 'Delete app',

        'botkey.create'                   => 'Create bot key',
        'botkey.revoke'                   => 'Revoke bot key',
        'botkey.approve'                  => 'Approve bot action',
        'botkey.reject'                   => 'Reject bot action',

        'admin.app_create'                => 'Admin created app',
        'admin.app_update'                => 'Admin updated app',
        'admin.app_reset_secret'          => 'Admin reset app secret',
        'admin.app_toggle'                => 'Admin enabled or disabled app',
        'admin.app_delete'                => 'Admin deleted app',
        'admin.mount_update'              => 'Changed plugin mount',
        'admin.site_settings'             => 'Changed site settings',
        'admin.cache_clear'               => 'Cleared the cache',
        'admin.site_health_ignore'        => 'Ignored a site health check',
        'admin.site_health_unignore'      => 'Restored a site health check',
        'admin.update_reset'              => 'Reset the failed update state',
        'admin.update_manual'             => 'Started a manual update',
        'system.update_success'           => 'Automatic update installed',
        'system.update_failed'            => 'Automatic update failed',
        'system.update_manual_success'    => 'Manual update installed',
        'system.update_manual_failed'     => 'Manual update failed',
        'newyear.seen'                    => 'Viewed the New Year animation',
        'admin.homepage_update'           => 'Homepage settings changed',
        'admin.identity_create'           => 'Add sign-in method',
        'admin.identity_update'           => 'Update sign-in method',
        'admin.identity_delete'           => 'Remove sign-in method',
        'admin.identity_toggle'           => 'Enable/disable sign-in method',
        'admin.login_method_toggle'       => 'Turn a sign-in method on or off',
        'admin.2fa_method_toggle'         => 'Turn a two-step verification method on or off',
        'admin.login_method_default'      => 'Set the default sign-in method',
        'admin.developer_toggle'          => 'Admin enabled or disabled developer',

        'identity.linked'                 => 'Link third-party account',
        'identity.unlinked'               => 'Unlink third-party account',
        'identity.registered'             => 'Account created via third-party sign-in',

        'account.delete'                  => 'Account deletion',
        'account.reclaim'                 => 'Reclaim unverified email',
        'account.appeal_submit'           => 'Submit account appeal',
        'account.appeal_approved'         => 'Approve account appeal',
        'account.appeal_rejected'         => 'Reject account appeal',
        'account.appeal_closed'           => 'Close ticket',
        'account.appeal_blocked'          => 'Stop accepting appeals',
        'account.appeal_unblocked'        => 'Accept appeals again',

        'recovery.submit'                 => 'Submit recovery request',
        'recovery.approved'               => 'Approve recovery request',
        'recovery.rejected'               => 'Reject recovery request',
        'recovery.link_resent'            => 'Resend recovery link',
        'recovery.ticket_used'            => 'Sign in with the recovery link',
        'recovery.completed'              => 'Finish security repair',

        'family.group_created'            => 'Create family',
        'family.group_claimed'            => 'Accept family invitation',
        'family.guardian_added'           => 'Invite parent',
        'family.guardian_invited'         => 'Child invites a parent',
        'family.child_added'              => 'Create child account',
        'family.child_left'               => 'Leave family',
        'family.child_locked'             => 'Lock child account',
        'family.child_unlocked'           => 'Unlock child account',
        'family.child_password_reset'     => 'Reset child\'s password',
        'family.child_profile_updated'    => 'Update child profile',
        'family.consent_given'            => 'Parent confirmation',
        'family.child_independent'        => 'Supervision ended (own request)',
        'family.child_independent_auto'   => 'Supervision ended (automatic at age)',
        'family.invite_expired'           => 'Family invitation expired',

        'admin.user_disable'              => 'Disable user',
        'admin.user_enable'               => 'Enable user',
        'admin.user_create'               => 'Admin created user',
        'admin.user_delete'               => 'Admin deleted user',
        'admin.password_reset'            => 'Admin reset password',
        'admin.user_mail_policy'          => 'Changed an account\'s mail delivery',
        'admin.user_2fa_policy'           => 'Changed an account\'s two-step verification',
        'admin.role_grant'                => 'Make admin',
        'admin.role_revoke'               => 'Revoke admin',
        'admin.user_groups'               => 'Change user groups',
        'admin.permission_allow'          => 'Allow a permission',
        'admin.permission_deny'           => 'Deny a permission',
        'admin.permission_reset'          => 'Reset a permission rule',
        'admin.permission_role'           => 'Apply a role to a group',
        'admin.permission_group_create'   => 'Create permission group',
        'admin.permission_group_update'   => 'Rename permission group',
        'admin.permission_group_delete'   => 'Delete permission group',

        'sudo.auth'                       => 'Sudo session opened',
        'sudo.authorize_requested'        => 'Requested Nomen Sudo Mode',
        'sudo.authorize_cancelled'        => 'Cancelled the Nomen Sudo Mode request',
        'sudo.authorize_expired'          => 'Nomen Sudo Mode request expired',
        'sudo.auth_failed'                => 'Sudo password check failed',
        'sudo.rate_limited'               => 'Sudo password tries rate limited',
        'sudo.denied'                     => 'Sudo denied',
        'sudo.run'                        => 'Ran a sudo command',
        'sudo.bootstrap'                  => 'Bootstrapped a super administrator',
        'sudo.bootstrap_skipped'          => 'No administrator available for the super administrator bootstrap',
        'sudo.logs_clear'                 => 'Cleared activity logs from sudo',
        'sudo.user_delete'                => 'Deleted an account from sudo',
        'sudo.superadmin_grant'           => 'Granted super administrator from sudo',
        'sudo.superadmin_revoke'          => 'Revoked super administrator from sudo',
    ];

    /**
     * 字段名命中即丢弃，避免明文密码/密钥/令牌落库。
     * 注意 AuthController 的 $old 回显数组里含明文 password，绝不能整体入日志。
     */
    private const SENSITIVE = [
        'password', 'password_confirm', 'current_password', 'new_password', 'confirm_password',
        'email_password', 'password_hash', 'key_hash', 'code_hash', 'secret', 'totp_secret',
        'totp_pending_secret', 'client_secret', 'token', 'access_token', 'refresh_token',
        'two_factor_code', 'login_code', 'password_reset_code', 'email_verify_token',
        'pending_email_token', 'recovery_token', 'code', 'captcha', '_csrf',
    ];

    private static function db(): PDO
    {
        return Database::getInstance();
    }

    /**
     * @param array{
     *   action: string, category: string, actor_type?: string, actor_id?: int,
     *   actor_username?: string, target_type?: string, target_id?: string|int,
     *   target_name?: string, summary?: string, changes?: array|null, skip_ip?: bool
     * } $opts actor_* 省略时取当前登录会话；skip_ip 用于服务端自己发起的请求（IP 是源站地址，记下来没有意义）
     */
    public static function record(array $opts): void
    {
        $action = (string)($opts['action'] ?? '');
        if ($action === '') {
            return;
        }

        $actorType = (string)($opts['actor_type'] ?? '');
        $actorId   = $opts['actor_id'] ?? null;
        $actorName = $opts['actor_username'] ?? null;

        if ($actorType === '') {
            $sessionUserId = Session::get('user_id');
            if ($sessionUserId) {
                // 实时判定，别信 session 里可能过期的 role 快照
                $isAdmin = Router::isAdmin();
                $actorType = $isAdmin ? 'admin' : 'user';
                $actorId   = (int)$sessionUserId;
                $actorName = $actorName ?? (string)Session::get('username', '');
            } else {
                $actorType = 'system';
            }
        }

        $targetType = (string)($opts['target_type'] ?? '');
        $targetId = $opts['target_id'] ?? null;
        $targetName = isset($opts['target_name']) ? (string)$opts['target_name'] : '';

        // 执行者 / 目标是用户却没给名字时按 id 补上，别让后台把真实用户显示成「系统」
        $needActor = in_array($actorType, ['user', 'admin'], true)
            && $actorId !== null && trim((string)$actorName) === '';
        $needTarget = $targetType === 'user' && $targetId !== null && $targetName === '';
        if ($needActor || $needTarget) {
            try {
                $lookup = self::db()->prepare('SELECT username FROM users WHERE id = :id');
                if ($needActor) {
                    $lookup->execute([':id' => (int)$actorId]);
                    $actorName = (string)($lookup->fetchColumn() ?: '');
                }
                if ($needTarget) {
                    $lookup->execute([':id' => (int)$targetId]);
                    $targetName = (string)($lookup->fetchColumn() ?: '');
                }
            } catch (\Throwable $e) {
                // 查不到就留空，日志本身不能被这次回查拖垮
            }
        }

        $changes = $opts['changes'] ?? null;
        if (is_array($changes) && !$changes) {
            $changes = null;
        }

        try {
            self::db()->prepare(
                'INSERT INTO activity_logs
                 (unid, actor_type, actor_id, actor_username, action, category, level, target_type, target_id,
                  target_name, summary, changes, ip_address, user_agent, device_name)
                 VALUES (:unid, :at, :ai, :an, :ac, :cg, :level, :tt, :ti, :tn, :sm, :ch, :ip, :ua, :dn)'
            )->execute([
                ':unid' => Unid::generate(),
                ':at' => $actorType,
                ':ai' => $actorId !== null ? (int)$actorId : null,
                ':an' => $actorName !== null ? mb_substr((string)$actorName, 0, 64, 'UTF-8') : null,
                ':ac' => mb_substr($action, 0, 64, 'UTF-8'),
                ':cg' => mb_substr((string)($opts['category'] ?? self::CAT_AUTH), 0, 32, 'UTF-8'),
                ':level' => self::levelFor($action),
                ':tt' => $targetType !== '' ? $targetType : null,
                ':ti' => $targetId !== null ? mb_substr((string)$targetId, 0, 64, 'UTF-8') : null,
                ':tn' => $targetName !== '' ? mb_substr($targetName, 0, 255, 'UTF-8') : null,
                ':sm' => isset($opts['summary']) ? mb_substr((string)$opts['summary'], 0, 255, 'UTF-8') : null,
                ':ch' => $changes !== null ? json_encode($changes, JSON_UNESCAPED_UNICODE) : null,
                ':ip' => !empty($opts['skip_ip']) ? null : (mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45, 'UTF-8') ?: null),
                ':ua' => mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500, 'UTF-8') ?: null,
                ':dn' => DeviceController::parseDeviceName($_SERVER['HTTP_USER_AGENT'] ?? ''),
            ]);
        } catch (\Throwable $e) {
            error_log('[ActivityLog] 写入失败: ' . $e->getMessage());
        }
    }

    /**
     * 动作对应的颜色。未登记的动作按 blue，失败类兜底 amber；
     * 插件可以用 activity.levels 过滤器补自己的动作。
     */
    public static function levelFor(string $action): string
    {
        $map = self::levelMap();
        if (isset($map[$action]) && isset(self::LEVELS[$map[$action]])) {
            return $map[$action];
        }

        if (preg_match('/(^|[._-])(fail|failed|error|denied)([._-]|$)/i', $action)) {
            return self::LEVEL_AMBER;
        }

        return self::LEVEL_BLUE;
    }

    /** @return array<string, string> */
    public static function levelMap(): array
    {
        static $map = null;
        if ($map === null) {
            $map = (array)Hooks::filter('activity.levels', self::ACTION_LEVELS);
        }

        return $map;
    }

    /** @return array<string, string> */
    public static function levels(): array
    {
        return self::LEVELS;
    }

    /** @return array<string, int> 各颜色在当前筛选下的条数（level 条件本身不算） */
    public static function levelCounts(array $filter): array
    {
        $filter['level'] = '';
        [$where, $params] = self::buildWhere($filter);

        $counts = array_fill_keys(array_keys(self::LEVELS), 0);
        $stmt = self::db()->prepare(
            "SELECT level, COUNT(*) AS total FROM activity_logs WHERE {$where} GROUP BY level"
        );
        $stmt->execute($params);

        foreach ($stmt->fetchAll() as $row) {
            $level = (string)($row['level'] ?? '');
            if (isset($counts[$level])) {
                $counts[$level] = (int)$row['total'];
            }
        }

        return $counts;
    }

    /**
     * 只保留真正发生变化的字段，输出 ['字段' => ['old' => .., 'new' => ..]]
     *
     * @param array $fields 允许比较的字段白名单；敏感字段名会被丢弃
     */
    public static function diff(array $old, array $new, array $fields): array
    {
        $out = [];
        foreach ($fields as $field) {
            if (in_array(strtolower($field), self::SENSITIVE, true)) {
                continue;
            }
            $before = $old[$field] ?? null;
            $after  = $new[$field] ?? null;
            if ((string)$before === (string)$after) {
                continue;
            }
            $out[$field] = ['old' => $before, 'new' => $after];
        }
        return $out;
    }

    /**
     * @param array{actor_type?:string, actor_id?:int, actor?:string, category?:string, action?:string,
     *              target?:string, keyword?:string, from?:string, to?:string, zone?:DateTimeZone} $filter
     */
    private static function buildWhere(array $filter): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filter['actor_type'])) {
            $actorType = (string)$filter['actor_type'];
            if ($actorType === 'system') {
                // 老记录把用户动作写成了 system 但带着 actor_id，筛选时按真实语义算
                $where[] = "actor_type = 'system' AND actor_id IS NULL";
            } elseif ($actorType === 'user') {
                $where[] = "(actor_type = 'user' OR (actor_type = 'system' AND actor_id IS NOT NULL))";
            } else {
                $where[] = 'actor_type = :actor_type';
                $params[':actor_type'] = $actorType;
            }
        }
        if (!empty($filter['actor_id'])) {
            $where[] = 'actor_id = :actor_id';
            $params[':actor_id'] = (int)$filter['actor_id'];
        }
        if (!empty($filter['actor'])) {
            // 执行者可以写用户名，也可以直接贴 IP
            $where[] = '(actor_username = :actor OR ip_address = :actor_ip)';
            $params[':actor'] = (string)$filter['actor'];
            $params[':actor_ip'] = (string)$filter['actor'];
        }
        if (!empty($filter['category'])) {
            $where[] = 'category = :category';
            $params[':category'] = $filter['category'];
        }
        if (!empty($filter['level']) && isset(self::LEVELS[(string)$filter['level']])) {
            $where[] = 'level = :level';
            $params[':level'] = (string)$filter['level'];
        }
        if (!empty($filter['action'])) {
            $where[] = 'action = :action';
            $params[':action'] = $filter['action'];
        }
        if (!empty($filter['hide_actions']) && is_array($filter['hide_actions'])) {
            $hidden = [];
            foreach (array_slice($filter['hide_actions'], 0, 50) as $i => $action) {
                $action = trim((string)$action);
                if ($action === '' || preg_match('/^[a-z0-9._-]{1,64}$/i', $action) !== 1) {
                    continue;
                }
                $key = ':hide' . $i;
                $hidden[] = $key;
                $params[$key] = $action;
            }
            if ($hidden !== []) {
                $where[] = 'action NOT IN (' . implode(', ', $hidden) . ')';
            }
        }
        if (!empty($filter['target'])) {
            $where[] = '(target_name LIKE :target_name OR target_id = :target_id)';
            $params[':target_name'] = '%' . $filter['target'] . '%';
            $params[':target_id'] = (string)$filter['target'];
        }
        // 夹在日期之间的是「本地一整天」，库里的 created_at 是 UTC，先按查看者的时区换算
        $zone = ($filter['zone'] ?? null) instanceof DateTimeZone ? $filter['zone'] : null;
        if (!empty($filter['from'])) {
            $where[] = 'created_at >= :from';
            $params[':from'] = Time::dayStartUtc((string)$filter['from'], $zone);
        }
        if (!empty($filter['to'])) {
            $where[] = 'created_at < :to';
            $params[':to'] = Time::dayEndUtc((string)$filter['to'], $zone);
        }
        if (!empty($filter['keyword'])) {
            $where[] = '(summary LIKE :kw OR target_name LIKE :kw2 OR actor_username LIKE :kw3'
                . ' OR action LIKE :kw4 OR category LIKE :kw5)';
            $kw = '%' . $filter['keyword'] . '%';
            $params[':kw'] = $kw;
            $params[':kw2'] = $kw;
            $params[':kw3'] = $kw;
            $params[':kw4'] = $kw;
            $params[':kw5'] = $kw;
        }

        return [implode(' AND ', $where), $params];
    }

    /**
     * @return array{items: array, total: int, page: int, pages: int}
     */
    public static function listFor(array $filter, int $page, int $perPage = 30): array
    {
        $page = max(1, $page);
        [$where, $params] = self::buildWhere($filter);

        $stmt = self::db()->prepare("SELECT COUNT(*) FROM activity_logs WHERE {$where}");
        $stmt->execute($params);
        $total = (int)$stmt->fetchColumn();

        $order = ($filter['dir'] ?? '') === 'newer'
            ? 'created_at ASC, id ASC'
            : 'created_at DESC, id DESC';

        $stmt = self::db()->prepare(
            "SELECT * FROM activity_logs WHERE {$where}
             ORDER BY {$order} LIMIT :lim OFFSET :off"
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':off', ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page'  => $page,
            'pages' => max(1, (int)ceil($total / $perPage)),
        ];
    }

    /**
     * 导出用：按筛选条件一次取出，不分页。
     *
     * @return array<int, array>
     */
    public static function allFor(array $filter, int $limit = 50000): array
    {
        [$where, $params] = self::buildWhere($filter);

        $order = ($filter['dir'] ?? '') === 'newer'
            ? 'created_at ASC, id ASC'
            : 'created_at DESC, id DESC';

        $stmt = self::db()->prepare(
            "SELECT * FROM activity_logs WHERE {$where} ORDER BY {$order} LIMIT :lim"
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public static function findByUnid(string $unid): ?array
    {
        $stmt = self::db()->prepare('SELECT * FROM activity_logs WHERE unid = :unid LIMIT 1');
        $stmt->execute([':unid' => $unid]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * 某个用户最近的日志。$excludeLevels 用于用户可见的视图滤掉噪音档。
     */
    public static function recentFor(int $userId, int $limit = 10, array $excludeLevels = []): array
    {
        $sql = 'SELECT * FROM activity_logs WHERE actor_id = :u';
        $levels = array_values(array_unique(array_map('strval', $excludeLevels)));
        $placeholders = [];
        foreach ($levels as $i => $level) {
            $placeholders[] = ':l' . $i;
        }
        if ($placeholders) {
            $sql .= ' AND level NOT IN (' . implode(', ', $placeholders) . ')';
        }
        $sql .= ' ORDER BY created_at DESC, id DESC LIMIT :lim';

        $stmt = self::db()->prepare($sql);
        $stmt->bindValue(':u', $userId, PDO::PARAM_INT);
        foreach ($levels as $i => $level) {
            $stmt->bindValue(':l' . $i, $level, PDO::PARAM_STR);
        }
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * 某个时间点之后，该用户是否出现过指定动作之一（恢复流程用来判定「已重置凭据」）
     */
    public static function hasActionSince(int $userId, array $actions, int $sinceTimestamp): bool
    {
        if (!$actions) {
            return false;
        }
        $placeholders = [];
        $params = [':u' => $userId, ':since' => date('Y-m-d H:i:s', $sinceTimestamp)];
        foreach (array_values($actions) as $i => $action) {
            $key = ':a' . $i;
            $placeholders[] = $key;
            $params[$key] = $action;
        }

        $stmt = self::db()->prepare(
            'SELECT 1 FROM activity_logs
             WHERE actor_id = :u AND actor_type IN (\'user\', \'admin\') AND created_at >= :since
               AND action IN (' . implode(', ', $placeholders) . ')
             LIMIT 1'
        );
        $stmt->execute($params);
        return (bool)$stmt->fetch();
    }

    /** 删掉某天（UTC）之前的日志，返回删除行数。 */
    public static function purgeBefore(string $beforeUtc): int
    {
        $stmt = self::db()->prepare('DELETE FROM activity_logs WHERE created_at < :at');
        $stmt->execute([':at' => $beforeUtc . ' 00:00:00']);

        return $stmt->rowCount();
    }

    /** 清空全部日志，返回删除行数。 */
    public static function purgeAll(): int
    {
        $count = (int)self::db()->query('SELECT COUNT(*) FROM activity_logs')->fetchColumn();
        self::db()->exec('DELETE FROM activity_logs');

        return $count;
    }

    /** 按 UNID 删一条日志。 */
    public static function deleteByUnid(string $unid): bool
    {
        $stmt = self::db()->prepare('DELETE FROM activity_logs WHERE unid = :unid');
        $stmt->execute([':unid' => $unid]);

        return $stmt->rowCount() > 0;
    }

    public static function actionLabel(string $action): string
    {
        return self::ACTIONS[$action] ?? $action;
    }

    public static function categoryLabel(string $category): string
    {
        return self::CATEGORIES[$category] ?? $category;
    }

    public static function iconFor(string $category): string
    {
        return self::CATEGORY_ICONS[$category] ?? 'info';
    }

    public static function actorLabel(array $row): string
    {
        return match ($row['actor_type'] ?? '') {
            'admin'  => 'Administrator',
            'system' => 'System',
            default  => 'User',
        };
    }
}
