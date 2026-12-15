<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

use Nomen\Src\UpdatePolicy;
use Nomen\Src\UpdateTrust;

/** 造一对临时密钥，返回 [公钥原始字节, 私钥 base64] */
$policyKey = static function (): array {
    $keypair = sodium_crypto_sign_keypair();

    return [sodium_crypto_sign_publickey($keypair), base64_encode(sodium_crypto_sign_secretkey($keypair))];
};

test('策略签完能验过，改内容就拒', static function () use ($policyKey): void {
    if (!UpdateTrust::available()) {
        throw new RuntimeException('本机没有 sodium，跳不过这条');
    }

    [$public, $secret] = $policyKey();
    $keys = ['test-key' => $public];

    $sealed = UpdatePolicy::seal(
        UpdatePolicy::build(['signed_from' => '1.11.3']),
        $secret,
        'test-key'
    );

    $payload = UpdatePolicy::parse($sealed, $keys);
    assertSame('1.11.3', $payload['signed_from'] ?? null);

    // 把 payload 里的 signed_from 改掉（签名还是原来那份）
    $envelope = json_decode($sealed, true);
    $body = json_decode(base64_decode($envelope['payload']), true);
    $body['signed_from'] = '9.9.9';
    $envelope['payload'] = base64_encode((string)json_encode($body));
    assertSame(null, UpdatePolicy::parse((string)json_encode($envelope), $keys), '改过内容必须拒');

    // 换个公钥也拒
    [$other] = $policyKey();
    assertSame(null, UpdatePolicy::parse($sealed, ['test-key' => $other]), '换钥必须拒');
});

test('哪些版本要签名按 signed_from 与例外算', static function () use ($policyKey): void {
    if (!UpdateTrust::available()) {
        throw new RuntimeException('本机没有 sodium，跳不过这条');
    }

    [$public, $secret] = $policyKey();
    $sealed = UpdatePolicy::seal(
        UpdatePolicy::build([
            'signed_from' => '1.11.3',
            'unsigned'    => ['1.11.4+qb.20261202'],
        ]),
        $secret,
        'test-key'
    );
    $payload = UpdatePolicy::parse($sealed, ['test-key' => $public]);
    assertSame(true, $payload !== null);

    assertSame(false, UpdatePolicy::requiresSignature($payload, '1.11.2'), '低于起点不要求');
    assertSame(true, UpdatePolicy::requiresSignature($payload, '1.11.3'), '起点本身要求');
    assertSame(true, UpdatePolicy::requiresSignature($payload, '1.12.0'), '之后都要求');
    assertSame(true, UpdatePolicy::requiresSignature($payload, '1.12.0+qb.20261210'), '快照版按数字部分比');
    assertSame(true, UpdatePolicy::requiresSignature($payload, '1.12.0+qb.202612101430'), '带时分的快照版按数字部分比');
    assertSame(false, UpdatePolicy::requiresSignature($payload, '1.11.4+qb.20261202'), '例外里列的不要求');
});

test('策略能新增和吊销公钥，吊销后自己签的也不算', static function () use ($policyKey): void {
    if (!UpdateTrust::available()) {
        throw new RuntimeException('本机没有 sodium，跳不过这条');
    }

    [$publicA, $secretA] = $policyKey();
    [$publicB] = $policyKey();
    $keys = ['key-a' => $publicA, 'key-b' => $publicB];

    $payload = UpdatePolicy::build([
        'signed_from'  => '1.11.3',
        'add_keys'     => ['key-c' => base64_encode($publicA)],
        'revoked_keys' => ['key-b'],
    ]);

    $merged = UpdatePolicy::trustedKeys($payload);
    assertSame(false, isset($merged['key-b']), '吊销的要拿掉');
    assertSame(true, isset($merged['key-a']) || isset($merged['key-c']), '新增的要加进来');

    // 自己签的策略把自己吊销：解析时直接不认
    $selfRevoked = UpdatePolicy::build([
        'signed_from'  => '1.11.3',
        'revoked_keys' => ['key-a'],
    ]);
    $sealed = UpdatePolicy::seal($selfRevoked, $secretA, 'key-a');
    assertSame(null, UpdatePolicy::parse($sealed, $keys), '已吊销的钥签的策略不认');
});

test('策略过期就不再用', static function () use ($policyKey): void {
    if (!UpdateTrust::available()) {
        throw new RuntimeException('本机没有 sodium，跳不过这条');
    }

    [$public, $secret] = $policyKey();
    $payload = UpdatePolicy::build([
        'signed_from' => '1.11.3',
        'expires_at'  => '2020-01-01T00:00:00Z',
    ]);
    assertSame(null, UpdatePolicy::parse(UpdatePolicy::seal($payload, $secret, 'test-key'), ['test-key' => $public]));
});

test('内置公钥至少有一把，且都是 32 字节', static function (): void {
    $keys = UpdateTrust::keys();
    assertSame(true, $keys !== [], 'BUILTIN 不能是空的');
    foreach ($keys as $id => $raw) {
        assertSame(32, strlen($raw), $id . ' 的公钥长度不对');
    }
});

test('版本号拿不到时按要签名处理', static function (): void {
    $decision = \Nomen\Src\UpdatePolicy::resolve('');
    assertSame('no_version', $decision['reason']);
    assertSame(true, $decision['required']);
});
