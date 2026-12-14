# हुक: OAuth और OIDC

> यह पृष्ठ `code-scripts/docgen.php` द्वारा उत्पन्न होता है; कोड बदलने के बाद बस इसे फिर से उत्पन्न करें — हाथ से किए गए बदलाव अधिलेखित हो जाएँगे।
>
> स्रोत: `docs-internal/docmeta/hooks.json` और कोड में मौजूद `Hooks::filter` / `Hooks::emit` कॉल बिंदु

## इस समूह के हुक

| हुक | प्रकार | पैरामीटर | कब |
|---|---|---|---|
| `oauth.authorize.approved` | run | userId, clientId, scope, silent | प्राधिकरण कोड जारी होने के बाद; `silent` का अर्थ है कि इस बार पुष्टिकरण पृष्ठ से नहीं गुज़रा (पहले से प्राधिकृत, `prompt=none`, या किसी प्लगइन ने त्वरित मार्ग को मंज़ूरी दी) |
| `oauth.authorize.quick` | filter | null, userId, client, scopes | प्राधिकरण अनुरोध के निर्णय चरण में; गैर-रिक्त स्ट्रिंग लौटाना = अनुरोध को बिना पुष्टिकरण के सीधे कोड मिलता है, और कॉलबैक में `spicallogin=<लौटाया गया मान>` शामिल होता है (`null` लौटाने पर सामान्य पुष्टिकरण प्रवाह चलता है)। पहले से प्राधिकृत ऐप्स सीधे पुनर्निर्देशित होते हैं; जो अभी प्राधिकृत नहीं हैं वे एक मध्यवर्ती पृष्ठ (टिक-चिह्न एनीमेशन + स्वचालित सबमिट) से गुज़रते हैं। यह एक उत्पाद रणनीति हुक है; पुष्टिकरण छोड़ना है या नहीं, इसका निर्णय प्लगइन स्वयं करता है |
| `oauth.authorize.quick.settings` | filter | '', userId, client | तब ट्रिगर होता है जब किसी प्लगइन ने त्वरित लॉगिन मंज़ूर किया हो लेकिन ऐप अभी प्राधिकृत नहीं है और मध्यवर्ती पृष्ठ रेंडर करना हो; साइट के भीतर का पथ (जो / से शुरू होता है) "त्वरित लॉगिन कहाँ बंद करें" के लिंक के रूप में लौटाता है; खाली स्ट्रिंग लौटाने पर कोई लिंक नहीं दिखता (केवल साइट के भीतर के पथ स्वीकार्य हैं, बाहरी पते अनदेखा किए जाते हैं) |
| `oauth.scopes` | filter | scopes | देने योग्य OAuth स्कोप तालिका पढ़ते समय (प्राधिकरण पृष्ठ, ऐप पंजीकरण, OIDC डिस्कवरी दस्तावेज़); प्लगइन "scope => विवरण" के रूप में अपनी प्रविष्टियाँ जोड़ते हैं, और संबंधित डेटा उन्हें स्वयं `userinfo.claims` / `oidc.claims` में जोड़ना होता है |
| `oauth.token.issued` | run | userId, clientId, scopes, grantType | access token जारी होने के बाद (`authorization_code` / `refresh_token`) |
| `oauth.token.revoked` | run | tokenTypeHint | निरसन एंडपॉइंट द्वारा प्रक्रिया पूरी होने के बाद |
| `oidc.claims` | filter | claims, user, scopes | id_token के claims एकत्रित होने के बाद; `/api/userinfo` इस हुक से नहीं गुज़रता |
| `userinfo.claims` | filter | claims, user, scopes | `/api/userinfo` द्वारा claims एकत्रित करने के बाद |

## ट्रिगर बिंदु

### oauth.authorize.approved

- प्रकार: run
- पैरामीटर: userId, clientId, scope, silent
- कब: प्राधिकरण कोड जारी होने के बाद; `silent` का अर्थ है कि इस बार पुष्टिकरण पृष्ठ से नहीं गुज़रा (पहले से प्राधिकृत, `prompt=none`, या किसी प्लगइन ने त्वरित मार्ग को मंज़ूरी दी)
- ट्रिगर बिंदु:
  - `controllers/OAuthController.php` (run, 2 स्थान)

### oauth.authorize.quick

- प्रकार: filter
- पैरामीटर: null, userId, client, scopes
- कब: प्राधिकरण अनुरोध के निर्णय चरण में; गैर-रिक्त स्ट्रिंग लौटाना = अनुरोध को बिना पुष्टिकरण के सीधे कोड मिलता है, और कॉलबैक में `spicallogin=<लौटाया गया मान>` शामिल होता है (`null` लौटाने पर सामान्य पुष्टिकरण प्रवाह चलता है)। पहले से प्राधिकृत ऐप्स सीधे पुनर्निर्देशित होते हैं; जो अभी प्राधिकृत नहीं हैं वे एक मध्यवर्ती पृष्ठ (टिक-चिह्न एनीमेशन + स्वचालित सबमिट) से गुज़रते हैं। यह एक उत्पाद रणनीति हुक है; पुष्टिकरण छोड़ना है या नहीं, इसका निर्णय प्लगइन स्वयं करता है
- ट्रिगर बिंदु:
  - `controllers/OAuthController.php` (filter)

### oauth.authorize.quick.settings

- प्रकार: filter
- पैरामीटर: '', userId, client
- कब: तब ट्रिगर होता है जब किसी प्लगइन ने त्वरित लॉगिन मंज़ूर किया हो लेकिन ऐप अभी प्राधिकृत नहीं है और मध्यवर्ती पृष्ठ रेंडर करना हो; साइट के भीतर का पथ (जो / से शुरू होता है) "त्वरित लॉगिन कहाँ बंद करें" के लिंक के रूप में लौटाता है; खाली स्ट्रिंग लौटाने पर कोई लिंक नहीं दिखता (केवल साइट के भीतर के पथ स्वीकार्य हैं, बाहरी पते अनदेखा किए जाते हैं)
- ट्रिगर बिंदु:
  - `controllers/OAuthController.php` (filter)

### oauth.scopes

- प्रकार: filter
- पैरामीटर: scopes
- कब: देने योग्य OAuth स्कोप तालिका पढ़ते समय (प्राधिकरण पृष्ठ, ऐप पंजीकरण, OIDC डिस्कवरी दस्तावेज़); प्लगइन "scope => विवरण" के रूप में अपनी प्रविष्टियाँ जोड़ते हैं, और संबंधित डेटा उन्हें स्वयं `userinfo.claims` / `oidc.claims` में जोड़ना होता है
- ट्रिगर बिंदु:
  - `src/OAuthClients.php` (filter)

### oauth.token.issued

- प्रकार: run
- पैरामीटर: userId, clientId, scopes, grantType
- कब: access token जारी होने के बाद (`authorization_code` / `refresh_token`)
- ट्रिगर बिंदु:
  - `controllers/OAuthController.php` (run, 2 स्थान)

### oauth.token.revoked

- प्रकार: run
- पैरामीटर: tokenTypeHint
- कब: निरसन एंडपॉइंट द्वारा प्रक्रिया पूरी होने के बाद
- ट्रिगर बिंदु:
  - `controllers/OAuthController.php` (run)

### oidc.claims

- प्रकार: filter
- पैरामीटर: claims, user, scopes
- कब: id_token के claims एकत्रित होने के बाद; `/api/userinfo` इस हुक से नहीं गुज़रता
- ट्रिगर बिंदु:
  - `src/Oidc.php` (filter)

### userinfo.claims

- प्रकार: filter
- पैरामीटर: claims, user, scopes
- कब: `/api/userinfo` द्वारा claims एकत्रित करने के बाद
- ट्रिगर बिंदु:
  - `controllers/ApiController.php` (filter)
