# Hooks : Administration

> Cette page est générée par `code-scripts/docgen.php` ; régénérez-la après avoir modifié le code — les modifications manuelles seront écrasées.
>
> Source : `docs-internal/docmeta/hooks.json` et les points d'appel `Hooks::filter` / `Hooks::emit` dans le code

## Hooks de ce groupe

| Hook | Type | Arguments | Quand |
|---|---|---|---|
| `admin.apps.detail` | filter | app, clientId | avant que le détail de l'app soit renvoyé |
| `admin.apps.list` | filter | apps | avant que la liste des apps soit renvoyée |
| `admin.dashboard.cards` | filter | cards, stats | cartes statistiques du tableau de bord |
| `admin.dashboard.data` | filter | data, admin | avant que le payload complet du tableau de bord soit renvoyé |
| `admin.dashboard.news` | filter | items, context | carte d'actualités du tableau de bord |
| `admin.dashboard.online` | filter | online | utilisateurs en ligne du tableau de bord |
| `admin.dashboard.recent_logs` | filter | rows | activité récente du tableau de bord |
| `admin.dashboard.site` | filter | site | bloc d'informations du site dans le tableau de bord |
| `admin.dashboard.stats` | filter | stats, context | après l'assemblage des statistiques du tableau de bord (context.today est aujourd'hui à 00:00 UTC dans le fuseau horaire du site) |
| `admin.logs.rows` | filter | rows | avant que la liste du journal d'activité soit renvoyée |
| `admin.menu.items` | filter | items | après l'assemblage du menu de la barre latérale d'administration |
| `admin.mounts.list` | filter | mounts | avant que la liste des points de montage soit renvoyée |
| `admin.permissions.grid` | filter | grid | après l'assemblage des données matricielles de la page « Permissions » de l'administration ; le tableau renvoyé est utilisé directement comme réponse d'API |
| `admin.plugin.page.body` | filter | html, slug, page, tab | avant le rendu de la page d'administration du plugin |
| `admin.recovery.detail` | filter | payload, request, user | avant que le détail du ticket de récupération soit renvoyé |
| `admin.settings.data` | filter | payload | données de la page de paramètres du site |
| `admin.settings.saved` | run | policy, backend, adminId, apiEnabled | après l'enregistrement des paramètres du site |
| `admin.shell.props` | filter | props, adminId | données initiales du SPA d'administration |
| `admin.site_health.tests` | filter | tests, context | liste des tests de santé du site |
| `admin.user.created` | run | userId, adminId | après qu'un administrateur a créé un compte directement dans la zone d'administration |
| `admin.user.detail` | filter | payload, userId, user, admin | avant que le détail de l'utilisateur soit renvoyé |
| `admin.user.groups_changed` | run | userId, groups, oldGroups, actorId | après la modification des groupes d'un utilisateur dans la zone d'administration ; `groups` est la nouvelle liste des noms de groupes, `oldGroups` ce qu'elle était avant |
| `admin.user.role_changed` | run | userId, role, adminId | après qu'un administrateur a accordé ou révoqué le rôle d'administrateur |
| `admin.user.status_changed` | run | userId, status, adminId | après qu'un administrateur a activé ou désactivé un compte |
| `admin.users.data` | filter | data, admin | avant que le payload complet de la liste des utilisateurs soit renvoyé |
| `admin.users.filters` | filter | filters, context | options de filtre de la liste des utilisateurs |
| `admin.users.query` | filter | query, admin | avant la requête de la liste des utilisateurs (select / from / where / params / order / limit / offset) |
| `admin.users.rows` | filter | rows | avant que la liste des utilisateurs soit renvoyée |
| `admin.users.sorts` | filter | sorts, context | options de tri de la liste des utilisateurs |

## Points d'appel

### admin.apps.detail

- Type: filter
- Arguments: app, clientId
- Quand: avant que le détail de l'app soit renvoyé
- Points d'appel:
  - `controllers/AdminAppsController.php` (filter)

### admin.apps.list

- Type: filter
- Arguments: apps
- Quand: avant que la liste des apps soit renvoyée
- Points d'appel:
  - `controllers/AdminAppsController.php` (filter)

### admin.dashboard.cards

- Type: filter
- Arguments: cards, stats
- Quand: cartes statistiques du tableau de bord
- Points d'appel:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.data

- Type: filter
- Arguments: data, admin
- Quand: avant que le payload complet du tableau de bord soit renvoyé
- Points d'appel:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.news

- Type: filter
- Arguments: items, context
- Quand: carte d'actualités du tableau de bord
- Points d'appel:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.online

- Type: filter
- Arguments: online
- Quand: utilisateurs en ligne du tableau de bord
- Points d'appel:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.recent_logs

- Type: filter
- Arguments: rows
- Quand: activité récente du tableau de bord
- Points d'appel:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.site

- Type: filter
- Arguments: site
- Quand: bloc d'informations du site dans le tableau de bord
- Points d'appel:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.stats

- Type: filter
- Arguments: stats, context
- Quand: après l'assemblage des statistiques du tableau de bord (context.today est aujourd'hui à 00:00 UTC dans le fuseau horaire du site)
- Points d'appel:
  - `controllers/AdminController.php` (filter)

### admin.logs.rows

- Type: filter
- Arguments: rows
- Quand: avant que la liste du journal d'activité soit renvoyée
- Points d'appel:
  - `controllers/AdminController.php` (filter)

### admin.menu.items

- Type: filter
- Arguments: items
- Quand: après l'assemblage du menu de la barre latérale d'administration
- Points d'appel:
  - `src/Admin.php` (filter)

### admin.mounts.list

- Type: filter
- Arguments: mounts
- Quand: avant que la liste des points de montage soit renvoyée
- Points d'appel:
  - `controllers/AdminMountsController.php` (filter)

### admin.permissions.grid

- Type: filter
- Arguments: grid
- Quand: après l'assemblage des données matricielles de la page « Permissions » de l'administration ; le tableau renvoyé est utilisé directement comme réponse d'API
- Points d'appel:
  - `controllers/AdminController.php` (filter)

### admin.plugin.page.body

- Type: filter
- Arguments: html, slug, page, tab
- Quand: avant le rendu de la page d'administration du plugin
- Points d'appel:
  - `src/Admin.php` (filter)

### admin.recovery.detail

- Type: filter
- Arguments: payload, request, user
- Quand: avant que le détail du ticket de récupération soit renvoyé
- Points d'appel:
  - `controllers/AdminController.php` (filter)

### admin.settings.data

- Type: filter
- Arguments: payload
- Quand: données de la page de paramètres du site
- Points d'appel:
  - `controllers/AdminSettingsController.php` (filter)

### admin.settings.saved

- Type: run
- Arguments: policy, backend, adminId, apiEnabled
- Quand: après l'enregistrement des paramètres du site
- Points d'appel:
  - `controllers/AdminSettingsController.php` (run)

### admin.shell.props

- Type: filter
- Arguments: props, adminId
- Quand: données initiales du SPA d'administration
- Points d'appel:
  - `src/AdminShell.php` (filter)

### admin.site_health.tests

- Type: filter
- Arguments: tests, context
- Quand: liste des tests de santé du site
- Points d'appel:
  - `src/SiteHealth.php` (filter)

### admin.user.created

- Type: run
- Arguments: userId, adminId
- Quand: après qu'un administrateur a créé un compte directement dans la zone d'administration
- Points d'appel:
  - `controllers/AdminController.php` (run)

### admin.user.detail

- Type: filter
- Arguments: payload, userId, user, admin
- Quand: avant que le détail de l'utilisateur soit renvoyé
- Points d'appel:
  - `controllers/AdminController.php` (filter)

### admin.user.groups_changed

- Type: run
- Arguments: userId, groups, oldGroups, actorId
- Quand: après la modification des groupes d'un utilisateur dans la zone d'administration ; `groups` est la nouvelle liste des noms de groupes, `oldGroups` ce qu'elle était avant
- Points d'appel:
  - `controllers/AdminController.php` (run)

### admin.user.role_changed

- Type: run
- Arguments: userId, role, adminId
- Quand: après qu'un administrateur a accordé ou révoqué le rôle d'administrateur
- Points d'appel:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.user.status_changed

- Type: run
- Arguments: userId, status, adminId
- Quand: après qu'un administrateur a activé ou désactivé un compte
- Points d'appel:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.users.data

- Type: filter
- Arguments: data, admin
- Quand: avant que le payload complet de la liste des utilisateurs soit renvoyé
- Points d'appel:
  - `controllers/AdminController.php` (filter)

### admin.users.filters

- Type: filter
- Arguments: filters, context
- Quand: options de filtre de la liste des utilisateurs
- Points d'appel:
  - `controllers/AdminController.php` (filter)

### admin.users.query

- Type: filter
- Arguments: query, admin
- Quand: avant la requête de la liste des utilisateurs (select / from / where / params / order / limit / offset)
- Points d'appel:
  - `controllers/AdminController.php` (filter)

### admin.users.rows

- Type: filter
- Arguments: rows
- Quand: avant que la liste des utilisateurs soit renvoyée
- Points d'appel:
  - `controllers/AdminController.php` (filter)

### admin.users.sorts

- Type: filter
- Arguments: sorts, context
- Quand: options de tri de la liste des utilisateurs
- Points d'appel:
  - `controllers/AdminController.php` (filter)

