<h1>Menerbitkan plugin</h1>

Nomor versi, README, lisensi, dan proses rilis sebuah plugin adalah hal-hal yang independen dari inti. Peningkatan inti tidak seharusnya memaksa plugin ikut ditingkatkan, dan plugin tidak seharusnya berasumsi bahwa ia selalu dirilis sinkron dengan inti.

## Nomor versi

`major.minor.patch`, ditulis pada `version` di `plugin.json`:

| Posisi | Kapan diubah |
| --- | --- |
| `patch` | hanya perbaikan bug, perubahan teks, pergantian lisensi |
| `minor` | menambah kemampuan (hook baru, halaman baru, perintah baru) |
| `major` | perubahan yang tidak kompatibel: menghapus kunci konfigurasi, mengubah struktur tabel, menuntut versi inti yang lebih tinggi |

`requires.Nomen` ikut diubah: jika memakai antarmuka yang hanya ada di inti baru, naikkan batas bawahnya. **Batas bawah yang sedikit rendah tidak merugikan**; terlalu tinggi sama saja mengunci situs lama yang masih berfungsi.

## Sebelum rilis

```bash
# 1. 清单能读、插件能加载
php bin/nomen plugins list

# 2. 多语言齐全
php docs-internal/i18n/extract.php --check

# 3. 语法
find plugins/example -name '*.php' -exec php -l {} \;

# 4. 两种数据库都试过迁移
php bin/nomen plugins migrate example
```

Butir ke-4 mudah terlewat: secermat apa pun `.mysql.sql` ditulis, versi SQLite bisa punya perbedaan sintaks; kalau tidak dicoba secara lokal, tinggal menunggu laporan pengguna.

## Apa yang harus ada dalam paket

```
example/
├── plugin.json        必须
├── src/
├── templates/         有页面就带
├── layouts/           插件自带布局
├── assets/            CSS / JS / 图片
├── i18n/              25 份
├── database/migrations/
├── README.md          必须：写清这个插件干什么、装在哪、开了哪些地址
├── LICENSE            必须：协议全文
└── .git/              不要带进发布包
```

Bagian pertama `LICENSE` menulis pernyataan penulis sendiri, lalu satu baris kosong, kemudian teks lisensi selengkapnya; `license` pada `plugin.json` menulis identifikator SPDX, keduanya harus konsisten. Kepala file sumber juga mengikuti pola yang sama (kebiasaan repositori ini adalah tujuh baris: hak cipta, lisensi, penunjuk ke LICENSE, Source, Project).

## Yang harus dijelaskan README

- Plugin melakukan apa, dipasang di mana (`enabled` pada `config/plugins.php`)
- Alamat apa saja yang dibukanya: halaman khusus, titik mount, halaman admin, rute
- Apakah membuat tabel, migrasi apa yang dijalankan
- Perintah apa yang didaftarkan
- Ekstensi PHP apa yang dibutuhkan, syarat versi inti
- Lisensi

**Jangan biarkan pemelihara berikutnya menebak-nebak.** Ini satu-satunya butir dalam kontrak plugin yang tidak bisa diperiksa otomatis, tetapi paling memengaruhi pemeliharaan jangka panjang.

## Menerbitkan

```bash
git tag v1.2.0
git push origin main --tags
```

Di GitHub Release tuliskan apa yang berubah di versi ini (perubahan yang bisa dirasakan pengguna, bukan judul commit), lalu lampirkan zip atau paket sumber. Plugin umumnya tidak butuh situs unduhan terpisah: `git clone` adalah cara pemasangannya.

## Didistribusikan bersama paket inti

Jika plugin akan dikirim bersama paket rilis inti (saat ini enam: `pages`, `open-platform`, `geoip`, `totp-qr`, `search`, `api-code`), ada tiga hal yang harus dilakukan:

1. Tambahkan slug ke `$bundledPlugins` pada `code-scripts/build-dist.php` di repositori inti;
1. Daftar bawaan `enabled` pada `config/plugins.php` menentukan apakah plugin aktif secara bawaan setelah dipasang — **hati-hati**, mengaktifkan secara bawaan berarti setiap situs baru mendapat tambahan permukaan serangan dan beban pemeliharaan; `search` adalah contoh yang ikut dalam paket tetapi nonaktif secara bawaan;
1. Tambahkan satu baris ke tabel plugin resmi di `docs/plugins/index.md`.

Mesin pengemasan mengkloning plugin-plugin ini ke `plugins/` sebelum mengemas; jika satu saja hilang, skrip langsung keluar dengan error.

## Tidak didistribusikan bersama paket

Plugin tetap bisa diterbitkan hanya di repositorinya sendiri; pengguna mengkloning ke `plugins/<slug>` lalu mengaktifkannya. Dengan begitu paket inti tidak membesar karena plugin. `quick-central-login` yang resmi termasuk jenis ini.

## Jangan sampai data pengguna hilang saat peningkatan

- Migrasi hanya menambah ke depan; file yang sudah dirilis tidak diubah.
- Mengganti nama kunci konfigurasi harus sekaligus membaca kunci lama (`Plugins::config()` menggabungkan file ke atas nilai bawaan, kunci lama tetap terbaca), lalu hapus pada versi mayor berikutnya.
- Menghapus pemasangan plugin **bukan** menghapus tabel. Data yang tetap ada di database setelah pengguna menghapus direktori adalah hal yang baik; jika benar-benar ingin membersihkan, sediakan perintah `example:uninstall` dan biarkan pengguna yang memutuskan.
