<h1>Veri modeli</h1>

Merkezinde `users` olan 30 tablo var. Tablolar arasında**foreign key kısıtı yok**; referanslar uygulama katmanında tutuluyor — böylece kullanıcı silmek, veritabanını taşımak ya da test verisi doldurmak hiçbir kısıta takılmaz. Bedeli, sahipsiz kalan satırları kendin temizlemek zorunda olman.

## Hesaplar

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

İzinler için bir de `group_rules` tablosu var: yönetim panelindeki «İzinler» sayfasında yazılan geçersiz kılan yetkilendirmeler (grup × yetenek = izin ver / reddet); `user_groups` ile grup adı üzerinden ilişkilenir, belirli bir kullanıcıya bağlanmaz.

Kolayca gözden kaçan birkaç nokta:

- `users.email` **eski bir alan**; çoklu e-postanın gerçek verisi `user_emails` içinde. Doğrulanmış bir e-posta olup olmadığını anlamak için iki tarafa da bakmak gerekir.
- `users.unid` 26 karakterlik bir ULID'dir ve**dışarıya gösterilen tek değerdir**; `users.id` hâlâ auto-increment birincil anahtardır — eklentiler ve hook'lar her zaman int görür.
- `email_verified` yalnızca ana e-postayı kapsar. Çocuk hesabının kendi e-postası yoksa onay veli üzerinden yürür (`FamilyHelper::guardianConfirmed()`).
- Cihazlar «görüldüğünde kaydedilir», beyaz liste değildir: `trusted_at` yalnızca iki adımlı doğrulamanın politika kararını etkiler.

## Üçüncü taraf kimlikleri ve sub

```
identity_providers    提供方配置（GitHub / Google / Microsoft / CaelLabID / 自定义）
user_identities       谁绑了哪个提供方的哪个外部 ID
user_app_subjects     某个账号在某个 OAuth 应用里的 sub
```

`user_app_subjects` OIDC'nin anahtarıdır: **`sub` uygulamaya göre üretilir** — aynı kullanıcı farklı uygulamalarda farklı sub alır, uygulamalar sub üzerinden hesap eşleştiremez. `users.id`'yi entegre taraflara gönderme.

Doğrulanmış e-postası olan üçüncü taraf kimliği, aynı e-postadaki hesapla otomatik birleştirilir; doğrulanmamışsa ya da e-posta verilmemişse yeni hesap açılır.

## Açık platform

```
developers             开发者档案（一个开发者可以有多个应用）
oauth_clients          应用：client_id / secret 哈希 / 回调白名单 / scopes
user_authorizations    用户对应用的历史授权（判「已授权就不用再确认」）
oauth_authorization_codes   一次性授权码（10 分钟）
oauth_access_tokens         访问令牌（只存哈希，默认 1 小时）
oauth_refresh_tokens        刷新令牌（只存哈希，180 天，刷新一次旧的失效）
```

Token tablolarında**düz metin yok**. Düz metin uygulamaya yalnızca veriliş anında bir kez döner; sonrasında kaybolursa geriye yalnızca yeniden yetkilendirme kalır.

## Aile ve kurtarma

```
family_groups                  家庭组
family_members                 成员与监护关系（谁是谁的监护人、邀请状态、解除时间）
account_recovery_requests      找回账号的申诉工单
```

`account_recovery_requests` tek kullanımlık bir kurtarma token'ı (hash) ve kanıt belgelerinin yolunu tutar. Talep onaylandıktan sonra 7 gün geçerli tek kullanımlık bir bağlantı gönderilir; kullanıldığında geçersiz olur.

## Site işleyişi

```
site_settings                 后台「设置」里改的东西（键值对，覆盖 config/ 默认值）
app_meta                      已安装版本、升级状态
activity_logs                 登录与后台操作日志
notifications                 站内通知
user_notification_settings    通知分类开关（没有记录表示走默认）
cache_items                   数据库缓存驱动的存储
plugin_migrations             插件迁移执行记录
```

`cache_items` ve `plugin_migrations` **kaybedilebilir**: önbelleği temizlemek işleyişi etkilemez; geçiş kaydı kaybolursa bir sonraki `plugins migrate` her şeyi yeniden çalıştırır (bu yüzden geçiş betikleri tekrar çalıştırılabilir olmalı ya da kendin daha önce çalışmadığını doğrulamalısın).

## Nelerin yedeği alınmalı

| Tablo | Kaybolursa ne olur |
| --- | --- |
| `users` / `user_emails` / `user_identities` | Tüm hesaplar yok olur |
| `user_biometrics` / `user_totp_secrets` / `user_recovery_codes` | Kullanıcıların iki adımlı doğrulaması ve biyometrisi tamamen işlevsiz kalır; geriye yalnızca kurtarma süreci kalır |
| `oauth_clients` | Tüm entegre taraflar anında geçersiz olur |
| `site_settings` | Yönetim paneli ayarları `config/` içindeki varsayılanlara döner |
| `activity_logs` / `notifications` | Geçmiş kaybolur, işleyiş etkilenmez |

`cache_items` / `plugin_migrations` kaybı neredeyse hissedilmez.

## UNID'nin ödünleşimi

Birincil anahtar hâlâ auto-increment int: anahtarı değiştirmek tüm ilişkili tabloları, eklenti sözleşmelerini ve hook parametrelerini sarsar — fazla yıkıcı. Bu yüzden ayrı bir `unid` sütunu eklendi:

- Yeni kurulan sitenin `schema.sql` dosyasında `NOT NULL`'dır ve ekleme kodu tarafından açıkça üretilir (`Unid::generate()`).
- Eski siteler yükseltmede geçişle**nullable** bir sütun alır; `php bin/nomen upgrade` içindeki `Unid::backfill()` onu gruplar hâlinde doldurur (grup başına 500 satır).
- Yönetim panelindeki URL'ler, günlükler ve CSV'ler UNID kullanır; eklentiler hâlâ int alır.

Hangi tablolarda `unid` var: `users`, `activity_logs`, `account_recovery_requests`, `family_groups`. Diğer tablolar numarayı dışarıya açmadığı için eklenmez.

## İki veritabanı

`database/schema.sql` (MySQL/MariaDB) ile `database/schema.sqlite.sql` (SQLite) **paralel bakımda** tutulur; geçiş betikleri de çift olarak gelir (`*.mysql.sql` / `*.sqlite.sql`).

SQL yazarken iki taraf arasındaki farklara dikkat et:

| MySQL | SQLite |
| --- | --- |
| `AUTO_INCREMENT` | `INTEGER PRIMARY KEY AUTOINCREMENT` |
| `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4` | yok |
| `datetime DEFAULT CURRENT_TIMESTAMP` | `TEXT NOT NULL DEFAULT (datetime('now','localtime'))` |
| `enum('a','b')` | `TEXT` + uygulama katmanında doğrulama |

Tablo yapısını değiştirirken**iki sürüm de değiştirilmeli**; teslim etmeden önce ikisini de lokal olarak çalıştır. CI yalnızca SQLite çalıştırır (`tests/run.php`); MySQL sözdizimi hatalarını lokalde kendin doğrulaman gerekir.

## Sorgular

Eklentiler kendi tablolarını sorgulamak için `Database::getInstance()` ile PDO alır ve sitenin sürücüsünü izler:

```php
$db = \Nomen\Src\Database::getInstance();
$stmt = $db->prepare('SELECT * FROM bookmarks WHERE user_id = :id ORDER BY id DESC LIMIT 20');
$stmt->execute([':id' => $userId]);
```

Üç kural:

- **Hep prepared statement kullan**; kullanıcı girdisini SQL'e ekleme.
- Veritabanını döngü içinde sorgulama (önceki bitmeden yeniden sorgulayan türden); ya hepsini tek seferde `IN (...)` ile al ya da önbellek kullan.
- Büyük tablolarda sayfalama için `WHERE id < :last ORDER BY id DESC LIMIT n` kullan, `LIMIT offset, n` değil — listede ilerledikçe giderek yavaşlar.
