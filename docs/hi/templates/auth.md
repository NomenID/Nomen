# टेम्पलेट: लॉगिन और पंजीकरण पेज

> यह पेज `code-scripts/docgen.php` द्वारा बनाया जाता है; कोड बदलने के बाद बस इसे फिर से बना लें; हाथ से किया गया संपादन अधिलेखित हो जाएगा।
>
> स्रोत: कोड में `Response::view()` कॉल पॉइंट और `docs-internal/docmeta/templates.json`

### login

लॉगिन पेज। पासवर्ड, ईमेल सत्यापन कोड, अस्थायी कुंजी, बायोमेट्रिक सत्यापन और तृतीय-पक्ष लॉगिन — ये पाँच तरीके एक ही पेज पर बदलते हैं; कौन-से दिखेंगे, यह एडमिन के «लॉगिन तरीका» स्विच से तय होता है।

- फ़ाइल: `templates/login.php`
- वेरिएबल: `error`, `success`, `redirect_to`, `requireCaptcha`, `failedMethods`, `methods`
- नोट: `LoginApp` आइलैंड माउंट होकर पूरे पेज पर काबिज़ होता है; JavaScript न होने पर सिर्फ़ अंग्रेज़ी संदेश दिखता है, शुद्ध HTML लॉगिन फ़ॉर्म नहीं दिया जाता।

### register

पंजीकरण पेज। जब पासवर्ड पंजीकरण बंद हो, तो सिर्फ़ तृतीय-पक्ष लॉगिन बटन बचता है; यह निर्णय `RegisterApp` की `passwordRegistration` प्रॉपर्टी में होता है।

- फ़ाइल: `templates/register.php`
- वेरिएबल: `error`, `old`, `detectedCountry`, `passwordRegistration`, `requireCaptcha`, `redirect_to`

### register-verify

पंजीकरण पूरा होने के बाद «ईमेल में जाकर सक्रियण लिंक पर क्लिक करें» वाला सूचना पेज।

- फ़ाइल: `templates/register-verify.php`
- वेरिएबल: `email`, `maskedEmail`, `isMinor`, `error`, `success`, `resendAfter`, `redirect_to`

### activate

सक्रियण लिंक का लैंडिंग पेज। सफल, असफल और पहले से सक्रिय — तीनों परिणाम इसी पेज का उपयोग करते हैं, वेरिएबल से अलग किए जाते हैं।

- फ़ाइल: `templates/activate.php`
- वेरिएबल: `error`, `success`, `email`, `is_minor`, `uses_guardian_address`, `redirect_to`

### 2fa-verify

दो-चरणीय सत्यापन का इनपुट पेज। लॉगिन जाँच पास होने के बाद यहाँ रुकता है; सही TOTP या रिकवरी कोड डालने पर ही असल में सत्र बनता है।

- फ़ाइल: `templates/2fa-verify.php`
- वेरिएबल: `pending`, `factors`, `firstFactor`, `emailChoices`, `error`

### authorize

OAuth प्राधिकरण पुष्टिकरण पेज। ऐप का नाम, माँगे गए scope और वर्तमान में लॉगिन खाता सूचीबद्ध करता है; `prompt=none` पर या प्राधिकरण पहले ही दिया जा चुका हो तो यह पेज रेंडर नहीं होता।

- फ़ाइल: `templates/authorize.php`
- वेरिएबल: `client`, `scope`, `state`, `user`, `scopeDescriptions`, `scopeRisks`, `requestedScopeList`, `redirectUri`, `clientId`, `responseType`, `isFirstParty`, `quickLogin`, `quickSettingsUrl`
- नोट: JavaScript न होने पर सिर्फ़ अंग्रेज़ी संदेश दिखता है, प्राधिकरण फ़ॉर्म रेंडर नहीं होता।

### fast-pass

अस्थायी कुंजी (फ़ास्ट पास) पेज। ऐसी स्थितियों के लिए एक-बार उपयोग होने वाली साख बनाता है जहाँ पासवर्ड टाइप करना असुविधाजनक हो।

- फ़ाइल: `templates/fast-pass.php`
- वेरिएबल: `error`, `success`, `redirect_to`
- नोट: `FastPassApp` आइलैंड माउंट होता है; JavaScript न होने पर सिर्फ़ अंग्रेज़ी संदेश दिखता है, शुद्ध HTML फ़ॉर्म नहीं दिया जाता।
