<h1>รีเวิร์สพร็อกซีและ CDN</h1>

การวางไว้หลัง nginx + Cloudflare เป็นการติดตั้งที่พบบ่อยที่สุด หน้านี้คือ "จุดที่ต้องตั้งค่าให้เข้ากัน" และ "จุดที่ควรไปดูเมื่อเกิดเรื่องไม่ปกติ"

## root ต้องจุดไปที่ public

```nginx
root /www/wwwroot/nomenid/public;
index index.php;
```

**`root` ต้องเป็น `public/`** ไม่ใช่รากของโปรเจกต์ ใต้รากของโปรเจกต์มี `config/` `docs/` `data/` หากจุดผิดตำแหน่ง รหัสผ่านและคอนฟิกของทั้งเว็บไซต์ จะถูกดาวน์โหลดได้

## URL แบบรีไรต์

```nginx
location / {
    try_files $uri $uri/ /index.php$is_args$args;
}
```

- หากไม่มี `try_files`: มีแต่หน้าแรกที่เปิดได้ `/login` จะ 404 ทั้งหมด
- หากไม่มี `$uri/`: ที่อยู่แบบ directory (`/w/`) จะ 404
- BaoTa: ตั้งค่าเว็บไซต์ → URL แบบรีไรต์ แล้ววางโค้ดชุดนี้ลงไป

เว็บไซต์ที่ไม่ใช้รีไรต์ ให้ตั้งค่า `app.pretty_urls` ใน `config/installed.php` เป็น `false` แล้วใช้ `index.php?page=` แทน

## สองเส้นทางที่ต้องปล่อยผ่าน

```nginx
location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}

location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

**`/plugin-assets/`**: vhost ของหลายๆ panel มี `location ~ .*\.(js|css)?$` อยู่ในตัว ซึ่งจะไปค้นหา `/plugin-assets/xxx/portal.css` บนดิสก์ก่อน PHP หากไม่พบก็จะตอบ 404 ปรากฏการณ์คือ "หน้าเปิดได้ แต่ style และ script ของปลั๊กอินหายไปหมด" การ match ด้วย prefix `^~` มีลำดับความสำคัญเหนือ regex จึงมั่นใจได้ว่ายังไงก็ต้องเข้าถึง PHP

**`/.well-known/`**: เป็นเอกสาร discovery ของ OIDC หากไม่ปล่อยผ่าน ปรากฏการณ์คือ "เอกสาร discovery 404 แต่ endpoint OAuth อื่นๆ ทำงานปกติ" — ผู้ที่เชื่อมต่อเข้ามา จะสะดุดตั้งแต่ขั้นแรก และดูเหมือนยังไม่ได้ implement OIDC

## IP จริง

เซสชัน การจำกัดความถี่ และการป้องกันการเข้าสู่ระบบคำนวณจาก IP เมื่อมี CDN อยู่ข้างหน้า PHP จะเห็นแต่ IP ของ CDN ซึ่งก็เหมือนทั้งเว็บไซต์ใช้ถังจำกัดความถี่ร่วมกันใบเดียว

```nginx
set_real_ip_from 173.245.48.0/20;   # Cloudflare 网段，按官方列表补全
real_ip_header CF-Connecting-IP;
```

เมื่อตั้งค่าเสร็จ ให้สุ่มตรวจหนึ่งรายการใน log เพื่อยืนยันว่าเก็บ IP ของผู้เยี่ยมชมไว้ **อย่าเชื่อส่วนแรกของ `X-Forwarded-For`** เพราะ client จะเขียนอะไรก็ได้ Cloudflare จะใส่ IP จริงไว้ใน `CF-Connecting-IP`

กับดักที่เกี่ยวกับการจำกัดความถี่: `login_ip_hard_limit` คือ 20 ครั้งต่อนาที เมื่อ CDN ไม่ส่งต่อ IP จริง คนทั้งออฟฟิศเข้าสู่ระบบพร้อมกันก็อาจทำให้ถูกจำกัดได้

## แคช

| เนื้อหา | ควรแคชหรือไม่ |
| --- | --- |
| หน้า HTML | ไม่แคช (dynamic มีสถานะเซสชัน) |
| `/css/*` `/js/*` `/assets/*` | แคช เปลี่ยนเวอร์ชันด้วย `?v=` |
| `/plugin-assets/*` | แคช เวอร์ชันคือเวลาที่แก้ไขไฟล์ |
| `/.well-known/*` | แคชระยะสั้น (5 นาที) ก็พอ |
| `/oauth/*` `/api/*` | ห้ามแคชเด็ดขาด |

Cloudflare แคชคำตอบที่มีนามสกุลเหมือน static resource อยู่แล้วโดยค่าเริ่มต้น **วิธีดูว่าที่อยู่หนึ่งๆ มาจากแคชหรือไปต้นทาง**:

```bash
curl -skI -A 'Mozilla/5.0' https://example.com/css/style.css
# 看 cf-cache-status: HIT / MISS / BYPASS / DYNAMIC
```

`BYPASS` ไม่ใช่ข้อผิดพลาด หมายความว่าครั้งนี้ไม่ได้ผ่านแคช แต่ไปที่ต้นทาง `DYNAMIC` คือเนื้อหาแบบ dynamic ที่ไม่แคช

**404 ก็ถูกแคชได้** (เมื่อต้นทางตอบ 404 พร้อม `Cache-Control`) หลังแก้ไขแล้วที่อยู่เดิมยัง 404 อยู่ ให้ดู `cf-cache-status` ก่อน วิธีหลีกคือเปลี่ยน `?v=` ให้ URL เปลี่ยนไป

เมื่อ static resource มี `Set-Cookie` (บาง WAF จะใส่ให้) CF จะไม่แคช ซึ่งเป็นพฤติกรรมของ WAF ใน panel ไม่ใช่ปัญหาของ Nomen

## HTTPS

- ทั้งเว็บใช้ HTTPS และ HTTP ให้ 301 ไปที่ HTTPS `base_url` กรอก `https://`
- `webauthn_origin` ต้องตรงกับแถบที่อยู่ของเบราว์เซอร์ ไม่งั้นการลงทะเบียน biometric จะล้มเหลว (`SecurityError`)
- `redirect_uri` ของ OAuth ก็ต้องเป็น https เช่นกัน (ยกเว้น `localhost`)

## การติดตั้งบนเส้นทางย่อย (subpath)

**ไม่แนะนำ** แต่ใช้ได้:

```nginx
location /nomen/ {
    alias /www/wwwroot/nomen/public/;
    try_files $uri $uri/ /nomen/index.php$is_args$args;
}
```

ต้องแก้ `base_url` ใน `config/brand.php` ให้ใส่ `/nomen` ด้วย ไม่งั้นลิงก์ที่สร้างขึ้น canonical และ OAuth callback จะชี้ไปที่ root path หลายจุดต่อ path แบบ absolute ใต้เส้นทางย่อยจึงพลาดได้ง่าย ถ้าใช้ subdomain ได้ก็ใช้ subdomain ไปเลย

## สิทธิ์ของไฟล์

```bash
chown -R www:www /www/wwwroot/<站点>
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
```

directory ที่ต้องเขียนได้: `data/` `public/assets/{avatars,recovery,develops}/` `public/assets/skins/` ไฟล์ที่แกะออกจากแพ็คเกจมักเป็น 666 ให้เปลี่ยนเป็น 644 ทั้งหมดก่อนขึ้นใช้งานจริง

## การบล็อกที่พบบ่อยจาก panel

- **`.user.ini` ถูก `chattr +i` ล็อก**: `rsync --delete` จะขึ้น error หมายเลข 23 ให้แยกไฟล์นี้ออกตอน deploy
- **กฎไฟล์ที่อ่อนไหวบล็อกตามส่วนท้าย**: ที่อยู่แบบ `/license` `/w/changelog` อาจโดนกฎ หน้าเว็บมีเนื้อหาแต่ status code เป็น 404 ส่วนที่ปล่อยผ่านเขียนไว้ใน extension conf ของเว็บไซต์
- **panel ใช้เขียนทับ vhost**: หลังจากแก้ตั้งค่าเว็บไซต์ใน panel แล้วให้ `grep` ดูว่าหลายส่วนข้างบนยังอยู่หรือไม่

## Checklist

- [ ] root ชี้ไปที่ `public/`
- [ ] `try_files` มี `$uri/`
- [ ] ปล่อยผ่าน `/plugin-assets/` และ `/.well-known/`
- [ ] CDN ส่งต่อ IP จริง
- [ ] HTML ไม่แคช static resource มี `?v=`
- [ ] `base_url` / `webauthn_origin` ตรงกับที่อยู่จริง
- [ ] owner ของไฟล์คือ `www:www` ไฟล์ 644 directory 755
