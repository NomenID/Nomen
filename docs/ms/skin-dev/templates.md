<h1>Penggantian Templat</h1>

Cara kulit mengubah rupa ialah **meletakkan fail dengan nama yang sama**. Apabila teras merender `login`, ia mencari direktori kulit dahulu; jika dijumpai, fail anda digunakan; jika tidak, fail teras digunakan.

## Susunan carian

`Response::view('login', $data)`:

1. `skins/<skin>/templates/login.php` milik kulit semasa
1. `skins/<default>/templates/login.php` milik kulit lalai
1. `templates/login.php` milik teras

Templat plugin (`@<slug>/<name>`) mempunyai satu lapisan lagi:

1. Kulit semasa `skins/<skin>/templates/@example/list.php`
1. Kulit lalai `skins/<default>/templates/@example/list.php`
1. Plugin sendiri `plugins/example/templates/list.php`

Jadi **templat plugin juga boleh diseragamkan penampilannya oleh kulit** — inilah kunci yang membolehkan plugin dan kulit diselenggara secara berasingan.

## Apa yang perlu diganti

| Yang ingin diubah | Penggantian | Keterangan |
| --- | --- | --- |
| Susun atur halaman log masuk | `templates/login.php` | Nama medan borang dan `action` tidak boleh diubah; jika diubah, log masuk akan rosak |
| Halaman pendaftaran | `templates/register.php` | Sama seperti di atas |
| Halaman utama | `templates/home.php` | Jika hanya susun atur, lebih mudah menukar tajuk dan butang di "Halaman Utama" dalam bahagian belakang |
| Kulit halaman khas | `templates/special.php` | Halaman versi dan halaman lesen kedua-duanya menggunakannya |
| Empat halaman pemulihan akaun | `templates/recovery*.php` | Keempat-empatnya satu kumpulan; ubah satu, ubah semuanya |

Untuk melihat pemboleh ubah yang boleh digunakan setiap templat, rujuk [Rujukan Templat](../templates/index.nomen) — dokumen itu dijana daripada semua titik panggilan `Response::view()`, lebih boleh dipercayai daripada senarai tulisan tangan.

## Pemboleh ubah diberikan oleh pemanggil

Pemboleh ubah dalam templat datang daripada tatasusunan dalam `Response::view('login', [...])`; kulit tidak boleh menuntut satu lagi tanpa sebab. Untuk menambah pemboleh ubah pada templat, hanya kod teras yang boleh diubah — jadi **apabila menggantikan templat, gunakan pemboleh ubah asal seperti sedia ada**, jangan tambah sendiri.

Satu contoh sebenar (pemboleh ubah `templates/login.php`):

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

Apabila mengubah rupa, kekalkan semua pemboleh ubah ini; hanya sentuh struktur HTML dan class.

## Kulit halaman dan hierarki kandungan

Susun atur (`layouts/`) bertanggungjawab untuk kulit, manakala templat (`templates/`) untuk kandungan. Kedua-duanya dipisahkan:

- Hanya menukar pengepala/kaki halaman → sentuh susun atur
- Hanya menukar bahagian dalam sesebuah halaman → sentuh templat
- Menukar warna → sentuh pemboleh ubah CSS (lihat [Aset Statik](assets.nomen))

Menyalin semua HTML halaman ke dalam templat dan meninggalkan susun atur dengan hanya `$content` juga boleh berfungsi, tetapi apabila teras mengemas kini susun atur (misalnya menambah meta baharu), anda akan ketinggalan. **Jika anda boleh mengubah hanya susun atur, jangan salin templat.**

## Tiga mod halaman utama

Halaman utama bukan templat tetap; ia bergantung pada cara "Halaman Utama" dikonfigurasikan di bahagian belakang:

| Mod | Render |
| --- | --- |
| Lalai | `templates/home.php` |
| Menentukan halaman Pages | `templates/home-page.php` (kandungan datang daripada kandungan halaman) |
| `config/home-*.php` | `templates/home-custom.php` (kulit; kandungan dipulangkan oleh fail itu) |

Menggantikan `home.php` hanya mempengaruhi mod pertama. Jika pemilik tapak menukar mod, penggantian anda tidak lagi berkuat kuasa — ini adalah tingkah laku yang dijangka, bukan pepijat.

## Serpihan khas kulit

Kulit boleh mempunyai `partials/` sendiri, dan `require` terus dalam susun atur:

```php
<?php require __DIR__ . '/../partials/header-ad.php'; ?>
```

**Serpihan yang tidak bertujuan untuk diganti boleh ditulis begini tanpa masalah**; jika serpihan ini juga ingin membolehkan "kulit semasa" diganti oleh kulit lain (misalnya anda membuat keluarga kulit), letakkannya dalam `templates/` dan ambil dengan `Skins::template()`:

```php
<?php require \Nomen\Src\Skins::template('_site_sky'); ?>
```

Dua serpihan awam teras (`_lang_picker`, `_mobile_menu`) menggunakan cara ini; kulit boleh menggantikannya dan plugin juga boleh menggunakannya semula.

## Jangan ubah fail teras

`templates/` dan `public/css/` adalah milik teras; jika kulit mengubahnya, naik taraf seterusnya akan menimpa perubahan itu. Letakkan semua perubahan dalam direktori kulit:

```
skins/example/
├── layouts/
├── templates/
├── partials/
├── i18n/
└── assets/          由 /skin-assets/example/ 发出
```

## Senarai semak

- [ ] Tiada satu pun pemboleh ubah dalam templat yang diganti hilang
- [ ] `method` / `action` / nama medan / medan CSRF borang semuanya tidak disentuh
- [ ] Ketiga-tiga mod halaman utama masing-masing telah ditukar sekali dan diperiksa
- [ ] Kembali ke kulit lalai, tapak masih berfungsi (menunjukkan penggantian tidak mencemarkan teras)
