<h1>Aset statik</h1>

CSS / JS skin berada dalam direktori `assets/` skin itu sendiri, disampaikan melalui laluan `/skin-assets/<slug>/` teras, dengan hash kandungan dan cache 7 hari. Jangan salin fail ke `public/assets/skins/` lagi.

CSS teras berada dalam `public/css/`, dikongsi oleh semua skin. **Skin tidak boleh mengubah fail teras**; ia akan ditimpa apabila naik taraf.

## Letakkan sebagai fail

```
skins/example/
├── skin.json
├── layouts/default.php
└── assets/
    ├── skin.css
    └── skin.js
```

Dalam susun atur, gunakan `Skins::assetUrl()` untuk menjana alamat:

```php
<?php $self = basename(dirname(__DIR__)); ?>
<link rel="stylesheet" href="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.css') ?>">
<script src="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.js') ?>"></script>
```

`?v=` ialah 8 aksara pertama md5 kandungan fail; ia berubah sendiri apabila fail diubah, tidak perlu ditulis manual. Aset hanya disampaikan jika skin dipasang (`skins/<slug>/skin.json` wujud); traversal laluan dan sambungan yang tidak dalam senarai putih akan ditolak. Keupayaan ini memerlukan Nomen 1.14.3+.

Pelarasan kecil berpuluh-puluh baris juga boleh diletak inline terus dalam susun atur, tetapi tidak boleh dicache dan setiap perubahan menjadikan seluruh halaman lebih besar; skin yang serius gunakan `assets/` di atas.

## Pemboleh ubah CSS

Untuk menukar warna skin, timpa pemboleh ubah ini; jangan ubah warna dalam pemilih. Teras mentakrifkan satu set dalam `public/css/style.css` (gelap ialah lalai, di bawah `[data-theme="light"]` ialah cerah); skin cukup menimpa `:root` dan `[data-theme="light"]`:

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

Tema cerah tulis `[data-theme="light"] { --color-bg: #ffffff; ... }`; **kedua-dua set mesti diberi**, jika tidak apabila pengguna menukar tema separuh warna tidak mengikut.

Penggunaan dalam komponen:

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

Menambah nilai sandaran `var(--color-bg-secondary, #161b22)` lebih stabil: jika skin terlupa mentakrifkannya, ia tidak menjadi telus.

## Gelap / cerah

- Menulis satu set warna sahaja = hanya menyokong satu tema. Sama ada tulis kedua-dua set, atau semuanya melalui pemboleh ubah.
- Nilai akhir tema ditulis oleh susun atur dalam `<html data-theme>`: tanpa keutamaan pengguna ia mengikut sistem, dan pengguna juga boleh menetapkan cerah / gelap. CSS komponen hanya mengenali `[data-theme="light"]`; jangan dengar `prefers-color-scheme` sendiri, jika tidak ia akan bertembung dengan keutamaan tempatan tapak.
- Elakkan kelipan skrin pertama: dalam susun atur, tetapkan `data-theme` dengan skrip inline sebelum CSS (coretan ini ada dalam rangka).

## RTL

Bahasa Arab, Ibrani dan Parsi perlu dicerminkan. Teras ada `public/css/rtl.css`, dimuatkan untuk bahasa RTL:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

Dalam CSS skin sendiri jangan tulis sifat berarah seperti `margin-left` / `padding-right`; gunakan `margin-inline-start`, `padding-inline-end`,`text-align: start`. Jika menulis sifat berarah, ia perlu dicerminkan semula dalam `rtl.css`, mudah terlepas.

`<html dir="...">` dikeluarkan oleh susun atur (`I18n::dir()`); jangan tulis mati sebagai `ltr`.

## Fon

`--font` sudah mengandungi sandaran Cina (`Noto Sans SC`). Jika skin mahu menukar fon:

```css
:root {
    --font: "Inter", -apple-system, "Noto Sans SC", sans-serif;
}
```

Fail fon sendiri letak dalam `assets/fonts/`, dan dalam CSS gunakan laluan relatif `url("fonts/foo.woff2")` — CSS disampaikan dari `/skin-assets/<slug>/skin.css`, jadi laluan relatif jatuh dalam `assets/` skin sendiri. `.woff2` diutamakan, `.woff` sebagai sandaran. **Jangan gunakan CDN fon luaran**; di sesetengah kawasan ia tidak dapat dimuatkan langsung dan halaman akan berkelip.

## Imej

- Ikon yang digunakan skin utamakan SVG, letak dalam `assets/`.
- Dalam CSS gunakan laluan relatif `url("images/foo.svg")`, atau dalam PHP gunakan `Skins::assetUrl($self, 'images/foo.svg')` untuk menjana alamat mutlak.
- Imej hiasan tambah `alt=""`; imej yang membawa maklumat tulis `alt` dengan jelas.

## Senarai semak

- [ ] Aset dijana dengan `Skins::assetUrl()`, tiada laluan `/assets/skins/` ditulis manual
- [ ] Disemak dalam tema cerah (bukan hanya menguji gelap)
- [ ] Disemak dalam bahasa RTL
- [ ] Dibuka pada telefon, tiada bar skrol mendatar
- [ ] Tiada fail dalam `public/css/` yang diubah
