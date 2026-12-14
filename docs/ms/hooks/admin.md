# Hook: Admin

> Halaman ini dijana oleh `code-scripts/docgen.php`; jana semula selepas mengubah kod — suntingan manual akan ditimpa.
>
> Sumber: `docs-internal/docmeta/hooks.json` dan tapak panggilan `Hooks::filter` / `Hooks::emit` dalam kod

## Hook dalam kumpulan ini

| Hook | Jenis | Argumen | Bila |
|---|---|---|---|
| `admin.apps.detail` | filter | app, clientId | sebelum butiran aplikasi dipulangkan |
| `admin.apps.list` | filter | apps | sebelum senarai aplikasi dipulangkan |
| `admin.dashboard.cards` | filter | cards, stats | kad statistik papan pemuka |
| `admin.dashboard.data` | filter | data, admin | sebelum muatan penuh papan pemuka dipulangkan |
| `admin.dashboard.news` | filter | items, context | kad berita papan pemuka |
| `admin.dashboard.online` | filter | online | pengguna dalam talian papan pemuka |
| `admin.dashboard.recent_logs` | filter | rows | aktiviti terkini papan pemuka |
| `admin.dashboard.site` | filter | site | blok maklumat tapak papan pemuka |
| `admin.dashboard.stats` | filter | stats, context | selepas statistik papan pemuka dipasang (context.today ialah hari ini 00:00 UTC dalam zon waktu tapak) |
| `admin.logs.rows` | filter | rows | sebelum senarai log aktiviti dipulangkan |
| `admin.menu.items` | filter | items | selepas menu bar sisi admin dipasang |
| `admin.mounts.list` | filter | mounts | sebelum senarai titik mount dipulangkan |
| `admin.permissions.grid` | filter | grid | selepas data matriks halaman «Kebenaran» admin dipasang; tatasusunan yang dipulangkan digunakan terus sebagai respons API |
| `admin.plugin.page.body` | filter | html, slug, page, tab | sebelum halaman admin plugin dipaparkan |
| `admin.recovery.detail` | filter | payload, request, user | sebelum butiran tiket pemulihan dipulangkan |
| `admin.settings.data` | filter | payload | data halaman tetapan tapak |
| `admin.settings.saved` | run | policy, backend, adminId, apiEnabled | selepas tetapan tapak disimpan |
| `admin.shell.props` | filter | props, adminId | data awal SPA admin |
| `admin.site_health.tests` | filter | tests, context | senarai ujian kesihatan tapak |
| `admin.user.created` | run | userId, adminId | selepas pentadbir mencipta akaun terus di kawasan admin |
| `admin.user.detail` | filter | payload, userId, user, admin | sebelum butiran pengguna dipulangkan |
| `admin.user.groups_changed` | run | userId, groups, oldGroups, actorId | selepas kumpulan pengguna diubah di kawasan admin; `groups` ialah senarai baharu nama kumpulan, `oldGroups` ialah yang sebelum ini |
| `admin.user.role_changed` | run | userId, role, adminId | selepas pentadbir memberikan atau menarik balik peranan pentadbir |
| `admin.user.status_changed` | run | userId, status, adminId | selepas pentadbir mengaktifkan atau menyahaktifkan akaun |
| `admin.users.data` | filter | data, admin | sebelum muatan penuh senarai pengguna dipulangkan |
| `admin.users.filters` | filter | filters, context | pilihan penapis senarai pengguna |
| `admin.users.query` | filter | query, admin | sebelum pertanyaan senarai pengguna (select / from / where / params / order / limit / offset) |
| `admin.users.rows` | filter | rows | sebelum senarai pengguna dipulangkan |
| `admin.users.sorts` | filter | sorts, context | pilihan susunan senarai pengguna |

## Tapak panggilan

### admin.apps.detail

- Jenis: filter
- Argumen: app, clientId
- Bila: sebelum butiran aplikasi dipulangkan
- Tapak panggilan:
  - `controllers/AdminAppsController.php` (filter)

### admin.apps.list

- Jenis: filter
- Argumen: apps
- Bila: sebelum senarai aplikasi dipulangkan
- Tapak panggilan:
  - `controllers/AdminAppsController.php` (filter)

### admin.dashboard.cards

- Jenis: filter
- Argumen: cards, stats
- Bila: kad statistik papan pemuka
- Tapak panggilan:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.data

- Jenis: filter
- Argumen: data, admin
- Bila: sebelum muatan penuh papan pemuka dipulangkan
- Tapak panggilan:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.news

- Jenis: filter
- Argumen: items, context
- Bila: kad berita papan pemuka
- Tapak panggilan:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.online

- Jenis: filter
- Argumen: online
- Bila: pengguna dalam talian papan pemuka
- Tapak panggilan:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.recent_logs

- Jenis: filter
- Argumen: rows
- Bila: aktiviti terkini papan pemuka
- Tapak panggilan:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.site

- Jenis: filter
- Argumen: site
- Bila: blok maklumat tapak papan pemuka
- Tapak panggilan:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.stats

- Jenis: filter
- Argumen: stats, context
- Bila: selepas statistik papan pemuka dipasang (context.today ialah hari ini 00:00 UTC dalam zon waktu tapak)
- Tapak panggilan:
  - `controllers/AdminController.php` (filter)

### admin.logs.rows

- Jenis: filter
- Argumen: rows
- Bila: sebelum senarai log aktiviti dipulangkan
- Tapak panggilan:
  - `controllers/AdminController.php` (filter)

### admin.menu.items

- Jenis: filter
- Argumen: items
- Bila: selepas menu bar sisi admin dipasang
- Tapak panggilan:
  - `src/Admin.php` (filter)

### admin.mounts.list

- Jenis: filter
- Argumen: mounts
- Bila: sebelum senarai titik mount dipulangkan
- Tapak panggilan:
  - `controllers/AdminMountsController.php` (filter)

### admin.permissions.grid

- Jenis: filter
- Argumen: grid
- Bila: selepas data matriks halaman «Kebenaran» admin dipasang; tatasusunan yang dipulangkan digunakan terus sebagai respons API
- Tapak panggilan:
  - `controllers/AdminController.php` (filter)

### admin.plugin.page.body

- Jenis: filter
- Argumen: html, slug, page, tab
- Bila: sebelum halaman admin plugin dipaparkan
- Tapak panggilan:
  - `src/Admin.php` (filter)

### admin.recovery.detail

- Jenis: filter
- Argumen: payload, request, user
- Bila: sebelum butiran tiket pemulihan dipulangkan
- Tapak panggilan:
  - `controllers/AdminController.php` (filter)

### admin.settings.data

- Jenis: filter
- Argumen: payload
- Bila: data halaman tetapan tapak
- Tapak panggilan:
  - `controllers/AdminSettingsController.php` (filter)

### admin.settings.saved

- Jenis: run
- Argumen: policy, backend, adminId, apiEnabled
- Bila: selepas tetapan tapak disimpan
- Tapak panggilan:
  - `controllers/AdminSettingsController.php` (run)

### admin.shell.props

- Jenis: filter
- Argumen: props, adminId
- Bila: data awal SPA admin
- Tapak panggilan:
  - `src/AdminShell.php` (filter)

### admin.site_health.tests

- Jenis: filter
- Argumen: tests, context
- Bila: senarai ujian kesihatan tapak
- Tapak panggilan:
  - `src/SiteHealth.php` (filter)

### admin.user.created

- Jenis: run
- Argumen: userId, adminId
- Bila: selepas pentadbir mencipta akaun terus di kawasan admin
- Tapak panggilan:
  - `controllers/AdminController.php` (run)

### admin.user.detail

- Jenis: filter
- Argumen: payload, userId, user, admin
- Bila: sebelum butiran pengguna dipulangkan
- Tapak panggilan:
  - `controllers/AdminController.php` (filter)

### admin.user.groups_changed

- Jenis: run
- Argumen: userId, groups, oldGroups, actorId
- Bila: selepas kumpulan pengguna diubah di kawasan admin; `groups` ialah senarai baharu nama kumpulan, `oldGroups` ialah yang sebelum ini
- Tapak panggilan:
  - `controllers/AdminController.php` (run)

### admin.user.role_changed

- Jenis: run
- Argumen: userId, role, adminId
- Bila: selepas pentadbir memberikan atau menarik balik peranan pentadbir
- Tapak panggilan:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.user.status_changed

- Jenis: run
- Argumen: userId, status, adminId
- Bila: selepas pentadbir mengaktifkan atau menyahaktifkan akaun
- Tapak panggilan:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.users.data

- Jenis: filter
- Argumen: data, admin
- Bila: sebelum muatan penuh senarai pengguna dipulangkan
- Tapak panggilan:
  - `controllers/AdminController.php` (filter)

### admin.users.filters

- Jenis: filter
- Argumen: filters, context
- Bila: pilihan penapis senarai pengguna
- Tapak panggilan:
  - `controllers/AdminController.php` (filter)

### admin.users.query

- Jenis: filter
- Argumen: query, admin
- Bila: sebelum pertanyaan senarai pengguna (select / from / where / params / order / limit / offset)
- Tapak panggilan:
  - `controllers/AdminController.php` (filter)

### admin.users.rows

- Jenis: filter
- Argumen: rows
- Bila: sebelum senarai pengguna dipulangkan
- Tapak panggilan:
  - `controllers/AdminController.php` (filter)

### admin.users.sorts

- Jenis: filter
- Argumen: sorts, context
- Bila: pilihan susunan senarai pengguna
- Tapak panggilan:
  - `controllers/AdminController.php` (filter)

