# ฮุค: การเข้าสู่ระบบและบัญชี

> หน้านี้สร้างโดย `code-scripts/docgen.php`; สร้างใหม่หลังจากแก้ไขโค้ด — การแก้ไขด้วยมือจะถูกเขียนทับ
>
> ที่มา: `docs-internal/docmeta/hooks.json` และจุดเรียกใช้ `Hooks::filter` / `Hooks::emit` ในโค้ด

## ฮุคในกลุ่มนี้

| ฮุค | ประเภท | อาร์กิวเมนต์ | จังหวะ |
|---|---|---|---|
| `auth.human_check` | filter | check, context | การตรวจสอบมนุษย์เมื่อเรนเดอร์และส่งหน้าลงชื่อเข้า / ลงทะเบียน; `check` คือ `required` (ต้องใช้ CAPTCHA หรือไม่) / `verified` (ผ่านแล้วหรือยัง), `context` มี page (login / register), stage (render / verify), identifier, ip, user_agent. ปลั๊กอินสามารถแทนที่ CAPTCHA เลขคณิตหลักด้วยแนวทางอย่าง PoW: เมื่อ `verified=true` ไม่ต้องใช้ CAPTCHA อีกต่อไป และเมื่อ `required=false` แม้แต่ช่องป้อนข้อมูลก็ไม่แสดง |
| `auth.login.accounts` | filter | accounts, identifier | หลังการเข้าสู่ระบบระบุบัญชีผู้สมัครและก่อนตรวจสอบรหัสผ่าน / รหัสยืนยัน / คีย์ชั่วคราว; `accounts` มีเฉพาะฟิลด์สาธารณะ (id / username / display_name / email / avatar / status / role / สถานะการยืนยันอีเมลและ 2FA / locale / skin / as_primary โดยตั้งใจไม่ให้ password_hash) ปลั๊กอินลบหรือจัดลำดับผู้สมัครใหม่ตาม id ได้ id ที่ไม่รู้จักและ id ซ้ำจะถูกละเว้น คอร์จะเติมกลับตามแถวเดิม |
| `auth.login.addresses` | filter | options, userId, context | เมื่อการเข้าสู่ระบบด้วยชื่อผู้ใช้ต้องให้ผู้ใช้เลือกที่อยู่รับอีเมลจากหลายอีเมลที่ผูกไว้; `options` มีเพียง id / ที่อยู่ที่ปิดบัง / is_primary และ `context` มี is_ajax คืนอาร์เรย์เพื่อแทนที่รายการผู้สมัคร |
| `auth.login.candidates` | filter | options, accounts, context | เมื่ออีเมลตรงกับหลายบัญชีและกำลังแสดงผู้สมัคร «เลือกบัญชี»; `options` คือ id / username / display_name / avatar / as_primary ที่ส่งไปยังฟรอนต์เอนด์; `accounts` คือผู้สมัครดิบ (ไม่มีแฮช); `context` มี identifier / is_ajax คืนอาร์เรย์เพื่อแทนที่รายการผู้สมัคร |
| `auth.login.failed` | run | message, userId, context | ทางออกแบบรวมเมื่อลงชื่อเข้าไม่สำเร็จ (หลังจากเขียนรายการล็อกกิจกรรม); `context` มี method, identifier, ip, is_ajax และยังมี decision เมื่อการคัดกรองความเสี่ยงปฏิเสธความพยายามนั้น |
| `auth.login.pre` | filter | screen, context | จุดเข้าแบบใช้ข้อมูลรับรองก่อนตรวจสอบข้อมูลรับรอง / สร้างเซสชัน (รหัสผ่าน, โค้ดอีเมล, ลงชื่อเข้าผ่านบุคคลที่สาม). `screen` คือ `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`, `context` มี method, identifier, accounts (เฉพาะ id / username / email), ip, user_agent, is_ajax. `challenge` ทำให้ความพยายามครั้งถัดไปต้องใช้ CAPTCHA รูปภาพ; ปลั๊กอินไม่เห็นรหัสผ่านและไม่สามารถให้ผู้ใช้ผ่านโดยไม่ตรวจสอบได้ |
| `auth.notice` | filter | html | ใต้ส่วนหัวของหน้าลงชื่อเข้า / ลงทะเบียน; ค่าที่ส่งกลับถูกแสดงตามเดิมและใช้ได้กับทั้งสองเส้นทางเรนเดอร์คือ PHP และ Vue |
| `auth.page` | run | page, context | ก่อนเรนเดอร์หน้าลงชื่อเข้า / ลงทะเบียน / คีย์ชั่วคราว; `page` คือ `login` / `register` / `fast-pass`, ปลั๊กอินสามารถตั้งคุกกี้ของอุปกรณ์หรือตั้งสถานะความท้าทายล่วงหน้าในขั้นตอนนี้ |
| `auth.register.pre` | filter | screen, context | ก่อนที่หน้าลงทะเบียนหลักและการสร้างบัญชีของบุคคลที่สามจะเขียนลงฐานข้อมูล; รูปทรงของ `screen` เหมือนกับ `auth.login.pre`, `context` มี username, email, ip, user_agent, data |
| `user.avatar.changed` | run | userId, oldAvatar, newAvatar | หลังจากเปลี่ยนรูปโปรไฟล์และเขียนลงฐานข้อมูล; ชื่อไฟล์ทั้งสองไม่มีคำนำหน้า `/assets/avatars/` |
| `user.delete.pre` | filter | screen, context | ก่อนการลบบัญชีจะเขียนบันทึกกิจกรรมและลบข้อมูล (การลบจากหน้าแอดมิน, sudo `user delete` และการลบบัญชีที่ยังไม่เปิดใช้งานด้วยตนเองผ่านที่นี่); `screen` มีรูปแบบเดียวกับฮุกความปลอดภัยของรหัสผ่าน / การกู้คืน (allow / block / degraded เมื่อ block ให้ message เป็นเหตุผลที่ล้มเหลว) และ `context` มี user_id, username, email, actor_id, actor_username, source (admin / self) block จะยุติการลบ |
| `user.deleted` | run | userId, username, email | ก่อนลบบัญชีที่ไม่ผ่านการยืนยันออกจากฐานข้อมูล; ได้รับสแนปชอตที่ถ่ายก่อนการลบ |
| `user.email.changed` | run | userId, oldEmail, newEmail | หลังจากเปลี่ยนอีเมลหลักสำเร็จ |
| `user.login.succeeded` | run | userId, username | หลังจากสร้างเซสชัน |
| `user.logout` | run | userId, username | ก่อนล้างเซสชัน |
| `user.password.change.pre` | filter | screen, context | ก่อนเขียนแฮชรหัสผ่านใหม่ (เปลี่ยนจากหน้าตั้งค่า, เปลี่ยนในโฟลว์การกู้คืน, รีเซ็ตด้วยโค้ดอีเมล, รีเซ็ตโดยผู้ดูแลระบบ). `screen` คือ `decision` (`allow` / `block` / `degraded`) / `message` / `payload`; `context` มี user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (รหัสผ่านใหม่ในรูปแบบข้อความธรรมดา), ip, user_agent และยังมี admin_id / admin_username เมื่อรีเซ็ตโดยผู้ดูแลระบบ. block หยุดการเขียนและส่งการตอบกลับความล้มเหลว |
| `user.password.changed` | run | userId, source | หลังจากเขียนแฮชรหัสผ่านใหม่; `source` คือ `settings` (เปลี่ยนจากหน้าตั้งค่า) / `recovery` (โฟลว์การกู้คืน) / `email_code` (รีเซ็ตด้วยโค้ดอีเมล) |
| `user.profile.changed` | run | userId, profile, before | หลังจากบันทึกโปรไฟล์ (ชื่อที่แสดง / bio); `profile` คือค่าใหม่, `before` คือค่าเก่า |
| `user.registered` | run | userId, username, email (อาจเป็น null) | หลังลงทะเบียนสำเร็จและซิงค์บันทึกอีเมล |

## จุดเรียกใช้

### auth.human_check

- ประเภท: filter
- อาร์กิวเมนต์: check, context
- จังหวะ: การตรวจสอบมนุษย์เมื่อเรนเดอร์และส่งหน้าลงชื่อเข้า / ลงทะเบียน; `check` คือ `required` (ต้องใช้ CAPTCHA หรือไม่) / `verified` (ผ่านแล้วหรือยัง), `context` มี page (login / register), stage (render / verify), identifier, ip, user_agent. ปลั๊กอินสามารถแทนที่ CAPTCHA เลขคณิตหลักด้วยแนวทางอย่าง PoW: เมื่อ `verified=true` ไม่ต้องใช้ CAPTCHA อีกต่อไป และเมื่อ `required=false` แม้แต่ช่องป้อนข้อมูลก็ไม่แสดง
- จุดเรียกใช้:
  - `controllers/AuthController.php` (filter)

### auth.login.accounts

- ประเภท: filter
- อาร์กิวเมนต์: accounts, identifier
- จังหวะ: หลังการเข้าสู่ระบบระบุบัญชีผู้สมัครและก่อนตรวจสอบรหัสผ่าน / รหัสยืนยัน / คีย์ชั่วคราว; `accounts` มีเฉพาะฟิลด์สาธารณะ (id / username / display_name / email / avatar / status / role / สถานะการยืนยันอีเมลและ 2FA / locale / skin / as_primary โดยตั้งใจไม่ให้ password_hash) ปลั๊กอินลบหรือจัดลำดับผู้สมัครใหม่ตาม id ได้ id ที่ไม่รู้จักและ id ซ้ำจะถูกละเว้น คอร์จะเติมกลับตามแถวเดิม
- จุดเรียกใช้:
  - `controllers/AuthController.php` (filter)

### auth.login.addresses

- ประเภท: filter
- อาร์กิวเมนต์: options, userId, context
- จังหวะ: เมื่อการเข้าสู่ระบบด้วยชื่อผู้ใช้ต้องให้ผู้ใช้เลือกที่อยู่รับอีเมลจากหลายอีเมลที่ผูกไว้; `options` มีเพียง id / ที่อยู่ที่ปิดบัง / is_primary และ `context` มี is_ajax คืนอาร์เรย์เพื่อแทนที่รายการผู้สมัคร
- จุดเรียกใช้:
  - `controllers/AuthController.php` (filter)

### auth.login.candidates

- ประเภท: filter
- อาร์กิวเมนต์: options, accounts, context
- จังหวะ: เมื่ออีเมลตรงกับหลายบัญชีและกำลังแสดงผู้สมัคร «เลือกบัญชี»; `options` คือ id / username / display_name / avatar / as_primary ที่ส่งไปยังฟรอนต์เอนด์; `accounts` คือผู้สมัครดิบ (ไม่มีแฮช); `context` มี identifier / is_ajax คืนอาร์เรย์เพื่อแทนที่รายการผู้สมัคร
- จุดเรียกใช้:
  - `controllers/AuthController.php` (filter)

### auth.login.failed

- ประเภท: run
- อาร์กิวเมนต์: message, userId, context
- จังหวะ: ทางออกแบบรวมเมื่อลงชื่อเข้าไม่สำเร็จ (หลังจากเขียนรายการล็อกกิจกรรม); `context` มี method, identifier, ip, is_ajax และยังมี decision เมื่อการคัดกรองความเสี่ยงปฏิเสธความพยายามนั้น
- จุดเรียกใช้:
  - `controllers/AuthController.php` (run)

### auth.login.pre

- ประเภท: filter
- อาร์กิวเมนต์: screen, context
- จังหวะ: จุดเข้าแบบใช้ข้อมูลรับรองก่อนตรวจสอบข้อมูลรับรอง / สร้างเซสชัน (รหัสผ่าน, โค้ดอีเมล, ลงชื่อเข้าผ่านบุคคลที่สาม). `screen` คือ `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`, `context` มี method, identifier, accounts (เฉพาะ id / username / email), ip, user_agent, is_ajax. `challenge` ทำให้ความพยายามครั้งถัดไปต้องใช้ CAPTCHA รูปภาพ; ปลั๊กอินไม่เห็นรหัสผ่านและไม่สามารถให้ผู้ใช้ผ่านโดยไม่ตรวจสอบได้
- จุดเรียกใช้:
  - `controllers/AuthController.php` (filter)

### auth.notice

- ประเภท: filter
- อาร์กิวเมนต์: html
- จังหวะ: ใต้ส่วนหัวของหน้าลงชื่อเข้า / ลงทะเบียน; ค่าที่ส่งกลับถูกแสดงตามเดิมและใช้ได้กับทั้งสองเส้นทางเรนเดอร์คือ PHP และ Vue
- จุดเรียกใช้:
  - `templates/login.php` (filter)
  - `templates/register.php` (filter)

### auth.page

- ประเภท: run
- อาร์กิวเมนต์: page, context
- จังหวะ: ก่อนเรนเดอร์หน้าลงชื่อเข้า / ลงทะเบียน / คีย์ชั่วคราว; `page` คือ `login` / `register` / `fast-pass`, ปลั๊กอินสามารถตั้งคุกกี้ของอุปกรณ์หรือตั้งสถานะความท้าทายล่วงหน้าในขั้นตอนนี้
- จุดเรียกใช้:
  - `controllers/AuthController.php` (run, 3 จุด)

### auth.register.pre

- ประเภท: filter
- อาร์กิวเมนต์: screen, context
- จังหวะ: ก่อนที่หน้าลงทะเบียนหลักและการสร้างบัญชีของบุคคลที่สามจะเขียนลงฐานข้อมูล; รูปทรงของ `screen` เหมือนกับ `auth.login.pre`, `context` มี username, email, ip, user_agent, data
- จุดเรียกใช้:
  - `controllers/AuthController.php` (filter)

### user.avatar.changed

- ประเภท: run
- อาร์กิวเมนต์: userId, oldAvatar, newAvatar
- จังหวะ: หลังจากเปลี่ยนรูปโปรไฟล์และเขียนลงฐานข้อมูล; ชื่อไฟล์ทั้งสองไม่มีคำนำหน้า `/assets/avatars/`
- จุดเรียกใช้:
  - `controllers/DashboardController.php` (run)

### user.delete.pre

- ประเภท: filter
- อาร์กิวเมนต์: screen, context
- จังหวะ: ก่อนการลบบัญชีจะเขียนบันทึกกิจกรรมและลบข้อมูล (การลบจากหน้าแอดมิน, sudo `user delete` และการลบบัญชีที่ยังไม่เปิดใช้งานด้วยตนเองผ่านที่นี่); `screen` มีรูปแบบเดียวกับฮุกความปลอดภัยของรหัสผ่าน / การกู้คืน (allow / block / degraded เมื่อ block ให้ message เป็นเหตุผลที่ล้มเหลว) และ `context` มี user_id, username, email, actor_id, actor_username, source (admin / self) block จะยุติการลบ
- จุดเรียกใช้:
  - `src/UserDeletion.php` (filter)
  - `controllers/ActivationController.php` (filter)

### user.deleted

- ประเภท: run
- อาร์กิวเมนต์: userId, username, email
- จังหวะ: ก่อนลบบัญชีที่ไม่ผ่านการยืนยันออกจากฐานข้อมูล; ได้รับสแนปชอตที่ถ่ายก่อนการลบ
- จุดเรียกใช้:
  - `src/UserDeletion.php` (run)
  - `controllers/ActivationController.php` (run)

### user.email.changed

- ประเภท: run
- อาร์กิวเมนต์: userId, oldEmail, newEmail
- จังหวะ: หลังจากเปลี่ยนอีเมลหลักสำเร็จ
- จุดเรียกใช้:
  - `controllers/DashboardController.php` (run)

### user.login.succeeded

- ประเภท: run
- อาร์กิวเมนต์: userId, username
- จังหวะ: หลังจากสร้างเซสชัน
- จุดเรียกใช้:
  - `controllers/AuthController.php` (run)

### user.logout

- ประเภท: run
- อาร์กิวเมนต์: userId, username
- จังหวะ: ก่อนล้างเซสชัน
- จุดเรียกใช้:
  - `controllers/AuthController.php` (run)

### user.password.change.pre

- ประเภท: filter
- อาร์กิวเมนต์: screen, context
- จังหวะ: ก่อนเขียนแฮชรหัสผ่านใหม่ (เปลี่ยนจากหน้าตั้งค่า, เปลี่ยนในโฟลว์การกู้คืน, รีเซ็ตด้วยโค้ดอีเมล, รีเซ็ตโดยผู้ดูแลระบบ). `screen` คือ `decision` (`allow` / `block` / `degraded`) / `message` / `payload`; `context` มี user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (รหัสผ่านใหม่ในรูปแบบข้อความธรรมดา), ip, user_agent และยังมี admin_id / admin_username เมื่อรีเซ็ตโดยผู้ดูแลระบบ. block หยุดการเขียนและส่งการตอบกลับความล้มเหลว
- จุดเรียกใช้:
  - `controllers/AdminController.php` (filter)
  - `controllers/DashboardController.php` (filter, 2 จุด)

### user.password.changed

- ประเภท: run
- อาร์กิวเมนต์: userId, source
- จังหวะ: หลังจากเขียนแฮชรหัสผ่านใหม่; `source` คือ `settings` (เปลี่ยนจากหน้าตั้งค่า) / `recovery` (โฟลว์การกู้คืน) / `email_code` (รีเซ็ตด้วยโค้ดอีเมล)
- จุดเรียกใช้:
  - `controllers/AdminController.php` (run)
  - `controllers/DashboardController.php` (run, 2 จุด)

### user.profile.changed

- ประเภท: run
- อาร์กิวเมนต์: userId, profile, before
- จังหวะ: หลังจากบันทึกโปรไฟล์ (ชื่อที่แสดง / bio); `profile` คือค่าใหม่, `before` คือค่าเก่า
- จุดเรียกใช้:
  - `controllers/DashboardController.php` (run)

### user.registered

- ประเภท: run
- อาร์กิวเมนต์: userId, username, email (อาจเป็น null)
- จังหวะ: หลังลงทะเบียนสำเร็จและซิงค์บันทึกอีเมล
- จุดเรียกใช้:
  - `controllers/AuthController.php` (run, 2 จุด)
  - `controllers/IdentityController.php` (run)
