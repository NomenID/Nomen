# Хуки: вхід та облікові записи

> Цю сторінку генерує `code-scripts/docgen.php`; перегенеруйте її після зміни коду — ручні правки буде перезаписано.
>
> Джерело: `docs-internal/docmeta/hooks.json` і точки виклику `Hooks::filter` / `Hooks::emit` у коді

## Хуки цієї групи

| Хук | Тип | Аргументи | Момент |
|---|---|---|---|
| `auth.human_check` | filter | check, context | перевірка на людину під час рендерингу та надсилання сторінок входу / реєстрації; `check` — це `required` (чи потрібна CAPTCHA) / `verified` (чи вже пройдена), у `context` є page (login / register), stage (render / verify), identifier, ip, user_agent. Плагіни можуть замінити основну арифметичну CAPTCHA на схеми на кшталт PoW: за `verified=true` CAPTCHA більше не потрібна, а за `required=false` не показується навіть поле введення |
| `auth.login.accounts` | filter | accounts, identifier | Після того як вхід визначив кандидатів-облікових записів і до перевірки пароля / коду / тимчасового ключа; `accounts` містить лише публічні поля (id / username / display_name / email / avatar / status / role / статус підтвердження ел. пошти й 2FA / locale / skin / as_primary, password_hash навмисно не передається). Плагіни можуть видаляти або перевпорядковувати кандидатів за id; невідомі та повторювані id ігноруються, ядро заповнює назад за вихідними рядками |
| `auth.login.addresses` | filter | options, userId, context | Коли вхід за іменем користувача потребує вибрати адресу отримання серед кількох прив'язаних адрес ел. пошти; у `options` лише id / замаскована адреса / is_primary, у `context` — is_ajax. Повернення масиву замінює список кандидатів |
| `auth.login.candidates` | filter | options, accounts, context | Коли ел. пошта збігається з кількома обліковими записами й виводяться кандидати «Виберіть обліковий запис»; `options` — надіслані на фронтенд id / username / display_name / avatar / as_primary; `accounts` — вихідні кандидати (без хешу); у `context` є identifier / is_ajax. Повернення масиву замінює список кандидатів |
| `auth.login.failed` | run | message, userId, context | єдиний вихід при невдалому вході (після запису в журнал активності); `context` несе method, identifier, ip, is_ajax, а також decision, коли перевірка ризику відхиляє спробу |
| `auth.login.pre` | filter | screen, context | точки входу входу за обліковими даними до перевірки облікових даних / встановлення сеансу (пароль, код з email, вхід через третю сторону). `screen` — це `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`, у `context` є method, identifier, accounts (лише id / username / email), ip, user_agent, is_ajax. `challenge` змушує наступну спробу вимагати CAPTCHA з картинкою; плагіни ніколи не бачать пароль і не можуть пропустити користувача без перевірки |
| `auth.notice` | filter | html | під шапкою сторінки входу / реєстрації; значення, що повертається, виводиться як є і діє в обох шляхах рендеру — PHP і Vue |
| `auth.page` | run | page, context | до рендеру сторінки входу / реєстрації / тимчасового ключа; `page` — це `login` / `register` / `fast-pass`, плагіни на цьому кроці можуть встановити cookie пристрою або заздалегідь задати стан виклику (challenge) |
| `auth.register.pre` | filter | screen, context | до запису в базу даних основної сторінки реєстрації та створення акаунта третьої сторони; форма `screen` така сама, як у `auth.login.pre`, у `context` є username, email, ip, user_agent, data |
| `user.avatar.changed` | run | userId, oldAvatar, newAvatar | після зміни аватара та запису його в базу даних; жодне з імен файлів не містить префікс `/assets/avatars/` |
| `user.delete.pre` | filter | screen, context | Перед тим як видалення облікового запису запише журнал активності й видалить дані (видалення з адмінки, sudo `user delete` і самостійне видалення неактивованого запису проходять тут); `screen` має ту саму форму, що й хук безпеки пароля / відновлення (allow / block / degraded; у разі block message — причина відмови), а `context` містить user_id, username, email, actor_id, actor_username, source (admin / self). block перериває видалення |
| `user.deleted` | run | userId, username, email | до видалення неперевіреного акаунта з бази даних; отримує знімок, зроблений до видалення |
| `user.email.changed` | run | userId, oldEmail, newEmail | після успішної зміни основного email |
| `user.login.succeeded` | run | userId, username | після встановлення сеансу |
| `user.logout` | run | userId, username | до очищення сеансу |
| `user.password.change.pre` | filter | screen, context | до запису нового хешу пароля (зміна зі сторінки налаштувань, зміна в процесі відновлення, скидання за кодом з email, скидання адміністратором). `screen` — це `decision` (`allow` / `block` / `degraded`) / `message` / `payload`; у `context` є user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (новий пароль у відкритому вигляді), ip, user_agent, а при скиданні адміністратором ще й admin_id / admin_username. block перериває запис і повертає відповідь про помилку |
| `user.password.changed` | run | userId, source | після запису нового хешу пароля; `source` — це `settings` (зміна зі сторінки налаштувань) / `recovery` (процес відновлення) / `email_code` (скидання за кодом з email) |
| `user.profile.changed` | run | userId, profile, before | після збереження профілю (відображуване ім'я / біо); `profile` — нове значення, `before` — старе |
| `user.registered` | run | userId, username, email (може бути null) | після успішної реєстрації та синхронізації запису email |

## Точки виклику

### auth.human_check

- Тип: filter
- Аргументи: check, context
- Момент: перевірка на людину під час рендерингу та надсилання сторінок входу / реєстрації; `check` — це `required` (чи потрібна CAPTCHA) / `verified` (чи вже пройдена), у `context` є page (login / register), stage (render / verify), identifier, ip, user_agent. Плагіни можуть замінити основну арифметичну CAPTCHA на схеми на кшталт PoW: за `verified=true` CAPTCHA більше не потрібна, а за `required=false` не показується навіть поле введення
- Точки виклику:
  - `controllers/AuthController.php` (filter)

### auth.login.accounts

- Тип: filter
- Аргументи: accounts, identifier
- Момент: Після того як вхід визначив кандидатів-облікових записів і до перевірки пароля / коду / тимчасового ключа; `accounts` містить лише публічні поля (id / username / display_name / email / avatar / status / role / статус підтвердження ел. пошти й 2FA / locale / skin / as_primary, password_hash навмисно не передається). Плагіни можуть видаляти або перевпорядковувати кандидатів за id; невідомі та повторювані id ігноруються, ядро заповнює назад за вихідними рядками
- Точки виклику:
  - `controllers/AuthController.php` (filter)

### auth.login.addresses

- Тип: filter
- Аргументи: options, userId, context
- Момент: Коли вхід за іменем користувача потребує вибрати адресу отримання серед кількох прив'язаних адрес ел. пошти; у `options` лише id / замаскована адреса / is_primary, у `context` — is_ajax. Повернення масиву замінює список кандидатів
- Точки виклику:
  - `controllers/AuthController.php` (filter)

### auth.login.candidates

- Тип: filter
- Аргументи: options, accounts, context
- Момент: Коли ел. пошта збігається з кількома обліковими записами й виводяться кандидати «Виберіть обліковий запис»; `options` — надіслані на фронтенд id / username / display_name / avatar / as_primary; `accounts` — вихідні кандидати (без хешу); у `context` є identifier / is_ajax. Повернення масиву замінює список кандидатів
- Точки виклику:
  - `controllers/AuthController.php` (filter)

### auth.login.failed

- Тип: run
- Аргументи: message, userId, context
- Момент: єдиний вихід при невдалому вході (після запису в журнал активності); `context` несе method, identifier, ip, is_ajax, а також decision, коли перевірка ризику відхиляє спробу
- Точки виклику:
  - `controllers/AuthController.php` (run)

### auth.login.pre

- Тип: filter
- Аргументи: screen, context
- Момент: точки входу входу за обліковими даними до перевірки облікових даних / встановлення сеансу (пароль, код з email, вхід через третю сторону). `screen` — це `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`, у `context` є method, identifier, accounts (лише id / username / email), ip, user_agent, is_ajax. `challenge` змушує наступну спробу вимагати CAPTCHA з картинкою; плагіни ніколи не бачать пароль і не можуть пропустити користувача без перевірки
- Точки виклику:
  - `controllers/AuthController.php` (filter)

### auth.notice

- Тип: filter
- Аргументи: html
- Момент: під шапкою сторінки входу / реєстрації; значення, що повертається, виводиться як є і діє в обох шляхах рендеру — PHP і Vue
- Точки виклику:
  - `templates/login.php` (filter)
  - `templates/register.php` (filter)

### auth.page

- Тип: run
- Аргументи: page, context
- Момент: до рендеру сторінки входу / реєстрації / тимчасового ключа; `page` — це `login` / `register` / `fast-pass`, плагіни на цьому кроці можуть встановити cookie пристрою або заздалегідь задати стан виклику (challenge)
- Точки виклику:
  - `controllers/AuthController.php` (run, 3 місця)

### auth.register.pre

- Тип: filter
- Аргументи: screen, context
- Момент: до запису в базу даних основної сторінки реєстрації та створення акаунта третьої сторони; форма `screen` така сама, як у `auth.login.pre`, у `context` є username, email, ip, user_agent, data
- Точки виклику:
  - `controllers/AuthController.php` (filter)

### user.avatar.changed

- Тип: run
- Аргументи: userId, oldAvatar, newAvatar
- Момент: після зміни аватара та запису його в базу даних; жодне з імен файлів не містить префікс `/assets/avatars/`
- Точки виклику:
  - `controllers/DashboardController.php` (run)

### user.delete.pre

- Тип: filter
- Аргументи: screen, context
- Момент: Перед тим як видалення облікового запису запише журнал активності й видалить дані (видалення з адмінки, sudo `user delete` і самостійне видалення неактивованого запису проходять тут); `screen` має ту саму форму, що й хук безпеки пароля / відновлення (allow / block / degraded; у разі block message — причина відмови), а `context` містить user_id, username, email, actor_id, actor_username, source (admin / self). block перериває видалення
- Точки виклику:
  - `src/UserDeletion.php` (filter)
  - `controllers/ActivationController.php` (filter)

### user.deleted

- Тип: run
- Аргументи: userId, username, email
- Момент: до видалення неперевіреного акаунта з бази даних; отримує знімок, зроблений до видалення
- Точки виклику:
  - `src/UserDeletion.php` (run)
  - `controllers/ActivationController.php` (run)

### user.email.changed

- Тип: run
- Аргументи: userId, oldEmail, newEmail
- Момент: після успішної зміни основного email
- Точки виклику:
  - `controllers/DashboardController.php` (run)

### user.login.succeeded

- Тип: run
- Аргументи: userId, username
- Момент: після встановлення сеансу
- Точки виклику:
  - `controllers/AuthController.php` (run)

### user.logout

- Тип: run
- Аргументи: userId, username
- Момент: до очищення сеансу
- Точки виклику:
  - `controllers/AuthController.php` (run)

### user.password.change.pre

- Тип: filter
- Аргументи: screen, context
- Момент: до запису нового хешу пароля (зміна зі сторінки налаштувань, зміна в процесі відновлення, скидання за кодом з email, скидання адміністратором). `screen` — це `decision` (`allow` / `block` / `degraded`) / `message` / `payload`; у `context` є user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (новий пароль у відкритому вигляді), ip, user_agent, а при скиданні адміністратором ще й admin_id / admin_username. block перериває запис і повертає відповідь про помилку
- Точки виклику:
  - `controllers/AdminController.php` (filter)
  - `controllers/DashboardController.php` (filter, 2 місця)

### user.password.changed

- Тип: run
- Аргументи: userId, source
- Момент: після запису нового хешу пароля; `source` — це `settings` (зміна зі сторінки налаштувань) / `recovery` (процес відновлення) / `email_code` (скидання за кодом з email)
- Точки виклику:
  - `controllers/AdminController.php` (run)
  - `controllers/DashboardController.php` (run, 2 місця)

### user.profile.changed

- Тип: run
- Аргументи: userId, profile, before
- Момент: після збереження профілю (відображуване ім'я / біо); `profile` — нове значення, `before` — старе
- Точки виклику:
  - `controllers/DashboardController.php` (run)

### user.registered

- Тип: run
- Аргументи: userId, username, email (може бути null)
- Момент: після успішної реєстрації та синхронізації запису email
- Точки виклику:
  - `controllers/AuthController.php` (run, 2 місця)
  - `controllers/IdentityController.php` (run)
