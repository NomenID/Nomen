# config/passwords.php

> หน้านี้สร้างโดย `code-scripts/docgen.php`; หลังแก้โค้ดให้สร้างใหม่ได้เลย — การแก้ด้วยมือจะถูกเขียนทับ
>
> ที่มา: `config/passwords.php`

การแฮชรหัสผ่าน โดยค่าเริ่มต้นจะเลือก Argon2id อัตโนมัติตามความสามารถของโฮสต์; เมื่อ PHP ไม่มี Argon2 หรือ `memory_limit` ไม่พอ จะสลับไปใช้ bcrypt อัตโนมัติ การเปลี่ยนแปลงมีผลกับแฮชใหม่ที่เขียนหลังจากนั้นเท่านั้น แฮชเดิมจะถูกเขียนใหม่โดยอัตโนมัติเมื่อผู้ใช้เข้าสู่ระบบครั้งต่อไปตาม `upgrade`

รวม 3 รายการ

## รายการกำหนดค่า

| คีย์ | ตัวแปรสภาพแวดล้อม | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|
| `algorithm` | — | auto | auto (default; use Argon2id when available and memory allows) / argon2id / bcrypt |
| `options` | — | อาร์เรย์ว่าง | Options passed to password_hash. Empty = PHP defaults (argon2id 64 MiB / 4 passes / 1 thread, bcrypt cost 12). |
| `upgrade` | — | on_login | on_login (default; rehash old algorithms/options on successful sign-in) / off (wait for a password change) |
