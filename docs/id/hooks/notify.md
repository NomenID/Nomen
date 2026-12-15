# Hook: Email dan notifikasi

> Halaman ini dibuat oleh `code-scripts/docgen.php`; buat ulang setelah mengubah kode — edit manual akan tertimpa.
>
> Sumber: `docs-internal/docmeta/hooks.json` dan titik panggilan `Hooks::filter` / `Hooks::emit` di kode

## Hook dalam grup ini

| Hook | Tipe | Argumen | Kapan |
|---|---|---|---|
| `email.recipients` | filter | to, subject | `Email::sendDetailed()` setelah `email.sending` dan sebelum pemeriksaan tanda penekanan serta pengiriman; `to` adalah alamat penerima saat ini, mengembalikan string tidak kosong dapat mengalihkan tujuan (misalnya di lingkungan uji semua dialihkan ke satu email) |
| `email.sending` | filter | payload (to / subject / body), embedded | sebelum pengiriman SMTP yang sebenarnya; array yang dikembalikan menggantikannya |
| `email.sent` | run | to, subject, ok, error | setelah pengiriman SMTP selesai (terpicu baik sukses maupun gagal); SMTP tidak dikonfigurasi / vendor tidak ada juga dihitung sebagai `ok=false` |
| `email.template.data` | filter | opts, locale | `EmailTemplate::render()` sebelum menerjemahkan teks dan merangkai HTML; `opts` berisi title / subtitle / preheader / badge / blocks / button / footnote / prefs_url, `locale` adalah bahasa penerima. Mengembalikan array mengganti data templat |
| `notification.created` | run | userId, category, title, body, notificationId | setelah notifikasi internal situs disimpan, sebelum email dikirim |
| `notification.recipient` | filter | to, userId, context | Setelah notifikasi sistem akan mengirim email dan alamat penerima telah diurai (termasuk akun di bawah umur dialihkan ke email wali); `context` berisi category / title / email. Mengembalikan string tidak kosong menggantikan alamat penerima |

## Titik panggilan

### email.recipients

- Tipe: filter
- Argumen: to, subject
- Kapan: `Email::sendDetailed()` setelah `email.sending` dan sebelum pemeriksaan tanda penekanan serta pengiriman; `to` adalah alamat penerima saat ini, mengembalikan string tidak kosong dapat mengalihkan tujuan (misalnya di lingkungan uji semua dialihkan ke satu email)
- Titik panggilan:
  - `src/Email.php` (filter)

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

### email.template.data

- Tipe: filter
- Argumen: opts, locale
- Kapan: `EmailTemplate::render()` sebelum menerjemahkan teks dan merangkai HTML; `opts` berisi title / subtitle / preheader / badge / blocks / button / footnote / prefs_url, `locale` adalah bahasa penerima. Mengembalikan array mengganti data templat
- Titik panggilan:
  - `src/EmailTemplate.php` (filter)

### notification.created

- Tipe: run
- Argumen: userId, category, title, body, notificationId
- Kapan: setelah notifikasi internal situs disimpan, sebelum email dikirim
- Titik panggilan:
  - `src/NotificationHelper.php` (run)

### notification.recipient

- Tipe: filter
- Argumen: to, userId, context
- Kapan: Setelah notifikasi sistem akan mengirim email dan alamat penerima telah diurai (termasuk akun di bawah umur dialihkan ke email wali); `context` berisi category / title / email. Mengembalikan string tidak kosong menggantikan alamat penerima
- Titik panggilan:
  - `src/NotificationHelper.php` (filter)
