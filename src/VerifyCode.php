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
 * 一次性邮箱验证码：第一因素登录、第二因素 2FA 各用一套键。
 *
 * 放 Redis 而不是 users 表的列：这东西只活 10 分钟，TTL 到点自己消失，
 * 不用为它维护列，也不会留下要手工清的残值。值存 sha256，不存明文 ——
 * Redis 里不该躺着一份可以直接拿去用的凭据。
 *
 * ⚠️ LOGIN 与 TWO_FACTOR 必须是两套键，绝不能合成一个：合成之后
 * 「当第二因素用的邮箱码」可以直接拿去 /login/code 当第一因素，两个因素就退化成一个了。
 */
class VerifyCode
{
    public const LOGIN = 'login_code';
    public const TWO_FACTOR = 'two_factor_code';
    /** 家长认领家庭组：证明他控制着那条监护人邮箱（键是家长账号） */
    public const FAMILY_CLAIM = 'family_claim';
    /** 家长帮孩子重置密码（键是孩子的账号） */
    public const FAMILY_RESET = 'family_reset';
    /** Nomen Sudo Mode 的验证页（键是管理员账号） */
    public const SUDO = 'sudo_code';
    /** 登录后重置密码的邮箱验证码（键是账号） */
    public const PASSWORD_RESET = 'password_reset';

    /** 键活 30 分钟、码只认 10 分钟：超时的码还读得出来，才好区分「已过期」和「验证码错误」 */
    private const KEY_TTL = 1800;
    private const VALID_SECONDS = 600;
    private const MAX_ATTEMPTS = 5;

    /** 校验、扣次数、消费在同一个脚本里完成，并发请求不会把同一条码用两次 */
    private const LUA_CHECK = <<<'LUA'
local raw = redis.call('GET', KEYS[1])
if not raw then return {'mismatch'} end
local sep = string.find(raw, '|', 1, true)
if not sep then return {'mismatch'} end
local exp = tonumber(string.sub(raw, 1, sep - 1))
local hash = string.sub(raw, sep + 1)
if hash ~= ARGV[1] then
    local attempts = redis.call('INCR', KEYS[2])
    if attempts == 1 then redis.call('EXPIRE', KEYS[2], ARGV[2]) end
    if attempts >= tonumber(ARGV[3]) then
        redis.call('DEL', KEYS[1])
        redis.call('DEL', KEYS[2])
    end
    return {'mismatch'}
end
redis.call('DEL', KEYS[1])
redis.call('DEL', KEYS[2])
if not exp or exp < tonumber(ARGV[4]) then return {'expired'} end
return {'ok'}
LUA;

    public static function issue(string $kind, int $userId, string $code): bool
    {
        $redis = RedisClient::get();
        if ($redis === null) {
            return false;
        }

        $payload = (time() + self::VALID_SECONDS) . '|' . hash('sha256', $code);

        try {
            $redis->del(self::attemptKey($kind, $userId));
            return (bool)$redis->setex(self::key($kind, $userId), self::KEY_TTL, $payload);
        } catch (\Throwable $e) {
            error_log("[verify_code] {$kind} 写入失败: " . $e->getMessage());
            return false;
        }
    }

    /**
     * @return string ok | mismatch | expired | unavailable
     */
    public static function check(string $kind, int $userId, string $code): string
    {
        $redis = RedisClient::get();
        if ($redis === null) {
            return 'unavailable';
        }

        try {
            $result = $redis->eval(self::LUA_CHECK, [
                self::key($kind, $userId),
                self::attemptKey($kind, $userId),
                hash('sha256', $code),
                self::KEY_TTL,
                self::MAX_ATTEMPTS,
                time(),
            ], 2);
        } catch (\Throwable $e) {
            error_log("[verify_code] {$kind} 校验失败: " . $e->getMessage());
            return 'unavailable';
        }

        $status = is_array($result) ? (string)($result[0] ?? '') : '';
        return in_array($status, ['ok', 'mismatch', 'expired'], true) ? $status : 'unavailable';
    }

    public static function clear(string $kind, int $userId): void
    {
        $redis = RedisClient::get();
        if ($redis === null) {
            return;
        }

        try {
            $redis->del(self::key($kind, $userId));
            $redis->del(self::attemptKey($kind, $userId));
        } catch (\Throwable $e) {
            error_log("[verify_code] {$kind} 清除失败: " . $e->getMessage());
        }
    }

    private static function key(string $kind, int $userId): string
    {
        return "{$kind}:{$userId}";
    }

    private static function attemptKey(string $kind, int $userId): string
    {
        return "{$kind}:{$userId}:attempts";
    }
}
