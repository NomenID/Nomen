<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src\Cli;

use Nomen\Src\UpdatePolicy;
use Nomen\Src\UpdateTrust;

/**
 * 签一份更新策略，站点通过 GET /api/update-policy 拉。
 *
 *   php bin/nomen policy:sign                      # 读 data/update-policy.source.json
 *   php bin/nomen policy:sign my-policy.json --key-id=nomen-2027 --out=/tmp/p.json
 *
 * 源文件（JSON）：
 *   {
 *     "signed_from": "1.11.3",     // 这个版本及以后必须带 .sig
 *     "unsigned": [],             // 例外：允许不带签名的版本
 *     "revoked_keys": [],         // 吊销的 key_id，客户端会拒绝它签的包和策略
 *     "add_keys": {},             // 新增公钥：key_id => base64 的 32 字节
 *     "expires_at": "2027-12-02T00:00:00Z"
 *   }
 *
 * 私钥走 NOMEN_SIGNING_KEY；和发版用的是同一把。
 */
class PolicySign
{
    public static function run(array $args): int
    {
        $source = '';
        $keyId = (string)(\Nomen\Src\Env::get('NOMEN_SIGNING_KEY_ID') ?: '');
        $keyFile = (string)(\Nomen\Src\Env::get('NOMEN_SIGNING_KEY') ?: '');
        $out = '';

        foreach ($args as $arg) {
            if (str_starts_with($arg, '--key-id=')) {
                $keyId = substr($arg, 9);
                continue;
            }
            if (str_starts_with($arg, '--key-file=')) {
                $keyFile = substr($arg, 11);
                continue;
            }
            if (str_starts_with($arg, '--out=')) {
                $out = substr($arg, 6);
                continue;
            }
            if ($source === '' && !str_starts_with($arg, '-')) {
                $source = $arg;
            }
        }

        $root = dirname(__DIR__, 2);
        $source = $source !== '' ? $source : $root . '/data/update-policy.source.json';
        $out = $out !== '' ? $out : UpdatePolicy::publishedFile();
        $keyId = $keyId !== '' ? $keyId : 'nomen-2026';

        if (!is_file($source)) {
            fwrite(STDERR, '找不到策略源文件：' . $source . PHP_EOL);
            fwrite(STDERR, '照着 docs/ops/auto-update.md 里那段 JSON 写一份，再跑一次。' . PHP_EOL);

            return 1;
        }

        if (!UpdateTrust::available()) {
            fwrite(STDERR, 'PHP 没有 sodium 扩展，签不了' . PHP_EOL);

            return 1;
        }

        if ($keyFile === '' || !is_file($keyFile)) {
            fwrite(STDERR, 'NOMEN_SIGNING_KEY 没指向私钥文件（或用 --key-file= 指定）' . PHP_EOL);

            return 1;
        }

        $secret = trim((string)file_get_contents($keyFile));
        if ($secret === '') {
            fwrite(STDERR, '私钥文件是空的' . PHP_EOL);

            return 1;
        }

        $raw = json_decode((string)file_get_contents($source), true);
        if (!is_array($raw)) {
            fwrite(STDERR, '策略源文件不是合法 JSON：' . $source . PHP_EOL);

            return 1;
        }

        try {
            $payload = UpdatePolicy::build($raw);
            $sealed = UpdatePolicy::seal($payload, $secret, $keyId);
        } catch (\Throwable $e) {
            fwrite(STDERR, $e->getMessage() . PHP_EOL);

            return 1;
        }

        $dir = dirname($out);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            fwrite(STDERR, '建不了目录：' . $dir . PHP_EOL);

            return 1;
        }

        if (file_put_contents($out, $sealed, LOCK_EX) === false) {
            fwrite(STDERR, '写不进 ' . $out . PHP_EOL);

            return 1;
        }

        $secretRaw = base64_decode($secret, true);
        $public = is_string($secretRaw) && strlen($secretRaw) === 64
            ? sodium_crypto_sign_publickey_from_secretkey($secretRaw)
            : '';

        echo '已签：' . $out . PHP_EOL;
        echo '签名密钥：' . $keyId
            . ($public !== '' ? '（指纹 ' . substr(hash('sha256', $public), 0, 16) . '）' : '') . PHP_EOL;
        echo '必须签名从：' . ($payload['signed_from'] !== '' ? $payload['signed_from'] : '所有版本') . PHP_EOL;
        if ($payload['unsigned'] !== []) {
            echo '免签名版本：' . implode(', ', $payload['unsigned']) . PHP_EOL;
        }
        if ($payload['revoked_keys'] !== []) {
            echo '吊销密钥：' . implode(', ', $payload['revoked_keys']) . PHP_EOL;
        }
        if ($payload['add_keys'] !== []) {
            echo '新增公钥：' . implode(', ', array_keys($payload['add_keys'])) . PHP_EOL;
        }
        echo '有效期至：' . $payload['expires_at'] . PHP_EOL;

        return 0;
    }
}
