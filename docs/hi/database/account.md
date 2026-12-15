# डेटाबेस तालिकाएँ: खाते और पहचान

> यह पृष्ठ `code-scripts/docgen.php` द्वारा बनाया गया है; कोड बदलने के बाद इसे फिर से बनाएं — मैन्युअल संपादन अधिलेखित हो जाते हैं।
>
> स्रोत: `database/schema.sql` और `docs-internal/docmeta/tables.json`

## खाते और पहचान

### users

खातों की मुख्य तालिका। प्रत्येक खाते के लिए एक पंक्ति; पासवर्ड हैश, स्थिति, भूमिका और TOTP स्विच सभी यहाँ हैं।

| कॉलम | प्रकार | शून्य-योग्य | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `id` | INT | नहीं | — | स्वतः-वृद्धि प्राथमिक कुंजी |
| `unid` | CHAR(26) | नहीं | — | सार्वजनिक पहचानकर्ता (26-अक्षर ULID; इंटरफ़ेस में केवल यही दिखाया जाता है) |
| `oauth_id` | VARCHAR(100) | हाँ | NULL | पुराने तृतीय-पक्ष साइन-इन से बचा बाहरी ID; बाद के एकीकरण `user_identities` से होकर जाते हैं |
| `username` | VARCHAR(32) | नहीं | — | साइन-इन नाम, अद्वितीय; इंटरफ़ेस `display_name` दिखाना पसंद करता है |
| `email` | VARCHAR(255) | हाँ | NULL | प्राथमिक ईमेल (पुराना कॉलम; कई ईमेल का वास्तविक डेटा `user_emails` में है) |
| `country` | CHAR(2) | हाँ | NULL | देश / क्षेत्र कोड; केवल तभी एकत्र किया जाता है जब `country` वैकल्पिक सुविधा सक्षम हो |
| `birth_date` | DATE | हाँ | NULL | जन्म तिथि; सहमति-आयु निर्धारण में भाग लेती है |
| `gender` | VARCHAR(30) | हाँ | NULL | लिंग; अनुमत मान `config/genders.php` में परिभाषित हैं |
| `locale` | VARCHAR(16) | हाँ | NULL | खाते की भाषा प्राथमिकता; ब्राउज़र भाषा से ऊपर है |
| `skin` | VARCHAR(32) | हाँ | NULL | खाते द्वारा चुना गया स्किन; साइन-इन न किए गए डिवाइस साइट का डिफ़ॉल्ट उपयोग करते हैं |
| `timezone` | VARCHAR(64) | हाँ | NULL | व्यक्तिगत समय क्षेत्र (IANA नाम); खाली होने पर `config/time.php` की साइट समय क्षेत्र का अनुसरण करता है |
| `dashboard_order` | TEXT | हाँ | — | — |
| `admin_columns` | TEXT | हाँ | — | एडमिन उपयोगकर्ता सूची के लिए कॉलम प्राथमिकता (JSON सरणी); केवल एडमिन क्षेत्र में पढ़ी जाती है, फ्रंटएंड को प्रभावित नहीं करती |
| `password_hash` | VARCHAR(255) | नहीं | '' | पासवर्ड हैश (`config/app.php` के पेपर के साथ मिलाया गया) |
| `display_name` | VARCHAR(64) | हाँ | NULL | प्रदर्शन नाम; खाली होने पर इंटरफ़ेस उपयोगकर्ता नाम पर वापस जाता है |
| `avatar` | VARCHAR(512) | हाँ | NULL | अवतार URL; अपलोड किए गए `public/assets/avatars/` के अंतर्गत संग्रहीत होते हैं |
| `bio` | TEXT | हाँ | — | व्यक्तिगत परिचय |
| `email_verified` | TINYINT(1) | नहीं | 0 | क्या प्राथमिक ईमेल सत्यापित है; असत्यापित खाते `/activate` पर रोके जाते हैं |
| `email_send_disabled` | TINYINT(1) | नहीं | 0 | — |
| `email_verify_token` | VARCHAR(64) | हाँ | NULL | पंजीकरण सक्रियण टोकन (एक बार उपयोग) |
| `email_verify_token_expires_at` | DATETIME | हाँ | NULL | सक्रियण टोकन की समाप्ति समय |
| `email_verify_last_sent_at` | DATETIME | हाँ | NULL | सक्रियण ईमेल अंतिम बार पुनः भेजा गया था; थ्रॉटलिंग के लिए उपयोग होता है |
| `pending_email` | VARCHAR(255) | हाँ | NULL | ईमेल बदलते समय रखा गया नया पता; सत्यापन के बाद ही `user_emails` में लिखा जाता है |
| `pending_email_token` | VARCHAR(64) | हाँ | NULL | ईमेल बदलने का पुष्टिकरण टोकन |
| `pending_email_token_expires_at` | DATETIME | हाँ | NULL | ईमेल-परिवर्तन टोकन की समाप्ति समय |
| `status` | TINYINT(1) | नहीं | 1 | 1 सक्षम, 0 अक्षम; अक्षम खाते साइन-इन पर हमेशा अस्वीकार किए जाते हैं |
| `role` | ENUM('USER','ADMIN') | नहीं | user | `user` या `admin` |
| `created_by` | INT | हाँ | NULL | — |
| `two_factor_policy` | ENUM('EVERY_LOGIN','NEW_DEVICE') | नहीं | new_device | दो-चरणीय सत्यापन नीति: `every_login` हर साइन-इन पर चाहता है, `new_device` केवल नए डिवाइस पर |
| `two_factor_disabled` | TINYINT(1) | नहीं | 0 | — |
| `last_login_at` | DATETIME | हाँ | NULL | अंतिम साइन-इन समय; केवल सफल साइन-इन पर लिखा जाता है |
| `last_login_ip` | VARCHAR(45) | हाँ | NULL | अंतिम साइन-इन IP |
| `created_at` | DATETIME | नहीं | CURRENT_TIMESTAMP | निर्माण समय |
| `updated_at` | DATETIME | नहीं | CURRENT_TIMESTAMP | अंतिम संशोधन समय |
| `password_reset_code` | VARCHAR(6) | हाँ | NULL | — |
| `password_reset_code_expires_at` | DATETIME | हाँ | NULL | समय |

अनुक्रमणिकाएँ: अद्वितीय `uk_unid` (unid); प्राथमिक कुंजी `PRIMARY` (id); अद्वितीय `username` (username); अद्वितीय `email` (email); अद्वितीय `uk_oauth_id` (oauth_id); सामान्य `idx_email` (email); सामान्य `idx_username` (username); सामान्य `idx_email_verify_token` (email_verify_token); सामान्य `idx_pending_email_token` (pending_email_token); सामान्य `idx_created_by` (created_by)

### user_activity

अंतिम सक्रिय समय और IP। साइन-इन किए गए अनुरोध `config/activity.php` के थ्रॉटल अंतराल पर लिखते हैं; एडमिन की ऑनलाइन सूची भी इस तालिका को पढ़ती है और `users.updated_at` नहीं बदलती।

| कॉलम | प्रकार | शून्य-योग्य | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `user_id` | INT | नहीं | — | स्वामी खाता (`users.id`) |
| `last_active_at` | DATETIME | नहीं | — | समय |
| `last_active_ip` | VARCHAR(45) | हाँ | NULL | अंतिम सक्रियता पर IP; केवल एडमिन विवरण पृष्ठ पर दिखाया जाता है |

अनुक्रमणिकाएँ: प्राथमिक कुंजी `PRIMARY` (user_id); सामान्य `idx_last_active` (last_active_at)

### user_emails

किसी खाते के ईमेल। एक खाते में कई ईमेल हो सकते हैं, जिनमें एक प्राथमिक है; साइन-इन, सूचनाएँ और पुनर्प्राप्ति सभी यहाँ की सत्यापन स्थिति देखते हैं।

| कॉलम | प्रकार | शून्य-योग्य | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `id` | INT | नहीं | — | स्वतः-वृद्धि प्राथमिक कुंजी |
| `user_id` | INT | नहीं | — | स्वामी खाता (`users.id`) |
| `email` | VARCHAR(255) | नहीं | — | — |
| `is_primary` | TINYINT(1) | नहीं | 0 | — |
| `verified` | TINYINT(1) | नहीं | 0 | — |
| `verify_token` | VARCHAR(64) | हाँ | NULL | — |
| `verify_token_expires_at` | DATETIME | हाँ | NULL | समय |
| `created_at` | DATETIME | नहीं | CURRENT_TIMESTAMP | निर्माण समय |
| `verified_at` | DATETIME | हाँ | NULL | समय |
| `secondary_email` | VARCHAR(255) | हाँ | — | — |

अनुक्रमणिकाएँ: प्राथमिक कुंजी `PRIMARY` (id); अद्वितीय `uniq_user_email` (user_id, email); अद्वितीय `uniq_secondary_email` (secondary_email); सामान्य `idx_email` (email)

### pending_registrations

सक्रियण की प्रतीक्षा में पंजीकरण। पंजीकरण फ़ॉर्म भरने के बाद लेकिन सक्रियण लिंक पर क्लिक करने से पहले यहाँ रखे जाते हैं; सक्रिय या समाप्त होने पर हटा दिए जाते हैं।

| कॉलम | प्रकार | शून्य-योग्य | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `id` | BIGINT | नहीं | — | स्वतः-वृद्धि प्राथमिक कुंजी |
| `email` | VARCHAR(255) | नहीं | — | — |
| `username` | VARCHAR(32) | नहीं | — | — |
| `password_hash` | VARCHAR(255) | नहीं | — | पासवर्ड हैश (`config/app.php` के पेपर के साथ मिलाया गया) |
| `country` | CHAR(2) | हाँ | NULL | — |
| `birth_date` | DATE | हाँ | NULL | — |
| `gender` | VARCHAR(30) | हाँ | NULL | — |
| `is_under_16` | TINYINT(1) | नहीं | 0 | — |
| `code_hash` | CHAR(128) | नहीं | — | — |
| `attempts` | TINYINT | नहीं | 0 | — |
| `last_sent_at` | DATETIME | हाँ | NULL | समय |
| `expires_at` | DATETIME | नहीं | — | समय |
| `ip_address` | VARCHAR(45) | हाँ | NULL | क्लाइंट आईपी |
| `user_agent` | VARCHAR(500) | हाँ | NULL | क्लाइंट यूज़र एजेंट |
| `created_at` | DATETIME | नहीं | CURRENT_TIMESTAMP | निर्माण समय |
| `updated_at` | DATETIME | नहीं | CURRENT_TIMESTAMP | अंतिम संशोधन समय |

अनुक्रमणिकाएँ: प्राथमिक कुंजी `PRIMARY` (id); अद्वितीय `uk_email` (email); सामान्य `idx_expires` (expires_at)

### user_devices

साइन-इन किए गए डिवाइस। `device_id` द्वारा अलग किए जाते हैं; IP और UA दर्ज होते हैं, और गैर-रिक्त `trusted_at` का अर्थ है कि साइट एडमिन या उपयोगकर्ता ने इस डिवाइस पर भरोसा किया।

| कॉलम | प्रकार | शून्य-योग्य | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `id` | INT | नहीं | — | स्वतः-वृद्धि प्राथमिक कुंजी |
| `user_id` | INT | नहीं | — | स्वामी खाता (`users.id`) |
| `device_id` | VARCHAR(64) | नहीं | — | — |
| `device_name` | VARCHAR(200) | नहीं | '' | — |
| `ip_address` | VARCHAR(45) | नहीं | '' | क्लाइंट आईपी |
| `user_agent` | TEXT | हाँ | — | क्लाइंट यूज़र एजेंट |
| `first_seen_at` | TIMESTAMP | हाँ | CURRENT_TIMESTAMP | समय |
| `last_seen_at` | TIMESTAMP | हाँ | NULL | समय |
| `trusted_at` | TIMESTAMP | हाँ | NULL | समय |

अनुक्रमणिकाएँ: प्राथमिक कुंजी `PRIMARY` (id); अद्वितीय `uk_device` (user_id, device_id)

### user_biometrics

WebAuthn / बायोमेट्रिक प्रमाण-पत्र। सार्वजनिक कुंजी यहाँ संग्रहीत है, निजी कुंजी उपयोगकर्ता के डिवाइस पर रहती है, और साइन-इन एक हस्ताक्षर सत्यापन करता है।

| कॉलम | प्रकार | शून्य-योग्य | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `id` | BIGINT | नहीं | — | स्वतः-वृद्धि प्राथमिक कुंजी |
| `user_id` | INT | नहीं | — | स्वामी खाता (`users.id`) |
| `credential_id` | TEXT | नहीं | — | — |
| `public_key` | TEXT | नहीं | — | — |
| `sign_count` | INT | हाँ | 0 | — |
| `transports` | TEXT | हाँ | — | — |
| `device_type` | VARCHAR(50) | हाँ | NULL | — |
| `revoked` | TINYINT | हाँ | 0 | — |
| `created_at` | DATETIME | हाँ | CURRENT_TIMESTAMP | निर्माण समय |

अनुक्रमणिकाएँ: प्राथमिक कुंजी `PRIMARY` (id); सामान्य `idx_user_id` (user_id)

### user_totp_secrets

दो-चरणीय सत्यापन (TOTP) की कुंजियाँ और सक्षम स्थिति। कुंजियाँ अलग तालिका में हैं; एक पंक्ति हटाना उस खाते का दो-चरणीय सत्यापन बंद करने के बराबर है।

| कॉलम | प्रकार | शून्य-योग्य | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `id` | INT | नहीं | — | स्वतः-वृद्धि प्राथमिक कुंजी |
| `user_id` | INT | नहीं | — | स्वामी खाता (`users.id`) |
| `secret` | VARCHAR(64) | नहीं | — | — |
| `verified` | TINYINT(1) | नहीं | 0 | — |
| `created_at` | TIMESTAMP | हाँ | CURRENT_TIMESTAMP | निर्माण समय |
| `updated_at` | TIMESTAMP | हाँ | CURRENT_TIMESTAMP | अंतिम संशोधन समय |

अनुक्रमणिकाएँ: प्राथमिक कुंजी `PRIMARY` (id); अद्वितीय `uk_user` (user_id)

### user_recovery_codes

बैकअप पुनर्प्राप्ति कोड। प्रत्येक कोड एक बार उपयोग होता है; उपयोग के बाद समय अंकित होता है, और सभी समाप्त होने पर नए बनाने होते हैं।

| कॉलम | प्रकार | शून्य-योग्य | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `id` | INT | नहीं | — | स्वतः-वृद्धि प्राथमिक कुंजी |
| `user_id` | INT | नहीं | — | स्वामी खाता (`users.id`) |
| `code_hash` | VARCHAR(255) | नहीं | — | — |
| `batch_id` | VARCHAR(32) | नहीं | — | — |
| `used_at` | TIMESTAMP | हाँ | NULL | समय |
| `created_at` | TIMESTAMP | हाँ | CURRENT_TIMESTAMP | निर्माण समय |

अनुक्रमणिकाएँ: प्राथमिक कुंजी `PRIMARY` (id); सामान्य `idx_user` (user_id); सामान्य `idx_user_used` (user_id, used_at); सामान्य `idx_batch` (batch_id)

### user_temp_keys

अस्थायी कुंजियाँ। उन स्थितियों के लिए एक बार उपयोग वाले प्रमाण-पत्र जहाँ पासवर्ड टाइप करना असुविधाजनक है; समाप्त होने पर अमान्य हो जाते हैं।

| कॉलम | प्रकार | शून्य-योग्य | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `id` | INT | नहीं | — | स्वतः-वृद्धि प्राथमिक कुंजी |
| `user_id` | INT | नहीं | — | स्वामी खाता (`users.id`) |
| `key_hash` | VARCHAR(255) | नहीं | — | — |
| `label` | VARCHAR(50) | हाँ | NULL | — |
| `expires_at` | DATETIME | नहीं | — | समय |
| `last_used_at` | DATETIME | हाँ | NULL | समय |
| `created_at` | DATETIME | हाँ | CURRENT_TIMESTAMP | निर्माण समय |

अनुक्रमणिकाएँ: प्राथमिक कुंजी `PRIMARY` (id); सामान्य `idx_user_temp_keys_user` (user_id); सामान्य `idx_user_temp_keys_expires` (expires_at)

### user_groups

अनुमति समूहों में उपयोगकर्ताओं की सदस्यता। एक उपयोगकर्ता एक साथ कई समूहों में हो सकता है और क्षमताएँ संघ लेती हैं; अंतर्निहित समूह (`*` / `user`) यहाँ नहीं लिखे जाते।

| कॉलम | प्रकार | शून्य-योग्य | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `user_id` | INT | नहीं | — | खाता आईडी, `users.id` के अनुरूप |
| `grp` | VARCHAR(64) | नहीं | — | समूह का नाम। समूह और उनके डिफ़ॉल्ट अनुदान `config/permissions.php` में परिभाषित हैं |
| `granted_by` | INT | नहीं | 0 | अनुदान देने वाले खाते का आईडी; 0 का अर्थ है इंस्टॉलर या कमांड लाइन ने लिखा |
| `granted_at` | TIMESTAMP | नहीं | CURRENT_TIMESTAMP | अनुदान समय |

अनुक्रमणिकाएँ: प्राथमिक कुंजी `PRIMARY` (user_id, grp); सामान्य `idx_user_groups_grp` (grp)

### group_rules

एडमिन के «अनुमतियाँ» पृष्ठ से लिखे गए अधिभावी नियम; वे `config/permissions.php` के डिफ़ॉल्ट मानों से ऊपर हैं, और एक पंक्ति हटाने पर कॉन्फ़िगरेशन पर वापस जाता है।

> `allowed` = 0 स्पष्ट अस्वीकृति है और किसी अन्य समूह की अनुमति पर भारी पड़ती है।

| कॉलम | प्रकार | शून्य-योग्य | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `grp` | VARCHAR(64) | नहीं | — | समूह का नाम |
| `ability` | VARCHAR(128) | नहीं | — | क्षमता का नाम, जैसे `users.manage`; वाइल्डकार्ड `*` और `users.*` भी समर्थित हैं |
| `allowed` | TINYINT | नहीं | 1 | 1 अनुमति, 0 अस्वीकृति |
| `updated_at` | TIMESTAMP | नहीं | CURRENT_TIMESTAMP | अंतिम संशोधन समय |

अनुक्रमणिकाएँ: प्राथमिक कुंजी `PRIMARY` (grp, ability)

### permission_groups

एडमिन के “अनुमति” पृष्ठ पर बनाए गए कस्टम अनुमति समूह; अंतर्निहित समूह अब भी `config/permissions.php` में परिभाषित होते हैं।

> सदस्यता संबद्धता `user_groups` में और क्षमता नियम `group_rules` में हैं; केवल खाली समूह ही हटाए जा सकते हैं।

| कॉलम | प्रकार | शून्य-योग्य | डिफ़ॉल्ट | विवरण |
|---|---|---|---|---|
| `name` | VARCHAR(64) | नहीं | — | समूह का नाम, अद्वितीय; छोटे अक्षर, अंक और हाइफ़न |
| `label` | VARCHAR(191) | नहीं | — | एडमिन में दिखाया जाने वाला समूह नाम |
| `created_by` | INT | नहीं | 0 | निर्माता खाता id |
| `created_at` | TIMESTAMP | नहीं | CURRENT_TIMESTAMP | निर्माण समय |

अनुक्रमणिकाएँ: प्राथमिक कुंजी `PRIMARY` (name)
