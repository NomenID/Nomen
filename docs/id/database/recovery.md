# Tabel basis data: pemulihan akun dan keluarga

> Halaman ini dibuat oleh `code-scripts/docgen.php`; buat ulang setelah mengubah kode — perubahan manual akan ditimpa.
>
> Sumber: `database/schema.sql` dan `docs-internal/docmeta/tables.json`

## Pemulihan akun dan keluarga

### account_recovery_requests

Tiket permohonan pemulihan akun. Data yang diisi pengguna, bukti yang diunggah, hasil peninjauan admin, dan token pemulihan sekali pakai semuanya ada di sini.

| Kolom | Tipe | Dapat kosong | Bawaan | Deskripsi |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-increment |
| `unid` | CHAR(26) | Tidak | — | Identitas publik (ULID 26 karakter; hanya ini yang ditampilkan di antarmuka) |
| `user_id` | INT | Tidak | — | Akun pemilik (`users.id`) |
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
| `reviewed_at` | DATETIME | Ya | NULL | Waktu |
| `recovery_token_hash` | CHAR(128) | Ya | NULL | — |
| `recovery_token_expires_at` | DATETIME | Ya | NULL | Waktu |
| `recovery_token_used_at` | DATETIME | Ya | NULL | Waktu |
| `completed_at` | DATETIME | Ya | NULL | Waktu |
| `admin_email_notify_at` | DATETIME | Ya | NULL | Waktu |
| `ip_address` | VARCHAR(45) | Ya | NULL | IP klien |
| `user_agent` | VARCHAR(500) | Ya | NULL | User agent klien |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Waktu dibuat |

Indeks: unik `uk_unid` (unid); kunci utama `PRIMARY` (id); biasa `idx_user` (user_id); biasa `idx_status_created` (status, created_at); biasa `idx_token` (recovery_token_hash)

### family_groups

Grup keluarga. Hanya dipakai saat fitur opsional `guardians` diaktifkan; satu akun anak di bawah umur termasuk ke dalam satu grup keluarga.

| Kolom | Tipe | Dapat kosong | Bawaan | Deskripsi |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-increment |
| `unid` | CHAR(26) | Tidak | — | Identitas publik (ULID 26 karakter; hanya ini yang ditampilkan di antarmuka) |
| `status` | VARCHAR(16) | Tidak | unclaimed | Penanda status |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Waktu dibuat |
| `claimed_at` | DATETIME | Ya | NULL | Waktu |
| `updated_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Waktu perubahan terakhir |

Indeks: unik `uk_unid` (unid); kunci utama `PRIMARY` (id)

### family_members

Anggota keluarga dan hubungan perwalian. Mencatat siapa wali bagi siapa, apakah undangan diterima, dan apakah hubungan telah berakhir.

| Kolom | Tipe | Dapat kosong | Bawaan | Deskripsi |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-increment |
| `group_id` | INT | Tidak | — | — |
| `kind` | VARCHAR(8) | Tidak | — | — |
| `user_id` | INT | Ya | NULL | Akun pemilik (`users.id`) |
| `email` | VARCHAR(255) | Ya | NULL | — |
| `relationship` | VARCHAR(16) | Ya | NULL | — |
| `status` | VARCHAR(16) | Tidak | — | Penanda status |
| `consent_at` | DATETIME | Ya | NULL | Waktu |
| `release_requested_at` | DATETIME | Ya | NULL | Waktu |
| `independent_at` | DATETIME | Ya | NULL | Waktu |
| `independent_reason` | VARCHAR(16) | Ya | NULL | — |
| `left_at` | DATETIME | Ya | NULL | Waktu |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Waktu dibuat |
| `updated_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Waktu perubahan terakhir |

Indeks: kunci utama `PRIMARY` (id); biasa `idx_group` (group_id); biasa `idx_user_kind` (user_id, kind); biasa `idx_guardian_email` (email)
