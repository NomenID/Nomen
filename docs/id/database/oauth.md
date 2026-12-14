# Tabel data: OAuth dan platform terbuka

> Halaman ini dibuat oleh `code-scripts/docgen.php`; setelah mengubah kode, buat ulang saja — perubahan manual akan tertimpa.
>
> Sumber: `database/schema.sql` dan `docs-internal/docmeta/tables.json`

## OAuth dan platform terbuka

### oauth_clients

Aplikasi OAuth. `client_id` / `client_secret`, daftar putih callback, scope yang diizinkan, dan developer pemilik semuanya ada di tabel ini.

| Kolom | Tipe | Boleh null | Default | Keterangan |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-increment |
| `client_id` | VARCHAR(64) | Tidak | — | Pengenal aplikasi publik, muncul di tautan otorisasi |
| `client_secret` | VARCHAR(128) | Tidak | — | Rahasia aplikasi; hanya hash yang disimpan; ditampilkan sekali kepada pemilik situs saat pembuatan |
| `client_type` | VARCHAR(20) | Tidak | confidential | — |
| `pkce_required` | TINYINT(1) | Tidak | 0 | — |
| `name` | VARCHAR(128) | Tidak | — | — |
| `icon` | VARCHAR(255) | Ya | NULL | — |
| `description` | TEXT | Ya | — | — |
| `homepage_url` | VARCHAR(512) | Ya | NULL | — |
| `logo_url` | VARCHAR(512) | Ya | NULL | — |
| `redirect_uris` | TEXT | Tidak | — | Daftar putih URL callback; beberapa entri dipisahkan dengan baris baru dan harus identik byte demi byte |
| `scopes` | VARCHAR(512) | Tidak | openid profile email | — |
| `owner_id` | INT | Ya | NULL | — |
| `developer_id` | INT | Ya | NULL | Developer pemilik (`developers.id`) |
| `created_by_bot_key` | CHAR(26) | Ya | NULL | BotKey yang membuatnya (menyimpan `bot_keys.key_uid`); konten yang dibuat oleh BotKey ini diklaim olehnya |
| `status` | TINYINT(1) | Tidak | 1 | Penanda status |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Waktu pembuatan |
| `updated_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Waktu perubahan terakhir |

Indeks: kunci utama `PRIMARY` (id); unik `client_id` (client_id); biasa `idx_client_id` (client_id); biasa `owner_id` (owner_id); biasa `idx_developer_id` (developer_id)

### oauth_authorization_codes

Kode otorisasi sekali pakai. Berlaku 10 menit; langsung tidak berlaku saat ditukar dengan token; satu kode hanya bisa dipakai sekali.

| Kolom | Tipe | Boleh null | Default | Keterangan |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-increment |
| `code` | VARCHAR(128) | Tidak | — | — |
| `client_id` | VARCHAR(64) | Tidak | — | Aplikasi pemilik (`oauth_clients.client_id`) |
| `user_id` | INT | Tidak | — | Akun pemilik (`users.id`) |
| `redirect_uri` | VARCHAR(512) | Tidak | — | — |
| `scopes` | VARCHAR(512) | Tidak | — | — |
| `code_challenge` | VARCHAR(256) | Ya | NULL | — |
| `code_challenge_method` | VARCHAR(10) | Ya | NULL | — |
| `nonce` | VARCHAR(255) | Ya | NULL | — |
| `expires_at` | DATETIME | Tidak | — | Waktu |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Waktu pembuatan |

Indeks: kunci utama `PRIMARY` (id); unik `code` (code); biasa `idx_code` (code); biasa `idx_expires` (expires_at); biasa `client_id` (client_id); biasa `user_id` (user_id)

### oauth_access_tokens

Token akses yang sudah diterbitkan. Hanya hash yang ada di tabel; teks asli hanya dikembalikan ke aplikasi sekali, saat penerbitan.

| Kolom | Tipe | Boleh null | Default | Keterangan |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-increment |
| `token_hash` | VARCHAR(128) | Tidak | — | — |
| `client_id` | VARCHAR(64) | Tidak | — | Aplikasi pemilik (`oauth_clients.client_id`) |
| `user_id` | INT | Tidak | — | Akun pemilik (`users.id`) |
| `scopes` | VARCHAR(512) | Tidak | — | — |
| `expires_at` | DATETIME | Tidak | — | Waktu |
| `revoked` | TINYINT(1) | Tidak | 0 | — |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Waktu pembuatan |

Indeks: kunci utama `PRIMARY` (id); unik `token_hash` (token_hash); biasa `idx_token_hash` (token_hash); biasa `idx_expires` (expires_at); biasa `client_id` (client_id); biasa `user_id` (user_id)

### oauth_refresh_tokens

Token penyegar. Sama, hanya hash yang disimpan; sekali disegarkan yang lama langsung tidak berlaku dan yang baru diterbitkan.

| Kolom | Tipe | Boleh null | Default | Keterangan |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-increment |
| `token_hash` | VARCHAR(128) | Tidak | — | — |
| `access_token_id` | INT | Tidak | — | — |
| `client_id` | VARCHAR(64) | Tidak | — | Aplikasi pemilik (`oauth_clients.client_id`) |
| `user_id` | INT | Tidak | — | Akun pemilik (`users.id`) |
| `scopes` | VARCHAR(512) | Tidak | — | — |
| `expires_at` | DATETIME | Tidak | — | Waktu |
| `revoked` | TINYINT(1) | Tidak | 0 | — |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Waktu pembuatan |

Indeks: kunci utama `PRIMARY` (id); unik `token_hash` (token_hash); biasa `idx_token_hash` (token_hash); biasa `access_token_id` (access_token_id); biasa `client_id` (client_id); biasa `user_id` (user_id)

### developers

Profil developer aplikasi. Di platform terbuka, satu developer dapat memiliki banyak aplikasi; aplikasi menunjuk kembali ke developer melalui `developer_id`.

| Kolom | Tipe | Boleh null | Default | Keterangan |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-increment |
| `user_id` | INT | Tidak | — | Akun pemilik (`users.id`) |
| `name` | VARCHAR(128) | Tidak | — | — |
| `icon` | VARCHAR(255) | Ya | NULL | — |
| `api_token_hash` | VARCHAR(128) | Ya | NULL | — |
| `status` | TINYINT(1) | Tidak | 1 | Penanda status |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Waktu pembuatan |
| `updated_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Waktu perubahan terakhir |

Indeks: kunci utama `PRIMARY` (id); unik `uk_user` (user_id)

### user_authorizations

Catatan otorisasi pengguna terhadap aplikasi. Dipakai untuk menilai "sudah diotorisasi jadi tidak perlu konfirmasi lagi", dan memungkinkan pengguna mencabutnya di halaman pengaturan.

| Kolom | Tipe | Boleh null | Default | Keterangan |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-increment |
| `user_id` | INT | Tidak | — | Akun pemilik (`users.id`) |
| `client_id` | VARCHAR(64) | Tidak | — | Aplikasi pemilik (`oauth_clients.client_id`) |
| `scopes` | VARCHAR(512) | Tidak | — | — |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Waktu pembuatan |
| `updated_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Waktu perubahan terakhir |

Indeks: kunci utama `PRIMARY` (id); unik `uk_user_client` (user_id, client_id); biasa `client_id` (client_id)

### user_app_subjects

Pemetaan sub tingkat aplikasi. `sub` OIDC dibuat per aplikasi; orang yang sama mendapatkan nilai berbeda di aplikasi yang berbeda.

| Kolom | Tipe | Boleh null | Default | Keterangan |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-increment |
| `user_id` | INT | Tidak | — | Akun pemilik (`users.id`) |
| `client_id` | VARCHAR(64) | Tidak | — | Aplikasi pemilik (`oauth_clients.client_id`) |
| `subject_id` | VARCHAR(64) | Tidak | — | Nomor pengguna yang terlihat oleh aplikasi tersebut; unik secara global dan tidak berubah saat akun diganti nama |
| `created_at` | TIMESTAMP | Ya | CURRENT_TIMESTAMP | Waktu pembuatan |

Indeks: kunci utama `PRIMARY` (id); unik `uq_user_client` (user_id, client_id); unik `uq_subject` (subject_id); biasa `client_id` (client_id)