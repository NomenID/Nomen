# ตารางข้อมูล: OAuth และแพลตฟอร์มเปิด

> หน้านี้สร้างขึ้นโดย `code-scripts/docgen.php` เพียงแค่สร้างใหม่หลังจากแก้ไขโค้ด การแก้ไขด้วยมือจะถูกเขียนทับ
>
> ที่มา: `database/schema.sql` และ `docs-internal/docmeta/tables.json`

## OAuth และแพลตฟอร์มเปิด

### oauth_clients

แอปพลิเคชัน OAuth ทั้ง `client_id` / `client_secret`, รายการอนุญาต callback, scope ที่อนุญาต และนักพัฒนาที่เป็นเจ้าของอยู่ในตารางนี้ทั้งหมด

| ฟิลด์ | ประเภท | เป็น NULL ได้ | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `id` | INT | ไม่ | — | คีย์หลักแบบเพิ่มอัตโนมัติ |
| `client_id` | VARCHAR(64) | ไม่ | — | ตัวระบุสาธารณะของแอปพลิเคชัน ปรากฏในลิงก์การอนุญาต |
| `client_secret` | VARCHAR(128) | ไม่ | — | คีย์ลับของแอปพลิเคชัน เก็บเพียงแฮชเท่านั้น แสดงให้ผู้ดูแลเว็บดูครั้งเดียวตอนสร้าง |
| `client_type` | VARCHAR(20) | ไม่ | confidential | — |
| `pkce_required` | TINYINT(1) | ไม่ | 0 | — |
| `name` | VARCHAR(128) | ไม่ | — | — |
| `icon` | VARCHAR(255) | ใช่ | NULL | — |
| `description` | TEXT | ใช่ | — | — |
| `homepage_url` | VARCHAR(512) | ใช่ | NULL | — |
| `logo_url` | VARCHAR(512) | ใช่ | NULL | — |
| `redirect_uris` | TEXT | ไม่ | — | รายการอนุญาตที่อยู่ callback หลายรายการคั่นด้วยบรรทัดใหม่ ต้องตรงกันแบบทุกไบต์ |
| `scopes` | VARCHAR(512) | ไม่ | openid profile email | — |
| `owner_id` | INT | ใช่ | NULL | — |
| `developer_id` | INT | ใช่ | NULL | นักพัฒนาที่เป็นเจ้าของ (`developers.id`) |
| `created_by_bot_key` | CHAR(26) | ใช่ | NULL | BotKey ใดที่สร้าง (เก็บ `bot_keys.key_uid`); 「เนื้อหาที่สร้างโดย BotKey นี้」จะถือว่าเป็นของมัน |
| `status` | TINYINT(1) | ไม่ | 1 | ตัวบ่งชี้สถานะ |
| `created_at` | DATETIME | ไม่ | CURRENT_TIMESTAMP | เวลาที่สร้าง |
| `updated_at` | DATETIME | ไม่ | CURRENT_TIMESTAMP | เวลาที่แก้ไขล่าสุด |

ดัชนี: คีย์หลัก `PRIMARY`（id）；ไม่ซ้ำ `client_id`（client_id）；ปกติ `idx_client_id`（client_id）；ปกติ `owner_id`（owner_id）；ปกติ `idx_developer_id`（developer_id）

### oauth_authorization_codes

รหัสอนุญาตแบบใช้ครั้งเดียว อายุ 10 นาที ใช้แลก token แล้วจะถูกยกเลิกทันที รหัสหนึ่งใช้แลกได้เพียงครั้งเดียว

| ฟิลด์ | ประเภท | เป็น NULL ได้ | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `id` | INT | ไม่ | — | คีย์หลักแบบเพิ่มอัตโนมัติ |
| `code` | VARCHAR(128) | ไม่ | — | — |
| `client_id` | VARCHAR(64) | ไม่ | — | แอปพลิเคชันที่สังกัดอยู่ (`oauth_clients.client_id`) |
| `user_id` | INT | ไม่ | — | บัญชีที่สังกัดอยู่ (`users.id`) |
| `redirect_uri` | VARCHAR(512) | ไม่ | — | — |
| `scopes` | VARCHAR(512) | ไม่ | — | — |
| `code_challenge` | VARCHAR(256) | ใช่ | NULL | — |
| `code_challenge_method` | VARCHAR(10) | ใช่ | NULL | — |
| `nonce` | VARCHAR(255) | ใช่ | NULL | — |
| `expires_at` | DATETIME | ไม่ | — | เวลา |
| `created_at` | DATETIME | ไม่ | CURRENT_TIMESTAMP | เวลาที่สร้าง |

ดัชนี: คีย์หลัก `PRIMARY`（id）；ไม่ซ้ำ `code`（code）；ปกติ `idx_code`（code）；ปกติ `idx_expires`（expires_at）；ปกติ `client_id`（client_id）；ปกติ `user_id`（user_id）

### oauth_access_tokens

โทเคนการเข้าถึงที่ออกให้แล้ว ในตารางเก็บเพียงแฮช ข้อความจริงจะส่งกลับให้แอปพลิเคชันเพียงครั้งเดียวตอนออกโทเคน

| ฟิลด์ | ประเภท | เป็น NULL ได้ | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `id` | INT | ไม่ | — | คีย์หลักแบบเพิ่มอัตโนมัติ |
| `token_hash` | VARCHAR(128) | ไม่ | — | — |
| `client_id` | VARCHAR(64) | ไม่ | — | แอปพลิเคชันที่สังกัดอยู่ (`oauth_clients.client_id`) |
| `user_id` | INT | ไม่ | — | บัญชีที่สังกัดอยู่ (`users.id`) |
| `scopes` | VARCHAR(512) | ไม่ | — | — |
| `expires_at` | DATETIME | ไม่ | — | เวลา |
| `revoked` | TINYINT(1) | ไม่ | 0 | — |
| `created_at` | DATETIME | ไม่ | CURRENT_TIMESTAMP | เวลาที่สร้าง |

ดัชนี: คีย์หลัก `PRIMARY`（id）；ไม่ซ้ำ `token_hash`（token_hash）；ปกติ `idx_token_hash`（token_hash）；ปกติ `idx_expires`（expires_at）；ปกติ `client_id`（client_id）；ปกติ `user_id`（user_id）

### oauth_refresh_tokens

โทเคนรีเฟรช เก็บเพียงแฮชเช่นกัน รีเฟรชครั้งเดียวโทเคนเก่าจะหมดอายุทันทีและออกโทเคนใหม่แทน

| ฟิลด์ | ประเภท | เป็น NULL ได้ | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `id` | INT | ไม่ | — | คีย์หลักแบบเพิ่มอัตโนมัติ |
| `token_hash` | VARCHAR(128) | ไม่ | — | — |
| `access_token_id` | INT | ไม่ | — | — |
| `client_id` | VARCHAR(64) | ไม่ | — | แอปพลิเคชันที่สังกัดอยู่ (`oauth_clients.client_id`) |
| `user_id` | INT | ไม่ | — | บัญชีที่สังกัดอยู่ (`users.id`) |
| `scopes` | VARCHAR(512) | ไม่ | — | — |
| `expires_at` | DATETIME | ไม่ | — | เวลา |
| `revoked` | TINYINT(1) | ไม่ | 0 | — |
| `created_at` | DATETIME | ไม่ | CURRENT_TIMESTAMP | เวลาที่สร้าง |

ดัชนี: คีย์หลัก `PRIMARY`（id）；ไม่ซ้ำ `token_hash`（token_hash）；ปกติ `idx_token_hash`（token_hash）；ปกติ `access_token_id`（access_token_id）；ปกติ `client_id`（client_id）；ปกติ `user_id`（user_id）

### developers

โปรไฟล์นักพัฒนาแอปพลิเคชัน บนแพลตฟอร์มเปิด นักพัฒนาหนึ่งคนสามารถเป็นเจ้าของหลายแอปพลิเคชันได้ แอปพลิเคชันชี้กลับผ่าน `developer_id`

| ฟิลด์ | ประเภท | เป็น NULL ได้ | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `id` | INT | ไม่ | — | คีย์หลักแบบเพิ่มอัตโนมัติ |
| `user_id` | INT | ไม่ | — | บัญชีที่สังกัดอยู่ (`users.id`) |
| `name` | VARCHAR(128) | ไม่ | — | — |
| `icon` | VARCHAR(255) | ใช่ | NULL | — |
| `api_token_hash` | VARCHAR(128) | ใช่ | NULL | — |
| `status` | TINYINT(1) | ไม่ | 1 | ตัวบ่งชี้สถานะ |
| `created_at` | DATETIME | ไม่ | CURRENT_TIMESTAMP | เวลาที่สร้าง |
| `updated_at` | DATETIME | ไม่ | CURRENT_TIMESTAMP | เวลาที่แก้ไขล่าสุด |

ดัชนี: คีย์หลัก `PRIMARY`（id）；ไม่ซ้ำ `uk_user`（user_id）

### user_authorizations

บันทึกการอนุญาตที่ผู้ใช้ให้แก่แอปพลิเคชัน ใช้ตัดสินว่า「เคยอนุญาตแล้วไม่ต้องยืนยันอีก」และให้ผู้ใช้เพิกถอนได้ในหน้าตั้งค่า

| ฟิลด์ | ประเภท | เป็น NULL ได้ | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `id` | INT | ไม่ | — | คีย์หลักแบบเพิ่มอัตโนมัติ |
| `user_id` | INT | ไม่ | — | บัญชีที่สังกัดอยู่ (`users.id`) |
| `client_id` | VARCHAR(64) | ไม่ | — | แอปพลิเคชันที่สังกัดอยู่ (`oauth_clients.client_id`) |
| `scopes` | VARCHAR(512) | ไม่ | — | — |
| `created_at` | DATETIME | ไม่ | CURRENT_TIMESTAMP | เวลาที่สร้าง |
| `updated_at` | DATETIME | ไม่ | CURRENT_TIMESTAMP | เวลาที่แก้ไขล่าสุด |

ดัชนี: คีย์หลัก `PRIMARY`（id）；ไม่ซ้ำ `uk_user_client`（user_id, client_id）；ปกติ `client_id`（client_id）

### user_app_subjects

การแมป sub ระดับแอปพลิเคชัน `sub` ของ OIDC ถูกสร้างตามแอปพลิเคชัน คนคนเดียวกันจะได้ค่าที่ต่างกันในแต่ละแอปพลิเคชัน

| ฟิลด์ | ประเภท | เป็น NULL ได้ | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `id` | INT | ไม่ | — | คีย์หลักแบบเพิ่มอัตโนมัติ |
| `user_id` | INT | ไม่ | — | บัญชีที่สังกัดอยู่ (`users.id`) |
| `client_id` | VARCHAR(64) | ไม่ | — | แอปพลิเคชันที่สังกัดอยู่ (`oauth_clients.client_id`) |
| `subject_id` | VARCHAR(64) | ไม่ | — | หมายเลขผู้ใช้ที่แอปพลิเคชันนั้นมองเห็น ไม่ซ้ำทั่วโลก และไม่เปลี่ยนแปลงเมื่อเปลี่ยนชื่อบัญชี |
| `created_at` | TIMESTAMP | ใช่ | CURRENT_TIMESTAMP | เวลาที่สร้าง |

ดัชนี: คีย์หลัก `PRIMARY`（id）；ไม่ซ้ำ `uq_user_client`（user_id, client_id）；ไม่ซ้ำ `uq_subject`（subject_id）；ปกติ `client_id`（client_id）
