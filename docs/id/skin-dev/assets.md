<h1>Aset Statis</h1>

CSS/JS skin berada di direktori `assets/` milik skin itu sendiri, dilayani lewat rute `/skin-assets/<slug>/` dari inti (core), dengan hash konten dan cache 7 hari. Jangan salin file lagi ke `public/assets/skins/`.

CSS inti ada di `public/css/` dan dipakai bersama oleh semua skin. **Jangan mengubah file inti di skin** — file itu akan tertimpa saat upgrade.

## Letakkan sebagai file

```
skins/example/
├── skin.json
├── layouts/default.php
└── assets/
    ├── skin.css
    └── skin.js
```

Di layout, buat alamatnya dengan `Skins::assetUrl()`:

```php
<?php $self = basename(dirname(__DIR__)); ?>
<link rel="stylesheet" href="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.css') ?>">
<script src="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.js') ?>"></script>
```

`?v=` adalah 8 karakter pertama dari md5 isi file; berubah otomatis saat file diubah, tidak perlu ditulis manual. Aset hanya dilayani jika skin terpasang (ada `skins/<slug>/skin.json`); path traversal dan ekstensi yang tidak ada di daftar izin ditolak. Fitur ini membutuhkan Nomen 1.14.3+.

Penyesuaian kecil beberapa puluh baris juga bisa ditulis langsung inline di layout, tetapi tidak bisa di-cache dan setiap perubahan membuat seluruh halaman makin berat; skin yang serius memakai `assets/` di atas.

## Variabel CSS

Untuk mengubah warna skin, timpa (override) variabel-variabel ini; jangan ubah warna di dalam selector. Inti mendefinisikan satu set di `public/css/style.css` (gelap adalah bawaan, terang di bawah `[data-theme="light"]`); cukup timpa `:root` dan `[data-theme="light"]` di skin:

```css
:root {
    --color-bg: #0d1117;              /* 页面底色 */
    --color-bg-secondary: #161b22;    /* 卡片、面板 */
    --color-bg-tertiary: #21262d;     /* 更浅一层 */
    --color-border: #30363d;
    --color-border-hover: #484f58;
    --color-text: #e6edf3;
    --color-text-muted: #8b949e;      /* 次要文字 */
    --color-text-subtle: #6e7681;     /* 更弱的说明 */
    --color-primary: #2f81f7;         /* 品牌色 / 主按钮 */
    --color-primary-hover: #1f6feb;
    --color-primary-light: rgba(47, 129, 247, 0.15);
    --color-danger: #f85149;
    --color-success: #3fb950;
    --color-warning: #d29922;
    --color-radius: 8px;
    --color-radius-lg: 12px;
    --font: -apple-system, BlinkMacSystemFont, "Segoe UI", "Noto Sans SC", Helvetica, Arial, sans-serif;
    --font-mono: 'SF Mono', 'Fira Code', 'Cascadia Code', monospace;
}
```

Untuk tema terang, tulis `[data-theme="light"] { --color-bg: #ffffff; ... }`. **Kedua set harus diberikan**, kalau tidak, pengguna yang berpindah tema akan melihat separuh warna tidak ikut berubah.

Pemakaian di komponen:

```css
.example-card {
    background: var(--color-bg-secondary);
    color: var(--color-text);
    border: 1px solid var(--color-border);
    border-radius: var(--color-radius);
}

.example-card__hint {
    color: var(--color-text-muted);
}
```

Menambahkan nilai fallback `var(--color-bg-secondary, #161b22)` lebih aman: jika skin lupa mendefinisikan variabel, warnanya tidak menjadi transparan.

## Gelap / Terang

- Menulis satu set warna saja berarti mendukung satu tema saja. Tulis kedua set, atau gunakan variabel di mana-mana.
- Nilai akhir tema ditulis oleh layout pada `<html data-theme>`: tanpa preferensi pengguna ia mengikuti sistem, dan pengguna juga bisa mengunci terang/gelap. CSS komponen hanya mengenal `[data-theme="light"]`; jangan mendengarkan `prefers-color-scheme` sendiri, kalau tidak akan bentrok dengan preferensi lokal situs.
- Mencegah kedipan layar pertama: di layout, sebelum CSS, setel `data-theme` dengan skrip inline (bagian ini ada di kerangka/skeleton).

## RTL

Bahasa Arab, Ibrani, dan Persia perlu dicerminkan (mirror). Inti punya `public/css/rtl.css`, yang dimuat untuk bahasa RTL:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

Jangan tulis properti berarah seperti `margin-left` / `padding-right` di CSS skin sendiri; pakai `margin-inline-start`, `padding-inline-end`, `text-align: start`. Kalau menulis properti berarah, harus dicerminkan lagi di `rtl.css`, dan itu gampang terlewat.

`<html dir="...">` dihasilkan oleh layout (`I18n::dir()`); jangan kunci jadi `ltr`.

## Font

`--font` sudah membawa fallback bahasa Tionghoa (`Noto Sans SC`). Kalau skin ingin ganti font:

```css
:root {
    --font: "Inter", -apple-system, "Noto Sans SC", sans-serif;
}
```

File font bawaan taruh di `assets/fonts/`, dan di CSS pakai path relatif seperti `url("fonts/foo.woff2")` — CSS dilayani dari `/skin-assets/<slug>/skin.css`, jadi path relatif jatuh di dalam `assets/` milik skin sendiri. `.woff2` diutamakan, `.woff` sebagai fallback. **Jangan menautkan CDN font eksternal** — di sebagian wilayah font itu tidak bisa dimuat sama sekali dan halaman akan berkedip.

## Gambar

- Untuk ikon yang dipakai skin, utamakan SVG; taruh di `assets/`.
- Di CSS pakai path relatif `url("images/foo.svg")`, atau di PHP buat alamat absolut dengan `Skins::assetUrl($self, 'images/foo.svg')`.
- Gambar dekoratif diberi `alt=""`; gambar yang informatif tulis `alt` yang jelas.

## Daftar Periksa

- [ ] Aset dibuat dengan `Skins::assetUrl()`; tidak ada path `/assets/skins/` tulisan manual
- [ ] Dicek di bawah tema terang (bukan hanya gelap)
- [ ] Dicek di bawah bahasa RTL
- [ ] Dibuka di ponsel; tidak ada scrollbar horizontal
- [ ] Tidak ada file di `public/css/` yang diubah
