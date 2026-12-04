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
 * BotKey 的签发、解析与吊销。
 *
 * 原始密钥只在 create() 的返回值里出现一次；库里只存 SHA-256 哈希。
 * 这是一种生态资源凭证，不参与 OAuth 令牌校验，也不能调用本站账号接口。
 */
final class BotKeys
{
    public const PREFIX = 'clbk_';
    public const TOKEN_PATTERN = '/^clbk_[A-Za-z0-9_-]{43}$/D';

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
        $audience = trim((string)($input['audience'] ?? BotScopes::LOCAL));
        $meta = BotScopes::audience($audience);
        if ($meta === null) {
            throw new \InvalidArgumentException('未知的 audience');
        }

        if ($clientId !== null) {
            $mapping = BotScopes::clientAudience($clientId);
            if ($mapping === null || !$mapping['allow_key_creation'] || $mapping['audience'] !== $audience) {
                throw new \InvalidArgumentException('这个应用不能为该 audience 创建密钥');
            }
        }

        $name = trim((string)($input['name'] ?? ''));
        if ($name === '') {
            $name = 'Bot key';
        }
        if (mb_strlen($name, 'UTF-8') > 80) {
            throw new \InvalidArgumentException('名称不能超过 80 个字符');
        }

        $requested = is_array($input['scopes'] ?? null) ? $input['scopes'] : [];
        [$scopes, $unknown] = BotScopes::checkScopes($audience, $requested);
        if ($unknown !== []) {
            throw new \InvalidArgumentException('未知的 scope: ' . implode(', ', $unknown));
        }
        if ($scopes === []) {
            throw new \InvalidArgumentException('至少选择一个 scope');
        }

        // 允许空站点列表：这样的密钥碰不到任何现有站点，只能凭 create scope 新建。
        $resources = BotScopes::normalizeResources($audience, is_array($input['resources'] ?? null) ? $input['resources'] : []);

        $ttl = BotScopes::ttl();
        $days = (int)($input['expires_in_days'] ?? $ttl['default_days']);
        $days = max(1, min($ttl['max_days'], $days));

        $token = self::PREFIX . rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $now = date('Y-m-d H:i:s');

        $row = [
            'key_uid' => Unid::generate(),
            'token_hash' => self::hash($token),
            'token_prefix' => substr($token, 0, 12),
            'user_id' => (int)$user['id'],
            'name' => $name,
            'audience' => $audience,
            'scopes' => BotScopes::json($scopes),
            'resources' => BotScopes::json($resources),
            'created_by_client_id' => $clientId,
            'expires_at' => date('Y-m-d H:i:s', time() + $days * 86400),
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $stmt = self::db()->prepare(
            'INSERT INTO bot_keys
             (key_uid, token_hash, token_prefix, user_id, name, audience, scopes, resources,
              created_by_client_id, expires_at, created_at, updated_at)
             VALUES (:uid, :hash, :prefix, :user, :name, :audience, :scopes, :resources,
                     :client, :expires, :created, :updated)'
        );
        $stmt->execute([
            ':uid' => $row['key_uid'],
            ':hash' => $row['token_hash'],
            ':prefix' => $row['token_prefix'],
            ':user' => $row['user_id'],
            ':name' => $row['name'],
            ':audience' => $row['audience'],
            ':scopes' => $row['scopes'],
            ':resources' => $row['resources'],
            ':client' => $row['created_by_client_id'],
            ':expires' => $row['expires_at'],
            ':created' => $row['created_at'],
            ':updated' => $row['updated_at'],
        ]);
        $row['id'] = (int)self::db()->lastInsertId();

        ActivityLog::record([
            'action' => 'botkey.create',
            'category' => ActivityLog::CAT_BOTKEY,
            'actor_type' => 'user',
            'actor_id' => (int)$user['id'],
            'actor_username' => (string)($user['username'] ?? ''),
            'target_type' => 'bot_key',
            'target_id' => $row['key_uid'],
            'target_name' => $row['name'],
            'summary' => '创建 BotKey「' . $row['name'] . '」',
        ]);

        Hooks::run('bot.key.created', [$row, $user]);

        return ['token' => $token, 'key' => self::publicRow($row)];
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
        if (strtotime((string)$row['expires_at']) <= time()) {
            return null;
        }
        if ($audience !== null && (string)$row['audience'] !== $audience) {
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
        return [
            'uid' => (string)$row['key_uid'],
            'name' => (string)$row['name'],
            'audience' => (string)$row['audience'],
            'scopes' => self::scopesOf($row),
            'resources' => self::resourcesOf($row),
            'prefix' => (string)$row['token_prefix'],
            'expires_at' => (string)$row['expires_at'],
            'last_used_at' => $row['last_used_at'] ?? null,
            'last_ip' => $row['last_ip'] ?? null,
            'revoked_at' => $row['revoked_at'] ?? null,
            'created_at' => (string)$row['created_at'],
        ];
    }

    /** @return array<int,string> */
    public static function scopesOf(array $row): array
    {
        $scopes = json_decode((string)($row['scopes'] ?? ''), true);

        return is_array($scopes) ? array_values(array_filter($scopes, 'is_string')) : [];
    }

    public static function resourcesOf(array $row): array
    {
        $resources = json_decode((string)($row['resources'] ?? ''), true);

        return is_array($resources) ? $resources : [];
    }

    public static function hasScope(array $row, string $scope): bool
    {
        return in_array($scope, self::scopesOf($row), true);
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

    public static function revoke(int $userId, string $uid): bool
    {
        $key = self::findForUser($userId, $uid);
        if (!$key || !empty($key['revoked_at'])) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        self::db()->prepare(
            'UPDATE bot_keys SET revoked_at = :revoked_at, updated_at = :updated_at WHERE id = :id'
        )->execute([':revoked_at' => $now, ':updated_at' => $now, ':id' => (int)$key['id']]);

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

    /** 删除 90 天前的事件；由 CLI / 调度器调用 */
    public static function pruneEvents(int $days = 90): int
    {
        $cutoff = date('Y-m-d H:i:s', time() - max(1, $days) * 86400);
        $stmt = self::db()->prepare('DELETE FROM bot_events WHERE created_at < :cutoff');
        $stmt->execute([':cutoff' => $cutoff]);

        return $stmt->rowCount();
    }
}
