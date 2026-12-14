# เอกสารอ้างอิงเทมเพลต

เทมเพลตหลักอยู่ใน `templates/`; สกินสามารถเขียนทับไฟล์ชื่อเดียวกันได้ (`skins/<slug>/templates/`). คอลัมน์ตัวแปรนับเฉพาะจุดเรียกใช้ `Response::view('<เทมเพลต>', [...])` ใน**โค้ดหลัก**: เมื่อปลั๊กอินเรียกเทมเพลตเดียวกันมันจะส่งตัวแปรของตัวเอง ซึ่งไม่ถูกนับ. ถ้าคีย์หายไปจากรายการ หน้าจะแสดงเป็น undefined.

| กลุ่ม | เทมเพลต |
|---|---|
| การลงชื่อเข้าและลงทะเบียน | [login](auth.md) |
| การลงชื่อเข้าและลงทะเบียน | [register](auth.md) |
| การลงชื่อเข้าและลงทะเบียน | [register-verify](auth.md) |
| การลงชื่อเข้าและลงทะเบียน | [activate](auth.md) |
| การลงชื่อเข้าและลงทะเบียน | [2fa-verify](auth.md) |
| การลงชื่อเข้าและลงทะเบียน | [authorize](auth.md) |
| การลงชื่อเข้าและลงทะเบียน | [fast-pass](auth.md) |
| การกู้คืนบัญชี | [recovery](recovery.md) |
| การกู้คืนบัญชี | [recovery-family](recovery.md) |
| การกู้คืนบัญชี | [recovery-secure](recovery.md) |
| การกู้คืนบัญชี | [recovery-sent](recovery.md) |
| โครงหน้าต่าง | [app-shell](shell.md) |
| โครงหน้าต่าง | [admin-shell](shell.md) |
| โครงหน้าต่าง | [special](shell.md) |
| หน้าแรก | [home](home.md) |
| หน้าแรก | [home-page](home.md) |
| หน้าแรก | [home-custom](home.md) |
| ส่วนย่อยที่ใช้ร่วมกัน | [_email_list](partial.md) |
| ส่วนย่อยที่ใช้ร่วมกัน | [_lang_picker](partial.md) |
| ส่วนย่อยที่ใช้ร่วมกัน | [_mobile_menu](partial.md) |
| ส่วนย่อยที่ใช้ร่วมกัน | [_site_sky](partial.md) |
