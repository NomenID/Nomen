# Hook: OAuth dan OIDC

> Halaman ini dibuat oleh `code-scripts/docgen.php`; setelah mengubah kode, cukup buat ulang — perubahan manual akan tertimpa.
>
> Sumber: `docs-internal/docmeta/hooks.json` dan titik pemanggilan `Hooks::filter` / `Hooks::emit` di dalam kode

## Hook dalam kelompok ini

| Hook | Tipe | Parameter | Kapan |
|---|---|---|---|
| `oauth.authorize.approved` | run | userId, clientId, scope, silent | Setelah kode otorisasi diterbitkan; `silent` berarti kali ini tidak melewati halaman konfirmasi (sudah diotorisasi, `prompt=none`, atau plugin menyetujui jalur cepat) |
| `oauth.authorize.quick` | filter | null, userId, client, scopes | Pada tahap penentuan permintaan otorisasi; mengembalikan string tidak kosong = permintaan langsung mendapat kode tanpa konfirmasi, dan callback membawa `spicallogin=<nilai yang dikembalikan>` (mengembalikan `null` mengikuti alur konfirmasi normal). Aplikasi yang sudah diotorisasi langsung dialihkan; yang belum diotorisasi melewati halaman antara (animasi centang + pengiriman otomatis). Ini adalah hook strategi produk; apakah konfirmasi dilewati ditentukan oleh plugin sendiri |
| `oauth.authorize.quick.settings` | filter | '', userId, client | Dipicu ketika plugin menyetujui login cepat tetapi aplikasi belum diotorisasi dan halaman antara perlu dirender; mengembalikan jalur internal situs (diawali dengan /) sebagai tautan ke tempat menonaktifkan login cepat; jika mengembalikan string kosong, tautan tidak ditampilkan (hanya jalur internal situs yang diterima, alamat eksternal diabaikan) |
| `oauth.scopes` | filter | scopes | Saat membaca tabel scope OAuth yang dapat diberikan (halaman otorisasi, pendaftaran aplikasi, dokumen discovery OIDC); plugin menambahkan entri sendiri dalam bentuk "scope => deskripsi", dan data terkait harus ditambahkan sendiri di `userinfo.claims` / `oidc.claims` |
| `oauth.token.issued` | run | userId, clientId, scopes, grantType | Setelah access token diterbitkan (`authorization_code` / `refresh_token`) |
| `oauth.token.revoked` | run | tokenTypeHint | Setelah titik akhir pencabutan selesai memproses |
| `oidc.claims` | filter | claims, user, scopes | Setelah claims id_token selesai dirangkai; `/api/userinfo` tidak melewati hook ini |
| `userinfo.claims` | filter | claims, user, scopes | Setelah `/api/userinfo` merangkai claims |

## Titik pemicu

### oauth.authorize.approved

- Tipe: run
- Parameter: userId, clientId, scope, silent
- Kapan: Setelah kode otorisasi diterbitkan; `silent` berarti kali ini tidak melewati halaman konfirmasi (sudah diotorisasi, `prompt=none`, atau plugin menyetujui jalur cepat)
- Titik pemicu:
  - `controllers/OAuthController.php` (run, 2 tempat)

### oauth.authorize.quick

- Tipe: filter
- Parameter: null, userId, client, scopes
- Kapan: Pada tahap penentuan permintaan otorisasi; mengembalikan string tidak kosong = permintaan langsung mendapat kode tanpa konfirmasi, dan callback membawa `spicallogin=<nilai yang dikembalikan>` (mengembalikan `null` mengikuti alur konfirmasi normal). Aplikasi yang sudah diotorisasi langsung dialihkan; yang belum diotorisasi melewati halaman antara (animasi centang + pengiriman otomatis). Ini adalah hook strategi produk; apakah konfirmasi dilewati ditentukan oleh plugin sendiri
- Titik pemicu:
  - `controllers/OAuthController.php` (filter)

### oauth.authorize.quick.settings

- Tipe: filter
- Parameter: '', userId, client
- Kapan: Dipicu ketika plugin menyetujui login cepat tetapi aplikasi belum diotorisasi dan halaman antara perlu dirender; mengembalikan jalur internal situs (diawali dengan /) sebagai tautan ke tempat menonaktifkan login cepat; jika mengembalikan string kosong, tautan tidak ditampilkan (hanya jalur internal situs yang diterima, alamat eksternal diabaikan)
- Titik pemicu:
  - `controllers/OAuthController.php` (filter)

### oauth.scopes

- Tipe: filter
- Parameter: scopes
- Kapan: Saat membaca tabel scope OAuth yang dapat diberikan (halaman otorisasi, pendaftaran aplikasi, dokumen discovery OIDC); plugin menambahkan entri sendiri dalam bentuk "scope => deskripsi", dan data terkait harus ditambahkan sendiri di `userinfo.claims` / `oidc.claims`
- Titik pemicu:
  - `src/OAuthClients.php` (filter)

### oauth.token.issued

- Tipe: run
- Parameter: userId, clientId, scopes, grantType
- Kapan: Setelah access token diterbitkan (`authorization_code` / `refresh_token`)
- Titik pemicu:
  - `controllers/OAuthController.php` (run, 2 tempat)

### oauth.token.revoked

- Tipe: run
- Parameter: tokenTypeHint
- Kapan: Setelah titik akhir pencabutan selesai memproses
- Titik pemicu:
  - `controllers/OAuthController.php` (run)

### oidc.claims

- Tipe: filter
- Parameter: claims, user, scopes
- Kapan: Setelah claims id_token selesai dirangkai; `/api/userinfo` tidak melewati hook ini
- Titik pemicu:
  - `src/Oidc.php` (filter)

### userinfo.claims

- Tipe: filter
- Parameter: claims, user, scopes
- Kapan: Setelah `/api/userinfo` merangkai claims
- Titik pemicu:
  - `controllers/ApiController.php` (filter)
