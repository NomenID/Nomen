<h1>Medan manifest</h1>

`plugin.json` ialah JSON yang ketat (komen `//` tidak dibenarkan — satu baris sahaja yang salah dan keseluruhan pemalam tidak akan dimuatkan). Sekurang-kurangnya anda perlukan `name`, `version` dan sekurang-kurangnya satu daripada `autoload` / `boot`; selebihnya tambah mengikut keperluan.

Manifest daripada kerangka (skeleton):

```json
{
    "name": "Skeleton",
    "version": "0.1.0",
    "description": "A starting point for a Nomen plugin: one special page, one hook, one stylesheet.",
    "license": "Apache-2.0",
    "author": ["Your Name"],
    "requires": {
        "Nomen": ">=1.2.0"
    },
    "autoload": {
        "Nomen\\Plugin\\Skeleton\\": "src/"
    },
    "boot": ["Nomen\\Plugin\\Skeleton\\Plugin", "boot"],
    "hooks": {
        "auth.notice": ["Nomen\\Plugin\\Skeleton\\Plugin", "authNotice"]
    },
    "specialPages": {
        "skeleton": {
            "title": "Skeleton",
            "access": "public",
            "handler": ["Nomen\\Plugin\\Skeleton\\Plugin", "renderStatus"]
        }
    }
}
```

## Gambaran keseluruhan medan

| Medan | Jenis | Penerangan |
| --- | --- | --- |
| `name` | Rentetan | Nama paparan, disenaraikan pada `/special/version` |
| `version` | Rentetan | Nombor versi pemalam sendiri, tidak berkaitan dengan versi teras |
| `description` | Rentetan | **Tulis sebagai ayat sumber Inggeris**; semasa dirender ia melalui `t()`; terjemahan diletak dalam `i18n/<bahasa>.json` |
| `license` | Rentetan | Pengecam SPDX, contohnya `Apache-2.0`, `GPL-3.0-only` |
| `author` | Array | Nama pengarang, satu atau lebih |
| `homepage` | Rentetan | URL halaman pengenalan pemalam, dipautkan dari `/special/version` |
| `requires.Nomen` | Rentetan | Kekangan versi seperti `>=1.2.0`, `>=1.5`; jika tidak dipenuhi, keseluruhan pemalam dilangkau |
| `requires.php` | Array | Ekstensi PHP yang diperlukan; kurang satu pun dilangkau, contohnya `["curl", "fileinfo"]` |
| `autoload` | Objek | PSR-4: awalan ruang nama → direktori, relatif kepada akar pemalam |
| `boot` | Array | `[kelas, kaedah]`, dipanggil sekali selepas semua pendaftaran selesai |
| `hooks` | Objek | Nama peristiwa → callback, lihat [Hook](hooks.nomen) |
| `nomenCode` | Objek | Mendaftar tag / fungsi / direktif NomenCode dalam manifest |
| `provides` | Objek | Hook yang anda akan picu → penerangan; mesti bermula dengan slug pemalam ditambah titik; lihat [Hook sendiri](hooks.md#hook-sendiri) |
| `specialPages` | Objek | Halaman `/special/<slug>` |
| `adminPages` | Objek | Halaman `/admin/<slug>` |
| `mounts` | Objek | Pengisytiharan titik pelekap awam; halaman «Titik lekap pemalam» dalam panel admin boleh melihat dan mengubah laluan |
| `requires.plugins` | Objek | Pemalam lain yang anda sandarkan, menentukan susunan pemuatan; tiada bermakna tidak dimuat |
| `requires.message` | Rentetan | Terangkan prasyarat dalam NomenCode; jika tidak ditulis, panel admin menyenaraikan status secara automatik daripada kebergantungan |
| `permissions` | Objek | Mengisytiharkan kebolehan (ability) dan pemberian lalai |
| `settings` | Objek | Mengisytiharkan medan tetapan; teras yang mengesahkan dan menyimpannya |
| `assets` | Objek | Mengisytiharkan gaya / skrip dengan kebergantungan dan syarat halaman |
| `schedule` | Objek | Mengisytiharkan tugas berjadual |
| `lifecycle` | Objek | Callback dayakan / nyahdayakan / naik taraf / nyahpasang |

## Dua jenis requires

```json
"requires": {
    "Nomen": ">=1.5.0",
    "php": ["curl", "fileinfo", "gd"]
}
```

Perbandingan versi menggunakan `version_compare` PHP; semua bentuk seperti `>=`, `<` dan `^` dikenali. Pada nombor versi quick-build (`1.5.0+qb.20261112`) bahagian selepas `+` dibuang sebelum perbandingan, jadi membangun terhadap versi qb tidak perlu mengubah kekangan.

**Keperluan yang tidak dipenuhi tidak menghasilkan halaman ralat** — hanya satu baris dalam `error_log`, dan `php bin/nomen plugins list` menunjukkan `tidak didayakan` atau `didayakan tetapi gagal dimuat`. Jika tertanya-tanya mengapa pemalam tidak beraksi, mula dari sini.

## autoload

```json
"autoload": {
    "Nomen\\Plugin\\Example\\": "src/"
}
```

Awalan mesti berakhir dengan `\\` (garis condong ke belakang yang di-escape dalam JSON). Kelas `Nomen\Plugin\Example\Hooks` sepadan dengan `src/Hooks.php`. Nama fail dan nama kelas mesti sama tepat, termasuk huruf besar/kecil — Linux peka terhadap huruf besar/kecil, dan ujian huruf kecil pada Windows memperdaya.

Satu pemalam boleh mendaftar beberapa awalan, atau menulis satu yang langsung tidak memerlukan direktori `src/` (fungsi hook tulen ditulis dalam `boot`).

## boot

```json
"boot": ["Nomen\\Plugin\\Example\\Plugin", "boot"]
```

Urutan pendaftaran: `autoload` → `hooks` → `provides` (hanya didaftar) → `specialPages` → `adminPages` → `mounts` → **`boot`**. Jadi `boot` boleh terus menggunakan semua yang telah didaftar, tetapi kod dalam hook tidak boleh menganggap `boot` sudah berjalan (`boot` berjalan paling akhir).

`boot` sesuai untuk: mendaftar laluan (`Plugins::route()`), mendaftar halaman admin (`Admin::page()`), mendaftar arahan (`Plugins::command()`), mendaftar pemacu cache (`Cache::registerDriver()`).

Tidak sesuai untuk: pertanyaan pangkalan data, menghantar e-mel, menulis log. `boot` dilaksanakan pada setiap permintaan.

## specialPages

```json
"specialPages": {
    "health": {
        "title": "Plugin health",
        "access": "admin",
        "handler": ["Nomen\\Plugin\\Example\\Health", "render"]
    }
}
```

- Alamatnya ialah `/special/<slug>`; slug itulah kunci di sini.
- `title` ditulis sebagai ayat sumber Inggeris dan melalui `t()` semasa dirender.
- `access` boleh jadi `public`, `auth`, `admin`, atau `can:bookmarks.manage` (untuk berbilang, tulis `can:a|b`). `admin` memerlukan sudah log masuk dan merupakan pentadbir; `can:` memerlukan sudah log masuk dan memiliki keupayaan itu; jika tidak, 302 ke halaman log masuk atau 403.
- `handler` mengembalikan rentetan HTML; teras meletakkannya ke dalam kerangka halaman khas (`templates/special.php`).

Butiran dalam [Halaman dan laluan](pages-and-routes.nomen).

## adminPages

```json
"adminPages": {
    "example": {
        "title": "Example",
        "description": "What this page is for",
        "handler": ["Nomen\\Plugin\\Example\\AdminPage", "render"],
        "menu": "Example",
        "group": "Site",
        "order": 35
    }
}
```

- `menu` jika rentetan ialah teks menu; jika `false`, halaman tidak masuk menu (hanya boleh diakses terus di `/admin/<slug>`).
- `ability` ialah keupayaan untuk melihat halaman dan memanggil endpoint data; jika tidak ditulis, hanya `admin.access` yang diminta. Menu, endpoint halaman dan pengawal semuanya disekat berdasarkannya.
- `group` ialah nama kumpulan bar sisi; tidak ditulis bermakna halaman rata bersebelahan dengan halaman teras.
- Semakin kecil `order`, semakin ke hadapan.

Butiran dalam [Halaman admin](admin-pages.nomen).

## mounts

```json
"mounts": {
    "portal": {
        "path": "/example",
        "title": "Example portal",
        "description": "Public entry point",
        "access": "public",
        "config": "base_path"
    }
}
```

Titik pelekap ialah **isytihar pintu masuk awam**, bukan laluan. Fungsinya: halaman «Titik lekap pemalam» dalam panel admin menyenaraikan alamat yang diduduki pemalam dan pemilik laman boleh mengubah laluan; selepas diubah, ia ditulis semula ke `config/plugins/<slug>.json` dan pemalam membacanya semula dengan `Plugins::config()`.

```php
$base = \Nomen\Src\Plugins::mountUrl('example');
```

Laluan sebenar tetap didaftarkan dalam `boot` dengan `Plugins::route()`, laluannya diambil daripada `mountUrl()` — jangan hardcode.

## requires.plugins

```json
"requires": {
    "Nomen": ">=1.12.0",
    "php": ["curl"],
    "plugins": {
        "pages": ">=1.4",
        "geoip": ""
    }
}
```

- Semasa permulaan, susunan diisih mengikut jadual ini; pemalam yang disandarkan dimuat dahulu.
- Kebergantungan yang tidak dipasang, tidak didayakan atau tidak memenuhi versi bermakna **pemalam ini langsung tidak dimuat**; sebabnya kelihatan dalam `error_log` dan `plugins list`.
- Penulisan kekangan sama seperti `requires.Nomen`: `>=1.4`, `^1.4`, `~1.4.2`; rentetan kosong bermakna sebarang versi.
- Integrasi yang «ada digunakan, tiada pun berjalan» tidak ditulis di sini; tentukan dengan `class_exists` / hook.

## requires.message

Pilihan, sekeping NomenCode untuk menerangkan mengapa pemalam ini diperlukan. Halaman `/special/plugins` dalam panel admin merendernya sebagai teks penerangan; jika tidak ditulis: jika ada kebergantungan, label status disenaraikan (didayakan / belum dipasang / versi terlalu lama / gagal dimuat), jika tiada kebergantungan, papar «Tiada prasyarat pemalam».

```json
"requires": {
    "Nomen": ">=1.16.0",
    "plugins": {
        "pages": ">=2.0"
    },
    "message": "需要 {link:plugin:pages|Pages} 2.0 或更新的版本才能记录页面历史。"
}
```

`message` ditulis sebagai ayat sumber Inggeris dan melalui `t()` sebelum dirender; untuk menterjemah, salin keseluruhan ayat (termasuk sintaks `{}`) ke dalam `i18n/<bahasa>.json` pemalam sendiri. Sintaks lihat [NomenCode](../nomencode.nomen).

## nomenCode

Pemalam boleh mendaftar sintaks NomenCode sendiri tanpa menyentuh teras. Selepas dipasang, didayakan dan autoload disambung, teras mendaftarkannya daripada jadual ini:

```json
"nomenCode": {
    "tags": {
        "ref": ["Nomen\\Plugin\\Cite\\Refs", "tag"]
    },
    "functions": {
        "references": ["Nomen\\Plugin\\Cite\\Refs", "list"]
    },
    "directives": {
        "cite": {"bare": false, "strip": true}
    }
}
```

- `tags`: `{ref}...{/ref}`, callback `($inner, $context)`.
- `functions`: `{references}` / `{references:arg|arg}`, callback `($args, $context)`.
- `directives`: `@cite|...`, nilai sama dengan pilihan `NomenCode::registerDirective()`; untuk kegunaan tanpa bingkai tulis `"bare": true`.
- Callback yang mengembalikan rentetan di-escape sebagai teks biasa; mengembalikan `['html' => ...]` dikeluarkan seadanya.
- Anda juga boleh memanggil `NomenCode::registerTag()` / `registerFunction()` / `registerDirective()` terus dalam `boot`; kesannya sama. Sintaks lihat [NomenCode](../nomencode.nomen).

## permissions

```json
"permissions": {
    "bookmarks.manage": {
        "label": "Manage bookmarks",
        "description": "Delete anyone's bookmarks",
        "defaults": {"user": true, "moderator": false}
    }
}
```

- Nama kebolehan menggunakan huruf kecil, angka dan titik; awalan pemalam (`bookmarks.`) disyorkan supaya tidak bertembung dengan teras atau pemalam lain.
- `label` / `description` ialah kunci kamus, melalui `t()` semasa dirender.
- `defaults` hanya mengisi ruang kosong yang belum ditetapkan sesiapa: peraturan yang ditulis dalam panel admin dan `config/permissions.php` kedua-duanya mengatasinya. Naik taraf pemalam yang mengubah nilai lalai tidak akan mengembalikan secara senyap pilihan pemilik laman.
- Penilaian masih hanya berdasarkan keupayaan: tulis `['can:bookmarks.manage']` dalam middleware laluan, atau `Gate::can('bookmarks.manage')` dalam kod. Untuk mana-mana keupayaan, gunakan `Gate::canAny()` / `Gate::userCanAny()` atau middleware `can:a|b`.
- Untuk penilaian pemilikan, dalam `boot` panggil `Permissions::register('bookmarks.edit', [...], $checker)`, atau guna `Permissions::owns()` secara terus.
- Cangkuk penapis `gate.groups` boleh menambah/membuang kumpulan pengguna mengikut sumber luaran; `permissions.changed` dicetuskan selepas peraturan, peranan, kumpulan tersuai dan keahlian berubah, untuk membersihkan cache atau menyegerakkan sistem luaran. Kedua-duanya hanya digunakan dalam kod pemalam sebelah pelayan.

## settings

```json
"settings": {
    "endpoint": {
        "type": "url",
        "default": "https://example.com/hook",
        "label": "Webhook endpoint",
        "required": true
    },
    "retries": {"type": "int", "default": 3, "min": 0, "max": 20},
    "mode":    {"type": "enum", "options": ["fast", "safe"], "default": "safe"},
    "token":   {"type": "string", "default": "", "secret": true}
}
```

| Kunci | Penerangan |
| --- | --- |
| `type` | `string` / `text` / `bool` / `int` / `float` / `enum` / `list` / `url` / `email` |
| `default` | Digunakan apabila tiada nilai disimpan; nilai tidak sah kembali kepada lalai jenis dan dicatat log |
| `label` / `description` | Kunci kamus |
| `required` | Menolak penyimpanan apabila dihantar kosong |
| `secret` | Tidak dipaparkan semula semasa eksport daripada panel admin; hanya topeng yang muncul |
| `min` / `max` | Julat untuk medan angka |
| `max_length` | Panjang pemotongan untuk rentetan |
| `pattern` | Regex yang perlu dipadankan oleh rentetan, contohnya `/^[a-z0-9-]+$/` |
| `options` | Nilai calon untuk `enum` |

Nilai disimpan dalam `config/plugins/<slug>.settings.json`, bukan dalam direktori pemalam, jadi naik taraf pemalam tidak menimpanya. Membaca dan menulis:

```php
use Nomen\Src\PluginSettings;

$endpoint = PluginSettings::get('bookmarks', 'endpoint');

$data = PluginSettings::export('bookmarks');

$result = PluginSettings::save('bookmarks', $_POST);
// ['ok' => true, 'saved' => ['endpoint'], 'errors' => []]
```

Baris arahan juga boleh mengubahnya:

```bash
php bin/nomen plugins settings bookmarks retries=5 mode=fast
```

## assets

```json
"assets": {
    "styles": {
        "base.css": {},
        "admin.css": {"when": ["/admin*"]}
    },
    "scripts": {
        "vendor.js": {"priority": 5},
        "portal.js": {"deps": ["vendor.js"], "when": ["/admin*", "/w/*"]}
    }
}
```

- Laluan relatif kepada direktori `assets/` pemalam; `styles` hanya menerima `.css` dan `scripts` hanya `.js`.
- `deps` menjamin susunan dengan menunjuk fail lain yang sejenis; salah tulis hanya dicatat log, sumber tidak hilang.
- `when` ialah wildcard laluan, `*` sepadan dengan sebarang aksara; tidak ditulis bermakna dimuat di seluruh laman. `/admin*` sepadan dengan kedua-dua `/admin` dan `/admin/users`.
- Semakin kecil `priority`, semakin awal dikeluarkan; perbandingan hanya antara sumber yang tiada hubungan kebergantungan.
- Anda masih boleh mendaftar secara dinamik dalam `boot` dengan `Plugins::style()` / `Plugins::script()`; kedua-dua digabung dan pendua dibuang.

## schedule

```json
"schedule": {
    "sync": {
        "every": 600,
        "label": "Sync bookmarks",
        "handler": ["Nomen\\Plugin\\Bookmarks\\Cron", "sync"]
    },
    "digest": {
        "daily_at": "03:10",
        "label": "Daily digest",
        "handler": ["Nomen\\Plugin\\Bookmarks\\Cron", "digest"]
    }
}
```

- id tugas tanpa titik mendapat awalan `<slug>.` secara automatik; `every` dalam saat, minimum 30.
- `daily_at` menggunakan `HH:MM` zon waktu laman; pilih sama ada ini atau `every`.
- Tugas muncul dalam senarai tugas pada halaman tetapan admin dan juga dilaksanakan oleh `php bin/nomen schedule run`.
- Untuk kawalan lebih (pendaftaran dinamik, tugas bersyarat), hook `schedule.tasks` masih tersedia.

## lifecycle

```json
"lifecycle": {
    "install":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "install"],
    "enable":   ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "enable"],
    "disable":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "disable"],
    "upgrade":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "upgrade"],
    "uninstall": ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "uninstall"]
}
```

- Hanya berjalan daripada `php bin/nomen plugins enable/disable/upgrade/uninstall`; permintaan biasa tidak menyentuhnya.
- Urutan: migrasi → `install` (hanya kali pertama) → `enable`. `enable` menerima satu hujah yang menunjukkan sama ada ini pemasangan pertama.
- `upgrade($from, $to)` hanya dipanggil apabila versi manifest berubah; `$purge` pada `uninstall($purge)` bermakna pemilik laman meminta konfigurasi laman dibersihkan.
- Jika callback melempar pengecualian, pendayaan / penyahdayaan terbatal; senarai `enabled` tidak ditulis.
- Butiran dan cara rollback dalam [Kitaran hayat](lifecycle.nomen).

## Kesilapan biasa

| Gejala | Punca |
| --- | --- |
| Senarai pemalam menunjukkan `didayakan tetapi gagal dimuat` dan log berkata «tidak boleh dipanggil» | Nama kelas atau kaedah dalam `hooks` salah eja, atau awalan `autoload` tidak sepadan dengan `namespace` |
| Perubahan tidak berkesan | Fail wujud tetapi tidak ditambah ke `enabled`; atau opcache belum disegarkan |
| `plugin.json` menulis `specialPages` tetapi 404 | Jika huruf besar/kecil kunci betul, lihat sama ada `handler` boleh dipanggil; slug halaman khas dipadankan dengan huruf kecil |
| Penerangan masih Inggeris di laman Cina | `i18n/zh-hans.json` tiada entri ini; kunci `description` ialah ayat sumber Inggeris itu sendiri |

Semasa membaca konfigurasi / pemboleh ubah persekitaran, untuk kunci yang 0 ialah nilai sah (seperti had atas suis) **jangan gunakan `?:` sebagai fallback** — dalam PHP, `"0"` ialah falsy, jadi 0 yang ditetapkan pengguna akan kembali secara senyap kepada nilai lalai tanpa sebarang ralat kelihatan. Gunakan `??` untuk tatasusunan, dan semakan kosong eksplisit untuk pemboleh ubah persekitaran:

```php
$max = (int)(\Nomen\Src\Env::get('EXAMPLE_MAX') ?: ($config['max'] ?? 64));

$env = \Nomen\Src\Env::get('EXAMPLE_MAX');
$max = ($env !== false && $env !== '') ? (int)$env : (int)($config['max'] ?? 64);
```
