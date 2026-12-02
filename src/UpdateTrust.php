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
 * 更新包签名。
 *
 * 签名覆盖的是包的 SHA-256 摘要，不是整个 zip —— 4 MB 的包不必整份读进内存。
 * 算法用 Ed25519（libsodium），签名文件是 <包名>.sig，内容：
 *   {"key_id":"nomen-2026","alg":"ed25519","sig":"<base64 64 字节>"}
 *
 * 公钥来自两处：这里内置的官方公钥、config/autoupdate.php 的 trusted_keys。
 * 两边都空着时不做校验，只记一条日志 —— 还没配公钥的站点不该被卡住更新。
 */
final class UpdateTrust
{
    /** Ed25519 的定长，不用 sodium 常量，避免扩展没装时直接致命错误 */
    private const PUBLIC_KEY_BYTES = 32;
    private const SECRET_KEY_BYTES = 64;
    private const SIGNATURE_BYTES = 64;

    /** 官方公钥：key_id => base64（32 字节 Ed25519 公钥） */
    private const BUILTIN = [
        // 'nomen-2026' => '...',
    ];

    /** @return array<string, string> key_id => 原始 32 字节公钥 */
    public static function keys(): array
    {
        $keys = [];

        foreach (self::BUILTIN as $id => $b64) {
            $raw = base64_decode((string)$b64, true);
            if (is_string($raw) && strlen($raw) === self::PUBLIC_KEY_BYTES) {
                $keys[(string)$id] = $raw;
            }
        }

        $configured = UpdateConfig::get('trusted_keys', []);
        if (is_array($configured)) {
            foreach ($configured as $id => $b64) {
                if (!is_string($id) || $id === '' || !is_string($b64)) {
                    continue;
                }
                $raw = base64_decode($b64, true);
                if (is_string($raw) && strlen($raw) === self::PUBLIC_KEY_BYTES) {
                    $keys[$id] = $raw;
                }
            }
        }

        return $keys;
    }

    public static function available(): bool
    {
        return function_exists('sodium_crypto_sign_verify_detached');
    }

    /**
     * 校验包签名。
     *
     * @param string $zipPath 已下载的包
     * @param string $envelopeJson .sig 文件内容
     * @param array<string, string>|null $keys key_id => 原始公钥；不传就按配置取
     * @return array{ok: bool, reason: string}
     */
    public static function verify(string $zipPath, string $envelopeJson, ?array $keys = null): array
    {
        if (!self::available()) {
            return ['ok' => false, 'reason' => 'PHP 没有 sodium 扩展，无法校验签名'];
        }

        $envelope = json_decode($envelopeJson, true);
        if (!is_array($envelope)) {
            return ['ok' => false, 'reason' => '签名文件不是合法 JSON'];
        }

        $keyId = (string)($envelope['key_id'] ?? '');
        $alg = (string)($envelope['alg'] ?? 'ed25519');
        $sigB64 = (string)($envelope['sig'] ?? '');

        if ($alg !== 'ed25519') {
            return ['ok' => false, 'reason' => '不支持的签名算法：' . $alg];
        }
        if ($keyId === '') {
            return ['ok' => false, 'reason' => '签名文件没有 key_id'];
        }

        $keys ??= self::keys();
        if (!isset($keys[$keyId])) {
            return ['ok' => false, 'reason' => '这个 key_id 不在信任列表里：' . $keyId];
        }

        $sig = base64_decode($sigB64, true);
        if (!is_string($sig) || strlen($sig) !== self::SIGNATURE_BYTES) {
            return ['ok' => false, 'reason' => '签名长度不对'];
        }

        $digest = hash_file('sha256', $zipPath, true);
        if (!is_string($digest) || strlen($digest) !== 32) {
            return ['ok' => false, 'reason' => '读不到包内容'];
        }

        if (!sodium_crypto_sign_verify_detached($sig, $digest, $keys[$keyId])) {
            return ['ok' => false, 'reason' => '签名与包内容不符'];
        }

        return ['ok' => true, 'reason' => ''];
    }

    /** 生成 .sig 的内容（发布脚本用），$secretKeyB64 是 libsodium 的 64 字节私钥 */
    public static function sign(string $zipPath, string $secretKeyB64, string $keyId): string
    {
        $secret = base64_decode($secretKeyB64, true);
        if (!is_string($secret) || strlen($secret) !== self::SECRET_KEY_BYTES) {
            throw new \RuntimeException('私钥不是 64 字节的 base64 Ed25519 密钥');
        }

        $digest = hash_file('sha256', $zipPath, true);
        if (!is_string($digest)) {
            throw new \RuntimeException('读不到包内容：' . $zipPath);
        }

        $sig = sodium_crypto_sign_detached($digest, $secret);

        return json_encode([
            'key_id' => $keyId,
            'alg'    => 'ed25519',
            'sig'    => base64_encode($sig),
        ], JSON_UNESCAPED_SLASHES) . "\n";
    }
}
