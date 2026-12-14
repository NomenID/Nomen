# Hook: E-mel dan pemberitahuan

> Halaman ini dijana oleh `code-scripts/docgen.php`; jana semula selepas mengubah kod — suntingan manual akan ditimpa.
>
> Sumber: `docs-internal/docmeta/hooks.json` dan tapak panggilan `Hooks::filter` / `Hooks::emit` dalam kod

## Hook dalam kumpulan ini

| Hook | Jenis | Argumen | Bila |
|---|---|---|---|
| `email.sending` | filter | payload (to / subject / body), embedded | sebelum penghantaran SMTP sebenar; tatasusunan yang dipulangkan menggantikannya |
| `email.sent` | run | to, subject, ok, error | selepas penghantaran SMTP selesai (dicetuskan sama ada berjaya atau gagal); SMTP tidak dikonfigurasi / vendor tiada juga dikira sebagai `ok=false` |
| `notification.created` | run | userId, category, title, body, notificationId | selepas pemberitahuan dalam tapak disimpan, sebelum e-mel dihantar |

## Tapak panggilan

### email.sending

- Jenis: filter
- Argumen: payload (to / subject / body), embedded
- Bila: sebelum penghantaran SMTP sebenar; tatasusunan yang dipulangkan menggantikannya
- Tapak panggilan:
  - `src/Email.php` (filter)

### email.sent

- Jenis: run
- Argumen: to, subject, ok, error
- Bila: selepas penghantaran SMTP selesai (dicetuskan sama ada berjaya atau gagal); SMTP tidak dikonfigurasi / vendor tiada juga dikira sebagai `ok=false`
- Tapak panggilan:
  - `src/Email.php` (run)

### notification.created

- Jenis: run
- Argumen: userId, category, title, body, notificationId
- Bila: selepas pemberitahuan dalam tapak disimpan, sebelum e-mel dihantar
- Tapak panggilan:
  - `src/NotificationHelper.php` (run)

