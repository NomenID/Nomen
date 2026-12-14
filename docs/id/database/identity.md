# Tabel data: login pihak ketiga

> Halaman ini dibuat oleh `code-scripts/docgen.php`; buat ulang setelah mengubah kode; perubahan manual akan ditimpa.
>
> Sumber: `database/schema.sql` dan `docs-internal/docmeta/tables.json`

## Login pihak ketiga

### identity_providers

Konfigurasi penyedia login pihak ketiga. GitHub / Google / Microsoft / CaelLabID adalah bawaan; Anda juga bisa menambahkan penyedia OAuth2 sendiri.

| Kolom | Tipe | Dapat kosong | Default | Deskripsi |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-increment |
| `slug` | VARCHAR(32) | Tidak | — | — |
| `name` | VARCHAR(64) | Tidak | — | — |
| `logo` | VARCHAR(255) | Tidak | '' | — |
| `type` | VARCHAR(16) | Tidak | oauth2 | — |
| `client_id` | VARCHAR(255) | Tidak | '' | Aplikasi pemilik (`oauth_clients.client_id`) |
| `client_secret` | VARCHAR(255) | Tidak | '' | — |
| `authorize_url` | VARCHAR(500) | Tidak | '' | — |
| `token_url` | VARCHAR(500) | Tidak | '' | — |
| `userinfo_url` | VARCHAR(500) | Tidak | '' | — |
| `emails_url` | VARCHAR(500) | Tidak | '' | — |
| `scopes` | VARCHAR(500) | Tidak | '' | — |
| `subject_field` | VARCHAR(64) | Tidak | sub | — |
| `email_field` | VARCHAR(64) | Tidak | email | — |
| `name_field` | VARCHAR(64) | Tidak | name | — |
| `avatar_field` | VARCHAR(64) | Tidak | picture | — |
| `email_verified_field` | VARCHAR(64) | Tidak | '' | — |
| `token_auth` | VARCHAR(8) | Tidak | post | — |
| `extra_authorize_params` | VARCHAR(500) | Tidak | '' | — |
| `enabled` | TINYINT(1) | Tidak | 1 | — |
| `sort_order` | INT | Tidak | 0 | — |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Waktu dibuat |
| `updated_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Waktu perubahan terakhir |

Indeks: kunci utama `PRIMARY` (id); unik `uk_identity_providers_slug` (slug)

### user_identities

Hubungan ikatan antara pengguna dan identitas pihak ketiga. Satu akun dapat terikat ke beberapa penyedia; hanya identitas dengan email terverifikasi yang otomatis digabung ke akun dengan email yang sama.

| Kolom | Tipe | Dapat kosong | Default | Deskripsi |
|---|---|---|---|---|
| `id` | BIGINT | Tidak | — | Kunci utama auto-increment |
| `user_id` | INT | Tidak | — | Akun pemilik (`users.id`) |
| `provider_id` | INT | Tidak | — | — |
| `subject` | VARCHAR(191) | Tidak | — | — |
| `email` | VARCHAR(255) | Ya | NULL | — |
| `display_name` | VARCHAR(191) | Ya | NULL | — |
| `avatar_url` | VARCHAR(500) | Ya | NULL | — |
| `raw` | MEDIUMTEXT | Ya | — | — |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Waktu dibuat |
| `updated_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Waktu perubahan terakhir |

Indeks: kunci utama `PRIMARY` (id); unik `uk_user_identities_provider_subject` (provider_id, subject); unik `uk_user_identities_user_provider` (user_id, provider_id); biasa `idx_user_identities_user` (user_id)
