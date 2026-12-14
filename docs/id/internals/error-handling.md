<h1>Penanganan Error</h1>

Hanya ada satu prinsip: **langkah yang melaporkan error ini sendiri tidak boleh ikut meledak**. Karena itu halaman error tidak membaca paket bahasa, tidak membaca skin, dan tidak query ke database — jika salah satu dari tiga hal itu rusak, Anda tetap melihat kalimat yang bisa dibaca, bukan layar putih.

## Halaman error

`src/ErrorPage.php` menangani semua pintu keluar:

| Pintu masuk | Pemicu |
| --- | --- |
| `Response::error($code, $message)` | Controller melaporkan error sendiri |
| `set_exception_handler` | Eksepsi yang tidak tertangkap |
| `register_shutdown_function` | Error fatal sungguhan (memori habis, error parsing) |

Ia membuang semua HTML setengah jadi yang ada di buffer lalu merender, jadi tidak akan muncul «halaman ter-render setengah + teks merah di bawahnya».

Kode yang didukung `Response::error()`: `400` `403` `404` `405` `429` `500` `503`. Cukup panggil langsung dari plugin:

```php
Response::error(404);                                  // 最常用：不告诉对方这条存不存在
Response::error(403, 'You cannot edit this page.');    // 明确拒绝
```

**Akses di luar wewenang selalu 404, jangan 403**: 403 sama dengan mengonfirmasi «record ini ada», yang bisa dimanfaatkan untuk menguji.

## Nomor pada 500

Mulai dari 500 ke atas dibuat nomor heksadesimal 8 digit, ditulis sekaligus ke log error dan ke halaman:

```
[nomen] [3f9a1c7e] error 500 @ /admin/users
[nomen] [3f9a1c7e] RuntimeException: ... in /www/wwwroot/x/src/Foo.php:42 @ /admin/users
```

Minta pengguna melaporkan nomor itu kepada Anda; `grep 3f9a1c7e` bisa menelusuri kejadian itu. 4xx tidak menghasilkan nomor (itu penolakan normal, bukan gangguan).

## APP\_DEBUG

Jika `APP_DEBUG=1` di `.env`, halaman 500 akan menampilkan tipe eksepsi, pesan, baris file, dan stack trace; jika dimatikan hanya nomornya yang tampil.

**Jangan pernah nyalakan di produksi.** Ini akan mengekspos path file dan struktur internal. Untuk debugging lokal memang praktis; periksa sekali sebelum dikirim:

```bash
grep -i '^APP_DEBUG' .env    # 线上应该没有这一行，或者 =0
```

## Log

Semua lewat `error_log()`, ditulis ke log error PHP-FPM (di BaoTa: `/www/wwwlogs/<domain>.error.log`). Dengan prefiks kurung siku agar mudah di-grep:

| Prefiks | Sumber |
| --- | --- |
| `[nomen]` | Error inti |
| `[Plugins]` | Pemuatan plugin, registrasi hook |
| `[SECURITY]` | Masalah konfigurasi seperti pepper belum diatur |
| `[Session]` / `[redis]` | Fallback backend sesi |

Untuk debugging di dalam plugin, tulis juga seperti ini:

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

**Jangan menulis data pengguna ke log**: email, privasi selain IP, token, dan hash kata sandi semuanya jangan. Log dilihat oleh operator, dicadangkan, dan bisa disebarluaskan.

## Kode error umum

| Kode | Kapan dipakai |
| --- | --- |
| 400 | Parameter tidak valid (bukan karena CSRF hilang — itu mengikuti semantik 419/403 yang Anda tentukan sendiri) |
| 403 | Jelas tahu siapa pemintanya, tapi tidak punya izin |
| 404 | Sumber daya tidak ada, atau tidak ingin memberi tahu apakah ada |
| 405 | Metode salah (endpoint GET di-POST) |
| 429 | Rate limit (header respons membawa `Retry-After`) |
| 500 | Masalah kode / konfigurasi |
| 503 | Sedang pemeliharaan, dependensi tidak tersedia |

## Layar putih / halaman terpotong

| Gejala | Periksa apa dulu |
| --- | --- |
| Putih polos, tidak ada output | Error fatal PHP ditangkap oleh shutdown, tapi log seharusnya berisi `[nomen] [xxxx]` |
| Halaman setengah + putus di belakang | Template `require` file yang tidak ada, atau `exit` keluar lebih awal |
| 500 tapi tidak ada `[nomen]` di log | Kemungkinan error di lapisan nginx / php-fpm (502, koneksi ditolak), bukan PHP |
| Karakter Tionghoa berubah jadi tanda tanya | Koneksi database tidak diatur utf8mb4, atau file-nya sendiri bukan UTF-8 |

`php -l` hanya bisa memeriksa sintaks; error runtime (memanggil metode yang tidak ada, tipe tidak cocok) mengandalkan log. PHP 8 sangat ketat soal tipe, jadi fallback seperti `$x ?? ''` wajib ada di tempat yang membutuhkan.

## Kustomisasi halaman error

Gaya dan teks `ErrorPage` sudah bawaan dan **tidak lewat skin** (tetap tampil meski skin rusak). Untuk mengubahnya hanya bisa dengan mengedit `src/ErrorPage.php` — ini tidak disarankan di proyek yang dirilis publik karena update akan menimpanya. Kalau benar-benar mau branding, ubah string statis di sana, jangan sambungkan ke database.

## Daftar periksa

- [ ] `APP_DEBUG` dimatikan di produksi
- [ ] `Response::error()` yang baru memakai kode yang sesuai (jangan semua 500)
- [ ] Akses di luar wewenang mengembalikan 404
- [ ] Nomor 500 bisa dicari di log
- [ ] Tidak ada kata sandi, token, atau kunci privat di log
