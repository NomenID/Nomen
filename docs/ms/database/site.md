# Jadual data: laman dan kandungan

> Halaman ini dijana oleh `code-scripts/docgen.php`; jana semula selepas mengubah kod — suntingan manual akan ditimpa.
>
> Sumber: `database/schema.sql` dan `docs-internal/docmeta/tables.json`

## Laman dan kandungan

### site_settings

Tetapan laman yang boleh diubah daripada halaman "Tetapan" dalam panel admin. Disimpan sebagai pasangan kunci-nilai, mengatasi nilai lalai dengan nama yang sama dalam `config/`.

| Medan | Jenis | Boleh nul | Lalai | Penerangan |
|---|---|---|---|---|
| `k` | VARCHAR(64) | Tidak | — | — |
| `v` | TEXT | Tidak | — | — |

Indeks: kunci utama `PRIMARY` (k)

### app_meta

Metadata laman. Merekod versi terpasang dan status peningkatan; `php bin/nomen upgrade` menggunakannya untuk menentukan sama ada terdapat migrasi yang perlu dijalankan.

| Medan | Jenis | Boleh nul | Lalai | Penerangan |
|---|---|---|---|---|
| `k` | VARCHAR(64) | Tidak | — | — |
| `v` | TEXT | Tidak | — | — |

Indeks: kunci utama `PRIMARY` (k)

### activity_logs

Log aktiviti. Log masuk, perubahan kata laluan dan tindakan panel admin semuanya direkodkan di sini; panel admin memaparkannya mengikut UNID, dan plugin menulis melalui `ActivityLog::record`.

| Medan | Jenis | Boleh nul | Lalai | Penerangan |
|---|---|---|---|---|
| `id` | BIGINT | Tidak | — | kunci utama auto-inkremen |
| `unid` | CHAR(26) | Tidak | — | ID luaran (ULID 26 aksara; hanya ini yang dipaparkan pada antara muka) |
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
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | waktu penciptaan |

Indeks: unik `uk_unid` (unid); kunci utama `PRIMARY` (id); biasa `idx_actor` (actor_type, actor_id, created_at); biasa `idx_action` (action, created_at); biasa `idx_category` (category, created_at); biasa `idx_level` (level, created_at); biasa `idx_created` (created_at)

### notifications

Pemberitahuan dalam laman. `notification.created` hanya dicetuskan selepas baris disimpan; sama ada e-mel dihantar ditentukan oleh suis mengikut kategori pengguna.

| Medan | Jenis | Boleh nul | Lalai | Penerangan |
|---|---|---|---|---|
| `id` | BIGINT | Tidak | — | kunci utama auto-inkremen |
| `user_id` | INT | Tidak | — | akaun pemilik (`users.id`) |
| `category` | VARCHAR(20) | Tidak | — | — |
| `title` | VARCHAR(190) | Tidak | — | — |
| `body` | TEXT | Tidak | — | — |
| `link` | VARCHAR(500) | Ya | NULL | — |
| `link_text` | VARCHAR(50) | Ya | NULL | — |
| `dedupe_key` | VARCHAR(64) | Ya | NULL | — |
| `email_sent_at` | DATETIME | Ya | NULL | waktu |
| `read_at` | DATETIME | Ya | NULL | waktu |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | waktu penciptaan |

Indeks: kunci utama `PRIMARY` (id); unik `uk_user_dedupe` (user_id, dedupe_key); biasa `idx_user_read` (user_id, read_at)

### user_notification_settings

Suis kategori pemberitahuan. Tiada rekod bermakna semuanya mengikut nilai lalai; baris hanya disimpan untuk kategori yang diubah oleh pengguna.

| Medan | Jenis | Boleh nul | Lalai | Penerangan |
|---|---|---|---|---|
| `user_id` | INT | Tidak | — | akaun pemilik (`users.id`) |
| `notify_system_important` | TINYINT | Tidak | 1 | — |
| `notify_system_general` | TINYINT | Tidak | 0 | — |
| `notify_system_interact` | TINYINT | Tidak | 0 | — |
| `updated_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | waktu pengubahsuaian terakhir |

Indeks: kunci utama `PRIMARY` (user_id)

### cache_items

Jadual yang digunakan oleh pemacu cache pangkalan data. Apabila Redis tidak dikonfigurasi, cache disimpan di sini, menyimpan waktu tamat dan nilai bersiri bagi setiap kunci.

| Medan | Jenis | Boleh nul | Lalai | Penerangan |
|---|---|---|---|---|
| `k` | VARCHAR(191) | Tidak | — | — |
| `v` | MEDIUMTEXT | Tidak | — | — |
| `expires_at` | INT | Tidak | — | waktu |

Indeks: kunci utama `PRIMARY` (k); biasa `idx_expires_at` (expires_at)

### scheduled_tasks

Status pelaksanaan tugas berjadual. Satu baris bagi setiap tugas, merekodkan selang, masa pelaksanaan seterusnya, kunci pendudukan dan hasil terakhir; semua lajur masa ialah cap masa Unix.

| Medan | Jenis | Boleh nul | Lalai | Penerangan |
|---|---|---|---|---|
| `name` | VARCHAR(64) | Tidak | — | ID tugas; yang teras ialah `core.tick`, plugin menggunakan `slug.name` |
| `interval_seconds` | INT | Tidak | 300 | Selang yang diisytiharkan oleh tugas; hanya untuk paparan panel admin — masa pelaksanaan sebenar ditentukan oleh `next_run_at` |
| `next_run_at` | BIGINT | Tidak | 0 | Waktu matang seterusnya; 0 bermakna ia akan berjalan pada degupan jantung seterusnya |
| `running_until` | BIGINT | Tidak | 0 | Waktu tamat kunci pendudukan; 0 bermakna melahu |
| `last_run_at` | BIGINT | Tidak | 0 | Waktu pelaksanaan terakhir bermula |
| `last_finished_at` | BIGINT | Tidak | 0 | Waktu pelaksanaan terakhir tamat |
| `last_status` | VARCHAR(16) | Tidak | '' | `running` / `ok` / `error` |
| `last_error` | VARCHAR(1000) | Tidak | '' | Mesej ralat daripada kegagalan terakhir; dikosongkan apabila berjaya |
| `failures` | INT | Tidak | 0 | Bilangan kegagalan berturut-turut; diset semula kepada sifar selepas satu kejayaan |

Indeks: kunci utama `PRIMARY` (name)

### scheduled_queue

Giliran tugas sekali sahaja. `Schedule::soon()` menulis ID tugas, payload dan waktu matang ke sini; degupan jantung seterusnya akan melaksanakannya. Panggilan balik didaftarkan dalam `schedule.handlers`; penutup (closure) tidak disimpan.

| Medan | Jenis | Boleh nul | Lalai | Penerangan |
|---|---|---|---|---|
| `id` | BIGINT | Tidak | — | kunci utama auto-inkremen |
| `task` | VARCHAR(64) | Tidak | — | ID tugas giliran, sepadan dengan panggilan balik yang didaftarkan dalam `schedule.handlers` |
| `payload` | MEDIUMTEXT | Tidak | — | Rentetan JSON; data yang diterima oleh panggilan balik |
| `due_at` | BIGINT | Tidak | 0 | Waktu matang, cap masa Unix |
| `created_at` | BIGINT | Tidak | 0 | waktu masuk giliran |
| `claimed_until` | BIGINT | Tidak | 0 | Waktu tamat kunci pelaksanaan; 0 bermakna melahu |
| `status` | VARCHAR(16) | Tidak | queued | `queued` / `running` / `ok` / `skipped` / `error` |
| `error` | VARCHAR(1000) | Tidak | '' | Mesej ralat daripada kegagalan terakhir |
| `finished_at` | BIGINT | Tidak | 0 | Waktu tamat; 0 bermakna belum selesai |

Indeks: kunci utama `PRIMARY` (id); biasa `idx_scheduled_queue_due` (status, due_at); biasa `idx_scheduled_queue_task` (task)

### scheduled_runs

Apa yang baru sahaja dilaksanakan oleh penjadual. Tugas biasa dan tugas giliran masing-masing direkodkan satu baris; `Schedule::recentRuns()` dan `Schedule::running()` membaca jadual ini. Rekod yang melebihi 7 hari dibersihkan oleh degupan jantung.

| Medan | Jenis | Boleh nul | Lalai | Penerangan |
|---|---|---|---|---|
| `id` | BIGINT | Tidak | — | kunci utama auto-inkremen |
| `task` | VARCHAR(64) | Tidak | — | ID tugas |
| `kind` | VARCHAR(16) | Tidak | task | `task` (tugas biasa) / `queue` (tugas giliran sekali sahaja) |
| `started_at` | BIGINT | Tidak | 0 | waktu mula |
| `finished_at` | BIGINT | Tidak | 0 | Waktu tamat; 0 bermakna masih berjalan |
| `status` | VARCHAR(16) | Tidak | '' | `running` / `ok` / `skipped` / `error` |
| `output` | VARCHAR(1000) | Tidak | '' | Mesej kegagalan dan tempoh masa; apabila berjaya hanya tempoh masa |

Indeks: kunci utama `PRIMARY` (id); biasa `idx_scheduled_runs_started` (started_at); biasa `idx_scheduled_runs_open` (finished_at)

### plugin_migrations

Rekod pelaksanaan migrasi plugin. `php bin/nomen plugins migrate` menyemak mengikut jadual dan nama fail untuk menentukan yang mana telah dijalankan.

| Medan | Jenis | Boleh nul | Lalai | Penerangan |
|---|---|---|---|---|
| `plugin` | VARCHAR(64) | Tidak | — | — |
| `filename` | VARCHAR(191) | Tidak | — | — |
| `applied_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | waktu |

Indeks: kunci utama `PRIMARY` (plugin, filename)
