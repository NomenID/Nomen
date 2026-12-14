# เทมเพลต: หน้าแรก

> หน้าเว็บนี้สร้างโดย `code-scripts/docgen.php`; กรุณาสร้างใหม่หลังจากแก้ไขโค้ด — การแก้ไขด้วยมือจะถูกเขียนทับ
>
> ที่มา: จุดเรียกใช้ `Response::view()` ในโค้ดและ `docs-internal/docmeta/templates.json`

### home

หน้าแรกเริ่มต้น เอาต์พุต PHP ล้วน; ชื่อเรื่อง คำโปรย และปุ่มอ่านจากตั้งค่าไซต์ และส่วนเนื้อหาถูกกำหนดโดยฮุค `homepage.sections`

- ไฟล์: `templates/home.php`
- ตัวแปร: `home`, `brand`, `urls`, `links`

### home-page

ตัวครอบเมื่อหน้าแรกชี้ไปที่หน้า Pages วางเนื้อหาของหน้าไว้ในเปลือกของไซต์โดยไม่จัดวางเพิ่มเติม

- ไฟล์: `templates/home-page.php`
- ตัวแปร: `page`, `html`

### home-custom

ตัวครอบสำหรับเทมเพลตหน้าแรกแบบกำหนดเอง HTML ที่ส่งกลับโดย `config/home-*.php` ถูกฝังโดยตรง; ไซต์ทางการใช้มันเพื่อติดตั้ง `home-nomenid.php`

- ไฟล์: `templates/home-custom.php`
- ตัวแปร: `body`
