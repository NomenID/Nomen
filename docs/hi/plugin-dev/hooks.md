<h1>हुक</h1>

हुक कोर द्वारा सक्रिय रूप से खोले गए प्रवेश बिंदु हैं, दो तरह के: `run` का मतलब «कुछ हुआ, सूचित कर दो», `filter` का मतलब «इस मान को आप अभी भी बदल सकते हैं»।

**पासवर्ड सत्यापन, दो-चरणीय सत्यापन, पुनर्प्राप्ति समीक्षा — इनका «पास होना या न होना» अभी भी कोर ही तय करता है**; प्लगइन उपयोगकर्ता को बिना सत्यापन पास नहीं करा सकता। जब IP, डिवाइस और जोखिम स्कोर के आधार पर तय करना हो कि «इस लॉगिन को पहले रोकना है या नहीं», तो `auth.login.pre` / `auth.register.pre` उपयोग करें: वे केवल अनुमति दे सकते हैं, अस्वीकार कर सकते हैं या एक अतिरिक्त मानव सत्यापन माँग सकते हैं; पासवर्ड नहीं मिलता, और दूसरे कारक को बायपास नहीं किया जा सकता।

## दो अर्थ

|  | कॉलबैक को क्या मिलता है | कॉलबैक क्या लौटाता है | किस पर असर पड़ता है |
| --- | --- | --- | --- |
| `run` | इवेंट पैरामीटर | `null` / `true` जारी रखता है, `false` रोकता है | केवल आगे के कॉलबैक पर असर |
| `filter` | वर्तमान मान + संदर्भ पैरामीटर | `null` पर नहीं बदलता, बाकी मान बदल देता है | कोर को मिलने वाला परिणाम |

`run` का कॉलबैक **केवल `null`, `true` या `false` लौटा सकता है**। ऐरे, स्ट्रिंग जैसे अन्य मान लौटाने पर `UnexpectedValueException` फेंकी जाती है और पूरा अनुरोध 500 हो जाता है — यह सबसे आसानी से फँसने वाला जाल है, `return $this->log(...)` जैसा लिखना ग़लत है।

`run` के इवेंट डिफ़ॉल्ट रूप से रोके जा सकते हैं (पहला `false` लौटाने वाला कॉलबैक बाकी सभी कॉलबैक रोक देता है)। `abortable: false` घोषित इवेंट में `false` लौटाने पर सीधे `RuntimeException` फेंकी जाती है।

## मैनिफ़ेस्ट में पंजीकृत करना

तीन तरह की लिखावट, प्राथमिकता डिफ़ॉल्ट 10; संख्या जितनी छोटी, उतना पहले चलता है:

```json
"hooks": {
    "auth.notice": ["Nomen\\Plugin\\Example\\Hooks", "notice"],

    "user.registered": [
        ["Nomen\\Plugin\\Example\\Hooks", "sendWelcome"],
        ["Nomen\\Plugin\\Example\\Hooks", "syncProfile"]
    ],

    "userinfo.claims": [
        {"handler": ["Nomen\\Plugin\\Example\\Hooks", "addClaims"], "priority": 5}
    ]
}
```

कोड में भी लिख सकते हैं (`boot` के अंदर):

```php
use Nomen\Src\Hooks;

Hooks::add('user.login.succeeded', [Hooks::class, 'onLogin'], 10);
```

जो मैनिफ़ेस्ट में लिखा जा सकता है, उसके लिए कोड मत लिखिए: कोड में पंजीकरण ढूँढना ज़्यादा मुश्किल है, समस्या देखते समय दो जगह देखनी पड़ती है।

## दूसरों के कॉलबैक हटाना और बदलना

प्लगइन को एक-दूसरे का कोड बदलने की ज़रूरत नहीं; जो बाद में लोड होता है, वह दूसरे के लगाए हुए को हटा सकता है:

```php
use Nomen\Src\Hooks;

// 按回调摘，不管当时用的什么优先级
Hooks::remove('auth.notice', [SiteNotice::class, 'notice']);

// 只摘某个优先级上的
Hooks::remove('nav.items', [Plugin::class, 'items'], Hooks::LATE);

// 整个事件清空
Hooks::removeAll('homepage.sections');
```

`remove()` लौटाता है कि वाकई हटाया गया या नहीं। एलियास (`Hooks::alias()`) से पंजीकृत पुराने नाम भी साथ गिने जाते हैं, दोनों जगह हटाने की ज़रूरत नहीं।

कोर का व्यवहार बदलने का तरीका: `Hooks::EARLY` पर अपना इम्प्लीमेंटेशन लगाएँ, फिर कोर वाले कॉलबैक को `remove()` करें। कोर कॉलबैक का स्रोत `core` चिह्नित होता है; `php bin/nomen hooks` से देख सकते हैं कि हर इवेंट पर कौन-कौन लगा है।

प्राथमिकता स्थिरांक: `Hooks::EARLY` (5), `Hooks::DEFAULT_PRIORITY` (10), `Hooks::LATE` (20)। सीधे संख्या भी लिखी जा सकती है।

## कॉलबैक में संदर्भ जाँचना

```php
Hooks::add('pages.rendered', static function (string $html): string {
    if (Hooks::doing('pages.rendered')) {
        // 自己触发的，别再嵌套一遍
    }

    // 这个事件在这次请求里第几次跑；做「只处理第一次」很方便
    if (Hooks::did('pages.rendered') > 1) {
        return $html;
    }

    return $html . '<footer>...</footer>';
});
```

- `Hooks::did($event)`: इस अनुरोध में ट्रिगर होने की संख्या, रोकी गई बार भी शामिल।
- `Hooks::doing($event)`: क्या इस इवेंट के कॉलबैक स्टैक में अभी चल रहा है (नेस्टेड ट्रिगरिंग में काम आता है)।
- `Hooks::current()`: अभी चल रहे इवेंट का नाम; कॉलबैक के बाहर `null` लौटाता है।

## all: सभी इवेंट देखने वाला एक हुक

समस्या निवारण, ट्रैकिंग या आँकड़े जुटाने के समय हर इवेंट पर अलग-अलग लगाने की ज़रूरत नहीं:

```php
Hooks::add('all', static function (string $event, array $args): void {
    error_log('[hook] ' . $event);
}, 1);
```

यह हर इवेंट ट्रिगर होने से पहले बुलाया जाता है, इवेंट नाम और पैरामीटर ऐरे मिलते हैं। **रिटर्न वैल्यू हमेशा अनदेखी की जाती है**, और रोका भी नहीं जा सकता — मान बदलना है तो विशिष्ट इवेंट पर ही लगाएँ। `all` खुद `all` को दोबारा ट्रिगर नहीं करता, कोई रिकर्सन नहीं होता।

## filter लिखने का तरीका

पहला पैरामीटर वर्तमान मान है, उसके बाद के पैरामीटर संदर्भ हैं:

```php
final class Hooks
{
    /** @param array<string,mixed> $claims */
    public static function addClaims(array $claims, array $user, array $scopes): array
    {
        if (in_array('profile', $scopes, true)) {
            $claims['team'] = 'docs';
        }

        return $claims;
    }
}
```

`null` लौटाने का मतलब है नहीं बदलना। «पहले दूसरे बदलें, मैं आखिर में निपटाऊँ» चाहते हैं तो `priority` बड़ी रखें।

**`filter` का रिटर्न मान ज्यों-का-त्यों इस्तेमाल होता है**, इसलिए `meta.tags`, `layout.head` जैसे हुक में स्ट्रिंग डालते समय उसके अंदर के उपयोगकर्ता इनपुट को खुद एस्केप करना ज़रूरी है: `htmlspecialchars()`।

## कुछ अक्सर इस्तेमाल होने वाले

### `auth.notice` / `homepage.sections`: पेज में चीज़ें डालना

```php
public static function notice(string $html): string
{
    if ($html !== '') {
        return $html;                       // 别人已经写了，不覆盖
    }

    return '<p class="notice">' . htmlspecialchars(t('Scheduled maintenance on Sunday.')) . '</p>';
}
```

`auth.notice` लॉगिन पेज और रजिस्ट्रेशन पेज के हेडर के नीचे दिखता है, PHP और Vue दोनों रेंडरिंग में काम करता है — «एक सूचना लगाने» की सबसे आसान जगह है। `homepage.sections` एक ऐरे है; HTML टुकड़ों का ऐरे लौटाएँ, जो डिफ़ॉल्ट होमपेज की बॉडी में जुड़ जाता है।

### `nav.items`: नेविगेशन में लिंक जोड़ना

```php
/** @param array<int,array<string,string>> $items */
public static function nav(array $items, ?int $userId): array
{
    if ($userId === null) {
        return $items;
    }

    $items[] = [
        'key'   => 'bookmarks',
        'href'  => '/bookmarks',
        'label' => t('Bookmarks'),
        'icon'  => 'file',
    ];

    return $items;
}
```

PHP लेआउट और Vue शेल दोनों इसी परिणाम का उपयोग करते हैं; एक बार जोड़ने पर दोनों जगह दिखता है। `href` साइट के भीतर का पता या पूरा एब्सोल्यूट पता होना चाहिए।

### `user.registered` / `user.login.succeeded`: अपना खुद का रिकॉर्ड रखना

```php
public static function registered(int $userId, string $username, ?string $email): void
{
    error_log("[example] 新用户 {$userId}");
}
```

`run` का कॉलबैक **कोई रिटर्न वैल्यू नहीं देता** यानी `null` लौटाता है; `return true;` के अलावा कोई एक्सप्रेशन न लिखें।

### `meta.tags`: meta टैग जोड़ना

```php
/** @param array<string,string> $tags */
public static function tags(array $tags, string $layout): array
{
    $tags['og:image'] = 'https://example.com/card.png';
    $tags['robots'] = 'index,follow';

    return $tags;
}
```

`og:` से शुरू होने वाले `property` के रूप में आउटपुट होते हैं, बाकी `name` के रूप में। मान एक बार एस्केप होते हैं।

### `oauth.authorize.quick`: कन्फर्मेशन पेज स्किप करना

यह उत्पाद-नीति हुक है; इसे मिलने वाला पहला पैरामीटर `null` है:

```php
public static function quick(?string $decision, int $userId, array $client, array $scopes): ?string
{
    if ((int)$client['developer_id'] !== 1) {
        return null;                       // 不是第一方应用，走普通确认流程
    }

    return 'example-quick-login';          // 非空 = 免确认，回调地址会带 spicallogin=<这个值>
}
```

लौटाया गया स्ट्रिंग `spicallogin` पैरामीटर के रूप में इंटीग्रेटर को भेजा जाता है, इसलिए उसमें उपयोगकर्ता की जानकारी न डालें। तय करने का तर्क खुद साफ़-साफ़ लिखना होगा; डिफ़ॉल्ट रूप से `null` लौटाना सबसे सुरक्षित है।

जिन ऐप्स को पहले ही अधिकृत किया जा चुका है उन्हें सीधे रीडायरेक्ट किया जाता है (उपयोगकर्ता पहले सहमति दे चुका है); जिन्हें अधिकृत नहीं किया गया उनके लिए पहले एक मध्यवर्ती पृष्ठ (चेकमार्क एनिमेशन) दिखता है, फिर अपने आप सबमिट होता है। मध्यवर्ती पृष्ठ `spicallogin` नहीं भेजता, ताकि इंटीग्रेटर दोबारा एक प्रॉम्प्ट न दिखाए।

### `oauth.authorize.quick.settings`: मध्यवर्ती पृष्ठ का सेटिंग्स प्रवेश बिंदु

मध्यवर्ती पृष्ठ पर एक पंक्ति है — «सेटिंग्स में कभी भी त्वरित लॉगिन बंद किया जा सकता है»; यह हुक तय करता है कि लिंक कहाँ जाए:

```php
public static function quickSettings(mixed $url, int $userId, array $client): string
{
    return '/special/quick-login';         // 只接受站内路径；空串 = 不显示链接
}
```

यह केवल तब ट्रिगर होता है जब `oauth.authorize.quick` ने त्वरित लॉगिन मंज़ूर किया हो और मध्यवर्ती पृष्ठ रेंडर होना हो। कोर में किसी प्लगइन के सेटिंग्स पेज का पता हार्डकोड नहीं किया गया है।

### `oauth.scopes`: प्लगइन अपना scope जोड़ता है

पूरी «scope =\> प्राधिकरण पृष्ठ विवरण» तालिका लौटाएँ। कोर में पहले से `openid` / `profile` / `email` / `gender` / `birthdate` / `bot.keys` हैं; प्लगइन अपनी एंट्री जोड़ दे, बस। प्राधिकरण पृष्ठ, ऐप पंजीकरण और OIDC डिस्कवरी डॉक्यूमेंट सब इसे पढ़ते हैं:

```php
/** @param array<string,string> $scopes */
public static function scopes(array $scopes): array
{
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
}
```

scope केवल «मिल सकता है या नहीं» तय करता है; डेटा `userinfo.claims` (`/api/userinfo`) या `oidc.claims` (id\_token) में खुद जोड़ना होता है। ऐप की ओर से भी पंजीकरण के समय यह scope टिक करना ज़रूरी है, नहीं तो प्राधिकरण अनुरोध में वह गिरा दिया जाता है।

## लॉगिन / रजिस्ट्रेशन जोखिम नियंत्रण: `auth.login.pre` / `auth.register.pre`

ये दोनों «रोक लेने वाले» हुक हैं; एक ऐरे लौटाते हैं:

| कुंजी | विवरण |
| --- | --- |
| `decision` | `allow` (अनुमति), `block` (अस्वीकार), `challenge` (मानव सत्यापन माँगना), `degraded` (निर्भर सेवा उपलब्ध नहीं) |
| `message` | उपयोगकर्ता को दिखाया जाने वाला तैयार टेक्स्ट; खाली छोड़ने पर कोर बिल्ट-इन फ़ॉलबैक टेक्स्ट इस्तेमाल करता है |
| `payload` | केवल AJAX विफलता प्रतिक्रिया में जोड़ा जाता है, फ्रंटएंड खुद संभालता है (जैसे प्रूफ़ ऑफ़ वर्क ट्रिगर करना) |

```php
public static function screenLogin(array $screen, array $context): array
{
    if ($context['method'] !== 'password') {
        return $screen;                    // 只管密码登录，其它入口放行
    }

    if (risk_ok($context['ip'])) {
        return $screen;                    // decision 仍是 allow
    }

    return [
        'decision' => 'block',
        'message'  => '登录尝试被拒绝，请稍后再试',
        'payload'  => ['reason' => 'risk'],
    ];
}
```

`auth.login.pre` पासवर्ड, ईमेल कोड और थर्ड-पार्टी लॉगिन को कवर करता है; `auth.register.pre` कोर के रजिस्ट्रेशन पेज और थर्ड-पार्टी से पहली बार खाता बनाने को कवर करता है। `context` में मिलते हैं `identifier`, `accounts` (केवल `id` / `username` / `email`), `ip`, `user_agent`; **पासवर्ड नहीं होता**। `challenge` लौटाने पर इस क्लाइंट की अगली कोशिश में इमेज कैप्चा माँगा जाएगा।

जोखिम नियंत्रण सेवा खुद उपलब्ध न हो तो साफ़-साफ़ एक नीति चुनें: `allow` (अनुमति) या `degraded` (अस्वीकार और सेवा अनुपलब्धता का संदेश) लौटाएँ। एक्सेप्शन को हुक के बाहर न निकलने दें — वह सबके लॉगिन को 500 बना देगा।

विफल प्रयासों की संख्या रिकॉर्ड करनी हो या जोखिम नियंत्रण परिणाम रिपोर्ट करना हो, `auth.login.failed` (`message, userId, context`) उपयोग करें। लॉगिन सफल होने पर `user.login.succeeded`, रजिस्ट्रेशन सफल होने पर `user.registered`।

`auth.page` (`page, context`) लॉगिन / रजिस्ट्रेशन / अस्थायी कुंजी पेज के रेंडर होने से पहले ट्रिगर होता है; डिवाइस cookie सेट करने, चैलेंज स्थिति पहले से तैयार रखने के लिए उपयुक्त है। यह केवल इन पेजों के सचमुच रेंडर होने पर चलता है, हर अनुरोध पर नहीं।

## पासवर्ड / पुनर्प्राप्ति प्रक्रिया का इंटरसेप्शन: `user.password.change.pre` / `recovery.submit.pre` / `recovery.review.pre`

ये तीनों हुक लॉगिन जोखिम नियंत्रण जैसी ही फ़ैसला संरचना इस्तेमाल करते हैं, लेकिन **`challenge` नहीं होता** — पासवर्ड और पुनर्प्राप्ति प्रक्रिया में मानव सत्यापन का प्रवेश बिंदु नहीं है। `decision` केवल `allow` (अनुमति), `block` (यह कार्रवाई रोकना), `degraded` (निर्भर सेवा उपलब्ध नहीं) हो सकता है; `message` तैयार टेक्स्ट है, `payload` केवल AJAX विफलता प्रतिक्रिया में जुड़ता है।

`user.password.change.pre` पासवर्ड का नया हैश लिखे जाने से पहले ट्रिगर होता है, चार प्रवेश बिंदुओं को कवर करता है; अंतर `context.source` से देखें: `settings` (सेटिंग्स पेज पर पासवर्ड बदलना), `recovery` (पुनर्प्राप्ति प्रक्रिया में पासवर्ड बदलना), `email_code` (ईमेल कोड से रीसेट), `admin` (एडमिन रीसेट, साथ में `admin_id` / `admin_username` भी मिलता है)। `context.new_password` **प्लेन-टेक्स्ट नया पासवर्ड** है; कमज़ोर पासवर्ड / लीक डेटाबेस से तुलना के लिए उपयुक्त; प्लगइन खुद ध्यान रखे कि इसे लॉग में न लिखे। कोर की लंबाई, कन्फर्म पासवर्ड, पुराने पासवर्ड की जाँच सब इससे पहले हो जाती है; प्लगइन «सत्यापन पास हो चुका लेकिन नीति अनुमति नहीं देती» वाले मामले रोकता है।

`recovery.submit.pre` पुनर्प्राप्ति अपील डेटाबेस में लिखे जाने और सूचना भेजे जाने से पहले ट्रिगर होता है; `context` में हैं `user_id`, `username`, `account_email`, `contact_email`, `description`, `birth_match` / `gender_match`, `attachments`, `ip`, `user_agent`। रोकने पर उपयोगकर्ता अपील पेज पर लौटता है और भरे हुए विवरण रहते हैं; कोई टिकट नहीं बनता।

`recovery.review.pre` एडमिन द्वारा पुनर्प्राप्ति लिंक स्वीकार / अस्वीकार / दोबारा भेजने से पहले ट्रिगर होता है; `context.action` है `approve` / `reject` / `resend`; साथ में मिलते हैं `request` (टिकट पंक्ति), `user` (खाता पंक्ति), `admin_id`, `admin_username`, `note`। «उच्च-जोखिम टिकट पर दो लोगों की समीक्षा अनिवार्य» जैसी साइट नीतियों के लिए उपयुक्त है।

```php
public static function screenPasswordChange(array $screen, array $context): array
{
    if ($context['source'] === 'admin') {
        return $screen;                    // 管理员重置不走普通用户的密码策略
    }

    if (!password_is_leaked($context['new_password'])) {
        return $screen;                    // decision 仍是 allow
    }

    return [
        'decision' => 'block',
        'message'  => '这个密码出现在泄露库里，换一个',
    ];
}
```

## मानव सत्यापन: `auth.human_check`

अगर साइट कोर के अंकगणितीय कैप्चा की जगह PoW, थर्ड-पार्टी चैलेंज जैसे तरीके अपनाना चाहती है, तो यह filter उपयोग करें:

```php
public static function humanCheck(array $check, array $context): array
{
    if ($context['page'] === 'register' && $context['stage'] === 'render' && pow_available()) {
        return ['required' => false, 'verified' => false]; // 不显示验证码
    }

    if ($context['stage'] === 'verify' && pow_passed()) {
        return ['required' => true, 'verified' => true];   // 已经通过，跳过验证码
    }

    return $check;
}
```

- `required`: इस बार कैप्चा चाहिए या नहीं; `false` पर पेज इनपुट बॉक्स नहीं दिखाता।
- `verified`: प्लगइन ने मानव सत्यापन पूरा कर लिया है; `true` पर कोर कैप्चा की दोबारा जाँच नहीं करता।
- `context.page` है `login` / `register`; `context.stage` है `render` (पेज रेंडर करना) / `verify` (सबमिट के समय)।
- डिफ़ॉल्ट वैल्यू कोर का मूल व्यवहार है: लॉगिन IP आवृत्ति से तय होता है, रजिस्ट्रेशन हमेशा अनिवार्य। गैर-ऐरे लौटाने या एक्सेप्शन पर डिफ़ॉल्ट मान लागू होता है।

## SEO और प्रतिक्रिया हेडर

### `meta.robots`: noindex नियंत्रित करना

निर्देशों का ऐरे लौटाएँ। एडमिन लेआउट डिफ़ॉल्ट रूप से `noindex, nofollow` है; बाकी पेज पथ के अनुसार तय कर सकते हैं:

```php
/** @param string[] $directives */
public static function robots(array $directives, string $layout, string $path): array
{
    if (str_starts_with($path, '/preview/')) {
        return ['noindex', 'nofollow'];
    }

    return $directives;
}
```

निर्देश `<meta name="robots" content="noindex, nofollow">` में जुड़ते हैं; खाली ऐरे का मतलब है यह लाइन आउटपुट नहीं करनी। `meta.tags` से भी `robots` बदला जा सकता है, लेकिन `meta.robots` ज़्यादा स्पष्ट है; पथ के आधार पर तय करते समय उसे ही प्राथमिकता दें।

### `http.headers`: CSP, HSTS जैसे प्रतिक्रिया हेडर

```php
public static function headers(array $headers, string $kind): array
{
    if ($kind === 'view') {
        $headers['Content-Security-Policy'] = "default-src 'self'";
    }

    return $headers;
}
```

`kind` है `view` / `json` / `redirect`। वैल्यू का ऐरे एक ही नाम के कई हेडर के रूप में भेजा जाता है; हेडर नाम और वैल्यू में नई पंक्तियाँ हटा दी जाती हैं।

### `response.html` / `robots.txt` / `sitemap.xml`

- `response.html` (`html, layout`): पूरे पेज का HTML आउटपुट होने से पहले; एनालिटिक्स स्क्रिप्ट इंजेक्ट करने, लिंक एक साथ बदलने के लिए उपयुक्त।
- `robots.txt` (`body`): पूरा बॉडी लौटाएँ; `Disallow` जोड़ सकते हैं।
- `sitemap.xml` (`xml`): पूरा XML लौटाएँ।

## अनुरोध जीवनचक्र

ये हुक किसी विशिष्ट कार्य से नहीं जुड़े; ये **अनुरोध के खुद** के जोड़ बिंदु देते हैं:

| हुक | प्रकार | पैरामीटर | उपयोग |
| --- | --- | --- | --- |
| `request.before` | run | `method, path` | रूट मिलान से पहले; `false` लौटाने का मतलब आपने प्रतिक्रिया भेज दी है, अब मिलान नहीं होगा |
| `route.not_found` | run | `method, path` | कोई रूट नहीं मिला, सामान्य 404 से पहले; `false` लौटाने का मतलब आपने संभाल लिया |
| `api.request` | filter | `params` | `/nomen-api` पैरामीटर मर्ज होने के बाद, जाँच से पहले; पैरामीटर बदल सकते हैं |
| `api.response` | filter | `data` | `/nomen-api` की सामान्य प्रतिक्रिया एन्कोड होने से पहले |

`request.before` रखरखाव पृष्ठ, IP इंटरसेप्शन, पूरी साइट रीडायरेक्ट के लिए उपयुक्त है; `route.not_found` कस्टम पर्मालिंक, पुराने पते के रीडायरेक्ट के लिए। दोनों में `false` लौटाते समय **प्रतिक्रिया खुद भेजनी ज़रूरी है** (`Response::redirect()` / `Response::view()` / `echo` — सब चलते हैं), नहीं तो विज़िटर को एक खाली 200 दिखेगा।

## खाता बदलाव की सूचनाएँ

`user.password.changed` (`userId, source`), `user.email.changed` (`userId, oldEmail, newEmail`), `user.profile.changed` (`userId, profile, before`), `user.avatar.changed` (`userId, oldAvatar, newAvatar`), `user.deleted` (`userId, username, email`) संबंधित कार्रवाई सफल होने के बाद ट्रिगर होते हैं। `source` है `settings` / `recovery` / `email_code`; पासवर्ड बदलने का स्रोत अलग करना हो तो इसका उपयोग करें। अवतार हुक फ़ाइल नाम देता है, `/assets/avatars/` उपसर्ग के बिना। ये हुक डेटाबेस में लिखने के बाद चलते हैं; खाता हटाने वाला हटाने से पहले।

## प्लगइन के अपने हुक

प्लगइन अपने हुक भी खोल सकता है, ताकि दूसरे प्लगइन जुड़ सकें। पहले `plugin.json` में घोषित करें:

```json
{
    "provides": {
        "bookmarks.saved": "书签保存之后",
        "bookmarks.page.rendered": {
            "description": "书签页正文渲染完之后",
            "type": "filter",
            "args": "html, userId"
        }
    }
}
```

वैल्यू के रूप में स्ट्रिंग लिखना सिर्फ़ एक विवरण है; ऑब्जेक्ट लिखने पर `type` (`run` / `filter`), `args`, `since` रख सकते हैं।

नियम:

- हुक का नाम प्लगइन slug और डॉट से शुरू होना चाहिए (`bookmarks.`); कोर नियम-विरुद्ध नाम के लिए एक लॉग लिखता है और छोड़ देता है।
- घोषणा केवल पंजीकरण है; असली ट्रिगर `Hooks::run()` / `Hooks::filter()` को कॉल करने से होता है:

```php
Hooks::run('bookmarks.saved', [$userId, $bookmarkId]);
$html = Hooks::filter('bookmarks.page.rendered', $html, $userId);
```

- `boot` में कोड से भी पंजीकृत कर सकते हैं, असर वही है:

```php
Hooks::define('bookmarks.saved', [
    'owner'       => 'bookmarks',
    'type'        => 'run',
    'args'        => 'userId, bookmarkId',
    'description' => '书签保存之后',
]);
```

- दूसरे प्लगइन सामान्य हुक की तरह सब्सक्राइब करते हैं; मैनिफ़ेस्ट के `hooks` में लिखें या `boot` में — दोनों चलते हैं।
- `php bin/nomen hooks` कोर हुक कैटलॉग (प्रकार, पैरामीटर), **रनटाइम** के लिसनर, प्लगइन ने कौन से हुक घोषित किए हैं, और कौन से डेप्रिकेटेड हैं — सब सूचीबद्ध करता है; `php bin/nomen hooks bookmarks.saved` एक हुक का प्रकार, पैरामीटर और लिसनर दिखाता है। कोर कैटलॉग `src/HookCatalog.php` से आता है, docgen `hooks.json` से जनरेट करता है, और CI जाँचता है कि वह पुराना तो नहीं।

### नाम बदलना और डेप्रिकेट करना: `Hooks::alias()`

हुक का नाम बदलना हो तो पुराना नाम सीधे मत हटाइए — पुराने प्लगइन चुपचाप बेकार हो जाएँगे। एक एलियास जोड़ें:

```php
Hooks::alias('bookmarks.saved', 'bookmarks.saved.v2', '2.0.0');
```

दोनों दिशाओं में काम करता है: नए नाम के ट्रिगर होने पर पुराने लिसनर चलते हैं, पुराने नाम के ट्रिगर होने पर नए लिसनर भी चलते हैं; पहली बार पुराने नाम का उपयोग करने पर `error_log` में एक डेप्रिकेटेड सूचना लिखी जाती है। **पैरामीटर संगत रहने चाहिए** — एलियास केवल नाम बदलता है, पैरामीटर का क्रम और अर्थ नहीं।

## सभी हुक

क्षेत्र के अनुसार समूहित पूरी सूची (प्रकार, पैरामीटर, समय, ट्रिगर फ़ाइल) [हुक संदर्भ](../hooks/index.nomen) में है। वह जनरेट की गई है; अगर कोड से हुक हटा दिया गया और दस्तावेज़ अपडेट नहीं हुआ तो CI त्रुटि दिखाएगा।

## डिबगिंग

पहले पक्का करें कि प्लगइन लोड हुआ है:

```bash
php bin/nomen plugins list
```

फिर देखें कि हुक पंजीकृत हुआ या नहीं। सबसे तेज़ तरीका: अपने कॉलबैक की पहली पंक्ति में अस्थायी रूप से लिखें:

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

`error_log` सर्वर एरर लॉग में लिखता है, पेज पर नहीं दिखता। डिबगिंग खत्म होने पर इसे हटाना याद रखें।

अगर हुक Vue द्वारा रेंडर किए गए पेज पर असर नहीं कर रहा, पहले पहचानें कि कौन सी रेंडरिंग पथ है: `auth.notice` दोनों पथों पर चलता है; `admin.*` वाले समूह केवल `/api/admin/*` के लौटाए डेटा को प्रभावित करते हैं — पेज का कैश या फ्रंटएंड स्थिति आपको ऐसा दिखा सकती है कि असर नहीं हुआ।
