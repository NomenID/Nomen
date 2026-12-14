<h1>Jenama dan penampilan</h1>

Nama laman, ikon, hak cipta, pautan undang-undang, pengaki, dan halaman utama semuanya datang dari dua tempat: nilai lalai dalam `config/brand.php` dan nilai sebenar dalam "Tetapan" pentadbir. **Jangan tulis kekal perkara ini dalam susun atur dan templat** — jika tidak, menukar nama laman bermakna mengedit banyak fail.

## Semua kunci brand.php

| Kunci | Pemboleh ubah persekitaran | Keterangan |
| --- | --- | --- |
| `name` | `BRAND_NAME` | nama laman; digunakan untuk tajuk, pengepala, pengaki, dan awalan subjek e-mel |
| `base_url` | `APP_URL` | alamat mutlak (`https://example.com`, tanpa garis condong di hujung) |
| `support_email` | `SUPPORT_EMAIL` | e-mel sokongan awam, dipaparkan pada halaman |
| `admin_notify_email` | `ADMIN_NOTIFY_EMAIL` | penerima notifikasi tiket pentadbir, berasingan daripada yang di atas |
| `session_name` | `SESSION_NAME` | nama kuki sesi |
| `logo` | `BRAND_LOGO` | logo laman; digunakan oleh pengepala / favicon / pengaki; kosong bermaksud guna ikon dalam pakej |
| `copyright` | `BRAND_COPYRIGHT` | baris hak cipta pengaki; kosong bermaksud tidak dipaparkan |
| `privacy_url` / `terms_url` / `developer_guidelines_url` | pemboleh ubah persekitaran masing-masing | halaman dasar; kosong bermaksud tidak dipaparkan |
| `policies` | — | paling banyak tiga dasar; `role` mengambil nilai `privacy` / `terms` / `other` |
| `additional_terms` | — | syarat tambahan, tanpa had bilangan, dipaparkan sebagai kumpulan berasingan |
| `legal_links` | — | senarai pautan penyata undang-undang pada halaman pengesahan |
| `support_name` | `BRAND_SUPPORT_NAME` | nama pasukan sokongan; kosong bermaksud menulis "pasukan sokongan" |
| `footer_links` | — | tatasusunan pautan pengaki |
| `powered_by` | — | `Powered by Nomen` dalam pengaki; `false` mematikannya |

## Baris hak cipta boleh membawa pautan

```php
'copyright' => '© 2026 [虚舟实验室](https://www.caellab.com)',
```

`[teks](pautan)` akan dirender menjadi `<a>`; selebihnya di-escape. Hanya sintaks ini satu-satunya yang disokong — jangan masukkan HTML.

## Perbezaan tiga jenis pautan undang-undang

| Kunci | Muncul di mana | Bilangan |
| --- | --- | --- |
| `policies` | kotak semak halaman pendaftaran, pengaki | paling banyak 3, `role` menentukan kegunaan |
| `additional_terms` | kumpulan berasingan | tanpa had |
| `legal_links` | bahagian bawah halaman log masuk / halaman kunci sementara | tanpa had; kosong bermaksud jatuh balik kepada tiga pautan `privacy_url` |

Apabila `label` sesuatu entri `policies` kosong, `privacy` / `terms` menggunakan kunci kamus (yang akan diterjemahkan), manakala `other` mesti menulis label sendiri.

```php
'policies' => [
    ['role' => 'privacy', 'url' => 'https://example.com/privacy'],
    ['role' => 'terms',   'url' => 'https://example.com/terms'],
    ['role' => 'other',   'label' => 'Community rules', 'url' => 'https://example.com/rules'],
],
```

**Apa yang diubah dalam pentadbir itulah yang terpakai**; `brand.php` hanyalah nilai lalai.

## Logo

Dua cara:

1. Muat naik dalam "Tetapan" pentadbir (135×135, had 2MB, jatuh ke `public/assets/develops/`).
1. Berikan alamat terus: `BRAND_LOGO=/assets/brand/icon.svg`.

Apabila pelayan kekurangan GD atau direktori tidak boleh ditulis, muat naik akan turun taraf secara automatik kepada "isi pautan". **favicon juga menggunakan fail yang sama ini**, jadi sebaiknya ia ialah SVG atau PNG berbentuk segi empat sama.

## Tiga mod halaman utama

Pilih dalam "Halaman utama" pentadbir:

| Mod | Hasil render | Bila digunakan |
| --- | --- | --- |
| Lalai | `templates/home.php` | kebanyakan laman |
| Halaman Pages tertentu | `templates/home-page.php` | apabila halaman utama ialah satu dokumen |
| Templat tersuai | `templates/home-custom.php` + `config/home-*.php` | apabila perlu susun atur tersuai sepenuhnya |

Contoh templat tersuai (`config/home-example.php`):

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

Dalam tatasusunan yang dipulangkan fail templat, `sections` ialah tatasusunan serpihan HTML. **HTML di sini tidak di-escape**, jadi tulis hanya rentetan yang anda kawal.

## Tajuk / subtajuk / butang halaman utama

Perkara-perkara ini pada halaman utama lalai dibaca daripada pentadbir; apabila kosong ia jatuh balik kepada nilai lalai kamus:

| Tetapan | Apabila kosong |
| --- | --- |
| Tajuk | nama laman |
| Subtajuk | "Galaksi akaun bebas" (diterjemahkan mengikut bahasa) |
| Butang utama | "Muat turun", menunjuk ke `/w/download` |
| Butang kedua | "Demo", menunjuk ke `/login` |

Baris pautan di bawah (dokumen / maklumat versi / GitHub) boleh disembunyikan satu demi satu, dan pautan tersuai juga boleh ditambah.

## Pengaki

Semuanya melalui `Footer::render()`: ia mencari `config/footer.php` dahulu, dan jika tiada, jatuh balik kepada `partials/footer.php` kulit semasa.

```bash
cp config/footer.example.php config/footer.php
```

Serpihan boleh menggunakan `$brand` / `$links` / `$layout`. Palam menambah pautan dengan `footer.links` dan mengubah HTML akhir dengan `footer.html`.

`config/footer.php` **tidak masuk git** (mengandungi perkara khusus laman) dan tidak akan ditimpa semasa naik taraf.

## Tempat lain yang menggunakan jenama

Nilai `Brand` juga digunakan oleh:

- awalan subjek e-mel (`EmailTemplate::subjectPrefix()`)
- issuer TOTP (nama yang dipaparkan dalam apl pengesah)
- nama RP WebAuthn (nama dalam dialog biometrik)
- awalan tajuk notifikasi dalam laman

Selepas nama laman ditukar, semuanya ini turut berubah; tidak perlu mengedit satu demi satu.

## Perangkap

- **`base_url` dengan garis condong di hujung**: pautan yang dirangkai menjadi `//login`, dan panggil balik OAuth juga tidak sepadan.
- **Nama laman ditukar dalam pentadbir tetapi e-mel masih nama lama**: awalan e-mel membaca konfigurasi jenama yang sama — periksa `app.name` dalam `installed.php`.
- **HTML dalam baris hak cipta**: hanya `[teks](pautan)` disokong; perkara seperti `<br>` akan dipaparkan sebagai teks seadanya.
- **Selepas `powered_by` dimatikan**: pengaki tidak lagi mempunyai pintu masuk halaman versi, jadi HTML tulen tiada pautan ke `/special/version`.

## Senarai semak

- [ ] Nama laman, `base_url`, dan e-mel sokongan semuanya diisi
- [ ] Logo berbentuk segi empat sama dan favicon dipaparkan dengan normal
- [ ] Semua pautan undang-undang membuka halaman sebenar
- [ ] Ketiga-tiga mod halaman utama masing-masing pernah dicuba sekali
- [ ] Baris hak cipta dan pautan pengaki betul
- [ ] Dibuka pada telefon
