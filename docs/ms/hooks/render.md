# Hook: rendering halaman dan navigasi

> Halaman ini dijana oleh `code-scripts/docgen.php`; selepas mengubah kod, jana semula sahaja; suntingan manual akan ditimpa.
>
> Sumber: `docs-internal/docmeta/hooks.json` dan titik panggilan `Hooks::filter` / `Hooks::emit` dalam kod

## Hook dalam kumpulan ini

| Hook | Jenis | Parameter | Masa |
|---|---|---|---|
| `footer.html` | filter | html, layout, brand, links | HTML akhir footer (selepas config/footer.php atau partial skin dirender) |
| `footer.links` | filter | links, brand, layout | Array pautan footer |
| `layout.body.end` | filter | html, layout | Sebelum `</body>` layout |
| `layout.body.start` | filter | html, layout | Selepas `<body>` layout |
| `layout.head` | filter | html, layout | Sebelum `</head>` layout; nilai pulangan dikeluarkan apa adanya (teras meletakkan meta generator / versi / skin / bahasa di sini dahulu) |
| `meta.robots` | filter | directives, layout, path | Semasa meta robots dalam head disusun; mengembalikan array arahan (cth. `['noindex']`), array kosong bermaksud tiada output. Layout admin secara lalai menggunakan `noindex, nofollow`; plugin boleh membuka ikut laluan atau menambah arahan seperti `noarchive` |
| `meta.tags` | filter | tags, layout | Selepas meta head halaman disusun; yang bermula dengan `og:` dikeluarkan sebagai `property`, selebihnya sebagai `name` |
| `nav.items` | filter | items, userId | Selepas navigasi tapak disusun (dikongsi oleh layout PHP dan shell Vue) |
| `viewer.props` | filter | viewer, userId, user | Selepas data viewer SPA disusun |

## Titik pencetus

### footer.html

- Jenis: filter
- Parameter: html, layout, brand, links
- Masa: HTML akhir footer (selepas config/footer.php atau partial skin dirender)
- Titik pencetus:
  - `src/Footer.php` (filter)

### footer.links

- Jenis: filter
- Parameter: links, brand, layout
- Masa: array pautan footer
- Titik pencetus:
  - `src/Footer.php` (filter)

### layout.body.end

- Jenis: filter
- Parameter: html, layout
- Masa: sebelum `</body>` layout
- Titik pencetus: dicetuskan oleh layout skin; kod sumbernya berada dalam repositori sendiri

### layout.body.start

- Jenis: filter
- Parameter: html, layout
- Masa: selepas `<body>` layout
- Titik pencetus: dicetuskan oleh layout skin; kod sumbernya berada dalam repositori sendiri

### layout.head

- Jenis: filter
- Parameter: html, layout
- Masa: sebelum `</head>` layout; nilai pulangan dikeluarkan apa adanya (teras meletakkan meta generator / versi / skin / bahasa di sini dahulu)
- Titik pencetus: dicetuskan oleh layout skin; kod sumbernya berada dalam repositori sendiri

### meta.robots

- Jenis: filter
- Parameter: directives, layout, path
- Masa: semasa meta robots dalam head disusun; mengembalikan array arahan (cth. `['noindex']`), array kosong bermaksud tiada output. Layout admin secara lalai menggunakan `noindex, nofollow`; plugin boleh membuka ikut laluan atau menambah arahan seperti `noarchive`
- Titik pencetus:
  - `src/Meta.php` (filter)

### meta.tags

- Jenis: filter
- Parameter: tags, layout
- Masa: selepas meta head halaman disusun; yang bermula dengan `og:` dikeluarkan sebagai `property`, selebihnya sebagai `name`
- Titik pencetus:
  - `src/Meta.php` (filter)

### nav.items

- Jenis: filter
- Parameter: items, userId
- Masa: selepas navigasi tapak disusun (dikongsi oleh layout PHP dan shell Vue)
- Titik pencetus:
  - `src/Nav.php` (filter)

### viewer.props

- Jenis: filter
- Parameter: viewer, userId, user
- Masa: selepas data viewer SPA disusun
- Titik pencetus:
  - `src/AppData.php` (filter)
