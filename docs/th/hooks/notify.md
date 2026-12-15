# ฮุก: อีเมลและการแจ้งเตือน

> หน้านี้สร้างโดย `code-scripts/docgen.php`; สร้างใหม่หลังจากแก้ไขโค้ด — การแก้ไขด้วยมือจะถูกเขียนทับ
>
> ที่มา: `docs-internal/docmeta/hooks.json` และจุดเรียก `Hooks::filter` / `Hooks::emit` ในโค้ด

## ฮุกในกลุ่มนี้

| ฮุก | ประเภท | อาร์กิวเมนต์ | เมื่อใด |
|---|---|---|---|
| `email.recipients` | filter | to, subject | `Email::sendDetailed()` หลัง `email.sending` และก่อนตรวจสอบแฟล็กการระงับและการจัดส่ง; `to` คือที่อยู่ผู้รับปัจจุบัน การคืนสตริงที่ไม่ว่างสามารถเปลี่ยนปลายทางได้ (เช่น ในสภาพแวดล้อมทดสอบเปลี่ยนทั้งหมดไปที่อีเมลเดียว) |
| `email.sending` | filter | payload (to / subject / body), embedded | ก่อนการส่ง SMTP จริง; แถวลำดับที่ส่งกลับจะแทนที่มัน |
| `email.sent` | run | to, subject, ok, error | หลังจากการส่ง SMTP เสร็จสิ้น (เกิดขึ้นทั้งเมื่อสำเร็จหรือเมื่อเกิดข้อผิดพลาด); SMTP ที่ไม่ได้ตั้งค่า / vendor ที่หายไปก็ถือเป็น `ok=false` เช่นกัน |
| `email.template.data` | filter | opts, locale | `EmailTemplate::render()` ก่อนแปลข้อความและประกอบ HTML; `opts` คือ title / subtitle / preheader / badge / blocks / button / footnote / prefs_url และ `locale` คือภาษาของผู้รับ คืนอาร์เรย์เพื่อแทนที่ข้อมูลเทมเพลต |
| `notification.created` | run | userId, category, title, body, notificationId | หลังจากเก็บการแจ้งเตือนในเว็บไซต์แล้ว ก่อนที่จะส่งอีเมล |
| `notification.recipient` | filter | to, userId, context | หลังการแจ้งเตือนของระบบจะส่งอีเมลและที่อยู่ผู้รับถูกระบุแล้ว (รวมถึงบัญชีผู้เยาว์ที่ส่งต่อไปยังอีเมลผู้ปกครอง); `context` มี category / title / email คืนสตริงที่ไม่ว่างเพื่อแทนที่ที่อยู่ผู้รับ |

## จุดเรียก

### email.recipients

- ประเภท: filter
- อาร์กิวเมนต์: to, subject
- เมื่อใด: `Email::sendDetailed()` หลัง `email.sending` และก่อนตรวจสอบแฟล็กการระงับและการจัดส่ง; `to` คือที่อยู่ผู้รับปัจจุบัน การคืนสตริงที่ไม่ว่างสามารถเปลี่ยนปลายทางได้ (เช่น ในสภาพแวดล้อมทดสอบเปลี่ยนทั้งหมดไปที่อีเมลเดียว)
- จุดเรียก:
  - `src/Email.php` (filter)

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

### email.template.data

- ประเภท: filter
- อาร์กิวเมนต์: opts, locale
- เมื่อใด: `EmailTemplate::render()` ก่อนแปลข้อความและประกอบ HTML; `opts` คือ title / subtitle / preheader / badge / blocks / button / footnote / prefs_url และ `locale` คือภาษาของผู้รับ คืนอาร์เรย์เพื่อแทนที่ข้อมูลเทมเพลต
- จุดเรียก:
  - `src/EmailTemplate.php` (filter)

### notification.created

- ประเภท: run
- อาร์กิวเมนต์: userId, category, title, body, notificationId
- เมื่อใด: หลังจากเก็บการแจ้งเตือนในเว็บไซต์แล้ว ก่อนที่จะส่งอีเมล
- จุดเรียก:
  - `src/NotificationHelper.php` (run)

### notification.recipient

- ประเภท: filter
- อาร์กิวเมนต์: to, userId, context
- เมื่อใด: หลังการแจ้งเตือนของระบบจะส่งอีเมลและที่อยู่ผู้รับถูกระบุแล้ว (รวมถึงบัญชีผู้เยาว์ที่ส่งต่อไปยังอีเมลผู้ปกครอง); `context` มี category / title / email คืนสตริงที่ไม่ว่างเพื่อแทนที่ที่อยู่ผู้รับ
- จุดเรียก:
  - `src/NotificationHelper.php` (filter)
