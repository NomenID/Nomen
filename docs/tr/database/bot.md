# Veri tablosu: Bot anahtarları

> Bu sayfa `code-scripts/docgen.php` tarafından oluşturulur; kodu değiştirdikten sonra yeniden oluşturun. Elle yapılan düzenlemeler üzerine yazılır.
>
> Kaynak: `database/schema.sql` ve `docs-internal/docmeta/tables.json`

## Bot anahtarları

### bot_keys

BotKey ana tablosu. Yalnızca orijinal anahtarın SHA-256 özetini saklar; platform, scope, kaynak beyaz listesi ve son kullanma süresi hepsi buradadır. Tek bir anahtar aynı anda birden fazla platformu kapsayabilir.

| Alan | Tür | NULL olabilir | Varsayılan | Açıklama |
|---|---|---|---|---|
| `id` | INT | Hayır | — | Otomatik artan birincil anahtar |
| `key_uid` | CHAR(26) | Hayır | — | Dış kimlik numarası (26 karakterli ULID), URL'lerde ve günlüklerde kullanılır; özeti açığa çıkarmaz |
| `token_hash` | VARCHAR(128) | Hayır | — | Orijinal anahtarın SHA-256 özeti; açık metin yalnızca oluşturma sırasında bir kez döndürülür |
| `token_prefix` | VARCHAR(16) | Hayır | — | Anahtar ön eki, sayfada hangi anahtar olduğunu tanımak için kullanılır; doğrulamaya katılmaz |
| `user_id` | INT | Hayır | — | Sahip hesabı (`users.id`) |
| `name` | VARCHAR(80) | Hayır | — | — |
| `audience` | VARCHAR(32) | Hayır | — | Ana platform (birden fazlaysa ilki); tam liste scopes'un anahtarlarına bakın |
| `scopes` | TEXT | Hayır | — | Platform → scope listesinin JSON eşlemesi, ör. `{"local":["site.apps.read","own"]}`; eski veriler bir scope dizisidir, okunurken audience'a göre çevrilir |
| `resources` | TEXT | Evet | NULL | Platforma göre gruplanmış kaynak beyaz listesi (JSON, ör. `{"space":{"sites":["my-site"]}}`); eski veriler `{"sites":[...]}` biçimindedir |
| `full_access` | TINYINT(1) | Hayır | 0 | — |
| `created_by_client_id` | VARCHAR(64) | Evet | NULL | Hangi OAuth uygulamasının verdiği; boş değilse bu anahtar yalnızca o platformda kalabilir |
| `expires_at` | DATETIME | Hayır | — | Zaman |
| `last_used_at` | DATETIME | Evet | NULL | Zaman |
| `last_ip` | VARCHAR(45) | Evet | NULL | — |
| `revoked_at` | DATETIME | Evet | NULL | Zaman |
| `revoked_reason` | VARCHAR(16) | Evet | NULL | `manual` = elle iptal edildi, `expired` = süresi dolunca otomatik iptal edildi |
| `created_at` | DATETIME | Hayır | CURRENT_TIMESTAMP | Oluşturma zamanı |
| `updated_at` | DATETIME | Hayır | CURRENT_TIMESTAMP | Son değişiklik zamanı |

Dizinler: birincil anahtar `PRIMARY` (id); benzersiz `uk_bot_keys_uid` (key_uid); benzersiz `uk_bot_keys_hash` (token_hash); normal `idx_bot_keys_user` (user_id); normal `idx_bot_keys_expires` (expires_at)

### bot_approvals

Bu sitedeki BotKey onay olayları. payload ve özet oluşturma sırasında sabitlenir; onaydan sonra yürütülen şey tam olarak bu içeriktir.

| Alan | Tür | NULL olabilir | Varsayılan | Açıklama |
|---|---|---|---|---|
| `id` | INT | Hayır | — | Otomatik artan birincil anahtar |
| `approval_uid` | CHAR(26) | Hayır | — | — |
| `key_id` | INT | Hayır | — | — |
| `key_uid` | CHAR(26) | Hayır | — | — |
| `user_id` | INT | Hayır | — | Sahip hesabı (`users.id`) |
| `audience` | VARCHAR(32) | Hayır | — | — |
| `scope` | VARCHAR(96) | Hayır | — | — |
| `action` | VARCHAR(64) | Hayır | — | — |
| `summary` | TEXT | Hayır | — | — |
| `payload` | TEXT | Hayır | — | — |
| `payload_hash` | CHAR(64) | Hayır | — | Eylem + giriş içeriğinin SHA-256'sı; hem onay hem de yürütme buna dayanır |
| `status` | VARCHAR(16) | Hayır | pending | pending / approved / executed / rejected / expired / failed |
| `ip` | VARCHAR(45) | Evet | NULL | — |
| `user_agent` | VARCHAR(255) | Evet | NULL | İstemci UA'sı |
| `expires_at` | DATETIME | Hayır | — | Zaman |
| `decided_at` | DATETIME | Evet | NULL | Zaman |
| `decided_ip` | VARCHAR(45) | Evet | NULL | — |
| `executed_at` | DATETIME | Evet | NULL | Zaman |
| `result` | MEDIUMTEXT | Evet | NULL | — |
| `created_at` | DATETIME | Hayır | CURRENT_TIMESTAMP | Oluşturma zamanı |

Dizinler: birincil anahtar `PRIMARY` (id); benzersiz `uk_bot_approvals_uid` (approval_uid); normal `idx_bot_approvals_key` (key_id); normal `idx_bot_approvals_user_status` (user_id, status); normal `idx_bot_approvals_hash` (payload_hash); normal `idx_bot_approvals_expires` (expires_at)

### bot_events

BotKey'in hafif olay günlüğü. Anahtar çağrılarını, onayları, yürütme sonuçlarını ve kaynak IP'yi kaydeder; orijinal anahtar saklanmaz.

| Alan | Tür | NULL olabilir | Varsayılan | Açıklama |
|---|---|---|---|---|
| `id` | BIGINT | Hayır | — | Otomatik artan birincil anahtar |
| `key_id` | INT | Evet | NULL | — |
| `key_uid` | CHAR(26) | Evet | NULL | — |
| `user_id` | INT | Evet | NULL | Sahip hesabı (`users.id`) |
| `audience` | VARCHAR(32) | Hayır | '' | — |
| `scope` | VARCHAR(96) | Hayır | '' | — |
| `action` | VARCHAR(64) | Hayır | '' | — |
| `status` | VARCHAR(16) | Hayır | '' | Durum işareti |
| `detail` | TEXT | Evet | NULL | — |
| `ip` | VARCHAR(45) | Evet | NULL | — |
| `user_agent` | VARCHAR(255) | Evet | NULL | İstemci UA'sı |
| `created_at` | DATETIME | Hayır | CURRENT_TIMESTAMP | Oluşturma zamanı |

Dizinler: birincil anahtar `PRIMARY` (id); normal `idx_bot_events_user` (user_id); normal `idx_bot_events_key` (key_id); normal `idx_bot_events_created` (created_at)
