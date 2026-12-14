<h1>Model Data</h1>

30 jadual, dengan `users` sebagai pusatnya. Antara jadual **tiada kekangan kunci asing (foreign key)**; hubungan rujukan dijaga di lapisan aplikasi — justeru memadam pengguna, memindah pangkalan data, atau mengisi data ujian tidak akan dihalang sebarang kekangan, dengan kosnya baris yatim (orphan) perlu dibersihkan sendiri.

## Akaun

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

Untuk kebenaran ada satu lagi jadual, `group_rules`: kebenaran tindih (override) yang ditulis pada halaman "Kebenaran" di panel admin (kumpulan × kebolehan = benarkan / tolak), dikaitkan dengan `user_groups` mengikut nama kumpulan, dan tidak digantung pada pengguna tertentu.

Beberapa perkara yang mudah terlepas pandang:

- `users.email` ialah **medan lama**; data sebenar bagi berbilang e-mel berada dalam `user_emails`. Untuk menilai "adakah ada e-mel yang disahkan", kedua-dua pihak perlu diperiksa serentak.
- `users.unid` ialah ULID 26 aksara dan **hanya inilah yang didedahkan ke luar**; `users.id` kekal sebagai kunci utama auto-increment, dan plugin serta hook sentiasa melihat int.
- `email_verified` hanya berkaitan e-mel utama. Jika akaun kanak-kanak tiada e-mel sendiri, pengesahan ibu bapa/penjaga digunakan (`FamilyHelper::guardianConfirmed()`).
- Peranti direkod "apabila pernah dilihat", bukan senarai putih (whitelist): `trusted_at` hanya mempengaruhi pertimbangan dasar pengesahan dua langkah.

## Identiti pihak ketiga dan sub

```
identity_providers    提供方配置（GitHub / Google / Microsoft / CaelLabID / 自定义）
user_identities       谁绑了哪个提供方的哪个外部 ID
user_app_subjects     某个账号在某个 OAuth 应用里的 sub
```

`user_app_subjects` ialah kunci kepada OIDC: **`sub` dijana mengikut aplikasi** — pengguna yang sama menerima sub berbeza dalam aplikasi berbeza, maka aplikasi tidak dapat menghubungkan akaun antara satu sama lain melalui sub. Jangan hantar `users.id` kepada pihak yang bersepadu.

Identiti pihak ketiga yang e-melnya disahkan akan digabung automatik ke akaun dengan e-mel yang sama; jika tidak disahkan atau tidak memberikan e-mel, akaun baharu dicipta.

## Platform terbuka

```
developers             开发者档案（一个开发者可以有多个应用）
oauth_clients          应用：client_id / secret 哈希 / 回调白名单 / scopes
user_authorizations    用户对应用的历史授权（判「已授权就不用再确认」）
oauth_authorization_codes   一次性授权码（10 分钟）
oauth_access_tokens         访问令牌（只存哈希，默认 1 小时）
oauth_refresh_tokens        刷新令牌（只存哈希，180 天，刷新一次旧的失效）
```

Dalam jadual token **tiada teks jelas (plaintext)**. Teks jelas hanya dikembalikan kepada aplikasi sekali sahaja semasa penerbitan; jika hilang selepas itu, satu-satunya jalan ialah memberi kebenaran semula.

## Keluarga dan pemulihan

```
family_groups                  家庭组
family_members                 成员与监护关系（谁是谁的监护人、邀请状态、解除时间）
account_recovery_requests      找回账号的申诉工单
```

Dalam `account_recovery_requests` tersimpan token pemulihan pakai sekali (hash) dan laluan bahan bukti. Selepas tiket diluluskan, dihantar pautan pakai sekali yang sah selama 7 hari; sebaik digunakan, ia terus luput.

## Operasi tapak

```
site_settings                 后台「设置」里改的东西（键值对，覆盖 config/ 默认值）
app_meta                      已安装版本、升级状态
activity_logs                 登录与后台操作日志
notifications                 站内通知
user_notification_settings    通知分类开关（没有记录表示走默认）
cache_items                   数据库缓存驱动的存储
plugin_migrations             插件迁移执行记录
```

`cache_items` dan `plugin_migrations` **boleh hilang**: membersihkan cache tidak menjejaskan perniagaan, dan jika rekod migrasi hilang, `plugins migrate` berikutnya akan dijalankan semula (sebab itu skrip migrasi perlu boleh dijalankan berulang kali, atau memastikan ia belum pernah dijalankan).

## Yang wajib disandarkan

| Jadual | Apa jadi jika hilang |
| --- | --- |
| `users` / `user_emails` / `user_identities` | Semua akaun hilang |
| `user_biometrics` / `user_totp_secrets` / `user_recovery_codes` | Pengesahan dua langkah dan biometrik pengguna semuanya terbatal; hanya laluan pemulihan yang tinggal |
| `oauth_clients` | Semua pihak bersepadu terus terbatal serta-merta |
| `site_settings` | Tetapan admin kembali kepada nilai lalai `config/` |
| `activity_logs` / `notifications` | Sejarah hilang, perniagaan tidak terjejas |

Kehilangan `cache_items` / `plugin_migrations` hampir tidak terasa.

## Pertimbangan UNID

Kunci utama kekal sebagai int auto-increment: mengubahnya bermakna menyentuh semua jadual berkaitan, kontrak plugin, dan parameter hook — terlalu merosakkan. Sebab itu ditambah satu lajur berasingan, `unid`:

- Dalam `schema.sql` tapak yang baharu dipasang, ia `NOT NULL`, dan dijana secara eksplisit oleh kod sisipan (`Unid::generate()`).
- Tapak lama menambah lajur yang **boleh kosong (nullable)** melalui migrasi semasa naik taraf, dan `Unid::backfill()` dalam `php bin/nomen upgrade` mengisinya secara berkelompok (500 baris setiap kelompok).
- URL, log, dan CSV di panel admin menggunakan UNID; plugin masih menerima int.

Jadual mana yang mempunyai `unid`: `users`, `activity_logs`, `account_recovery_requests`, `family_groups`. Jadual lain tidak mendedahkan nombor ke luar, jadi tidak ditambah.

## Dua jenis pangkalan data

`database/schema.sql` (MySQL/MariaDB) dan `database/schema.sqlite.sql` (SQLite) **diselenggara secara selari**, dan skrip migrasi juga berpasangan (`*.mysql.sql` / `*.sqlite.sql`).

Semasa menulis SQL, perhatikan perbezaan antara kedua-duanya:

| MySQL | SQLite |
| --- | --- |
| `AUTO_INCREMENT` | `INTEGER PRIMARY KEY AUTOINCREMENT` |
| `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4` | tiada |
| `datetime DEFAULT CURRENT_TIMESTAMP` | `TEXT NOT NULL DEFAULT (datetime('now','localtime'))` |
| `enum('a','b')` | `TEXT` + pengesahan di lapisan aplikasi |

Apabila mengubah struktur jadual, **kedua-dua fail perlu diubah**, dan jalankan kedua-duanya di tempatan sebelum diserahkan. CI hanya menjalankan SQLite (`tests/run.php`), jadi ralat sintaks MySQL perlu disahkan sendiri di tempatan.

## Kueri

Plugin yang mengueri jadualnya sendiri mendapat PDO melalui `Database::getInstance()`, mengikut pemacu tapak:

```php
$db = \Nomen\Src\Database::getInstance();
$stmt = $db->prepare('SELECT * FROM bookmarks WHERE user_id = :id ORDER BY id DESC LIMIT 20');
$stmt->execute([':id' => $userId]);
```

Tiga peraturan:

- **Sentiasa guna prepared statement**, jangan cantumkan input pengguna ke dalam SQL.
- Jangan kueri pangkalan data di dalam gelung (jenis yang berjalan semula sebelum yang sebelumnya selesai); sama ada ambil sekali gus dengan `IN (...)`, atau guna cache.
- Untuk pagination jadual besar, guna `WHERE id < :last ORDER BY id DESC LIMIT n`, bukan `LIMIT offset, n` — semakin ke belakang semakin perlahan.
