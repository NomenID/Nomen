# config/app.php

> Halaman ini dijana oleh `code-scripts/docgen.php`; selepas mengubah kod, jana semula sahaja — ubahan manual akan ditimpa.
>
> Sumber: `config/app.php`

Konfigurasi utama rangka kerja: nombor versi, parameter keselamatan, tempoh sah sesi, ambang had kadar, suis ciri pilihan, sambungan pangkalan data dan Redis. Kebanyakan kunci boleh ditimpa melalui `.env` atau `config/installed.php` yang dijana pemasang; «nilai lalai» dalam jadual ialah nilai sandaran yang digunakan apabila kedua-duanya tidak ditetapkan.

59 item keseluruhan.

## Basics

| Kunci | Pemboleh ubah persekitaran | Nilai lalai | Keterangan |
|---|---|---|---|
| `name` | — | ← brand.name | Diambil daripada `name` dalam `config/brand.php` |
| `version` | — | 1.17.3 | Nombor versi; satu-satunya tempat dalam seluruh repositori. Ubah di sini semasa keluaran; skrip pembungkusan mengambil nama pakej daripadanya |
| `base_url` | — | ← brand.base_url | Diambil daripada `base_url` dalam `config/brand.php` |

## Security

| Kunci | Pemboleh ubah persekitaran | Nilai lalai | Keterangan |
|---|---|---|---|
| `pepper` | `APP_PEPPER` | change-me-to-another-random-string | AMARAN: pepper ialah sebahagian daripada setiap cincangan kata laluan. Setelah digunakan secara langsung, ia tidak boleh diubah lagi; mengubahnya menjadikan setiap kata laluan sedia ada tidak dapat disahkan, tanpa jalan kembali. |
| `secret_key` | `APP_SECRET` | change-me-to-a-random-string | Kini tidak digunakan; disimpan untuk kegunaan akan datang. |
| `csrf_enabled` | — | true | Sama ada token CSRF disemak. Biasanya jangan matikan; jika dimatikan, semua borang tiada perlindungan lintas-situs |

## Session

| Kunci | Pemboleh ubah persekitaran | Nilai lalai | Keterangan |
|---|---|---|---|
| `session_lifetime` | — | 7200 | Tempoh sah kuki untuk pelawat yang tidak log masuk: 2 jam |
| `session_name` | — | ← brand.session_name | Diambil daripada `session_name` dalam `config/brand.php` |
| `login_ttl` | — | 2592000 | Tempoh sah lalai selepas log masuk: log masuk semula selepas 30 hari tidak aktif; setiap lawatan memanjangkannya. |
| `login_max_ttl` | — | 7776000 | Had atas ketat dari saat log masuk: 90 hari, kemudian log masuk baharu diperlukan. |
| `login_captcha_threshold` | — | 5 | Perlindungan log masuk: percubaan log masuk setiap IP seminit yang melebihi nilai ini memerlukan captcha |
| `login_ip_hard_limit` | — | 20 | Had atas ketat percubaan log masuk setiap IP seminit; melebihi ini, tolak |
| `two_factor_pending_ttl` | — | 600 | Tempoh sah sesi faktor kedua yang belum selesai (saat) |
| `login_failed_method_ttl` | — | 900 | Berapa lama halaman log masuk mengingati «kaedah ini sudah dicuba» (saat); selepas itu petunjuk digugurkan supaya kembali pada keesokan hari tidak mengelirukan. |
| `support_email` | — | ← brand.support_email | Alamat hubungan awam yang dipaparkan kepada pengguna; jangan letak peti mel pentadbiran peribadi di sini. |
| `admin_notify_email` | — | ← brand.admin_notify_email | Penerima notis pentadbiran «tiket baharu»: peti mel pentadbir sendiri, berasingan daripada support_email. Notis dikumpulkan mengikut admin_notify_window di bawah; bukan satu e-mel setiap tiket. |
| `recovery_ctx_ttl` | — | 7200 | Tempoh sah konteks akaun untuk pemulihan akaun di halaman rayuan (saat) |
| `recovery_submit_limit` | — | 5 | Penghantaran rayuan setiap IP |
| `recovery_submit_window` | — | 3600 | Tetingkap untuk had di atas (saat) |
| `recovery_token_ttl` | — | 604800 | Tempoh sah pautan log masuk pemulihan (saat) |
| `recovery_attach_max_bytes` | — | 1048576 | Had bukti setiap imej (1 MB; fail yang lebih besar ditolak) |
| `recovery_attach_max_count` | — | 5 | Bilangan imej maksimum setiap rayuan |
| `recovery_attach_tmp_ttl` | — | 7200 | Berapa lama imej berperingkat yang belum dihantar disimpan (saat) |
| `recovery_upload_limit` | — | 40 | Muat naik setiap IP sejam |
| `recovery_upload_window` | — | 3600 | Tetingkap statistik bagi had bilangan muat naik di atas (saat) |
| `admin_notify_window` | — | 86400 | Tetingkap pendikit untuk notis pentadbiran «tiket baharu» (saat). Satu tetingkap dikongsi di seluruh situs: tiket pertama dalam satu tetingkap menghantar e-mel ringkasan serta-merta; tiket berikutnya dalam tetingkap yang sama disimpan tanpa e-mel dan dimasukkan ke tetingkap seterusnya. 86400 = paling banyak satu e-mel sehari (lalai yang diminta); rendahkannya untuk notis yang lebih pantas. |

## OAuth

| Kunci | Pemboleh ubah persekitaran | Nilai lalai | Keterangan |
|---|---|---|---|
| `auth_code_ttl` | — | 600 | Tempoh sah kod kebenaran: 10 minit |
| `access_token_ttl` | — | 3600 | Tempoh sah token akses: 1 jam |
| `refresh_token_ttl` | — | 15552000 | Tempoh sah token muat semula: 180 hari |
| `token_hash_algorithm` | — | sha512 | Algoritma cincangan token (mengekalkan baris SHA-256 lama boleh disahkan) |

## features

Ciri pilihan: semuanya dimatikan secara lalai, jadi situs hanya mengaktifkan apa yang diperlukan. guardians — penyeliaan keluarga dan bawah umur (persetujuan ibu bapa, e-mel ibu bapa, halaman keluarga); country — bertanya negara / wilayah semasa pendaftaran (dengan praisi IP). Langkah «Sambungan» pemasang boleh mengaktifkannya; selepas itu edit bahagian features dalam config/installed.php atau gunakan pemboleh ubah persekitaran.

| Kunci | Pemboleh ubah persekitaran | Nilai lalai | Keterangan |
|---|---|---|---|
| `features.guardians` | — | mati (aktifkan dengan FEATURE_* atau `installed.php`) | Penyeliaan keluarga dan bawah umur: persetujuan ibu bapa, e-mel ibu bapa, halaman keluarga |
| `features.country` | — | mati (aktifkan dengan FEATURE_* atau `installed.php`) | Mengisi negara / wilayah semasa pendaftaran (dengan praisi IP) |
| `features.botkeys` | — | mati (aktifkan dengan FEATURE_* atau `installed.php`) | — |

## Lain-lain

| Kunci | Pemboleh ubah persekitaran | Nilai lalai | Keterangan |
|---|---|---|---|
| `language_default` | `APP_LANGUAGE` | zh-hans | Bahasa sandaran apabila pengguna tidak log masuk dan bahasa pelayar tidak sepadan dengan apa-apa; langkah «Situs» pemasang menetapkannya. |
| `language_allow_switch` | — | true | Apabila dimatikan, situs sentiasa menggunakan bahasa lalai: pemilih bahasa, ?lang= dan keutamaan setiap akaun berhenti berfungsi. |

## Database

Pemandu ialah mysql / mariadb / sqlite; SQLite menggunakan path, relatif kepada akar projek; medan lain diabaikan.

| Kunci | Pemboleh ubah persekitaran | Nilai lalai | Keterangan |
|---|---|---|---|
| `db.driver` | `DB_DRIVER` | mysql | `mysql` / `mariadb` / `sqlite`; apabila menulis `sqlite`, hanya `path` dilihat |
| `db.host` | `DB_HOST` | 127.0.0.1 | Nama hos MySQL atau IP |
| `db.port` | `DB_PORT` | 3306 | Port MySQL |
| `db.name` | `DB_NAME` | nomen | Nama pangkalan data |
| `db.user` | `DB_USER` | nomen | Akaun pangkalan data. Setiap pangkalan data dengan akaun khusus sendiri; jangan gunakan root |
| `db.pass` | `DB_PASS` | '' | Kata laluan pangkalan data |
| `db.path` | `DB_PATH` | database/nomen.sqlite | Laluan fail SQLite; laluan relatif dikira daripada akar projek |

## Redis

| Kunci | Pemboleh ubah persekitaran | Nilai lalai | Keterangan |
|---|---|---|---|
| `redis.host` | `REDIS_HOST` | 127.0.0.1 | Nama hos Redis atau IP |
| `redis.port` | `REDIS_PORT` | 6379 | Port Redis |
| `redis.db` | `REDIS_DB` | 0 | Nombor pangkalan data Redis; alihkan apabila instans dikongsi dengan program lain |
| `redis.password` | `REDIS_PASSWORD` | '' | Kata laluan Redis; biarkan kosong jika tiada kata laluan |

## Cache

| Kunci | Pemboleh ubah persekitaran | Nilai lalai | Keterangan |
|---|---|---|---|
| `cache.file_max_mb` | `CACHE_FILE_MAX_MB` | 64 | Had direktori cache fail; entri paling lama disingkirkan dahulu. 0 = tanpa had. |

## OAuth scopes

Skop OAuth yang tersedia

| Kunci | Pemboleh ubah persekitaran | Nilai lalai | Keterangan |
|---|---|---|---|
| `scopes.openid` | — | Profil asas | Hanya memberi `sub`, pengecam identiti |
| `scopes.profile` | — | nama pengguna, nama paparan, avatar | Nama paparan dan avatar |
| `scopes.email` | — | E-mel disahkan | E-mel disahkan |
| `scopes.gender` | — | Jantina | — |
| `scopes.birthdate` | — | Tarikh lahir | — |
| `scopes.bot.keys` | — | Mencipta dan mengurus kunci bot untuk anda | — |

## scope_risks

Tahap risiko halaman kebenaran (low / medium / high). Yang tidak ditulis menggunakan lalai teras (lihat OAuthClients): identiti rendah, hubungan dan profil sederhana, yang boleh bertindak bagi pihak pengguna tinggi. Skop yang ditambah pemalam secara lalai high.

| Kunci | Pemboleh ubah persekitaran | Nilai lalai | Keterangan |
|---|---|---|---|
| `scope_risks.email` | — | medium | — |
| `scope_risks.gender` | — | medium | — |
| `scope_risks.birthdate` | — | medium | — |
| `scope_risks.bot.keys` | — | high | — |

## Lain-lain

| Kunci | Pemboleh ubah persekitaran | Nilai lalai | Keterangan |
|---|---|---|---|
| `webauthn_origin` | — | ← brand.base_url | RP ID WebAuthn; mesti sepadan dengan situs dalam bar alamat pelayar |
| `webauthn_rp_name` | — | ← brand.name | Nama situs yang dipaparkan dalam tetingkap WebAuthn |
