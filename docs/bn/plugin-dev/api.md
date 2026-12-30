<h1>সাইট API</h1>

`/nomen-api` হলো বাহ্যিক প্রোগ্রামগুলোর জন্য ডেটা টানার একটি শুধু-পঠনযোগ্য ইন্টারফেস; প্যারামিটারগুলো MediaWiki-এর রীতি অনুসরণ করে: `action=query` এর সাথে `meta` / `list` / `titles`। কোরের সাথে সাইটের তথ্য ও সংস্করণ মডিউল থাকে; পৃষ্ঠা-সংক্রান্ত মডিউল Pages প্লাগইন নিজেই নিবন্ধন করে — অন্য প্লাগইনগুলোও একইভাবে `boot`-এ নিজেদের মডিউল যোগ করতে পারে।

## নিবন্ধন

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

চারটি নিবন্ধন পদ্ধতির সই একই: `(name, callback, access, description, parameters)`। `parameters` প্যারামিটারের নামের সাথে ইংরেজি বর্ণনা মেলায় এবং `action=help`-এ হুবহু দেখায়; বর্ণনা ও ত্রুটির বার্তা ইংরেজিতে লিখুন — API-র আউটপুট অনূদিত হয় না। অ্যাক্সেসের তিনটি মান:

| মান | কে পড়তে পারে |
| --- | --- |
| `public` | যে কেউ, লগইন ছাড়াই |
| `admin` | অ্যাডমিন সেশন, বা অ্যাডমিন OAuth টোকেনসহ `Authorization: Bearer` |
| ক্ষমতার নাম, যেমন `users.manage` | সেশন বা টোকেনের সঙ্গে যুক্ত অ্যাকাউন্টের এই ক্ষমতা আছে (আগে `Permissions::register()` দিয়ে নিবন্ধন করুন) |

**ভুল অনুমতির নাম লিখলে সরাসরি 500 আসে**, এটাকে public হিসেবে ধরা হয় না। এটা ইচ্ছাকৃত: অনুমতি যাচাইয়ের ভুল অবশ্যই উচ্চস্বরে প্রকাশ পেতে হবে।

ক্ষমতার নাম প্লাগইনের `boot()`-এ নিবন্ধিত হয়; তখন অ্যাডমিন প্যানেলের «অনুমতি» পৃষ্ঠায় একটি অতিরিক্ত কলাম আসে, আর সাইট পরিচালক ঠিক করেন কোন গ্রুপকে এটি দেবেন:

```php
Permissions::register('bookmarks.manage', [
    'label' => 'Manage bookmarks',
    'description' => 'Delete and reorder other users\' bookmarks',
]);

Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)');
Api::action('bookmark-purge', [Modules::class, 'purge'], 'bookmarks.manage', 'Purge all bookmarks');
```

## চার ধরনের মডিউল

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

ফেরত দেওয়া অ্যারে সরাসরি প্রতিক্রিয়ার বডি হিসেবে ব্যবহৃত হয়।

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

ফেরত দেওয়া অ্যারে `query`-তে মিশে যায়। `continue` কীটি উপরের স্তরে তোলা হয় (MediaWiki-র মতো), আর ক্লায়েন্ট তা দিয়ে পৃষ্ঠা পরিবর্তন করে।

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

কোর `titles`-এর ক্রমে `query.pages` সাজায়; প্রতিক্রিয়ায় নেই এমনগুলো `missing` হিসেবে চিহ্নিত হয়। **ক্রমের নিশ্চয়তা কোর দেয়** — তুমি শুধু অ্যারেটা দাও।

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

`query`-এর একই স্তরে মিশে যায়; «সাইট-স্তরের ছোট পরিসংখ্যান»-এর জন্য উপযুক্ত।

## প্যারামিটার

`$params`-এ মিলিত কাঁচা স্ট্রিং প্যারামিটার (`$_GET` + `$_POST`) থাকে; `limit`, `offset` এগুলো নিজেই পার্স করে সীমা বেঁধে নিন। **যে কী পাঠানো হয়নি তা আছে ধরে নেবেন না**; সবের জন্য ডিফল্ট দিন। শুধু `prop` কলব্যাকই প্রস্তুত `titles` অ্যারে পায় (`|` দিয়ে ভাগ করা)।

`limit`-এর উপরের সীমা নিজে বেঁধে দাও। একটি অনুরোধকে পুরো টেবিল টেনে আনতে দিও না — API সর্বজনীন, এটা স্ক্যান করা হবে।

## ত্রুটি

```php
Api::error(400, 'badvalue', 'limit must be between 1 and 50');
```

আউটপুট একরকম:

```json
{"error":{"code":"badvalue","info":"limit must be between 1 and 50"}}
```

`error()` সরাসরি `exit` করে, তাই আর `return`-এর দরকার নেই।

## লেখার অপারেশন

কোর শুধু**পড়ার** অনুমতির দায়িত্বে থাকে। লেখার ইন্টারফেস দিতে চাইলে নিজে যাচাই করো:

- সেশন + CSRF: `Api::requireAdmin()` অনুমতি সামলায়; CSRF নিজে `Csrf::verify()` দিয়ে যাচাই করো
- Bearer টোকেন: নিজেরটা নিজে ডিজাইন করো; `oauth_access_tokens`-এ অন্যের টোকেন পুনরায় ব্যবহার করো না

`/nomen-api`-তে লেখার ইন্টারফেস রাখতে সাবধান: এর মূল সুইচটি «শুধু-পঠনযোগ্য ডেটা»-র জন্য তৈরি; সাইট পরিচালক তা বন্ধ করলে তোমার লেখার ইন্টারফেসও সঙ্গে অদৃশ্য হয়ে যাবে। লেখার অপারেশন দরকার হলে সাধারণত আলাদা একটি সাধারণ রুট খোলা পরিষ্কার।

## মূল সুইচ

অ্যাডমিন প্যানেলের «সেটিংস»-এ `api.nomen_api` আছে, ডিফল্টভাবে চালু। বন্ধ করলে পুরো `/nomen-api` 404 দেয়, তোমার নিবন্ধিত মডিউলগুলোসহ।

`action=help` প্রতিটি ইনস্টল করা মডিউল তার বর্ণনা, অ্যাক্সেস ও প্যারামিটার বর্ণনাসহ দেখায় — **বর্ণনা (চতুর্থ আর্গুমেন্ট) ও প্যারামিটার বর্ণনা (পঞ্চম আর্গুমেন্ট) ইংরেজিতে লিখুন**; বর্ণনা ও ত্রুটির বার্তা `t()`-এর ভিতর দিয়ে যায় না।

## চেষ্টা করে দেখো

```bash
curl -s 'https://example.com/nomen-api?action=help' | python -m json.tool
curl -s 'https://example.com/nomen-api?action=query&list=bookmarks&limit=5'
```

লোকালে প্রিটি URL না থাকলে পথটি `/index.php?page=nomen-api&action=...` (দেখুন [প্রিটি URL ছাড়া মোড](../config.nomen))।

## যাচাই তালিকা

- [ ] প্রতিটি মডিউলের বিবরণ `action=help`-এ বোঝা যায়
- [ ] `limit`-এর উপরের সীমা আছে
- [ ] `titles` একসাথে 200 মান দিলে ভেঙে পড়ে না (ব্যাচে জিজ্ঞাসা করুন)
- [ ] সর্বজনীন মডিউলে ব্যবহারকারীর গোপনীয়তা ফাঁস হয় না (ইমেইল, IP, অভ্যন্তরীণ id — কিছুই দেখানো যাবে না)
