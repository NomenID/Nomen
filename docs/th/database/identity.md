# ตารางข้อมูล: การเข้าสู่ระบบผ่านบุคคลที่สาม

> หน้าเว็บนี้สร้างโดย `code-scripts/docgen.php`; ให้สร้างใหม่หลังจากแก้ไขโค้ด; การแก้ไขด้วยมือจะถูกเขียนทับ
>
> ที่มา: `database/schema.sql` และ `docs-internal/docmeta/tables.json`

## การเข้าสู่ระบบผ่านบุคคลที่สาม

### identity_providers

การตั้งค่าโปรวายเดอร์สำหรับการเข้าสู่ระบบผ่านบุคคลที่สาม GitHub / Google / Microsoft / CaelLabID เป็นค่าที่ตั้งไว้ล่วงหน้า และคุณยังสามารถเพิ่มโปรวายเดอร์ OAuth2 ของตัวเองได้

| ฟิลด์ | ชนิด | เป็นค่าว่างได้ | ค่าเริ่มต้น | หมายเหตุ |
|---|---|---|---|---|
| `id` | INT | ไม่ได้ | — | คีย์หลักแบบเพิ่มอัตโนมัติ |
| `slug` | VARCHAR(32) | ไม่ได้ | — | — |
| `name` | VARCHAR(64) | ไม่ได้ | — | — |
| `logo` | VARCHAR(255) | ไม่ได้ | '' | — |
| `type` | VARCHAR(16) | ไม่ได้ | oauth2 | — |
| `client_id` | VARCHAR(255) | ไม่ได้ | '' | แอปที่สังกัด (`oauth_clients.client_id`) |
| `client_secret` | VARCHAR(255) | ไม่ได้ | '' | — |
| `authorize_url` | VARCHAR(500) | ไม่ได้ | '' | — |
| `token_url` | VARCHAR(500) | ไม่ได้ | '' | — |
| `userinfo_url` | VARCHAR(500) | ไม่ได้ | '' | — |
| `emails_url` | VARCHAR(500) | ไม่ได้ | '' | — |
| `scopes` | VARCHAR(500) | ไม่ได้ | '' | — |
| `subject_field` | VARCHAR(64) | ไม่ได้ | sub | — |
| `email_field` | VARCHAR(64) | ไม่ได้ | email | — |
| `name_field` | VARCHAR(64) | ไม่ได้ | name | — |
| `avatar_field` | VARCHAR(64) | ไม่ได้ | picture | — |
| `email_verified_field` | VARCHAR(64) | ไม่ได้ | '' | — |
| `token_auth` | VARCHAR(8) | ไม่ได้ | post | — |
| `extra_authorize_params` | VARCHAR(500) | ไม่ได้ | '' | — |
| `enabled` | TINYINT(1) | ไม่ได้ | 1 | — |
| `sort_order` | INT | ไม่ได้ | 0 | — |
| `created_at` | DATETIME | ไม่ได้ | CURRENT_TIMESTAMP | เวลาที่สร้าง |
| `updated_at` | DATETIME | ไม่ได้ | CURRENT_TIMESTAMP | เวลาที่แก้ไขล่าสุด |

ดัชนี: คีย์หลัก `PRIMARY` (id); แบบไม่ซ้ำ `uk_identity_providers_slug` (slug)

### user_identities

ความสัมพันธ์การผูกระหว่างผู้ใช้กับตัวตนของบุคคลที่สาม บัญชีหนึ่งสามารถผูกกับโปรวายเดอร์ได้หลายราย; เฉพาะตัวตนที่มีอีเมลยืนยันแล้วเท่านั้นที่จะรวมเข้ากับบัญชีอีเมลเดียวกันโดยอัตโนมัติ

| ฟิลด์ | ชนิด | เป็นค่าว่างได้ | ค่าเริ่มต้น | หมายเหตุ |
|---|---|---|---|---|
| `id` | BIGINT | ไม่ได้ | — | คีย์หลักแบบเพิ่มอัตโนมัติ |
| `user_id` | INT | ไม่ได้ | — | บัญชีที่สังกัด (`users.id`) |
| `provider_id` | INT | ไม่ได้ | — | — |
| `subject` | VARCHAR(191) | ไม่ได้ | — | — |
| `email` | VARCHAR(255) | ได้ | NULL | — |
| `display_name` | VARCHAR(191) | ได้ | NULL | — |
| `avatar_url` | VARCHAR(500) | ได้ | NULL | — |
| `raw` | MEDIUMTEXT | ได้ | — | — |
| `created_at` | DATETIME | ไม่ได้ | CURRENT_TIMESTAMP | เวลาที่สร้าง |
| `updated_at` | DATETIME | ไม่ได้ | CURRENT_TIMESTAMP | เวลาที่แก้ไขล่าสุด |

ดัชนี: คีย์หลัก `PRIMARY` (id); แบบไม่ซ้ำ `uk_user_identities_provider_subject` (provider_id, subject); แบบไม่ซ้ำ `uk_user_identities_user_provider` (user_id, provider_id); แบบปกติ `idx_user_identities_user` (user_id)
