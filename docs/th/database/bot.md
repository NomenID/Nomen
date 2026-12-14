# ตารางข้อมูล: คีย์ Bot

> หน้านี้สร้างโดย `code-scripts/docgen.php`; สร้างใหม่หลังจากแก้ไขโค้ด การแก้ไขด้วยมือจะถูกเขียนทับ
>
> แหล่งที่มา: `database/schema.sql` และ `docs-internal/docmeta/tables.json`

## คีย์ Bot

### bot_keys

ตารางหลักของ BotKey เก็บเฉพาะแฮช SHA-256 ของคีย์ต้นฉบับ แพลตฟอร์ม, scope, รายการอนุญาตทรัพยากร และเวลาหมดอายุทั้งหมดอยู่ที่นี่ คีย์หนึ่งสามารถครอบคลุมหลายแพลตฟอร์มพร้อมกันได้

| ฟิลด์ | ชนิด | รองรับ NULL | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `id` | INT | ไม่ | — | คีย์หลักแบบเพิ่มอัตโนมัติ |
| `key_uid` | CHAR(26) | ไม่ | — | หมายเลขระบุภายนอก (ULID 26 ตัวอักษร) ใช้ใน URL และบันทึก; ไม่เปิดเผยแฮช |
| `token_hash` | VARCHAR(128) | ไม่ | — | แฮช SHA-256 ของคีย์ต้นฉบับ; ข้อความต้นฉบับถูกส่งคืนเพียงครั้งเดียวตอนสร้าง |
| `token_prefix` | VARCHAR(16) | ไม่ | — | คำนำหน้าคีย์ ใช้บนหน้าเพื่อระบุว่าคีย์ใด; ไม่เกี่ยวข้องกับการตรวจสอบ |
| `user_id` | INT | ไม่ | — | บัญชีเจ้าของ (`users.id`) |
| `name` | VARCHAR(80) | ไม่ | — | — |
| `audience` | VARCHAR(32) | ไม่ | — | แพลตฟอร์มหลัก (อันแรกเมื่อมีหลายอัน); รายการทั้งหมดดูที่คีย์ของ scopes |
| `scopes` | TEXT | ไม่ | — | การแมป JSON แพลตฟอร์ม → รายการ scope เช่น `{"local":["site.apps.read","own"]}`; ข้อมูลเก่าเป็นอาร์เรย์ของ scope แปลงตาม audience เมื่ออ่าน |
| `resources` | TEXT | ใช่ | NULL | รายการอนุญาตทรัพยากรจัดกลุ่มตามแพลตฟอร์ม (JSON เช่น `{"space":{"sites":["my-site"]}}`); ข้อมูลเก่าคือ `{"sites":[...]}` |
| `full_access` | TINYINT(1) | ไม่ | 0 | — |
| `created_by_client_id` | VARCHAR(64) | ใช่ | NULL | แอป OAuth ใดที่ออกคีย์นี้; ถ้าไม่ว่างคีย์นี้จะอยู่ได้เฉพาะบนแพลตฟอร์มนั้น |
| `expires_at` | DATETIME | ไม่ | — | เวลา |
| `last_used_at` | DATETIME | ใช่ | NULL | เวลา |
| `last_ip` | VARCHAR(45) | ใช่ | NULL | — |
| `revoked_at` | DATETIME | ใช่ | NULL | เวลา |
| `revoked_reason` | VARCHAR(16) | ใช่ | NULL | `manual` = เพิกถอนด้วยตนเอง, `expired` = เพิกถอนอัตโนมัติเมื่อหมดอายุ |
| `created_at` | DATETIME | ไม่ | CURRENT_TIMESTAMP | เวลาสร้าง |
| `updated_at` | DATETIME | ไม่ | CURRENT_TIMESTAMP | เวลาแก้ไขล่าสุด |

ดัชนี: คีย์หลัก `PRIMARY` (id); ไม่ซ้ำ `uk_bot_keys_uid` (key_uid); ไม่ซ้ำ `uk_bot_keys_hash` (token_hash); ปกติ `idx_bot_keys_user` (user_id); ปกติ `idx_bot_keys_expires` (expires_at)

### bot_approvals

เหตุการณ์การอนุมัติ BotKey ของไซต์นี้ payload และแฮชถูกกำหนดตอนสร้าง; สิ่งที่ดำเนินการหลังการอนุมัติคือเนื้อหานี้

| ฟิลด์ | ชนิด | รองรับ NULL | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `id` | INT | ไม่ | — | คีย์หลักแบบเพิ่มอัตโนมัติ |
| `approval_uid` | CHAR(26) | ไม่ | — | — |
| `key_id` | INT | ไม่ | — | — |
| `key_uid` | CHAR(26) | ไม่ | — | — |
| `user_id` | INT | ไม่ | — | บัญชีเจ้าของ (`users.id`) |
| `audience` | VARCHAR(32) | ไม่ | — | — |
| `scope` | VARCHAR(96) | ไม่ | — | — |
| `action` | VARCHAR(64) | ไม่ | — | — |
| `summary` | TEXT | ไม่ | — | — |
| `payload` | TEXT | ไม่ | — | — |
| `payload_hash` | CHAR(64) | ไม่ | — | SHA-256 ของการกระทำ + เนื้อหาที่ป้อน; ทั้งการอนุมัติและการดำเนินการยึดตามนี้ |
| `status` | VARCHAR(16) | ไม่ | pending | pending / approved / executed / rejected / expired / failed |
| `ip` | VARCHAR(45) | ใช่ | NULL | — |
| `user_agent` | VARCHAR(255) | ใช่ | NULL | UA ของไคลเอ็นต์ |
| `expires_at` | DATETIME | ไม่ | — | เวลา |
| `decided_at` | DATETIME | ใช่ | NULL | เวลา |
| `decided_ip` | VARCHAR(45) | ใช่ | NULL | — |
| `executed_at` | DATETIME | ใช่ | NULL | เวลา |
| `result` | MEDIUMTEXT | ใช่ | NULL | — |
| `created_at` | DATETIME | ไม่ | CURRENT_TIMESTAMP | เวลาสร้าง |

ดัชนี: คีย์หลัก `PRIMARY` (id); ไม่ซ้ำ `uk_bot_approvals_uid` (approval_uid); ปกติ `idx_bot_approvals_key` (key_id); ปกติ `idx_bot_approvals_user_status` (user_id, status); ปกติ `idx_bot_approvals_hash` (payload_hash); ปกติ `idx_bot_approvals_expires` (expires_at)

### bot_events

บันทึกเหตุการณ์น้ำหนักเบาของ BotKey บันทึกการเรียกคีย์, การอนุมัติ, ผลการดำเนินการ และ IP ต้นทาง; คีย์ต้นฉบับไม่ถูกจัดเก็บ

| ฟิลด์ | ชนิด | รองรับ NULL | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `id` | BIGINT | ไม่ | — | คีย์หลักแบบเพิ่มอัตโนมัติ |
| `key_id` | INT | ใช่ | NULL | — |
| `key_uid` | CHAR(26) | ใช่ | NULL | — |
| `user_id` | INT | ใช่ | NULL | บัญชีเจ้าของ (`users.id`) |
| `audience` | VARCHAR(32) | ไม่ | '' | — |
| `scope` | VARCHAR(96) | ไม่ | '' | — |
| `action` | VARCHAR(64) | ไม่ | '' | — |
| `status` | VARCHAR(16) | ไม่ | '' | ตัวบ่งชี้สถานะ |
| `detail` | TEXT | ใช่ | NULL | — |
| `ip` | VARCHAR(45) | ใช่ | NULL | — |
| `user_agent` | VARCHAR(255) | ใช่ | NULL | UA ของไคลเอ็นต์ |
| `created_at` | DATETIME | ไม่ | CURRENT_TIMESTAMP | เวลาสร้าง |

ดัชนี: คีย์หลัก `PRIMARY` (id); ปกติ `idx_bot_events_user` (user_id); ปกติ `idx_bot_events_key` (key_id); ปกติ `idx_bot_events_created` (created_at)
