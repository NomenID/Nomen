# हुक: ईमेल और सूचनाएँ

> यह पृष्ठ `code-scripts/docgen.php` द्वारा जनरेट किया गया है; कोड बदलने के बाद इसे फिर से जनरेट करें — हाथ से किए गए बदलाव अधिलेखित हो जाएँगे।
>
> स्रोत: `docs-internal/docmeta/hooks.json` और कोड में `Hooks::filter` / `Hooks::emit` कॉल साइट

## इस समूह के हुक

| हुक | प्रकार | आर्ग्युमेंट | कब |
|---|---|---|---|
| `email.recipients` | filter | to, subject | `Email::sendDetailed()` `email.sending` के बाद और दमन चिह्न की जाँच व डिलीवरी से पहले; `to` वर्तमान प्राप्त पता है, non-empty स्ट्रिंग लौटाने पर गंतव्य बदला जा सकता है (जैसे परीक्षण वातावरण में सब एक ही ईमेल पर भेजना) |
| `email.sending` | filter | payload (to / subject / body), embedded | वास्तविक SMTP डेलिवरी से पहले; लौटाया गया ऐरे इसे बदल देता है |
| `email.sent` | run | to, subject, ok, error | SMTP डेलिवरी समाप्त होने के बाद (सफलता या विफलता दोनों पर ट्रिगर होता है); SMTP कॉन्फ़िगर न होना / vendor का न होना भी `ok=false` माना जाता है |
| `email.template.data` | filter | opts, locale | `EmailTemplate::render()` द्वारा टेक्स्ट का अनुवाद और HTML बनाने से पहले; `opts` में title / subtitle / preheader / badge / blocks / button / footnote / prefs_url हैं, `locale` प्राप्त भाषा है। ऐरे लौटाने पर टेम्पलेट डेटा बदल जाता है |
| `notification.created` | run | userId, category, title, body, notificationId | साइट-आंतरिक सूचना संग्रहीत होने के बाद, ईमेल भेजने से पहले |
| `notification.recipient` | filter | to, userId, context | सिस्टम सूचना का ईमेल भेजे जाने और प्राप्त पता निकाल लिए जाने के बाद (नाबालिग खाते के अभिभावक ईमेल में बदलने सहित); `context` में category / title / email है। non-empty स्ट्रिंग लौटाने पर प्राप्त पता बदल जाता है |

## कॉल साइट

### email.recipients

- प्रकार: filter
- आर्ग्युमेंट: to, subject
- कब: `Email::sendDetailed()` `email.sending` के बाद और दमन चिह्न की जाँच व डिलीवरी से पहले; `to` वर्तमान प्राप्त पता है, non-empty स्ट्रिंग लौटाने पर गंतव्य बदला जा सकता है (जैसे परीक्षण वातावरण में सब एक ही ईमेल पर भेजना)
- कॉल साइट:
  - `src/Email.php` (filter)

### email.sending

- प्रकार: filter
- आर्ग्युमेंट: payload (to / subject / body), embedded
- कब: वास्तविक SMTP डेलिवरी से पहले; लौटाया गया ऐरे इसे बदल देता है
- कॉल साइट:
  - `src/Email.php` (filter)

### email.sent

- प्रकार: run
- आर्ग्युमेंट: to, subject, ok, error
- कब: SMTP डेलिवरी समाप्त होने के बाद (सफलता या विफलता दोनों पर ट्रिगर होता है); SMTP कॉन्फ़िगर न होना / vendor का न होना भी `ok=false` माना जाता है
- कॉल साइट:
  - `src/Email.php` (run)

### email.template.data

- प्रकार: filter
- आर्ग्युमेंट: opts, locale
- कब: `EmailTemplate::render()` द्वारा टेक्स्ट का अनुवाद और HTML बनाने से पहले; `opts` में title / subtitle / preheader / badge / blocks / button / footnote / prefs_url हैं, `locale` प्राप्त भाषा है। ऐरे लौटाने पर टेम्पलेट डेटा बदल जाता है
- कॉल साइट:
  - `src/EmailTemplate.php` (filter)

### notification.created

- प्रकार: run
- आर्ग्युमेंट: userId, category, title, body, notificationId
- कब: साइट-आंतरिक सूचना संग्रहीत होने के बाद, ईमेल भेजने से पहले
- कॉल साइट:
  - `src/NotificationHelper.php` (run)

### notification.recipient

- प्रकार: filter
- आर्ग्युमेंट: to, userId, context
- कब: सिस्टम सूचना का ईमेल भेजे जाने और प्राप्त पता निकाल लिए जाने के बाद (नाबालिग खाते के अभिभावक ईमेल में बदलने सहित); `context` में category / title / email है। non-empty स्ट्रिंग लौटाने पर प्राप्त पता बदल जाता है
- कॉल साइट:
  - `src/NotificationHelper.php` (filter)
