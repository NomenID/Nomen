<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

use Nomen\Src\Brand;
use Nomen\Src\EmailTemplate;
use Nomen\Src\Url;

/**
 * 邮件和 OAuth 回调的绝对地址只能从 base_url 的 origin 拼，
 * 否则 CLI 的 bin/nomen 会被当成子目录（https://site.combin/admin/settings）。
 */
test('CLI 生成的绝对地址不会把 bin/ 当成子目录', static function (): void {
    $base = new ReflectionProperty(Url::class, 'base');
    $base->setAccessible(true);
    $before = $base->getValue();
    $base->setValue(null, null);

    $script = $_SERVER['SCRIPT_NAME'] ?? null;
    $_SERVER['SCRIPT_NAME'] = 'bin/nomen';

    try {
        $site = rtrim((string)Brand::get('base_url'), '/');
        $url = EmailTemplate::url('/admin/settings');

        assertSame($site . '/admin/settings', $url);
        assertTrue(!str_contains($url, 'bin/'), 'bin/ 不该出现在邮件地址里');
    } finally {
        $base->setValue(null, $before);
        if ($script === null) {
            unset($_SERVER['SCRIPT_NAME']);
        } else {
            $_SERVER['SCRIPT_NAME'] = $script;
        }
    }
});

test('子目录安装时绝对地址不重复拼前缀', static function (): void {
    $brand = new ReflectionProperty(Brand::class, 'data');
    $brand->setAccessible(true);
    $beforeBrand = $brand->getValue();

    $base = new ReflectionProperty(Url::class, 'base');
    $base->setAccessible(true);
    $beforeBase = $base->getValue();

    $brand->setValue(null, ['name' => 'Test', 'base_url' => 'https://example.com/sub']);
    $base->setValue(null, null);

    try {
        assertSame(
            'https://example.com/sub/admin/settings',
            EmailTemplate::url('/admin/settings'),
            '子目录不该出现两次'
        );
        assertSame(
            'https://example.com/sub/settings/access#sec-devices',
            EmailTemplate::url('/settings/access#sec-devices'),
            '锚点要保留'
        );
    } finally {
        $brand->setValue(null, $beforeBrand);
        $base->setValue(null, $beforeBase);
    }
});
