<p>
  <img src="https://nomenid.org/assets/brand/nomen-icon.svg" alt="Nomen" width="96" loading="lazy">
</p>

<h1>Nomen</h1>

Galaksi akun yang bebas.

Nomen adalah perangkat lunak bebas untuk membuat sistem akun bagi situs Anda: pendaftaran, masuk, dan otorisasi semuanya ditangani olehnya. Setelah Anda men-deploy satu instans, beberapa situs dapat berbagi sistem akun yang sama; pengguna hanya perlu mengingat satu identitas dan tidak perlu mendaftar ulang di setiap situs.

Data akun tersimpan di server Anda sendiri, tidak melalui pihak ketiga. Kode dirilis di bawah GPL-3.0-only; Anda dapat men-deploy, memodifikasi, dan mendistribusikannya sendiri.

Tumpukan teknologinya adalah PHP + MySQL / MariaDB / SQLite.

## Instans resmi

- [nomenid.org](https://nomenid.org/): situs resmi, dengan dokumentasi dalam situs (`/w`), unduhan, dan informasi versi
- [id.caellab.com](https://id.caellab.com/)

Kedua instans memakai inti yang sama.

## Cara kerjanya

Nomen hanya mengurus akun dan identitas; situs yang terhubung mengurus bisnisnya masing-masing. Saat pengguna masuk di situs A, mereka diarahkan ke Nomen untuk menyelesaikan autentikasi, lalu kembali ke situs A dengan hasilnya; ketika pergi ke situs B, identitas yang sudah masuk bisa langsung dipakai.

Situs terhubung dengan Nomen melalui OAuth 2.0. Klien OIDC standar juga bisa langsung terhubung dengan membaca dokumen discovery (`/.well-known/openid-configuration`).

```
            Nomen
        （账号 / 身份）
             │
     ┌───────┼───────┐
   站点 A   站点 B   应用 C
```

Menggunakan Nomen atau tidak, dan apakah berbagi akun dengan situs lain, semuanya diputuskan oleh pengelola situs itu sendiri.

## Mulai cepat

1. Unduh versi yang sesuai dari [paket rilis](https://dl.caellab.com/file/nomen/) dan ekstrak ke direktori situs
1. Arahkan Web Root ke `public/`
1. Kunjungi situs dan ikuti panduan instalasi sampai selesai

Instalasi juga bisa dilakukan lewat baris perintah: `php bin/nomen install`.

Setelah instalasi selesai dan setelah setiap upgrade selesai, nama host situs, nomor versi, dan jenis peristiwa (instal / upgrade) dilaporkan sekali ke nomenid.org; situs yang diinstal secara lokal atau di jaringan internal tidak mengirim laporan ini. Jika tidak ingin melaporkan, setel `enabled` di `config/report.php` menjadi `false`; bisa dilakukan sebelum instalasi atau sebelum upgrade.

Nginx perlu aturan rewrite; untuk lingkungan server, tugas terjadwal, dan upgrade, lihat [Deploy](#部署) di bawah; detail lainnya ada di [INSTALL.nomen](INSTALL.nomen).

## Fitur

**Akun**

- Satu nama pengguna dapat dikaitkan dengan maksimal 5 email, salah satunya dapat dijadikan email utama
- Enam metode masuk: kata sandi, kode verifikasi email, kunci sementara, Passkey (WebAuthn), login pihak ketiga, dan login QR
- Login pihak ketiga mendukung GitHub, Google, Microsoft, dan CaelLabID; penyedia OAuth 2.0 standar apa pun juga bisa dihubungkan
- Status masuk bertahan 30 hari secara default dan diperpanjang setiap kali digunakan, maksimal 90 hari. Jika mencentang “Ini perangkat publik”, sesi hanya berlaku dalam sesi browser tersebut
- Perangkat aktif dapat dilihat, dan sesi tertentu dapat diakhiri satu per satu
- Avatar, bahasa, preferensi skin, pengelolaan email, ubah kata sandi, dan hapus akun

**Keamanan**

- Login tanpa kata sandi dengan Passkey; verifikasi dua langkah dapat memakai TOTP, kode verifikasi email, kata sandi akun, atau login pihak ketiga yang diaktifkan, dan kode pemulihan selalu tersedia
- Metode masuk dan metode verifikasi dua langkah bisa diaktifkan/dimatikan satu per satu di panel admin; metode masuk default juga dapat ditentukan untuk situs, dan plugin dapat mendaftarkan metode masuk baru
- Jika kredensial terlupa, ada proses banding: pengguna mengirimkan permohonan, administrator meninjaunya, lalu setelah disetujui tautan pemulihan sekali pakai dikirim
- CAPTCHA aritmetika, pembatasan laju login dan API, CSP, dan header respons keamanan lainnya

**Identitas dan API eksternal**

- Alur kode otorisasi OAuth 2.0; PKCE hanya menerima S256
- OpenID Connect: `/oidc/jwks.json`; id\_token menyertakan nonce
- `/api/userinfo` mengembalikan `sub`, nama pengguna, nama tampilan, avatar, dan email sesuai scope
- Pengembang dapat membuat aplikasi sendiri di platform terbuka dan mengonfigurasi URL callback serta scope
- API situs hanya-baca: `/nomen-api`
- Kunci Bot (opsional): menerbitkan kunci terbatas untuk skrip, CI, dan situs yang terhubung, dengan otorisasi per platform dan scope; whitelist situs dan masa berlaku dapat diatur, dan kunci dapat dicabut kapan saja

**Perlindungan keluarga dan anak di bawah umur (opsional)**

- Mekanisme persetujuan orang tua; email orang tua perlu diisi
- Orang tua dapat mereset kata sandi anak dan mengunci akun untuk sementara, tetapi tidak dapat melihat data pribadi anak lainnya
- Sesuai negara atau wilayah yang dipilih saat pendaftaran, aturan usia persetujuan setempat diterapkan

**Dokumentasi dan pencarian**

- Halaman dokumentasi bawaan: isi dapat ditulis dalam Markdown atau NomenCode; dilengkapi daftar isi, sidebar pohon halaman, dan halaman sebelumnya/berikutnya; setiap perubahan disimpan sebagai snapshot dan dapat dibandingkan baris per baris. Dokumentasi dapat diimpor, dan sitemap dihasilkan otomatis
- Pencarian situs secara default mencari di database; dapat diganti ke Meilisearch, OpenSearch, atau Elasticsearch
- Notifikasi dalam situs

**Manajemen dan operasional**

- Panel admin satu halaman berbasis Vue: pengguna, aplikasi, integrasi, tiket pemulihan, izin, log, terminal, pengaturan situs, dan halaman plugin
- Izin panel admin diberikan per grup: beri kemampuan kepada grup di halaman “Izin”, centang grup di detail pengguna, dan menu serta API ikut berlaku bersamaan
- Menginstal pembaruan, menjalankan tugas terjadwal, membersihkan log, menghapus akun apa pun, dan membuka terminal — kemampuan ini tidak tercakup oleh wildcard `*` dan harus diberikan terpisah kepada grup; grup `superadmin` memiliki semuanya, dan administrator yang dibuat saat instalasi berada di grup tersebut
- Administrator dengan izin terminal dapat mengetik `sudo` di halaman “Terminal” panel admin untuk masuk ke Nomen Sudo Mode: buka tautan verifikasi — Passkey, TOTP, kode verifikasi email, atau kata sandi semuanya bisa. Di server, `php bin/nomen sudo` membuka set perintah yang sama
- Panel admin dapat langsung membuat akun dan mereset kata sandi, serta mematikan verifikasi dua langkah akun tertentu; akun yang Anda buat sendiri dan berusia kurang dari 3 hari dapat dihapus, sisanya dihapus di Nomen Sudo Mode
- Log aktivitas dibagi menjadi empat tingkat berdasarkan tingkat keparahannya; dapat difilter berdasarkan tingkat, jenis, pelaku, dan target; perbandingan sebelum/sesudah untuk setiap kolom dapat dilihat, dan dapat diekspor ke CSV
- Pemeriksaan kesehatan situs: PHP dan ekstensi, database, izin direktori, cron, email, cache, pembaruan, disk, dll.; plugin dapat menambahkan item pemeriksaan
- Kartu aktivitas/berita di halaman ringkasan dapat diurutkan naik-turun, dan disimpan per administrator
- Tugas terjadwal hanya memerlukan satu baris cron. Tanpa cron pun penggunaan tidak terganggu; tugas terjadwal hanya tidak berjalan sesuai jadwal
- Pembaruan otomatis di panel admin: aktif secara default, hanya versi patch yang diinstal otomatis; database dan file dicadangkan sebelum pembaruan, rollback otomatis jika gagal, dan paket rilis resmi diverifikasi tanda tangannya
- Cache mendukung Redis, file, dan database; jika Redis tidak terhubung, otomatis beralih ke cadangan
- Judul, tombol, dan template beranda dapat diubah di panel admin; halaman dalam situs tertentu juga bisa langsung ditunjuk sebagai beranda

**Antarmuka dan ekstensi**

- 25 bahasa antarmuka; bahasa default dan izin pengguna untuk berpindah bahasa ditentukan oleh pemilik situs
- Skin dapat diganti; paket menyertakan dua skin, dan Anda juga bisa menulis sendiri; pengguna dapat memilih skin di pengaturan
- Fitur diperluas melalui plugin
- Nama situs, ikon, hak cipta, footer, dan tautan legal semuanya dapat dikonfigurasi

Sebagian fitur dinonaktifkan secara default; Anda dapat memilihnya saat instalasi, atau mengubah `config/installed.php` setelah instalasi selesai.

---

## Deploy

### Lingkungan

| Komponen | Persyaratan |
| --- | --- |
| PHP | 8.1.X~PHP 8.5.X |
| Database | MySQL 8+, MariaDB 10.6+, atau SQLite 3.35+ — pilih salah satu |
| Composer | Hanya diperlukan saat deploy dari sumber; paket rilis sudah menyertakan `vendor/` |
| Redis | Opsional; untuk pembatasan laju, cache, dan mengeluarkan sesi di perangkat lain |
| Node.js | 20.19+ atau 22.12+; hanya diperlukan saat mengubah frontend |

### Nginx

Perlu menambahkan aturan rewrite:

```nginx
location / {
    try_files $uri $uri/ /index.php$is_args$args;
}
```

Tanpa aturan ini, biasanya hanya beranda yang bisa dibuka. Jika server tidak dapat mengubah aturan rewrite, Anda bisa mematikan “URL pendek” di panduan instalasi dan menggunakan alamat berbentuk `index.php?page=…`.

Persiapan database, izin direktori, email, GeoIP, dan pemecahan masalah ada di [INSTALL.nomen](INSTALL.nomen).

### Tugas terjadwal

Semuanya tetap berfungsi tanpa cron, tetapi pra-generasi sitemap Pages, tugas terjadwal plugin, dan pemeriksaan pembaruan otomatis bergantung padanya. Cukup tambahkan satu baris:

```cron
* * * * * php /path/to/nomen/bin/nomen schedule run >/dev/null 2>&1
```

Di panel 宝塔, tambahkan melalui “Tugas terjadwal → Skrip Shell” dan pilih interval setiap menit.

Tanpa cron, sitemap dihitung saat diminta, dan tugas plugin dapat dijalankan manual di panel admin.

### Upgrade

Sejak 1.9.1, disarankan menggunakan `bin/nomen deploy` untuk menginstal paket lokal: ia melakukan dry-run terlebih dahulu, lalu setelah dikonfirmasi otomatis mencadangkan, melewati file privat situs, dan menjalankan migrasi.

```bash
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<版本>.zip
```

Menimpa secara manual juga bisa; pastikan untuk mempertahankan hal-hal berikut:

- `config/installed.php`
- `.env`
- `data/`
- Direktori unggahan

Jika deploy dengan Git, cukup `git pull`. Setelah memperbarui kode, jalankan:

```bash
php bin/nomen upgrade
php bin/nomen doctor
```

Deploy dari sumber juga perlu menjalankan `composer install --no-dev` terlebih dahulu. `upgrade` menjalankan migrasi database inti dan plugin; persyaratan pencadangan sebelum upgrade ada di [dokumen upgrade](INSTALL.nomen#升级).

Untuk situs dengan pembaruan otomatis aktif, langkah-langkah ini diselesaikan sendiri oleh panel admin.

### Dukungan versi

Sejak 1.20, setiap versi minor (x.y) memiliki periode dukungan tetap, dihitung sejak hari rilis x.y.0:

| Tahap | Pembaruan yang diterima | Durasi |
| --- | --- | --- |
| Dukungan fitur | Perbaikan, fitur kecil, perbaikan keamanan | 1 bulan |
| Dukungan keamanan | Hanya perbaikan keamanan | Hingga 6 bulan setelah rilis |

Tanggalnya ditetapkan saat rilis; hanya bisa diundur, tidak dimajukan. Versi minor dirilis kira-kira satu per bulan.

Dukungan fitur untuk 1.11 hingga 1.17 sudah berakhir; dukungan keamanan berlaku hingga 6 bulan setelah rilis masing-masing. Semua versi sebelum 1.11 sudah tidak didukung. Tanggal untuk setiap jalur ada di [siklus dukungan versi](docs/ops/version-lifecycle.nomen).

Tetap menggunakan versi yang tidak lagi didukung berarti tidak menerima perbaikan keamanan. Item “Dukungan Nomen” di “Kesehatan situs” pada panel admin menampilkan status versi saat ini.

---

## Operasional

`bin/nomen` adalah titik masuk baris perintah yang tidak bergantung pada lingkungan web. Dokumentasi lengkap ada di [docs/cli.nomen](docs/cli.nomen); berikut beberapa yang umum dipakai:

| Perintah | Fungsi |
| --- | --- |
| `install` | Instalasi interaktif: membuat database, mengimpor tabel, membuat administrator, dan menulis `config/installed.php` |
| `upgrade` | Dijalankan setelah menimpa file versi baru: migrasi inti + migrasi plugin |
| `plugins enable <插件>` | Mengaktifkan plugin: menjalankan migrasi, mengeksekusi callback instalasi, dan menulis `config/plugins.php` |
| `deploy <包.zip> [--dry-run]` | Menginstal paket rilis lokal: dry-run, pencadangan, melewati file privat situs, menjalankan migrasi |
| `doctor` | Pemeriksaan mandiri: ekstensi, direktori yang dapat ditulis, konfigurasi, koneksi database, migrasi yang tertunda |
| `backup [目录]` | Mencadangkan database; secara default disimpan di `data/backups/` |
| `restore <文件>` | Memulihkan dari cadangan; sebelum memulihkan, database saat ini dicadangkan sekali lagi |
| `user:passwd <账号>` | Langsung mengubah kata sandi; sekaligus mencabut token pengguna tersebut |
| `auth:reset` | Jika semua metode masuk dimatikan dan panel admin tidak bisa dimasuki, gunakan perintah ini untuk memulihkan pengaturan default |
| `sudo [--as <账号>]` | Terminal baris perintah untuk masuk ke Nomen Sudo Mode; berbagi set perintah yang sama dengan terminal panel admin |
| `schedule run` / `schedule list` | Menjalankan tugas yang waktunya tiba / melihat tugas dan waktu berjalan berikutnya |
| `hooks [事件]` | Melihat siapa yang berlangganan pada hook dan hook apa saja yang dideklarasikan plugin |
| `update status` / `check` / `run` / `reset` | Pembaruan otomatis: memeriksa status, memeriksa versi baru, langsung menginstal, membersihkan catatan kegagalan |

Selain itu ada juga `migrate`, `user:grant-superadmin` / `user:revoke-superadmin`, `group:assign` / `group:remove`, `perms:list`, dan lainnya; lihat dokumentasi baris perintah.

Ekspor database dengan `php bin/nomen backup`; untuk file, cadangkan langsung direktori situs — cache dan file sementara dapat dikecualikan. Prosedur lengkapnya ada di [Cadangan dan pemulihan](docs/integrate/backup-restore.nomen).

Pemeriksaan kesehatan ada di halaman “Kesehatan situs” pada panel admin; bisa juga diminta melalui `GET /api/admin/site-health`. Lokasi log dan alamat probe ada di [Operasional harian](docs/ops/maintenance.nomen) dan [Log dan pemantauan](docs/ops/logs.nomen).

---

## Pengembangan dan ekstensi

Tambah fitur dengan menulis plugin dan ganti antarmuka dengan menulis skin; keduanya tidak perlu menyentuh kode inti.

### Plugin

Plugin diletakkan di `plugins/<slug>/` dan dijelaskan dengan `plugin.json`. Setelah direktori ditempatkan, jalankan `php bin/nomen plugins enable <slug>` — perintah ini menjalankan migrasi, mengeksekusi callback instalasi, dan menuliskannya ke `config/plugins.php`; begitu juga dengan `plugins list`, `plugins disable`, dan `plugins uninstall`.

Plugin terhubung ke inti melalui hook; manifest dapat mendeklarasikan izin, pengaturan, aset statis, tugas terjadwal, dan callback siklus hidup; `php bin/nomen hooks` menampilkan hubungan langganan saat ini.

Paket rilis menyertakan tujuh plugin:

| Plugin | Tercentang default saat instalasi | Kegunaan |
| --- | --- | --- |
| [`pages`](https://github.com/NomenID/plugin-pages) | Ya | Dokumentasi dalam situs |
| [`open-platform`](https://github.com/NomenID/plugin-open-platform) | Ya | Platform terbuka pengembang |
| [`qr-login`](https://github.com/NomenID/plugin-qr-login) | Ya | Login QR: gunakan akun yang sudah masuk di ponsel untuk memindai kode QR di komputer |
| [`totp-qr`](https://github.com/NomenID/plugin-totp-qr) | Ya, kecuali instalasi lewat baris perintah | Membuat kode QR verifikasi dua langkah secara lokal |
| [`geoip`](https://github.com/NomenID/plugin-geoip) | Tidak | Mencari negara dan lokasi berdasarkan IP (perlu menginstal geoip2 dan mmdb sendiri) |
| [`search`](https://github.com/NomenID/plugin-search) | Tidak | Pencarian situs |
| [`api-code`](https://github.com/NomenID/plugin-api-code) | Tidak | Pengikatan pengidentifikasi; kirim kode lewat antarmuka HTTP untuk login |

Masih ada tiga plugin lain yang tidak disertakan dalam paket; instal sendiri jika diperlukan: `attribution` (mencatat sumber pendaftaran), `quick-central-login` (aplikasi pihak pertama login tanpa konfirmasi), `site-notice` (pita pemberitahuan di halaman masuk/daftar).

Dokumentasi pengembangan: [Pengembangan plugin](docs/plugin-dev/index.nomen)

### Skin

Skin diletakkan di `skins/<slug>/` dan dijelaskan dengan `skin.json`; skin dapat menimpa template apa pun, sehingga seluruh tampilan sistem akun bisa diubah. Skin resmi dirilis terpisah, dan paket rilis menyertakan dua skin:

| Skin | Keterangan |
| --- | --- |
| [`nomen-2026`](https://github.com/NomenID/skin-nomen-2026) | Skin default (disertakan dalam paket) |
| [`nomen-2027`](https://github.com/NomenID/skin-nomen-2027) | Disertakan dalam paket; setelah terpasang bisa dipilih di pengaturan; terang/gelap mengikuti sistem, dengan latar belakang bertabur bintang |
| [`nomen-ssr`](https://github.com/NomenID/skin-nomen-ssr) | Skin ringan (perlu instalasi manual) |

Dokumentasi pengembangan: [Pengembangan skin](docs/skin-dev/index.nomen)

### Frontend dan pengujian

Frontend memakai Vue 3 + Vite; kode sumbernya ada di `frontend/`, dan hasil build dikeluarkan ke `public/assets/dist/`. Jika deploy dari paket rilis, Anda tidak perlu membangun sendiri.

```bash
cd frontend
npm install
npm run build
```

Pengujian tidak memerlukan dependensi Composer; mencakup logika inti seperti TOTP, UNID, kode verifikasi, OIDC, dan lainnya:

```bash
php tests/run.php
```

### Struktur direktori

| Path | Isi |
| --- | --- |
| `src/` | Kelas inti: routing, sesi, database, email, i18n, cache, log aktivitas |
| `controllers/` `templates/` | Pemrosesan permintaan dan template PHP |
| `frontend/` | Kode sumber frontend Vue + Vite |
| `public/` | Direktori root web |
| `bin/nomen` | Alat baris perintah |
| `database/` | Struktur tabel, migrasi, data seed |
| `config/` | Konfigurasi aplikasi, brand, email, platform terbuka, dll. |
| `locales/` | Entri bahasa inti untuk 25 bahasa (entri plugin dan skin ada di `i18n/` masing-masing) |
| `plugins/` `skins/` | Plugin dan skin |
| `docs/` | Dokumentasi yang disertakan dalam paket |
| `tests/` | Pengujian |
| `code-scripts/` | Skrip build dan pembuatan dokumentasi (tidak masuk paket rilis) |
| `scripts/` | Skrip backend: antrean email notifikasi, pengisian ulang indeks sesi |

---

## Dokumentasi

- [Dokumentasi dalam situs](https://nomenid.org/w): instalasi, konfigurasi, pengembangan ekstensi, operasional
- [docs/README.nomen](docs/README.nomen): daftar isi dan urutan baca dokumentasi dalam paket
- [INSTALL.nomen](INSTALL.nomen): instalasi, deploy, upgrade
- [Kunci Bot](docs/ops/bot-keys.nomen): menerbitkan kunci terbatas untuk skrip dan situs eksternal
- [Log perubahan](https://nomenid.org/w/changelog) dan [GitHub Releases](https://github.com/NomenID/Nomen/releases): apa yang berubah di setiap versi, beserta unduhan
- [SECURITY.nomen](SECURITY.nomen): pelaporan kerentanan keamanan

File sumber dokumentasi ditulis dengan NomenCode (`README.nomen` dan `docs/**/*.nomen`); file `.md` di repositori dihasilkan oleh `php code-scripts/docs-build.php`.

## Masukan dan kontribusi

Masalah, saran, dan koreksi dokumentasi dapat langsung diajukan melalui Issue, atau Anda dapat menghubungi kami melalui [halaman ini](https://caellab.org/who-we-are/contact/).

Jika ini masalah keamanan, silakan baca dulu [SECURITY.nomen](SECURITY.nomen) dan jangan publikasikan secara terbuka.

---

## Lisensi

| Cakupan | Lisensi |
| --- | --- |
| Kode, template, konfigurasi, entri bahasa (repositori inti dan paket rilis) | [GPL-3.0-only](LICENSE) |
| Dokumentasi dan teks bantuan (`docs/`, `README.md`, `INSTALL.md`, dll.) | [CZS v1](LICENSES/CZS-v1.txt) |
| Konten halaman situs resmi [nomenid.org](https://nomenid.org/) (kecuali yang dinyatakan lain) | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |

Perangkat lunak berlisensi GPL-3.0-only — hanya versi 3, tanpa “atau versi yang lebih baru”. Dokumentasi dan teks bantuan menggunakan CaelLab Zero Subject License, Version 1 (CZS v1), dan dokumentasi dalam situs resmi (`/w`) juga dilisensikan di bawah lisensi tersebut.

Kode, plugin, skin, dokumentasi, dan entri bahasa dikerjakan bersama oleh NomenID Team dan kontributor lainnya. Baris hak cipta mencantumkan pemegang hak cipta, bukan daftar lengkap penulis.

### Tentang NOTICE

[NOTICE](NOTICE) bukan lisensi dan tidak menambahkan syarat apa pun; ini hanya sejumlah saran:

- Pertahankan pemberitahuan hak cipta, pemberitahuan lisensi, dan atribusi penulis. Saat mendistribusikan, GPLv3 memang mewajibkannya; jika men-deploy sendiri, itu hanya saran.
- Pertahankan halaman versi `/special/version` — halaman ini mencantumkan atribusi untuk program, PHP, database, pustaka dependensi, plugin, dan skin. Lisensi plugin dan skin masing-masing mungkin mewajibkan menampilkan pemberitahuan; hal ini perlu Anda periksa sendiri.
- Nomen yang tidak diubah boleh tetap disebut Nomen; fork yang kodenya diubah disarankan memakai nama lain. Nama dan logo tidak tercakup lisensi GPLv3; ini hanya permintaan, bukan lisensi merek dagang.
- Setelah didistribusikan, semua kewajiban GPLv3 berlaku kembali: menyediakan kode sumber, mempertahankan pemberitahuan hak cipta dan lisensi, serta menandai modifikasi. Mengganti nama tidak termasuk distribusi dan tidak menghapus kewajiban ini.

“Powered by Nomen” di halaman dapat dimatikan di `config/brand.php` — terserah Anda.

---

Copyright (C) 2025–2026 Yunyun (Wang Yaoze)
