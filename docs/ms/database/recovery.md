# Jadual pangkalan data: pemulihan akaun dan keluarga

> Halaman ini dijana oleh `code-scripts/docgen.php`; janakan semula selepas mengubah kod — suntingan manual akan ditimpa.
>
> Sumber: `database/schema.sql` dan `docs-internal/docmeta/tables.json`

## Pemulihan akaun dan keluarga

### account_recovery_requests

Tiket permohonan pemulihan akaun. Maklumat yang diisi oleh pengguna, bukti yang dimuat naik, keputusan semakan pentadbir dan token pemulihan sekali guna semuanya ada di sini.

| Lajur | Jenis | Boleh kosong | Lalai | Keterangan |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-inkremen |
| `unid` | CHAR(26) | Tidak | — | Pengecam luaran (ULID 26 aksara; hanya ini yang dipaparkan pada antara muka) |
| `user_id` | INT | Tidak | — | Akaun pemilik (`users.id`) |
| `username` | VARCHAR(64) | Tidak | — | — |
| `account_email` | VARCHAR(255) | Ya | NULL | — |
| `birth_date_input` | DATE | Ya | NULL | — |
| `gender_input` | VARCHAR(32) | Ya | NULL | — |
| `birth_date_match` | TINYINT(1) | Ya | NULL | — |
| `gender_match` | TINYINT(1) | Ya | NULL | — |
| `description` | TEXT | Ya | — | — |
| `contact_email` | VARCHAR(255) | Tidak | — | — |
| `status` | ENUM('PENDING','APPROVED','REJECTED','COMPLETED') | Tidak | pending | Penanda status |
| `admin_note` | TEXT | Ya | — | — |
| `skip_extra_methods` | TINYINT(1) | Tidak | 0 | — |
| `reviewed_by` | INT | Ya | NULL | — |
| `reviewed_at` | DATETIME | Ya | NULL | Masa |
| `recovery_token_hash` | CHAR(128) | Ya | NULL | — |
| `recovery_token_expires_at` | DATETIME | Ya | NULL | Masa |
| `recovery_token_used_at` | DATETIME | Ya | NULL | Masa |
| `completed_at` | DATETIME | Ya | NULL | Masa |
| `admin_email_notify_at` | DATETIME | Ya | NULL | Masa |
| `ip_address` | VARCHAR(45) | Ya | NULL | IP klien |
| `user_agent` | VARCHAR(500) | Ya | NULL | Ejen pengguna klien |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Masa dicipta |

Indeks: unik `uk_unid` (unid); kunci utama `PRIMARY` (id); biasa `idx_user` (user_id); biasa `idx_status_created` (status, created_at); biasa `idx_token` (recovery_token_hash)

### family_groups

Kumpulan keluarga. Hanya digunakan apabila ciri pilihan `guardians` diaktifkan; satu akaun bawah umur tergolong dalam satu kumpulan keluarga.

| Lajur | Jenis | Boleh kosong | Lalai | Keterangan |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-inkremen |
| `unid` | CHAR(26) | Tidak | — | Pengecam luaran (ULID 26 aksara; hanya ini yang dipaparkan pada antara muka) |
| `status` | VARCHAR(16) | Tidak | unclaimed | Penanda status |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Masa dicipta |
| `claimed_at` | DATETIME | Ya | NULL | Masa |
| `updated_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Masa pengubahsuaian terakhir |

Indeks: unik `uk_unid` (unid); kunci utama `PRIMARY` (id)

### family_members

Ahli keluarga dan hubungan penjagaan. Merekod siapa penjaga bagi siapa, sama ada jemputan diterima dan sama ada hubungan telah ditamatkan.

| Lajur | Jenis | Boleh kosong | Lalai | Keterangan |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-inkremen |
| `group_id` | INT | Tidak | — | — |
| `kind` | VARCHAR(8) | Tidak | — | — |
| `user_id` | INT | Ya | NULL | Akaun pemilik (`users.id`) |
| `email` | VARCHAR(255) | Ya | NULL | — |
| `relationship` | VARCHAR(16) | Ya | NULL | — |
| `status` | VARCHAR(16) | Tidak | — | Penanda status |
| `consent_at` | DATETIME | Ya | NULL | Masa |
| `release_requested_at` | DATETIME | Ya | NULL | Masa |
| `independent_at` | DATETIME | Ya | NULL | Masa |
| `independent_reason` | VARCHAR(16) | Ya | NULL | — |
| `left_at` | DATETIME | Ya | NULL | Masa |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Masa dicipta |
| `updated_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Masa pengubahsuaian terakhir |

Indeks: kunci utama `PRIMARY` (id); biasa `idx_group` (group_id); biasa `idx_user_kind` (user_id, kind); biasa `idx_guardian_email` (email)
