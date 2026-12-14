# config/email.php

> หน้านี้สร้างโดย `code-scripts/docgen.php`; หลังแก้โค้ดให้สร้างใหม่ — การแก้ด้วยมือจะถูกเขียนทับ
>
> ที่มา: `config/email.php`

การกำหนดค่าการส่ง SMTP หากปล่อยทั้งบล็อกว่าง จะไม่มีการส่งอีเมล: การเปิดใช้งานการสมัคร การกู้คืนรหัสผ่าน และอีเมลแจ้งเตือนจะถูกข้ามอย่างเงียบ ๆ และฟีเจอร์เองไม่ได้รับผลกระทบ

รวม 7 รายการ

## รายการกำหนดค่า

| คีย์ | ตัวแปรสภาพแวดล้อม | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|
| `host` | `SMTP_HOST` | '' | — |
| `port` | `SMTP_PORT` | 587 | — |
| `username` | `SMTP_USERNAME` | '' | — |
| `password` | `SMTP_PASSWORD` | '' | — |
| `from_email` | `SMTP_FROM_EMAIL` | '' | — |
| `from_name` | `SMTP_FROM_NAME` | — | — |
| `encryption` | `SMTP_ENCRYPTION` | tls | — |
