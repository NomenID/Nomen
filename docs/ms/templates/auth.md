# Templat: halaman log masuk dan pendaftaran

> Halaman ini dijana oleh `code-scripts/docgen.php`; selepas mengubah kod, hanya jana semula sahaja; suntingan manual akan ditimpa.
>
> Sumber: titik panggilan `Response::view()` dalam kod dan `docs-internal/docmeta/templates.json`

### login

Halaman log masuk. Lima cara bertukar dalam satu halaman: kata laluan, kod pengesahan e-mel, kunci sementara, pengesahan biometrik dan log masuk pihak ketiga; cara mana yang dipaparkan ditentukan oleh suis «Cara log masuk» pentadbir.

- Fail: `templates/login.php`
- Pemboleh ubah: `error`, `success`, `redirect_to`, `requireCaptcha`, `failedMethods`, `methods`
- Nota: pulau `LoginApp` dipasang dan mengambil alih seluruh halaman; tanpa JavaScript hanya mesej bahasa Inggeris dipaparkan, borang log masuk HTML tulen tidak disediakan.

### register

Halaman pendaftaran. Apabila pendaftaran kata laluan dimatikan, hanya butang log masuk pihak ketiga yang tinggal; penilaian ini terletak pada sifat `passwordRegistration` dalam `RegisterApp`.

- Fail: `templates/register.php`
- Pemboleh ubah: `error`, `old`, `detectedCountry`, `passwordRegistration`, `requireCaptcha`, `redirect_to`

### register-verify

Halaman notis «pergi ke e-mel dan klik pautan pengaktifan» selepas pendaftaran selesai.

- Fail: `templates/register-verify.php`
- Pemboleh ubah: `email`, `maskedEmail`, `isMinor`, `error`, `success`, `resendAfter`, `redirect_to`

### activate

Halaman pendaratan pautan pengaktifan. Ketiga-tiga hasil — berjaya, gagal atau sudah diaktifkan — menggunakan halaman yang sama dan dibezakan melalui pemboleh ubah.

- Fail: `templates/activate.php`
- Pemboleh ubah: `error`, `success`, `email`, `is_minor`, `uses_guardian_address`, `redirect_to`

### 2fa-verify

Halaman input pengesahan dua langkah. Selepas lulus semakan log masuk, berhenti di sini; sesi sebenarnya dicipta hanya apabila TOTP atau kod pemulihan yang betul dimasukkan.

- Fail: `templates/2fa-verify.php`
- Pemboleh ubah: `pending`, `factors`, `firstFactor`, `emailChoices`, `error`

### authorize

Halaman pengesahan kebenaran OAuth. Menyenaraikan nama aplikasi, skop yang diminta dan akaun yang sedang log masuk; dengan `prompt=none` atau jika kebenaran telah diberikan, halaman ini tidak dirender.

- Fail: `templates/authorize.php`
- Pemboleh ubah: `client`, `scope`, `state`, `user`, `scopeDescriptions`, `scopeRisks`, `requestedScopeList`, `redirectUri`, `clientId`, `responseType`, `isFirstParty`, `quickLogin`, `quickSettingsUrl`
- Nota: tanpa JavaScript hanya mesej bahasa Inggeris dipaparkan, borang kebenaran tidak dirender.

### fast-pass

Halaman kunci sementara (Fast Pass). Menjana kelayakan guna sekali untuk situasi yang menyusahkan untuk menaip kata laluan.

- Fail: `templates/fast-pass.php`
- Pemboleh ubah: `error`, `success`, `redirect_to`
- Nota: pulau `FastPassApp` dipasang; tanpa JavaScript hanya mesej bahasa Inggeris dipaparkan, borang HTML tulen tidak disediakan.
