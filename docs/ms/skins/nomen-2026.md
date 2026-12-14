<h1>nomen-2026 (tema lalai)</h1>

Latar langit berbintang + halaman pengesahan gaya kad. Ini tema lalai; tapak yang baru dipasang terus mendapat ini.

## Kandungan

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

## Ciri-ciri

- **Latar langit berbintang**: `require Skins::template('_site_sky')` menyertakan fragmen teras dan meletakkannya pada lapisan dasar halaman. Jika tidak mahu, gantikan `_site_sky` dengan fail kosong — ini juga contoh bahawa "tema boleh menggantikan fragmen kongsi".
- **Cerah/gelap**: `data-theme` dipasang pada teg `<html>`, dengan dua set pemboleh ubah dalam `style.css`. Skrip sebaris pada skrin pertama menghalang kelipan.
- **Halaman pengesahan gaya kad**: log masuk / daftar / pengesahan dua langkah semuanya kad di tengah; gaya datang daripada CSS teras dan tema hanya menguruskan susun atur.
- **Laci mudah alih**: fragmen `_mobile_menu`, dengan lencana pemberitahuan selepas log masuk.

## Apa yang dilihat pengguna

- Laman utama: tajuk + subtajuk + dua butang + blok kandungan (blok datang daripada cangkuk `homepage.sections`).
- Kepala: logo, navigasi (`Nav::items()`), pemilih bahasa (apabila pertukaran dibenarkan), suis tema, ikon pemberitahuan.
- Kaki: baris hak cipta (menyokong `[teks](pautan)`), pautan dasar, `Powered by Nomen`.

## Cadangan penyesuaian

| Ingin ubah | Di mana |
| --- | --- |
| Warna | Gantikan pemboleh ubah CSS di dua tempat: `:root` dan `[data-theme="light"]` |
| Teks / butang laman utama | Admin "Laman utama", tidak perlu sentuh tema |
| Buang langit berbintang | Gantikan templat `_site_sky` |
| Kaki | Salin `config/footer.example.php` menjadi `config/footer.php` |
| Item navigasi kepala | Cangkuk `nav.items`, jangan ubah susun atur |

## Perangkap

- **Jangan keliru antara `landing.php` dan `home.php`**: yang pertama templat pendaratan milik tema ini, yang kedua halaman utama lalai teras. Apabila admin menukar halaman utama ke "mod lalai", yang digunakan ialah `home.php`.
- **Jangan tambah kepala PHP pada `app.php` / `admin-app.php`**: komponen Vue melukis navigasi sendiri; jika ditambah, akan bertindih dua lapis.
- **Selepas mengubah CSS, ingat tukar `?v=`**: nombor versi `style.css` ditulis tetap dalam susun atur; jika fail diubah tanpa menukar versi, pelayar dan CDN masih menghidangkan yang lama.

## Kod sumber

[https://github.com/NomenID/skin-nomen-2026](https://github.com/NomenID/skin-nomen-2026)（Apache-2.0）
