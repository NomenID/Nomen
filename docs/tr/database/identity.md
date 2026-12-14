# Veri tablosu: üçüncü taraf girişi

> Bu sayfa `code-scripts/docgen.php` tarafından oluşturulur; kodu değiştirdikten sonra yeniden oluşturun; elle yapılan düzenlemeler üzerine yazılır.
>
> Kaynak: `database/schema.sql` ve `docs-internal/docmeta/tables.json`

## Üçüncü taraf girişi

### identity_providers

Üçüncü taraf giriş sağlayıcılarının yapılandırması. GitHub / Google / Microsoft / CaelLabID hazır olarak gelir; kendi OAuth2 sağlayıcınızı da ekleyebilirsiniz.

| Alan | Tür | Boş olabilir | Varsayılan | Açıklama |
|---|---|---|---|---|
| `id` | INT | Hayır | — | Otomatik artan birincil anahtar |
| `slug` | VARCHAR(32) | Hayır | — | — |
| `name` | VARCHAR(64) | Hayır | — | — |
| `logo` | VARCHAR(255) | Hayır | '' | — |
| `type` | VARCHAR(16) | Hayır | oauth2 | — |
| `client_id` | VARCHAR(255) | Hayır | '' | Bağlı olduğu uygulama (`oauth_clients.client_id`) |
| `client_secret` | VARCHAR(255) | Hayır | '' | — |
| `authorize_url` | VARCHAR(500) | Hayır | '' | — |
| `token_url` | VARCHAR(500) | Hayır | '' | — |
| `userinfo_url` | VARCHAR(500) | Hayır | '' | — |
| `emails_url` | VARCHAR(500) | Hayır | '' | — |
| `scopes` | VARCHAR(500) | Hayır | '' | — |
| `subject_field` | VARCHAR(64) | Hayır | sub | — |
| `email_field` | VARCHAR(64) | Hayır | email | — |
| `name_field` | VARCHAR(64) | Hayır | name | — |
| `avatar_field` | VARCHAR(64) | Hayır | picture | — |
| `email_verified_field` | VARCHAR(64) | Hayır | '' | — |
| `token_auth` | VARCHAR(8) | Hayır | post | — |
| `extra_authorize_params` | VARCHAR(500) | Hayır | '' | — |
| `enabled` | TINYINT(1) | Hayır | 1 | — |
| `sort_order` | INT | Hayır | 0 | — |
| `created_at` | DATETIME | Hayır | CURRENT_TIMESTAMP | Oluşturulma zamanı |
| `updated_at` | DATETIME | Hayır | CURRENT_TIMESTAMP | Son değişiklik zamanı |

Dizinler: birincil anahtar `PRIMARY` (id); benzersiz `uk_identity_providers_slug` (slug)

### user_identities

Kullanıcı ile üçüncü taraf kimliği arasındaki bağ ilişkisi. Bir hesap birden fazla sağlayıcıya bağlanabilir; yalnızca e-postası doğrulanmış kimlikler, aynı e-postaya sahip hesapla otomatik olarak birleştirilir.

| Alan | Tür | Boş olabilir | Varsayılan | Açıklama |
|---|---|---|---|---|
| `id` | BIGINT | Hayır | — | Otomatik artan birincil anahtar |
| `user_id` | INT | Hayır | — | Bağlı olduğu hesap (`users.id`) |
| `provider_id` | INT | Hayır | — | — |
| `subject` | VARCHAR(191) | Hayır | — | — |
| `email` | VARCHAR(255) | Evet | NULL | — |
| `display_name` | VARCHAR(191) | Evet | NULL | — |
| `avatar_url` | VARCHAR(500) | Evet | NULL | — |
| `raw` | MEDIUMTEXT | Evet | — | — |
| `created_at` | DATETIME | Hayır | CURRENT_TIMESTAMP | Oluşturulma zamanı |
| `updated_at` | DATETIME | Hayır | CURRENT_TIMESTAMP | Son değişiklik zamanı |

Dizinler: birincil anahtar `PRIMARY` (id); benzersiz `uk_user_identities_provider_subject` (provider_id, subject); benzersiz `uk_user_identities_user_provider` (user_id, provider_id); normal `idx_user_identities_user` (user_id)
