# Hook: Permintaan dan Penghalaan

> Halaman ini dijana oleh `code-scripts/docgen.php`; jana semula selepas mengubah kod — suntingan manual akan ditimpa.
>
> Sumber: `docs-internal/docmeta/hooks.json` dan titik panggilan `Hooks::filter` / `Hooks::emit` dalam kod

## Hook dalam kumpulan ini

| Hook | Jenis | Argumen | Masa |
|---|---|---|---|
| `request.before` | run | method, path | sebelum pemadanan laluan (laluan asas telah dibuang, corak `?page=` juga telah dinormalkan); mengembalikan `false` bermakna plugin telah mengeluarkan respons sendiri dan pemadanan berhenti. Sesuai untuk halaman penyelenggaraan, sekatan IP, ubah hala seluruh tapak |
| `route.not_found` | run | method, path | sebelum 404 bersatu apabila tiada laluan yang padan; mengembalikan `false` bermakna plugin telah mengendalikannya (pautan kekal tersuai, ubah hala alamat lama dan seumpamanya) |

## Titik panggilan

### request.before

- Jenis: run
- Argumen: method, path
- Masa: sebelum pemadanan laluan (laluan asas telah dibuang, corak `?page=` juga telah dinormalkan); mengembalikan `false` bermakna plugin telah mengeluarkan respons sendiri dan pemadanan berhenti. Sesuai untuk halaman penyelenggaraan, sekatan IP, ubah hala seluruh tapak
- Titik panggilan:
  - `src/Router.php` (run)

### route.not_found

- Jenis: run
- Argumen: method, path
- Masa: sebelum 404 bersatu apabila tiada laluan yang padan; mengembalikan `false` bermakna plugin telah mengendalikannya (pautan kekal tersuai, ubah hala alamat lama dan seumpamanya)
- Titik panggilan:
  - `src/Router.php` (run)
