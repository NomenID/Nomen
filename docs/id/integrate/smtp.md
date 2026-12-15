<h1>Email (SMTP)</h1>

Situs tetap berjalan meski SMTP belum dikonfigurasi, hanya saja tidak mengirim email: aktivasi pendaftaran, pemulihan kata sandi, dan email notifikasi semuanya dilewati secara senyap, tanpa pesan error di halaman. **Jadi jika setelah mendaftar email tidak kunjung datang, hal pertama yang dicek adalah apakah SMTP sudah dikonfigurasi.**

## Konfigurasi

`config/email.php` (atau variabel `SMTP_*` di `.env`, atau bagian `smtp` yang ditulis installer ke `config/installed.php`):

```php
return [
    'host'       => \Nomen\Src\Env::get('SMTP_HOST') ?: ($smtp['host'] ?? ''),
    'port'       => (int)(\Nomen\Src\Env::get('SMTP_PORT') ?: ($smtp['port'] ?? 587)),
    'username'   => \Nomen\Src\Env::get('SMTP_USERNAME') ?: ($smtp['username'] ?? ''),
    'password'   => \Nomen\Src\Env::get('SMTP_PASSWORD') ?: ($smtp['password'] ?? ''),
    'from_email' => \Nomen\Src\Env::get('SMTP_FROM_EMAIL') ?: ($smtp['from_email'] ?? ''),
    'from_name'  => \Nomen\Src\Env::get('SMTP_FROM_NAME') ?: ($smtp['from_name'] ?? $brand['name']),
    'encryption' => \Nomen\Src\Env::get('SMTP_ENCRYPTION') ?: ($smtp['encryption'] ?? 'tls'),
];
```

Prioritas: `.env` → `installed.php` → literal di sini. `host` kosong = tidak mengirim email.

Kombinasi umum:

| Port | encryption | Keterangan |
| --- | --- | --- |
| 587 | `tls` | Port submission standar, teks biasa dulu lalu STARTTLS. **Pilihan utama** |
| 465 | `ssl` | Langsung TLS dari awal; umum dipakai penyedia lama |
| 25 | kosong | Pengiriman antar server; banyak penyedia cloud memblokir port 25 keluar |

`from_email` harus cocok dengan domain `host`, kalau tidak akan ditolak pihak penerima. `from_name` adalah nama tampilan; biarkan kosong untuk memakai nama situs.

## Tiga catatan DNS untuk domain pengirim

Mengonfigurasi SMTP baru berarti "bisa terkirim"; masuk atau tidaknya ke kotak masuk bergantung pada tiga hal ini:

| Catatan | Fungsi |
| --- | --- |
| SPF | Menyatakan server mana saja yang boleh mengirim email atas nama Anda. `v=spf1 include:... ~all` |
| DKIM | Menandatangani email untuk membuktikan tidak diubah. Penyedia memberi satu catatan TXT, tinggal diisi |
| DMARC | Memberi tahu penerima apa yang harus dilakukan saat SPF/DKIM gagal. `v=DMARC1; p=none; rua=mailto:...` |

Mulai dengan `p=none`, amati dulu beberapa waktu dan kumpulkan laporan, lalu perketat ke `quarantine` / `reject`. **Melewati SPF lalu tetap mengirim, hampir pasti email langsung masuk ke spam di Gmail.**

## Kebijakan email

`config/email-policy.php` memblokir alamat yang jelas-jelas karangan:

```php
'reserved_domains' => ['example.com', 'example.net', 'example.org', 'example.edu'],
'reserved_tlds'    => ['test', 'example', 'invalid', 'localhost', 'local', 'onion'],
'blocked_domains'  => [],
```

- Domain cadangan dan akhiran cadangan berasal dari RFC 2606 / 6761 / 7686; di DNS, alamat itu tidak akan pernah menerima email.
- `blocked_domains` dipakai pemilik situs untuk menambahkan domain yang tidak disukainya.
- Yang diblokir semuanya dibalas dengan **kalimat yang sama** (`EmailPolicy::REJECT_MESSAGE`); alasannya tidak dibedakan per domain — membedakannya sama saja memberi tahu pengirim "tinggal satu domain lagi pasti lolos".

## Pembatasan email notifikasi

Peringatan "tiket baru" untuk admin digabungkan lewat `admin_notify_window`: saat tiket pertama masuk dalam jendela, satu email dikirim; sisanya hanya disimpan dan dikirim bersamaan di jendela berikutnya. Default 86400 detik (maksimal satu per hari).

Sakelar kategori notifikasi di sisi pengguna ada di `user_notification_settings`; tidak ada catatan berarti memakai default (kirim).

## Pengujian

Cara tercepat adalah menjalani alur "lupa kata sandi":

1. Isi alamat email yang **benar-benar bisa menerima email**.
1. Lihat apakah halaman menampilkan sukses (apapun terkirim atau tidak, halaman selalu menampilkan sukses — agar alamat email tidak bisa dideteksi keberadaannya).
1. Cek kotak masuk; kalau tidak datang, lihat log error.

Di log ada hasil koneksi SMTP dan kode errornya. Yang umum:

| Error | Penyebab |
| --- | --- |
| `Connection refused` | host / port salah, atau koneksi keluar diblokir |
| `Authentication failed` | Nama pengguna atau kata sandi salah, atau harus memakai "kode otorisasi" alih-alih kata sandi login |
| `Sender address rejected` | Domain `from_email` tidak diizinkan untuk akun SMTP ini |
| `Certificate verify failed` | Menghubungkan dengan `ssl` ke layanan yang tidak mendukungnya, atau waktu server salah |

Verifikasi cepat lewat baris perintah (tanpa lewat Nomen):

```bash
swaks --to you@example.com --from noreply@example.com \
      --server smtp.example.com:587 --auth LOGIN \
      --auth-user "<用户名>" --auth-password "<密码>" --tls
```

## Hal yang tidak boleh dilakukan

- **Jangan isi alamat email pengguna di `from_email`.** Akan dianggap pemalsuan dan langsung masuk spam.
- **Jangan sering mengirim ulang email yang sama.** Email aktivasi ada pembatasnya (`email_verify_last_sent_at`); melewatinya sama saja mencari batas kecepatan.
- **Jangan taruh privasi selain token di isi email.** Email bisa diteruskan dan diarsipkan.
- **Jangan menulis kata sandi SMTP ke repository.** `config/email.php` ikut didistribusikan dalam paket; kata sandi taruh di `.env` atau `installed.php`.

## Daftar periksa

- [ ] `host` tidak kosong
- [ ] Port dan encryption cocok (587+tls / 465+ssl)
- [ ] Domain `from_email` sama dengan akun SMTP
- [ ] SPF / DKIM / DMARC semuanya terpasang
- [ ] Pernah menerima satu email di kotak masuk sungguhan
- [ ] Tidak ada kegagalan autentikasi di log error
