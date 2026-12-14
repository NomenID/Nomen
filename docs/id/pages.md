<h1>Halaman situs (Pages)</h1>

Tulis halaman Markdown langsung di situs, tanpa perlu membuat situs dokumentasi terpisah. Secara default tersedia di `/w`.

## Mengaktifkan

Sudah disertakan dalam paket dan aktif secara default. Titik pemasangan:

```json
// config/plugins/pages.json
{"base_path": "/w", "history": "public", "html": true, "sitemap": true, "sitemap_interval": 3600}
```

Titik pemasangan dapat diubah di panel admin. `history` dapat berupa `public`, `editors`, atau `admin`; jika disetel ke `admin`, hanya admin yang dapat melihat riwayat halaman, sementara pengunjung biasa (termasuk yang dapat mengedit) akan mendapat 404 saat membuka alamat riwayat. `html` aktif secara default; HTML dalam isi halaman melewati filter daftar putih; jika disetel ke `false`, semuanya di-escape sebagai teks. `sitemap` aktif secara default, dan `sitemap_interval` adalah interval regenerasi (dalam detik, 60–86400, default 3600); begitu halaman berubah, kunci cache ikut berubah, dan permintaan berikutnya langsung meregenerasi.

## Menulis halaman

Panel admin → 'Konten' → Baru, atau impor direktori:

```bash
php bin/nomen plugins pages:sync                                        # 插件自带 content/
php bin/nomen plugins pages:import docs --prefix=local-docs --update    # 导入目录
```

- Halaman dapat ditulis dalam Markdown atau NomenCode, dan Pages mendeteksi format dari isinya: `@nomencode` sendirian di satu baris adalah deklarasi dan seluruh halaman dirender dengan NomenCode. Tanpa deklarasi, fitur pertama yang muncul yang menentukan — fitur Markdown seperti judul `#`, daftar, tautan, atau fitur NomenCode seperti judul `::`, tag sebaris; jika tidak ada keduanya, Markdown yang dipakai. Judul dan daftar isi di kanan tetap dibuat seperti biasa.
- Isi halaman dapat langsung memuat HTML: tag tingkat blok (`<div>`, `<table>`, `<details>`, dst.) berakhir di baris kosong, dan tag inline (`<b>`, `<span>`, `<a>`, dst.) tetap bercampur dengan teks seperti biasa. Tag dan atribut semuanya melewati daftar putih; skrip, atribut peristiwa, dan alamat `javascript:` dibuang.
- Halaman `@nomencode` dan templat di `templates/` juga dapat memakai HTML; setelah parameter templat diekspansi, konten akan melewati filter sekali lagi.
- `--prefix` menentukan jalur di dalam situs (`local-docs/install`).
- `--update` menimpa halaman yang sudah ada; tanpa opsi itu, hanya halaman yang kurang yang ditambahkan.
- Direktori dibaca **secara rekursif**; jangan letakkan catatan internal di direktori yang diimpor.
- Tautan `.md` relatif ditulis ulang menjadi alamat internal situs; referensi lintas direktori harus memakai alamat absolut.

Tambahkan `?view=nomenpagesraw` di belakang alamat halaman untuk melihat isi yang belum dirender; keluarannya berupa `text/plain`. Draf hanya bisa diakses oleh yang dapat mengedit.

## Riwayat

Setiap penyimpanan menyisakan satu versi; tombol 'Riwayat' di pojok kanan atas halaman memungkinkan perbandingan dan pemulihan. Di halaman riwayat, admin dapat menghapus versi individual dan juga mengosongkan seluruh riwayat halaman; isi halaman tidak terpengaruh. Penghapusan versi dicatat dalam log aktivitas.

## Bilah samping

`page_menus` memiliki dua mode:

- `manual`: entri yang ditulis manual di panel (default untuk situs lama).
- `auto`: dibuat dari pohon slug; subdirektori membentuk satu grup, dan grup yang memuat halaman saat ini diperluas. Halaman baru muncul otomatis.

## Data

Dua tabel yang dibuat sendiri oleh plugin (`CREATE TABLE IF NOT EXISTS`, tidak perlu menjalankan migrasi): `pages`, `page_menus`. Setelah peningkatan, situs lama otomatis menambahkan kolom baru `page_menus` pada kunjungan pertama.

## Penjelasan terperinci

Daftar alamat, detail impor, batas antara templat dan skin, serta keterbatasan kemampuan Markdown: lihat [Plugin resmi / Pages](plugins/pages.nomen)。
