<h1>Pengendalian Ralat</h1>

Prinsipnya hanya satu: **langkah memaparkan ralat ini sendiri tidak boleh gagal lagi**. Sebab itu halaman ralat tidak membaca pakej bahasa, tidak membaca kulit (skin), dan tidak menyentuh pangkalan data — walaupun mana-mana satu daripada tiga perkara ini rosak, anda masih dapat melihat ayat yang boleh dibaca, bukan skrin putih.

## Halaman Ralat

`src/ErrorPage.php` mengendalikan semua jalan keluar:

| Titik masuk | Pencetus |
| --- | --- |
| `Response::error($code, $message)` | Pengawal melaporkan ralat secara langsung |
| `set_exception_handler` | Pengecualian yang tidak ditangkap |
| `register_shutdown_function` | Ralat maut sebenar (kehabisan memori, ralat penghuraian) |

Ia membuang semua HTML separa yang ada dalam penimbal dahulu sebelum merender, jadi tidak akan muncul "halaman terender separuh + teks merah di bawah".

`Response::error()` menyokong kod berikut: `400` `403` `404` `405` `429` `500` `503`. Panggil terus daripada pemalam:

```php
Response::error(404);                                  // 最常用：不告诉对方这条存不存在
Response::error(403, 'You cannot edit this page.');    // 明确拒绝
```

**Akses melebihi hak sentiasa 404, bukan 403**: 403 bermaksud mengesahkan "rekod ini wujud", yang boleh digunakan untuk cuba meneka.

## Nombor untuk 500

Ralat 500 ke atas menjana nombor heksadesimal 8 digit, ditulis serentak ke dalam log ralat dan pada halaman:

```
[nomen] [3f9a1c7e] error 500 @ /admin/users
[nomen] [3f9a1c7e] RuntimeException: ... in /www/wwwroot/x/src/Foo.php:42 @ /admin/users
```

Minta pengguna melaporkan nombor ini kepada anda, `grep 3f9a1c7e` dapat mencari kejadian itu. 4xx tidak menjana nombor (itu penolakan normal, bukan kegagalan).

## APP\_DEBUG

Apabila `APP_DEBUG=1` dalam `.env`, halaman 500 akan memaparkan jenis pengecualian, mesej, nombor baris fail dan jejak panggilan; jika dimatikan, hanya nombor yang dipaparkan.

**Jangan sekali-kali menghidupkannya di persekitaran pengeluaran.** Ia akan mendedahkan laluan fail dan struktur dalaman. Hidupkannya memudahkan penyahpepijatan setempat, tetapi semak sekali sebelum diserahkan:

```bash
grep -i '^APP_DEBUG' .env    # 线上应该没有这一行，或者 =0
```

## Log

Semua melalui `error_log()`, ditulis ke dalam log ralat PHP-FPM (dengan 宝塔 ia adalah `/www/wwwlogs/<域名>.error.log`). Gunakan awalan kurungan segi empat supaya mudah digrep:

| Awalan | Sumber |
| --- | --- |
| `[nomen]` | Ralat teras |
| `[Plugins]` | Pemuatan pemalam, pendaftaran hook |
| `[SECURITY]` | Masalah konfigurasi seperti pepper tidak diset |
| `[Session]` / `[redis]` | Fallback backend sesi |

Apabila menyahpepijat dalam pemalam, ikut format yang sama:

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

**Jangan tulis data pengguna ke dalam log**: e-mel, privasi selain IP, token, dan hash kata laluan semuanya tidak boleh. Log akan dilihat oleh pentadbir, akan dibackup, dan mungkin disiarkan.

## Kod Ralat Lazim

| Kod | Bila digunakan |
| --- | --- |
| 400 | Parameter tidak sah (bukan kekurangan CSRF; itu gunakan semantik 419/403 sendiri) |
| 403 | Tahu siapa pihak lawan, tetapi tiada kebenaran |
| 404 | Sumber tidak wujud, atau tidak mahu pihak lawan tahu sama ada ia wujud |
| 405 | Kaedah salah (antara muka GET dipanggil dengan POST) |
| 429 | Had kadar (header respons membawa `Retry-After`) |
| 500 | Masalah kod/konfigurasi |
| 503 | Dalam penyelenggaraan, kebergantungan tidak tersedia |

## Skrin Putih / Halaman Separa

| Simptom | Periksa dahulu |
| --- | --- |
| Putih sepenuhnya, tiada sebarang output | Ralat maut PHP ditangkap oleh shutdown, tetapi sepatutnya ada `[nomen] [xxxx]` dalam log |
| Halaman separa + terputus selepasnya | Templat `require` fail yang tidak wujud, atau `exit` keluar lebih awal |
| 500 tetapi tiada `[nomen]` dalam log | Mungkin ralat pada lapisan nginx / php-fpm (502, sambungan ditolak), bukan PHP |
| Teks bertukar menjadi tanda soal | Sambungan pangkalan data tidak menetapkan utf8mb4, atau fail itu sendiri bukan UTF-8 |

`php -l` hanya menyemak sintaks; ralat masa jalan (memanggil kaedah yang tidak wujud, jenis tidak padan) perlu dikesan melalui log. PHP 8 sangat ketat tentang jenis, jadi fallback seperti `$x ?? ''` mesti ada di tempat yang sepatutnya.

## Penyesuaian Halaman Ralat

Gaya dan teks `ErrorPage` adalah terbina dalam dan **tidak melalui kulit** (tetap dipaparkan walaupun kulit rosak). Untuk mengubahnya, anda hanya boleh ubah `src/ErrorPage.php` — ini tidak disyorkan dalam projek yang diterbitkan secara terbuka kerana peningkatan akan menimpa. Jika benar-benar mahu jenama, ubah rentetan statik di situ, jangan sambung ke pangkalan data.

## Senarai Semak

- [ ] `APP_DEBUG` dimatikan di persekitaran pengeluaran
- [ ] `Response::error()` yang baru ditambah menggunakan kod yang sesuai (jangan semua 500)
- [ ] Akses melebihi hak mengembalikan 404
- [ ] Nombor 500 dapat dicari dalam log
- [ ] Tiada kata laluan, token atau kunci peribadi dalam log
