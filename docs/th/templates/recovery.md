# เทมเพลต: หน้ากู้คืนบัญชี

> หน้านี้สร้างโดย `code-scripts/docgen.php`; สร้างใหม่หลังจากแก้ไขโค้ด — การแก้ไขด้วยมือจะถูกเขียนทับ
>
> ที่มา: จุดเรียก `Response::view()` ในโค้ดและ `docs-internal/docmeta/templates.json`

### recovery

จุดเข้าสำหรับการยื่นกู้คืนบัญชี กรอกข้อมูลบัญชี ข้อมูลติดต่อ และเอกสารหลักฐาน เมื่อส่งแล้วจะสร้างตั๋ว

- ไฟล์: `templates/recovery.php`
- ตัวแปร: `title`, `ctx`, `genders`, `error`, `old`, `attachMax`, `attachMaxLabel`

### recovery-family

หน้ากู้คืนที่เกี่ยวข้องกับกลุ่มครอบครัว ใช้เมื่อเดินตามเส้นทางผู้ปกครอง ซึ่งแยกจากคำร้องปกติ

- ไฟล์: `templates/recovery-family.php`
- ตัวแปร: `username`, `maskedGuardian`, `error`

### recovery-secure

หน้าสำหรับตั้งค่าและแสดงข้อมูลประจำตัวสำหรับการกู้คืน รหัสกู้คืนและการผูกการยืนยันสองขั้นตอนใหม่จะเสร็จสิ้นที่นี่; ภาพ QR ของ `TotpSection` วาดในเครื่องโดยปลั๊กอิน totp-qr

- ไฟล์: `templates/recovery-secure.php`
- ตัวแปร: `title`, `username`, `methods`, `assistMethods`, `methodCount`, `requiredCount`, `extraMode`, `resetRequired`, `waived`, `resetDone`, `canFinish`, `supportEmail`, `emails`, `maxEmails`, `error`, `success`

### recovery-sent

หน้าแจ้งเตือนหลังจากส่งคำร้องสำเร็จ ไม่เปิดเผยว่ามีตั๋วอยู่หรือไม่ เพื่อไม่ให้ถูกใช้ตรวจหาบัญชี

- ไฟล์: `templates/recovery-sent.php`
- ตัวแปร: `title`, `contact`

