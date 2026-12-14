# डेटा तालिकाएँ: साइटें और सामग्री

> यह पृष्ठ `code-scripts/docgen.php` द्वारा उत्पन्न होता है; कोड बदलने के बाद इसे फिर से उत्पन्न करें — हाथ से किए गए संपादन अधिलेखित हो जाएँगे।
>
> स्रोत: `database/schema.sql` और `docs-internal/docmeta/tables.json`

## साइटें और सामग्री

### site_settings

साइट सेटिंग्स जिन्हें एडमिन पैनल के "सेटिंग्स" पृष्ठ से बदला जा सकता है। ये की-वैल्यू जोड़ों के रूप में संग्रहीत होती हैं और `config/` में समान नाम की डिफ़ॉल्ट सेटिंग्स को ओवरराइड करती हैं।

| फ़ील्ड | प्रकार | शून्य हो सकता है | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `k` | VARCHAR(64) | नहीं | — | — |
| `v` | TEXT | नहीं | — | — |

अनुक्रमणिका: प्राथमिक कुंजी `PRIMARY` (k)

### app_meta

साइट मेटाडेटा। इसमें स्थापित संस्करण और अपग्रेड स्थिति दर्ज होती है; `php bin/nomen upgrade` इसका उपयोग यह निर्धारित करने के लिए करता है कि कोई माइग्रेशन चलाना है या नहीं।

| फ़ील्ड | प्रकार | शून्य हो सकता है | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `k` | VARCHAR(64) | नहीं | — | — |
| `v` | TEXT | नहीं | — | — |

अनुक्रमणिका: प्राथमिक कुंजी `PRIMARY` (k)

### activity_logs

गतिविधि लॉग। साइन-इन, पासवर्ड बदलना और एडमिन पैनल की क्रियाएँ यहाँ दर्ज होती हैं; एडमिन पैनल उन्हें UNID के अनुसार दिखाता है, और प्लगइन `ActivityLog::record` के माध्यम से लिखते हैं।

| फ़ील्ड | प्रकार | शून्य हो सकता है | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `id` | BIGINT | नहीं | — | स्वतः-वृद्धि प्राथमिक कुंजी |
| `unid` | CHAR(26) | नहीं | — | बाहरी आईडी (26-अक्षर ULID; इंटरफ़ेस पर केवल यही दिखाया जाता है) |
| `actor_type` | ENUM('USER','ADMIN','SYSTEM') | नहीं | user | — |
| `actor_id` | INT | हाँ | NULL | — |
| `actor_username` | VARCHAR(64) | हाँ | NULL | — |
| `action` | VARCHAR(64) | नहीं | — | — |
| `category` | VARCHAR(32) | नहीं | — | — |
| `level` | VARCHAR(16) | नहीं | blue | — |
| `target_type` | VARCHAR(32) | हाँ | NULL | — |
| `target_id` | VARCHAR(64) | हाँ | NULL | — |
| `target_name` | VARCHAR(255) | हाँ | NULL | — |
| `summary` | VARCHAR(255) | हाँ | NULL | — |
| `changes` | MEDIUMTEXT | हाँ | — | — |
| `ip_address` | VARCHAR(45) | हाँ | NULL | क्लाइंट आईपी |
| `user_agent` | VARCHAR(500) | हाँ | NULL | क्लाइंट UA |
| `device_name` | VARCHAR(100) | हाँ | NULL | — |
| `created_at` | DATETIME | नहीं | CURRENT_TIMESTAMP | निर्माण समय |

अनुक्रमणिका: अद्वितीय `uk_unid` (unid); प्राथमिक कुंजी `PRIMARY` (id); सामान्य `idx_actor` (actor_type, actor_id, created_at); सामान्य `idx_action` (action, created_at); सामान्य `idx_category` (category, created_at); सामान्य `idx_level` (level, created_at); सामान्य `idx_created` (created_at)

### notifications

साइट के भीतर सूचनाएँ। `notification.created` पंक्ति डेटाबेस में डालने के बाद ही ट्रिगर होता है; ईमेल भेजा जाएगा या नहीं यह उपयोगकर्ता की श्रेणी-वार टॉगल पर निर्भर करता है।

| फ़ील्ड | प्रकार | शून्य हो सकता है | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `id` | BIGINT | नहीं | — | स्वतः-वृद्धि प्राथमिक कुंजी |
| `user_id` | INT | नहीं | — | स्वामी खाता (`users.id`) |
| `category` | VARCHAR(20) | नहीं | — | — |
| `title` | VARCHAR(190) | नहीं | — | — |
| `body` | TEXT | नहीं | — | — |
| `link` | VARCHAR(500) | हाँ | NULL | — |
| `link_text` | VARCHAR(50) | हाँ | NULL | — |
| `dedupe_key` | VARCHAR(64) | हाँ | NULL | — |
| `email_sent_at` | DATETIME | हाँ | NULL | समय |
| `read_at` | DATETIME | हाँ | NULL | समय |
| `created_at` | DATETIME | नहीं | CURRENT_TIMESTAMP | निर्माण समय |

अनुक्रमणिका: प्राथमिक कुंजी `PRIMARY` (id); अद्वितीय `uk_user_dedupe` (user_id, dedupe_key); सामान्य `idx_user_read` (user_id, read_at)

### user_notification_settings

सूचना श्रेणियों के टॉगल। कोई रिकॉर्ड नहीं होने का मतलब है कि सब कुछ डिफ़ॉल्ट पर चलता है; केवल उसी श्रेणी के लिए पंक्ति संग्रहीत होती है जिसे उपयोगकर्ता ने बदला हो।

| फ़ील्ड | प्रकार | शून्य हो सकता है | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `user_id` | INT | नहीं | — | स्वामी खाता (`users.id`) |
| `notify_system_important` | TINYINT | नहीं | 1 | — |
| `notify_system_general` | TINYINT | नहीं | 0 | — |
| `notify_system_interact` | TINYINT | नहीं | 0 | — |
| `updated_at` | DATETIME | नहीं | CURRENT_TIMESTAMP | अंतिम संशोधन समय |

अनुक्रमणिका: प्राथमिक कुंजी `PRIMARY` (user_id)

### cache_items

डेटाबेस कैश ड्राइवर द्वारा उपयोग की जाने वाली तालिका। जब Redis कॉन्फ़िगर न हो, तो कैश यहाँ संग्रहीत होता है — प्रत्येक कुंजी के लिए समाप्ति समय और सीरियलाइज़्ड मान रखा जाता है।

| फ़ील्ड | प्रकार | शून्य हो सकता है | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `k` | VARCHAR(191) | नहीं | — | — |
| `v` | MEDIUMTEXT | नहीं | — | — |
| `expires_at` | INT | नहीं | — | समय |

अनुक्रमणिका: प्राथमिक कुंजी `PRIMARY` (k); सामान्य `idx_expires_at` (expires_at)

### scheduled_tasks

निर्धारित कार्यों की चलने की स्थिति। प्रत्येक कार्य के लिए एक पंक्ति होती है, जिसमें अंतराल, अगला निष्पादन समय, लॉक और अंतिम परिणाम दर्ज होते हैं; सभी समय कॉलम Unix टाइमस्टैम्प हैं।

| फ़ील्ड | प्रकार | शून्य हो सकता है | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `name` | VARCHAR(64) | नहीं | — | कार्य आईडी; कोर का `core.tick` है, प्लगइन `slug.name` का उपयोग करते हैं |
| `interval_seconds` | INT | नहीं | 300 | कार्य द्वारा घोषित अंतराल; केवल एडमिन पैनल में प्रदर्शन के लिए — वास्तविक रन समय `next_run_at` से तय होता है |
| `next_run_at` | BIGINT | नहीं | 0 | अगला नियत समय; 0 का मतलब है कि यह अगली हार्टबीट पर चलेगा |
| `running_until` | BIGINT | नहीं | 0 | लॉक की समाप्ति समय; 0 का मतलब है निष्क्रिय |
| `last_run_at` | BIGINT | नहीं | 0 | अंतिम बार निष्पादन शुरू होने का समय |
| `last_finished_at` | BIGINT | नहीं | 0 | अंतिम बार निष्पादन समाप्त होने का समय |
| `last_status` | VARCHAR(16) | नहीं | '' | `running` / `ok` / `error` |
| `last_error` | VARCHAR(1000) | नहीं | '' | पिछली विफलता का त्रुटि संदेश; सफलता पर साफ़ हो जाता है |
| `failures` | INT | नहीं | 0 | लगातार विफलताओं की संख्या; एक सफलता पर शून्य हो जाती है |

अनुक्रमणिका: प्राथमिक कुंजी `PRIMARY` (name)

### scheduled_queue

एक-बार कार्य कतार। `Schedule::soon()` यहाँ कार्य आईडी, payload और नियत समय लिखता है; अगली हार्टबीट इसे निष्पादित करती है। कॉलबैक `schedule.handlers` में पंजीकृत होते हैं; क्लोज़र संग्रहीत नहीं होते।

| फ़ील्ड | प्रकार | शून्य हो सकता है | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `id` | BIGINT | नहीं | — | स्वतः-वृद्धि प्राथमिक कुंजी |
| `task` | VARCHAR(64) | नहीं | — | कतार कार्य आईडी, जो `schedule.handlers` में पंजीकृत कॉलबैक से मेल खाती है |
| `payload` | MEDIUMTEXT | नहीं | — | JSON स्ट्रिंग; कॉलबैक को मिलने वाला डेटा |
| `due_at` | BIGINT | नहीं | 0 | नियत समय, Unix टाइमस्टैम्प |
| `created_at` | BIGINT | नहीं | 0 | कतार में डालने का समय |
| `claimed_until` | BIGINT | नहीं | 0 | निष्पादन लॉक की समाप्ति समय; 0 का मतलब है निष्क्रिय |
| `status` | VARCHAR(16) | नहीं | queued | `queued` / `running` / `ok` / `skipped` / `error` |
| `error` | VARCHAR(1000) | नहीं | '' | अंतिम विफलता का त्रुटि संदेश |
| `finished_at` | BIGINT | नहीं | 0 | समाप्ति समय; 0 का मतलब है कि अभी पूरा नहीं हुआ |

अनुक्रमणिका: प्राथमिक कुंजी `PRIMARY` (id); सामान्य `idx_scheduled_queue_due` (status, due_at); सामान्य `idx_scheduled_queue_task` (task)

### scheduled_runs

शेड्यूलर हाल ही में क्या चला। नियमित कार्य और कतार कार्य दोनों के लिए एक-एक पंक्ति दर्ज होती है; `Schedule::recentRuns()` और `Schedule::running()` इस तालिका को पढ़ते हैं। 7 दिन से पुराने रिकॉर्ड हार्टबीट द्वारा साफ़ किए जाते हैं।

| फ़ील्ड | प्रकार | शून्य हो सकता है | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `id` | BIGINT | नहीं | — | स्वतः-वृद्धि प्राथमिक कुंजी |
| `task` | VARCHAR(64) | नहीं | — | कार्य आईडी |
| `kind` | VARCHAR(16) | नहीं | task | `task` (नियमित कार्य) / `queue` (एक-बार कतार कार्य) |
| `started_at` | BIGINT | नहीं | 0 | प्रारंभ समय |
| `finished_at` | BIGINT | नहीं | 0 | समाप्ति समय; 0 का मतलब है कि अभी चल रहा है |
| `status` | VARCHAR(16) | नहीं | '' | `running` / `ok` / `skipped` / `error` |
| `output` | VARCHAR(1000) | नहीं | '' | विफलता संदेश और अवधि; सफलता पर केवल अवधि |

अनुक्रमणिका: प्राथमिक कुंजी `PRIMARY` (id); सामान्य `idx_scheduled_runs_started` (started_at); सामान्य `idx_scheduled_runs_open` (finished_at)

### plugin_migrations

प्लगइन माइग्रेशन के निष्पादन अभिलेख। `php bin/nomen plugins migrate` तालिका और फ़ाइल नाम के आधार पर जाँचता है कि कौन से पहले ही चल चुके हैं।

| फ़ील्ड | प्रकार | शून्य हो सकता है | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `plugin` | VARCHAR(64) | नहीं | — | — |
| `filename` | VARCHAR(191) | नहीं | — | — |
| `applied_at` | DATETIME | नहीं | CURRENT_TIMESTAMP | समय |

अनुक्रमणिका: प्राथमिक कुंजी `PRIMARY` (plugin, filename)
