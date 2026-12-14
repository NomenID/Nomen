# Hooks: Admin

> Diese Seite wird von `code-scripts/docgen.php` generiert; generiere sie nach Codeänderungen neu — manuelle Bearbeitungen werden überschrieben.
>
> Quelle: `docs-internal/docmeta/hooks.json` und die `Hooks::filter` / `Hooks::emit`-Aufrufstellen im Code

## Hooks in dieser Gruppe

| Hook | Typ | Argumente | Wann |
|---|---|---|---|
| `admin.apps.detail` | filter | app, clientId | bevor die App-Details zurückgegeben werden |
| `admin.apps.list` | filter | apps | bevor die App-Liste zurückgegeben wird |
| `admin.dashboard.cards` | filter | cards, stats | Dashboard-Statistikkarten |
| `admin.dashboard.data` | filter | data, admin | bevor die vollständigen Dashboard-Daten zurückgegeben werden |
| `admin.dashboard.news` | filter | items, context | Dashboard-Nachrichtenkarte |
| `admin.dashboard.online` | filter | online | Dashboard-Online-Benutzer |
| `admin.dashboard.recent_logs` | filter | rows | Dashboard-letzte Aktivität |
| `admin.dashboard.site` | filter | site | Dashboard-Site-Infoblock |
| `admin.dashboard.stats` | filter | stats, context | nachdem die Dashboard-Statistiken zusammengestellt wurden (context.today ist heute 00:00 UTC in der Zeitzone der Site) |
| `admin.logs.rows` | filter | rows | bevor die Aktivitätsprotokoll-Liste zurückgegeben wird |
| `admin.menu.items` | filter | items | nachdem das Admin-Seitenleistenmenü zusammengestellt wurde |
| `admin.mounts.list` | filter | mounts | bevor die Mount-Punkt-Liste zurückgegeben wird |
| `admin.permissions.grid` | filter | grid | nachdem die Matrixdaten für die Seite „Berechtigungen“ im Admin zusammengestellt wurden; das zurückgegebene Array wird direkt als API-Antwort verwendet |
| `admin.plugin.page.body` | filter | html, slug, page, tab | bevor die Plugin-Admin-Seite gerendert wird |
| `admin.recovery.detail` | filter | payload, request, user | bevor die Wiederherstellungs-Ticket-Details zurückgegeben werden |
| `admin.settings.data` | filter | payload | Daten der Seite Site-Einstellungen |
| `admin.settings.saved` | run | policy, backend, adminId, apiEnabled | nachdem die Site-Einstellungen gespeichert wurden |
| `admin.shell.props` | filter | props, adminId | Admin-SPA-Erstdaten |
| `admin.site_health.tests` | filter | tests, context | Liste der Site-Health-Tests |
| `admin.user.created` | run | userId, adminId | nachdem ein Administrator direkt im Admin-Bereich ein Konto erstellt hat |
| `admin.user.detail` | filter | payload, userId, user, admin | bevor die Benutzerdetails zurückgegeben werden |
| `admin.user.groups_changed` | run | userId, groups, oldGroups, actorId | nachdem die Gruppen eines Benutzers im Admin-Bereich geändert wurden; `groups` ist die neue Liste der Gruppennamen, `oldGroups` der Stand davor |
| `admin.user.role_changed` | run | userId, role, adminId | nachdem ein Administrator die Administrator-Rolle zugewiesen oder entzogen hat |
| `admin.user.status_changed` | run | userId, status, adminId | nachdem ein Administrator ein Konto aktiviert oder deaktiviert hat |
| `admin.users.data` | filter | data, admin | bevor die vollständigen Benutzerlisten-Daten zurückgegeben werden |
| `admin.users.filters` | filter | filters, context | Filteroptionen der Benutzerliste |
| `admin.users.query` | filter | query, admin | vor der Benutzerlisten-Abfrage (select / from / where / params / order / limit / offset) |
| `admin.users.rows` | filter | rows | bevor die Benutzerliste zurückgegeben wird |
| `admin.users.sorts` | filter | sorts, context | Sortieroptionen der Benutzerliste |

## Aufrufstellen

### admin.apps.detail

- Typ: filter
- Argumente: app, clientId
- Wann: bevor die App-Details zurückgegeben werden
- Aufrufstellen:
  - `controllers/AdminAppsController.php` (filter)

### admin.apps.list

- Typ: filter
- Argumente: apps
- Wann: bevor die App-Liste zurückgegeben wird
- Aufrufstellen:
  - `controllers/AdminAppsController.php` (filter)

### admin.dashboard.cards

- Typ: filter
- Argumente: cards, stats
- Wann: Dashboard-Statistikkarten
- Aufrufstellen:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.data

- Typ: filter
- Argumente: data, admin
- Wann: bevor die vollständigen Dashboard-Daten zurückgegeben werden
- Aufrufstellen:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.news

- Typ: filter
- Argumente: items, context
- Wann: Dashboard-Nachrichtenkarte
- Aufrufstellen:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.online

- Typ: filter
- Argumente: online
- Wann: Dashboard-Online-Benutzer
- Aufrufstellen:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.recent_logs

- Typ: filter
- Argumente: rows
- Wann: Dashboard-letzte Aktivität
- Aufrufstellen:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.site

- Typ: filter
- Argumente: site
- Wann: Dashboard-Site-Infoblock
- Aufrufstellen:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.stats

- Typ: filter
- Argumente: stats, context
- Wann: nachdem die Dashboard-Statistiken zusammengestellt wurden (context.today ist heute 00:00 UTC in der Zeitzone der Site)
- Aufrufstellen:
  - `controllers/AdminController.php` (filter)

### admin.logs.rows

- Typ: filter
- Argumente: rows
- Wann: bevor die Aktivitätsprotokoll-Liste zurückgegeben wird
- Aufrufstellen:
  - `controllers/AdminController.php` (filter)

### admin.menu.items

- Typ: filter
- Argumente: items
- Wann: nachdem das Admin-Seitenleistenmenü zusammengestellt wurde
- Aufrufstellen:
  - `src/Admin.php` (filter)

### admin.mounts.list

- Typ: filter
- Argumente: mounts
- Wann: bevor die Mount-Punkt-Liste zurückgegeben wird
- Aufrufstellen:
  - `controllers/AdminMountsController.php` (filter)

### admin.permissions.grid

- Typ: filter
- Argumente: grid
- Wann: nachdem die Matrixdaten für die Seite „Berechtigungen“ im Admin zusammengestellt wurden; das zurückgegebene Array wird direkt als API-Antwort verwendet
- Aufrufstellen:
  - `controllers/AdminController.php` (filter)

### admin.plugin.page.body

- Typ: filter
- Argumente: html, slug, page, tab
- Wann: bevor die Plugin-Admin-Seite gerendert wird
- Aufrufstellen:
  - `src/Admin.php` (filter)

### admin.recovery.detail

- Typ: filter
- Argumente: payload, request, user
- Wann: bevor die Wiederherstellungs-Ticket-Details zurückgegeben werden
- Aufrufstellen:
  - `controllers/AdminController.php` (filter)

### admin.settings.data

- Typ: filter
- Argumente: payload
- Wann: Daten der Seite Site-Einstellungen
- Aufrufstellen:
  - `controllers/AdminSettingsController.php` (filter)

### admin.settings.saved

- Typ: run
- Argumente: policy, backend, adminId, apiEnabled
- Wann: nachdem die Site-Einstellungen gespeichert wurden
- Aufrufstellen:
  - `controllers/AdminSettingsController.php` (run)

### admin.shell.props

- Typ: filter
- Argumente: props, adminId
- Wann: Admin-SPA-Erstdaten
- Aufrufstellen:
  - `src/AdminShell.php` (filter)

### admin.site_health.tests

- Typ: filter
- Argumente: tests, context
- Wann: Liste der Site-Health-Tests
- Aufrufstellen:
  - `src/SiteHealth.php` (filter)

### admin.user.created

- Typ: run
- Argumente: userId, adminId
- Wann: nachdem ein Administrator direkt im Admin-Bereich ein Konto erstellt hat
- Aufrufstellen:
  - `controllers/AdminController.php` (run)

### admin.user.detail

- Typ: filter
- Argumente: payload, userId, user, admin
- Wann: bevor die Benutzerdetails zurückgegeben werden
- Aufrufstellen:
  - `controllers/AdminController.php` (filter)

### admin.user.groups_changed

- Typ: run
- Argumente: userId, groups, oldGroups, actorId
- Wann: nachdem die Gruppen eines Benutzers im Admin-Bereich geändert wurden; `groups` ist die neue Liste der Gruppennamen, `oldGroups` der Stand davor
- Aufrufstellen:
  - `controllers/AdminController.php` (run)

### admin.user.role_changed

- Typ: run
- Argumente: userId, role, adminId
- Wann: nachdem ein Administrator die Administrator-Rolle zugewiesen oder entzogen hat
- Aufrufstellen:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.user.status_changed

- Typ: run
- Argumente: userId, status, adminId
- Wann: nachdem ein Administrator ein Konto aktiviert oder deaktiviert hat
- Aufrufstellen:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.users.data

- Typ: filter
- Argumente: data, admin
- Wann: bevor die vollständigen Benutzerlisten-Daten zurückgegeben werden
- Aufrufstellen:
  - `controllers/AdminController.php` (filter)

### admin.users.filters

- Typ: filter
- Argumente: filters, context
- Wann: Filteroptionen der Benutzerliste
- Aufrufstellen:
  - `controllers/AdminController.php` (filter)

### admin.users.query

- Typ: filter
- Argumente: query, admin
- Wann: vor der Benutzerlisten-Abfrage (select / from / where / params / order / limit / offset)
- Aufrufstellen:
  - `controllers/AdminController.php` (filter)

### admin.users.rows

- Typ: filter
- Argumente: rows
- Wann: bevor die Benutzerliste zurückgegeben wird
- Aufrufstellen:
  - `controllers/AdminController.php` (filter)

### admin.users.sorts

- Typ: filter
- Argumente: sorts, context
- Wann: Sortieroptionen der Benutzerliste
- Aufrufstellen:
  - `controllers/AdminController.php` (filter)

