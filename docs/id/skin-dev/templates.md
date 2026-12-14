<h1>Menimpa Template</h1>

Cara skin mengubah tampilan adalah **meletakkan file dengan nama yang sama**. Saat inti merender `login`, ia mencari di direktori skin terlebih dahulu: jika menemukan punyamu, ia memakainya; jika tidak, ia memakai punya inti.

## Urutan pencarian

`Response::view('login', $data)`:

1. di skin saat ini `skins/<skin>/templates/login.php`
1. di skin bawaan `skins/<default>/templates/login.php`
1. di inti `templates/login.php`

Template plugin (`@<slug>/<name>`) punya satu lapisan lagi:

1. skin saat ini `skins/<skin>/templates/@example/list.php`
1. skin bawaan `skins/<default>/templates/@example/list.php`
1. plugin itu sendiri `plugins/example/templates/list.php`

Karena itu skin bisa **menyatukan tampilan template plugin juga** — inilah kunci agar plugin dan skin bisa dipelihara secara terpisah.

## Apa yang ditimpa

| Yang ingin diubah | Penimpaan | Keterangan |
| --- | --- | --- |
| Tata letak halaman masuk | `templates/login.php` | Nama kolom formulir dan `action` tidak boleh diubah; jika diubah, masuk login jadi rusak |
| Halaman pendaftaran | `templates/register.php` | Sama seperti di atas |
| Beranda | `templates/home.php` | Kalau hanya soal tata letak, lebih mudah mengubah judul dan tombol dari "Beranda" di panel admin |
| Kulit halaman khusus | `templates/special.php` | Halaman versi dan halaman lisensi sama-sama memakainya |
| Empat halaman pemulihan akun | `templates/recovery*.php` | Keempatnya satu kelompok; mengubah satu berarti mengubah semuanya |

Variabel apa saja yang tersedia di setiap template, lihat [Referensi template](../templates/index.nomen) — dokumen itu dihasilkan dari semua titik pemanggilan `Response::view()`, jadi lebih andal daripada daftar yang ditulis tangan.

## Variabel diberikan oleh pemanggil

Variabel dalam template berasal dari array `Response::view('login', [...])` itu; skin tidak bisa meminta variabel tambahan dari mana pun. Kalau ingin template punya satu variabel lagi, mau tidak mau kode inti yang diubah — jadi **saat menimpa template, pakailah variabel aslinya apa adanya**, jangan menambah sendiri.

Satu contoh nyata (variabel `templates/login.php`):

```php
/**
 * @var string $error
 * @var bool $success
 * @var string $redirect_to
 * @var bool $requireCaptcha
 * @var array $failedMethods
 * @var array $methods
 */
```

Saat mengubah tata letak, pertahankan semua variabel ini dan ubah hanya struktur HTML dan class-nya.

## Kulit halaman dan hierarki isi

Layout (`layouts/`) mengurus kulit, template (`templates/`) mengurus isi. Dua hal yang terpisah:

- Hanya mengubah header dan footer → ubah layout
- Hanya mengubah bagian dalam satu halaman → ubah template
- Mengubah warna → ubah variabel CSS (lihat [Aset statis](assets.nomen))

Kamu juga bisa menyalin seluruh HTML halaman ke template dan menyisakan `$content` saja di layout, itu tetap jalan; tetapi begitu inti memperbarui layout (misalnya menambah meta baru), kamu tertinggal. **Kalau cukup dengan mengubah layout, jangan salin template-nya.**

## Tiga mode beranda

Beranda bukan satu template tetap; tergantung bagaimana "Beranda" diatur di panel admin:

| Mode | Rendering |
| --- | --- |
| Bawaan | `templates/home.php` |
| Halaman Pages tertentu | `templates/home-page.php` (isi berasal dari konten halaman) |
| `config/home-*.php` | `templates/home-custom.php` (kulit; isi dikembalikan oleh file itu) |

Menimpa `home.php` hanya memengaruhi mode pertama. Kalau pengelola situs mengganti mode, penimpaanmu tidak berlaku lagi — itu perilaku yang diharapkan, bukan bug.

## Parsial milik skin sendiri

Skin boleh punya `partials/` sendiri, dan langsung `require` di layout:

```php
<?php require __DIR__ . '/../partials/header-ad.php'; ?>
```

**Parsial yang tidak berencana ditimpa tidak masalah ditulis begini**; tetapi kalau parsial ini juga ingin bisa digantikan skin lain (misalnya kamu membuat keluarga skin), letakkan di `templates/` dan ambil dengan `Skins::template()`:

```php
<?php require \Nomen\Src\Skins::template('_site_sky'); ?>
```

Dua parsial publik inti (`_lang_picker` dan `_mobile_menu`) persis memakai cara ini; skin bisa menimpanya, plugin juga bisa memakai ulang.

## Jangan ubah file inti

`templates/` dan `public/css/` milik inti; kalau diubah di skin, keduanya akan tertimpa pada pembaruan berikutnya. Semua perubahan taruh di direktori skin:

```
skins/example/
├── layouts/
├── templates/
├── partials/
├── i18n/
└── assets/          由 /skin-assets/example/ 发出
```

## Daftar periksa

- [ ] Tidak ada satu variabel pun yang hilang dari template yang ditimpa
- [ ] `method` / `action` formulir, nama kolom, dan kolom CSRF tidak diubah
- [ ] Ketiga mode beranda masing-masing sudah dicoba sekali
- [ ] Kembali ke skin bawaan, situs tetap normal (artinya penimpaan tidak mengotori inti)
