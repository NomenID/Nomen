# डेटा तालिका: थर्ड-पार्टी लॉगिन

> यह पृष्ठ `code-scripts/docgen.php` द्वारा जनरेट होता है; कोड बदलने के बाद दोबारा जनरेट करें; हाथ से किए गए बदलाव अधिलेखित हो जाएंगे।
>
> स्रोत: `database/schema.sql` और `docs-internal/docmeta/tables.json`

## थर्ड-पार्टी लॉगिन

### identity_providers

थर्ड-पार्टी लॉगिन प्रदाताओं का कॉन्फ़िगरेशन। GitHub / Google / Microsoft / CaelLabID पूर्वनिर्धारित हैं; आप अपना OAuth2 प्रदाता भी जोड़ सकते हैं।

| फ़ील्ड | प्रकार | शून्य हो सकता है | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `id` | INT | नहीं | — | स्व-वर्धनशील प्राथमिक कुंजी |
| `slug` | VARCHAR(32) | नहीं | — | — |
| `name` | VARCHAR(64) | नहीं | — | — |
| `logo` | VARCHAR(255) | नहीं | '' | — |
| `type` | VARCHAR(16) | नहीं | oauth2 | — |
| `client_id` | VARCHAR(255) | नहीं | '' | संबंधित एप्लिकेशन (`oauth_clients.client_id`) |
| `client_secret` | VARCHAR(255) | नहीं | '' | — |
| `authorize_url` | VARCHAR(500) | नहीं | '' | — |
| `token_url` | VARCHAR(500) | नहीं | '' | — |
| `userinfo_url` | VARCHAR(500) | नहीं | '' | — |
| `emails_url` | VARCHAR(500) | नहीं | '' | — |
| `scopes` | VARCHAR(500) | नहीं | '' | — |
| `subject_field` | VARCHAR(64) | नहीं | sub | — |
| `email_field` | VARCHAR(64) | नहीं | email | — |
| `name_field` | VARCHAR(64) | नहीं | name | — |
| `avatar_field` | VARCHAR(64) | नहीं | picture | — |
| `email_verified_field` | VARCHAR(64) | नहीं | '' | — |
| `token_auth` | VARCHAR(8) | नहीं | post | — |
| `extra_authorize_params` | VARCHAR(500) | नहीं | '' | — |
| `enabled` | TINYINT(1) | नहीं | 1 | — |
| `sort_order` | INT | नहीं | 0 | — |
| `created_at` | DATETIME | नहीं | CURRENT_TIMESTAMP | निर्माण समय |
| `updated_at` | DATETIME | नहीं | CURRENT_TIMESTAMP | अंतिम संशोधन समय |

अनुक्रमणिकाएँ: प्राथमिक कुंजी `PRIMARY` (id); अद्वितीय `uk_identity_providers_slug` (slug)

### user_identities

उपयोगकर्ता और थर्ड-पार्टी पहचान के बीच बंधन संबंध। एक खाता कई प्रदाताओं से जुड़ सकता है; केवल सत्यापित ईमेल वाली पहचानें उसी ईमेल वाले खाते में स्वतः विलय होती हैं।

| फ़ील्ड | प्रकार | शून्य हो सकता है | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `id` | BIGINT | नहीं | — | स्व-वर्धनशील प्राथमिक कुंजी |
| `user_id` | INT | नहीं | — | संबंधित खाता (`users.id`) |
| `provider_id` | INT | नहीं | — | — |
| `subject` | VARCHAR(191) | नहीं | — | — |
| `email` | VARCHAR(255) | हाँ | NULL | — |
| `display_name` | VARCHAR(191) | हाँ | NULL | — |
| `avatar_url` | VARCHAR(500) | हाँ | NULL | — |
| `raw` | MEDIUMTEXT | हाँ | — | — |
| `created_at` | DATETIME | नहीं | CURRENT_TIMESTAMP | निर्माण समय |
| `updated_at` | DATETIME | नहीं | CURRENT_TIMESTAMP | अंतिम संशोधन समय |

अनुक्रमणिकाएँ: प्राथमिक कुंजी `PRIMARY` (id); अद्वितीय `uk_user_identities_provider_subject` (provider_id, subject); अद्वितीय `uk_user_identities_user_provider` (user_id, provider_id); सामान्य `idx_user_identities_user` (user_id)
