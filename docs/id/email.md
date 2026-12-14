<h1>Email dan notifikasi</h1>

Email memiliki dua kegunaan: **hal terkait akun** (aktivasi, pemulihan, kode verifikasi dua langkah) dan **salinan email dari notifikasi situs**. Jika SMTP belum dikonfigurasi, keduanya dilewati secara diam-diam — fungsinya tidak rusak, hanya saja pengguna tidak menerimanya.

Cara mengonfigurasi SMTP dan mengatur SPF/DKIM, lihat [Email (SMTP)](integrate/smtp.nomen). Halaman ini membahas mekanisme email dan notifikasi internal situs.

## Templat email

| Email | Pemicu | Templat |
| --- | --- | --- |
| Aktivasi | Setelah pendaftaran | Bawaan, tombol mengarah ke `/activate` |
| Konfirmasi ganti email | Pengguna menambah atau mengubah email | Bawaan |
| Atur ulang kata sandi | Permintaan pengguna | Bawaan |
| Kode verifikasi dua langkah | Login memerlukan faktor kedua dan email dipilih | Bawaan (teks pendek) |
| Permintaan pemulihan disetujui | Persetujuan administrator | Bawaan, tombol mengarah ke tautan sekali pakai |
| Peringatan permintaan baru ke admin | Ada permintaan baru masuk | Bawaan, dirangkum per jendela |
| Email notifikasi | Setelah notifikasi situs disimpan | Sesuai isi notifikasi |

Semua email melalui `EmailTemplate`: kop seragam (nama situs, logo), gaya tombol, dan footer (merek + email dukungan). **Nama situs, logo, dan alamat semuanya diambil dari konfigurasi merek** — jangan dikunci di dalam templat.

Awalan subjek adalah `EmailTemplate::subjectPrefix()`, dan isinya berbentuk `[nama situs] subjek`.

## Yang bisa dikontrol pengguna

| Pengaturan | Tersimpan di |
| --- | --- |
| Sakelar kategori notifikasi | `user_notification_settings` |
| Alamat email | `user_emails` (email utama menentukan alamat penerima) |

Tidak ada catatan berarti memakai default (kirim). Pengguna mengubahnya di `/settings/notifications`.

## Kategori notifikasi

Notifikasi situs terdiri dari tiga kategori (`NotificationHelper::CATEGORY_LABELS`):

| Jenis | Penjelasan |
| --- | --- |
| Notifikasi sistem penting | Terkait keamanan, **tidak terpengaruh sakelar pengguna** |
| Notifikasi sistem umum | Jenis pengumuman situs |
| Interaksi sistem | Seperti seseorang menyebut Anda, sesuatu milik Anda diproses |

Notifikasi penting tidak bisa dimatikan — mematikannya berarti pengguna melewatkan pesan seperti «kata sandi Anda telah diubah».

## Pembatasan pengiriman

| Skenario | Pembatasan |
| --- | --- |
| Kirim ulang email aktivasi | `email_verify_last_sent_at`, ke alamat yang sama hanya sekali dalam waktu singkat |
| Peringatan permintaan baru ke admin | `admin_notify_window` (default 86400 detik = maksimal satu per hari) |

Aturan peringatan permintaan: saat permintaan **pertama** masuk dalam jendela, ringkasan langsung dikirim; permintaan berikutnya dalam jendela itu hanya disimpan tanpa dikirim, dan saat jendela berikutnya terbuka, semuanya dikirim sekaligus.

## Alamat yang ditolak

`config/email-policy.php` memblokir domain cadangan dan TLD cadangan (seperti `example.com`, `.test`, `.invalid`). Semua yang diblokir dibalas dengan **teks yang sama**, tanpa membedakan alasan per domain.

Untuk menambahkan domain yang tidak ingin Anda terima emailnya:

```php
'blocked_domains' => ['mailinator.com', 'tempmail.example'],
```

## Menelusuri email yang tidak terkirim

1. Apakah `smtp.host` di `.env` / `installed.php` kosong?
1. Cari `SMTP` atau `mail` di log error dan lihat hasil koneksi serta kode errornya.
1. Coba sekali terpisah dari baris perintah dengan `swaks` (perintahnya ada di [SMTP](integrate/smtp.nomen)).
1. Email masuk ke spam? Periksa SPF / DKIM / DMARC.

**Halaman selalu menampilkan «Terkirim»** baik benar-benar terkirim atau tidak — ini untuk mencegah keberadaan email dideteksi melalui sukses atau gagalnya pengiriman. Jadi hanya bisa dinilai dari log.

## Mengubah templat email

Templat inti ada di `src/EmailTemplate.php` (struktur) dan di isi email para controller. Ubah teks melalui kunci `t()`, jangan langsung mengubah string: email juga harus mengikuti bahasa.

```php
$subject = t('Your password was changed');
```

## Jebakan

- **`from_email` tidak cocok dengan akun SMTP**: ditolak penerima.
- **Tautan relatif di dalam email**: yang dibuka pengguna adalah `http://localhost/...`. Susun semua tautan menjadi alamat absolut dengan `base_url`.
- **Lampiran besar**: jangan masukkan dokumen bukti ke email, kirim tautan saja.
- **Informasi sensitif di email notifikasi**: email bisa diteruskan; di isi notifikasi tulis saja «apa yang terjadi», jangan detailnya.

## Daftar periksa

- [ ] SMTP dikonfigurasi dan satu email diterima di alamat asli
- [ ] Awalan subjek menampilkan nama situs, bukan nilai default
- [ ] Tautan di email adalah alamat absolut dan bisa dibuka
- [ ] Notifikasi penting tidak dimatikan oleh sakelar pengguna
- [ ] Domain yang ditolak sudah ditambahkan sesuai kebutuhan
- [ ] Tidak ada kegagalan autentikasi SMTP di log error
