<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

use Nomen\Src\FamilyHelper;
use Nomen\Src\Hooks;
use Nomen\Src\Registration;

test('注册策略默认值与 config/registration.php 一致', static function (): void {
    $defaults = Registration::defaults();
    assertSame(true, $defaults['email_required']);
    assertSame(true, $defaults['email_optional_confirm']);
    assertSame(true, $defaults['email_required_for_privileged']);
    assertSame(1, $defaults['min_methods']);
    assertSame(['password' => true, 'email' => true, 'oauth' => true], $defaults['methods']);
    assertSame('never', $defaults['trust_oauth_email']);
});

test('注册方式最低数量限制在 1 到 2 之间', static function (): void {
    assertSame(1, Registration::normalizeMin(0));
    assertSame(1, Registration::normalizeMin(-5));
    assertSame(2, Registration::normalizeMin(2));
    assertSame(2, Registration::normalizeMin(9));
    assertSame(1, Registration::normalizeMin('abc'));
});

test('第三方邮箱信任级别只认三种，其他都按 never', static function (): void {
    assertSame('never', Registration::normalizeTrust('never'));
    assertSame('verified', Registration::normalizeTrust('verified'));
    assertSame('full', Registration::normalizeTrust('full'));
    assertSame('never', Registration::normalizeTrust('trust-me'));
    assertSame('never', Registration::normalizeTrust(null));
});

test('主登录方式只数密码 / 邮箱 / 第三方，TOTP 和恢复码不算', static function (): void {
    assertSame(0, Registration::primaryCount([]));
    assertSame(1, Registration::primaryCount(['password' => true]));
    assertSame(1, Registration::primaryCount(['password' => true, 'totp' => true, 'recovery_code' => true]));
    assertSame(2, Registration::primaryCount(['email' => true, 'oauth' => true]));
    assertSame(3, Registration::primaryCount(['password' => true, 'email' => true, 'oauth' => true]));
});

test('注册至少要一种主登录方式，站长设的下限也生效', static function (): void {
    assertSame(false, Registration::meetsMinimum(0, 1));
    assertSame(true, Registration::meetsMinimum(1, 1));
    assertSame(false, Registration::meetsMinimum(1, 2));
    assertSame(true, Registration::meetsMinimum(2, 2));
});

test('第三方邮箱信任级别：never 永远不信，verified 看提供方标记，full 有邮箱就信', static function (): void {
    assertSame(false, Registration::trustsProviderEmail('never', true, true));
    assertSame(false, Registration::trustsProviderEmail('never', false, true));
    assertSame(false, Registration::trustsProviderEmail('verified', false, true));
    assertSame(true, Registration::trustsProviderEmail('verified', true, true));
    assertSame(true, Registration::trustsProviderEmail('full', false, true));
    assertSame(false, Registration::trustsProviderEmail('full', true, false));
});

test('registration.countries 可以删掉国家，也可以标成不可选', static function (): void {
    Hooks::add('registration.countries', static function (array $countries): array {
        unset($countries['US']);
        $countries['CN']['available'] = false;
        return $countries;
    }, 1);

    try {
        $list = FamilyHelper::registrationCountries();
        assertTrue(!isset($list['US']), '删掉的国家不应再出现');
        assertSame(false, $list['CN']['available']);
        assertSame(null, FamilyHelper::registrationCountry('US'));
        assertSame(false, FamilyHelper::registrationCountry('CN')['available']);
        assertSame(true, $list['JP']['available'], '没动过的国家仍然可选');
    } finally {
        Hooks::removeAll('registration.countries');
    }
});
