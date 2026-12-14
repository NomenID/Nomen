# Таблиці даних: відновлення облікового запису та сім'ї

> Цю сторінку генерує `code-scripts/docgen.php`; після зміни коду просто згенеруйте її заново — ручні правки буде перезаписано.
>
> Джерело: `database/schema.sql` та `docs-internal/docmeta/tables.json`

## Відновлення облікового запису та сім'ї

### account_recovery_requests

Заявки на відновлення облікового запису. Тут зберігаються дані, заповнені користувачем, завантажені підтвердні матеріали, висновок адміністратора та одноразовий токен відновлення.

| Поле | Тип | Допускає NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `id` | INT | ні | — | автоінкрементний первинний ключ |
| `unid` | CHAR(26) | ні | — | зовнішній ідентифікатор (26-значний ULID, в інтерфейсі показується лише він) |
| `user_id` | INT | ні | — | обліковий запис, якому належить (`users.id`) |
| `username` | VARCHAR(64) | ні | — | — |
| `account_email` | VARCHAR(255) | так | NULL | — |
| `birth_date_input` | DATE | так | NULL | — |
| `gender_input` | VARCHAR(32) | так | NULL | — |
| `birth_date_match` | TINYINT(1) | так | NULL | — |
| `gender_match` | TINYINT(1) | так | NULL | — |
| `description` | TEXT | так | — | — |
| `contact_email` | VARCHAR(255) | ні | — | — |
| `status` | ENUM('PENDING','APPROVED','REJECTED','COMPLETED') | ні | pending | позначка статусу |
| `admin_note` | TEXT | так | — | — |
| `skip_extra_methods` | TINYINT(1) | ні | 0 | — |
| `reviewed_by` | INT | так | NULL | — |
| `reviewed_at` | DATETIME | так | NULL | час |
| `recovery_token_hash` | CHAR(128) | так | NULL | — |
| `recovery_token_expires_at` | DATETIME | так | NULL | час |
| `recovery_token_used_at` | DATETIME | так | NULL | час |
| `completed_at` | DATETIME | так | NULL | час |
| `admin_email_notify_at` | DATETIME | так | NULL | час |
| `ip_address` | VARCHAR(45) | так | NULL | IP клієнта |
| `user_agent` | VARCHAR(500) | так | NULL | UA клієнта |
| `created_at` | DATETIME | ні | CURRENT_TIMESTAMP | час створення |

Індекси: унікальний `uk_unid` (unid); первинний ключ `PRIMARY` (id); звичайний `idx_user` (user_id); звичайний `idx_status_created` (status, created_at); звичайний `idx_token` (recovery_token_hash)

### family_groups

Сімейні групи. Використовуються лише після ввімкнення необов'язкової функції `guardians`; обліковий запис неповнолітнього належить до однієї сімейної групи.

| Поле | Тип | Допускає NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `id` | INT | ні | — | автоінкрементний первинний ключ |
| `unid` | CHAR(26) | ні | — | зовнішній ідентифікатор (26-значний ULID, в інтерфейсі показується лише він) |
| `status` | VARCHAR(16) | ні | unclaimed | позначка статусу |
| `created_at` | DATETIME | ні | CURRENT_TIMESTAMP | час створення |
| `claimed_at` | DATETIME | так | NULL | час |
| `updated_at` | DATETIME | ні | CURRENT_TIMESTAMP | час останньої зміни |

Індекси: унікальний `uk_unid` (unid); первинний ключ `PRIMARY` (id)

### family_members

Члени сім'ї та відносини опіки. Фіксує, хто чий опікун, чи прийнято запрошення та чи розірвано зв'язок.

| Поле | Тип | Допускає NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `id` | INT | ні | — | автоінкрементний первинний ключ |
| `group_id` | INT | ні | — | — |
| `kind` | VARCHAR(8) | ні | — | — |
| `user_id` | INT | так | NULL | обліковий запис, якому належить (`users.id`) |
| `email` | VARCHAR(255) | так | NULL | — |
| `relationship` | VARCHAR(16) | так | NULL | — |
| `status` | VARCHAR(16) | ні | — | позначка статусу |
| `consent_at` | DATETIME | так | NULL | час |
| `release_requested_at` | DATETIME | так | NULL | час |
| `independent_at` | DATETIME | так | NULL | час |
| `independent_reason` | VARCHAR(16) | так | NULL | — |
| `left_at` | DATETIME | так | NULL | час |
| `created_at` | DATETIME | ні | CURRENT_TIMESTAMP | час створення |
| `updated_at` | DATETIME | ні | CURRENT_TIMESTAMP | час останньої зміни |

Індекси: первинний ключ `PRIMARY` (id); звичайний `idx_group` (group_id); звичайний `idx_user_kind` (user_id, kind); звичайний `idx_guardian_email` (email)
