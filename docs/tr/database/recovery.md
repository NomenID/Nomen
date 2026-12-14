# Veri tabloları: hesap kurtarma ve aileler

> Bu sayfa `code-scripts/docgen.php` tarafından oluşturulur; kodu değiştirdikten sonra yeniden oluşturun — elle yapılan değişiklikler üzerine yazılır.
>
> Kaynak: `database/schema.sql` ve `docs-internal/docmeta/tables.json`

## Hesap kurtarma ve aileler

### account_recovery_requests

Hesap kurtarmaya yönelik başvuru talepleri. Kullanıcının doldurduğu bilgiler, yüklenen kanıt belgeleri, yöneticinin inceleme sonucu ve tek kullanımlık kurtarma anahtarı burada saklanır.

| Alan | Tür | Boş olabilir | Varsayılan | Açıklama |
|---|---|---|---|---|
| `id` | INT | hayır | — | otomatik artan birincil anahtar |
| `unid` | CHAR(26) | hayır | — | dış numara (26 karakterli ULID, arayüzde yalnızca bu gösterilir) |
| `user_id` | INT | hayır | — | ait olduğu hesap (`users.id`) |
| `username` | VARCHAR(64) | hayır | — | — |
| `account_email` | VARCHAR(255) | evet | NULL | — |
| `birth_date_input` | DATE | evet | NULL | — |
| `gender_input` | VARCHAR(32) | evet | NULL | — |
| `birth_date_match` | TINYINT(1) | evet | NULL | — |
| `gender_match` | TINYINT(1) | evet | NULL | — |
| `description` | TEXT | evet | — | — |
| `contact_email` | VARCHAR(255) | hayır | — | — |
| `status` | ENUM('PENDING','APPROVED','REJECTED','COMPLETED') | hayır | pending | durum işareti |
| `admin_note` | TEXT | evet | — | — |
| `skip_extra_methods` | TINYINT(1) | hayır | 0 | — |
| `reviewed_by` | INT | evet | NULL | — |
| `reviewed_at` | DATETIME | evet | NULL | zaman |
| `recovery_token_hash` | CHAR(128) | evet | NULL | — |
| `recovery_token_expires_at` | DATETIME | evet | NULL | zaman |
| `recovery_token_used_at` | DATETIME | evet | NULL | zaman |
| `completed_at` | DATETIME | evet | NULL | zaman |
| `admin_email_notify_at` | DATETIME | evet | NULL | zaman |
| `ip_address` | VARCHAR(45) | evet | NULL | istemci IP'si |
| `user_agent` | VARCHAR(500) | evet | NULL | istemci UA'sı |
| `created_at` | DATETIME | hayır | CURRENT_TIMESTAMP | oluşturma zamanı |

Dizinler: benzersiz `uk_unid` (unid); birincil anahtar `PRIMARY` (id); normal `idx_user` (user_id); normal `idx_status_created` (status, created_at); normal `idx_token` (recovery_token_hash)

### family_groups

Aile grupları. Yalnızca `guardians` isteğe bağlı özelliği etkinleştirildiğinde kullanılır; reşit olmayan bir hesap tek bir aile grubuna aittir.

| Alan | Tür | Boş olabilir | Varsayılan | Açıklama |
|---|---|---|---|---|
| `id` | INT | hayır | — | otomatik artan birincil anahtar |
| `unid` | CHAR(26) | hayır | — | dış numara (26 karakterli ULID, arayüzde yalnızca bu gösterilir) |
| `status` | VARCHAR(16) | hayır | unclaimed | durum işareti |
| `created_at` | DATETIME | hayır | CURRENT_TIMESTAMP | oluşturma zamanı |
| `claimed_at` | DATETIME | evet | NULL | zaman |
| `updated_at` | DATETIME | hayır | CURRENT_TIMESTAMP | son değiştirilme zamanı |

Dizinler: benzersiz `uk_unid` (unid); birincil anahtar `PRIMARY` (id)

### family_members

Aile üyeleri ve velayet ilişkileri. Kimin velisinin kim olduğunu, davetin kabul edilip edilmediğini ve ilişkinin sonlandırılıp sonlandırılmadığını kaydeder.

| Alan | Tür | Boş olabilir | Varsayılan | Açıklama |
|---|---|---|---|---|
| `id` | INT | hayır | — | otomatik artan birincil anahtar |
| `group_id` | INT | hayır | — | — |
| `kind` | VARCHAR(8) | hayır | — | — |
| `user_id` | INT | evet | NULL | ait olduğu hesap (`users.id`) |
| `email` | VARCHAR(255) | evet | NULL | — |
| `relationship` | VARCHAR(16) | evet | NULL | — |
| `status` | VARCHAR(16) | hayır | — | durum işareti |
| `consent_at` | DATETIME | evet | NULL | zaman |
| `release_requested_at` | DATETIME | evet | NULL | zaman |
| `independent_at` | DATETIME | evet | NULL | zaman |
| `independent_reason` | VARCHAR(16) | evet | NULL | — |
| `left_at` | DATETIME | evet | NULL | zaman |
| `created_at` | DATETIME | hayır | CURRENT_TIMESTAMP | oluşturma zamanı |
| `updated_at` | DATETIME | hayır | CURRENT_TIMESTAMP | son değiştirilme zamanı |

Dizinler: birincil anahtar `PRIMARY` (id); normal `idx_group` (group_id); normal `idx_user_kind` (user_id, kind); normal `idx_guardian_email` (email)
