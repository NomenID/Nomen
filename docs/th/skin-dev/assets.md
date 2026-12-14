<h1>ทรัพยากรแบบสแตติก</h1>

CSS / JS ของสกินอยู่ในไดเรกทอรี `assets/` ของสกินเอง และถูกให้บริการผ่านเส้นทาง `/skin-assets/<slug>/` ของแกนกลาง พร้อมแฮชของเนื้อหาและแคช 7 วัน อย่าคัดลอกไฟล์ไปที่ `public/assets/skins/` อีกต่อไป

CSS ของแกนกลางอยู่ใน `public/css/` และใช้ร่วมกันโดยทุกสกิน **สกินไม่ควรแก้ไขไฟล์ของแกนกลาง** เพราะจะถูกเขียนทับเมื่ออัปเกรด

## วางเป็นไฟล์

```
skins/example/
├── skin.json
├── layouts/default.php
└── assets/
    ├── skin.css
    └── skin.js
```

ในเลย์เอาต์ใช้ `Skins::assetUrl()` เพื่อสร้างที่อยู่:

```php
<?php $self = basename(dirname(__DIR__)); ?>
<link rel="stylesheet" href="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.css') ?>">
<script src="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.js') ?>"></script>
```

`?v=` คือ 8 ตัวแรกของ md5 ของเนื้อหาไฟล์ เปลี่ยนอัตโนมัติเมื่อแก้ไฟล์ ไม่ต้องเขียนเอง ทรัพยากรถูกให้บริการเฉพาะเมื่อสกินถูกติดตั้ง (มีไฟล์ `skins/<slug>/skin.json`); path traversal และนามสกุลที่ไม่อยู่ในไวต์ลิสต์จะถูกปฏิเสธ ความสามารถนี้ต้องใช้ Nomen 1.14.3+

การปรับเล็ก ๆ ไม่กี่สิบบรรทัดก็สามารถใส่ inline ตรงในเลย์เอาต์ได้ แต่ไม่สามารถแคชได้ และแก้ครั้งหนึ่งหน้าทั้งหน้าใหญ่ขึ้น; สกินที่จริงจังใช้ `assets/` ด้านบน

## ตัวแปร CSS

การเปลี่ยนสีของสกินให้เขียนทับตัวแปรเหล่านี้ อย่าแก้สีในตัวเลือก (selector) แกนกลางกำหนดชุดหนึ่งไว้ใน `public/css/style.css` (ธีมมืดเป็นค่าเริ่มต้น `[data-theme="light"]` ข้างล่างคือธีมสว่าง); สกินเขียนทับ `:root` และ `[data-theme="light"]` สองที่ก็พอ:

```css
:root {
    --color-bg: #0d1117;              /* 页面底色 */
    --color-bg-secondary: #161b22;    /* 卡片、面板 */
    --color-bg-tertiary: #21262d;     /* 更浅一层 */
    --color-border: #30363d;
    --color-border-hover: #484f58;
    --color-text: #e6edf3;
    --color-text-muted: #8b949e;      /* 次要文字 */
    --color-text-subtle: #6e7681;     /* 更弱的说明 */
    --color-primary: #2f81f7;         /* 品牌色 / 主按钮 */
    --color-primary-hover: #1f6feb;
    --color-primary-light: rgba(47, 129, 247, 0.15);
    --color-danger: #f85149;
    --color-success: #3fb950;
    --color-warning: #d29922;
    --color-radius: 8px;
    --color-radius-lg: 12px;
    --font: -apple-system, BlinkMacSystemFont, "Segoe UI", "Noto Sans SC", Helvetica, Arial, sans-serif;
    --font-mono: 'SF Mono', 'Fira Code', 'Cascadia Code', monospace;
}
```

ธีมสว่างเขียน `[data-theme="light"] { --color-bg: #ffffff; ... }` **ต้องให้ครบทั้งสองชุด** ไม่งั้นเมื่อผู้ใช้สลับธีม สีครึ่งหนึ่งจะไม่ตามมา

การใช้งานในคอมโพเนนต์:

```css
.example-card {
    background: var(--color-bg-secondary);
    color: var(--color-text);
    border: 1px solid var(--color-border);
    border-radius: var(--color-radius);
}

.example-card__hint {
    color: var(--color-text-muted);
}
```

เพิ่มค่าสำรอง `var(--color-bg-secondary, #161b22)` จะปลอดภัยกว่า: ถ้าสกินลืมนิยามไว้ สีจะไม่กลายเป็นโปร่งใส

## มืด / สว่าง

- เขียนสีแค่ชุดเดียว = รองรับธีมเดียวเท่านั้น เขียนทั้งสองชุด หรือใช้ตัวแปรทั้งหมด
- ค่าสุดท้ายของธีมเขียนโดยเลย์เอาต์ใน `<html data-theme>`: เมื่อไม่มีค่าที่ผู้ใช้ตั้งไว้จะตามระบบ และผู้ใช้สามารถล็อกธีมสว่าง / มืดได้ CSS ของคอมโพเนนต์รู้จักเฉพาะ `[data-theme="light"]` อย่าฟัง `prefers-color-scheme` เอง ไม่งั้นจะขัดแย้งกับค่าที่ตั้งไว้ในเว็บไซต์
- ป้องกันกระพริบตอนแรกเห็น: ในเลย์เอาต์ ตั้งค่า `data-theme` ด้วยสคริปต์ inline ก่อน CSS (โค้ดนี้อยู่ในสเกเลตัน)

## RTL

ภาษาอาหรับ ฮีบรู และเปอร์เซียต้องถูกมิเรอร์ แกนกลางมี `public/css/rtl.css` โหลดเมื่อเป็นภาษา RTL:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

ใน CSS ของสกินเอง อย่าเขียนพร็อพเพอร์ตี้แบบมีทิศทาง เช่น `margin-left` / `padding-right` ให้ใช้ `margin-inline-start`, `padding-inline-end`,`text-align: start` ถ้าเขียนพร็อพเพอร์ตี้แบบมีทิศทาง ก็ต้องมิเรอร์อีกครั้งใน `rtl.css` และง่ายที่จะพลาด

`<html dir="...">` ถูกสร้างโดยเลย์เอาต์ (`I18n::dir()`) อย่าเขียนตายตัวเป็น `ltr`

## ฟอนต์

`--font` มีฟอนต์สำรองภาษาจีนอยู่แล้ว (`Noto Sans SC`) ถ้าสกินอยากเปลี่ยนฟอนต์:

```css
:root {
    --font: "Inter", -apple-system, "Noto Sans SC", sans-serif;
}
```

ไฟล์ฟอนต์ของตัวเองวางใน `assets/fonts/` และใน CSS ใช้เส้นทางสัมพัทธ์ `url("fonts/foo.woff2")` — CSS ถูกให้บริการจาก `/skin-assets/<slug>/skin.css` ดังนั้นเส้นทางสัมพัทธ์จะตกอยู่ใน `assets/` ของสกินเอง `.woff2` มีลำดับความสำคัญสูงกว่า `.woff` เป็นตัวสำรอง **อย่าใช้ CDN ฟอนต์ภายนอก** บางภูมิภาคโหลดไม่ได้เลย และหน้าจะกระพริบ

## รูปภาพ

- ไอคอนที่สกินใช้ ให้เน้น SVG วางใน `assets/`
- ใน CSS ใช้เส้นทางสัมพัทธ์ `url("images/foo.svg")` หรือใน PHP ใช้ `Skins::assetUrl($self, 'images/foo.svg')` เพื่อสร้างที่อยู่แบบสัมบูรณ์
- รูปตกแต่งใส่ `alt=""` รูปที่มีข้อมูล เขียน `alt` ให้ชัดเจน

## รายการตรวจสอบ

- [ ] ทรัพยากรสร้างด้วย `Skins::assetUrl()` ไม่มีเส้นทาง `/assets/skins/` เขียนด้วยมือ
- [ ] ดูในธีมสว่างแล้ว (ไม่ใช่แค่ทดสอบธีมมืด)
- [ ] ดูในภาษา RTL แล้ว
- [ ] เปิดบนโทรศัพท์แล้ว ไม่มีแถบเลื่อนแนวนอน
- [ ] ไม่ได้แก้ไขไฟล์ใด ๆ ใน `public/css/`
