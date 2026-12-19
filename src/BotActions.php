<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src;

use Nomen\Controllers\DashboardController;

/**
 * 本站 BotKey 能执行的动作。核心只带一组示范：
 * 授权应用（读 / 撤销）和开放平台 App（读 / 建 / 改 / 删）。
 *
 * 插件用 BotActions::register() 挂自己的动作；真正的生态操作在资源站，
 * 不在这里。
 */
final class BotActions
{
    /** @var array<string, array{scope:string,risk:string,handler:callable,summary:?callable,approval:string|callable|null}> */
    private static array $actions = [];
    private static bool $booted = false;
    /** @var array<string, true> 已经报过「scope 不存在」的动作，避免每次请求刷日志 */
    private static array $scopeWarned = [];

    /**
     * $approval：null 按风险走（读直接执行，写要审批）；'always' / 'never' 强制；
     * 也可以传 callable($key, $input): bool 按请求决定。最终还会过 bot.action.approval 过滤器。
     *
     * @param string|callable|null $approval
     */
    public static function register(
        string $id,
        string $scope,
        string $risk,
        callable $handler,
        ?callable $summary = null,
        string|callable|null $approval = null
    ): void {
        if (!in_array($risk, ['read', 'write', 'destructive'], true)) {
            $risk = 'write';
        }
        if ($approval !== null && !is_callable($approval) && !in_array($approval, ['always', 'never'], true)) {
            error_log('[BotActions] ' . $id . ' 的 approval 只能是 always / never / 回调，已按默认处理');
            $approval = null;
        }

        self::$actions[$id] = [
            'scope' => $scope,
            'risk' => $risk,
            'handler' => $handler,
            'summary' => $summary,
            'approval' => $approval,
        ];
    }

    public static function all(): array
    {
        self::boot();

        $actions = (array)Hooks::filter('bot.action', self::$actions);

        // scope 必须在「本站」目录里，否则调用时 hasScope 永远 false，插件只会看到「未知动作」
        foreach ($actions as $id => $action) {
            $scope = (string)($action['scope'] ?? '');
            if (BotScopes::scope(BotScopes::LOCAL, $scope) !== null) {
                continue;
            }

            $key = (string)$id . ':' . $scope;
            if (!isset(self::$scopeWarned[$key])) {
                self::$scopeWarned[$key] = true;
                error_log('[BotActions] 动作 ' . $id . ' 的 scope 不在本站目录里：' . $scope);
            }

            unset($actions[$id]);
        }

        return $actions;
    }

    public static function find(string $id): ?array
    {
        return self::all()[$id] ?? null;
    }

    private static function boot(): void
    {
        if (self::$booted) {
            return;
        }
        self::$booted = true;

        self::register(
            'authorizations.list',
            'site.authorizations.read',
            'read',
            static function (array $key): array {
                $rows = DashboardController::authorizationListFor((int)$key['user_id']);
                $out = [];
                foreach ($rows as $row) {
                    $out[] = [
                        'client_id' => (string)$row['client_id'],
                        'name' => (string)($row['client_name'] ?? ''),
                        'scopes' => (string)($row['scopes'] ?? ''),
                        'updated_at' => (string)($row['updated_at'] ?? ''),
                    ];
                }
                return ['authorizations' => $out];
            }
        );

        self::register(
            'authorizations.revoke',
            'site.authorizations.revoke',
            'write',
            static function (array $key, array $input): array {
                $clientId = trim((string)($input['client_id'] ?? ''));
                if ($clientId === '') {
                    throw new \InvalidArgumentException('缺少 client_id');
                }

                $db = Database::getInstance();
                $stmt = $db->prepare('SELECT name FROM oauth_clients WHERE client_id = :c LIMIT 1');
                $stmt->execute([':c' => $clientId]);
                $name = (string)($stmt->fetchColumn() ?: '');
                if ($name === '') {
                    throw new \InvalidArgumentException('应用不存在');
                }

                $stmt = $db->prepare('SELECT COUNT(*) FROM user_authorizations WHERE user_id = :u AND client_id = :c');
                $stmt->execute([':u' => (int)$key['user_id'], ':c' => $clientId]);
                if ((int)$stmt->fetchColumn() === 0) {
                    throw new \InvalidArgumentException('这个应用没有授权给当前账号');
                }

                $db->prepare('DELETE FROM user_authorizations WHERE user_id = :u AND client_id = :c')
                    ->execute([':u' => (int)$key['user_id'], ':c' => $clientId]);
                $db->prepare('UPDATE oauth_access_tokens SET revoked = 1 WHERE user_id = :u AND client_id = :c')
                    ->execute([':u' => (int)$key['user_id'], ':c' => $clientId]);
                $db->prepare('UPDATE oauth_refresh_tokens SET revoked = 1 WHERE user_id = :u AND client_id = :c')
                    ->execute([':u' => (int)$key['user_id'], ':c' => $clientId]);

                ActivityLog::record([
                    'action' => 'oauth.revoke',
                    'category' => ActivityLog::CAT_OAUTH,
                    'target_type' => 'oauth_client',
                    'target_id' => $clientId,
                    'target_name' => $name,
                    'summary' => '通过 BotKey 撤销应用「' . $name . '」的授权',
                ]);

                return ['client_id' => $clientId, 'name' => $name, 'revoked' => true];
            },
            static function (array $key, array $input): array {
                $clientId = trim((string)($input['client_id'] ?? ''));
                $db = Database::getInstance();
                $stmt = $db->prepare('SELECT name FROM oauth_clients WHERE client_id = :c LIMIT 1');
                $stmt->execute([':c' => $clientId]);

                return [
                    'action' => 'Revoke app access',
                    'client_id' => $clientId,
                    'client_name' => (string)($stmt->fetchColumn() ?: ''),
                ];
            }
        );

        self::register(
            'apps.list',
            'site.apps.read',
            'read',
            static function (array $key): array {
                $developerId = self::developerId((int)$key['user_id']);
                if ($developerId === null) {
                    return ['developer' => false, 'apps' => []];
                }
                $apps = [];
                foreach (OAuthClients::all($developerId) as $app) {
                    $apps[] = self::appRow($app, (string)$key['key_uid']);
                }
                return ['developer' => true, 'apps' => $apps];
            }
        );

        self::register(
            'apps.create',
            'site.apps.write',
            'write',
            static function (array $key, array $input): array {
                $developerId = self::requireDeveloper((int)$key['user_id']);
                // 记下是哪把 key 建的：「由此 BotKey 创建的内容」这条权限靠它认领
                $created = OAuthClients::create(self::appInput($input), (int)$key['user_id'], $developerId, null, (string)$key['key_uid']);

                ActivityLog::record([
                    'action' => 'developer.app_create',
                    'category' => ActivityLog::CAT_DEV,
                    'target_type' => 'oauth_client',
                    'target_id' => $created['client_id'],
                    'target_name' => $created['name'],
                    'summary' => '通过 BotKey 创建开放平台应用「' . $created['name'] . '」',
                ]);

                return $created;
            },
            static function (array $key, array $input): array {
                return [
                    'action' => 'Create developer app',
                    'name' => (string)($input['name'] ?? ''),
                    'redirect_uris' => self::urisText($input),
                ];
            }
        );

        self::register(
            'apps.update',
            'site.apps.write',
            'write',
            static function (array $key, array $input): array {
                $developerId = self::requireDeveloper((int)$key['user_id']);
                $clientId = trim((string)($input['client_id'] ?? ''));
                if (!OAuthClients::findForDeveloper($clientId, $developerId)) {
                    throw new \InvalidArgumentException('应用不存在或不属于当前账号');
                }
                OAuthClients::update($clientId, self::appInput($input));

                ActivityLog::record([
                    'action' => 'developer.app_update',
                    'category' => ActivityLog::CAT_DEV,
                    'target_type' => 'oauth_client',
                    'target_id' => $clientId,
                    'target_name' => (string)($input['name'] ?? ''),
                    'summary' => '通过 BotKey 修改开放平台应用',
                ]);

                return ['client_id' => $clientId, 'updated' => true];
            },
            static function (array $key, array $input): array {
                return [
                    'action' => 'Update developer app',
                    'client_id' => (string)($input['client_id'] ?? ''),
                    'name' => (string)($input['name'] ?? ''),
                ];
            }
        );

        self::register(
            'apps.delete',
            'site.apps.write',
            'destructive',
            static function (array $key, array $input): array {
                $developerId = self::requireDeveloper((int)$key['user_id']);
                $clientId = trim((string)($input['client_id'] ?? ''));
                $app = OAuthClients::findForDeveloper($clientId, $developerId);
                if (!$app) {
                    throw new \InvalidArgumentException('应用不存在或不属于当前账号');
                }
                OAuthClients::delete($clientId);

                ActivityLog::record([
                    'action' => 'developer.app_delete',
                    'category' => ActivityLog::CAT_DEV,
                    'target_type' => 'oauth_client',
                    'target_id' => $clientId,
                    'target_name' => (string)$app['name'],
                    'summary' => '通过 BotKey 删除开放平台应用「' . $app['name'] . '」',
                ]);

                return ['client_id' => $clientId, 'deleted' => true];
            },
            static function (array $key, array $input): array {
                $developerId = self::developerId((int)$key['user_id']);
                $clientId = trim((string)($input['client_id'] ?? ''));
                $app = $developerId !== null ? OAuthClients::findForDeveloper($clientId, $developerId) : null;

                return [
                    'action' => 'Delete developer app',
                    'client_id' => $clientId,
                    'name' => (string)($app['name'] ?? ''),
                ];
            }
        );
    }

    /**
     * 处理一次 BotKey 调用。读操作直接执行；写操作生成审批事件。
     *
     * @return array{status:string, result?:array, approval?:array}
     */
    public static function handle(array $key, string $actionId, array $input, string $ip, string $userAgent): array
    {
        self::boot();

        if (!in_array(BotScopes::LOCAL, BotKeys::audiencesOf($key), true)) {
            throw new \InvalidArgumentException('本站动作只接受 local 密钥');
        }

        $action = self::find($actionId);
        if ($action === null) {
            throw new \InvalidArgumentException('未知的动作');
        }
        if (!BotKeys::hasScope($key, $action['scope'], BotScopes::LOCAL)) {
            throw new \InvalidArgumentException('密钥缺少 scope: ' . $action['scope']);
        }

        if (!self::needsApproval($action, $key, $input)) {
            try {
                $result = ($action['handler'])($key, $input);
            } catch (\Throwable $e) {
                BotEvents::record([
                    'key_id' => (int)$key['id'],
                    'key_uid' => (string)$key['key_uid'],
                    'user_id' => (int)$key['user_id'],
                    'audience' => BotScopes::LOCAL,
                    'scope' => $action['scope'],
                    'action' => $actionId,
                    'status' => 'failed',
                    'detail' => ['error' => $e->getMessage()],
                    'ip' => $ip,
                    'user_agent' => $userAgent,
                ]);
                throw $e;
            }

            $result = is_array($result) ? $result : [];
            BotEvents::record([
                'key_id' => (int)$key['id'],
                'key_uid' => (string)$key['key_uid'],
                'user_id' => (int)$key['user_id'],
                'audience' => BotScopes::LOCAL,
                'scope' => $action['scope'],
                'action' => $actionId,
                'status' => $action['risk'] === 'read' ? 'ok' : 'executed',
                'detail' => $result,
                'ip' => $ip,
                'user_agent' => $userAgent,
            ]);

            return ['status' => 'ok', 'result' => $result];
        }

        $summary = $action['summary'] !== null
            ? (array)($action['summary'])($key, $input)
            : ['action' => $actionId];

        // 审批行和事件都按这次动作真正作用到的平台记，不是密钥的主平台
        $actingKey = $key;
        $actingKey['audience'] = BotScopes::LOCAL;

        $approval = BotApprovals::create(
            $actingKey,
            $action['scope'],
            $actionId,
            $summary,
            $input,
            $ip,
            $userAgent
        );

        if (($approval['status'] ?? '') === 'pending') {
            return ['status' => 'approval_required', 'approval' => BotApprovals::publicRow($approval)];
        }

        // 上次批准后执行到一半进程挂了：这里补执行一次，别让操作永远卡在 approved
        if (($approval['status'] ?? '') === 'approved') {
            $executed = self::executeApproved($approval);
            return $executed['ok']
                ? ['status' => 'ok', 'result' => $executed['result']]
                : ['status' => 'failed', 'result' => ['error' => $executed['error'] ?? '']];
        }

        // 同一份输入已经批过 / 执行过：直接把结果还给调用方，不重复执行
        return [
            'status' => (string)($approval['status'] ?? 'unknown'),
            'approval' => BotApprovals::publicRow($approval),
        ];
    }

    /**
     * 这次调用要不要走审批：动作自己的策略优先，最后统一过 bot.action.approval。
     * 过滤器拿到的是布尔值，可以放行也可以加严；返回非布尔值按原值处理。
     */
    private static function needsApproval(array $action, array $key, array $input): bool
    {
        // 完全访问：默认不再逐次审批；插件仍可用 bot.action.approval 强制加严
        if (!empty($key['full_access'])) {
            return (bool)Hooks::filter('bot.action.approval', false, $action, $key, $input);
        }

        $policy = $action['approval'] ?? null;

        if (is_callable($policy)) {
            $needs = (bool)$policy($key, $input);
        } elseif ($policy === 'never') {
            $needs = false;
        } elseif ($policy === 'always') {
            $needs = true;
        } else {
            $needs = ($action['risk'] ?? 'write') !== 'read';
        }

        return (bool)Hooks::filter('bot.action.approval', $needs, $action, $key, $input);
    }

    /** 用户在本站批准之后由控制器调用；执行的是库里存的那份输入 */
    public static function executeApproved(array $approval): array
    {
        self::boot();

        $action = self::find((string)$approval['action']);
        if ($action === null) {
            $message = '动作已经不存在';
            BotApprovals::markFailed((int)$approval['id'], $message);
            return ['ok' => false, 'error' => $message];
        }

        $key = BotKeys::findByUid((string)$approval['key_uid']);
        if (!$key) {
            $message = '密钥已经不存在';
            BotApprovals::markFailed((int)$approval['id'], $message);
            return ['ok' => false, 'error' => $message];
        }

        if (BotKeys::status($key) !== BotKeys::STATUS_ACTIVE) {
            $message = '密钥已吊销或已过期';
            BotApprovals::markFailed((int)$approval['id'], $message);
            return ['ok' => false, 'error' => $message];
        }

        $userStmt = BotKeys::db()->prepare('SELECT status FROM users WHERE id = :id LIMIT 1');
        $userStmt->execute([':id' => (int)$key['user_id']]);
        if ((int)$userStmt->fetchColumn() !== 1) {
            $message = '密钥所属账号已停用';
            BotApprovals::markFailed((int)$approval['id'], $message);
            return ['ok' => false, 'error' => $message];
        }

        $scope = trim((string)($approval['scope'] ?? ''));
        if ($scope === '') {
            $scope = (string)($action['scope'] ?? '');
        }
        if ($scope !== '' && !BotKeys::hasScope($key, $scope, BotScopes::LOCAL)) {
            $message = '密钥已没有执行该动作的权限';
            BotApprovals::markFailed((int)$approval['id'], $message);
            return ['ok' => false, 'error' => $message];
        }

        $input = json_decode((string)$approval['payload'], true);
        $input = is_array($input) ? $input : [];

        // 事件按审批时记下的平台写；老审批没有这一列就按本站算
        $key['audience'] = (string)(($approval['audience'] ?? '') ?: BotScopes::LOCAL);

        try {
            $result = ($action['handler'])($key, $input);
            $result = is_array($result) ? $result : [];
            BotApprovals::markExecuted((int)$approval['id'], $result);
            BotEvents::record([
                'key_id' => (int)$key['id'],
                'key_uid' => (string)$key['key_uid'],
                'user_id' => (int)$key['user_id'],
                'audience' => (string)$key['audience'],
                'scope' => (string)$approval['scope'],
                'action' => (string)$approval['action'],
                'status' => 'executed',
                'detail' => $result,
                'ip' => (string)($approval['ip'] ?? ''),
                'user_agent' => (string)($approval['user_agent'] ?? ''),
            ]);

            return ['ok' => true, 'result' => $result];
        } catch (\Throwable $e) {
            BotApprovals::markFailed((int)$approval['id'], $e->getMessage());
            BotEvents::record([
                'key_id' => (int)$key['id'],
                'key_uid' => (string)$key['key_uid'],
                'user_id' => (int)$key['user_id'],
                'audience' => (string)$key['audience'],
                'scope' => (string)$approval['scope'],
                'action' => (string)$approval['action'],
                'status' => 'failed',
                'detail' => ['error' => $e->getMessage()],
                'ip' => (string)($approval['ip'] ?? ''),
            ]);

            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    private static function developerId(int $userId): ?int
    {
        $stmt = Database::getInstance()->prepare(
            'SELECT id FROM developers WHERE user_id = :u AND status = 1 LIMIT 1'
        );
        $stmt->execute([':u' => $userId]);
        $id = $stmt->fetchColumn();

        return $id !== false ? (int)$id : null;
    }

    private static function requireDeveloper(int $userId): int
    {
        $id = self::developerId($userId);
        if ($id === null) {
            throw new \InvalidArgumentException('当前账号还没有开放平台开发者身份');
        }

        return $id;
    }

    private static function appInput(array $input): array
    {
        $uris = $input['redirect_uris'] ?? '';
        if (is_array($uris)) {
            $uris = implode("\n", array_map('strval', $uris));
        }

        return [
            'name' => (string)($input['name'] ?? ''),
            'description' => (string)($input['description'] ?? ''),
            'homepage' => (string)($input['homepage'] ?? $input['homepage_url'] ?? ''),
            'redirect_uris' => (string)$uris,
            'scopes' => is_array($input['scopes'] ?? null) ? $input['scopes'] : [],
            'client_type' => (string)($input['client_type'] ?? 'confidential'),
            'pkce_required' => !empty($input['pkce_required']),
        ];
    }

    private static function urisText(array $input): string
    {
        $uris = $input['redirect_uris'] ?? '';

        return is_array($uris) ? implode("\n", array_map('strval', $uris)) : (string)$uris;
    }

    private static function appRow(array $app, string $keyUid = ''): array
    {
        return [
            'client_id' => (string)$app['client_id'],
            'name' => (string)$app['name'],
            'description' => (string)($app['description'] ?? ''),
            'homepage_url' => (string)($app['homepage_url'] ?? ''),
            'scopes' => (string)($app['scopes'] ?? ''),
            'status' => (int)($app['status'] ?? 0),
            // 这把 key 自己建的：Space 那类资源站据此判断「自己的东西自己能改」
            'owned_by_key' => $keyUid !== '' && (string)($app['created_by_bot_key'] ?? '') === $keyUid,
            'created_at' => (string)($app['created_at'] ?? ''),
        ];
    }
}
