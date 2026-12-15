# Cangkuk: API Kandungan dan Laman

> Halaman ini dijana oleh `code-scripts/docgen.php`; jana semula selepas mengubah kod. Suntingan manual akan ditimpa.
>
> Sumber: `docs-internal/docmeta/hooks.json` dan titik panggilan `Hooks::filter` / `Hooks::emit` dalam kod

## Cangkuk dalam kumpulan ini

| Cangkuk | Jenis | Parameter | Masa |
|---|---|---|---|
| `activity.levels` | filter | levels | Sebelum log aktiviti ditulis / dipaparkan; pemalam menambah warna sendiri dengan 「nama tindakan => white\|blue\|amber\|red」 |
| `api.request` | filter | params | Selepas parameter `/nomen-api` (`$_GET` + `$_POST`) digabung dan ditapis mengikut jenis, sebelum pengesahan format / action; parameter boleh diubah atau dihalakan mengikut action |
| `api.response` | filter | data | Sebelum respons normal `/nomen-api` dikodkan sebagai JSON; respons ralat (`api.error`) tidak melalui sini |
| `api.siteinfo` | filter | info, siprops, params | Selepas siteinfo `/nomen-api` selesai dipasang |
| `app.shell.props` | filter | props, userId, page | Selepas cangkerang SPA kawasan aplikasi menyusun props lengkap (viewer / brand / footerHtml / csrf / locales / page); `/api/app/*` dan paparan pertama berkongsi yang sama, `page` ialah tatasusunan page / data halaman semasa. Memulangkan bukan null menggantikan keseluruhan props |
| `asset.base_url` | filter | base, kind, config | apabila `Assets::url()` menentukan asas bagi sesuatu jenis aset; `base` ialah awalan yang dikira daripada `config/assets.php` dan `asset.kinds` (rentetan kosong = laluan relatif laman), `config` ialah tatasusunan konfigurasi yang dimuatkan. Kembalikan non-null untuk menimpa asas |
| `asset.deleted` | run | kind, file, context | selepas fail lama tempatan benar-benar dipadam; buat masa ini dicetuskan semasa menukar avatar, `context` mengandungi user_id |
| `asset.kinds` | filter | kinds | semasa membaca jadual jenis aset muat naik; `kinds` memetakan jenis => awalan lalai laman (lalai avatars / develops / recovery); pemalam boleh menambah jenis atau menukar awalan |
| `asset.stored` | run | kind, file, context | selepas fail muat naik ditulis; `file` adalah relatif kepada `/assets/<kind>/` (lampiran pemulihan menggunakan `id permintaan/nama fail`), `context` membawa maklumat sumber (avatar ada user_id / previous; lampiran ada request_id / name) |
| `asset.url` | filter | url, kind, path, context | semasa URL aset muat naik dijana (avatar, ikon aplikasi / log masuk, lampiran pemulihan akaun); `url` ialah URL akhir yang telah dipasang, `kind` ialah `avatars` / `develops` / `recovery`, `path` adalah relatif kepada `/assets/<kind>/`, `context` mengandungi `base` (awalan luaran, rentetan kosong = relatif laman). Kembalikan non-null untuk menggantikan URL akhir |
| `bot.action` | filter | actions | Selepas senarai tindakan BotKey laman ini selesai dipasang; pemalam boleh mendaftar, menggantikan atau membuang tindakan |
| `bot.action.approval` | filter | needs, action, key, input | Sebelum memutuskan sama ada sesuatu tindakan perlu melalui kelulusan; memulangkan true memaksa kelulusan, false melaksanakannya terus (tindakan destructive juga dilaksanakan terus) |
| `bot.approval.decide` | run | approval, approved | Selepas pengguna meluluskan atau menolak satu kelulusan BotKey |
| `bot.approval.ttl` | filter | seconds, key, scope, action | Apabila menjana peristiwa kelulusan; laraskan tempoh sah, terhad kepada 60–3600 saat oleh teras |
| `bot.clients` | filter | clients | Apabila membaca pemetaan 「klien OAuth → platform yang boleh dikeluarkan」; pemalam boleh menambah klien sendiri tanpa mengubah konfigurasi laman |
| `bot.event` | run | event | Selepas peristiwa BotKey ditulis; `event` ialah tatasusunan asal (tidak termasuk kunci asal) |
| `bot.key.create` | filter | plan, user, clientId | Sebelum mencipta BotKey; `plan` mengandungi name / platforms / expires_at / full_access, pemalam boleh mengetatkan atau menolak dengan membaling pengecualian; selepas diubah, teras akan mengesahkan semula |
| `bot.key.created` | run | key, user | Selepas BotKey ditulis ke pangkalan data; `key` ialah baris pangkalan data (tidak termasuk kunci asal); pemalam boleh membuat pemberitahuan atau penyegerakan pada langkah ini |
| `bot.key.deleted` | run | key, userId | Selepas BotKey yang telah ditarik balik / tamat tempoh dipadam; log aktiviti dan rekod kelulusan masih dikekalkan |
| `bot.key.revoked` | run | key | Selepas BotKey ditarik balik |
| `bot.key.updated` | run | key, before, userId | Selepas nama / platform / kebenaran BotKey diubah; `before` ialah publicRow sebelum perubahan |
| `bot.resource.allowed` | filter | allowed, key, resource, audience | Apabila mengesahkan sama ada kunci boleh mengendalikan sesuatu sumber; jenis sumber selain sites (projek / repositori / saluran) menggunakan sambungan ini |
| `bot.resources` | filter | items, audience, user, meta | Apabila halaman pengeluaran memasang senarai sumber sesuatu platform; memulangkan tatasusunan (boleh kosong) bermakna pemalam mengambil alih, hanya null akan menggunakan provider konfigurasi laman |
| `bot.scopes` | filter | audiences | Selepas direktori audience / scope BotKey selesai dipasang; pemalam boleh menambah scope laman ekosistem atau mengubah label / risk |
| `bot.verify` | filter | result, key, client | Selepas respons pengesahan BotKey oleh laman sumber selesai dipasang, sebelum dipulangkan; pemalam boleh mengubah keputusan (julat IP, tahap risiko) |
| `brand.data` | filter | data | Selepas `Brand::all()` pertama kali memuatkan `config/brand.php`; `data` ialah tatasusunan konfigurasi jenama lengkap, memulangkan tatasusunan menggantikannya; hanya ditapis sekali dan di-cache |
| `error.page` | filter | html, code, message, id | Selepas halaman ralat berasingan menghasilkan HTML dan sebelum output (`ErrorPage::show()` / pengecualian tidak tertangani / ralat maut); `id` hanya wujud untuk 5xx bukan mod nyahpepijat. Memulangkan rentetan menggantikan keseluruhan HTML halaman |
| `gate.check` | filter | allowed, ability, userId, context | Selepas `Gate::userCan()` selesai mengira penentuan kumpulan; pemalam boleh mengubah keputusan (ikut julat IP, ikut suis laman) dan memulangkan nilai boolean untuk menimpa hasil |
| `gate.groups` | filter | groups, userId | Selepas `Gate::userGroups()` membaca kumpulan pangkalan data dan sebelum menilai kebenaran; `groups` ialah senarai nama kumpulan (anonim hanya `*`), pemalam boleh menambah/membuang kumpulan mengikut sumber luaran (pemetaan SSO perusahaan, identiti julat IP, dsb.), memulangkan tatasusunan menggantikannya; nama kumpulan tidak sah diabaikan |
| `http.headers` | filter | headers, kind | Sebelum respons dihantar keluar; `kind` ialah `view` / `json` / `redirect`. Pulangkan tatasusunan `名称 => 值`; jika nilai juga tatasusunan, beberapa pengepala dengan nama sama akan dihantar. Hanya tambah pengepala, jangan ubah kod status |
| `login.methods` | filter | methods | Apabila halaman log masuk memasang kaedah log masuk; pemalam memulangkan entri untuk mendaftar kaedah sendiri (id / label teks siap / url pintu masuk / logo pilihan / by nama paparan pemalam); halaman log masuk merender sebagai pilihan berasingan yang boleh ditetapkan sebagai kaedah lalai |
| `nomencode.cache.key` | filter | key, text, context | Sebelum NomenCode diparse; pulangkan kunci cache tersuai, dijana secara lalai daripada jadual arahan dan hash teks |
| `nomencode.cache.ttl` | filter | ttl, context | Sebelum NomenCode diparse; pulangkan bilangan saat untuk cache, 0 bermaksud jangan cache kali ini. `context` ialah konteks yang dihantar oleh pemanggil |
| `nomencode.directives` | filter | directives | Apabila jadual arahan NomenCode dipasang; pulangkan `name => ['bare' => bool, 'strip' => bool]` atau senarai name; hanya arahan yang didaftarkan akan diparse |
| `nomencode.functions` | filter | functions | Apabila jadual fungsi NomenCode dipasang; pulangkan `name => callable`; pemalam boleh menambah fungsi asli `{name:arg\|arg}` |
| `nomencode.link` | filter | url, target, context | Apabila pautan dalaman asli `{link:目标}` diparse; pulangkan rentetan URL; memulangkan null bermaksud tidak dijumpai (dirender sebagai pautan merah) |
| `nomencode.link.cache.key` | filter | key, target, context | Kunci cache parse pautan dalaman; tambahkan konteks ke dalam kunci apabila ia mempengaruhi hasil parse |
| `nomencode.link.cache.ttl` | filter | ttl, target, context | Cache parse pautan dalaman; pulangkan bilangan saat, 0 bermaksud jangan cache kali ini |
| `nomencode.parse` | filter | parsed, context | Selepas parse NomenCode selesai atau cache terkena; pulangkan struktur `text` / `directives`, hasil boleh ditulis semula |
| `nomencode.render` | filter | html, context | Selepas NomenCode dirender menjadi HTML, sebelum dipulangkan; keseluruhan hasil boleh diubah |
| `nomencode.render.cache.key` | filter | key, text, context | Kunci cache render NomenCode; tambahkan konteks ke dalam kunci apabila ia mempengaruhi output |
| `nomencode.render.cache.ttl` | filter | ttl, context | Cache render NomenCode; pulangkan bilangan saat, 0 bermaksud jangan cache kali ini |
| `nomencode.tags` | filter | tags | Apabila jadual tag NomenCode dipasang; pulangkan `name => callable`; pemalam boleh menambah tag asli `{name}...{/name}` |
| `nomencode.template` | filter | template, name, context | Apabila mengembangkan `{{名称\|参数}}`, ambil teks templat; parameter ialah nama templat dan konteks; pulangkan rentetan sebagai sumber teks, memulangkan null bermaksud tiada templat sedemikian (teks asal dikekalkan) |
| `nomencode.template.signature` | filter | signature | Selepas teks templat berubah, invalidkan cache parse / render lama; pulangkan rentetan yang mewakili versi templat semasa |
| `pages.admin.editor.extras` | filter | html, page | Di bawah editor Markdown dalam panel pentadbir pemalam Pages; nilai pulangan dihantar keluar sebagaimana adanya untuk menambah serpihan borang tambahan pada editor |
| `pages.content.before_save` | filter | data, existing, isNew | Sebelum pemalam Pages menulis ke pangkalan data; medan boleh diubah |
| `pages.content.deleted` | run | pageId, page, userId | Sebelum pemalam Pages memadam |
| `pages.content.saved` | run | pageId, data, isNew, userId | Selepas pemalam Pages menyimpan |
| `permissions.changed` | run | event, context | Selepas perubahan peraturan kebenaran / penggunaan peranan / kumpulan tersuai / keahlian kumpulan pengguna disimpan ke pangkalan data; `event` ialah `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`, `context` membawa medan berkaitan group, ability, allowed, label, user_id, actor_id dsb.; pemalam boleh membersihkan cache atau menyegerakkan sistem luaran berdasarkannya |
| `plugin.disabled` | run | slug, manifest | Selepas pemalam dinyahaktifkan dan senarai enabled ditulis semula; data dan tetapan masih kekal |
| `plugin.enabled` | run | slug, manifest, firstTime | Selepas pemalam diaktifkan dan senarai enabled ditulis semula; `firstTime` menunjukkan sama ada pemasangan pertama |
| `plugin.installed` | run | slug, manifest | Selepas pemalam diaktifkan buat kali pertama dan panggil balik install selesai (`plugins enable`; bukan setiap permintaan) |
| `plugin.settings.saved` | run | slug, changed, before | Selepas tetapan pemalam berjaya ditulis; `changed` hanya mengandungi kunci yang benar-benar berubah, `before` ialah nilai penuh sebelum disimpan |
| `plugin.uninstalled` | run | slug, purge | Selepas pemalam dinyahpasang; `purge` bernilai true bermaksud fail konfigurasi laman ini telah dipadam |
| `plugin.upgraded` | run | slug, from, to, manifest | Selepas nombor versi pemalam berubah dan migrasi serta panggil balik upgrade selesai (`plugins upgrade`) |
| `recovery.review.pre` | filter | screen, context | Apabila pentadbir menyemak tiket pemulihan (lulus / tolak / hantar semula pautan), sebelum tindakan dilaksanakan; `context` mengandungi action (`approve` / `reject` / `resend`), request, user, admin_id, admin_username, note, ip, user_agent |
| `recovery.submit.pre` | filter | screen, context | Sebelum rayuan pemulihan ditulis ke pangkalan data dan pemberitahuan dihantar; `context` mengandungi user_id, username, account_email, contact_email, description, birth_match / gender_match, attachments, ip, user_agent. block akan kembali ke halaman rayuan dan mengekalkan kandungan yang telah diisi |
| `response.html` | filter | html, layout | Selepas layout halaman dirender, selepas `Url::filterHtml`, sebelum output; sesuai untuk pemprosesan seluruh halaman seperti menyuntik skrip analitik atau mengubah pautan seluruh laman |
| `response.json` | filter | data, status, context | Sebelum `Response::json()` mengekod dan mengeluarkan; semua endpoint JSON yang melalui Response (termasuk /api/app/*, endpoint pentadbir, respons muat naik, kod pengesahan) akan melalui sini. `context` ialah method / path / ajax; memulangkan bukan null menggantikan data respons, kod status tidak diubah di sini |
| `response.minify` | filter | enabled, layout | Sebelum HTML halaman dihantar keluar; memulangkan false melangkau pemampatan ruang kosong dan inden antara tag; kandungan dalam `pre` / `textarea` / `script` / `style` tidak terjejas |
| `response.redirect` | filter | url, status, context | Sebelum `Response::redirect()` menghantar pengepala Location; `url` sudah melalui `Url::to()`, `context` ialah method / path / ajax. Memulangkan rentetan tidak kosong menggantikan alamat lencongan akhir |
| `robots.txt` | filter | body | Sebelum `/robots.txt` dihantar keluar; pulangkan teks penuh |
| `schedule.budget` | filter | budget | Apabila `schedule run` bermula; pulangkan bilangan saat yang dibenarkan untuk degupan jantung ini, had bawah 5 saat |
| `schedule.enqueued` | run | id, payload, dueAt, rowId | Selepas `Schedule::soon()` menulis tugas ke dalam jadual baris gilir; `rowId` ialah id baris gilir |
| `schedule.handlers` | filter | handlers | Sebelum melaksanakan tugas baris gilir sekali sahaja; pulangkan `id => callable(payload)`; hanya tugas yang didaftarkan boleh dijadualkan ke minit berikutnya dengan `Schedule::soon()` |
| `schedule.run.after` | run | lines | Apabila `schedule run` tamat; `lines` ialah baris log yang akan dicetak kali ini |
| `schedule.run.before` | run | budget | Apabila `schedule run` bermula, sebelum sebarang tugas dilaksanakan; `budget` ialah bajet masa kali ini |
| `schedule.task.after` | run | id, source, status, error, seconds | Selepas tugas biasa atau tugas baris gilir dilaksanakan; `status` ialah `ok` / `skipped` / `error` |
| `schedule.task.before` | run | id, source, payload | Sebelum tugas biasa atau tugas baris gilir dilaksanakan; `source` ialah `task` / `queue`; memulangkan false melangkau tugas ini |
| `schedule.tasks` | filter | tasks | Apabila senarai tugas berjadual dipasang (`schedule run`, halaman tetapan pentadbir); pulangkan entri untuk mendaftar tugas pemalam sendiri; id menggunakan `slug.name`, selang ditulis sebagai `every` (saat) atau `daily_at` (HH:MM), `run` ialah panggil balik |
| `site.settings.get` | filter | value, key, default | Apabila `Settings::get()` membaca satu tetapan tapak; `value` ialah nilai pangkalan data atau nilai lalai, `key` ialah nama tetapan, `default` ialah nilai lalai yang dihantar; memulangkan bukan null menggantikan hasilnya |
| `sitemap.xml` | filter | xml | Sebelum `/sitemap.xml` dihantar keluar; pulangkan XML penuh |
| `sudo.commands` | filter | commands, actorId | Apabila jadual arahan terminal sudo dipasang (terminal pentadbir, `php bin/nomen sudo`); pulangkan 「nama arahan => entri jadual」 untuk menambah arahan sendiri; `run` entri jadual ialah `(Commander $shell, array $args, array $flags)`, `actorId` ialah akaun semasa |
| `update.completed` | run | from, to, info | Permintaan laman normal pertama selepas kemas kini automatik berjaya (pemalam telah dimulakan dengan kod baharu); tidak dicetuskan dalam proses kemas kini, hanya dicetuskan sekali bagi satu kemas kini |
| `update.preflight` | filter | reason, offer, current | Sebelum kemas kini automatik menimpa fail selepas memuat turun dan mengesahkan pakej; memulangkan rentetan tidak kosong menghentikan kemas kini ini (pada ketika ini pemalam masih kod lama, fail dan pangkalan data semuanya lengkap, menghentikan adalah selamat) |
| `upload.allowed_mimes` | filter | mimes, kind, context | Sebelum muat naik memeriksa MIME sebenar (avatar kind=avatars, ikon aplikasi / log masuk kind=develops, lampiran pemulihan kind=recovery); pulangkan tatasusunan MIME yang dibenarkan, tatasusunan kosong atau bukan tatasusunan dianggap sebagai lalai |
| `upload.max_bytes` | filter | bytes, kind, context | Sebelum semakan had saiz fail muat naik; `bytes` ialah had lalai / dikonfigurasi (avatar dan ikon 2MB, lampiran pemulihan membaca `config/recovery.php`), pulangkan nombor bulat positif untuk menindih; 0 atau bukan nombor dianggap sebagai lalai |
| `view.data` | filter | data, template, layout | Sebelum `Response::view()` memaparkan templat; `data` ialah tatasusunan pemboleh ubah templat dan boleh ditambah, dipadam, diubah; jika nilai pulangan bukan tatasusunan, ia dipaparkan dengan data asal |

## Titik cetusan

### activity.levels

- Jenis: filter
- Parameter: levels
- Masa: Sebelum log aktiviti ditulis / dipaparkan; pemalam menambah warna sendiri dengan 「nama tindakan => white|blue|amber|red」
- Titik cetusan:
  - `src/ActivityLog.php`(filter)

### api.request

- Jenis: filter
- Parameter: params
- Masa: Selepas parameter `/nomen-api` (`$_GET` + `$_POST`) digabung dan ditapis mengikut jenis, sebelum pengesahan format / action; parameter boleh diubah atau dihalakan mengikut action
- Titik cetusan:
  - `src/Api.php`(filter)

### api.response

- Jenis: filter
- Parameter: data
- Masa: Sebelum respons normal `/nomen-api` dikodkan sebagai JSON; respons ralat (`api.error`) tidak melalui sini
- Titik cetusan:
  - `src/Api.php`(filter)

### api.siteinfo

- Jenis: filter
- Parameter: info, siprops, params
- Masa: Selepas siteinfo `/nomen-api` selesai dipasang
- Titik cetusan:
  - `src/Api/Core.php`(filter)

### app.shell.props

- Jenis: filter
- Parameter: props, userId, page
- Masa: Selepas cangkerang SPA kawasan aplikasi menyusun props lengkap (viewer / brand / footerHtml / csrf / locales / page); `/api/app/*` dan paparan pertama berkongsi yang sama, `page` ialah tatasusunan page / data halaman semasa. Memulangkan bukan null menggantikan keseluruhan props
- Titik cetusan:
  - `src/AppData.php`(filter)

### asset.base_url

- Jenis: filter
- Parameter: base, kind, config
- Masa: apabila `Assets::url()` menentukan asas bagi sesuatu jenis aset; `base` ialah awalan yang dikira daripada `config/assets.php` dan `asset.kinds` (rentetan kosong = laluan relatif laman), `config` ialah tatasusunan konfigurasi yang dimuatkan. Kembalikan non-null untuk menimpa asas
- Titik cetusan:
  - `src/Assets.php`(filter)

### asset.deleted

- Jenis: run
- Parameter: kind, file, context
- Masa: selepas fail lama tempatan benar-benar dipadam; buat masa ini dicetuskan semasa menukar avatar, `context` mengandungi user_id
- Titik cetusan:
  - `src/Assets.php`(run)

### asset.kinds

- Jenis: filter
- Parameter: kinds
- Masa: semasa membaca jadual jenis aset muat naik; `kinds` memetakan jenis => awalan lalai laman (lalai avatars / develops / recovery); pemalam boleh menambah jenis atau menukar awalan
- Titik cetusan:
  - `src/Assets.php`(filter)

### asset.stored

- Jenis: run
- Parameter: kind, file, context
- Masa: selepas fail muat naik ditulis; `file` adalah relatif kepada `/assets/<kind>/` (lampiran pemulihan menggunakan `id permintaan/nama fail`), `context` membawa maklumat sumber (avatar ada user_id / previous; lampiran ada request_id / name)
- Titik cetusan:
  - `src/Assets.php`(run)

### asset.url

- Jenis: filter
- Parameter: url, kind, path, context
- Masa: semasa URL aset muat naik dijana (avatar, ikon aplikasi / log masuk, lampiran pemulihan akaun); `url` ialah URL akhir yang telah dipasang, `kind` ialah `avatars` / `develops` / `recovery`, `path` adalah relatif kepada `/assets/<kind>/`, `context` mengandungi `base` (awalan luaran, rentetan kosong = relatif laman). Kembalikan non-null untuk menggantikan URL akhir
- Titik cetusan:
  - `src/Assets.php`(filter)

### bot.action

- Jenis: filter
- Parameter: actions
- Masa: Selepas senarai tindakan BotKey laman ini selesai dipasang; pemalam boleh mendaftar, menggantikan atau membuang tindakan
- Titik cetusan:
  - `src/BotActions.php`(filter)

### bot.action.approval

- Jenis: filter
- Parameter: needs, action, key, input
- Masa: Sebelum memutuskan sama ada sesuatu tindakan perlu melalui kelulusan; memulangkan true memaksa kelulusan, false melaksanakannya terus (tindakan destructive juga dilaksanakan terus)
- Titik cetusan:
  - `src/BotActions.php`(filter, 2 tempat)

### bot.approval.decide

- Jenis: run
- Parameter: approval, approved
- Masa: Selepas pengguna meluluskan atau menolak satu kelulusan BotKey
- Titik cetusan:
  - `src/BotApprovals.php`(run)

### bot.approval.ttl

- Jenis: filter
- Parameter: seconds, key, scope, action
- Masa: Apabila menjana peristiwa kelulusan; laraskan tempoh sah, terhad kepada 60–3600 saat oleh teras
- Titik cetusan:
  - `src/BotApprovals.php`(filter)

### bot.clients

- Jenis: filter
- Parameter: clients
- Masa: Apabila membaca pemetaan 「klien OAuth → platform yang boleh dikeluarkan」; pemalam boleh menambah klien sendiri tanpa mengubah konfigurasi laman
- Titik cetusan:
  - `src/BotScopes.php`(filter)

### bot.event

- Jenis: run
- Parameter: event
- Masa: Selepas peristiwa BotKey ditulis; `event` ialah tatasusunan asal (tidak termasuk kunci asal)
- Titik cetusan:
  - `src/BotEvents.php`(run)

### bot.key.create

- Jenis: filter
- Parameter: plan, user, clientId
- Masa: Sebelum mencipta BotKey; `plan` mengandungi name / platforms / expires_at / full_access, pemalam boleh mengetatkan atau menolak dengan membaling pengecualian; selepas diubah, teras akan mengesahkan semula
- Titik cetusan:
  - `src/BotKeys.php`(filter)

### bot.key.created

- Jenis: run
- Parameter: key, user
- Masa: Selepas BotKey ditulis ke pangkalan data; `key` ialah baris pangkalan data (tidak termasuk kunci asal); pemalam boleh membuat pemberitahuan atau penyegerakan pada langkah ini
- Titik cetusan:
  - `src/BotKeys.php`(run)

### bot.key.deleted

- Jenis: run
- Parameter: key, userId
- Masa: Selepas BotKey yang telah ditarik balik / tamat tempoh dipadam; log aktiviti dan rekod kelulusan masih dikekalkan
- Titik cetusan:
  - `src/BotKeys.php`(run)

### bot.key.revoked

- Jenis: run
- Parameter: key
- Masa: Selepas BotKey ditarik balik
- Titik cetusan:
  - `src/BotKeys.php`(run)

### bot.key.updated

- Jenis: run
- Parameter: key, before, userId
- Masa: Selepas nama / platform / kebenaran BotKey diubah; `before` ialah publicRow sebelum perubahan
- Titik cetusan:
  - `src/BotKeys.php`(run)

### bot.resource.allowed

- Jenis: filter
- Parameter: allowed, key, resource, audience
- Masa: Apabila mengesahkan sama ada kunci boleh mengendalikan sesuatu sumber; jenis sumber selain sites (projek / repositori / saluran) menggunakan sambungan ini
- Titik cetusan:
  - `src/BotScopes.php`(filter)

### bot.resources

- Jenis: filter
- Parameter: items, audience, user, meta
- Masa: Apabila halaman pengeluaran memasang senarai sumber sesuatu platform; memulangkan tatasusunan (boleh kosong) bermakna pemalam mengambil alih, hanya null akan menggunakan provider konfigurasi laman
- Titik cetusan:
  - `src/BotScopes.php`(filter)

### bot.scopes

- Jenis: filter
- Parameter: audiences
- Masa: Selepas direktori audience / scope BotKey selesai dipasang; pemalam boleh menambah scope laman ekosistem atau mengubah label / risk
- Titik cetusan:
  - `src/BotScopes.php`(filter)

### bot.verify

- Jenis: filter
- Parameter: result, key, client
- Masa: Selepas respons pengesahan BotKey oleh laman sumber selesai dipasang, sebelum dipulangkan; pemalam boleh mengubah keputusan (julat IP, tahap risiko)
- Titik cetusan:
  - `controllers/BotApiController.php`(filter)

### brand.data

- Jenis: filter
- Parameter: data
- Masa: Selepas `Brand::all()` pertama kali memuatkan `config/brand.php`; `data` ialah tatasusunan konfigurasi jenama lengkap, memulangkan tatasusunan menggantikannya; hanya ditapis sekali dan di-cache
- Titik cetusan:
  - `src/Brand.php`(filter)

### error.page

- Jenis: filter
- Parameter: html, code, message, id
- Masa: Selepas halaman ralat berasingan menghasilkan HTML dan sebelum output (`ErrorPage::show()` / pengecualian tidak tertangani / ralat maut); `id` hanya wujud untuk 5xx bukan mod nyahpepijat. Memulangkan rentetan menggantikan keseluruhan HTML halaman
- Titik cetusan:
  - `src/ErrorPage.php`(filter)

### gate.check

- Jenis: filter
- Parameter: allowed, ability, userId, context
- Masa: Selepas `Gate::userCan()` selesai mengira penentuan kumpulan; pemalam boleh mengubah keputusan (ikut julat IP, ikut suis laman) dan memulangkan nilai boolean untuk menimpa hasil
- Titik cetusan:
  - `src/Gate.php`(filter)

### gate.groups

- Jenis: filter
- Parameter: groups, userId
- Masa: Selepas `Gate::userGroups()` membaca kumpulan pangkalan data dan sebelum menilai kebenaran; `groups` ialah senarai nama kumpulan (anonim hanya `*`), pemalam boleh menambah/membuang kumpulan mengikut sumber luaran (pemetaan SSO perusahaan, identiti julat IP, dsb.), memulangkan tatasusunan menggantikannya; nama kumpulan tidak sah diabaikan
- Titik cetusan:
  - `src/Gate.php`(filter)

### http.headers

- Jenis: filter
- Parameter: headers, kind
- Masa: Sebelum respons dihantar keluar; `kind` ialah `view` / `json` / `redirect`. Pulangkan tatasusunan `名称 => 值`; jika nilai juga tatasusunan, beberapa pengepala dengan nama sama akan dihantar. Hanya tambah pengepala, jangan ubah kod status
- Titik cetusan:
  - `src/Response.php`(filter)

### login.methods

- Jenis: filter
- Parameter: methods
- Masa: Apabila halaman log masuk memasang kaedah log masuk; pemalam memulangkan entri untuk mendaftar kaedah sendiri (id / label teks siap / url pintu masuk / logo pilihan / by nama paparan pemalam); halaman log masuk merender sebagai pilihan berasingan yang boleh ditetapkan sebagai kaedah lalai
- Titik cetusan:
  - `src/LoginMethods.php`(filter)

### nomencode.cache.key

- Jenis: filter
- Parameter: key, text, context
- Masa: Sebelum NomenCode diparse; pulangkan kunci cache tersuai, dijana secara lalai daripada jadual arahan dan hash teks
- Titik cetusan:
  - `src/NomenCode.php`(filter)

### nomencode.cache.ttl

- Jenis: filter
- Parameter: ttl, context
- Masa: Sebelum NomenCode diparse; pulangkan bilangan saat untuk cache, 0 bermaksud jangan cache kali ini. `context` ialah konteks yang dihantar oleh pemanggil
- Titik cetusan:
  - `src/NomenCode.php`(filter)

### nomencode.directives

- Jenis: filter
- Parameter: directives
- Masa: Apabila jadual arahan NomenCode dipasang; pulangkan `name => ['bare' => bool, 'strip' => bool]` atau senarai name; hanya arahan yang didaftarkan akan diparse
- Titik cetusan:
  - `src/NomenCode.php`(filter)

### nomencode.functions

- Jenis: filter
- Parameter: functions
- Masa: Apabila jadual fungsi NomenCode dipasang; pulangkan `name => callable`; pemalam boleh menambah fungsi asli `{name:arg|arg}`
- Titik cetusan:
  - `src/NomenCode.php`(filter)

### nomencode.link

- Jenis: filter
- Parameter: url, target, context
- Masa: Apabila pautan dalaman asli `{link:目标}` diparse; pulangkan rentetan URL; memulangkan null bermaksud tidak dijumpai (dirender sebagai pautan merah)
- Titik cetusan:
  - `src/NomenCode.php`(filter)

### nomencode.link.cache.key

- Jenis: filter
- Parameter: key, target, context
- Masa: Kunci cache parse pautan dalaman; tambahkan konteks ke dalam kunci apabila ia mempengaruhi hasil parse
- Titik cetusan:
  - `src/NomenCode.php`(filter)

### nomencode.link.cache.ttl

- Jenis: filter
- Parameter: ttl, target, context
- Masa: Cache parse pautan dalaman; pulangkan bilangan saat, 0 bermaksud jangan cache kali ini
- Titik cetusan:
  - `src/NomenCode.php`(filter)

### nomencode.parse

- Jenis: filter
- Parameter: parsed, context
- Masa: Selepas parse NomenCode selesai atau cache terkena; pulangkan struktur `text` / `directives`, hasil boleh ditulis semula
- Titik cetusan:
  - `src/NomenCode.php`(filter)

### nomencode.render

- Jenis: filter
- Parameter: html, context
- Masa: Selepas NomenCode dirender menjadi HTML, sebelum dipulangkan; keseluruhan hasil boleh diubah
- Titik cetusan:
  - `src/NomenCode.php`(filter)

### nomencode.render.cache.key

- Jenis: filter
- Parameter: key, text, context
- Masa: Kunci cache render NomenCode; tambahkan konteks ke dalam kunci apabila ia mempengaruhi output
- Titik cetusan:
  - `src/NomenCode.php`(filter)

### nomencode.render.cache.ttl

- Jenis: filter
- Parameter: ttl, context
- Masa: Cache render NomenCode; pulangkan bilangan saat, 0 bermaksud jangan cache kali ini
- Titik cetusan:
  - `src/NomenCode.php`(filter)

### nomencode.tags

- Jenis: filter
- Parameter: tags
- Masa: Apabila jadual tag NomenCode dipasang; pulangkan `name => callable`; pemalam boleh menambah tag asli `{name}...{/name}`
- Titik cetusan:
  - `src/NomenCode.php`(filter)

### nomencode.template

- Jenis: filter
- Parameter: template, name, context
- Masa: Apabila mengembangkan `{{名称|参数}}`, ambil teks templat; parameter ialah nama templat dan konteks; pulangkan rentetan sebagai sumber teks, memulangkan null bermaksud tiada templat sedemikian (teks asal dikekalkan)
- Titik cetusan:
  - `src/NomenCode/Templates.php`(filter)

### nomencode.template.signature

- Jenis: filter
- Parameter: signature
- Masa: Selepas teks templat berubah, invalidkan cache parse / render lama; pulangkan rentetan yang mewakili versi templat semasa
- Titik cetusan:
  - `src/NomenCode.php`(filter)

### pages.admin.editor.extras

- Jenis: filter
- Parameter: html, page
- Masa: Di bawah editor Markdown dalam panel pentadbir pemalam Pages; nilai pulangan dihantar keluar sebagaimana adanya untuk menambah serpihan borang tambahan pada editor
- Nota: Ini cangkuk pemalam Pages sendiri, teras tidak mencetuskannya; jika Pages tidak diaktifkan, cangkuk ini tiada.
- Titik cetusan: Dicetuskan oleh pemalam Pages; kod sumber berada dalam repositorinya sendiri

### pages.content.before_save

- Jenis: filter
- Parameter: data, existing, isNew
- Masa: Sebelum pemalam Pages menulis ke pangkalan data; medan boleh diubah
- Titik cetusan: Dicetuskan oleh pemalam Pages; kod sumber berada dalam repositorinya sendiri

### pages.content.deleted

- Jenis: run
- Parameter: pageId, page, userId
- Masa: Sebelum pemalam Pages memadam
- Titik cetusan: Dicetuskan oleh pemalam Pages; kod sumber berada dalam repositorinya sendiri

### pages.content.saved

- Jenis: run
- Parameter: pageId, data, isNew, userId
- Masa: Selepas pemalam Pages menyimpan
- Titik cetusan: Dicetuskan oleh pemalam Pages; kod sumber berada dalam repositorinya sendiri

### permissions.changed

- Jenis: run
- Parameter: event, context
- Masa: Selepas perubahan peraturan kebenaran / penggunaan peranan / kumpulan tersuai / keahlian kumpulan pengguna disimpan ke pangkalan data; `event` ialah `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups`, `context` membawa medan berkaitan group, ability, allowed, label, user_id, actor_id dsb.; pemalam boleh membersihkan cache atau menyegerakkan sistem luaran berdasarkannya
- Titik cetusan:
  - `src/Permissions.php`(run, 8 titik)

### plugin.disabled

- Jenis: run
- Parameter: slug, manifest
- Masa: Selepas pemalam dinyahaktifkan dan senarai enabled ditulis semula; data dan tetapan masih kekal
- Titik cetusan:
  - `src/PluginLifecycle.php`(run)

### plugin.enabled

- Jenis: run
- Parameter: slug, manifest, firstTime
- Masa: Selepas pemalam diaktifkan dan senarai enabled ditulis semula; `firstTime` menunjukkan sama ada pemasangan pertama
- Titik cetusan:
  - `src/PluginLifecycle.php`(run)

### plugin.installed

- Jenis: run
- Parameter: slug, manifest
- Masa: Selepas pemalam diaktifkan buat kali pertama dan panggil balik install selesai (`plugins enable`; bukan setiap permintaan)
- Titik cetusan:
  - `src/PluginLifecycle.php`(run)

### plugin.settings.saved

- Jenis: run
- Parameter: slug, changed, before
- Masa: Selepas tetapan pemalam berjaya ditulis; `changed` hanya mengandungi kunci yang benar-benar berubah, `before` ialah nilai penuh sebelum disimpan
- Titik cetusan:
  - `src/PluginSettings.php`(run)

### plugin.uninstalled

- Jenis: run
- Parameter: slug, purge
- Masa: Selepas pemalam dinyahpasang; `purge` bernilai true bermaksud fail konfigurasi laman ini telah dipadam
- Titik cetusan:
  - `src/PluginLifecycle.php`(run)

### plugin.upgraded

- Jenis: run
- Parameter: slug, from, to, manifest
- Masa: Selepas nombor versi pemalam berubah dan migrasi serta panggil balik upgrade selesai (`plugins upgrade`)
- Titik cetusan:
  - `src/PluginLifecycle.php`(run)

### recovery.review.pre

- Jenis: filter
- Parameter: screen, context
- Masa: Apabila pentadbir menyemak tiket pemulihan (lulus / tolak / hantar semula pautan), sebelum tindakan dilaksanakan; `context` mengandungi action (`approve` / `reject` / `resend`), request, user, admin_id, admin_username, note, ip, user_agent
- Titik cetusan:
  - `controllers/AdminController.php`(filter)

### recovery.submit.pre

- Jenis: filter
- Parameter: screen, context
- Masa: Sebelum rayuan pemulihan ditulis ke pangkalan data dan pemberitahuan dihantar; `context` mengandungi user_id, username, account_email, contact_email, description, birth_match / gender_match, attachments, ip, user_agent. block akan kembali ke halaman rayuan dan mengekalkan kandungan yang telah diisi
- Titik cetusan:
  - `controllers/RecoveryController.php`(filter)

### response.html

- Jenis: filter
- Parameter: html, layout
- Masa: Selepas layout halaman dirender, selepas `Url::filterHtml`, sebelum output; sesuai untuk pemprosesan seluruh halaman seperti menyuntik skrip analitik atau mengubah pautan seluruh laman
- Titik cetusan:
  - `src/Response.php`(filter)

### response.json

- Jenis: filter
- Parameter: data, status, context
- Masa: Sebelum `Response::json()` mengekod dan mengeluarkan; semua endpoint JSON yang melalui Response (termasuk /api/app/*, endpoint pentadbir, respons muat naik, kod pengesahan) akan melalui sini. `context` ialah method / path / ajax; memulangkan bukan null menggantikan data respons, kod status tidak diubah di sini
- Titik cetusan:
  - `src/Response.php`(filter)

### response.minify

- Jenis: filter
- Parameter: enabled, layout
- Masa: Sebelum HTML halaman dihantar keluar; memulangkan false melangkau pemampatan ruang kosong dan inden antara tag; kandungan dalam `pre` / `textarea` / `script` / `style` tidak terjejas
- Titik cetusan:
  - `src/Response.php`(filter)

### response.redirect

- Jenis: filter
- Parameter: url, status, context
- Masa: Sebelum `Response::redirect()` menghantar pengepala Location; `url` sudah melalui `Url::to()`, `context` ialah method / path / ajax. Memulangkan rentetan tidak kosong menggantikan alamat lencongan akhir
- Titik cetusan:
  - `src/Response.php`(filter)

### robots.txt

- Jenis: filter
- Parameter: body
- Masa: Sebelum `/robots.txt` dihantar keluar; pulangkan teks penuh
- Titik cetusan:
  - `public/index.php`(filter)

### schedule.budget

- Jenis: filter
- Parameter: budget
- Masa: Apabila `schedule run` bermula; pulangkan bilangan saat yang dibenarkan untuk degupan jantung ini, had bawah 5 saat
- Titik cetusan:
  - `src/Schedule.php`(filter)

### schedule.enqueued

- Jenis: run
- Parameter: id, payload, dueAt, rowId
- Masa: Selepas `Schedule::soon()` menulis tugas ke dalam jadual baris gilir; `rowId` ialah id baris gilir
- Titik cetusan:
  - `src/Schedule.php`(run)

### schedule.handlers

- Jenis: filter
- Parameter: handlers
- Masa: Sebelum melaksanakan tugas baris gilir sekali sahaja; pulangkan `id => callable(payload)`; hanya tugas yang didaftarkan boleh dijadualkan ke minit berikutnya dengan `Schedule::soon()`
- Titik cetusan:
  - `src/Schedule.php`(filter)

### schedule.run.after

- Jenis: run
- Parameter: lines
- Masa: Apabila `schedule run` tamat; `lines` ialah baris log yang akan dicetak kali ini
- Titik cetusan:
  - `src/Schedule.php`(run)

### schedule.run.before

- Jenis: run
- Parameter: budget
- Masa: Apabila `schedule run` bermula, sebelum sebarang tugas dilaksanakan; `budget` ialah bajet masa kali ini
- Titik cetusan:
  - `src/Schedule.php`(run)

### schedule.task.after

- Jenis: run
- Parameter: id, source, status, error, seconds
- Masa: Selepas tugas biasa atau tugas baris gilir dilaksanakan; `status` ialah `ok` / `skipped` / `error`
- Titik cetusan:
  - `src/Schedule.php`(run, 2 tempat)

### schedule.task.before

- Jenis: run
- Parameter: id, source, payload
- Masa: Sebelum tugas biasa atau tugas baris gilir dilaksanakan; `source` ialah `task` / `queue`; memulangkan false melangkau tugas ini
- Titik cetusan:
  - `src/Schedule.php`(run, 2 tempat)

### schedule.tasks

- Jenis: filter
- Parameter: tasks
- Masa: Apabila senarai tugas berjadual dipasang (`schedule run`, halaman tetapan pentadbir); pulangkan entri untuk mendaftar tugas pemalam sendiri; id menggunakan `slug.name`, selang ditulis sebagai `every` (saat) atau `daily_at` (HH:MM), `run` ialah panggil balik
- Titik cetusan:
  - `src/Schedule.php`(filter)

### site.settings.get

- Jenis: filter
- Parameter: value, key, default
- Masa: Apabila `Settings::get()` membaca satu tetapan tapak; `value` ialah nilai pangkalan data atau nilai lalai, `key` ialah nama tetapan, `default` ialah nilai lalai yang dihantar; memulangkan bukan null menggantikan hasilnya
- Titik cetusan:
  - `src/Settings.php`(filter)

### sitemap.xml

- Jenis: filter
- Parameter: xml
- Masa: Sebelum `/sitemap.xml` dihantar keluar; pulangkan XML penuh
- Titik cetusan:
  - `public/index.php`(filter)

### sudo.commands

- Jenis: filter
- Parameter: commands, actorId
- Masa: Apabila jadual arahan terminal sudo dipasang (terminal pentadbir, `php bin/nomen sudo`); pulangkan 「nama arahan => entri jadual」 untuk menambah arahan sendiri; `run` entri jadual ialah `(Commander $shell, array $args, array $flags)`, `actorId` ialah akaun semasa
- Titik cetusan:
  - `src/Sudo/Commands.php`(filter)

### update.completed

- Jenis: run
- Parameter: from, to, info
- Masa: Permintaan laman normal pertama selepas kemas kini automatik berjaya (pemalam telah dimulakan dengan kod baharu); tidak dicetuskan dalam proses kemas kini, hanya dicetuskan sekali bagi satu kemas kini
- Titik cetusan:
  - `src/AutoUpdate.php`(run)

### update.preflight

- Jenis: filter
- Parameter: reason, offer, current
- Masa: Sebelum kemas kini automatik menimpa fail selepas memuat turun dan mengesahkan pakej; memulangkan rentetan tidak kosong menghentikan kemas kini ini (pada ketika ini pemalam masih kod lama, fail dan pangkalan data semuanya lengkap, menghentikan adalah selamat)
- Titik cetusan:
  - `src/AutoUpdate.php`(filter)

### upload.allowed_mimes

- Jenis: filter
- Parameter: mimes, kind, context
- Masa: Sebelum muat naik memeriksa MIME sebenar (avatar kind=avatars, ikon aplikasi / log masuk kind=develops, lampiran pemulihan kind=recovery); pulangkan tatasusunan MIME yang dibenarkan, tatasusunan kosong atau bukan tatasusunan dianggap sebagai lalai
- Titik cetusan:
  - `src/IconUpload.php`(filter)
  - `controllers/DashboardController.php`(filter)
  - `controllers/RecoveryController.php`(filter)

### upload.max_bytes

- Jenis: filter
- Parameter: bytes, kind, context
- Masa: Sebelum semakan had saiz fail muat naik; `bytes` ialah had lalai / dikonfigurasi (avatar dan ikon 2MB, lampiran pemulihan membaca `config/recovery.php`), pulangkan nombor bulat positif untuk menindih; 0 atau bukan nombor dianggap sebagai lalai
- Titik cetusan:
  - `src/IconUpload.php`(filter)
  - `controllers/DashboardController.php`(filter)
  - `controllers/RecoveryController.php`(filter)

### view.data

- Jenis: filter
- Parameter: data, template, layout
- Masa: Sebelum `Response::view()` memaparkan templat; `data` ialah tatasusunan pemboleh ubah templat dan boleh ditambah, dipadam, diubah; jika nilai pulangan bukan tatasusunan, ia dipaparkan dengan data asal
- Titik cetusan:
  - `src/Response.php`(filter)
