# Veri tabloları: OAuth ve açık platform

> Bu sayfa `code-scripts/docgen.php` tarafından oluşturulur; kodu değiştirdikten sonra yeniden oluşturmanız yeterlidir — elle yapılan değişiklikler üzerine yazılır.
>
> Kaynak: `database/schema.sql` ve `docs-internal/docmeta/tables.json`

## OAuth ve açık platform

### oauth_clients

OAuth uygulamaları. `client_id` / `client_secret`, callback beyaz listesi, izin verilen scope'lar ve sahibi olan geliştirici bu tabloda yer alır.

| Alan | Tür | Boş olabilir | Varsayılan | Açıklama |
|---|---|---|---|---|
| `id` | INT | Hayır | — | otomatik artan birincil anahtar |
| `client_id` | VARCHAR(64) | Hayır | — | Uygulamanın genel tanımlayıcısı; yetkilendirme bağlantılarında görünür |
| `client_secret` | VARCHAR(128) | Hayır | — | Uygulama sırrı; yalnızca karması (hash) saklanır; oluşturulurken site yöneticisine bir kez gösterilir |
| `client_type` | VARCHAR(20) | Hayır | confidential | — |
| `pkce_required` | TINYINT(1) | Hayır | 0 | — |
| `name` | VARCHAR(128) | Hayır | — | — |
| `icon` | VARCHAR(255) | Evet | NULL | — |
| `description` | TEXT | Evet | — | — |
| `homepage_url` | VARCHAR(512) | Evet | NULL | — |
| `logo_url` | VARCHAR(512) | Evet | NULL | — |
| `redirect_uris` | TEXT | Hayır | — | Callback adreslerinin beyaz listesi; birden fazla adres satır sonlarıyla ayrılır; bayt bayt aynı olmalıdır |
| `scopes` | VARCHAR(512) | Hayır | openid profile email | — |
| `owner_id` | INT | Evet | NULL | — |
| `developer_id` | INT | Evet | NULL | Sahibi olan geliştirici (`developers.id`) |
| `created_by_bot_key` | CHAR(26) | Evet | NULL | Hangi BotKey'in oluşturduğu (`bot_keys.key_uid` olarak saklanır); "bu BotKey tarafından oluşturulan içerik" ona atfedilir |
| `status` | TINYINT(1) | Hayır | 1 | durum işareti |
| `created_at` | DATETIME | Hayır | CURRENT_TIMESTAMP | oluşturulma zamanı |
| `updated_at` | DATETIME | Hayır | CURRENT_TIMESTAMP | son değişiklik zamanı |

İndeksler: birincil anahtar `PRIMARY`（id）；benzersiz `client_id`（client_id）；normal `idx_client_id`（client_id）；normal `owner_id`（owner_id）；normal `idx_developer_id`（developer_id）

### oauth_authorization_codes

Tek kullanımlık yetkilendirme kodları. Geçerlilik süresi 10 dakikadır; token ile değiştirildiğinde anında geçersiz olur ve her kod yalnızca bir kez kullanılabilir.

| Alan | Tür | Boş olabilir | Varsayılan | Açıklama |
|---|---|---|---|---|
| `id` | INT | Hayır | — | otomatik artan birincil anahtar |
| `code` | VARCHAR(128) | Hayır | — | — |
| `client_id` | VARCHAR(64) | Hayır | — | Bağlı olduğu uygulama (`oauth_clients.client_id`) |
| `user_id` | INT | Hayır | — | Bağlı olduğu hesap (`users.id`) |
| `redirect_uri` | VARCHAR(512) | Hayır | — | — |
| `scopes` | VARCHAR(512) | Hayır | — | — |
| `code_challenge` | VARCHAR(256) | Evet | NULL | — |
| `code_challenge_method` | VARCHAR(10) | Evet | NULL | — |
| `nonce` | VARCHAR(255) | Evet | NULL | — |
| `expires_at` | DATETIME | Hayır | — | zaman |
| `created_at` | DATETIME | Hayır | CURRENT_TIMESTAMP | oluşturulma zamanı |

İndeksler: birincil anahtar `PRIMARY`（id）；benzersiz `code`（code）；normal `idx_code`（code）；normal `idx_expires`（expires_at）；normal `client_id`（client_id）；normal `user_id`（user_id）

### oauth_access_tokens

Verilen erişim belirteçleri. Tabloda yalnızca karmalar (hash) bulunur; açık metin uygulamaya yalnızca verilme anında bir kez döndürülür.

| Alan | Tür | Boş olabilir | Varsayılan | Açıklama |
|---|---|---|---|---|
| `id` | INT | Hayır | — | otomatik artan birincil anahtar |
| `token_hash` | VARCHAR(128) | Hayır | — | — |
| `client_id` | VARCHAR(64) | Hayır | — | Bağlı olduğu uygulama (`oauth_clients.client_id`) |
| `user_id` | INT | Hayır | — | Bağlı olduğu hesap (`users.id`) |
| `scopes` | VARCHAR(512) | Hayır | — | — |
| `expires_at` | DATETIME | Hayır | — | zaman |
| `revoked` | TINYINT(1) | Hayır | 0 | — |
| `created_at` | DATETIME | Hayır | CURRENT_TIMESTAMP | oluşturulma zamanı |

İndeksler: birincil anahtar `PRIMARY`（id）；benzersiz `token_hash`（token_hash）；normal `idx_token_hash`（token_hash）；normal `idx_expires`（expires_at）；normal `client_id`（client_id）；normal `user_id`（user_id）

### oauth_refresh_tokens

Yenileme belirteçleri. Bunlar da yalnızca karma (hash) saklar; her yenilemede eskisi anında geçersiz olur ve yeni bir belirteç verilir.

| Alan | Tür | Boş olabilir | Varsayılan | Açıklama |
|---|---|---|---|---|
| `id` | INT | Hayır | — | otomatik artan birincil anahtar |
| `token_hash` | VARCHAR(128) | Hayır | — | — |
| `access_token_id` | INT | Hayır | — | — |
| `client_id` | VARCHAR(64) | Hayır | — | Bağlı olduğu uygulama (`oauth_clients.client_id`) |
| `user_id` | INT | Hayır | — | Bağlı olduğu hesap (`users.id`) |
| `scopes` | VARCHAR(512) | Hayır | — | — |
| `expires_at` | DATETIME | Hayır | — | zaman |
| `revoked` | TINYINT(1) | Hayır | 0 | — |
| `created_at` | DATETIME | Hayır | CURRENT_TIMESTAMP | oluşturulma zamanı |

İndeksler: birincil anahtar `PRIMARY`（id）；benzersiz `token_hash`（token_hash）；normal `idx_token_hash`（token_hash）；normal `access_token_id`（access_token_id）；normal `client_id`（client_id）；normal `user_id`（user_id）

### developers

Uygulama geliştirici profilleri. Açık platformda bir geliştirici birden fazla uygulamaya sahip olabilir; uygulamalar `developer_id` ile geriye işaret eder.

| Alan | Tür | Boş olabilir | Varsayılan | Açıklama |
|---|---|---|---|---|
| `id` | INT | Hayır | — | otomatik artan birincil anahtar |
| `user_id` | INT | Hayır | — | Bağlı olduğu hesap (`users.id`) |
| `name` | VARCHAR(128) | Hayır | — | — |
| `icon` | VARCHAR(255) | Evet | NULL | — |
| `api_token_hash` | VARCHAR(128) | Evet | NULL | — |
| `status` | TINYINT(1) | Hayır | 1 | durum işareti |
| `created_at` | DATETIME | Hayır | CURRENT_TIMESTAMP | oluşturulma zamanı |
| `updated_at` | DATETIME | Hayır | CURRENT_TIMESTAMP | son değişiklik zamanı |

İndeksler: birincil anahtar `PRIMARY`（id）；benzersiz `uk_user`（user_id）

### user_authorizations

Kullanıcıların uygulamalara verdiği yetkilendirme kayıtları. "Daha önce yetkilendirildiyse tekrar onay gerekmez" durumunu belirlemek ve kullanıcının ayarlar sayfasından iptal etmesini sağlamak için kullanılır.

| Alan | Tür | Boş olabilir | Varsayılan | Açıklama |
|---|---|---|---|---|
| `id` | INT | Hayır | — | otomatik artan birincil anahtar |
| `user_id` | INT | Hayır | — | Bağlı olduğu hesap (`users.id`) |
| `client_id` | VARCHAR(64) | Hayır | — | Bağlı olduğu uygulama (`oauth_clients.client_id`) |
| `scopes` | VARCHAR(512) | Hayır | — | — |
| `created_at` | DATETIME | Hayır | CURRENT_TIMESTAMP | oluşturulma zamanı |
| `updated_at` | DATETIME | Hayır | CURRENT_TIMESTAMP | son değişiklik zamanı |

İndeksler: birincil anahtar `PRIMARY`（id）；benzersiz `uk_user_client`（user_id, client_id）；normal `client_id`（client_id）

### user_app_subjects

Uygulama düzeyindeki sub eşlemesi. OIDC'nin `sub` alanı uygulamaya göre üretilir; aynı kişi farklı uygulamalarda farklı değerler alır.

| Alan | Tür | Boş olabilir | Varsayılan | Açıklama |
|---|---|---|---|---|
| `id` | INT | Hayır | — | otomatik artan birincil anahtar |
| `user_id` | INT | Hayır | — | Bağlı olduğu hesap (`users.id`) |
| `client_id` | VARCHAR(64) | Hayır | — | Bağlı olduğu uygulama (`oauth_clients.client_id`) |
| `subject_id` | VARCHAR(64) | Hayır | — | Kullanıcının o uygulamada gördüğü numara; genel olarak benzersizdir ve hesap yeniden adlandırıldığında değişmez |
| `created_at` | TIMESTAMP | Evet | CURRENT_TIMESTAMP | oluşturulma zamanı |

İndeksler: birincil anahtar `PRIMARY`（id）；benzersiz `uq_user_client`（user_id, client_id）；benzersiz `uq_subject`（subject_id）；normal `client_id`（client_id）
