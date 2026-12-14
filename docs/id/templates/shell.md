# Templat: shell halaman

> Halaman ini dibuat oleh `code-scripts/docgen.php`; buat ulang setelah mengubah kode; perubahan manual akan tertimpa.
>
> Sumber: titik panggil `Response::view()` di kode dan `docs-internal/docmeta/templates.json`

### app-shell

Shell aplikasi Vue di sisi depan. Hanya mengeluarkan titik mount dan data awal; konten halaman ditangani oleh router frontend.

- Berkas: `templates/app-shell.php`
- Variabel: `appProps`, `title`

### admin-shell

Shell aplikasi Vue admin. Seperti frontend, ini adalah titik mount + data awal; tata letak disediakan oleh `admin-app.php` milik skin.

- Berkas: `templates/admin-shell.php`
- Variabel: `appProps`

### special

Shell halaman khusus. Halaman versi, halaman lisensi, halaman plugin — semua halaman `/special/<slug>` memakai lapisan ini.

- Berkas: `templates/special.php`
- Variabel: `title`, `body`, `n`, `name`, `extraCss`
  - `hideTitle`: beri true agar judul halaman tidak dirender (dipakai oleh plugin Pages)
  - `pageClass`: kelas yang ditambahkan ke wadah, misalnya `special-page--docs`
  - `extraCss`: array alamat stylesheet tambahan
