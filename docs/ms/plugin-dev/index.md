<h1>Menulis Pemalam</h1>

Pemalam ialah direktori `plugins/<slug>/` yang mengandung `plugin.json`. Memasang pemalam tidak perlu mengubah kod teras: letakkan dalam `plugins/`, kemudian aktifkan dengan `php bin/nomen plugins enable <slug>` (ia menulis nama direktori ke dalam `enabled` pada `config/plugins.php`).

Halaman ini bermula daripada repositori rangka dan mengubahnya langkah demi langkah menjadi pemalam yang berfungsi. Halaman-halaman seterusnya masing-masing membincangkan manifes, cangkuk, halaman, halaman admin, templat, slot hadapan, migrasi, API dan sokongan berbilang bahasa.

## 1. Dapatkan rangka

```bash
git clone https://github.com/NomenID/plugin-skeleton plugins/example
```

Atau salin sahaja direktori itu. Rangka sudah mengandungi satu halaman khas, satu cangkuk dan satu helaian gaya:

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

Aktifkannya:

```bash
php bin/nomen plugins enable example
```

Langkah ini menjalankan migrasi pemalam sendiri, memanggil panggilan balik `install` / `enable` dalam manifes, kemudian menulis `config/plugins.php`. Anda juga boleh terus mengubah tatasusunan `enabled` dalam fail itu — kesan sama, cuma panggilan balik dilangkau.

Lawati `/special/example` untuk melihat jadual kecil yang dibawa rangka; satu baris notis akan muncul di bahagian atas halaman log masuk.

```bash
php bin/nomen plugins list
```

menyenaraikan semua pemalam dan tiga statusnya: `diaktifkan` / `tidak diaktifkan` / `diaktifkan tetapi gagal dimuat`. Di atas baris yang gagal dimuat selalunya ada baris sebab, contohnya `memerlukan Nomen >=1.5.0, semasa 1.3.10`.

## 2. Apa yang berlaku apabila permintaan tiba

1. `public/index.php` memanggil `Plugins::boot()`.
1. Membaca `enabled` daripada `config/plugins.php`, menyusun urutan mengikut `requires.plugins`, kemudian membaca setiap `plugins/<slug>/plugin.json`.
1. Mengesahkan `requires` (versi Nomen, sambungan PHP, pemalam yang dijadikan kebergantungan). Jika tidak dipenuhi, pemalam dilangkau, satu baris dicatat ke `error_log` dan tiada apa-apa dipaparkan pada halaman.
1. Mendaftarkan awalan PSR-4 pada `autoload`, memasang `hooks`, `provides`, `permissions`, `settings`, halaman, titik lekap, `assets`, `schedule` dan kemudian memanggil `boot` paling akhir.
1. Laluan teras didaftarkan selepas laluan pemalam, jadi pemalam tidak boleh menimpa pintu masuk seperti `/login` atau `/oauth/*`.

`boot` hanya berjalan sekali dan sesuai untuk mendaftarkan laluan, halaman admin dan perintah CLI. **Jangan** membuat pertanyaan pangkalan data, menghantar e-mel atau menulis log di dalam `boot` — ia berjalan pada setiap permintaan.

## 3. Perubahan pertama: tukar slug

Slug pada rangka ialah `example`; menukarnya kepada nama sendiri (misalnya `bookmarks`) menyentuh empat tempat:

| Tempat | Apa yang diubah |
| --- | --- |
| Nama direktori | `plugins/bookmarks/` |
| `plugin.json` | `name`, `description`, awalan `autoload` dan nama kelas dalam `boot` serta cangkuk |
| `src/Plugin.php` | Baris `namespace Nomen\Plugin\Bookmarks;` |
| Pendaftaran `Assets` | `Plugins::style('bookmarks', 'bookmarks.css')`, sekali gus nama fail aset |

Awalan namespace biasanya ialah `Nomen\Plugin\<slug dengan huruf pertama besar>`, dengan direktori `src/`. Nama kelas dan nama fail mesti sepadan, jika tidak PSR-4 tidak akan menemuinya.

## 4. Ubah halaman ini

`renderStatus()` pada `src/Plugin.php` mengembalikan rentetan HTML dan teras meletakkannya ke dalam kerangka halaman khas:

```php
public static function renderStatus(): string
{
    return Response::viewPartial('@example/status', [
        'version' => self::version(),
    ]);
}
```

`Response::viewPartial('@<slug>/<templat>', $data)` merender `templates/status.php` dan mengembalikan hasilnya sebagai rentetan. Data dihantar sebagai tatasusunan bersekutu dan terus digunakan sebagai pemboleh ubah dalam templat (sudah di-`extract()`).

Semua output dalam templat mesti di-escape — ini syarat keras:

```php
<h2><?= htmlspecialchars(t('Bookmarks')) ?></h2>
```

## 5. Menukar teks bermaksud menukar kamus

Kunci `t()` ialah**ayat asal bahasa Inggeris**, bukan pengecam pendek. `t('Bookmarks')` dipaparkan seadanya di laman Inggeris; di laman Cina ia mencari terjemahan bagi `"Bookmarks"` dalam `i18n/zh-hans.json`; jika tiada, ia jatuh kembali kepada ayat asal bahasa Inggeris.

Jadi menambah satu teks bermaksud dua perkara: tulis `t('English sentence.')` dalam kod, kemudian tambahkan ayat itu ke `i18n/en.json` (kunci = nilai) dan `i18n/zh-hans.json` (kunci = terjemahan Cina). Bahasa lain yang tiada hanya akan jatuh kembali kepada bahasa Inggeris, tidak akan ralat.

## 6. Menyahpepijat

- **Skrin putih / 500**: periksa log ralat PHP (`/www/wwwlogs/<domain>.error.log`; di tempatan, lihat output `php -S`). Pemalam yang gagal dimuat belum tentu ralat maut; `plugins list` akan menandainya.
- **Perubahan tidak berkesan**: jika opcache aktif dan pemeriksaan cap masa dimatikan, reload PHP-FPM; fail PHP tulen biasanya berkesan selepas disimpan dan dimuat semula.
- **Laluan 404**: `Plugins::route()` hanya berkesan dalam `boot`; walaupun titik lekap diisytiharkan dalam `plugin.json`, laluan tetap perlu didaftarkan sendiri.
- **Cangkuk tidak berjalan**: dahulu sahkan pemalam berstatus `diaktifkan` dengan `php bin/nomen plugins list`, kemudian semak sama ada nama kelas dan kaedah pada `hooks` dalam manifes dieja dengan betul.

## 7. Perkara yang tidak patut dilakukan

- **Jangan ALTER jadual teras.** Struktur jadual teras bukan API pemalam dan akan berubah semasa naik taraf. Untuk menyimpan data, gunakan jadual pemalam sendiri (lihat [Migrasi dan perintah](migrations.nomen)).
- **Jangan masukkan `vendor/` ke direktori pemalam.** Pasang kebergantungan di akar projek; pemalam terus menggunakan pemuat automatik.
- **Jangan tulis rahsia, Token atau kata laluan ke `ActivityLog` atau isi notifikasi.** Kawasan admin dan eksport CSV kedua-duanya akan membawanya keluar.
- **Pemalam berjalan dengan PHP penuh keizinan**, setara dengan kod laman. Hanya pasang pemalam yang dipercayai.

## Seterusnya

| Ingin melihat | Ke mana |
| --- | --- |
| Setiap medan `plugin.json` | [Medan manifes](manifest.nomen) |
| Menulis penerangan, mendaftarkan sintaks | [NomenCode](../nomencode.nomen) |
| Memasang cangkuk untuk mengubah tingkah laku | [Cangkuk](hooks.nomen) |
| Menambah halaman, laluan dan pintu masuk awam | [Halaman dan laluan](pages-and-routes.nomen) |
| Menambah halaman admin | [Halaman admin](admin-pages.nomen) |
| Melekatkan UI pada halaman hadapan | [Slot hadapan](ui-slots.nomen) |
| Templat dan aset statik | [Templat dan aset](templates-and-assets.nomen) |
| Membina jadual, menjalankan migrasi, mendaftarkan perintah | [Migrasi dan perintah](migrations.nomen) |
| Mengaktifkan, menyahaktifkan, menyahpasang, menaik taraf | [Kitaran hayat](lifecycle.nomen) |
| Menambah modul ke `/nomen-api` | [API laman](api.nomen) |
| Berbilang bahasa | [Berbilang bahasa](i18n.nomen) |
| Polling status mudah alih | [Status mudah alih dan pengesahan pada telefon](mobile-status.nomen) |
| Keluaran | [Keluaran](release.nomen) |
