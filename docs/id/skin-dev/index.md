<h1>Menulis skin</h1>

Skin menentukan tampilan situs; skin tidak menyentuh routing maupun data. Skin adalah sebuah direktori `skins/<slug>/` yang berisi `skin.json`.

Artikel ini dimulai dari kerangka. Artikel berikutnya membahas layout, override template, aset statis, dan rilis.

## 1. Mendapatkan kerangka

```bash
git clone https://github.com/NomenID/skin-skeleton skins/example
```

Kerangka ini memuat ketiga layout, fragmen footer, dan dua entri:

```
example/
├── skin.json
├── layouts/
│   ├── default.php     普通页面（首页、登录、文档、特殊页）
│   ├── app.php         登录后的应用区（Vue 单页外壳）
│   └── admin-app.php   后台（Vue 单页外壳）
├── partials/footer.php
├── i18n/               25 份词条
└── LICENSE
```

Mengaktifkan:

```php
// config/skins.php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026', 'example'],
];
```

Untuk menjadikannya tampilan bawaan situs baru, ubah juga `default` menjadi `example`. Pilihan pribadi pengguna disimpan di `users.skin`; pengunjung yang belum masuk memakai `default`.

## 2. Ketiga layout wajib ada

| Layout | Dipakai oleh |
| --- | --- |
| `default` | Semua halaman yang "dirender langsung": beranda, masuk, daftar, dokumentasi, halaman khusus, halaman plugin |
| `app` | Area aplikasi setelah masuk (dasbor, pengaturan, pesan); isinya adalah titik mount SPA Vue |
| `admin-app` | Area admin, juga SPA Vue |

**Jika satu saja hilang, tidak ada fallback ke inti** (inti tidak punya layout); fallback hanya ke layout bernama sama pada **skin bawaan**. Jika skin ini sendiri adalah skin bawaan, halaman itu langsung 500. Jadi tulis ketiganya, meski `app` / `admin-app` hanya menyalin kerangka.

## 3. Apa yang boleh disentuh skin

| Bisa | Tidak bisa |
| --- | --- |
| Mengubah layout, warna, dan tipografi | Mengubah routing atau logika pemrosesan POST |
| Melewati template inti mana pun | Menerobos CSRF |
| Melewati template plugin agar plugin mengikuti tampilan situs | Menganggap plugin pasti terpasang |
| Menambahkan CSS / JS sendiri | Menghitung data bisnis yang ditulis di dalam template |

Template skin adalah PHP yang di-`require` langsung, **setara dengan izin kode situs**. Memasang skin pihak ketiga sama hati-hatinya dengan memasang plugin pihak ketiga.

## 4. Perubahan pertama

Ubah bagian `<header>` di `layouts/default.php` untuk melihat efeknya; cukup simpan dan muat ulang, tanpa membersihkan cache.

Warna diatur lewat variabel CSS, jangan diubah satu per satu:

```css
:root {
    --color-bg: #fbfaf7;
    --color-bg-secondary: #f3f0e9;
    --color-text: #23262d;
    --color-border: #e5e1d8;
    --color-primary: #2f6b5f;
}
```

Nama variabel mengikuti yang ada di `public/css/style.css` inti (`--color-bg` / `--color-bg-secondary` / `--color-text` / `--color-border` / `--color-primary`, dst.; daftar lengkap ada di [Aset statis](assets.nomen)). **Jangan mengubah file CSS inti**; itu dipakai bersama oleh semua skin.

## 5. Verifikasi

- Buka masing-masing sekali: beranda, `/login`, `/register`, `/w/*` (hanya jika Pages terpasang), `/special/version`.
- Setelah masuk, buka `/dashboard` dan `/settings` — keduanya memakai layout `app`.
- Buka `/admin` — memakai layout `admin-app`.
- Buka sekali di ponsel; navigasi dan tabel paling gampang rusak.
- Alihkan sekali ke bahasa Arab, periksa apakah RTL tercermin salah.

## 6. Sebelum mulai, baca dulu tiga artikel ini

| Ingin melihat apa | Ke mana |
| --- | --- |
| Hook mana yang harus dipanggil di layout, variabel apa saja yang ada | [Layout](layouts.nomen) |
| Urutan pencarian untuk override template | [Override template](templates.nomen) |
| CSS / JS ditaruh di mana, bagaimana URL aset dibuat | [Aset statis](assets.nomen) |
| Aturan rilis dan aktivasi | [Rilis](release.nomen) |
