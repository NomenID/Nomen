<h1>पेज और रूट</h1>

प्लगइन बाहरी दुनिया को तीन तरीकों से पता (URL) उपलब्ध करा सकता है, और हर तरीके का उपयोग अलग है:

| तरीका | पता | किसके लिए उपयुक्त |
| --- | --- | --- |
| विशेष पेज | `/special/<slug>` | स्थिति पेज, व्याख्या पेज, प्रशासकों के लिए जाँच पेज |
| माउंट पॉइंट + रूट | आप खुद तय करें; डिफ़ॉल्ट `/example` | प्लगइन का आधिकारिक प्रवेश द्वार; साइट प्रशासक पथ बदल सकते हैं |
| केवल रूट पंजीकरण | निश्चित पथ | आंतरिक API, संसाधन निकास, कॉलबैक पता |

## विशेष पेज

मैनिफ़ेस्ट में पंजीकृत करना ही काफी है; रूट लिखने की ज़रूरत नहीं:

```json
"specialPages": {
    "example": {
        "title": "Example status",
        "access": "public",
        "handler": ["Nomen\\Plugin\\Example\\Status", "render"],
        "styles": ["/plugin-assets/example/status.css"]
    }
}
```

slug में स्लैश हो सकते हैं; `"pages/allpages"` बन जाता है `/special/pages/allpages`, और प्लगइन की अपनी उपसर्ग (prefix) लगाना ज़रूरी नहीं है।

```php
namespace Nomen\Plugin\Example;

use Nomen\Src\Response;

final class Status
{
    public static function render(): string
    {
        return Response::viewPartial('@example/status', [
            'rows' => 42,
        ]);
    }
}
```

- हैंडलर फ़ंक्शन **HTML स्ट्रिंग** लौटाता है; कोर उसे `templates/special.php` शेल के अंदर रखता है (शीर्षक और ब्रेडक्रंब का ज़िम्मा शेल का है)।
- `access` `public`, `auth`, `admin`, या `can:bookmarks.manage` है (कई में से कोई हो तो `can:a|b`)। `auth` में लॉग इन न होने पर लॉगिन पृष्ठ पर 302 और वापसी पता साथ जाता है; `admin` गैर-एडमिनिस्ट्रेटर को भी रोकता है; `can:` के लिए लॉग इन और संबंधित क्षमता चाहिए।
- `styles` अतिरिक्त स्टाइलशीट पतों की सूची है जो पेज के head में आती हैं; स्टाइल फ़ाइलें आप खुद रूट या माउंट पॉइंट से भेजते हैं।
- `title` अंग्रेज़ी के मूल वाक्य के रूप में लिखा जाता है; रेंडर होते समय `t()` से गुज़रता है।

विशेष पेज का फ़ायदा यह है कि कुछ भी संभालना नहीं पड़ता: पता निश्चित रहता है, नेविगेशन में जगह नहीं घेरता, और शेल साइट के स्किन से मेल खाता है। **अगर विशेष पेज काफी है, तो अपना रूट खुद न बनाएँ।**

## माउंट पॉइंट + रूट

माउंट पॉइंट घोषित करता है कि "यह प्लगइन कौन सा सार्वजनिक पता घेरता है"; साइट प्रशासक इसे एडमिन पैनल के "एक्सेस पॉइंट" पेज पर देख और बदल सकते हैं:

```json
"mounts": {
    "portal": {
        "path": "/example",
        "title": "Example portal",
        "description": "Bookmarks and notes",
        "access": "public",
        "config": "base_path"
    }
}
```

`config` `config/plugins/<slug>.json` के अंदर किसी कुंजी (key) के नाम को इंगित करता है। जब प्रशासक पथ बदलता है तो वह उस फ़ाइल में लिखा जाता है, और प्लगइन उसे फिर से पढ़ता है:

```php
public static function basePath(): string
{
    $path = \Nomen\Src\Plugins::mountUrl('example');

    return $path ?? '/example';
}
```

`mountUrl()` तब `null` लौटाता है जब प्लगइन इंस्टॉल न हो; अपनी साइट के भीतर उपयोग में सीधे डिफ़ॉल्ट मान पर फ़ॉलबैक कर सकते हैं।

रूट `boot` में पंजीकृत होने चाहिए, और पथ `basePath()` से लिया जाता है:

```php
public static function boot(): void
{
    $base = self::basePath();

    Plugins::route('GET', $base, [Controller::class, 'index']);
    Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
    Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth']);
    Plugins::route('GET', $base . '/assets/{path:.*}', [Controller::class, 'asset']);
}
```

### पथ पैरामीटर

`{name}` एक खंड (सेगमेंट) से मेल खाता है (`/` सहित नहीं); `{path:.*}` कई खंडों से मेल खाता है। पैरामीटर हैंडलर फ़ंक्शन में **नाम** से पहुँचते हैं:

```php
final class Controller
{
    public function show(string $slug): void
    {
        // ...
    }

    public function asset(string $path): void
    {
        // ...
    }
}
```

नाम `{}` के अंदर वाले से बिल्कुल मेल खाना चाहिए। `$name` लिखने पर जबकि रूट में `{slug}` है, पैरामीटर त्रुटि आती है।

लिखने के दो तरीके हैं:

```php
Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
Plugins::route('GET', $base . '/health', [Health::class, 'render']);
```

### मिडलवेयर

तीसरा पैरामीटर मिडलवेयर ऐरे है:

| नाम | प्रभाव |
| --- | --- |
| `auth` | बिना लॉगिन वाले उपयोगकर्ता को वापसी पते के साथ `/login` पर 302 करता है |
| `admin` | `auth` के ऊपर प्रशासक होना भी ज़रूरी करता है; नहीं तो 403 |
| `can:<क्षमता>` | वर्तमान उपयोगकर्ता के पास यह क्षमता होनी चाहिए, नहीं तो 403; कई हों तो `can:a\|b` लिखें, कोई भी एक पास होना पर्याप्त है |

```php
Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth', 'can:bookmarks.manage']);
```

POST हैंडलर फ़ंक्शन में CSRF की जाँच आपको खुद करनी होती है (`Csrf::verify()`); रूट लेयर यह काम नहीं करती।

## दो वैश्विक गेट

"असत्यापित ईमेल" और "रिकवरी मोड" — ये दो गेट रूट से पहले चलते हैं:

- असत्यापित ईमेल वाले खाते `/activate` पर 302 हो जाते हैं। प्लगइन पेज व्हाइटलिस्ट में नहीं हैं, **इसलिए असत्यापित उपयोगकर्ताओं को पेज देने की उम्मीद न करें**।
- रिकवरी मोड सक्रिय होने पर सामान्य पेज रोक दिए जाते हैं, लेकिन प्लगइन के POST एंडपॉइंट अभी भी पहुँच योग्य रहते हैं। जहाँ वाकई रोकना ज़रूरी हो, वहाँ खुद निर्णय लें:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    Response::error(403);
}
```

## रूट का क्रम

प्लगइन रूट कोर रूट से **पहले** पंजीकृत होते हैं; एक जैसे नाम वाले सटीक पथ कोर द्वारा अधिलेखित (override) हो जाते हैं। इसलिए:

- किसी पते को ओवरराइड करना चाहें तो प्लगइन नहीं कर सकता (यह जानबूझकर है);
- बहुत चौड़ा वाइल्डकार्ड रूट (जैसे `/{path:.*}`) बनाने से कोर के सभी पते छिन जाते हैं; ऐसा न करें।

## स्टैटिक संसाधन

दो तरह के:

1. `assets/` डायरेक्टरी + `/plugin-assets/<slug>/<path>` — कोर इसे पहले ही पंजीकृत कर चुका है; बस स्टाइल पंजीकृत करना है:

```php
Plugins::style('example', 'example.css');
Plugins::script('example', 'example.js');
```

1. फ़ाइलें भेजने के लिए अपना रूट पंजीकृत करना (जब अनुमति जाँच ज़रूरी हो, या फ़ाइल `assets/` के नीचे न हो)। कोर का `/plugin-assets/` केवल व्हाइटलिस्ट में मौजूद प्रकार (css, js, चित्र, फ़ॉन्ट, json) भेजता है; पथ `assets/` से बाहर नहीं निकल सकता।

विवरण के लिए देखें [टेम्पलेट और संसाधन](templates-and-assets.nomen)।

## एक पूरा उदाहरण

```php
// plugin.json
"mounts": {
    "board": {"path": "/board", "title": "Board", "config": "base_path"}
}
```

```php
// src/Plugin.php
public static function boot(): void
{
    $base = self::basePath();

    Plugins::route('GET', $base, [Board::class, 'index']);
    Plugins::route('GET', $base . '/{slug}', [Board::class, 'show']);
    Plugins::route('POST', $base . '/{slug}/reply', [Board::class, 'reply'], ['auth']);
}
```

```php
// src/Board.php
final class Board
{
    public function index(): void
    {
        Response::view('@board/list', ['threads' => Threads::recent(20)], 'default');
    }

    public function show(string $slug): void
    {
        $thread = Threads::find($slug) ?? Response::error(404);

        Response::view('@board/thread', ['thread' => $thread], 'default');
    }

    public function reply(string $slug): void
    {
        Csrf::verify();
        Response::redirect(self::basePath() . '/' . rawurlencode($slug));
    }
}
```

`Response::view('@<slug>/<模板>', $数据, 'default')` साइट का डिफ़ॉल्ट लेआउट उपयोग करता है; अगर प्लगइन अपना लेआउट लाना चाहता है तो `'@<slug>/<布局名>'` लिखें, और स्किन फिर भी उसे ओवरराइड कर सकती है।
