<h1>เทมเพลตและแอสเซต</h1>

HTML ของปลั๊กอินมีทางออกเพียงสองทาง: ไฟล์ PHP ใน `templates/` หรือต่อสตริงตรง ๆ ในฟังก์ชันจัดการ **HTML ที่เกินยี่สิบบรรทัดอย่าต่อสตริง** ใส่ในเทมเพลตแทน เพราะสกินยังกดทับได้

## เทมเพลต

```
plugins/example/
├── templates/
│   ├── status.php        面板正文
│   └── list.php          列表页
├── layouts/
│   └── wide.php          插件自带的布局（可选）
└── assets/
    └── example.css
```

การ render:

```php
Response::view('@example/list', ['rows' => $rows], 'default');   // 套站点默认布局
Response::view('@example/list', ['rows' => $rows], '@example/wide'); // 套插件自己的布局
$html = Response::viewPartial('@example/status', ['rows' => 3]);   // 只要片段，不要布局
```

หลัง `@` คือ slug ของปลั๊กอิน ตัวแปรที่ใช้ได้ในเทมเพลตคือคีย์ในอาร์เรย์ของพารามิเตอร์ตัวที่สอง (ผ่าน `extract()` แล้ว) ดังนั้น:

```php
<?php
/**
 * @var array<int,array<string,string>> $rows
 */
?>
<ul>
    <?php foreach ($rows as $row): ?>
        <li><?= htmlspecialchars($row['title']) ?></li>
    <?php endforeach; ?>
</ul>
```

คอมเมนต์ `@var` ที่ต้นไฟล์เขียนไว้ให้คนอ่าน ไม่จำเป็นต้องมี แต่ PHP เอ็ดดิเตอร์ใช้มันช่วยเติมโค้ดอัตโนมัติ คุ้มที่จะเขียน

**เอาต์พุตทั้งหมดต้อง escape** เทมเพลตเป็น PHP ล้วน ๆ ไม่มีชั้น escape อัตโนมัติ `<?= $row['title'] ?>` ก็คือ XSS

### สกินกดทับได้

ลำดับการค้นหา (`Skins::template()`):

1. สกินปัจจุบัน `skins/<skin>/templates/@example/list.php`
1. สกินเริ่มต้น `skins/<skin>/templates/@example/list.php`
1. ของปลั๊กอินเอง `plugins/example/templates/list.php`

เลย์เอาต์ที่ปลั๊กอินมีเองก็เช่นกัน สกินวางที่ `skins/<skin>/layouts/@example/wide.php` ดังนั้นปลั๊กอินดูแลเนื้อหา สกินดูแลรูปลักษณ์ เมื่อผู้ดูแลไซต์เปลี่ยนสกิน หน้าเพจของปลั๊กอินก็เปลี่ยนตาม

### ส่วนย่อยที่ใช้ร่วมกันอย่าคัดลอกเอง

ส่วนย่อยที่มีอยู่แล้วบนไซต์ให้ใช้ของที่แกนกลางมีให้ อย่าคัดลอกใส่ปลั๊กอินอีกชุด:

```php
require \Nomen\Src\Skins::template('_lang_picker');          // 语言选择器
echo \Nomen\Src\Response::viewPartial('_mobile_menu', [...]); // 移动端抽屉
```

`Skins::template()` คืนค่าเป็น path แล้ว `require` เข้าไป ตัวแปรนำมาจากสโคปปัจจุบัน สกินก็กดทับส่วนย่อยเหล่านี้ได้เหมือนกัน

## แอสเซตสติก

วางใน `plugins/example/assets/` ใช้ `/plugin-assets/<slug>/<path>` ที่แกนกลางลงทะเบียนไว้แล้ว

ประกาศใน manifest ก่อนจะดีที่สุด เลย์เอาต์จะใส่ให้โดยอัตโนมัติ ยังบอกได้อีกด้วยว่าตัวไหนพึ่งพาอะไรและโหลดเฉพาะหน้าไหน:

```json
"assets": {
    "styles": {
        "example.css": {},
        "admin.css": {"when": ["/admin*"]}
    },
    "scripts": {
        "vendor.js": {"priority": 5},
        "example.js": {"deps": ["vendor.js"], "when": ["/special/example", "/example*"]}
    }
}
```

`when` เป็น wildcard สำหรับ path ถ้าเว้นว่างก็คือทั้งไซต์ ดูรายละเอียดฟิลด์ได้ที่[ฟิลด์ของ manifest](manifest.md#assets)

ถ้าต้องตัดสินใจตามค่าที่รู้ตอนรันไทม์ว่าจะโหลดอะไร ให้ไปลงทะเบียนใน `boot`:

```php
public static function boot(): void
{
    $path = rtrim((string)(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: ''), '/') ?: '/';

    if ($path === '/special/example' || str_starts_with($path, '/example')) {
        Plugins::style('example', 'example.css');
    }
}
```

สองวิธีนี้จะรวมกันและตัดตัวซ้ำออก โดยของที่ประกาศใน manifest จะมาก่อน

การดึง URL ของแอสเซต (ใช้ตอนเขียน `<img>` เองในเทมเพลต):

```php
<img src="<?= htmlspecialchars(Plugins::assetUrl('example', 'icon.svg')) ?>" alt="">
```

`assetUrl()` จะสร้าง `/plugin-assets/example/icon.svg?v=<8 ตัวแรกของ hash เนื้อหา>`——เปลี่ยนไฟล์ที่อยู่ก็เปลี่ยน ไม่ต้องแก้ `?v=` เอง

### มีอะไรส่งออกได้บ้าง

| ประเภท | ส่วนขยาย |
| --- | --- |
| สไตล์ | css |
| สคริปต์ | js |
| รูปภาพ | svg png jpg jpeg gif webp ico |
| ฟอนต์ | woff woff2 ttf |
| ข้อมูล | json |

ประเภทอื่น ๆ 404 ทั้งหมด `.php` `.sql` `.env` ฯลฯ ไม่มีทางส่งออก และ path ก็หนีออกนอก `assets/` ไม่ได้

การตอบกลับของแอสเซตจะมีหัว `Cache-Control: public, max-age=604800` (7 วัน) **ถ้าเปลี่ยนไฟล์แต่เลขเวอร์ชันไม่เปลี่ยน** CDN และเบราว์เซอร์อาจยังได้ของเก่าอยู่ เลขเวอร์ชันแบบ mtime ของ `assetUrl()` แก้เรื่องนี้ได้ ถ้าเขียนที่อยู่เองก็เติม `?v=<รหัสสุ่ม 8 ตัว>` เอง

### CSS ใช้ตัวแปรของไซต์

สไตล์ของปลั๊กอินต้องตามโหมดสว่าง/มืดของไซต์ อย่าเขียนสีตายตัว:

```css
.example-card {
    background: var(--color-bg-secondary, #f6f8fa);
    color: var(--color-text, #1f2328);
    border: 1px solid var(--color-border, #d0d7de);
}
```

พารามิเตอร์ตัวที่สองของ `var()` คือค่า fallback ใช้เมื่อสกินไม่ได้นิยามตัวแปรนั้น ตารางตัวแปรเต็ม ๆ ดูได้ที่ [แอสเซตสติกของสกิน](../skin-dev/assets.nomen) สีประจำแบรนด์ใช้แต่งแต้มเท่านั้น อย่าทาเป็นแผ่นทั้งบล็อก

## ต่อเติมให้คอมโพเนนต์อื่น

มีกรณีหนึ่งที่ปลั๊กอินไม่ได้แสดงผลหน้าเพจ แต่ไปต่อเติมความสามารถให้คอมโพเนนต์ตัวหนึ่งของแกนกลาง ข้อตกลงคือ**ออบเจกต์ global + การตรวจสอบความสามารถ** ถ้าแกนกลางหาไม่พบก็ลดระดับลง:

```js
// assets/example-qr.js
window.NomenQr = {
    render: function (uri) {
        return { size: 200, path: '...' };   // 核心拿这两个字段画 <svg>
    }
};
```

ฝั่งแกนกลาง:

```js
if (window.NomenQr && typeof window.NomenQr.render === 'function') {
    // 用插件给的能力
} else {
    // 降级：显示文字让用户手动输
}
```

ตัวอย่างที่มีอยู่คือปลั๊กอิน `totp-qr`: มันวาด QR code สำหรับการยืนยันแบบสองขั้นตอนในเบราว์เซอร์ คีย์ลับไม่หลุดออกนอกไซต์ ถ้าไม่ได้ติดตั้งปลั๊กอินนี้ หน้าการตั้งค่าจะแสดงแค่ข้อความคีย์ เวลาเขียนปลั๊กอินแบบนี้อย่าลืมว่า**แกนกลางต้องทำงานได้แม้ไม่รู้ว่ามีคุณอยู่** อย่าให้พอขาดปลั๊กอินแล้วกลายเป็นหน้าว่างเปล่า

## รายการตรวจสอบ

- [ ] `<?=` ทุกตัวในเทมเพลตมี `htmlspecialchars()`
- [ ] `@<slug>` ตรงกับชื่อโฟลเดอร์
- [ ] แอสเซตทั้งหมดลงทะเบียนด้วย `Plugins::style()` / `script()` แล้ว ไม่มีการเขียน `<link>` เองในเทมเพลต
- [ ] สีใช้ตัวแปร CSS และลองทั้งโหมดสว่างและมืดแล้ว
- [ ] เปิดดูบนมือถือแล้ว (หน้า list ของปลั๊กอินล้นแนวนอนได้ง่ายที่สุด)
