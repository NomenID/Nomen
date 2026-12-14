# Tabel data: kunci Bot

> Halaman ini dibuat oleh `code-scripts/docgen.php`; buat ulang setelah mengubah kode; perubahan manual akan ditimpa.
>
> Sumber: `database/schema.sql` dan `docs-internal/docmeta/tables.json`

## Kunci Bot

### bot_keys

Tabel utama BotKey. Hanya menyimpan hash SHA-256 dari kunci asli; platform, scope, daftar putih sumber daya, dan waktu kedaluwarsa semuanya ada di sini. Satu kunci dapat mencakup beberapa platform sekaligus.

| Kolom | Tipe | Dapat null | Default | Keterangan |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama bertambah otomatis |
| `key_uid` | CHAR(26) | Tidak | — | Identitas publik (ULID 26 karakter), dipakai di alamat dan log; tidak memaparkan hash |
| `token_hash` | VARCHAR(128) | Tidak | — | Hash SHA-256 dari kunci asli; teks asli hanya dikembalikan sekali, saat dibuat |
| `token_prefix` | VARCHAR(16) | Tidak | — | Awalan kunci, dipakai di halaman untuk mengenali kunci yang mana; tidak ikut validasi |
| `user_id` | INT | Tidak | — | Akun pemilik (`users.id`) |
| `name` | VARCHAR(80) | Tidak | — | — |
| `audience` | VARCHAR(32) | Tidak | — | Platform utama (yang pertama jika ada beberapa); daftar lengkap lihat kunci-kunci scopes |
| `scopes` | TEXT | Tidak | — | Pemetaan JSON platform → daftar scope, mis. `{"local":["site.apps.read","own"]}`; data lama berupa array scope, dinormalkan berdasarkan audience saat dibaca |
| `resources` | TEXT | Ya | NULL | Daftar putih sumber daya yang dikelompokkan per platform (JSON, mis. `{"space":{"sites":["my-site"]}}`); data lama berupa `{"sites":[...]}` |
| `full_access` | TINYINT(1) | Tidak | 0 | — |
| `created_by_client_id` | VARCHAR(64) | Ya | NULL | Aplikasi OAuth mana yang menerbitkannya; jika tidak kosong, kunci ini hanya boleh berada di platform tersebut |
| `expires_at` | DATETIME | Tidak | — | Waktu |
| `last_used_at` | DATETIME | Ya | NULL | Waktu |
| `last_ip` | VARCHAR(45) | Ya | NULL | — |
| `revoked_at` | DATETIME | Ya | NULL | Waktu |
| `revoked_reason` | VARCHAR(16) | Ya | NULL | `manual` = dicabut manual, `expired` = dicabut otomatis saat kedaluwarsa |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Waktu pembuatan |
| `updated_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Waktu perubahan terakhir |

Indeks: kunci utama `PRIMARY` (id); unik `uk_bot_keys_uid` (key_uid); unik `uk_bot_keys_hash` (token_hash); biasa `idx_bot_keys_user` (user_id); biasa `idx_bot_keys_expires` (expires_at)

### bot_approvals

Peristiwa persetujuan BotKey di situs ini. Payload dan hash ditetapkan saat dibuat; setelah disetujui, yang dieksekusi persis versi ini.

| Kolom | Tipe | Dapat null | Default | Keterangan |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama bertambah otomatis |
| `approval_uid` | CHAR(26) | Tidak | — | — |
| `key_id` | INT | Tidak | — | — |
| `key_uid` | CHAR(26) | Tidak | — | — |
| `user_id` | INT | Tidak | — | Akun pemilik (`users.id`) |
| `audience` | VARCHAR(32) | Tidak | — | — |
| `scope` | VARCHAR(96) | Tidak | — | — |
| `action` | VARCHAR(64) | Tidak | — | — |
| `summary` | TEXT | Tidak | — | — |
| `payload` | TEXT | Tidak | — | — |
| `payload_hash` | CHAR(64) | Tidak | — | SHA-256 dari aksi ditambah konten masukan; persetujuan dan eksekusi sama-sama berpatokan padanya |
| `status` | VARCHAR(16) | Tidak | pending | pending / approved / executed / rejected / expired / failed |
| `ip` | VARCHAR(45) | Ya | NULL | — |
| `user_agent` | VARCHAR(255) | Ya | NULL | UA klien |
| `expires_at` | DATETIME | Tidak | — | Waktu |
| `decided_at` | DATETIME | Ya | NULL | Waktu |
| `decided_ip` | VARCHAR(45) | Ya | NULL | — |
| `executed_at` | DATETIME | Ya | NULL | Waktu |
| `result` | MEDIUMTEXT | Ya | NULL | — |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Waktu pembuatan |

Indeks: kunci utama `PRIMARY` (id); unik `uk_bot_approvals_uid` (approval_uid); biasa `idx_bot_approvals_key` (key_id); biasa `idx_bot_approvals_user_status` (user_id, status); biasa `idx_bot_approvals_hash` (payload_hash); biasa `idx_bot_approvals_expires` (expires_at)

### bot_events

Log peristiwa ringan BotKey. Mencatat pemanggilan kunci, persetujuan, hasil eksekusi, dan IP sumber; kunci asli tidak pernah disimpan ke database.

| Kolom | Tipe | Dapat null | Default | Keterangan |
|---|---|---|---|---|
| `id` | BIGINT | Tidak | — | Kunci utama bertambah otomatis |
| `key_id` | INT | Ya | NULL | — |
| `key_uid` | CHAR(26) | Ya | NULL | — |
| `user_id` | INT | Ya | NULL | Akun pemilik (`users.id`) |
| `audience` | VARCHAR(32) | Tidak | '' | — |
| `scope` | VARCHAR(96) | Tidak | '' | — |
| `action` | VARCHAR(64) | Tidak | '' | — |
| `status` | VARCHAR(16) | Tidak | '' | Penanda status |
| `detail` | TEXT | Ya | NULL | — |
| `ip` | VARCHAR(45) | Ya | NULL | — |
| `user_agent` | VARCHAR(255) | Ya | NULL | UA klien |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Waktu pembuatan |

Indeks: kunci utama `PRIMARY` (id); biasa `idx_bot_events_user` (user_id); biasa `idx_bot_events_key` (key_id); biasa `idx_bot_events_created` (created_at)
