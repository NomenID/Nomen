# Hooks: Administración

> Esta página la genera `code-scripts/docgen.php`; vuelve a generarla tras cambiar el código — las ediciones manuales se sobrescriben.
>
> Fuente: `docs-internal/docmeta/hooks.json` y los puntos de llamada `Hooks::filter` / `Hooks::emit` en el código

## Hooks de este grupo

| Hook | Tipo | Argumentos | Cuándo |
|---|---|---|---|
| `admin.apps.detail` | filter | app, clientId | antes de que se devuelvan los detalles de la app |
| `admin.apps.list` | filter | apps | antes de que se devuelva la lista de apps |
| `admin.dashboard.cards` | filter | cards, stats | tarjetas de estadísticas del panel |
| `admin.dashboard.data` | filter | data, admin | antes de que se devuelvan los datos completos del panel |
| `admin.dashboard.news` | filter | items, context | tarjeta de noticias del panel |
| `admin.dashboard.online` | filter | online | usuarios en línea del panel |
| `admin.dashboard.recent_logs` | filter | rows | actividad reciente del panel |
| `admin.dashboard.site` | filter | site | bloque de información del sitio en el panel |
| `admin.dashboard.stats` | filter | stats, context | después de ensamblar las estadísticas del panel (context.today es hoy a las 00:00 UTC en la zona horaria del sitio) |
| `admin.logs.rows` | filter | rows | antes de que se devuelva la lista del registro de actividad |
| `admin.menu.items` | filter | items | después de ensamblar el menú de la barra lateral de administración |
| `admin.mounts.list` | filter | mounts | antes de que se devuelva la lista de puntos de montaje |
| `admin.permissions.grid` | filter | grid | después de ensamblar los datos de la matriz de la página «Permisos» de administración; el array devuelto se usa directamente como respuesta de la API |
| `admin.plugin.page.body` | filter | html, slug, page, tab | antes de que se renderice la página de administración del plugin |
| `admin.recovery.detail` | filter | payload, request, user | antes de que se devuelvan los detalles del ticket de recuperación |
| `admin.settings.data` | filter | payload | datos de la página de ajustes del sitio |
| `admin.settings.saved` | run | policy, backend, adminId, apiEnabled | después de guardar los ajustes del sitio |
| `admin.shell.props` | filter | props, adminId | datos iniciales del SPA de administración |
| `admin.site_health.tests` | filter | tests, context | lista de pruebas de salud del sitio |
| `admin.user.created` | run | userId, adminId | después de que un administrador cree una cuenta directamente en el área de administración |
| `admin.user.detail` | filter | payload, userId, user, admin | antes de que se devuelvan los detalles del usuario |
| `admin.user.groups_changed` | run | userId, groups, oldGroups, actorId | después de cambiar los grupos de un usuario en el área de administración; `groups` es la nueva lista de nombres de grupo y `oldGroups` lo que había antes |
| `admin.user.role_changed` | run | userId, role, adminId | después de que un administrador conceda o revoque el rol de administrador |
| `admin.user.status_changed` | run | userId, status, adminId | después de que un administrador habilite o deshabilite una cuenta |
| `admin.users.data` | filter | data, admin | antes de que se devuelvan los datos completos de la lista de usuarios |
| `admin.users.filters` | filter | filters, context | opciones de filtro de la lista de usuarios |
| `admin.users.query` | filter | query, admin | antes de la consulta de la lista de usuarios (select / from / where / params / order / limit / offset) |
| `admin.users.rows` | filter | rows | antes de que se devuelva la lista de usuarios |
| `admin.users.sorts` | filter | sorts, context | opciones de ordenación de la lista de usuarios |

## Puntos de llamada

### admin.apps.detail

- Tipo: filter
- Argumentos: app, clientId
- Cuándo: antes de que se devuelvan los detalles de la app
- Puntos de llamada:
  - `controllers/AdminAppsController.php` (filter)

### admin.apps.list

- Tipo: filter
- Argumentos: apps
- Cuándo: antes de que se devuelva la lista de apps
- Puntos de llamada:
  - `controllers/AdminAppsController.php` (filter)

### admin.dashboard.cards

- Tipo: filter
- Argumentos: cards, stats
- Cuándo: tarjetas de estadísticas del panel
- Puntos de llamada:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.data

- Tipo: filter
- Argumentos: data, admin
- Cuándo: antes de que se devuelvan los datos completos del panel
- Puntos de llamada:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.news

- Tipo: filter
- Argumentos: items, context
- Cuándo: tarjeta de noticias del panel
- Puntos de llamada:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.online

- Tipo: filter
- Argumentos: online
- Cuándo: usuarios en línea del panel
- Puntos de llamada:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.recent_logs

- Tipo: filter
- Argumentos: rows
- Cuándo: actividad reciente del panel
- Puntos de llamada:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.site

- Tipo: filter
- Argumentos: site
- Cuándo: bloque de información del sitio en el panel
- Puntos de llamada:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.stats

- Tipo: filter
- Argumentos: stats, context
- Cuándo: después de ensamblar las estadísticas del panel (context.today es hoy a las 00:00 UTC en la zona horaria del sitio)
- Puntos de llamada:
  - `controllers/AdminController.php` (filter)

### admin.logs.rows

- Tipo: filter
- Argumentos: rows
- Cuándo: antes de que se devuelva la lista del registro de actividad
- Puntos de llamada:
  - `controllers/AdminController.php` (filter)

### admin.menu.items

- Tipo: filter
- Argumentos: items
- Cuándo: después de ensamblar el menú de la barra lateral de administración
- Puntos de llamada:
  - `src/Admin.php` (filter)

### admin.mounts.list

- Tipo: filter
- Argumentos: mounts
- Cuándo: antes de que se devuelva la lista de puntos de montaje
- Puntos de llamada:
  - `controllers/AdminMountsController.php` (filter)

### admin.permissions.grid

- Tipo: filter
- Argumentos: grid
- Cuándo: después de ensamblar los datos de la matriz de la página «Permisos» de administración; el array devuelto se usa directamente como respuesta de la API
- Puntos de llamada:
  - `controllers/AdminController.php` (filter)

### admin.plugin.page.body

- Tipo: filter
- Argumentos: html, slug, page, tab
- Cuándo: antes de que se renderice la página de administración del plugin
- Puntos de llamada:
  - `src/Admin.php` (filter)

### admin.recovery.detail

- Tipo: filter
- Argumentos: payload, request, user
- Cuándo: antes de que se devuelvan los detalles del ticket de recuperación
- Puntos de llamada:
  - `controllers/AdminController.php` (filter)

### admin.settings.data

- Tipo: filter
- Argumentos: payload
- Cuándo: datos de la página de ajustes del sitio
- Puntos de llamada:
  - `controllers/AdminSettingsController.php` (filter)

### admin.settings.saved

- Tipo: run
- Argumentos: policy, backend, adminId, apiEnabled
- Cuándo: después de guardar los ajustes del sitio
- Puntos de llamada:
  - `controllers/AdminSettingsController.php` (run)

### admin.shell.props

- Tipo: filter
- Argumentos: props, adminId
- Cuándo: datos iniciales del SPA de administración
- Puntos de llamada:
  - `src/AdminShell.php` (filter)

### admin.site_health.tests

- Tipo: filter
- Argumentos: tests, context
- Cuándo: lista de pruebas de salud del sitio
- Puntos de llamada:
  - `src/SiteHealth.php` (filter)

### admin.user.created

- Tipo: run
- Argumentos: userId, adminId
- Cuándo: después de que un administrador cree una cuenta directamente en el área de administración
- Puntos de llamada:
  - `controllers/AdminController.php` (run)

### admin.user.detail

- Tipo: filter
- Argumentos: payload, userId, user, admin
- Cuándo: antes de que se devuelvan los detalles del usuario
- Puntos de llamada:
  - `controllers/AdminController.php` (filter)

### admin.user.groups_changed

- Tipo: run
- Argumentos: userId, groups, oldGroups, actorId
- Cuándo: después de cambiar los grupos de un usuario en el área de administración; `groups` es la nueva lista de nombres de grupo y `oldGroups` lo que había antes
- Puntos de llamada:
  - `controllers/AdminController.php` (run)

### admin.user.role_changed

- Tipo: run
- Argumentos: userId, role, adminId
- Cuándo: después de que un administrador conceda o revoque el rol de administrador
- Puntos de llamada:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.user.status_changed

- Tipo: run
- Argumentos: userId, status, adminId
- Cuándo: después de que un administrador habilite o deshabilite una cuenta
- Puntos de llamada:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.users.data

- Tipo: filter
- Argumentos: data, admin
- Cuándo: antes de que se devuelvan los datos completos de la lista de usuarios
- Puntos de llamada:
  - `controllers/AdminController.php` (filter)

### admin.users.filters

- Tipo: filter
- Argumentos: filters, context
- Cuándo: opciones de filtro de la lista de usuarios
- Puntos de llamada:
  - `controllers/AdminController.php` (filter)

### admin.users.query

- Tipo: filter
- Argumentos: query, admin
- Cuándo: antes de la consulta de la lista de usuarios (select / from / where / params / order / limit / offset)
- Puntos de llamada:
  - `controllers/AdminController.php` (filter)

### admin.users.rows

- Tipo: filter
- Argumentos: rows
- Cuándo: antes de que se devuelva la lista de usuarios
- Puntos de llamada:
  - `controllers/AdminController.php` (filter)

### admin.users.sorts

- Tipo: filter
- Argumentos: sorts, context
- Cuándo: opciones de ordenación de la lista de usuarios
- Puntos de llamada:
  - `controllers/AdminController.php` (filter)

