# Struktur Data

Struktur tabel mengacu pada `database/schema.sql`; halaman ini dihasilkan darinya. Versi SQLite ada di `database/schema.sqlite.sql`, dan peningkatan memakai skrip inkremental di `database/migrations/` (dijalankan oleh `php bin/nomen upgrade`).

| Grup | Tabel | Keterangan |
|---|---|---|
| Akun & Identitas | [users](account.md) | Tabel utama akun. Satu baris satu akun; hash kata sandi, status, peran, dan sakelar TOTP semuanya ada di sini. |
| Akun & Identitas | [user_activity](account.md) | Waktu aktif terakhir dan IP. Permintaan yang sudah login ditulis sesuai interval pembatasan di `config/activity.php`; daftar online di panel admin juga membaca tabel ini dan tidak mengubah `users.updated_at`. |
| Akun & Identitas | [user_emails](account.md) | Email pada akun. Satu akun dapat menautkan beberapa email, salah satunya adalah email utama; login, notifikasi, dan pemulihan ditentukan oleh status verifikasi di sini. |
| Akun & Identitas | [pending_registrations](account.md) | Pendaftaran yang menunggu aktivasi. Setelah mengisi formulir pendaftaran tetapi belum mengklik tautan aktivasi, data disimpan sementara di sini; dihapus setelah aktivasi atau kedaluwarsa. |
| Akun & Identitas | [user_devices](account.md) | Perangkat yang pernah login. Dibedakan berdasarkan `device_id`, mencatat IP dan UA; `trusted_at` yang tidak kosong berarti pemilik situs atau pengguna telah mempercayai perangkat ini. |
| Akun & Identitas | [user_biometrics](account.md) | Kredensial WebAuthn / biometrik. Kunci publik disimpan di sini, kunci privat ada di perangkat pengguna; saat login dilakukan satu kali verifikasi tanda tangan. |
| Akun & Identitas | [user_totp_secrets](account.md) | Kunci dan status aktif verifikasi dua langkah (TOTP). Kunci berada di tabel terpisah; menghapus satu baris sama dengan mematikan verifikasi dua langkah akun tersebut. |
| Akun & Identitas | [user_recovery_codes](account.md) | Kode pemulihan cadangan. Setiap kode hanya dipakai sekali; setelah dipakai, waktu ditandai; jika semuanya habis, perlu dibuat ulang. |
| Akun & Identitas | [user_temp_keys](account.md) | Kunci sementara. Kredensial sekali pakai untuk situasi yang tidak nyaman mengetik kata sandi; kedaluwarsa langsung tidak berlaku. |
| Akun & Identitas | [user_groups](account.md) | Keanggotaan pengguna dan grup izin. Satu pengguna dapat berada di beberapa grup sekaligus; kemampuan diambil sebagai gabungan (union); grup implisit (`*` / `user`) tidak ditulis di sini. |
| Akun & Identitas | [group_rules](account.md) | Aturan penimpaan yang ditulis di halaman "Izin" panel admin, lebih diutamakan daripada nilai default `config/permissions.php`; menghapus satu baris berarti kembali ke konfigurasi. |
| Akun & Identitas | [permission_groups](account.md) | Grup izin khusus yang dibuat di halaman “Izin” panel admin; grup bawaan masih didefinisikan di `config/permissions.php`. |
| OAuth & Platform Terbuka | [oauth_clients](oauth.md) | Aplikasi OAuth. `client_id` / `client_secret`, daftar putih callback, scope yang diizinkan, dan pengembang pemilik semuanya ada di tabel ini. |
| OAuth & Platform Terbuka | [oauth_authorization_codes](oauth.md) | Kode otorisasi sekali pakai. Berlaku 10 menit; langsung tidak berlaku saat ditukar dengan token; satu kode hanya bisa ditukar sekali. |
| OAuth & Platform Terbuka | [oauth_access_tokens](oauth.md) | Token akses yang telah diterbitkan. Tabel hanya berisi hash; teks asli hanya dikembalikan ke aplikasi sekali, saat penerbitan. |
| OAuth & Platform Terbuka | [oauth_refresh_tokens](oauth.md) | Token refresh. Sama-sama hanya menyimpan hash; sekali di-refresh, yang lama langsung tidak berlaku dan yang baru diterbitkan. |
| OAuth & Platform Terbuka | [developers](oauth.md) | Profil pengembang aplikasi. Di platform terbuka, satu pengembang dapat memiliki beberapa aplikasi; aplikasi menunjuk kembali melalui `developer_id`. |
| OAuth & Platform Terbuka | [user_authorizations](oauth.md) | Catatan otorisasi pengguna terhadap aplikasi. Dipakai untuk menentukan "sudah diotorisasi tidak perlu konfirmasi lagi", dan memungkinkan pengguna mencabutnya di halaman pengaturan. |
| OAuth & Platform Terbuka | [user_app_subjects](oauth.md) | Pemetaan sub tingkat aplikasi. `sub` OIDC dibuat per aplikasi; orang yang sama mendapat nilai berbeda di aplikasi yang berbeda. |
| Kunci Bot | [bot_keys](bot.md) | Tabel utama BotKey. Hanya hash SHA-256 dari kunci asli yang disimpan; platform, scope, daftar putih sumber daya, dan waktu kedaluwarsa semuanya di sini. Satu kunci dapat mencakup beberapa platform sekaligus. |
| Kunci Bot | [bot_approvals](bot.md) | Peristiwa persetujuan BotKey di situs ini. payload dan hash ditetapkan saat pembuatan; yang dieksekusi setelah disetujui adalah versi inilah. |
| Kunci Bot | [bot_events](bot.md) | Log peristiwa ringan BotKey. Mencatat pemanggilan kunci, persetujuan, hasil eksekusi, dan IP sumber; kunci asli tidak disimpan di database. |
| Login Pihak Ketiga | [identity_providers](identity.md) | Konfigurasi penyedia login pihak ketiga. GitHub / Google / Microsoft / CaelLabID adalah bawaan; Anda juga bisa menambahkan penyedia OAuth2 sendiri. |
| Login Pihak Ketiga | [user_identities](identity.md) | Hubungan pengikatan antara pengguna dan identitas pihak ketiga. Satu akun dapat mengikat beberapa penyedia; hanya yang emailnya terverifikasi yang otomatis digabung ke akun dengan email yang sama. |
| Pemulihan Akun & Keluarga | [account_recovery_requests](recovery.md) | Tiket banding pemulihan akun. Data yang diisi pengguna, materi bukti yang diunggah, hasil peninjauan admin, dan token pemulihan sekali pakai semuanya ada di sini. |
| Pemulihan Akun & Keluarga | [family_groups](recovery.md) | Grup keluarga. Hanya dipakai jika fitur opsional `guardians` diaktifkan; satu akun di bawah umur termasuk dalam satu grup keluarga. |
| Pemulihan Akun & Keluarga | [family_members](recovery.md) | Anggota keluarga dan hubungan perwalian. Mencatat siapa wali siapa, apakah undangan diterima, dan apakah hubungan sudah diakhiri. |
| Situs & Konten | [site_settings](site.md) | Pengaturan situs yang bisa diubah di halaman "Pengaturan" panel admin. Disimpan sebagai pasangan kunci-nilai, menimpa nilai default bernama sama di `config/`. |
| Situs & Konten | [app_meta](site.md) | Metainformasi situs. Mencatat versi terpasang dan status peningkatan; `php bin/nomen upgrade` mengandalkan ini untuk menentukan apakah ada migrasi yang harus dijalankan. |
| Situs & Konten | [activity_logs](site.md) | Log aktivitas. Login, ganti kata sandi, dan operasi admin semuanya dicatat di sini; panel admin menampilkan berdasarkan UNID, plugin menulis melalui `ActivityLog::record`. |
| Situs & Konten | [notifications](site.md) | Notifikasi dalam situs. `notification.created` baru terpicu setelah masuk database; apakah email dikirim ditentukan oleh sakelar kategori pengguna. |
| Situs & Konten | [user_notification_settings](site.md) | Sakelar kategori notifikasi. Tidak ada catatan berarti semuanya mengikuti default; hanya baris kategori yang diubah pengguna yang disimpan. |
| Situs & Konten | [cache_items](site.md) | Tabel yang dipakai driver cache database. Jika Redis tidak dikonfigurasi, cache disimpan di sini; waktu kedaluwarsa dan nilai yang diserialisasi disimpan berdasarkan key. |
| Situs & Konten | [scheduled_tasks](site.md) | Status berjalan tugas terjadwal. Satu baris per tugas; mencatat interval, waktu berjalan berikutnya, kunci yang dipegang, dan hasil terakhir; kolom waktu berupa Unix timestamp. |
| Situs & Konten | [scheduled_queue](site.md) | Antrean tugas sekali jalan. `Schedule::soon()` menulis id tugas, payload, dan waktu kedaluwarsa ke sini, dieksekusi pada detak jantung berikutnya; callback didaftarkan di `schedule.handlers`, tidak menyimpan closure. |
| Situs & Konten | [scheduled_runs](site.md) | Apa yang baru saja dijalankan penjadwal. Tugas normal dan tugas antrean masing-masing dicatat satu baris; `Schedule::recentRuns()` dan `Schedule::running()` membaca tabel ini; catatan yang lebih dari 7 hari dibersihkan oleh detak jantung. |
| Situs & Konten | [plugin_migrations](site.md) | Catatan eksekusi migrasi plugin. `php bin/nomen plugins migrate` menentukan migrasi mana yang sudah berjalan berdasarkan tabel dan nama file. |
