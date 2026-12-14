# Template: Beranda

> Halaman ini dibuat oleh `code-scripts/docgen.php`; buat ulang setelah mengubah kode — perubahan manual akan tertimpa.
>
> Sumber: titik panggilan `Response::view()` di kode dan `docs-internal/docmeta/templates.json`

### home

Beranda default. Output PHP murni; judul, subjudul, dan tombol dibaca dari pengaturan situs, dan bagian isi ditentukan oleh hook `homepage.sections`.

- Berkas: `templates/home.php`
- Variabel: `home`, `brand`, `urls`, `links`

### home-page

Pembungkus saat beranda menunjuk ke halaman Pages. Menempatkan isi halaman ke dalam kerangka situs tanpa tata letak tambahan.

- Berkas: `templates/home-page.php`
- Variabel: `page`, `html`

### home-custom

Pembungkus untuk template beranda kustom. HTML yang dikembalikan oleh `config/home-*.php` disematkan langsung; situs resmi menggunakannya untuk memasang `home-nomenid.php`.

- Berkas: `templates/home-custom.php`
- Variabel: `body`
