# Templat: cangkerang halaman

> Halaman ini dijana oleh `code-scripts/docgen.php`; janakan semula selepas menukar kod; suntingan manual akan ditimpa.
>
> Sumber: titik panggilan `Response::view()` dalam kod dan `docs-internal/docmeta/templates.json`

### app-shell

Cangkerang aplikasi Vue bahagian hadapan. Hanya mengeluarkan titik pelekap dan data awal; kandungan halaman diuruskan oleh penghala bahagian hadapan.

- Fail: `templates/app-shell.php`
- Pemboleh ubah: `appProps`, `title`

### admin-shell

Cangkerang aplikasi Vue pentadbiran. Seperti bahagian hadapan, ini ialah titik pelekap + data awal; reka letak disediakan oleh `admin-app.php` skin.

- Fail: `templates/admin-shell.php`
- Pemboleh ubah: `appProps`

### special

Cangkerang halaman khas. Halaman versi, halaman lesen, halaman pemalam — semua halaman `/special/<slug>` menggunakan lapisan ini.

- Fail: `templates/special.php`
- Pemboleh ubah: `title`, `body`, `n`, `name`, `extraCss`
  - `hideTitle`: hantar true untuk tidak merender tajuk halaman (digunakan oleh pemalam Pages)
  - `pageClass`: kelas yang ditambahkan pada bekas, contohnya `special-page--docs`
  - `extraCss`: tatasusunan alamat stylesheet tambahan
