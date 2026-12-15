# Jadual pangkalan data: akaun dan identiti

> Halaman ini dijana oleh `code-scripts/docgen.php`; janakan semula selepas mengubah kod — suntingan manual akan ditimpa.
>
> Sumber: `database/schema.sql` dan `docs-internal/docmeta/tables.json`

## Akaun dan identiti

### users

Jadual utama akaun. Satu baris untuk setiap akaun; hash kata laluan, status, peranan dan suis TOTP semuanya di sini.

| Lajur | Jenis | Boleh null | Lalai | Penerangan |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-inkremental |
| `unid` | CHAR(26) | Tidak | — | Pengecam awam (ULID 26 aksara; hanya ini yang ditunjukkan dalam UI) |
| `oauth_id` | VARCHAR(100) | Ya | NULL | ID luaran yang tinggal daripada log masuk pihak ketiga lama; integrasi kemudian melalui `user_identities` |
| `username` | VARCHAR(32) | Tidak | — | Nama log masuk, unik; UI lebih suka memaparkan `display_name` |
| `email` | VARCHAR(255) | Ya | NULL | E-mel utama (lajur lama; data sebenar berbilang e-mel berada dalam `user_emails`) |
| `country` | CHAR(2) | Ya | NULL | Kod negara / wilayah; hanya dikumpul apabila ciri pilihan `country` diaktifkan |
| `birth_date` | DATE | Ya | NULL | Tarikh lahir; digunakan dalam penentuan umur persetujuan |
| `gender` | VARCHAR(30) | Ya | NULL | Jantina; nilai yang dibenarkan ditakrifkan dalam `config/genders.php` |
| `locale` | VARCHAR(16) | Ya | NULL | Keutamaan bahasa akaun; lebih diutamakan daripada bahasa pelayar |
| `skin` | VARCHAR(32) | Ya | NULL | Skin yang dipilih akaun; peranti yang belum log masuk menggunakan skin lalai laman web |
| `timezone` | VARCHAR(64) | Ya | NULL | Zon waktu peribadi (nama IANA); jika kosong, mengikuti zon waktu laman web daripada `config/time.php` |
| `dashboard_order` | TEXT | Ya | — | — |
| `admin_columns` | TEXT | Ya | — | Keutamaan lajur untuk senarai pengguna dalam panel pentadbir (tatasusunan JSON); hanya dibaca di kawasan pentadbir, tidak menjejaskan frontend |
| `password_hash` | VARCHAR(255) | Tidak | '' | Hash kata laluan (dicampur dengan pepper daripada `config/app.php`) |
| `display_name` | VARCHAR(64) | Ya | NULL | Nama paparan; jika kosong, UI kembali kepada nama pengguna |
| `avatar` | VARCHAR(512) | Ya | NULL | URL avatar; yang dimuat naik disimpan di bawah `public/assets/avatars/` |
| `bio` | TEXT | Ya | — | Bio peribadi |
| `email_verified` | TINYINT(1) | Tidak | 0 | Sama ada e-mel utama telah disahkan; akaun yang belum disahkan disekat di `/activate` |
| `email_send_disabled` | TINYINT(1) | Tidak | 0 | — |
| `email_verify_token` | VARCHAR(64) | Ya | NULL | Token pengaktifan pendaftaran (sekali guna) |
| `email_verify_token_expires_at` | DATETIME | Ya | NULL | Masa tamat token pengaktifan |
| `email_verify_last_sent_at` | DATETIME | Ya | NULL | Kali terakhir e-mel pengaktifan dihantar semula; digunakan untuk mengehadkan kadar |
| `pending_email` | VARCHAR(255) | Ya | NULL | Alamat baharu yang disimpan sementara semasa menukar e-mel; hanya ditulis ke `user_emails` selepas pengesahan |
| `pending_email_token` | VARCHAR(64) | Ya | NULL | Token pengesahan untuk menukar e-mel |
| `pending_email_token_expires_at` | DATETIME | Ya | NULL | Masa tamat token penukaran e-mel |
| `status` | TINYINT(1) | Tidak | 1 | 1 aktif, 0 tidak aktif; akaun tidak aktif sentiasa ditolak semasa log masuk |
| `role` | ENUM('USER','ADMIN') | Tidak | user | `user` atau `admin` |
| `created_by` | INT | Ya | NULL | — |
| `two_factor_policy` | ENUM('EVERY_LOGIN','NEW_DEVICE') | Tidak | new_device | Polisi pengesahan dua langkah: `every_login` memerlukannya pada setiap log masuk, `new_device` hanya pada peranti baharu |
| `two_factor_disabled` | TINYINT(1) | Tidak | 0 | — |
| `last_login_at` | DATETIME | Ya | NULL | Masa log masuk terakhir; hanya ditulis apabila log masuk berjaya |
| `last_login_ip` | VARCHAR(45) | Ya | NULL | IP log masuk terakhir |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Masa dicipta |
| `updated_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Masa diubah terakhir |
| `password_reset_code` | VARCHAR(6) | Ya | NULL | — |
| `password_reset_code_expires_at` | DATETIME | Ya | NULL | Masa |

Indeks: unik `uk_unid` (unid); kunci utama `PRIMARY` (id); unik `username` (username); unik `email` (email); unik `uk_oauth_id` (oauth_id); biasa `idx_email` (email); biasa `idx_username` (username); biasa `idx_email_verify_token` (email_verify_token); biasa `idx_pending_email_token` (pending_email_token); biasa `idx_created_by` (created_by)

### user_activity

Masa aktif terakhir dan IP. Ditulis oleh permintaan yang log masuk mengikut selang pengehadan dalam `config/activity.php`; senarai dalam talian di panel pentadbir juga membaca jadual ini dan tidak mengubah `users.updated_at`.

| Lajur | Jenis | Boleh null | Lalai | Penerangan |
|---|---|---|---|---|
| `user_id` | INT | Tidak | — | Akaun pemilik (`users.id`) |
| `last_active_at` | DATETIME | Tidak | — | Masa |
| `last_active_ip` | VARCHAR(45) | Ya | NULL | IP semasa aktif terakhir; hanya ditunjukkan pada halaman butiran pentadbir |

Indeks: kunci utama `PRIMARY` (user_id); biasa `idx_last_active` (last_active_at)

### user_emails

E-mel di bawah sesebuah akaun. Satu akaun boleh membawa beberapa e-mel, salah satunya utama; log masuk, notifikasi dan pemulihan semuanya merujuk status pengesahan di sini.

| Lajur | Jenis | Boleh null | Lalai | Penerangan |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-inkremental |
| `user_id` | INT | Tidak | — | Akaun pemilik (`users.id`) |
| `email` | VARCHAR(255) | Tidak | — | — |
| `is_primary` | TINYINT(1) | Tidak | 0 | — |
| `verified` | TINYINT(1) | Tidak | 0 | — |
| `verify_token` | VARCHAR(64) | Ya | NULL | — |
| `verify_token_expires_at` | DATETIME | Ya | NULL | Masa |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Masa dicipta |
| `verified_at` | DATETIME | Ya | NULL | Masa |
| `secondary_email` | VARCHAR(255) | Ya | — | — |

Indeks: kunci utama `PRIMARY` (id); unik `uniq_user_email` (user_id, email); unik `uniq_secondary_email` (secondary_email); biasa `idx_email` (email)

### pending_registrations

Pendaftaran yang menunggu pengaktifan. Disimpan di sini selepas borang pendaftaran diisi dan sebelum pautan pengaktifan diklik; dibersihkan selepas diaktifkan atau tamat tempoh.

| Lajur | Jenis | Boleh null | Lalai | Penerangan |
|---|---|---|---|---|
| `id` | BIGINT | Tidak | — | Kunci utama auto-inkremental |
| `email` | VARCHAR(255) | Tidak | — | — |
| `username` | VARCHAR(32) | Tidak | — | — |
| `password_hash` | VARCHAR(255) | Tidak | — | Hash kata laluan (dicampur dengan pepper daripada `config/app.php`) |
| `country` | CHAR(2) | Ya | NULL | — |
| `birth_date` | DATE | Ya | NULL | — |
| `gender` | VARCHAR(30) | Ya | NULL | — |
| `is_under_16` | TINYINT(1) | Tidak | 0 | — |
| `code_hash` | CHAR(128) | Tidak | — | — |
| `attempts` | TINYINT | Tidak | 0 | — |
| `last_sent_at` | DATETIME | Ya | NULL | Masa |
| `expires_at` | DATETIME | Tidak | — | Masa |
| `ip_address` | VARCHAR(45) | Ya | NULL | IP klien |
| `user_agent` | VARCHAR(500) | Ya | NULL | Ejen pengguna klien |
| `created_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Masa dicipta |
| `updated_at` | DATETIME | Tidak | CURRENT_TIMESTAMP | Masa diubah terakhir |

Indeks: kunci utama `PRIMARY` (id); unik `uk_email` (email); biasa `idx_expires` (expires_at)

### user_devices

Peranti yang pernah log masuk. Dibezakan mengikut `device_id`; IP dan UA direkodkan, dan `trusted_at` yang tidak kosong bermakna pentadbir laman web atau pengguna mempercayai peranti ini.

| Lajur | Jenis | Boleh null | Lalai | Penerangan |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-inkremental |
| `user_id` | INT | Tidak | — | Akaun pemilik (`users.id`) |
| `device_id` | VARCHAR(64) | Tidak | — | — |
| `device_name` | VARCHAR(200) | Tidak | '' | — |
| `ip_address` | VARCHAR(45) | Tidak | '' | IP klien |
| `user_agent` | TEXT | Ya | — | Ejen pengguna klien |
| `first_seen_at` | TIMESTAMP | Ya | CURRENT_TIMESTAMP | Masa |
| `last_seen_at` | TIMESTAMP | Ya | NULL | Masa |
| `trusted_at` | TIMESTAMP | Ya | NULL | Masa |

Indeks: kunci utama `PRIMARY` (id); unik `uk_device` (user_id, device_id)

### user_biometrics

Kelayakan WebAuthn / biometrik. Kunci awam disimpan di sini, kunci peribadi kekal pada peranti pengguna, dan log masuk melakukan satu pengesahan tandatangan.

| Lajur | Jenis | Boleh null | Lalai | Penerangan |
|---|---|---|---|---|
| `id` | BIGINT | Tidak | — | Kunci utama auto-inkremental |
| `user_id` | INT | Tidak | — | Akaun pemilik (`users.id`) |
| `credential_id` | TEXT | Tidak | — | — |
| `public_key` | TEXT | Tidak | — | — |
| `sign_count` | INT | Ya | 0 | — |
| `transports` | TEXT | Ya | — | — |
| `device_type` | VARCHAR(50) | Ya | NULL | — |
| `revoked` | TINYINT | Ya | 0 | — |
| `created_at` | DATETIME | Ya | CURRENT_TIMESTAMP | Masa dicipta |

Indeks: kunci utama `PRIMARY` (id); biasa `idx_user_id` (user_id)

### user_totp_secrets

Rahsia dan status diaktifkan untuk pengesahan dua langkah (TOTP). Rahsia berada dalam jadual berasingan; memadam satu baris bersamaan dengan mematikan pengesahan dua langkah akaun tersebut.

| Lajur | Jenis | Boleh null | Lalai | Penerangan |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-inkremental |
| `user_id` | INT | Tidak | — | Akaun pemilik (`users.id`) |
| `secret` | VARCHAR(64) | Tidak | — | — |
| `verified` | TINYINT(1) | Tidak | 0 | — |
| `created_at` | TIMESTAMP | Ya | CURRENT_TIMESTAMP | Masa dicipta |
| `updated_at` | TIMESTAMP | Ya | CURRENT_TIMESTAMP | Masa diubah terakhir |

Indeks: kunci utama `PRIMARY` (id); unik `uk_user` (user_id)

### user_recovery_codes

Kod pemulihan sandaran. Setiap kod hanya digunakan sekali; masa ditandakan selepas digunakan, dan apabila semua habis, kod baharu perlu dijana.

| Lajur | Jenis | Boleh null | Lalai | Penerangan |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-inkremental |
| `user_id` | INT | Tidak | — | Akaun pemilik (`users.id`) |
| `code_hash` | VARCHAR(255) | Tidak | — | — |
| `batch_id` | VARCHAR(32) | Tidak | — | — |
| `used_at` | TIMESTAMP | Ya | NULL | Masa |
| `created_at` | TIMESTAMP | Ya | CURRENT_TIMESTAMP | Masa dicipta |

Indeks: kunci utama `PRIMARY` (id); biasa `idx_user` (user_id); biasa `idx_user_used` (user_id, used_at); biasa `idx_batch` (batch_id)

### user_temp_keys

Kunci sementara. Kelayakan sekali guna yang dikeluarkan untuk situasi di mana menaip kata laluan tidak selesa; ia tamat tempoh dan tidak lagi berfungsi.

| Lajur | Jenis | Boleh null | Lalai | Penerangan |
|---|---|---|---|---|
| `id` | INT | Tidak | — | Kunci utama auto-inkremental |
| `user_id` | INT | Tidak | — | Akaun pemilik (`users.id`) |
| `key_hash` | VARCHAR(255) | Tidak | — | — |
| `label` | VARCHAR(50) | Ya | NULL | — |
| `expires_at` | DATETIME | Tidak | — | Masa |
| `last_used_at` | DATETIME | Ya | NULL | Masa |
| `created_at` | DATETIME | Ya | CURRENT_TIMESTAMP | Masa dicipta |

Indeks: kunci utama `PRIMARY` (id); biasa `idx_user_temp_keys_user` (user_id); biasa `idx_user_temp_keys_expires` (expires_at)

### user_groups

Keahlian pengguna dalam kumpulan kebenaran. Seorang pengguna boleh berada dalam beberapa kumpulan serentak dan kebolehan digabungkan; kumpulan tersirat (`*` / `user`) tidak ditulis di sini.

| Lajur | Jenis | Boleh null | Lalai | Penerangan |
|---|---|---|---|---|
| `user_id` | INT | Tidak | — | ID akaun, sepadan dengan `users.id` |
| `grp` | VARCHAR(64) | Tidak | — | Nama kumpulan. Kumpulan dan pemberian lalainya ditakrifkan dalam `config/permissions.php` |
| `granted_by` | INT | Tidak | 0 | ID akaun yang melakukan pemberian; 0 bermakna ditulis oleh pemasang atau baris arahan |
| `granted_at` | TIMESTAMP | Tidak | CURRENT_TIMESTAMP | Masa pemberian |

Indeks: kunci utama `PRIMARY` (user_id, grp); biasa `idx_user_groups_grp` (grp)

### group_rules

Peraturan ganti yang ditulis dari halaman «Kebenaran» dalam panel pentadbir; ia diutamakan berbanding nilai lalai `config/permissions.php`, dan memadam satu baris kembali kepada konfigurasi.

> `allowed` = 0 ialah penolakan eksplisit dan mengatasi kebenaran mana-mana kumpulan lain.

| Lajur | Jenis | Boleh null | Lalai | Penerangan |
|---|---|---|---|---|
| `grp` | VARCHAR(64) | Tidak | — | Nama kumpulan |
| `ability` | VARCHAR(128) | Tidak | — | Nama kebolehan, cth. `users.manage`; kad bebas `*` dan `users.*` turut disokong |
| `allowed` | TINYINT | Tidak | 1 | 1 benarkan, 0 tolak |
| `updated_at` | TIMESTAMP | Tidak | CURRENT_TIMESTAMP | Masa diubah terakhir |

Indeks: kunci utama `PRIMARY` (grp, ability)

### permission_groups

Kumpulan kebenaran tersuai yang dicipta di halaman “Kebenaran” panel pentadbir; kumpulan terbina dalam masih ditakrifkan dalam `config/permissions.php`.

> Keahlian berada dalam `user_groups`, peraturan keupayaan dalam `group_rules`; hanya kumpulan kosong boleh dipadam.

| Lajur | Jenis | Boleh null | Lalai | Penerangan |
|---|---|---|---|---|
| `name` | VARCHAR(64) | Tidak | — | Nama kumpulan, unik; huruf kecil, nombor dan tanda sempang |
| `label` | VARCHAR(191) | Tidak | — | Nama kumpulan yang dipaparkan di panel pentadbir |
| `created_by` | INT | Tidak | 0 | id akaun pencipta |
| `created_at` | TIMESTAMP | Tidak | CURRENT_TIMESTAMP | Masa penciptaan |

Indeks: kunci utama `PRIMARY` (name)
