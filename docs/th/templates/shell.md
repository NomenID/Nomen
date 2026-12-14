# เทมเพลต: เชลล์ของหน้า

> หน้านี้สร้างโดย `code-scripts/docgen.php`; เมื่อแก้โค้ดแล้วสร้างใหม่ได้เลย การแก้ด้วยมือจะถูกเขียนทับ
>
> ที่มา: จุดเรียกใช้ `Response::view()` ในโค้ดและ `docs-internal/docmeta/templates.json`

### app-shell

เชลล์ของแอปพลิเคชัน Vue ฝั่งฟรอนต์เอนด์ ส่งออกเฉพาะ mount point และข้อมูลเริ่มต้น ส่วนเนื้อหาของหน้าจะถูกจัดการโดยเร้าเตอร์ฝั่งฟรอนต์เอนด์

- ไฟล์: `templates/app-shell.php`
- ตัวแปร: `appProps`, `title`

### admin-shell

เชลล์ของแอปพลิเคชัน Vue ฝั่งแอดมิน เหมือนฟรอนต์เอนด์ คือ mount point + ข้อมูลเริ่มต้น เลย์เอาต์มาจาก `admin-app.php` ของสกิน

- ไฟล์: `templates/admin-shell.php`
- ตัวแปร: `appProps`

### special

เชลล์ของหน้าพิเศษ หน้าของเวอร์ชัน หน้าลิขสิทธิ์ หน้าปลั๊กอิน — หน้าทั้งหมดใน `/special/<slug>` ใช้เลเยอร์นี้

- ไฟล์: `templates/special.php`
- ตัวแปร: `title`, `body`, `n`, `name`, `extraCss`
  - `hideTitle`: ส่ง true เพื่อไม่ให้เรนเดอร์หัวข้อหน้า (ปลั๊กอิน Pages ใช้ตัวนี้)
  - `pageClass`: class ที่เพิ่มลงในคอนเทนเนอร์ เช่น `special-page--docs`
  - `extraCss`: อาร์เรย์ของที่อยู่ stylesheet เพิ่มเติม
