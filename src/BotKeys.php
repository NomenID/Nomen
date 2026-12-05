<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src;

use PDO;

/**
 * BotKey 的签发、解析、编辑、吊销与删除。
 *
 * 原始密钥只在 create() 的返回值里出现一次；库里只存 SHA-256 哈希。
 * 这是一种生态资源凭证，不参与 OAuth 令牌校验，也不能调用本站账号接口。
 *
 * 数据库里 scopes 存的是「平台 → scope 列表」的映射，resources 同样按平台分组。
 * 老数据（一个 audience + 一个 scope 数组）读的时候自动折成新结构，不用回填。
 */
final class BotKeys
{
    public const PREFIX = 'clbk_';
    public const TOKEN_PATTERN = '/^clbk_[A-Za-z0-9_-]{43}$/D';

    /** 「永不过期」用哨兵值表示：expires_at 是 NOT NULL，老库改可空要重建表，不值得 */
    public const NEVER = '9999-12-31 23:59:59';

    public const STATUS_ACTIVE = 'active';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_REVOKED = 'revoked';

    public static function db(): PDO
    {
        return Database::getInstance();
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * @return array{token:string,key:array}
     * @throws \InvalidArgumentException
     */
    public static function create(array $user, array $input, ?string $clientId = null): array
    {
        $platforms = self::inputPlatforms($input, $clientId);

        $name = trim((string)($input['name'] ?? ''));
        if ($name === '') {
            $name = 'Bot key';
        }
        if (mb_strlen($name, 'UTF-8') > 80) {
            throw new \InvalidArgumentException('名称不能超过 80 个字符');
        }

        $expires = self::expiryFromInput($input);
        $fullAccess = self::boolInput($input['full_access'] ?? false);

        // 创建前给插件一次接管机会：改名字、收紧平台 / scope / 有效期，或者直接抛异常拒绝
        $plan = Hooks::filter('bot.key.create', [
            'name'        => $name,
            'platforms'   => $platforms,
            'expires_at'  => $expires,
            'full_access' => $fullAccess,
        ], $user, $clientId);
        $plan = self::normalizeCreatePlan($plan, $clientId);

        $name = (string)$plan['name'];
        $platforms = (array)$plan['platforms'];
        $expires = (string)$plan['expires_at'];
        $fullAccess = (bool)$plan['full_access'];

        $scopesMap = [];
        $resourcesMap = [];
        foreach ($platforms as $audience => $cfg) {
            // own 始终带上：签发人不用勾，也去不掉
            $scopesMap[$audience] = array_values(array_unique(array_merge($cfg['scopes'], [BotScopes::OWN])));
            if ($cfg['resources'] !== []) {
                $resourcesMap[$audience] = $cfg['resources'];
            }
        }

        $audience = (string)array_key_first($scopesMap);
        $token = self::PREFIX . rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $now = date('Y-m-d H:i:s');

        $stmt = self::db()->prepare(
            'INSERT INTO bot_keys
             (key_uid, token_hash, token_prefix, user_id, name, audience, scopes, resources,
              full_access, created_by_client_id, expires_at, created_at, updated_at)
             VALUES (:uid, :hash, :prefix, :user, :name, :audience, :scopes, :resources,
                     :full_access, :client, :expires, :created, :updated)'
        );
        $stmt->execute([
            ':uid' => Unid::generate(),
            ':hash' => self::hash($token),
            ':prefix' => substr($token, 0, 12),
            ':user' => (int)$user['id'],
            ':name' => $name,
            ':audience' => $audience,
            ':scopes' => BotScopes::json($scopesMap),
            ':resources' => $resourcesMap === [] ? null : BotScopes::json($resourcesMap),
            ':full_access' => $fullAccess ? 1 : 0,
            ':client' => $clientId,
            ':expires' => $expires,
            ':created' => $now,
            ':updated' => $now,
        ]);
        $id = (int)self::db()->lastInsertId();
        $row = self::findById($id);

        ActivityLog::record([
            'action' => 'botkey.create',
            'category' => ActivityLog::CAT_BOTKEY,
            'actor_type' => 'user',
            'actor_id' => (int)$user['id'],
            'actor_username' => (string)($user['username'] ?? ''),
            'target_type' => 'bot_key',
            'target_id' => (string)$row['key_uid'],
            'target_name' => $name,
            'summary' => '创建 BotKey「' . $name . '」' . ($fullAccess ? '（完全访问）' : ''),
        ]);

        Hooks::run('bot.key.created', [$row, $user]);

        return ['token' => $token, 'key' => self::publicRow($row)];
    }

    /**
     * 编辑一把还能用的密钥：名称、平台、权限、资源白名单、完全访问。
     * 有效期是签发时的承诺，这里不接受；已吊销 / 已过期的只能改名字。
     *
     * @return array 更新后的 publicRow
     * @throws \InvalidArgumentException
     */
    public static function update(int $userId, string $uid, array $input): array
    {
        $key = self::findForUser($userId, $uid);
        if ($key === null) {
            throw new \InvalidArgumentException('密钥不存在');
        }

        $before = self::publicRow($key);
        $patch = [];
        $changes = [];

        if (array_key_exists('name', $input)) {
            $name = trim((string)$input['name']);
            if ($name === '') {
                throw new \InvalidArgumentException('名称不能为空');
            }
            if (mb_strlen($name, 'UTF-8') > 80) {
                throw new \InvalidArgumentException('名称不能超过 80 个字符');
            }
            if ($name !== (string)$key['name']) {
                $patch['name'] = $name;
                $changes[] = '名称';
            }
        }

        if (array_key_exists('full_access', $input)) {
            if (self::status($key) !== self::STATUS_ACTIVE) {
                throw new \InvalidArgumentException('已经吊销或过期的密钥只能改名字');
            }

            $fullAccess = self::boolInput($input['full_access']);
            if ($fullAccess !== !empty($key['full_access'])) {
                $patch['full_access'] = $fullAccess ? 1 : 0;
                $changes[] = '完全访问';
            }
        }

        $wantsScopes = isset($input['platforms']) || isset($input['scopes']) || isset($input['audience']);
        if ($wantsScopes) {
            if (self::status($key) !== self::STATUS_ACTIVE) {
                throw new \InvalidArgumentException('已经吊销或过期的密钥只能改名字');
            }

            $platforms = self::inputPlatforms($input, ($key['created_by_client_id'] ?? '') !== '' ? (string)$key['created_by_client_id'] : null);

            $scopesMap = [];
            $resourcesMap = [];
            foreach ($platforms as $audience => $cfg) {
                $scopesMap[$audience] = array_values(array_unique(array_merge($cfg['scopes'], [BotScopes::OWN])));
                if ($cfg['resources'] !== []) {
                    $resourcesMap[$audience] = $cfg['resources'];
                }
            }

            $patch['audience'] = (string)array_key_first($scopesMap);
            $patch['scopes'] = BotScopes::json($scopesMap);
            $patch['resources'] = $resourcesMap === [] ? null : BotScopes::json($resourcesMap);
            $changes[] = '权限';
        }

        if ($patch === []) {
            return $before;
        }

        $patch['updated_at'] = date('Y-m-d H:i:s');
        $sets = [];
        $params = [':id' => (int)$key['id']];
        foreach ($patch as $column => $value) {
            $sets[] = $column . ' = :' . $column;
            $params[':' . $column] = $value;
        }
        self::db()->prepare('UPDATE bot_keys SET ' . implode(', ', $sets) . ' WHERE id = :id')->execute($params);

        $after = self::findById((int)$key['id']);

        ActivityLog::record([
            'action' => 'botkey.update',
            'category' => ActivityLog::CAT_BOTKEY,
            'actor_type' => 'user',
            'actor_id' => $userId,
            'target_type' => 'bot_key',
            'target_id' => $uid,
            'target_name' => (string)$after['name'],
            'summary' => '修改 BotKey「' . $after['name'] . '」的' . implode('、', $changes),
        ]);

        Hooks::run('bot.key.updated', [$after, $before, $userId]);

        return self::publicRow($after);
    }

    /** 用原始密钥找到有效行；无效 / 过期 / 已吊销 / 用户停用都返回 null */
    public static function resolve(string $token, ?string $audience = null): ?array
    {
        if (!preg_match(self::TOKEN_PATTERN, $token)) {
            return null;
        }

        $stmt = self::db()->prepare(
            'SELECT k.*, u.username, u.display_name, u.status AS user_status
             FROM bot_keys k JOIN users u ON u.id = k.user_id
             WHERE k.token_hash = :hash LIMIT 1'
        );
        $stmt->execute([':hash' => self::hash($token)]);
        $row = $stmt->fetch();

        if (!$row || !empty($row['revoked_at']) || (int)($row['user_status'] ?? 0) !== 1) {
            return null;
        }
        if (self::isExpired($row)) {
            return null;
        }
        if ($audience !== null && !in_array($audience, self::audiencesOf($row), true)) {
            return null;
        }

        // last_used_at 每分钟最多写一次，避免每个请求都打一行 UPDATE
        $last = (int)strtotime((string)($row['last_used_at'] ?? ''));
        if ($last < time() - 60) {
            $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
            self::db()->prepare(
                'UPDATE bot_keys SET last_used_at = :now, last_ip = :ip WHERE id = :id'
            )->execute([
                ':now' => date('Y-m-d H:i:s'),
                ':ip' => mb_substr($ip, 0, 45),
                ':id' => (int)$row['id'],
            ]);
            $row['last_used_at'] = date('Y-m-d H:i:s');
            $row['last_ip'] = $ip;
        }

        return $row;
    }

    public static function publicRow(array $row): array
    {
        $scopesByAudience = self::scopesByAudience($row);

        return [
            'uid' => (string)$row['key_uid'],
            'name' => (string)$row['name'],
            // audience 是主平台（第一个选中的），多平台时用 audiences
            'audience' => (string)$row['audience'],
            'audiences' => array_keys($scopesByAudience),
            'scopes' => self::scopesOf($row),
            'scopes_by_audience' => $scopesByAudience,
            'resources' => self::resourcesOf($row),
            'resources_by_audience' => BotScopes::resourcesByAudience($row),
            'full_access' => !empty($row['full_access']),
            'prefix' => (string)$row['token_prefix'],
            'expires_at' => self::neverExpires($row) ? null : (string)$row['expires_at'],
            'never_expires' => self::neverExpires($row),
            'status' => self::status($row),
            'revoked_at' => $row['revoked_at'] ?? null,
            'revoked_reason' => $row['revoked_reason'] ?? null,
            'audience_limit' => self::audienceLimit($row),
            'last_used_at' => $row['last_used_at'] ?? null,
            'last_ip' => $row['last_ip'] ?? null,
            'created_at' => (string)$row['created_at'],
        ];
    }

    /**
     * @return array<string, array<int,string>> 平台 => scope 列表
     */
    public static function scopesByAudience(array $row): array
    {
        $raw = json_decode((string)($row['scopes'] ?? ''), true);
        if (!is_array($raw)) {
            return [];
        }

        // 老行：["scope.a", "scope.b"]，平台记在 audience 列上
        if (array_is_list($raw)) {
            $audience = (string)($row['audience'] ?? '');
            if ($audience === '') {
                return [];
            }

            return [$audience => array_values(array_filter($raw, 'is_string'))];
        }

        $out = [];
        foreach ($raw as $audience => $scopes) {
            if (!is_array($scopes)) {
                continue;
            }
            $out[(string)$audience] = array_values(array_unique(array_filter($scopes, 'is_string')));
        }

        return $out;
    }

    /** @return array<int,string> 不传平台就返回全部（去重） */
    public static function scopesOf(array $row, ?string $audience = null): array
    {
        $map = self::scopesByAudience($row);
        if ($audience !== null) {
            return $map[$audience] ?? [];
        }

        $all = [];
        foreach ($map as $scopes) {
            $all = array_merge($all, $scopes);
        }

        return array_values(array_unique($all));
    }

    /** @return array<int,string> */
    public static function audiencesOf(array $row): array
    {
        $audiences = array_keys(self::scopesByAudience($row));
        if ($audiences !== []) {
            return $audiences;
        }

        $audience = (string)($row['audience'] ?? '');

        return $audience !== '' ? [$audience] : [];
    }

    public static function hasScope(array $row, string $scope, ?string $audience = null): bool
    {
        return in_array($scope, self::scopesOf($row, $audience), true);
    }

    /** resources 的合并视图；按平台取用 BotScopes::resourcesFor() */
    public static function resourcesOf(array $row): array
    {
        $map = BotScopes::resourcesByAudience($row);
        if (count($map) === 1) {
            return (array)reset($map);
        }

        return $map;
    }

    /** 用 OAuth 客户端签的密钥只能留在那个平台，编辑时也按这个限制 */
    public static function audienceLimit(array $row): ?array
    {
        $clientId = (string)($row['created_by_client_id'] ?? '');
        if ($clientId === '') {
            return null;
        }

        $mapping = BotScopes::clientAudience($clientId);

        return $mapping !== null ? [$mapping['audience']] : [];
    }

    public static function status(array $row): string
    {
        if (!empty($row['revoked_at'])) {
            return ($row['revoked_reason'] ?? '') === 'expired'
                ? self::STATUS_EXPIRED
                : self::STATUS_REVOKED;
        }

        return self::isExpired($row) ? self::STATUS_EXPIRED : self::STATUS_ACTIVE;
    }

    public static function isExpired(array $row): bool
    {
        return !self::neverExpires($row) && strtotime((string)$row['expires_at']) <= time();
    }

    public static function neverExpires(array $row): bool
    {
        return strtotime((string)$row['expires_at']) >= strtotime(self::NEVER);
    }

    /** @return array<int,array> */
    public static function listForUser(int $userId): array
    {
        $stmt = self::db()->prepare(
            'SELECT * FROM bot_keys WHERE user_id = :u ORDER BY created_at DESC, id DESC'
        );
        $stmt->execute([':u' => $userId]);

        return $stmt->fetchAll();
    }

    public static function findForUser(int $userId, string $uid): ?array
    {
        $stmt = self::db()->prepare(
            'SELECT * FROM bot_keys WHERE user_id = :u AND key_uid = :uid LIMIT 1'
        );
        $stmt->execute([':u' => $userId, ':uid' => $uid]);

        return $stmt->fetch() ?: null;
    }

    public static function findByUid(string $uid): ?array
    {
        $stmt = self::db()->prepare('SELECT * FROM bot_keys WHERE key_uid = :uid LIMIT 1');
        $stmt->execute([':uid' => $uid]);

        return $stmt->fetch() ?: null;
    }

    private static function findById(int $id): array
    {
        $stmt = self::db()->prepare('SELECT * FROM bot_keys WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);

        return $stmt->fetch() ?: [];
    }

    public static function revoke(int $userId, string $uid): bool
    {
        $key = self::findForUser($userId, $uid);
        if (!$key || !empty($key['revoked_at'])) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        self::db()->prepare(
            'UPDATE bot_keys SET revoked_at = :revoked_at, revoked_reason = :reason, updated_at = :updated_at WHERE id = :id'
        )->execute([':revoked_at' => $now, ':reason' => 'manual', ':updated_at' => $now, ':id' => (int)$key['id']]);

        ActivityLog::record([
            'action' => 'botkey.revoke',
            'category' => ActivityLog::CAT_BOTKEY,
            'actor_type' => 'user',
            'actor_id' => $userId,
            'target_type' => 'bot_key',
            'target_id' => $uid,
            'target_name' => (string)$key['name'],
            'summary' => '吊销 BotKey「' . $key['name'] . '」',
        ]);

        Hooks::run('bot.key.revoked', [$key]);

        return true;
    }

    /**
     * 只有吊销 / 过期的密钥能删。删的是这一行，活动日志和审批记录留着做审计。
     *
     * @throws \InvalidArgumentException
     */
    public static function delete(int $userId, string $uid): void
    {
        $key = self::findForUser($userId, $uid);
        if ($key === null) {
            throw new \InvalidArgumentException('密钥不存在');
        }
        if (empty($key['revoked_at']) && !self::isExpired($key)) {
            throw new \InvalidArgumentException('先吊销，再删除');
        }

        self::db()->prepare('DELETE FROM bot_keys WHERE id = :id')->execute([':id' => (int)$key['id']]);

        ActivityLog::record([
            'action' => 'botkey.delete',
            'category' => ActivityLog::CAT_BOTKEY,
            'actor_type' => 'user',
            'actor_id' => $userId,
            'target_type' => 'bot_key',
            'target_id' => $uid,
            'target_name' => (string)$key['name'],
            'summary' => '删除 BotKey「' . $key['name'] . '」',
        ]);

        Hooks::run('bot.key.deleted', [$key, $userId]);
    }

    /** 把到期未吊销的标成 expired；由调度器每小时跑一次 */
    public static function expireDue(): int
    {
        $now = date('Y-m-d H:i:s');
        $stmt = self::db()->prepare(
            'UPDATE bot_keys
             SET revoked_at = expires_at, revoked_reason = :reason, updated_at = :now
             WHERE revoked_at IS NULL AND expires_at < :never AND expires_at <= :now'
        );
        $stmt->execute([':reason' => 'expired', ':now' => $now, ':never' => self::NEVER]);

        return $stmt->rowCount();
    }

    /**
     * 校验 bot.key.create 改写后的计划：不能加不存在的 scope、不能给客户端加别的平台、
     * 也不能把有效期拉到站点上限之外。
     *
     * @return array{name:string,platforms:array,expires_at:string,full_access:bool}
     * @throws \InvalidArgumentException
     */
    private static function normalizeCreatePlan(mixed $plan, ?string $clientId): array
    {
        if (!is_array($plan) || !is_array($plan['platforms'] ?? null) || $plan['platforms'] === []) {
            throw new \InvalidArgumentException('密钥参数不完整');
        }

        $name = trim((string)($plan['name'] ?? ''));
        if ($name === '') {
            $name = 'Bot key';
        }
        if (mb_strlen($name, 'UTF-8') > 80) {
            throw new \InvalidArgumentException('名称不能超过 80 个字符');
        }

        $expires = trim((string)($plan['expires_at'] ?? ''));
        $ts = strtotime($expires);
        if ($ts === false) {
            throw new \InvalidArgumentException('有效期格式不正确');
        }

        $ttl = BotScopes::ttl();
        if ($ts >= strtotime(self::NEVER)) {
            if (!$ttl['allow_never']) {
                throw new \InvalidArgumentException('这个站点不允许不过期的密钥');
            }
        } else {
            if ($ts <= time()) {
                throw new \InvalidArgumentException('有效期必须晚于现在');
            }
            if ($ts > time() + $ttl['max_days'] * 86400) {
                throw new \InvalidArgumentException('有效期不能超过 ' . $ttl['max_days'] . ' 天');
            }
        }

        $clientAudience = null;
        if ($clientId !== null && $clientId !== '') {
            $mapping = BotScopes::clientAudience($clientId);
            if ($mapping === null) {
                throw new \InvalidArgumentException('这个应用不能创建密钥');
            }
            $clientAudience = $mapping['audience'];
        }

        $platforms = [];
        $usable = 0;

        foreach ($plan['platforms'] as $audience => $cfg) {
            $audience = (string)$audience;
            if (BotScopes::audience($audience) === null) {
                throw new \InvalidArgumentException('未知的 audience: ' . $audience);
            }
            if ($clientAudience !== null && $audience !== $clientAudience) {
                throw new \InvalidArgumentException('这个应用只能为该平台创建密钥');
            }

            $cfg = is_array($cfg) ? $cfg : [];
            [$scopes, $unknown] = BotScopes::checkScopes($audience, (array)($cfg['scopes'] ?? []));
            $unknown = array_values(array_diff($unknown, [BotScopes::OWN]));
            if ($unknown !== []) {
                throw new \InvalidArgumentException('未知的 scope: ' . implode(', ', $unknown));
            }

            $scopes = array_values(array_diff($scopes, [BotScopes::OWN]));
            if ($scopes !== []) {
                $usable++;
            }

            $sites = $cfg['resources']['sites'] ?? $cfg['sites'] ?? [];

            $platforms[$audience] = [
                'scopes'    => $scopes,
                'resources' => BotScopes::normalizeResources($audience, ['sites' => (array)$sites]),
            ];
        }

        if ($usable === 0) {
            throw new \InvalidArgumentException('至少选择一个权限');
        }

        return [
            'name'        => $name,
            'platforms'   => $platforms,
            'expires_at'  => date('Y-m-d H:i:s', $ts),
            'full_access' => self::boolInput($plan['full_access'] ?? false),
        ];
    }

    /**
     * 把网页 / API 的输入整理成「平台 => {scopes, resources}」。
     * 接受两种形状：新的 platforms 映射，或老的 audience + scopes。
     *
     * @return array<string, array{scopes:array<int,string>,resources:array}>
     * @throws \InvalidArgumentException
     */
    private static function inputPlatforms(array $input, ?string $clientId): array
    {
        $raw = [];
        if (is_array($input['platforms'] ?? null)) {
            foreach ($input['platforms'] as $id => $cfg) {
                $cfg = is_array($cfg) ? $cfg : [];
                $raw[(string)$id] = [
                    'scopes' => array_values(array_filter((array)($cfg['scopes'] ?? []), 'is_string')),
                    'sites' => array_values(array_filter((array)($cfg['sites'] ?? []), 'is_string')),
                ];
            }
        } else {
            $audience = trim((string)($input['audience'] ?? BotScopes::LOCAL));
            $resources = is_array($input['resources'] ?? null) ? $input['resources'] : [];
            $raw[$audience] = [
                'scopes' => array_values(array_filter((array)($input['scopes'] ?? []), 'is_string')),
                'sites' => array_values(array_filter((array)($resources['sites'] ?? []), 'is_string')),
            ];
        }

        if ($raw === []) {
            throw new \InvalidArgumentException('至少选择一个平台');
        }

        $clientAudience = null;
        if ($clientId !== null) {
            $mapping = BotScopes::clientAudience($clientId);
            if ($mapping === null || !$mapping['allow_key_creation']) {
                throw new \InvalidArgumentException('这个应用不能创建密钥');
            }
            $clientAudience = $mapping['audience'];
        }

        $out = [];
        $usable = 0;
        foreach ($raw as $audience => $cfg) {
            if (BotScopes::audience($audience) === null) {
                throw new \InvalidArgumentException('未知的 audience: ' . $audience);
            }
            if ($clientAudience !== null && $audience !== $clientAudience) {
                throw new \InvalidArgumentException('这个应用只能为该平台创建密钥');
            }

            [$scopes, $unknown] = BotScopes::checkScopes($audience, $cfg['scopes']);
            $unknown = array_values(array_diff($unknown, [BotScopes::OWN]));
            if ($unknown !== []) {
                throw new \InvalidArgumentException('未知的 scope: ' . implode(', ', $unknown));
            }

            // own 由服务端补，不算用户勾的权限
            $scopes = array_values(array_diff($scopes, [BotScopes::OWN]));
            if ($scopes !== []) {
                $usable++;
            }

            $out[$audience] = [
                'scopes' => $scopes,
                'resources' => BotScopes::normalizeResources($audience, ['sites' => $cfg['sites']]),
            ];
        }

        if ($usable === 0) {
            throw new \InvalidArgumentException('至少选择一个权限');
        }

        return $out;
    }

    /** 有效期在签发时定死；之后只能看，不能改 */
    private static function expiryFromInput(array $input): string
    {
        $ttl = BotScopes::ttl();
        $expiry = is_array($input['expiry'] ?? null) ? $input['expiry'] : [];
        $mode = (string)($expiry['mode'] ?? '');

        if ($mode === 'never') {
            if (!$ttl['allow_never']) {
                throw new \InvalidArgumentException('这个站点不允许不过期的密钥');
            }

            return self::NEVER;
        }

        if ($mode === 'date') {
            $date = trim((string)($expiry['date'] ?? ''));
            $ts = strtotime($date . ' 23:59:59');
            if ($ts === false) {
                throw new \InvalidArgumentException('截止日期格式不正确');
            }
            if ($ts <= time()) {
                throw new \InvalidArgumentException('截止日期必须晚于现在');
            }
            if ($ts > time() + $ttl['max_days'] * 86400) {
                throw new \InvalidArgumentException('有效期不能超过 ' . $ttl['max_days'] . ' 天');
            }

            return date('Y-m-d H:i:s', $ts);
        }

        $days = (int)($expiry['days'] ?? $input['expires_in_days'] ?? $ttl['default_days']);
        $days = max(1, min($ttl['max_days'], $days));

        return date('Y-m-d H:i:s', time() + $days * 86400);
    }

    private static function boolInput(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    /** 删除旧事件；$days <= 0 表示不清理。由调度器按 events.retention_days 调用 */
    public static function pruneEvents(int $days = 90): int
    {
        if ($days <= 0) {
            return 0;
        }

        $cutoff = date('Y-m-d H:i:s', time() - max(1, $days) * 86400);
        $stmt = self::db()->prepare('DELETE FROM bot_events WHERE created_at < :cutoff');
        $stmt->execute([':cutoff' => $cutoff]);

        return $stmt->rowCount();
    }
}
