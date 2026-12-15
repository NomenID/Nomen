<h1>मैनिफेस्ट फ़ील्ड</h1>

`plugin.json` सख्त JSON है (इसमें `//` टिप्पणियाँ नहीं लिखी जा सकतीं — एक भी गलत लाइन और पूरा प्लगइन लोड नहीं होगा)। न्यूनतम रूप से `name`, `version` और `autoload` / `boot` में से कम से कम एक चाहिए; बाकी ज़रूरत के अनुसार जोड़ें।

स्केलेटन का मैनिफेस्ट:

```json
{
    "name": "Skeleton",
    "version": "0.1.0",
    "description": "A starting point for a Nomen plugin: one special page, one hook, one stylesheet.",
    "license": "Apache-2.0",
    "author": ["Your Name"],
    "requires": {
        "Nomen": ">=1.2.0"
    },
    "autoload": {
        "Nomen\\Plugin\\Skeleton\\": "src/"
    },
    "boot": ["Nomen\\Plugin\\Skeleton\\Plugin", "boot"],
    "hooks": {
        "auth.notice": ["Nomen\\Plugin\\Skeleton\\Plugin", "authNotice"]
    },
    "specialPages": {
        "skeleton": {
            "title": "Skeleton",
            "access": "public",
            "handler": ["Nomen\\Plugin\\Skeleton\\Plugin", "renderStatus"]
        }
    }
}
```

## फ़ील्ड अवलोकन

| फ़ील्ड | प्रकार | विवरण |
| --- | --- | --- |
| `name` | स्ट्रिंग | प्रदर्शित नाम, `/special/version` पर सूचीबद्ध |
| `version` | स्ट्रिंग | प्लगइन का अपना संस्करण, कोर संस्करण से असंबंधित |
| `description` | स्ट्रिंग | **इसे अंग्रेज़ी स्रोत वाक्य के रूप में लिखें**; रेंडर होने पर यह `t()` से गुज़रता है; अनुवाद `i18n/<भाषा>.json` में रखें |
| `license` | स्ट्रिंग | SPDX पहचानकर्ता, जैसे `Apache-2.0`, `GPL-3.0-only` |
| `author` | ऐरे | लेखक का नाम, एक या अधिक |
| `homepage` | स्ट्रिंग | प्लगइन के परिचय पृष्ठ का URL, `/special/version` से लिंक किया जाता है |
| `requires.Nomen` | स्ट्रिंग | संस्करण बाधा जैसे `>=1.2.0`, `>=1.5`; पूरी न होने पर पूरा प्लगइन छोड़ दिया जाता है |
| `requires.php` | ऐरे | आवश्यक PHP एक्सटेंशन; एक भी न होने पर छोड़ दिया जाता है, जैसे `["curl", "fileinfo"]` |
| `autoload` | ऑब्जेक्ट | PSR-4: नेमस्पेस उपसर्ग → निर्देशिका, प्लगइन रूट के सापेक्ष |
| `boot` | ऐरे | `[क्लास, मेथड]`, सभी रजिस्ट्रेशन के बाद एक बार कॉल किया जाता है |
| `hooks` | ऑब्जेक्ट | इवेंट नाम → कॉलबैक, देखें [हुक](hooks.nomen) |
| `nomenCode` | ऑब्जेक्ट | मैनिफेस्ट में NomenCode टैग / फ़ंक्शन / डिरेक्टिव रजिस्टर करें |
| `provides` | ऑब्जेक्ट | आपके द्वारा ट्रिगर किए जाने वाले हुक → विवरण; प्लगइन slug और डॉट से शुरू होना चाहिए; देखें [अपने हुक](hooks.md#अपने-हुक) |
| `specialPages` | ऑब्जेक्ट | `/special/<slug>` पृष्ठ |
| `adminPages` | ऑब्जेक्ट | `/admin/<slug>` पृष्ठ |
| `mounts` | ऑब्जेक्ट | सार्वजनिक माउंट पॉइंट की घोषणाएँ; एडमिन पैनल का «प्लगइन माउंट पॉइंट» पृष्ठ पथ दिखाता और बदलता है |
| `requires.plugins` | ऑब्जेक्ट | अन्य प्लगइन जिन पर आप निर्भर हैं, लोड क्रम तय करते हैं; न होने पर लोड नहीं होता |
| `requires.message` | स्ट्रिंग | NomenCode में पूर्वापेक्षाएँ समझाएँ; न लिखने पर एडमिन पैनल निर्भरताओं से स्थिति स्वचालित रूप से सूचीबद्ध करता है |
| `permissions` | ऑब्जेक्ट | क्षमताएँ (abilities) और डिफ़ॉल्ट अनुदान घोषित करें |
| `settings` | ऑब्जेक्ट | सेटिंग फ़ील्ड घोषित करें; कोर उन्हें मान्य करता है और संग्रहीत करता है |
| `assets` | ऑब्जेक्ट | निर्भरताओं और पृष्ठ शर्तों के साथ स्टाइल / स्क्रिप्ट घोषित करें |
| `schedule` | ऑब्जेक्ट | अनुसूचित कार्य घोषित करें |
| `lifecycle` | ऑब्जेक्ट | सक्षम / अक्षम / अपग्रेड / अनइंस्टॉल कॉलबैक |

## requires के दो प्रकार

```json
"requires": {
    "Nomen": ">=1.5.0",
    "php": ["curl", "fileinfo", "gd"]
}
```

संस्करण तुलना PHP के `version_compare` का उपयोग करती है; `>=`, `<`, `^` जैसी सभी लेखन शैलियाँ मान्य हैं। quick-build संस्करण संख्याओं (`1.5.0+qb.20261112`) में तुलना से पहले `+` के बाद का हिस्सा हटा दिया जाता है, इसलिए qb संस्करण के विरुद्ध विकास करने पर बाधाएँ बदलने की ज़रूरत नहीं है।

**आवश्यकता पूरी न होने पर प्लगइन कोई त्रुटि पृष्ठ नहीं दिखाता** — केवल `error_log` में एक लाइन, और `php bin/nomen plugins list` `सक्षम नहीं` या `सक्षम किया गया लेकिन लोड विफल` दिखाता है। यदि आप सोच रहे हैं कि प्लगइन प्रतिक्रिया क्यों नहीं दे रहा है, तो यहाँ से शुरू करें।

## autoload

```json
"autoload": {
    "Nomen\\Plugin\\Example\\": "src/"
}
```

उपसर्ग `\\` से समाप्त होना चाहिए (JSON में एस्केप की गई बैकस्लैश)। क्लास `Nomen\Plugin\Example\Hooks` `src/Hooks.php` से मेल खाती है। फ़ाइल नाम और क्लास नाम बिल्कुल एक जैसे होने चाहिए, केस सहित — Linux केस-संवेदी है, और Windows पर लोअरकेस परीक्षण धोखा देते हैं।

एक प्लगइन कई उपसर्ग रजिस्टर कर सकता है, या ऐसा लिख सकता है जिसे `src/` निर्देशिका की बिल्कुल ज़रूरत नहीं है (शुद्ध हुक फ़ंक्शन `boot` के अंदर लिखे गए)।

## boot

```json
"boot": ["Nomen\\Plugin\\Example\\Plugin", "boot"]
```

रजिस्ट्रेशन क्रम: `autoload` → `hooks` → `provides` (केवल पंजीकरण) → `specialPages` → `adminPages` → `mounts` → **`boot`**। इसलिए `boot` में पहले से रजिस्टर की गई हर चीज़ का सीधे उपयोग किया जा सकता है, लेकिन हुक के अंदर का कोड यह नहीं मान सकता कि `boot` पहले ही चल चुका है (`boot` सबसे अंत में चलता है)।

`boot` इनके लिए उपयुक्त है: रूट रजिस्टर करना (`Plugins::route()`), एडमिन पृष्ठ रजिस्टर करना (`Admin::page()`), कमांड रजिस्टर करना (`Plugins::command()`), कैश ड्राइवर रजिस्टर करना (`Cache::registerDriver()`)।

इनके लिए नहीं: डेटाबेस क्वेरी, मेल भेजना, लॉग लिखना। हर अनुरोध पर `boot` चलता है।

## specialPages

```json
"specialPages": {
    "health": {
        "title": "Plugin health",
        "access": "admin",
        "handler": ["Nomen\\Plugin\\Example\\Health", "render"]
    }
}
```

- पता `/special/<slug>` है; यहाँ slug ही कुंजी है।
- `title` अंग्रेज़ी स्रोत वाक्य के रूप में लिखा जाता है और रेंडर होने पर `t()` से गुज़रता है।
- `access` `public`, `auth`, `admin` या `can:bookmarks.manage` हो सकता है (कई में से कोई हो तो `can:a|b`)। `admin` के लिए लॉग इन और एडमिनिस्ट्रेटर होना चाहिए; `can:` के लिए लॉग इन और वह क्षमता होना चाहिए; नहीं तो लॉगिन पृष्ठ पर 302 या 403।
- `handler` एक HTML स्ट्रिंग लौटाता है; कोर इसे विशेष पृष्ठ के खोल में रखता है (`templates/special.php`)।

विवरण देखें [पृष्ठ और रूट](pages-and-routes.nomen)।

## adminPages

```json
"adminPages": {
    "example": {
        "title": "Example",
        "description": "What this page is for",
        "handler": ["Nomen\\Plugin\\Example\\AdminPage", "render"],
        "menu": "Example",
        "group": "Site",
        "order": 35
    }
}
```

- `menu` स्ट्रिंग के रूप में मेनू टेक्स्ट है; `false` के रूप में पृष्ठ मेनू में नहीं आता (केवल `/admin/<slug>` पर सीधे पहुँचा जा सकता है)।
- `ability` पृष्ठ देखने और डेटा एंडपॉइंट कॉल करने के लिए आवश्यक क्षमता है; न लिखने पर केवल `admin.access` आवश्यक। मेनू, पृष्ठ एंडपॉइंट और कंट्रोलर सभी इसी से रोके जाते हैं।
- `group` साइडबार समूह का नाम है; न लिखने पर पृष्ठ कोर पृष्ठों के साथ समतल रहता है।
- `order` जितना छोटा, उतना आगे।

विवरण देखें [एडमिन पृष्ठ](admin-pages.nomen)।

## mounts

```json
"mounts": {
    "portal": {
        "path": "/example",
        "title": "Example portal",
        "description": "Public entry point",
        "access": "public",
        "config": "base_path"
    }
}
```

माउंट पॉइंट **सार्वजनिक प्रवेश बिंदु की घोषणा** है, रूट नहीं। इसका काम: एडमिन पैनल का «प्लगइन माउंट पॉइंट» पृष्ठ बताता है कि प्लगइन किस पते पर है और साइट स्वामी पथ बदल सकता है; बदलाव `config/plugins/<slug>.json` में वापस लिखा जाता है और प्लगइन इसे `Plugins::config()` से दोबारा पढ़ता है।

```php
$base = \Nomen\Src\Plugins::mountUrl('example');
```

असली रूट अभी भी `boot` में `Plugins::route()` से रजिस्टर होते हैं, पथ `mountUrl()` से लें — हार्डकोड न करें।

## requires.plugins

```json
"requires": {
    "Nomen": ">=1.12.0",
    "php": ["curl"],
    "plugins": {
        "pages": ">=1.4",
        "geoip": ""
    }
}
```

- स्टार्टअप पर इस तालिका के अनुसार क्रमबद्ध किया जाता है; जिन पर निर्भरता है वे पहले लोड होते हैं।
- निर्भरता इंस्टॉल न हो, सक्षम न हो या संस्करण पूरा न हो — **यह प्लगइन बिल्कुल लोड नहीं होता**; कारण `error_log` और `plugins list` में दिखता है।
- बाधा की लेखन शैली `requires.Nomen` जैसी: `>=1.4`, `^1.4`, `~1.4.2`; खाली स्ट्रिंग का मतलब कोई भी संस्करण।
- «मौजूद हो तो चले, न हो तो भी चले» वाले इंटीग्रेशन यहाँ नहीं लिखने चाहिए; `class_exists` / हुक से तय करें।

## requires.message

वैकल्पिक, NomenCode का एक टुकड़ा जो बताता है कि ये प्लगइन क्यों आवश्यक हैं। एडमिन `/special/plugins` पृष्ठ इसे वर्णनात्मक टेक्स्ट के रूप में रेंडर करता है; न लिखने पर: निर्भरताएँ होने पर स्थिति लेबल सूचीबद्ध होते हैं (सक्षम / इंस्टॉल नहीं / संस्करण बहुत पुराना / लोड विफल), और निर्भरता न होने पर «कोई प्लगइन पूर्वापेक्षा नहीं» दिखता है।

```json
"requires": {
    "Nomen": ">=1.16.0",
    "plugins": {
        "pages": ">=2.0"
    },
    "message": "需要 {link:plugin:pages|Pages} 2.0 或更新的版本才能记录页面历史。"
}
```

`message` अंग्रेज़ी स्रोत वाक्य के रूप में लिखा जाता है और रेंडर से पहले `t()` से गुज़रता है; अनुवाद करने के लिए पूरा वाक्य (`{}` सिंटैक्स सहित) प्लगइन के अपने `i18n/<भाषा>.json` में कॉपी करें। सिंटैक्स देखें [NomenCode](../nomencode.nomen)।

## nomenCode

कोर को छुए बिना प्लगइन अपना स्वयं का NomenCode सिंटैक्स रजिस्टर कर सकता है। इंस्टॉल, सक्षम और ऑटोलोड होने के बाद, कोर इसे इस तालिका से रजिस्टर करता है:

```json
"nomenCode": {
    "tags": {
        "ref": ["Nomen\\Plugin\\Cite\\Refs", "tag"]
    },
    "functions": {
        "references": ["Nomen\\Plugin\\Cite\\Refs", "list"]
    },
    "directives": {
        "cite": {"bare": false, "strip": true}
    }
}
```

- `tags`: `{ref}...{/ref}`, कॉलबैक `($inner, $context)`।
- `functions`: `{references}` / `{references:तर्क|तर्क}`, कॉलबैक `($args, $context)`।
- `directives`: `@cite|...`, मान `NomenCode::registerDirective()` के विकल्पों जैसे; बिना आवरण के उपयोग के लिए `"bare": true` लिखें।
- स्ट्रिंग लौटाने वाले कॉलबैक को सादे टेक्स्ट के रूप में एस्केप किया जाता है; `['html' => ...]` लौटाने पर यथावत आउटपुट होता है।
- आप `boot` में सीधे `NomenCode::registerTag()` / `registerFunction()` / `registerDirective()` भी कॉल कर सकते हैं; प्रभाव समान है। सिंटैक्स देखें [NomenCode](../nomencode.nomen)।

## permissions

```json
"permissions": {
    "bookmarks.manage": {
        "label": "Manage bookmarks",
        "description": "Delete anyone's bookmarks",
        "defaults": {"user": true, "moderator": false}
    }
}
```

- क्षमता नामों में लोअरकेस अक्षर, अंक और डॉट होते हैं; प्लगइन उपसर्ग (`bookmarks.`) सुझाया जाता है ताकि कोर या अन्य प्लगइन से टकराव न हो।
- `label` / `description` शब्दकोश कुंजियाँ हैं, रेंडर होने पर `t()` से गुज़रती हैं।
- `defaults` केवल उन खाली स्थानों को भरता है जहाँ किसी ने नियम नहीं बनाया: एडमिन में लिखे नियम और `config/permissions.php` दोनों इसे ओवरराइड करते हैं। प्लगइन अपग्रेड से डिफ़ॉल्ट बदलने पर साइट स्वामी के बदलाव चुपचाप वापस नहीं होंगे।
- निर्णय अब भी केवल क्षमता पर आधारित है: रूट मिडलवेयर में `['can:bookmarks.manage']` लिखें, या कोड में `Gate::can('bookmarks.manage')`। “कोई भी क्षमता” के लिए `Gate::canAny()` / `Gate::userCanAny()` या मिडलवेयर `can:a|b`।
- स्वामित्व जाँच के लिए `boot` में `Permissions::register('bookmarks.edit', [...], $checker)` कॉल करें, या सीधे `Permissions::owns()` इस्तेमाल करें।
- `gate.groups` फ़िल्टर हुक बाहरी स्रोत के अनुसार उपयोगकर्ता में समूह जोड़/हटा सकता है; `permissions.changed` नियम, भूमिका, कस्टम समूह और सदस्यता संबद्धता बदलने के बाद ट्रिगर होता है, कैश साफ़ करने या बाहरी सिस्टम सिंक करने के लिए। दोनों केवल सर्वर-साइड प्लगइन कोड में उपयोग होते हैं।

## settings

```json
"settings": {
    "endpoint": {
        "type": "url",
        "default": "https://example.com/hook",
        "label": "Webhook endpoint",
        "required": true
    },
    "retries": {"type": "int", "default": 3, "min": 0, "max": 20},
    "mode":    {"type": "enum", "options": ["fast", "safe"], "default": "safe"},
    "token":   {"type": "string", "default": "", "secret": true}
}
```

| कुंजी | विवरण |
| --- | --- |
| `type` | `string` / `text` / `bool` / `int` / `float` / `enum` / `list` / `url` / `email` |
| `default` | जब कोई मान संग्रहीत नहीं है तो इसका उपयोग होता है; अमान्य मान प्रकार के डिफ़ॉल्ट पर वापस आता है और लॉग होता है |
| `label` / `description` | शब्दकोश कुंजियाँ |
| `required` | खाली जमा करने पर संग्रहीत करने से इनकार करता है |
| `secret` | एडमिन निर्यात में वापस नहीं दिखता; केवल मास्क दिखता है |
| `min` / `max` | संख्यात्मक फ़ील्ड की सीमा |
| `max_length` | स्ट्रिंग की छंटाई लंबाई |
| `pattern` | वह रेगेक्स जिससे स्ट्रिंग मेल खानी चाहिए, जैसे `/^[a-z0-9-]+$/` |
| `options` | `enum` के उम्मीदवार मान |

मान `config/plugins/<slug>.settings.json` में रहते हैं, प्लगइन निर्देशिका में नहीं, इसलिए प्लगइन अपग्रेड उन्हें ओवरराइट नहीं करता। पढ़ना और लिखना:

```php
use Nomen\Src\PluginSettings;

$endpoint = PluginSettings::get('bookmarks', 'endpoint');

$data = PluginSettings::export('bookmarks');

$result = PluginSettings::save('bookmarks', $_POST);
// ['ok' => true, 'saved' => ['endpoint'], 'errors' => []]
```

कमांड लाइन से भी बदला जा सकता है:

```bash
php bin/nomen plugins settings bookmarks retries=5 mode=fast
```

## assets

```json
"assets": {
    "styles": {
        "base.css": {},
        "admin.css": {"when": ["/admin*"]}
    },
    "scripts": {
        "vendor.js": {"priority": 5},
        "portal.js": {"deps": ["vendor.js"], "when": ["/admin*", "/w/*"]}
    }
}
```

- पथ प्लगइन की `assets/` निर्देशिका के सापेक्ष हैं; `styles` केवल `.css` लेता है और `scripts` केवल `.js`।
- `deps` उसी प्रकार की दूसरी फ़ाइल की ओर इंगित करके क्रम सुनिश्चित करता है; गलती लिखने पर केवल लॉग होता है, संसाधन नहीं खोता।
- `when` पथ वाइल्डकार्ड है, `*` किसी भी अक्षर से मेल खाता है; न लिखने पर पूरी साइट पर लोड होता है। `/admin*` `/admin` और `/admin/users` दोनों से मेल खाता है।
- `priority` जितना छोटा, उतना पहले आउटपुट; तुलना केवल उन संसाधनों के बीच होती है जिनके बीच निर्भरता नहीं है।
- `boot` में `Plugins::style()` / `Plugins::script()` से डायनामिक रजिस्ट्रेशन भी जारी रख सकते हैं; दोनों विलय और डीडुप होते हैं।

## schedule

```json
"schedule": {
    "sync": {
        "every": 600,
        "label": "Sync bookmarks",
        "handler": ["Nomen\\Plugin\\Bookmarks\\Cron", "sync"]
    },
    "digest": {
        "daily_at": "03:10",
        "label": "Daily digest",
        "handler": ["Nomen\\Plugin\\Bookmarks\\Cron", "digest"]
    }
}
```

- डॉट रहित कार्य id में स्वचालित रूप से `<slug>.` उपसर्ग जुड़ता है; `every` सेकंड में है, न्यूनतम 30।
- `daily_at` साइट समय क्षेत्र का `HH:MM` उपयोग करता है; या तो यह या `every`।
- कार्य एडमिन सेटिंग पृष्ठ की कार्य सूची में दिखते हैं और `php bin/nomen schedule run` से भी चलते हैं।
- अधिक नियंत्रण चाहिए (डायनामिक रजिस्ट्रेशन, सशर्त कार्य) तो `schedule.tasks` हुक अभी भी उपलब्ध है।

## lifecycle

```json
"lifecycle": {
    "install":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "install"],
    "enable":   ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "enable"],
    "disable":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "disable"],
    "upgrade":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "upgrade"],
    "uninstall": ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "uninstall"]
}
```

- केवल `php bin/nomen plugins enable/disable/upgrade/uninstall` से चलते हैं; सामान्य अनुरोध इन्हें छूते नहीं हैं।
- क्रम: माइग्रेशन → `install` (केवल पहली बार) → `enable`। `enable` एक तर्क पाता है जो बताता है कि यह पहली इंस्टॉल है या नहीं।
- `upgrade($from, $to)` केवल तब कॉल होता है जब मैनिफेस्ट संस्करण बदलता है; `uninstall($purge)` का `$purge` मतलब है साइट स्वामी ने साइट कॉन्फ़िग हटाने के लिए कहा।
- कॉलबैक में अपवाद आने पर सक्षम / अक्षम रुक जाता है; `enabled` सूची नहीं लिखी जाती।
- विवरण और रोलबैक देखें [जीवनचक्र](lifecycle.nomen)।

## सामान्य गलतियाँ

| लक्षण | कारण |
| --- | --- |
| प्लगइन सूची `सक्षम किया गया लेकिन लोड विफल` दिखाती है और लॉग कहता है «कॉल करने योग्य नहीं» | `hooks` में क्लास या मेथड का नाम गलत लिखा है, या `autoload` उपसर्ग `namespace` से मेल नहीं खाता |
| बदलाव प्रभावी नहीं हो रहे | फ़ाइलें मौजूद हैं लेकिन `enabled` में नहीं जोड़ी गईं; या opcache रीफ्रेश नहीं हुआ |
| `plugin.json` में `specialPages` लिखा है फिर भी 404 | कुंजी के केस सही होने पर देखें कि `handler` कॉल करने योग्य है या नहीं; विशेष पृष्ठ slug लोअरकेस से मेल खाते हैं |
| चीनी साइट पर विवरण अभी भी अंग्रेज़ी में है | `i18n/zh-hans.json` में यह प्रविष्टि नहीं है; `description` की कुंजी स्वयं अंग्रेज़ी स्रोत वाक्य है |

कॉन्फ़िग / पर्यावरण चर पढ़ते समय, जहाँ 0 एक वैध मान है (जैसे स्विच की ऊपरी सीमा), वहाँ **`?:` फ़ॉलबैक न दें** — PHP में `"0"` falsy है, इसलिए उपयोगकर्ता द्वारा सेट किया गया 0 चुपचाप डिफ़ॉल्ट पर वापस चला जाता है और कोई त्रुटि दिखाई नहीं देती। ऐरे के लिए `??` उपयोग करें, पर्यावरण चर के लिए स्पष्ट खालीपन जाँच:

```php
$max = (int)(\Nomen\Src\Env::get('EXAMPLE_MAX') ?: ($config['max'] ?? 64));

$env = \Nomen\Src\Env::get('EXAMPLE_MAX');
$max = ($env !== false && $env !== '') ? (int)$env : (int)($config['max'] ?? 64);
```
