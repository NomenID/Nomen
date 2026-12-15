# Hook: E-mel dan pemberitahuan

> Halaman ini dijana oleh `code-scripts/docgen.php`; jana semula selepas mengubah kod — suntingan manual akan ditimpa.
>
> Sumber: `docs-internal/docmeta/hooks.json` dan tapak panggilan `Hooks::filter` / `Hooks::emit` dalam kod

## Hook dalam kumpulan ini

| Hook | Jenis | Argumen | Bila |
|---|---|---|---|
| `email.recipients` | filter | to, subject | `Email::sendDetailed()` selepas `email.sending` dan sebelum semakan tanda penindasan serta penghantaran; `to` ialah alamat penerima semasa, memulangkan rentetan tidak kosong boleh menukar destinasi (contohnya dalam persekitaran ujian semua dihantar ke satu e-mel) |
| `email.sending` | filter | payload (to / subject / body), embedded | sebelum penghantaran SMTP sebenar; tatasusunan yang dipulangkan menggantikannya |
| `email.sent` | run | to, subject, ok, error | selepas penghantaran SMTP selesai (dicetuskan sama ada berjaya atau gagal); SMTP tidak dikonfigurasi / vendor tiada juga dikira sebagai `ok=false` |
| `email.template.data` | filter | opts, locale | `EmailTemplate::render()` sebelum menterjemah teks dan mencantum HTML; `opts` ialah title / subtitle / preheader / badge / blocks / button / footnote / prefs_url, `locale` ialah bahasa penerima. Memulangkan tatasusunan menggantikan data templat |
| `notification.created` | run | userId, category, title, body, notificationId | selepas pemberitahuan dalam tapak disimpan, sebelum e-mel dihantar |
| `notification.recipient` | filter | to, userId, context | Selepas pemberitahuan sistem akan menghantar e-mel dan alamat penerima telah diselesaikan (termasuk akaun bawah umur dialihkan ke e-mel penjaga); `context` mempunyai category / title / email. Memulangkan rentetan tidak kosong menggantikan alamat penerima |

## Tapak panggilan

### email.recipients

- Jenis: filter
- Argumen: to, subject
- Bila: `Email::sendDetailed()` selepas `email.sending` dan sebelum semakan tanda penindasan serta penghantaran; `to` ialah alamat penerima semasa, memulangkan rentetan tidak kosong boleh menukar destinasi (contohnya dalam persekitaran ujian semua dihantar ke satu e-mel)
- Tapak panggilan:
  - `src/Email.php` (filter)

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

### email.template.data

- Jenis: filter
- Argumen: opts, locale
- Bila: `EmailTemplate::render()` sebelum menterjemah teks dan mencantum HTML; `opts` ialah title / subtitle / preheader / badge / blocks / button / footnote / prefs_url, `locale` ialah bahasa penerima. Memulangkan tatasusunan menggantikan data templat
- Tapak panggilan:
  - `src/EmailTemplate.php` (filter)

### notification.created

- Jenis: run
- Argumen: userId, category, title, body, notificationId
- Bila: selepas pemberitahuan dalam tapak disimpan, sebelum e-mel dihantar
- Tapak panggilan:
  - `src/NotificationHelper.php` (run)

### notification.recipient

- Jenis: filter
- Argumen: to, userId, context
- Bila: Selepas pemberitahuan sistem akan menghantar e-mel dan alamat penerima telah diselesaikan (termasuk akaun bawah umur dialihkan ke e-mel penjaga); `context` mempunyai category / title / email. Memulangkan rentetan tidak kosong menggantikan alamat penerima
- Tapak panggilan:
  - `src/NotificationHelper.php` (filter)
