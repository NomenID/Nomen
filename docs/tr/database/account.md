# Veritabanı tabloları: hesaplar ve kimlik

> Bu sayfa `code-scripts/docgen.php` tarafından üretilir; kodu değiştirdikten sonra yeniden üretin — elle yapılan düzenlemeler üzerine yazılır.
>
> Kaynak: `database/schema.sql` ve `docs-internal/docmeta/tables.json`

## Hesaplar ve kimlik

### users

Hesapların ana tablosu. Her hesap için bir satır; parola karması, durum, rol ve TOTP anahtarı hepsi burada.

| Sütun | Tür | NULL olabilir | Varsayılan | Açıklama |
|---|---|---|---|---|
| `id` | INT | Hayır | — | Otomatik artan birincil anahtar |
| `unid` | CHAR(26) | Hayır | — | Genel tanımlayıcı (26 karakterli ULID; arayüzde yalnızca bu gösterilir) |
| `oauth_id` | VARCHAR(100) | Evet | NULL | Eski üçüncü taraf girişinden kalan harici ID; sonraki entegrasyonlar `user_identities` üzerinden gider |
| `username` | VARCHAR(32) | Hayır | — | Giriş adı, benzersiz; arayüz öncelikle `display_name` gösterir |
| `email` | VARCHAR(255) | Evet | NULL | Birincil e-posta (eski sütun; çoklu e-postanın gerçek verileri `user_emails` içinde) |
| `country` | CHAR(2) | Evet | NULL | Ülke / bölge kodu; yalnızca isteğe bağlı `country` özelliği etkinleştirildiğinde toplanır |
| `birth_date` | DATE | Evet | NULL | Doğum tarihi; rıza yaşı belirlemede kullanılır |
| `gender` | VARCHAR(30) | Evet | NULL | Cinsiyet; izin verilen değerler `config/genders.php` içinde tanımlı |
| `locale` | VARCHAR(16) | Evet | NULL | Hesabın dil tercihi; tarayıcı dilinden önceliklidir |
| `skin` | VARCHAR(32) | Evet | NULL | Hesabın seçtiği skin; giriş yapmamış cihazlar sitenin varsayılanını kullanır |
| `timezone` | VARCHAR(64) | Evet | NULL | Kişisel saat dilimi (IANA adı); boşsa `config/time.php` içindeki site saat dilimini izler |
| `dashboard_order` | TEXT | Evet | — | — |
| `admin_columns` | TEXT | Evet | — | Yönetici kullanıcı listesi için sütun tercihi (JSON dizisi); yalnızca yönetici alanında okunur, frontend'i etkilemez |
| `password_hash` | VARCHAR(255) | Hayır | '' | Parola karması (`config/app.php` içindeki pepper ile karıştırılmış) |
| `display_name` | VARCHAR(64) | Evet | NULL | Görünen ad; boşsa arayüz kullanıcı adına döner |
| `avatar` | VARCHAR(512) | Evet | NULL | Avatar URL'si; yüklenenler `public/assets/avatars/` altında saklanır |
| `bio` | TEXT | Evet | — | Kişisel tanıtım |
| `email_verified` | TINYINT(1) | Hayır | 0 | Birincil e-posta doğrulanmış mı; doğrulanmamış hesaplar `/activate` içinde durdurulur |
| `email_send_disabled` | TINYINT(1) | Hayır | 0 | — |
| `email_verify_token` | VARCHAR(64) | Evet | NULL | Kayıt etkinleştirme belirteci (tek kullanımlık) |
| `email_verify_token_expires_at` | DATETIME | Evet | NULL | Etkinleştirme belirtecinin son kullanma zamanı |
| `email_verify_last_sent_at` | DATETIME | Evet | NULL | Etkinleştirme e-postasının son yeniden gönderilme zamanı; hız sınırlama için kullanılır |
| `pending_email` | VARCHAR(255) | Evet | NULL | E-posta değiştirilirken tutulan yeni adres; doğrulamadan sonra `user_emails` içine yazılır |
| `pending_email_token` | VARCHAR(64) | Evet | NULL | E-posta değiştirme onay belirteci |
| `pending_email_token_expires_at` | DATETIME | Evet | NULL | E-posta değiştirme belirtecinin son kullanma zamanı |
| `status` | TINYINT(1) | Hayır | 1 | 1 etkin, 0 devre dışı; devre dışı hesaplar girişte her zaman reddedilir |
| `role` | ENUM('USER','ADMIN') | Hayır | user | `user` veya `admin` |
| `created_by` | INT | Evet | NULL | — |
| `two_factor_policy` | ENUM('EVERY_LOGIN','NEW_DEVICE') | Hayır | new_device | İki adımlı doğrulama politikası: `every_login` her girişte ister, `new_device` yalnızca yeni cihazlarda |
| `two_factor_disabled` | TINYINT(1) | Hayır | 0 | — |
| `last_login_at` | DATETIME | Evet | NULL | Son giriş zamanı; yalnızca başarılı girişte yazılır |
| `last_login_ip` | VARCHAR(45) | Evet | NULL | Son giriş IP'si |
| `created_at` | DATETIME | Hayır | CURRENT_TIMESTAMP | Oluşturulma zamanı |
| `updated_at` | DATETIME | Hayır | CURRENT_TIMESTAMP | Son değişiklik zamanı |
| `password_reset_code` | VARCHAR(6) | Evet | NULL | — |
| `password_reset_code_expires_at` | DATETIME | Evet | NULL | Zaman |

Dizinler: benzersiz `uk_unid` (unid); birincil anahtar `PRIMARY` (id); benzersiz `username` (username); benzersiz `email` (email); benzersiz `uk_oauth_id` (oauth_id); düz `idx_email` (email); düz `idx_username` (username); düz `idx_email_verify_token` (email_verify_token); düz `idx_pending_email_token` (pending_email_token); düz `idx_created_by` (created_by)

### user_activity

Son etkinlik zamanı ve IP. Giriş yapmış istekler tarafından `config/activity.php` içindeki hız sınırlama aralığına göre yazılır; yönetici panelindeki çevrimiçi listesi de bu tabloyu okur ve `users.updated_at` değiştirmez.

| Sütun | Tür | NULL olabilir | Varsayılan | Açıklama |
|---|---|---|---|---|
| `user_id` | INT | Hayır | — | Sahip hesap (`users.id`) |
| `last_active_at` | DATETIME | Hayır | — | Zaman |
| `last_active_ip` | VARCHAR(45) | Evet | NULL | Son etkinlikteki IP; yalnızca yönetici ayrıntı sayfasında gösterilir |

Dizinler: birincil anahtar `PRIMARY` (user_id); düz `idx_last_active` (last_active_at)

### user_emails

Bir hesabın e-postaları. Bir hesapta biri birincil olmak üzere birden çok e-posta olabilir; giriş, bildirimler ve kurtarma hepsi doğrulama durumunu buradan kontrol eder.

| Sütun | Tür | NULL olabilir | Varsayılan | Açıklama |
|---|---|---|---|---|
| `id` | INT | Hayır | — | Otomatik artan birincil anahtar |
| `user_id` | INT | Hayır | — | Sahip hesap (`users.id`) |
| `email` | VARCHAR(255) | Hayır | — | — |
| `is_primary` | TINYINT(1) | Hayır | 0 | — |
| `verified` | TINYINT(1) | Hayır | 0 | — |
| `verify_token` | VARCHAR(64) | Evet | NULL | — |
| `verify_token_expires_at` | DATETIME | Evet | NULL | Zaman |
| `created_at` | DATETIME | Hayır | CURRENT_TIMESTAMP | Oluşturulma zamanı |
| `verified_at` | DATETIME | Evet | NULL | Zaman |
| `secondary_email` | VARCHAR(255) | Evet | — | — |

Dizinler: birincil anahtar `PRIMARY` (id); benzersiz `uniq_user_email` (user_id, email); benzersiz `uniq_secondary_email` (secondary_email); düz `idx_email` (email)

### pending_registrations

Etkinleştirme bekleyen kayıtlar. Kayıt formu doldurulduktan sonra ve etkinleştirme bağlantısına tıklanmadan önce burada tutulur; etkinleştirilince veya süresi dolunca temizlenir.

| Sütun | Tür | NULL olabilir | Varsayılan | Açıklama |
|---|---|---|---|---|
| `id` | BIGINT | Hayır | — | Otomatik artan birincil anahtar |
| `email` | VARCHAR(255) | Hayır | — | — |
| `username` | VARCHAR(32) | Hayır | — | — |
| `password_hash` | VARCHAR(255) | Hayır | — | Parola karması (`config/app.php` içindeki pepper ile karıştırılmış) |
| `country` | CHAR(2) | Evet | NULL | — |
| `birth_date` | DATE | Evet | NULL | — |
| `gender` | VARCHAR(30) | Evet | NULL | — |
| `is_under_16` | TINYINT(1) | Hayır | 0 | — |
| `code_hash` | CHAR(128) | Hayır | — | — |
| `attempts` | TINYINT | Hayır | 0 | — |
| `last_sent_at` | DATETIME | Evet | NULL | Zaman |
| `expires_at` | DATETIME | Hayır | — | Zaman |
| `ip_address` | VARCHAR(45) | Evet | NULL | İstemci IP'si |
| `user_agent` | VARCHAR(500) | Evet | NULL | İstemci kullanıcı aracısı |
| `created_at` | DATETIME | Hayır | CURRENT_TIMESTAMP | Oluşturulma zamanı |
| `updated_at` | DATETIME | Hayır | CURRENT_TIMESTAMP | Son değişiklik zamanı |

Dizinler: birincil anahtar `PRIMARY` (id); benzersiz `uk_email` (email); düz `idx_expires` (expires_at)

### user_devices

Giriş yapmış cihazlar. `device_id` ile ayırt edilir; IP ve UA kaydedilir ve boş olmayan `trusted_at`, site yöneticisinin veya kullanıcının bu cihaza güvendiği anlamına gelir.

| Sütun | Tür | NULL olabilir | Varsayılan | Açıklama |
|---|---|---|---|---|
| `id` | INT | Hayır | — | Otomatik artan birincil anahtar |
| `user_id` | INT | Hayır | — | Sahip hesap (`users.id`) |
| `device_id` | VARCHAR(64) | Hayır | — | — |
| `device_name` | VARCHAR(200) | Hayır | '' | — |
| `ip_address` | VARCHAR(45) | Hayır | '' | İstemci IP'si |
| `user_agent` | TEXT | Evet | — | İstemci kullanıcı aracısı |
| `first_seen_at` | TIMESTAMP | Evet | CURRENT_TIMESTAMP | Zaman |
| `last_seen_at` | TIMESTAMP | Evet | NULL | Zaman |
| `trusted_at` | TIMESTAMP | Evet | NULL | Zaman |

Dizinler: birincil anahtar `PRIMARY` (id); benzersiz `uk_device` (user_id, device_id)

### user_biometrics

WebAuthn / biyometrik kimlik bilgileri. Genel anahtar burada saklanır, özel anahtar kullanıcının cihazında kalır ve girişte bir imza doğrulaması yapılır.

| Sütun | Tür | NULL olabilir | Varsayılan | Açıklama |
|---|---|---|---|---|
| `id` | BIGINT | Hayır | — | Otomatik artan birincil anahtar |
| `user_id` | INT | Hayır | — | Sahip hesap (`users.id`) |
| `credential_id` | TEXT | Hayır | — | — |
| `public_key` | TEXT | Hayır | — | — |
| `sign_count` | INT | Evet | 0 | — |
| `transports` | TEXT | Evet | — | — |
| `device_type` | VARCHAR(50) | Evet | NULL | — |
| `revoked` | TINYINT | Evet | 0 | — |
| `created_at` | DATETIME | Evet | CURRENT_TIMESTAMP | Oluşturulma zamanı |

Dizinler: birincil anahtar `PRIMARY` (id); düz `idx_user_id` (user_id)

### user_totp_secrets

İki adımlı doğrulamanın (TOTP) anahtarları ve etkin durumu. Anahtarlar ayrı bir tablodadır; bir satırı silmek o hesabın iki adımlı doğrulamasını kapatmakla aynıdır.

| Sütun | Tür | NULL olabilir | Varsayılan | Açıklama |
|---|---|---|---|---|
| `id` | INT | Hayır | — | Otomatik artan birincil anahtar |
| `user_id` | INT | Hayır | — | Sahip hesap (`users.id`) |
| `secret` | VARCHAR(64) | Hayır | — | — |
| `verified` | TINYINT(1) | Hayır | 0 | — |
| `created_at` | TIMESTAMP | Evet | CURRENT_TIMESTAMP | Oluşturulma zamanı |
| `updated_at` | TIMESTAMP | Evet | CURRENT_TIMESTAMP | Son değişiklik zamanı |

Dizinler: birincil anahtar `PRIMARY` (id); benzersiz `uk_user` (user_id)

### user_recovery_codes

Yedek kurtarma kodları. Her kod bir kez kullanılır; kullanımdan sonra zaman işaretlenir ve hepsi tükenince yenileri üretilmelidir.

| Sütun | Tür | NULL olabilir | Varsayılan | Açıklama |
|---|---|---|---|---|
| `id` | INT | Hayır | — | Otomatik artan birincil anahtar |
| `user_id` | INT | Hayır | — | Sahip hesap (`users.id`) |
| `code_hash` | VARCHAR(255) | Hayır | — | — |
| `batch_id` | VARCHAR(32) | Hayır | — | — |
| `used_at` | TIMESTAMP | Evet | NULL | Zaman |
| `created_at` | TIMESTAMP | Evet | CURRENT_TIMESTAMP | Oluşturulma zamanı |

Dizinler: birincil anahtar `PRIMARY` (id); düz `idx_user` (user_id); düz `idx_user_used` (user_id, used_at); düz `idx_batch` (batch_id)

### user_temp_keys

Geçici anahtarlar. Parola yazmanın elverişsiz olduğu durumlar için verilen tek kullanımlık kimlik bilgileri; süresi dolunca geçersiz olur.

| Sütun | Tür | NULL olabilir | Varsayılan | Açıklama |
|---|---|---|---|---|
| `id` | INT | Hayır | — | Otomatik artan birincil anahtar |
| `user_id` | INT | Hayır | — | Sahip hesap (`users.id`) |
| `key_hash` | VARCHAR(255) | Hayır | — | — |
| `label` | VARCHAR(50) | Evet | NULL | — |
| `expires_at` | DATETIME | Hayır | — | Zaman |
| `last_used_at` | DATETIME | Evet | NULL | Zaman |
| `created_at` | DATETIME | Evet | CURRENT_TIMESTAMP | Oluşturulma zamanı |

Dizinler: birincil anahtar `PRIMARY` (id); düz `idx_user_temp_keys_user` (user_id); düz `idx_user_temp_keys_expires` (expires_at)

### user_groups

Kullanıcıların izin gruplarına üyeliği. Bir kullanıcı aynı anda birden çok grupta olabilir ve yetenekler birleşir; örtük gruplar (`*` / `user`) buraya yazılmaz.

| Sütun | Tür | NULL olabilir | Varsayılan | Açıklama |
|---|---|---|---|---|
| `user_id` | INT | Hayır | — | Hesap kimliği, `users.id` ile eşleşir |
| `grp` | VARCHAR(64) | Hayır | — | Grup adı. Gruplar ve varsayılan verilmiş yetkileri `config/permissions.php` içinde tanımlı |
| `granted_by` | INT | Hayır | 0 | Yetkiyi veren hesabın kimliği; 0, kurucunun veya komut satırının yazdığı anlamına gelir |
| `granted_at` | TIMESTAMP | Hayır | CURRENT_TIMESTAMP | Verme zamanı |

Dizinler: birincil anahtar `PRIMARY` (user_id, grp); düz `idx_user_groups_grp` (grp)

### group_rules

Yönetici panelindeki «İzinler» sayfasından yazılan geçersiz kılma kuralları; `config/permissions.php` içindeki varsayılan değerlerden önceliklidir ve bir satırı silmek yapılandırmaya döner.

> `allowed` = 0 açık bir reddir ve başka herhangi bir grubun iznini ezer.

| Sütun | Tür | NULL olabilir | Varsayılan | Açıklama |
|---|---|---|---|---|
| `grp` | VARCHAR(64) | Hayır | — | Grup adı |
| `ability` | VARCHAR(128) | Hayır | — | Yetenek adı, örn. `users.manage`; `*` ve `users.*` jokerleri de desteklenir |
| `allowed` | TINYINT | Hayır | 1 | 1 izin ver, 0 reddet |
| `updated_at` | TIMESTAMP | Hayır | CURRENT_TIMESTAMP | Son değişiklik zamanı |

Dizinler: birincil anahtar `PRIMARY` (grp, ability)

### permission_groups

Yönetim panelindeki «İzinler» sayfasında oluşturulan özel izin grupları; yerleşik gruplar hâlâ `config/permissions.php` içinde tanımlanır.

> Üyelik `user_groups` içinde, yetenek kuralları `group_rules` içindedir; yalnızca boş gruplar silinebilir.

| Sütun | Tür | NULL olabilir | Varsayılan | Açıklama |
|---|---|---|---|---|
| `name` | VARCHAR(64) | Hayır | — | Grup adı, benzersiz; küçük harfler, rakamlar ve tire |
| `label` | VARCHAR(191) | Hayır | — | Yönetim panelinde görünen grup adı |
| `created_by` | INT | Hayır | 0 | Oluşturan hesabın id'si |
| `created_at` | TIMESTAMP | Hayır | CURRENT_TIMESTAMP | Oluşturma zamanı |

Dizinler: birincil anahtar `PRIMARY` (name)
