<h1>Masuk dengan kode API</h1>

Masuk dengan kode API adalah plugin bawaan (`plugins/api-code/`), **tidak diaktifkan secara default**. Plugin ini mendaftarkan cara masuk baru: pengguna mengikat sebuah pengidentifikasi (nomor telepon, email, atau apa pun yang dapat dijangkau API Anda); saat masuk, situs mengirimkan kode verifikasi melalui titik akhir HTTP yang Anda konfigurasi. Masukkan kodenya, dan Anda masuk. Gerbang SMS, layanan pengiriman email via API, dan webhook yang dihosting sendiri semuanya berfungsi.

## Mengaktifkan

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr', 'api-code'],
```

Jika plugin terpasang tetapi tidak ada titik akhir pengiriman yang dikonfigurasi, cara ini **tidak muncul** di halaman masuk; plugin hanya menempati satu halaman `/api-code`. Konfigurasinya ada di `config/plugins/api-code.json`:

```json
{
    "url": "https://sms.example.com/send",
    "method": "POST",
    "headers": { "Content-Type": "application/json", "X-Token": "你的密钥" },
    "body": "{\"to\":\"{{identifier}}\",\"code\":\"{{code}}\"}",
    "timeout": 5,
    "label": "短信验证码",
    "base_path": "/api-code"
}
```

| Kunci | Deskripsi |
| --- | --- |
| `url` | **Wajib**. Cara ini hanya muncul di halaman masuk jika tidak kosong; mengosongkannya akan menonaktifkannya |
| `method` | `POST` (default) atau `GET`. Dalam mode GET, masukkan sendiri `{{identifier}}` / `{{code}}` ke dalam URL; nilainya akan di-encoding URL |
| `headers` | dikirim apa adanya; tulis kunci rahasia di sini, jangan commit ke repositori |
| `body` | templat isi POST; `{{identifier}}` dan `{{code}}` diganti apa adanya; Content-Type dideklarasikan oleh Anda di headers |
| `timeout` | detik, 1–15, default 5 |
| `label` | nama yang ditampilkan di halaman masuk, default dari kamus "Kode verifikasi API" |
| `base_path` | alamat halaman plugin, default `/api-code`; juga dapat diubah di "Titik pasang" pada panel admin |

Respons 2xx dari antarmuka dianggap sebagai pengiriman berhasil; plugin tidak mengurai isi respons gerbang. **API penyedia cloud dengan penandatanganan permintaan** (SMS bertanda HMAC dari Alibaba Cloud atau Tencent Cloud, semacam itu) tidak cocok dengan templat umum ini — cukup beri lapisan layanan penerus milik Anda sendiri di depannya.

## Mengikat

Setelah masuk, pengguna mengunjungi `/api-code`: tambahkan pengidentifikasi → terima kode dan konfirmasi → pengikatan berhasil. Pengikatan itu sendiri juga harus melewati kode verifikasi, jadi hanya pengidentifikasi yang benar-benar dapat dijangkau yang akan diikat. Setiap akun dapat mengikat maksimal 5; yang pertama otomatis menjadi pengidentifikasi utama; pengidentifikasi utama dapat diganti, dan setelah dihapus, yang tertua yang tersisa mengambil alih secara otomatis.

Sebuah pengidentifikasi unik secara global dan menunjuk ke tepat satu akun — saat masuk tidak ada ambiguitas "pilih akun".

## Masuk

Halaman masuk menampilkan opsi "Kode verifikasi API" (atau nama yang Anda konfigurasi). Setelah masuk ke opsi itu: masukkan pengidentifikasi → terima kode → masukkan kode → masuk. Alurnya sama dengan masuk dengan kode email: verifikasi dua langkah berlaku saat diperlukan, dan akun yang belum diaktifkan tetap masuk ke halaman aktivasi.

## Perilaku keamanan

- Kode hanya disimpan sebagai hash, berlaku 10 menit, dan dibatalkan setelah 5 kali salah; pengiriman ulang menggantikan kode lama.
- Batas pengiriman: satu per pengidentifikasi setiap 60 detik, 10 per IP per jam (bergantung pada Redis; jika Redis tidak tersedia, permintaan tetap lolos, sejalan dengan kebijakan inti).
- Halaman masuk tidak membedakan "pengidentifikasi ada atau tidak"; pengidentifikasi yang belum diikat juga mendapat pesan "terkirim" yang sama, menghindari enumerasi akun.
- Pengiriman yang gagal hanya ditulis ke log; status gerbang tidak pernah ditampilkan di antarmuka.

## License

Apache-2.0; lihat [LICENSE](https://github.com/NomenID/plugin-api-code/LICENSE) di repositori plugin.
