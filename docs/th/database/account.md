# ตารางฐานข้อมูล: บัญชีและตัวตน

> หน้าเว็บนี้สร้างโดย `code-scripts/docgen.php`; กรุณาสร้างใหม่หลังจากแก้ไขโค้ด — การแก้ไขด้วยมือจะถูกเขียนทับ
>
> ที่มา: `database/schema.sql` และ `docs-internal/docmeta/tables.json`

## บัญชีและตัวตน

### users

ตารางหลักของบัญชี หนึ่งแถวต่อหนึ่งบัญชี แฮชรหัสผ่าน สถานะ บทบาท และสวิตช์ TOTP ทั้งหมดอยู่ที่นี่

| คอลัมน์ | ประเภท | ว่างได้ | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `id` | INT | ไม่ | — | คีย์หลักแบบเพิ่มอัตโนมัติ |
| `unid` | CHAR(26) | ไม่ | — | ตัวระบุสาธารณะ (ULID 26 ตัวอักษร; เฉพาะตัวนี้เท่านั้นที่แสดงในอินเทอร์เฟซ) |
| `oauth_id` | VARCHAR(100) | ได้ | NULL | ID ภายนอกที่เหลือจากการเข้าสู่ระบบของบุคคลที่สามในยุคแรก; การเชื่อมต่อในภายหลังจะผ่าน `user_identities` |
| `username` | VARCHAR(32) | ไม่ | — | ชื่อเข้าสู่ระบบ ไม่ซ้ำกัน; อินเทอร์เฟซจะแสดง `display_name` เป็นหลัก |
| `email` | VARCHAR(255) | ได้ | NULL | อีเมลหลัก (คอลัมน์เก่า; ข้อมูลจริงของหลายอีเมลอยู่ใน `user_emails`) |
| `country` | CHAR(2) | ได้ | NULL | รหัสประเทศ / ภูมิภาค; จะเก็บเฉพาะเมื่อเปิดใช้งานคุณสมบัติเสริม `country` |
| `birth_date` | DATE | ได้ | NULL | วันเกิด; ใช้ในการกำหนดอายุที่ให้ความยินยอมได้ |
| `gender` | VARCHAR(30) | ได้ | NULL | เพศ; ค่าที่อนุญาตกำหนดไว้ใน `config/genders.php` |
| `locale` | VARCHAR(16) | ได้ | NULL | การตั้งค่าภาษาของบัญชี; มีลำดับความสำคัญสูงกว่าภาษาของเบราว์เซอร์ |
| `skin` | VARCHAR(32) | ได้ | NULL | สกินที่บัญชีเลือก; อุปกรณ์ที่ยังไม่ได้เข้าสู่ระบบใช้สกินเริ่มต้นของไซต์ |
| `timezone` | VARCHAR(64) | ได้ | NULL | เขตเวลาส่วนตัว (ชื่อ IANA); หากว่างจะตามเขตเวลาของไซต์จาก `config/time.php` |
| `dashboard_order` | TEXT | ได้ | — | — |
| `admin_columns` | TEXT | ได้ | — | การตั้งค่าคอลัมน์สำหรับรายการผู้ใช้ในแผงผู้ดูแล (อาร์เรย์ JSON); อ่านเฉพาะในพื้นที่ผู้ดูแล ไม่กระทบ frontend |
| `password_hash` | VARCHAR(255) | ไม่ | '' | แฮชรหัสผ่าน (ผสมกับ pepper จาก `config/app.php`) |
| `display_name` | VARCHAR(64) | ได้ | NULL | ชื่อที่แสดง; หากว่าง อินเทอร์เฟซจะกลับไปใช้ชื่อผู้ใช้ |
| `avatar` | VARCHAR(512) | ได้ | NULL | URL ของรูปโปรไฟล์; รูปที่อัปโหลดเก็บไว้ภายใต้ `public/assets/avatars/` |
| `bio` | TEXT | ได้ | — | ประวัติส่วนตัว |
| `email_verified` | TINYINT(1) | ไม่ | 0 | อีเมลหลักยืนยันแล้วหรือไม่; บัญชีที่ไม่ผ่านการยืนยันจะถูกบล็อกที่ `/activate` |
| `email_send_disabled` | TINYINT(1) | ไม่ | 0 | — |
| `email_verify_token` | VARCHAR(64) | ได้ | NULL | โทเคนเปิดใช้งานการสมัคร (ใช้ครั้งเดียว) |
| `email_verify_token_expires_at` | DATETIME | ได้ | NULL | เวลาหมดอายุของโทเคนเปิดใช้งาน |
| `email_verify_last_sent_at` | DATETIME | ได้ | NULL | เวลาที่ส่งอีเมลเปิดใช้งานซ้ำครั้งล่าสุด; ใช้สำหรับจำกัดความถี่ |
| `pending_email` | VARCHAR(255) | ได้ | NULL | ที่อยู่ใหม่ที่เก็บชั่วคราวเมื่อเปลี่ยนอีเมล; จะเขียนไปยัง `user_emails` หลังยืนยันเท่านั้น |
| `pending_email_token` | VARCHAR(64) | ได้ | NULL | โทเคนยืนยันการเปลี่ยนอีเมล |
| `pending_email_token_expires_at` | DATETIME | ได้ | NULL | เวลาหมดอายุของโทเคนเปลี่ยนอีเมล |
| `status` | TINYINT(1) | ไม่ | 1 | 1 เปิดใช้งาน, 0 ปิดใช้งาน; บัญชีที่ปิดใช้งานจะถูกปฏิเสธเสมอเมื่อเข้าสู่ระบบ |
| `role` | ENUM('USER','ADMIN') | ไม่ | user | `user` หรือ `admin` |
| `created_by` | INT | ได้ | NULL | — |
| `two_factor_policy` | ENUM('EVERY_LOGIN','NEW_DEVICE') | ไม่ | new_device | นโยบายการยืนยันสองขั้นตอน: `every_login` ต้องยืนยันทุกครั้งที่เข้าสู่ระบบ, `new_device` เฉพาะบนอุปกรณ์ใหม่ |
| `two_factor_disabled` | TINYINT(1) | ไม่ | 0 | — |
| `last_login_at` | DATETIME | ได้ | NULL | เวลาเข้าสู่ระบบล่าสุด; เขียนเฉพาะเมื่อเข้าสู่ระบบสำเร็จ |
| `last_login_ip` | VARCHAR(45) | ได้ | NULL | IP เข้าสู่ระบบล่าสุด |
| `created_at` | DATETIME | ไม่ | CURRENT_TIMESTAMP | เวลาที่สร้าง |
| `updated_at` | DATETIME | ไม่ | CURRENT_TIMESTAMP | เวลาที่แก้ไขล่าสุด |
| `password_reset_code` | VARCHAR(6) | ได้ | NULL | — |
| `password_reset_code_expires_at` | DATETIME | ได้ | NULL | เวลา |

อินเด็กซ์: ไม่ซ้ำ `uk_unid` (unid); คีย์หลัก `PRIMARY` (id); ไม่ซ้ำ `username` (username); ไม่ซ้ำ `email` (email); ไม่ซ้ำ `uk_oauth_id` (oauth_id); ทั่วไป `idx_email` (email); ทั่วไป `idx_username` (username); ทั่วไป `idx_email_verify_token` (email_verify_token); ทั่วไป `idx_pending_email_token` (pending_email_token); ทั่วไป `idx_created_by` (created_by)

### user_activity

เวลากิจกรรมล่าสุดและ IP เขียนโดยคำขอที่เข้าสู่ระบบแล้วตามช่วงจำกัดความถี่ใน `config/activity.php`; รายการออนไลน์ในแผงผู้ดูแลก็อ่านตารางนี้และไม่แก้ไข `users.updated_at`

| คอลัมน์ | ประเภท | ว่างได้ | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `user_id` | INT | ไม่ | — | บัญชีที่เกี่ยวข้อง (`users.id`) |
| `last_active_at` | DATETIME | ไม่ | — | เวลา |
| `last_active_ip` | VARCHAR(45) | ได้ | NULL | IP ตอนมีกิจกรรมล่าสุด; แสดงเฉพาะในหน้าดูรายละเอียดของผู้ดูแล |

อินเด็กซ์: คีย์หลัก `PRIMARY` (user_id); ทั่วไป `idx_last_active` (last_active_at)

### user_emails

อีเมลของบัญชี หนึ่งบัญชีสามารถมีหลายอีเมล โดยหนึ่งในนั้นเป็นอีเมลหลัก; การเข้าสู่ระบบ การแจ้งเตือน และการกู้คืนต่างตรวจสอบสถานะการยืนยันที่นี่

| คอลัมน์ | ประเภท | ว่างได้ | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `id` | INT | ไม่ | — | คีย์หลักแบบเพิ่มอัตโนมัติ |
| `user_id` | INT | ไม่ | — | บัญชีที่เกี่ยวข้อง (`users.id`) |
| `email` | VARCHAR(255) | ไม่ | — | — |
| `is_primary` | TINYINT(1) | ไม่ | 0 | — |
| `verified` | TINYINT(1) | ไม่ | 0 | — |
| `verify_token` | VARCHAR(64) | ได้ | NULL | — |
| `verify_token_expires_at` | DATETIME | ได้ | NULL | เวลา |
| `created_at` | DATETIME | ไม่ | CURRENT_TIMESTAMP | เวลาที่สร้าง |
| `verified_at` | DATETIME | ได้ | NULL | เวลา |
| `secondary_email` | VARCHAR(255) | ได้ | — | — |

อินเด็กซ์: คีย์หลัก `PRIMARY` (id); ไม่ซ้ำ `uniq_user_email` (user_id, email); ไม่ซ้ำ `uniq_secondary_email` (secondary_email); ทั่วไป `idx_email` (email)

### pending_registrations

การสมัครที่รอการเปิดใช้งาน เก็บไว้ที่นี่หลังจากกรอกแบบฟอร์มสมัครแล้วแต่ยังไม่คลิกลิงก์เปิดใช้งาน; จะถูกลบหลังเปิดใช้งานหรือหมดอายุ

| คอลัมน์ | ประเภท | ว่างได้ | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `id` | BIGINT | ไม่ | — | คีย์หลักแบบเพิ่มอัตโนมัติ |
| `email` | VARCHAR(255) | ไม่ | — | — |
| `username` | VARCHAR(32) | ไม่ | — | — |
| `password_hash` | VARCHAR(255) | ไม่ | — | แฮชรหัสผ่าน (ผสมกับ pepper จาก `config/app.php`) |
| `country` | CHAR(2) | ได้ | NULL | — |
| `birth_date` | DATE | ได้ | NULL | — |
| `gender` | VARCHAR(30) | ได้ | NULL | — |
| `is_under_16` | TINYINT(1) | ไม่ | 0 | — |
| `code_hash` | CHAR(128) | ไม่ | — | — |
| `attempts` | TINYINT | ไม่ | 0 | — |
| `last_sent_at` | DATETIME | ได้ | NULL | เวลา |
| `expires_at` | DATETIME | ไม่ | — | เวลา |
| `ip_address` | VARCHAR(45) | ได้ | NULL | IP ของคลายเอ็นต์ |
| `user_agent` | VARCHAR(500) | ได้ | NULL | User agent ของคลายเอ็นต์ |
| `created_at` | DATETIME | ไม่ | CURRENT_TIMESTAMP | เวลาที่สร้าง |
| `updated_at` | DATETIME | ไม่ | CURRENT_TIMESTAMP | เวลาที่แก้ไขล่าสุด |

อินเด็กซ์: คีย์หลัก `PRIMARY` (id); ไม่ซ้ำ `uk_email` (email); ทั่วไป `idx_expires` (expires_at)

### user_devices

อุปกรณ์ที่เคยเข้าสู่ระบบ แยกตาม `device_id`; บันทึก IP และ UA และค่า `trusted_at` ที่ไม่ว่างหมายถึงผู้ดูแลไซต์หรือผู้ใช้เชื่อถืออุปกรณ์นี้

| คอลัมน์ | ประเภท | ว่างได้ | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `id` | INT | ไม่ | — | คีย์หลักแบบเพิ่มอัตโนมัติ |
| `user_id` | INT | ไม่ | — | บัญชีที่เกี่ยวข้อง (`users.id`) |
| `device_id` | VARCHAR(64) | ไม่ | — | — |
| `device_name` | VARCHAR(200) | ไม่ | '' | — |
| `ip_address` | VARCHAR(45) | ไม่ | '' | IP ของคลายเอ็นต์ |
| `user_agent` | TEXT | ได้ | — | User agent ของคลายเอ็นต์ |
| `first_seen_at` | TIMESTAMP | ได้ | CURRENT_TIMESTAMP | เวลา |
| `last_seen_at` | TIMESTAMP | ได้ | NULL | เวลา |
| `trusted_at` | TIMESTAMP | ได้ | NULL | เวลา |

อินเด็กซ์: คีย์หลัก `PRIMARY` (id); ไม่ซ้ำ `uk_device` (user_id, device_id)

### user_biometrics

ข้อมูลรับรอง WebAuthn / ไบโอเมตริก คีย์สาธารณะเก็บไว้ที่นี่ คีย์ส่วนตัวอยู่บนอุปกรณ์ของผู้ใช้ และการเข้าสู่ระบบจะตรวจสอบลายเซ็นหนึ่งครั้ง

| คอลัมน์ | ประเภท | ว่างได้ | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `id` | BIGINT | ไม่ | — | คีย์หลักแบบเพิ่มอัตโนมัติ |
| `user_id` | INT | ไม่ | — | บัญชีที่เกี่ยวข้อง (`users.id`) |
| `credential_id` | TEXT | ไม่ | — | — |
| `public_key` | TEXT | ไม่ | — | — |
| `sign_count` | INT | ได้ | 0 | — |
| `transports` | TEXT | ได้ | — | — |
| `device_type` | VARCHAR(50) | ได้ | NULL | — |
| `revoked` | TINYINT | ได้ | 0 | — |
| `created_at` | DATETIME | ได้ | CURRENT_TIMESTAMP | เวลาที่สร้าง |

อินเด็กซ์: คีย์หลัก `PRIMARY` (id); ทั่วไป `idx_user_id` (user_id)

### user_totp_secrets

คีย์ลับและสถานะการเปิดใช้งานของการยืนยันสองขั้นตอน (TOTP) คีย์ลับอยู่ในตารางแยก; การลบหนึ่งแถวเท่ากับปิดการยืนยันสองขั้นตอนของบัญชีนั้น

| คอลัมน์ | ประเภท | ว่างได้ | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `id` | INT | ไม่ | — | คีย์หลักแบบเพิ่มอัตโนมัติ |
| `user_id` | INT | ไม่ | — | บัญชีที่เกี่ยวข้อง (`users.id`) |
| `secret` | VARCHAR(64) | ไม่ | — | — |
| `verified` | TINYINT(1) | ไม่ | 0 | — |
| `created_at` | TIMESTAMP | ได้ | CURRENT_TIMESTAMP | เวลาที่สร้าง |
| `updated_at` | TIMESTAMP | ได้ | CURRENT_TIMESTAMP | เวลาที่แก้ไขล่าสุด |

อินเด็กซ์: คีย์หลัก `PRIMARY` (id); ไม่ซ้ำ `uk_user` (user_id)

### user_recovery_codes

รหัสกู้คืนสำรอง แต่ละรหัสใช้ได้ครั้งเดียว; หลังใช้งานจะบันทึกเวลา และเมื่อใช้หมดต้องสร้างใหม่

| คอลัมน์ | ประเภท | ว่างได้ | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `id` | INT | ไม่ | — | คีย์หลักแบบเพิ่มอัตโนมัติ |
| `user_id` | INT | ไม่ | — | บัญชีที่เกี่ยวข้อง (`users.id`) |
| `code_hash` | VARCHAR(255) | ไม่ | — | — |
| `batch_id` | VARCHAR(32) | ไม่ | — | — |
| `used_at` | TIMESTAMP | ได้ | NULL | เวลา |
| `created_at` | TIMESTAMP | ได้ | CURRENT_TIMESTAMP | เวลาที่สร้าง |

อินเด็กซ์: คีย์หลัก `PRIMARY` (id); ทั่วไป `idx_user` (user_id); ทั่วไป `idx_user_used` (user_id, used_at); ทั่วไป `idx_batch` (batch_id)

### user_temp_keys

คีย์ชั่วคราว ข้อมูลรับรองแบบใช้ครั้งเดียวสำหรับสถานการณ์ที่ไม่สะดวกพิมพ์รหัสผ่าน; หมดอายุแล้วใช้ไม่ได้

| คอลัมน์ | ประเภท | ว่างได้ | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `id` | INT | ไม่ | — | คีย์หลักแบบเพิ่มอัตโนมัติ |
| `user_id` | INT | ไม่ | — | บัญชีที่เกี่ยวข้อง (`users.id`) |
| `key_hash` | VARCHAR(255) | ไม่ | — | — |
| `label` | VARCHAR(50) | ได้ | NULL | — |
| `expires_at` | DATETIME | ไม่ | — | เวลา |
| `last_used_at` | DATETIME | ได้ | NULL | เวลา |
| `created_at` | DATETIME | ได้ | CURRENT_TIMESTAMP | เวลาที่สร้าง |

อินเด็กซ์: คีย์หลัก `PRIMARY` (id); ทั่วไป `idx_user_temp_keys_user` (user_id); ทั่วไป `idx_user_temp_keys_expires` (expires_at)

### user_groups

การเป็นสมาชิกกลุ่มสิทธิ์ของผู้ใช้ ผู้ใช้หนึ่งคนสามารถอยู่ในหลายกลุ่มพร้อมกันและความสามารถจะรวมกัน; กลุ่มโดยนัย (`*` / `user`) ไม่เขียนไว้ที่นี่

| คอลัมน์ | ประเภท | ว่างได้ | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `user_id` | INT | ไม่ | — | ID บัญชี ตรงกับ `users.id` |
| `grp` | VARCHAR(64) | ไม่ | — | ชื่อกลุ่ม กลุ่มและการให้สิทธิ์เริ่มต้นกำหนดไว้ใน `config/permissions.php` |
| `granted_by` | INT | ไม่ | 0 | ID ของบัญชีที่ดำเนินการให้สิทธิ์; 0 หมายถึงผู้ติดตั้งหรือบรรทัดคำสั่งเขียน |
| `granted_at` | TIMESTAMP | ไม่ | CURRENT_TIMESTAMP | เวลาที่ให้สิทธิ์ |

อินเด็กซ์: คีย์หลัก `PRIMARY` (user_id, grp); ทั่วไป `idx_user_groups_grp` (grp)

### group_rules

กฎการแทนที่ที่เขียนจากหน้า «สิทธิ์» ในแผงผู้ดูแล; มีความสำคัญเหนือค่าที่กำหนดใน `config/permissions.php` และการลบหนึ่งแถวจะกลับไปใช้การกำหนดค่า

> `allowed` = 0 คือการปฏิเสธอย่างชัดเจนและชนะการอนุญาตของกลุ่มอื่นใด

| คอลัมน์ | ประเภท | ว่างได้ | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `grp` | VARCHAR(64) | ไม่ | — | ชื่อกลุ่ม |
| `ability` | VARCHAR(128) | ไม่ | — | ชื่อความสามารถ เช่น `users.manage`; รองรับไวด์การ์ด `*` และ `users.*` ด้วย |
| `allowed` | TINYINT | ไม่ | 1 | 1 อนุญาต, 0 ปฏิเสธ |
| `updated_at` | TIMESTAMP | ไม่ | CURRENT_TIMESTAMP | เวลาที่แก้ไขล่าสุด |

อินเด็กซ์: คีย์หลัก `PRIMARY` (grp, ability)

### permission_groups

กลุ่มสิทธิ์ที่กำหนดเองซึ่งสร้างในหน้า «สิทธิ์» ของแอดมิน; กลุ่มในตัวยังกำหนดไว้ใน `config/permissions.php`

> สมาชิกภาพอยู่ใน `user_groups` กฎความสามารถอยู่ใน `group_rules` ลบได้เฉพาะกลุ่มว่าง

| คอลัมน์ | ประเภท | ว่างได้ | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `name` | VARCHAR(64) | ไม่ | — | ชื่อกลุ่ม ไม่ซ้ำ; ตัวพิมพ์เล็ก ตัวเลข และยัติภังค์ |
| `label` | VARCHAR(191) | ไม่ | — | ชื่อกลุ่มที่แสดงในหน้าแอดมิน |
| `created_by` | INT | ไม่ | 0 | id บัญชีผู้สร้าง |
| `created_at` | TIMESTAMP | ไม่ | CURRENT_TIMESTAMP | เวลาที่สร้าง |

อินเด็กซ์: คีย์หลัก `PRIMARY` (name)
