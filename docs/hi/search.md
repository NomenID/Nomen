<h1>खोज</h1>

खोज पैकेज के साथ आने वाला प्लगइन है (`plugins/search/`) और **डिफ़ॉल्ट रूप से सक्षम नहीं है**। यह Pages प्लगइन की प्रकाशित पृष्ठों को खोजता है; ड्राफ़्ट नहीं दिखते।

## सक्षम करें

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr'],
```

```json
// config/plugins/search.json（不写也能用，全走默认值）
{
    "base_path": "/search",
    "engine": "db",
    "per_page": 10,
    "cache_ttl": 300
}
```

`base_path` माउंट बिंदु है; इसे व्यवस्थापन क्षेत्र के «एक्सेस पॉइंट» से भी बदला जा सकता है।

## इंजन

| `engine` | विवरण |
| --- | --- |
| `db` (डिफ़ॉल्ट) | `pages` तालिका पर `LIKE` चलाता है; शीर्षक में मेल पहले आते हैं। कुछ भी इंस्टॉल करने की आवश्यकता नहीं |
| `meilisearch` | `meilisearch.host` / `api_key` / `index` |
| `opensearch` | `opensearch.host` / `username` / `password` / `index` |
| `elasticsearch` | OpenSearch जैसा; कॉन्फ़िगरेशन `elasticsearch` अनुभाग में लिखा जाता है |

बाहरी इंजन से कनेक्ट न होने पर **स्वचालित रूप से `db` पर वापस चला जाता है**, लॉग में केवल एक पंक्ति लिखी जाती है; खोज बॉक्स 500 नहीं देता।

## इंडेक्स बनाना

```bash
php bin/nomen plugins search:reindex            # 补新增
php bin/nomen plugins search:reindex --fresh    # 清空后全量
```

`db` को इंडेक्स बनाने की आवश्यकता नहीं है। `--fresh` में एक विंडो है (पहले साफ़ करें, फिर भरें); बड़ी साइटें शून्य व्यवधान कैसे पाती हैं, देखें [खोज बैकएंड](integrate/search-backends.nomen)।

## इंटरफ़ेस

```
GET /nomen-api?action=query&list=search&q=安装&page=1&limit=10
```

`query.search` से `total`, `engine`, `results` लौटाता है (`slug` / `title` / `summary` / `excerpt` / `url`)।

## विवरण

कॉन्फ़िगरेशन आइटम, कैश, चीनी शब्द विभाजन, पुनर्निर्माण विंडो: देखें [आधिकारिक प्लगइन / Search](plugins/search.nomen) और [खोज बैकएंड](integrate/search-backends.nomen)।
