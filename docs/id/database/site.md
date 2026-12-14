# Tabel data: situs dan konten

> Halaman ini dihasilkan oleh `code-scripts/docgen.php`; buat ulang setelah mengubah kode — perubahan manual akan ditimpa.
>
> Sumber: `database/schema.sql` dan `docs-internal/docmeta/tables.json`

## Situs dan konten

### site_settings

Pengaturan situs yang dapat diubah dari halaman "Pengaturan" di panel admin. Disimpan sebagai pasangan kunci-nilai, menimpa nilai default dengan nama yang sama di `config/`.

| Bidang | Tipe | Boleh null | Default | Deskripsi |
|---|---|---|---|---|
| `k` | VARCHAR(64) | Tidak | — | — |
| `v` | TEXT | Tidak | — | — |

Indeks: kunci utama `PRIMARY` (k)

### app_meta

Metadata situs. Mencatat versi terpasang dan status peningkatan; `php bin/nomen upgrade` menggunakannya untuk menentukan apakah ada migrasi yang perlu dijalankan.

| Bidang | Tipe | Boleh null | Default | Deskripsi |
|---|---|---|---|---|
| `k` | VARCHAR(64) | Tidak | — | — |
| `v` | TEXT | Tidak | — | — |

Indeks: kunci utama `PRIMARY` (k)

### activity_logs

Log aktivitas. Login, perubahan kata sandi, dan tindakan panel admin semuanya dicatat di sini; panel admin menampilkannya berdasarkan UNID, dan plugin menulis melalui `ActivityLog::record`.

| Bidang | Tipe | Boleh null | Default | Deskripsi |
|---|---|---|---|---|
| `id` | BIGINT | Tidak | — | kunci utama auto-increment |
| `unid` | CHAR(26) | Tidak | — | ID eksternal (ULID 26 karakter; hanya ini yang ditampilkan di antarmuka) |
| `actor_type` | ENUM('USER','ADMIN','SYSTEM') | Tidak | user | — |
| `actor_id` | INT | Ya | NULL | — |
| `actor_username` | VARCHAR(64) | Ya | NULL | — |
| `action` | VARCHAR(64) | Tidak | — | — |
| `category` | VARCHAR(32) | Tidak | — | — |
| `level` | VARCHAR(16) | Tidak | blue | — |
| `target_type` | VARCHAR(32) | Ya | NULL | — |
| `target_id` | VARCHAR(64) | Ya | NULL | — |
| `target_name` | VARCHAR(255) | Ya | NULL | — |
| `summary` | VARCHAR(255) | Ya | NULL | — |
| `changes` | MEDIUMTEXT | Ya | — | — |
| `ip_address` | VARCHAR(45) | Ya | NULL | IP klien |
| `user_agent` | VARCHAR(500) | Ya | NULL | UA klien |
| `device_name` | VARCHAR(100) | Ya | NULL | — |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | waktu pembuatan |

Indeks: unik `uk_unid` (unid); kunci utama `PRIMARY` (id); biasa `idx_actor` (actor_type, actor_id, created_at); biasa `idx_action` (action, created_at); biasa `idx_category` (category, created_at); biasa `idx_level` (level, created_at); biasa `idx_created` (created_at)

### notifications

Notifikasi dalam situs. `notification.created` hanya terpicu setelah baris disimpan; apakah email terkirim ditentukan oleh sakelar per kategori milik pengguna.

| Bidang | Tipe | Boleh null | Default | Deskripsi |
|---|---|---|---|---|
| `id` | BIGINT | Tidak | — | kunci utama auto-increment |
| `user_id` | INT | Tidak | — | akun pemilik (`users.id`) |
| `category` | VARCHAR(20) | Tidak | — | — |
| `title` | VARCHAR(190) | Tidak | — | — |
| `body` | TEXT | Tidak | — | — |
| `link` | VARCHAR(500) | Ya | NULL | — |
| `link_text` | VARCHAR(50) | Ya | NULL | — |
| `dedupe_key` | VARCHAR(64) | Ya | NULL | — |
| `email_sent_at` | DATETIME | Ya | NULL | waktu |
| `read_at` | DATETIME | Ya | NULL | waktu |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | waktu pembuatan |

Indeks: kunci utama `PRIMARY` (id); unik `uk_user_dedupe` (user_id, dedupe_key); biasa `idx_user_read` (user_id, read_at)

### user_notification_settings

Sakelar kategori notifikasi. Tidak ada catatan berarti semuanya memakai nilai default; satu baris hanya disimpan untuk kategori yang diubah pengguna.

| Bidang | Tipe | Boleh null | Default | Deskripsi |
|---|---|---|---|---|
| `user_id` | INT | Tidak | — | akun pemilik (`users.id`) |
| `notify_system_important` | TINYINT | Tidak | 1 | — |
| `notify_system_general` | TINYINT | Tidak | 0 | — |
| `notify_system_interact` | TINYINT | Tidak | 0 | — |
| `updated_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | waktu perubahan terakhir |

Indeks: kunci utama `PRIMARY` (user_id)

### cache_items

Tabel untuk driver cache basis data. Saat Redis tidak dikonfigurasi, cache disimpan di sini, menyimpan waktu kedaluwarsa dan nilai terserialisasi per kunci.

| Bidang | Tipe | Boleh null | Default | Deskripsi |
|---|---|---|---|---|
| `k` | VARCHAR(191) | Tidak | — | — |
| `v` | MEDIUMTEXT | Tidak | — | — |
| `expires_at` | INT | Tidak | — | waktu |

Indeks: kunci utama `PRIMARY` (k); biasa `idx_expires_at` (expires_at)

### scheduled_tasks

Status eksekusi tugas terjadwal. Satu baris per tugas, mencatat interval, waktu eksekusi berikutnya, kunci kepemilikan, dan hasil terakhir; semua kolom waktu berupa timestamp Unix.

| Bidang | Tipe | Boleh null | Default | Deskripsi |
|---|---|---|---|---|
| `name` | VARCHAR(64) | Tidak | — | ID tugas; yang inti adalah `core.tick`, plugin menggunakan `slug.name` |
| `interval_seconds` | INT | Tidak | 300 | Interval yang dideklarasikan tugas; hanya untuk tampilan panel admin — waktu eksekusi sebenarnya ditentukan oleh `next_run_at` |
| `next_run_at` | BIGINT | Tidak | 0 | Waktu jatuh tempo berikutnya; 0 berarti berjalan pada detak jantung (heartbeat) berikutnya |
| `running_until` | BIGINT | Tidak | 0 | Waktu kedaluwarsa kunci kepemilikan; 0 berarti kosong (idle) |
| `last_run_at` | BIGINT | Tidak | 0 | Waktu eksekusi terakhir dimulai |
| `last_finished_at` | BIGINT | Tidak | 0 | Waktu eksekusi terakhir selesai |
| `last_status` | VARCHAR(16) | Tidak | '' | `running` / `ok` / `error` |
| `last_error` | VARCHAR(1000) | Tidak | '' | Pesan kesalahan dari kegagalan terakhir; dikosongkan saat berhasil |
| `failures` | INT | Tidak | 0 | Jumlah kegagalan beruntun; direset ke nol setelah satu keberhasilan |

Indeks: kunci utama `PRIMARY` (name)

### scheduled_queue

Antrean tugas sekali jalan. `Schedule::soon()` menulis ID tugas, payload, dan waktu jatuh tempo ke sini; detak jantung berikutnya mengeksekusinya. Callback terdaftar di `schedule.handlers`; closure tidak disimpan.

| Bidang | Tipe | Boleh null | Default | Deskripsi |
|---|---|---|---|---|
| `id` | BIGINT | Tidak | — | kunci utama auto-increment |
| `task` | VARCHAR(64) | Tidak | — | ID tugas antrean, sesuai dengan callback yang terdaftar di `schedule.handlers` |
| `payload` | MEDIUMTEXT | Tidak | — | String JSON; data yang diterima callback |
| `due_at` | BIGINT | Tidak | 0 | Waktu jatuh tempo, timestamp Unix |
| `created_at` | BIGINT | Tidak | 0 | waktu masuk antrean |
| `claimed_until` | BIGINT | Tidak | 0 | Waktu kedaluwarsa kunci eksekusi; 0 berarti kosong (idle) |
| `status` | VARCHAR(16) | Tidak | queued | `queued` / `running` / `ok` / `skipped` / `error` |
| `error` | VARCHAR(1000) | Tidak | '' | Pesan kesalahan dari kegagalan terakhir |
| `finished_at` | BIGINT | Tidak | 0 | Waktu selesai; 0 berarti belum selesai |

Indeks: kunci utama `PRIMARY` (id); biasa `idx_scheduled_queue_due` (status, due_at); biasa `idx_scheduled_queue_task` (task)

### scheduled_runs

Apa yang baru saja dijalankan penjadwal. Tugas biasa dan tugas antrean masing-masing dicatat satu baris; `Schedule::recentRuns()` dan `Schedule::running()` membaca tabel ini. Catatan yang lebih dari 7 hari dibersihkan oleh detak jantung.

| Bidang | Tipe | Boleh null | Default | Deskripsi |
|---|---|---|---|---|
| `id` | BIGINT | Tidak | — | kunci utama auto-increment |
| `task` | VARCHAR(64) | Tidak | — | ID tugas |
| `kind` | VARCHAR(16) | Tidak | task | `task` (tugas biasa) / `queue` (tugas antrean sekali jalan) |
| `started_at` | BIGINT | Tidak | 0 | waktu mulai |
| `finished_at` | BIGINT | Tidak | 0 | Waktu selesai; 0 berarti masih berjalan |
| `status` | VARCHAR(16) | Tidak | '' | `running` / `ok` / `skipped` / `error` |
| `output` | VARCHAR(1000) | Tidak | '' | Pesan kegagalan ditambah durasi; saat berhasil hanya durasi |

Indeks: kunci utama `PRIMARY` (id); biasa `idx_scheduled_runs_started` (started_at); biasa `idx_scheduled_runs_open` (finished_at)

### plugin_migrations

Catatan eksekusi migrasi plugin. `php bin/nomen plugins migrate` memeriksa berdasarkan tabel dan nama file mana yang sudah dijalankan.

| Bidang | Tipe | Boleh null | Default | Deskripsi |
|---|---|---|---|---|
| `plugin` | VARCHAR(64) | Tidak | — | — |
| `filename` | VARCHAR(191) | Tidak | — | — |
| `applied_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | waktu |

Indeks: kunci utama `PRIMARY` (plugin, filename)
