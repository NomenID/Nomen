# Hook'lar: Yönetim

> Bu sayfa `code-scripts/docgen.php` tarafından üretilir; kodu değiştirdikten sonra yeniden üretin — elle yapılan düzenlemeler üzerine yazılır.
>
> Kaynak: `docs-internal/docmeta/hooks.json` ve kod içindeki `Hooks::filter` / `Hooks::emit` çağrı noktaları

## Bu gruptaki hook'lar

| Hook | Tür | Bağımsız değişkenler | Ne zaman |
|---|---|---|---|
| `admin.apps.detail` | filter | app, clientId | uygulama ayrıntısı döndürülmeden önce |
| `admin.apps.list` | filter | apps | uygulama listesi döndürülmeden önce |
| `admin.dashboard.cards` | filter | cards, stats | panel istatistik kartları |
| `admin.dashboard.data` | filter | data, admin | panel veri yükünün tamamı döndürülmeden önce |
| `admin.dashboard.news` | filter | items, context | panel haber kartı |
| `admin.dashboard.online` | filter | online | panel çevrimiçi kullanıcıları |
| `admin.dashboard.recent_logs` | filter | rows | panel son etkinlik |
| `admin.dashboard.site` | filter | site | panel site bilgi bloğu |
| `admin.dashboard.stats` | filter | stats, context | panel istatistikleri derlendikten sonra (context.today, sitenin saat diliminde bugün 00:00 UTC'dir) |
| `admin.logs.rows` | filter | rows | etkinlik günlüğü listesi döndürülmeden önce |
| `admin.menu.items` | filter | items | yönetim kenar çubuğu menüsü derlendikten sonra |
| `admin.mounts.list` | filter | mounts | bağlama noktası listesi döndürülmeden önce |
| `admin.permissions.grid` | filter | grid | yönetimdeki «İzinler» sayfasının matris verileri derlendikten sonra; döndürülen dizi doğrudan API yanıtı olarak kullanılır |
| `admin.plugin.page.body` | filter | html, slug, page, tab | eklenti yönetim sayfası oluşturulmadan önce |
| `admin.recovery.detail` | filter | payload, request, user | kurtarma bileti ayrıntısı döndürülmeden önce |
| `admin.settings.data` | filter | payload | site ayarları sayfası verileri |
| `admin.settings.saved` | run | policy, backend, adminId, apiEnabled | site ayarları kaydedildikten sonra |
| `admin.shell.props` | filter | props, adminId | yönetim SPA'sı başlangıç verileri |
| `admin.site_health.tests` | filter | tests, context | site sağlığı testleri listesi |
| `admin.user.created` | run | userId, adminId | bir yönetici yönetim alanında doğrudan hesap oluşturduktan sonra |
| `admin.user.detail` | filter | payload, userId, user, admin | kullanıcı ayrıntısı döndürülmeden önce |
| `admin.user.groups_changed` | run | userId, groups, oldGroups, actorId | yönetim alanında bir kullanıcının grupları değiştirildikten sonra; `groups` yeni grup adları listesidir, `oldGroups` değişiklikten önceki hâlidir |
| `admin.user.role_changed` | run | userId, role, adminId | bir yönetici yönetici rolünü verdikten veya geri aldıktan sonra |
| `admin.user.status_changed` | run | userId, status, adminId | bir yönetici hesabı etkinleştirdikten veya devre dışı bıraktıktan sonra |
| `admin.users.data` | filter | data, admin | kullanıcı listesi veri yükünün tamamı döndürülmeden önce |
| `admin.users.filters` | filter | filters, context | kullanıcı listesi filtre seçenekleri |
| `admin.users.query` | filter | query, admin | kullanıcı listesi sorgusundan önce (select / from / where / params / order / limit / offset) |
| `admin.users.rows` | filter | rows | kullanıcı listesi döndürülmeden önce |
| `admin.users.sorts` | filter | sorts, context | kullanıcı listesi sıralama seçenekleri |

## Çağrı noktaları

### admin.apps.detail

- Tür: filter
- Bağımsız değişkenler: app, clientId
- Ne zaman: uygulama ayrıntısı döndürülmeden önce
- Çağrı noktaları:
  - `controllers/AdminAppsController.php` (filter)

### admin.apps.list

- Tür: filter
- Bağımsız değişkenler: apps
- Ne zaman: uygulama listesi döndürülmeden önce
- Çağrı noktaları:
  - `controllers/AdminAppsController.php` (filter)

### admin.dashboard.cards

- Tür: filter
- Bağımsız değişkenler: cards, stats
- Ne zaman: panel istatistik kartları
- Çağrı noktaları:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.data

- Tür: filter
- Bağımsız değişkenler: data, admin
- Ne zaman: panel veri yükünün tamamı döndürülmeden önce
- Çağrı noktaları:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.news

- Tür: filter
- Bağımsız değişkenler: items, context
- Ne zaman: panel haber kartı
- Çağrı noktaları:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.online

- Tür: filter
- Bağımsız değişkenler: online
- Ne zaman: panel çevrimiçi kullanıcıları
- Çağrı noktaları:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.recent_logs

- Tür: filter
- Bağımsız değişkenler: rows
- Ne zaman: panel son etkinlik
- Çağrı noktaları:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.site

- Tür: filter
- Bağımsız değişkenler: site
- Ne zaman: panel site bilgi bloğu
- Çağrı noktaları:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.stats

- Tür: filter
- Bağımsız değişkenler: stats, context
- Ne zaman: panel istatistikleri derlendikten sonra (context.today, sitenin saat diliminde bugün 00:00 UTC'dir)
- Çağrı noktaları:
  - `controllers/AdminController.php` (filter)

### admin.logs.rows

- Tür: filter
- Bağımsız değişkenler: rows
- Ne zaman: etkinlik günlüğü listesi döndürülmeden önce
- Çağrı noktaları:
  - `controllers/AdminController.php` (filter)

### admin.menu.items

- Tür: filter
- Bağımsız değişkenler: items
- Ne zaman: yönetim kenar çubuğu menüsü derlendikten sonra
- Çağrı noktaları:
  - `src/Admin.php` (filter)

### admin.mounts.list

- Tür: filter
- Bağımsız değişkenler: mounts
- Ne zaman: bağlama noktası listesi döndürülmeden önce
- Çağrı noktaları:
  - `controllers/AdminMountsController.php` (filter)

### admin.permissions.grid

- Tür: filter
- Bağımsız değişkenler: grid
- Ne zaman: yönetimdeki «İzinler» sayfasının matris verileri derlendikten sonra; döndürülen dizi doğrudan API yanıtı olarak kullanılır
- Çağrı noktaları:
  - `controllers/AdminController.php` (filter)

### admin.plugin.page.body

- Tür: filter
- Bağımsız değişkenler: html, slug, page, tab
- Ne zaman: eklenti yönetim sayfası oluşturulmadan önce
- Çağrı noktaları:
  - `src/Admin.php` (filter)

### admin.recovery.detail

- Tür: filter
- Bağımsız değişkenler: payload, request, user
- Ne zaman: kurtarma bileti ayrıntısı döndürülmeden önce
- Çağrı noktaları:
  - `controllers/AdminController.php` (filter)

### admin.settings.data

- Tür: filter
- Bağımsız değişkenler: payload
- Ne zaman: site ayarları sayfası verileri
- Çağrı noktaları:
  - `controllers/AdminSettingsController.php` (filter)

### admin.settings.saved

- Tür: run
- Bağımsız değişkenler: policy, backend, adminId, apiEnabled
- Ne zaman: site ayarları kaydedildikten sonra
- Çağrı noktaları:
  - `controllers/AdminSettingsController.php` (run)

### admin.shell.props

- Tür: filter
- Bağımsız değişkenler: props, adminId
- Ne zaman: yönetim SPA'sı başlangıç verileri
- Çağrı noktaları:
  - `src/AdminShell.php` (filter)

### admin.site_health.tests

- Tür: filter
- Bağımsız değişkenler: tests, context
- Ne zaman: site sağlığı testleri listesi
- Çağrı noktaları:
  - `src/SiteHealth.php` (filter)

### admin.user.created

- Tür: run
- Bağımsız değişkenler: userId, adminId
- Ne zaman: bir yönetici yönetim alanında doğrudan hesap oluşturduktan sonra
- Çağrı noktaları:
  - `controllers/AdminController.php` (run)

### admin.user.detail

- Tür: filter
- Bağımsız değişkenler: payload, userId, user, admin
- Ne zaman: kullanıcı ayrıntısı döndürülmeden önce
- Çağrı noktaları:
  - `controllers/AdminController.php` (filter)

### admin.user.groups_changed

- Tür: run
- Bağımsız değişkenler: userId, groups, oldGroups, actorId
- Ne zaman: yönetim alanında bir kullanıcının grupları değiştirildikten sonra; `groups` yeni grup adları listesidir, `oldGroups` değişiklikten önceki hâlidir
- Çağrı noktaları:
  - `controllers/AdminController.php` (run)

### admin.user.role_changed

- Tür: run
- Bağımsız değişkenler: userId, role, adminId
- Ne zaman: bir yönetici yönetici rolünü verdikten veya geri aldıktan sonra
- Çağrı noktaları:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.user.status_changed

- Tür: run
- Bağımsız değişkenler: userId, status, adminId
- Ne zaman: bir yönetici hesabı etkinleştirdikten veya devre dışı bıraktıktan sonra
- Çağrı noktaları:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.users.data

- Tür: filter
- Bağımsız değişkenler: data, admin
- Ne zaman: kullanıcı listesi veri yükünün tamamı döndürülmeden önce
- Çağrı noktaları:
  - `controllers/AdminController.php` (filter)

### admin.users.filters

- Tür: filter
- Bağımsız değişkenler: filters, context
- Ne zaman: kullanıcı listesi filtre seçenekleri
- Çağrı noktaları:
  - `controllers/AdminController.php` (filter)

### admin.users.query

- Tür: filter
- Bağımsız değişkenler: query, admin
- Ne zaman: kullanıcı listesi sorgusundan önce (select / from / where / params / order / limit / offset)
- Çağrı noktaları:
  - `controllers/AdminController.php` (filter)

### admin.users.rows

- Tür: filter
- Bağımsız değişkenler: rows
- Ne zaman: kullanıcı listesi döndürülmeden önce
- Çağrı noktaları:
  - `controllers/AdminController.php` (filter)

### admin.users.sorts

- Tür: filter
- Bağımsız değişkenler: sorts, context
- Ne zaman: kullanıcı listesi sıralama seçenekleri
- Çağrı noktaları:
  - `controllers/AdminController.php` (filter)

