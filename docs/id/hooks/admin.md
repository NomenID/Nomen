# Hook: Admin

> Halaman ini dibuat oleh `code-scripts/docgen.php`; buat ulang setelah mengubah kode — edit manual akan tertimpa.
>
> Sumber: `docs-internal/docmeta/hooks.json` dan titik panggilan `Hooks::filter` / `Hooks::emit` di kode

## Hook dalam grup ini

| Hook | Tipe | Argumen | Kapan |
|---|---|---|---|
| `admin.apps.detail` | filter | app, clientId | sebelum detail aplikasi dikembalikan |
| `admin.apps.list` | filter | apps | sebelum daftar aplikasi dikembalikan |
| `admin.dashboard.cards` | filter | cards, stats | kartu statistik dasbor |
| `admin.dashboard.data` | filter | data, admin | sebelum payload lengkap dasbor dikembalikan |
| `admin.dashboard.news` | filter | items, context | kartu berita dasbor |
| `admin.dashboard.online` | filter | online | pengguna online dasbor |
| `admin.dashboard.recent_logs` | filter | rows | aktivitas terbaru dasbor |
| `admin.dashboard.site` | filter | site | blok info situs dasbor |
| `admin.dashboard.stats` | filter | stats, context | setelah statistik dasbor disusun (context.today adalah hari ini 00:00 UTC di zona waktu situs) |
| `admin.logs.rows` | filter | rows | sebelum daftar log aktivitas dikembalikan |
| `admin.menu.items` | filter | items | setelah menu sidebar admin disusun |
| `admin.mounts.list` | filter | mounts | sebelum daftar titik mount dikembalikan |
| `admin.permissions.grid` | filter | grid | setelah data matriks halaman «Izin» admin disusun; array yang dikembalikan dipakai langsung sebagai respons API |
| `admin.plugin.page.body` | filter | html, slug, page, tab | sebelum halaman admin plugin dirender |
| `admin.recovery.detail` | filter | payload, request, user | sebelum detail tiket pemulihan dikembalikan |
| `admin.settings.data` | filter | payload | data halaman pengaturan situs |
| `admin.settings.saved` | run | policy, backend, adminId, apiEnabled | setelah pengaturan situs disimpan |
| `admin.shell.props` | filter | props, adminId | data awal SPA admin |
| `admin.site_health.tests` | filter | tests, context | daftar tes kesehatan situs |
| `admin.user.created` | run | userId, adminId | setelah admin membuat akun langsung di area admin |
| `admin.user.detail` | filter | payload, userId, user, admin | sebelum detail pengguna dikembalikan |
| `admin.user.groups_changed` | run | userId, groups, oldGroups, actorId | setelah grup pengguna diubah di area admin; `groups` adalah daftar nama grup yang baru, `oldGroups` yang sebelumnya |
| `admin.user.role_changed` | run | userId, role, adminId | setelah admin memberikan atau mencabut peran administrator |
| `admin.user.status_changed` | run | userId, status, adminId | setelah admin mengaktifkan atau menonaktifkan akun |
| `admin.users.data` | filter | data, admin | sebelum payload lengkap daftar pengguna dikembalikan |
| `admin.users.filters` | filter | filters, context | opsi filter daftar pengguna |
| `admin.users.query` | filter | query, admin | sebelum kueri daftar pengguna (select / from / where / params / order / limit / offset) |
| `admin.users.rows` | filter | rows | sebelum daftar pengguna dikembalikan |
| `admin.users.sorts` | filter | sorts, context | opsi urutan daftar pengguna |

## Titik panggilan

### admin.apps.detail

- Tipe: filter
- Argumen: app, clientId
- Kapan: sebelum detail aplikasi dikembalikan
- Titik panggilan:
  - `controllers/AdminAppsController.php` (filter)

### admin.apps.list

- Tipe: filter
- Argumen: apps
- Kapan: sebelum daftar aplikasi dikembalikan
- Titik panggilan:
  - `controllers/AdminAppsController.php` (filter)

### admin.dashboard.cards

- Tipe: filter
- Argumen: cards, stats
- Kapan: kartu statistik dasbor
- Titik panggilan:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.data

- Tipe: filter
- Argumen: data, admin
- Kapan: sebelum payload lengkap dasbor dikembalikan
- Titik panggilan:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.news

- Tipe: filter
- Argumen: items, context
- Kapan: kartu berita dasbor
- Titik panggilan:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.online

- Tipe: filter
- Argumen: online
- Kapan: pengguna online dasbor
- Titik panggilan:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.recent_logs

- Tipe: filter
- Argumen: rows
- Kapan: aktivitas terbaru dasbor
- Titik panggilan:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.site

- Tipe: filter
- Argumen: site
- Kapan: blok info situs dasbor
- Titik panggilan:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.stats

- Tipe: filter
- Argumen: stats, context
- Kapan: setelah statistik dasbor disusun (context.today adalah hari ini 00:00 UTC di zona waktu situs)
- Titik panggilan:
  - `controllers/AdminController.php` (filter)

### admin.logs.rows

- Tipe: filter
- Argumen: rows
- Kapan: sebelum daftar log aktivitas dikembalikan
- Titik panggilan:
  - `controllers/AdminController.php` (filter)

### admin.menu.items

- Tipe: filter
- Argumen: items
- Kapan: setelah menu sidebar admin disusun
- Titik panggilan:
  - `src/Admin.php` (filter)

### admin.mounts.list

- Tipe: filter
- Argumen: mounts
- Kapan: sebelum daftar titik mount dikembalikan
- Titik panggilan:
  - `controllers/AdminMountsController.php` (filter)

### admin.permissions.grid

- Tipe: filter
- Argumen: grid
- Kapan: setelah data matriks halaman «Izin» admin disusun; array yang dikembalikan dipakai langsung sebagai respons API
- Titik panggilan:
  - `controllers/AdminController.php` (filter)

### admin.plugin.page.body

- Tipe: filter
- Argumen: html, slug, page, tab
- Kapan: sebelum halaman admin plugin dirender
- Titik panggilan:
  - `src/Admin.php` (filter)

### admin.recovery.detail

- Tipe: filter
- Argumen: payload, request, user
- Kapan: sebelum detail tiket pemulihan dikembalikan
- Titik panggilan:
  - `controllers/AdminController.php` (filter)

### admin.settings.data

- Tipe: filter
- Argumen: payload
- Kapan: data halaman pengaturan situs
- Titik panggilan:
  - `controllers/AdminSettingsController.php` (filter)

### admin.settings.saved

- Tipe: run
- Argumen: policy, backend, adminId, apiEnabled
- Kapan: setelah pengaturan situs disimpan
- Titik panggilan:
  - `controllers/AdminSettingsController.php` (run)

### admin.shell.props

- Tipe: filter
- Argumen: props, adminId
- Kapan: data awal SPA admin
- Titik panggilan:
  - `src/AdminShell.php` (filter)

### admin.site_health.tests

- Tipe: filter
- Argumen: tests, context
- Kapan: daftar tes kesehatan situs
- Titik panggilan:
  - `src/SiteHealth.php` (filter)

### admin.user.created

- Tipe: run
- Argumen: userId, adminId
- Kapan: setelah admin membuat akun langsung di area admin
- Titik panggilan:
  - `controllers/AdminController.php` (run)

### admin.user.detail

- Tipe: filter
- Argumen: payload, userId, user, admin
- Kapan: sebelum detail pengguna dikembalikan
- Titik panggilan:
  - `controllers/AdminController.php` (filter)

### admin.user.groups_changed

- Tipe: run
- Argumen: userId, groups, oldGroups, actorId
- Kapan: setelah grup pengguna diubah di area admin; `groups` adalah daftar nama grup yang baru, `oldGroups` yang sebelumnya
- Titik panggilan:
  - `controllers/AdminController.php` (run)

### admin.user.role_changed

- Tipe: run
- Argumen: userId, role, adminId
- Kapan: setelah admin memberikan atau mencabut peran administrator
- Titik panggilan:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.user.status_changed

- Tipe: run
- Argumen: userId, status, adminId
- Kapan: setelah admin mengaktifkan atau menonaktifkan akun
- Titik panggilan:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.users.data

- Tipe: filter
- Argumen: data, admin
- Kapan: sebelum payload lengkap daftar pengguna dikembalikan
- Titik panggilan:
  - `controllers/AdminController.php` (filter)

### admin.users.filters

- Tipe: filter
- Argumen: filters, context
- Kapan: opsi filter daftar pengguna
- Titik panggilan:
  - `controllers/AdminController.php` (filter)

### admin.users.query

- Tipe: filter
- Argumen: query, admin
- Kapan: sebelum kueri daftar pengguna (select / from / where / params / order / limit / offset)
- Titik panggilan:
  - `controllers/AdminController.php` (filter)

### admin.users.rows

- Tipe: filter
- Argumen: rows
- Kapan: sebelum daftar pengguna dikembalikan
- Titik panggilan:
  - `controllers/AdminController.php` (filter)

### admin.users.sorts

- Tipe: filter
- Argumen: sorts, context
- Kapan: opsi urutan daftar pengguna
- Titik panggilan:
  - `controllers/AdminController.php` (filter)

