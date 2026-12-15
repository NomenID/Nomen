<h1>Pemasangan</h1>

Dua cara pemasangan: panduan web (disyorkan) dan baris arahan. Selepas pemasangan ada beberapa perkara yang wajib dilakukan; melangkauinya akan meninggalkan masalah.

## Keperluan persekitaran

| Item | Keperluan | Arahan semakan |
| --- | --- | --- |
| PHP | 8.1.X~PHP 8.5.X | `php -v` |
| Ekstensi | `openssl`, `mbstring`, `pdo_mysql` atau `pdo_sqlite` | `php -m` |
| Ekstensi pilihan | `gd`, `fileinfo`, `curl`, `redis` | sama seperti di atas |
| Pangkalan data | MySQL 5.7+ / MariaDB 10.3+ / SQLite 3.35+ | `mysql -V` |
| Pelayan web | nginx (Apache juga boleh; contohnya ialah nginx) | — |

Ekstensi pilihan yang tiada menyebabkan **penurunan taraf**, bukan ralat: tanpa `gd` muat naik avatar bertukar menjadi memasukkan pautan, tanpa `fileinfo` keputusan dibuat berdasarkan sambungan fail, tanpa `redis` sesi dan cache kembali kepada fail. `php bin/nomen doctor` menyenaraikan keupayaan yang tersedia pada masa ini.

Argon2 juga pilihan: jika PHP dibina tanpa Argon2, kata laluan bertukar secara automatik kepada bcrypt, dengan satu baris `[SECURITY] konfigurasi cincang kata laluan diturunkan tarafnya` dalam log. Pada hos yang kekurangan memori, anda boleh menetapkan `memory_cost` kepada 19456 (19 MiB) dalam `config/passwords.php` dan terus menggunakan Argon2id.

## 1. Letakkan fail

```bash
cd /www/wwwroot
unzip nomen-<version>.zip -d nomenid
```

**Arahkan web root ke `public/`, bukan ke akar projek.** Jika tersilap arah, `config/` dan `data/` semuanya boleh dimuat turun.

```nginx
root /www/wwwroot/nomenid/public;
index index.php;

location / {
    try_files $uri $uri/ /index.php$is_args$args;
}

location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}

location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

Tanpa `try_files` hanya halaman utama yang terbuka; tanpa `/plugin-assets/` semua gaya plugin hilang; tanpa `/.well-known/` dokumen penemuan OIDC menjadi 404.

## 2. Kebenaran

```bash
chown -R www:www /www/wwwroot/nomenid
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
chmod -R 775 data public/assets/avatars public/assets/recovery public/assets/develops
```

Fail yang diekstrak daripada pakej keluaran selalunya 666; **mesti ditukar kepada 644**, jika tidak panel dan skrip tidak boleh mengubahnya, dan ia mungkin dianggap sebagai fail boleh laksana.

## 3. Jalankan panduan pemasangan

Buka akar tapak dalam pelayar; ia akan 302 ke `/nomen-install/`. Langkahnya:

1. **Semakan persekitaran**: ekstensi, kebenaran tulis direktori, versi PHP. Baiki yang merah dahulu.
1. **Pangkalan data**: isi hos, nama pangkalan data, akaun, kata laluan. **Gunakan akaun khusus untuk pangkalan data ini, bukan root**.
1. **Maklumat tapak**: nama tapak, alamat (bermula dengan `https://`, tanpa garis miring di hujung), bahasa lalai, sama ada pertukaran bahasa dibenarkan. Langkah ini juga ada suis "alamat pendek" — matikan jika pelayan tidak dikonfigurasi dengan tulis semula URL cantik.
1. **Pentadbir**: akaun, e-mel, kata laluan.
1. **Ekstensi**: tandakan plugin yang hendak diaktifkan.
1. **E-mel**: SMTP. Boleh dibiarkan kosong, diisi kemudian dalam panel admin.
1. **Pengesahan**: semak sekali lagi, kemudian klik pasang.

Selepas pemasangan, padamkan atau tukar nama `public/nomen-install/` (pilihan, tetapi disyorkan untuk tapak awam).

## 4. Wajib selepas pemasangan

### 1. Tetapkan pepper

```env
APP_PEPPER=<64 aksara rawak>
```

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

**Sebaik sahaja wujud pengguna, pepper tidak boleh diubah lagi**: ia terlibat dalam setiap cincang kata laluan — mengubahnya mengunci semua orang tanpa jalan kembali. Pemasang menjana satu, tetapi **apabila memindahkan tapak lama daripada program lain, sahkan ia telah ditetapkan**. Jika tidak ditetapkan, log ralat menunjukkan `[SECURITY] APP_PEPPER tidak dikonfigurasi`.

### 2. Matikan penyahpepijatan

```env
APP_DEBUG=0
```

### 3. Konfigurasi SMTP

Tanpa itu pun boleh digunakan, cuma tidak menghantar (pengaktifan pendaftaran, pemulihan kata laluan dan notifikasi semuanya dilangkau secara senyap).

### 4. Semak semuanya

```bash
php bin/nomen doctor
php bin/nomen plugins list
curl -s https://your-site.example/api/version
```

`doctor` melaporkan sambungan pangkalan data, kebenaran direktori, pepper dan ekstensi pilihan.

Plugin seperti GeoIP dan carian memerlukan kebergantungan tambahan (geoip2 / mmdb, enjin carian luaran); tanpanya ia tetap berjalan, cuma fungsinya kosong; cara memasangnya ada dalam [plugin rasmi](plugins/index.nomen).

## 5. Pemasangan baris arahan

Tidak mahu panduan web:

```bash
php bin/nomen install
```

Ia bertanya soalan yang sama secara interaktif. Sesuai untuk penggunaan berskrip; selepasnya empat perkara yang sama di atas terpakai.

## 6. Naik taraf

Sejak 1.9.1 disyorkan `bin/nomen deploy`: ia berkongsi peraturan yang sama dengan kemas kini automatik — dry-run dahulu, kemudian selepas pengesahan sandaran automatik, melangkau fail peribadi tapak, dan menjalankan migrasi.

```bash
php bin/nomen deploy /tmp/nomen-<version>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<version>.zip
```

Jika menimpa secara manual:

```bash
# 1. Sandaran
mysqldump --single-transaction -u<user> -p <db> | gzip > /tmp/nomen-db-$(date +%Y%m%d).sql.gz
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz -C /www/wwwroot nomenid

# 2. Ganti fail, kecualikan yang berikut
#    config/installed.php  .env  data/  public/assets/{avatars,recovery,develops}/  config/plugins/
#    config/plugins.php  config/skins.php  public/.user.ini (dikunci oleh chattr +i)
#    config/autoupdate.php (jika anda menukar sumber kemas kini / sandaran / jadual)
#
#    Senarai enabled dalam plugins.php dan skins.php ialah konfigurasi tapak, bukan templat pakej keluaran —
#    ditimpa oleh pakej akan menetapkan semula plugin / kulit yang anda aktifkan kepada lalai.

# 3. Migrasi
php bin/nomen upgrade
php bin/nomen plugins migrate

# 4. Pengesahan
curl -s https://your-site.example/api/version
```

Tapak juga boleh menjalankan [kemas kini automatik](ops/auto-update.nomen) sendiri: ia membuat sandaran pangkalan data dan fail dahulu, kemudian menimpa, memindah dan kembali.

Butiran naik taraf dan "apa yang dikira sebagai perubahan yang merosakkan" ada dalam [keserasian dan naik taraf](internals/compatibility.nomen).

## 7. Menjalankan satu secara setempat

Tanpa nginx pun boleh berjalan; pelayan terbina dalam PHP sudah memadai:

```bash
php -S 127.0.0.1:8002 -t public router.php
```

`router.php` meniru `try_files` nginx:

```php
<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$target = __DIR__ . '/public' . rtrim($path, '/');
if ($path !== '/' && is_file($target)) {
    return false;
}
// Pelayan terbina dalam PHP menetapkan SCRIPT_NAME kepada laluan yang diminta itu sendiri bagi alamat bersambungan;
// di bawah nginx sebenar nilainya ialah /index.php. Tanpa pembetulan ini, /plugin-assets/*.css dan /sitemap.xml menjadi 404.
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
require __DIR__ . '/public/index.php';
```

## Penyelesaian masalah

| Gejala | Punca |
| --- | --- |
| Semua halaman 404, hanya halaman utama yang terbuka | `try_files` tiada |
| Alamat direktori (`/w/`) 404 | `try_files` kehilangan `$uri/` |
| Semua gaya plugin hilang, halaman terbuka | vhost ada `location ~ .*\.(js\|css)?$` yang memintas sebelum PHP; tambah `^~ /plugin-assets/` |
| 500 dengan `[nomen] [xxxxxxxx]` dalam log | grep log ralat dengan nombor itu |
| Sentiasa 302 ke `/nomen-install/` | `config/installed.php` belum dijana; pemasangan belum selesai |
| Tiada siapa boleh log masuk | pepper berubah, atau pangkalan data dan `installed.php` tidak sepadan |
| Bahasa Cina menjadi tanda tanya | sambungan pangkalan data bukan utf8mb4 |

## Senarai semak

- [ ] root menunjuk ke `public/`
- [ ] `try_files` membawa `$uri/`; `/plugin-assets/` dan `/.well-known/` dibenarkan lalu
- [ ] Pemilik fail `www:www`, 644; direktori yang boleh ditulis 775
- [ ] `APP_PEPPER` ialah nilai rawak yang disimpan di tempat selamat
- [ ] `APP_DEBUG` dimatikan
- [ ] SMTP dikonfigurasi (atau memang tidak akan menghantar)
- [ ] `/api/version` membalas
- [ ] Skrip sandaran dijadualkan
