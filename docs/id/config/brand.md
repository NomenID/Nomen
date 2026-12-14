# config/brand.php

> Halaman ini dibuat oleh `code-scripts/docgen.php`; setelah mengubah kode, cukup buat ulang — perubahan manual akan tertimpa.
>
> Sumber: `config/brand.php`

Nilai cadangan terkait merek: nama situs, alamat, email dukungan, ikon, hak cipta footer, tautan hukum. Wizard pemasang dan "Pengaturan" panel admin menulis ke `installed.php` dan database; literal di sini hanyalah nilai awal. Yang diubah di panel admin tidak menimpa nilai di sini.

Total 18 item.

## Item konfigurasi

| Kunci | Variabel lingkungan | Default | Deskripsi |
|---|---|---|---|
| `name` | `BRAND_NAME` | Nomen | — |
| `base_url` | `APP_URL` | / | — |
| `support_email` | `SUPPORT_EMAIL` | '' | — |
| `admin_notify_email` | `ADMIN_NOTIFY_EMAIL` | '' | — |
| `session_name` | `SESSION_NAME` | NOMEN_SESSION | — |
| `logo` | `BRAND_LOGO` | /assets/brand/nomen-icon.svg | Ikon situs: dipakai di header, favicon, dan footer. Kosong = ikon Nomen bawaan. |
| `og_image` | `BRAND_OG_IMAGE` | /assets/brand/nomen-og.png | Gambar pratinjau sosial (og:image). Banyak platform menolak SVG, jadi ini terpisah dari ikon situs. Default: sampul bawaan 1200x630; atur gambar sendiri, atau biarkan kosong untuk menghilangkan og:image. |
| `loading_logo` | — | false | Gunakan ikon situs sebagai penanda pemuatan pada render pertama. Default false: selalu gunakan tanda Nomen bawaan, sehingga animasi pemuatan tetap dikenali setelah ikon situs diganti. |
| `copyright` | `BRAND_COPYRIGHT` | '' | Baris hak cipta footer, diisi oleh pemilik situs. Kosong = disembunyikan. Tautan memakai [text](https://example.com). |
| `privacy_url` | `BRAND_PRIVACY_URL` | '' | Halaman kebijakan publik dan pedoman pengembang; nilai kosong menyembunyikan tautan terkait. |
| `terms_url` | `BRAND_TERMS_URL` | '' | — |
| `developer_guidelines_url` | `BRAND_DEVELOPER_GUIDELINES_URL` | '' | — |
| `policies` | — | array kosong | Kebijakan situs, maksimal tiga. role adalah privacy / terms / other dan menentukan bagaimana item dipakai di kotak centang pendaftaran dan tautan kebijakan; label boleh kosong untuk privacy / terms (kunci kamus dipakai) tetapi wajib untuk other; url kosong menyembunyikan item. Begitu halaman pengaturan admin dipakai, database yang menang; ini adalah nilai default. |
| `additional_terms` | — | array kosong | Ketentuan tambahan: berapa pun jumlah item, ditampilkan sebagai grup terpisah tanpa memakai tiga slot kebijakan. Setiap item: ['label' => ..., 'url' => ...] |
| `legal_links` | — | array kosong | Tautan hukum di halaman autentikasi (masuk / kunci sementara), masing-masing ['label' => ..., 'url' => ...]. Label ditampilkan sebagaimana tertulis; kunci kamus seperti 'Privacy Policy' diterjemahkan. Kosong = kembali ke privacy_url / terms_url / developer_guidelines_url dalam urutan itu. |
| `support_name` | `BRAND_SUPPORT_NAME` | '' | Nama tim dukungan yang dipakai di halaman masuk dan pemulihan; kosong = "Support team". |
| `footer_links` | — | array kosong | Tautan footer, tambahkan sesuai kebutuhan: ['label' => 'Privacy', 'url' => '/privacy'] Saat plugin Pages aktif, Brand::footerLinks() juga menambahkan entri dokumentasi. |
| `powered_by` | — | true | Atribusi footer. Opsional: menonaktifkannya tidak memengaruhi lisensi apa pun (NOTICE hanya informatif). Saat aktif, ia menautkan ke /special/version; tanpa JS, href menunjuk langsung ke halaman versi. |
