<h1>Pages: Dokumentasi dalam tapak</h1>

Tulis halaman Markdown di dalam tapak anda tanpa perlu menyediakan tapak dokumentasi berasingan. Secara lalai ia dipasang di `/w`.

## Pasang

Disertakan dalam pakej dan diaktifkan secara lalai:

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

`base_path` ialah titik lekap. Ia juga boleh diubah dari halaman "Titik Masuk" di panel admin (fail yang sama diubah). Pemalam akan menggantikan `/` dan nilai kosong dengan `/w`, jadi jangan harap dapat meletakkan dokumentasi di laluan akar dengannya — itu akan bercanggah dengan halaman utama.

## Alamat yang disediakan

| Alamat | Akses | Fungsi |
| --- | --- | --- |
| `GET /w` | Awam | Halaman indeks direktori, menyenaraikan halaman mengikut kumpulan direktori |
| `GET /w/{slug}` | Awam | Halaman tunggal, slug menyokong hierarki (`local-docs/install`) |
| `GET /w/{slug}/edit` | Pentadbir | Editor Markdown (borang terus lama; panel admin kini SPA) |
| `POST /w/{slug}/edit` | Pentadbir | Simpan |
| `POST /w/{slug}/delete` | Pentadbir | Padam |
| `POST /w/-/nav` | Pentadbir | Simpan sidebar |
| `GET /w/sitemap` | Awam | Sitemap dokumentasi (dijana automatik; `/w/sitemap.xml` ialah sinonim) |
| `GET /w/assets/pages` | Awam | Helaian gaya dokumentasi |

Di panel admin, di bawah "Kandungan": tiga tab "Semua / Diterbitkan / Draf", serta satu halaman "Direktori" untuk mengurus sidebar dan rekod direktori.

## Sitemap

`/w/sitemap` (alias `/w/sitemap.xml`) dijana daripada halaman yang telah diterbitkan dalam pangkalan data; selepas mencipta, mengubah atau memadam halaman, anda tidak perlu mengemas kininya secara manual. Draf tidak akan muncul; halaman `index` bagi direktori dikeluarkan pada alamat direktori (`/w/local-docs`), dan `/w/local-docs/index` hanya dikekalkan jika direktori itu sendiri turut mempunyai halaman dengan nama yang sama. Entri halaman membawa `lastmod`, dan respons membawa `ETag` serta `Cache-Control: public, max-age=...` (maksimum 3600 saat).

`sitemap` diaktifkan secara lalai; `sitemap_interval` ialah selang penjanaan semula (saat, 60–86400, lalai 3600). Selepas halaman dicipta, diubah, dipadam atau diimport, kunci cache turut bertukar, jadi ia akan dijana semula pada permintaan berikutnya dan sitemap lama tidak akan terus digunakan.

Jika tapak mengkonfigurasikan [tugas berjadual](../ops/schedule.nomen), `pages.sitemap` dijana lebih awal mengikut `sitemap_interval`; tapak tanpa cron akan mengiranya semasa permintaan, dengan cache pada tempoh yang sama. Setelah `sitemap` ditetapkan kepada `false`, `/w/sitemap` akan mengembalikan 404, dan `/sitemap.xml` teras turut mengeluarkan `urlset` kosong.

`/sitemap.xml` di akar tapak disediakan oleh teras dan merupakan indeks yang menunjuk kepada sitemap dokumentasi ini; `/robots.txt` juga telah menunjuk kepadanya.

## Cache

Senarai halaman dicache selama 10 minit, HTML kandungan dan senarai kandungan halaman ini dicache selama 7 hari mengikut hash kandungan, dan sitemap dicache selama `sitemap_interval` (lalai 1 jam, disegarkan oleh tugas berjadual; jika tiada dalam permintaan, ia dikira semasa permintaan dan dicache pada tempoh yang sama). Mencipta, mengedit, memadam atau mengimport halaman, serta menukar menu direktori, akan menambah nombor generasi sebanyak +1, dan kunci lama serta-merta tidak lagi padan; menukar satu aksara dalam kandungan menghasilkan hash baharu. Ia boleh dikosongkan sepenuhnya melalui "Tetapan → Cache → Kosongkan Cache" di panel admin.

## Data

Dua jadual, dicipta sendiri oleh pemalam (`CREATE TABLE IF NOT EXISTS`, tiada migrasi perlu dijalankan):

| Jadual | Kandungan |
| --- | --- |
| `pages` | Halaman: slug, tajuk, kandungan (Markdown), status, susunan, ringkasan, masa kemas kini |
| `page_menus` | Rekod direktori: laluan, tajuk, ringkasan, susunan, `mode` (`auto` / `manual`) |

Lajur `page_menus` **ditambah secara automatik**: pada lawatan pertama selepas tapak lama dinaik taraf ke 1.2.0, pemalam sendiri menjalankan `ALTER TABLE` untuk menambah `title` / `summary` / `sort_order` / `mode`; tiada migrasi manual perlu dijalankan.

## Dua mod sidebar

- `manual`: senarai entri ditulis tangan di panel admin; ini lalai untuk tapak lama dan tingkah laku tidak berubah.
- `auto`: dijana serta-merta daripada pokok slug. Subdirektori menjadi satu kumpulan, **hanya rantai yang mengandungi halaman semasa dikembangkan**, selebihnya dilipat; daun diisih mengikut `sort_order` kemudian tajuk. Tajuk kumpulan ialah pautan kepada dokumen pertama dalam kumpulan (keutamaan kepada `index`) — tanpa JS ia terus melompat, dengan JS klik hanya mengembangkan atau melipat, dan klik Ctrl / butang tengah tetap membuka tab baharu seperti biasa.

Selepas bertukar kepada auto, halaman yang baharu ditambah akan muncul secara automatik dalam sidebar, tanpa perlu menambah satu entri secara manual setiap kali.

## Navigasi membaca

- **Senarai kandungan halaman ini**: h2 / h3 kandungan menjana senarai kandungan; pada skrin lebar ia dilekatkan di sebelah kanan, pada skrin sempit ia dilipat menjadi satu blok boleh lipat bernama "Senarai Kandungan Halaman Ini" di atas kandungan; halaman tanpa h2 / h3 tidak memaparkannya. Semua tajuk membawa sauh (`## 安装` → `#安装`), jadi anda boleh terus memaut ke satu bahagian tertentu.
- **Breadcrumb**: satu baris di atas kandungan: `文档 / 目录 / 子目录 / 当前页`. Nama direktori diambil daripada tajuk dalam rekod direktori; jika tiada, gunakan tajuk halaman `index` direktori itu; jika masih tiada, gantikan sempang slug dengan ruang.
- **Sebelum / Seterusnya**: diisih mengikut susunan sidebar semasa (auto dan menu tulisan tangan adalah sama); halaman yang tiada dalam sidebar diisih mengikut `sort_order` dalam direktori yang sama.
- **Lipat sidebar**: pada skrin lebar, sidebar kiri dan senarai kandungan kanan masing-masing mempunyai butang "Sembunyi"; selepas dilipat, satu butang kecil kekal di atas kandungan untuk mengembangkannya semula. Keadaan lipatan disimpan dalam cookie (`nomen_docs_panes`) dan kekal merentas halaman serta muat semula. Kedua-dua butang ini tidak dipaparkan di bawah 1080px.

## Import Markdown

```bash
php bin/nomen plugins pages:sync                                # 导入插件自带 content/
php bin/nomen plugins pages:import docs --prefix=local-docs     # 导入某个目录
php bin/nomen plugins pages:import docs-internal/x --prefix=oauth --update
```

- `--prefix` ialah awalan laluan untuk import ke dalam tapak dan menentukan slug (`local-docs/install`).
- Tajuk: pertama lihat `title` dalam frontmatter; jika tiada, ambil H1 pertama kandungan (dan buang baris itu daripada kandungan); jika kedua-duanya tiada, gunakan nama fail.
- `--update` menimpa halaman yang sedia ada; tanpa ia, hanya yang kurang diisi dan halaman yang diubah dalam tapak tidak akan ditimpa. Jika fail tidak menulis `sort:`, susunan yang telah diatur dalam tapak dikekalkan.
- Direktori adalah **rekursif**: jangan letak direktori yang tidak mahu diimport di dalam direktori yang diimport (misalnya jangan letak nota dalaman di bawah `docs/`).
- Pautan `.md` relatif akan ditulis semula secara automatik kepada `/w/<前缀>/xxx`; rujukan yang keluar dari direktori mesti ditulis dengan alamat mutlak, jika tidak ia menjadi pautan mati.

## Templat dan kulit

Templat kandungan (`templates/page.php`, `templates/index.php`) berada dalam direktori pemalam sendiri dan **terus `require`, jadi kulit tidak boleh menimpa**. Lapisan luar menggunakan `templates/special.php` teras, yang boleh ditimpa oleh kulit, jadi pengepala dan pengaki halaman kekal sepadan dengan tapak.

Untuk mengubah susun atur halaman dokumentasi:

- Ubah helaian gaya: CSS yang dihidangkan oleh `GET /w/assets/pages` (disertakan dengan pemalam), atau tambah peraturan timpa dalam kulit sendiri.
- Ubah cangkang: timpa templat `special` teras; perhatikan ia membawa tiga pemboleh ubah `hideTitle` / `pageClass` / `extraCss`.

## Perangkap

- **`README` dalam slug**: `/w/*` Pages mempunyai senarai putih nginx (`pages-mount.conf`), jadi kata sensitif sebagai slug tidak akan 404; tetapi jangan cuba traversal laluan seperti `..`.
- **Menukar `base_path` tidak mengalihkan alamat lama**: pautan lama terus 404, pautan dalam tapak akan ditulis semula, dan yang luaran perlu diurus sendiri.
- **Kandungan hanya wujud dalam pangkalan data**: halaman seperti `/w/readme`, `/w/download` diubah di panel admin, tidak wujud dalam repositori; `docs/` dalam repositori hanyalah sumber import.
- **Markdown tidak menyokong HTML mentah**: ia melalui `htmlspecialchars` dahulu sebelum dirender, jadi menulis `<div>` akan dipaparkan sebagai teks apa adanya.

## Senarai semak

- [ ] `base_path` tidak bercanggah dengan laluan lain
- [ ] Import menggunakan `--prefix` yang betul
- [ ] Mod sidebar dipilih dengan betul (tapak baharu disyorkan auto)
- [ ] Pautan dalam tapak telah diklik satu per satu, tiada yang seperti `/w/../`
