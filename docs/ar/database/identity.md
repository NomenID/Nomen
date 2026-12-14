# جدول البيانات: تسجيل الدخول عبر الطرف الثالث

> تم إنشاء هذه الصفحة بواسطة `code-scripts/docgen.php`؛ أعد توليدها بعد تغيير الكود؛ سيتم استبدال أي تعديل يدوي.
>
> المصدر: `database/schema.sql` و `docs-internal/docmeta/tables.json`

## تسجيل الدخول عبر الطرف الثالث

### identity_providers

إعدادات مزوّدي تسجيل الدخول عبر الطرف الثالث. GitHub / Google / Microsoft / CaelLabID هي مزوّدات مضبوطة مسبقًا، ويمكنك أيضًا إضافة مزوّد OAuth2 خاص بك.

| الحقل | النوع | قابل للفراغ | الافتراضي | الوصف |
|---|---|---|---|---|
| `id` | INT | لا | — | مفتاح أساسي تزايدي |
| `slug` | VARCHAR(32) | لا | — | — |
| `name` | VARCHAR(64) | لا | — | — |
| `logo` | VARCHAR(255) | لا | '' | — |
| `type` | VARCHAR(16) | لا | oauth2 | — |
| `client_id` | VARCHAR(255) | لا | '' | التطبيق الذي ينتمي إليه (`oauth_clients.client_id`) |
| `client_secret` | VARCHAR(255) | لا | '' | — |
| `authorize_url` | VARCHAR(500) | لا | '' | — |
| `token_url` | VARCHAR(500) | لا | '' | — |
| `userinfo_url` | VARCHAR(500) | لا | '' | — |
| `emails_url` | VARCHAR(500) | لا | '' | — |
| `scopes` | VARCHAR(500) | لا | '' | — |
| `subject_field` | VARCHAR(64) | لا | sub | — |
| `email_field` | VARCHAR(64) | لا | email | — |
| `name_field` | VARCHAR(64) | لا | name | — |
| `avatar_field` | VARCHAR(64) | لا | picture | — |
| `email_verified_field` | VARCHAR(64) | لا | '' | — |
| `token_auth` | VARCHAR(8) | لا | post | — |
| `extra_authorize_params` | VARCHAR(500) | لا | '' | — |
| `enabled` | TINYINT(1) | لا | 1 | — |
| `sort_order` | INT | لا | 0 | — |
| `created_at` | DATETIME | لا | CURRENT_TIMESTAMP | وقت الإنشاء |
| `updated_at` | DATETIME | لا | CURRENT_TIMESTAMP | وقت آخر تعديل |

الفهارس: المفتاح الأساسي `PRIMARY` (id)؛ فهرس فريد `uk_identity_providers_slug` (slug)

### user_identities

علاقة الربط بين المستخدم وهوية الطرف الثالث. يمكن ربط حساب واحد بعدة مزوّدين؛ فقط الهويات ذات البريد الإلكتروني الموثّق تُدمج تائيًا مع حساب نفس البريد الإلكتروني.

| الحقل | النوع | قابل للفراغ | الافتراضي | الوصف |
|---|---|---|---|---|
| `id` | BIGINT | لا | — | مفتاح أساسي تزايدي |
| `user_id` | INT | لا | — | الحساب الذي ينتمي إليه (`users.id`) |
| `provider_id` | INT | لا | — | — |
| `subject` | VARCHAR(191) | لا | — | — |
| `email` | VARCHAR(255) | نعم | NULL | — |
| `display_name` | VARCHAR(191) | نعم | NULL | — |
| `avatar_url` | VARCHAR(500) | نعم | NULL | — |
| `raw` | MEDIUMTEXT | نعم | — | — |
| `created_at` | DATETIME | لا | CURRENT_TIMESTAMP | وقت الإنشاء |
| `updated_at` | DATETIME | لا | CURRENT_TIMESTAMP | وقت آخر تعديل |

الفهارس: المفتاح الأساسي `PRIMARY` (id)؛ فهرس فريد `uk_user_identities_provider_subject` (provider_id, subject)؛ فهرس فريد `uk_user_identities_user_provider` (user_id, provider_id)؛ فهرس عادي `idx_user_identities_user` (user_id)
