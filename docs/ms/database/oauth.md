# Jadual data: OAuth dan platform terbuka

> Halaman ini dijana oleh `code-scripts/docgen.php`; selepas mengubah kod, jana semula sahaja — suntingan manual akan ditimpa.
>
> Sumber: `database/schema.sql` dan `docs-internal/docmeta/tables.json`

## OAuth dan platform terbuka

### oauth_clients

Aplikasi OAuth. `client_id` / `client_secret`, senarai putih panggilan balik, skop yang dibenarkan dan pembangun pemilik semuanya ada dalam jadual ini.

| Medan | Jenis | Boleh NULL | Pralalai | Keterangan |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-increment |
| `client_id` | VARCHAR(64) | Tidak | — | Pengecam aplikasi awam, muncul dalam pautan pemberian kuasa |
| `client_secret` | VARCHAR(128) | Tidak | — | Rahsia aplikasi; hanya hash yang disimpan; dipaparkan sekali kepada pemilik laman semasa penciptaan |
| `client_type` | VARCHAR(20) | Tidak | confidential | — |
| `pkce_required` | TINYINT(1) | Tidak | 0 | — |
| `name` | VARCHAR(128) | Tidak | — | — |
| `icon` | VARCHAR(255) | Ya | NULL | — |
| `description` | TEXT | Ya | — | — |
| `homepage_url` | VARCHAR(512) | Ya | NULL | — |
| `logo_url` | VARCHAR(512) | Ya | NULL | — |
| `redirect_uris` | TEXT | Tidak | — | Senarai putih URL panggilan balik; berbilang entri dipisahkan dengan baris baharu dan mesti padan bait demi bait |
| `scopes` | VARCHAR(512) | Tidak | openid profile email | — |
| `owner_id` | INT | Ya | NULL | — |
| `developer_id` | INT | Ya | NULL | Pembangun pemilik (`developers.id`) |
| `created_by_bot_key` | CHAR(26) | Ya | NULL | BotKey yang menciptanya (menyimpan `bot_keys.key_uid`); kandungan yang dicipta oleh BotKey ini diakui olehnya |
| `status` | TINYINT(1) | Tidak | 1 | Penanda status |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Masa penciptaan |
| `updated_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Masa pengubahsuaian terakhir |

Indeks: kunci utama `PRIMARY` (id); unik `client_id` (client_id); biasa `idx_client_id` (client_id); biasa `owner_id` (owner_id); biasa `idx_developer_id` (developer_id)

### oauth_authorization_codes

Kod pemberian kuasa sekali guna. Sah selama 10 minit; terus terbatal apabila ditukar dengan token; satu kod hanya boleh digunakan sekali.

| Medan | Jenis | Boleh NULL | Pralalai | Keterangan |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-increment |
| `code` | VARCHAR(128) | Tidak | — | — |
| `client_id` | VARCHAR(64) | Tidak | — | Aplikasi pemilik (`oauth_clients.client_id`) |
| `user_id` | INT | Tidak | — | Akaun pemilik (`users.id`) |
| `redirect_uri` | VARCHAR(512) | Tidak | — | — |
| `scopes` | VARCHAR(512) | Tidak | — | — |
| `code_challenge` | VARCHAR(256) | Ya | NULL | — |
| `code_challenge_method` | VARCHAR(10) | Ya | NULL | — |
| `nonce` | VARCHAR(255) | Ya | NULL | — |
| `expires_at` | DATETIME | Tidak | — | Masa |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Masa penciptaan |

Indeks: kunci utama `PRIMARY` (id); unik `code` (code); biasa `idx_code` (code); biasa `idx_expires` (expires_at); biasa `client_id` (client_id); biasa `user_id` (user_id)

### oauth_access_tokens

Token akses yang telah diterbitkan. Hanya hash yang ada dalam jadual; teks biasa hanya dikembalikan kepada aplikasi sekali, semasa penerbitan.

| Medan | Jenis | Boleh NULL | Pralalai | Keterangan |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-increment |
| `token_hash` | VARCHAR(128) | Tidak | — | — |
| `client_id` | VARCHAR(64) | Tidak | — | Aplikasi pemilik (`oauth_clients.client_id`) |
| `user_id` | INT | Tidak | — | Akaun pemilik (`users.id`) |
| `scopes` | VARCHAR(512) | Tidak | — | — |
| `expires_at` | DATETIME | Tidak | — | Masa |
| `revoked` | TINYINT(1) | Tidak | 0 | — |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Masa penciptaan |

Indeks: kunci utama `PRIMARY` (id); unik `token_hash` (token_hash); biasa `idx_token_hash` (token_hash); biasa `idx_expires` (expires_at); biasa `client_id` (client_id); biasa `user_id` (user_id)

### oauth_refresh_tokens

Token muat semula. Begitu juga, hanya hash yang disimpan; sekali dimuat semula, yang lama terus terbatal dan yang baharu diterbitkan.

| Medan | Jenis | Boleh NULL | Pralalai | Keterangan |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-increment |
| `token_hash` | VARCHAR(128) | Tidak | — | — |
| `access_token_id` | INT | Tidak | — | — |
| `client_id` | VARCHAR(64) | Tidak | — | Aplikasi pemilik (`oauth_clients.client_id`) |
| `user_id` | INT | Tidak | — | Akaun pemilik (`users.id`) |
| `scopes` | VARCHAR(512) | Tidak | — | — |
| `expires_at` | DATETIME | Tidak | — | Masa |
| `revoked` | TINYINT(1) | Tidak | 0 | — |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Masa penciptaan |

Indeks: kunci utama `PRIMARY` (id); unik `token_hash` (token_hash); biasa `idx_token_hash` (token_hash); biasa `access_token_id` (access_token_id); biasa `client_id` (client_id); biasa `user_id` (user_id)

### developers

Profil pembangun aplikasi. Dalam platform terbuka, seorang pembangun boleh memiliki berbilang aplikasi; aplikasi menunjuk kembali kepadanya melalui `developer_id`.

| Medan | Jenis | Boleh NULL | Pralalai | Keterangan |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-increment |
| `user_id` | INT | Tidak | — | Akaun pemilik (`users.id`) |
| `name` | VARCHAR(128) | Tidak | — | — |
| `icon` | VARCHAR(255) | Ya | NULL | — |
| `api_token_hash` | VARCHAR(128) | Ya | NULL | — |
| `status` | TINYINT(1) | Tidak | 1 | Penanda status |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Masa penciptaan |
| `updated_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Masa pengubahsuaian terakhir |

Indeks: kunci utama `PRIMARY` (id); unik `uk_user` (user_id)

### user_authorizations

Rekod pemberian kuasa pengguna kepada aplikasi. Digunakan untuk menilai "sudah diberi kuasa maka tidak perlu disahkan semula", dan membolehkan pengguna menarik baliknya di halaman tetapan.

| Medan | Jenis | Boleh NULL | Pralalai | Keterangan |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-increment |
| `user_id` | INT | Tidak | — | Akaun pemilik (`users.id`) |
| `client_id` | VARCHAR(64) | Tidak | — | Aplikasi pemilik (`oauth_clients.client_id`) |
| `scopes` | VARCHAR(512) | Tidak | — | — |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Masa penciptaan |
| `updated_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Masa pengubahsuaian terakhir |

Indeks: kunci utama `PRIMARY` (id); unik `uk_user_client` (user_id, client_id); biasa `client_id` (client_id)

### user_app_subjects

Pemetaan sub peringkat aplikasi. `sub` OIDC dijana mengikut aplikasi; orang yang sama mendapat nilai berbeza dalam aplikasi yang berbeza.

| Medan | Jenis | Boleh NULL | Pralalai | Keterangan |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-increment |
| `user_id` | INT | Tidak | — | Akaun pemilik (`users.id`) |
| `client_id` | VARCHAR(64) | Tidak | — | Aplikasi pemilik (`oauth_clients.client_id`) |
| `subject_id` | VARCHAR(64) | Tidak | — | Nombor pengguna yang dilihat oleh aplikasi tersebut; unik di peringkat global dan tidak berubah apabila akaun ditukar nama |
| `created_at` | TIMESTAMP | Ya | CURRENT_TIMESTAMP | Masa penciptaan |

Indeks: kunci utama `PRIMARY` (id); unik `uq_user_client` (user_id, client_id); unik `uq_subject` (subject_id); biasa `client_id` (client_id)