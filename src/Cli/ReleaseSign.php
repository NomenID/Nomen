<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src\Cli;

use Nomen\Src\UpdateTrust;

/**
 * 给发布包生成 .sig。
 *
 * 私钥不进仓库也不进 CI：用 NOMEN_SIGNING_KEY 指一个只在本机存在的文件，
 * 里面是 base64 的 64 字节 Ed25519 私钥（sodium 的 secretkey）。
 *
 *   php bin/nomen release:sign nomen-1.11.3.zip --key-id=nomen-2026
 */
class ReleaseSign
{
    public static function run(array $args): int
    {
        $zip = '';
        $keyId = '';

        foreach ($args as $arg) {
            if (str_starts_with($arg, '--key-id=')) {
                $keyId = substr($arg, 9);
                continue;
            }
            if ($zip === '' && !str_starts_with($arg, '-')) {
                $zip = $arg;
            }
        }

        if ($zip === '' || !is_file($zip)) {
            fwrite(STDERR, '用法：php bin/nomen release:sign <包.zip> --key-id=<名字>' . PHP_EOL);
            return 1;
        }

        if ($keyId === '') {
            fwrite(STDERR, '缺少 --key-id（要和 config/autoupdate.php 的 trusted_keys 里那把对上）' . PHP_EOL);
            return 1;
        }

        if (!UpdateTrust::available()) {
            fwrite(STDERR, 'PHP 没有 sodium 扩展，签不了' . PHP_EOL);
            return 1;
        }

        $keyFile = (string)\Nomen\Src\Env::get('NOMEN_SIGNING_KEY');
        if ($keyFile === '' || !is_file($keyFile)) {
            fwrite(STDERR, 'NOMEN_SIGNING_KEY 没指向私钥文件' . PHP_EOL);
            return 1;
        }

        $secret = trim((string)file_get_contents($keyFile));
        if ($secret === '') {
            fwrite(STDERR, '私钥文件是空的' . PHP_EOL);
            return 1;
        }

        try {
            $envelope = UpdateTrust::sign($zip, $secret, $keyId);
        } catch (\Throwable $e) {
            fwrite(STDERR, $e->getMessage() . PHP_EOL);
            return 1;
        }

        $target = $zip . '.sig';
        if (file_put_contents($target, $envelope) === false) {
            fwrite(STDERR, '写不进 ' . $target . PHP_EOL);
            return 1;
        }

        echo '已签名：' . $target . PHP_EOL;
        echo '包 SHA-256：' . hash_file('sha256', $zip) . PHP_EOL;

        return 0;
    }
}
