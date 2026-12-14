# Hook: rendering halaman dan navigasi

> Halaman ini dihasilkan oleh `code-scripts/docgen.php`; setelah mengubah kode, cukup hasilkan ulang; perubahan manual akan ditimpa.
>
> Sumber: `docs-internal/docmeta/hooks.json` dan titik panggilan `Hooks::filter` / `Hooks::emit` dalam kode

## Hook pada grup ini

| Hook | Tipe | Parameter | Waktu |
|---|---|---|---|
| `footer.html` | filter | html, layout, brand, links | HTML akhir footer (setelah config/footer.php atau partial skin dirender) |
| `footer.links` | filter | links, brand, layout | Array tautan footer |
| `layout.body.end` | filter | html, layout | Sebelum `</body>` layout |
| `layout.body.start` | filter | html, layout | Setelah `<body>` layout |
| `layout.head` | filter | html, layout | Sebelum `</head>` layout; nilai kembali ditampilkan apa adanya (inti menempatkan meta generator / versi / skin / bahasa di sini terlebih dahulu) |
| `meta.robots` | filter | directives, layout, path | Saat meta robots di head disusun; mengembalikan array direktif (mis. `['noindex']`), array kosong berarti tidak ada output. Layout admin secara default menggunakan `noindex, nofollow`; plugin dapat mengizinkan berdasarkan jalur atau menambahkan direktif seperti `noarchive` |
| `meta.tags` | filter | tags, layout | Setelah meta head halaman disusun; yang diawali `og:` ditampilkan sebagai `property`, sisanya sebagai `name` |
| `nav.items` | filter | items, userId | Setelah navigasi situs disusun (dipakai bersama oleh layout PHP dan shell Vue) |
| `viewer.props` | filter | viewer, userId, user | Setelah data viewer SPA disusun |

## Titik pemicu

### footer.html

- Tipe: filter
- Parameter: html, layout, brand, links
- Waktu: HTML akhir footer (setelah config/footer.php atau partial skin dirender)
- Titik pemicu:
  - `src/Footer.php` (filter)

### footer.links

- Tipe: filter
- Parameter: links, brand, layout
- Waktu: array tautan footer
- Titik pemicu:
  - `src/Footer.php` (filter)

### layout.body.end

- Tipe: filter
- Parameter: html, layout
- Waktu: sebelum `</body>` layout
- Titik pemicu: dipicu oleh layout skin; kode sumbernya ada di repositori miliknya sendiri

### layout.body.start

- Tipe: filter
- Parameter: html, layout
- Waktu: setelah `<body>` layout
- Titik pemicu: dipicu oleh layout skin; kode sumbernya ada di repositori miliknya sendiri

### layout.head

- Tipe: filter
- Parameter: html, layout
- Waktu: sebelum `</head>` layout; nilai kembali ditampilkan apa adanya (inti menempatkan meta generator / versi / skin / bahasa di sini terlebih dahulu)
- Titik pemicu: dipicu oleh layout skin; kode sumbernya ada di repositori miliknya sendiri

### meta.robots

- Tipe: filter
- Parameter: directives, layout, path
- Waktu: saat meta robots di head disusun; mengembalikan array direktif (mis. `['noindex']`), array kosong berarti tidak ada output. Layout admin secara default menggunakan `noindex, nofollow`; plugin dapat mengizinkan berdasarkan jalur atau menambahkan direktif seperti `noarchive`
- Titik pemicu:
  - `src/Meta.php` (filter)

### meta.tags

- Tipe: filter
- Parameter: tags, layout
- Waktu: setelah meta head halaman disusun; yang diawali `og:` ditampilkan sebagai `property`, sisanya sebagai `name`
- Titik pemicu:
  - `src/Meta.php` (filter)

### nav.items

- Tipe: filter
- Parameter: items, userId
- Waktu: setelah navigasi situs disusun (dipakai bersama oleh layout PHP dan shell Vue)
- Titik pemicu:
  - `src/Nav.php` (filter)

### viewer.props

- Tipe: filter
- Parameter: viewer, userId, user
- Waktu: setelah data viewer SPA disusun
- Titik pemicu:
  - `src/AppData.php` (filter)
