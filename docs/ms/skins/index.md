<h1>Skin rasmi</h1>

Semuanya repositori bebas berlesen Apache-2.0. `nomen-2026` disertakan dalam pakej; `nomen-ssr` bertukar kepada pemasangan manual mulai 2026-11-25:

| Skin | Peranan | Pemasangan |
| --- | --- | --- |
| [nomen-2026](nomen-2026.nomen) | Skin lalai: latar langit berbintang, halaman pengesahan gaya kad | Disertakan dalam pakej |
| [nomen-ssr](nomen-ssr.nomen) | Ringan: tanpa langit berbintang, output PHP tulen, membaca lajur sempit | Pemasangan manual |

Pemasangan `nomen-ssr`: clone ke `skins/nomen-ssr/`, kemudian tambah `nomen-ssr` ke `enabled` dalam `config/skins.php`.

## Mengaktifkan dan bertukar

`config/skins.php`:

```php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026'],
];
```

- `default`: skin yang dilihat pelawat yang belum log masuk; pemboleh ubah persekitaran `DEFAULT_SKIN` diutamakan.
- `enabled`: skin yang boleh dipilih pengguna pada halaman tetapan. Tidak menulis keseluruhan kekunci bermaksud tiada sekatan.
- Apabila `default` menunjuk ke skin yang tidak wujud, ia secara automatik beralih kepada skin pertama yang tersedia dalam senarai.

Pilihan pengguna lebih diutamakan daripada lalai tapak: tetapan akaun → cookie `nomen_skin` → lalai tapak. Jadi menukar skin lalai **tidak menjejaskan pengguna sedia ada**.

## Struktur bersama

```
layouts/default.php     普通页面
layouts/app.php         登录后的应用区（Vue 外壳）
layouts/admin-app.php   后台（Vue 外壳）
partials/footer.php     页脚
i18n/                   皮肤特有词条
```

Semua gaya menggunakan semula `public/css/style.css` teras; skin itu sendiri tidak membawa fail CSS — menukar warna melalui pemboleh ubah CSS, bukan dengan menimpa helaian gaya.

## Menulis skin sendiri

Lihat [Menulis skin](../skin-dev/index.nomen) dan repositori rangka [NomenID/skin-skeleton](https://github.com/NomenID/skin-skeleton).
