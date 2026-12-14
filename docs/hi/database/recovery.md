# डेटाबेस टेबल: खाता पुनर्प्राप्ति और परिवार

> यह पृष्ठ `code-scripts/docgen.php` द्वारा जनरेट होता है; कोड बदलने के बाद इसे दोबारा जनरेट करें — हाथ से किए गए बदलाव अधिलेखित हो जाएँगे।
>
> स्रोत: `database/schema.sql` और `docs-internal/docmeta/tables.json`

## खाता पुनर्प्राप्ति और परिवार

### account_recovery_requests

खाता पुनर्प्राप्ति के लिए आवेदन टिकट। उपयोगकर्ता द्वारा भरी गई जानकारी, अपलोड किए गए प्रमाण, व्यवस्थापक के समीक्षा परिणाम और एक-बार उपयोग होने वाला पुनर्प्राप्ति टोकन — सब यहाँ मौजूद है।

| कॉलम | प्रकार | रिक्त हो सकता है | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `id` | INT | नहीं | — | स्वतः वृद्धि प्राथमिक कुंजी |
| `unid` | CHAR(26) | नहीं | — | सार्वजनिक पहचान (26 अक्षरों वाली ULID; इंटरफ़ेस में केवल यही दिखाई देती है) |
| `user_id` | INT | नहीं | — | स्वामी खाता (`users.id`) |
| `username` | VARCHAR(64) | नहीं | — | — |
| `account_email` | VARCHAR(255) | हाँ | NULL | — |
| `birth_date_input` | DATE | हाँ | NULL | — |
| `gender_input` | VARCHAR(32) | हाँ | NULL | — |
| `birth_date_match` | TINYINT(1) | हाँ | NULL | — |
| `gender_match` | TINYINT(1) | हाँ | NULL | — |
| `description` | TEXT | हाँ | — | — |
| `contact_email` | VARCHAR(255) | नहीं | — | — |
| `status` | ENUM('PENDING','APPROVED','REJECTED','COMPLETED') | नहीं | pending | स्थिति चिह्न |
| `admin_note` | TEXT | हाँ | — | — |
| `skip_extra_methods` | TINYINT(1) | नहीं | 0 | — |
| `reviewed_by` | INT | हाँ | NULL | — |
| `reviewed_at` | DATETIME | हाँ | NULL | समय |
| `recovery_token_hash` | CHAR(128) | हाँ | NULL | — |
| `recovery_token_expires_at` | DATETIME | हाँ | NULL | समय |
| `recovery_token_used_at` | DATETIME | हाँ | NULL | समय |
| `completed_at` | DATETIME | हाँ | NULL | समय |
| `admin_email_notify_at` | DATETIME | हाँ | NULL | समय |
| `ip_address` | VARCHAR(45) | हाँ | NULL | क्लाइंट IP |
| `user_agent` | VARCHAR(500) | हाँ | NULL | क्लाइंट यूज़र एजेंट |
| `created_at` | DATETIME | नहीं | CURRENT_TIMESTAMP | निर्माण समय |

अनुक्रमणिकाएँ: अद्वितीय `uk_unid` (unid); प्राथमिक कुंजी `PRIMARY` (id); सामान्य `idx_user` (user_id); सामान्य `idx_status_created` (status, created_at); सामान्य `idx_token` (recovery_token_hash)

### family_groups

पारिवारिक समूह। केवल तब उपयोग होता है जब `guardians` वैकल्पिक सुविधा सक्षम हो; एक नाबालिग खाता एक पारिवारिक समूह से संबंधित होता है।

| कॉलम | प्रकार | रिक्त हो सकता है | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `id` | INT | नहीं | — | स्वतः वृद्धि प्राथमिक कुंजी |
| `unid` | CHAR(26) | नहीं | — | सार्वजनिक पहचान (26 अक्षरों वाली ULID; इंटरफ़ेस में केवल यही दिखाई देती है) |
| `status` | VARCHAR(16) | नहीं | unclaimed | स्थिति चिह्न |
| `created_at` | DATETIME | नहीं | CURRENT_TIMESTAMP | निर्माण समय |
| `claimed_at` | DATETIME | हाँ | NULL | समय |
| `updated_at` | DATETIME | नहीं | CURRENT_TIMESTAMP | अंतिम संशोधन समय |

अनुक्रमणिकाएँ: अद्वितीय `uk_unid` (unid); प्राथमिक कुंजी `PRIMARY` (id)

### family_members

परिवार के सदस्य और संरक्षकता संबंध। रिकॉर्ड करता है कि किसका संरक्षक कौन है, निमंत्रण स्वीकार किया गया या नहीं, और संबंध समाप्त हुआ या नहीं।

| कॉलम | प्रकार | रिक्त हो सकता है | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `id` | INT | नहीं | — | स्वतः वृद्धि प्राथमिक कुंजी |
| `group_id` | INT | नहीं | — | — |
| `kind` | VARCHAR(8) | नहीं | — | — |
| `user_id` | INT | हाँ | NULL | स्वामी खाता (`users.id`) |
| `email` | VARCHAR(255) | हाँ | NULL | — |
| `relationship` | VARCHAR(16) | हाँ | NULL | — |
| `status` | VARCHAR(16) | नहीं | — | स्थिति चिह्न |
| `consent_at` | DATETIME | हाँ | NULL | समय |
| `release_requested_at` | DATETIME | हाँ | NULL | समय |
| `independent_at` | DATETIME | हाँ | NULL | समय |
| `independent_reason` | VARCHAR(16) | हाँ | NULL | — |
| `left_at` | DATETIME | हाँ | NULL | समय |
| `created_at` | DATETIME | नहीं | CURRENT_TIMESTAMP | निर्माण समय |
| `updated_at` | DATETIME | नहीं | CURRENT_TIMESTAMP | अंतिम संशोधन समय |

अनुक्रमणिकाएँ: प्राथमिक कुंजी `PRIMARY` (id); सामान्य `idx_group` (group_id); सामान्य `idx_user_kind` (user_id, kind); सामान्य `idx_guardian_email` (email)
