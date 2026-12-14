# डेटा तालिका: Bot कुंजियाँ

> यह पृष्ठ `code-scripts/docgen.php` द्वारा बनाया गया है; कोड बदलने के बाद इसे दोबारा बनाएँ; हाथ से किए गए बदलाव मिट जाएँगे।
>
> स्रोत: `database/schema.sql` और `docs-internal/docmeta/tables.json`

## Bot कुंजियाँ

### bot_keys

BotKey की मुख्य तालिका। इसमें केवल मूल कुंजी का SHA-256 हैश रहता है; प्लेटफ़ॉर्म, scopes, संसाधन व्हाइटलिस्ट और समाप्ति समय — सब यहीं हैं। एक ही कुंजी एक साथ कई प्लेटफ़ॉर्म को कवर कर सकती है।

| कॉलम | प्रकार | खाली हो सकता है | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `id` | INT | नहीं | — | स्व-वर्धित प्राथमिक कुंजी |
| `key_uid` | CHAR(26) | नहीं | — | बाहरी पहचान संख्या (26 अक्षरों की ULID), पतों और लॉग में उपयोग होती है; हैश उजागर नहीं करती |
| `token_hash` | VARCHAR(128) | नहीं | — | मूल कुंजी का SHA-256 हैश; सादा पाठ केवल एक बार लौटाया जाता है, बनाते समय |
| `token_prefix` | VARCHAR(16) | नहीं | — | कुंजी उपसर्ग, पृष्ठों पर पहचानने के लिए कि कौन सी कुंजी है; सत्यापन में भाग नहीं लेता |
| `user_id` | INT | नहीं | — | स्वामी खाता (`users.id`) |
| `name` | VARCHAR(80) | नहीं | — | — |
| `audience` | VARCHAR(32) | नहीं | — | मुख्य प्लेटफ़ॉर्म (एक से अधिक होने पर पहला); पूरी सूची scopes की कुंजियों में देखें |
| `scopes` | TEXT | नहीं | — | प्लेटफ़ॉर्म → scope सूची का JSON मैपिंग, जैसे `{"local":["site.apps.read","own"]}`; पुराना डेटा एक scope ऐरे है, पढ़ते समय audience के अनुसार बदला जाता है |
| `resources` | TEXT | हाँ | NULL | प्लेटफ़ॉर्म के अनुसार समूहित संसाधन व्हाइटलिस्ट (JSON, जैसे `{"space":{"sites":["my-site"]}}`); पुराना डेटा `{"sites":[...]}` है |
| `full_access` | TINYINT(1) | नहीं | 0 | — |
| `created_by_client_id` | VARCHAR(64) | हाँ | NULL | किस OAuth ऐप ने इसे जारी किया; खाली न होने पर यह कुंजी केवल उसी प्लेटफ़ॉर्म पर रह सकती है |
| `expires_at` | DATETIME | नहीं | — | समय |
| `last_used_at` | DATETIME | हाँ | NULL | समय |
| `last_ip` | VARCHAR(45) | हाँ | NULL | — |
| `revoked_at` | DATETIME | हाँ | NULL | समय |
| `revoked_reason` | VARCHAR(16) | हाँ | NULL | `manual` = मैन्युअल रूप से निरस्त, `expired` = समाप्ति पर स्वतः निरस्त |
| `created_at` | DATETIME | नहीं | CURRENT_TIMESTAMP | निर्माण समय |
| `updated_at` | DATETIME | नहीं | CURRENT_TIMESTAMP | अंतिम संशोधन समय |

अनुक्रमणिका: प्राथमिक कुंजी `PRIMARY` (id); अद्वितीय `uk_bot_keys_uid` (key_uid); अद्वितीय `uk_bot_keys_hash` (token_hash); सामान्य `idx_bot_keys_user` (user_id); सामान्य `idx_bot_keys_expires` (expires_at)

### bot_approvals

इस साइट के BotKey के अनुमोदन इवेंट। payload और हैश निर्माण के समय निश्चित होते हैं; अनुमोदन के बाद ठीक यही प्रति निष्पादित होती है।

| कॉलम | प्रकार | खाली हो सकता है | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `id` | INT | नहीं | — | स्व-वर्धित प्राथमिक कुंजी |
| `approval_uid` | CHAR(26) | नहीं | — | — |
| `key_id` | INT | नहीं | — | — |
| `key_uid` | CHAR(26) | नहीं | — | — |
| `user_id` | INT | नहीं | — | स्वामी खाता (`users.id`) |
| `audience` | VARCHAR(32) | नहीं | — | — |
| `scope` | VARCHAR(96) | नहीं | — | — |
| `action` | VARCHAR(64) | नहीं | — | — |
| `summary` | TEXT | नहीं | — | — |
| `payload` | TEXT | नहीं | — | — |
| `payload_hash` | CHAR(64) | नहीं | — | क्रिया और इनपुट सामग्री का SHA-256; अनुमोदन और निष्पादन दोनों इसी पर निर्भर करते हैं |
| `status` | VARCHAR(16) | नहीं | pending | pending / approved / executed / rejected / expired / failed |
| `ip` | VARCHAR(45) | हाँ | NULL | — |
| `user_agent` | VARCHAR(255) | हाँ | NULL | क्लाइंट UA |
| `expires_at` | DATETIME | नहीं | — | समय |
| `decided_at` | DATETIME | हाँ | NULL | समय |
| `decided_ip` | VARCHAR(45) | हाँ | NULL | — |
| `executed_at` | DATETIME | हाँ | NULL | समय |
| `result` | MEDIUMTEXT | हाँ | NULL | — |
| `created_at` | DATETIME | नहीं | CURRENT_TIMESTAMP | निर्माण समय |

अनुक्रमणिका: प्राथमिक कुंजी `PRIMARY` (id); अद्वितीय `uk_bot_approvals_uid` (approval_uid); सामान्य `idx_bot_approvals_key` (key_id); सामान्य `idx_bot_approvals_user_status` (user_id, status); सामान्य `idx_bot_approvals_hash` (payload_hash); सामान्य `idx_bot_approvals_expires` (expires_at)

### bot_events

BotKey का हल्का इवेंट लॉग। कुंजी कॉल, अनुमोदन, निष्पादन परिणाम और स्रोत IP दर्ज करता है; मूल कुंजी कभी डेटाबेस में संग्रहीत नहीं होती।

| कॉलम | प्रकार | खाली हो सकता है | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `id` | BIGINT | नहीं | — | स्व-वर्धित प्राथमिक कुंजी |
| `key_id` | INT | हाँ | NULL | — |
| `key_uid` | CHAR(26) | हाँ | NULL | — |
| `user_id` | INT | हाँ | NULL | स्वामी खाता (`users.id`) |
| `audience` | VARCHAR(32) | नहीं | '' | — |
| `scope` | VARCHAR(96) | नहीं | '' | — |
| `action` | VARCHAR(64) | नहीं | '' | — |
| `status` | VARCHAR(16) | नहीं | '' | स्थिति चिह्न |
| `detail` | TEXT | हाँ | NULL | — |
| `ip` | VARCHAR(45) | हाँ | NULL | — |
| `user_agent` | VARCHAR(255) | हाँ | NULL | क्लाइंट UA |
| `created_at` | DATETIME | नहीं | CURRENT_TIMESTAMP | निर्माण समय |

अनुक्रमणिका: प्राथमिक कुंजी `PRIMARY` (id); सामान्य `idx_bot_events_user` (user_id); सामान्य `idx_bot_events_key` (key_id); सामान्य `idx_bot_events_created` (created_at)
