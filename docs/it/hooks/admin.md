# Hook: Amministrazione

> Questa pagina è generata da `code-scripts/docgen.php`; rigenerala dopo aver modificato il codice — le modifiche manuali verranno sovrascritte.
>
> Fonte: `docs-internal/docmeta/hooks.json` e i punti di chiamata `Hooks::filter` / `Hooks::emit` nel codice

## Hook di questo gruppo

| Hook | Tipo | Argomenti | Quando |
|---|---|---|---|
| `admin.apps.detail` | filter | app, clientId | prima che il dettaglio dell'app venga restituito |
| `admin.apps.list` | filter | apps | prima che l'elenco delle app venga restituito |
| `admin.dashboard.cards` | filter | cards, stats | schede statistiche della dashboard |
| `admin.dashboard.data` | filter | data, admin | prima che il payload completo della dashboard venga restituito |
| `admin.dashboard.news` | filter | items, context | scheda notizie della dashboard |
| `admin.dashboard.online` | filter | online | utenti online della dashboard |
| `admin.dashboard.recent_logs` | filter | rows | attività recente della dashboard |
| `admin.dashboard.site` | filter | site | blocco info del sito nella dashboard |
| `admin.dashboard.stats` | filter | stats, context | dopo che le statistiche della dashboard sono state assemblate (context.today è oggi alle 00:00 UTC nel fuso orario del sito) |
| `admin.logs.rows` | filter | rows | prima che l'elenco del registro attività venga restituito |
| `admin.menu.items` | filter | items | dopo che il menu della barra laterale di amministrazione è stato assemblato |
| `admin.mounts.list` | filter | mounts | prima che l'elenco dei punti di mount venga restituito |
| `admin.permissions.grid` | filter | grid | dopo che i dati della matrice della pagina «Permessi» dell'amministrazione sono stati assemblati; l'array restituito viene usato direttamente come risposta API |
| `admin.plugin.page.body` | filter | html, slug, page, tab | prima che la pagina di amministrazione del plugin venga renderizzata |
| `admin.recovery.detail` | filter | payload, request, user | prima che il dettaglio del ticket di recupero venga restituito |
| `admin.settings.data` | filter | payload | dati della pagina delle impostazioni del sito |
| `admin.settings.saved` | run | policy, backend, adminId, apiEnabled | dopo che le impostazioni del sito sono state salvate |
| `admin.shell.props` | filter | props, adminId | dati iniziali dell'SPA di amministrazione |
| `admin.site_health.tests` | filter | tests, context | elenco dei test di salute del sito |
| `admin.user.created` | run | userId, adminId | dopo che un amministratore ha creato un account direttamente nell'area di amministrazione |
| `admin.user.detail` | filter | payload, userId, user, admin | prima che il dettaglio dell'utente venga restituito |
| `admin.user.groups_changed` | run | userId, groups, oldGroups, actorId | dopo che i gruppi di un utente sono stati modificati nell'area di amministrazione; `groups` è il nuovo elenco dei nomi dei gruppi, `oldGroups` com'era prima |
| `admin.user.role_changed` | run | userId, role, adminId | dopo che un amministratore ha concesso o revocato il ruolo di amministratore |
| `admin.user.status_changed` | run | userId, status, adminId | dopo che un amministratore ha abilitato o disabilitato un account |
| `admin.users.data` | filter | data, admin | prima che il payload completo dell'elenco utenti venga restituito |
| `admin.users.filters` | filter | filters, context | opzioni di filtro dell'elenco utenti |
| `admin.users.query` | filter | query, admin | prima della query dell'elenco utenti (select / from / where / params / order / limit / offset) |
| `admin.users.rows` | filter | rows | prima che l'elenco utenti venga restituito |
| `admin.users.sorts` | filter | sorts, context | opzioni di ordinamento dell'elenco utenti |

## Punti di chiamata

### admin.apps.detail

- Tipo: filter
- Argomenti: app, clientId
- Quando: prima che il dettaglio dell'app venga restituito
- Punti di chiamata:
  - `controllers/AdminAppsController.php` (filter)

### admin.apps.list

- Tipo: filter
- Argomenti: apps
- Quando: prima che l'elenco delle app venga restituito
- Punti di chiamata:
  - `controllers/AdminAppsController.php` (filter)

### admin.dashboard.cards

- Tipo: filter
- Argomenti: cards, stats
- Quando: schede statistiche della dashboard
- Punti di chiamata:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.data

- Tipo: filter
- Argomenti: data, admin
- Quando: prima che il payload completo della dashboard venga restituito
- Punti di chiamata:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.news

- Tipo: filter
- Argomenti: items, context
- Quando: scheda notizie della dashboard
- Punti di chiamata:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.online

- Tipo: filter
- Argomenti: online
- Quando: utenti online della dashboard
- Punti di chiamata:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.recent_logs

- Tipo: filter
- Argomenti: rows
- Quando: attività recente della dashboard
- Punti di chiamata:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.site

- Tipo: filter
- Argomenti: site
- Quando: blocco info del sito nella dashboard
- Punti di chiamata:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.stats

- Tipo: filter
- Argomenti: stats, context
- Quando: dopo che le statistiche della dashboard sono state assemblate (context.today è oggi alle 00:00 UTC nel fuso orario del sito)
- Punti di chiamata:
  - `controllers/AdminController.php` (filter)

### admin.logs.rows

- Tipo: filter
- Argomenti: rows
- Quando: prima che l'elenco del registro attività venga restituito
- Punti di chiamata:
  - `controllers/AdminController.php` (filter)

### admin.menu.items

- Tipo: filter
- Argomenti: items
- Quando: dopo che il menu della barra laterale di amministrazione è stato assemblato
- Punti di chiamata:
  - `src/Admin.php` (filter)

### admin.mounts.list

- Tipo: filter
- Argomenti: mounts
- Quando: prima che l'elenco dei punti di mount venga restituito
- Punti di chiamata:
  - `controllers/AdminMountsController.php` (filter)

### admin.permissions.grid

- Tipo: filter
- Argomenti: grid
- Quando: dopo che i dati della matrice della pagina «Permessi» dell'amministrazione sono stati assemblati; l'array restituito viene usato direttamente come risposta API
- Punti di chiamata:
  - `controllers/AdminController.php` (filter)

### admin.plugin.page.body

- Tipo: filter
- Argomenti: html, slug, page, tab
- Quando: prima che la pagina di amministrazione del plugin venga renderizzata
- Punti di chiamata:
  - `src/Admin.php` (filter)

### admin.recovery.detail

- Tipo: filter
- Argomenti: payload, request, user
- Quando: prima che il dettaglio del ticket di recupero venga restituito
- Punti di chiamata:
  - `controllers/AdminController.php` (filter)

### admin.settings.data

- Tipo: filter
- Argomenti: payload
- Quando: dati della pagina delle impostazioni del sito
- Punti di chiamata:
  - `controllers/AdminSettingsController.php` (filter)

### admin.settings.saved

- Tipo: run
- Argomenti: policy, backend, adminId, apiEnabled
- Quando: dopo che le impostazioni del sito sono state salvate
- Punti di chiamata:
  - `controllers/AdminSettingsController.php` (run)

### admin.shell.props

- Tipo: filter
- Argomenti: props, adminId
- Quando: dati iniziali dell'SPA di amministrazione
- Punti di chiamata:
  - `src/AdminShell.php` (filter)

### admin.site_health.tests

- Tipo: filter
- Argomenti: tests, context
- Quando: elenco dei test di salute del sito
- Punti di chiamata:
  - `src/SiteHealth.php` (filter)

### admin.user.created

- Tipo: run
- Argomenti: userId, adminId
- Quando: dopo che un amministratore ha creato un account direttamente nell'area di amministrazione
- Punti di chiamata:
  - `controllers/AdminController.php` (run)

### admin.user.detail

- Tipo: filter
- Argomenti: payload, userId, user, admin
- Quando: prima che il dettaglio dell'utente venga restituito
- Punti di chiamata:
  - `controllers/AdminController.php` (filter)

### admin.user.groups_changed

- Tipo: run
- Argomenti: userId, groups, oldGroups, actorId
- Quando: dopo che i gruppi di un utente sono stati modificati nell'area di amministrazione; `groups` è il nuovo elenco dei nomi dei gruppi, `oldGroups` com'era prima
- Punti di chiamata:
  - `controllers/AdminController.php` (run)

### admin.user.role_changed

- Tipo: run
- Argomenti: userId, role, adminId
- Quando: dopo che un amministratore ha concesso o revocato il ruolo di amministratore
- Punti di chiamata:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.user.status_changed

- Tipo: run
- Argomenti: userId, status, adminId
- Quando: dopo che un amministratore ha abilitato o disabilitato un account
- Punti di chiamata:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.users.data

- Tipo: filter
- Argomenti: data, admin
- Quando: prima che il payload completo dell'elenco utenti venga restituito
- Punti di chiamata:
  - `controllers/AdminController.php` (filter)

### admin.users.filters

- Tipo: filter
- Argomenti: filters, context
- Quando: opzioni di filtro dell'elenco utenti
- Punti di chiamata:
  - `controllers/AdminController.php` (filter)

### admin.users.query

- Tipo: filter
- Argomenti: query, admin
- Quando: prima della query dell'elenco utenti (select / from / where / params / order / limit / offset)
- Punti di chiamata:
  - `controllers/AdminController.php` (filter)

### admin.users.rows

- Tipo: filter
- Argomenti: rows
- Quando: prima che l'elenco utenti venga restituito
- Punti di chiamata:
  - `controllers/AdminController.php` (filter)

### admin.users.sorts

- Tipo: filter
- Argomenti: sorts, context
- Quando: opzioni di ordinamento dell'elenco utenti
- Punti di chiamata:
  - `controllers/AdminController.php` (filter)

