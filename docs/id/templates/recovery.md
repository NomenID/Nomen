# Templat: Halaman pemulihan akun

> Halaman ini dibuat oleh `code-scripts/docgen.php`; buat ulang setelah mengubah kode — edit manual akan tertimpa.
>
> Sumber: titik panggilan `Response::view()` di kode dan `docs-internal/docmeta/templates.json`

### recovery

Pintu masuk pengajuan pemulihan. Isi informasi akun, kontak, dan bukti pendukung; setelah dikirim akan dibuat tiket.

- Berkas: `templates/recovery.php`
- Variabel: `title`, `ctx`, `genders`, `error`, `old`, `attachMax`, `attachMaxLabel`

### recovery-family

Halaman pemulihan terkait grup keluarga. Dipakai saat melalui jalur wali, terpisah dari pengajuan biasa.

- Berkas: `templates/recovery-family.php`
- Variabel: `username`, `maskedGuardian`, `error`

### recovery-secure

Halaman pengaturan dan tampilan kredensial pemulihan. Kode pemulihan dan pengikatan verifikasi dua langkah baru diselesaikan di sini; kode QR `TotpSection` digambar secara lokal oleh plugin totp-qr.

- Berkas: `templates/recovery-secure.php`
- Variabel: `title`, `username`, `methods`, `assistMethods`, `methodCount`, `requiredCount`, `extraMode`, `resetRequired`, `waived`, `resetDone`, `canFinish`, `supportEmail`, `emails`, `maxEmails`, `error`, `success`

### recovery-sent

Halaman pemberitahuan setelah pengajuan berhasil dikirim. Tidak mengungkapkan apakah tiket ada, agar tidak dipakai untuk menyelidiki akun.

- Berkas: `templates/recovery-sent.php`
- Variabel: `title`, `contact`

