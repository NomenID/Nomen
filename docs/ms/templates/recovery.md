# Templat: Halaman pemulihan akaun

> Halaman ini dijana oleh `code-scripts/docgen.php`; jana semula selepas mengubah kod — suntingan manual akan ditimpa.
>
> Sumber: tapak panggilan `Response::view()` dalam kod dan `docs-internal/docmeta/templates.json`

### recovery

Pintu masuk permohonan pemulihan. Isi maklumat akaun, butiran hubungan dan bukti sokongan; selepas dihantar, tiket akan dijana.

- Fail: `templates/recovery.php`
- Pemboleh ubah: `title`, `ctx`, `genders`, `error`, `old`, `attachMax`, `attachMaxLabel`

### recovery-family

Halaman pemulihan berkaitan kumpulan keluarga. Digunakan apabila melalui laluan penjaga, berasingan daripada permohonan biasa.

- Fail: `templates/recovery-family.php`
- Pemboleh ubah: `username`, `maskedGuardian`, `error`

### recovery-secure

Halaman persediaan dan paparan kelayakan pemulihan. Kod pemulihan dan pengikatan pengesahan dua langkah baharu diselesaikan di sini; kod QR `TotpSection` dilukis secara tempatan oleh plugin totp-qr.

- Fail: `templates/recovery-secure.php`
- Pemboleh ubah: `title`, `username`, `methods`, `assistMethods`, `methodCount`, `requiredCount`, `extraMode`, `resetRequired`, `waived`, `resetDone`, `canFinish`, `supportEmail`, `emails`, `maxEmails`, `error`, `success`

### recovery-sent

Halaman pemberitahuan selepas permohonan berjaya dihantar. Tidak mendedahkan sama ada tiket wujud, supaya tidak digunakan untuk menyiasat akaun.

- Fail: `templates/recovery-sent.php`
- Pemboleh ubah: `title`, `contact`

