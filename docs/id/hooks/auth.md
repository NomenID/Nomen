# Hook: Masuk dan Akun

> Halaman ini dibuat oleh `code-scripts/docgen.php`; buat ulang setelah mengubah kode — pengeditan manual akan ditimpa.
>
> Sumber: `docs-internal/docmeta/hooks.json` dan titik panggilan `Hooks::filter` / `Hooks::emit` dalam kode

## Hook dalam grup ini

| Hook | Tipe | Argumen | Kapan |
|---|---|---|---|
| `auth.human_check` | filter | check, context | verifikasi manusia saat halaman masuk / pendaftaran dirender dan dikirim; `check` adalah `required` (apakah CAPTCHA diperlukan) / `verified` (apakah sudah lolos), `context` berisi page (login / register), stage (render / verify), identifier, ip, user_agent. Plugin dapat mengganti CAPTCHA aritmetika inti dengan skema seperti PoW: saat `verified=true` CAPTCHA tidak lagi diperlukan, dan saat `required=false` bahkan kolom input tidak ditampilkan |
| `auth.login.failed` | run | message, userId, context | jalur keluar terpadu untuk kegagalan masuk (setelah entri log aktivitas ditulis); `context` membawa method, identifier, ip, is_ajax, serta decision saat pemeriksaan risiko menolak upaya tersebut |
| `auth.login.pre` | filter | screen, context | titik masuk masuk berbasis kredensial sebelum kredensial diverifikasi / sesi dibangun (kata sandi, kode email, masuk pihak ketiga). `screen` adalah `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`, `context` berisi method, identifier, accounts (hanya id / username / email), ip, user_agent, is_ajax. `challenge` membuat upaya berikutnya memerlukan CAPTCHA gambar; plugin tidak pernah melihat kata sandi dan tidak dapat meloloskan pengguna tanpa verifikasi |
| `auth.notice` | filter | html | di bawah tajuk halaman masuk / pendaftaran; nilai kembali dikeluarkan apa adanya dan berlaku pada kedua jalur render, PHP dan Vue |
| `auth.page` | run | page, context | sebelum halaman masuk / pendaftaran / kunci sementara dirender; `page` adalah `login` / `register` / `fast-pass`, plugin dapat mengatur cookie perangkat atau menyetel status tantangan lebih dahulu pada langkah ini |
| `auth.register.pre` | filter | screen, context | sebelum halaman pendaftaran inti dan pembuatan akun pihak ketiga menulis ke basis data; `screen` memiliki bentuk yang sama dengan `auth.login.pre`, `context` berisi username, email, ip, user_agent, data |
| `user.avatar.changed` | run | userId, oldAvatar, newAvatar | setelah avatar diubah dan ditulis ke basis data; tidak ada satu pun dari dua nama file yang memuat awalan `/assets/avatars/` |
| `user.deleted` | run | userId, username, email | sebelum akun yang belum diverifikasi dihapus dari basis data; menerima cuplikan yang diambil sebelum penghapusan |
| `user.email.changed` | run | userId, oldEmail, newEmail | setelah penggantian email utama berhasil |
| `user.login.succeeded` | run | userId, username | setelah sesi dibangun |
| `user.logout` | run | userId, username | sebelum sesi dibersihkan |
| `user.password.change.pre` | filter | screen, context | sebelum hash kata sandi baru ditulis (penggantian dari halaman setelan, penggantian dalam alur pemulihan, reset kode email, reset admin). `screen` adalah `decision` (`allow` / `block` / `degraded`) / `message` / `payload`; `context` berisi user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (kata sandi baru dalam teks polos), ip, user_agent, plus admin_id / admin_username untuk reset admin. block menghentikan penulisan dan mengembalikan respons gagal |
| `user.password.changed` | run | userId, source | setelah hash kata sandi baru ditulis; `source` adalah `settings` (penggantian dari halaman setelan) / `recovery` (alur pemulihan) / `email_code` (reset kode email) |
| `user.profile.changed` | run | userId, profile, before | setelah profil (nama tampilan / bio) disimpan; `profile` adalah nilai baru, `before` nilai lama |
| `user.registered` | run | userId, username, email (mungkin null) | setelah pendaftaran berhasil dan rekaman email disinkronkan |

## Titik panggilan

### auth.human_check

- Tipe: filter
- Argumen: check, context
- Kapan: verifikasi manusia saat halaman masuk / pendaftaran dirender dan dikirim; `check` adalah `required` (apakah CAPTCHA diperlukan) / `verified` (apakah sudah lolos), `context` berisi page (login / register), stage (render / verify), identifier, ip, user_agent. Plugin dapat mengganti CAPTCHA aritmetika inti dengan skema seperti PoW: saat `verified=true` CAPTCHA tidak lagi diperlukan, dan saat `required=false` bahkan kolom input tidak ditampilkan
- Titik panggilan:
  - `controllers/AuthController.php` (filter)

### auth.login.failed

- Tipe: run
- Argumen: message, userId, context
- Kapan: jalur keluar terpadu untuk kegagalan masuk (setelah entri log aktivitas ditulis); `context` membawa method, identifier, ip, is_ajax, serta decision saat pemeriksaan risiko menolak upaya tersebut
- Titik panggilan:
  - `controllers/AuthController.php` (run)

### auth.login.pre

- Tipe: filter
- Argumen: screen, context
- Kapan: titik masuk masuk berbasis kredensial sebelum kredensial diverifikasi / sesi dibangun (kata sandi, kode email, masuk pihak ketiga). `screen` adalah `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`, `context` berisi method, identifier, accounts (hanya id / username / email), ip, user_agent, is_ajax. `challenge` membuat upaya berikutnya memerlukan CAPTCHA gambar; plugin tidak pernah melihat kata sandi dan tidak dapat meloloskan pengguna tanpa verifikasi
- Titik panggilan:
  - `controllers/AuthController.php` (filter)

### auth.notice

- Tipe: filter
- Argumen: html
- Kapan: di bawah tajuk halaman masuk / pendaftaran; nilai kembali dikeluarkan apa adanya dan berlaku pada kedua jalur render, PHP dan Vue
- Titik panggilan:
  - `templates/login.php` (filter)
  - `templates/register.php` (filter)

### auth.page

- Tipe: run
- Argumen: page, context
- Kapan: sebelum halaman masuk / pendaftaran / kunci sementara dirender; `page` adalah `login` / `register` / `fast-pass`, plugin dapat mengatur cookie perangkat atau menyetel status tantangan lebih dahulu pada langkah ini
- Titik panggilan:
  - `controllers/AuthController.php` (run, 3 titik)

### auth.register.pre

- Tipe: filter
- Argumen: screen, context
- Kapan: sebelum halaman pendaftaran inti dan pembuatan akun pihak ketiga menulis ke basis data; `screen` memiliki bentuk yang sama dengan `auth.login.pre`, `context` berisi username, email, ip, user_agent, data
- Titik panggilan:
  - `controllers/AuthController.php` (filter)

### user.avatar.changed

- Tipe: run
- Argumen: userId, oldAvatar, newAvatar
- Kapan: setelah avatar diubah dan ditulis ke basis data; tidak ada satu pun dari dua nama file yang memuat awalan `/assets/avatars/`
- Titik panggilan:
  - `controllers/DashboardController.php` (run)

### user.deleted

- Tipe: run
- Argumen: userId, username, email
- Kapan: sebelum akun yang belum diverifikasi dihapus dari basis data; menerima cuplikan yang diambil sebelum penghapusan
- Titik panggilan:
  - `src/UserDeletion.php` (run)
  - `controllers/ActivationController.php` (run)

### user.email.changed

- Tipe: run
- Argumen: userId, oldEmail, newEmail
- Kapan: setelah penggantian email utama berhasil
- Titik panggilan:
  - `controllers/DashboardController.php` (run)

### user.login.succeeded

- Tipe: run
- Argumen: userId, username
- Kapan: setelah sesi dibangun
- Titik panggilan:
  - `controllers/AuthController.php` (run)

### user.logout

- Tipe: run
- Argumen: userId, username
- Kapan: sebelum sesi dibersihkan
- Titik panggilan:
  - `controllers/AuthController.php` (run)

### user.password.change.pre

- Tipe: filter
- Argumen: screen, context
- Kapan: sebelum hash kata sandi baru ditulis (penggantian dari halaman setelan, penggantian dalam alur pemulihan, reset kode email, reset admin). `screen` adalah `decision` (`allow` / `block` / `degraded`) / `message` / `payload`; `context` berisi user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (kata sandi baru dalam teks polos), ip, user_agent, plus admin_id / admin_username untuk reset admin. block menghentikan penulisan dan mengembalikan respons gagal
- Titik panggilan:
  - `controllers/AdminController.php` (filter)
  - `controllers/DashboardController.php` (filter, 2 titik)

### user.password.changed

- Tipe: run
- Argumen: userId, source
- Kapan: setelah hash kata sandi baru ditulis; `source` adalah `settings` (penggantian dari halaman setelan) / `recovery` (alur pemulihan) / `email_code` (reset kode email)
- Titik panggilan:
  - `controllers/AdminController.php` (run)
  - `controllers/DashboardController.php` (run, 2 titik)

### user.profile.changed

- Tipe: run
- Argumen: userId, profile, before
- Kapan: setelah profil (nama tampilan / bio) disimpan; `profile` adalah nilai baru, `before` nilai lama
- Titik panggilan:
  - `controllers/DashboardController.php` (run)

### user.registered

- Tipe: run
- Argumen: userId, username, email (mungkin null)
- Kapan: setelah pendaftaran berhasil dan rekaman email disinkronkan
- Titik panggilan:
  - `controllers/AuthController.php` (run, 2 titik)
  - `controllers/IdentityController.php` (run)
