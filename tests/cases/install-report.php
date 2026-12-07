<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

use Nomen\Src\InstallReport;

test('安装上报只取公网主机名或公网 IP', static function (): void {
    assertSame('example.com', InstallReport::siteHost('https://Example.COM/path?x=1'));
    assertSame('example.com', InstallReport::siteHost('http://example.com./'));
    assertSame('example.com', InstallReport::siteHost('https://example.com:8443/sub'));
    assertSame('example.com', InstallReport::siteHost('http://user:pass@example.com/'));
    assertSame('8.8.8.8', InstallReport::siteHost('https://8.8.8.8/'));
    assertSame('2001:4860:4860::8888', InstallReport::siteHost('https://[2001:4860:4860::8888]/'));

    assertSame(null, InstallReport::siteHost('http://localhost:8000'));
    assertSame(null, InstallReport::siteHost('http://127.0.0.1'));
    assertSame(null, InstallReport::siteHost('http://10.0.0.5'));
    assertSame(null, InstallReport::siteHost('http://172.16.0.1'));
    assertSame(null, InstallReport::siteHost('http://192.168.1.10'));
    assertSame(null, InstallReport::siteHost('http://100.64.0.1'));
    assertSame(null, InstallReport::siteHost('http://169.254.1.1'));
    assertSame(null, InstallReport::siteHost('http://[::1]/'));
    assertSame(null, InstallReport::siteHost('http://nomen.local'));
    assertSame(null, InstallReport::siteHost('http://nomen.localdomain'));
    assertSame(null, InstallReport::siteHost('http://nomen.internal'));
    assertSame(null, InstallReport::siteHost('http://nomen.intranet'));
    assertSame(null, InstallReport::siteHost('http://intranet'));
    assertSame(null, InstallReport::siteHost('not a url'));
});
