# Hook: Log Masuk dan Akaun

> Halaman ini dijana oleh `code-scripts/docgen.php`; jana semula selepas mengubah kod — suntingan manual akan ditimpa.
>
> Sumber: `docs-internal/docmeta/hooks.json` dan titik panggilan `Hooks::filter` / `Hooks::emit` dalam kod

## Hook dalam kumpulan ini

| Hook | Jenis | Argumen | Masa |
|---|---|---|---|
| `auth.human_check` | filter | check, context | pengesahan manusia semasa halaman log masuk / pendaftaran dirender dan dihantar; `check` ialah `required` (sama ada CAPTCHA diperlukan) / `verified` (sama ada telah lulus), `context` mengandungi page (login / register), stage (render / verify), identifier, ip, user_agent. Plugin boleh menggantikan CAPTCHA aritmetik teras dengan skim seperti PoW: apabila `verified=true` CAPTCHA tidak lagi diperlukan, dan apabila `required=false` medan input pun tidak dipaparkan |
| `auth.login.accounts` | filter | accounts, identifier | Selepas log masuk menyelesaikan akaun calon dan sebelum pengesahan kata laluan / kod pengesahan / kunci sementara; `accounts` hanya membawa medan awam (id / username / display_name / email / avatar / status / role / status pengesahan e-mel dan 2FA / locale / skin / as_primary, sengaja tidak memberikan password_hash). Pemalam boleh memadam atau menyusun semula calon mengikut id; id tidak dikenali dan id pendua diabaikan, teras mengisi semula mengikut baris asal |
| `auth.login.addresses` | filter | options, userId, context | Apabila log masuk dengan nama pengguna memerlukan pengguna memilih alamat penerima daripada beberapa e-mel yang dipautkan; `options` hanya mengandungi id / alamat bertopeng / is_primary, `context` mempunyai is_ajax. Memulangkan tatasusunan menggantikan senarai calon |
| `auth.login.candidates` | filter | options, accounts, context | Apabila e-mel sepadan dengan beberapa akaun dan calon “Pilih akaun” dipaparkan; `options` ialah id / username / display_name / avatar / as_primary yang dihantar ke bahagian hadapan, `accounts` ialah calon mentah (tanpa cincangan), `context` mempunyai identifier / is_ajax. Memulangkan tatasusunan menggantikan senarai calon |
| `auth.login.failed` | run | message, userId, context | laluan keluar bersatu untuk kegagalan log masuk (selepas entri log aktiviti ditulis); `context` membawa method, identifier, ip, is_ajax, serta decision apabila saringan risiko menolak percubaan tersebut |
| `auth.login.pre` | filter | screen, context | titik masuk log masuk berasaskan kelayakan sebelum kelayakan disahkan / sesi diwujudkan (kata laluan, kod e-mel, log masuk pihak ketiga). `screen` ialah `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`, `context` mengandungi method, identifier, accounts (hanya id / username / email), ip, user_agent, is_ajax. `challenge` menyebabkan percubaan seterusnya memerlukan CAPTCHA imej; plugin tidak pernah melihat kata laluan dan tidak boleh meluluskan pengguna tanpa pengesahan |
| `auth.notice` | filter | html | di bawah pengepala halaman log masuk / pendaftaran; nilai pulangan dikeluarkan seadanya dan terpakai pada kedua-dua laluan render, PHP dan Vue |
| `auth.page` | run | page, context | sebelum halaman log masuk / pendaftaran / kunci sementara dirender; `page` ialah `login` / `register` / `fast-pass`, plugin boleh menetapkan kuki peranti atau praset keadaan cabaran pada langkah ini |
| `auth.register.pre` | filter | screen, context | sebelum halaman pendaftaran teras dan penciptaan akaun pihak ketiga menulis ke pangkalan data; bentuk `screen` sama dengan `auth.login.pre`, `context` mengandungi username, email, ip, user_agent, data |
| `user.avatar.changed` | run | userId, oldAvatar, newAvatar | selepas avatar ditukar dan ditulis ke pangkalan data; kedua-dua nama fail tidak membawa awalan `/assets/avatars/` |
| `user.delete.pre` | filter | screen, context | Sebelum pemadaman akaun menulis log aktiviti dan memadam data (padam akaun dari panel pentadbir, sudo `user delete`, pemadaman kendiri akaun tidak aktif semuanya melalui sini); bentuk `screen` sama seperti cangkuk keselamatan kata laluan / pemulihan (allow / block / degraded, apabila block message menjadi sebab gagal), `context` mempunyai user_id, username, email, actor_id, actor_username, source (admin / self). block akan membatalkan pemadaman |
| `user.deleted` | run | userId, username, email | sebelum akaun yang belum disahkan dipadam daripada pangkalan data; menerima syot kilat yang diambil sebelum pemadaman |
| `user.email.changed` | run | userId, oldEmail, newEmail | selepas penukaran e-mel utama berjaya |
| `user.login.succeeded` | run | userId, username | selepas sesi diwujudkan |
| `user.logout` | run | userId, username | sebelum sesi dibersihkan |
| `user.password.change.pre` | filter | screen, context | sebelum hash kata laluan baharu ditulis (penukaran dari halaman tetapan, penukaran dalam aliran pemulihan, set semula kod e-mel, set semula pentadbir). `screen` ialah `decision` (`allow` / `block` / `degraded`) / `message` / `payload`; `context` mengandungi user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (kata laluan baharu dalam teks biasa), ip, user_agent, serta admin_id / admin_username untuk set semula pentadbir. block menghentikan penulisan dan mengembalikan respons kegagalan |
| `user.password.changed` | run | userId, source | selepas hash kata laluan baharu ditulis; `source` ialah `settings` (penukaran dari halaman tetapan) / `recovery` (aliran pemulihan) / `email_code` (set semula kod e-mel) |
| `user.profile.changed` | run | userId, profile, before | selepas profil (nama paparan / bio) disimpan; `profile` ialah nilai baharu, `before` nilai lama |
| `user.registered` | run | userId, username, email (mungkin null) | selepas pendaftaran berjaya dan rekod e-mel disegerakkan |

## Titik panggilan

### auth.human_check

- Jenis: filter
- Argumen: check, context
- Masa: pengesahan manusia semasa halaman log masuk / pendaftaran dirender dan dihantar; `check` ialah `required` (sama ada CAPTCHA diperlukan) / `verified` (sama ada telah lulus), `context` mengandungi page (login / register), stage (render / verify), identifier, ip, user_agent. Plugin boleh menggantikan CAPTCHA aritmetik teras dengan skim seperti PoW: apabila `verified=true` CAPTCHA tidak lagi diperlukan, dan apabila `required=false` medan input pun tidak dipaparkan
- Titik panggilan:
  - `controllers/AuthController.php` (filter)

### auth.login.accounts

- Jenis: filter
- Argumen: accounts, identifier
- Masa: Selepas log masuk menyelesaikan akaun calon dan sebelum pengesahan kata laluan / kod pengesahan / kunci sementara; `accounts` hanya membawa medan awam (id / username / display_name / email / avatar / status / role / status pengesahan e-mel dan 2FA / locale / skin / as_primary, sengaja tidak memberikan password_hash). Pemalam boleh memadam atau menyusun semula calon mengikut id; id tidak dikenali dan id pendua diabaikan, teras mengisi semula mengikut baris asal
- Titik panggilan:
  - `controllers/AuthController.php` (filter)

### auth.login.addresses

- Jenis: filter
- Argumen: options, userId, context
- Masa: Apabila log masuk dengan nama pengguna memerlukan pengguna memilih alamat penerima daripada beberapa e-mel yang dipautkan; `options` hanya mengandungi id / alamat bertopeng / is_primary, `context` mempunyai is_ajax. Memulangkan tatasusunan menggantikan senarai calon
- Titik panggilan:
  - `controllers/AuthController.php` (filter)

### auth.login.candidates

- Jenis: filter
- Argumen: options, accounts, context
- Masa: Apabila e-mel sepadan dengan beberapa akaun dan calon “Pilih akaun” dipaparkan; `options` ialah id / username / display_name / avatar / as_primary yang dihantar ke bahagian hadapan, `accounts` ialah calon mentah (tanpa cincangan), `context` mempunyai identifier / is_ajax. Memulangkan tatasusunan menggantikan senarai calon
- Titik panggilan:
  - `controllers/AuthController.php` (filter)

### auth.login.failed

- Jenis: run
- Argumen: message, userId, context
- Masa: laluan keluar bersatu untuk kegagalan log masuk (selepas entri log aktiviti ditulis); `context` membawa method, identifier, ip, is_ajax, serta decision apabila saringan risiko menolak percubaan tersebut
- Titik panggilan:
  - `controllers/AuthController.php` (run)

### auth.login.pre

- Jenis: filter
- Argumen: screen, context
- Masa: titik masuk log masuk berasaskan kelayakan sebelum kelayakan disahkan / sesi diwujudkan (kata laluan, kod e-mel, log masuk pihak ketiga). `screen` ialah `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`, `context` mengandungi method, identifier, accounts (hanya id / username / email), ip, user_agent, is_ajax. `challenge` menyebabkan percubaan seterusnya memerlukan CAPTCHA imej; plugin tidak pernah melihat kata laluan dan tidak boleh meluluskan pengguna tanpa pengesahan
- Titik panggilan:
  - `controllers/AuthController.php` (filter)

### auth.notice

- Jenis: filter
- Argumen: html
- Masa: di bawah pengepala halaman log masuk / pendaftaran; nilai pulangan dikeluarkan seadanya dan terpakai pada kedua-dua laluan render, PHP dan Vue
- Titik panggilan:
  - `templates/login.php` (filter)
  - `templates/register.php` (filter)

### auth.page

- Jenis: run
- Argumen: page, context
- Masa: sebelum halaman log masuk / pendaftaran / kunci sementara dirender; `page` ialah `login` / `register` / `fast-pass`, plugin boleh menetapkan kuki peranti atau praset keadaan cabaran pada langkah ini
- Titik panggilan:
  - `controllers/AuthController.php` (run, 3 tempat)

### auth.register.pre

- Jenis: filter
- Argumen: screen, context
- Masa: sebelum halaman pendaftaran teras dan penciptaan akaun pihak ketiga menulis ke pangkalan data; bentuk `screen` sama dengan `auth.login.pre`, `context` mengandungi username, email, ip, user_agent, data
- Titik panggilan:
  - `controllers/AuthController.php` (filter)

### user.avatar.changed

- Jenis: run
- Argumen: userId, oldAvatar, newAvatar
- Masa: selepas avatar ditukar dan ditulis ke pangkalan data; kedua-dua nama fail tidak membawa awalan `/assets/avatars/`
- Titik panggilan:
  - `controllers/DashboardController.php` (run)

### user.delete.pre

- Jenis: filter
- Argumen: screen, context
- Masa: Sebelum pemadaman akaun menulis log aktiviti dan memadam data (padam akaun dari panel pentadbir, sudo `user delete`, pemadaman kendiri akaun tidak aktif semuanya melalui sini); bentuk `screen` sama seperti cangkuk keselamatan kata laluan / pemulihan (allow / block / degraded, apabila block message menjadi sebab gagal), `context` mempunyai user_id, username, email, actor_id, actor_username, source (admin / self). block akan membatalkan pemadaman
- Titik panggilan:
  - `src/UserDeletion.php` (filter)
  - `controllers/ActivationController.php` (filter)

### user.deleted

- Jenis: run
- Argumen: userId, username, email
- Masa: sebelum akaun yang belum disahkan dipadam daripada pangkalan data; menerima syot kilat yang diambil sebelum pemadaman
- Titik panggilan:
  - `src/UserDeletion.php` (run)
  - `controllers/ActivationController.php` (run)

### user.email.changed

- Jenis: run
- Argumen: userId, oldEmail, newEmail
- Masa: selepas penukaran e-mel utama berjaya
- Titik panggilan:
  - `controllers/DashboardController.php` (run)

### user.login.succeeded

- Jenis: run
- Argumen: userId, username
- Masa: selepas sesi diwujudkan
- Titik panggilan:
  - `controllers/AuthController.php` (run)

### user.logout

- Jenis: run
- Argumen: userId, username
- Masa: sebelum sesi dibersihkan
- Titik panggilan:
  - `controllers/AuthController.php` (run)

### user.password.change.pre

- Jenis: filter
- Argumen: screen, context
- Masa: sebelum hash kata laluan baharu ditulis (penukaran dari halaman tetapan, penukaran dalam aliran pemulihan, set semula kod e-mel, set semula pentadbir). `screen` ialah `decision` (`allow` / `block` / `degraded`) / `message` / `payload`; `context` mengandungi user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (kata laluan baharu dalam teks biasa), ip, user_agent, serta admin_id / admin_username untuk set semula pentadbir. block menghentikan penulisan dan mengembalikan respons kegagalan
- Titik panggilan:
  - `controllers/AdminController.php` (filter)
  - `controllers/DashboardController.php` (filter, 2 tempat)

### user.password.changed

- Jenis: run
- Argumen: userId, source
- Masa: selepas hash kata laluan baharu ditulis; `source` ialah `settings` (penukaran dari halaman tetapan) / `recovery` (aliran pemulihan) / `email_code` (set semula kod e-mel)
- Titik panggilan:
  - `controllers/AdminController.php` (run)
  - `controllers/DashboardController.php` (run, 2 tempat)

### user.profile.changed

- Jenis: run
- Argumen: userId, profile, before
- Masa: selepas profil (nama paparan / bio) disimpan; `profile` ialah nilai baharu, `before` nilai lama
- Titik panggilan:
  - `controllers/DashboardController.php` (run)

### user.registered

- Jenis: run
- Argumen: userId, username, email (mungkin null)
- Masa: selepas pendaftaran berjaya dan rekod e-mel disegerakkan
- Titik panggilan:
  - `controllers/AuthController.php` (run, 2 tempat)
  - `controllers/IdentityController.php` (run)
