<h1>nomen-ssr (skin ringan)</h1>

Tanpa langit berbintang, tanpa tumpukan kartu — teks lebih diutamakan, dibaca dalam kolom sempit. Beranda dan dokumentasi sama-sama dihasilkan langsung oleh PHP.

> **Sejak 2026-11-25 skin ini tidak lagi disertakan dalam paket rilis.** Pasang secara manual jika diperlukan: `git clone https://github.com/NomenID/skin-nomen-ssr.git skins/nomen-ssr`, lalu tambahkan `nomen-ssr` ke `enabled` di `config/skins.php`. Jika situs diupgrade dari paket lama, upgrade akan menghapus salinan lama yang ada di paket; jika masih ingin menggunakannya, pasang dulu, lalu tambahkan `skins/nomen-ssr` ke `protect` di `config/autoupdate.php`.

## Struktur

```
nomen-ssr/
├── skin.json
├── layouts/
│   ├── default.php        普通页面：极简页头、窄栏正文、朴素页脚
│   ├── app.php            应用区（仍然要 Vue 外壳）
│   └── admin-app.php      后台
├── partials/footer.php
├── templates/home.php     覆盖核心首页，改成文字优先的版式
└── i18n/
```

## Fitur

- **`templates/home.php`** menimpa beranda bawaan inti: judul, satu paragraf deskripsi, dan beberapa tautan — tanpa kartu kemampuan atau grup tombol.
- **Tanpa langit berbintang**: tidak `require` `_site_sky`, jadi latar halaman cukup `--color-bg`.
- **Kolom sempit**: `max-width` dipersempit dan jarak antar baris dilonggarkan, cocok untuk teks panjang.
- **Masih memakai CSS inti**: tidak menulis stylesheet terpisah; berpindah ke skin ini hanya mengubah tata letak dan tampilan beranda.

## Kapan memilihnya

- Situs terutama untuk menulis dokumentasi (bersama plugin Pages) dan pengunjung datang untuk membaca.
- Server lemah dan ingin memuat lebih sedikit (tata letaknya tanpa hiasan berlebih).
- Tidak suka tampilan langit berbintang yang gelap.

## Perbedaan dari skin bawaan

|  | nomen-2026 | nomen-ssr |
| --- | --- | --- |
| Latar langit berbintang | Ada | Tidak |
| Beranda | Beranda bawaan inti (judul + tombol + bagian) | Ditimpa dengan tata letak yang mengutamakan teks |
| Halaman autentikasi | Kartu di tengah | Gaya inti yang sama, kolom sempit |
| Footer | Hak cipta + tautan + Powered by | Tiga hal yang sama, lebih polos |
| Artefak front-end | Perlu | **Perlu** (area aplikasi dan admin adalah Vue; bagian itu tidak bisa dihilangkan) |

**Ini bukan skin «tanpa JS»**: `/dashboard`, `/settings`, dan `/admin` tetap aplikasi satu halaman Vue. Yang dihemat adalah hiasan layar pertama, bukan kerangka front-end.

## Jebakan

- **Menimpa `home.php`**: saat pemilik situs mengganti beranda menjadi «Halaman Pages» atau «Template kustom» dari area admin, penimpaan ini tidak lagi berlaku.
- **Kolom sempit + tabel lebar**: tabel besar di dokumentasi meluber secara horizontal; gaya Pages sudah menangani ini, tetapi perhatikan `overflow-x: auto` saat menulis template sendiri.
- **Jangan hapus `app.php`**: ada yang mengira «skin SSR tidak butuh Vue» lalu menghapusnya, akibatnya `/dashboard` langsung 500.

## Sumber

[https://github.com/NomenID/skin-nomen-ssr](https://github.com/NomenID/skin-nomen-ssr) (Apache-2.0)
