<h1>Pages: dokumentasi di dalam situs</h1>

Tulis halaman Markdown di dalam situs, tanpa perlu menjalankan situs dokumentasi terpisah. Secara default dipasang di `/w`.

## Memasang

Sudah disertakan dalam paket dan aktif secara default:

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'totp-qr'],
```

## Konfigurasi

`config/plugins/pages.json`:

```json
{
    "base_path": "/w",
    "sitemap": true,
    "sitemap_interval": 3600
}
```

`base_path` adalah titik pemasangan. Halaman "Titik pemasangan" di panel admin juga bisa mengubahnya (halaman yang sama mengedit file yang sama). Plugin mengembalikan `/` dan nilai kosong ke `/w`, jadi jangan berharap bisa memakainya untuk memasang dokumentasi di root situs — itu akan bertabrakan dengan halaman depan.

## Rute yang dibukanya

| Rute | Untuk siapa | Fungsinya |
| --- | --- | --- |
| `GET /w` | Publik | Indeks direktori, menampilkan halaman yang dikelompokkan berdasarkan direktori |
| `GET /w/{slug}` | Publik | Halaman tunggal; slug mendukung penyarangan (`local-docs/install`) |
| `GET /w/{slug}/edit` | Admin | Editor Markdown (form lama yang dirender server; panel admin sekarang SPA) |
| `POST /w/{slug}/edit` | Admin | Simpan |
| `POST /w/{slug}/delete` | Admin | Hapus |
| `POST /w/-/nav` | Admin | Simpan sidebar |
| `GET /w/sitemap` | Publik | Sitemap dokumentasi (dibuat otomatis; `/w/sitemap.xml` adalah aliasnya) |
| `GET /w/assets/pages` | Publik | Lembar gaya dokumentasi |

Di panel admin, ia berada di bawah "Konten": tiga tab "Semua / Terbit / Draf", ditambah halaman "Direktori" yang mengelola sidebar dan entri direktori.

## Sitemap

`/w/sitemap` (alias `/w/sitemap.xml`) dibuat dari halaman yang sudah terbit di database, jadi tidak perlu memperbarui manual setelah membuat, mengedit, atau menghapus halaman. Draf tidak pernah muncul; halaman `index` suatu direktori dikeluarkan di alamat direktori tersebut (`/w/local-docs`), dan `/w/local-docs/index` hanya dipertahankan jika direktori itu sendiri juga memiliki halaman dengan nama itu. Entri halaman membawa `lastmod`; respons membawa `ETag` dan `Cache-Control: public, max-age=...` (maksimal 3600 detik).

`sitemap` aktif secara default; `sitemap_interval` adalah interval pembuatan ulang (dalam detik, 60–86400, default 3600). Setelah halaman dibuat, diedit, dihapus, atau diimpor, kunci cache ikut berubah, sehingga permintaan berikutnya membuat ulang sitemap — yang lama tidak pernah disajikan basi.

Jika situs mengonfigurasi [tugas terjadwal](../ops/schedule.nomen), `pages.sitemap` membuatnya lebih dulu sesuai `sitemap_interval`; situs tanpa cron menghitungnya saat diminta dan menyimpannya dalam cache dengan durasi yang sama. Menyetel `sitemap` ke `false` membuat `/w/sitemap` mengembalikan 404, dan `/sitemap.xml` dari inti juga mengeluarkan `urlset` kosong.

`/sitemap.xml` di root situs disediakan oleh inti dan merupakan indeks yang menunjuk ke sitemap dokumentasi ini; `/robots.txt` juga sudah menunjuk ke sana.

## Cache

Daftar halaman di-cache selama 10 menit; HTML isi dan daftar isi halaman di-cache berdasarkan hash isi selama 7 hari; sitemap di-cache selama `sitemap_interval` (default 1 jam, disegarkan oleh tugas terjadwal, dihitung saat diminta dengan durasi cache yang sama jika permintaan tidak menemukannya). Membuat, mengedit, menghapus, mengimpor, atau mengubah menu direktori menaikkan nomor generasi, sehingga kunci lama langsung tidak lagi cocok; mengubah satu karakter pada isi adalah hash baru. "Setelan → Cache → Kosongkan cache" di panel admin membersihkan semuanya.

## Data

Dua tabel, dibuat sendiri oleh plugin (`CREATE TABLE IF NOT EXISTS`; tidak perlu migrasi):

| Tabel | Menyimpan apa |
| --- | --- |
| `pages` | Halaman: slug, judul, isi (Markdown), status, urutan, ringkasan, waktu pembaruan |
| `page_menus` | Entri direktori: path, judul, ringkasan, urutan, `mode` (`auto` / `manual`) |

Kolom `page_menus` **diisi otomatis**: pada kunjungan pertama setelah situs lama naik ke 1.2.0, plugin menjalankan `ALTER TABLE` sendiri untuk menambahkan `title` / `summary` / `sort_order` / `mode` — tanpa migrasi manual.

## Dua mode sidebar

- `manual`: daftar entri yang ditulis tangan di panel admin; situs lama memakai ini secara default dan perilakunya tidak berubah.
- `auto`: dibuat saat itu juga dari pohon slug. Subdirektori membentuk satu grup, **hanya rantai yang berisi halaman saat ini yang terbuka**, sisanya tertutup; daun diurutkan berdasarkan `sort_order` lalu judul. Judul grup adalah tautan ke dokumen pertama dalam grup (`index` lebih diutamakan) — tanpa JS ia langsung berpindah, dengan JS klik hanya membuka atau menutup, dan Ctrl / klik tengah tetap membuka tab baru.

Setelah beralih ke auto, halaman yang baru ditambahkan otomatis muncul di sidebar, tidak perlu menambah satu per satu secara manual.

## Navigasi baca

- **Daftar isi halaman**: judul h2 / h3 pada isi menghasilkan daftar isi, ditampilkan di kolom kanan pada layar lebar dan diringkas menjadi blok "Di halaman ini" yang dapat dilipat di atas isi pada layar sempit; halaman tanpa h2 / h3 tidak menampilkan apa pun. Setiap judul memiliki anchor (`## 安装` → `#安装`), sehingga Anda bisa langsung menautkan ke satu bagian.
- **Breadcrumb**: satu baris di atas isi, `文档 / 目录 / 子目录 / 当前页`. Nama direktori diambil dari judul pada entri direktori; jika tidak ada, judul halaman `index` direktori itu yang dipakai, dan jika masih tidak ada, tanda hubung pada slug menjadi spasi.
- **Sebelumnya / Berikutnya**: diurutkan sesuai sidebar saat ini (sama untuk auto dan menu tulisan tangan); halaman tanpa entri sidebar diurutkan berdasarkan `sort_order` dalam direktori yang sama.
- **Lipat sidebar**: pada layar lebar, sidebar kiri dan kolom daftar isi kanan masing-masing punya "Sembunyikan"; setelah dilipat, ada tombol kecil di atas isi untuk membukanya lagi. Status lipatan tersimpan dalam cookie (`nomen_docs_panes`) dan bertahan saat berpindah halaman dan me-refresh. Di bawah 1080px kedua tombol itu tidak ditampilkan.

## Mengimpor Markdown

```bash
php bin/nomen plugins pages:sync                                # 导入插件自带 content/
php bin/nomen plugins pages:import docs --prefix=local-docs     # 导入某个目录
php bin/nomen plugins pages:import docs-internal/x --prefix=oauth --update
```

- `--prefix` adalah prefiks path untuk impor di dalam situs dan menentukan slug (`local-docs/install`).
- Untuk judul, `title` pada frontmatter menang; jika tidak, H1 pertama pada isi yang dipakai (dan baris itu dihapus dari isi); jika keduanya tidak ada, nama file yang digunakan.
- `--update` menimpa halaman yang sudah ada; tanpa itu hanya halaman yang hilang yang ditambahkan dan halaman yang diedit di situs tidak pernah tertimpa. Jika file tidak menulis `sort:`, urutan yang diatur di situs dipertahankan.
- Direktori bersifat **rekursif**: jangan letakkan direktori yang tidak ingin diimpor di dalam direktori yang diimpor (misalnya, jangan letakkan catatan internal di bawah `docs/`).
- Tautan `.md` relatif otomatis ditulis ulang menjadi `/w/<前缀>/xxx`; referensi yang keluar dari direktori harus memakai alamat absolut, kalau tidak tautannya mati.

## Templat dan skin

Templat isi (`templates/page.php` dan `templates/index.php`) berada di direktori plugin sendiri dan **dimuat dengan `require` langsung, jadi skin tidak bisa menimpanya**. Lapisan luar memakai `templates/special.php` dari inti, yang bisa ditimpa skin, sehingga header dan footer konsisten dengan situs lainnya.

Untuk mengubah tata letak halaman dokumentasi:

- Ubah lembar gaya: CSS yang disajikan di `GET /w/assets/pages` (disertakan plugin), atau tambahkan aturan penimpaan di skin Anda sendiri.
- Ubah lapisan luar: timpa templat `special` dari inti; perhatikan ia membawa tiga variabel, `hideTitle` / `pageClass` / `extraCss`.

## Jebakan

- **`README` dalam slug**: `/w/*` milik Pages memiliki daftar putih nginx (`pages-mount.conf`), jadi kata sensitif yang dipakai sebagai slug tidak 404; tetapi jangan coba traversal path dengan hal-hal seperti `..`.
- **Alamat lama tidak dialihkan setelah `base_path` diubah**: tautan lama langsung 404, tautan di dalam situs ditulis ulang, dan yang eksternal urusan Anda sendiri.
- **Isi halaman hanya ada di database**: halaman seperti `/w/readme` dan `/w/download` diedit di panel admin, bukan di repositori; `docs/` di repositori hanyalah sumber impor.
- **Markdown tidak mendukung HTML mentah**: ia menjalankan `htmlspecialchars` sebelum merender, jadi menulis `<div>` akan tampil mentah sebagai teks.

## Daftar periksa

- [ ] `base_path` tidak bertabrakan dengan rute lain
- [ ] Impor memakai `--prefix` yang benar
- [ ] Mode sidebar sudah benar (auto disarankan untuk situs baru)
- [ ] Tautan di dalam situs sudah diklik semua; tidak ada yang seperti `/w/../`
