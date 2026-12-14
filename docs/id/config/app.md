# config/app.php

> Halaman ini dihasilkan oleh `code-scripts/docgen.php`; setelah mengubah kode, cukup hasilkan ulang — perubahan manual akan tertimpa.
>
> Sumber: `config/app.php`

Konfigurasi utama framework: nomor versi, parameter keamanan, masa berlaku sesi, ambang batas pembatasan laju, sakelar fitur opsional, koneksi basis data dan Redis. Sebagian besar kunci dapat ditimpa melalui `.env` atau `config/installed.php` yang dihasilkan pemasang; «nilai bawaan» dalam tabel adalah cadangan yang dipakai bila keduanya tidak diatur.

Total 59 item.

## Basics

| Kunci | Variabel lingkungan | Nilai bawaan | Keterangan |
|---|---|---|---|
| `name` | — | ← brand.name | Diambil dari `name` di `config/brand.php` |
| `version` | — | 1.17.3 | Nomor versi; satu-satunya tempat di seluruh repositori. Ubah di sini saat rilis; skrip pengemasan mengambil nama paket darinya |
| `base_url` | — | ← brand.base_url | Diambil dari `base_url` di `config/brand.php` |

## Security

| Kunci | Variabel lingkungan | Nilai bawaan | Keterangan |
|---|---|---|---|
| `pepper` | `APP_PEPPER` | change-me-to-another-random-string | PERINGATAN: pepper adalah bagian dari setiap hash kata sandi. Setelah live, pepper tidak boleh berubah selamanya; mengubahnya membuat semua kata sandi yang ada tidak dapat diverifikasi, tanpa jalan mundur. |
| `secret_key` | `APP_SECRET` | change-me-to-a-random-string | Saat ini tidak dipakai; disimpan untuk penggunaan mendatang. |
| `csrf_enabled` | — | true | Apakah token CSRF diperiksa. Normalnya jangan dimatikan; jika dimatikan, semua formulir kehilangan perlindungan lintas-situs |

## Session

| Kunci | Variabel lingkungan | Nilai bawaan | Keterangan |
|---|---|---|---|
| `session_lifetime` | — | 7200 | Masa berlaku cookie untuk pengunjung yang keluar: 2 jam |
| `session_name` | — | ← brand.session_name | Diambil dari `session_name` di `config/brand.php` |
| `login_ttl` | — | 2592000 | Masa berlaku bawaan setelah masuk: masuk lagi setelah 30 hari tidak aktif; setiap kunjungan memperpanjangnya. |
| `login_max_ttl` | — | 7776000 | Batas keras sejak saat masuk: 90 hari, lalu diperlukan masuk baru. |
| `login_captcha_threshold` | — | 5 | Perlindungan masuk: percobaan masuk per IP per menit yang di atasnya captcha diwajibkan |
| `login_ip_hard_limit` | — | 20 | Batas keras percobaan masuk per IP per menit; di atasnya, tolak |
| `two_factor_pending_ttl` | — | 600 | Masa berlaku sesi faktor kedua yang menunggu (detik) |
| `login_failed_method_ttl` | — | 900 | Berapa lama halaman masuk mengingat «metode ini sudah dicoba» (detik); setelah itu petunjuk dihilangkan agar kembali keesokan harinya tidak membingungkan. |
| `support_email` | — | ← brand.support_email | Alamat kontak publik yang ditampilkan ke pengguna; jangan gunakan kotak surat admin pribadi di sini. |
| `admin_notify_email` | — | ← brand.admin_notify_email | Penerima pemberitahuan admin «tiket baru»: kotak surat admin sendiri, terpisah dari support_email. Pemberitahuan dikumpulkan sesuai admin_notify_window di bawah; bukan satu email per tiket. |
| `recovery_ctx_ttl` | — | 7200 | Masa berlaku konteks akun untuk pemulihan akun di halaman banding (detik) |
| `recovery_submit_limit` | — | 5 | Pengajuan banding per IP |
| `recovery_submit_window` | — | 3600 | Jendela untuk batas di atas (detik) |
| `recovery_token_ttl` | — | 604800 | Masa berlaku tautan masuk pemulihan (detik) |
| `recovery_attach_max_bytes` | — | 1048576 | Batas bukti per gambar (1 MB; file yang lebih besar ditolak) |
| `recovery_attach_max_count` | — | 5 | Maksimum gambar per banding |
| `recovery_attach_tmp_ttl` | — | 7200 | Berapa lama gambar bertahap yang belum dikirim disimpan (detik) |
| `recovery_upload_limit` | — | 40 | Unggahan per IP per jam |
| `recovery_upload_window` | — | 3600 | Jendela statistik untuk batas jumlah unggahan di atas (detik) |
| `admin_notify_window` | — | 86400 | Jendela pembatasan pemberitahuan admin «tiket baru» (detik). Satu jendela dipakai bersama di seluruh situs: tiket pertama dalam satu jendela langsung mengirim email ringkasan; tiket berikutnya di jendela yang sama disimpan tanpa email dan dimasukkan ke jendela berikutnya. 86400 = paling banyak satu email per hari (bawaan yang diminta); kecilkan untuk pemberitahuan yang lebih cepat. |

## OAuth

| Kunci | Variabel lingkungan | Nilai bawaan | Keterangan |
|---|---|---|---|
| `auth_code_ttl` | — | 600 | Masa berlaku kode otorisasi: 10 menit |
| `access_token_ttl` | — | 3600 | Masa berlaku token akses: 1 jam |
| `refresh_token_ttl` | — | 15552000 | Masa berlaku token penyegar: 180 hari |
| `token_hash_algorithm` | — | sha512 | Algoritma hash token (menjaga baris SHA-256 lama tetap dapat diverifikasi) |

## features

Fitur opsional: semuanya nonaktif secara bawaan, jadi situs hanya mengaktifkan yang dibutuhkan. guardians — pengawasan keluarga dan anak di bawah umur (persetujuan orang tua, email orang tua, halaman keluarga); country — meminta negara / wilayah saat mendaftar (dengan isian awal dari IP). Langkah «Ekstensi» pemasang dapat mengaktifkannya; setelah itu edit bagian features di config/installed.php atau gunakan variabel lingkungan.

| Kunci | Variabel lingkungan | Nilai bawaan | Keterangan |
|---|---|---|---|
| `features.guardians` | — | nonaktif (aktifkan dengan FEATURE_* atau `installed.php`) | Pengawasan keluarga dan anak di bawah umur: persetujuan orang tua, email orang tua, halaman keluarga |
| `features.country` | — | nonaktif (aktifkan dengan FEATURE_* atau `installed.php`) | Mengisi negara / wilayah saat mendaftar (dengan isian awal dari IP) |
| `features.botkeys` | — | nonaktif (aktifkan dengan FEATURE_* atau `installed.php`) | — |

## Lainnya

| Kunci | Variabel lingkungan | Nilai bawaan | Keterangan |
|---|---|---|---|
| `language_default` | `APP_LANGUAGE` | zh-hans | Bahasa cadangan saat pengguna keluar dan bahasa browser tidak cocok dengan apa pun; langkah «Situs» pemasang mengaturnya. |
| `language_allow_switch` | — | true | Saat nonaktif, situs selalu memakai bahasa bawaan: pemilih bahasa, ?lang=, dan preferensi per akun berhenti bekerja. |

## Database

Driver adalah mysql / mariadb / sqlite; SQLite memakai path, relatif terhadap akar proyek; kolom lainnya diabaikan.

| Kunci | Variabel lingkungan | Nilai bawaan | Keterangan |
|---|---|---|---|
| `db.driver` | `DB_DRIVER` | mysql | `mysql` / `mariadb` / `sqlite`; saat menulis `sqlite` hanya `path` yang dilihat |
| `db.host` | `DB_HOST` | 127.0.0.1 | Nama host MySQL atau IP |
| `db.port` | `DB_PORT` | 3306 | Port MySQL |
| `db.name` | `DB_NAME` | nomen | Nama basis data |
| `db.user` | `DB_USER` | nomen | Akun basis data. Setiap basis data memakai akun khususnya sendiri, jangan gunakan root |
| `db.pass` | `DB_PASS` | '' | Kata sandi basis data |
| `db.path` | `DB_PATH` | database/nomen.sqlite | Jalur file SQLite; jalur relatif dihitung dari akar proyek |

## Redis

| Kunci | Variabel lingkungan | Nilai bawaan | Keterangan |
|---|---|---|---|
| `redis.host` | `REDIS_HOST` | 127.0.0.1 | Nama host Redis atau IP |
| `redis.port` | `REDIS_PORT` | 6379 | Port Redis |
| `redis.db` | `REDIS_DB` | 0 | Nomor basis data Redis; geser saat instance dipakai bersama program lain |
| `redis.password` | `REDIS_PASSWORD` | '' | Kata sandi Redis; biarkan kosong jika tidak ada kata sandi |

## Cache

| Kunci | Variabel lingkungan | Nilai bawaan | Keterangan |
|---|---|---|---|
| `cache.file_max_mb` | `CACHE_FILE_MAX_MB` | 64 | Batas direktori cache file; entri paling lama dibuang lebih dulu. 0 = tanpa batas. |

## OAuth scopes

Cakupan OAuth yang tersedia

| Kunci | Variabel lingkungan | Nilai bawaan | Keterangan |
|---|---|---|---|
| `scopes.openid` | — | Profil dasar | Hanya memberi `sub`, penanda identitas |
| `scopes.profile` | — | nama pengguna, nama tampilan, avatar | Nama tampilan dan avatar |
| `scopes.email` | — | Email terverifikasi | Email terverifikasi |
| `scopes.gender` | — | Jenis kelamin | — |
| `scopes.birthdate` | — | Tanggal lahir | — |
| `scopes.bot.keys` | — | Membuat dan mengelola kunci bot untuk Anda | — |

## scope_risks

Tingkat risiko halaman otorisasi (low / medium / high). Yang tidak ditulis memakai bawaan inti (lihat OAuthClients): jenis identitas rendah, kontak dan profil sedang, yang bisa bertindak atas nama pengguna tinggi. Cakupan yang ditambahkan plugin secara bawaan high.

| Kunci | Variabel lingkungan | Nilai bawaan | Keterangan |
|---|---|---|---|
| `scope_risks.email` | — | medium | — |
| `scope_risks.gender` | — | medium | — |
| `scope_risks.birthdate` | — | medium | — |
| `scope_risks.bot.keys` | — | high | — |

## Lainnya

| Kunci | Variabel lingkungan | Nilai bawaan | Keterangan |
|---|---|---|---|
| `webauthn_origin` | — | ← brand.base_url | RP ID WebAuthn; harus sama dengan situs di bilah alamat browser |
| `webauthn_rp_name` | — | ← brand.name | Nama situs yang ditampilkan di jendela WebAuthn |
