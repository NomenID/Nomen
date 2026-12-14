<h1>Pembaruan Otomatis</h1>

Pembaruan otomatis aktif secara bawaan: sumber pembaruan mengarah ke sumber rilis resmi, sakelar utama di panel admin aktif secara bawaan, dan setelah penjadwal panel admin berjalan, pengecekan dilakukan setiap 12 jam. Secara bawaan hanya versi digit terakhir (patch) yang dipasang otomatis; digit kedua / pertama hanya memberi tahu. `config/autoupdate.php` milik situs itu sendiri — pembaruan otomatis maupun paket peningkatan tidak akan menimpa versi yang sudah ada.

> ⚠️ **Jika ada kebutuhan khusus, matikan pembaruan otomatis dulu.** Misalnya situs punya direktori khusus, basis data non-standar, direktori unggahan tambahan, atau kebutuhan cadangan khusus: matikan dulu sakelar utama di panel admin, perbaiki `config/autoupdate.php`, jalankan `php bin/nomen update check` untuk memastikan sumber rilis bisa dibaca, lalu putuskan apakah akan mengaktifkannya kembali atau mengubah proses pembaruan. Jangan mengubah konfigurasi sambil menjalankan pembaruan otomatis.

## Sumber Pembaruan

`feed` yang dibiarkan kosong akan memakai sumber rilis resmi; mengisi `'off'` berarti tidak memeriksa pembaruan sama sekali:

```php
// config/autoupdate.php
return [
    'feed' => 'off', // 关掉更新检查；删掉这一项或留空则用官方源
    // ...
];
```

Untuk situs lama yang masih punya `'feed' => ''` di berkas sebelum peningkatan, setelah peningkatan tetap akan memeriksa ke sumber resmi; tidak perlu diubah manual.

Bisa juga ditimpa lewat variabel lingkungan:

```env
NOMEN_UPDATE_FEED=https://nomenid.org/official-api/releases/latest
NOMEN_UPDATE_SCOPE=patch
```

`/api/version` hanya melaporkan versi yang benar-benar berjalan di situs ini. Informasi rilis resmi disediakan oleh plugin `official` di situs resmi melalui `/official-api/releases/latest`; plugin itu membaca `data/releases.json` dari situs resmi. Situs biasa tidak punya antarmuka ini secara bawaan — cukup arahkan `feed` ke alamat resmi (bisa juga diarahkan ke JSON statis berformat sama). Situs resmi perlu memasang dan mengaktifkan plugin `official`; situs biasa tidak. Plugin ini **tidak disertakan dalam paket rilis inti** — antarmuka dan berkas hasilnya ditulis manual di `config/plugins/official.json` milik situs resmi:

```json
{
    "base_path": "/official-api",
    "routes": {
        "releases/latest": "data/releases.json"
    }
}
```

Saat merilis, cukup ubah `data/releases.json`; pluginnya sendiri tidak perlu diubah.

## Cakupan Pembaruan Otomatis yang Diizinkan

`scope` secara bawaan adalah `patch`: **hanya digit terakhir yang boleh berubah** (`1.7.0 → 1.7.1`).

| Nilai | Yang boleh dipasang otomatis |
| --- | --- |
| `patch`（default） | Hanya `x.y.z → x.y.z+1` |
| `minor` | Digit kedua juga boleh (`1.7 → 1.8`) |
| `major` | Digit pertama juga boleh (`1.x → 2.0`) |

Perubahan digit kedua / pertama secara bawaan hanya memberi tahu, tidak dipasang otomatis; untuk melonggarkannya, ubah `scope` secara eksplisit di konfigurasi, atau setel variabel lingkungan `NOMEN_UPDATE_SCOPE`. Ini sejalan dengan cara WordPress "keamanan / versi minor otomatis secara bawaan, versi mayor opt-in", hanya saja bawaan di sini lebih konservatif.

## Prioritas

Sumber rilis membawa satu `priority` untuk setiap rilis:

| Prioritas | Arti | Perilaku |
| --- | --- | --- |
| `security` | Perbaikan keamanan | Melewati jendela pemeliharaan, langsung dipasang |
| `critical` | Masalah serius | Melewati jendela pemeliharaan, langsung dipasang |
| `normal`（default） | Perbaikan rutin | Dipasang dalam jendela pemeliharaan |
| `feature` | Pembaruan fitur | Secara bawaan hanya memberi tahu; baru dipasang otomatis jika `min_priority` disetel ke `feature` |

`min_priority` secara bawaan adalah `normal`, jadi `feature` tidak akan dipasang otomatis.

## Jadwal Sendiri Setiap Situs

Semuanya ditulis di `config/autoupdate.php`:

```php
'interval' => 43200,      // 每 12 小时检查一次（秒）
'check_at' => '03:30',    // 也可以改成每天固定时间；设置后优先于 interval
'window'   => '03:00-05:00', // 维护窗口；支持 23:00-02:00 跨午夜
'window_mode' => 'allow', // allow = 只在窗口内装（白名单）；deny = 窗口内不装（黑名单）
```

Jika `window` dibiarkan kosong, kedua mode tidak membatasi waktu pemasangan (secara bawaan bisa dipasang kapan saja). `window_mode` secara bawaan adalah `allow`, untuk kebalikannya tulis `deny`, misalnya `window => '09:00-18:00', window_mode => 'deny'` berarti tidak dipasang selama jam kerja.

Waktu dihitung menurut zona waktu PHP (`date_default_timezone_get()`). `security` / `critical` tidak terikat jendela.

Penjadwal sendiri memanggil `update.check` setiap jam; penjadwalah yang memutuskan apakah kali ini benar-benar perlu memeriksa. Tanpa cron, tidak akan berjalan otomatis dan panel admin akan memberi tahu.

## Cadangan: Jika Cadangan Gagal, Tidak Ada Pembaruan

Sebelum pembaruan dibuat dua cadangan; jika salah satunya gagal, proses langsung dihentikan dan berkas situs tidak disentuh:

- **Basis data**: memakai logika `php bin/nomen backup` (SQLite memakai `VACUUM INTO`, MySQL memakai `mysqldump`); berkasnya masuk ke `data/backups/`, dengan izin `0600`. Timeout (bawaan 300 detik) juga menghentikan proses.
- **Berkas**: `data/updates/backup-<旧版本>-<时间>.zip`, setidaknya berisi:
  - Berkas program yang akan ditimpa / dihapus;
  - Seluruh `config/` (termasuk `installed.php`, `plugins.php`, `skins.php`, `autoupdate.php`);
  - `.env`, `public/.user.ini`, `public/assets/brand/`;
  - `plugins/`, `skins/`, `templates/`;
  - Avatar / bahan bukti / ikon pengembang (bisa dimatikan lewat `backup.uploads`);
  - `data/oidc-key.json`, `data/build.json`, dan sebagainya.
- Paket cadangan dibuka kembali untuk pemeriksaan integritas; jumlah entri dan daftar berkas harus cocok; jika ukurannya melebihi `backup.max_mb` (bawaan 512 MB), proses dihentikan agar disk tidak penuh.
- Berkas tambahan milik situs ditambahkan lewat `backup.extra` dan dikecualikan lewat `backup.exclude`.

### Melindungi Berkas Milik Situs: `protect`

Pembaruan hanya mengenal dua jenis berkas: **berkas program** mengikuti versi, **berkas privat situs** tidak akan pernah disentuh. Yang terakhir didefinisikan di `src/PackageRules.php`, termasuk `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `data/`, `config/plugins/`, `public/nomen-install/`, direktori unggahan, dan `public/.user.ini`. Pembaruan otomatis dan `bin/nomen deploy` memakai aturan yang sama.

Selain itu, jika Anda menaruh hal-hal di situs yang tidak diketahui program — templat beranda kustom `config/home-<slug>.php`, dependensi PHP yang dipasang manual, halaman statis buatan sendiri — **tuliskan ke dalam `config/autoupdate.php` pada bagian `protect`**:

```php
'protect' => [
    'config/home-acme.php',
    'public/assets/enterprise',
],
```

Menulis direktori berarti seluruh subpohonnya terlindungi. Path di `protect` tidak ditimpa maupun dihapus saat pembaruan.

`vendor/`, `composer.json`, `composer.lock`, berkas lain di bawah `config/`, dan `public/assets/brand/` termasuk kategori "sudah ada, dipertahankan" — yang kurang baru dilengkapi; jadi dependensi yang dipasang manual tidak hilang karena satu pembaruan. Satu-satunya yang mengikuti versi baru adalah `config/app.php` (lewat berkas ini nomor versi dan kunci konfigurasi baru disalurkan).

**Aturan-aturan ini untuk logika pemasangan paket.** Jika Anda melewati `bin/nomen deploy` dan memakai `rsync --delete`, ia tidak mengenal `protect` — berkas privat situs tetap akan terhapus. Pakai `bin/nomen deploy`, atau jalankan `php bin/nomen deploy:exclude` untuk menghasilkan parameter rsync.

**Rollback hanya memulihkan berkas program.** Migrasi basis data bersifat inkremental, tidak otomatis kembali; jika migrasi gagal, pulihkan cadangan basis data sebelum pembaruan dari `data/backups/`. Cadangan mungkin berisi hash kata sandi dan kunci — jangan taruh di web root, dan jangan disebarkan ke luar. Cadangan basis data tidak dibersihkan otomatis; bersihkan `data/backups/` secara berkala secara manual.

## Apa yang Dilakukan Satu Pembaruan

1. Baca `config/autoupdate.php` dan sumber rilis, bandingkan versi, cakupan, dan prioritas.
1. Ambil kebijakan pembaruan sekali (`policy_url`, bawaan situs resmi), pastikan versi ini perlu tanda tangan atau tidak, dan kunci publik mana yang dipercaya.
1. Unduh paket rilis ke `data/updates/`, verifikasi SHA-256; tolak jika tidak ada hash yang tersedia.
1. Jika perlu tanda tangan, ambil `.sig` di direktori yang sama untuk diverifikasi; jika gagal, berhenti di langkah ini.
1. Buka paket dengan aman (tolak `..`, path absolut, garis miring terbalik, tautan simbolis, paket yang terlalu besar), cocokkan versi di dalam paket.
1. Buat cadangan berkas, ekspor basis data; jika ada langkah yang gagal, berhenti di sini.
1. Masuk ke mode pemeliharaan, pengunjung melihat 503; timpa berkas, jalankan migrasi inti dan plugin, bersihkan cache.
1. Keluar dari mode pemeliharaan, kunjungi lagi `/api/version` untuk memastikan versi baru aktif.
1. Sukses: tulis manifes pembaruan, catat log aktivitas, kirim email sukses; gagal: otomatis rollback berkas, kirim email gagal.

Saat menimpa, hal-hal milik situs dilewati. Daftar lengkap ada di `src/PackageRules.php`; di sini hanya garis besarnya — menyalinnya lagi ke dokumen berarti menambah satu titik yang bisa melenceng:

- **Tidak pernah ditimpa, tidak pernah dihapus**: `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `public/.user.ini`, `data/`, `config/plugins/`, `public/nomen-install/`, direktori avatar / bahan bukti / ikon pengembang
- **Sudah ada, dipertahankan**: `vendor/`, `composer.json`, `composer.lock`, berkas lain di bawah `config/` selain `app.php`, `public/assets/brand/`
- **Mengikuti versi baru**: `config/app.php`, serta berkas program lain di luar yang di atas

## Tanda Tangan Paket Rilis

Di samping paket rilis bisa diletakkan `<包名>.sig` yang berisi tanda tangan Ed25519:

```json
{"key_id": "nomen-2026", "alg": "ed25519", "sig": "<base64，64 字节>"}
```

Tanda tangan mencakup ringkasan SHA-256 paket, bukan seluruh zip. Kunci publik punya dua sumber: kunci resmi yang tertanam di inti, dan pada `config/autoupdate.php` ada `trusted_keys` (kunci publik 32 byte berbentuk `key_id => base64`).

Secara resmi tertanam dua kunci: `nomen-2026` (utama, sidik jari `9e806c401ddbb82a`) dan `nomen-2027` (cadangan, sidik jari `a03b4a1b6818728c`); sidik jari adalah 16 karakter pertama dari SHA-256 kunci publik. Kunci cadangan tidak dipakai sehari-hari; jika kunci utama bocor, lanjutkan sesuai bagian berikutnya "Ganti kunci / Pencabutan".

- Jika tidak ada kunci publik yang dikonfigurasi, verifikasi tanda tangan dilewati dan hanya dicatat satu baris log — agar sumber buatan sendiri tidak macet.
- Jika kunci sudah dikonfigurasi tetapi sumber pembaruan tidak memberikan `.sig`, atau verifikasi gagal, pembaruan kali ini dihentikan dan berkas situs tidak disentuh.
- Untuk mematikannya sepenuhnya: setel `verify_signature` ke `false` (atau variabel lingkungan `NOMEN_UPDATE_VERIFY_SIGNATURE=0`). Setelah dimatikan, hanya SHA-256 yang diperiksa — artinya semua kepercayaan diserahkan ke sumber pembaruan.
- Versi mana yang wajib membawa tanda tangan dan kunci publik mana yang berlaku, juga bisa diatur oleh "Kebijakan pembaruan" di bagian berikutnya (kebijakannya juga ditandatangani; kalau tidak bisa diubah, ya tidak bisa diubah).

Pihak perilis menandatangani dengan dua cara:

```bash
# 打包时顺手签（NOMEN_SIGNING_KEY_ID 不给就是 nomen-2026）
NOMEN_SIGNING_KEY=/path/to/secret.txt NOMEN_SIGNING_KEY_ID=nomen-2026 \
  php code-scripts/build-dist.php

# 或者给已经打好的包补签
php bin/nomen release:sign nomen-1.11.3.zip --key-id=nomen-2026
```

Jika `build-dist.php` tidak mendapatkan `NOMEN_SIGNING_KEY`, ia memberi tahu "belum ditandatangani" dan tetap melanjutkan pengemasan; paket semacam itu jika dirilis akan ditolak oleh situs yang sudah mengonfigurasi kunci publik.

Kunci privat diambil dari berkas yang ditunjuk `NOMEN_SIGNING_KEY` (kunci privat 64 byte dalam base64); jangan taruh di repositori dan CI. Untuk membuat sepasang kunci baru:

```bash
php -r '$k = sodium_crypto_sign_keypair();
echo "public: ", base64_encode(sodium_crypto_sign_publickey($k)), "\n";
echo "secret: ", base64_encode(sodium_crypto_sign_secretkey($k)), "\n";'
```

Isi kunci publik ke `trusted_keys` (atau tanam di inti), simpan kunci privat ke berkas yang ditunjuk `NOMEN_SIGNING_KEY`.

## Kebijakan Pembaruan: Perlu Tanda Tangan atau Tidak, Kunci Mana yang Dipercaya

Ada hal yang tidak seharusnya menunggu pengguna melakukan peningkatan: ingin melonggarkan versi tertentu menjadi "tidak wajib tanda tangan", atau kunci privat bocor dan harus segera dinonaktifkan. Maka sebelum pembaruan, diambil sebuah kebijakan yang sangat kecil dan **juga ditandatangani**:

```
GET https://nomenid.org/api/update-policy
```

Yang dikembalikan adalah berkas yang sudah ditandatangani itu, dengan `Cache-Control: public, max-age=1800` dan ETag; jika situs belum pernah menandatangani kebijakan, responsnya 404, dan klien memakai bawaan lokal. Untuk mengganti alamat, di `config/autoupdate.php` ubah `policy_url`-nya (kosong atau `off` = tidak diambil).

### Isi Kebijakan

`php bin/nomen policy:sign` membaca `data/update-policy.source.json` dan menulis `data/update-policy.json`:

```json
{
  "signed_from": "1.11.3",
  "unsigned": [],
  "revoked_keys": [],
  "add_keys": {},
  "expires_at": "2027-12-02T00:00:00Z"
}
```

| Kolom | Fungsi |
| --- | --- |
| `signed_from` | Versi ini dan sesudahnya wajib membawa `.sig`; versi lama yang lebih rendah tidak dikejar |
| `unsigned` | Pengecualian: versi yang secara eksplisit diizinkan tanpa tanda tangan (misalnya versi snapshot yang keburu dirilis tanpa sempat ditandatangani) |
| `revoked_keys` | `key_id` yang dicabut; paket dan kebijakan yang ditandatanganinya tidak lagi diterima |
| `add_keys` | Kunci publik baru `key_id => base64`, bisa ditambahkan tanpa merilis versi baru |
| `expires_at` | Waktu kedaluwarsa; jika tidak ditulis, bawaan satu tahun; setelah kedaluwarsa, ditentukan menurut bawaan lokal |

Tanda tangan mencakup `payload` (JSON kanonik dalam base64), dibungkus dengan `{"payload": "...", "sig": {...}}`. Verifikasi tanda tangan hanya memakai **kunci publik tertanam + `trusted_keys`**, bukan kunci yang ditambahkan sendiri oleh kebijakan — kepercayaan tidak bisa memberikan kepercayaan pada dirinya sendiri.

### Cara Situs Menggunakannya

- Berhasil diambil, lolos verifikasi, belum kedaluwarsa: tentukan apakah versi ini perlu tanda tangan menurut `signed_from` / `unsigned`; kunci publik ditambah/dikurangi menurut `add_keys` / `revoked_keys`.
- Tidak berhasil diambil, gagal verifikasi, atau kedaluwarsa: kembali ke bawaan lokal (jika kunci publik dikonfigurasi, tanda tangan wajib), tinggalkan satu baris di log. **Verifikasi tidak dimatikan hanya karena antarmukanya bermasalah.**
- Di-cache lokal selama 6 jam (`data/updates/policy.json`); tidak setiap pemeriksaan menghubungi situs resmi.

### Ganti Kunci / Pencabutan

1. Buat kunci baru (lihat bagian sebelumnya), tulis kunci publik baru ke `add_keys`, tandatangani kebijakan baru dengan **kunci lama yang belum dicabut**.
1. Setelah situs mengambilnya, kunci baru masuk daftar kepercayaan; paket berikutnya bisa ditandatangani dengan kunci baru.
1. Jika kunci lama bocor, tandatangani lagi dengan kunci baru dan tulis `key_id` lama ke `revoked_keys`. Paket dan kebijakan yang ditandatangani kunci lama tidak lagi diakui.

Urutannya tidak boleh dibalik: tambahkan dulu kunci baru, lalu rilis paket yang ditandatangani kunci baru, terakhir cabut kunci lama. Jika dibalik, situs yang masih memakai kebijakan lama tidak akan lolos verifikasi paket baru.

### Sumber Buatan Sendiri

Jika mirror buatan sendiri memakai paket resmi, kunci publik tertanam sudah cukup untuk verifikasi — tidak perlu mengubah apa pun. Jika benar-benar mengemas dan merilis sendiri, ada dua cara:

- Tandatangani kebijakan sendiri: arahkan `policy_url` ke situs Anda, isi `trusted_keys` dengan kunci publik Anda, tandatangani dengan `php bin/nomen policy:sign`;
- Atau tidak mengambil sama sekali: setel `policy_url` ke `off`, kembali ke penentuan lokal "ada kunci publik, tanda tangan wajib".

## Log dan Status

Semuanya di `data/updates/`:

| Berkas | Isi |
| --- | --- |
| `state.json` | Pemeriksaan terakhir, versi yang menunggu pemasangan, catatan kegagalan, pengingat akhir dukungan, 10 hasil terakhir |
| `update.log` | Log per baris JSON untuk setiap langkah; jika lebih dari 2 MB, dirotasi menjadi `.1` |
| `manifest.json` | Berkas apa saja yang dipasang oleh pembaruan otomatis terakhir (dipakai untuk membersihkan berkas lama berikutnya) |
| `backup-*.zip` | Cadangan berkas; secara bawaan 5 terakhir dipertahankan |
| `update.lock` | Hanya satu proses pembaruan yang diizinkan pada satu waktu |

Di panel admin, "Pengaturan → Log pembaruan" adalah kartu tersendiri: filter menurut ERROR / WARNING / INFO (labelnya memuat jumlah), pencarian kata kunci (mencari nama langkah dan isinya sekaligus), 100 entri per halaman, yang baru di paling atas; "Download" mengambil `update.log` asli (termasuk `.1` yang sudah dirotasi) — kalau di halaman tidak bisa difilter, langsung grep saja. Saat pembaruan berjalan, panel otomatis menyegarkan; berhenti jika log tidak menulis apa pun selama dua menit, tidak berputar sia-sia.

Di CLI, gunakan `php bin/nomen update status` untuk melihat 10 entri terakhir.

## Pemberitahuan Akhir Dukungan

Sumber rilis bisa membawa `min_supported` (batas bawah global), `support` (per cabang), dan `active_until` / `security_until` (tanggal akhir dukungan fitur, dukungan keamanan). Jika versi saat ini di bawah `min_supported`, atau cabangnya sudah mencapai `eol`, kartu pengaturan di panel admin dan "Kesehatan situs" sama-sama memberi tahu. Cabang dalam masa dukungan keamanan tampil kuning di item "Dukungan Nomen" pada "Kesehatan situs", beserta tanggal akhirnya; masa dukungan fitur berwarna hijau; jika sumber pembaruan tidak bisa dihubungi, versi buatan sendiri, atau admin mematikan sumber pembaruan, tampil "tidak dapat ditentukan" dan tidak ditandai merah.

Cabang yang sudah berakhir dukungannya tidak langsung dilempar ke versi terbaru:

- Jika cabang ini masih punya versi yang lebih tinggi (biasanya patch terakhir) → pasang dulu versi itu; setelah terpasang, pemeriksaan berikutnya baru memberi tahu tentang lintas cabang.
- Peningkatan lintas cabang **tidak akan pernah dipasang otomatis**; panel admin memberikan jalur yang disarankan, misalnya `1.7.3 → 1.8.5`; admin mengeklik "Perbarui sekarang" atau menjalankan `php bin/nomen update run`.

## Kegagalan dan Percobaan Ulang

- **Unduhan gagal, hash salah, pembukaan paket gagal, disk penuh**: kegagalan sesaat — email tidak dikirim pada percobaan pertama, dicoba lagi otomatis satu jam kemudian; email kegagalan baru dikirim setelah dua kali gagal berturut-turut.
- **Cadangan gagal / cadangan terlalu besar / ekspor basis data gagal**: langsung dihentikan, berkas tidak disentuh.
- **Penimpaan gagal, migrasi gagal, kunjungan balik mendapati situs tidak jalan**: otomatis ekstrak cadangan untuk rollback dan kirim email kegagalan.
- **Rollback juga gagal**: kirim email darurat; panel admin menyimpan catatan kegagalan dan menjeda percobaan ulang otomatis untuk versi yang sama.
- Setelah ditangani, klik "Bersihkan catatan kegagalan" di panel admin, atau jalankan `php bin/nomen update reset`.

## Operasi Manual

"Pengaturan → Pembaruan otomatis" di panel admin menampilkan "Perbarui sekarang ke x.y.z" saat menemukan versi baru. Mengekliknya hanya **antre** — penjadwal mengeksekusinya pada menit berikutnya (tugas inti `update.manual`), dan halaman akan memantau kemajuannya. Pemasangan manual oleh admin melewati sakelar otomatis, `scope`, `min_priority`, dan jendela pemeliharaan, tetapi tetap menjalankan preflight, cadangan berkas / basis data, dan ingatan kegagalan; untuk versi yang gagal sebelumnya, harus "Bersihkan catatan kegagalan" dulu. Permintaan yang mengantre lebih dari 10 menit tanpa diambil penjadwal akan dibatalkan.

```bash
php bin/nomen update status   # 看状态、上次结果、最近日志
php bin/nomen update check    # 只查版本，不安装
php bin/nomen update run      # 立即查并安装（仍受自动开关、scope、优先级、窗口限制）
php bin/nomen update reset    # 清除失败记录
```

## PHP Tanpa CA / Server Tidak Bisa Menjangkau Sumber Pembaruan

Beberapa lingkungan PHP tidak memasang sertifikat CA; server yang meminta sendiri ke sumber rilis akan gagal (`update.log` berisi `更新源不可达`). "Periksa dengan browser" di "Pengaturan → Pembaruan otomatis" panel admin memungkinkan browser membaca langsung sumber rilis: hanya mengirim satu GET dan menampilkan nomor versi di halaman. **Hasilnya hanya berada di memori halaman, tidak menuliskan apa pun kembali ke situs ini, dan tidak mengaktifkan "Perbarui sekarang"** — pemasangan tetap memerlukan server yang bisa mengakses sumber pembaruan. Untuk menuntaskan, perbaiki CA PHP: perbarui `ca-certificates` sistem, atau atur di `php.ini` nilai `openssl.cafile` / `curl.cainfo`.

Sumber rilis (plugin `official` di situs resmi) mengembalikan `Access-Control-Allow-Origin: *` untuk GET ini; sumber rilis pihak ketiga juga harus mengizinkan lintas asal agar browser bisa membacanya.

## Format Sumber Rilis

Kedua bentuk dikenali; klien melihat ada tidaknya `support` untuk menentukan aturan mana yang dipakai.

**Tunggal** (format lama, hanya satu "versi terbaru"):

```json
{
  "version": "1.7.1",
  "priority": "normal",
  "released_at": "2026-11-20T00:00:00Z",
  "download": "https://dl.caellab.com/file/nomen/nomen-1.7.1.zip",
  "sha256": "<64 位>",
  "min_php": "8.1",
  "min_supported": "1.7.0",
  "notes": "https://nomenid.org/w/changelog"
}
```

**Per cabang** (dipakai saat memelihara beberapa cabang sekaligus):

```json
{
  "version": "1.9.0",
  "min_supported": "1.8.0",
  "support": {
    "1.9": { "active_until": "2027-01-08", "security_until": "2027-06-08" },
    "1.8": { "active_until": "2026-12-20", "security_until": "2027-05-20", "last": "1.8.5" },
    "1.7": { "status": "eol", "last": "1.7.3" }
  },
  "releases": [
    { "version": "1.9.0", "branch": "1.9", "download": "https://dl.caellab.com/file/nomen/nomen-1.9.0.zip", "sha256": "<64 位>", "priority": "feature" },
    { "version": "1.8.5", "branch": "1.8", "download": "https://dl.caellab.com/file/nomen/nomen-1.8.5.zip", "sha256": "<64 位>", "priority": "security" }
  ]
}
```

`status` hanya punya tiga nilai: `active` (rilis normal), `maintenance` (hanya menerima perbaikan keamanan), dan `eol` (dukungan berhenti, bisa membawa `last` yang menunjuk versi terakhir). Sejak 1.18, cabang boleh hanya menulis `active_until` / `security_until` (`YYYY-MM-DD`); klien menghitung fase dari tanggal: setelah masa keamanan lewat dianggap `eol`, setelah masa fitur lewat dianggap `maintenance`; pada hari tanggal berakhirnya pun masih dianggap didukung. Menulis `status: eol` secara eksplisit bisa mengakhirinya lebih awal; `status` hanya dipakai saat tidak ada tanggal. `until` setara dengan `security_until`, untuk klien lama. Cabang yang tidak tercantum diperlakukan sebagai `eol`.

Cara klien memilih:

| Kondisi saat ini | Yang dipasang | Apakah otomatis dipasang |
| --- | --- | --- |
| Cabang ini punya versi lebih tinggi | Tertinggi di cabang ini | Menurut `scope` (bawaan hanya digit terakhir) |
| Cabang `active` / `maintenance`, tidak ada versi lebih tinggi | Tidak ada | — |
| Cabang `eol` atau tidak ada di `support` | Cabang didukung yang lebih tinggi terdekat, dengan jalur peningkatan | **Tidak**, hanya memberi tahu |
| Tidak ada tabel `support` (format lama) | Versi tertinggi global | Menurut `scope` |

Saat merilis, gunakan `build-dist.php --feed=<现有 releases.json>`: ia menggabungkan entri ini ke `releases`, mempertahankan `support`, dan menambahkan `min_supported` untuk setiap rilis. Setelah tanggalnya lewat, tidak perlu mengubah berkas — klien menurunkan fasenya dari tanggal; untuk mengakhiri cabang lebih awal, tulis `status: eol` secara manual.

Klien lama (1.9.0 dan sebelumnya) hanya mengambil entri dengan versi tertinggi saat membaca daftar; perilakunya sama seperti format tunggal, tidak akan rusak oleh format baru.

## Dua Catatan Lingkungan

- **cron juga boleh dijalankan sebagai root**: berkas yang ditimpa otomatis dikembalikan ke pemilik `public/index.php`, tidak menjadi milik root.
- **Jika opcache mematikan verifikasi timestamp** (`opcache.validate_timestamps=0`), FPM masih menjalankan kode lama setelah berkas diperbarui; kunjungan balik akan melihat versi lama dan memicu rollback. Nyalakan verifikasi timestamp (disarankan), atau reload PHP-FPM secara manual setelah pembaruan.

## Pemecahan Masalah

- **Panel admin memberi tahu bahwa pemeriksaan pembaruan dimatikan**: di `config/autoupdate.php`, `feed` disetel ke `'off'`, atau alamat yang diisi bukan alamat http(s). Cukup kembalikan ke alamat resmi (atau hapus entri `feed`).
- **Selalu tampil "sudah terbaru" padahal rilis resmi sudah keluar**: periksa apakah feed bisa dijangkau, atau jalankan `update check` untuk melihat kesalahan spesifiknya.
- **Server melaporkan "sumber pembaruan tidak terjangkau" tetapi browser bisa membukanya**: PHP kekurangan CA — perbaiki dulu CA-nya; sementara bisa pakai "Periksa dengan browser" di panel admin untuk melihat versi, tetapi itu hanya memberi tahu, tidak bisa memasang.
- **Email tidak diterima**: status email di "Pengaturan" panel admin menunjukkan apakah sudah dikonfigurasi; `update.log` juga punya langkah `email`.
- **Situs mengembalikan 503 setelah pembaruan**: periksa dulu apakah `data/maintenance.json` masih ada (akan dihapus saat pembaruan normal selesai, paling lama kedaluwarsa otomatis dalam 15 menit); lalu lihat log kesalahan PHP dan `data/updates/update.log`.
- **Ingin mematikannya sepenuhnya**: matikan sakelar utama di panel admin, atau setel `feed` ke `'off'`; versi yang sudah terpasang tidak akan mundur.
