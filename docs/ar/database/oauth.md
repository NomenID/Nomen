# جداول البيانات: OAuth والمنصة المفتوحة

> يتم إنشاء هذه الصفحة بواسطة `code-scripts/docgen.php`؛ بعد تعديل الكود، أعد إنشاءها فقط؛ أي تعديل يدوي سيتم استبداله.
>
> المصدر: `database/schema.sql` و `docs-internal/docmeta/tables.json`

## OAuth والمنصة المفتوحة

### oauth_clients

تطبيقات OAuth. `client_id` / `client_secret`، القائمة البيضاء لعناوين إعادة التوجيه، والنطاقات المسموح بها، والمطوّر المالك — كلها في هذا الجدول.

| الحقل | النوع | قابل NULL | الافتراضي | الوصف |
|---|---|---|---|---|
| `id` | INT | لا | — | مفتاح أساسي متزايد تلقائيًا |
| `client_id` | VARCHAR(64) | لا | — | معرّف التطبيق العام، يظهر في رابط التفويض |
| `client_secret` | VARCHAR(128) | لا | — | سر التطبيق، يُخزَّن كقيمة تجزئة فقط؛ يُعرض على مسؤول الموقع مرة واحدة عند الإنشاء |
| `client_type` | VARCHAR(20) | لا | confidential | — |
| `pkce_required` | TINYINT(1) | لا | 0 | — |
| `name` | VARCHAR(128) | لا | — | — |
| `icon` | VARCHAR(255) | نعم | NULL | — |
| `description` | TEXT | نعم | — | — |
| `homepage_url` | VARCHAR(512) | نعم | NULL | — |
| `logo_url` | VARCHAR(512) | نعم | NULL | — |
| `redirect_uris` | TEXT | لا | — | القائمة البيضاء لعناوين إعادة التوجيه؛ تُفصل عدة عناوين بأسطر جديدة، ويجب أن تتطابق بايتًا ببايت |
| `scopes` | VARCHAR(512) | لا | openid profile email | — |
| `owner_id` | INT | نعم | NULL | — |
| `developer_id` | INT | نعم | NULL | المطوّر المالك (`developers.id`) |
| `created_by_bot_key` | CHAR(26) | نعم | NULL | بواسطة أي BotKey تم إنشاؤه (يُخزَّن في `bot_keys.key_uid`)؛ «المحتوى الذي أنشأه BotKey هذا» يُنسب إليه |
| `status` | TINYINT(1) | لا | 1 | علامة الحالة |
| `created_at` | DATETIME | لا | CURRENT_TIMESTAMP | وقت الإنشاء |
| `updated_at` | DATETIME | لا | CURRENT_TIMESTAMP | وقت آخر تعديل |

الفهارس: المفتاح الأساسي `PRIMARY` (id)؛ فريد `client_id` (client_id)؛ عادي `idx_client_id` (client_id)؛ عادي `owner_id` (owner_id)؛ عادي `idx_developer_id` (developer_id)

### oauth_authorization_codes

رموز تفويض لمرة واحدة. صالحة لمدة 10 دقائق؛ تُبطل فورًا عند استبدالها بـ token؛ لا يمكن استخدام الرمز إلا مرة واحدة.

| الحقل | النوع | قابل NULL | الافتراضي | الوصف |
|---|---|---|---|---|
| `id` | INT | لا | — | مفتاح أساسي متزايد تلقائيًا |
| `code` | VARCHAR(128) | لا | — | — |
| `client_id` | VARCHAR(64) | لا | — | التطبيق الذي ينتمي إليه (`oauth_clients.client_id`) |
| `user_id` | INT | لا | — | الحساب الذي ينتمي إليه (`users.id`) |
| `redirect_uri` | VARCHAR(512) | لا | — | — |
| `scopes` | VARCHAR(512) | لا | — | — |
| `code_challenge` | VARCHAR(256) | نعم | NULL | — |
| `code_challenge_method` | VARCHAR(10) | نعم | NULL | — |
| `nonce` | VARCHAR(255) | نعم | NULL | — |
| `expires_at` | DATETIME | لا | — | الوقت |
| `created_at` | DATETIME | لا | CURRENT_TIMESTAMP | وقت الإنشاء |

الفهارس: المفتاح الأساسي `PRIMARY` (id)؛ فريد `code` (code)؛ عادي `idx_code` (code)؛ عادي `idx_expires` (expires_at)؛ عادي `client_id` (client_id)؛ عادي `user_id` (user_id)

### oauth_access_tokens

رموز الوصول الصادرة. الجدول لا يحتوي إلا على التجزئة؛ النص الصريح لا يُرجع إلى التطبيق إلا مرة واحدة، عند الإصدار.

| الحقل | النوع | قابل NULL | الافتراضي | الوصف |
|---|---|---|---|---|
| `id` | INT | لا | — | مفتاح أساسي متزايد تلقائيًا |
| `token_hash` | VARCHAR(128) | لا | — | — |
| `client_id` | VARCHAR(64) | لا | — | التطبيق الذي ينتمي إليه (`oauth_clients.client_id`) |
| `user_id` | INT | لا | — | الحساب الذي ينتمي إليه (`users.id`) |
| `scopes` | VARCHAR(512) | لا | — | — |
| `expires_at` | DATETIME | لا | — | الوقت |
| `revoked` | TINYINT(1) | لا | 0 | — |
| `created_at` | DATETIME | لا | CURRENT_TIMESTAMP | وقت الإنشاء |

الفهارس: المفتاح الأساسي `PRIMARY` (id)؛ فريد `token_hash` (token_hash)؛ عادي `idx_token_hash` (token_hash)؛ عادي `idx_expires` (expires_at)؛ عادي `client_id` (client_id)؛ عادي `user_id` (user_id)

### oauth_refresh_tokens

رموز التحديث. يُخزَّن أيضًا كتجزئة فقط؛ عند التحديث يُبطل الرمز القديم فورًا ويُصدر رمز جديد.

| الحقل | النوع | قابل NULL | الافتراضي | الوصف |
|---|---|---|---|---|
| `id` | INT | لا | — | مفتاح أساسي متزايد تلقائيًا |
| `token_hash` | VARCHAR(128) | لا | — | — |
| `access_token_id` | INT | لا | — | — |
| `client_id` | VARCHAR(64) | لا | — | التطبيق الذي ينتمي إليه (`oauth_clients.client_id`) |
| `user_id` | INT | لا | — | الحساب الذي ينتمي إليه (`users.id`) |
| `scopes` | VARCHAR(512) | لا | — | — |
| `expires_at` | DATETIME | لا | — | الوقت |
| `revoked` | TINYINT(1) | لا | 0 | — |
| `created_at` | DATETIME | لا | CURRENT_TIMESTAMP | وقت الإنشاء |

الفهارس: المفتاح الأساسي `PRIMARY` (id)؛ فريد `token_hash` (token_hash)؛ عادي `idx_token_hash` (token_hash)؛ عادي `access_token_id` (access_token_id)؛ عادي `client_id` (client_id)؛ عادي `user_id` (user_id)

### developers

ملف مطوّر التطبيق. في المنصة المفتوحة، يمكن لمطوّر واحد امتلاك عدة تطبيقات؛ يشير التطبيق إليه عبر `developer_id`.

| الحقل | النوع | قابل NULL | الافتراضي | الوصف |
|---|---|---|---|---|
| `id` | INT | لا | — | مفتاح أساسي متزايد تلقائيًا |
| `user_id` | INT | لا | — | الحساب الذي ينتمي إليه (`users.id`) |
| `name` | VARCHAR(128) | لا | — | — |
| `icon` | VARCHAR(255) | نعم | NULL | — |
| `api_token_hash` | VARCHAR(128) | نعم | NULL | — |
| `status` | TINYINT(1) | لا | 1 | علامة الحالة |
| `created_at` | DATETIME | لا | CURRENT_TIMESTAMP | وقت الإنشاء |
| `updated_at` | DATETIME | لا | CURRENT_TIMESTAMP | وقت آخر تعديل |

الفهارس: المفتاح الأساسي `PRIMARY` (id)؛ فريد `uk_user` (user_id)

### user_authorizations

سجلات تفويض المستخدمين للتطبيقات. تُستخدم لتحديد أنه إذا سبق التفويض فلا حاجة لتأكيد إضافي، وكذلك لتمكين المستخدم من إلغاء التفويض من صفحة الإعدادات.

| الحقل | النوع | قابل NULL | الافتراضي | الوصف |
|---|---|---|---|---|
| `id` | INT | لا | — | مفتاح أساسي متزايد تلقائيًا |
| `user_id` | INT | لا | — | الحساب الذي ينتمي إليه (`users.id`) |
| `client_id` | VARCHAR(64) | لا | — | التطبيق الذي ينتمي إليه (`oauth_clients.client_id`) |
| `scopes` | VARCHAR(512) | لا | — | — |
| `created_at` | DATETIME | لا | CURRENT_TIMESTAMP | وقت الإنشاء |
| `updated_at` | DATETIME | لا | CURRENT_TIMESTAMP | وقت آخر تعديل |

الفهارس: المفتاح الأساسي `PRIMARY` (id)؛ فريد `uk_user_client` (user_id, client_id)؛ عادي `client_id` (client_id)

### user_app_subjects

تعيين قيمة `sub` على مستوى التطبيق. قيمة `sub` في OIDC تُنشأ لكل تطبيق على حدة؛ يحصل نفس الشخص على قيم مختلفة في تطبيقات مختلفة.

| الحقل | النوع | قابل NULL | الافتراضي | الوصف |
|---|---|---|---|---|
| `id` | INT | لا | — | مفتاح أساسي متزايد تلقائيًا |
| `user_id` | INT | لا | — | الحساب الذي ينتمي إليه (`users.id`) |
| `client_id` | VARCHAR(64) | لا | — | التطبيق الذي ينتمي إليه (`oauth_clients.client_id`) |
| `subject_id` | VARCHAR(64) | لا | — | معرّف المستخدم الذي يراه هذا التطبيق؛ فريد عالميًا ولا يتغير عند إعادة تسمية الحساب |
| `created_at` | TIMESTAMP | نعم | CURRENT_TIMESTAMP | وقت الإنشاء |

الفهارس: المفتاح الأساسي `PRIMARY` (id)؛ فريد `uq_user_client` (user_id, client_id)؛ فريد `uq_subject` (subject_id)؛ عادي `client_id` (client_id)
