# Tabel database: akun dan identitas

> Halaman ini dibuat oleh `code-scripts/docgen.php`; buat ulang setelah mengubah kode — perubahan manual akan tertimpa.
>
> Sumber: `database/schema.sql` dan `docs-internal/docmeta/tables.json`

## Akun dan identitas

### users

Tabel utama akun. Satu baris per akun; hash kata sandi, status, peran, dan sakelar TOTP semuanya ada di sini.

| Kolom | Tipe | Dapat null | Default | Deskripsi |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-increment |
| `unid` | CHAR(26) | Tidak | — | Pengidentifikasi publik (ULID 26 karakter; hanya ini yang ditampilkan di antarmuka) |
| `oauth_id` | VARCHAR(100) | Ya | NULL | ID eksternal sisa dari masuk pihak ketiga lama; integrasi berikutnya lewat `user_identities` |
| `username` | VARCHAR(32) | Tidak | — | Nama masuk, unik; antarmuka lebih suka menampilkan `display_name` |
| `email` | VARCHAR(255) | Ya | NULL | Email utama (kolom lama; data multi-email yang sebenarnya ada di `user_emails`) |
| `country` | CHAR(2) | Ya | NULL | Kode negara / wilayah; hanya dikumpulkan saat fitur opsional `country` diaktifkan |
| `birth_date` | DATE | Ya | NULL | Tanggal lahir; ikut menentukan usia persetujuan |
| `gender` | VARCHAR(30) | Ya | NULL | Jenis kelamin; nilai yang diizinkan didefinisikan di `config/genders.php` |
| `locale` | VARCHAR(16) | Ya | NULL | Preferensi bahasa akun; lebih diutamakan daripada bahasa peramban |
| `skin` | VARCHAR(32) | Ya | NULL | Skin yang dipilih akun; perangkat yang belum masuk memakai skin default situs |
| `timezone` | VARCHAR(64) | Ya | NULL | Zona waktu pribadi (nama IANA); jika kosong, mengikuti zona waktu situs dari `config/time.php` |
| `dashboard_order` | TEXT | Ya | — | — |
| `admin_columns` | TEXT | Ya | — | Preferensi kolom untuk daftar pengguna di panel admin (array JSON); hanya dibaca di area admin, tidak memengaruhi frontend |
| `password_hash` | VARCHAR(255) | Tidak | '' | Hash kata sandi (dicampur dengan pepper dari `config/app.php`) |
| `display_name` | VARCHAR(64) | Ya | NULL | Nama tampilan; jika kosong, antarmuka kembali ke nama pengguna |
| `avatar` | VARCHAR(512) | Ya | NULL | URL avatar; yang diunggah disimpan di bawah `public/assets/avatars/` |
| `bio` | TEXT | Ya | — | Bio profil |
| `email_verified` | TINYINT(1) | Tidak | 0 | Apakah email utama sudah diverifikasi; akun yang belum diverifikasi dihentikan di `/activate` |
| `email_send_disabled` | TINYINT(1) | Tidak | 0 | — |
| `email_verify_token` | VARCHAR(64) | Ya | NULL | Token aktivasi pendaftaran (sekali pakai) |
| `email_verify_token_expires_at` | DATETIME | Ya | NULL | Waktu kedaluwarsa token aktivasi |
| `email_verify_last_sent_at` | DATETIME | Ya | NULL | Terakhir kali email aktivasi dikirim ulang; dipakai untuk membatasi frekuensi |
| `pending_email` | VARCHAR(255) | Ya | NULL | Alamat baru yang disimpan sementara saat mengganti email; baru ditulis ke `user_emails` setelah verifikasi |
| `pending_email_token` | VARCHAR(64) | Ya | NULL | Token konfirmasi penggantian email |
| `pending_email_token_expires_at` | DATETIME | Ya | NULL | Waktu kedaluwarsa token penggantian email |
| `status` | TINYINT(1) | Tidak | 1 | 1 aktif, 0 nonaktif; akun nonaktif selalu ditolak saat masuk |
| `role` | ENUM('USER','ADMIN') | Tidak | user | `user` atau `admin` |
| `created_by` | INT | Ya | NULL | — |
| `two_factor_policy` | ENUM('EVERY_LOGIN','NEW_DEVICE') | Tidak | new_device | Kebijakan verifikasi dua langkah: `every_login` mewajibkannya setiap masuk, `new_device` hanya di perangkat baru |
| `two_factor_disabled` | TINYINT(1) | Tidak | 0 | — |
| `last_login_at` | DATETIME | Ya | NULL | Waktu masuk terakhir; hanya ditulis saat masuk berhasil |
| `last_login_ip` | VARCHAR(45) | Ya | NULL | IP masuk terakhir |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Waktu pembuatan |
| `updated_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Waktu perubahan terakhir |
| `password_reset_code` | VARCHAR(6) | Ya | NULL | — |
| `password_reset_code_expires_at` | DATETIME | Ya | NULL | Waktu |

Indeks: unik `uk_unid` (unid); kunci utama `PRIMARY` (id); unik `username` (username); unik `email` (email); unik `uk_oauth_id` (oauth_id); biasa `idx_email` (email); biasa `idx_username` (username); biasa `idx_email_verify_token` (email_verify_token); biasa `idx_pending_email_token` (pending_email_token); biasa `idx_created_by` (created_by)

### user_activity

Waktu aktif terakhir dan IP. Ditulis oleh permintaan yang sudah masuk sesuai interval pembatasan di `config/activity.php`; daftar online di panel admin juga membaca tabel ini dan tidak mengubah `users.updated_at`.

| Kolom | Tipe | Dapat null | Default | Deskripsi |
|---|---|---|---|---|
| `user_id` | INT | Tidak | — | Akun pemilik (`users.id`) |
| `last_active_at` | DATETIME | Tidak | — | Waktu |
| `last_active_ip` | VARCHAR(45) | Ya | NULL | IP saat aktif terakhir; hanya ditampilkan di halaman detail admin |

Indeks: kunci utama `PRIMARY` (user_id); biasa `idx_last_active` (last_active_at)

### user_emails

Email milik sebuah akun. Satu akun bisa memuat beberapa email, salah satunya utama; masuk, notifikasi, dan pemulihan semuanya mengacu pada status verifikasi di sini.

| Kolom | Tipe | Dapat null | Default | Deskripsi |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-increment |
| `user_id` | INT | Tidak | — | Akun pemilik (`users.id`) |
| `email` | VARCHAR(255) | Tidak | — | — |
| `is_primary` | TINYINT(1) | Tidak | 0 | — |
| `verified` | TINYINT(1) | Tidak | 0 | — |
| `verify_token` | VARCHAR(64) | Ya | NULL | — |
| `verify_token_expires_at` | DATETIME | Ya | NULL | Waktu |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Waktu pembuatan |
| `verified_at` | DATETIME | Ya | NULL | Waktu |
| `secondary_email` | VARCHAR(255) | Ya | — | — |

Indeks: kunci utama `PRIMARY` (id); unik `uniq_user_email` (user_id, email); unik `uniq_secondary_email` (secondary_email); biasa `idx_email` (email)

### pending_registrations

Pendaftaran yang menunggu aktivasi. Disimpan di sini setelah formulir pendaftaran diisi dan sebelum tautan aktivasi diklik; dibersihkan setelah diaktifkan atau kedaluwarsa.

| Kolom | Tipe | Dapat null | Default | Deskripsi |
|---|---|---|---|---|
| `id` | BIGINT | Tidak | — | Kunci utama auto-increment |
| `email` | VARCHAR(255) | Tidak | — | — |
| `username` | VARCHAR(32) | Tidak | — | — |
| `password_hash` | VARCHAR(255) | Tidak | — | Hash kata sandi (dicampur dengan pepper dari `config/app.php`) |
| `country` | CHAR(2) | Ya | NULL | — |
| `birth_date` | DATE | Ya | NULL | — |
| `gender` | VARCHAR(30) | Ya | NULL | — |
| `is_under_16` | TINYINT(1) | Tidak | 0 | — |
| `code_hash` | CHAR(128) | Tidak | — | — |
| `attempts` | TINYINT | Tidak | 0 | — |
| `last_sent_at` | DATETIME | Ya | NULL | Waktu |
| `expires_at` | DATETIME | Tidak | — | Waktu |
| `ip_address` | VARCHAR(45) | Ya | NULL | IP klien |
| `user_agent` | VARCHAR(500) | Ya | NULL | User agent klien |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Waktu pembuatan |
| `updated_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Waktu perubahan terakhir |

Indeks: kunci utama `PRIMARY` (id); unik `uk_email` (email); biasa `idx_expires` (expires_at)

### user_devices

Perangkat yang pernah masuk. Dibedakan berdasarkan `device_id`; IP dan UA dicatat, dan `trusted_at` yang tidak kosong berarti admin situs atau pengguna telah mempercayai perangkat ini.

| Kolom | Tipe | Dapat null | Default | Deskripsi |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-increment |
| `user_id` | INT | Tidak | — | Akun pemilik (`users.id`) |
| `device_id` | VARCHAR(64) | Tidak | — | — |
| `device_name` | VARCHAR(200) | Tidak | '' | — |
| `ip_address` | VARCHAR(45) | Tidak | '' | IP klien |
| `user_agent` | TEXT | Ya | — | User agent klien |
| `first_seen_at` | TIMESTAMP | Ya | CURRENT_TIMESTAMP | Waktu |
| `last_seen_at` | TIMESTAMP | Ya | NULL | Waktu |
| `trusted_at` | TIMESTAMP | Ya | NULL | Waktu |

Indeks: kunci utama `PRIMARY` (id); unik `uk_device` (user_id, device_id)

### user_biometrics

Kredensial WebAuthn / biometrik. Kunci publik disimpan di sini, kunci privat tetap di perangkat pengguna, dan masuk melakukan satu verifikasi tanda tangan.

| Kolom | Tipe | Dapat null | Default | Deskripsi |
|---|---|---|---|---|
| `id` | BIGINT | Tidak | — | Kunci utama auto-increment |
| `user_id` | INT | Tidak | — | Akun pemilik (`users.id`) |
| `credential_id` | TEXT | Tidak | — | — |
| `public_key` | TEXT | Tidak | — | — |
| `sign_count` | INT | Ya | 0 | — |
| `transports` | TEXT | Ya | — | — |
| `device_type` | VARCHAR(50) | Ya | NULL | — |
| `revoked` | TINYINT | Ya | 0 | — |
| `created_at` | DATETIME | Ya | CURRENT_TIMESTAMP | Waktu pembuatan |

Indeks: kunci utama `PRIMARY` (id); biasa `idx_user_id` (user_id)

### user_totp_secrets

Kunci dan status aktif verifikasi dua langkah (TOTP). Kunci berada di tabel terpisah; menghapus satu baris sama dengan mematikan verifikasi dua langkah akun tersebut.

| Kolom | Tipe | Dapat null | Default | Deskripsi |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-increment |
| `user_id` | INT | Tidak | — | Akun pemilik (`users.id`) |
| `secret` | VARCHAR(64) | Tidak | — | — |
| `verified` | TINYINT(1) | Tidak | 0 | — |
| `created_at` | TIMESTAMP | Ya | CURRENT_TIMESTAMP | Waktu pembuatan |
| `updated_at` | TIMESTAMP | Ya | CURRENT_TIMESTAMP | Waktu perubahan terakhir |

Indeks: kunci utama `PRIMARY` (id); unik `uk_user` (user_id)

### user_recovery_codes

Kode pemulihan cadangan. Setiap kode hanya dipakai sekali; waktu ditandai setelah digunakan, dan jika semua habis harus dibuat kode baru.

| Kolom | Tipe | Dapat null | Default | Deskripsi |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-increment |
| `user_id` | INT | Tidak | — | Akun pemilik (`users.id`) |
| `code_hash` | VARCHAR(255) | Tidak | — | — |
| `batch_id` | VARCHAR(32) | Tidak | — | — |
| `used_at` | TIMESTAMP | Ya | NULL | Waktu |
| `created_at` | TIMESTAMP | Ya | CURRENT_TIMESTAMP | Waktu pembuatan |

Indeks: kunci utama `PRIMARY` (id); biasa `idx_user` (user_id); biasa `idx_user_used` (user_id, used_at); biasa `idx_batch` (batch_id)

### user_temp_keys

Kunci sementara. Kredensial sekali pakai untuk situasi yang tidak nyaman mengetik kata sandi; kedaluwarsa dan berhenti berfungsi.

| Kolom | Tipe | Dapat null | Default | Deskripsi |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-increment |
| `user_id` | INT | Tidak | — | Akun pemilik (`users.id`) |
| `key_hash` | VARCHAR(255) | Tidak | — | — |
| `label` | VARCHAR(50) | Ya | NULL | — |
| `expires_at` | DATETIME | Tidak | — | Waktu |
| `last_used_at` | DATETIME | Ya | NULL | Waktu |
| `created_at` | DATETIME | Ya | CURRENT_TIMESTAMP | Waktu pembuatan |

Indeks: kunci utama `PRIMARY` (id); biasa `idx_user_temp_keys_user` (user_id); biasa `idx_user_temp_keys_expires` (expires_at)

### user_groups

Keanggotaan pengguna dalam grup izin. Seorang pengguna bisa berada di beberapa grup sekaligus dan kemampuan digabungkan; grup implisit (`*` / `user`) tidak ditulis di sini.

| Kolom | Tipe | Dapat null | Default | Deskripsi |
|---|---|---|---|---|
| `user_id` | INT | Tidak | — | ID akun, sesuai `users.id` |
| `grp` | VARCHAR(64) | Tidak | — | Nama grup. Grup dan pemberian defaultnya didefinisikan di `config/permissions.php` |
| `granted_by` | INT | Tidak | 0 | ID akun yang melakukan pemberian; 0 berarti ditulis oleh penginstal atau baris perintah |
| `granted_at` | TIMESTAMP | Tidak | CURRENT_TIMESTAMP | Waktu pemberian |

Indeks: kunci utama `PRIMARY` (user_id, grp); biasa `idx_user_groups_grp` (grp)

### group_rules

Aturan penimpaan yang ditulis dari halaman «Izin» di panel admin; lebih diutamakan daripada nilai default `config/permissions.php`, dan menghapus satu baris kembali ke konfigurasi.

> `allowed` = 0 adalah penolakan eksplisit dan mengalahkan izin grup mana pun.

| Kolom | Tipe | Dapat null | Default | Deskripsi |
|---|---|---|---|---|
| `grp` | VARCHAR(64) | Tidak | — | Nama grup |
| `ability` | VARCHAR(128) | Tidak | — | Nama kemampuan, mis. `users.manage`; wildcard `*` dan `users.*` juga didukung |
| `allowed` | TINYINT | Tidak | 1 | 1 izinkan, 0 tolak |
| `updated_at` | TIMESTAMP | Tidak | CURRENT_TIMESTAMP | Waktu perubahan terakhir |

Indeks: kunci utama `PRIMARY` (grp, ability)

### permission_groups

Grup izin khusus yang dibuat di halaman “Izin” panel admin; grup bawaan masih didefinisikan di `config/permissions.php`.

> Keanggotaan ada di `user_groups`, aturan kemampuan ada di `group_rules`; hanya grup kosong yang dapat dihapus.

| Kolom | Tipe | Dapat null | Default | Deskripsi |
|---|---|---|---|---|
| `name` | VARCHAR(64) | Tidak | — | Nama grup, unik; huruf kecil, angka, dan tanda hubung |
| `label` | VARCHAR(191) | Tidak | — | Nama grup yang ditampilkan di panel admin |
| `created_by` | INT | Tidak | 0 | id akun pembuat |
| `created_at` | TIMESTAMP | Tidak | CURRENT_TIMESTAMP | Waktu pembuatan |

Indeks: kunci utama `PRIMARY` (name)
