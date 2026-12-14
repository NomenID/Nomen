# config/brand.php

> Halaman ini dijana oleh `code-scripts/docgen.php`; selepas mengubah kod, cukup janakan semula — suntingan manual akan diganti.
>
> Sumber: `config/brand.php`

Nilai sandaran berkaitan jenama: nama laman, alamat, e-mel sokongan, ikon, hak cipta pengaki, pautan undang-undang. Wizard pemasang dan "Tetapan" panel pentadbir menulis ke `installed.php` dan pangkalan data; literal di sini hanyalah nilai awal. Perubahan yang dibuat dalam panel pentadbir tidak akan menulis semula ke sini.

18 item kesemuanya.

## Item konfigurasi

| Kunci | Pemboleh ubah persekitaran | Lalai | Penerangan |
|---|---|---|---|
| `name` | `BRAND_NAME` | Nomen | — |
| `base_url` | `APP_URL` | / | — |
| `support_email` | `SUPPORT_EMAIL` | '' | — |
| `admin_notify_email` | `ADMIN_NOTIFY_EMAIL` | '' | — |
| `session_name` | `SESSION_NAME` | NOMEN_SESSION | — |
| `logo` | `BRAND_LOGO` | /assets/brand/nomen-icon.svg | Ikon laman: digunakan dalam pengepala, favicon, dan pengaki. Kosong = ikon Nomen terbundle. |
| `og_image` | `BRAND_OG_IMAGE` | /assets/brand/nomen-og.png | Imej pratonton sosial (og:image). Banyak platform menolak SVG, jadi ini berasingan daripada ikon laman. Lalai: kulit terbundle 1200x630; tetapkan imej sendiri, atau biarkan kosong untuk mengeluarkan og:image. |
| `loading_logo` | — | false | Gunakan ikon laman sebagai tanda pemuatan pada render pertama. Lalai false: sentiasa gunakan tanda Nomen terbundle, supaya animasi pemuatan kekal dikenali selepas ikon laman diganti. |
| `copyright` | `BRAND_COPYRIGHT` | '' | Baris hak cipta pengaki, diisi oleh pemilik laman. Kosong = disembunyikan. Pautan menggunakan [text](https://example.com). |
| `privacy_url` | `BRAND_PRIVACY_URL` | '' | Halaman dasar awam dan garis panduan pembangun; nilai kosong menyembunyikan pautan yang sepadan. |
| `terms_url` | `BRAND_TERMS_URL` | '' | — |
| `developer_guidelines_url` | `BRAND_DEVELOPER_GUIDELINES_URL` | '' | — |
| `policies` | — | array kosong | Dasar laman, sehingga tiga. role ialah privacy / terms / other dan menentukan cara item digunakan dalam kotak semak pendaftaran dan pautan dasar; label boleh kosong untuk privacy / terms (kunci kamus digunakan) tetapi wajib untuk other; url kosong menyembunyikan item. Setelah halaman tetapan pentadbir digunakan, pangkalan data menang; ini ialah nilai lalai. |
| `additional_terms` | — | array kosong | Terma tambahan: sebarang bilangan item, dipaparkan sebagai kumpulan berasingan tanpa menggunakan tiga slot dasar. Setiap item: ['label' => ..., 'url' => ...] |
| `legal_links` | — | array kosong | Pautan undang-undang pada halaman pengesahan (log masuk / kunci sementara), setiap satu ['label' => ..., 'url' => ...]. Label dipaparkan sebagaimana ditulis; kunci kamus seperti 'Privacy Policy' diterjemahkan. Kosong = sandar kepada privacy_url / terms_url / developer_guidelines_url dalam susunan itu. |
| `support_name` | `BRAND_SUPPORT_NAME` | '' | Nama pasukan sokongan yang digunakan pada halaman log masuk dan pemulihan; kosong = "Support team". |
| `footer_links` | — | array kosong | Pautan pengaki, tambah mengikut keperluan: ['label' => 'Privacy', 'url' => '/privacy'] Apabila pemalam Pages diaktifkan, Brand::footerLinks() juga menambah entri dokumentasi. |
| `powered_by` | — | true | Atribusi pengaki. Pilihan: mematikan tidak menjejaskan sebarang lesen (NOTICE hanya makluman). Apabila diaktifkan ia memaut ke /special/version; tanpa JS, href menunjuk terus ke halaman versi. |
