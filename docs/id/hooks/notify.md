# Hook: Email dan notifikasi

> Halaman ini dibuat oleh `code-scripts/docgen.php`; buat ulang setelah mengubah kode — edit manual akan tertimpa.
>
> Sumber: `docs-internal/docmeta/hooks.json` dan titik panggilan `Hooks::filter` / `Hooks::emit` di kode

## Hook dalam grup ini

| Hook | Tipe | Argumen | Kapan |
|---|---|---|---|
| `email.sending` | filter | payload (to / subject / body), embedded | sebelum pengiriman SMTP yang sebenarnya; array yang dikembalikan menggantikannya |
| `email.sent` | run | to, subject, ok, error | setelah pengiriman SMTP selesai (terpicu baik sukses maupun gagal); SMTP tidak dikonfigurasi / vendor tidak ada juga dihitung sebagai `ok=false` |
| `notification.created` | run | userId, category, title, body, notificationId | setelah notifikasi internal situs disimpan, sebelum email dikirim |

## Titik panggilan

### email.sending

- Tipe: filter
- Argumen: payload (to / subject / body), embedded
- Kapan: sebelum pengiriman SMTP yang sebenarnya; array yang dikembalikan menggantikannya
- Titik panggilan:
  - `src/Email.php` (filter)

### email.sent

- Tipe: run
- Argumen: to, subject, ok, error
- Kapan: setelah pengiriman SMTP selesai (terpicu baik sukses maupun gagal); SMTP tidak dikonfigurasi / vendor tidak ada juga dihitung sebagai `ok=false`
- Titik panggilan:
  - `src/Email.php` (run)

### notification.created

- Tipe: run
- Argumen: userId, category, title, body, notificationId
- Kapan: setelah notifikasi internal situs disimpan, sebelum email dikirim
- Titik panggilan:
  - `src/NotificationHelper.php` (run)

