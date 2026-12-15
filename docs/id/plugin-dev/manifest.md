<h1>Bidang manifest</h1>

`plugin.json` adalah JSON ketat (tidak boleh ada komentar `//` — satu baris saja yang salah dan seluruh plugin tidak akan dimuat). Minimal Anda perlu `name`, `version`, dan setidaknya satu dari `autoload` / `boot`; sisanya tambahkan sesuai kebutuhan.

Manifest dari kerangka (skeleton):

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

## Ringkasan bidang

| Bidang | Tipe | Deskripsi |
| --- | --- | --- |
| `name` | String | Nama tampilan, tercantum di `/special/version` |
| `version` | String | Versi plugin itu sendiri, tidak terkait dengan versi inti |
| `description` | String | **Tulis sebagai kalimat sumber bahasa Inggris**; saat dirender akan melewati `t()`; terjemahan ditaruh di `i18n/<bahasa>.json` |
| `license` | String | Identifikasi SPDX, misalnya `Apache-2.0`, `GPL-3.0-only` |
| `author` | Array | Nama penulis, satu atau lebih |
| `homepage` | String | URL halaman perkenalan plugin, ditautkan dari `/special/version` |
| `requires.Nomen` | String | Batasan versi seperti `>=1.2.0`, `>=1.5`; jika tidak terpenuhi, seluruh plugin dilewati |
| `requires.php` | Array | Ekstensi PHP yang dibutuhkan; kurang satu saja dilewati, misalnya `["curl", "fileinfo"]` |
| `autoload` | Objek | PSR-4: prefiks namespace → direktori, relatif terhadap akar plugin |
| `boot` | Array | `[kelas, metode]`, dipanggil sekali setelah semua pendaftaran selesai |
| `hooks` | Objek | Nama event → callback, lihat [Hook](hooks.nomen) |
| `nomenCode` | Objek | Mendaftarkan tag / fungsi / direktif NomenCode di manifest |
| `provides` | Objek | Hook yang akan Anda picu → deskripsi; harus diawali slug plugin ditambah titik; lihat [Hook sendiri](hooks.md#hook-sendiri) |
| `specialPages` | Objek | Halaman `/special/<slug>` |
| `adminPages` | Objek | Halaman `/admin/<slug>` |
| `mounts` | Objek | Deklarasi titik pemasangan publik; halaman «Titik pemasangan plugin» di panel admin dapat melihat dan mengubah jalur |
| `requires.plugins` | Objek | Plugin lain yang Anda andalkan, menentukan urutan pemuatan; jika tidak ada, tidak dimuat |
| `requires.message` | String | Jelaskan prasyarat dengan NomenCode; jika tidak ditulis, panel admin otomatis mencantumkan status dari dependensi |
| `permissions` | Objek | Mendeklarasikan kemampuan (ability) dan izin bawaan |
| `settings` | Objek | Mendeklarasikan bidang pengaturan; inti yang memvalidasi dan menyimpannya |
| `assets` | Objek | Mendeklarasikan gaya / skrip dengan dependensi dan kondisi halaman |
| `schedule` | Objek | Mendeklarasikan tugas terjadwal |
| `lifecycle` | Objek | Callback aktifkan / nonaktifkan / tingkatkan / hapas |

## Dua jenis requires

```json
"requires": {
    "Nomen": ">=1.5.0",
    "php": ["curl", "fileinfo", "gd"]
}
```

Perbandingan versi menggunakan `version_compare` milik PHP; semua bentuk seperti `>=`, `<`, dan `^` dikenali. Pada nomor versi quick-build (`1.5.0+qb.20261112`) bagian setelah `+` dibuang sebelum dibandingkan, jadi mengembangkan terhadap versi qb tidak perlu mengubah batasan.

**Persyaratan yang tidak terpenuhi tidak memunculkan halaman error** — hanya satu baris di `error_log`, dan `php bin/nomen plugins list` menampilkan `tidak diaktifkan` atau `diaktifkan tetapi gagal dimuat`. Jika bingung mengapa plugin tidak bereaksi, mulai dari sini.

## autoload

```json
"autoload": {
    "Nomen\\Plugin\\Example\\": "src/"
}
```

Prefiks harus diakhiri dengan `\\` (backslash yang di-escape di JSON). Kelas `Nomen\Plugin\Example\Hooks` berkorespondensi dengan `src/Hooks.php`. Nama file dan nama kelas harus sama persis, termasuk huruf besar/kecil — Linux sensitif terhadap huruf besar/kecil, dan pengujian huruf kecil di Windows menipu.

Satu plugin dapat mendaftarkan beberapa prefiks, atau menulis satu yang sama sekali tidak butuh direktori `src/` (fungsi hook murni ditulis di dalam `boot`).

## boot

```json
"boot": ["Nomen\\Plugin\\Example\\Plugin", "boot"]
```

Urutan pendaftaran: `autoload` → `hooks` → `provides` (hanya dicatat) → `specialPages` → `adminPages` → `mounts` → **`boot`**. Jadi `boot` bisa langsung memakai semua yang sudah didaftarkan, tetapi kode di dalam hook tidak boleh berasumsi `boot` sudah berjalan (dia berjalan paling akhir).

`boot` cocok untuk: mendaftarkan rute (`Plugins::route()`), mendaftarkan halaman admin (`Admin::page()`), mendaftarkan perintah (`Plugins::command()`), mendaftarkan driver cache (`Cache::registerDriver()`).

Tidak cocok untuk: query database, mengirim email, menulis log. `boot` dijalankan pada setiap permintaan.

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

- Alamatnya `/special/<slug>`; slug itulah kunci di sini.
- `title` ditulis sebagai kalimat sumber bahasa Inggris dan melewati `t()` saat dirender.
- `access` bisa `public`, `auth`, `admin`, atau `can:bookmarks.manage` (untuk salah satu dari beberapa, tulis `can:a|b`). `admin` mengharuskan sudah login dan merupakan administrator; `can:` mengharuskan sudah login dan memiliki kemampuan tersebut; jika tidak, 302 ke halaman login atau 403.
- `handler` mengembalikan string HTML; inti menaruhnya ke dalam kerangka halaman khusus (`templates/special.php`).

Detail di [Halaman dan rute](pages-and-routes.nomen).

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

- `menu` jika string adalah teks menu; jika `false`, halaman tidak masuk menu (hanya bisa diakses langsung di `/admin/<slug>`).
- `ability` adalah kemampuan untuk melihat halaman dan memanggil endpoint data; jika tidak diisi, hanya `admin.access` yang diminta. Menu, endpoint halaman, dan pengendali semuanya dijaga olehnya.
- `group` adalah nama grup sidebar; tidak ditulis berarti halaman rata berdampingan dengan halaman inti.
- Semakin kecil `order`, semakin depan.

Detail di [Halaman admin](admin-pages.nomen).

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

Titik pemasangan adalah **deklarasi pintu masuk publik**, bukan rute. Fungsinya: halaman «Titik pemasangan plugin» di panel admin mencantumkan alamat mana yang ditempati plugin dan pemilik situs bisa mengubah jalur; setelah diubah, ditulis kembali ke `config/plugins/<slug>.json` dan plugin membacanya ulang dengan `Plugins::config()`.

```php
$base = \Nomen\Src\Plugins::mountUrl('example');
```

Rute sebenarnya tetap didaftarkan di `boot` dengan `Plugins::route()`, jalurnya diambil dari `mountUrl()` — jangan hardcode.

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

- Saat memulai, urutan diurutkan menurut tabel ini; plugin yang diandalkan dimuat lebih dulu.
- Dependensi tidak terpasang, tidak diaktifkan, atau versinya tidak terpenuhi berarti **plugin ini sama sekali tidak dimuat**; alasannya terlihat di `error_log` dan `plugins list`.
- Penulisan batasan sama dengan `requires.Nomen`: `>=1.4`, `^1.4`, `~1.4.2`; string kosong berarti versi apa pun.
- Integrasi yang «ada dipakai, tidak ada juga jalan» tidak ditulis di sini; putuskan dengan `class_exists` / hook.

## requires.message

Opsional, sepotong NomenCode untuk menjelaskan mengapa plugin-plugin ini dibutuhkan. Halaman `/special/plugins` di panel admin merendernya menjadi teks penjelasan; jika tidak ditulis: jika ada dependensi, label status dicantumkan (diaktifkan / belum terpasang / versi terlalu lama / gagal dimuat), jika tidak ada dependensi, tampil «tidak ada prasyarat plugin».

```json
"requires": {
    "Nomen": ">=1.16.0",
    "plugins": {
        "pages": ">=2.0"
    },
    "message": "需要 {link:plugin:pages|Pages} 2.0 或更新的版本才能记录页面历史。"
}
```

`message` ditulis sebagai kalimat sumber bahasa Inggris dan melewati `t()` sebelum dirender; untuk menerjemahkan, salin seluruh kalimat (termasuk sintaks `{}`) ke `i18n/<bahasa>.json` milik plugin sendiri. Sintaksnya lihat [NomenCode](../nomencode.nomen).

## nomenCode

Plugin dapat mendaftarkan sintaks NomenCode sendiri tanpa mengubah inti. Setelah terpasang, diaktifkan, dan autoload terhubung, inti mendaftarkannya dari tabel ini:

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
- `directives`: `@cite|...`, nilainya sama dengan opsi `NomenCode::registerDirective()`; untuk pemakaian telanjang tulis `"bare": true`.
- Callback yang mengembalikan string di-escape sebagai teks biasa; mengembalikan `['html' => ...]` dikeluarkan apa adanya.
- Anda juga bisa memanggil `NomenCode::registerTag()` / `registerFunction()` / `registerDirective()` langsung di `boot`; efeknya sama. Sintaksnya lihat [NomenCode](../nomencode.nomen).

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

- Nama kemampuan memakai huruf kecil, angka, dan titik; disarankan prefiks plugin (`bookmarks.`) agar tidak bertabrakan dengan inti atau plugin lain.
- `label` / `description` adalah kunci kamus, melewati `t()` saat dirender.
- `defaults` hanya mengisi celah yang belum diatur siapa pun: aturan yang ditulis di panel admin dan `config/permissions.php` sama-sama menang atasnya. Upgrade plugin yang mengubah nilai bawaan tidak akan diam-diam mengembalikan pilihan pemilik situs.
- Penilaian tetap hanya berdasarkan kemampuan: tulis `['can:bookmarks.manage']` di middleware rute, atau `Gate::can('bookmarks.manage')` di kode. Untuk kemampuan mana pun, gunakan `Gate::canAny()` / `Gate::userCanAny()` atau middleware `can:a|b`.
- Untuk penilaian kepemilikan, di `boot` panggil `Permissions::register('bookmarks.edit', [...], $checker)`, atau langsung gunakan `Permissions::owns()`.
- Hook filter `gate.groups` dapat menambah/menghapus grup pengguna berdasarkan sumber eksternal; `permissions.changed` dipicu setelah aturan, peran, grup khusus, dan keanggotaan berubah, untuk membersihkan cache atau menyinkronkan sistem eksternal. Keduanya hanya dipakai di kode plugin sisi server.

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

| Kunci | Deskripsi |
| --- | --- |
| `type` | `string` / `text` / `bool` / `int` / `float` / `enum` / `list` / `url` / `email` |
| `default` | Dipakai saat belum ada nilai tersimpan; nilai tidak valid kembali ke bawaan tipe dan dicatat di log |
| `label` / `description` | Kunci kamus |
| `required` | Menolak penyimpanan saat dikirim kosong |
| `secret` | Tidak ditampilkan ulang saat ekspor dari panel admin; hanya masker yang muncul |
| `min` / `max` | Rentang untuk bidang angka |
| `max_length` | Panjang pemotongan untuk string |
| `pattern` | Regex yang harus cocok dengan string, misalnya `/^[a-z0-9-]+$/` |
| `options` | Nilai kandidat untuk `enum` |

Nilai disimpan di `config/plugins/<slug>.settings.json`, bukan di direktori plugin, jadi upgrade plugin tidak menimpa nilai tersebut. Membaca dan menulis:

```php
use Nomen\Src\PluginSettings;

$endpoint = PluginSettings::get('bookmarks', 'endpoint');

$data = PluginSettings::export('bookmarks');

$result = PluginSettings::save('bookmarks', $_POST);
// ['ok' => true, 'saved' => ['endpoint'], 'errors' => []]
```

Baris perintah juga bisa mengubahnya:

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

- Jalur relatif terhadap direktori `assets/` plugin; `styles` hanya menerima `.css` dan `scripts` hanya `.js`.
- `deps` menjamin urutan dengan menunjuk file lain sejenis; salah ketik hanya dicatat di log, aset tidak hilang.
- `when` adalah wildcard jalur, `*` cocok dengan karakter apa pun; tidak ditulis berarti dimuat di seluruh situs. `/admin*` cocok dengan `/admin` dan `/admin/users`.
- Semakin kecil `priority`, semakin dulu dikeluarkan; perbandingan hanya antar aset yang tidak punya hubungan dependensi.
- Anda tetap bisa mendaftar dinamis di `boot` dengan `Plugins::style()` / `Plugins::script()`; keduanya digabung dan dihilangkan duplikatnya.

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

- id tugas tanpa titik otomatis mendapat prefiks `<slug>.`; `every` dalam detik, minimal 30.
- `daily_at` memakai `HH:MM` zona waktu situs; pilih salah satu dari ini atau `every`.
- Tugas muncul di daftar tugas pada halaman pengaturan admin dan juga dijalankan oleh `php bin/nomen schedule run`.
- Untuk kontrol lebih (pendaftaran dinamis, tugas bersyarat), hook `schedule.tasks` tetap tersedia.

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

- Hanya berjalan dari `php bin/nomen plugins enable/disable/upgrade/uninstall`; permintaan biasa tidak menyentuhnya.
- Urutan: migrasi → `install` (hanya pertama kali) → `enable`. `enable` menerima satu argumen yang menunjukkan apakah ini instalasi pertama.
- `upgrade($from, $to)` hanya dipanggil saat versi manifest berubah; `$purge` pada `uninstall($purge)` berarti pemilik situs meminta konfigurasi situs dibersihkan.
- Jika callback melempar eksepsi, aktivasi / nonaktivasi dibatalkan; daftar `enabled` tidak ditulis.
- Detail dan cara rollback di [Siklus hidup](lifecycle.nomen).

## Kesalahan umum

| Gejala | Penyebab |
| --- | --- |
| Daftar plugin menampilkan `diaktifkan tetapi gagal dimuat` dan log berkata «tidak dapat dipanggil» | Nama kelas atau metode di `hooks` salah ketik, atau prefiks `autoload` tidak cocok dengan `namespace` |
| Perubahan tidak berlaku | File ada tetapi tidak ditambahkan ke `enabled`; atau opcache belum di-refresh |
| `plugin.json` menulis `specialPages` tapi 404 | Jika huruf besar/kecil kunci benar, lihat apakah `handler` dapat dipanggil; slug halaman khusus dicocokkan dengan huruf kecil |
| Deskripsi di situs Cina masih bahasa Inggris | `i18n/zh-hans.json` tidak punya entri ini; kunci `description` adalah kalimat sumber bahasa Inggris itu sendiri |

Saat membaca konfigurasi / variabel lingkungan, untuk kunci yang 0-nya nilai sah (seperti batas atas sebuah sakelar) **jangan gunakan `?:` sebagai fallback** — di PHP, `"0"` itu falsy, jadi 0 yang diatur pengguna akan diam-diam kembali ke nilai bawaan tanpa terlihat error apa pun. Gunakan `??` untuk array, dan untuk variabel lingkungan gunakan pemeriksaan kosong eksplisit:

```php
$max = (int)(\Nomen\Src\Env::get('EXAMPLE_MAX') ?: ($config['max'] ?? 64));

$env = \Nomen\Src\Env::get('EXAMPLE_MAX');
$max = ($env !== false && $env !== '') ? (int)$env : (int)($config['max'] ?? 64);
```
