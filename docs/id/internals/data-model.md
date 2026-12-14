<h1>Model Data</h1>

Ada 30 tabel, dengan `users` di pusatnya. Antar tabel **tidak ada batasan foreign key**; relasi acuan dijaga di lapisan aplikasi — jadi menghapus pengguna, memindahkan basis data, atau mengisi data uji tidak akan dihalangi batasan apa pun, dengan konsekuensi baris yatim (orphan) harus dibersihkan sendiri.

## Akun

```
users ─┬─ user_emails            一个账号多个邮箱，主邮箱标在这里
       ├─ user_devices           登录过的设备（IP / UA / 是否信任）
       ├─ user_biometrics        WebAuthn 凭据（公钥在库，私钥在用户设备）
       ├─ user_totp_secrets      两步验证密钥
       ├─ user_recovery_codes    一次性恢复码
       ├─ user_temp_keys         临时密钥
       ├─ user_groups            权限组归属（组定义在 config/permissions.php）
       ├─ pending_registrations  没点激活链接的注册（临时数据）
       └─ user_identities ─────── identity_providers   第三方身份绑定
```

Untuk izin ada satu tabel lagi, `group_rules`: otorisasi override yang ditulis di halaman "Izin" pada panel admin (grup × kemampuan = izinkan / tolak), terhubung ke `user_groups` berdasarkan nama grup, dan tidak digantungkan pada pengguna tertentu.

Beberapa hal yang sering menjebak:

- `users.email` adalah **kolom lama**; data sebenarnya dari beberapa email ada di `user_emails`. Untuk menilai "apakah ada email yang terverifikasi" kedua sisi harus dicek bersama.
- `users.unid` adalah ULID 26 karakter dan **hanya inilah yang terlihat dari luar**; `users.id` tetap kunci utama auto-increment, dan plugin serta hook selalu melihat int.
- `email_verified` hanya mengurus email utama. Jika akun anak tidak punya email sendiri, dipakai konfirmasi orang tua (`FamilyHelper::guardianConfirmed()`).
- Perangkat dicatat "begitu pernah terlihat", bukan daftar putih (whitelist): `trusted_at` hanya memengaruhi penilaian kebijakan verifikasi dua langkah.

## Identitas pihak ketiga dan sub

```
identity_providers    提供方配置（GitHub / Google / Microsoft / CaelLabID / 自定义）
user_identities       谁绑了哪个提供方的哪个外部 ID
user_app_subjects     某个账号在某个 OAuth 应用里的 sub
```

`user_app_subjects` adalah kunci OIDC: **`sub` dibuat per aplikasi** — pengguna yang sama mendapat sub berbeda di aplikasi berbeda, sehingga antar aplikasi tidak bisa menyambungkan akun lewat sub. Jangan kirim `users.id` ke pihak yang terintegrasi.

Identitas pihak ketiga dengan email terverifikasi otomatis digabung ke akun dengan email yang sama; jika belum terverifikasi atau tidak memberi email, dibuatkan akun baru.

## Platform terbuka

```
developers             开发者档案（一个开发者可以有多个应用）
oauth_clients          应用：client_id / secret 哈希 / 回调白名单 / scopes
user_authorizations    用户对应用的历史授权（判「已授权就不用再确认」）
oauth_authorization_codes   一次性授权码（10 分钟）
oauth_access_tokens         访问令牌（只存哈希，默认 1 小时）
oauth_refresh_tokens        刷新令牌（只存哈希，180 天，刷新一次旧的失效）
```

Di tabel token **tidak ada teks polos (plaintext)**. Teks polos hanya dikembalikan ke aplikasi sekali pada saat penerbitan; jika hilang setelah itu, satu-satunya jalan adalah mengizinkan ulang.

## Keluarga dan pemulihan

```
family_groups                  家庭组
family_members                 成员与监护关系（谁是谁的监护人、邀请状态、解除时间）
account_recovery_requests      找回账号的申诉工单
```

Di `account_recovery_requests` tersimpan token pemulihan sekali pakai (hash) dan jalur berkas bukti. Setelah tiket disetujui, dikirim tautan sekali pakai yang berlaku 7 hari; begitu dipakai, langsung hangus.

## Operasional situs

```
site_settings                 后台「设置」里改的东西（键值对，覆盖 config/ 默认值）
app_meta                      已安装版本、升级状态
activity_logs                 登录与后台操作日志
notifications                 站内通知
user_notification_settings    通知分类开关（没有记录表示走默认）
cache_items                   数据库缓存驱动的存储
plugin_migrations             插件迁移执行记录
```

`cache_items` dan `plugin_migrations` **boleh hilang**: membersihkan cache tidak memengaruhi bisnis, dan jika catatan migrasi hilang, `plugins migrate` berikutnya akan dijalankan ulang (karena itu skrip migrasi harus bisa dijalankan berulang, atau memastikan dirinya belum pernah dijalankan).

## Yang wajib dicadangkan

| Tabel | Apa jadinya jika hilang |
| --- | --- |
| `users` / `user_emails` / `user_identities` | Semua akun lenyap |
| `user_biometrics` / `user_totp_secrets` / `user_recovery_codes` | Verifikasi dua langkah dan biometrik pengguna semua gagal; hanya tersisa jalur pemulihan |
| `oauth_clients` | Semua pihak yang terintegrasi langsung tidak berlaku |
| `site_settings` | Setelan admin kembali ke nilai bawaan `config/` |
| `activity_logs` / `notifications` | Riwayat hilang, bisnis tidak terpengaruh |

Kehilangan `cache_items` / `plugin_migrations` hampir tidak terasa.

## Pertimbangan UNID

Kunci utama tetap int auto-increment: mengubahnya berarti menyentuh semua tabel terkait, kontrak plugin, dan parameter hook — terlalu merusak. Karena itu ditambahkan satu kolom terpisah, `unid`:

- Di `schema.sql` situs yang baru dipasang, kolom ini `NOT NULL`, dan dibuat secara eksplisit oleh kode penyisipan (`Unid::generate()`).
- Situs lama menambah kolom yang **boleh kosong** lewat migrasi saat upgrade, dan `Unid::backfill()` di `php bin/nomen upgrade` mengisinya bertahap (500 baris per tahap).
- URL, log, dan CSV di panel admin memakai UNID; plugin tetap menerima int.

Tabel mana saja yang punya `unid`: `users`, `activity_logs`, `account_recovery_requests`, `family_groups`. Tabel lain tidak menampakkan nomor ke luar, jadi tidak ditambahkan.

## Dua jenis basis data

`database/schema.sql` (MySQL/MariaDB) dan `database/schema.sqlite.sql` (SQLite) **dipelihara berdampingan**, dan skrip migrasinya juga berpasangan (`*.mysql.sql` / `*.sqlite.sql`).

Saat menulis SQL, perhatikan perbedaan kedua sisi:

| MySQL | SQLite |
| --- | --- |
| `AUTO_INCREMENT` | `INTEGER PRIMARY KEY AUTOINCREMENT` |
| `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4` | tidak ada |
| `datetime DEFAULT CURRENT_TIMESTAMP` | `TEXT NOT NULL DEFAULT (datetime('now','localtime'))` |
| `enum('a','b')` | `TEXT` + pengesahan di lapisan aplikasi |

Saat mengubah struktur tabel, **kedua berkas harus diubah**, dan jalankan keduanya di lokal sebelum diserahkan. CI hanya menjalankan SQLite (`tests/run.php`), jadi kesalahan sintaks MySQL harus diverifikasi sendiri di lokal.

## Kueri

Plugin yang mengueri tabelnya sendiri mengambil PDO lewat `Database::getInstance()`, mengikuti driver situs:

```php
$db = \Nomen\Src\Database::getInstance();
$stmt = $db->prepare('SELECT * FROM bookmarks WHERE user_id = :id ORDER BY id DESC LIMIT 20');
$stmt->execute([':id' => $userId]);
```

Tiga aturan:

- **Selalu pakai prepared statement**, jangan merangkai masukan pengguna ke dalam SQL.
- Jangan mengueri basis data di dalam perulangan (jenis yang jalan lagi sebelum selesai); ambil sekaligus dengan `IN (...)` atau pakai cache.
- Untuk paginasi tabel besar pakai `WHERE id < :last ORDER BY id DESC LIMIT n`, jangan `LIMIT offset, n` — makin ke belakang akan makin lambat.
