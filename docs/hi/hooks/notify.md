# हुक: ईमेल और सूचनाएँ

> यह पृष्ठ `code-scripts/docgen.php` द्वारा जनरेट किया गया है; कोड बदलने के बाद इसे फिर से जनरेट करें — हाथ से किए गए बदलाव अधिलेखित हो जाएँगे।
>
> स्रोत: `docs-internal/docmeta/hooks.json` और कोड में `Hooks::filter` / `Hooks::emit` कॉल साइट

## इस समूह के हुक

| हुक | प्रकार | आर्ग्युमेंट | कब |
|---|---|---|---|
| `email.sending` | filter | payload (to / subject / body), embedded | वास्तविक SMTP डेलिवरी से पहले; लौटाया गया ऐरे इसे बदल देता है |
| `email.sent` | run | to, subject, ok, error | SMTP डेलिवरी समाप्त होने के बाद (सफलता या विफलता दोनों पर ट्रिगर होता है); SMTP कॉन्फ़िगर न होना / vendor का न होना भी `ok=false` माना जाता है |
| `notification.created` | run | userId, category, title, body, notificationId | साइट-आंतरिक सूचना संग्रहीत होने के बाद, ईमेल भेजने से पहले |

## कॉल साइट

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

### notification.created

- प्रकार: run
- आर्ग्युमेंट: userId, category, title, body, notificationId
- कब: साइट-आंतरिक सूचना संग्रहीत होने के बाद, ईमेल भेजने से पहले
- कॉल साइट:
  - `src/NotificationHelper.php` (run)

