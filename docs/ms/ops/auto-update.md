<h1>Kemas Kini Automatik</h1>

Kemas kini automatik diaktifkan secara lalai: sumber kemas kini menunjuk ke sumber keluaran rasmi, suis utama dalam pentadbiran diaktifkan secara lalai, dan pemeriksaan dijalankan setiap 12 jam selepas penjadual pentadbiran berjalan. Secara lalai hanya versi digit terakhir (patch) dipasang secara automatik; digit kedua / pertama hanya dipaparkan sebagai makluman. `config/autoupdate.php` adalah milik laman itu sendiri; kemas kini automatik dan pakej naik taraf tidak akan menimpa versi yang sudah ada.

> ⚠️ **Jika ada keperluan khas, matikan dahulu kemas kini automatik.** Contohnya jika laman mempunyai direktori tersuai, pangkalan data bukan piawai, direktori muat naik tambahan, atau keperluan sandaran khas: matikan dahulu suis utama dalam pentadbiran, ubah suai `config/autoupdate.php`, jalankan `php bin/nomen update check` untuk mengesahkan bahawa sumber keluaran boleh dibaca, kemudian tentukan sama ada mahu menghidupkannya semula atau mengubah aliran kemas kini. Jangan ubah konfigurasi semasa kemas kini automatik sedang berjalan.

## Sumber kemas kini

Jika `feed` dibiarkan kosong, sumber keluaran rasmi digunakan; hanya dengan mengisi `'off'` maka kemas kini tidak diperiksa sama sekali:

```php
// config/autoupdate.php
return [
    'feed' => 'off', // 关掉更新检查；删掉这一项或留空则用官方源
    // ...
];
```

Laman lama yang sebelum naik taraf masih mempunyai `'feed' => ''` dalam fail akan tetap diperiksa mengikut sumber rasmi selepas naik taraf; tidak perlu diubah secara manual.

Boleh juga diganti dengan pemboleh ubah persekitaran:

```env
NOMEN_UPDATE_FEED=https://nomenid.org/official-api/releases/latest
NOMEN_UPDATE_SCOPE=patch
```

`/api/version` hanya melaporkan versi yang sebenarnya berjalan di laman ini. Maklumat keluaran rasmi disediakan oleh plugin `official` di laman rasmi melalui `/official-api/releases/latest`, yang membaca `data/releases.json` di laman rasmi; laman biasa tiada antara muka ini secara lalai, cuma arahkan `feed` ke alamat rasmi sahaja (boleh juga menunjuk ke mana-mana JSON statik dengan format yang sama). Laman rasmi perlu memasang dan mengaktifkan plugin `official`; laman biasa tidak perlu. Plugin ini**tidak diedarkan bersama pakej keluaran teras**; antara muka dan fail yang dikembalikan ditulis secara manual dalam `config/plugins/official.json` milik laman rasmi itu sendiri:

```json
{
    "base_path": "/official-api",
    "routes": {
        "releases/latest": "data/releases.json"
    }
}
```

Apabila mengeluarkan versi, hanya ubah `data/releases.json`; plugin itu sendiri tidak perlu disentuh.

## Skop kemas kini automatik yang dibenarkan

`scope` lalai kepada `patch`: **hanya digit terakhir boleh berubah** (`1.7.0 → 1.7.1`).

| Nilai | Pemasangan automatik yang dibenarkan |
| --- | --- |
| `patch` (lalai) | Hanya `x.y.z → x.y.z+1` |
| `minor` | Digit kedua juga dibenarkan (`1.7 → 1.8`) |
| `major` | Digit pertama juga dibenarkan (`1.x → 2.0`) |

Perubahan pada digit kedua / pertama hanya dipaparkan sebagai makluman secara lalai, tidak dipasang automatik; untuk membenarkannya, ubah `scope` secara eksplisit dalam konfigurasi, atau tetapkan pemboleh ubah persekitaran `NOMEN_UPDATE_SCOPE`. Ini idea yang sama dengan WordPress — "keselamatan / versi kecil automatik secara lalai, versi besar opt-in" — hanya lalainya lebih konservatif.

## Keutamaan

Sumber keluaran memberikan `priority` pada setiap keluaran:

| Keutamaan | Maksud | Tindakan |
| --- | --- | --- |
| `security` | Pembetulan keselamatan | Mengabaikan tetingkap penyelenggaraan, dipasang serta-merta |
| `critical` | Masalah kritikal | Mengabaikan tetingkap penyelenggaraan, dipasang serta-merta |
| `normal` (lalai) | Pembetulan biasa | Dipasang dalam tetingkap penyelenggaraan |
| `feature` | Kemas kini ciri | Makluman sahaja secara lalai; dipasang automatik hanya jika `min_priority` ditetapkan kepada `feature` |

`min_priority` lalai kepada `normal`, jadi `feature` tidak dipasang secara automatik.

## Jadual tersendiri setiap laman

Semuanya ditulis dalam `config/autoupdate.php`:

```php
'interval' => 43200,      // 每 12 小时检查一次（秒）
'check_at' => '03:30',    // 也可以改成每天固定时间；设置后优先于 interval
'window'   => '03:00-05:00', // 维护窗口；支持 23:00-02:00 跨午夜
'window_mode' => 'allow', // allow = 只在窗口内装（白名单）；deny = 窗口内不装（黑名单）
```

Apabila `window` dibiarkan kosong, kedua-dua mod tidak menghadkan masa pemasangan (secara lalai boleh dipasang pada bila-bila masa). `window_mode` lalai kepada `allow`; untuk sebaliknya, tulis `deny`, contohnya `window => '09:00-18:00', window_mode => 'deny'` bermaksud tidak dipasang pada waktu kerja.

Masa dikira mengikut zon waktu PHP (`date_default_timezone_get()`). `security` / `critical` tidak terikat dengan tetingkap.

Penjadual sendiri memanggil `update.check` sekali setiap jam, dan ia menentukan sama ada pemeriksaan sebenar perlu dijalankan pada kali ini; tanpa cron ia tidak akan berjalan automatik dan pentadbiran akan memaparkan makluman.

## Sandaran: sandaran gagal, tiada kemas kini

Sebelum kemas kini, dua sandaran dibuat; jika mana-mana satu gagal, proses terus dihentikan dan fail laman tidak disentuh:

- **Pangkalan data**: memanggil logik `php bin/nomen backup` (SQLite menggunakan `VACUUM INTO`, MySQL menggunakan `mysqldump`); fail diletakkan di `data/backups/` dengan kebenaran `0600`. Kelewatan masa (lalai 300 saat) juga menyebabkan pemberhentian.
- **Fail**: `data/updates/backup-<旧版本>-<时间>.zip`, sekurang-kurangnya mengandungi:
  - Fail program yang akan ditimpa / dipadam;
  - Keseluruhan `config/` (termasuk `installed.php`, `plugins.php`, `skins.php`, `autoupdate.php`);
  - `.env`, `public/.user.ini`, `public/assets/brand/`;
  - `plugins/`, `skins/`, `templates/`;
  - Avatar / bahan pengesahan / ikon pembangun (boleh dimatikan dalam `backup.uploads`);
  - `data/oidc-key.json`, `data/build.json`, dan lain-lain.
- Pakej sandaran dibuka semula untuk pengesahan integriti; bilangan item dan senarai fail mesti sepadan. Jika saiz melebihi `backup.max_mb` (lalai 512 MB), proses dihentikan untuk mengelakkan cakera penuh.
- Fail tambahan milik laman sendiri boleh dimasukkan dengan `backup.extra` dan dikecualikan dengan `backup.exclude`.

### Melindungi fail milik laman: `protect`

Kemas kini hanya mengenali dua jenis fail: **fail program** mengikut versi, manakala **fail peribadi laman** tidak akan disentuh. Yang terakhir ditakrifkan dalam `src/PackageRules.php`, termasuk `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `data/`, `config/plugins/`, `public/nomen-install/`, direktori muat naik, dan `public/.user.ini`. Kemas kini automatik dan `bin/nomen deploy` menggunakan peraturan yang sama.

Selain itu, jika anda meletakkan perkara yang tidak diketahui oleh program di laman — templat halaman utama tersuai `config/home-<slug>.php`, kebergantungan PHP yang dipasang manual, halaman statik yang anda tulis sendiri — **tuliskan ke dalam `protect` dalam `config/autoupdate.php`**:

```php
'protect' => [
    'config/home-acme.php',
    'public/assets/enterprise',
],
```

Jika direktori ditulis, keseluruhan subpokok dilindungi. Laluan dalam `protect` tidak ditimpa mahupun dipadam semasa kemas kini.

`vendor/`, `composer.json`, `composer.lock`, fail lain di bawah `config/`, dan `public/assets/brand/` tergolong dalam kategori "kekal jika sudah wujud"; hanya yang tiada akan ditambah — jadi kebergantungan yang dipasang manual tidak hilang kerana satu kemas kini. Satu-satunya yang mengikut versi baharu ialah `config/app.php` (nombor versi dan kekunci konfigurasi baharu dihantar melaluinya).

**Peraturan ini adalah untuk logik pemasangan pakej.** Jika anda memintas `bin/nomen deploy` dan menggunakan `rsync --delete`, ia tidak mengenali `protect`, maka fail peribadi laman tetap akan dipadam. Gunakan sama ada `bin/nomen deploy`, atau `php bin/nomen deploy:exclude` untuk menjana parameter rsync.

**Pemulihan hanya memulihkan fail program.** Migrasi pangkalan data adalah inkremental dan tidak akan dipulihkan semula secara automatik; apabila migrasi gagal, pulihkan daripada sandaran pangkalan data sebelum kemas kini dalam `data/backups/`. Sandaran mungkin mengandungi hash kata laluan dan kunci — jangan letakkan dalam web root dan jangan sebarkan ke luar. Sandaran pangkalan data tidak dibersihkan secara automatik; bersihkan `data/backups/` secara manual secara berkala.

## Apa yang dilakukan oleh satu kemas kini

1. Membaca `config/autoupdate.php` dan sumber keluaran, membandingkan versi, skop, dan keutamaan.
1. Mengambil sekali polisi kemas kini (`policy_url`, lalai laman rasmi) untuk mengesahkan sama ada versi ini perlu ditandatangani dan kunci awam yang mana dipercayai.
1. Memuat turun pakej keluaran ke `data/updates/` dan mengesahkan SHA-256; jika tiada hash yang tersedia, ia ditolak. Jika perlu ditandatangani, ambil `.sig` dalam direktori yang sama untuk pengesahan; jika gagal, berhenti pada langkah ini.
1. Membongkar dengan selamat (menolak `..`, laluan mutlak, garis condong songsang, pautan simbolik, pakej terlalu besar) dan menyemak versi dalam pakej.
1. Membuat sandaran fail dan mengeksport pangkalan data; jika mana-mana langkah gagal, berhenti di sini.
1. Memasuki mod penyelenggaraan, pelawat melihat 503; menimpa fail, menjalankan migrasi teras dan plugin, membersihkan cache.
1. Keluar dari mod penyelenggaraan, melawat semula `/api/version` untuk mengesahkan versi baharu berkuat kuasa.
1. Berjaya: menulis manifest kemas kini, merekod log aktiviti, menghantar e-mel kejayaan; gagal: memulihkan fail secara automatik dan menghantar e-mel kegagalan.

Apabila menimpa, perkara milik laman itu sendiri akan dilangkau. Senarai penuh ada dalam `src/PackageRules.php`; di sini hanya diberikan gambaran ringkas — menyalinnya sekali lagi ke dalam dokumentasi sama sahaja dengan menambah satu lagi tempat yang boleh terpesong:

- **Tidak pernah ditimpa, tidak pernah dipadam**: `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `public/.user.ini`, `data/`, `config/plugins/`, `public/nomen-install/`, direktori avatar / bahan pengesahan / ikon pembangun
- **Kekal jika sudah wujud**: `vendor/`, `composer.json`, `composer.lock`, fail lain di bawah `config/` kecuali `app.php`, `public/assets/brand/`
- **Mengikut versi baharu**: `config/app.php` dan fail program lain di luar yang disebut di atas

## Tandatangan pakej keluaran

Di sebelah pakej keluaran boleh diletakkan `<包名>.sig`, yang kandungannya ialah tandatangan Ed25519:

```json
{"key_id": "nomen-2026", "alg": "ed25519", "sig": "<base64，64 字节>"}
```

Tandatangan meliputi ringkasan SHA-256 pakej, bukan keseluruhan zip. Kunci awam datang dari dua sumber: kunci awam rasmi yang dibina dalam teras, dan `trusted_keys` dalam `config/autoupdate.php` (kunci awam 32 bait dalam bentuk `key_id => base64`).

Dua kunci disertakan secara rasmi: `nomen-2026` (utama, cap jari `9e806c401ddbb82a`), `nomen-2027` (sandaran, cap jari `a03b4a1b6818728c`). Cap jari ialah 16 digit pertama SHA-256 kunci awam. Kunci sandaran tidak digunakan dalam keadaan biasa; apabila kunci utama bocor, ikuti bahagian seterusnya "Tukar kunci / Tarik balik".

- Jika tiada kunci awam dikonfigur, pengesahan tandatangan dilangkau dan hanya satu baris log direkod — supaya sumber binaan sendiri tidak tersekat.
- Jika kunci awam dikonfigur tetapi sumber kemas kini tidak memberikan `.sig`, atau pengesahan gagal, kemas kini ini dihentikan dan fail laman tidak disentuh.
- Untuk mematikannya sepenuhnya: tetapkan `verify_signature` kepada `false` (atau pemboleh ubah persekitaran `NOMEN_UPDATE_VERIFY_SIGNATURE=0`). Selepas dimatikan, hanya SHA-256 yang diperiksa, bermakna semua kepercayaan diserahkan kepada sumber kemas kini.
- Versi mana yang mesti ditandatangani dan kunci awam mana yang sah boleh lagi diselaraskan oleh "Polisi kemas kini" di bahagian seterusnya (polisi juga ditandatangani; jika tidak boleh diubah, memang tidak boleh diubah).

Pihak yang mengeluarkan menandatangani dengan dua cara:

```bash
# 打包时顺手签（NOMEN_SIGNING_KEY_ID 不给就是 nomen-2026）
NOMEN_SIGNING_KEY=/path/to/secret.txt NOMEN_SIGNING_KEY_ID=nomen-2026 \
  php code-scripts/build-dist.php

# 或者给已经打好的包补签
php bin/nomen release:sign nomen-1.11.3.zip --key-id=nomen-2026
```

Jika `build-dist.php` tidak menerima `NOMEN_SIGNING_KEY`, ia menunjukkan "tidak ditandatangani" dan meneruskan pembungkusan; jika pakej sedemikian dikeluarkan, laman yang mengkonfigur kunci awam akan menolak kemas kini.

Kunci persendirian disalurkan melalui fail yang ditunjuk oleh `NOMEN_SIGNING_KEY` (kunci persendirian 64 bait dalam base64); jangan masukkan ke dalam repositori dan CI. Untuk menjana sepasang kunci baharu:

```bash
php -r '$k = sodium_crypto_sign_keypair();
echo "public: ", base64_encode(sodium_crypto_sign_publickey($k)), "\n";
echo "secret: ", base64_encode(sodium_crypto_sign_secretkey($k)), "\n";'
```

Kunci awam diisi ke dalam `trusted_keys` (atau dibina dalam teras), dan kunci persendirian disimpan ke dalam fail yang ditunjuk oleh `NOMEN_SIGNING_KEY`.

## Polisi kemas kini: sama ada menandatangani, kunci mana yang dipercayai

Sesetengah perkara tidak sepatutnya menunggu pengguna menaik taraf untuk diubah: mahu melonggarkan versi tertentu menjadi "tidak perlu tandatangan", atau kunci persendirian bocor dan perlu dilumpuhkan dengan segera. Maka sebelum kemas kini, satu polisi yang sangat kecil dan **turut ditandatangani** akan diambil:

```
GET https://nomenid.org/api/update-policy
```

Yang dikembalikan ialah fail yang telah ditandatangani itu, dengan `Cache-Control: public, max-age=1800` dan ETag; jika laman belum pernah menandatangani polisi, 404 dikembalikan dan klien memproses mengikut lalai tempatan. Untuk menukar alamat, ubah `policy_url` dalam `config/autoupdate.php` (biarkan kosong atau `off` = tidak diambil).

### Apa yang ada dalam polisi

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

| Medan | Peranan |
| --- | --- |
| `signed_from` | Versi ini dan selepasnya mesti disertakan `.sig`; versi lama yang lebih rendah tidak dikejar |
| `unsigned` | Pengecualian: versi yang jelas dibenarkan tanpa tandatangan (cth. versi pantas yang belum sempat ditandatangani) |
| `revoked_keys` | `key_id` yang ditarik balik; pakej dan polisi yang ditandatanganinya tidak lagi diterima |
| `add_keys` | Kunci awam baharu `key_id => base64`; boleh ditambah tanpa mengeluarkan versi baharu |
| `expires_at` | Masa tamat tempoh; jika tidak diisi, lalai satu tahun; selepas tamat, dinilai mengikut lalai tempatan |

Tandatangan meliputi `payload` (sebahagian JSON piawai dalam base64), dibungkus luar dengan `{"payload": "...", "sig": {...}}`. Pengesahan hanya menggunakan **kunci awam terbina dalam + `trusted_keys`**, bukan kunci yang ditambah oleh polisi itu sendiri — kepercayaan tidak boleh mengeluarkan sijil kepada dirinya sendiri.

### Cara laman menggunakannya

- Diambil, disahkan, belum tamat: tentukan sama ada versi ini perlu tandatangan mengikut `signed_from` / `unsigned`; kunci awam ditambah atau dikurangkan mengikut `add_keys` / `revoked_keys`.
- Tidak dapat diambil, gagal disahkan, tamat tempoh: kembali kepada lalai tempatan (jika kunci awam dikonfigur, tandatangan diperlukan), tinggalkan satu baris dalam log. **Pengesahan tidak dimatikan hanya kerana antara muka mati.**
- Dicache tempatan selama 6 jam (`data/updates/policy.json`); tidak akan menyambung ke laman rasmi pada setiap pemeriksaan.

### Tukar kunci / Tarik balik

1. Jana kunci baharu (lihat bahagian sebelumnya), tulis kunci awam baharu ke dalam `add_keys`, dan tandatangani polisi baharu dengan **kunci lama yang belum ditarik balik**.
1. Selepas laman mengambilnya, kunci baharu memasuki senarai kepercayaan; pakej seterusnya boleh ditandatangani dengan kunci baharu.
1. Apabila kunci lama bocor, tandatangani sekali lagi dengan kunci baharu dan tulis `key_id` lama ke dalam `revoked_keys`. Pakej dan polisi yang ditandatangani kunci lama tidak lagi diiktiraf.

Urutan tidak boleh diterbalikkan: tambah kunci baharu dahulu, kemudian keluarkan pakej yang ditandatangani kunci baharu, akhir sekali tarik balik kunci lama. Jika diterbalikkan, laman yang masih berada pada polisi lama akan gagal mengesahkan pakej baharu.

### Sumber binaan sendiri

Cermin binaan sendiri yang menggunakan pakej rasmi boleh mengesahkan dengan kunci awam terbina dalam; tiada apa yang perlu diubah. Apabila membungkus dan mengeluarkan sepenuhnya sendiri, ada dua cara:

- Tandatangani polisi sendiri: arahkan `policy_url` ke laman anda sendiri, isi `trusted_keys` dengan kunci awam anda, dan tandatangani dengan `php bin/nomen policy:sign`;
- Langsung tidak mengambil: tetapkan `policy_url` kepada `off`, kembali kepada penilaian tempatan "ada kunci awam bermakna perlu tandatangan".

## Log dan status

Semuanya dalam `data/updates/`:

| Fail | Kandungan |
| --- | --- |
| `state.json` | Pemeriksaan terakhir, versi yang menunggu pemasangan, rekod kegagalan, peringatan sokongan tamat, 10 hasil terakhir |
| `update.log` | Log baris JSON setiap langkah; apabila melebihi 2 MB, diputar menjadi `.1` |
| `manifest.json` | Fail yang dipasang oleh kemas kini automatik terakhir (digunakan untuk membersihkan fail lama pada kali berikutnya) |
| `backup-*.zip` | Sandaran fail; 5 salinan terbaru dikekalkan secara lalai |
| `update.lock` | Hanya satu proses kemas kini dibenarkan pada satu masa |

"Tetapan → Log Kemas Kini" dalam pentadbiran ialah kad berasingan: penapis mengikut ERROR / WARNING / INFO (label membawa kiraan), carian kata kunci (mencari nama langkah dan kandungan serentak), 100 item setiap halaman, yang terbaru di hadapan; "Download" mengambil `update.log` asal (termasuk `.1` yang telah diputar). Apabila penapisan di halaman tidak mencukupi, terus gunakannya untuk grep. Panel akan muat semula secara automatik semasa kemas kini berjalan; ia berhenti apabila log tidak lagi ditulis selama dua minit, supaya tidak berputar kosong.

CLI menggunakan `php bin/nomen update status` untuk melihat 10 item terakhir.

## Peringatan sokongan tamat

Sumber keluaran boleh membawa `min_supported` (paras minimum global), `support` (mengikut cawangan), dan `active_until` / `security_until` (tarikh akhir sokongan ciri, sokongan keselamatan). Jika versi semasa lebih rendah daripada `min_supported`, atau cawangan yang diduduki telah sampai `eol`, kad tetapan dalam pentadbiran dan "Kesihatan Laman" akan menunjukkan makluman. Cawangan dalam tempoh sokongan keselamatan dipaparkan kuning dalam item "Sokongan Nomen" di "Kesihatan Laman", bersama tarikh akhir; tempoh sokongan ciri berwarna hijau; apabila sumber kemas kini tidak dapat disambung, versi binaan sendiri, atau pentadbir laman mematikan sumber kemas kini, ia memaparkan "Tidak dapat ditentukan" dan tidak ditanda merah.

Cawangan yang telah berhenti dikemas kini tidak terus dilontarkan ke versi terbaru:

- Jika cawangan semasa masih mempunyai versi yang lebih tinggi (biasanya patch terakhir) → pasang dahulu versi tersebut; selepas dipasang, pemeriksaan seterusnya baharulah menunjukkan makluman lintas cawangan.
- Naik taraf lintas cawangan **tidak pernah dipasang automatik**; pentadbiran memberikan laluan cadangan, contohnya `1.7.3 → 1.8.5`, dan pentadbir klik "Kemas kini Sekarang" atau jalankan `php bin/nomen update run`.

## Kegagalan dan percubaan semula

- **Muat turun gagal, hash tidak sepadan, pembongkaran gagal, cakera penuh**: kegagalan sementara; tiada e-mel pada kali pertama, dicuba semula automatik selepas satu jam; e-mel kegagalan dihantar hanya selepas dua kegagalan berturut-turut.
- **Sandaran gagal / sandaran terlalu besar / eksport pangkalan data gagal**: terus dihentikan, fail tidak disentuh.
- **Penimpaan gagal, migrasi gagal, lawatan semula mendapati laman tidak berjalan**: secara automatik unzip sandaran untuk pemulihan dan hantar e-mel kegagalan.
- **Pemulihan turut gagal**: hantar e-mel kecemasan; pentadbiran mengekalkan rekod kegagalan dan menghentikan percubaan semula automatik untuk versi yang sama.
- Selepas selesai, boleh klik "Kosongkan rekod kegagalan" dalam pentadbiran, atau jalankan `php bin/nomen update reset`.

## Operasi manual

Apabila "Tetapan → Kemas Kini Automatik" dalam pentadbiran menemui versi baharu, ia memaparkan "Kemas kini ke x.y.z sekarang". Mengkliknya hanyalah **meletakkan dalam baris gilir**; penjadual akan melaksanakannya pada minit seterusnya (tugas teras `update.manual`), dan halaman akan mengundi (poll) kemajuan. Pemasangan manual oleh pentadbir memintas suis automatik, `scope`, `min_priority`, dan tetingkap penyelenggaraan, tetapi tetap melalui preflight, sandaran fail / pangkalan data, dan memori kegagalan; versi yang pernah gagal perlu "Kosongkan rekod kegagalan" dahulu. Permintaan dalam baris gilir terbatal jika penjadual tidak mengambilnya dalam masa 10 minit.

```bash
php bin/nomen update status   # 看状态、上次结果、最近日志
php bin/nomen update check    # 只查版本，不安装
php bin/nomen update run      # 立即查并安装（仍受自动开关、scope、优先级、窗口限制）
php bin/nomen update reset    # 清除失败记录
```

## PHP tanpa CA / pelayan tidak dapat menyambung ke sumber kemas kini

Sesetengah persekitaran PHP tidak memasang sijil CA, maka permintaan pelayan sendiri ke sumber keluaran akan gagal (dalam `update.log` ialah `更新源不可达`). "Semak dalam penyemak imbas" di bawah "Tetapan → Kemas Kini Automatik" dalam pentadbiran membolehkan penyemak imbas membaca sumber keluaran secara terus: hanya menghantar satu GET dan memaparkan nombor versi pada halaman. **Hasilnya hanya kekal dalam memori halaman; tiada apa-apa ditulis semula ke laman ini, dan "Kemas Kini Sekarang" tidak diaktifkan** — pemasangan masih memerlukan pelayan dapat mengakses sumber kemas kini. Untuk menyelesaikan secara menyeluruh, baiki CA PHP: kemas kini `ca-certificates` sistem, atau konfigur `openssl.cafile` / `curl.cainfo` dalam `php.ini`.

Sumber keluaran (plugin `official` di laman rasmi) mengembalikan `Access-Control-Allow-Origin: *` untuk GET ini; sumber keluaran pihak ketiga juga perlu membenarkan lintas asal supaya penyemak imbas dapat membacanya.

## Format sumber keluaran

Kedua-dua bentuk diterima; klien melihat sama ada `support` wujud untuk menentukan set peraturan yang digunakan.

**Entri tunggal** (format lama, hanya ada satu "versi terkini"):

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

**Disenaraikan mengikut cawangan** (digunakan apabila beberapa cawangan diselenggara serentak):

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

`status` hanya mempunyai tiga nilai: `active` (keluaran normal), `maintenance` (hanya menerima pembetulan keselamatan), `eol` (sokongan tamat, boleh membawa `last` menunjuk ke versi terakhir). Mulai 1.18, cawangan boleh hanya menulis `active_until` / `security_until` (`YYYY-MM-DD`); klien mengira fasa berdasarkan tarikh dengan serta-merta: selepas tempoh keselamatan tamat dikira `eol`, selepas tempoh ciri tamat dikira `maintenance`, dan hari tarikh tamat masih dianggap disokong. Menulis `status: eol` secara eksplisit boleh menamatkan lebih awal; `status` hanya digunakan apabila tiada tarikh. `until` bersamaan dengan `security_until`, ditinggalkan untuk klien lama. Cawangan yang tidak disenaraikan dikendalikan sebagai `eol`.

Bagaimana klien memilih:

| Keadaan semasa | Yang dipasang | Adakah dipasang automatik |
| --- | --- | --- |
| Cawangan semasa mempunyai versi lebih tinggi | Versi tertinggi cawangan semasa | Dinilai mengikut `scope` (lalai hanya digit terakhir) |
| Cawangan `active` / `maintenance`, tiada versi lebih tinggi | Tiada tindakan | — |
| Cawangan `eol` atau tiada dalam `support` | Cawangan disokong tahap lebih tinggi yang terdekat, dengan laluan naik taraf | **Tidak**, hanya makluman |
| Tiada jadual `support` (format lama) | Versi tertinggi global | Dinilai mengikut `scope` |

Apabila mengeluarkan versi, gunakan `build-dist.php --feed=<现有 releases.json>`: ia menggabungkan entri ini ke dalam `releases`, mengekalkan `support`, dan memberikan `min_supported` pada setiap keluaran. Apabila tarikh sudah berlalu, fail tidak perlu diubah; klien menurunkan fasa mengikut tarikh. Untuk menamatkan cawangan lebih awal, tulis `status: eol` secara manual.

Klien lama (1.9.0 dan lebih awal) hanya mengambil entri dengan versi tertinggi apabila membaca senarai; tingkah lakunya sama dengan format entri tunggal, jadi ia tidak akan rosak oleh format baharu.

## Dua perkara persekitaran yang perlu diberi perhatian

- **cron boleh dijalankan sebagai root**: fail yang ditimpa akan dipulihkan semula secara automatik mengikut pemilik `public/index.php`, jadi ia tidak akan menjadi milik root.
- **Apabila opcache mematikan pengesahan cap masa** (`opcache.validate_timestamps=0`), FPM masih menjalankan kod lama selepas fail dikemas kini; lawatan semula akan melihat versi lama dan mencetuskan pemulihan. Sama ada hidupkan pengesahan cap masa (disyorkan), atau muat semula PHP-FPM secara manual selepas kemas kini.

## Penyelesaian masalah

- **Pentadbiran menunjukkan semakan kemas kini dimatikan**: `feed` dalam `config/autoupdate.php` ditetapkan kepada `'off'`, atau alamat yang diisi bukan alamat http(s). Kembalikan ke alamat rasmi (atau padam item `feed`) sahaja.
- **Sentiasa "sudah terkini" tetapi pihak rasmi telah mengeluarkan versi**: semak sama ada feed boleh diakses, atau jalankan `update check` untuk melihat ralat khusus.
- **Pelayan melaporkan "sumber kemas kini tidak dapat dicapai" tetapi penyemak imbas boleh membukanya**: PHP kekurangan CA; baiki CA dahulu; buat sementara boleh guna "Semak dalam penyemak imbas" dalam pentadbiran untuk melihat versi, tetapi ia hanya boleh memberi makluman, bukan memasang.
- **Tidak menerima e-mel**: status e-mel dalam "Tetapan" pentadbiran akan menunjukkan sama ada dikonfigur; `update.log` juga mempunyai langkah `email`.
- **Laman 503 selepas kemas kini**: semak dahulu sama ada `data/maintenance.json` masih wujud (kemas kini normal akan memadamkannya; ia tamat automatik dalam masa paling lama 15 minit); kemudian semak log ralat PHP dan `data/updates/update.log`.
- **Mahu mematikan sepenuhnya**: matikan suis utama dalam pentadbiran, atau tetapkan `feed` kepada `'off'`; versi yang telah dipasang tidak akan dipulihkan.
