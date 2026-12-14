# config/nomencode.php

> Halaman ini dibuat oleh `code-scripts/docgen.php`; cukup buat ulang setelah mengubah kode; perubahan manual akan ditimpa.
>
> Sumber: `config/nomencode.php`

Pengaturan parser NomenCode: menggunakan PHP atau daemon yang menetap / executable C yang terpasang secara lokal, apakah akan memperluas templat file, sakelar daftar putih HTML, serta nilai default yang digunakan saat `@redirect` tidak menentukan kode status.

Total 9 item.

## Item konfigurasi

| Kunci | Variabel lingkungan | Nilai default | Deskripsi |
|---|---|---|---|
| `engine` | — | php | Parser: `php` menggunakan implementasi bawaan inti (default), `c` menggunakan daemon yang menetap atau executable NomenCode yang ditunjuk oleh `binary`, dan `auto` menggunakan C jika salah satunya tersedia. |
| `socket` | — | '' | Jalur soket Unix dari `nomencode daemon --socket`, misalnya `/run/nomencode/render.sock`. Jika diatur, proses yang menetap digunakan terlebih dahulu; satu rendering hanya membutuhkan satu kali perjalanan lokal; jika tidak dapat terhubung, otomatis kembali ke `binary` dan PHP. |
| `endpoint` | — | '' | `host:port` dari daemon, untuk Windows atau mesin lain; `socket` lebih diutamakan. |
| `binary` | — | '' | Jalur absolut parser C; digunakan untuk memulai subproses saat tidak ada daemon. Membiarkannya kosong berarti tidak menggunakan C. Di host BaoTa, direktori ini harus ditambahkan ke `open_basedir`. |
| `templates` | — | true | Apakah akan memperluas `{{Name\|arg}}` melalui hook `nomencode.template`. Inti tidak membaca berkas sendiri; templat disediakan oleh Pages. |
| `template_depth` | — | 16 | Kedalaman maksimum penyarangan templat; jika terlampaui, teks asli dipertahankan dan log ditulis. |
| `html` | — | true | Apakah akan mengizinkan HTML mentah dan blok `::html`. Saat dimatikan, kedua bentuk ditampilkan sebagai kode dan semua konten di-escape. |
| `timeout` | — | 1 | Berapa detik maksimum satu rendering C (daemon atau subproses) boleh menunggu; jika terlampaui, rendering tersebut kembali ke PHP. |
| `redirect_status` | — | 301 | Kode status yang digunakan saat `@redirect` tidak menentukan `code=` / `status=` / `permanent` / `temporary`; hanya boleh 301 atau 302. Pages default 301; tulis 302 untuk menyesuaikan dengan versi C baris perintah. |
