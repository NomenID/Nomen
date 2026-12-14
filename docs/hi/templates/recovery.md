# टेम्पलेट: खाता पुनर्प्राप्ति पृष्ठ

> यह पृष्ठ `code-scripts/docgen.php` द्वारा जनरेट किया गया है; कोड बदलने के बाद इसे फिर से जनरेट करें — हाथ से किए गए बदलाव अधिलेखित हो जाएँगे।
>
> स्रोत: कोड में `Response::view()` कॉल साइट और `docs-internal/docmeta/templates.json`

### recovery

पुनर्प्राप्ति अनुरोध का प्रवेश बिंदु। खाता जानकारी, संपर्क विवरण और सहायक साक्ष्य भरें; सबमिट करने पर एक टिकट बनता है।

- फ़ाइल: `templates/recovery.php`
- वेरिएबल: `title`, `ctx`, `genders`, `error`, `old`, `attachMax`, `attachMaxLabel`

### recovery-family

पारिवारिक समूह से संबंधित पुनर्प्राप्ति पृष्ठ। अभिभावक मार्ग पर जाने पर उपयोग होता है, सामान्य अनुरोध से अलग।

- फ़ाइल: `templates/recovery-family.php`
- वेरिएबल: `username`, `maskedGuardian`, `error`

### recovery-secure

पुनर्प्राप्ति क्रेडेंशियल सेटअप और प्रदर्शन पृष्ठ। पुनर्प्राप्ति कोड और नए दो-चरणीय सत्यापन बंधन यहाँ पूरे होते हैं; `TotpSection` का QR कोड totp-qr प्लगइन द्वारा स्थानीय रूप से बनाया जाता है।

- फ़ाइल: `templates/recovery-secure.php`
- वेरिएबल: `title`, `username`, `methods`, `assistMethods`, `methodCount`, `requiredCount`, `extraMode`, `resetRequired`, `waived`, `resetDone`, `canFinish`, `supportEmail`, `emails`, `maxEmails`, `error`, `success`

### recovery-sent

अनुरोध सफलतापूर्वक सबमिट होने के बाद का सूचना पृष्ठ। यह नहीं बताता कि टिकट मौजूद है या नहीं, ताकि खातों का पता लगाने के लिए उपयोग न हो।

- फ़ाइल: `templates/recovery-sent.php`
- वेरिएबल: `title`, `contact`

