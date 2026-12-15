<h1>Ringkasan Konfigurasi</h1>

Konfigurasi terdiri atas tiga lapisan, dari prioritas tertinggi ke terendah:

```
.env  →  config/installed.php  →  nilai literal di config/*.php
```

Berkas seperti `config/app.php` membaca `.env` lebih dulu, lalu `installed.php`, dan baru memakai nilai bawaan yang tertulis di berkas jika keduanya tidak ada. Apa yang diubah di halaman «Pengaturan» panel admin disimpan ke tabel `site_settings` di basis data, dengan prioritas **lebih tinggi** daripada tiga lapisan di atas (ini penimpaan saat runtime).

## Apa yang dikelola masing-masing dari tiga tempat

| Tempat | Siapa yang mengubah | Masuk git atau tidak |
| --- | --- | --- |
| `.env` | operasional (ops), manual | tidak (diblokir `.gitignore`) |
| `config/installed.php` | dibuat pemasang, lalu diubah manual | tidak (dikecualikan saat penerapan) |
| `config/*.php` | pengembang / pemilik situs mengubah nilai bawaan | ya |
| `config/autoupdate.php` | pemilik situs mengatur sumber pembaruan / cadangan / jadwal | templat ya; versi yang diubah situs dipertahankan saat peningkatan |
| `config/passwords.php` | algoritma hash kata sandi / parameter / kebijakan peningkatan | templat ya; versi yang diubah situs dipertahankan saat peningkatan |
| «Pengaturan» panel admin | pemilik situs | ke basis data |

**Kecualikan `config/installed.php` dan `.env` saat peningkatan**, kalau tidak sama dengan instal ulang; situs yang mengubah `config/autoupdate.php` sebaiknya juga mengecualikannya (pembaruan otomatis tidak menimpa berkas itu sendiri).

Berkas konfigurasi opsional (`genders.php`, `countries.php`, `consent-age*.php`, `email-policy.php`, `identity-providers.php`, `plugins.php`, `skins.php`, `brand.php`, `autoupdate.php`, `passwords.php`, `assets.php`) **saat tidak ada memakai nilai bawaan bawaan** tanpa error; `config/app.php` (termasuk koneksi basis data) dan `installed.php` tetap wajib.

## Modifikasi lokal situs: `config/NomenModification.php`

Kalau tidak ingin menulis plugin untuk perubahan kecil, taruh kodenya di berkas ini. Berkas ini berjalan setelah plugin dimuat dan bisa langsung memakai `Nomen\Src\Hooks::add()` dan `Nomen\Src\Nav::add()` — hook dan navigasi bekerja persis seperti di plugin. Peningkatan tidak menimpanya (seperti berkas `config/*.php` lain, versi situs dipertahankan).

```php
use Nomen\Src\Hooks;

Hooks::add('oauth.scopes', static function (array $scopes): array {
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
});
```

Item navigasi didaftarkan sebelum navigasi inti; item yang namanya sama dengan item inti diambil alih inti. Untuk mengubah teks / visibilitas item navigasi inti, gunakan hook `nav.items`. Berkas ini berjalan di awal permintaan; jangan taruh output, kerja berat, atau logika yang bergantung pada status masuk di dalamnya.

## Domain eksternal untuk aset unggahan

Avatar, ikon aplikasi dan masuk, serta lampiran pemulihan akun secara bawaan memakai `/assets/...` situs ini. Jika ingin browser memuat berkas tersebut dari domain lain, atur di `config/assets.php`:

```php
return [
    'base_url' => 'https://static.example.com',
    'types' => [
        // 'avatars' => 'https://avatars.example.com/u',
    ],
];
```

`base_url` hanya mengganti domain dan mempertahankan jalur `/assets/<type>/...`; `types` mengganti seluruh awalan untuk satu jenis (jika tidak, `base_url` dipakai). Nomen hanya mengubah tautan yang dihasilkan; **berkas tetap berada di situs ini**: Anda harus menyalin (mirror), reverse-proxy, atau menyinkronkan folder terkait di bawah `public/assets/` ke domain itu, termasuk unggahan baru, jika tidak akan 404. HTTPS disarankan untuk domain eksternal: CSP bawaan `img-src` hanya mengizinkan `https:`; domain http akan diblokir browser setelah beralih ke enforce. Avatar yang sudah berupa tautan `http(s)://` dibiarkan apa adanya dan tidak memakai domain eksternal. Plugin dapat menimpa URL lewat hook `asset.*`; lihat referensi hook.

## .env

```env
APP_URL=https://id.example.com
APP_PEPPER=<64 karakter acak>
APP_DEBUG=0
APP_LANGUAGE=zh-hans

DB_DRIVER=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=nomen
DB_USER=nomen
DB_PASS=<kata sandi>
# Untuk SQLite gunakan baris ini, driver diisi sqlite
# DB_PATH=database/nomen.sqlite

REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_DB=0
REDIS_PASSWORD=

BRAND_NAME=Example
BRAND_LOGO=/assets/brand/icon.svg
BRAND_COPYRIGHT=© 2026 Example
BRAND_PRIVACY_URL=https://example.com/privacy
BRAND_SUPPORT_NAME=Support
BRAND_SUPPORT_EMAIL=support@example.com

SMTP_HOST=smtp.example.com
SMTP_PORT=587
SMTP_USERNAME=noreply@example.com
SMTP_PASSWORD=<kata sandi>
SMTP_FROM_EMAIL=noreply@example.com
SMTP_FROM_NAME=Example
SMTP_ENCRYPTION=tls

DEFAULT_SKIN=nomen-2026
FEATURE_GUARDIANS=0
FEATURE_COUNTRY=0
```

**`.env` yang CRLF tidak masalah** (di-trim saat diurai), tetapi jangan taruh spasi di nilai di luar tanda kutip.

## installed.php

Yang ditulis pemasang, kira-kira:

```php
<?php
return [
    'db'    => ['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 3306,
                'name' => 'nomen', 'user' => 'nomen', 'pass' => '...'],
    'redis' => ['host' => '127.0.0.1', 'port' => 6379, 'db' => 0, 'password' => ''],
    'app'   => [
        'name'             => 'Example',
        'base_url'         => 'https://id.example.com',
        'language_default' => 'zh-hans',
        'language_allow_switch' => true,
        'pretty_urls'      => true,
        'logo'             => '/assets/brand/icon.svg',
        'copyright'        => '© 2026 Example',
        'features'         => ['guardians' => false, 'country' => false],
    ],
    'pepper' => '<64 karakter acak>',
    'secret' => '<acak>',
    'smtp'   => ['host' => '', 'port' => 587, 'username' => '', 'password' => '',
                 'from_email' => '', 'from_name' => '', 'encryption' => 'tls'],
];
```

Beberapa kunci yang mudah terlewat:

| Kunci | Keterangan |
| --- | --- |
| `app.base_url` | canonical, `redirect_uri` OAuth, dan tautan surel semuanya memakainya — **ubah domain wajib ubah di sini** |
| `app.pretty_urls` | `false` memakai `index.php?page=`; atur ini saat URL cantik belum dikonfigurasi |
| `app.features` | dua fitur opsional `guardians` / `country`, mati secara bawaan |
| `pepper` | ikut dalam hashing kata sandi; **jangan pernah ubah setelah ada pengguna** |
| `redis.db` | saat beberapa program berbagi satu Redis, beri tiap situs db sendiri |

## config/\*.php

Penjelasan rinci tiap kunci dari tiap berkas ada di halamannya masing-masing di [referensi konfigurasi](config/index.nomen). Di sini hanya cara mengubahnya:

```php
// config/brand.php: ubah nilai bawaan
'name' => \Nomen\Src\Env::get('BRAND_NAME') ?: ($app['name'] ?? 'Nomen'),
```

Mengubah literal di sini hanya memengaruhi kasus «kedua lapisan pertama tidak ada». Nilai yang sudah diatur di panel admin tidak ditimpa ulang.

## Pengaturan admin

Panel admin → halaman «Pengaturan», ditulis ke `site_settings`:

| Kunci | Keterangan |
| --- | --- |
| `security.login_2fa` | kebijakan verifikasi dua langkah seluruh situs |
| `cache.backend` | backend cache |
| `api.nomen_api` | saklar utama API situs |
| `homepage.*` | mode beranda, judul, tombol, tautan |
| `login.method_*` | saklar untuk lima metode masuk |
| `security.2fa_method_*` | saklar untuk metode verifikasi dua langkah (`oauth_<slug>` berkaitan dengan penyedia pihak ketiga) |

Perubahan admin berlaku **seketika** (permintaan berikutnya membaca basis data); tidak perlu reload PHP.

## Kapan perubahan berlaku

| Apa yang diubah | Bagaimana berlaku |
| --- | --- |
| `.env` / `config/*.php` | permintaan berikutnya. Jika opcache aktif dan pemeriksaan stempel waktu mati, reload PHP-FPM |
| Pengaturan admin | permintaan berikutnya |
| Frontend `frontend/` | bangun ulang (`npm run build`); tidak perlu apa-apa bila dipasang dari paket rilis |
| Skin / plugin | permintaan berikutnya |
| nginx | `nginx -t` dulu, lalu `reload` |

## Memverifikasi konfigurasi berlaku

```bash
# Versi yang benar-benar berjalan di situs ini
curl -s https://your-site.example/api/version

# Sumber rilis resmi (plugin official; hanya situs resmi yang punya)
curl -s https://nomenid.org/official-api/releases/latest

# Halaman versi menampilkan nama situs, skin, dan bahasa
curl -s https://your-site.example/special/version | grep -o '<title>[^<]*'
```

Saat konfigurasi yang salah membuat situs tidak bisa jalan, aktifkan `APP_DEBUG=1` sementara (**langsung matikan setelah selesai memverifikasi**) untuk melihat persis berkas dan baris mana.

## Jebakan

- **Mengubah `config/app.php` tetapi tidak berlaku**: ada kunci bernama sama di `.env` atau `installed.php` (prioritas lebih tinggi).
- **Mengubah domain hanya di nginx**: `base_url` tidak berubah, jadi callback masuk dan tautan surel semuanya menunjuk ke domain lama.
- **`config('app.pepper')` tidak mengembalikan apa pun**: berkas konfigurasi di-`require` utuh; baca kunci dengan `$config['pepper']`.
- **`installed.php` tertimpa paket peningkatan**: ini instal ulang — basis data tidak terhubung dan `pepper` berubah.

## Daftar periksa

- [ ] `.env` dan `installed.php` keduanya ada di cadangan
- [ ] `base_url` cocok dengan alamat nyata (termasuk https)
- [ ] `APP_PEPPER` disimpan di tempat aman
- [ ] `APP_DEBUG` mati di produksi
- [ ] Setelah mengubah konfigurasi, diverifikasi dengan `/api/version`
