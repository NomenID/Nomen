<h1>Halaman tapak (Pages)</h1>

Tulis halaman Markdown terus dalam tapak, tanpa perlu membina tapak dokumentasi berasingan. Secara lalai tersedia di `/w`.

## Mengaktifkan

Disertakan dalam pakej dan aktif secara lalai. Titik pasang:

```json
// config/plugins/pages.json
{"base_path": "/w", "history": "public", "html": true, "sitemap": true, "sitemap_interval": 3600}
```

Titik pasang boleh diubah dalam panel admin. `history` boleh berupa `public`, `editors` atau `admin`; apabila ditetapkan kepada `admin`, hanya pentadbir yang dapat melihat sejarah halaman, manakala pelawat biasa (termasuk yang boleh menyunting) akan menerima 404 apabila membuka alamat sejarah. `html` aktif secara lalai; HTML dalam isi halaman melalui penapis senarai putih; apabila ditetapkan kepada `false`, semuanya di-escape sebagai teks. `sitemap` aktif secara lalai, dan `sitemap_interval` ialah selang penjanaan semula (dalam saat, 60–86400, lalai 3600); sebaik halaman berubah, kunci cache turut berubah, dan permintaan seterusnya terus menjana semula.

## Menulis halaman

Panel admin → 'Kandungan' → Baharu, atau import direktori:

```bash
php bin/nomen plugins pages:sync                                        # 插件自带 content/
php bin/nomen plugins pages:import docs --prefix=local-docs --update    # 导入目录
```

- Halaman boleh ditulis dalam Markdown atau NomenCode, dan Pages mengesan format daripada isi: `@nomencode` sendirian pada satu baris ialah pengisytiharan dan keseluruhan halaman dirender dengan NomenCode. Tanpa pengisytiharan, ciri pertama yang muncul menentukan — ciri Markdown seperti tajuk `#`, senarai, pautan, atau ciri NomenCode seperti tajuk `::`, tag sebaris; jika tiada kedua-duanya, Markdown digunakan. Tajuk dan jadual kandungan di kanan tetap dijana seperti biasa.
- Isi halaman boleh memuatkan HTML terus: tag aras blok (`<div>`, `<table>`, `<details>`, dsb.) berakhir pada baris kosong, dan tag sebaris (`<b>`, `<span>`, `<a>`, dsb.) bercampur dengan teks seperti biasa. Tag dan atribut semuanya melalui senarai putih; skrip, atribut peristiwa dan alamat `javascript:` dibuang.
- Halaman `@nomencode` dan templat dalam `templates/` juga boleh menggunakan HTML; selepas parameter templat dikembangkan, kandungan melalui penapis sekali lagi.
- `--prefix` menentukan laluan dalam tapak (`local-docs/install`).
- `--update` menimpa halaman sedia ada; tanpanya, hanya halaman yang kurang ditambah.
- Direktori dibaca **secara rekursif**; jangan letakkan nota dalaman dalam direktori yang diimport.
- Pautan `.md` relatif ditulis semula menjadi alamat dalam tapak; rujukan merentas direktori perlu menggunakan alamat mutlak.

Tambahkan `?view=nomenpagesraw` pada penghujung alamat halaman untuk melihat isi yang belum dirender; keluarannya ialah `text/plain`. Draf hanya boleh diakses oleh mereka yang boleh menyunting.

## Sejarah

Setiap simpanan meninggalkan satu versi; butang 'Sejarah' di penjuru kanan atas halaman membolehkan perbandingan dan pemulihan. Pada halaman sejarah, pentadbir boleh memadam versi individu dan juga mengosongkan keseluruhan sejarah halaman; isi halaman tidak terjejas. Pemadaman versi direkod dalam log aktiviti.

## Bar sisi

`page_menus` mempunyai dua mod:

- `manual`: entri yang ditulis manual dalam panel (lalai untuk tapak lama).
- `auto`: dijana daripada pokok slug; subdirektori membentuk satu kumpulan, dan kumpulan halaman semasa dikembangkan. Halaman baharu muncul secara automatik.

## Data

Dua jadual yang dicipta sendiri oleh plugin (`CREATE TABLE IF NOT EXISTS`, tanpa perlu menjalankan migrasi): `pages`, `page_menus`. Selepas naik taraf, tapak lama secara automatik menambah lajur baharu `page_menus` pada lawatan pertama.

## Penerangan terperinci

Senarai alamat, butiran import, sempadan antara templat dan kulit, serta had keupayaan Markdown: lihat [Plugin rasmi / Pages](plugins/pages.nomen)。
