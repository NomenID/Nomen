# Cangkuk: OAuth dan OIDC

> Halaman ini dijana oleh `code-scripts/docgen.php`; jana semula selepas menukar kod sudah memadai; suntingan manual akan ditimpa.
>
> Sumber: `docs-internal/docmeta/hooks.json` dan titik panggilan `Hooks::filter` / `Hooks::emit` dalam kod

## Cangkuk dalam kumpulan ini

| Cangkuk | Jenis | Parameter | Masa |
|---|---|---|---|
| `oauth.authorize.approved` | run | userId, clientId, scope, silent | Selepas kod kebenaran dikeluarkan; `silent` bermaksud kali ini tidak melalui halaman pengesahan (sudah diberi kebenaran, `prompt=none`, atau pemalam meluluskan laluan pantas) |
| `oauth.authorize.quick` | filter | null, userId, client, scopes | Peringkat penentuan permintaan kebenaran; mengembalikan rentetan bukan kosong = permintaan itu dikeluarkan kod terus tanpa pengesahan, dengan `spicallogin=<返回值>` pada panggil balik (mengembalikan `null` mengikut proses pengesahan biasa). Aplikasi yang sudah diberi kebenaran akan dialihkan terus; yang belum diberi kebenaran melalui halaman perantaraan (animasi tanda semak + hantar automatik). Ini cangkuk strategi produk; sama ada melangkau pengesahan ditentukan oleh pemalam sendiri |
| `oauth.authorize.quick.settings` | filter | '', userId, client | Dicetuskan apabila pemalam meluluskan log masuk pantas tetapi aplikasi belum diberi kebenaran dan halaman perantaraan perlu dirender; mengembalikan laluan dalam laman (bermula dengan /) sebagai pautan untuk «di mana untuk mematikan log masuk pantas», mengembalikan rentetan kosong bermakna pautan tidak dipaparkan (hanya laluan dalam laman diterima; alamat luaran diabaikan) |
| `oauth.scopes` | filter | scopes | Apabila membaca jadual skop OAuth yang boleh diberi (halaman kebenaran, pendaftaran aplikasi, dokumen penemuan OIDC); pemalam menambah entri sendiri dalam bentuk «skop => penerangan», dan data yang sepadan perlu ditambah sendiri dalam `userinfo.claims` / `oidc.claims` |
| `oauth.token.issued` | run | userId, clientId, scopes, grantType | Selepas access token dikeluarkan (`authorization_code` / `refresh_token`) |
| `oauth.token.revoked` | run | tokenTypeHint | Selepas titik akhir pembatalan selesai diproses |
| `oidc.claims` | filter | claims, user, scopes | Selepas claims id_token selesai dipasang; `/api/userinfo` tidak melalui cangkuk ini |
| `userinfo.claims` | filter | claims, user, scopes | Selepas `/api/userinfo` selesai memasang claims |

## Titik pencetus

### oauth.authorize.approved

- Jenis: run
- Parameter: userId, clientId, scope, silent
- Masa: Selepas kod kebenaran dikeluarkan; `silent` bermaksud kali ini tidak melalui halaman pengesahan (sudah diberi kebenaran, `prompt=none`, atau pemalam meluluskan laluan pantas)
- Titik pencetus:
  - `controllers/OAuthController.php` (run, 2 tempat)

### oauth.authorize.quick

- Jenis: filter
- Parameter: null, userId, client, scopes
- Masa: Peringkat penentuan permintaan kebenaran; mengembalikan rentetan bukan kosong = permintaan itu dikeluarkan kod terus tanpa pengesahan, dengan `spicallogin=<返回值>` pada panggil balik (mengembalikan `null` mengikut proses pengesahan biasa). Aplikasi yang sudah diberi kebenaran akan dialihkan terus; yang belum diberi kebenaran melalui halaman perantaraan (animasi tanda semak + hantar automatik). Ini cangkuk strategi produk; sama ada melangkau pengesahan ditentukan oleh pemalam sendiri
- Titik pencetus:
  - `controllers/OAuthController.php` (filter)

### oauth.authorize.quick.settings

- Jenis: filter
- Parameter: '', userId, client
- Masa: Dicetuskan apabila pemalam meluluskan log masuk pantas tetapi aplikasi belum diberi kebenaran dan halaman perantaraan perlu dirender; mengembalikan laluan dalam laman (bermula dengan /) sebagai pautan untuk «di mana untuk mematikan log masuk pantas», mengembalikan rentetan kosong bermakna pautan tidak dipaparkan (hanya laluan dalam laman diterima; alamat luaran diabaikan)
- Titik pencetus:
  - `controllers/OAuthController.php` (filter)

### oauth.scopes

- Jenis: filter
- Parameter: scopes
- Masa: Apabila membaca jadual skop OAuth yang boleh diberi (halaman kebenaran, pendaftaran aplikasi, dokumen penemuan OIDC); pemalam menambah entri sendiri dalam bentuk «skop => penerangan», dan data yang sepadan perlu ditambah sendiri dalam `userinfo.claims` / `oidc.claims`
- Titik pencetus:
  - `src/OAuthClients.php` (filter)

### oauth.token.issued

- Jenis: run
- Parameter: userId, clientId, scopes, grantType
- Masa: Selepas access token dikeluarkan (`authorization_code` / `refresh_token`)
- Titik pencetus:
  - `controllers/OAuthController.php` (run, 2 tempat)

### oauth.token.revoked

- Jenis: run
- Parameter: tokenTypeHint
- Masa: Selepas titik akhir pembatalan selesai diproses
- Titik pencetus:
  - `controllers/OAuthController.php` (run)

### oidc.claims

- Jenis: filter
- Parameter: claims, user, scopes
- Masa: Selepas claims id_token selesai dipasang; `/api/userinfo` tidak melalui cangkuk ini
- Titik pencetus:
  - `src/Oidc.php` (filter)

### userinfo.claims

- Jenis: filter
- Parameter: claims, user, scopes
- Masa: Selepas `/api/userinfo` selesai memasang claims
- Titik pencetus:
  - `controllers/ApiController.php` (filter)
