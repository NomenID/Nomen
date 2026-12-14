<h1>Menulis skin</h1>

Skin menentukan rupa sesebuah laman; ia tidak menyentuh routing mahupun data. Skin ialah direktori `skins/<slug>/` yang mengandungi `skin.json`.

Artikel ini bermula daripada rangka. Artikel seterusnya membincangkan susun atur, penggantian templat, aset statik dan penerbitan.

## 1. Mendapatkan rangka

```bash
git clone https://github.com/NomenID/skin-skeleton skins/example
```

Rangka ini mengandungi ketiga-tiga susun atur, serpihan pengaki dan dua entri:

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

Pengaktifan:

```php
// config/skins.php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026', 'example'],
];
```

Untuk menjadikannya rupa lalai sesebuah laman baharu, tukar juga `default` kepada `example`. Pilihan peribadi pengguna disimpan dalam `users.skin`; pelawat yang belum log masuk menggunakan `default`.

## 2. Ketiga-tiga susun atur wajib ada

| Susun atur | Digunakan oleh |
| --- | --- |
| `default` | Semua halaman "diberi terus": utama, log masuk, daftar, dokumentasi, halaman khas, halaman pemalam |
| `app` | Kawasan aplikasi selepas log masuk (papan pemuka, tetapan, mesej); kandungannya ialah titik lekap SPA Vue |
| `admin-app` | Kawasan pentadbiran, juga SPA Vue |

**Jika satu tiada, ia tidak akan kembali kepada teras** (teras tidak ada susun atur); ia hanya kembali kepada susun atur senama pada **skin lalai**. Jika skin ini sendiri ialah skin lalai, halaman itu terus 500. Jadi tulis ketiga-tiganya, walaupun `app` / `admin-app` sekadar menyalin rangka.

## 3. Apa yang boleh disentuh oleh skin

| Boleh | Tidak boleh |
| --- | --- |
| Mengubah susun atur, warna dan tipografi | Mengubah routing atau logik pemprosesan POST |
| Menggantikan templat teras yang mana-mana sahaja | Memintas CSRF |
| Menggantikan templat pemalam supaya pemalam mengikut rupa laman | Menganggap pemalam pasti dipasang |
| Menambah CSS / JS sendiri | Mengira data perniagaan yang ditulis dalam templat |

Templat skin ialah PHP yang `require` terus, **setara dengan kebenaran kod laman**. Memasang skin pihak ketiga sama berhati-hatinya dengan memasang pemalam pihak ketiga.

## 4. Perubahan pertama

Ubah bahagian `<header>` dalam `layouts/default.php` untuk melihat kesannya; cukup simpan dan muat semula, tanpa membersihkan cache.

Warna diurus melalui pemboleh ubah CSS, jangan ubah satu per satu:

```css
:root {
    --color-bg: #fbfaf7;
    --color-bg-secondary: #f3f0e9;
    --color-text: #23262d;
    --color-border: #e5e1d8;
    --color-primary: #2f6b5f;
}
```

Nama pemboleh ubah mengikut yang ada dalam `public/css/style.css` teras (`--color-bg` / `--color-bg-secondary` / `--color-text` / `--color-border` / `--color-primary`, dsb.; senarai penuh ada dalam [Aset statik](assets.nomen)). **Jangan ubah fail CSS teras**; itu dikongsi oleh semua skin.

## 5. Pengesahan

- Buka sekali setiap satu: utama, `/login`, `/register`, `/w/*` (hanya jika Pages dipasang), `/special/version`.
- Selepas log masuk, masuk ke `/dashboard` dan `/settings` — ia menggunakan susun atur `app`.
- Masuk ke `/admin` — ia menggunakan susun atur `admin-app`.
- Buka sekali di telefon; navigasi dan jadual paling mudah rosak.
- Tukar sekali ke bahasa Arab, semak sama ada RTL terpantul salah.

## 6. Sebelum bermula, baca dahulu tiga artikel ini

| Apa yang hendak dilihat | Ke mana |
| --- | --- |
| Hook mana yang patut dipanggil dalam susun atur, pemboleh ubah apa yang ada | [Susun atur](layouts.nomen) |
| Urutan carian untuk penggantian templat | [Penggantian templat](templates.nomen) |
| CSS / JS diletak di mana, bagaimana URL aset dijana | [Aset statik](assets.nomen) |
| Peraturan penerbitan dan pengaktifan | [Penerbitan](release.nomen) |
