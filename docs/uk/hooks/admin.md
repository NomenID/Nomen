# Хуки: Адміністрування

> Цю сторінку створює `code-scripts/docgen.php`; повторно згенеруйте її після зміни коду — ручні правки буде перезаписано.
>
> Джерело: `docs-internal/docmeta/hooks.json` та місця викликів `Hooks::filter` / `Hooks::emit` у коді

## Хуки цієї групи

| Хук | Тип | Аргументи | Коли |
|---|---|---|---|
| `admin.apps.detail` | filter | app, clientId | перед поверненням деталей застосунку |
| `admin.apps.list` | filter | apps | перед поверненням списку застосунків |
| `admin.dashboard.cards` | filter | cards, stats | картки статистики панелі керування |
| `admin.dashboard.data` | filter | data, admin | перед поверненням повного пакета даних панелі керування |
| `admin.dashboard.news` | filter | items, context | картка новин панелі керування |
| `admin.dashboard.online` | filter | online | онлайн-користувачі панелі керування |
| `admin.dashboard.recent_logs` | filter | rows | нещодавня активність панелі керування |
| `admin.dashboard.site` | filter | site | блок інформації про сайт на панелі керування |
| `admin.dashboard.stats` | filter | stats, context | після збирання статистики панелі керування (context.today — це сьогодні 00:00 UTC у часовому поясі сайту) |
| `admin.logs.rows` | filter | rows | перед поверненням списку журналу активності |
| `admin.menu.items` | filter | items | після збирання меню бічної панелі адміністрування |
| `admin.mounts.list` | filter | mounts | перед поверненням списку точок монтування |
| `admin.permissions.grid` | filter | grid | після збирання матричних даних сторінки «Дозволи» в адмініструванні; повернутий масив використовується безпосередньо як відповідь API |
| `admin.plugin.page.body` | filter | html, slug, page, tab | перед виведенням сторінки адміністрування плагіна |
| `admin.recovery.detail` | filter | payload, request, user | перед поверненням деталей заявки на відновлення |
| `admin.settings.data` | filter | payload | дані сторінки налаштувань сайту |
| `admin.settings.saved` | run | policy, backend, adminId, apiEnabled | після збереження налаштувань сайту |
| `admin.shell.props` | filter | props, adminId | початкові дані SPA адміністрування |
| `admin.site_health.tests` | filter | tests, context | список перевірок стану сайту |
| `admin.user.created` | run | userId, adminId | після того як адміністратор створив обліковий запис безпосередньо в зоні адміністрування |
| `admin.user.detail` | filter | payload, userId, user, admin | перед поверненням деталей користувача |
| `admin.user.groups_changed` | run | userId, groups, oldGroups, actorId | після зміни груп користувача в зоні адміністрування; `groups` — новий список назв груп, `oldGroups` — що було до зміни |
| `admin.user.role_changed` | run | userId, role, adminId | після того як адміністратор надав або відкликав роль адміністратора |
| `admin.user.status_changed` | run | userId, status, adminId | після того як адміністратор увімкнув або вимкнув обліковий запис |
| `admin.users.data` | filter | data, admin | перед поверненням повного пакета даних списку користувачів |
| `admin.users.filters` | filter | filters, context | параметри фільтра списку користувачів |
| `admin.users.query` | filter | query, admin | перед запитом списку користувачів (select / from / where / params / order / limit / offset) |
| `admin.users.rows` | filter | rows | перед поверненням списку користувачів |
| `admin.users.sorts` | filter | sorts, context | параметри сортування списку користувачів |

## Місця викликів

### admin.apps.detail

- Тип: filter
- Аргументи: app, clientId
- Коли: перед поверненням деталей застосунку
- Місця викликів:
  - `controllers/AdminAppsController.php` (filter)

### admin.apps.list

- Тип: filter
- Аргументи: apps
- Коли: перед поверненням списку застосунків
- Місця викликів:
  - `controllers/AdminAppsController.php` (filter)

### admin.dashboard.cards

- Тип: filter
- Аргументи: cards, stats
- Коли: картки статистики панелі керування
- Місця викликів:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.data

- Тип: filter
- Аргументи: data, admin
- Коли: перед поверненням повного пакета даних панелі керування
- Місця викликів:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.news

- Тип: filter
- Аргументи: items, context
- Коли: картка новин панелі керування
- Місця викликів:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.online

- Тип: filter
- Аргументи: online
- Коли: онлайн-користувачі панелі керування
- Місця викликів:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.recent_logs

- Тип: filter
- Аргументи: rows
- Коли: нещодавня активність панелі керування
- Місця викликів:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.site

- Тип: filter
- Аргументи: site
- Коли: блок інформації про сайт на панелі керування
- Місця викликів:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.stats

- Тип: filter
- Аргументи: stats, context
- Коли: після збирання статистики панелі керування (context.today — це сьогодні 00:00 UTC у часовому поясі сайту)
- Місця викликів:
  - `controllers/AdminController.php` (filter)

### admin.logs.rows

- Тип: filter
- Аргументи: rows
- Коли: перед поверненням списку журналу активності
- Місця викликів:
  - `controllers/AdminController.php` (filter)

### admin.menu.items

- Тип: filter
- Аргументи: items
- Коли: після збирання меню бічної панелі адміністрування
- Місця викликів:
  - `src/Admin.php` (filter)

### admin.mounts.list

- Тип: filter
- Аргументи: mounts
- Коли: перед поверненням списку точок монтування
- Місця викликів:
  - `controllers/AdminMountsController.php` (filter)

### admin.permissions.grid

- Тип: filter
- Аргументи: grid
- Коли: після збирання матричних даних сторінки «Дозволи» в адмініструванні; повернутий масив використовується безпосередньо як відповідь API
- Місця викликів:
  - `controllers/AdminController.php` (filter)

### admin.plugin.page.body

- Тип: filter
- Аргументи: html, slug, page, tab
- Коли: перед виведенням сторінки адміністрування плагіна
- Місця викликів:
  - `src/Admin.php` (filter)

### admin.recovery.detail

- Тип: filter
- Аргументи: payload, request, user
- Коли: перед поверненням деталей заявки на відновлення
- Місця викликів:
  - `controllers/AdminController.php` (filter)

### admin.settings.data

- Тип: filter
- Аргументи: payload
- Коли: дані сторінки налаштувань сайту
- Місця викликів:
  - `controllers/AdminSettingsController.php` (filter)

### admin.settings.saved

- Тип: run
- Аргументи: policy, backend, adminId, apiEnabled
- Коли: після збереження налаштувань сайту
- Місця викликів:
  - `controllers/AdminSettingsController.php` (run)

### admin.shell.props

- Тип: filter
- Аргументи: props, adminId
- Коли: початкові дані SPA адміністрування
- Місця викликів:
  - `src/AdminShell.php` (filter)

### admin.site_health.tests

- Тип: filter
- Аргументи: tests, context
- Коли: список перевірок стану сайту
- Місця викликів:
  - `src/SiteHealth.php` (filter)

### admin.user.created

- Тип: run
- Аргументи: userId, adminId
- Коли: після того як адміністратор створив обліковий запис безпосередньо в зоні адміністрування
- Місця викликів:
  - `controllers/AdminController.php` (run)

### admin.user.detail

- Тип: filter
- Аргументи: payload, userId, user, admin
- Коли: перед поверненням деталей користувача
- Місця викликів:
  - `controllers/AdminController.php` (filter)

### admin.user.groups_changed

- Тип: run
- Аргументи: userId, groups, oldGroups, actorId
- Коли: після зміни груп користувача в зоні адміністрування; `groups` — новий список назв груп, `oldGroups` — що було до зміни
- Місця викликів:
  - `controllers/AdminController.php` (run)

### admin.user.role_changed

- Тип: run
- Аргументи: userId, role, adminId
- Коли: після того як адміністратор надав або відкликав роль адміністратора
- Місця викликів:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.user.status_changed

- Тип: run
- Аргументи: userId, status, adminId
- Коли: після того як адміністратор увімкнув або вимкнув обліковий запис
- Місця викликів:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.users.data

- Тип: filter
- Аргументи: data, admin
- Коли: перед поверненням повного пакета даних списку користувачів
- Місця викликів:
  - `controllers/AdminController.php` (filter)

### admin.users.filters

- Тип: filter
- Аргументи: filters, context
- Коли: параметри фільтра списку користувачів
- Місця викликів:
  - `controllers/AdminController.php` (filter)

### admin.users.query

- Тип: filter
- Аргументи: query, admin
- Коли: перед запитом списку користувачів (select / from / where / params / order / limit / offset)
- Місця викликів:
  - `controllers/AdminController.php` (filter)

### admin.users.rows

- Тип: filter
- Аргументи: rows
- Коли: перед поверненням списку користувачів
- Місця викликів:
  - `controllers/AdminController.php` (filter)

### admin.users.sorts

- Тип: filter
- Аргументи: sorts, context
- Коли: параметри сортування списку користувачів
- Місця викликів:
  - `controllers/AdminController.php` (filter)

