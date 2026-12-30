<h1>साइट API</h1>

`/nomen-api` बाहरी प्रोग्रामों के लिए डेटा खींचने का केवल-पठनीय इंटरफ़ेस है; पैरामीटर MediaWiki की परंपरा का पालन करते हैं: `action=query` के साथ `meta` / `list` / `titles`। कोर में साइट जानकारी और संस्करण मॉड्यूल होते हैं; पेज से जुड़े मॉड्यूल Pages प्लगइन खुद रजिस्टर करता है — दूसरे प्लगइन भी इसी तरह `boot` में अपने मॉड्यूल लगा सकते हैं।

## पंजीकरण

```php
use Nomen\Src\Api;

public static function boot(): void
{
    Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)', [
        'limit' => 'Maximum results per page (1-50, default 20)',
        'offset' => 'Number of results to skip',
    ]);
    Api::prop('bookmark', [Modules::class, 'fields'], 'public', 'Bookmark fields (titles)');
    Api::meta('bookmarks', [Modules::class, 'summary'], 'public', 'Bookmark count for siteinfo');
    Api::action('bookmark-count', [Modules::class, 'count'], 'public', 'Total bookmarks');
}
```

चारों रजिस्टर विधियों का सिग्नेचर एक ही है: `(name, callback, access, description, parameters)`। `parameters` पैरामीटर नाम को अंग्रेज़ी विवरण से जोड़ता है और `action=help` में वैसा ही दिखता है; विवरण और त्रुटि संदेश अंग्रेज़ी में लिखें — API का आउटपुट अनुवादित नहीं होता। पहुँच के तीन मान हैं:

| मान | कौन पढ़ सकता है |
| --- | --- |
| `public` | कोई भी, बिना लॉगिन के भी |
| `admin` | व्यवस्थापक सत्र, या व्यवस्थापक OAuth टोकन वाला `Authorization: Bearer` |
| क्षमता का नाम, जैसे `users.manage` | सत्र या टोकन से जुड़े खाते के पास यह क्षमता है (पहले `Permissions::register()` से पंजीकृत करें) |

**गलत अनुमति नाम लिखने पर सीधे 500 आता है**, उसे public की तरह नहीं माना जाता। यह जानबूझकर है: अनुमति जाँच की गलतियाँ ज़ोरदार होनी चाहिए।

क्षमता के नाम प्लगइन के `boot()` में पंजीकृत होते हैं; फिर एडमिन पैनल के «अनुमतियाँ» पृष्ठ पर एक और कॉलम आ जाता है, और साइट संचालक तय करता है कि उसे किस समूह को देना है:

```php
Permissions::register('bookmarks.manage', [
    'label' => 'Manage bookmarks',
    'description' => 'Delete and reorder other users\' bookmarks',
]);

Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)');
Api::action('bookmark-purge', [Modules::class, 'purge'], 'bookmarks.manage', 'Purge all bookmarks');
```

## चार प्रकार के मॉड्यूल

### `action`

```php
public static function count(array $params): array
{
    return ['count' => Store::count()];
}
```

```
GET /nomen-api?action=bookmark-count&format=json
```

लौटाया गया ऐरे सीधे प्रतिक्रिया का बॉडी बन जाता है।

### `list`

```php
public static function bookmarks(array $params): array
{
    $limit = min(50, max(1, (int)($params['limit'] ?? 20)));
    $offset = max(0, (int)($params['offset'] ?? 0));

    return [
        'bookmarks' => Store::page($limit, $offset),
        'continue'  => Store::hasMore($offset + $limit)
            ? ['bookmarkcontinue' => (string)($offset + $limit)]
            : null,
    ];
}
```

```
GET /nomen-api?action=query&list=bookmarks&limit=10
```

लौटाया गया ऐरे `query` में मिला दिया जाता है। `continue` कुंजी को ऊपरी स्तर पर उठा दिया जाता है (MediaWiki की तरह), और क्लाइंट उससे पृष्ठांकन करता है।

### `prop`

```php
public static function fields(array $titles, array $params): array
{
    $out = [];
    foreach ($titles as $title) {
        $out[$title] = Store::fields($title);
    }

    return $out;
}
```

```
GET /nomen-api?action=query&titles=a|b&prop=bookmark
```

कोर `query.pages` को `titles` के क्रम में जोड़ता है; जो प्रतिक्रिया में नहीं हैं उन्हें `missing` चिह्नित किया जाता है। **क्रम की गारंटी कोर देता है** — तुम्हें बस ऐरे देना है।

### `meta`

```php
public static function summary(array $params): array
{
    return ['bookmarks' => Store::count()];
}
```

```
GET /nomen-api?action=query&meta=bookmarks
```

`query` के उसी स्तर में मिल जाता है; «साइट-स्तरीय छोटे आँकड़ों» के लिए उपयुक्त है।

## पैरामीटर

`$params` में मिले हुए कच्चे स्ट्रिंग पैरामीटर (`$_GET` + `$_POST`) होते हैं; `limit`, `offset` आदि खुद पार्स कीजिए और सीमा लगाइए। **जिन keys को नहीं भेजा गया, उनका होना मत मानिए** — सबको डिफ़ॉल्ट दीजिए। सिर्फ `prop` कॉलबैक को ही बाँटा हुआ `titles` ऐरे मिलता है (`|` पर बँटा)।

`limit` की ऊपरी सीमा खुद लगाओ। एक अनुरोध को पूरी तालिका खींचने मत दो — API सार्वजनिक है और उसे स्कैन किया जाएगा।

## त्रुटियाँ

```php
Api::error(400, 'badvalue', 'limit must be between 1 and 50');
```

आउटपुट एक समान है:

```json
{"error":{"code":"badvalue","info":"limit must be between 1 and 50"}}
```

`error()` सीधे `exit` कर देता है, इसलिए उसके बाद `return` की ज़रूरत नहीं।

## लेखन संचालन

कोर केवल**पढ़ने** की अनुमति का ध्यान रखता है। लेखन इंटरफ़ेस देने के लिए खुद जाँच करो:

- सत्र + CSRF: `Api::requireAdmin()` अनुमति संभालता है; CSRF खुद `Csrf::verify()` से जाँचो
- Bearer टोकन: अपना खुद का डिज़ाइन करो; `oauth_access_tokens` में दूसरों के टोकन दोबारा इस्तेमाल मत करो

`/nomen-api` पर लेखन इंटरफ़ेस रखना सोच-समझकर करो: इसका मुख्य स्विच «केवल-पठनीय डेटा» के लिए बना है; साइट संचालक इसे बंद कर दे, तो तुम्हारे लेखन इंटरफ़ेस भी उसके साथ गायब हो जाएँगे। लेखन संचालन के लिए आमतौर पर एक अलग साधारण रूट खोलना ज़्यादा साफ़ है।

## मुख्य स्विच

एडमिन पैनल की «सेटिंग्स» में `api.nomen_api` है, डिफ़ॉल्ट रूप से चालू। बंद करने पर पूरा `/nomen-api` 404 लौटाता है, जिसमें तुम्हारे पंजीकृत मॉड्यूल भी शामिल हैं।

`action=help` हर इंस्टॉल किए गए मॉड्यूल को उसके विवरण, पहुँच और पैरामीटर विवरण के साथ दिखाता है — **विवरण (चौथा आर्ग्युमेंट) और पैरामीटर विवरण (पाँचवाँ आर्ग्युमेंट) अंग्रेज़ी में लिखें**; विवरण और त्रुटि संदेश `t()` से नहीं गुज़रते।

## आज़माओ

```bash
curl -s 'https://example.com/nomen-api?action=help' | python -m json.tool
curl -s 'https://example.com/nomen-api?action=query&list=bookmarks&limit=5'
```

लोकल में प्रिटी URL न होने पर पथ `/index.php?page=nomen-api&action=...` है (देखें [प्रिटी URL के बिना मोड](../config.nomen))।

## जाँच सूची

- [ ] हर मॉड्यूल का विवरण `action=help` में समझ में आता है
- [ ] `limit` की ऊपरी सीमा है
- [ ] `titles` एक साथ 200 मान देने पर नहीं टूटता (बैचों में पूछें)
- [ ] सार्वजनिक मॉड्यूल में उपयोगकर्ता की निजता नहीं झलकती (ईमेल, IP, आंतरिक id — कुछ भी मत दिखाओ)
