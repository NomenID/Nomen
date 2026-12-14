# config/identity-providers.php

> Halaman ini dihasilkan oleh `code-scripts/docgen.php`; buat ulang setelah mengubah kode — suntingan manual akan tertimpa.
>
> Sumber: `config/identity-providers.php`

Preset untuk masuk dengan pihak ketiga. Setiap kolom dapat diganti satu per satu di bagian admin "Metode masuk"; tabel ini hanya memuat nilai awal saat penyedia dibuat. Nama kolom sesuai dengan kunci JSON yang dikembalikan oleh userinfo masing-masing penyedia.

Total 56 item.

## github

| Kunci | Variabel lingkungan | Bawaan | Deskripsi |
|---|---|---|---|
| `github.logo` | — | /assets/providers/github.svg | URL ikon pada tombol; kosong berarti memakai huruf pertama |
| `github.name` | — | GitHub | Nama tampilan |
| `github.type` | — | oauth2 | Jenis protokol; saat ini hanya `oauth2` |
| `github.authorize_url` | — | https://github.com/login/oauth/authorize | URL halaman otorisasi; tempat browser dialihkan |
| `github.token_url` | — | https://github.com/login/oauth/access_token | URL untuk menukar token |
| `github.userinfo_url` | — | https://api.github.com/user | URL untuk mengambil data pengguna |
| `github.emails_url` | — | https://api.github.com/user/emails | URL untuk mengambil daftar email; kosong berarti tidak ditanyakan |
| `github.scopes` | — | read:user user:email | Scope yang diminta, dipisahkan spasi |
| `github.subject_field` | — | id | Kolom pada data pengguna yang dipakai sebagai ID unik |
| `github.email_field` | — | email | Kolom email |
| `github.name_field` | — | name | Kolom nama tampilan |
| `github.avatar_field` | — | avatar_url | Kolom avatar |
| `github.email_verified_field` | — | '' | Kolom "apakah email sudah terverifikasi"; kosong berarti mempercayai email yang dikembalikan penyedia |
| `github.token_auth` | — | post | Tempat menyimpan kredensial saat menukar token: `post` di badan formulir, `basic` di header Authorization |

## google

| Kunci | Variabel lingkungan | Bawaan | Deskripsi |
|---|---|---|---|
| `google.logo` | — | /assets/providers/google.svg | URL ikon pada tombol; kosong berarti memakai huruf pertama |
| `google.name` | — | Google | Nama tampilan |
| `google.type` | — | oidc | Jenis protokol; saat ini hanya `oauth2` |
| `google.authorize_url` | — | https://accounts.google.com/o/oauth2/v2/auth | URL halaman otorisasi; tempat browser dialihkan |
| `google.token_url` | — | https://oauth2.googleapis.com/token | URL untuk menukar token |
| `google.userinfo_url` | — | https://openidconnect.googleapis.com/v1/userinfo | URL untuk mengambil data pengguna |
| `google.emails_url` | — | '' | URL untuk mengambil daftar email; kosong berarti tidak ditanyakan |
| `google.scopes` | — | openid profile email | Scope yang diminta, dipisahkan spasi |
| `google.subject_field` | — | sub | Kolom pada data pengguna yang dipakai sebagai ID unik |
| `google.email_field` | — | email | Kolom email |
| `google.name_field` | — | name | Kolom nama tampilan |
| `google.avatar_field` | — | picture | Kolom avatar |
| `google.email_verified_field` | — | email_verified | Kolom "apakah email sudah terverifikasi"; kosong berarti mempercayai email yang dikembalikan penyedia |
| `google.token_auth` | — | post | Tempat menyimpan kredensial saat menukar token: `post` di badan formulir, `basic` di header Authorization |

## microsoft

| Kunci | Variabel lingkungan | Bawaan | Deskripsi |
|---|---|---|---|
| `microsoft.logo` | — | /assets/providers/microsoft.svg | URL ikon pada tombol; kosong berarti memakai huruf pertama |
| `microsoft.name` | — | Microsoft | Nama tampilan |
| `microsoft.type` | — | oidc | Jenis protokol; saat ini hanya `oauth2` |
| `microsoft.authorize_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/authorize | URL halaman otorisasi; tempat browser dialihkan |
| `microsoft.token_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/token | URL untuk menukar token |
| `microsoft.userinfo_url` | — | https://graph.microsoft.com/oidc/userinfo | URL untuk mengambil data pengguna |
| `microsoft.emails_url` | — | '' | URL untuk mengambil daftar email; kosong berarti tidak ditanyakan |
| `microsoft.scopes` | — | openid profile email | Scope yang diminta, dipisahkan spasi |
| `microsoft.subject_field` | — | sub | Kolom pada data pengguna yang dipakai sebagai ID unik |
| `microsoft.email_field` | — | email | Kolom email |
| `microsoft.name_field` | — | name | Kolom nama tampilan |
| `microsoft.avatar_field` | — | picture | Kolom avatar |
| `microsoft.email_verified_field` | — | '' | Kolom "apakah email sudah terverifikasi"; kosong berarti mempercayai email yang dikembalikan penyedia |
| `microsoft.token_auth` | — | post | Tempat menyimpan kredensial saat menukar token: `post` di badan formulir, `basic` di header Authorization |

## caellabid

| Kunci | Variabel lingkungan | Bawaan | Deskripsi |
|---|---|---|---|
| `caellabid.logo` | — | /assets/providers/caellabid.svg | URL ikon pada tombol; kosong berarti memakai huruf pertama |
| `caellabid.name` | — | CaelLabID | Nama tampilan |
| `caellabid.type` | — | oidc | Jenis protokol; saat ini hanya `oauth2` |
| `caellabid.authorize_url` | — | https://id.caellab.com/oauth/authorize | URL halaman otorisasi; tempat browser dialihkan |
| `caellabid.token_url` | — | https://id.caellab.com/oauth/token | URL untuk menukar token |
| `caellabid.userinfo_url` | — | https://id.caellab.com/api/userinfo | URL untuk mengambil data pengguna |
| `caellabid.emails_url` | — | '' | URL untuk mengambil daftar email; kosong berarti tidak ditanyakan |
| `caellabid.scopes` | — | openid profile | Scope yang diminta, dipisahkan spasi |
| `caellabid.subject_field` | — | sub | Kolom pada data pengguna yang dipakai sebagai ID unik |
| `caellabid.email_field` | — | email | Kolom email |
| `caellabid.name_field` | — | display_name | Kolom nama tampilan |
| `caellabid.avatar_field` | — | avatar | Kolom avatar |
| `caellabid.email_verified_field` | — | '' | Kolom "apakah email sudah terverifikasi"; kosong berarti mempercayai email yang dikembalikan penyedia |
| `caellabid.token_auth` | — | post | Tempat menyimpan kredensial saat menukar token: `post` di badan formulir, `basic` di header Authorization |
