# Jadual data: Kunci Bot

> Halaman ini dijana oleh `code-scripts/docgen.php`; jana semula selepas mengubah kod. Suntingan manual akan ditimpa.
>
> Sumber: `database/schema.sql` dan `docs-internal/docmeta/tables.json`

## Kunci Bot

### bot_keys

Jadual utama BotKey. Hanya menyimpan hash SHA-256 kunci asal; platform, skop, senarai putih sumber dan masa luput semuanya ada di sini. Satu kunci boleh meliputi berbilang platform serentak.

| Medan | Jenis | Boleh nol | Lalai | Penerangan |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-inkremen |
| `key_uid` | CHAR(26) | Tidak | — | Nombor pengenalan luaran (ULID 26 aksara), digunakan dalam URL dan log; tidak mendedahkan hash |
| `token_hash` | VARCHAR(128) | Tidak | — | Hash SHA-256 kunci asal; teks jelas hanya dikembalikan sekali semasa penciptaan |
| `token_prefix` | VARCHAR(16) | Tidak | — | Awalan kunci, digunakan pada halaman untuk mengenal pasti kunci yang mana; tidak terlibat dalam pengesahan |
| `user_id` | INT | Tidak | — | Akaun pemilik (`users.id`) |
| `name` | VARCHAR(80) | Tidak | — | — |
| `audience` | VARCHAR(32) | Tidak | — | Platform utama (yang pertama jika berbilang); senarai penuh lihat pada kekunci scopes |
| `scopes` | TEXT | Tidak | — | Pemetaan JSON platform → senarai skop, contoh `{"local":["site.apps.read","own"]}`; data lama ialah tatasusunan skop, ditukar mengikut audience semasa dibaca |
| `resources` | TEXT | Ya | NULL | Senarai putih sumber yang dikumpulkan mengikut platform (JSON, contoh `{"space":{"sites":["my-site"]}}`); data lama ialah `{"sites":[...]}` |
| `full_access` | TINYINT(1) | Tidak | 0 | — |
| `created_by_client_id` | VARCHAR(64) | Ya | NULL | Aplikasi OAuth yang menerbitkan kunci ini; jika tidak kosong, kunci ini hanya boleh kekal pada platform itu |
| `expires_at` | DATETIME | Tidak | — | Masa |
| `last_used_at` | DATETIME | Ya | NULL | Masa |
| `last_ip` | VARCHAR(45) | Ya | NULL | — |
| `revoked_at` | DATETIME | Ya | NULL | Masa |
| `revoked_reason` | VARCHAR(16) | Ya | NULL | `manual` = ditarik balik secara manual, `expired` = ditarik balik automatik apabila luput |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Masa penciptaan |
| `updated_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Masa pengubahsuaian terakhir |

Indeks: kunci utama `PRIMARY` (id); unik `uk_bot_keys_uid` (key_uid); unik `uk_bot_keys_hash` (token_hash); biasa `idx_bot_keys_user` (user_id); biasa `idx_bot_keys_expires` (expires_at)

### bot_approvals

Peristiwa kelulusan BotKey untuk tapak ini. Payload dan hash ditetapkan semasa penciptaan; apa yang dilaksanakan selepas kelulusan ialah kandungan ini.

| Medan | Jenis | Boleh nol | Lalai | Penerangan |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-inkremen |
| `approval_uid` | CHAR(26) | Tidak | — | — |
| `key_id` | INT | Tidak | — | — |
| `key_uid` | CHAR(26) | Tidak | — | — |
| `user_id` | INT | Tidak | — | Akaun pemilik (`users.id`) |
| `audience` | VARCHAR(32) | Tidak | — | — |
| `scope` | VARCHAR(96) | Tidak | — | — |
| `action` | VARCHAR(64) | Tidak | — | — |
| `summary` | TEXT | Tidak | — | — |
| `payload` | TEXT | Tidak | — | — |
| `payload_hash` | CHAR(64) | Tidak | — | SHA-256 bagi tindakan + kandungan input; kelulusan dan pelaksanaan kedua-duanya berpegang padanya |
| `status` | VARCHAR(16) | Tidak | pending | pending / approved / executed / rejected / expired / failed |
| `ip` | VARCHAR(45) | Ya | NULL | — |
| `user_agent` | VARCHAR(255) | Ya | NULL | UA klien |
| `expires_at` | DATETIME | Tidak | — | Masa |
| `decided_at` | DATETIME | Ya | NULL | Masa |
| `decided_ip` | VARCHAR(45) | Ya | NULL | — |
| `executed_at` | DATETIME | Ya | NULL | Masa |
| `result` | MEDIUMTEXT | Ya | NULL | — |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Masa penciptaan |

Indeks: kunci utama `PRIMARY` (id); unik `uk_bot_approvals_uid` (approval_uid); biasa `idx_bot_approvals_key` (key_id); biasa `idx_bot_approvals_user_status` (user_id, status); biasa `idx_bot_approvals_hash` (payload_hash); biasa `idx_bot_approvals_expires` (expires_at)

### bot_events

Log peristiwa ringan BotKey. Merekod panggilan kunci, kelulusan, hasil pelaksanaan dan IP sumber; kunci asal tidak disimpan dalam pangkalan data.

| Medan | Jenis | Boleh nol | Lalai | Penerangan |
|---|---|---|---|---|
| `id` | BIGINT | Tidak | — | Kunci utama auto-inkremen |
| `key_id` | INT | Ya | NULL | — |
| `key_uid` | CHAR(26) | Ya | NULL | — |
| `user_id` | INT | Ya | NULL | Akaun pemilik (`users.id`) |
| `audience` | VARCHAR(32) | Tidak | '' | — |
| `scope` | VARCHAR(96) | Tidak | '' | — |
| `action` | VARCHAR(64) | Tidak | '' | — |
| `status` | VARCHAR(16) | Tidak | '' | Penanda status |
| `detail` | TEXT | Ya | NULL | — |
| `ip` | VARCHAR(45) | Ya | NULL | — |
| `user_agent` | VARCHAR(255) | Ya | NULL | UA klien |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Masa penciptaan |

Indeks: kunci utama `PRIMARY` (id); biasa `idx_bot_events_user` (user_id); biasa `idx_bot_events_key` (key_id); biasa `idx_bot_events_created` (created_at)
