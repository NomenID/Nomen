# Cangkuk: laman utama

> Halaman ini dijana oleh `code-scripts/docgen.php`; janakan semula selepas menukar kod; suntingan manual akan ditimpa.
>
> Sumber: `docs-internal/docmeta/hooks.json` dan titik panggilan `Hooks::filter` / `Hooks::emit` dalam kod

## Cangkuk dalam kumpulan ini

| Cangkuk | Jenis | Argumen | Bila |
|---|---|---|---|
| `homepage.links` | filter | links | kumpulan pautan di bahagian bawah laman utama; jika entri yang ditambah membawa `by` (nama paparan pemalam), editor «Laman utama» dalam pentadbiran menandainya «dihoskan oleh X» |
| `homepage.sections` | filter | sections, home | blok kandungan lalai laman utama; pemalam mengembalikan tatasusunan serpihan HTML |

## Titik pencetus

### homepage.links

- Jenis: filter
- Argumen: links
- Bila: kumpulan pautan di bahagian bawah laman utama; jika entri yang ditambah membawa `by` (nama paparan pemalam), editor «Laman utama» dalam pentadbiran menandainya «dihoskan oleh X»
- Titik pencetus:
  - `src/Homepage.php` (filter)

### homepage.sections

- Jenis: filter
- Argumen: sections, home
- Bila: blok kandungan lalai laman utama; pemalam mengembalikan tatasusunan serpihan HTML
- Titik pencetus:
  - `templates/home.php` (filter)
