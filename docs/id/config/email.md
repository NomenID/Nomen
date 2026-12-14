# config/email.php

> Halaman ini dibuat oleh `code-scripts/docgen.php`; buat ulang setelah mengubah kode — perubahan manual akan ditimpa.
>
> Sumber: `config/email.php`

Konfigurasi pengiriman SMTP. Jika seluruh blok dibiarkan kosong, tidak ada surel yang dikirim: aktivasi pendaftaran, pemulihan kata sandi, dan surel notifikasi dilewati secara diam-diam, dan fitur-fitur itu sendiri tidak terpengaruh.

Total 7 item.

## Item konfigurasi

| Kunci | Variabel lingkungan | Nilai default | Deskripsi |
|---|---|---|---|
| `host` | `SMTP_HOST` | '' | — |
| `port` | `SMTP_PORT` | 587 | — |
| `username` | `SMTP_USERNAME` | '' | — |
| `password` | `SMTP_PASSWORD` | '' | — |
| `from_email` | `SMTP_FROM_EMAIL` | '' | — |
| `from_name` | `SMTP_FROM_NAME` | — | — |
| `encryption` | `SMTP_ENCRYPTION` | tls | — |
