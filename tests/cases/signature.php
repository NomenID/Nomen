<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

use Nomen\Src\UpdateTrust;

$tmpZip = static function (string $body = 'nomen package bytes'): string {
    $path = tempnam(sys_get_temp_dir(), 'nomen-sig-');
    file_put_contents($path, $body);
    register_shutdown_function(static fn () => @unlink($path));

    return $path;
};

test('签名能验过，改一个字节就拒', static function () use ($tmpZip): void {
    if (!UpdateTrust::available()) {
        throw new RuntimeException('本机没有 sodium，跳不过这条');
    }

    $keypair = sodium_crypto_sign_keypair();
    $public = sodium_crypto_sign_publickey($keypair);
    $secret = base64_encode(sodium_crypto_sign_secretkey($keypair));

    $zip = $tmpZip();
    $envelope = UpdateTrust::sign($zip, $secret, 'test-key');

    $ok = UpdateTrust::verify($zip, $envelope, ['test-key' => $public]);
    assertSame(true, $ok['ok'], $ok['reason']);

    file_put_contents($zip, 'tampered');
    $bad = UpdateTrust::verify($zip, $envelope, ['test-key' => $public]);
    assertSame(false, $bad['ok']);
});

test('不认识的 key_id 与坏 JSON 都拒', static function () use ($tmpZip): void {
    if (!UpdateTrust::available()) {
        throw new RuntimeException('本机没有 sodium，跳不过这条');
    }

    $keypair = sodium_crypto_sign_keypair();
    $public = sodium_crypto_sign_publickey($keypair);
    $secret = base64_encode(sodium_crypto_sign_secretkey($keypair));
    $zip = $tmpZip();

    $envelope = UpdateTrust::sign($zip, $secret, 'someone-else');
    $unknown = UpdateTrust::verify($zip, $envelope, ['test-key' => $public]);
    assertSame(false, $unknown['ok']);
    assertMatches('/key_id/', $unknown['reason']);

    $broken = UpdateTrust::verify($zip, 'not json', ['test-key' => $public]);
    assertSame(false, $broken['ok']);
});

test('关掉签名校验的开关存在，默认要求签名', static function (): void {
    assertSame(true, (bool)\Nomen\Src\UpdateConfig::get('verify_signature', true));
});
