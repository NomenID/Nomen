# Таблицы базы данных: учётные записи и идентификация

> Эта страница создаётся с помощью `code-scripts/docgen.php`; перегенерируйте её после изменения кода — ручные правки будут перезаписаны.
>
> Источник: `database/schema.sql` и `docs-internal/docmeta/tables.json`

## Учётные записи и идентификация

### users

Основная таблица учётных записей. Одна строка на запись; хэш пароля, статус, роль и переключатель TOTP — всё здесь.

| Столбец | Тип | Допускает NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `id` | INT | Нет | — | Автоинкрементный первичный ключ |
| `unid` | CHAR(26) | Нет | — | Публичный идентификатор (ULID из 26 символов; только он показывается в интерфейсе) |
| `oauth_id` | VARCHAR(100) | Да | NULL | Внешний ID, оставшийся от раннего входа через третью сторону; последующие интеграции идут через `user_identities` |
| `username` | VARCHAR(32) | Нет | — | Имя входа, уникальное; интерфейс предпочитает показывать `display_name` |
| `email` | VARCHAR(255) | Да | NULL | Основной e-mail (старое поле; реальные данные нескольких e-mail находятся в `user_emails`) |
| `country` | CHAR(2) | Да | NULL | Код страны / региона; собирается только при включённой опциональной функции `country` |
| `birth_date` | DATE | Да | NULL | Дата рождения; участвует в определении возраста согласия |
| `gender` | VARCHAR(30) | Да | NULL | Пол; допустимые значения определены в `config/genders.php` |
| `locale` | VARCHAR(16) | Да | NULL | Языковые предпочтения учётной записи; имеют приоритет над языком браузера |
| `skin` | VARCHAR(32) | Да | NULL | Скин, выбранный учётной записью; не вошедшие устройства используют скин сайта по умолчанию |
| `timezone` | VARCHAR(64) | Да | NULL | Личный часовой пояс (имя IANA); если пусто, следует часовому поясу сайта из `config/time.php` |
| `dashboard_order` | TEXT | Да | — | — |
| `admin_columns` | TEXT | Да | — | Настройка столбцов для списка пользователей в панели администратора (JSON-массив); читается только в области администратора, на фронтенд не влияет |
| `password_hash` | VARCHAR(255) | Нет | '' | Хэш пароля (смешан с pepper из `config/app.php`) |
| `display_name` | VARCHAR(64) | Да | NULL | Отображаемое имя; если пусто, интерфейс возвращается к имени пользователя |
| `avatar` | VARCHAR(512) | Да | NULL | URL аватара; загруженные хранятся в `public/assets/avatars/` |
| `bio` | TEXT | Да | — | Личная информация |
| `email_verified` | TINYINT(1) | Нет | 0 | Проверен ли основной e-mail; непроверенные записи останавливаются на `/activate` |
| `email_send_disabled` | TINYINT(1) | Нет | 0 | — |
| `email_verify_token` | VARCHAR(64) | Да | NULL | Токен активации регистрации (одноразовый) |
| `email_verify_token_expires_at` | DATETIME | Да | NULL | Время истечения токена активации |
| `email_verify_last_sent_at` | DATETIME | Да | NULL | Когда последний раз отправлялось письмо активации повторно; используется для ограничения частоты |
| `pending_email` | VARCHAR(255) | Да | NULL | Новый адрес, временно хранящийся при смене e-mail; записывается в `user_emails` только после проверки |
| `pending_email_token` | VARCHAR(64) | Да | NULL | Токен подтверждения смены e-mail |
| `pending_email_token_expires_at` | DATETIME | Да | NULL | Время истечения токена смены e-mail |
| `status` | TINYINT(1) | Нет | 1 | 1 включено, 0 отключено; отключённые записи всегда отклоняются при входе |
| `role` | ENUM('USER','ADMIN') | Нет | user | `user` или `admin` |
| `created_by` | INT | Да | NULL | — |
| `two_factor_policy` | ENUM('EVERY_LOGIN','NEW_DEVICE') | Нет | new_device | Политика двухфакторной проверки: `every_login` требует её при каждом входе, `new_device` — только на новых устройствах |
| `two_factor_disabled` | TINYINT(1) | Нет | 0 | — |
| `last_login_at` | DATETIME | Да | NULL | Время последнего входа; записывается только при успешном входе |
| `last_login_ip` | VARCHAR(45) | Да | NULL | Последний IP входа |
| `created_at` | DATETIME | Нет | CURRENT_TIMESTAMP | Время создания |
| `updated_at` | DATETIME | Нет | CURRENT_TIMESTAMP | Время последнего изменения |
| `password_reset_code` | VARCHAR(6) | Да | NULL | — |
| `password_reset_code_expires_at` | DATETIME | Да | NULL | Время |

Индексы: уникальный `uk_unid` (unid); первичный ключ `PRIMARY` (id); уникальный `username` (username); уникальный `email` (email); уникальный `uk_oauth_id` (oauth_id); обычный `idx_email` (email); обычный `idx_username` (username); обычный `idx_email_verify_token` (email_verify_token); обычный `idx_pending_email_token` (pending_email_token); обычный `idx_created_by` (created_by)

### user_activity

Последнее время активности и IP. Записывается вошедшими запросами с интервалом ограничения из `config/activity.php`; список «онлайн» в панели администратора тоже читает эту таблицу и не меняет `users.updated_at`.

| Столбец | Тип | Допускает NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `user_id` | INT | Нет | — | Учётная запись владельца (`users.id`) |
| `last_active_at` | DATETIME | Нет | — | Время |
| `last_active_ip` | VARCHAR(45) | Да | NULL | IP при последней активности; показывается только на странице сведений администратора |

Индексы: первичный ключ `PRIMARY` (user_id); обычный `idx_last_active` (last_active_at)

### user_emails

E-mail адреса учётной записи. Одна запись может иметь несколько e-mail, один из которых основной; вход, уведомления и восстановление проверяют статус верификации здесь.

| Столбец | Тип | Допускает NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `id` | INT | Нет | — | Автоинкрементный первичный ключ |
| `user_id` | INT | Нет | — | Учётная запись владельца (`users.id`) |
| `email` | VARCHAR(255) | Нет | — | — |
| `is_primary` | TINYINT(1) | Нет | 0 | — |
| `verified` | TINYINT(1) | Нет | 0 | — |
| `verify_token` | VARCHAR(64) | Да | NULL | — |
| `verify_token_expires_at` | DATETIME | Да | NULL | Время |
| `created_at` | DATETIME | Нет | CURRENT_TIMESTAMP | Время создания |
| `verified_at` | DATETIME | Да | NULL | Время |
| `secondary_email` | VARCHAR(255) | Да | — | — |

Индексы: первичный ключ `PRIMARY` (id); уникальный `uniq_user_email` (user_id, email); уникальный `uniq_secondary_email` (secondary_email); обычный `idx_email` (email)

### pending_registrations

Регистрации, ожидающие активации. Хранятся здесь после заполнения формы регистрации и до нажатия на ссылку активации; удаляются после активации или истечения срока.

| Столбец | Тип | Допускает NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `id` | BIGINT | Нет | — | Автоинкрементный первичный ключ |
| `email` | VARCHAR(255) | Нет | — | — |
| `username` | VARCHAR(32) | Нет | — | — |
| `password_hash` | VARCHAR(255) | Нет | — | Хэш пароля (смешан с pepper из `config/app.php`) |
| `country` | CHAR(2) | Да | NULL | — |
| `birth_date` | DATE | Да | NULL | — |
| `gender` | VARCHAR(30) | Да | NULL | — |
| `is_under_16` | TINYINT(1) | Нет | 0 | — |
| `code_hash` | CHAR(128) | Нет | — | — |
| `attempts` | TINYINT | Нет | 0 | — |
| `last_sent_at` | DATETIME | Да | NULL | Время |
| `expires_at` | DATETIME | Нет | — | Время |
| `ip_address` | VARCHAR(45) | Да | NULL | IP-адрес клиента |
| `user_agent` | VARCHAR(500) | Да | NULL | User agent клиента |
| `created_at` | DATETIME | Нет | CURRENT_TIMESTAMP | Время создания |
| `updated_at` | DATETIME | Нет | CURRENT_TIMESTAMP | Время последнего изменения |

Индексы: первичный ключ `PRIMARY` (id); уникальный `uk_email` (email); обычный `idx_expires` (expires_at)

### user_devices

Устройства, с которых выполнялся вход. Различаются по `device_id`; записываются IP и UA, а непустой `trusted_at` означает, что администратор сайта или пользователь доверил этому устройству.

| Столбец | Тип | Допускает NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `id` | INT | Нет | — | Автоинкрементный первичный ключ |
| `user_id` | INT | Нет | — | Учётная запись владельца (`users.id`) |
| `device_id` | VARCHAR(64) | Нет | — | — |
| `device_name` | VARCHAR(200) | Нет | '' | — |
| `ip_address` | VARCHAR(45) | Нет | '' | IP-адрес клиента |
| `user_agent` | TEXT | Да | — | User agent клиента |
| `first_seen_at` | TIMESTAMP | Да | CURRENT_TIMESTAMP | Время |
| `last_seen_at` | TIMESTAMP | Да | NULL | Время |
| `trusted_at` | TIMESTAMP | Да | NULL | Время |

Индексы: первичный ключ `PRIMARY` (id); уникальный `uk_device` (user_id, device_id)

### user_biometrics

Учётные данные WebAuthn / биометрии. Открытый ключ хранится здесь, закрытый ключ остаётся на устройстве пользователя, а при входе выполняется одна проверка подписи.

| Столбец | Тип | Допускает NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `id` | BIGINT | Нет | — | Автоинкрементный первичный ключ |
| `user_id` | INT | Нет | — | Учётная запись владельца (`users.id`) |
| `credential_id` | TEXT | Нет | — | — |
| `public_key` | TEXT | Нет | — | — |
| `sign_count` | INT | Да | 0 | — |
| `transports` | TEXT | Да | — | — |
| `device_type` | VARCHAR(50) | Да | NULL | — |
| `revoked` | TINYINT | Да | 0 | — |
| `created_at` | DATETIME | Да | CURRENT_TIMESTAMP | Время создания |

Индексы: первичный ключ `PRIMARY` (id); обычный `idx_user_id` (user_id)

### user_totp_secrets

Ключи и статус включения двухфакторной проверки (TOTP). Ключи в отдельной таблице; удаление строки равносильно отключению двухфакторной проверки этой записи.

| Столбец | Тип | Допускает NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `id` | INT | Нет | — | Автоинкрементный первичный ключ |
| `user_id` | INT | Нет | — | Учётная запись владельца (`users.id`) |
| `secret` | VARCHAR(64) | Нет | — | — |
| `verified` | TINYINT(1) | Нет | 0 | — |
| `created_at` | TIMESTAMP | Да | CURRENT_TIMESTAMP | Время создания |
| `updated_at` | TIMESTAMP | Да | CURRENT_TIMESTAMP | Время последнего изменения |

Индексы: первичный ключ `PRIMARY` (id); уникальный `uk_user` (user_id)

### user_recovery_codes

Резервные коды восстановления. Каждый код используется один раз; после использования отмечается время, а когда все исчерпаны, нужно сгенерировать новые.

| Столбец | Тип | Допускает NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `id` | INT | Нет | — | Автоинкрементный первичный ключ |
| `user_id` | INT | Нет | — | Учётная запись владельца (`users.id`) |
| `code_hash` | VARCHAR(255) | Нет | — | — |
| `batch_id` | VARCHAR(32) | Нет | — | — |
| `used_at` | TIMESTAMP | Да | NULL | Время |
| `created_at` | TIMESTAMP | Да | CURRENT_TIMESTAMP | Время создания |

Индексы: первичный ключ `PRIMARY` (id); обычный `idx_user` (user_id); обычный `idx_user_used` (user_id, used_at); обычный `idx_batch` (batch_id)

### user_temp_keys

Временные ключи. Одноразовые учётные данные для ситуаций, где ввод пароля неудобен; истекают и перестают действовать.

| Столбец | Тип | Допускает NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `id` | INT | Нет | — | Автоинкрементный первичный ключ |
| `user_id` | INT | Нет | — | Учётная запись владельца (`users.id`) |
| `key_hash` | VARCHAR(255) | Нет | — | — |
| `label` | VARCHAR(50) | Да | NULL | — |
| `expires_at` | DATETIME | Нет | — | Время |
| `last_used_at` | DATETIME | Да | NULL | Время |
| `created_at` | DATETIME | Да | CURRENT_TIMESTAMP | Время создания |

Индексы: первичный ключ `PRIMARY` (id); обычный `idx_user_temp_keys_user` (user_id); обычный `idx_user_temp_keys_expires` (expires_at)

### user_groups

Принадлежность пользователей к группам разрешений. Пользователь может одновременно состоять в нескольких группах, права объединяются; неявные группы (`*` / `user`) здесь не записываются.

| Столбец | Тип | Допускает NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `user_id` | INT | Нет | — | ID учётной записи, соответствует `users.id` |
| `grp` | VARCHAR(64) | Нет | — | Имя группы. Группы и их назначения по умолчанию определены в `config/permissions.php` |
| `granted_by` | INT | Нет | 0 | ID учётной записи, выполнившей назначение; 0 означает запись установщиком или командной строкой |
| `granted_at` | TIMESTAMP | Нет | CURRENT_TIMESTAMP | Время назначения |

Индексы: первичный ключ `PRIMARY` (user_id, grp); обычный `idx_user_groups_grp` (grp)

### group_rules

Правила переопределения, записанные на странице «Разрешения» в панели администратора; они имеют приоритет над значениями по умолчанию из `config/permissions.php`, а удаление строки возвращает к конфигурации.

> `allowed` = 0 — это явный запрет, он перекрывает разрешение любой другой группы.

| Столбец | Тип | Допускает NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `grp` | VARCHAR(64) | Нет | — | Имя группы |
| `ability` | VARCHAR(128) | Нет | — | Имя права, например `users.manage`; поддерживаются также подстановочные знаки `*` и `users.*` |
| `allowed` | TINYINT | Нет | 1 | 1 разрешено, 0 запрещено |
| `updated_at` | TIMESTAMP | Нет | CURRENT_TIMESTAMP | Время последнего изменения |

Индексы: первичный ключ `PRIMARY` (grp, ability)

### permission_groups

Пользовательские группы разрешений, созданные на странице «Разрешения» в админке; встроенные группы по-прежнему определяются в `config/permissions.php`.

> Членство хранится в `user_groups`, правила возможностей — в `group_rules`; удалять можно только пустые группы.

| Столбец | Тип | Допускает NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `name` | VARCHAR(64) | Нет | — | Имя группы, уникальное; строчные буквы, цифры и дефис |
| `label` | VARCHAR(191) | Нет | — | Имя группы, отображаемое в админке |
| `created_by` | INT | Нет | 0 | id учётной записи создателя |
| `created_at` | TIMESTAMP | Нет | CURRENT_TIMESTAMP | Время создания |

Индексы: первичный ключ `PRIMARY` (name)
