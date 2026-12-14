<h1>Kebijakan keamanan</h1>

Halaman ini menjelaskan "setelan bawaan mana yang terkait keamanan dan sebaiknya tidak diutak-atik". Hal-hal tingkat penerapan (nginx, izin, cadangan) ada di [Reverse proxy](integrate/reverse-proxy.nomen) dan [Cadangan dan pemulihan](integrate/backup-restore.nomen).

## Hash kata sandi

Algoritme dan parameternya ada di `config/passwords.php`, bawaan `auto`: jika host punya Argon2id dan `memory_limit` cukup (PHP butuh 64 MiB secara bawaan), Argon2id digunakan; jika tidak, otomatis turun ke bcrypt.

- Host dengan memori rendah tidak perlu langsung beralih ke bcrypt: menurunkan Argon2id ke parameter minimum OWASP, `'memory_cost' => 19456, 'time_cost' => 2, 'threads' => 1`, lebih hemat. Perhatikan: ini hanya memengaruhi hash baru; hash Argon2id yang sudah ada tetap mengalokasikan memori sesuai `memory_cost`-nya sendiri saat diverifikasi.
- PHP yang dibangun sama sekali tanpa Argon2 turun ke bcrypt, dengan baris `[SECURITY] 密码哈希配置已降级` di log; kesehatan situs menandainya sebagai `recommended`.
- Pada jalur bcrypt, pepper dipakai melalui pra-hash HMAC-SHA-384, sehingga pemotongan 72 byte bcrypt terhindarkan.
- Mengganti algoritme / parameter**tidak mengunci pengguna lama**: verifikasi mengikuti algoritme hash yang tersimpan di database.
- Hash lama ditulis ulang otomatis saat masuk berhasil (`upgrade => 'on_login'`); hash lama tanpa pepper mengikuti jalur yang sama. Mengaturnya ke `off` hanya menunggu pengguna mengganti kata sandi sendiri.
- **Jangan panggil `password_hash` langsung di kontroler**; gunakan `Nomen\Src\Password` secara seragam, jika tidak ada hash yang terlewat saat algoritme berubah.

## Pepper

Pepper ditambahkan setelah teks polos (Argon2id) atau dipakai sebagai kunci HMAC (bcrypt); tidak pernah disimpan di database.

- Ia berada di `APP_PEPPER` dalam `.env` (atau `pepper` dalam `installed.php`).
- **Jangan pernah mengubahnya setelah ada pengguna**: mengubahnya membuat semua pemeriksaan kata sandi gagal dan tidak bisa di-rollback.
- Saat tidak diatur, saat mulai berjalan log menulis `[SECURITY] APP_PEPPER 未配置`.

## CSRF

Setiap formulir POST membawa token, dikeluarkan oleh `Csrf::field()` dan diperiksa oleh `Csrf::verify()`.

- Penangan POST milik plugin sendiri harus memanggil `Csrf::verify()` sendiri; lapisan routing tidak melakukannya.
- Modul tulis API situs juga harus memvalidasi (inti hanya menegakkan izin baca).
- Saat formulir admin memakai `data-admin-ajax`, lapisan luar mengambil alih token, tetapi**formulir tetap perlu `Csrf::field()`**.

## Perlindungan masuk

| Setelan | Bawaan | Tujuan |
| --- | --- | --- |
| `login_captcha_threshold` | 5 | Captcha diminta begitu percobaan masuk satu IP per menit melebihi nilai ini |
| `login_ip_hard_limit` | 20 | Batas keras per IP per menit; di atasnya, permintaan ditolak langsung |
| `login_failed_method_ttl` | 900 | Berapa lama pengingat "metode itu baru saja gagal" disimpan |
| `two_factor_pending_ttl` | 600 | Masa berlaku sesi verifikasi dua langkah yang menunggu |

Pembatasan laju dihitung per**IP**. Dengan CDN di depan, IP asli harus diteruskan; jika tidak, satu kantor berbagi satu bucket pembatasan laju.

## Batas laju API

| Titik akhir | Batas |
| --- | --- |
| `POST /oauth/token` | 30 per menit per IP |
| `GET /api/userinfo` | 60 per menit per IP |
| `GET /api/token-info` | 30 per menit per IP |
| `GET /api/version` | 60 per menit per IP |
| `GET /auth/<slug>/redirect` | 120 per menit per IP |

Melebihi batas mengembalikan 429 dengan `Retry-After`.

## Sesi

| Item | Nilai |
| --- | --- |
| Pengunjung yang belum masuk | `session_lifetime` (2 jam) |
| Masa berlaku bergulir setelah masuk | `login_ttl` (30 hari, diperbarui setiap kunjungan) |
| Batas keras setelah masuk | `login_max_ttl` (90 hari, dihitung dari saat masuk) |
| Perangkat publik | Cookie sesi browser, tidak berlaku saat browser ditutup |

`gc_maxlifetime` PHP dinaikkan ke 90 hari (PHP hanya bisa mengaturnya secara global), jadi data sisi server untuk sesi anonim juga disimpan 90 hari.

## Token

- Token access / refresh**hanya disimpan sebagai hash**; teks polos hanya dikembalikan pada satu-satunya momen penerbitan.
- Kode otorisasi 10 menit, access 1 jam, refresh 180 hari.
- Satu refresh langsung membuat token lama tidak berlaku (rotasi).
- `sub` dibuat per aplikasi; akun tidak bisa disilangkan antara aplikasi.

## Header respons

Diatur global di `public/index.php`:

```
X-Content-Type-Options: nosniff
X-Frame-Options: DENY
Referrer-Policy: strict-origin-when-cross-origin
Content-Security-Policy: frame-ancestors 'none'; base-uri 'self'; object-src 'none'
```

HSTS ditambahkan seragam oleh nginx dan tidak diulang di kode. **Jangan mengetatkan CSP sampai melarang skrip inline** — tata letak punya skrip inline pencegah kedip, dan memblokirnya menyebabkan layar putih.

## Unggahan

- Avatar: 135×135, batas 2MB, jatuh di `public/assets/avatars/`.
- Dokumen pendukung jatuh di `public/assets/recovery/`, 1MB per berkas, maksimal 5.
- Aset statis plugin hanya melayani tipe di daftar putih (css/js/gambar/font/json) dan jalur tidak bisa keluar dari `assets/`.
- **Direktori unggahan tidak boleh mengeksekusi PHP**: `.php` di bawah `public/assets/*` harus ditolak eksekusinya oleh nginx.

## Sakelar debug

`APP_DEBUG` dalam `.env`: saat aktif, halaman 500 menyertakan jenis pengecualian, baris file, dan jejak tumpukan.

**Matikan di produksi. Selalu.** Periksa sebelum pengiriman:

```bash
grep -i '^APP_DEBUG' .env
```

## Plugin dan skin

Plugin berjalan dengan PHP berizin penuh, dan templat skin di-`require` langsung. **Memasang ekstensi pihak ketiga berarti menyerahkan hak tingkat kode situs padanya**, hanya pasang yang Anda percaya. Invarian inti (kata sandi, verifikasi dua langkah, peninjauan pemulihan)**tidak diekspos sebagai hook yang bisa mengubah hasil**.

## Kebijakan kata sandi

Tidak ada aturan kompleksitas yang dipaksakan (panjang, kelas karakter) — aturan semacam itu memberi sedikit manfaat nyata dan melahirkan `Password1!`. Yang benar-benar penting:

- Argon2id (bcrypt saat host tidak mendukungnya) + pepper;
- Pembatasan laju masuk + captcha;
- Verifikasi dua langkah opsional;
- Alur pemulihan akun memerlukan peninjauan manual.

Untuk menambahkan aturan sendiri, tambahkan validasi di `handleRegister`; hashing dilakukan melalui `Nomen\Src\Password` secara seragam, jangan panggil `password_hash` langsung di kontroler.

## Daftar periksa mandiri

- [ ] `APP_PEPPER` acak, dicadangkan, dan tidak pernah diubah
- [ ] `APP_DEBUG` mati di produksi
- [ ] CDN meneruskan IP asli (agar pembatasan laju bermakna)
- [ ] Direktori unggahan tidak mengeksekusi PHP
- [ ] Hanya plugin / skin tepercaya yang terpasang
- [ ] Verifikasi dua langkah aktif sesuai kebutuhan dan SMTP berfungsi
- [ ] File cadangan tidak ada di web root
