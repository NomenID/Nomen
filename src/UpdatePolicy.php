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
 * 更新策略：某个版本要不要签名、信哪几把公钥。
 *
 * 为什么不是随便一个接口说了算：策略本身用同一套 Ed25519 签名，站点只用「内置公钥 +
 * config 里的 trusted_keys」验。否则谁能改接口谁能说「这版不用签名」，等于没设防。
 *
 * 发布方：
 *   php bin/nomen policy:sign            # 读 data/update-policy.source.json，
 *                                        # 写 data/update-policy.json
 * 对外只有一个只读端点，原样吐签好的文件：GET /api/update-policy
 *
 * 站点：
 *   UpdatePolicy::resolve($version) → ['required'=>bool, 'keys'=>[], 'reason'=>...]
 *
 * 策略拿不到、验不过、过期 —— 一律退回本地默认（有公钥就要求签名），不会因为
 * 接口挂了就把校验关掉。
 */
final class UpdatePolicy
{
    /** 发布方签好的策略文件（也是对外端点吐的那份） */
    private const FILE = '/data/update-policy.json';

    /** 本地缓存：省得每次更新都拉一遍 */
    private const CACHE = '/data/updates/policy.json';

    /** 缓存多久（秒）。策略改动不勤，6 小时够；force 可以跳过 */
    private const CACHE_TTL = 21600;

    /** 策略格式版本 */
    private const FORMAT = 1;

    /** ───────────────── 站点侧：拉取、验签、判定 ───────────────── */

    /**
     * 这个版本要不要验签，用哪几把公钥。
     *
     * @return array{required: bool, keys: array<string, string>, reason: string}
     */
    public static function resolve(string $version): array
    {
        // 站长明确关掉了验签，就先尊重这个开关
        if (!(bool)UpdateConfig::get('verify_signature', true)) {
            return ['required' => false, 'keys' => [], 'reason' => 'disabled'];
        }

        $local = UpdateTrust::keys();

        // 版本号都拿不到就别猜「大概不用签」，按要签名处理
        if (trim($version) === '') {
            return ['required' => true, 'keys' => $local, 'reason' => 'no_version'];
        }

        $payload = self::payload();

        if ($payload === null) {
            // 没策略就按老规矩：有公钥就要签名
            return ['required' => $local !== [], 'keys' => $local, 'reason' => 'no_policy'];
        }

        return [
            'required' => self::requiresSignature($payload, $version),
            'keys'     => self::trustedKeys($payload),
            'reason'   => 'policy',
        ];
    }

    /** 策略里这个版本是否必须带签名 */
    public static function requiresSignature(array $payload, string $version): bool
    {
        $unsigned = array_map('strval', (array)($payload['unsigned'] ?? []));
        if (in_array($version, $unsigned, true)) {
            return false;
        }

        $signedFrom = (string)($payload['signed_from'] ?? '');
        if ($signedFrom === '') {
            return true;
        }

        return version_compare(self::base($version), $signedFrom, '>=');
    }

    /**
     * 当前该信的公钥：内置 + config + 策略新增 − 策略吊销。
     *
     * @return array<string, string> key_id => 原始 32 字节
     */
    public static function trustedKeys(?array $payload = null): array
    {
        $keys = UpdateTrust::keys();
        if ($payload === null) {
            return $keys;
        }

        foreach ((array)($payload['add_keys'] ?? []) as $id => $b64) {
            $id = (string)$id;
            $raw = is_string($b64) ? base64_decode($b64, true) : false;
            if ($id !== '' && is_string($raw) && strlen($raw) === 32) {
                $keys[$id] = $raw;
            }
        }

        foreach ((array)($payload['revoked_keys'] ?? []) as $id) {
            unset($keys[(string)$id]);
        }

        return $keys;
    }

    /**
     * 验过签、没过期的策略内容；拿不到返回 null。
     *
     * @return array<string, mixed>|null
     */
    public static function payload(bool $force = false): ?array
    {
        $url = self::url();
        if ($url === '' || !function_exists('curl_init')) {
            return null;
        }

        $cached = self::readCache();
        if ($cached !== null && !$force
            && time() - $cached['at'] < self::CACHE_TTL
            && self::fresh($cached['payload'])) {
            return $cached['payload'];
        }

        $fresh = self::download($url);
        if ($fresh !== null) {
            self::writeCache($fresh);

            return $fresh;
        }

        // 拉不到就用缓存，但过期了照样不认
        return $cached !== null && self::fresh($cached['payload']) ? $cached['payload'] : null;
    }

    /**
     * 解析一份策略文件：验签、格式、有效期都对才返回内容。
     * 站点侧和测试都走这里，不重复实现。
     *
     * @return array<string, mixed>|null
     */
    public static function parse(string $json, ?array $keys = null): ?array
    {
        $data = json_decode($json, true);
        if (!is_array($data)) {
            return null;
        }

        $payload = self::open($data, $keys);

        return $payload !== null && self::fresh($payload) ? $payload : null;
    }

    public static function forget(): void
    {
        $file = dirname(__DIR__) . self::CACHE;
        if (is_file($file)) {
            @unlink($file);
        }
    }

    private static function url(): string
    {
        $url = trim((string)UpdateConfig::get('policy_url', ''));

        return preg_match('#^https?://#i', $url) === 1 ? $url : '';
    }

    /** 拉到一份策略：验签、解出 payload，不合格返回 null */
    private static function download(string $url): ?array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 3,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT        => 6,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_USERAGENT      => 'Nomen-UpdatePolicy',
        ]);
        $raw = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if (!is_string($raw) || $status !== 200 || strlen($raw) > 65536) {
            return null;
        }

        return self::parse($raw);
    }

    /**
     * 拆开 {"payload": base64, "sig": {...}}，验签通过才返回 payload。
     * 验签只用内置 + config 的公钥，不信任策略自己新增的钥（不搞信任链套娃）。
     */
    private static function open(array $envelope, ?array $keys = null): ?array
    {
        $body = base64_decode((string)($envelope['payload'] ?? ''), true);
        if (!is_string($body) || $body === '') {
            return null;
        }

        $sig = $envelope['sig'] ?? null;
        $sigJson = is_array($sig) ? json_encode($sig, JSON_UNESCAPED_SLASHES) : (is_string($sig) ? $sig : '');
        if ($sigJson === '') {
            return null;
        }

        $result = UpdateTrust::verifyDetached($body, $sigJson, $keys ?? UpdateTrust::keys());
        if (!$result['ok']) {
            error_log('[update] 更新策略验签失败：' . $result['reason']);

            return null;
        }

        $payload = json_decode($body, true);
        if (!is_array($payload) || (int)($payload['v'] ?? 0) !== self::FORMAT) {
            return null;
        }

        // 被吊销的私钥签出来的策略也不认 —— 那是密钥泄漏之后最该防的一件事
        $signer = (string)((is_array($sig) ? ($sig['key_id'] ?? '') : ''));
        if ($signer !== '' && in_array($signer, array_map('strval', (array)($payload['revoked_keys'] ?? [])), true)) {
            error_log('[update] 更新策略由已吊销的密钥签发，忽略');

            return null;
        }

        return $payload;
    }

    /** 有效期过了就当没有；没写 expires_at 的按有效处理（老格式） */
    private static function fresh(array $payload): bool
    {
        $expires = (string)($payload['expires_at'] ?? '');
        if ($expires === '') {
            return true;
        }

        $ts = strtotime($expires);

        return $ts !== false && $ts >= time();
    }

    /** @return array{at: int, payload: array}|null */
    private static function readCache(): ?array
    {
        $file = dirname(__DIR__) . self::CACHE;
        if (!is_file($file)) {
            return null;
        }

        $data = json_decode((string)file_get_contents($file), true);
        if (!is_array($data) || !is_array($data['payload'] ?? null)) {
            return null;
        }

        return ['at' => (int)($data['at'] ?? 0), 'payload' => $data['payload']];
    }

    private static function writeCache(array $payload): void
    {
        $file = dirname(__DIR__) . self::CACHE;
        $dir = dirname($file);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            return;
        }

        @file_put_contents(
            $file,
            json_encode(['at' => time(), 'payload' => $payload], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            LOCK_EX
        );
    }

    /** ───────────────── 发布侧：生成与对外提供 ───────────────── */

    /**
     * 把发布方写的源文件整理成 payload。缺的字段补默认值，坏的直接报错。
     *
     * @param array<string, mixed> $source
     * @return array<string, mixed>
     */
    public static function build(array $source): array
    {
        $signedFrom = trim((string)($source['signed_from'] ?? ''));
        if ($signedFrom !== '' && preg_match('/^\d+(\.\d+){1,3}$/', $signedFrom) !== 1) {
            throw new \RuntimeException('signed_from 不是版本号：' . $signedFrom);
        }

        $unsigned = [];
        foreach ((array)($source['unsigned'] ?? []) as $version) {
            $version = trim((string)$version);
            if ($version !== '') {
                $unsigned[] = $version;
            }
        }

        $revoked = [];
        foreach ((array)($source['revoked_keys'] ?? []) as $id) {
            $id = trim((string)$id);
            if ($id !== '') {
                $revoked[] = $id;
            }
        }

        $added = [];
        foreach ((array)($source['add_keys'] ?? []) as $id => $b64) {
            $id = trim((string)$id);
            $raw = is_string($b64) ? base64_decode($b64, true) : false;
            if ($id === '' || !is_string($raw) || strlen($raw) !== 32) {
                throw new \RuntimeException('add_keys 里的 ' . $id . ' 不是 32 字节 base64 公钥');
            }
            $added[$id] = base64_encode($raw);
        }

        $now = time();
        $expires = trim((string)($source['expires_at'] ?? ''));
        if ($expires === '') {
            $expires = gmdate('Y-m-d\TH:i:s\Z', $now + 365 * 86400);
        } elseif (strtotime($expires) === false) {
            throw new \RuntimeException('expires_at 不是时间：' . $expires);
        }

        return [
            'v'            => self::FORMAT,
            'signed_from'  => $signedFrom,
            'unsigned'     => array_values(array_unique($unsigned)),
            'revoked_keys' => array_values(array_unique($revoked)),
            'add_keys'     => $added,
            'issued_at'    => gmdate('Y-m-d\TH:i:s\Z', $now),
            'expires_at'   => $expires,
        ];
    }

    /** 规范化的 payload 字节：键排序，紧凑 JSON —— 签名和验签都按这一份算 */
    public static function encode(array $payload): string
    {
        ksort($payload);
        if (is_array($payload['add_keys'] ?? null)) {
            ksort($payload['add_keys']);
        }

        return json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /** 签好的策略文件内容（写盘用） */
    public static function seal(array $payload, string $secretKeyB64, string $keyId): string
    {
        $body = self::encode($payload);
        $envelope = [
            'payload' => base64_encode($body),
            'sig'     => UpdateTrust::signMessage($body, $secretKeyB64, $keyId),
        ];

        return json_encode($envelope, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    }

    /** 发布方签好的文件放在哪 */
    public static function publishedFile(): string
    {
        return dirname(__DIR__) . self::FILE;
    }

    /**
     * GET /api/update-policy：原样吐签好的文件，带 ETag 和半小时缓存。
     * 没签过就是 404 —— 普通站点不跑 policy:sign，这个端点自然不存在。
     */
    public static function serve(): void
    {
        $file = self::publishedFile();
        if (!is_file($file)) {
            Response::json(['error' => 'policy_not_published'], 404);

            return;
        }

        $raw = (string)file_get_contents($file);
        if ($raw === '') {
            Response::json(['error' => 'policy_empty'], 404);

            return;
        }

        $etag = '"' . substr(hash('sha256', $raw), 0, 40) . '"';
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: public, max-age=1800');
        header('ETag: ' . $etag);

        if (trim((string)($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $etag) {
            http_response_code(304);
            exit;
        }

        echo $raw;
        exit;
    }

    /** 版本号去掉 +qb / -rc 后缀，只比数字部分 */
    private static function base(string $version): string
    {
        $parts = preg_split('/[+-]/', trim($version));

        return (string)($parts[0] ?? $version);
    }
}
