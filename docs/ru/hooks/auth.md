# Хуки: вход и учётные записи

> Эта страница генерируется скриптом `code-scripts/docgen.php`; перегенерируйте её после изменения кода — ручные правки будут перезаписаны.
>
> Источник: `docs-internal/docmeta/hooks.json` и точки вызова `Hooks::filter` / `Hooks::emit` в коде

## Хуки этой группы

| Хук | Тип | Аргументы | Момент |
|---|---|---|---|
| `auth.human_check` | filter | check, context | проверка на человека при рендере и отправке страниц входа / регистрации; `check` — это `required` (нужна ли CAPTCHA) / `verified` (пройдена ли уже), в `context` есть page (login / register), stage (render / verify), identifier, ip, user_agent. Плагины могут заменить основную арифметическую CAPTCHA на схемы вроде PoW: при `verified=true` CAPTCHA больше не требуется, а при `required=false` не показывается даже поле ввода |
| `auth.login.accounts` | filter | accounts, identifier | После того как вход определил кандидатов-аккаунтов и до проверки пароля / кода / временного ключа; `accounts` содержит только публичные поля (id / username / display_name / email / avatar / status / role / статус подтверждения эл. почты и 2FA / locale / skin / as_primary, password_hash намеренно не передаётся). Плагины могут удалять или переупорядочивать кандидатов по id; неизвестные и повторяющиеся id игнорируются, ядро заполняет обратно по исходным строкам |
| `auth.login.addresses` | filter | options, userId, context | Когда при входе по имени пользователя нужно выбрать адрес получения среди нескольких привязанных адресов эл. почты; в `options` только id / замаскированный адрес / is_primary, в `context` — is_ajax. Возврат массива заменяет список кандидатов |
| `auth.login.candidates` | filter | options, accounts, context | Когда эл. почта совпадает с несколькими аккаунтами и выводятся кандидаты «Выберите аккаунт»; `options` — отправляемые на фронтенд id / username / display_name / avatar / as_primary; `accounts` — исходные кандидаты (без хеша); в `context` есть identifier / is_ajax. Возврат массива заменяет список кандидатов |
| `auth.login.failed` | run | message, userId, context | единый выход при неудачном входе (после записи в журнал активности); `context` несёт method, identifier, ip, is_ajax, а также decision, когда проверка риска отклоняет попытку |
| `auth.login.pre` | filter | screen, context | точки входа входа по учётным данным до проверки учётных данных / установления сеанса (пароль, код по email, вход через третью сторону). `screen` — это `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`, в `context` есть method, identifier, accounts (только id / username / email), ip, user_agent, is_ajax. `challenge` заставляет следующую попытку требовать CAPTCHA с картинкой; плагины никогда не видят пароль и не могут пропустить пользователя без проверки |
| `auth.notice` | filter | html | под шапкой страницы входа / регистрации; возвращаемое значение выводится как есть и действует в обоих путях рендера — PHP и Vue |
| `auth.page` | run | page, context | до рендера страницы входа / регистрации / временного ключа; `page` — это `login` / `register` / `fast-pass`, плагины на этом шаге могут установить cookie устройства или заранее задать состояние вызова (challenge) |
| `auth.register.pre` | filter | screen, context | до записи в базу данных основной страницы регистрации и создания аккаунта третьей стороны; форма `screen` такая же, как у `auth.login.pre`, в `context` есть username, email, ip, user_agent, data |
| `user.avatar.changed` | run | userId, oldAvatar, newAvatar | после смены аватара и записи его в базу данных; ни одно из имён файлов не содержит префикс `/assets/avatars/` |
| `user.delete.pre` | filter | screen, context | Перед тем как удаление аккаунта запишет журнал активности и удалит данные (удаление из админки, sudo `user delete` и самостоятельное удаление неактивированного аккаунта проходят здесь); `screen` имеет ту же форму, что и хук безопасности пароля / восстановления (allow / block / degraded; при block message — причина отказа), а `context` содержит user_id, username, email, actor_id, actor_username, source (admin / self). block прерывает удаление |
| `user.deleted` | run | userId, username, email | до удаления непроверенного аккаунта из базы данных; получает снимок, сделанный до удаления |
| `user.email.changed` | run | userId, oldEmail, newEmail | после успешной смены основного email |
| `user.login.succeeded` | run | userId, username | после установления сеанса |
| `user.logout` | run | userId, username | до очистки сеанса |
| `user.password.change.pre` | filter | screen, context | до записи нового хеша пароля (смена со страницы настроек, смена в процессе восстановления, сброс по коду из email, сброс администратором). `screen` — это `decision` (`allow` / `block` / `degraded`) / `message` / `payload`; в `context` есть user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (новый пароль в открытом виде), ip, user_agent, а при сбросе администратором ещё и admin_id / admin_username. block прерывает запись и возвращает ответ об ошибке |
| `user.password.changed` | run | userId, source | после записи нового хеша пароля; `source` — это `settings` (смена со страницы настроек) / `recovery` (процесс восстановления) / `email_code` (сброс по коду из email) |
| `user.profile.changed` | run | userId, profile, before | после сохранения профиля (отображаемое имя / био); `profile` — новое значение, `before` — старое |
| `user.registered` | run | userId, username, email (может быть null) | после успешной регистрации и синхронизации записи email |

## Точки вызова

### auth.human_check

- Тип: filter
- Аргументы: check, context
- Момент: проверка на человека при рендере и отправке страниц входа / регистрации; `check` — это `required` (нужна ли CAPTCHA) / `verified` (пройдена ли уже), в `context` есть page (login / register), stage (render / verify), identifier, ip, user_agent. Плагины могут заменить основную арифметическую CAPTCHA на схемы вроде PoW: при `verified=true` CAPTCHA больше не требуется, а при `required=false` не показывается даже поле ввода
- Точки вызова:
  - `controllers/AuthController.php` (filter)

### auth.login.accounts

- Тип: filter
- Аргументы: accounts, identifier
- Момент: После того как вход определил кандидатов-аккаунтов и до проверки пароля / кода / временного ключа; `accounts` содержит только публичные поля (id / username / display_name / email / avatar / status / role / статус подтверждения эл. почты и 2FA / locale / skin / as_primary, password_hash намеренно не передаётся). Плагины могут удалять или переупорядочивать кандидатов по id; неизвестные и повторяющиеся id игнорируются, ядро заполняет обратно по исходным строкам
- Точки вызова:
  - `controllers/AuthController.php` (filter)

### auth.login.addresses

- Тип: filter
- Аргументы: options, userId, context
- Момент: Когда при входе по имени пользователя нужно выбрать адрес получения среди нескольких привязанных адресов эл. почты; в `options` только id / замаскированный адрес / is_primary, в `context` — is_ajax. Возврат массива заменяет список кандидатов
- Точки вызова:
  - `controllers/AuthController.php` (filter)

### auth.login.candidates

- Тип: filter
- Аргументы: options, accounts, context
- Момент: Когда эл. почта совпадает с несколькими аккаунтами и выводятся кандидаты «Выберите аккаунт»; `options` — отправляемые на фронтенд id / username / display_name / avatar / as_primary; `accounts` — исходные кандидаты (без хеша); в `context` есть identifier / is_ajax. Возврат массива заменяет список кандидатов
- Точки вызова:
  - `controllers/AuthController.php` (filter)

### auth.login.failed

- Тип: run
- Аргументы: message, userId, context
- Момент: единый выход при неудачном входе (после записи в журнал активности); `context` несёт method, identifier, ip, is_ajax, а также decision, когда проверка риска отклоняет попытку
- Точки вызова:
  - `controllers/AuthController.php` (run)

### auth.login.pre

- Тип: filter
- Аргументы: screen, context
- Момент: точки входа входа по учётным данным до проверки учётных данных / установления сеанса (пароль, код по email, вход через третью сторону). `screen` — это `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`, в `context` есть method, identifier, accounts (только id / username / email), ip, user_agent, is_ajax. `challenge` заставляет следующую попытку требовать CAPTCHA с картинкой; плагины никогда не видят пароль и не могут пропустить пользователя без проверки
- Точки вызова:
  - `controllers/AuthController.php` (filter)

### auth.notice

- Тип: filter
- Аргументы: html
- Момент: под шапкой страницы входа / регистрации; возвращаемое значение выводится как есть и действует в обоих путях рендера — PHP и Vue
- Точки вызова:
  - `templates/login.php` (filter)
  - `templates/register.php` (filter)

### auth.page

- Тип: run
- Аргументы: page, context
- Момент: до рендера страницы входа / регистрации / временного ключа; `page` — это `login` / `register` / `fast-pass`, плагины на этом шаге могут установить cookie устройства или заранее задать состояние вызова (challenge)
- Точки вызова:
  - `controllers/AuthController.php` (run, 3 места)

### auth.register.pre

- Тип: filter
- Аргументы: screen, context
- Момент: до записи в базу данных основной страницы регистрации и создания аккаунта третьей стороны; форма `screen` такая же, как у `auth.login.pre`, в `context` есть username, email, ip, user_agent, data
- Точки вызова:
  - `controllers/AuthController.php` (filter)

### user.avatar.changed

- Тип: run
- Аргументы: userId, oldAvatar, newAvatar
- Момент: после смены аватара и записи его в базу данных; ни одно из имён файлов не содержит префикс `/assets/avatars/`
- Точки вызова:
  - `controllers/DashboardController.php` (run)

### user.delete.pre

- Тип: filter
- Аргументы: screen, context
- Момент: Перед тем как удаление аккаунта запишет журнал активности и удалит данные (удаление из админки, sudo `user delete` и самостоятельное удаление неактивированного аккаунта проходят здесь); `screen` имеет ту же форму, что и хук безопасности пароля / восстановления (allow / block / degraded; при block message — причина отказа), а `context` содержит user_id, username, email, actor_id, actor_username, source (admin / self). block прерывает удаление
- Точки вызова:
  - `src/UserDeletion.php` (filter)
  - `controllers/ActivationController.php` (filter)

### user.deleted

- Тип: run
- Аргументы: userId, username, email
- Момент: до удаления непроверенного аккаунта из базы данных; получает снимок, сделанный до удаления
- Точки вызова:
  - `src/UserDeletion.php` (run)
  - `controllers/ActivationController.php` (run)

### user.email.changed

- Тип: run
- Аргументы: userId, oldEmail, newEmail
- Момент: после успешной смены основного email
- Точки вызова:
  - `controllers/DashboardController.php` (run)

### user.login.succeeded

- Тип: run
- Аргументы: userId, username
- Момент: после установления сеанса
- Точки вызова:
  - `controllers/AuthController.php` (run)

### user.logout

- Тип: run
- Аргументы: userId, username
- Момент: до очистки сеанса
- Точки вызова:
  - `controllers/AuthController.php` (run)

### user.password.change.pre

- Тип: filter
- Аргументы: screen, context
- Момент: до записи нового хеша пароля (смена со страницы настроек, смена в процессе восстановления, сброс по коду из email, сброс администратором). `screen` — это `decision` (`allow` / `block` / `degraded`) / `message` / `payload`; в `context` есть user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (новый пароль в открытом виде), ip, user_agent, а при сбросе администратором ещё и admin_id / admin_username. block прерывает запись и возвращает ответ об ошибке
- Точки вызова:
  - `controllers/AdminController.php` (filter)
  - `controllers/DashboardController.php` (filter, 2 места)

### user.password.changed

- Тип: run
- Аргументы: userId, source
- Момент: после записи нового хеша пароля; `source` — это `settings` (смена со страницы настроек) / `recovery` (процесс восстановления) / `email_code` (сброс по коду из email)
- Точки вызова:
  - `controllers/AdminController.php` (run)
  - `controllers/DashboardController.php` (run, 2 места)

### user.profile.changed

- Тип: run
- Аргументы: userId, profile, before
- Момент: после сохранения профиля (отображаемое имя / био); `profile` — новое значение, `before` — старое
- Точки вызова:
  - `controllers/DashboardController.php` (run)

### user.registered

- Тип: run
- Аргументы: userId, username, email (может быть null)
- Момент: после успешной регистрации и синхронизации записи email
- Точки вызова:
  - `controllers/AuthController.php` (run, 2 места)
  - `controllers/IdentityController.php` (run)
