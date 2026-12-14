# Hook: halaman utama

> Halaman ini dibuat oleh `code-scripts/docgen.php`; buat ulang setelah mengubah kode; perubahan manual akan tertimpa.
>
> Sumber: `docs-internal/docmeta/hooks.json` dan titik panggil `Hooks::filter` / `Hooks::emit` di kode

## Hook pada grup ini

| Hook | Tipe | Argumen | Kapan |
|---|---|---|---|
| `homepage.links` | filter | links | grup tautan di bagian bawah halaman utama; jika entri yang ditambahkan membawa `by` (nama tampilan plugin), editor «Halaman utama» di admin menandainya «dihosting oleh X» |
| `homepage.sections` | filter | sections, home | blok konten bawaan halaman utama; plugin mengembalikan array fragmen HTML |

## Titik pemicu

### homepage.links

- Tipe: filter
- Argumen: links
- Kapan: grup tautan di bagian bawah halaman utama; jika entri yang ditambahkan membawa `by` (nama tampilan plugin), editor «Halaman utama» di admin menandainya «dihosting oleh X»
- Titik pemicu:
  - `src/Homepage.php` (filter)

### homepage.sections

- Tipe: filter
- Argumen: sections, home
- Kapan: blok konten bawaan halaman utama; plugin mengembalikan array fragmen HTML
- Titik pemicu:
  - `templates/home.php` (filter)
