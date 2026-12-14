# config/email.php

> Halaman ini dijana oleh `code-scripts/docgen.php`; jana semula selepas mengubah kod — perubahan manual akan ditimpa.
>
> Sumber: `config/email.php`

Konfigurasi penghantaran SMTP. Jika keseluruhan blok dibiarkan kosong, tiada mel dihantar: pengaktifan pendaftaran, pemulihan kata laluan, dan mel notifikasi dilangkau secara senyap, dan fungsi-fungsi itu sendiri tidak terjejas.

Sebanyak 7 item.

## Item konfigurasi

| Kunci | Pemboleh ubah persekitaran | Nilai lalai | Penerangan |
|---|---|---|---|
| `host` | `SMTP_HOST` | '' | — |
| `port` | `SMTP_PORT` | 587 | — |
| `username` | `SMTP_USERNAME` | '' | — |
| `password` | `SMTP_PASSWORD` | '' | — |
| `from_email` | `SMTP_FROM_EMAIL` | '' | — |
| `from_name` | `SMTP_FROM_NAME` | — | — |
| `encryption` | `SMTP_ENCRYPTION` | tls | — |
