# Haki: Administracja

> Ta strona jest generowana przez `code-scripts/docgen.php`; wygeneruj ją ponownie po zmianie kodu — ręczne zmiany zostaną nadpisane.
>
> Źródło: `docs-internal/docmeta/hooks.json` oraz miejsca wywołań `Hooks::filter` / `Hooks::emit` w kodzie

## Haki z tej grupy

| Hak | Typ | Argumenty | Kiedy |
|---|---|---|---|
| `admin.apps.detail` | filter | app, clientId | przed zwróceniem szczegółów aplikacji |
| `admin.apps.list` | filter | apps | przed zwróceniem listy aplikacji |
| `admin.dashboard.cards` | filter | cards, stats | karty statystyk pulpitu |
| `admin.dashboard.data` | filter | data, admin | przed zwróceniem pełnego pakietu danych pulpitu |
| `admin.dashboard.news` | filter | items, context | karta aktualności pulpitu |
| `admin.dashboard.online` | filter | online | użytkownicy online pulpitu |
| `admin.dashboard.recent_logs` | filter | rows | ostatnia aktywność pulpitu |
| `admin.dashboard.site` | filter | site | blok informacji o witrynie na pulpicie |
| `admin.dashboard.stats` | filter | stats, context | po zebraniu statystyk pulpitu (context.today to dzisiaj 00:00 UTC w strefie czasowej witryny) |
| `admin.logs.rows` | filter | rows | przed zwróceniem listy dziennika aktywności |
| `admin.menu.items` | filter | items | po zebraniu menu bocznego administracji |
| `admin.mounts.list` | filter | mounts | przed zwróceniem listy punktów montowania |
| `admin.permissions.grid` | filter | grid | po zebraniu danych macierzy strony «Uprawnienia» w administracji; zwrócona tablica jest używana bezpośrednio jako odpowiedź API |
| `admin.plugin.page.body` | filter | html, slug, page, tab | przed renderowaniem strony administracyjnej wtyczki |
| `admin.recovery.detail` | filter | payload, request, user | przed zwróceniem szczegółów zgłoszenia odzyskiwania |
| `admin.settings.data` | filter | payload | dane strony ustawień witryny |
| `admin.settings.saved` | run | policy, backend, adminId, apiEnabled | po zapisaniu ustawień witryny |
| `admin.shell.props` | filter | props, adminId | dane początkowe SPA administracji |
| `admin.site_health.tests` | filter | tests, context | lista testów kondycji witryny |
| `admin.user.created` | run | userId, adminId | po utworzeniu konta przez administratora bezpośrednio w panelu administracyjnym |
| `admin.user.detail` | filter | payload, userId, user, admin | przed zwróceniem szczegółów użytkownika |
| `admin.user.groups_changed` | run | userId, groups, oldGroups, actorId | po zmianie grup użytkownika w panelu administracyjnym; `groups` to nowa lista nazw grup, `oldGroups` to stan sprzed zmiany |
| `admin.user.role_changed` | run | userId, role, adminId | po przyznaniu lub odebraniu roli administratora przez administratora |
| `admin.user.status_changed` | run | userId, status, adminId | po włączeniu lub wyłączeniu konta przez administratora |
| `admin.users.data` | filter | data, admin | przed zwróceniem pełnego pakietu danych listy użytkowników |
| `admin.users.filters` | filter | filters, context | opcje filtrów listy użytkowników |
| `admin.users.query` | filter | query, admin | przed zapytaniem listy użytkowników (select / from / where / params / order / limit / offset) |
| `admin.users.rows` | filter | rows | przed zwróceniem listy użytkowników |
| `admin.users.sorts` | filter | sorts, context | opcje sortowania listy użytkowników |

## Miejsca wywołań

### admin.apps.detail

- Typ: filter
- Argumenty: app, clientId
- Kiedy: przed zwróceniem szczegółów aplikacji
- Miejsca wywołań:
  - `controllers/AdminAppsController.php` (filter)

### admin.apps.list

- Typ: filter
- Argumenty: apps
- Kiedy: przed zwróceniem listy aplikacji
- Miejsca wywołań:
  - `controllers/AdminAppsController.php` (filter)

### admin.dashboard.cards

- Typ: filter
- Argumenty: cards, stats
- Kiedy: karty statystyk pulpitu
- Miejsca wywołań:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.data

- Typ: filter
- Argumenty: data, admin
- Kiedy: przed zwróceniem pełnego pakietu danych pulpitu
- Miejsca wywołań:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.news

- Typ: filter
- Argumenty: items, context
- Kiedy: karta aktualności pulpitu
- Miejsca wywołań:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.online

- Typ: filter
- Argumenty: online
- Kiedy: użytkownicy online pulpitu
- Miejsca wywołań:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.recent_logs

- Typ: filter
- Argumenty: rows
- Kiedy: ostatnia aktywność pulpitu
- Miejsca wywołań:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.site

- Typ: filter
- Argumenty: site
- Kiedy: blok informacji o witrynie na pulpicie
- Miejsca wywołań:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.stats

- Typ: filter
- Argumenty: stats, context
- Kiedy: po zebraniu statystyk pulpitu (context.today to dzisiaj 00:00 UTC w strefie czasowej witryny)
- Miejsca wywołań:
  - `controllers/AdminController.php` (filter)

### admin.logs.rows

- Typ: filter
- Argumenty: rows
- Kiedy: przed zwróceniem listy dziennika aktywności
- Miejsca wywołań:
  - `controllers/AdminController.php` (filter)

### admin.menu.items

- Typ: filter
- Argumenty: items
- Kiedy: po zebraniu menu bocznego administracji
- Miejsca wywołań:
  - `src/Admin.php` (filter)

### admin.mounts.list

- Typ: filter
- Argumenty: mounts
- Kiedy: przed zwróceniem listy punktów montowania
- Miejsca wywołań:
  - `controllers/AdminMountsController.php` (filter)

### admin.permissions.grid

- Typ: filter
- Argumenty: grid
- Kiedy: po zebraniu danych macierzy strony «Uprawnienia» w administracji; zwrócona tablica jest używana bezpośrednio jako odpowiedź API
- Miejsca wywołań:
  - `controllers/AdminController.php` (filter)

### admin.plugin.page.body

- Typ: filter
- Argumenty: html, slug, page, tab
- Kiedy: przed renderowaniem strony administracyjnej wtyczki
- Miejsca wywołań:
  - `src/Admin.php` (filter)

### admin.recovery.detail

- Typ: filter
- Argumenty: payload, request, user
- Kiedy: przed zwróceniem szczegółów zgłoszenia odzyskiwania
- Miejsca wywołań:
  - `controllers/AdminController.php` (filter)

### admin.settings.data

- Typ: filter
- Argumenty: payload
- Kiedy: dane strony ustawień witryny
- Miejsca wywołań:
  - `controllers/AdminSettingsController.php` (filter)

### admin.settings.saved

- Typ: run
- Argumenty: policy, backend, adminId, apiEnabled
- Kiedy: po zapisaniu ustawień witryny
- Miejsca wywołań:
  - `controllers/AdminSettingsController.php` (run)

### admin.shell.props

- Typ: filter
- Argumenty: props, adminId
- Kiedy: dane początkowe SPA administracji
- Miejsca wywołań:
  - `src/AdminShell.php` (filter)

### admin.site_health.tests

- Typ: filter
- Argumenty: tests, context
- Kiedy: lista testów kondycji witryny
- Miejsca wywołań:
  - `src/SiteHealth.php` (filter)

### admin.user.created

- Typ: run
- Argumenty: userId, adminId
- Kiedy: po utworzeniu konta przez administratora bezpośrednio w panelu administracyjnym
- Miejsca wywołań:
  - `controllers/AdminController.php` (run)

### admin.user.detail

- Typ: filter
- Argumenty: payload, userId, user, admin
- Kiedy: przed zwróceniem szczegółów użytkownika
- Miejsca wywołań:
  - `controllers/AdminController.php` (filter)

### admin.user.groups_changed

- Typ: run
- Argumenty: userId, groups, oldGroups, actorId
- Kiedy: po zmianie grup użytkownika w panelu administracyjnym; `groups` to nowa lista nazw grup, `oldGroups` to stan sprzed zmiany
- Miejsca wywołań:
  - `controllers/AdminController.php` (run)

### admin.user.role_changed

- Typ: run
- Argumenty: userId, role, adminId
- Kiedy: po przyznaniu lub odebraniu roli administratora przez administratora
- Miejsca wywołań:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.user.status_changed

- Typ: run
- Argumenty: userId, status, adminId
- Kiedy: po włączeniu lub wyłączeniu konta przez administratora
- Miejsca wywołań:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.users.data

- Typ: filter
- Argumenty: data, admin
- Kiedy: przed zwróceniem pełnego pakietu danych listy użytkowników
- Miejsca wywołań:
  - `controllers/AdminController.php` (filter)

### admin.users.filters

- Typ: filter
- Argumenty: filters, context
- Kiedy: opcje filtrów listy użytkowników
- Miejsca wywołań:
  - `controllers/AdminController.php` (filter)

### admin.users.query

- Typ: filter
- Argumenty: query, admin
- Kiedy: przed zapytaniem listy użytkowników (select / from / where / params / order / limit / offset)
- Miejsca wywołań:
  - `controllers/AdminController.php` (filter)

### admin.users.rows

- Typ: filter
- Argumenty: rows
- Kiedy: przed zwróceniem listy użytkowników
- Miejsca wywołań:
  - `controllers/AdminController.php` (filter)

### admin.users.sorts

- Typ: filter
- Argumenty: sorts, context
- Kiedy: opcje sortowania listy użytkowników
- Miejsca wywołań:
  - `controllers/AdminController.php` (filter)

