# हुक: साइन-इन और खाते

> यह पृष्ठ `code-scripts/docgen.php` द्वारा जनरेट होता है; कोड बदलने के बाद इसे दोबारा जनरेट करें — हाथ से किए गए संपादन मिट जाएँगे।
>
> स्रोत: `docs-internal/docmeta/hooks.json` और कोड में `Hooks::filter` / `Hooks::emit` के कॉल पॉइंट

## इस समूह के हुक

| हुक | प्रकार | तर्क | समय |
|---|---|---|---|
| `auth.human_check` | filter | check, context | साइन-इन / पंजीकरण पृष्ठों के रेंडर और सबमिट होने पर मानव सत्यापन; `check` `required` (क्या CAPTCHA चाहिए) / `verified` (क्या पहले ही पास हो चुका है) है, `context` में page (login / register), stage (render / verify), identifier, ip, user_agent होते हैं। प्लगइन मुख्य अंकगणितीय CAPTCHA को PoW जैसी योजनाओं से बदल सकते हैं: `verified=true` होने पर CAPTCHA की आवश्यकता नहीं रहती, और `required=false` होने पर इनपुट फ़ील्ड भी नहीं दिखाई जाती |
| `auth.login.accounts` | filter | accounts, identifier | लॉगिन द्वारा उम्मीदवार खाते निकालने के बाद और पासवर्ड / सत्यापन कोड / अस्थायी कुंजी जाँचने से पहले; `accounts` में केवल सार्वजनिक फ़ील्ड होते हैं (id / username / display_name / email / avatar / status / role / ईमेल सत्यापन और 2FA स्थिति / locale / skin / as_primary, जानबूझकर password_hash नहीं)। प्लगइन id के आधार पर उम्मीदवार हटा या क्रम बदल सकते हैं; अज्ञात id और डुप्लिकेट id अनदेखे किए जाते हैं, कोर मूल पंक्ति के अनुसार वापस भरता है |
| `auth.login.addresses` | filter | options, userId, context | जब उपयोगकर्ता नाम से लॉगिन में उपयोगकर्ता को कई जुड़े ईमेल में से प्राप्त पता चुनना हो; `options` में केवल id / मास्क किया पता / is_primary होता है, `context` में is_ajax होता है। ऐरे लौटाने पर उम्मीदवार सूची बदल जाती है |
| `auth.login.candidates` | filter | options, accounts, context | जब ईमेल से कई खाते मिलें और “खाता चुनें” उम्मीदवार रेंडर किए जाते हों; `options` फ़्रंटएंड को भेजे जाने वाले id / username / display_name / avatar / as_primary हैं, `accounts` मूल उम्मीदवार हैं (हैश नहीं), `context` में identifier / is_ajax है। ऐरे लौटाने पर उम्मीदवार सूची बदल जाती है |
| `auth.login.failed` | run | message, userId, context | साइन-इन विफलता का एकीकृत निकास (गतिविधि लॉग प्रविष्टि लिखने के बाद); `context` में method, identifier, ip, is_ajax होते हैं, और जोखिम जाँच प्रयास को अस्वीकार करने पर decision भी |
| `auth.login.pre` | filter | screen, context | क्रेडेंशियल सत्यापित होने / सत्र स्थापित होने से पहले क्रेडेंशियल-आधारित साइन-इन प्रवेश बिंदु (पासवर्ड, ईमेल कोड, तृतीय-पक्ष साइन-इन)। `screen` `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload` है, `context` में method, identifier, accounts (केवल id / username / email), ip, user_agent, is_ajax होते हैं। `challenge` अगले प्रयास में छवि CAPTCHA मांगता है; प्लगइन पासवर्ड कभी नहीं देखते और उपयोगकर्ता को बिना सत्यापन पास नहीं करा सकते |
| `auth.notice` | filter | html | साइन-इन / पंजीकरण पृष्ठ के हेडर के नीचे; लौटाया गया मान ज्यों-का-त्यों आउटपुट होता है और PHP तथा Vue दोनों रेंडरिंग पथों पर लागू होता है |
| `auth.page` | run | page, context | साइन-इन / पंजीकरण / अस्थायी-कुंजी पृष्ठ के रेंडर से पहले; `page` `login` / `register` / `fast-pass` है, प्लगइन इस चरण में डिवाइस कुकी सेट कर सकते हैं या चुनौती स्थिति पहले से निर्धारित कर सकते हैं |
| `auth.register.pre` | filter | screen, context | मुख्य पंजीकरण पृष्ठ और तृतीय-पक्ष खाता निर्माण के डेटाबेस में लिखने से पहले; `screen` की आकृति `auth.login.pre` जैसी है, `context` में username, email, ip, user_agent, data होते हैं |
| `user.avatar.changed` | run | userId, oldAvatar, newAvatar | अवतार बदलने और डेटाबेस में लिखने के बाद; दोनों फ़ाइल नामों में से कोई भी `/assets/avatars/` उपसर्ग नहीं रखता |
| `user.delete.pre` | filter | screen, context | खाता हटाने की गतिविधि लॉग लिखने और डेटा हटाने से पहले (एडमिन से खाता हटाना, sudo `user delete`, अनसक्रिय खाते का स्वयं-सेवा विलोपन सभी यहीं से गुज़रते हैं); `screen` का आकार पासवर्ड / रिकवरी सुरक्षा हुक जैसा है (allow / block / degraded, block होने पर message विफलता कारण बनता है), `context` में user_id, username, email, actor_id, actor_username, source (admin / self) हैं। block हटाना रोक देता है |
| `user.deleted` | run | userId, username, email | सत्यापित न किए गए खाते को डेटाबेस से हटाने से पहले; हटाने से पहले लिया गया स्नैपशॉट प्राप्त करता है |
| `user.email.changed` | run | userId, oldEmail, newEmail | मुख्य ईमेल बदलने के सफल होने के बाद |
| `user.login.succeeded` | run | userId, username | सत्र स्थापित होने के बाद |
| `user.logout` | run | userId, username | सत्र साफ़ होने से पहले |
| `user.password.change.pre` | filter | screen, context | नया पासवर्ड हैश लिखने से पहले (सेटिंग्स पृष्ठ से बदलाव, पुनर्प्राप्ति प्रवाह में बदलाव, ईमेल कोड रीसेट, व्यवस्थापक रीसेट)। `screen` `decision` (`allow` / `block` / `degraded`) / `message` / `payload` है; `context` में user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (सादा पाठ में नया पासवर्ड), ip, user_agent होते हैं, और व्यवस्थापक रीसेट में admin_id / admin_username भी। block लेखन रोक देता है और विफलता प्रतिक्रिया लौटाता है |
| `user.password.changed` | run | userId, source | नया पासवर्ड हैश लिखने के बाद; `source` `settings` (सेटिंग्स पृष्ठ से बदलाव) / `recovery` (पुनर्प्राप्ति प्रवाह) / `email_code` (ईमेल कोड रीसेट) है |
| `user.profile.changed` | run | userId, profile, before | प्रोफ़ाइल (प्रदर्शित नाम / परिचय) सहेजने के बाद; `profile` नया मान है, `before` पुराना |
| `user.registered` | run | userId, username, email (null हो सकता है) | सफल पंजीकरण और ईमेल रिकॉर्ड समक्रमण के बाद |

## कॉल पॉइंट

### auth.human_check

- प्रकार: filter
- तर्क: check, context
- समय: साइन-इन / पंजीकरण पृष्ठों के रेंडर और सबमिट होने पर मानव सत्यापन; `check` `required` (क्या CAPTCHA चाहिए) / `verified` (क्या पहले ही पास हो चुका है) है, `context` में page (login / register), stage (render / verify), identifier, ip, user_agent होते हैं। प्लगइन मुख्य अंकगणितीय CAPTCHA को PoW जैसी योजनाओं से बदल सकते हैं: `verified=true` होने पर CAPTCHA की आवश्यकता नहीं रहती, और `required=false` होने पर इनपुट फ़ील्ड भी नहीं दिखाई जाती
- कॉल पॉइंट:
  - `controllers/AuthController.php` (filter)

### auth.login.accounts

- प्रकार: filter
- तर्क: accounts, identifier
- समय: लॉगिन द्वारा उम्मीदवार खाते निकालने के बाद और पासवर्ड / सत्यापन कोड / अस्थायी कुंजी जाँचने से पहले; `accounts` में केवल सार्वजनिक फ़ील्ड होते हैं (id / username / display_name / email / avatar / status / role / ईमेल सत्यापन और 2FA स्थिति / locale / skin / as_primary, जानबूझकर password_hash नहीं)। प्लगइन id के आधार पर उम्मीदवार हटा या क्रम बदल सकते हैं; अज्ञात id और डुप्लिकेट id अनदेखे किए जाते हैं, कोर मूल पंक्ति के अनुसार वापस भरता है
- कॉल पॉइंट:
  - `controllers/AuthController.php` (filter)

### auth.login.addresses

- प्रकार: filter
- तर्क: options, userId, context
- समय: जब उपयोगकर्ता नाम से लॉगिन में उपयोगकर्ता को कई जुड़े ईमेल में से प्राप्त पता चुनना हो; `options` में केवल id / मास्क किया पता / is_primary होता है, `context` में is_ajax होता है। ऐरे लौटाने पर उम्मीदवार सूची बदल जाती है
- कॉल पॉइंट:
  - `controllers/AuthController.php` (filter)

### auth.login.candidates

- प्रकार: filter
- तर्क: options, accounts, context
- समय: जब ईमेल से कई खाते मिलें और “खाता चुनें” उम्मीदवार रेंडर किए जाते हों; `options` फ़्रंटएंड को भेजे जाने वाले id / username / display_name / avatar / as_primary हैं, `accounts` मूल उम्मीदवार हैं (हैश नहीं), `context` में identifier / is_ajax है। ऐरे लौटाने पर उम्मीदवार सूची बदल जाती है
- कॉल पॉइंट:
  - `controllers/AuthController.php` (filter)

### auth.login.failed

- प्रकार: run
- तर्क: message, userId, context
- समय: साइन-इन विफलता का एकीकृत निकास (गतिविधि लॉग प्रविष्टि लिखने के बाद); `context` में method, identifier, ip, is_ajax होते हैं, और जोखिम जाँच प्रयास को अस्वीकार करने पर decision भी
- कॉल पॉइंट:
  - `controllers/AuthController.php` (run)

### auth.login.pre

- प्रकार: filter
- तर्क: screen, context
- समय: क्रेडेंशियल सत्यापित होने / सत्र स्थापित होने से पहले क्रेडेंशियल-आधारित साइन-इन प्रवेश बिंदु (पासवर्ड, ईमेल कोड, तृतीय-पक्ष साइन-इन)। `screen` `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload` है, `context` में method, identifier, accounts (केवल id / username / email), ip, user_agent, is_ajax होते हैं। `challenge` अगले प्रयास में छवि CAPTCHA मांगता है; प्लगइन पासवर्ड कभी नहीं देखते और उपयोगकर्ता को बिना सत्यापन पास नहीं करा सकते
- कॉल पॉइंट:
  - `controllers/AuthController.php` (filter)

### auth.notice

- प्रकार: filter
- तर्क: html
- समय: साइन-इन / पंजीकरण पृष्ठ के हेडर के नीचे; लौटाया गया मान ज्यों-का-त्यों आउटपुट होता है और PHP तथा Vue दोनों रेंडरिंग पथों पर लागू होता है
- कॉल पॉइंट:
  - `templates/login.php` (filter)
  - `templates/register.php` (filter)

### auth.page

- प्रकार: run
- तर्क: page, context
- समय: साइन-इन / पंजीकरण / अस्थायी-कुंजी पृष्ठ के रेंडर से पहले; `page` `login` / `register` / `fast-pass` है, प्लगइन इस चरण में डिवाइस कुकी सेट कर सकते हैं या चुनौती स्थिति पहले से निर्धारित कर सकते हैं
- कॉल पॉइंट:
  - `controllers/AuthController.php` (run, 3 स्थान)

### auth.register.pre

- प्रकार: filter
- तर्क: screen, context
- समय: मुख्य पंजीकरण पृष्ठ और तृतीय-पक्ष खाता निर्माण के डेटाबेस में लिखने से पहले; `screen` की आकृति `auth.login.pre` जैसी है, `context` में username, email, ip, user_agent, data होते हैं
- कॉल पॉइंट:
  - `controllers/AuthController.php` (filter)

### user.avatar.changed

- प्रकार: run
- तर्क: userId, oldAvatar, newAvatar
- समय: अवतार बदलने और डेटाबेस में लिखने के बाद; दोनों फ़ाइल नामों में से कोई भी `/assets/avatars/` उपसर्ग नहीं रखता
- कॉल पॉइंट:
  - `controllers/DashboardController.php` (run)

### user.delete.pre

- प्रकार: filter
- तर्क: screen, context
- समय: खाता हटाने की गतिविधि लॉग लिखने और डेटा हटाने से पहले (एडमिन से खाता हटाना, sudo `user delete`, अनसक्रिय खाते का स्वयं-सेवा विलोपन सभी यहीं से गुज़रते हैं); `screen` का आकार पासवर्ड / रिकवरी सुरक्षा हुक जैसा है (allow / block / degraded, block होने पर message विफलता कारण बनता है), `context` में user_id, username, email, actor_id, actor_username, source (admin / self) हैं। block हटाना रोक देता है
- कॉल पॉइंट:
  - `src/UserDeletion.php` (filter)
  - `controllers/ActivationController.php` (filter)

### user.deleted

- प्रकार: run
- तर्क: userId, username, email
- समय: सत्यापित न किए गए खाते को डेटाबेस से हटाने से पहले; हटाने से पहले लिया गया स्नैपशॉट प्राप्त करता है
- कॉल पॉइंट:
  - `src/UserDeletion.php` (run)
  - `controllers/ActivationController.php` (run)

### user.email.changed

- प्रकार: run
- तर्क: userId, oldEmail, newEmail
- समय: मुख्य ईमेल बदलने के सफल होने के बाद
- कॉल पॉइंट:
  - `controllers/DashboardController.php` (run)

### user.login.succeeded

- प्रकार: run
- तर्क: userId, username
- समय: सत्र स्थापित होने के बाद
- कॉल पॉइंट:
  - `controllers/AuthController.php` (run)

### user.logout

- प्रकार: run
- तर्क: userId, username
- समय: सत्र साफ़ होने से पहले
- कॉल पॉइंट:
  - `controllers/AuthController.php` (run)

### user.password.change.pre

- प्रकार: filter
- तर्क: screen, context
- समय: नया पासवर्ड हैश लिखने से पहले (सेटिंग्स पृष्ठ से बदलाव, पुनर्प्राप्ति प्रवाह में बदलाव, ईमेल कोड रीसेट, व्यवस्थापक रीसेट)। `screen` `decision` (`allow` / `block` / `degraded`) / `message` / `payload` है; `context` में user_id, username, source (`settings` / `recovery` / `email_code` / `admin`), new_password (सादा पाठ में नया पासवर्ड), ip, user_agent होते हैं, और व्यवस्थापक रीसेट में admin_id / admin_username भी। block लेखन रोक देता है और विफलता प्रतिक्रिया लौटाता है
- कॉल पॉइंट:
  - `controllers/AdminController.php` (filter)
  - `controllers/DashboardController.php` (filter, 2 स्थान)

### user.password.changed

- प्रकार: run
- तर्क: userId, source
- समय: नया पासवर्ड हैश लिखने के बाद; `source` `settings` (सेटिंग्स पृष्ठ से बदलाव) / `recovery` (पुनर्प्राप्ति प्रवाह) / `email_code` (ईमेल कोड रीसेट) है
- कॉल पॉइंट:
  - `controllers/AdminController.php` (run)
  - `controllers/DashboardController.php` (run, 2 स्थान)

### user.profile.changed

- प्रकार: run
- तर्क: userId, profile, before
- समय: प्रोफ़ाइल (प्रदर्शित नाम / परिचय) सहेजने के बाद; `profile` नया मान है, `before` पुराना
- कॉल पॉइंट:
  - `controllers/DashboardController.php` (run)

### user.registered

- प्रकार: run
- तर्क: userId, username, email (null हो सकता है)
- समय: सफल पंजीकरण और ईमेल रिकॉर्ड समक्रमण के बाद
- कॉल पॉइंट:
  - `controllers/AuthController.php` (run, 2 स्थान)
  - `controllers/IdentityController.php` (run)
