<h1>nomen-ssr (kulit ringan)</h1>

Tiada langit berbintang, tiada timbunan kad — teks diutamakan, bacaan dalam lajur sempit. Halaman utama dan dokumentasi kedua-duanya dihasilkan terus oleh PHP.

> **Mulai 2026-11-25 ia tidak lagi diedarkan bersama pakej keluaran.** Pasang secara manual jika perlu: `git clone https://github.com/NomenID/skin-nomen-ssr.git skins/nomen-ssr`, kemudian tambah `nomen-ssr` ke `enabled` dalam `config/skins.php`. Jika laman dinaik taraf daripada pakej lama, naik taraf akan memadam salinan lama yang disertakan dalam pakej; jika masih mahu menggunakannya, pasang dahulu dan tambah `skins/nomen-ssr` ke `protect` dalam `config/autoupdate.php`.

## Direktori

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

## Ciri

- **`templates/home.php`** mengatasi halaman utama lalai teras: tajuk, satu perenggan penerangan dan beberapa pautan — tiada kad keupayaan atau kumpulan butang.
- **Tiada langit berbintang**: tidak `require` `_site_sky`, jadi latar halaman sekadar `--color-bg`.
- **Lajur sempit**: `max-width` disempitkan dan jarak baris dilonggarkan, sesuai untuk teks panjang.
- **Masih menggunakan CSS teras**: tidak menulis helaian gaya berasingan; bertukar kepadanya hanya mengubah susun atur dan rupa halaman utama.

## Bila memilihnya

- Laman terutamanya untuk menulis dokumentasi (bersama pemalam Pages) dan pelawat datang untuk membaca.
- Pelayan lemah dan anda mahu memuatkan kurang (susun aturnya tiada hiasan berlebihan).
- Anda tidak menyukai rupa langit berbintang yang gelap.

## Perbezaan daripada kulit lalai

|  | nomen-2026 | nomen-ssr |
| --- | --- | --- |
| Latar langit berbintang | Ada | Tiada |
| Halaman utama | Halaman utama lalai teras (tajuk + butang + bahagian) | Diganti dengan susun atur yang mengutamakan teks |
| Halaman pengesahan | Kad di tengah | Gaya teras yang sama, lajur sempit |
| Pengaki | Hak cipta + pautan + Powered by | Tiga perkara yang sama, lebih ringkas |
| Artefak front-end | Perlu | **Perlu** (kawasan aplikasi dan admin ialah Vue; bahagian itu tidak boleh dijimatkan) |

**Ini bukan kulit «tanpa JS»**: `/dashboard`, `/settings` dan `/admin` masih aplikasi satu halaman Vue. Yang dijimatkan ialah hiasan skrin pertama, bukan rangka kerja front-end.

## Perangkap

- **Mengatasi `home.php`**: apabila pemilik laman menukar halaman utama kepada «Halaman Pages» atau «Templat tersuai» dari kawasan admin, pengatas ini tidak lagi berkuat kuasa.
- **Lajur sempit + jadual lebar**: jadual besar dalam dokumentasi melimpah secara mendatar; gaya Pages sudah mengendalikannya, tetapi perhatikan `overflow-x: auto` apabila menulis templat sendiri.
- **Jangan padam `app.php`**: seseorang menyangka «kulit SSR tidak perlu Vue» lalu memadamnya, dan `/dashboard` terus memberi 500.

## Sumber

[https://github.com/NomenID/skin-nomen-ssr](https://github.com/NomenID/skin-nomen-ssr) (Apache-2.0)
