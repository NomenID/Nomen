# Hook: Permintaan dan Perutean

> Halaman ini dibuat oleh `code-scripts/docgen.php`; buat ulang setelah mengubah kode — pengeditan manual akan ditimpa.
>
> Sumber: `docs-internal/docmeta/hooks.json` dan titik panggilan `Hooks::filter` / `Hooks::emit` dalam kode

## Hook dalam grup ini

| Hook | Tipe | Argumen | Kapan |
|---|---|---|---|
| `request.before` | run | method, path | sebelum pencocokan rute (jalur dasar sudah dihapus, pola `?page=` juga telah dinormalkan); mengembalikan `false` berarti plugin telah mengeluarkan respons sendiri dan pencocokan berhenti. Cocok untuk halaman pemeliharaan, pemblokiran IP, pengalihan seluruh situs |
| `route.not_found` | run | method, path | sebelum 404 terpadu saat tidak ada rute yang cocok; mengembalikan `false` berarti plugin telah menanganinya (tautan permanen kustom, pengalihan alamat lama, dan sejenisnya) |

## Titik panggilan

### request.before

- Tipe: run
- Argumen: method, path
- Kapan: sebelum pencocokan rute (jalur dasar sudah dihapus, pola `?page=` juga telah dinormalkan); mengembalikan `false` berarti plugin telah mengeluarkan respons sendiri dan pencocokan berhenti. Cocok untuk halaman pemeliharaan, pemblokiran IP, pengalihan seluruh situs
- Titik panggilan:
  - `src/Router.php` (run)

### route.not_found

- Tipe: run
- Argumen: method, path
- Kapan: sebelum 404 terpadu saat tidak ada rute yang cocok; mengembalikan `false` berarti plugin telah menanganinya (tautan permanen kustom, pengalihan alamat lama, dan sejenisnya)
- Titik panggilan:
  - `src/Router.php` (run)
