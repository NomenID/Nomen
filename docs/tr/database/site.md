# Veritabanı tabloları: siteler ve içerik

> Bu sayfa `code-scripts/docgen.php` tarafından oluşturulur; kodu değiştirdikten sonra yeniden oluşturmanız yeterli. Elle yapılan değişiklikler üzerine yazılır.
>
> Kaynak: `database/schema.sql` ve `docs-internal/docmeta/tables.json`

## Siteler ve içerik

### site_settings

Yönetim panelindeki «Ayarlar» sayfasından değiştirilebilen site ayarları. Anahtar–değer çiftleri olarak saklanır ve `config/` içindeki aynı adlı varsayılan değerleri geçersiz kılar.

| Alan | Tür | Nullable | Varsayılan | Açıklama |
|---|---|---|---|---|
| `k` | VARCHAR(64) | Hayır | — | — |
| `v` | TEXT | Hayır | — | — |

Dizinler: birincil anahtar `PRIMARY` (k)

### app_meta

Site meta bilgisi. Kurulu sürümü ve güncelleme durumunu kaydeder; `php bin/nomen upgrade` bunu kullanarak çalıştırılması gereken migration olup olmadığını belirler.

| Alan | Tür | Nullable | Varsayılan | Açıklama |
|---|---|---|---|---|
| `k` | VARCHAR(64) | Hayır | — | — |
| `v` | TEXT | Hayır | — | — |

Dizinler: birincil anahtar `PRIMARY` (k)

### activity_logs

Etkinlik günlüğü. Girişler, parola değişiklikleri ve yönetim işlemleri burada kaydedilir; yönetim paneli bunları UNID'ye göre gösterir, eklentiler `ActivityLog::record` ile yazar.

| Alan | Tür | Nullable | Varsayılan | Açıklama |
|---|---|---|---|---|
| `id` | BIGINT | Hayır | — | otomatik artan birincil anahtar |
| `unid` | CHAR(26) | Hayır | — | dış numara (26 karakterli ULID; arayüzde yalnızca bu gösterilir) |
| `actor_type` | ENUM('USER','ADMIN','SYSTEM') | Hayır | user | — |
| `actor_id` | INT | Evet | NULL | — |
| `actor_username` | VARCHAR(64) | Evet | NULL | — |
| `action` | VARCHAR(64) | Hayır | — | — |
| `category` | VARCHAR(32) | Hayır | — | — |
| `level` | VARCHAR(16) | Hayır | blue | — |
| `target_type` | VARCHAR(32) | Evet | NULL | — |
| `target_id` | VARCHAR(64) | Evet | NULL | — |
| `target_name` | VARCHAR(255) | Evet | NULL | — |
| `summary` | VARCHAR(255) | Evet | NULL | — |
| `changes` | MEDIUMTEXT | Evet | — | — |
| `ip_address` | VARCHAR(45) | Evet | NULL | istemci IP'si |
| `user_agent` | VARCHAR(500) | Evet | NULL | istemci UA'sı |
| `device_name` | VARCHAR(100) | Evet | NULL | — |
| `created_at` | DATETIME | Hayır | CURRENT_TIMESTAMP | oluşturulma zamanı |

Dizinler: benzersiz `uk_unid` (unid); birincil anahtar `PRIMARY` (id); normal `idx_actor` (actor_type, actor_id, created_at); normal `idx_action` (action, created_at); normal `idx_category` (category, created_at); normal `idx_level` (level, created_at); normal `idx_created` (created_at)

### notifications

Site içi bildirimler. `notification.created` yalnızca kayıt veritabanına eklendikten sonra tetiklenir; e-postanın gönderilip gönderilmeyeceğine kullanıcının kategori anahtarları karar verir.

| Alan | Tür | Nullable | Varsayılan | Açıklama |
|---|---|---|---|---|
| `id` | BIGINT | Hayır | — | otomatik artan birincil anahtar |
| `user_id` | INT | Hayır | — | sahip hesap (`users.id`) |
| `category` | VARCHAR(20) | Hayır | — | — |
| `title` | VARCHAR(190) | Hayır | — | — |
| `body` | TEXT | Hayır | — | — |
| `link` | VARCHAR(500) | Evet | NULL | — |
| `link_text` | VARCHAR(50) | Evet | NULL | — |
| `dedupe_key` | VARCHAR(64) | Evet | NULL | — |
| `email_sent_at` | DATETIME | Evet | NULL | zaman |
| `read_at` | DATETIME | Evet | NULL | zaman |
| `created_at` | DATETIME | Hayır | CURRENT_TIMESTAMP | oluşturulma zamanı |

Dizinler: birincil anahtar `PRIMARY` (id); benzersiz `uk_user_dedupe` (user_id, dedupe_key); normal `idx_user_read` (user_id, read_at)

### user_notification_settings

Bildirim kategorilerinin anahtarları. Kayıt yoksa her şey varsayılanları kullanır; yalnızca kullanıcının değiştirdiği kategori için bir satır saklanır.

| Alan | Tür | Nullable | Varsayılan | Açıklama |
|---|---|---|---|---|
| `user_id` | INT | Hayır | — | sahip hesap (`users.id`) |
| `notify_system_important` | TINYINT | Hayır | 1 | — |
| `notify_system_general` | TINYINT | Hayır | 0 | — |
| `notify_system_interact` | TINYINT | Hayır | 0 | — |
| `updated_at` | DATETIME | Hayır | CURRENT_TIMESTAMP | son değiştirilme zamanı |

Dizinler: birincil anahtar `PRIMARY` (user_id)

### cache_items

Veritabanı önbellek sürücüsünün kullandığı tablo. Redis yapılandırılmadığında önbellek buraya düşer; her anahtar için son kullanma zamanı ve serileştirilmiş değer saklanır.

| Alan | Tür | Nullable | Varsayılan | Açıklama |
|---|---|---|---|---|
| `k` | VARCHAR(191) | Hayır | — | — |
| `v` | MEDIUMTEXT | Hayır | — | — |
| `expires_at` | INT | Hayır | — | zaman |

Dizinler: birincil anahtar `PRIMARY` (k); normal `idx_expires_at` (expires_at)

### scheduled_tasks

Zamanlanmış görevlerin çalışma durumu. Her görev için bir satır; aralık, sonraki çalışma zamanı, meşguliyet kilidi ve son sonuç kaydedilir. Tüm zaman sütunları Unix zaman damgasıdır.

| Alan | Tür | Nullable | Varsayılan | Açıklama |
|---|---|---|---|---|
| `name` | VARCHAR(64) | Hayır | — | görev kimliği; çekirdek `core.tick` kullanır, eklentiler `slug.name` kullanır |
| `interval_seconds` | INT | Hayır | 300 | görevin bildirdiği aralık, yalnızca yönetim panelinde gösterim içindir; gerçek vade `next_run_at`'e bakılır |
| `next_run_at` | BIGINT | Hayır | 0 | sonraki vade; 0, bir sonraki heartbeat'ta çalışacağı anlamına gelir |
| `running_until` | BIGINT | Hayır | 0 | meşguliyet kilidinin vadesi; 0 boşta olduğu anlamına gelir |
| `last_run_at` | BIGINT | Hayır | 0 | önceki çalışmanın başlama zamanı |
| `last_finished_at` | BIGINT | Hayır | 0 | önceki çalışmanın bitiş zamanı |
| `last_status` | VARCHAR(16) | Hayır | '' | `running` / `ok` / `error` |
| `last_error` | VARCHAR(1000) | Hayır | '' | önceki başarısızlığın hata mesajı; başarıda temizlenir |
| `failures` | INT | Hayır | 0 | ardışık başarısızlık sayısı; bir başarıdan sonra sıfırlanır |

Dizinler: birincil anahtar `PRIMARY` (name)

### scheduled_queue

Tek seferlik görev kuyruğu. `Schedule::soon()` görev kimliğini, payload'ı ve vadeyi buraya yazar; bir sonraki heartbeat'ta çalıştırılır. Geri çağırmalar `schedule.handlers` içinde kaydedilir; closure saklanmaz.

| Alan | Tür | Nullable | Varsayılan | Açıklama |
|---|---|---|---|---|
| `id` | BIGINT | Hayır | — | otomatik artan birincil anahtar |
| `task` | VARCHAR(64) | Hayır | — | kuyruk görev kimliği; `schedule.handlers` içinde kayıtlı geri çağırmaya karşılık gelir |
| `payload` | MEDIUMTEXT | Hayır | — | JSON dizesi; geri çağırmanın aldığı veri |
| `due_at` | BIGINT | Hayır | 0 | vade, Unix zaman damgası |
| `created_at` | BIGINT | Hayır | 0 | kuyruğa alınma zamanı |
| `claimed_until` | BIGINT | Hayır | 0 | yürütme kilidinin vadesi; 0 boşta olduğu anlamına gelir |
| `status` | VARCHAR(16) | Hayır | queued | `queued` / `running` / `ok` / `skipped` / `error` |
| `error` | VARCHAR(1000) | Hayır | '' | son başarısızlığın hata mesajı |
| `finished_at` | BIGINT | Hayır | 0 | bitiş zamanı; 0 henüz bitmediği anlamına gelir |

Dizinler: birincil anahtar `PRIMARY` (id); normal `idx_scheduled_queue_due` (status, due_at); normal `idx_scheduled_queue_task` (task)

### scheduled_runs

Zamanlayıcının son çalıştırdıkları. Normal görevler ve kuyruk görevleri birer satır kaydeder; `Schedule::recentRuns()` ve `Schedule::running()` bu tabloyu okur. 7 günden eski kayıtlar heartbeat tarafından temizlenir.

| Alan | Tür | Nullable | Varsayılan | Açıklama |
|---|---|---|---|---|
| `id` | BIGINT | Hayır | — | otomatik artan birincil anahtar |
| `task` | VARCHAR(64) | Hayır | — | görev kimliği |
| `kind` | VARCHAR(16) | Hayır | task | `task` (normal görev) / `queue` (tek seferlik kuyruk görevi) |
| `started_at` | BIGINT | Hayır | 0 | başlama zamanı |
| `finished_at` | BIGINT | Hayır | 0 | bitiş zamanı; 0 hâlâ çalışıyor olduğu anlamına gelir |
| `status` | VARCHAR(16) | Hayır | '' | `running` / `ok` / `skipped` / `error` |
| `output` | VARCHAR(1000) | Hayır | '' | hata mesajı artı süre; başarıda yalnızca süre |

Dizinler: birincil anahtar `PRIMARY` (id); normal `idx_scheduled_runs_started` (started_at); normal `idx_scheduled_runs_open` (finished_at)

### plugin_migrations

Eklenti migration'larının yürütme kayıtları. `php bin/nomen plugins migrate` hangilerinin zaten çalıştığını tabloya ve dosya adına göre belirler.

| Alan | Tür | Nullable | Varsayılan | Açıklama |
|---|---|---|---|---|
| `plugin` | VARCHAR(64) | Hayır | — | — |
| `filename` | VARCHAR(191) | Hayır | — | — |
| `applied_at` | DATETIME | Hayır | CURRENT_TIMESTAMP | zaman |

Dizinler: birincil anahtar `PRIMARY` (plugin, filename)
