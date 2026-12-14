<h1>Skin resmi</h1>

Semuanya repositori independen berlisensi Apache-2.0. `nomen-2026` disertakan dalam paket; `nomen-ssr` berubah menjadi instalasi manual sejak 2026-11-25:

| Skin | Peran | Instalasi |
| --- | --- | --- |
| [nomen-2026](nomen-2026.nomen) | Skin bawaan: latar langit berbintang, halaman autentikasi bergaya kartu | Disertakan dalam paket |
| [nomen-ssr](nomen-ssr.nomen) | Ringan: tanpa langit berbintang, output PHP murni, membaca dengan kolom sempit | Instalasi manual |

Memasang `nomen-ssr`: clone ke `skins/nomen-ssr/`, lalu tambahkan `nomen-ssr` ke `enabled` di `config/skins.php`.

## Mengaktifkan dan beralih

`config/skins.php`:

```php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026'],
];
```

- `default`: skin yang dilihat pengunjung yang belum masuk; variabel lingkungan `DEFAULT_SKIN` lebih diutamakan.
- `enabled`: skin yang bisa dipilih pengguna di halaman pengaturan. Tidak menulis seluruh kunci berarti tanpa batasan.
- Saat `default` menunjuk ke skin yang tidak ada, otomatis beralih ke skin pertama yang tersedia dalam daftar.

Pilihan pengguna lebih diutamakan daripada bawaan situs: pengaturan akun → cookie `nomen_skin` → bawaan situs. Jadi mengubah skin bawaan **tidak memengaruhi pengguna yang sudah ada**.

## Struktur bersama

```
layouts/default.php     普通页面
layouts/app.php         登录后的应用区（Vue 外壳）
layouts/admin-app.php   后台（Vue 外壳）
partials/footer.php     页脚
i18n/                   皮肤特有词条
```

Semua gaya memakai ulang `public/css/style.css` milik inti; skin itu sendiri tidak membawa file CSS — mengubah warna lewat variabel CSS, bukan dengan menimpa stylesheet.

## Membuat skin sendiri

Lihat [Menulis skin](../skin-dev/index.nomen) dan repositori kerangka [NomenID/skin-skeleton](https://github.com/NomenID/skin-skeleton).
