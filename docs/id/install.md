<h1>Instalasi</h1>

Dua cara instalasi: panduan web (disarankan) dan baris perintah. Setelah instalasi ada beberapa hal yang wajib dilakukan; melewatkannya akan meninggalkan masalah.

## Persyaratan lingkungan

| Item | Persyaratan | Perintah pemeriksaan |
| --- | --- | --- |
| PHP | 8.1.X~PHP 8.5.X | `php -v` |
| Ekstensi | `openssl`, `mbstring`, `pdo_mysql` atau `pdo_sqlite` | `php -m` |
| Ekstensi opsional | `gd`, `fileinfo`, `curl`, `redis` | sama seperti di atas |
| Basis data | MySQL 5.7+ / MariaDB 10.3+ / SQLite 3.35+ | `mysql -V` |
| Server web | nginx (Apache juga bisa; contohnya pakai nginx) | — |

Ekstensi opsional yang hilang membuat **penurunan kualitas**, bukan error: tanpa `gd` unggah avatar berubah menjadi isi tautan, tanpa `fileinfo` penentuan berdasarkan ekstensi file, tanpa `redis` sesi dan cache kembali ke file. `php bin/nomen doctor` mencantumkan kemampuan yang tersedia saat ini.

Argon2 juga opsional: jika PHP dibangun tanpa Argon2, kata sandi otomatis beralih ke bcrypt, dengan satu baris `[SECURITY] konfigurasi hash kata sandi diturunkan` di log. Di host dengan memori terbatas Anda bisa mengatur `memory_cost` menjadi 19456 (19 MiB) di `config/passwords.php` dan tetap memakai Argon2id.

## 1. Letakkan file

```bash
cd /www/wwwroot
unzip nomen-<version>.zip -d nomenid
```

**Arahkan web root ke `public/`, bukan ke root proyek.** Jika salah arah, `config/` dan `data/` semuanya bisa diunduh.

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

Tanpa `try_files` hanya beranda yang terbuka; tanpa `/plugin-assets/` semua gaya plugin hilang; tanpa `/.well-known/` dokumen discovery OIDC jadi 404.

## 2. Izin

```bash
chown -R www:www /www/wwwroot/nomenid
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
chmod -R 775 data public/assets/avatars public/assets/recovery public/assets/develops
```

File yang diekstrak dari paket rilis sering kali 666; **harus diubah menjadi 644**, jika tidak panel dan skrip tidak bisa mengubahnya, dan bisa saja diperlakukan sebagai file yang dapat dieksekusi.

## 3. Jalankan panduan instalasi

Buka root situs di browser; akan 302 ke `/nomen-install/`. Langkahnya:

1. **Pemeriksaan lingkungan**: ekstensi, izin tulis direktori, versi PHP. Perbaiki yang merah dulu.
1. **Basis data**: isi host, nama basis data, akun, kata sandi. **Gunakan akun khusus untuk basis data ini, jangan root**.
1. **Informasi situs**: nama situs, alamat (diawali `https://`, tanpa garis miring di akhir), bahasa bawaan, apakah pergantian bahasa diizinkan. Langkah ini juga punya sakelar "alamat pendek" — matikan jika server tidak dikonfigurasi dengan rewrite URL cantik.
1. **Administrator**: akun, email, kata sandi.
1. **Ekstensi**: centang plugin yang ingin diaktifkan.
1. **Email**: SMTP. Bisa dibiarkan kosong, diisi nanti di panel admin.
1. **Konfirmasi**: periksa sekali lagi, lalu klik instal.

Setelah instalasi, hapus atau ubah nama `public/nomen-install/` (opsional, tetapi disarankan untuk situs publik).

## 4. Wajib setelah instalasi

### 1. Atur pepper

```env
APP_PEPPER=<64 karakter acak>
```

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

**Setelah ada pengguna, pepper tidak boleh diubah lagi**: ia ikut dalam setiap hash kata sandi — mengubahnya mengunci semua orang tanpa jalan kembali. Installer membuatkan satu, tetapi **saat memigrasi situs lama dari program lain, pastikan sudah diatur**. Jika tidak diatur, log error menampilkan `[SECURITY] APP_PEPPER tidak dikonfigurasi`.

### 2. Matikan debugging

```env
APP_DEBUG=0
```

### 3. Konfigurasi SMTP

Tanpa itu juga bisa dipakai, hanya tidak mengirim (aktivasi pendaftaran, pemulihan kata sandi dan notifikasi semuanya dilewati diam-diam).

### 4. Periksa semuanya

```bash
php bin/nomen doctor
php bin/nomen plugins list
curl -s https://your-site.example/api/version
```

`doctor` melaporkan koneksi basis data, izin direktori, pepper dan ekstensi opsional.

Plugin seperti GeoIP dan pencarian butuh dependensi tambahan (geoip2 / mmdb, mesin pencari eksternal); tanpa itu tetap berjalan, hanya fiturnya kosong; cara memasangnya ada di [plugin resmi](plugins/index.nomen).

## 5. Instalasi baris perintah

Tidak ingin panduan web:

```bash
php bin/nomen install
```

Ia menanyakan pertanyaan yang sama secara interaktif. Cocok untuk deployment berskrip; setelahnya empat hal yang sama di atas berlaku.

## 6. Peningkatan

Sejak 1.9.1 disarankan `bin/nomen deploy`: ia memakai aturan yang sama dengan pembaruan otomatis — dry-run dulu, lalu setelah konfirmasi backup otomatis, melewati file privat situs, dan menjalankan migrasi.

```bash
php bin/nomen deploy /tmp/nomen-<version>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<version>.zip
```

Jika menimpa secara manual:

```bash
# 1. Backup
mysqldump --single-transaction -u<user> -p <db> | gzip > /tmp/nomen-db-$(date +%Y%m%d).sql.gz
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz -C /www/wwwroot nomenid

# 2. Ganti file, kecualikan ini
#    config/installed.php  .env  data/  public/assets/{avatars,recovery,develops}/  config/plugins/
#    config/plugins.php  config/skins.php  public/.user.ini (dikunci dengan chattr +i)
#    config/autoupdate.php (jika Anda mengubah sumber pembaruan / backup / jadwal)
#
#    Daftar enabled di plugins.php dan skins.php adalah konfigurasi situs, bukan template paket rilis —
#    tertimpa paket akan mengatur ulang plugin / skin yang Anda aktifkan ke bawaan.

# 3. Migrasi
php bin/nomen upgrade
php bin/nomen plugins migrate

# 4. Verifikasi
curl -s https://your-site.example/api/version
```

Situs juga bisa menjalankan [pembaruan otomatis](ops/auto-update.nomen) sendiri: ia membackup basis data dan file dulu, lalu menimpa, memigrasi dan kembali.

Detail peningkatan dan "apa yang dianggap perubahan merusak" ada di [kompatibilitas dan peningkatan](internals/compatibility.nomen).

## 7. Menjalankan satu secara lokal

Tanpa nginx pun bisa jalan; server bawaan PHP sudah cukup:

```bash
php -S 127.0.0.1:8002 -t public router.php
```

`router.php` meniru `try_files` milik nginx:

```php
<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$target = __DIR__ . '/public' . rtrim($path, '/');
if ($path !== '/' && is_file($target)) {
    return false;
}
// Server bawaan PHP mengatur SCRIPT_NAME menjadi jalur yang diminta itu sendiri untuk alamat berekstensi;
// di bawah nginx asli nilainya /index.php. Tanpa perbaikan ini, /plugin-assets/*.css dan /sitemap.xml jadi 404.
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
require __DIR__ . '/public/index.php';
```

## Pemecahan masalah

| Gejala | Penyebab |
| --- | --- |
| Semua halaman 404, hanya beranda yang terbuka | `try_files` hilang |
| Alamat direktori (`/w/`) 404 | `try_files` kehilangan `$uri/` |
| Semua gaya plugin hilang, halaman terbuka | vhost punya `location ~ .*\.(js\|css)?$` yang menangkap sebelum PHP; tambahkan `^~ /plugin-assets/` |
| 500 dengan `[nomen] [xxxxxxxx]` di log | grep log error dengan nomor itu |
| Terus 302 ke `/nomen-install/` | `config/installed.php` belum dibuat; instalasi belum selesai |
| Tidak ada yang bisa masuk | pepper berubah, atau basis data dan `installed.php` tidak cocok |
| Bahasa China jadi tanda tanya | koneksi basis data bukan utf8mb4 |

## Daftar periksa

- [ ] root menunjuk ke `public/`
- [ ] `try_files` membawa `$uri/`; `/plugin-assets/` dan `/.well-known/` diizinkan lewat
- [ ] Pemilik file `www:www`, 644; direktori yang bisa ditulis 775
- [ ] `APP_PEPPER` adalah nilai acak yang disimpan di tempat aman
- [ ] `APP_DEBUG` mati
- [ ] SMTP dikonfigurasi (atau memang tidak akan mengirim)
- [ ] `/api/version` merespons
- [ ] Skrip backup terjadwal
