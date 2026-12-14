<h1>nomen-2026 (tema bawaan)</h1>

Latar langit berbintang + halaman autentikasi bergaya kartu. Ini tema bawaan; situs yang baru dipasang langsung mendapat ini.

## Daftar isi

```
nomen-2026/
├── skin.json
├── layouts/
│   ├── default.php        普通页面：页头导航、星野背景、页脚、移动端抽屉
│   ├── app.php            应用区：只出挂载点 + Vite 入口
│   └── admin-app.php      后台：同上，换 admin 入口
├── partials/footer.php
├── templates/landing.php  落地页模板（覆盖核心同名模板）
└── i18n/
```

## Fitur

- **Latar langit berbintang**: `require Skins::template('_site_sky')` menyertakan fragmen inti dan meletakkannya di lapisan dasar halaman. Kalau tidak ingin, timpa `_site_sky` dengan file kosong — ini juga contoh bahwa "tema dapat menimpa fragmen bersama".
- **Terang/gelap**: `data-theme` dipasang pada tag `<html>`, dengan dua set variabel di `style.css`. Skrip inline di layar pertama mencegah kedip.
- **Halaman autentikasi bergaya kartu**: masuk / daftar / verifikasi dua langkah semuanya kartu di tengah; gayanya dari CSS inti, tema hanya mengurus tata letak.
- **Laci seluler**: fragmen `_mobile_menu`, dengan lencana notifikasi setelah masuk.

## Yang dilihat pengguna

- Beranda: judul + subjudul + dua tombol + blok konten (blok berasal dari hook `homepage.sections`).
- Kepala halaman: logo, navigasi (`Nav::items()`), pemilih bahasa (saat pergantian diizinkan), sakelar tema, ikon notifikasi.
- Kaki halaman: baris hak cipta (mendukung `[teks](tautan)`), tautan kebijakan, `Powered by Nomen`.

## Saran penyesuaian

| Ingin diubah | Di mana |
| --- | --- |
| Warna | Timpa variabel CSS di dua tempat `:root` dan `[data-theme="light"]` |
| Teks / tombol beranda | Admin "Beranda", tak perlu menyentuh tema |
| Menghapus langit berbintang | Timpa template `_site_sky` |
| Kaki halaman | Salin `config/footer.example.php` menjadi `config/footer.php` |
| Item navigasi kepala halaman | Hook `nav.items`, jangan ubah tata letak |

## Jebakan

- **Jangan tertukar antara `landing.php` dan `home.php`**: yang pertama template laman pendarat milik tema ini, yang kedua beranda bawaan inti. Saat admin mengalihkan beranda ke "mode bawaan", yang dipakai adalah `home.php`.
- **Jangan tambahkan header PHP ke `app.php` / `admin-app.php`**: komponen Vue menggambar navigasinya sendiri; kalau ditambah, akan bertumpuk dua lapis.
- **Selesai mengubah CSS ingat ganti `?v=`**: nomor versi `style.css` ditulis tetap di tata letak; kalau file diubah tanpa mengubah versi, browser dan CDN masih menyajikan yang lama.

## Kode sumber

[https://github.com/NomenID/skin-nomen-2026](https://github.com/NomenID/skin-nomen-2026)（Apache-2.0）
