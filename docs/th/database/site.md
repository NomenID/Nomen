# ตารางฐานข้อมูล: ไซต์และเนื้อหา

> หน้านี้ถูกสร้างโดย `code-scripts/docgen.php` หลังจากแก้ไขโค้ดให้สร้างใหม่ได้เลย การแก้ไขด้วยมือจะถูกเขียนทับ
>
> ที่มา: `database/schema.sql` และ `docs-internal/docmeta/tables.json`

## ไซต์และเนื้อหา

### site_settings

การตั้งค่าไซต์ที่สามารถแก้ไขได้จากหน้า «การตั้งค่า» ในแผงผู้ดูแล จัดเก็บเป็นคู่คีย์–ค่า และแทนที่ค่าเริ่มต้นที่มีชื่อเดียวกันใน `config/`

| ฟิลด์ | ชนิด | รองรับค่าว่าง | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `k` | VARCHAR(64) | ไม่ | — | — |
| `v` | TEXT | ไม่ | — | — |

ดัชนี: คีย์หลัก `PRIMARY` (k)

### app_meta

ข้อมูลเมตาของไซต์ บันทึกเวอร์ชันที่ติดตั้งและสถานะการอัปเกรด `php bin/nomen upgrade` ใช้ข้อมูลนี้เพื่อตรวจสอบว่ามี migration ที่ต้องรันหรือไม่

| ฟิลด์ | ชนิด | รองรับค่าว่าง | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `k` | VARCHAR(64) | ไม่ | — | — |
| `v` | TEXT | ไม่ | — | — |

ดัชนี: คีย์หลัก `PRIMARY` (k)

### activity_logs

บันทึกกิจกรรม การเข้าสู่ระบบ การเปลี่ยนรหัสผ่าน และการดำเนินการในแผงผู้ดูแลทั้งหมดถูกบันทึกไว้ที่นี่ แผงผู้ดูแลแสดงตาม UNID และปลั๊กอินเขียนผ่าน `ActivityLog::record`

| ฟิลด์ | ชนิด | รองรับค่าว่าง | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `id` | BIGINT | ไม่ | — | คีย์หลักแบบเพิ่มอัตโนมัติ |
| `unid` | CHAR(26) | ไม่ | — | หมายเลขภายนอก (ULID 26 ตัวอักษร ระบบจะแสดงเฉพาะหมายเลขนี้บนอินเทอร์เฟซ) |
| `actor_type` | ENUM('USER','ADMIN','SYSTEM') | ไม่ | user | — |
| `actor_id` | INT | ใช่ | NULL | — |
| `actor_username` | VARCHAR(64) | ใช่ | NULL | — |
| `action` | VARCHAR(64) | ไม่ | — | — |
| `category` | VARCHAR(32) | ไม่ | — | — |
| `level` | VARCHAR(16) | ไม่ | blue | — |
| `target_type` | VARCHAR(32) | ใช่ | NULL | — |
| `target_id` | VARCHAR(64) | ใช่ | NULL | — |
| `target_name` | VARCHAR(255) | ใช่ | NULL | — |
| `summary` | VARCHAR(255) | ใช่ | NULL | — |
| `changes` | MEDIUMTEXT | ใช่ | — | — |
| `ip_address` | VARCHAR(45) | ใช่ | NULL | IP ของไคลเอ็นต์ |
| `user_agent` | VARCHAR(500) | ใช่ | NULL | UA ของไคลเอ็นต์ |
| `device_name` | VARCHAR(100) | ใช่ | NULL | — |
| `created_at` | DATETIME | ไม่ | CURRENT_TIMESTAMP | เวลาสร้าง |

ดัชนี: เฉพาะ `uk_unid` (unid); คีย์หลัก `PRIMARY` (id); ปกติ `idx_actor` (actor_type, actor_id, created_at); ปกติ `idx_action` (action, created_at); ปกติ `idx_category` (category, created_at); ปกติ `idx_level` (level, created_at); ปกติ `idx_created` (created_at)

### notifications

การแจ้งเตือนภายในไซต์ `notification.created` จะถูกเรียกหลังจากบันทึกแถวลงฐานข้อมูลแล้วเท่านั้น การส่งอีเมลจะขึ้นอยู่กับสวิตช์หมวดหมู่ของผู้ใช้

| ฟิลด์ | ชนิด | รองรับค่าว่าง | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `id` | BIGINT | ไม่ | — | คีย์หลักแบบเพิ่มอัตโนมัติ |
| `user_id` | INT | ไม่ | — | บัญชีที่เป็นเจ้าของ (`users.id`) |
| `category` | VARCHAR(20) | ไม่ | — | — |
| `title` | VARCHAR(190) | ไม่ | — | — |
| `body` | TEXT | ไม่ | — | — |
| `link` | VARCHAR(500) | ใช่ | NULL | — |
| `link_text` | VARCHAR(50) | ใช่ | NULL | — |
| `dedupe_key` | VARCHAR(64) | ใช่ | NULL | — |
| `email_sent_at` | DATETIME | ใช่ | NULL | เวลา |
| `read_at` | DATETIME | ใช่ | NULL | เวลา |
| `created_at` | DATETIME | ไม่ | CURRENT_TIMESTAMP | เวลาสร้าง |

ดัชนี: คีย์หลัก `PRIMARY` (id); เฉพาะ `uk_user_dedupe` (user_id, dedupe_key); ปกติ `idx_user_read` (user_id, read_at)

### user_notification_settings

สวิตช์ของหมวดหมู่การแจ้งเตือน หากไม่มีบันทึกแสดงว่าทุกอย่างใช้ค่าเริ่มต้น และจะบันทึกแถวเฉพาะหมวดหมู่ที่ผู้ใช้เปลี่ยนเท่านั้น

| ฟิลด์ | ชนิด | รองรับค่าว่าง | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `user_id` | INT | ไม่ | — | บัญชีที่เป็นเจ้าของ (`users.id`) |
| `notify_system_important` | TINYINT | ไม่ | 1 | — |
| `notify_system_general` | TINYINT | ไม่ | 0 | — |
| `notify_system_interact` | TINYINT | ไม่ | 0 | — |
| `updated_at` | DATETIME | ไม่ | CURRENT_TIMESTAMP | เวลาแก้ไขครั้งล่าสุด |

ดัชนี: คีย์หลัก `PRIMARY` (user_id)

### cache_items

ตารางที่ใช้โดยไดรเวอร์แคชของฐานข้อมูล เมื่อไม่ได้กำหนดค่า Redis แคชจะถูกเก็บไว้ที่นี่ โดยแต่ละคีย์เก็บเวลาหมดอายุและค่าที่ซีเรียลไลซ์แล้ว

| ฟิลด์ | ชนิด | รองรับค่าว่าง | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `k` | VARCHAR(191) | ไม่ | — | — |
| `v` | MEDIUMTEXT | ไม่ | — | — |
| `expires_at` | INT | ไม่ | — | เวลา |

ดัชนี: คีย์หลัก `PRIMARY` (k); ปกติ `idx_expires_at` (expires_at)

### scheduled_tasks

สถานะการทำงานของงานที่กำหนดเวลาไว้ หนึ่งแถวต่อหนึ่งงาน บันทึกช่วงเวลารัน เวลารันครั้งถัดไป ล็อกการครอบครอง และผลลัพธ์ครั้งล่าสุด คอลัมน์เวลาเป็น Unix timestamp ทั้งหมด

| ฟิลด์ | ชนิด | รองรับค่าว่าง | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `name` | VARCHAR(64) | ไม่ | — | id ของงาน แกนกลางใช้ `core.tick` และปลั๊กอินใช้ `slug.name` |
| `interval_seconds` | INT | ไม่ | 300 | ช่วงเวลารันที่งานประกาศไว้ ใช้สำหรับแสดงในแผงผู้ดูแลเท่านั้น เวลาที่ครบกำหนดจริงให้ดูที่ `next_run_at` |
| `next_run_at` | BIGINT | ไม่ | 0 | เวลาครบกำหนดถัดไป 0 หมายถึงจะรันใน heartbeat ถัดไป |
| `running_until` | BIGINT | ไม่ | 0 | เวลาหมดอายุของล็อกการครอบครอง 0 หมายถึงว่าง |
| `last_run_at` | BIGINT | ไม่ | 0 | เวลาที่เริ่มทำงานครั้งล่าสุด |
| `last_finished_at` | BIGINT | ไม่ | 0 | เวลาที่สิ้นสุดครั้งล่าสุด |
| `last_status` | VARCHAR(16) | ไม่ | '' | `running` / `ok` / `error` |
| `last_error` | VARCHAR(1000) | ไม่ | '' | ข้อความผิดพลาดของความล้มเหลวครั้งล่าสุด จะถูกล้างเมื่อสำเร็จ |
| `failures` | INT | ไม่ | 0 | จำนวนครั้งที่ล้มเหลวติดต่อกัน จะถูกรีเซ็ตเป็นศูนย์เมื่อสำเร็จหนึ่งครั้ง |

ดัชนี: คีย์หลัก `PRIMARY` (name)

### scheduled_queue

คิวของงานแบบครั้งเดียว `Schedule::soon()` เขียน id ของงาน payload และเวลาครบกำหนดลงในคิวนี้ จากนั้นจะทำงานใน heartbeat ถัดไป Callback ลงทะเบียนไว้ใน `schedule.handlers` และไม่เก็บ closure

| ฟิลด์ | ชนิด | รองรับค่าว่าง | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `id` | BIGINT | ไม่ | — | คีย์หลักแบบเพิ่มอัตโนมัติ |
| `task` | VARCHAR(64) | ไม่ | — | id ของงานในคิว ตรงกับ callback ที่ลงทะเบียนใน `schedule.handlers` |
| `payload` | MEDIUMTEXT | ไม่ | — | สตริง JSON ข้อมูลที่ callback จะได้รับ |
| `due_at` | BIGINT | ไม่ | 0 | เวลาครบกำหนด Unix timestamp |
| `created_at` | BIGINT | ไม่ | 0 | เวลาที่เข้าคิว |
| `claimed_until` | BIGINT | ไม่ | 0 | เวลาหมดอายุของล็อกการทำงาน 0 หมายถึงว่าง |
| `status` | VARCHAR(16) | ไม่ | queued | `queued` / `running` / `ok` / `skipped` / `error` |
| `error` | VARCHAR(1000) | ไม่ | '' | ข้อความผิดพลาดของความล้มเหลวครั้งล่าสุด |
| `finished_at` | BIGINT | ไม่ | 0 | เวลาสิ้นสุด 0 หมายถึงยังไม่เสร็จ |

ดัชนี: คีย์หลัก `PRIMARY` (id); ปกติ `idx_scheduled_queue_due` (status, due_at); ปกติ `idx_scheduled_queue_task` (task)

### scheduled_runs

สิ่งที่ตัวจัดตารางรันเมื่อเร็ว ๆ นี้ งานปกติและงานในคิวจะบันทึกหนึ่งแถวต่อหนึ่งงาน `Schedule::recentRuns()` และ `Schedule::running()` อ่านตารางนี้ บันทึกที่เก่ากว่า 7 วันจะถูกล้างโดย heartbeat

| ฟิลด์ | ชนิด | รองรับค่าว่าง | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `id` | BIGINT | ไม่ | — | คีย์หลักแบบเพิ่มอัตโนมัติ |
| `task` | VARCHAR(64) | ไม่ | — | id ของงาน |
| `kind` | VARCHAR(16) | ไม่ | task | `task` (งานปกติ) / `queue` (งานครั้งเดียวในคิว) |
| `started_at` | BIGINT | ไม่ | 0 | เวลาเริ่ม |
| `finished_at` | BIGINT | ไม่ | 0 | เวลาสิ้นสุด 0 หมายถึงยังรันอยู่ |
| `status` | VARCHAR(16) | ไม่ | '' | `running` / `ok` / `skipped` / `error` |
| `output` | VARCHAR(1000) | ไม่ | '' | ข้อความผิดพลาดบวกเวลาที่ใช้ เมื่อสำเร็จจะมีเฉพาะเวลาที่ใช้ |

ดัชนี: คีย์หลัก `PRIMARY` (id); ปกติ `idx_scheduled_runs_started` (started_at); ปกติ `idx_scheduled_runs_open` (finished_at)

### plugin_migrations

บันทึกการดำเนินการของ migration ของปลั๊กอิน `php bin/nomen plugins migrate` ตรวจตามตารางและชื่อไฟล์ว่ารายการใดรันไปแล้ว

| ฟิลด์ | ชนิด | รองรับค่าว่าง | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `plugin` | VARCHAR(64) | ไม่ | — | — |
| `filename` | VARCHAR(191) | ไม่ | — | — |
| `applied_at` | DATETIME | ไม่ | CURRENT_TIMESTAMP | เวลา |

ดัชนี: คีย์หลัก `PRIMARY` (plugin, filename)
