<p>
  <img src="https://nomenid.org/assets/brand/nomen-icon.svg" alt="Nomen" width="96" loading="lazy">
</p>

<h1>Nomen</h1>

Galaksi akaun bebas.

Nomen ialah perisian bebas untuk menyediakan sistem akaun bagi laman web anda: pendaftaran, log masuk dan kebenaran semuanya diuruskan olehnya. Setelah anda gunakan sekali, beberapa tapak boleh berkongsi set akaun yang sama, jadi pengguna hanya perlu ingat satu identiti dan tidak perlu mendaftar semula di setiap tapak.

Data akaun disimpan pada pelayan anda sendiri, tanpa melalui pihak ketiga. Kod diterbitkan di bawah GPL-3.0-only, jadi anda boleh gunakan, ubah suai dan edarkan sendiri.

Stok teknologi ialah PHP + MySQL / MariaDB / SQLite.

## Contoh rasmi

- [nomenid.org](https://nomenid.org/): laman rasmi, dengan dokumentasi dalam tapak(`/w`), muat turun dan maklumat versi
- [id.caellab.com](https://id.caellab.com/)

Kedua-dua contoh menggunakan teras yang sama.

## Cara ia berfungsi

Nomen hanya menguruskan akaun dan identiti; tapak yang bersambung menguruskan perniagaan masing-masing. Apabila pengguna klik log masuk di tapak A, mereka akan dibawa ke Nomen untuk melengkapkan pengesahan, kemudian kembali ke tapak A bersama hasilnya; apabila pergi ke tapak B, identiti yang telah log masuk boleh terus digunakan.

Tapak bersambung dengan Nomen melalui OAuth 2.0. Klien OIDC standard juga boleh terus bersambung dengan membaca dokumen penemuan(`/.well-known/openid-configuration`).

```
            Nomen
        （账号 / 身份）
             │
     ┌───────┼───────┐
   站点 A   站点 B   应用 C
```

Sama ada tapak menggunakan Nomen dan berkongsi akaun dengan tapak lain, semuanya diputuskan oleh pentadbir tapak itu sendiri.

## Mula pantas

1. Muat turun versi yang sepadan daripada [pakej keluaran](https://dl.caellab.com/file/nomen/) dan ekstrak ke direktori tapak
1. Arahkan Web Root ke `public/`
1. Akses tapak dan ikuti panduan pemasangan hingga selesai

Anda juga boleh memasang melalui baris arahan: `php bin/nomen install`.

Selepas pemasangan selesai dan setiap kali naik taraf selesai, nama hos tapak, nombor versi dan jenis peristiwa(pemasangan / naik taraf) akan dilaporkan sekali ke nomenid.org; tapak yang dipasang pada mesin tempatan atau rangkaian dalaman tidak akan dilaporkan. Jika tidak mahu melaporkan, tetapkan `enabled` dalam `config/report.php` kepada `false`; boleh ditetapkan sebelum pemasangan atau sebelum naik taraf.

Nginx memerlukan peraturan pseudo-statik. Untuk persekitaran pelayan, tugas berjadual dan naik taraf, lihat [Pengerahan](#部署) di bawah; butiran lain dalam [INSTALL.nomen](INSTALL.nomen).

## Ciri

**Akaun**

- Satu nama pengguna boleh mengikat sehingga 5 e-mel, salah satunya ditetapkan sebagai e-mel utama
- Enam cara log masuk: kata laluan, kod pengesahan e-mel, kunci sementara, Passkey(WebAuthn), log masuk pihak ketiga, log masuk imbas kod
- Log masuk pihak ketiga menyokong GitHub, Google, Microsoft, CaelLabID, dan boleh disambungkan kepada mana-mana pembekal OAuth 2.0 standard
- Keadaan log masuk dikekalkan selama 30 hari secara lalai dan dilanjutkan setiap kali digunakan, sehingga maksimum 90 hari. Jika menandakan "Ini peranti awam", ia hanya sah dalam sesi pelayar
- Boleh melihat peranti aktif dan menamatkan sesi tertentu secara berasingan
- Avatar, bahasa, keutamaan kulit, pengurusan e-mel, tukar kata laluan, hapus akaun

**Keselamatan**

- Log masuk tanpa kata laluan dengan Passkey; pengesahan dua langkah boleh menggunakan TOTP, kod pengesahan e-mel, kata laluan akaun atau log masuk pihak ketiga yang telah diaktifkan, dan kod pemulihan sentiasa tersedia
- Cara log masuk dan cara pengesahan dua langkah boleh dihidupkan/dimatikan satu per satu di panel admin, dan anda boleh menentukan cara log masuk lalai untuk tapak; plugin juga boleh mendaftar cara log masuk baharu
- Apabila terlupa kelayakan, ikuti proses rayuan: pengguna menghantar, pentadbir menyemak, dan selepas diluluskan, pautan pemulihan sekali guna dihantar
- CAPTCHA aritmetik, had kadar log masuk dan API, serta pengepala respons keselamatan seperti CSP

**Menyediakan identiti dan API kepada pihak luar**

- Aliran kod kebenaran OAuth 2.0, PKCE hanya menerima S256
- OpenID Connect: `/oidc/jwks.json`, id\_token disertakan nonce
- `/api/userinfo` mengembalikan `sub`, nama pengguna, nama panggilan, avatar dan e-mel mengikut scope
- Pembangun boleh mencipta aplikasi sendiri di platform terbuka dan mengonfigurasi alamat panggil balik serta scope
- API tapak baca sahaja: `/nomen-api`
- Kekunci Bot(pilihan): terbitkan kekunci terhad untuk skrip, CI dan tapak yang bersambung; sahkan kebenaran mengikut platform dan scope, boleh tetapkan senarai putih tapak dan tempoh sah, dan boleh ditarik balik pada bila-bila masa

**Perlindungan keluarga dan bawah umur(pilihan)**

- Mekanisme persetujuan ibu bapa, memerlukan e-mel ibu bapa
- Ibu bapa boleh menetapkan semula kata laluan anak dan mengunci akaun buat sementara waktu, tetapi tidak dapat melihat maklumat peribadi anak yang lain
- Peraturan umur persetujuan tempatan digunakan mengikut negara atau wilayah yang dipilih semasa pendaftaran

**Dokumentasi dan carian**

- Halaman dokumentasi terbina dalam: kandungan boleh ditulis dalam Markdown atau NomenCode; dilengkapi jadual kandungan, bar sisi pokok halaman dan halaman sebelumnya/seterusnya, semua perubahan disimpan sebagai snapshot yang boleh dibandingkan baris demi baris. Dokumen boleh diimport dan sitemap dijana secara automatik
- Carian dalam tapak menyemak pangkalan data secara lalai, dan boleh ditukar kepada Meilisearch, OpenSearch atau Elasticsearch
- Pemberitahuan dalam tapak

**Pengurusan dan operasi**

- Panel admin satu halaman Vue: pengguna, aplikasi, titik sambungan, tiket pemulihan, kebenaran, log, terminal, tetapan tapak dan halaman plugin
- Kebenaran panel admin diagihkan mengikut kumpulan: pada halaman "Kebenaran", berikan keupayaan kepada kumpulan, tandakan kumpulan dalam butiran pengguna, dan menu serta API berkuat kuasa serentak
- Keupayaan memasang kemas kini, menjalankan tugas berjadual, membersihkan log, memadam sebarang akaun dan membuka terminal tidak boleh diberikan melalui wildcard `*`; ia mesti ditandakan kepada kumpulan secara berasingan. Kumpulan `superadmin` mempunyai semuanya, dan pentadbir yang dicipta semasa pemasangan berada di dalamnya
- Pentadbir dengan kebenaran terminal boleh menaip `sudo` pada halaman "Terminal" di panel admin untuk memasuki Nomen Sudo Mode: buka pautan pengesahan, dan Passkey, TOTP, kod pengesahan e-mel atau kata laluan semuanya boleh digunakan. `php bin/nomen sudo` di pelayan memasuki set arahan yang sama
- Panel admin boleh membuat akaun terus, menetapkan semula kata laluan, dan mematikan pengesahan dua langkah sesuatu akaun; akaun yang anda buat sendiri dan belum 3 hari boleh dipadam, yang lain dipadam dalam Nomen Sudo Mode
- Log aktiviti dibahagikan kepada empat tahap mengikut kepentingan, boleh ditapis mengikut tahap, jenis, pelaksana dan sasaran, boleh melihat perbandingan sebelum/sesudah medan, dan boleh dieksport ke CSV
- Pemeriksaan kesihatan tapak: PHP dan sambungan, pangkalan data, kebenaran direktori, cron, e-mel, cache, kemas kini, cakera, dsb. Plugin boleh menambah item pemeriksaan
- Kad aktiviti / berita pada halaman gambaran keseluruhan boleh disusun atas-bawah dan disimpan mengikut pentadbir
- Tugas berjadual hanya memerlukan satu baris cron. Tanpa cron, penggunaan tetap berjalan, hanya tugas berjadual tidak akan dijalankan mengikut jadual
- Kemas kini automatik panel admin: dihidupkan secara lalai, hanya memasang versi tampalan secara automatik; pangkalan data dan fail disandarkan sebelum kemas kini, digulung balik secara automatik jika gagal, dan pakej keluaran rasmi disertakan pengesahan tandatangan
- Cache menyokong Redis, fail dan pangkalan data; jika Redis tidak dapat disambungkan, ia akan diturunkan taraf secara automatik
- Tajuk, butang dan templat laman utama semuanya boleh diubah di panel admin, dan anda juga boleh menentukan halaman dalam tapak sebagai laman utama

**Antara muka dan sambungan**

- 25 bahasa antara muka; bahasa lalai dan sama ada pengguna dibenarkan bertukar ditentukan oleh pentadbir tapak
- Kulit boleh diganti, dua set disertakan dalam pakej, dan anda juga boleh menulis sendiri; pengguna boleh memilih yang mana hendak digunakan dalam tetapan
- Ciri diperluas dalam bentuk plugin
- Nama tapak, ikon, hak cipta, pengaki dan pautan undang-undang semuanya boleh dikonfigurasi

Sesetengah ciri dimatikan secara lalai; boleh dipilih semasa pemasangan, atau diubah dalam `config/installed.php` selepas pemasangan.

---

## Pengerahan

### Persekitaran

| Komponen | Keperluan |
| --- | --- |
| PHP | 8.1.X~PHP 8.5.X |
| Pangkalan data | MySQL 8+, MariaDB 10.6+ atau SQLite 3.35+, pilih satu |
| Composer | Hanya diperlukan semasa pengerahan daripada sumber; pakej keluaran telah menyertakan `vendor/` |
| Redis | Pilihan, digunakan untuk had kadar, cache dan menamatkan sesi berbilang peranti |
| Node.js | 20.19+ atau 22.12+, hanya diperlukan semasa mengubah suai bahagian hadapan |

### Nginx

Perlu menambah peraturan pseudo-statik:

```nginx
location / {
    try_files $uri $uri/ /index.php$is_args$args;
}
```

Tanpa peraturan ini, biasanya hanya laman utama yang boleh dibuka. Jika pelayan tidak dapat mengubah pseudo-statik, anda boleh mematikan "alamat pendek" dalam panduan pemasangan dan menggunakan alamat dalam bentuk `index.php?page=…`.

Penyediaan pangkalan data, kebenaran direktori, e-mel, GeoIP dan penyelesaian masalah, lihat [INSTALL.nomen](INSTALL.nomen).

### Tugas berjadual

Ia tetap berfungsi tanpa cron, tetapi pra-penjanaan sitemap Pages, tugas berjadual plugin dan pemeriksaan kemas kini automatik bergantung padanya. Cukup tambah satu baris:

```cron
* * * * * php /path/to/nomen/bin/nomen schedule run >/dev/null 2>&1
```

Tambah dalam panel 宝塔(BaoTa) di「计划任务 → Shell 脚本」, dan pilih kekerapan setiap minit.

Tanpa cron, sitemap akan dikira semasa permintaan, dan tugas plugin boleh dijalankan secara manual di panel admin.

### Naik taraf

Sejak 1.9.1, disyorkan menggunakan `bin/nomen deploy` untuk memasang pakej tempatan: ia akan melakukan simulasi dahulu, kemudian selepas pengesahan, membuat sandaran secara automatik, melangkau fail peribadi tapak, dan menjalankan migrasi.

```bash
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<版本>.zip
```

Menimpa secara manual juga boleh, pastikan mengekalkan item berikut:

- `config/installed.php`
- `.env`
- `data/`
- Direktori muat naik

Jika menggunakan Git untuk pengerahan, `git pull` sudah memadai. Selepas mengemas kini kod, jalankan:

```bash
php bin/nomen upgrade
php bin/nomen doctor
```

Pengerahan daripada sumber juga perlu menjalankan `composer install --no-dev` sekali. `upgrade` akan menjalankan migrasi pangkalan data teras dan plugin; keperluan sandaran sebelum naik taraf lihat [dokumen naik taraf](INSTALL.nomen#升级).

Untuk tapak yang menghidupkan kemas kini automatik, langkah-langkah ini akan diselesaikan sendiri oleh panel admin.

### Sokongan versi

Sejak 1.20, setiap versi minor(x.y) mempunyai tempoh sokongan tetap, dikira dari hari x.y.0 dikeluarkan:

| Fasa | Kemas kini yang diterima | Tempoh |
| --- | --- | --- |
| Sokongan ciri | Pembaikan, ciri kecil, pembaikan keselamatan | 1 bulan |
| Sokongan keselamatan | Hanya pembaikan keselamatan | Sehingga 6 bulan selepas keluaran |

Tarikh ditetapkan semasa keluaran; hanya boleh dilanjutkan, tidak boleh diawalkan. Versi minor keluar kira-kira satu setiap bulan.

Sokongan ciri untuk 1.11 hingga 1.17 telah tamat; sokongan keselamatan sehingga 6 bulan selepas keluaran masing-masing. Semua versi sebelum 1.11 telah dihentikan sokongan. Tarikh setiap baris lihat [kitaran sokongan versi](docs/ops/version-lifecycle.nomen).

Kekal pada versi yang tidak lagi disokong bermakna tidak menerima pembaikan keselamatan. Item "Sokongan Nomen" pada "Kesihatan tapak" di panel admin akan menunjukkan status versi semasa.

---

## Operasi

`bin/nomen` ialah pintu masuk baris arahan dan tidak bergantung pada persekitaran Web. Penjelasan penuh lihat [docs/cli.nomen](docs/cli.nomen); berikut ialah beberapa yang biasa digunakan:

| Arahan | Fungsi |
| --- | --- |
| `install` | Pemasangan interaktif: buat pangkalan data, import jadual, cipta pentadbir, tulis `config/installed.php` |
| `upgrade` | Jalankan selepas menimpa fail versi baharu: migrasi teras + migrasi plugin |
| `plugins enable <插件>` | Dayakan plugin: jalankan migrasi, jalankan panggil balik pemasangan, tulis `config/plugins.php` |
| `deploy <包.zip> [--dry-run]` | Pasang pakej keluaran tempatan: simulasi, sandaran, langkau fail peribadi tapak, jalankan migrasi |
| `doctor` | Semak sendiri: sambungan, kebolehcetusan direktori, konfigurasi, sambungan pangkalan data, migrasi yang belum dijalankan |
| `backup [目录]` | Sandarkan pangkalan data, secara lalai disimpan dalam `data/backups/` |
| `restore <文件>` | Pulihkan daripada sandaran; sebelum memulihkan, pangkalan data semasa akan disandarkan sekali lagi |
| `user:passwd <账号>` | Tukar kata laluan terus dan cabut token pengguna tersebut |
| `auth:reset` | Apabila semua cara log masuk dimatikan dan panel admin tidak boleh diakses, gunakannya untuk memulihkan lalai |
| `sudo [--as <账号>]` | Masuk ke terminal baris arahan Nomen Sudo Mode, berkongsi set arahan yang sama dengan terminal panel admin |
| `schedule run` / `schedule list` | Jalankan tugas yang telah tiba masanya / lihat tugas dan masa jalan seterusnya |
| `hooks [事件]` | Lihat siapa yang melanggan hook dan hook yang diisytiharkan oleh plugin |
| `update status` / `check` / `run` / `reset` | Kemas kini automatik: semak status, semak versi baharu, pasang segera, kosongkan rekod kegagalan |

Selain itu, terdapat `migrate`, `user:grant-superadmin` / `user:revoke-superadmin`, `group:assign` / `group:remove`, `perms:list` dan lain-lain; lihat dokumentasi baris arahan.

Pangkalan data dieksport dengan `php bin/nomen backup`, fail disandarkan terus dari direktori tapak; cache dan fail sementara boleh dikecualikan. Proses penuh lihat [sandaran dan pemulihan](docs/integrate/backup-restore.nomen).

Pemeriksaan kesihatan boleh dilakukan pada halaman "Kesihatan tapak" di panel admin, atau dengan meminta `GET /api/admin/site-health`. Lokasi log dan alamat probe lihat [operasi harian](docs/ops/maintenance.nomen) dan [log dan pemantauan](docs/ops/logs.nomen).

---

## Pembangunan dan sambungan

Untuk menambah ciri, tulis plugin; untuk menukar antara muka, tulis kulit. Kedua-duanya tidak perlu mengubah kod teras.

### Plugin

Plugin diletakkan dalam `plugins/<slug>/` dan diterangkan dengan `plugin.json`. Selepas meletakkan direktori, jalankan `php bin/nomen plugins enable <slug>`; ia akan menjalankan migrasi, melaksanakan panggil balik pemasangan dan menulis ke `config/plugins.php`. `plugins list`, `plugins disable` dan `plugins uninstall` berfungsi sama.

Plugin bersambung dengan teras melalui hook; dalam manifes boleh diisytiharkan kebenaran, tetapan, sumber statik, tugas berjadual dan panggil balik kitaran hayat. `php bin/nomen hooks` dapat melihat hubungan langganan semasa.

Pakej keluaran menyertakan tujuh plugin:

| Plugin | Ditandakan lalai semasa pemasangan | Fungsi |
| --- | --- | --- |
| [`pages`](https://github.com/NomenID/plugin-pages) | Ya | Dokumentasi dalam tapak |
| [`open-platform`](https://github.com/NomenID/plugin-open-platform) | Ya | Platform terbuka pembangun |
| [`qr-login`](https://github.com/NomenID/plugin-qr-login) | Ya | Log masuk imbas kod: gunakan akaun yang telah log masuk pada telefon untuk mengimbas kod QR pada komputer |
| [`totp-qr`](https://github.com/NomenID/plugin-totp-qr) | Ya, kecuali pemasangan baris arahan | Jana kod QR pengesahan dua langkah secara setempat |
| [`geoip`](https://github.com/NomenID/plugin-geoip) | Tidak | Semak negara dan lokasi mengikut IP(perlu memasang geoip2 dan mmdb sendiri) |
| [`search`](https://github.com/NomenID/plugin-search) | Tidak | Carian dalam tapak |
| [`api-code`](https://github.com/NomenID/plugin-api-code) | Tidak | Ikat pengecam, hantar kod melalui API HTTP untuk log masuk |

Terdapat juga tiga yang tidak diedarkan bersama pakej, perlu dipasang sendiri apabila diperlukan: `attribution`(merekod sumber pendaftaran), `quick-central-login`(log masuk tanpa pengesahan untuk aplikasi pihak pertama), `site-notice`(bar pemberitahuan pada halaman log masuk / pendaftaran).

Dokumentasi pembangunan: [pembangunan plugin](docs/plugin-dev/index.nomen)

### Kulit

Kulit diletakkan dalam `skins/<slug>/` dan diterangkan dengan `skin.json`; ia boleh menimpa mana-mana templat, jadi keseluruhan rupa sistem akaun boleh ditukar. Kulit rasmi dikeluarkan secara berasingan, dan pakej keluaran menyertakan dua set:

| Kulit | Keterangan |
| --- | --- |
| [`nomen-2026`](https://github.com/NomenID/skin-nomen-2026) | Kulit lalai(disertakan dalam pakej) |
| [`nomen-2027`](https://github.com/NomenID/skin-nomen-2027) | Disertakan dalam pakej, boleh dipilih dalam tetapan selepas dipasang; mod terang / gelap mengikut sistem, dengan latar belakang langit berbintang |
| [`nomen-ssr`](https://github.com/NomenID/skin-nomen-ssr) | Kulit ringan(perlu dipasang secara manual) |

Dokumentasi pembangunan: [pembangunan kulit](docs/skin-dev/index.nomen)

### Bahagian hadapan dan ujian

Bahagian hadapan menggunakan Vue 3 + Vite, sumber berada dalam `frontend/`, dan hasil binaan dikeluarkan ke `public/assets/dist/`. Jika menggunakan pakej keluaran, anda tidak perlu membina sendiri.

```bash
cd frontend
npm install
npm run build
```

Ujian tidak memerlukan pemasangan kebergantungan Composer; ia merangkumi logik teras seperti TOTP, UNID, CAPTCHA dan OIDC:

```bash
php tests/run.php
```

### Struktur direktori

| Laluan | Kandungan |
| --- | --- |
| `src/` | Kelas teras: penghalaan, sesi, pangkalan data, e-mel, i18n, cache, log aktiviti |
| `controllers/` `templates/` | Pemprosesan permintaan dan templat PHP |
| `frontend/` | Sumber bahagian hadapan Vue + Vite |
| `public/` | Direktori akar Web |
| `bin/nomen` | Alat baris arahan |
| `database/` | Struktur jadual, migrasi, data benih |
| `config/` | Konfigurasi aplikasi, jenama, e-mel, platform terbuka, dsb. |
| `locales/` | Entri 25 bahasa teras(entri plugin dan kulit berada dalam `i18n/` masing-masing) |
| `plugins/` `skins/` | Plugin dan kulit |
| `docs/` | Dokumentasi dalam pakej |
| `tests/` | Ujian |
| `code-scripts/` | Skrip binaan dan penjanaan dokumentasi(tidak disertakan dalam pakej keluaran) |
| `scripts/` | Skrip latar belakang: baris gilir e-mel pemberitahuan, pengisian semula indeks sesi |

---

## Dokumentasi

- [dokumentasi dalam tapak](https://nomenid.org/w): pemasangan, konfigurasi, pembangunan sambungan, operasi
- [docs/README.nomen](docs/README.nomen): kandungan dokumentasi dalam pakej dan urutan bacaan
- [INSTALL.nomen](INSTALL.nomen): pemasangan, pengerahan, naik taraf
- [Kekunci Bot](docs/ops/bot-keys.nomen): terbitkan kekunci terhad untuk skrip dan tapak luaran
- [log kemas kini](https://nomenid.org/w/changelog) dan [GitHub Releases](https://github.com/NomenID/Nomen/releases): apa yang berubah dalam setiap versi, serta muat turun
- [SECURITY.nomen](SECURITY.nomen): laporan kelemahan keselamatan

Fail sumber dokumentasi ditulis dalam NomenCode(`README.nomen` dan `docs/**/*.nomen`), dan `.md` dalam repositori dijana oleh `php code-scripts/docs-build.php`.

## Maklum balas dan penyertaan

Masalah, cadangan dan pembetulan dokumentasi boleh dikemukakan terus sebagai Issue, atau hubungi kami melalui [halaman ini](https://caellab.org/who-we-are/contact/).

Jika ini masalah keselamatan, sila lihat dahulu [SECURITY.nomen](SECURITY.nomen) dan jangan umumkan secara terbuka.

---

## Lesen

| Skop | Lesen |
| --- | --- |
| Kod, templat, konfigurasi, entri bahasa(repositori teras dan pakej keluaran) | [GPL-3.0-only](LICENSE) |
| Dokumentasi dan teks bantuan(`docs/`, `README.md`, `INSTALL.md` dsb.) | [CZS v1](LICENSES/CZS-v1.txt) |
| Kandungan halaman laman rasmi [nomenid.org](https://nomenid.org/)(kecuali yang diisytiharkan sebaliknya) | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |

Perisian menggunakan GPL-3.0-only, terhad kepada versi 3 sahaja, tanpa "atau mana-mana versi yang lebih baharu". Dokumentasi dan teks bantuan menggunakan CaelLab Zero Subject License, Version 1(CZS v1), dan dokumentasi dalam tapak(`/w`) di laman rasmi juga dilesenkan di bawahnya.

Kod, plugin, kulit, dokumentasi dan entri bahasa dihasilkan bersama oleh NomenID Team dan penyumbang lain. Baris hak cipta menunjukkan pemegang hak cipta, bukan senarai penuh pengarang.

### Tentang NOTICE

[NOTICE](NOTICE) bukan lesen dan tidak menambah sebarang syarat; ia hanyalah beberapa cadangan:

- Kekalkan notis hak cipta, notis lesen dan kredit pengarang. Ini memang dikehendaki oleh GPLv3 semasa pengedaran; bagi penggunaan sendiri, ia hanya cadangan.
- Kekalkan halaman versi `/special/version`; ia menyenaraikan kredit untuk program, PHP, pangkalan data, perpustakaan kebergantungan, plugin dan kulit. Lesen plugin dan kulit masing-masing mungkin menghendaki paparan notis, dan perkara ini perlu anda semak sendiri.
- Nomen yang tidak diubah suai boleh terus dipanggil Nomen; fork yang telah mengubah suai kod disyorkan untuk menukar nama. Nama dan logo tidak termasuk dalam skop kebenaran GPLv3; ini hanyalah permintaan, bukan lesen tanda dagangan.
- Sebaik sahaja diedarkan, semua keperluan GPLv3 terpakai semula: sediakan sumber, kekalkan notis hak cipta dan lesen, tandakan pengubahsuaian. Menukar nama tidak dikira sebagai pengedaran dan tidak mengecualikan kewajipan ini.

"Powered by Nomen" pada halaman boleh dimatikan dalam `config/brand.php`; terpulang kepada anda.

---

Copyright (C) 2025–2026 Yunyun (Wang Yaoze)
