<h1>ภาพรวมการกำหนดค่า</h1>

การกำหนดค่ามีสามชั้น เรียงตามลำดับความสำคัญจากสูงไปต่ำ:

```
.env  →  config/installed.php  →  ค่าลิเทอรัลใน config/*.php
```

ไฟล์อย่าง `config/app.php` จะอ่าน `.env` ก่อน จากนั้นอ่าน `installed.php` และจะใช้ค่าเริ่มต้นที่เขียนไว้ในไฟล์ก็ต่อเมื่อไม่มีทั้งสองไฟล์ สิ่งที่เปลี่ยนในหน้า «การตั้งค่า» ของแผงผู้ดูแลระบบจะถูกบันทึกลงในตาราง `site_settings` ในฐานข้อมูล โดยมีลำดับความสำคัญ**สูงกว่า** สามชั้นข้างบน (เป็นการแทนที่ตอนรันไทม์)

## แต่ละตำแหน่งจัดการอะไร

| ตำแหน่ง | ใครเป็นคนแก้ | เข้า git หรือไม่ |
| --- | --- | --- |
| `.env` | ทีมปฏิบัติการ (ops), ด้วยมือ | ไม่ (`.gitignore` บล็อกไว้) |
| `config/installed.php` | โปรแกรมติดตั้งสร้าง แล้วแก้ด้วยมือ | ไม่ (ถูกแยกออกตอนปรับใช้) |
| `config/*.php` | นักพัฒนา / ผู้ดูแลเว็บไซต์แก้ค่าเริ่มต้น | เข้า |
| `config/autoupdate.php` | ผู้ดูแลเว็บไซต์ตั้งค่าแหล่งอัปเดต / สำรองข้อมูล / ตารางเวลา | เทมเพลตเข้า; เวอร์ชันที่เว็บไซต์แก้ไว้ถูกเก็บตอนอัปเกรด |
| `config/passwords.php` | อัลกอริทึมแฮชรหัสผ่าน / พารามิเตอร์ / นโยบายการอัปเกรด | เทมเพลตเข้า; เวอร์ชันที่เว็บไซต์แก้ไว้ถูกเก็บตอนอัปเกรด |
| «การตั้งค่า» ในแผงผู้ดูแลระบบ | ผู้ดูแลเว็บไซต์ | เข้าฐานข้อมูล |

**ตอนอัปเกรดให้แยก `config/installed.php` และ `.env` ออก** ไม่เช่นนั้นก็เท่ากับติดตั้งใหม่; เว็บไซต์ที่แก้ `config/autoupdate.php` ก็ควร แยกมันออกด้วย (การอัปเดตอัตโนมัติไม่เขียนทับไฟล์นั้นเอง)

ไฟล์กำหนดค่าแบบไม่บังคับ (`genders.php`, `countries.php`, `consent-age*.php`, `email-policy.php`, `identity-providers.php`, `plugins.php`, `skins.php`, `brand.php`, `autoupdate.php`, `passwords.php`) **ถ้าไม่มีจะใช้ค่าเริ่มต้นในตัว** โดยไม่ขึ้นข้อผิดพลาด; `config/app.php` (รวมถึงการเชื่อมต่อฐานข้อมูล) และ `installed.php` ยังคงจำเป็น

## การแก้ไขเฉพาะเว็บไซต์: `config/NomenModification.php`

ถ้าไม่อยากเขียนปลั๊กอินเพื่อการแก้ไขเล็กน้อย ให้ใส่โค้ดในไฟล์นี้ ไฟล์นี้ทำงานหลังปลั๊กอินถูกโหลด และใช้ `Nomen\Src\Hooks::add()` และ `Nomen\Src\Nav::add()` ได้โดยตรง — ฮุคและการนำทางทำงานเหมือนในปลั๊กอินทุกประการ การอัปเกรดไม่เขียนทับไฟล์นี้ (เหมือนไฟล์ `config/*.php` อื่น เวอร์ชันของเว็บไซต์จะถูกเก็บไว้)

```php
use Nomen\Src\Hooks;

Hooks::add('oauth.scopes', static function (array $scopes): array {
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
});
```

รายการนำทางจะถูกลงทะเบียนก่อนการนำทางของแกนกลาง; รายการที่ชื่อเหมือนกับของแกนกลางจะถูกแกนกลางรับช่วงต่อ ในการเปลี่ยนข้อความ / การมองเห็นของรายการนำทางของแกนกลาง ให้ใช้ ฮุค `nav.items` ไฟล์นี้ทำงานตั้งแต่ช่วงต้นของคำขอ; อย่าใส่เอาต์พุต งานหนัก หรือลอจิกที่ขึ้นกับสถานะการเข้าสู่ระบบลงไป

## .env

```env
APP_URL=https://id.example.com
APP_PEPPER=<อักขระสุ่ม 64 ตัว>
APP_DEBUG=0
APP_LANGUAGE=zh-hans

DB_DRIVER=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=nomen
DB_USER=nomen
DB_PASS=<รหัสผ่าน>
# สำหรับ SQLite ให้ใช้บรรทัดนี้ โดย driver เป็น sqlite
# DB_PATH=database/nomen.sqlite

REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_DB=0
REDIS_PASSWORD=

BRAND_NAME=Example
BRAND_LOGO=/assets/brand/icon.svg
BRAND_COPYRIGHT=© 2026 Example
BRAND_PRIVACY_URL=https://example.com/privacy
BRAND_SUPPORT_NAME=Support
BRAND_SUPPORT_EMAIL=support@example.com

SMTP_HOST=smtp.example.com
SMTP_PORT=587
SMTP_USERNAME=noreply@example.com
SMTP_PASSWORD=<รหัสผ่าน>
SMTP_FROM_EMAIL=noreply@example.com
SMTP_FROM_NAME=Example
SMTP_ENCRYPTION=tls

DEFAULT_SKIN=nomen-2026
FEATURE_GUARDIANS=0
FEATURE_COUNTRY=0
```

**`.env` ที่เป็น CRLF ก็ไม่มีปัญหา** (ถูกตัดช่องว่างตอนแยกวิเคราะห์) แต่ห้ามใส่ช่องว่างในค่านอกเหนือจากในเครื่องหมายคำพูด

## installed.php

สิ่งที่โปรแกรมติดตั้งเขียน ประมาณนี้:

```php
<?php
return [
    'db'    => ['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 3306,
                'name' => 'nomen', 'user' => 'nomen', 'pass' => '...'],
    'redis' => ['host' => '127.0.0.1', 'port' => 6379, 'db' => 0, 'password' => ''],
    'app'   => [
        'name'             => 'Example',
        'base_url'         => 'https://id.example.com',
        'language_default' => 'zh-hans',
        'language_allow_switch' => true,
        'pretty_urls'      => true,
        'logo'             => '/assets/brand/icon.svg',
        'copyright'        => '© 2026 Example',
        'features'         => ['guardians' => false, 'country' => false],
    ],
    'pepper' => '<อักขระสุ่ม 64 ตัว>',
    'secret' => '<สุ่ม>',
    'smtp'   => ['host' => '', 'port' => 587, 'username' => '', 'password' => '',
                 'from_email' => '', 'from_name' => '', 'encryption' => 'tls'],
];
```

คีย์สองสามตัวที่มักถูกมองข้าม:

| คีย์ | คำอธิบาย |
| --- | --- |
| `app.base_url` | canonical, `redirect_uri` ของ OAuth และลิงก์ในอีเมลทั้งหมดใช้คีย์นี้ — **เปลี่ยนโดเมนต้องเปลี่ยนที่นี่** |
| `app.pretty_urls` | `false` จะใช้ `index.php?page=`; ตั้งค่านี้เมื่อยังไม่ได้กำหนดค่า URL สวยงาม |
| `app.features` | ฟีเจอร์เสริม `guardians` / `country` สองตัว ปิดอยู่โดยค่าเริ่มต้น |
| `pepper` | มีส่วนร่วมในการแฮชรหัสผ่าน; **ห้ามเปลี่ยนโดยเด็ดขาดเมื่อมีผู้ใช้แล้ว** |
| `redis.db` | เมื่อใช้ Redis ตัวเดียวกันกับหลายโปรแกรม ให้จัดสรร db แยกให้แต่ละเว็บไซต์ |

## config/\*.php

คำอธิบายรายคีย์ของแต่ละไฟล์มีหน้าแยกต่างหากใน [เอกสารอ้างอิงการกำหนดค่า](config/index.nomen) ที่นี่พูดแค่วิธีแก้:

```php
// config/brand.php: แก้ค่าเริ่มต้น
'name' => getenv('BRAND_NAME') ?: ($app['name'] ?? 'Nomen'),
```

การแก้ค่าลิเทอรัลตรงนี้มีผลเฉพาะกรณี «ไม่มีทั้งสองชั้นแรก» เท่านั้น ค่าที่ตั้งไว้ในแผงผู้ดูแลระบบแล้วจะไม่ถูกเขียนทับย้อนหลัง

## การตั้งค่าผู้ดูแลระบบ

แผงผู้ดูแลระบบ ← หน้า «การตั้งค่า», เขียนลงใน `site_settings`:

| คีย์ | คำอธิบาย |
| --- | --- |
| `security.login_2fa` | นโยบายการยืนยันสองขั้นตอนทั้งเว็บไซต์ |
| `cache.backend` | แบ็กเอนด์แคช |
| `api.nomen_api` | สวิตช์หลักของ API เว็บไซต์ |
| `homepage.*` | โหมดหน้าแรก, ชื่อเรื่อง, ปุ่ม, ลิงก์ |
| `login.method_*` | สวิตช์ของห้าวิธีเข้าสู่ระบบ |
| `security.2fa_method_*` | สวิตช์ของวิธีการยืนยันสองขั้นตอน (`oauth_<slug>` ตรงกับผู้ให้บริการภายนอก) |

การเปลี่ยนแปลงของผู้ดูแลระบบมีผล**ทันที** (คำขอถัดไปจะอ่านฐานข้อมูล); ไม่ต้องรีโหลด PHP

## การเปลี่ยนแปลงมีผลเมื่อใด

| แก้อะไร | มีผลอย่างไร |
| --- | --- |
| `.env` / `config/*.php` | คำขอถัดไป ถ้าเปิด opcache และปิดการตรวจสอบไทม์สแตมป์ ให้รีโหลด PHP-FPM |
| การตั้งค่าผู้ดูแลระบบ | คำขอถัดไป |
| ฟรอนต์เอนด์ `frontend/` | บิลด์ใหม่ (`npm run build`); ถ้าปรับใช้จากแพ็กเกจรีลีสไม่ต้องทำอะไร |
| สกิน / ปลั๊กอิน | คำขอถัดไป |
| nginx | ผ่าน `nginx -t` ก่อน แล้วค่อย `reload` |

## ตรวจสอบว่าการกำหนดค่ามีผล

```bash
# เวอร์ชันที่รันจริงบนเว็บไซต์นี้
curl -s https://your-site.example/api/version

# แหล่งรีลีสอย่างเป็นทางการ (ปลั๊กอิน official; มีเฉพาะเว็บไซต์ทางการ)
curl -s https://nomenid.org/official-api/releases/latest

# หน้าเวอร์ชันจะแสดงชื่อเว็บไซต์, สกิน และภาษา
curl -s https://your-site.example/special/version | grep -o '<title>[^<]*'
```

เมื่อกำหนดค่าผิดจนเว็บไซต์เริ่มไม่ขึ้น ให้เปิด `APP_DEBUG=1` ชั่วคราว (**ปิดทันทีหลังตรวจสอบเสร็จ**) เพื่อดูว่าไฟล์ไหนบรรทัดไหน

## ข้อควรระวัง

- **แก้ `config/app.php` แล้วไม่มีผล**: มีคีย์ชื่อเดียวกันใน `.env` หรือ `installed.php` (ลำดับความสำคัญสูงกว่า)
- **เปลี่ยนโดเมนเฉพาะใน nginx**: `base_url` ไม่ได้เปลี่ยน ลิงก์เรียกกลับตอนเข้าสู่ระบบและลิงก์ในอีเมลจึงชี้ไปโดเมนเก่าทั้งหมด
- **`config('app.pepper')` ดึงค่าไม่ได้**: ไฟล์กำหนดค่าถูก `require` เข้ามาทั้งไฟล์ ให้อ่านคีย์ด้วย `$config['pepper']`
- **`installed.php` ถูกแพ็กเกจอัปเกรดเขียนทับ**: เท่ากับติดตั้งใหม่ — ฐานข้อมูลเชื่อมไม่ได้และ `pepper` เปลี่ยนไป

## รายการตรวจสอบ

- [ ] `.env` และ `installed.php` อยู่ในแบ็กอัปทั้งคู่
- [ ] `base_url` ตรงกับที่อยู่จริง (รวม https)
- [ ] `APP_PEPPER` เก็บไว้ในที่ปลอดภัย
- [ ] `APP_DEBUG` ปิดอยู่บนโปรดักชัน
- [ ] หลังแก้การกำหนดค่า ตรวจสอบด้วย `/api/version` แล้ว
