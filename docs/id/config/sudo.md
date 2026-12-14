# config/sudo.php

> Halaman ini dibuat oleh `code-scripts/docgen.php`; setelah mengubah kode, buat ulang saja — perubahan manual akan tertimpa.
>
> Sumber: `config/sudo.php`

Mode sudo: masa berlaku sesi saat idle, batas laju percobaan verifikasi, dan berapa kali peringatan klasik ditampilkan. Terminal web memverifikasi ulang lewat tautan verifikasi (TOTP atau kata sandi); CLI tetap menerima kata sandi.

Total 4 item.

## Item konfigurasi

| Kunci | Variabel lingkungan | Nilai default | Keterangan |
|---|---|---|---|
| `ttl` | — | 900 | Setelah berapa lama idle sesi sudo berakhir (detik), default 900 = 15 menit. Setiap perintah sudo mendorong jendela ke depan; antarmuka tidak menampilkan hitung mundur. |
| `max_attempts` | — | 5 | Jumlah percobaan kata sandi / kode yang gagal yang diizinkan dalam `window` detik, default 5. |
| `window` | — | 600 | Jendela batas laju (detik), default 600. |
| `lecture` | — | until_success | Berapa kali peringatan klasik sudo ditampilkan: `until_success` menampilkannya setiap kali sebelum verifikasi sukses pertama (default), `once` hanya pertama kali setiap akun menjalankan sudo, `always` setiap kali, `off` tidak pernah. |
