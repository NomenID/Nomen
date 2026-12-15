# Hook: Konten dan API Situs

> Halaman ini dihasilkan oleh `code-scripts/docgen.php`; setelah mengubah kode, jalankan kembali untuk membuat ulang; perubahan manual akan ditimpa.
>
> Sumber: `docs-internal/docmeta/hooks.json` dan titik panggilan `Hooks::filter` / `Hooks::emit` di dalam kode

## Hook pada grup ini

| Hook | Tipe | Parameter | Waktu |
|---|---|---|---|
| `activity.levels` | filter | levels | sebelum log aktivitas ditulis / ditampilkan; plugin menambahkan warna sendiri dengan "nama aksi => white|blue|amber|red" |
| `api.request` | filter | params | setelah parameter `/nomen-api` (`$_GET` + `$_POST`) digabung dan difilter jenisnya, sebelum validasi format / action; parameter dapat diubah atau dialihkan berdasarkan action |
| `api.response` | filter | data | sebelum respons normal `/nomen-api` dienkode menjadi JSON; respons kesalahan (`api.error`) tidak melewati sini |
| `api.siteinfo` | filter | info, siprops, params | setelah siteinfo `/nomen-api` selesai disusun |
| `app.shell.props` | filter | props, userId, page | Setelah cangkang SPA area aplikasi menyusun props lengkap (viewer / brand / footerHtml / csrf / locales / page); `/api/app/*` dan tampilan awal memakai yang sama, `page` adalah array page / data halaman saat ini. Mengembalikan non-null mengganti seluruh props |
| `asset.base_url` | filter | base, kind, config | saat `Assets::url()` menentukan basis untuk suatu jenis aset; `base` adalah awalan yang dihitung dari `config/assets.php` dan `asset.kinds` (string kosong = jalur relatif situs), `config` adalah array konfigurasi yang dimuat. Kembalikan non-null untuk menimpa basis |
| `asset.deleted` | run | kind, file, context | setelah berkas lokal lama benar-benar dihapus; saat ini terpicu saat mengganti avatar, `context` berisi user_id |
| `asset.kinds` | filter | kinds | saat membaca tabel jenis aset unggahan; `kinds` memetakan jenis => awalan bawaan situs (bawaan avatars / develops / recovery); plugin dapat menambah jenis atau mengubah awalannya |
| `asset.stored` | run | kind, file, context | setelah berkas unggahan ditulis; `file` relatif terhadap `/assets/<kind>/` (lampiran pemulihan memakai `id permintaan/nama berkas`), `context` membawa info sumber (avatar punya user_id / previous; lampiran punya request_id / name) |
| `asset.url` | filter | url, kind, path, context | saat URL aset unggahan dibuat (avatar, ikon aplikasi / masuk, lampiran pemulihan akun); `url` adalah URL akhir yang sudah dirangkai, `kind` adalah `avatars` / `develops` / `recovery`, `path` relatif terhadap `/assets/<kind>/`, `context` berisi `base` (awalan eksternal, string kosong = relatif situs). Kembalikan non-null untuk mengganti URL akhir |
| `bot.action` | filter | actions | setelah daftar aksi BotKey situs ini selesai disusun; plugin dapat mendaftarkan, mengganti, atau menghapus aksi |
| `bot.action.approval` | filter | needs, action, key, input | sebelum memutuskan apakah suatu aksi perlu melewati persetujuan; mengembalikan true memaksa persetujuan, false langsung dieksekusi (aksi destructive juga langsung dieksekusi) |
| `bot.approval.decide` | run | approval, approved | setelah pengguna menyetujui atau menolak sebuah persetujuan BotKey |
| `bot.approval.ttl` | filter | seconds, key, scope, action | saat membuat peristiwa persetujuan; sesuaikan masa berlaku, inti membatasinya pada 60–3600 detik |
| `bot.clients` | filter | clients | saat membaca pemetaan "klien OAuth → platform yang dapat menerbitkan"; plugin dapat menambahkan kliennya sendiri tanpa mengubah konfigurasi situs |
| `bot.event` | run | event | setelah peristiwa BotKey ditulis; `event` adalah array mentah (tidak berisi kunci asli) |
| `bot.key.create` | filter | plan, user, clientId | sebelum membuat BotKey; `plan` berisi name / platforms / expires_at / full_access, plugin dapat memperketat atau menolak dengan melempar exception, setelah diubah tetap akan divalidasi ulang oleh inti |
| `bot.key.created` | run | key, user | setelah BotKey ditulis ke basis data; `key` adalah baris basis data (tidak berisi kunci asli), plugin dapat melakukan notifikasi atau sinkronisasi pada langkah ini |
| `bot.key.deleted` | run | key, userId | setelah BotKey yang dicabut / kedaluwarsa dihapus; log aktivitas dan catatan persetujuan tetap dipertahankan |
| `bot.key.revoked` | run | key | setelah BotKey dicabut |
| `bot.key.updated` | run | key, before, userId | setelah nama / platform / izin BotKey diubah; `before` adalah publicRow sebelum diubah |
| `bot.resource.allowed` | filter | allowed, key, resource, audience | saat memvalidasi apakah kunci dapat mengoperasikan suatu sumber daya; jenis sumber daya selain sites (proyek / repositori / kanal) menggunakan ekstensi ini |
| `bot.resources` | filter | items, audience, user, meta | saat halaman penerbitan menyusun daftar sumber daya suatu platform; jika mengembalikan array (boleh kosong) maka plugin yang menangani, hanya jika mengembalikan null barulah provider dari konfigurasi situs digunakan |
| `bot.scopes` | filter | audiences | setelah katalog audience / scope BotKey selesai disusun; plugin dapat menambahkan scope situs ekosistem, atau mengubah label / risk |
| `bot.verify` | filter | result, key, client | setelah respons verifikasi BotKey oleh situs sumber daya selesai disusun, sebelum dikembalikan; plugin dapat mengubah keputusan (rentang IP, tingkat risiko) |
| `brand.data` | filter | data | Setelah `Brand::all()` pertama kali memuat `config/brand.php`; `data` adalah array konfigurasi merek lengkap, mengembalikan array menggantikannya; hanya disaring sekali lalu di-cache |
| `error.page` | filter | html, code, message, id | Setelah halaman kesalahan mandiri menghasilkan HTML dan sebelum ditampilkan (`ErrorPage::show()` / pengecualian tak tertangani / kesalahan fatal); `id` hanya ada pada 5xx non-debug. Mengembalikan string mengganti seluruh HTML halaman |
| `gate.check` | filter | allowed, ability, userId, context | setelah `Gate::userCan()` selesai menghitung keputusan grup; plugin dapat mengubah keputusan (berdasarkan rentang IP, berdasarkan sakelar situs), mengembalikan nilai boolean untuk menimpa hasil |
| `gate.groups` | filter | groups, userId | Setelah `Gate::userGroups()` membaca grup dari basis data dan sebelum menilai izin; `groups` adalah daftar nama grup (untuk anonim hanya `*`), plugin dapat menambah/menghapus grup berdasarkan sumber eksternal (pemetaan SSO perusahaan, identitas rentang IP, dll.), mengembalikan array menggantikannya; nama grup tidak valid diabaikan |
| `http.headers` | filter | headers, kind | sebelum respons dikeluarkan; `kind` adalah `view` / `json` / `redirect`. Kembalikan array `nama => nilai`, jika nilai berupa array lagi maka beberapa header bernama sama dikirim. Hanya menambah header, tidak mengubah kode status |
| `login.methods` | filter | methods | saat halaman masuk menyusun cara masuk; plugin mengembalikan entri untuk mendaftarkan cara masuknya sendiri (id / label teks jadi / url pintu masuk / logo opsional / by nama tampilan plugin), halaman masuk merendernya sebagai opsi terpisah yang dapat dijadikan cara bawaan |
| `nomencode.cache.key` | filter | key, text, context | sebelum NomenCode diurai; kembalikan kunci cache kustom, secara bawaan dibuat dari tabel direktif dan hash teks |
| `nomencode.cache.ttl` | filter | ttl, context | sebelum NomenCode diurai; kembalikan detik cache, 0 berarti tidak cache kali ini. `context` adalah konteks yang dikirim pemanggil |
| `nomencode.directives` | filter | directives | saat tabel direktif NomenCode disusun; kembalikan `name => ['bare' => bool, 'strip' => bool]` atau daftar name, hanya direktif yang terdaftar yang akan diurai |
| `nomencode.functions` | filter | functions | saat tabel fungsi NomenCode disusun; kembalikan `name => callable`, plugin dapat menambahkan fungsi bawaan `{name:arg|arg}` |
| `nomencode.link` | filter | url, target, context | saat tautan internal bawaan `{link:目标}` diurai; kembalikan string URL, mengembalikan null berarti tidak terurai (dirender sebagai tautan merah) |
| `nomencode.link.cache.key` | filter | key, target, context | kunci cache penguraian tautan internal; jika konteks memengaruhi hasil penguraian, tambahkan ke dalam kunci |
| `nomencode.link.cache.ttl` | filter | ttl, target, context | cache penguraian tautan internal; kembalikan detik, 0 berarti tidak cache kali ini |
| `nomencode.parse` | filter | parsed, context | setelah NomenCode selesai diurai atau cache terkena; kembalikan struktur `text` / `directives`, hasil dapat ditulis ulang |
| `nomencode.render` | filter | html, context | setelah NomenCode dirender menjadi HTML, sebelum dikembalikan; seluruh hasil dapat diubah |
| `nomencode.render.cache.key` | filter | key, text, context | kunci cache perenderan NomenCode; jika konteks memengaruhi keluaran, tambahkan ke dalam kunci |
| `nomencode.render.cache.ttl` | filter | ttl, context | cache perenderan NomenCode; kembalikan detik, 0 berarti tidak cache kali ini |
| `nomencode.tags` | filter | tags | saat tabel tag NomenCode disusun; kembalikan `name => callable`, plugin dapat menambahkan tag bawaan `{name}...{/name}` |
| `nomencode.template` | filter | template, name, context | saat memperluas `{{名称|参数}}` ambil teks templat; parameternya adalah nama templat dan konteks, kembalikan string sebagai sumber teks, mengembalikan null berarti templat tidak ada (teks asli dipertahankan) |
| `nomencode.template.signature` | filter | signature | setelah teks templat berubah, buat cache penguraian / perenderan lama tidak berlaku; kembalikan string yang mewakili versi templat saat ini |
| `pages.admin.editor.extras` | filter | html, page | di bawah editor Markdown di panel admin plugin Pages, nilai kembalian dikeluarkan apa adanya, digunakan untuk menambahkan fragmen formulir ekstra ke editor |
| `pages.content.before_save` | filter | data, existing, isNew | sebelum plugin Pages menulis ke basis data, field dapat diubah |
| `pages.content.deleted` | run | pageId, page, userId | sebelum plugin Pages menghapus |
| `pages.content.saved` | run | pageId, data, isNew, userId | setelah plugin Pages menyimpan |
| `permissions.changed` | run | event, context | Setelah perubahan aturan izin / penerapan peran / grup khusus / keanggotaan grup pengguna tersimpan ke basis data; `event` adalah `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`, `context` membawa field terkait group, ability, allowed, label, user_id, actor_id, dll.; plugin dapat membersihkan cache atau menyinkronkan sistem eksternal berdasarkan ini |
| `plugin.disabled` | run | slug, manifest | setelah plugin dinonaktifkan dan daftar enabled ditulis kembali; data dan pengaturan masih ada |
| `plugin.enabled` | run | slug, manifest, firstTime | setelah plugin diaktifkan dan daftar enabled ditulis kembali; `firstTime` menunjukkan apakah ini pemasangan pertama |
| `plugin.installed` | run | slug, manifest | setelah plugin diaktifkan pertama kali dan panggilan balik install selesai (`plugins enable`; bukan setiap permintaan) |
| `plugin.settings.saved` | run | slug, changed, before | setelah pengaturan plugin berhasil ditulis; `changed` hanya berisi kunci yang benar-benar berubah, `before` adalah nilai lengkap sebelum disimpan |
| `plugin.uninstalled` | run | slug, purge | setelah plugin dicabut; `purge` bernilai true berarti berkas konfigurasi situs ini telah dihapus |
| `plugin.upgraded` | run | slug, from, to, manifest | setelah nomor versi plugin berubah serta migrasi dan panggilan balik upgrade selesai (`plugins upgrade`) |
| `recovery.review.pre` | filter | screen, context | sebelum tindakan dieksekusi saat admin meninjau tiket pemulihan (setujui / tolak / kirim ulang tautan); `context` berisi action (`approve` / `reject` / `resend`), request, user, admin_id, admin_username, note, ip, user_agent |
| `recovery.submit.pre` | filter | screen, context | sebelum pengajuan pemulihan ditulis ke basis data dan notifikasi dikirim; `context` berisi user_id, username, account_email, contact_email, description, birth_match / gender_match, attachments, ip, user_agent. Block akan kembali ke halaman pengajuan dan mempertahankan konten yang sudah diisi |
| `response.html` | filter | html, layout | setelah tata letak halaman dirender dan `Url::filterHtml`, sebelum dikeluarkan; cocok untuk menyuntikkan skrip analitik, mengubah tautan seluruh situs, dan pemrosesan satu halaman penuh lainnya |
| `response.json` | filter | data, status, context | Sebelum `Response::json()` mengodekan dan mengeluarkan; semua endpoint JSON yang lewat Response (termasuk /api/app/*, endpoint admin, respons unggahan, kode verifikasi) melewati sini. `context` adalah method / path / ajax; mengembalikan non-null mengganti data respons, kode status tidak diubah di sini |
| `response.minify` | filter | enabled, layout | sebelum HTML halaman dikeluarkan; mengembalikan false melewati pemampatan spasi dan indentasi di antara tag, konten di dalam `pre` / `textarea` / `script` / `style` tidak terpengaruh |
| `response.redirect` | filter | url, status, context | Sebelum `Response::redirect()` mengirim header Location; `url` sudah melewati `Url::to()`, `context` adalah method / path / ajax. Mengembalikan string tidak kosong menggantikan alamat pengalihan akhir |
| `robots.txt` | filter | body | sebelum `/robots.txt` dikeluarkan; kembalikan teks lengkap |
| `schedule.budget` | filter | budget | saat `schedule run` dimulai; kembalikan jumlah detik yang boleh dipakai denyut ini, batas bawah 5 detik |
| `schedule.enqueued` | run | id, payload, dueAt, rowId | setelah `Schedule::soon()` menulis tugas ke tabel antrean; `rowId` adalah id baris antrean |
| `schedule.handlers` | filter | handlers | sebelum menjalankan tugas antrean sekali jalan; kembalikan `id => callable(payload)`, hanya tugas yang terdaftar yang dapat dijadwalkan ke menit berikutnya dengan `Schedule::soon()` |
| `schedule.run.after` | run | lines | saat `schedule run` selesai; `lines` adalah baris log yang akan dicetak kali ini |
| `schedule.run.before` | run | budget | sebelum `schedule run` dimulai dan tugas apa pun dieksekusi; `budget` adalah anggaran waktu kali ini |
| `schedule.task.after` | run | id, source, status, error, seconds | setelah tugas biasa atau tugas antrean dieksekusi; `status` adalah `ok` / `skipped` / `error` |
| `schedule.task.before` | run | id, source, payload | sebelum tugas biasa atau tugas antrean dieksekusi; `source` adalah `task` / `queue`, mengembalikan false melewati tugas ini |
| `schedule.tasks` | filter | tasks | saat daftar tugas terjadwal disusun (`schedule run`, halaman pengaturan admin); kembalikan entri untuk mendaftarkan tugas plugin sendiri, id menggunakan `slug.name`, interval ditulis `every` (detik) atau `daily_at` (HH:MM), `run` adalah panggilan balik |
| `site.settings.get` | filter | value, key, default | Saat `Settings::get()` membaca satu pengaturan situs; `value` adalah nilai basis data atau nilai bawaan, `key` adalah nama pengaturan, `default` adalah nilai bawaan yang diteruskan; mengembalikan non-null mengganti hasilnya |
| `sitemap.xml` | filter | xml | sebelum `/sitemap.xml` dikeluarkan; kembalikan XML lengkap |
| `sudo.commands` | filter | commands, actorId | saat tabel perintah terminal sudo disusun (terminal admin, `php bin/nomen sudo`); kembalikan "nama perintah => entri tabel" untuk menambahkan perintah sendiri, `run` entri adalah `(Commander $shell, array $args, array $flags)`, `actorId` adalah akun saat ini |
| `update.completed` | run | from, to, info | permintaan situs normal pertama setelah pembaruan otomatis berhasil (plugin telah dimulai dengan kode baru); tidak terpicu di dalam proses pembaruan, hanya terpicu sekali untuk satu pembaruan |
| `update.preflight` | filter | reason, offer, current | setelah paket pembaruan otomatis diunduh dan divalidasi, sebelum menimpa berkas; mengembalikan string tidak kosong akan menghentikan pembaruan ini (saat ini plugin masih pada kode lama, berkas dan basis data keduanya utuh, menghentikan aman) |
| `upload.allowed_mimes` | filter | mimes, kind, context | Sebelum unggahan memeriksa MIME sebenarnya (avatar kind=avatars, ikon aplikasi / login kind=develops, lampiran pemulihan kind=recovery); kembalikan array MIME yang diizinkan, array kosong atau bukan array ditangani sebagai bawaan |
| `upload.max_bytes` | filter | bytes, kind, context | Sebelum pemeriksaan batas ukuran berkas unggahan; `bytes` adalah batas bawaan / konfigurasi (avatar dan ikon 2MB, lampiran pemulihan membaca `config/recovery.php`), kembalikan bilangan bulat positif untuk menimpa; 0 atau bukan angka ditangani sebagai bawaan |
| `view.data` | filter | data, template, layout | Sebelum `Response::view()` merender templat; `data` adalah array variabel templat dan bisa ditambah, dihapus, atau diubah; jika nilai kembalian bukan array, dirender dengan data asli |

## Titik pemicu

### activity.levels

- Tipe: filter
- Parameter: levels
- Waktu: sebelum log aktivitas ditulis / ditampilkan; plugin menambahkan warna sendiri dengan "nama aksi => white|blue|amber|red"
- Titik pemicu:
  - `src/ActivityLog.php`（filter）

### api.request

- Tipe: filter
- Parameter: params
- Waktu: setelah parameter `/nomen-api` (`$_GET` + `$_POST`) digabung dan difilter jenisnya, sebelum validasi format / action; parameter dapat diubah atau dialihkan berdasarkan action
- Titik pemicu:
  - `src/Api.php`（filter）

### api.response

- Tipe: filter
- Parameter: data
- Waktu: sebelum respons normal `/nomen-api` dienkode menjadi JSON; respons kesalahan (`api.error`) tidak melewati sini
- Titik pemicu:
  - `src/Api.php`（filter）

### api.siteinfo

- Tipe: filter
- Parameter: info, siprops, params
- Waktu: setelah siteinfo `/nomen-api` selesai disusun
- Titik pemicu:
  - `src/Api/Core.php`（filter）

### app.shell.props

- Tipe: filter
- Parameter: props, userId, page
- Waktu: Setelah cangkang SPA area aplikasi menyusun props lengkap (viewer / brand / footerHtml / csrf / locales / page); `/api/app/*` dan tampilan awal memakai yang sama, `page` adalah array page / data halaman saat ini. Mengembalikan non-null mengganti seluruh props
- Titik pemicu:
  - `src/AppData.php`（filter）

### asset.base_url

- Tipe: filter
- Parameter: base, kind, config
- Waktu: saat `Assets::url()` menentukan basis untuk suatu jenis aset; `base` adalah awalan yang dihitung dari `config/assets.php` dan `asset.kinds` (string kosong = jalur relatif situs), `config` adalah array konfigurasi yang dimuat. Kembalikan non-null untuk menimpa basis
- Titik pemicu:
  - `src/Assets.php`（filter）

### asset.deleted

- Tipe: run
- Parameter: kind, file, context
- Waktu: setelah berkas lokal lama benar-benar dihapus; saat ini terpicu saat mengganti avatar, `context` berisi user_id
- Titik pemicu:
  - `src/Assets.php`（run）

### asset.kinds

- Tipe: filter
- Parameter: kinds
- Waktu: saat membaca tabel jenis aset unggahan; `kinds` memetakan jenis => awalan bawaan situs (bawaan avatars / develops / recovery); plugin dapat menambah jenis atau mengubah awalannya
- Titik pemicu:
  - `src/Assets.php`（filter）

### asset.stored

- Tipe: run
- Parameter: kind, file, context
- Waktu: setelah berkas unggahan ditulis; `file` relatif terhadap `/assets/<kind>/` (lampiran pemulihan memakai `id permintaan/nama berkas`), `context` membawa info sumber (avatar punya user_id / previous; lampiran punya request_id / name)
- Titik pemicu:
  - `src/Assets.php`（run）

### asset.url

- Tipe: filter
- Parameter: url, kind, path, context
- Waktu: saat URL aset unggahan dibuat (avatar, ikon aplikasi / masuk, lampiran pemulihan akun); `url` adalah URL akhir yang sudah dirangkai, `kind` adalah `avatars` / `develops` / `recovery`, `path` relatif terhadap `/assets/<kind>/`, `context` berisi `base` (awalan eksternal, string kosong = relatif situs). Kembalikan non-null untuk mengganti URL akhir
- Titik pemicu:
  - `src/Assets.php`（filter）

### bot.action

- Tipe: filter
- Parameter: actions
- Waktu: setelah daftar aksi BotKey situs ini selesai disusun; plugin dapat mendaftarkan, mengganti, atau menghapus aksi
- Titik pemicu:
  - `src/BotActions.php`（filter）

### bot.action.approval

- Tipe: filter
- Parameter: needs, action, key, input
- Waktu: sebelum memutuskan apakah suatu aksi perlu melewati persetujuan; mengembalikan true memaksa persetujuan, false langsung dieksekusi (aksi destructive juga langsung dieksekusi)
- Titik pemicu:
  - `src/BotActions.php`（filter，2 tempat）

### bot.approval.decide

- Tipe: run
- Parameter: approval, approved
- Waktu: setelah pengguna menyetujui atau menolak sebuah persetujuan BotKey
- Titik pemicu:
  - `src/BotApprovals.php`（run）

### bot.approval.ttl

- Tipe: filter
- Parameter: seconds, key, scope, action
- Waktu: saat membuat peristiwa persetujuan; sesuaikan masa berlaku, inti membatasinya pada 60–3600 detik
- Titik pemicu:
  - `src/BotApprovals.php`（filter）

### bot.clients

- Tipe: filter
- Parameter: clients
- Waktu: saat membaca pemetaan "klien OAuth → platform yang dapat menerbitkan"; plugin dapat menambahkan kliennya sendiri tanpa mengubah konfigurasi situs
- Titik pemicu:
  - `src/BotScopes.php`（filter）

### bot.event

- Tipe: run
- Parameter: event
- Waktu: setelah peristiwa BotKey ditulis; `event` adalah array mentah (tidak berisi kunci asli)
- Titik pemicu:
  - `src/BotEvents.php`（run）

### bot.key.create

- Tipe: filter
- Parameter: plan, user, clientId
- Waktu: sebelum membuat BotKey; `plan` berisi name / platforms / expires_at / full_access, plugin dapat memperketat atau menolak dengan melempar exception, setelah diubah tetap akan divalidasi ulang oleh inti
- Titik pemicu:
  - `src/BotKeys.php`（filter）

### bot.key.created

- Tipe: run
- Parameter: key, user
- Waktu: setelah BotKey ditulis ke basis data; `key` adalah baris basis data (tidak berisi kunci asli), plugin dapat melakukan notifikasi atau sinkronisasi pada langkah ini
- Titik pemicu:
  - `src/BotKeys.php`（run）

### bot.key.deleted

- Tipe: run
- Parameter: key, userId
- Waktu: setelah BotKey yang dicabut / kedaluwarsa dihapus; log aktivitas dan catatan persetujuan tetap dipertahankan
- Titik pemicu:
  - `src/BotKeys.php`（run）

### bot.key.revoked

- Tipe: run
- Parameter: key
- Waktu: setelah BotKey dicabut
- Titik pemicu:
  - `src/BotKeys.php`（run）

### bot.key.updated

- Tipe: run
- Parameter: key, before, userId
- Waktu: setelah nama / platform / izin BotKey diubah; `before` adalah publicRow sebelum diubah
- Titik pemicu:
  - `src/BotKeys.php`（run）

### bot.resource.allowed

- Tipe: filter
- Parameter: allowed, key, resource, audience
- Waktu: saat memvalidasi apakah kunci dapat mengoperasikan suatu sumber daya; jenis sumber daya selain sites (proyek / repositori / kanal) menggunakan ekstensi ini
- Titik pemicu:
  - `src/BotScopes.php`（filter）

### bot.resources

- Tipe: filter
- Parameter: items, audience, user, meta
- Waktu: saat halaman penerbitan menyusun daftar sumber daya suatu platform; jika mengembalikan array (boleh kosong) maka plugin yang menangani, hanya jika mengembalikan null barulah provider dari konfigurasi situs digunakan
- Titik pemicu:
  - `src/BotScopes.php`（filter）

### bot.scopes

- Tipe: filter
- Parameter: audiences
- Waktu: setelah katalog audience / scope BotKey selesai disusun; plugin dapat menambahkan scope situs ekosistem, atau mengubah label / risk
- Titik pemicu:
  - `src/BotScopes.php`（filter）

### bot.verify

- Tipe: filter
- Parameter: result, key, client
- Waktu: setelah respons verifikasi BotKey oleh situs sumber daya selesai disusun, sebelum dikembalikan; plugin dapat mengubah keputusan (rentang IP, tingkat risiko)
- Titik pemicu:
  - `controllers/BotApiController.php`（filter）

### brand.data

- Tipe: filter
- Parameter: data
- Waktu: Setelah `Brand::all()` pertama kali memuat `config/brand.php`; `data` adalah array konfigurasi merek lengkap, mengembalikan array menggantikannya; hanya disaring sekali lalu di-cache
- Titik pemicu:
  - `src/Brand.php`（filter）

### error.page

- Tipe: filter
- Parameter: html, code, message, id
- Waktu: Setelah halaman kesalahan mandiri menghasilkan HTML dan sebelum ditampilkan (`ErrorPage::show()` / pengecualian tak tertangani / kesalahan fatal); `id` hanya ada pada 5xx non-debug. Mengembalikan string mengganti seluruh HTML halaman
- Titik pemicu:
  - `src/ErrorPage.php`（filter）

### gate.check

- Tipe: filter
- Parameter: allowed, ability, userId, context
- Waktu: setelah `Gate::userCan()` selesai menghitung keputusan grup; plugin dapat mengubah keputusan (berdasarkan rentang IP, berdasarkan sakelar situs), mengembalikan nilai boolean untuk menimpa hasil
- Titik pemicu:
  - `src/Gate.php`（filter）

### gate.groups

- Tipe: filter
- Parameter: groups, userId
- Waktu: Setelah `Gate::userGroups()` membaca grup dari basis data dan sebelum menilai izin; `groups` adalah daftar nama grup (untuk anonim hanya `*`), plugin dapat menambah/menghapus grup berdasarkan sumber eksternal (pemetaan SSO perusahaan, identitas rentang IP, dll.), mengembalikan array menggantikannya; nama grup tidak valid diabaikan
- Titik pemicu:
  - `src/Gate.php`（filter）

### http.headers

- Tipe: filter
- Parameter: headers, kind
- Waktu: sebelum respons dikeluarkan; `kind` adalah `view` / `json` / `redirect`. Kembalikan array `nama => nilai`, jika nilai berupa array lagi maka beberapa header bernama sama dikirim. Hanya menambah header, tidak mengubah kode status
- Titik pemicu:
  - `src/Response.php`（filter）

### login.methods

- Tipe: filter
- Parameter: methods
- Waktu: saat halaman masuk menyusun cara masuk; plugin mengembalikan entri untuk mendaftarkan cara masuknya sendiri (id / label teks jadi / url pintu masuk / logo opsional / by nama tampilan plugin), halaman masuk merendernya sebagai opsi terpisah yang dapat dijadikan cara bawaan
- Titik pemicu:
  - `src/LoginMethods.php`（filter）

### nomencode.cache.key

- Tipe: filter
- Parameter: key, text, context
- Waktu: sebelum NomenCode diurai; kembalikan kunci cache kustom, secara bawaan dibuat dari tabel direktif dan hash teks
- Titik pemicu:
  - `src/NomenCode.php`（filter）

### nomencode.cache.ttl

- Tipe: filter
- Parameter: ttl, context
- Waktu: sebelum NomenCode diurai; kembalikan detik cache, 0 berarti tidak cache kali ini. `context` adalah konteks yang dikirim pemanggil
- Titik pemicu:
  - `src/NomenCode.php`（filter）

### nomencode.directives

- Tipe: filter
- Parameter: directives
- Waktu: saat tabel direktif NomenCode disusun; kembalikan `name => ['bare' => bool, 'strip' => bool]` atau daftar name, hanya direktif yang terdaftar yang akan diurai
- Titik pemicu:
  - `src/NomenCode.php`（filter）

### nomencode.functions

- Tipe: filter
- Parameter: functions
- Waktu: saat tabel fungsi NomenCode disusun; kembalikan `name => callable`, plugin dapat menambahkan fungsi bawaan `{name:arg|arg}`
- Titik pemicu:
  - `src/NomenCode.php`（filter）

### nomencode.link

- Tipe: filter
- Parameter: url, target, context
- Waktu: saat tautan internal bawaan `{link:目标}` diurai; kembalikan string URL, mengembalikan null berarti tidak terurai (dirender sebagai tautan merah)
- Titik pemicu:
  - `src/NomenCode.php`（filter）

### nomencode.link.cache.key

- Tipe: filter
- Parameter: key, target, context
- Waktu: kunci cache penguraian tautan internal; jika konteks memengaruhi hasil penguraian, tambahkan ke dalam kunci
- Titik pemicu:
  - `src/NomenCode.php`（filter）

### nomencode.link.cache.ttl

- Tipe: filter
- Parameter: ttl, target, context
- Waktu: cache penguraian tautan internal; kembalikan detik, 0 berarti tidak cache kali ini
- Titik pemicu:
  - `src/NomenCode.php`（filter）

### nomencode.parse

- Tipe: filter
- Parameter: parsed, context
- Waktu: setelah NomenCode selesai diurai atau cache terkena; kembalikan struktur `text` / `directives`, hasil dapat ditulis ulang
- Titik pemicu:
  - `src/NomenCode.php`（filter）

### nomencode.render

- Tipe: filter
- Parameter: html, context
- Waktu: setelah NomenCode dirender menjadi HTML, sebelum dikembalikan; seluruh hasil dapat diubah
- Titik pemicu:
  - `src/NomenCode.php`（filter）

### nomencode.render.cache.key

- Tipe: filter
- Parameter: key, text, context
- Waktu: kunci cache perenderan NomenCode; jika konteks memengaruhi keluaran, tambahkan ke dalam kunci
- Titik pemicu:
  - `src/NomenCode.php`（filter）

### nomencode.render.cache.ttl

- Tipe: filter
- Parameter: ttl, context
- Waktu: cache perenderan NomenCode; kembalikan detik, 0 berarti tidak cache kali ini
- Titik pemicu:
  - `src/NomenCode.php`（filter）

### nomencode.tags

- Tipe: filter
- Parameter: tags
- Waktu: saat tabel tag NomenCode disusun; kembalikan `name => callable`, plugin dapat menambahkan tag bawaan `{name}...{/name}`
- Titik pemicu:
  - `src/NomenCode.php`（filter）

### nomencode.template

- Tipe: filter
- Parameter: template, name, context
- Waktu: saat memperluas `{{名称|参数}}` ambil teks templat; parameternya adalah nama templat dan konteks, kembalikan string sebagai sumber teks, mengembalikan null berarti templat tidak ada (teks asli dipertahankan)
- Titik pemicu:
  - `src/NomenCode/Templates.php`（filter）

### nomencode.template.signature

- Tipe: filter
- Parameter: signature
- Waktu: setelah teks templat berubah, buat cache penguraian / perenderan lama tidak berlaku; kembalikan string yang mewakili versi templat saat ini
- Titik pemicu:
  - `src/NomenCode.php`（filter）

### pages.admin.editor.extras

- Tipe: filter
- Parameter: html, page
- Waktu: di bawah editor Markdown di panel admin plugin Pages, nilai kembalian dikeluarkan apa adanya, digunakan untuk menambahkan fragmen formulir ekstra ke editor
- Catatan: ini hook milik plugin Pages sendiri, inti tidak memicunya; jika Pages tidak diaktifkan, hook ini tidak ada.
- Titik pemicu: dipicu di sisi plugin Pages, kode sumbernya ada di repositorinya sendiri

### pages.content.before_save

- Tipe: filter
- Parameter: data, existing, isNew
- Waktu: sebelum plugin Pages menulis ke basis data, field dapat diubah
- Titik pemicu: dipicu di sisi plugin Pages, kode sumbernya ada di repositorinya sendiri

### pages.content.deleted

- Tipe: run
- Parameter: pageId, page, userId
- Waktu: sebelum plugin Pages menghapus
- Titik pemicu: dipicu di sisi plugin Pages, kode sumbernya ada di repositorinya sendiri

### pages.content.saved

- Tipe: run
- Parameter: pageId, data, isNew, userId
- Waktu: setelah plugin Pages menyimpan
- Titik pemicu: dipicu di sisi plugin Pages, kode sumbernya ada di repositorinya sendiri

### permissions.changed

- Tipe: run
- Parameter: event, context
- Waktu: Setelah perubahan aturan izin / penerapan peran / grup khusus / keanggotaan grup pengguna tersimpan ke basis data; `event` adalah `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`, `context` membawa field terkait group, ability, allowed, label, user_id, actor_id, dll.; plugin dapat membersihkan cache atau menyinkronkan sistem eksternal berdasarkan ini
- Titik pemicu:
  - `src/Permissions.php`（run，8 titik）

### plugin.disabled

- Tipe: run
- Parameter: slug, manifest
- Waktu: setelah plugin dinonaktifkan dan daftar enabled ditulis kembali; data dan pengaturan masih ada
- Titik pemicu:
  - `src/PluginLifecycle.php`（run）

### plugin.enabled

- Tipe: run
- Parameter: slug, manifest, firstTime
- Waktu: setelah plugin diaktifkan dan daftar enabled ditulis kembali; `firstTime` menunjukkan apakah ini pemasangan pertama
- Titik pemicu:
  - `src/PluginLifecycle.php`（run）

### plugin.installed

- Tipe: run
- Parameter: slug, manifest
- Waktu: setelah plugin diaktifkan pertama kali dan panggilan balik install selesai (`plugins enable`; bukan setiap permintaan)
- Titik pemicu:
  - `src/PluginLifecycle.php`（run）

### plugin.settings.saved

- Tipe: run
- Parameter: slug, changed, before
- Waktu: setelah pengaturan plugin berhasil ditulis; `changed` hanya berisi kunci yang benar-benar berubah, `before` adalah nilai lengkap sebelum disimpan
- Titik pemicu:
  - `src/PluginSettings.php`（run）

### plugin.uninstalled

- Tipe: run
- Parameter: slug, purge
- Waktu: setelah plugin dicabut; `purge` bernilai true berarti berkas konfigurasi situs ini telah dihapus
- Titik pemicu:
  - `src/PluginLifecycle.php`（run）

### plugin.upgraded

- Tipe: run
- Parameter: slug, from, to, manifest
- Waktu: setelah nomor versi plugin berubah serta migrasi dan panggilan balik upgrade selesai (`plugins upgrade`)
- Titik pemicu:
  - `src/PluginLifecycle.php`（run）

### recovery.review.pre

- Tipe: filter
- Parameter: screen, context
- Waktu: sebelum tindakan dieksekusi saat admin meninjau tiket pemulihan (setujui / tolak / kirim ulang tautan); `context` berisi action (`approve` / `reject` / `resend`), request, user, admin_id, admin_username, note, ip, user_agent
- Titik pemicu:
  - `controllers/AdminController.php`（filter）

### recovery.submit.pre

- Tipe: filter
- Parameter: screen, context
- Waktu: sebelum pengajuan pemulihan ditulis ke basis data dan notifikasi dikirim; `context` berisi user_id, username, account_email, contact_email, description, birth_match / gender_match, attachments, ip, user_agent. Block akan kembali ke halaman pengajuan dan mempertahankan konten yang sudah diisi
- Titik pemicu:
  - `controllers/RecoveryController.php`（filter）

### response.html

- Tipe: filter
- Parameter: html, layout
- Waktu: setelah tata letak halaman dirender dan `Url::filterHtml`, sebelum dikeluarkan; cocok untuk menyuntikkan skrip analitik, mengubah tautan seluruh situs, dan pemrosesan satu halaman penuh lainnya
- Titik pemicu:
  - `src/Response.php`（filter）

### response.json

- Tipe: filter
- Parameter: data, status, context
- Waktu: Sebelum `Response::json()` mengodekan dan mengeluarkan; semua endpoint JSON yang lewat Response (termasuk /api/app/*, endpoint admin, respons unggahan, kode verifikasi) melewati sini. `context` adalah method / path / ajax; mengembalikan non-null mengganti data respons, kode status tidak diubah di sini
- Titik pemicu:
  - `src/Response.php`（filter）

### response.minify

- Tipe: filter
- Parameter: enabled, layout
- Waktu: sebelum HTML halaman dikeluarkan; mengembalikan false melewati pemampatan spasi dan indentasi di antara tag, konten di dalam `pre` / `textarea` / `script` / `style` tidak terpengaruh
- Titik pemicu:
  - `src/Response.php`（filter）

### response.redirect

- Tipe: filter
- Parameter: url, status, context
- Waktu: Sebelum `Response::redirect()` mengirim header Location; `url` sudah melewati `Url::to()`, `context` adalah method / path / ajax. Mengembalikan string tidak kosong menggantikan alamat pengalihan akhir
- Titik pemicu:
  - `src/Response.php`（filter）

### robots.txt

- Tipe: filter
- Parameter: body
- Waktu: sebelum `/robots.txt` dikeluarkan; kembalikan teks lengkap
- Titik pemicu:
  - `public/index.php`（filter）

### schedule.budget

- Tipe: filter
- Parameter: budget
- Waktu: saat `schedule run` dimulai; kembalikan jumlah detik yang boleh dipakai denyut ini, batas bawah 5 detik
- Titik pemicu:
  - `src/Schedule.php`（filter）

### schedule.enqueued

- Tipe: run
- Parameter: id, payload, dueAt, rowId
- Waktu: setelah `Schedule::soon()` menulis tugas ke tabel antrean; `rowId` adalah id baris antrean
- Titik pemicu:
  - `src/Schedule.php`（run）

### schedule.handlers

- Tipe: filter
- Parameter: handlers
- Waktu: sebelum menjalankan tugas antrean sekali jalan; kembalikan `id => callable(payload)`, hanya tugas yang terdaftar yang dapat dijadwalkan ke menit berikutnya dengan `Schedule::soon()`
- Titik pemicu:
  - `src/Schedule.php`（filter）

### schedule.run.after

- Tipe: run
- Parameter: lines
- Waktu: saat `schedule run` selesai; `lines` adalah baris log yang akan dicetak kali ini
- Titik pemicu:
  - `src/Schedule.php`（run）

### schedule.run.before

- Tipe: run
- Parameter: budget
- Waktu: sebelum `schedule run` dimulai dan tugas apa pun dieksekusi; `budget` adalah anggaran waktu kali ini
- Titik pemicu:
  - `src/Schedule.php`（run）

### schedule.task.after

- Tipe: run
- Parameter: id, source, status, error, seconds
- Waktu: setelah tugas biasa atau tugas antrean dieksekusi; `status` adalah `ok` / `skipped` / `error`
- Titik pemicu:
  - `src/Schedule.php`（run，2 tempat）

### schedule.task.before

- Tipe: run
- Parameter: id, source, payload
- Waktu: sebelum tugas biasa atau tugas antrean dieksekusi; `source` adalah `task` / `queue`, mengembalikan false melewati tugas ini
- Titik pemicu:
  - `src/Schedule.php`（run，2 tempat）

### schedule.tasks

- Tipe: filter
- Parameter: tasks
- Waktu: saat daftar tugas terjadwal disusun (`schedule run`, halaman pengaturan admin); kembalikan entri untuk mendaftarkan tugas plugin sendiri, id menggunakan `slug.name`, interval ditulis `every` (detik) atau `daily_at` (HH:MM), `run` adalah panggilan balik
- Titik pemicu:
  - `src/Schedule.php`（filter）

### site.settings.get

- Tipe: filter
- Parameter: value, key, default
- Waktu: Saat `Settings::get()` membaca satu pengaturan situs; `value` adalah nilai basis data atau nilai bawaan, `key` adalah nama pengaturan, `default` adalah nilai bawaan yang diteruskan; mengembalikan non-null mengganti hasilnya
- Titik pemicu:
  - `src/Settings.php`（filter）

### sitemap.xml

- Tipe: filter
- Parameter: xml
- Waktu: sebelum `/sitemap.xml` dikeluarkan; kembalikan XML lengkap
- Titik pemicu:
  - `public/index.php`（filter）

### sudo.commands

- Tipe: filter
- Parameter: commands, actorId
- Waktu: saat tabel perintah terminal sudo disusun (terminal admin, `php bin/nomen sudo`); kembalikan "nama perintah => entri tabel" untuk menambahkan perintah sendiri, `run` entri adalah `(Commander $shell, array $args, array $flags)`, `actorId` adalah akun saat ini
- Titik pemicu:
  - `src/Sudo/Commands.php`（filter）

### update.completed

- Tipe: run
- Parameter: from, to, info
- Waktu: permintaan situs normal pertama setelah pembaruan otomatis berhasil (plugin telah dimulai dengan kode baru); tidak terpicu di dalam proses pembaruan, hanya terpicu sekali untuk satu pembaruan
- Titik pemicu:
  - `src/AutoUpdate.php`（run）

### update.preflight

- Tipe: filter
- Parameter: reason, offer, current
- Waktu: setelah paket pembaruan otomatis diunduh dan divalidasi, sebelum menimpa berkas; mengembalikan string tidak kosong akan menghentikan pembaruan ini (saat ini plugin masih pada kode lama, berkas dan basis data keduanya utuh, menghentikan aman)
- Titik pemicu:
  - `src/AutoUpdate.php`（filter）

### upload.allowed_mimes

- Tipe: filter
- Parameter: mimes, kind, context
- Waktu: Sebelum unggahan memeriksa MIME sebenarnya (avatar kind=avatars, ikon aplikasi / login kind=develops, lampiran pemulihan kind=recovery); kembalikan array MIME yang diizinkan, array kosong atau bukan array ditangani sebagai bawaan
- Titik pemicu:
  - `src/IconUpload.php`（filter）
  - `controllers/DashboardController.php`（filter）
  - `controllers/RecoveryController.php`（filter）

### upload.max_bytes

- Tipe: filter
- Parameter: bytes, kind, context
- Waktu: Sebelum pemeriksaan batas ukuran berkas unggahan; `bytes` adalah batas bawaan / konfigurasi (avatar dan ikon 2MB, lampiran pemulihan membaca `config/recovery.php`), kembalikan bilangan bulat positif untuk menimpa; 0 atau bukan angka ditangani sebagai bawaan
- Titik pemicu:
  - `src/IconUpload.php`（filter）
  - `controllers/DashboardController.php`（filter）
  - `controllers/RecoveryController.php`（filter）

### view.data

- Tipe: filter
- Parameter: data, template, layout
- Waktu: Sebelum `Response::view()` merender templat; `data` adalah array variabel templat dan bisa ditambah, dihapus, atau diubah; jika nilai kembalian bukan array, dirender dengan data asli
- Titik pemicu:
  - `src/Response.php`（filter）
