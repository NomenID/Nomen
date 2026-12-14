# ฮุก: อีเมลและการแจ้งเตือน

> หน้านี้สร้างโดย `code-scripts/docgen.php`; สร้างใหม่หลังจากแก้ไขโค้ด — การแก้ไขด้วยมือจะถูกเขียนทับ
>
> ที่มา: `docs-internal/docmeta/hooks.json` และจุดเรียก `Hooks::filter` / `Hooks::emit` ในโค้ด

## ฮุกในกลุ่มนี้

| ฮุก | ประเภท | อาร์กิวเมนต์ | เมื่อใด |
|---|---|---|---|
| `email.sending` | filter | payload (to / subject / body), embedded | ก่อนการส่ง SMTP จริง; แถวลำดับที่ส่งกลับจะแทนที่มัน |
| `email.sent` | run | to, subject, ok, error | หลังจากการส่ง SMTP เสร็จสิ้น (เกิดขึ้นทั้งเมื่อสำเร็จหรือเมื่อเกิดข้อผิดพลาด); SMTP ที่ไม่ได้ตั้งค่า / vendor ที่หายไปก็ถือเป็น `ok=false` เช่นกัน |
| `notification.created` | run | userId, category, title, body, notificationId | หลังจากเก็บการแจ้งเตือนในเว็บไซต์แล้ว ก่อนที่จะส่งอีเมล |

## จุดเรียก

### email.sending

- ประเภท: filter
- อาร์กิวเมนต์: payload (to / subject / body), embedded
- เมื่อใด: ก่อนการส่ง SMTP จริง; แถวลำดับที่ส่งกลับจะแทนที่มัน
- จุดเรียก:
  - `src/Email.php` (filter)

### email.sent

- ประเภท: run
- อาร์กิวเมนต์: to, subject, ok, error
- เมื่อใด: หลังจากการส่ง SMTP เสร็จสิ้น (เกิดขึ้นทั้งเมื่อสำเร็จหรือเมื่อเกิดข้อผิดพลาด); SMTP ที่ไม่ได้ตั้งค่า / vendor ที่หายไปก็ถือเป็น `ok=false` เช่นกัน
- จุดเรียก:
  - `src/Email.php` (run)

### notification.created

- ประเภท: run
- อาร์กิวเมนต์: userId, category, title, body, notificationId
- เมื่อใด: หลังจากเก็บการแจ้งเตือนในเว็บไซต์แล้ว ก่อนที่จะส่งอีเมล
- จุดเรียก:
  - `src/NotificationHelper.php` (run)

