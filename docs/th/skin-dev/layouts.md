<h1>เลย์เอาต์</h1>

เลย์เอาต์คือเปลือกหุ้มของหน้า: `<html>`, head, ส่วนหัว, ส่วนท้าย และสคริปต์ เทมเพลตหลักรับผิดชอบเฉพาะเนื้อหา `Response::view()` แสดงเนื้อหา เป็นสตริงแล้วใส่เข้าไปใน `$content` จากนั้น `require` โหลดเลย์เอาต์

เลย์เอาต์ทั้งสามมีหน้าที่ต่างกัน และวิธีเขียนก็ต่างกัน:

| เลย์เอาต์ | ลักษณะ |
| --- | --- |
| `default` | เอาต์พุต PHP แบบเต็ม: เมนูส่วนหัว ส่วนท้าย เมนูม้วนบนมือถือ และสคริปต์อยู่ตรงนี้ทั้งหมด |
| `app` | มีเฉพาะจุด mount และทรัพยากร เปลือก UI ถูกเรนเดอร์โดยคอมโพเนนต์ frontend |
| `admin-app` | เหมือนกัน ใช้สำหรับแผงผู้ดูแล |

## เลย์เอาต์ default

โครงสร้างโครงกระดูกของเวอร์ชันโครงกระดูก (`layouts/default.php`):

```php
<?php $brand = \Nomen\Src\Brand::all(); ?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars(\Nomen\Src\I18n::code()) ?>" dir="<?= \Nomen\Src\I18n::dir() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="canonical" href="...">
    <title>...</title>
    <link rel="stylesheet" href="/css/style.css?v=k2f9xw6t">
    <?php foreach (\Nomen\Src\Plugins::styles() as $href): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars($href) ?>">
    <?php endforeach; ?>
    <?= \Nomen\Src\Hooks::filter('layout.head', '', 'default') ?>
</head>
<body>
    <?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'default') ?>

    <header>... 导航 ...</header>

    <main><?= $content ?></main>

    <?php \Nomen\Src\Footer::render('default'); ?>

    <script src="<?= \Nomen\Src\I18n::catalogUrl() ?>"></script>
    <script src="/js/app.js?v=kbjnj594"></script>
    <?php foreach (\Nomen\Src\Plugins::scripts() as $src): ?>
        <script src="<?= htmlspecialchars($src) ?>"></script>
    <?php endforeach; ?>
    <?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'default') ?>
    <?= \Nomen\Src\Csrf::field() ?>
</body>
</html>
```

### สี่บรรทัดที่ห้ามขาด

```php
<?= \Nomen\Src\Hooks::filter('layout.head', '', 'default') ?>
<?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'default') ?>
<?= $content ?>
<?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'default') ?>
```

- `layout.head` รับผิดชอบเอาต์พุต meta ของ generator / เวอร์ชัน / สกิน / ภาษาจากแกนกลาง พร้อมกับเนื้อหา head ของปลั๊กอิน ถ้าขาดบรรทัดนี้ แท็กพวกนั้นจะหาย
- `body.start` / `body.end` คือจุดที่ปลั๊กอินเพิ่มสคริปต์และเลเยอร์ลอย
- อาร์กิวเมนต์ที่สามคือชื่อเลย์เอาต์ (`default` / `app` / `admin`) ปลั๊กอินใช้มันเพื่อแยกแยะว่าอันนี้เพิ่มเฉพาะในเลย์เอาต์ app

`Csrf::field()` เอาต์พุตฟิลด์ซ่อน CSRF ระดับโลก สคริปต์ frontend เอา token จากตรงนี้ **อย่าข้าม**

### มีตัวแปรอะไรบ้าง

| ตัวแปร | คำอธิบาย |
| --- | --- |
| `$content` | เนื้อหาหน้า ต้องเอาต์พุต |
| `$title` | ชื่อหน้า อาจไม่ถูกตั้งค่า |
| `$extraCss` | อาร์เรย์ของ URL สไตล์เพิ่มเติม อาจไม่มี |
| `$extraJs` | URL ของสคริปต์เพิ่มเติม อาจไม่มี |

วิธีประกอบ `$title` เหมือนกับแกนกลาง:

```php
<?php $pageTitle = $title ?? $brand['name']; ?>
<title><?= htmlspecialchars($pageTitle === $brand['name'] ? $pageTitle : "$pageTitle - " . $brand['name']) ?></title>
```

### เมนูนำทาง

รายการเมนูได้จาก `Nav::items($userId)` ทั้งแกนกลางและปลั๊กอินจะเพิ่มเข้าไป อย่าเขียนตายตัวในเลย์เอาต์:

```php
<?php
$navUserId = \Nomen\Src\Session::get('user_id');
$navUserId = $navUserId ? (int)$navUserId : null;
$navItems = \Nomen\Src\Nav::items($navUserId);
?>
<?php foreach ($navItems as $item): ?>
    <a href="<?= htmlspecialchars($item['href']) ?>"><?= htmlspecialchars($item['label']) ?></a>
<?php endforeach; ?>
```

แต่ละรายการมี `key` / `href` / `label` / `icon` `key` ใช้สำหรับจัดการพิเศษ (เช่น จำนวนข้อความที่ยังไม่อ่านใน `notifications`)

### ส่วนท้าย

```php
<?php \Nomen\Src\Footer::render('default'); ?>
```

มันจะหาค่า `config/footer.php` ก่อน (เจ้าของไซต์แก้ไฟล์นี้) ถ้าไม่มีก็ใช้ `partials/footer.php` ของสกินปัจจุบัน ดังนั้น**สกินต้องมี `partials/footer.php`** ไม่งั้นส่วนท้ายจะว่างเปล่าเมื่อเจ้าของไซต์ไม่ได้ตั้งค่า

ตัวแปรที่ใช้ได้ในแฟรกเมนต์: `$brand`, `$links`, `$layout`

### ภาษาและ RTL

```php
<html lang="<?= htmlspecialchars(\Nomen\Src\I18n::code()) ?>" dir="<?= \Nomen\Src\I18n::dir() ?>">
```

ภาษาที่เป็น RTL ต้องโหลดสไตล์แบบกระจกเงา:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

ตัวเลือกภาษาแสดงเฉพาะเมื่ออนุญาตให้สลับภาษา:

```php
<?php if (\Nomen\Src\I18n::switchingAllowed()): require \Nomen\Src\Skins::template('_lang_picker'); endif; ?>
```

### เมนูม้วนบนมือถือ

`_mobile_menu` เป็นแฟรกเมนต์ของแกนกลาง สกินสามารถเขียนทับได้ วิธีใช้:

```php
<?= \Nomen\Src\Response::viewPartial('_mobile_menu', [
    'menuLinks' => $drawerLinks,     // ['href' => ..., 'label' => ...] 或 ['type' => 'divider']
    'menuUser'  => ['name' => ..., 'avatar' => ...],
]) ?>
```

ไม่ต้องการเมนูม้วนก็ไม่ต้องเอาต์พุตเลย แกนกลางไม่พึ่งพามันที่อื่น

### สลับธีม

ใน `app.js` ของแกนกลางมี `toggleTheme()` แค่เพิ่มปุ่มในเลย์เอาต์ก็ใช้ได้:

```php
<button type="button" onclick="toggleTheme()" title="<?= t('Switch theme') ?>">…</button>
```

อย่าให้หน้าจอแรกกะพริบ: ตั้งค่า `data-theme` ด้วยสคริปต์ inline ก่อน CSS (โครงกระดูกและสกินทางการมีโค้ดนี้อยู่แล้ว ลอกมาใช้ได้)

## เลย์เอาต์ app / admin-app

สองตัวนี้เอาต์พุตเฉพาะโครงร่างเอกสารและทรัพยากร หน้าตา UI ถูกเรนเดอร์โดย frontend:

```php
<body>
    <?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'app') ?>
    <?= $content ?>
    <script src="<?= \Nomen\Src\I18n::catalogUrl() ?>"></script>
    <?= \Nomen\Src\ViteAssets::entry('src/entries/app.js') ?>
    <?php foreach (\Nomen\Src\Plugins::scripts() as $src): ?>
        <script src="<?= htmlspecialchars($src) ?>"></script>
    <?php endforeach; ?>
    <?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'app') ?>
</body>
```

- `ViteAssets::entry()` หาชื่อไฟล์ที่มี hash ที่ถูกต้องจากผล build อย่าเขียน `/assets/dist/app-xxxx.js` ด้วยมือ
- ฝั่งแผงผู้ดูแลเปลี่ยนเป็น `src/entries/admin.js` แล้วเพิ่ม `admin.css` ลงใน head
- สองหน้านี้**อย่า**เอาต์พุตส่วนหัวและส่วนท้าย PHP คอมโพเนนต์ Vue วาดเอง ถ้าเพิ่มเมนูซ้ำจะซ้อนกันเป็นสองชั้น
- เพิ่ม `<meta name="robots" content="noindex">` หน้าหลังเข้าสู่ระบบไม่ควรถูกจัดทำดัชนี

## รายการตรวจสอบ

- [ ] เลย์เอาต์ทั้งสามอยู่ครบ
- [ ] เรียกฮุค `layout.*` ทั้งสามตัวแล้ว อาร์กิวเมนต์ที่สามเขียนถูกต้อง
- [ ] เอาต์พุต `$content` แล้ว
- [ ] `Csrf::field()` อยู่ก่อน `</body>`
- [ ] เรียก `Footer::render()` แล้ว และ `partials/footer.php` มีอยู่
- [ ] วนลูป `Plugins::styles()` / `scripts()` และเอาต์พุตแล้ว (ทรัพยากรปลั๊กอินโหลดผ่านตรงนี้)
- [ ] สไตล์ RTL ต่อเข้ากันแล้ว
- [ ] เมนูบนมือถือไม่เบียดกันเป็นก้อน
