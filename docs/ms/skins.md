<h1>Kulit</h1>

Kulit menentukan rupa tapak; ia tidak menyentuh routing atau data. Kulit ialah direktori `skins/<slug>/` serta satu `skin.json`.

## Mengaktifkan dan memilih

```php
// config/skins.php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026'],
];
```

- `default`: yang dilihat pelawat yang belum log masuk; pemboleh ubah persekitaran `DEFAULT_SKIN` diutamakan.
- `enabled`: yang boleh dipilih pengguna dalam halaman tetapan. Meninggalkan keseluruhan kunci bermaksud tiada sekatan.
- Apabila `default` menunjuk ke kulit yang tidak wujud, ia jatuh secara automatik ke kulit pertama yang boleh digunakan dalam senarai.
- Pilihan pengguna menang: tetapan akaun → kuki `nomen_skin` → lalai tapak.

## Ketiga-tiga layout mesti wujud

| Layout | Digunakan untuk |
| --- | --- |
| `default` | Semua halaman yang dirender terus |
| `app` | Kawasan aplikasi selepas log masuk (cangkang Vue) |
| `admin-app` | Kawasan pentadbir (cangkang Vue) |

**Teras tiada fallback layout**: layout yang tiada hanya jatuh ke layout bernama sama bagi kulit lalai; jika kulit ini sendiri kulit lalai, halaman itu terus memberi 500.

## Kulit rasmi

| Kulit | Kedudukan | Pemasangan |
| --- | --- | --- |
| [nomen-2026](skins/nomen-2026.nomen) | Lalai: latar langit berbintang, halaman pengesahan gaya kad | Sertai pakej |
| [nomen-ssr](skins/nomen-ssr.nomen) | Ringan: tanpa peta bintang, teks dahulu, ruang sempit | Pemasangan manual |

Sejak 2026-11-25, `nomen-ssr` tidak lagi diedarkan dengan pakej keluaran; jika perlu, klon secara manual ke `skins/nomen-ssr/`.

Kedua-duanya menggunakan `public/css/style.css` teras; kulit tidak membawa helaian gaya sendiri — warna diubah melalui pemboleh ubah CSS.

## Menulis sendiri

Mulakan dari rangka: [https://github.com/NomenID/skin-skeleton](https://github.com/NomenID/skin-skeleton)

| Topik | Dokumentasi |
| --- | --- |
| Direktori, pemasangan, perubahan pertama | [Menulis kulit](skin-dev/index.nomen) |
| Tanggungjawab layout dan panggilan wajib | [Layout](skin-dev/layouts.nomen) |
| Urutan carian apabila menimpa templat | [Timpaan templat](skin-dev/templates.nomen) |
| Pemboleh ubah CSS, terang/gelap, RTL, `?v=` | [Aset statik](skin-dev/assets.nomen) |
| Peraturan keluaran dan pengaktifan | [Menerbitkan kulit](skin-dev/release.nomen) |
