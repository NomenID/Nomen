<h1>การติดตั้ง</h1>

มีวิธีติดตั้งสองวิธี: วิซาร์ดบนเว็บ (แนะนำ) และบรรทัดคำสั่ง หลังการติดตั้งมีหลายอย่างที่ต้องทำ หากข้ามไปจะทิ้งความเสี่ยงเอาไว้

## ความต้องการของสภาพแวดล้อม

| รายการ | ความต้องการ | คำสั่งตรวจสอบ |
| --- | --- | --- |
| PHP | 8.1.X~PHP 8.5.X | `php -v` |
| เอ็กซ์เทนชัน | `openssl`, `mbstring`, `pdo_mysql` หรือ `pdo_sqlite` | `php -m` |
| เอ็กซ์เทนชันเสริม (ไม่บังคับ) | `gd`, `fileinfo`, `curl`, `redis` | เช่นเดียวกับข้างบน |
| ฐานข้อมูล | MySQL 5.7+ / MariaDB 10.3+ / SQLite 3.35+ | `mysql -V` |
| เว็บเซิร์ฟเวอร์ | nginx (Apache ก็ได้ ตัวอย่างที่ให้เป็นของ nginx) | — |

ถ้าเอ็กซ์เทนชันเสริมขาดไป ฟังก์ชันจะ**ถูกลดระดับ**โดยไม่แจ้งข้อผิดพลาด: ถ้าไม่มี `gd` การอัปโหลดรูปโปรไฟล์ (avatar) จะกลายเป็นการกรอกลิงก์ ถ้าไม่มี `fileinfo` จะตัดสินตามนามสกุลไฟล์ และถ้าไม่มี `redis` เซสชันและแคชจะย้อนกลับไปใช้ไฟล์ `php bin/nomen doctor` จะแสดงความสามารถปัจจุบัน

Argon2 ก็เป็นตัวเลือกเสริม: ถ้า PHP ไม่ได้คอมไพล์ด้วย Argon2 รหัสผ่านจะเปลี่ยนไปใช้ bcrypt โดยอัตโนมัติ และในล็อกจะมีรายการ `[SECURITY] 密码哈希配置已降级` บนโฮสต์ที่หน่วยความจำจำกัดสามารถปรับ `memory_cost` เป็น 19456 (19 MiB) ใน `config/passwords.php` แล้วใช้ Argon2id ต่อไป

## 1. วางไฟล์

```bash
cd /www/wwwroot
unzip nomen-<版本>.zip -d nomenid
```

**web root ต้องชี้ไปที่ `public/` ไม่ใช่ root ของโปรเจกต์** ถ้าชี้ผิด `config/` และ `data/` จะถูกดาวน์โหลดได้ทั้งหมด

```nginx
root /www/wwwroot/nomenid/public;
index index.php;

location / {
    try_files $uri $uri/ /index.php$is_args$args;
}

location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}

location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

ถ้าขาด `try_files` จะเปิดได้เฉพาะหน้าแรก; ถ้าขาด `/plugin-assets/` สไตล์ของปลั๊กอินจะหายหมด; ถ้าขาด `/.well-known/` เอกสาร OIDC discovery จะ 404

## 2. สิทธิ์

```bash
chown -R www:www /www/wwwroot/nomenid
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
chmod -R 775 data public/assets/avatars public/assets/recovery public/assets/develops
```

ไฟล์ที่แตกออกมาจากแพ็กเกจรีลีสมักมีสิทธิ์ 666 **ต้องเปลี่ยนเป็น 644** ไม่งั้นแพเนลและสคริปต์จะแก้ไม่ได้ และไฟล์อาจถูกมองว่าเป็นไฟล์ที่สามารถรันได้

## 3. รันวิซาร์ดการติดตั้ง

เปิด root ของเว็บไซต์ในเบราว์เซอร์ จะถูก 302 ไปที่ `/nomen-install/` ขั้นตอน:

1. **ตรวจสอบสภาพแวดล้อม**: เอ็กซ์เทนชัน สิทธิ์เขียนในโฟลเดอร์ เวอร์ชัน PHP ถ้ามีรายการสีแดงให้แก้ไขก่อน
1. **ฐานข้อมูล**: กรอก host, ชื่อฐานข้อมูล, ผู้ใช้ และรหัสผ่าน **ใช้บัญชีเฉพาะของฐานข้อมูลนี้ อย่าใช้ root**
1. **ข้อมูลเว็บไซต์**: ชื่อเว็บไซต์, ที่อยู่ (ขึ้นต้นด้วย `https://` ไม่มีเครื่องหมาย / ต่อท้าย), ภาษาที่ใช้โดยค่าเริ่มต้น และอนุญาตให้เปลี่ยนภาษาหรือไม่ ขั้นตอนนี้ยังมีสวิตช์ "ที่อยู่สั้น" — ถ้าเซิร์ฟเวอร์ไม่ได้ตั้งค่า pseudo-static ให้ปิดไว้
1. **ผู้ดูแลระบบ**: ผู้ใช้, อีเมล, รหัสผ่าน
1. **เอ็กซ์เทนชัน**: ติ๊กเลือกปลั๊กอินที่ต้องการเปิดใช้งาน
1. **อีเมล**: SMTP ปล่อยว่างก็ได้ ค่อยกรอกเพิ่มในแพเนลทีหลัง
1. **ยืนยัน**: ตรวจดูอีกรอบ แล้วคลิกติดตั้ง

หลังติดตั้งเสร็จให้ลบหรือเปลี่ยนชื่อ `public/nomen-install/` (ไม่บังคับ แต่เว็บไซต์สาธารณะแนะนำให้ลบ)

## 4. หลังติดตั้งต้องทำ

### 1. ตั้งค่า pepper

```env
APP_PEPPER=<64 位随机字符串>
```

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

**พอมีผู้ใช้แล้วห้ามเปลี่ยน pepper อีกเด็ดขาด**: มันมีส่วนใน hash ของรหัสผ่านทั้งหมด ถ้าเปลี่ยนทุกคนจะเข้าสู่ระบบไม่ได้ และไม่สามารถย้อนกลับได้ วิซาร์ดการติดตั้งจะสร้างให้ตัวหนึ่ง แต่**ถ้าเป็นเว็บไซต์เก่าที่ย้ายมาจากโปรแกรมอื่นต้องตรวจสอบการตั้งค่า** ถ้าไม่ได้ตั้ง ผลที่เห็นคือใน error log จะมี `[SECURITY] APP_PEPPER 未配置`

### 2. ปิด debug

```env
APP_DEBUG=0
```

### 3. ตั้งค่า SMTP

ไม่ตั้งก็ใช้งานได้ เพียงแต่ไม่ส่งอีเมล (การยืนยันการสมัคร, การรีเซ็ตรหัสผ่าน และการแจ้งเตือนจะถูกข้ามไปอย่างเงียบ ๆ)

### 4. ตรวจสอบดูรอบหนึ่ง

```bash
php bin/nomen doctor
php bin/nomen plugins list
curl -s https://你的站点/api/version
```

`doctor` จะรายงานการเชื่อมต่อฐานข้อมูล สิทธิ์ของโฟลเดอร์ pepper และเอ็กซ์เทนชันเสริม

ปลั๊กอินอย่าง GeoIP และการค้นหา ต้องมี dependencies เพิ่มเติม (geoip2 / mmdb, โมดูลค้นหาภายนอก) ไม่ติดตั้งก็รันได้ เพียงแต่ฟังก์ชันจะว่างเปล่า วิธีติดตั้งดูที่[ปลั๊กอินทางการ](plugins/index.nomen)

## 5. การติดตั้งด้วยบรรทัดคำสั่ง

ถ้าไม่อยากใช้วิซาร์ดบนเว็บ:

```bash
php bin/nomen install
```

จะถามคำถามเดียวกันแบบโต้ตอบ เหมาะสำหรับการดีพลอยด้วยสคริปต์ หลังติดตั้งก็ทำสี่อย่างเดียวกันกับข้างบน

## 6. การอัปเกรด

ตั้งแต่ 1.9.1 แนะนำให้ใช้ `bin/nomen deploy` มันใช้กฎชุดเดียวกับการอัปเดตอัตโนมัติ: ขั้นแรก dry-run หลังยืนยันแล้วจะสำรองข้อมูลอัตโนมัติ ข้ามไฟล์ส่วนตัวของเว็บไซต์ และรัน migration

```bash
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<版本>.zip
```

ถ้าจะเขียนทับด้วยมือ:

```bash
# 1. 备份
mysqldump --single-transaction -u<用户> -p <库> | gzip > /tmp/nomen-db-$(date +%Y%m%d).sql.gz
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz -C /www/wwwroot nomenid

# 2. 替换文件，排除这些
#    config/installed.php  .env  data/  public/assets/{avatars,recovery,develops}/  config/plugins/
#    config/plugins.php  config/skins.php  public/.user.ini（被 chattr +i 锁着）
#    config/autoupdate.php（改过更新源 / 备份 / 计划的话）
#
#    plugins.php 和 skins.php 里的 enabled 列表是站点配置，不是发行包模板——
#    被包覆盖会把你启用的插件 / 皮肤重置回默认。

# 3. 迁移
php bin/nomen upgrade
php bin/nomen plugins migrate

# 4. 验证
curl -s https://你的站点/api/version
```

ยังสามารถให้เว็บไซต์ใช้[การอัปเดตอัตโนมัติ](ops/auto-update.nomen)เองได้ มันจะสำรองฐานข้อมูลและไฟล์ก่อน แล้วค่อยเขียนทับ, ย้ายข้อมูล และกลับมา

รายละเอียดการอัปเกรดและ "อะไรถือเป็นการเปลี่ยนแปลงที่ทำลายความเข้ากันได้ (breaking change)" ดูใน [ความเข้ากันได้และการอัปเกรด](internals/compatibility.nomen)

## 7. รันในเครื่อง

ไม่ต้องตั้งค่า nginx ก็รันได้ เซิร์ฟเวอร์ในตัวของ PHP ก็เพียงพอ:

```bash
php -S 127.0.0.1:8002 -t public router.php
```

`router.php` จำลอง `try_files` ของ nginx:

```php
<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$target = __DIR__ . '/public' . rtrim($path, '/');
if ($path !== '/' && is_file($target)) {
    return false;
}
// PHP 内置服务器对带扩展名的地址会把 SCRIPT_NAME 设成请求路径本身，
// 真实 nginx 下是 /index.php。不修正的话 /plugin-assets/*.css、/sitemap.xml 会 404。
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
require __DIR__ . '/public/index.php';
```

## การแก้ไขปัญหา

| อาการ | สาเหตุ |
| --- | --- |
| ทุกหน้า 404 มีแต่หน้าแรกเปิดได้ | ขาด `try_files` |
| ที่อยู่ของโฟลเดอร์ (`/w/`) 404 | ใน `try_files` ขาด `$uri/` |
| สไตล์ของปลั๊กอินหายหมด แต่หน้าเปิดได้ | ใน vhost มี `location ~ .*\.(js\|css)?$` กัดกินคำขอก่อน PHP ให้เพิ่ม `^~ /plugin-assets/` |
| 500 และในล็อกมี `[nomen] [xxxxxxxx]` | ใช้เลขนี้ grep error log |
| ถูก 302 ไปที่ `/nomen-install/` ตลอด | ยังไม่สร้าง `config/installed.php` การติดตั้งยังไม่เสร็จ |
| ไม่มีใครเข้าสู่ระบบได้ | pepper เปลี่ยนไป หรือฐานข้อมูลกับ `installed.php` ไม่ใช่ชุดเดียวกัน |
| ตัวอักษรจีนกลายเป็นเครื่องหมายคำถาม | การเชื่อมต่อฐานข้อมูลไม่ใช้ utf8mb4 |

## เช็กลิสต์

- [ ] root ชี้ไปที่ `public/`
- [ ] `try_files` มี `$uri/` และปล่อยผ่าน `/plugin-assets/` กับ `/.well-known/`
- [ ] เจ้าของไฟล์ `www:www`, 644 โฟลเดอร์ที่เขียนได้ 775
- [ ] `APP_PEPPER` เป็นค่าสุ่มและเก็บไว้ในที่ปลอดภัย
- [ ] `APP_DEBUG` ปิดอยู่
- [ ] SMTP ตั้งแล้ว (หรือตั้งใจไม่ส่งอีเมลอย่างชัดเจน)
- [ ] `/api/version` ตอบกลับได้
- [ ] ตั้งสคริปต์สำรองข้อมูลไว้
