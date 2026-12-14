# config/identity-providers.php

> यह पृष्ठ `code-scripts/docgen.php` द्वारा बनाया जाता है; कोड बदलने के बाद इसे दोबारा बनाएँ — हाथ से किए गए बदलाव अधिलेखित हो जाएँगे।
>
> स्रोत: `config/identity-providers.php`

तृतीय-पक्ष लॉगिन के लिए प्रीसेट। एडमिन पैनल के «साइन-इन तरीके» अनुभाग में हर फ़ील्ड को ओवरराइड किया जा सकता है; यह तालिका केवल नया प्रोवाइडर बनाते समय उपयोग किए जाने वाले प्रारंभिक मान रखती है। फ़ील्ड नाम प्रत्येक प्रोवाइडर के userinfo द्वारा लौटाए गए JSON कुंजियों के अनुरूप हैं।

कुल 56 प्रविष्टियाँ।

## github

| कुंजी | पर्यावरण चर | डिफ़ॉल्ट मान | विवरण |
|---|---|---|---|
| `github.logo` | — | /assets/providers/github.svg | बटन पर आइकन का पता; खाली छोड़ने पर पहला अक्षर उपयोग होता है |
| `github.name` | — | GitHub | प्रदर्शित नाम |
| `github.type` | — | oauth2 | प्रोटोकॉल प्रकार; वर्तमान में केवल `oauth2` |
| `github.authorize_url` | — | https://github.com/login/oauth/authorize | प्राधिकरण पृष्ठ का पता; जहाँ ब्राउज़र भेजा जाता है |
| `github.token_url` | — | https://github.com/login/oauth/access_token | टोकन बदलने का पता |
| `github.userinfo_url` | — | https://api.github.com/user | उपयोगकर्ता डेटा लाने का पता |
| `github.emails_url` | — | https://api.github.com/user/emails | ईमेल सूची लाने का पता; खाली छोड़ने पर पूछा नहीं जाता |
| `github.scopes` | — | read:user user:email | अनुरोधित scopes, रिक्त स्थान से अलग किए गए |
| `github.subject_field` | — | id | उपयोगकर्ता डेटा में वह फ़ील्ड जो अद्वितीय ID के रूप में उपयोग होती है |
| `github.email_field` | — | email | ईमेल फ़ील्ड |
| `github.name_field` | — | name | प्रदर्शित नाम फ़ील्ड |
| `github.avatar_field` | — | avatar_url | अवतार फ़ील्ड |
| `github.email_verified_field` | — | '' | «ईमेल सत्यापित है या नहीं» वाला फ़ील्ड; खाली छोड़ने पर प्रोवाइडर द्वारा लौटाया गया ईमेल भरोसेमंद माना जाता है |
| `github.token_auth` | — | post | टोकन बदलते समय साख कहाँ रखें: `post` फ़ॉर्म में, `basic` Authorization हेडर में |

## google

| कुंजी | पर्यावरण चर | डिफ़ॉल्ट मान | विवरण |
|---|---|---|---|
| `google.logo` | — | /assets/providers/google.svg | बटन पर आइकन का पता; खाली छोड़ने पर पहला अक्षर उपयोग होता है |
| `google.name` | — | Google | प्रदर्शित नाम |
| `google.type` | — | oidc | प्रोटोकॉल प्रकार; वर्तमान में केवल `oauth2` |
| `google.authorize_url` | — | https://accounts.google.com/o/oauth2/v2/auth | प्राधिकरण पृष्ठ का पता; जहाँ ब्राउज़र भेजा जाता है |
| `google.token_url` | — | https://oauth2.googleapis.com/token | टोकन बदलने का पता |
| `google.userinfo_url` | — | https://openidconnect.googleapis.com/v1/userinfo | उपयोगकर्ता डेटा लाने का पता |
| `google.emails_url` | — | '' | ईमेल सूची लाने का पता; खाली छोड़ने पर पूछा नहीं जाता |
| `google.scopes` | — | openid profile email | अनुरोधित scopes, रिक्त स्थान से अलग किए गए |
| `google.subject_field` | — | sub | उपयोगकर्ता डेटा में वह फ़ील्ड जो अद्वितीय ID के रूप में उपयोग होती है |
| `google.email_field` | — | email | ईमेल फ़ील्ड |
| `google.name_field` | — | name | प्रदर्शित नाम फ़ील्ड |
| `google.avatar_field` | — | picture | अवतार फ़ील्ड |
| `google.email_verified_field` | — | email_verified | «ईमेल सत्यापित है या नहीं» वाला फ़ील्ड; खाली छोड़ने पर प्रोवाइडर द्वारा लौटाया गया ईमेल भरोसेमंद माना जाता है |
| `google.token_auth` | — | post | टोकन बदलते समय साख कहाँ रखें: `post` फ़ॉर्म में, `basic` Authorization हेडर में |

## microsoft

| कुंजी | पर्यावरण चर | डिफ़ॉल्ट मान | विवरण |
|---|---|---|---|
| `microsoft.logo` | — | /assets/providers/microsoft.svg | बटन पर आइकन का पता; खाली छोड़ने पर पहला अक्षर उपयोग होता है |
| `microsoft.name` | — | Microsoft | प्रदर्शित नाम |
| `microsoft.type` | — | oidc | प्रोटोकॉल प्रकार; वर्तमान में केवल `oauth2` |
| `microsoft.authorize_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/authorize | प्राधिकरण पृष्ठ का पता; जहाँ ब्राउज़र भेजा जाता है |
| `microsoft.token_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/token | टोकन बदलने का पता |
| `microsoft.userinfo_url` | — | https://graph.microsoft.com/oidc/userinfo | उपयोगकर्ता डेटा लाने का पता |
| `microsoft.emails_url` | — | '' | ईमेल सूची लाने का पता; खाली छोड़ने पर पूछा नहीं जाता |
| `microsoft.scopes` | — | openid profile email | अनुरोधित scopes, रिक्त स्थान से अलग किए गए |
| `microsoft.subject_field` | — | sub | उपयोगकर्ता डेटा में वह फ़ील्ड जो अद्वितीय ID के रूप में उपयोग होती है |
| `microsoft.email_field` | — | email | ईमेल फ़ील्ड |
| `microsoft.name_field` | — | name | प्रदर्शित नाम फ़ील्ड |
| `microsoft.avatar_field` | — | picture | अवतार फ़ील्ड |
| `microsoft.email_verified_field` | — | '' | «ईमेल सत्यापित है या नहीं» वाला फ़ील्ड; खाली छोड़ने पर प्रोवाइडर द्वारा लौटाया गया ईमेल भरोसेमंद माना जाता है |
| `microsoft.token_auth` | — | post | टोकन बदलते समय साख कहाँ रखें: `post` फ़ॉर्म में, `basic` Authorization हेडर में |

## caellabid

| कुंजी | पर्यावरण चर | डिफ़ॉल्ट मान | विवरण |
|---|---|---|---|
| `caellabid.logo` | — | /assets/providers/caellabid.svg | बटन पर आइकन का पता; खाली छोड़ने पर पहला अक्षर उपयोग होता है |
| `caellabid.name` | — | CaelLabID | प्रदर्शित नाम |
| `caellabid.type` | — | oidc | प्रोटोकॉल प्रकार; वर्तमान में केवल `oauth2` |
| `caellabid.authorize_url` | — | https://id.caellab.com/oauth/authorize | प्राधिकरण पृष्ठ का पता; जहाँ ब्राउज़र भेजा जाता है |
| `caellabid.token_url` | — | https://id.caellab.com/oauth/token | टोकन बदलने का पता |
| `caellabid.userinfo_url` | — | https://id.caellab.com/api/userinfo | उपयोगकर्ता डेटा लाने का पता |
| `caellabid.emails_url` | — | '' | ईमेल सूची लाने का पता; खाली छोड़ने पर पूछा नहीं जाता |
| `caellabid.scopes` | — | openid profile | अनुरोधित scopes, रिक्त स्थान से अलग किए गए |
| `caellabid.subject_field` | — | sub | उपयोगकर्ता डेटा में वह फ़ील्ड जो अद्वितीय ID के रूप में उपयोग होती है |
| `caellabid.email_field` | — | email | ईमेल फ़ील्ड |
| `caellabid.name_field` | — | display_name | प्रदर्शित नाम फ़ील्ड |
| `caellabid.avatar_field` | — | avatar | अवतार फ़ील्ड |
| `caellabid.email_verified_field` | — | '' | «ईमेल सत्यापित है या नहीं» वाला फ़ील्ड; खाली छोड़ने पर प्रोवाइडर द्वारा लौटाया गया ईमेल भरोसेमंद माना जाता है |
| `caellabid.token_auth` | — | post | टोकन बदलते समय साख कहाँ रखें: `post` फ़ॉर्म में, `basic` Authorization हेडर में |
