<h1>Ringkasan Konfigurasi</h1>

Konfigurasi terdiri daripada tiga lapisan, mengikut keutamaan tertinggi hingga terendah:

```
.env  →  config/installed.php  →  nilai literal dalam config/*.php
```

Fail seperti `config/app.php` membaca `.env` dahulu, kemudian `installed.php`, dan hanya menggunakan nilai lalai yang tertulis dalam fail jika kedua-duanya tiada. Apa yang diubah pada halaman «Tetapan» dalam panel pentadbir disimpan ke jadual `site_settings` dalam pangkalan data, dengan keutamaan **lebih tinggi** daripada tiga lapisan di atas (ini adalah tindihan masa jalan).

## Apa yang diuruskan oleh setiap tiga tempat

| Tempat | Siapa yang mengubah | Masuk git atau tidak |
| --- | --- | --- |
| `.env` | operasi (ops), manual | tidak (disekat oleh `.gitignore`) |
| `config/installed.php` | dijana pemasang, kemudian diubah manual | tidak (dikecualikan semasa penggunaan) |
| `config/*.php` | pembangun / pentadbir tapak mengubah nilai lalai | ya |
| `config/autoupdate.php` | pentadbir tapak mengonfigurasi sumber kemas kini / sandaran / jadual | templat ya; versi yang diubah tapak dikekalkan semasa naik taraf |
| `config/passwords.php` | algoritma hash kata laluan / parameter / polisi naik taraf | templat ya; versi yang diubah tapak dikekalkan semasa naik taraf |
| «Tetapan» panel pentadbir | pentadbir tapak | ke dalam pangkalan data |

**Kecualikan `config/installed.php` dan `.env` semasa naik taraf**, jika tidak ia sama seperti memasang semula; tapak yang mengubah `config/autoupdate.php` juga patut mengecualikannya (kemas kini automatik tidak menimpa fail itu sendiri).

Fail konfigurasi pilihan (`genders.php`, `countries.php`, `consent-age*.php`, `email-policy.php`, `identity-providers.php`, `plugins.php`, `skins.php`, `brand.php`, `autoupdate.php`, `passwords.php`, `assets.php`) **apabila tiada menggunakan nilai lalai terbina** tanpa ralat; `config/app.php` (termasuk sambungan pangkalan data) dan `installed.php` tetap wajib.

## Pengubahsuaian setempat tapak: `config/NomenModification.php`

Jika tidak mahu menulis pemalam untuk perubahan kecil, letakkan kod dalam fail ini. Ia berjalan selepas pemalam dimuat dan boleh menggunakan `Nomen\Src\Hooks::add()` dan `Nomen\Src\Nav::add()` terus — cangkuk dan navigasi berfungsi sama seperti dalam pemalam. Naik taraf tidak menimpanya (seperti fail `config/*.php` lain, versi tapak dikekalkan).

```php
use Nomen\Src\Hooks;

Hooks::add('oauth.scopes', static function (array $scopes): array {
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
});
```

Item navigasi didaftarkan sebelum navigasi teras; item yang sama nama dengan item teras diambil alih oleh teras. Untuk mengubah teks / keterlihatan item navigasi teras, gunakan cangkuk `nav.items`. Fail ini berjalan pada awal permintaan; jangan letak output, kerja berat, atau logik yang bergantung pada status log masuk di dalamnya.

## Domain luaran untuk aset muat naik

Avatar, ikon aplikasi dan log masuk serta lampiran pemulihan akaun menggunakan `/assets/...` laman ini secara lalai. Untuk membiarkan pelayar memuatkan fail ini dari domain lain, konfigurkannya dalam `config/assets.php`:

```php
return [
    'base_url' => 'https://static.example.com',
    'types' => [
        // 'avatars' => 'https://avatars.example.com/u',
    ],
];
```

`base_url` hanya menukar domain dan mengekalkan laluan `/assets/<type>/...`; `types` menggantikan keseluruhan awalan untuk satu jenis (jika tidak, `base_url` digunakan). Nomen hanya mengubah pautan yang dikeluarkan; **fail masih kekal di laman ini**: anda perlu menyalin (mirror), reverse-proxy atau menyegerakkan folder berkaitan di bawah `public/assets/` ke domain itu, termasuk fail baharu dimuat naik, jika tidak akan 404. HTTPS disyorkan untuk domain luaran: CSP lalai `img-src` hanya membenarkan `https:`; domain http akan disekat pelayar selepas beralih ke enforce. Avatar yang sudah berupa pautan `http(s)://` dikekalkan dan tidak menggunakan domain luaran. Pemalam boleh menimpa URL dengan cangkuk `asset.*`; lihat rujukan cangkuk.

## .env

```env
APP_URL=https://id.example.com
APP_PEPPER=<64 aksara rawak>
APP_DEBUG=0
APP_LANGUAGE=zh-hans

DB_DRIVER=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=nomen
DB_USER=nomen
DB_PASS=<kata laluan>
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
SMTP_PASSWORD=<kata laluan>
SMTP_FROM_EMAIL=noreply@example.com
SMTP_FROM_NAME=Example
SMTP_ENCRYPTION=tls

DEFAULT_SKIN=nomen-2026
FEATURE_GUARDIANS=0
FEATURE_COUNTRY=0
```

**`.env` dalam CRLF tidak menjadi masalah** (dipotong semasa menghurai), tetapi jangan letak ruang dalam nilai di luar tanda petik.

## installed.php

Apa yang ditulis pemasang, lebih kurang:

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
    'pepper' => '<64 aksara rawak>',
    'secret' => '<rawak>',
    'smtp'   => ['host' => '', 'port' => 587, 'username' => '', 'password' => '',
                 'from_email' => '', 'from_name' => '', 'encryption' => 'tls'],
];
```

Beberapa kunci yang mudah terlepas pandang:

| Kunci | Keterangan |
| --- | --- |
| `app.base_url` | canonical, `redirect_uri` OAuth dan pautan mel semuanya menggunakannya — **menukar domain wajib menukar di sini** |
| `app.pretty_urls` | `false` menggunakan `index.php?page=`; setkan ini apabila URL cantik belum dikonfigurasi |
| `app.features` | dua ciri pilihan `guardians` / `country`, mati secara lalai |
| `pepper` | mengambil bahagian dalam hashing kata laluan; **jangan sekali-kali menukarnya selepas wujud pengguna** |
| `redis.db` | apabila beberapa program berkongsi satu Redis, beri setiap tapak pangkalan data sendiri |

## config/\*.php

Penjelasan terperinci setiap kunci setiap fail ada di halamannya sendiri dalam [rujukan konfigurasi](config/index.nomen). Di sini hanya cara mengubahnya:

```php
// config/brand.php: ubah nilai lalai
'name' => \Nomen\Src\Env::get('BRAND_NAME') ?: ($app['name'] ?? 'Nomen'),
```

Mengubah literal di sini hanya mempengaruhi kes «kedua-dua lapisan pertama tidak wujud». Nilai yang sudah ditetapkan dalam panel pentadbir tidak ditimpa semula.

## Tetapan pentadbir

Panel pentadbir ← halaman «Tetapan», ditulis ke `site_settings`:

| Kunci | Keterangan |
| --- | --- |
| `security.login_2fa` | polisi pengesahan dua langkah seluruh tapak |
| `cache.backend` | backend cache |
| `api.nomen_api` | suis utama API tapak |
| `homepage.*` | mod laman utama, tajuk, butang, pautan |
| `login.method_*` | suis untuk lima kaedah log masuk |
| `security.2fa_method_*` | suis untuk kaedah pengesahan dua langkah (`oauth_<slug>` sepadan dengan penyedia pihak ketiga) |

Perubahan pentadbir berkuat kuasa **serta-merta** (permintaan berikutnya membaca pangkalan data); tiada reload PHP diperlukan.

## Bila perubahan berkuat kuasa

| Apa yang diubah | Cara berkuat kuasa |
| --- | --- |
| `.env` / `config/*.php` | permintaan berikutnya. Jika opcache aktif dan semakan cap masa mati, reload PHP-FPM |
| Tetapan pentadbir | permintaan berikutnya |
| Frontend `frontend/` | bina semula (`npm run build`); tiada apa perlu dilakukan jika digunakan dari pakej keluaran |
| Kulit / pemalam | permintaan berikutnya |
| nginx | `nginx -t` dahulu, kemudian `reload` |

## Mengesahkan konfigurasi berkuat kuasa

```bash
# Versi yang sebenarnya berjalan di tapak ini
curl -s https://your-site.example/api/version

# Sumber keluaran rasmi (pemalam official; hanya tapak rasmi yang ada)
curl -s https://nomenid.org/official-api/releases/latest

# Halaman versi memaparkan nama tapak, kulit dan bahasa
curl -s https://your-site.example/special/version | grep -o '<title>[^<]*'
```

Apabila konfigurasi yang salah menyebabkan tapak tidak dapat dimulakan, aktifkan `APP_DEBUG=1` buat sementara (**matikan sebaik selesai mengesahkan**) untuk melihat fail dan baris yang mana.

## Perangkap

- **Menukar `config/app.php` tetapi tiada kesan**: ada kunci dengan nama sama dalam `.env` atau `installed.php` (keutamaan lebih tinggi).
- **Menukar domain hanya dalam nginx**: `base_url` tidak diubah, jadi panggil balik log masuk dan pautan mel semuanya menunjuk ke domain lama.
- **`config('app.pepper')` tidak memulangkan apa-apa**: fail konfigurasi disertakan sepenuhnya dengan `require`; baca kunci dengan `$config['pepper']`.
- **`installed.php` ditimpa pakej naik taraf**: ia sama seperti memasang semula — pangkalan data tidak bersambung dan `pepper` berubah.

## Senarai semak

- [ ] `.env` dan `installed.php` kedua-duanya dalam sandaran
- [ ] `base_url` sepadan dengan alamat sebenar (termasuk https)
- [ ] `APP_PEPPER` disimpan di tempat selamat
- [ ] `APP_DEBUG` mati dalam pengeluaran
- [ ] Selepas mengubah konfigurasi, disahkan dengan `/api/version`
