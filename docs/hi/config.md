<h1>कॉन्फ़िगरेशन का अवलोकन</h1>

कॉन्फ़िगरेशन तीन परतों में है, सर्वोच्च प्राथमिकता से निम्न की ओर:

```
.env  →  config/installed.php  →  config/*.php में लिखे लिटरल मान
```

`config/app.php` जैसी फ़ाइलें पहले `.env` पढ़ती हैं, फिर `installed.php`, और दोनों न होने पर ही फ़ाइल में लिखे डिफ़ॉल्ट मान इस्तेमाल करती हैं। एडमिन पैनल के «सेटिंग्स» पेज में जो बदलते हैं वह डेटाबेस की `site_settings` टेबल में जाता है, और उसकी प्राथमिकता ऊपर की तीन परतों से **अधिक** है (यह रनटाइम ओवरराइड है)।

## तीनों जगहें क्या-क्या संभालती हैं

| जगह | कौन बदलता है | git में जाता है या नहीं |
| --- | --- | --- |
| `.env` | ऑपरेशन टीम, हाथ से | नहीं (`.gitignore` रोकता है) |
| `config/installed.php` | इंस्टॉलर बनाता है, बाद में हाथ से बदलते हैं | नहीं (डिप्लॉयमेंट पर बाहर रखा जाता है) |
| `config/*.php` | डेवलपर / साइट मालिक डिफ़ॉल्ट मान बदलते हैं | हाँ |
| `config/autoupdate.php` | साइट मालिक अपडेट स्रोत / बैकअप / शेड्यूल कॉन्फ़िगर करते हैं | टेम्प्लेट हाँ; साइट द्वारा बदली गई संस्करण अपग्रेड पर रखी जाती है |
| `config/passwords.php` | पासवर्ड हैश एल्गोरिदम / पैरामीटर / अपग्रेड नीति | टेम्प्लेट हाँ; साइट द्वारा बदली गई संस्करण अपग्रेड पर रखी जाती है |
| एडमिन पैनल का «सेटिंग्स» | साइट मालिक | डेटाबेस में |

**अपग्रेड के समय `config/installed.php` और `.env` को बाहर रखें**, वरना यह फिर से इंस्टॉल करने जैसा है; जिन साइटों ने `config/autoupdate.php` बदला है उन्हें भी इसे बाहर रखना चाहिए (ऑटो-अपडेट खुद इसे ओवरराइट नहीं करता)।

वैकल्पिक कॉन्फ़िगरेशन फ़ाइलें (`genders.php`, `countries.php`, `consent-age*.php`, `email-policy.php`, `identity-providers.php`, `plugins.php`, `skins.php`, `brand.php`, `autoupdate.php`, `passwords.php`, `assets.php`) **न होने पर बिल्ट-इन डिफ़ॉल्ट मान इस्तेमाल होते हैं**, कोई त्रुटि नहीं; `config/app.php` (डेटाबेस कनेक्शन सहित) और `installed.php` फिर भी अनिवार्य हैं।

## साइट-स्थानीय संशोधन: `config/NomenModification.php`

जब छोटे बदलाव के लिए प्लगइन नहीं लिखना चाहते, तो कोड इस फ़ाइल में डालें। यह प्लगइन लोड होने के बाद चलती है और सीधे `Nomen\Src\Hooks::add()` और `Nomen\Src\Nav::add()` इस्तेमाल कर सकती है — हुक और नेविगेशन बिल्कुल प्लगइन जैसे काम करते हैं। अपग्रेड इसे ओवरराइट नहीं करते (अन्य `config/*.php` की तरह साइट का संस्करण रखा जाता है)।

```php
use Nomen\Src\Hooks;

Hooks::add('oauth.scopes', static function (array $scopes): array {
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
});
```

नेविगेशन आइटम कोर नेविगेशन से पहले रजिस्टर होते हैं; कोर आइटम के समान नाम वाले कोर ले लेता है। कोर नेविगेशन आइटम का टेक्स्ट / दृश्यता बदलने के लिए `nav.items` हुक इस्तेमाल करें। यह फ़ाइल रिक्वेस्ट की शुरुआत में चलती है; इसमें आउटपुट, भारी काम या लॉगिन स्थिति पर निर्भर लॉजिक न डालें।

## अपलोड संसाधनों के लिए बाहरी डोमेन

अवतार, ऐप और साइन-इन आइकन तथा खाता पुनर्प्राप्ति अटैचमेंट डिफ़ॉल्ट रूप से इस साइट के `/assets/...` का उपयोग करते हैं। यदि ब्राउज़र इन फ़ाइलों को किसी अन्य डोमेन से लोड करें, तो इसे `config/assets.php` में कॉन्फ़िगर करें:

```php
return [
    'base_url' => 'https://static.example.com',
    'types' => [
        // 'avatars' => 'https://avatars.example.com/u',
    ],
];
```

`base_url` केवल डोमेन बदलता है और `/assets/<type>/...` पथ बनाए रखता है; `types` किसी एक प्रकार के लिए पूरा प्रीफ़िक्स बदल देता है (अन्यथा `base_url` उपयोग होता है)। Nomen केवल आउटपुट लिंक बदलता है; **फ़ाइलें अभी भी इसी साइट पर रहती हैं**: आपको `public/assets/` के अंतर्गत संबंधित फ़ोल्डरों को स्वयं उस डोमेन पर मिरर, रिवर्स-प्रॉक्सी या सिंक करना होगा, नई अपलोड की गई फ़ाइलों सहित, वरना 404 आएगा। बाहरी डोमेन के लिए HTTPS अनुशंसित है: डिफ़ॉल्ट CSP `img-src` केवल `https:` की अनुमति देता है; enforce पर जाने के बाद http डोमेन ब्राउज़र द्वारा अवरुद्ध हो जाएगा। जो अवतार पहले से `http(s)://` लिंक हैं वे जैसे हैं वैसे रहते हैं और बाहरी डोमेन का उपयोग नहीं करते। प्लगइन `asset.*` हुक से URL बदल सकते हैं; हुक संदर्भ देखें।

## .env

```env
APP_URL=https://id.example.com
APP_PEPPER=<64 रैंडम अक्षर>
APP_DEBUG=0
APP_LANGUAGE=zh-hans

DB_DRIVER=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=nomen
DB_USER=nomen
DB_PASS=<पासवर्ड>
# SQLite के लिए यह लाइन इस्तेमाल करें, driver को sqlite लिखें
# DB_PATH=database/nomen.sqlite

REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_DB=0
REDIS_PASSWORD=

BRAND_NAME=Example
BRAND_LOGO=/assets/brand/icon.svg
BRAND_COPYRIGHT=© 2026 Example
BRAND_PRIVACY_URL=https://example.com/privacy
BRAND_SUPPORT_NAME=Support
BRAND_SUPPORT_EMAIL=support@example.com

SMTP_HOST=smtp.example.com
SMTP_PORT=587
SMTP_USERNAME=noreply@example.com
SMTP_PASSWORD=<पासवर्ड>
SMTP_FROM_EMAIL=noreply@example.com
SMTP_FROM_NAME=Example
SMTP_ENCRYPTION=tls

DEFAULT_SKIN=nomen-2026
FEATURE_GUARDIANS=0
FEATURE_COUNTRY=0
```

**`.env` का CRLF होना भी ठीक है** (पार्स करते समय trim होता है), लेकिन मानों में क्वोट के बाहर स्पेस न रखें।

## installed.php

इंस्टॉलर जो लिखता है, लगभग:

```php
<?php
return [
    'db'    => ['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 3306,
                'name' => 'nomen', 'user' => 'nomen', 'pass' => '...'],
    'redis' => ['host' => '127.0.0.1', 'port' => 6379, 'db' => 0, 'password' => ''],
    'app'   => [
        'name'             => 'Example',
        'base_url'         => 'https://id.example.com',
        'language_default' => 'zh-hans',
        'language_allow_switch' => true,
        'pretty_urls'      => true,
        'logo'             => '/assets/brand/icon.svg',
        'copyright'        => '© 2026 Example',
        'features'         => ['guardians' => false, 'country' => false],
    ],
    'pepper' => '<64 रैंडम अक्षर>',
    'secret' => '<रैंडम>',
    'smtp'   => ['host' => '', 'port' => 587, 'username' => '', 'password' => '',
                 'from_email' => '', 'from_name' => '', 'encryption' => 'tls'],
];
```

कुछ आसानी से नज़रअंदाज़ होने वाली कुंजियाँ:

| कुंजी | विवरण |
| --- | --- |
| `app.base_url` | canonical, OAuth `redirect_uri` और मेल लिंक सब इसे इस्तेमाल करते हैं — **डोमेन बदलने पर इसे यहाँ बदलना ज़रूरी है** |
| `app.pretty_urls` | `false` पर `index.php?page=` इस्तेमाल होता है; प्रिटी URL कॉन्फ़िगर न होने पर इसे सेट करें |
| `app.features` | `guardians` / `country` दो वैकल्पिक फ़ीचर, डिफ़ॉल्ट रूप से बंद |
| `pepper` | पासवर्ड हैशिंग में भाग लेता है; **यूज़र आने के बाद इसे कभी न बदलें** |
| `redis.db` | एक ही Redis पर कई प्रोग्राम चलने पर हर साइट को अपना db दें |

## config/\*.php

हर फ़ाइल की हर कुंजी का विस्तृत विवरण [कॉन्फ़िगरेशन संदर्भ](config/index.nomen) में अपने पेजों पर है। यहाँ सिर्फ़ कैसे बदलें:

```php
// config/brand.php: डिफ़ॉल्ट मान बदलना
'name' => \Nomen\Src\Env::get('BRAND_NAME') ?: ($app['name'] ?? 'Nomen'),
```

यहाँ लिटरल बदलना सिर्फ़ «पहली दो परतें न होने» वाली स्थिति को प्रभावित करता है। एडमिन पैनल में पहले से सेट मान पीछे से ओवरराइट नहीं होते।

## एडमिन सेटिंग्स

एडमिन पैनल ← «सेटिंग्स» पेज, `site_settings` में लिखा जाता है:

| कुंजी | विवरण |
| --- | --- |
| `security.login_2fa` | पूरी साइट की दो-चरणीय सत्यापन नीति |
| `cache.backend` | कैश बैकएंड |
| `api.nomen_api` | साइट API का मुख्य स्विच |
| `homepage.*` | होमपेज मोड, शीर्षक, बटन, लिंक |
| `login.method_*` | पाँच लॉगिन तरीकों के स्विच |
| `security.2fa_method_*` | दो-चरणीय सत्यापन तरीकों के स्विच (`oauth_<slug>` तृतीय-पक्ष प्रदाताओं से मेल खाता है) |

एडमिन के बदलाव **तुरंत प्रभावी** होते हैं (अगला रिक्वेस्ट डेटाबेस पढ़ता है); PHP रीलोड करने की ज़रूरत नहीं।

## बदलाव कब प्रभावी होते हैं

| क्या बदला | कैसे प्रभावी होता है |
| --- | --- |
| `.env` / `config/*.php` | अगला रिक्वेस्ट। opcache चालू और टाइमस्टैम्प जाँच बंद होने पर PHP-FPM रीलोड करें |
| एडमिन सेटिंग्स | अगला रिक्वेस्ट |
| फ्रंटएंड `frontend/` | फिर से बिल्ड करें (`npm run build`); रिलीज़ पैकेज से डिप्लॉय होने पर कुछ नहीं करना |
| स्किन / प्लगइन | अगला रिक्वेस्ट |
| nginx | पहले `nginx -t`, फिर `reload` |

## कॉन्फ़िगरेशन प्रभावी होने की जाँच

```bash
# इस साइट पर वास्तव में चल रहा संस्करण
curl -s https://your-site.example/api/version

# आधिकारिक रिलीज़ स्रोत (official प्लगइन; सिर्फ़ आधिकारिक साइट पर है)
curl -s https://nomenid.org/official-api/releases/latest

# संस्करण पेज साइट का नाम, स्किन और भाषा दिखाता है
curl -s https://your-site.example/special/version | grep -o '<title>[^<]*'
```

गलत कॉन्फ़िगरेशन से साइट शुरू न होने पर `APP_DEBUG=1` अस्थायी रूप से चालू करें (**जाँच पूरी होते ही बंद कर दें**), तो पता चल जाएगा कि कौन सी फ़ाइल और कौन सी लाइन।

## गड्ढे

- **`config/app.php` बदला पर असर नहीं हुआ**: `.env` या `installed.php` में समान नाम की कुंजी है (प्राथमिकता अधिक)।
- **डोमेन सिर्फ़ nginx में बदला**: `base_url` नहीं बदला, इसलिए लॉगिन कॉलबैक और मेल लिंक सब पुराने डोमेन पर हैं।
- **`config('app.pepper')` से मान नहीं मिलता**: कॉन्फ़िगरेशन फ़ाइलें पूरी `require` होती हैं; कुंजी `$config['pepper']` से पढ़ें।
- **`installed.php` अपग्रेड पैकेज से ओवरराइट हो गया**: यह फिर से इंस्टॉल जैसा है — डेटाबेस कनेक्ट नहीं होता और `pepper` बदल गया।

## चेकलिस्ट

- [ ] `.env` और `installed.php` दोनों बैकअप में हैं
- [ ] `base_url` वास्तविक पते से मेल खाता है (https सहित)
- [ ] `APP_PEPPER` सुरक्षित जगह पर रखा है
- [ ] प्रोडक्शन में `APP_DEBUG` बंद है
- [ ] कॉन्फ़िग बदलने के बाद `/api/version` से जाँच की गई
