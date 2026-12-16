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
 * OAuth 访问令牌的校验与换发。
 *
 * 移动端接口（/api/mobile/status、插件自己的确认端点）和核心共用这一份，
 * 不再各自抄一遍 token 哈希 / 过期 / 用户状态判断。
 */
final class OAuthTokens
{
    /** 只从 Authorization: Bearer 读；移动端接口不接受 query 里的 access_token。 */
    public static function bearer(): ?string
    {
        $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (is_string($auth) && preg_match('/^Bearer\s+(.+)$/i', trim($auth), $matches)) {
            $token = trim($matches[1]);
            if ($token !== '') {
                return $token;
            }
        }

        return null;
    }

    /** @return string[] */
    public static function parseScopes(string $scopes): array
    {
        $parts = preg_split('/[\s,]+/', trim($scopes), -1, PREG_SPLIT_NO_EMPTY);

        return is_array($parts) ? array_values(array_unique($parts)) : [];
    }

    /**
     * 查一个有效的访问令牌（普通 OAuth 令牌与长期设备令牌同一张表）。
     *
     * @return array{token: array<string,mixed>, scopes: string[], hash: string, algorithm: string}|null
     */
    public static function validate(string $token): ?array
    {
        if ($token === '') {
            return null;
        }

        $config = require dirname(__DIR__) . '/config/app.php';
        $algorithms = array_values(array_unique([
            (string)($config['token_hash_algorithm'] ?? 'sha512'),
            'sha256',
        ]));
        $db = Database::getInstance();
        $now = Database::dialectFor($db)->now();

        foreach ($algorithms as $algorithm) {
            $hash = hash($algorithm, $token);
            $stmt = $db->prepare(
                'SELECT * FROM oauth_access_tokens WHERE token_hash = :t AND revoked = 0 AND expires_at > ' . $now
            );
            $stmt->execute([':t' => $hash]);
            $row = $stmt->fetch();
            if (is_array($row)) {
                return [
                    'token' => $row,
                    'scopes' => self::parseScopes((string)($row['scopes'] ?? '')),
                    'hash' => $hash,
                    'algorithm' => $algorithm,
                ];
            }
        }

        return null;
    }

    /**
     * 校验令牌并取当前有效用户。
     *
     * @return array{user: array<string,mixed>, token: array<string,mixed>, scopes: string[], hash: string}|null
     */
    public static function authenticate(string $token): ?array
    {
        $data = self::validate($token);
        if ($data === null) {
            return null;
        }

        $stmt = Database::getInstance()->prepare(
            'SELECT id, username, email, display_name, avatar, bio, email_verified, gender, birth_date, status
               FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => (int)$data['token']['user_id']]);
        $user = $stmt->fetch();
        if (!is_array($user) || (int)($user['status'] ?? 0) !== 1) {
            return null;
        }

        return [
            'user' => $user,
            'token' => $data['token'],
            'scopes' => $data['scopes'],
            'hash' => $data['hash'],
        ];
    }

    public static function hasScope(array $scopes, string $scope): bool
    {
        return in_array($scope, $scopes, true);
    }

    /**
     * 给移动应用换一张长期令牌。令牌仍放在 oauth_access_tokens 里，
     * 范围只能是父令牌已经有的（不能借机扩权）。
     *
     * @param array<string,mixed> $parent 父令牌行
     * @param string[] $scopes 已校验过、且包含在父令牌之内的范围
     * @return array{token: string, expires_in: int}
     */
    public static function issueDeviceToken(array $parent, array $scopes, int $ttl): array
    {
        $config = require dirname(__DIR__) . '/config/app.php';
        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $hash = hash((string)($config['token_hash_algorithm'] ?? 'sha512'), $token);
        $db = Database::getInstance();
        $stmt = $db->prepare(
            'INSERT INTO oauth_access_tokens (token_hash, client_id, user_id, scopes, expires_at)
             VALUES (:t, :c, :u, :s, :e)'
        );
        $stmt->execute([
            ':t' => $hash,
            ':c' => (string)$parent['client_id'],
            ':u' => (int)$parent['user_id'],
            ':s' => implode(' ', $scopes),
            ':e' => date('Y-m-d H:i:s', time() + $ttl),
        ]);

        return ['token' => $token, 'expires_in' => $ttl];
    }
}
