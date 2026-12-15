# Struktur Data

Struktur jadual adalah berdasarkan `database/schema.sql`; halaman ini dijana daripadanya. Versi SQLite ada dalam `database/schema.sqlite.sql`, dan naik taraf menggunakan skrip inkremental di bawah `database/migrations/` (dilaksanakan oleh `php bin/nomen upgrade`).

| Kumpulan | Jadual | Keterangan |
|---|---|---|
| Akaun & Identiti | [users](account.md) | Jadual utama akaun. Satu baris satu akaun; hash kata laluan, status, peranan, dan suis TOTP semuanya ada di sini. |
| Akaun & Identiti | [user_activity](account.md) | Masa aktif terakhir dan IP. Permintaan yang telah log masuk ditulis mengikut selang pendikit dalam `config/activity.php`; senarai dalam talian panel admin juga membaca jadual ini dan tidak mengubah `users.updated_at`. |
| Akaun & Identiti | [user_emails](account.md) | E-mel di bawah akaun. Satu akaun boleh mengikat beberapa e-mel, salah satunya ialah e-mel utama; log masuk, notifikasi, dan pemulihan ditentukan oleh status pengesahan di sini. |
| Akaun & Identiti | [pending_registrations](account.md) | Pendaftaran yang menunggu pengaktifan. Selepas mengisi borang pendaftaran tetapi belum mengklik pautan pengaktifan, data disimpan sementara di sini; dipadam selepas pengaktifan atau luput. |
| Akaun & Identiti | [user_devices](account.md) | Peranti yang pernah log masuk. Dibezakan mengikut `device_id`, merekod IP dan UA; `trusted_at` yang tidak kosong bermaksud pemilik tapak atau pengguna telah mempercayai peranti ini. |
| Akaun & Identiti | [user_biometrics](account.md) | Kelayakan WebAuthn / biometrik. Kunci awam disimpan di sini, kunci peribadi berada pada peranti pengguna; semasa log masuk, satu pengesahan tandatangan dilakukan. |
| Akaun & Identiti | [user_totp_secrets](account.md) | Kunci dan status didayakan pengesahan dua langkah (TOTP). Kunci berada dalam jadual berasingan; memadam satu baris sama dengan mematikan pengesahan dua langkah akaun tersebut. |
| Akaun & Identiti | [user_recovery_codes](account.md) | Kod pemulihan sandaran. Setiap kod hanya digunakan sekali; selepas digunakan, masa ditandakan; apabila semua habis, perlu dijana semula. |
| Akaun & Identiti | [user_temp_keys](account.md) | Kunci sementara. Kelayakan sekali guna untuk situasi yang tidak selesa memasukkan kata laluan; luput terus tidak sah. |
| Akaun & Identiti | [user_groups](account.md) | Keahlian pengguna dan kumpulan kebenaran. Seorang pengguna boleh berada dalam beberapa kumpulan serentak; kebolehan diambil sebagai kesatuan (union); kumpulan tersirat (`*` / `user`) tidak ditulis di sini. |
| Akaun & Identiti | [group_rules](account.md) | Peraturan ganti yang ditulis pada halaman "Kebenaran" panel admin, diutamakan berbanding nilai lalai `config/permissions.php`; memadam satu baris bermaksud kembali kepada konfigurasi. |
| Akaun & Identiti | [permission_groups](account.md) | Kumpulan kebenaran tersuai yang dicipta di halaman “Kebenaran” panel pentadbir; kumpulan terbina dalam masih ditakrifkan dalam `config/permissions.php`. |
| OAuth & Platform Terbuka | [oauth_clients](oauth.md) | Aplikasi OAuth. `client_id` / `client_secret`, senarai putih panggil balik, skop yang dibenarkan, dan pembangun pemilik semuanya dalam jadual ini. |
| OAuth & Platform Terbuka | [oauth_authorization_codes](oauth.md) | Kod kebenaran sekali guna. Sah selama 10 minit; serta-merta terbatal apabila ditukar dengan token; satu kod hanya boleh ditukar sekali. |
| OAuth & Platform Terbuka | [oauth_access_tokens](oauth.md) | Token akses yang telah diterbitkan. Jadual hanya mengandungi hash; teks jelas hanya dikembalikan kepada aplikasi sekali, semasa penerbitan. |
| OAuth & Platform Terbuka | [oauth_refresh_tokens](oauth.md) | Token muat semula. Sama-sama hanya menyimpan hash; sekali dimuat semula, yang lama serta-merta terbatal dan yang baharu diterbitkan. |
| OAuth & Platform Terbuka | [developers](oauth.md) | Profil pembangun aplikasi. Pada platform terbuka, seorang pembangun boleh memiliki beberapa aplikasi; aplikasi merujuk balik melalui `developer_id`. |
| OAuth & Platform Terbuka | [user_authorizations](oauth.md) | Rekod kebenaran pengguna terhadap aplikasi. Digunakan untuk menentukan "setelah diberi kebenaran tidak perlu pengesahan semula", dan membolehkan pengguna membatalkannya pada halaman tetapan. |
| OAuth & Platform Terbuka | [user_app_subjects](oauth.md) | Pemetaan sub peringkat aplikasi. `sub` OIDC dijana mengikut aplikasi; orang yang sama mendapat nilai berbeza dalam aplikasi yang berbeza. |
| Kunci Bot | [bot_keys](bot.md) | Jadual utama BotKey. Hanya hash SHA-256 kunci asal disimpan; platform, skop, senarai putih sumber, dan masa luput semuanya di sini. Satu kunci boleh meliputi beberapa platform serentak. |
| Kunci Bot | [bot_approvals](bot.md) | Peristiwa kelulusan BotKey di tapak ini. payload dan hash ditetapkan semasa penciptaan; yang dilaksanakan selepas kelulusan ialah kandungan inilah. |
| Kunci Bot | [bot_events](bot.md) | Log peristiwa ringan BotKey. Merekod panggilan kunci, kelulusan, hasil pelaksanaan, dan IP sumber; kunci asal tidak masuk ke pangkalan data. |
| Log Masuk Pihak Ketiga | [identity_providers](identity.md) | Konfigurasi penyedia log masuk pihak ketiga. GitHub / Google / Microsoft / CaelLabID ialah praset; anda juga boleh menambah penyedia OAuth2 sendiri. |
| Log Masuk Pihak Ketiga | [user_identities](identity.md) | Hubungan pengikatan antara pengguna dan identiti pihak ketiga. Satu akaun boleh mengikat beberapa penyedia; hanya yang e-melnya disahkan digabung secara automatik ke akaun dengan e-mel yang sama. |
| Pemulihan Akaun & Keluarga | [account_recovery_requests](recovery.md) | Tiket rayuan pemulihan akaun. Maklumat yang diisi pengguna, bahan bukti yang dimuat naik, keputusan semakan pentadbir, dan token pemulihan sekali guna semuanya ada di sini. |
| Pemulihan Akaun & Keluarga | [family_groups](recovery.md) | Kumpulan keluarga. Hanya digunakan jika ciri pilihan `guardians` didayakan; satu akaun bawah umur tergolong dalam satu kumpulan keluarga. |
| Pemulihan Akaun & Keluarga | [family_members](recovery.md) | Ahli keluarga dan hubungan penjagaan. Merekod siapa penjaga siapa, sama ada jemputan diterima, dan sama ada hubungan telah ditamatkan. |
| Tapak & Kandungan | [site_settings](site.md) | Tetapan tapak yang boleh diubah pada halaman "Tetapan" panel admin. Disimpan sebagai pasangan kunci-nilai, menimpa nilai lalai bernama sama dalam `config/`. |
| Tapak & Kandungan | [app_meta](site.md) | Meta-maklumat tapak. Merekod versi terpasang dan status naik taraf; `php bin/nomen upgrade` bergantung padanya untuk menentukan sama ada ada migrasi yang perlu dijalankan. |
| Tapak & Kandungan | [activity_logs](site.md) | Log aktiviti. Log masuk, menukar kata laluan, dan operasi admin semuanya direkod di sini; panel admin memaparkan mengikut UNID, dan pemalam menulis melalui `ActivityLog::record`. |
| Tapak & Kandungan | [notifications](site.md) | Notifikasi dalam tapak. `notification.created` hanya dicetuskan selepas masuk ke pangkalan data; sama ada e-mel dihantar ditentukan oleh suis kategori pengguna. |
| Tapak & Kandungan | [user_notification_settings](site.md) | Suis kategori notifikasi. Tiada rekod bermakna semuanya mengikut lalai; hanya baris kategori yang diubah pengguna disimpan. |
| Tapak & Kandungan | [cache_items](site.md) | Jadual yang digunakan oleh pemacu cache pangkalan data. Apabila Redis tidak dikonfigurasi, cache diletakkan di sini; masa luput dan nilai bersiri disimpan mengikut key. |
| Tapak & Kandungan | [scheduled_tasks](site.md) | Status berjalan tugas berjadual. Satu baris setiap tugas; merekod selang, masa berjalan seterusnya, kunci yang dipegang, dan keputusan terakhir; lajur masa semuanya cap masa Unix. |
| Tapak & Kandungan | [scheduled_queue](site.md) | Baris gilir tugas sekali jalan. `Schedule::soon()` menulis id tugas, payload, dan masa luput ke sini, dilaksanakan pada degupan jantung seterusnya; panggil balik didaftarkan dalam `schedule.handlers`, dan tidak menyimpan penutup (closure). |
| Tapak & Kandungan | [scheduled_runs](site.md) | Apa yang baru sahaja dijalankan oleh penjadual. Tugas biasa dan tugas baris gilir masing-masing direkod satu baris; `Schedule::recentRuns()` dan `Schedule::running()` membaca jadual ini; rekod yang melebihi 7 hari dibersihkan oleh degupan jantung. |
| Tapak & Kandungan | [plugin_migrations](site.md) | Rekod pelaksanaan migrasi pemalam. `php bin/nomen plugins migrate` menentukan mana yang telah dijalankan berdasarkan jadual dan nama fail. |
