# Хуки: Администрирование

> Эта страница создаётся скриптом `code-scripts/docgen.php`; перегенерируйте её после изменения кода — ручные правки будут перезаписаны.
>
> Источник: `docs-internal/docmeta/hooks.json` и места вызовов `Hooks::filter` / `Hooks::emit` в коде

## Хуки этой группы

| Хук | Тип | Аргументы | Когда |
|---|---|---|---|
| `admin.apps.detail` | filter | app, clientId | перед возвратом деталей приложения |
| `admin.apps.list` | filter | apps | перед возвратом списка приложений |
| `admin.dashboard.cards` | filter | cards, stats | карточки статистики панели управления |
| `admin.dashboard.data` | filter | data, admin | перед возвратом полного пакета данных панели управления |
| `admin.dashboard.news` | filter | items, context | карточка новостей панели управления |
| `admin.dashboard.online` | filter | online | онлайн-пользователи панели управления |
| `admin.dashboard.recent_logs` | filter | rows | недавняя активность панели управления |
| `admin.dashboard.site` | filter | site | блок информации о сайте на панели управления |
| `admin.dashboard.stats` | filter | stats, context | после сборки статистики панели управления (context.today — это сегодня 00:00 UTC в часовом поясе сайта) |
| `admin.logs.rows` | filter | rows | перед возвратом списка журнала активности |
| `admin.menu.items` | filter | items | после сборки меню боковой панели администрирования |
| `admin.mounts.list` | filter | mounts | перед возвратом списка точек монтирования |
| `admin.permissions.grid` | filter | grid | после сборки матричных данных страницы «Разрешения» в администрировании; возвращаемый массив используется напрямую как ответ API |
| `admin.plugin.page.body` | filter | html, slug, page, tab | перед выводом страницы администрирования плагина |
| `admin.recovery.detail` | filter | payload, request, user | перед возвратом деталей заявки на восстановление |
| `admin.settings.data` | filter | payload | данные страницы настроек сайта |
| `admin.settings.saved` | run | policy, backend, adminId, apiEnabled | после сохранения настроек сайта |
| `admin.shell.props` | filter | props, adminId | начальные данные SPA администрирования |
| `admin.site_health.tests` | filter | tests, context | список проверок здоровья сайта |
| `admin.user.created` | run | userId, adminId | после того как администратор создал учётную запись напрямую в панели администрирования |
| `admin.user.detail` | filter | payload, userId, user, admin | перед возвратом деталей пользователя |
| `admin.user.groups_changed` | run | userId, groups, oldGroups, actorId | после изменения групп пользователя в панели администрирования; `groups` — новый список имён групп, `oldGroups` — что было до изменения |
| `admin.user.role_changed` | run | userId, role, adminId | после того как администратор выдал или отозвал роль администратора |
| `admin.user.status_changed` | run | userId, status, adminId | после того как администратор включил или отключил учётную запись |
| `admin.users.data` | filter | data, admin | перед возвратом полного пакета данных списка пользователей |
| `admin.users.filters` | filter | filters, context | параметры фильтра списка пользователей |
| `admin.users.query` | filter | query, admin | перед запросом списка пользователей (select / from / where / params / order / limit / offset) |
| `admin.users.rows` | filter | rows | перед возвратом списка пользователей |
| `admin.users.sorts` | filter | sorts, context | параметры сортировки списка пользователей |

## Места вызовов

### admin.apps.detail

- Тип: filter
- Аргументы: app, clientId
- Когда: перед возвратом деталей приложения
- Места вызовов:
  - `controllers/AdminAppsController.php` (filter)

### admin.apps.list

- Тип: filter
- Аргументы: apps
- Когда: перед возвратом списка приложений
- Места вызовов:
  - `controllers/AdminAppsController.php` (filter)

### admin.dashboard.cards

- Тип: filter
- Аргументы: cards, stats
- Когда: карточки статистики панели управления
- Места вызовов:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.data

- Тип: filter
- Аргументы: data, admin
- Когда: перед возвратом полного пакета данных панели управления
- Места вызовов:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.news

- Тип: filter
- Аргументы: items, context
- Когда: карточка новостей панели управления
- Места вызовов:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.online

- Тип: filter
- Аргументы: online
- Когда: онлайн-пользователи панели управления
- Места вызовов:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.recent_logs

- Тип: filter
- Аргументы: rows
- Когда: недавняя активность панели управления
- Места вызовов:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.site

- Тип: filter
- Аргументы: site
- Когда: блок информации о сайте на панели управления
- Места вызовов:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.stats

- Тип: filter
- Аргументы: stats, context
- Когда: после сборки статистики панели управления (context.today — это сегодня 00:00 UTC в часовом поясе сайта)
- Места вызовов:
  - `controllers/AdminController.php` (filter)

### admin.logs.rows

- Тип: filter
- Аргументы: rows
- Когда: перед возвратом списка журнала активности
- Места вызовов:
  - `controllers/AdminController.php` (filter)

### admin.menu.items

- Тип: filter
- Аргументы: items
- Когда: после сборки меню боковой панели администрирования
- Места вызовов:
  - `src/Admin.php` (filter)

### admin.mounts.list

- Тип: filter
- Аргументы: mounts
- Когда: перед возвратом списка точек монтирования
- Места вызовов:
  - `controllers/AdminMountsController.php` (filter)

### admin.permissions.grid

- Тип: filter
- Аргументы: grid
- Когда: после сборки матричных данных страницы «Разрешения» в администрировании; возвращаемый массив используется напрямую как ответ API
- Места вызовов:
  - `controllers/AdminController.php` (filter)

### admin.plugin.page.body

- Тип: filter
- Аргументы: html, slug, page, tab
- Когда: перед выводом страницы администрирования плагина
- Места вызовов:
  - `src/Admin.php` (filter)

### admin.recovery.detail

- Тип: filter
- Аргументы: payload, request, user
- Когда: перед возвратом деталей заявки на восстановление
- Места вызовов:
  - `controllers/AdminController.php` (filter)

### admin.settings.data

- Тип: filter
- Аргументы: payload
- Когда: данные страницы настроек сайта
- Места вызовов:
  - `controllers/AdminSettingsController.php` (filter)

### admin.settings.saved

- Тип: run
- Аргументы: policy, backend, adminId, apiEnabled
- Когда: после сохранения настроек сайта
- Места вызовов:
  - `controllers/AdminSettingsController.php` (run)

### admin.shell.props

- Тип: filter
- Аргументы: props, adminId
- Когда: начальные данные SPA администрирования
- Места вызовов:
  - `src/AdminShell.php` (filter)

### admin.site_health.tests

- Тип: filter
- Аргументы: tests, context
- Когда: список проверок здоровья сайта
- Места вызовов:
  - `src/SiteHealth.php` (filter)

### admin.user.created

- Тип: run
- Аргументы: userId, adminId
- Когда: после того как администратор создал учётную запись напрямую в панели администрирования
- Места вызовов:
  - `controllers/AdminController.php` (run)

### admin.user.detail

- Тип: filter
- Аргументы: payload, userId, user, admin
- Когда: перед возвратом деталей пользователя
- Места вызовов:
  - `controllers/AdminController.php` (filter)

### admin.user.groups_changed

- Тип: run
- Аргументы: userId, groups, oldGroups, actorId
- Когда: после изменения групп пользователя в панели администрирования; `groups` — новый список имён групп, `oldGroups` — что было до изменения
- Места вызовов:
  - `controllers/AdminController.php` (run)

### admin.user.role_changed

- Тип: run
- Аргументы: userId, role, adminId
- Когда: после того как администратор выдал или отозвал роль администратора
- Места вызовов:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.user.status_changed

- Тип: run
- Аргументы: userId, status, adminId
- Когда: после того как администратор включил или отключил учётную запись
- Места вызовов:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.users.data

- Тип: filter
- Аргументы: data, admin
- Когда: перед возвратом полного пакета данных списка пользователей
- Места вызовов:
  - `controllers/AdminController.php` (filter)

### admin.users.filters

- Тип: filter
- Аргументы: filters, context
- Когда: параметры фильтра списка пользователей
- Места вызовов:
  - `controllers/AdminController.php` (filter)

### admin.users.query

- Тип: filter
- Аргументы: query, admin
- Когда: перед запросом списка пользователей (select / from / where / params / order / limit / offset)
- Места вызовов:
  - `controllers/AdminController.php` (filter)

### admin.users.rows

- Тип: filter
- Аргументы: rows
- Когда: перед возвратом списка пользователей
- Места вызовов:
  - `controllers/AdminController.php` (filter)

### admin.users.sorts

- Тип: filter
- Аргументы: sorts, context
- Когда: параметры сортировки списка пользователей
- Места вызовов:
  - `controllers/AdminController.php` (filter)

