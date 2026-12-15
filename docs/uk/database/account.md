# Таблиці бази даних: облікові записи та ідентифікація

> Цю сторінку генерує `code-scripts/docgen.php`; перегенеруйте її після зміни коду — ручні правки буде перезаписано.
>
> Джерело: `database/schema.sql` і `docs-internal/docmeta/tables.json`

## Облікові записи та ідентифікація

### users

Основна таблиця облікових записів. Один рядок на запис; хеш пароля, статус, роль і перемикач TOTP — усе тут.

| Стовпець | Тип | Допускає NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `id` | INT | Ні | — | Автоінкрементний первинний ключ |
| `unid` | CHAR(26) | Ні | — | Публічний ідентифікатор (ULID із 26 символів; лише він показується в інтерфейсі) |
| `oauth_id` | VARCHAR(100) | Так | NULL | Зовнішній ID, що залишився від раннього входу через третю сторону; подальші інтеграції йдуть через `user_identities` |
| `username` | VARCHAR(32) | Ні | — | Ім'я входу, унікальне; інтерфейс надає перевагу показу `display_name` |
| `email` | VARCHAR(255) | Так | NULL | Основний e-mail (старе поле; реальні дані кількох e-mail у `user_emails`) |
| `country` | CHAR(2) | Так | NULL | Код країни / регіону; збирається лише коли ввімкнено опціональну функцію `country` |
| `birth_date` | DATE | Так | NULL | Дата народження; бере участь у визначенні віку згоди |
| `gender` | VARCHAR(30) | Так | NULL | Стать; допустимі значення визначені в `config/genders.php` |
| `locale` | VARCHAR(16) | Так | NULL | Мовні вподобання запису; мають пріоритет над мовою браузера |
| `skin` | VARCHAR(32) | Так | NULL | Скін, вибраний записом; не авторизовані пристрої використовують скін сайту за замовчуванням |
| `timezone` | VARCHAR(64) | Так | NULL | Особистий часовий пояс (ім'я IANA); якщо порожній, наслідує часовий пояс сайту з `config/time.php` |
| `dashboard_order` | TEXT | Так | — | — |
| `admin_columns` | TEXT | Так | — | Налаштування стовпців для списку користувачів у панелі адміністратора (JSON-масив); читається лише в області адміністратора, на фронтенд не впливає |
| `password_hash` | VARCHAR(255) | Ні | '' | Хеш пароля (змішаний з pepper з `config/app.php`) |
| `display_name` | VARCHAR(64) | Так | NULL | Відображуване ім'я; якщо порожнє, інтерфейс повертається до імені користувача |
| `avatar` | VARCHAR(512) | Так | NULL | URL аватара; завантажені зберігаються в `public/assets/avatars/` |
| `bio` | TEXT | Так | — | Особиста інформація |
| `email_verified` | TINYINT(1) | Ні | 0 | Чи підтверджено основний e-mail; непідтверджені записи зупиняються на `/activate` |
| `email_send_disabled` | TINYINT(1) | Ні | 0 | — |
| `email_verify_token` | VARCHAR(64) | Так | NULL | Токен активації реєстрації (одноразовий) |
| `email_verify_token_expires_at` | DATETIME | Так | NULL | Час закінчення токена активації |
| `email_verify_last_sent_at` | DATETIME | Так | NULL | Коли востаннє повторно надсилався лист активації; використовується для обмеження частоти |
| `pending_email` | VARCHAR(255) | Так | NULL | Нова адреса, яка тимчасово зберігається під час зміни e-mail; записується в `user_emails` лише після перевірки |
| `pending_email_token` | VARCHAR(64) | Так | NULL | Токен підтвердження зміни e-mail |
| `pending_email_token_expires_at` | DATETIME | Так | NULL | Час закінчення токена зміни e-mail |
| `status` | TINYINT(1) | Ні | 1 | 1 увімкнено, 0 вимкнено; вимкнені записи завжди відхиляються під час входу |
| `role` | ENUM('USER','ADMIN') | Ні | user | `user` або `admin` |
| `created_by` | INT | Так | NULL | — |
| `two_factor_policy` | ENUM('EVERY_LOGIN','NEW_DEVICE') | Ні | new_device | Політика двофакторної перевірки: `every_login` вимагає її при кожному вході, `new_device` — лише на нових пристроях |
| `two_factor_disabled` | TINYINT(1) | Ні | 0 | — |
| `last_login_at` | DATETIME | Так | NULL | Час останнього входу; записується лише при успішному вході |
| `last_login_ip` | VARCHAR(45) | Так | NULL | Останній IP входу |
| `created_at` | DATETIME | Ні | CURRENT_TIMESTAMP | Час створення |
| `updated_at` | DATETIME | Ні | CURRENT_TIMESTAMP | Час останньої зміни |
| `password_reset_code` | VARCHAR(6) | Так | NULL | — |
| `password_reset_code_expires_at` | DATETIME | Так | NULL | Час |

Індекси: унікальний `uk_unid` (unid); первинний ключ `PRIMARY` (id); унікальний `username` (username); унікальний `email` (email); унікальний `uk_oauth_id` (oauth_id); звичайний `idx_email` (email); звичайний `idx_username` (username); звичайний `idx_email_verify_token` (email_verify_token); звичайний `idx_pending_email_token` (pending_email_token); звичайний `idx_created_by` (created_by)

### user_activity

Останній час активності та IP. Записується авторизованими запитами з інтервалом обмеження з `config/activity.php`; список «онлайн» у панелі адміністратора також читає цю таблицю й не змінює `users.updated_at`.

| Стовпець | Тип | Допускає NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `user_id` | INT | Ні | — | Обліковий запис власника (`users.id`) |
| `last_active_at` | DATETIME | Ні | — | Час |
| `last_active_ip` | VARCHAR(45) | Так | NULL | IP під час останньої активності; показується лише на сторінці відомостей адміністратора |

Індекси: первинний ключ `PRIMARY` (user_id); звичайний `idx_last_active` (last_active_at)

### user_emails

E-mail адреси облікового запису. Запис може мати кілька e-mail, один із яких основний; вхід, сповіщення та відновлення перевіряють статус підтвердження тут.

| Стовпець | Тип | Допускає NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `id` | INT | Ні | — | Автоінкрементний первинний ключ |
| `user_id` | INT | Ні | — | Обліковий запис власника (`users.id`) |
| `email` | VARCHAR(255) | Ні | — | — |
| `is_primary` | TINYINT(1) | Ні | 0 | — |
| `verified` | TINYINT(1) | Ні | 0 | — |
| `verify_token` | VARCHAR(64) | Так | NULL | — |
| `verify_token_expires_at` | DATETIME | Так | NULL | Час |
| `created_at` | DATETIME | Ні | CURRENT_TIMESTAMP | Час створення |
| `verified_at` | DATETIME | Так | NULL | Час |
| `secondary_email` | VARCHAR(255) | Так | — | — |

Індекси: первинний ключ `PRIMARY` (id); унікальний `uniq_user_email` (user_id, email); унікальний `uniq_secondary_email` (secondary_email); звичайний `idx_email` (email)

### pending_registrations

Реєстрації, що очікують на активацію. Зберігаються тут після заповнення форми реєстрації та до натискання на посилання активації; видаляються після активації або закінчення терміну.

| Стовпець | Тип | Допускає NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `id` | BIGINT | Ні | — | Автоінкрементний первинний ключ |
| `email` | VARCHAR(255) | Ні | — | — |
| `username` | VARCHAR(32) | Ні | — | — |
| `password_hash` | VARCHAR(255) | Ні | — | Хеш пароля (змішаний з pepper з `config/app.php`) |
| `country` | CHAR(2) | Так | NULL | — |
| `birth_date` | DATE | Так | NULL | — |
| `gender` | VARCHAR(30) | Так | NULL | — |
| `is_under_16` | TINYINT(1) | Ні | 0 | — |
| `code_hash` | CHAR(128) | Ні | — | — |
| `attempts` | TINYINT | Ні | 0 | — |
| `last_sent_at` | DATETIME | Так | NULL | Час |
| `expires_at` | DATETIME | Ні | — | Час |
| `ip_address` | VARCHAR(45) | Так | NULL | IP-адреса клієнта |
| `user_agent` | VARCHAR(500) | Так | NULL | User agent клієнта |
| `created_at` | DATETIME | Ні | CURRENT_TIMESTAMP | Час створення |
| `updated_at` | DATETIME | Ні | CURRENT_TIMESTAMP | Час останньої зміни |

Індекси: первинний ключ `PRIMARY` (id); унікальний `uk_email` (email); звичайний `idx_expires` (expires_at)

### user_devices

Пристрої, з яких виконувався вхід. Розрізняються за `device_id`; записуються IP та UA, а непорожній `trusted_at` означає, що адміністратор сайту або користувач довірив цьому пристрою.

| Стовпець | Тип | Допускає NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `id` | INT | Ні | — | Автоінкрементний первинний ключ |
| `user_id` | INT | Ні | — | Обліковий запис власника (`users.id`) |
| `device_id` | VARCHAR(64) | Ні | — | — |
| `device_name` | VARCHAR(200) | Ні | '' | — |
| `ip_address` | VARCHAR(45) | Ні | '' | IP-адреса клієнта |
| `user_agent` | TEXT | Так | — | User agent клієнта |
| `first_seen_at` | TIMESTAMP | Так | CURRENT_TIMESTAMP | Час |
| `last_seen_at` | TIMESTAMP | Так | NULL | Час |
| `trusted_at` | TIMESTAMP | Так | NULL | Час |

Індекси: первинний ключ `PRIMARY` (id); унікальний `uk_device` (user_id, device_id)

### user_biometrics

Облікові дані WebAuthn / біометрії. Відкритий ключ зберігається тут, закритий ключ лишається на пристрої користувача, а під час входу виконується одна перевірка підпису.

| Стовпець | Тип | Допускає NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `id` | BIGINT | Ні | — | Автоінкрементний первинний ключ |
| `user_id` | INT | Ні | — | Обліковий запис власника (`users.id`) |
| `credential_id` | TEXT | Ні | — | — |
| `public_key` | TEXT | Ні | — | — |
| `sign_count` | INT | Так | 0 | — |
| `transports` | TEXT | Так | — | — |
| `device_type` | VARCHAR(50) | Так | NULL | — |
| `revoked` | TINYINT | Так | 0 | — |
| `created_at` | DATETIME | Так | CURRENT_TIMESTAMP | Час створення |

Індекси: первинний ключ `PRIMARY` (id); звичайний `idx_user_id` (user_id)

### user_totp_secrets

Ключі та статус увімкнення двофакторної перевірки (TOTP). Ключі в окремій таблиці; видалення рядка рівнозначне вимкненню двофакторної перевірки цього запису.

| Стовпець | Тип | Допускає NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `id` | INT | Ні | — | Автоінкрементний первинний ключ |
| `user_id` | INT | Ні | — | Обліковий запис власника (`users.id`) |
| `secret` | VARCHAR(64) | Ні | — | — |
| `verified` | TINYINT(1) | Ні | 0 | — |
| `created_at` | TIMESTAMP | Так | CURRENT_TIMESTAMP | Час створення |
| `updated_at` | TIMESTAMP | Так | CURRENT_TIMESTAMP | Час останньої зміни |

Індекси: первинний ключ `PRIMARY` (id); унікальний `uk_user` (user_id)

### user_recovery_codes

Резервні коди відновлення. Кожен код використовується один раз; після використання позначається час, а коли всі вичерпано, потрібно згенерувати нові.

| Стовпець | Тип | Допускає NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `id` | INT | Ні | — | Автоінкрементний первинний ключ |
| `user_id` | INT | Ні | — | Обліковий запис власника (`users.id`) |
| `code_hash` | VARCHAR(255) | Ні | — | — |
| `batch_id` | VARCHAR(32) | Ні | — | — |
| `used_at` | TIMESTAMP | Так | NULL | Час |
| `created_at` | TIMESTAMP | Так | CURRENT_TIMESTAMP | Час створення |

Індекси: первинний ключ `PRIMARY` (id); звичайний `idx_user` (user_id); звичайний `idx_user_used` (user_id, used_at); звичайний `idx_batch` (batch_id)

### user_temp_keys

Тимчасові ключі. Одноразові облікові дані для ситуацій, де введення пароля незручне; закінчуються і перестають діяти.

| Стовпець | Тип | Допускає NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `id` | INT | Ні | — | Автоінкрементний первинний ключ |
| `user_id` | INT | Ні | — | Обліковий запис власника (`users.id`) |
| `key_hash` | VARCHAR(255) | Ні | — | — |
| `label` | VARCHAR(50) | Так | NULL | — |
| `expires_at` | DATETIME | Ні | — | Час |
| `last_used_at` | DATETIME | Так | NULL | Час |
| `created_at` | DATETIME | Так | CURRENT_TIMESTAMP | Час створення |

Індекси: первинний ключ `PRIMARY` (id); звичайний `idx_user_temp_keys_user` (user_id); звичайний `idx_user_temp_keys_expires` (expires_at)

### user_groups

Належність користувачів до груп дозволів. Користувач може одночасно перебувати в кількох групах, права об'єднуються; неявні групи (`*` / `user`) тут не записуються.

| Стовпець | Тип | Допускає NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `user_id` | INT | Ні | — | ID облікового запису, відповідає `users.id` |
| `grp` | VARCHAR(64) | Ні | — | Ім'я групи. Групи та їхні надавання за замовчуванням визначені в `config/permissions.php` |
| `granted_by` | INT | Ні | 0 | ID облікового запису, що виконав надавання; 0 означає запис встановлювачем або командним рядком |
| `granted_at` | TIMESTAMP | Ні | CURRENT_TIMESTAMP | Час надавання |

Індекси: первинний ключ `PRIMARY` (user_id, grp); звичайний `idx_user_groups_grp` (grp)

### group_rules

Правила перевизначення, записані на сторінці «Дозволи» в панелі адміністратора; вони мають пріоритет над значеннями за замовчуванням з `config/permissions.php`, а видалення рядка повертає до конфігурації.

> `allowed` = 0 — це явна заборона, вона перекриває дозвіл будь-якої іншої групи.

| Стовпець | Тип | Допускає NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `grp` | VARCHAR(64) | Ні | — | Ім'я групи |
| `ability` | VARCHAR(128) | Ні | — | Ім'я права, наприклад `users.manage`; також підтримуються підстановочні знаки `*` і `users.*` |
| `allowed` | TINYINT | Ні | 1 | 1 дозволено, 0 заборонено |
| `updated_at` | TIMESTAMP | Ні | CURRENT_TIMESTAMP | Час останньої зміни |

Індекси: первинний ключ `PRIMARY` (grp, ability)

### permission_groups

Власні групи дозволів, створені на сторінці «Дозволи» в адмінці; вбудовані групи й далі визначені в `config/permissions.php`.

> Членство зберігається в `user_groups`, правила можливостей — в `group_rules`; видаляти можна лише порожні групи.

| Стовпець | Тип | Допускає NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `name` | VARCHAR(64) | Ні | — | Назва групи, унікальна; малі літери, цифри й дефіс |
| `label` | VARCHAR(191) | Ні | — | Назва групи, що відображається в адмінці |
| `created_by` | INT | Ні | 0 | id облікового запису творця |
| `created_at` | TIMESTAMP | Ні | CURRENT_TIMESTAMP | Час створення |

Індекси: первинний ключ `PRIMARY` (name)
