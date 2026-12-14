<h1>অনুসন্ধান</h1>

অনুসন্ধান প্যাকেজের সাথে থাকা একটি প্লাগইন (`plugins/search/`) এবং **ডিফল্টভাবে সক্রিয় নয়**। এটি Pages প্লাগইনের প্রকাশিত পৃষ্ঠাগুলো খোঁজে; খসড়া দেখা যায় না।

## সক্রিয় করা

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

`base_path` হল মাউন্ট পয়েন্ট; অ্যাডমিন এলাকার «অ্যাক্সেস পয়েন্ট» থেকেও বদলানো যায়।

## ইঞ্জিন

| `engine` | বিবরণ |
| --- | --- |
| `db` (ডিফল্ট) | `pages` টেবিলে `LIKE` চালায়; শিরোনামে মিল পাওয়া ফলাফল আগে আসে। কিছু ইনস্টল করতে হয় না |
| `meilisearch` | `meilisearch.host` / `api_key` / `index` |
| `opensearch` | `opensearch.host` / `username` / `password` / `index` |
| `elasticsearch` | OpenSearch-এর মতো, কনফিগারেশন `elasticsearch` অংশে লেখা হয় |

বাহ্যিক ইঞ্জিনের সাথে সংযোগ না হলে **স্বয়ংক্রিয়ভাবে `db`-তে ফিরে যায়**, লগে শুধু একটি লাইন লেখা হয়; সার্চ বক্স 500 দেয় না।

## ইনডেক্স তৈরি

```bash
php bin/nomen plugins search:reindex            # 补新增
php bin/nomen plugins search:reindex --fresh    # 清空后全量
```

`db`-তে ইনডেক্স তৈরি লাগে না। `--fresh`-এর একটি জানালা আছে (আগে মুছে তারপর ভরা); বড় সাইট কীভাবে শূন্য বিঘ্নে করে তা দেখুন [সার্চ ব্যাকএন্ড](integrate/search-backends.nomen)।

## ইন্টারফেস

```
GET /nomen-api?action=query&list=search&q=安装&page=1&limit=10
```

`query.search` থেকে `total`, `engine`, `results` ফেরত দেয় (`slug` / `title` / `summary` / `excerpt` / `url`)।

## বিস্তারিত

কনফিগারেশন আইটেম, ক্যাশ, চাইনিজ শব্দ বিভাজন, পুনর্নির্মাণের জানালা: দেখুন [অফিসিয়াল প্লাগইন / Search](plugins/search.nomen) এবং [সার্চ ব্যাকএন্ড](integrate/search-backends.nomen)।
