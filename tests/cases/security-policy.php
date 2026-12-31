<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

use Nomen\Src\SecurityPolicy;

test('安全策略默认预设保持现在的关闭状态', static function (): void {
    $defaults = SecurityPolicy::defaults();

    assertSame('off', $defaults['login_2fa']);
    assertSame(90, $defaults['trust_device_days']);
    assertSame(['password' => true, 'email_code' => true, 'totp' => true, 'oauth' => true], $defaults['methods']);
});

test('standard 和 strict 预设分别要求新设备 / 每次登录', static function (): void {
    $standard = SecurityPolicy::resolve(['preset' => 'standard']);
    assertSame('new_device', $standard['login_2fa']);
    assertSame(30, $standard['trust_device_days']);

    $strict = SecurityPolicy::resolve(['preset' => 'strict']);
    assertSame('every_login', $strict['login_2fa']);
    assertSame(7, $strict['trust_device_days']);
});

test('站点 config 可以覆盖预设和单个验证方式', static function (): void {
    $policy = SecurityPolicy::resolve([
        'preset' => 'standard',
        'login_2fa' => 'every_login',
        'trust_device_days' => 45,
        'methods' => ['totp' => false, 'oauth' => false],
    ]);

    assertSame('every_login', $policy['login_2fa']);
    assertSame(45, $policy['trust_device_days']);
    assertSame(false, $policy['methods']['totp']);
    assertSame(false, $policy['methods']['oauth']);
    assertSame(true, $policy['methods']['email_code']);
});

test('锁定后后台设置不能改两步验证', static function (): void {
    $policy = SecurityPolicy::resolve(
        ['preset' => 'standard', 'locked' => true, 'methods' => ['totp' => false]],
        [
            'security.login_2fa' => 'off',
            'security.2fa_method_password' => '0',
            'security.2fa_method_totp' => '1',
        ]
    );

    assertSame(true, $policy['locked']);
    assertSame('new_device', $policy['login_2fa']);
    assertSame(true, $policy['methods']['password']);
    assertSame(false, $policy['methods']['totp'], '被 config 关掉的方式，后台不能重新打开');
});

test('没有锁定时后台设置覆盖预设和 config', static function (): void {
    $policy = SecurityPolicy::resolve(
        ['preset' => 'baseline', 'trust_device_days' => 90],
        [
            'security.login_2fa' => 'every_login',
            'security.2fa_method_totp' => '0',
        ]
    );

    assertSame('every_login', $policy['login_2fa']);
    assertSame(false, $policy['methods']['totp']);
});

test('未知预设和未知模式回落到安全默认', static function (): void {
    $policy = SecurityPolicy::resolve([
        'preset' => 'does-not-exist',
        'login_2fa' => 'sometimes',
    ]);

    assertSame('baseline', $policy['preset']);
    assertSame('off', $policy['login_2fa']);
    assertSame('baseline', SecurityPolicy::resolve(['preset' => 42])['preset']);
});

test('信任设备的时长限制在 1 到 365 天', static function (): void {
    assertSame(1, SecurityPolicy::clampTrustDays(0));
    assertSame(1, SecurityPolicy::clampTrustDays(-5));
    assertSame(365, SecurityPolicy::clampTrustDays(999));
    assertSame(30, SecurityPolicy::clampTrustDays(30));
});

test('config/security.php 默认是 baseline 并且不锁', static function (): void {
    $config = SecurityPolicy::siteConfig();

    assertSame('baseline', $config['preset'] ?? null);
    assertSame(false, $config['locked'] ?? null);
});
