<h1>Menulis Plugin</h1>

Plugin adalah sebuah direktori `plugins/<slug>/` yang berisi `plugin.json`. Memasang plugin tidak perlu mengubah kode inti: taruh ke `plugins/`, lalu aktifkan dengan `php bin/nomen plugins enable <slug>` (perintah itu menulis nama direktori ke `enabled` pada `config/plugins.php`).

Halaman ini mulai dari repositori kerangka, lalu mengubahnya langkah demi langkah menjadi plugin yang berfungsi. Halaman-halaman berikut membahas manifes, hook, halaman, halaman admin, templat, slot front-end, migrasi, API, dan dukungan multibahasa.

## 1. Ambil kerangka

```bash
git clone https://github.com/NomenID/plugin-skeleton plugins/example
```

Atau cukup salin direktori itu. Kerangka sudah menyertakan satu halaman khusus, satu hook, dan satu lembar gaya:

```
example/
├── plugin.json            清單
├── src/Plugin.php         boot + 鉤子處理函數
├── templates/status.php   /special/example 的正文
├── assets/example.css
├── i18n/en.json
├── i18n/zh-hans.json
└── LICENSE
```

Aktifkan:

```bash
php bin/nomen plugins enable example
```

Langkah ini menjalankan migrasi milik plugin, memanggil callback `install` / `enable` pada manifes, lalu menulis `config/plugins.php`. Bisa juga langsung mengubah array `enabled` pada berkas itu — efeknya sama, hanya callback yang dilewati.

Kunjungi `/special/example` untuk melihat tabel kecil bawaan kerangka; di bagian atas halaman masuk akan muncul satu baris pemberitahuan.

```bash
php bin/nomen plugins list
```

mendaftar semua plugin dan tiga statusnya: `aktif` / `tidak aktif` / `aktif tetapi gagal dimuat`. Di atas baris yang gagal dimuat biasanya ada baris alasan, misalnya `memerlukan Nomen >=1.5.0, saat ini 1.3.10`.

## 2. Apa yang terjadi saat permintaan masuk

1. `public/index.php` memanggil `Plugins::boot()`.
1. Membaca `enabled` dari `config/plugins.php`, mengurutkan sesuai `requires.plugins`, lalu membaca setiap `plugins/<slug>/plugin.json`.
1. Memvalidasi `requires` (versi Nomen, ekstensi PHP, plugin yang menjadi dependensi). Jika tidak terpenuhi, plugin dilewati, satu baris dicatat ke `error_log`, dan tidak ada yang tampil di halaman.
1. Mendaftarkan prefiks PSR-4 pada `autoload`, memasang `hooks`, `provides`, `permissions`, `settings`, halaman, titik pasang, `assets`, `schedule`, lalu memanggil `boot` paling akhir.
1. Rute inti didaftarkan setelah rute plugin, jadi plugin tidak bisa menimpa pintu masuk seperti `/login` atau `/oauth/*`.

`boot` hanya berjalan sekali dan cocok untuk mendaftarkan rute, halaman admin, dan perintah CLI. **Jangan** melakukan kueri basis data, mengirim email, atau menulis log di dalam `boot` — ia berjalan pada setiap permintaan.

## 3. Perubahan pertama: ganti slug

Slug pada kerangka adalah `example`; menggantinya dengan nama sendiri (misalnya `bookmarks`) menyentuh empat tempat:

| Tempat | Yang diubah |
| --- | --- |
| Nama direktori | `plugins/bookmarks/` |
| `plugin.json` | `name`, `description`, prefiks `autoload`, dan nama kelas di `boot` serta hook |
| `src/Plugin.php` | Baris `namespace Nomen\Plugin\Bookmarks;` |
| Pendaftaran `Assets` | `Plugins::style('bookmarks', 'bookmarks.css')`, sekaligus nama berkas asetnya |

Prefiks namespace lazimnya adalah `Nomen\Plugin\<slug dengan huruf pertama kapital>`, dengan direktori `src/`. Nama kelas dan nama berkas harus cocok, kalau tidak PSR-4 tidak akan menemukannya.

## 4. Ubah halaman ini

`renderStatus()` pada `src/Plugin.php` mengembalikan string HTML dan inti menaruhnya ke dalam kerangka halaman khusus:

```php
public static function renderStatus(): string
{
    return Response::viewPartial('@example/status', [
        'version' => self::version(),
    ]);
}
```

`Response::viewPartial('@<slug>/<templat>', $data)` merender `templates/status.php` dan mengembalikan hasilnya sebagai string. Data dikirim sebagai array asosiatif dan langsung dipakai sebagai variabel di templat (sudah di-`extract()`).

Semua keluaran di templat harus di-escape — itu syarat mutlak:

```php
<h2><?= htmlspecialchars(t('Bookmarks')) ?></h2>
```

## 5. Mengubah teks berarti mengubah kamus

Kunci `t()` adalah**kalimat asli bahasa Inggris**, bukan pengenal pendek. `t('Bookmarks')` ditampilkan apa adanya di situs Inggris; di situs Tionghoa ia mencari terjemahan `"Bookmarks"` di `i18n/zh-hans.json`; jika tidak ditemukan, kembali ke kalimat asli bahasa Inggris.

Jadi menambah satu teks berarti dua hal: tulis `t('English sentence.')` di kode, lalu tambahkan kalimat itu ke `i18n/en.json` (kunci = nilai) dan `i18n/zh-hans.json` (kunci = terjemahan Tionghoa). Bahasa lain yang belum ada hanya akan kembali ke bahasa Inggris, tidak akan error.

## 6. Men-debug

- **Layar putih / 500**: periksa log kesalahan PHP (`/www/wwwlogs/<domain>.error.log`; di lokal, lihat keluaran `php -S`). Plugin yang gagal dimuat belum tentu kesalahan fatal; `plugins list` akan menandainya.
- **Perubahan tidak berefek**: jika opcache aktif dan pemeriksaan stempel waktu dimatikan, reload PHP-FPM; berkas PHP murni biasanya langsung berefek setelah disimpan dan dimuat ulang.
- **Rute 404**: `Plugins::route()` hanya berfungsi di dalam `boot`; meski titik pasang sudah dideklarasikan di `plugin.json`, rutenya tetap harus didaftarkan sendiri.
- **Hook tidak berjalan**: pertama pastikan plugin berstatus `aktif` dengan `php bin/nomen plugins list`, lalu periksa apakah nama kelas dan metode pada `hooks` di manifes sudah benar.

## 7. Hal yang tidak boleh dilakukan

- **Jangan ALTER tabel inti.** Struktur tabel inti bukan API plugin dan berubah saat upgrade. Untuk menyimpan data, gunakan tabel milik plugin sendiri (lihat [Migrasi dan perintah](migrations.nomen)).
- **Jangan memasukkan `vendor/` ke direktori plugin.** Pasang dependensi di akar proyek; plugin langsung memakai autoloader.
- **Jangan menulis rahasia, Token, atau kata sandi ke `ActivityLog` atau isi notifikasi.** Area admin dan ekspor CSV sama-sama akan membawanya keluar.
- **Plugin berjalan dengan PHP berhak penuh**, setara dengan kode situs. Hanya pasang plugin yang tepercaya.

## Selanjutnya

| Ingin melihat | Ke mana |
| --- | --- |
| Setiap kolom `plugin.json` | [Kolom manifes](manifest.nomen) |
| Menulis deskripsi, mendaftarkan sintaks | [NomenCode](../nomencode.nomen) |
| Memasang hook untuk mengubah perilaku | [Hook](hooks.nomen) |
| Menambah halaman, rute, dan pintu masuk publik | [Halaman dan rute](pages-and-routes.nomen) |
| Menambah halaman admin | [Halaman admin](admin-pages.nomen) |
| Menempelkan UI ke halaman front-end | [Slot front-end](ui-slots.nomen) |
| Templat dan aset statis | [Templat dan aset](templates-and-assets.nomen) |
| Membuat tabel, menjalankan migrasi, mendaftarkan perintah | [Migrasi dan perintah](migrations.nomen) |
| Mengaktifkan, menonaktifkan, mencopot, mengupgrade | [Siklus hidup](lifecycle.nomen) |
| Menambah modul ke `/nomen-api` | [API situs](api.nomen) |
| Multibahasa | [Multibahasa](i18n.nomen) |
| Polling status seluler | [Status seluler dan konfirmasi di ponsel](mobile-status.nomen) |
| Rilis | [Rilis](release.nomen) |
