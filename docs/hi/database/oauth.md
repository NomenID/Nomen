# डेटा तालिकाएँ: OAuth और ओपन प्लेटफ़ॉर्म

> यह पृष्ठ `code-scripts/docgen.php` द्वारा तैयार किया जाता है; कोड बदलने के बाद इसे फिर से तैयार करें — हाथ से किए गए बदलाव अधिलेखित हो जाएँगे।
>
> स्रोत: `database/schema.sql` और `docs-internal/docmeta/tables.json`

## OAuth और ओपन प्लेटफ़ॉर्म

### oauth_clients

OAuth अनुप्रयोग। `client_id` / `client_secret`, कॉलबैक व्हाइटलिस्ट, अनुमत scope और संबंधित डेवलपर — ये सब इसी तालिका में होते हैं।

| फ़ील्ड | प्रकार | शून्य हो सकता है | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `id` | INT | नहीं | — | स्वतः-वृद्धि प्राथमिक कुंजी |
| `client_id` | VARCHAR(64) | नहीं | — | सार्वजनिक अनुप्रयोग पहचानकर्ता, प्राधिकरण लिंक में दिखाई देता है |
| `client_secret` | VARCHAR(128) | नहीं | — | अनुप्रयोग गुप्त कुंजी; केवल हैश संग्रहीत होता है; निर्माण के समय साइट स्वामी को एक बार दिखाई जाती है |
| `client_type` | VARCHAR(20) | नहीं | confidential | — |
| `pkce_required` | TINYINT(1) | नहीं | 0 | — |
| `name` | VARCHAR(128) | नहीं | — | — |
| `icon` | VARCHAR(255) | हाँ | NULL | — |
| `description` | TEXT | हाँ | — | — |
| `homepage_url` | VARCHAR(512) | हाँ | NULL | — |
| `logo_url` | VARCHAR(512) | हाँ | NULL | — |
| `redirect_uris` | TEXT | नहीं | — | कॉलबैक URL व्हाइटलिस्ट; एक से अधिक प्रविष्टियाँ नई पंक्ति से अलग होती हैं और बाइट-दर-बाइट समान होनी चाहिए |
| `scopes` | VARCHAR(512) | नहीं | openid profile email | — |
| `owner_id` | INT | हाँ | NULL | — |
| `developer_id` | INT | हाँ | NULL | संबंधित डेवलपर (`developers.id`) |
| `created_by_bot_key` | CHAR(26) | हाँ | NULL | जिस BotKey ने इसे बनाया (`bot_keys.key_uid` संग्रहीत करता है); इस BotKey द्वारा बनाई गई सामग्री इसी के नाम लिखी जाती है |
| `status` | TINYINT(1) | नहीं | 1 | स्थिति चिह्न |
| `created_at` | DATETIME | नहीं | CURRENT_TIMESTAMP | निर्माण समय |
| `updated_at` | DATETIME | नहीं | CURRENT_TIMESTAMP | अंतिम संशोधन समय |

अनुक्रमणिकाएँ: प्राथमिक कुंजी `PRIMARY` (id); अद्वितीय `client_id` (client_id); सामान्य `idx_client_id` (client_id); सामान्य `owner_id` (owner_id); सामान्य `idx_developer_id` (developer_id)

### oauth_authorization_codes

एक बार उपयोग होने वाले प्राधिकरण कोड। वैधता 10 मिनट; token के लिए विनिमय करते ही तुरंत अमान्य हो जाता है, एक कोड का उपयोग केवल एक बार हो सकता है।

| फ़ील्ड | प्रकार | शून्य हो सकता है | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `id` | INT | नहीं | — | स्वतः-वृद्धि प्राथमिक कुंजी |
| `code` | VARCHAR(128) | नहीं | — | — |
| `client_id` | VARCHAR(64) | नहीं | — | संबंधित अनुप्रयोग (`oauth_clients.client_id`) |
| `user_id` | INT | नहीं | — | संबंधित खाता (`users.id`) |
| `redirect_uri` | VARCHAR(512) | नहीं | — | — |
| `scopes` | VARCHAR(512) | नहीं | — | — |
| `code_challenge` | VARCHAR(256) | हाँ | NULL | — |
| `code_challenge_method` | VARCHAR(10) | हाँ | NULL | — |
| `nonce` | VARCHAR(255) | हाँ | NULL | — |
| `expires_at` | DATETIME | नहीं | — | समय |
| `created_at` | DATETIME | नहीं | CURRENT_TIMESTAMP | निर्माण समय |

अनुक्रमणिकाएँ: प्राथमिक कुंजी `PRIMARY` (id); अद्वितीय `code` (code); सामान्य `idx_code` (code); सामान्य `idx_expires` (expires_at); सामान्य `client_id` (client_id); सामान्य `user_id` (user_id)

### oauth_access_tokens

जारी किए गए एक्सेस token। तालिका में केवल हैश होता है; मूल पाठ केवल एक बार, जारी करने के समय अनुप्रयोग को लौटाया जाता है।

| फ़ील्ड | प्रकार | शून्य हो सकता है | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `id` | INT | नहीं | — | स्वतः-वृद्धि प्राथमिक कुंजी |
| `token_hash` | VARCHAR(128) | नहीं | — | — |
| `client_id` | VARCHAR(64) | नहीं | — | संबंधित अनुप्रयोग (`oauth_clients.client_id`) |
| `user_id` | INT | नहीं | — | संबंधित खाता (`users.id`) |
| `scopes` | VARCHAR(512) | नहीं | — | — |
| `expires_at` | DATETIME | नहीं | — | समय |
| `revoked` | TINYINT(1) | नहीं | 0 | — |
| `created_at` | DATETIME | नहीं | CURRENT_TIMESTAMP | निर्माण समय |

अनुक्रमणिकाएँ: प्राथमिक कुंजी `PRIMARY` (id); अद्वितीय `token_hash` (token_hash); सामान्य `idx_token_hash` (token_hash); सामान्य `idx_expires` (expires_at); सामान्य `client_id` (client_id); सामान्य `user_id` (user_id)

### oauth_refresh_tokens

रिफ़्रेश token। यहाँ भी केवल हैश संग्रहीत होता है; एक बार रिफ़्रेश करने पर पुराना token तुरंत अमान्य हो जाता है और नया जारी होता है।

| फ़ील्ड | प्रकार | शून्य हो सकता है | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `id` | INT | नहीं | — | स्वतः-वृद्धि प्राथमिक कुंजी |
| `token_hash` | VARCHAR(128) | नहीं | — | — |
| `access_token_id` | INT | नहीं | — | — |
| `client_id` | VARCHAR(64) | नहीं | — | संबंधित अनुप्रयोग (`oauth_clients.client_id`) |
| `user_id` | INT | नहीं | — | संबंधित खाता (`users.id`) |
| `scopes` | VARCHAR(512) | नहीं | — | — |
| `expires_at` | DATETIME | नहीं | — | समय |
| `revoked` | TINYINT(1) | नहीं | 0 | — |
| `created_at` | DATETIME | नहीं | CURRENT_TIMESTAMP | निर्माण समय |

अनुक्रमणिकाएँ: प्राथमिक कुंजी `PRIMARY` (id); अद्वितीय `token_hash` (token_hash); सामान्य `idx_token_hash` (token_hash); सामान्य `access_token_id` (access_token_id); सामान्य `client_id` (client_id); सामान्य `user_id` (user_id)

### developers

अनुप्रयोग डेवलपर प्रोफ़ाइल। ओपन प्लेटफ़ॉर्म पर एक डेवलपर के कई अनुप्रयोग हो सकते हैं; अनुप्रयोग `developer_id` के माध्यम से उसी की ओर इशारा करते हैं।

| फ़ील्ड | प्रकार | शून्य हो सकता है | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `id` | INT | नहीं | — | स्वतः-वृद्धि प्राथमिक कुंजी |
| `user_id` | INT | नहीं | — | संबंधित खाता (`users.id`) |
| `name` | VARCHAR(128) | नहीं | — | — |
| `icon` | VARCHAR(255) | हाँ | NULL | — |
| `api_token_hash` | VARCHAR(128) | हाँ | NULL | — |
| `status` | TINYINT(1) | नहीं | 1 | स्थिति चिह्न |
| `created_at` | DATETIME | नहीं | CURRENT_TIMESTAMP | निर्माण समय |
| `updated_at` | DATETIME | नहीं | CURRENT_TIMESTAMP | अंतिम संशोधन समय |

अनुक्रमणिकाएँ: प्राथमिक कुंजी `PRIMARY` (id); अद्वितीय `uk_user` (user_id)

### user_authorizations

अनुप्रयोगों को दिए गए उपयोगकर्ता प्राधिकरण के रिकॉर्ड। इससे यह तय होता है कि "पहले प्राधिकृत अनुप्रयोगों की पुष्टि फिर से नहीं करनी पड़ती", और उपयोगकर्ता सेटिंग पृष्ठ पर उन्हें रद्द कर सकता है।

| फ़ील्ड | प्रकार | शून्य हो सकता है | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `id` | INT | नहीं | — | स्वतः-वृद्धि प्राथमिक कुंजी |
| `user_id` | INT | नहीं | — | संबंधित खाता (`users.id`) |
| `client_id` | VARCHAR(64) | नहीं | — | संबंधित अनुप्रयोग (`oauth_clients.client_id`) |
| `scopes` | VARCHAR(512) | नहीं | — | — |
| `created_at` | DATETIME | नहीं | CURRENT_TIMESTAMP | निर्माण समय |
| `updated_at` | DATETIME | नहीं | CURRENT_TIMESTAMP | अंतिम संशोधन समय |

अनुक्रमणिकाएँ: प्राथमिक कुंजी `PRIMARY` (id); अद्वितीय `uk_user_client` (user_id, client_id); सामान्य `client_id` (client_id)

### user_app_subjects

अनुप्रयोग-स्तरीय sub का मानचित्रण। OIDC का `sub` प्रत्येक अनुप्रयोग के लिए बनाया जाता है; एक ही व्यक्ति को अलग-अलग अनुप्रयोगों में अलग-अलग मान मिलते हैं।

| फ़ील्ड | प्रकार | शून्य हो सकता है | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `id` | INT | नहीं | — | स्वतः-वृद्धि प्राथमिक कुंजी |
| `user_id` | INT | नहीं | — | संबंधित खाता (`users.id`) |
| `client_id` | VARCHAR(64) | नहीं | — | संबंधित अनुप्रयोग (`oauth_clients.client_id`) |
| `subject_id` | VARCHAR(64) | नहीं | — | उस अनुप्रयोग को दिखने वाला उपयोगकर्ता क्रमांक; विश्व स्तर पर अद्वितीय और खाते का नाम बदलने पर नहीं बदलता |
| `created_at` | TIMESTAMP | हाँ | CURRENT_TIMESTAMP | निर्माण समय |

अनुक्रमणिकाएँ: प्राथमिक कुंजी `PRIMARY` (id); अद्वितीय `uq_user_client` (user_id, client_id); अद्वितीय `uq_subject` (subject_id); सामान्य `client_id` (client_id)