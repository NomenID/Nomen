# ตารางข้อมูล: การกู้คืนบัญชีและครอบครัว

> หน้าเว็บนี้สร้างโดย `code-scripts/docgen.php`; หลังจากแก้โค้ดให้สร้างใหม่ได้เลย — การแก้ไขด้วยมือจะถูกเขียนทับ
>
> ที่มา: `database/schema.sql` และ `docs-internal/docmeta/tables.json`

## การกู้คืนบัญชีและครอบครัว

### account_recovery_requests

เรื่องร้องเรียนเพื่อกู้คืนบัญชี ข้อมูลที่ผู้ใช้กรอก เอกสารประกอบที่อัปโหลด ผลการตรวจสอบของผู้ดูแลระบบ และโทเค็นกู้คืนแบบใช้ครั้งเดียวทั้งหมดอยู่ที่นี่

| ฟิลด์ | ชนิด | เป็นค่าว่างได้ | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `id` | INT | ไม่ | — | คีย์หลักแบบเพิ่มอัตโนมัติ |
| `unid` | CHAR(26) | ไม่ | — | เลขที่ภายนอก (ULID 26 อักขระ เฉพาะค่านี้เท่านั้นที่แสดงในอินเทอร์เฟซ) |
| `user_id` | INT | ไม่ | — | บัญชีเจ้าของ (`users.id`) |
| `username` | VARCHAR(64) | ไม่ | — | — |
| `account_email` | VARCHAR(255) | ใช่ | NULL | — |
| `birth_date_input` | DATE | ใช่ | NULL | — |
| `gender_input` | VARCHAR(32) | ใช่ | NULL | — |
| `birth_date_match` | TINYINT(1) | ใช่ | NULL | — |
| `gender_match` | TINYINT(1) | ใช่ | NULL | — |
| `description` | TEXT | ใช่ | — | — |
| `contact_email` | VARCHAR(255) | ไม่ | — | — |
| `status` | ENUM('PENDING','APPROVED','REJECTED','COMPLETED') | ไม่ | pending | ตัวบ่งชี้สถานะ |
| `admin_note` | TEXT | ใช่ | — | — |
| `skip_extra_methods` | TINYINT(1) | ไม่ | 0 | — |
| `reviewed_by` | INT | ใช่ | NULL | — |
| `reviewed_at` | DATETIME | ใช่ | NULL | เวลา |
| `recovery_token_hash` | CHAR(128) | ใช่ | NULL | — |
| `recovery_token_expires_at` | DATETIME | ใช่ | NULL | เวลา |
| `recovery_token_used_at` | DATETIME | ใช่ | NULL | เวลา |
| `completed_at` | DATETIME | ใช่ | NULL | เวลา |
| `admin_email_notify_at` | DATETIME | ใช่ | NULL | เวลา |
| `ip_address` | VARCHAR(45) | ใช่ | NULL | IP ของไคลเอนต์ |
| `user_agent` | VARCHAR(500) | ใช่ | NULL | UA ของไคลเอนต์ |
| `created_at` | DATETIME | ไม่ | CURRENT_TIMESTAMP | เวลาที่สร้าง |

ดัชนี: ดัชนีเฉพาะ `uk_unid` (unid); คีย์หลัก `PRIMARY` (id); ดัชนีธรรมดา `idx_user` (user_id); ดัชนีธรรมดา `idx_status_created` (status, created_at); ดัชนีธรรมดา `idx_token` (recovery_token_hash)

### family_groups

กลุ่มครอบครัว จะใช้งานเมื่อเปิดฟีเจอร์เสริม `guardians` แล้วเท่านั้น บัญชีของผู้เยาว์จะอยู่ในกลุ่มครอบครัวหนึ่งกลุ่ม

| ฟิลด์ | ชนิด | เป็นค่าว่างได้ | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `id` | INT | ไม่ | — | คีย์หลักแบบเพิ่มอัตโนมัติ |
| `unid` | CHAR(26) | ไม่ | — | เลขที่ภายนอก (ULID 26 อักขระ เฉพาะค่านี้เท่านั้นที่แสดงในอินเทอร์เฟซ) |
| `status` | VARCHAR(16) | ไม่ | unclaimed | ตัวบ่งชี้สถานะ |
| `created_at` | DATETIME | ไม่ | CURRENT_TIMESTAMP | เวลาที่สร้าง |
| `claimed_at` | DATETIME | ใช่ | NULL | เวลา |
| `updated_at` | DATETIME | ไม่ | CURRENT_TIMESTAMP | เวลาที่แก้ไขครั้งล่าสุด |

ดัชนี: ดัชนีเฉพาะ `uk_unid` (unid); คีย์หลัก `PRIMARY` (id)

### family_members

สมาชิกครอบครัวและความสัมพันธ์ผู้ปกครอง รายงานว่าใครเป็นผู้ปกครองของใคร ยอมรับคำเชิญหรือไม่ และความสัมพันธ์ได้สิ้นสุดลงแล้วหรือยัง

| ฟิลด์ | ชนิด | เป็นค่าว่างได้ | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `id` | INT | ไม่ | — | คีย์หลักแบบเพิ่มอัตโนมัติ |
| `group_id` | INT | ไม่ | — | — |
| `kind` | VARCHAR(8) | ไม่ | — | — |
| `user_id` | INT | ใช่ | NULL | บัญชีเจ้าของ (`users.id`) |
| `email` | VARCHAR(255) | ใช่ | NULL | — |
| `relationship` | VARCHAR(16) | ใช่ | NULL | — |
| `status` | VARCHAR(16) | ไม่ | — | ตัวบ่งชี้สถานะ |
| `consent_at` | DATETIME | ใช่ | NULL | เวลา |
| `release_requested_at` | DATETIME | ใช่ | NULL | เวลา |
| `independent_at` | DATETIME | ใช่ | NULL | เวลา |
| `independent_reason` | VARCHAR(16) | ใช่ | NULL | — |
| `left_at` | DATETIME | ใช่ | NULL | เวลา |
| `created_at` | DATETIME | ไม่ | CURRENT_TIMESTAMP | เวลาที่สร้าง |
| `updated_at` | DATETIME | ไม่ | CURRENT_TIMESTAMP | เวลาที่แก้ไขครั้งล่าสุด |

ดัชนี: คีย์หลัก `PRIMARY` (id); ดัชนีธรรมดา `idx_group` (group_id); ดัชนีธรรมดา `idx_user_kind` (user_id, kind); ดัชนีธรรมดา `idx_guardian_email` (email)
