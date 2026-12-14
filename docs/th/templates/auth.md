# เทมเพลต: หน้าเข้าสู่ระบบและสมัครสมาชิก

> หน้านี้สร้างโดย `code-scripts/docgen.php`; หลังจากแก้โค้ดแล้วเพียงแค่สร้างใหม่ การแก้ไขด้วยมือจะถูกเขียนทับ
>
> ที่มา: จุดเรียกใช้ `Response::view()` ในโค้ด และ `docs-internal/docmeta/templates.json`

### login

หน้าเข้าสู่ระบบ ห้าวิธีสลับกันในหน้าเดียว ได้แก่ รหัสผ่าน, รหัสยืนยันทางอีเมล, คีย์ชั่วคราว, การยืนยันแบบไบโอเมตริก และการเข้าสู่ระบบผ่านบุคคลที่สาม; ว่าจะแสดงวิธีใดขึ้นอยู่กับสวิตช์ «วิธีเข้าสู่ระบบ» ของผู้ดูแล

- ไฟล์: `templates/login.php`
- ตัวแปร: `error`, `success`, `redirect_to`, `requireCaptcha`, `failedMethods`, `methods`
- หมายเหตุ: จะ mount ไอส์แลนด์ `LoginApp` เพื่อครอบครองทั้งหน้า; หากไม่มี JavaScript จะแสดงเพียงข้อความภาษาอังกฤษ โดยไม่ให้ฟอร์มเข้าสู่ระบบ HTML ล้วน ๆ

### register

หน้าเว็บสมัครสมาชิก เมื่อปิดการสมัครด้วยรหัสผ่าน จะเหลือเพียงปุ่มเข้าสู่ระบบผ่านบุคคลที่สาม; การตัดสินใจนี้อยู่ใน property `passwordRegistration` ของ `RegisterApp`

- ไฟล์: `templates/register.php`
- ตัวแปร: `error`, `old`, `detectedCountry`, `passwordRegistration`, `requireCaptcha`, `redirect_to`

### register-verify

หน้าแจ้ง «ไปที่อีเมลแล้วคลิกลิงก์ยืนยัน» หลังจากสมัครสมาชิกเสร็จ

- ไฟล์: `templates/register-verify.php`
- ตัวแปร: `email`, `maskedEmail`, `isMinor`, `error`, `success`, `resendAfter`, `redirect_to`

### activate

หน้า landing ของลิงก์ยืนยัน ผลลัพธ์ทั้งสามแบบ — สำเร็จ, ล้มเหลว หรือยืนยันแล้ว — ใช้หน้าเดียวกันนี้และแยกด้วยตัวแปร

- ไฟล์: `templates/activate.php`
- ตัวแปร: `error`, `success`, `email`, `is_minor`, `uses_guardian_address`, `redirect_to`

### 2fa-verify

หน้าใส่รหัสสำหรับการยืนยันสองขั้นตอน หลังจากผ่านการตรวจเข้าสู่ระบบจะหยุดอยู่ที่นี่; จะสร้างเซสชันจริงก็ต่อเมื่อใส่ TOTP หรือรหัสการกู้คืนที่ถูกต้อง

- ไฟล์: `templates/2fa-verify.php`
- ตัวแปร: `pending`, `factors`, `firstFactor`, `emailChoices`, `error`

### authorize

หน้าเว็บยืนยันการอนุญาต OAuth โดยจะแสดงชื่อแอป, scope ที่ขอ และบัญชีที่เข้าสู่ระบบอยู่; เมื่อ `prompt=none` หรืออนุญาตไปแล้ว จะไม่ render หน้านี้

- ไฟล์: `templates/authorize.php`
- ตัวแปร: `client`, `scope`, `state`, `user`, `scopeDescriptions`, `scopeRisks`, `requestedScopeList`, `redirectUri`, `clientId`, `responseType`, `isFirstParty`, `quickLogin`, `quickSettingsUrl`
- หมายเหตุ: หากไม่มี JavaScript จะแสดงเพียงข้อความภาษาอังกฤษ และจะไม่ render ฟอร์มการอนุญาต

### fast-pass

หน้าคีย์ชั่วคราว (Fast Pass) สร้างข้อมูลประจำตัวแบบใช้ครั้งเดียวสำหรับสถานการณ์ที่ไม่สะดวกพิมพ์รหัสผ่าน

- ไฟล์: `templates/fast-pass.php`
- ตัวแปร: `error`, `success`, `redirect_to`
- หมายเหตุ: จะ mount ไอส์แลนด์ `FastPassApp`; หากไม่มี JavaScript จะแสดงเพียงข้อความภาษาอังกฤษ โดยไม่ให้ฟอร์ม HTML ล้วน ๆ
