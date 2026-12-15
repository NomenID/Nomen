<h1>E-mel (SMTP)</h1>

Laman web berjalan dengan baik tanpa SMTP dikonfigurasikan; cuma tidak menghantar e-mel: pengaktifan pendaftaran, pemulihan kata laluan dan e-mel pemberitahuan semuanya dilangkau secara senyap dan tiada ralat muncul pada halaman. **Jadi perkara pertama yang perlu disemak apabila "tiada e-mel sampai selepas mendaftar" ialah sama ada SMTP telah dikonfigurasikan.**

## Konfigurasi

`config/email.php` (atau entri `SMTP_*` dalam `.env`, atau bahagian `smtp` yang ditulis oleh pemasang ke dalam `config/installed.php`):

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

Keutamaan: `.env` → `installed.php` → nilai literal di sini. `host` kosong bermakna tiada e-mel dihantar.

Gabungan biasa:

| Port | encryption | Penerangan |
| --- | --- | --- |
| 587 | `tls` | Port penyerahan standard; teks biasa dahulu, kemudian STARTTLS. **Pilihan utama** |
| 465 | `ssl` | TLS dari awal; biasa dengan pembekal lama |
| 25 | kosong | Penghantaran antara pelayan; ramai pembekal awan menyekat 25 keluar |

`from_email` mesti padan dengan domain `host`, jika tidak pihak lain akan menolaknya. `from_name` ialah nama paparan; apabila kosong, nama laman web digunakan.

## Tiga rekod DNS domain penghantar

SMTP dikonfigurasikan hanya bermakna "ia boleh dihantar"; sama ada ia sampai ke peti masuk bergantung pada tiga perkara ini:

| Rekod | Tujuan |
| --- | --- |
| SPF | Menyatakan pelayan mana yang boleh menghantar mel bagi pihak anda. `v=spf1 include:... ~all` |
| DKIM | Menandatangani e-mel untuk membuktikan ia tidak diubah. Pembekal memberi anda rekod TXT; cuma tambah sahaja |
| DMARC | Memberitahu pihak lain apa yang perlu dilakukan apabila SPF/DKIM gagal. `v=DMARC1; p=none; rua=mailto:...` |

Mula dengan `p=none`, perhatikan seketika dan kumpul laporan, kemudian ketatkan kepada `quarantine` / `reject`. **Jika anda langkau SPF dan terus hantar, Gmail akan hampir pasti buang terus ke spam.**

## Polisi e-mel

`config/email-policy.php` menyekat alamat yang jelas direka-cipta:

```php
'reserved_domains' => ['example.com', 'example.net', 'example.org', 'example.edu'],
'reserved_tlds'    => ['test', 'example', 'invalid', 'localhost', 'local', 'onion'],
'blocked_domains'  => [],
```

- Domain terpelihara dan TLD terpelihara datang daripada RFC 2606 / 6761 / 7686; mel kepadanya tidak akan pernah dapat dihantar.
- `blocked_domains` untuk pentadbir laman menambah domain yang tidak mereka sukai.
- Alamat yang disekat semua menerima **mesej yang sama** (`EmailPolicy::REJECT_MESSAGE`); sebab tidak diasingkan mengikut domain — memberinya secara berasingan sama dengan memberitahu pemanggil "anda tinggal satu domain sahaja untuk berjaya".

## Menghadkan e-mel pemberitahuan

Amaran "tiket baharu" pentadbir dikumpulkan mengikut `admin_notify_window`: apabila tiket pertama tiba, satu e-mel dihantar, yang lain hanya masuk ke pangkalan data dan dihantar bersama pada tetingkap seterusnya. Lalai 86400 saat (paling banyak satu sehari).

Suis pemberitahuan mengikut kategori di pihak pengguna terletak dalam `user_notification_settings`; tiada baris bermakna lalai (hantar).

## Ujian

Cara terpantas ialah mencuba "Lupa kata laluan":

1. Masukkan alamat e-mel yang **benar-benar boleh menerima mel**.
1. Semak sama ada halaman melaporkan kejayaan (sama ada dihantar atau tidak, halaman sentiasa melaporkan kejayaan — untuk mengelakkan penyiasatan sama ada alamat wujud).
1. Kumpul dalam peti masuk; jika tidak sampai, semak log ralat.

Log mengandungi hasil sambungan SMTP dan kod ralat. Yang biasa:

| Ralat | Punca |
| --- | --- |
| `Connection refused` | host / port salah, atau laluan keluar disekat |
| `Authentication failed` | Nama pengguna atau kata laluan salah, atau "kod kebenaran" diperlukan dan bukannya kata laluan log masuk |
| `Sender address rejected` | Domain `from_email` bukan domain yang dibenarkan untuk akaun SMTP ini |
| `Certificate verify failed` | Bersambung dengan `ssl` ke perkhidmatan yang tidak menyokongnya, atau jam pelayan salah |

Pengesahan pantas pada baris arahan (tanpa melalui Nomen):

```bash
swaks --to you@example.com --from noreply@example.com \
      --server smtp.example.com:587 --auth LOGIN \
      --auth-user "<用户名>" --auth-password "<密码>" --tls
```

## Perkara yang tidak patut dilakukan

- **Jangan letak e-mel pengguna dalam `from_email`**. Ia dianggap sebagai palsu dan terus masuk ke spam.
- **Jangan hantar semula e-mel yang sama berulang kali**. Mel pengaktifan dihadkan (`email_verify_last_sent_at`); memintasnya bermakna meminta had kadar.
- **Jangan letak data peribadi selain token dalam badan e-mel**. E-mel akan dipindahkan dan diarkibkan.
- **Jangan komit kata laluan SMTP ke repositori**. `config/email.php` ialah fail yang diedarkan bersama pakej; letak kata laluan dalam `.env` atau `installed.php`.

## Senarai semak

- [ ] `host` tidak kosong
- [ ] Port dan encryption padan (587+tls / 465+ssl)
- [ ] Domain `from_email` padan dengan akaun SMTP
- [ ] SPF / DKIM / DMARC semuanya dikonfigurasikan
- [ ] Menerima e-mel sebenar sekali
- [ ] Tiada kegagalan pengesahan dalam log ralat
