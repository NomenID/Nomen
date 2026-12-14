# Hooks: Beheer

> Deze pagina wordt gegenereerd door `code-scripts/docgen.php`; genereer hem opnieuw nadat je de code hebt gewijzigd — handmatige bewerkingen worden overschreven.
>
> Bron: `docs-internal/docmeta/hooks.json` en de `Hooks::filter` / `Hooks::emit`-aanroepplaatsen in de code

## Hooks in deze groep

| Hook | Type | Argumenten | Wanneer |
|---|---|---|---|
| `admin.apps.detail` | filter | app, clientId | voordat de app-details worden geretourneerd |
| `admin.apps.list` | filter | apps | voordat de app-lijst wordt geretourneerd |
| `admin.dashboard.cards` | filter | cards, stats | statistiekkaarten van het dashboard |
| `admin.dashboard.data` | filter | data, admin | voordat de volledige dashboardpayload wordt geretourneerd |
| `admin.dashboard.news` | filter | items, context | nieuwskolom van het dashboard |
| `admin.dashboard.online` | filter | online | online gebruikers van het dashboard |
| `admin.dashboard.recent_logs` | filter | rows | recente activiteit van het dashboard |
| `admin.dashboard.site` | filter | site | site-infoblok van het dashboard |
| `admin.dashboard.stats` | filter | stats, context | nadat de dashboardstatistieken zijn samengesteld (context.today is vandaag 00:00 UTC in de tijdzone van de site) |
| `admin.logs.rows` | filter | rows | voordat de activiteitenloglijst wordt geretourneerd |
| `admin.menu.items` | filter | items | nadat het zijbalkmenu van beheer is samengesteld |
| `admin.mounts.list` | filter | mounts | voordat de lijst met mountpunten wordt geretourneerd |
| `admin.permissions.grid` | filter | grid | nadat de matrixgegevens voor de pagina «Machtigingen» van beheer zijn samengesteld; de geretourneerde array wordt direct gebruikt als API-antwoord |
| `admin.plugin.page.body` | filter | html, slug, page, tab | voordat de beheerpagina van de plugin wordt weergegeven |
| `admin.recovery.detail` | filter | payload, request, user | voordat de details van het herstelticket worden geretourneerd |
| `admin.settings.data` | filter | payload | gegevens van de pagina site-instellingen |
| `admin.settings.saved` | run | policy, backend, adminId, apiEnabled | nadat de site-instellingen zijn opgeslagen |
| `admin.shell.props` | filter | props, adminId | initiële gegevens van de beheer-SPA |
| `admin.site_health.tests` | filter | tests, context | lijst met site-healthtests |
| `admin.user.created` | run | userId, adminId | nadat een beheerder rechtstreeks in het beheergedeelte een account heeft aangemaakt |
| `admin.user.detail` | filter | payload, userId, user, admin | voordat de gebruikersdetails worden geretourneerd |
| `admin.user.groups_changed` | run | userId, groups, oldGroups, actorId | nadat de groepen van een gebruiker in het beheergedeelte zijn gewijzigd; `groups` is de nieuwe lijst met groepsnamen, `oldGroups` wat het daarvoor was |
| `admin.user.role_changed` | run | userId, role, adminId | nadat een beheerder de beheerdersrol heeft toegekend of ingetrokken |
| `admin.user.status_changed` | run | userId, status, adminId | nadat een beheerder een account heeft geactiveerd of gedeactiveerd |
| `admin.users.data` | filter | data, admin | voordat de volledige gebruikerslijstpayload wordt geretourneerd |
| `admin.users.filters` | filter | filters, context | filteropties van de gebruikerslijst |
| `admin.users.query` | filter | query, admin | vóór de query van de gebruikerslijst (select / from / where / params / order / limit / offset) |
| `admin.users.rows` | filter | rows | voordat de gebruikerslijst wordt geretourneerd |
| `admin.users.sorts` | filter | sorts, context | sorteeropties van de gebruikerslijst |

## Aanroepplaatsen

### admin.apps.detail

- Type: filter
- Argumenten: app, clientId
- Wanneer: voordat de app-details worden geretourneerd
- Aanroepplaatsen:
  - `controllers/AdminAppsController.php` (filter)

### admin.apps.list

- Type: filter
- Argumenten: apps
- Wanneer: voordat de app-lijst wordt geretourneerd
- Aanroepplaatsen:
  - `controllers/AdminAppsController.php` (filter)

### admin.dashboard.cards

- Type: filter
- Argumenten: cards, stats
- Wanneer: statistiekkaarten van het dashboard
- Aanroepplaatsen:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.data

- Type: filter
- Argumenten: data, admin
- Wanneer: voordat de volledige dashboardpayload wordt geretourneerd
- Aanroepplaatsen:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.news

- Type: filter
- Argumenten: items, context
- Wanneer: nieuwskolom van het dashboard
- Aanroepplaatsen:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.online

- Type: filter
- Argumenten: online
- Wanneer: online gebruikers van het dashboard
- Aanroepplaatsen:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.recent_logs

- Type: filter
- Argumenten: rows
- Wanneer: recente activiteit van het dashboard
- Aanroepplaatsen:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.site

- Type: filter
- Argumenten: site
- Wanneer: site-infoblok van het dashboard
- Aanroepplaatsen:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.stats

- Type: filter
- Argumenten: stats, context
- Wanneer: nadat de dashboardstatistieken zijn samengesteld (context.today is vandaag 00:00 UTC in de tijdzone van de site)
- Aanroepplaatsen:
  - `controllers/AdminController.php` (filter)

### admin.logs.rows

- Type: filter
- Argumenten: rows
- Wanneer: voordat de activiteitenloglijst wordt geretourneerd
- Aanroepplaatsen:
  - `controllers/AdminController.php` (filter)

### admin.menu.items

- Type: filter
- Argumenten: items
- Wanneer: nadat het zijbalkmenu van beheer is samengesteld
- Aanroepplaatsen:
  - `src/Admin.php` (filter)

### admin.mounts.list

- Type: filter
- Argumenten: mounts
- Wanneer: voordat de lijst met mountpunten wordt geretourneerd
- Aanroepplaatsen:
  - `controllers/AdminMountsController.php` (filter)

### admin.permissions.grid

- Type: filter
- Argumenten: grid
- Wanneer: nadat de matrixgegevens voor de pagina «Machtigingen» van beheer zijn samengesteld; de geretourneerde array wordt direct gebruikt als API-antwoord
- Aanroepplaatsen:
  - `controllers/AdminController.php` (filter)

### admin.plugin.page.body

- Type: filter
- Argumenten: html, slug, page, tab
- Wanneer: voordat de beheerpagina van de plugin wordt weergegeven
- Aanroepplaatsen:
  - `src/Admin.php` (filter)

### admin.recovery.detail

- Type: filter
- Argumenten: payload, request, user
- Wanneer: voordat de details van het herstelticket worden geretourneerd
- Aanroepplaatsen:
  - `controllers/AdminController.php` (filter)

### admin.settings.data

- Type: filter
- Argumenten: payload
- Wanneer: gegevens van de pagina site-instellingen
- Aanroepplaatsen:
  - `controllers/AdminSettingsController.php` (filter)

### admin.settings.saved

- Type: run
- Argumenten: policy, backend, adminId, apiEnabled
- Wanneer: nadat de site-instellingen zijn opgeslagen
- Aanroepplaatsen:
  - `controllers/AdminSettingsController.php` (run)

### admin.shell.props

- Type: filter
- Argumenten: props, adminId
- Wanneer: initiële gegevens van de beheer-SPA
- Aanroepplaatsen:
  - `src/AdminShell.php` (filter)

### admin.site_health.tests

- Type: filter
- Argumenten: tests, context
- Wanneer: lijst met site-healthtests
- Aanroepplaatsen:
  - `src/SiteHealth.php` (filter)

### admin.user.created

- Type: run
- Argumenten: userId, adminId
- Wanneer: nadat een beheerder rechtstreeks in het beheergedeelte een account heeft aangemaakt
- Aanroepplaatsen:
  - `controllers/AdminController.php` (run)

### admin.user.detail

- Type: filter
- Argumenten: payload, userId, user, admin
- Wanneer: voordat de gebruikersdetails worden geretourneerd
- Aanroepplaatsen:
  - `controllers/AdminController.php` (filter)

### admin.user.groups_changed

- Type: run
- Argumenten: userId, groups, oldGroups, actorId
- Wanneer: nadat de groepen van een gebruiker in het beheergedeelte zijn gewijzigd; `groups` is de nieuwe lijst met groepsnamen, `oldGroups` wat het daarvoor was
- Aanroepplaatsen:
  - `controllers/AdminController.php` (run)

### admin.user.role_changed

- Type: run
- Argumenten: userId, role, adminId
- Wanneer: nadat een beheerder de beheerdersrol heeft toegekend of ingetrokken
- Aanroepplaatsen:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.user.status_changed

- Type: run
- Argumenten: userId, status, adminId
- Wanneer: nadat een beheerder een account heeft geactiveerd of gedeactiveerd
- Aanroepplaatsen:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.users.data

- Type: filter
- Argumenten: data, admin
- Wanneer: voordat de volledige gebruikerslijstpayload wordt geretourneerd
- Aanroepplaatsen:
  - `controllers/AdminController.php` (filter)

### admin.users.filters

- Type: filter
- Argumenten: filters, context
- Wanneer: filteropties van de gebruikerslijst
- Aanroepplaatsen:
  - `controllers/AdminController.php` (filter)

### admin.users.query

- Type: filter
- Argumenten: query, admin
- Wanneer: vóór de query van de gebruikerslijst (select / from / where / params / order / limit / offset)
- Aanroepplaatsen:
  - `controllers/AdminController.php` (filter)

### admin.users.rows

- Type: filter
- Argumenten: rows
- Wanneer: voordat de gebruikerslijst wordt geretourneerd
- Aanroepplaatsen:
  - `controllers/AdminController.php` (filter)

### admin.users.sorts

- Type: filter
- Argumenten: sorts, context
- Wanneer: sorteeropties van de gebruikerslijst
- Aanroepplaatsen:
  - `controllers/AdminController.php` (filter)

