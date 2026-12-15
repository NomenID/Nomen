<h1>পেজ ও রাউট</h1>

একটি প্লাগইন তিনভাবে ঠিকানা প্রকাশ করতে পারে, প্রতিটির ব্যবহার আলাদা:

| পদ্ধতি | ঠিকানা | যার জন্য উপযুক্ত |
| --- | --- | --- |
| বিশেষ পেজ | `/special/<slug>` | স্ট্যাটাস পেজ, ব্যাখ্যামূলক পেজ, প্রশাসকদের দেখার চেক পেজ |
| মাউন্ট পয়েন্ট + রাউট | তুমি নিজে ঠিক করো; ডিফল্ট `/example` | প্লাগইনের মূল প্রবেশদ্বার; সাইট প্রশাসক পাথ বদলাতে পারেন |
| শুধু রাউট নিবন্ধন | নির্দিষ্ট পাথ | অভ্যন্তরীণ ইন্টারফেস, রিসোর্স আউটপুট, কলব্যাক ঠিকানা |

## বিশেষ পেজ

শুধু manifest-এ নিবন্ধন করলেই হয়, রাউট লিখতে হয় না:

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

slug-এ স্ল্যাশ থাকতে পারে: `"pages/allpages"` মানে `/special/pages/allpages`; প্লাগইনের নিজস্ব প্রিফিক্স ব্যবহার বাধ্যতামূলক নয়।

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

- হ্যান্ডলার ফাংশন একটি **HTML স্ট্রিং** ফেরত দেয়; কোর সেটিকে `templates/special.php` শেলের ভেতরে রাখে (টাইটেল ও ব্রেডক্রাম্বের দায়িত্ব শেলের)।
- `access` হলো `public`, `auth`, `admin`, অথবা `can:bookmarks.manage` (একাধিক হলে `can:a|b`)। `auth` লগইন না থাকলে ফেরত যাওয়ার ঠিকানা সহ লগইন পাতায় 302 করে; `admin` অ-অ্যাডমিনকেও আটকায়; `can:`-এর জন্য লগইন ও সংশ্লিষ্ট ক্ষমতা থাকা লাগে।
- `styles` হলো অতিরিক্ত স্টাইলশিটের ঠিকানার তালিকা, যা পেজের \<head\>-এ দেখা যায়; স্টাইল ফাইলগুলো তুমি নিজে রাউট বা মাউন্ট পয়েন্ট দিয়ে প্রকাশ করো।
- `title` ইংরেজি মূল বাক্য হিসেবে লেখা হয়; রেন্ডার করার সময় `t()`-এর ভেতর দিয়ে যায়।

বিশেষ পেজের সুবিধা হলো কিছুই মাথা ঘামাতে হয় না: ঠিকানা নির্দিষ্ট, নেভিগেশনে জায়গা নেয় না, আর শেল সাইটের skin-এর সঙ্গে মেলে। **বিশেষ পেজ ব্যবহার করা সম্ভব হলে নিজের রাউট বানিয়ো না।**

## মাউন্ট পয়েন্ট + রাউট

মাউন্ট পয়েন্ট ঘোষণা করে «এই প্লাগইন কোন পাবলিক ঠিকানা দখল করে»; সাইট প্রশাসক ব্যাকএন্ডের «অ্যাক্সেস পয়েন্ট» পেজে এটি দেখতে ও বদলাতে পারেন:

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

`config` বলতে `config/plugins/<slug>.json`-এর ভেতরের কী-নাম বোঝায়। প্রশাসক পাথ বদলালে সেই ফাইলে লিখে দেন, প্লাগইন সেটি আবার পড়ে:

```php
public static function basePath(): string
{
    $path = \Nomen\Src\Plugins::mountUrl('example');

    return $path ?? '/example';
}
```

`mountUrl()` প্লাগইন ইনস্টল না থাকলে `null` ফেরত দেয়; নিজের সাইটের ভেতরে সরাসরি ডিফল্ট মানে ফিরে যেতে পারো।

রাউট `boot`-এ নিবন্ধন করতে হয়, পাথ `basePath()` থেকে নেওয়া হয়:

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

### পাথ প্যারামিটার

`{name}` একটি সেগমেন্ট ম্যাচ করে (`/` ছাড়া), আর `{path:.*}` একাধিক সেগমেন্ট ম্যাচ করে। প্যারামিটারগুলো **নাম** দিয়ে হ্যান্ডলার ফাংশনে যায়:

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

নামটি `{}`-এর ভেতরের নামের সঙ্গে হুবহু মিলতে হবে। রাউটে `{slug}` থাকা অবস্থায় `$name` লিখলে প্যারামিটার ত্রুটি হবে।

লেখার দুটি উপায়:

```php
Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
Plugins::route('GET', $base . '/health', [Health::class, 'render']);
```

### মিডলওয়্যার

তৃতীয় আর্গুমেন্টটি মিডলওয়্যারের অ্যারে:

| নাম | প্রভাব |
| --- | --- |
| `auth` | লগইন না থাকলে `/login`-এ 302, ফেরার ঠিকানা সহ |
| `admin` | `auth`-এর উপরে প্রশাসক হওয়াও চায়, নইলে 403 |
| `can:<ক্ষমতা>` | বর্তমান ব্যবহারকারীর এই ক্ষমতা থাকা লাগে, নইলে 403; একাধিক হলে `can:a\|b`, যেকোনোটি থাকলেই হবে |

```php
Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth', 'can:bookmarks.manage']);
```

POST হ্যান্ডলারে CSRF নিজেই যাচাই করতে হবে (`Csrf::verify()`); রাউটিং স্তর এটি করে না।

## দুটি বৈশ্বিক গেট

এই দুটি গেট (যাচাই না হওয়া ইমেইল ও «রিকভারি মোড») রাউটের আগে চলে:

- যাচাই না হওয়া ইমেইলের অ্যাকাউন্ট 302 দিয়ে `/activate`-এ যায়। প্লাগইনের পেজ হোয়াইটলিস্টে নেই, **তাই যাচাই না হওয়া ব্যবহারকারীদের পেজ দেওয়ার আশা কোরো না**।
- রিকভারি মোড সক্রিয় থাকলে সাধারণ পেজ আটকে যায়, কিন্তু প্লাগইনের POST ইন্টারফেস এখনও পৌঁছানো যায়। সত্যিই আটকানোর প্রয়োজন হলে নিজেই বিচার করো:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    Response::error(403);
}
```

## রাউটের ক্রম

প্লাগইনের রাউট কোর রাউটের **আগে** নিবন্ধিত হয়; একই নামের হুবহু পাথ কোর দ্বারা ঢেকে যায়। তাই:

- একটি ঠিকানা ঢেকে দেওয়া প্লাগইনের পক্ষে সম্ভব নয় (এটি ইচ্ছাকৃত);
- খুব চওড়া ওয়াইল্ডকার্ড রাউট (যেমন `/{path:.*}`) কোরের সব ঠিকানা আটকে নেবে, এমনটা কোরো না।

## স্ট্যাটিক রিসোর্স

দুটি উপায়:

1. `assets/` ডিরেক্টরি + `/plugin-assets/<slug>/<path>`: কোর আগেই নিবন্ধন করেছে, শুধু স্টাইল ঘোষণা করলেই হয়:

```php
Plugins::style('example', 'example.css');
Plugins::script('example', 'example.js');
```

1. নিজে একটি রাউট নিবন্ধন করে ফাইল পাঠানো (যখন অনুমতি যাচাই দরকার, বা ফাইলটি `assets/`-এর নিচে নেই)। কোরের `/plugin-assets/` শুধু হোয়াইটলিস্টভুক্ত ধরন পাঠায় (css, js, ছবি, ফন্ট, json), আর পাথ `assets/`-এর বাইরে যেতে পারে না।

বিস্তারিত দেখো [টেমপ্লেট ও রিসোর্স](templates-and-assets.nomen)।

## একটি সম্পূর্ণ উদাহরণ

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

`Response::view('@<slug>/<模板>', $数据, 'default')` সাইটের ডিফল্ট লেআউট ব্যবহার করে; প্লাগইন নিজের লেআউট আনতে চাইলে লিখো `'@<slug>/<布局名>'`; skin এখনও সেটিকে ঢাকতে পারে।
