<h1>Skin</h1>

Skin menentukan tampilan situs; tidak menyentuh routing maupun data. Sebuah skin adalah direktori `skins/<slug>/` ditambah `skin.json`.

## Mengaktifkan dan memilih

```php
// config/skins.php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026'],
];
```

- `default`: yang dilihat pengunjung yang belum masuk; variabel lingkungan `DEFAULT_SKIN` diutamakan.
- `enabled`: yang bisa dipilih pengguna di halaman pengaturan. Menghilangkan seluruh kunci berarti tanpa batasan.
- Saat `default` menunjuk ke skin yang tidak ada, otomatis jatuh ke skin pertama yang bisa dipakai dalam daftar.
- Pilihan pengguna menang: pengaturan akun → kuki `nomen_skin` → bawaan situs.

## Ketiga layout harus ada

| Layout | Dipakai untuk |
| --- | --- |
| `default` | Semua halaman yang dirender langsung |
| `app` | Area aplikasi setelah masuk (cangkang Vue) |
| `admin-app` | Area admin (cangkang Vue) |

**Inti tidak punya fallback layout**: layout yang hilang hanya jatuh ke layout bernama sama dari skin bawaan; jika skin ini sendiri yang bawaan, halaman itu langsung 500.

## Skin resmi

| Skin | Posisi | Pemasangan |
| --- | --- | --- |
| [nomen-2026](skins/nomen-2026.nomen) | Bawaan: latar langit berbintang, halaman autentikasi gaya kartu | Ikut paket |
| [nomen-ssr](skins/nomen-ssr.nomen) | Ringan: tanpa peta bintang, teks dulu, kolom sempit | Pasang manual |

Sejak 2026-11-25, `nomen-ssr` tidak lagi disertakan dalam paket rilis; jika perlu, klon manual ke `skins/nomen-ssr/`.

Keduanya memakai `public/css/style.css` milik inti; skin tidak membawa lembar gaya sendiri — warna diubah lewat variabel CSS.

## Menulis sendiri

Mulai dari kerangka: [https://github.com/NomenID/skin-skeleton](https://github.com/NomenID/skin-skeleton)

| Topik | Dokumentasi |
| --- | --- |
| Direktori, pemasangan, perubahan pertama | [Menulis skin](skin-dev/index.nomen) |
| Tanggung jawab layout dan panggilan yang wajib | [Layout](skin-dev/layouts.nomen) |
| Urutan pencarian saat menimpa templat | [Penimpaan templat](skin-dev/templates.nomen) |
| Variabel CSS, terang/gelap, RTL, `?v=` | [Aset statis](skin-dev/assets.nomen) |
| Aturan rilis dan pengaktifan | [Menerbitkan skin](skin-dev/release.nomen) |
