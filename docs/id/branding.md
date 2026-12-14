<h1>Merek dan tampilan</h1>

Nama situs, ikon, hak cipta, tautan hukum, footer, dan halaman utama semuanya berasal dari dua tempat: nilai bawaan di `config/brand.php` dan nilai aktual di "Pengaturan" admin. **Jangan hard-code ini di tata letak dan templat** — kalau tidak, mengganti nama situs berarti mengubah banyak file.

## Semua kunci brand.php

| Kunci | Variabel lingkungan | Deskripsi |
| --- | --- | --- |
| `name` | `BRAND_NAME` | nama situs; dipakai untuk judul, tajuk, footer, dan prefiks subjek email |
| `base_url` | `APP_URL` | alamat absolut (`https://example.com`, tanpa garis miring di akhir) |
| `support_email` | `SUPPORT_EMAIL` | email dukungan publik, ditampilkan di halaman |
| `admin_notify_email` | `ADMIN_NOTIFY_EMAIL` | penerima notifikasi tiket admin, terpisah dari yang di atas |
| `session_name` | `SESSION_NAME` | nama cookie sesi |
| `logo` | `BRAND_LOGO` | logo situs; dipakai di tajuk / favicon / footer; kosong berarti memakai ikon bawaan paket |
| `copyright` | `BRAND_COPYRIGHT` | baris hak cipta di footer; kosong berarti tidak ditampilkan |
| `privacy_url` / `terms_url` / `developer_guidelines_url` | variabel lingkungan masing-masing | halaman kebijakan; kosong berarti tidak ditampilkan |
| `policies` | — | maksimal tiga kebijakan; `role` bernilai `privacy` / `terms` / `other` |
| `additional_terms` | — | syarat tambahan, tanpa batas jumlah, ditampilkan sebagai grup tersendiri |
| `legal_links` | — | daftar tautan pernyataan hukum di halaman autentikasi |
| `support_name` | `BRAND_SUPPORT_NAME` | nama tim dukungan; kosong berarti menulis "tim dukungan" |
| `footer_links` | — | larik tautan footer |
| `powered_by` | — | `Powered by Nomen` di footer; `false` mematikannya |

## Baris hak cipta bisa membawa tautan

```php
'copyright' => '© 2026 [虚舟实验室](https://www.caellab.com)',
```

`[teks](tautan)` akan dirender menjadi `<a>`; sisanya di-escape. Hanya satu sintaks ini yang didukung — jangan menyelipkan HTML.

## Perbedaan tiga jenis tautan hukum

| Kunci | Muncul di mana | Jumlah |
| --- | --- | --- |
| `policies` | kotak centang di halaman pendaftaran, footer | maksimal 3, `role` menentukan kegunaan |
| `additional_terms` | grup tersendiri | tanpa batas |
| `legal_links` | bagian bawah halaman masuk / halaman kunci sementara | tanpa batas; kosong berarti jatuh ke ketiga `privacy_url` |

Saat `label` sebuah entri `policies` kosong, `privacy` / `terms` memakai kunci kamus (yang diterjemahkan), sedangkan `other` harus menulis label sendiri.

```php
'policies' => [
    ['role' => 'privacy', 'url' => 'https://example.com/privacy'],
    ['role' => 'terms',   'url' => 'https://example.com/terms'],
    ['role' => 'other',   'label' => 'Community rules', 'url' => 'https://example.com/rules'],
],
```

**Yang diubah di admin yang berlaku**; `brand.php` hanya menyimpan nilai bawaan.

## Logo

Dua cara:

1. Unggah di "Pengaturan" admin (135×135, batas 2MB, masuk ke `public/assets/develops/`).
1. Beri alamat langsung: `BRAND_LOGO=/assets/brand/icon.svg`.

Saat server kekurangan GD atau direktori tidak dapat ditulis, unggahan otomatis turun menjadi "isi tautan". **favicon juga memakai file yang sama**, jadi sebaiknya berupa SVG atau PNG persegi.

## Tiga mode halaman utama

Pilih di "Halaman utama" admin:

| Mode | Hasil render | Kapan dipakai |
| --- | --- | --- |
| Bawaan | `templates/home.php` | kebanyakan situs |
| Halaman Pages tertentu | `templates/home-page.php` | saat halaman utama adalah sebuah dokumen |
| Templat kustom | `templates/home-custom.php` + `config/home-*.php` | saat tata letak sepenuhnya kustom |

Contoh templat kustom (`config/home-example.php`):

```php
<?php
return [
    'title'    => 'Example',
    'subtitle' => '一段话说明这是干什么的',
    'sections' => [
        '<section class="hero">...</section>',
    ],
];
```

Dalam larik yang dikembalikan file templat, `sections` adalah larik fragmen HTML. **HTML di sini tidak di-escape**, jadi hanya tulis string yang Anda kendalikan.

## Judul / subjudul / tombol halaman utama

Hal-hal ini pada halaman utama bawaan dibaca dari admin; saat kosong jatuh ke nilai bawaan kamus:

| Setelan | Saat kosong |
| --- | --- |
| Judul | nama situs |
| Subjudul | "Galaksi akun bebas" (diterjemahkan per bahasa) |
| Tombol utama | "Unduh", mengarah ke `/w/download` |
| Tombol kedua | "Demo", mengarah ke `/login` |

Baris tautan di bawah (dokumen / info versi / GitHub) bisa disembunyikan satu per satu, dan tautan kustom juga bisa ditambahkan.

## Footer

Semuanya lewat `Footer::render()`: ia mencari `config/footer.php` dulu, dan jatuh ke `partials/footer.php` skin saat ini jika tidak ada.

```bash
cp config/footer.example.php config/footer.php
```

Fragmen bisa memakai `$brand` / `$links` / `$layout`. Plugin menambahkan tautan dengan `footer.links` dan mengubah HTML akhir dengan `footer.html`.

`config/footer.php` **tidak masuk git** (berisi hal-hal khusus situs) dan tidak ditimpa saat peningkatan.

## Tempat lain yang memakai merek

Nilai `Brand` juga dipakai oleh:

- prefiks subjek email (`EmailTemplate::subjectPrefix()`)
- issuer TOTP (nama yang ditampilkan di aplikasi autentikator)
- nama RP WebAuthn (nama di jendela biometrik)
- prefiks judul notifikasi di dalam situs

Setelah nama situs diubah, semua ini ikut berubah; tidak perlu mengubah satu per satu.

## Jebakan

- **`base_url` dengan garis miring di akhir**: tautan yang dirangkai menjadi `//login`, dan panggilan balik OAuth ikut tidak cocok.
- **Nama situs diubah di admin tapi email masih nama lama**: prefiks email membaca konfigurasi merek yang sama — periksa `app.name` di `installed.php`.
- **HTML di baris hak cipta**: hanya `[teks](tautan)` yang didukung; hal seperti `<br>` akan tampil apa adanya sebagai teks.
- **Setelah `powered_by` dimatikan**: footer tidak lagi punya pintu ke halaman versi, jadi HTML murni tidak punya tautan ke `/special/version`.

## Daftar periksa

- [ ] Nama situs, `base_url`, dan email dukungan semuanya terisi
- [ ] Logo berbentuk persegi dan favicon tampil normal
- [ ] Semua tautan hukum membuka halaman asli
- [ ] Ketiga mode halaman utama masing-masing pernah dicoba
- [ ] Baris hak cipta dan tautan footer benar
- [ ] Dibuka di ponsel
