# Templat: halaman masuk dan daftar

> Halaman ini dibuat oleh `code-scripts/docgen.php`; setelah mengubah kode, cukup buat ulang saja; suntingan manual akan tertimpa.
>
> Sumber: titik panggilan `Response::view()` pada kode dan `docs-internal/docmeta/templates.json`

### login

Halaman masuk. Lima cara berpindah dalam satu halaman: kata sandi, kode verifikasi email, kunci sementara, verifikasi biometrik, dan masuk lewat pihak ketiga; cara mana yang tampil ditentukan oleh sakelar «Metode masuk» milik admin.

- Berkas: `templates/login.php`
- Variabel: `error`, `success`, `redirect_to`, `requireCaptcha`, `failedMethods`, `methods`
- Catatan: pulau `LoginApp` dipasang dan menguasai seluruh halaman; tanpa JavaScript hanya muncul pesan berbahasa Inggris, formulir masuk HTML murni tidak disediakan.

### register

Halaman pendaftaran. Saat pendaftaran kata sandi dimatikan, yang tersisa hanya tombol masuk lewat pihak ketiga; penilaian ini ada di properti `passwordRegistration` milik `RegisterApp`.

- Berkas: `templates/register.php`
- Variabel: `error`, `old`, `detectedCountry`, `passwordRegistration`, `requireCaptcha`, `redirect_to`

### register-verify

Halaman pemberitahuan «buka email dan klik tautan aktivasi» setelah pendaftaran selesai.

- Berkas: `templates/register-verify.php`
- Variabel: `email`, `maskedEmail`, `isMinor`, `error`, `success`, `resendAfter`, `redirect_to`

### activate

Halaman tujuan tautan aktivasi. Ketiga hasil — berhasil, gagal, atau sudah aktif — memakai halaman yang sama, dibedakan lewat variabel.

- Berkas: `templates/activate.php`
- Variabel: `error`, `success`, `email`, `is_minor`, `uses_guardian_address`, `redirect_to`

### 2fa-verify

Halaman masukan verifikasi dua langkah. Setelah lolos pemeriksaan masuk, berhenti di sini; sesi benar-benar dibuat hanya jika TOTP atau kode pemulihan dimasukkan dengan benar.

- Berkas: `templates/2fa-verify.php`
- Variabel: `pending`, `factors`, `firstFactor`, `emailChoices`, `error`

### authorize

Halaman konfirmasi otorisasi OAuth. Mendaftarkan nama aplikasi, scope yang diminta, dan akun yang sedang masuk; dengan `prompt=none` atau jika sudah diotorisasi, halaman ini tidak dirender.

- Berkas: `templates/authorize.php`
- Variabel: `client`, `scope`, `state`, `user`, `scopeDescriptions`, `scopeRisks`, `requestedScopeList`, `redirectUri`, `clientId`, `responseType`, `isFirstParty`, `quickLogin`, `quickSettingsUrl`
- Catatan: tanpa JavaScript hanya muncul pesan berbahasa Inggris, formulir otorisasi tidak dirender.

### fast-pass

Halaman kunci sementara (Fast Pass). Membuat kredensial sekali pakai untuk situasi yang sulit mengetik kata sandi.

- Berkas: `templates/fast-pass.php`
- Variabel: `error`, `success`, `redirect_to`
- Catatan: pulau `FastPassApp` dipasang; tanpa JavaScript hanya muncul pesan berbahasa Inggris, formulir HTML murni tidak disediakan.
