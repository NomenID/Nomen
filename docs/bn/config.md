<h1>কনফিগারেশন ওভারভিউ</h1>

কনফিগারেশন তিনটি স্তরে সাজানো, অগ্রাধিকার উঁচু থেকে নিচু:

```
.env  →  config/installed.php  →  config/*.php-তে লেখা লিটারাল মান
```

`config/app.php` এর মতো ফাইলগুলো প্রথমে `.env` পড়ে; না পেলে `installed.php` পড়ে; দুটোই না থাকলে ফাইলে লেখা ডিফল্ট মান ব্যবহার করে। অ্যাডমিন প্যানেলের «সেটিংস» পেজে যা পরিবর্তন করেন তা ডেটাবেসের `site_settings` টেবিলে যায়, এবং এর অগ্রাধিকার **আগের তিন স্তরের চেয়ে বেশি** (এটি রানটাইম ওভাররাইড)।

## তিন জায়গা কী কী পরিচালনা করে

| অবস্থান | কে পরিবর্তন করে | git-এ যায় কি না |
| --- | --- | --- |
| `.env` | অপারেশন টিম, হাতে | যায় না (`.gitignore` ব্লক করে) |
| `config/installed.php` | ইনস্টলার তৈরি করে, পরে হাতে পরিবর্তন | যায় না (ডিপ্লয়ের সময় বাদ দেওয়া হয়) |
| `config/*.php` | ডেভেলপার / সাইট অ্যাডমিন ডিফল্ট মান বদলান | যায় |
| `config/autoupdate.php` | সাইট অ্যাডমিন আপডেট সোর্স / ব্যাকআপ / সময়সূচি সেট করেন | টেমপ্লেটে যায়; সাইট পরিবর্তিত সংস্করণ আপগ্রেডের সময় রক্ষিত থাকে |
| `config/passwords.php` | পাসওয়ার্ড হ্যাশ অ্যালগরিদম / প্যারামিটার / আপগ্রেড নীতি | টেমপ্লেটে যায়; সাইট পরিবর্তিত সংস্করণ আপগ্রেডের সময় রক্ষিত থাকে |
| অ্যাডমিন প্যানেলের «সেটিংস» | সাইট অ্যাডমিন | ডেটাবেসে যায় |

**আপগ্রেডের সময় `config/installed.php` এবং `.env` বাদ দিন** নইলে আবার ইনস্টল করার সমান হবে; যে সাইট `config/autoupdate.php` পরিবর্তন করেছে সেটিও এটি বাদ দিন (অটো-আপডেট নিজে এটি ওভাররাইট করে না)।

ঐচ্ছিক কনফিগারেশন ফাইলগুলো (`genders.php`, `countries.php`, `consent-age*.php`, `email-policy.php`, `identity-providers.php`, `plugins.php`, `skins.php`, `brand.php`, `autoupdate.php`, `passwords.php`, `assets.php`) **না থাকলে বিল্ট-ইন ডিফল্ট মান ব্যবহার হয়**, কোনো এরর হয় না; `config/app.php` (ডেটাবেস সংযোগসহ) এবং `installed.php` এখনও আবশ্যক।

## সাইটের লোকাল পরিবর্তন: `config/NomenModification.php`

ছোটখাটো পরিবর্তনের জন্য প্লাগইন লিখতে না চাইলে কোডটি এই ফাইলে লিখুন। এটি প্লাগইন লোড হওয়ার পরে চলে, এবং সরাসরি ব্যবহার করা যায় `Nomen\Src\Hooks::add()` ও `Nomen\Src\Nav::add()` — হুক ও নেভিগেশনের ব্যবহার প্লাগইনের মতোই হুবহু। আপগ্রেড এটি ওভাররাইট করে না (অন্য `config/*.php` ফাইলের মতো সাইটের সংস্করণ রক্ষা করে)।

```php
use Nomen\Src\Hooks;

Hooks::add('oauth.scopes', static function (array $scopes): array {
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
});
```

নেভিগেশন আইটেমগুলো কোর নেভিগেশনের আগে নিবন্ধিত হয়; কোরের সাথে একই নামের আইটেমগুলো কোর নিয়ে নেয়। কোর নেভিগেশন আইটেমের লেখা / দৃশ্যমানতা বদলাতে `nav.items` হুক ব্যবহার করুন। এই ফাইলটি রিকোয়েস্টের শুরুতে চলে, তাই এতে আউটপুট, ভারী কাজ বা লগইন অবস্থার ওপর নির্ভরশীল লজিক রাখবেন না।

## আপলোড করা রিসোর্সের জন্য বাহ্যিক ডোমেইন

অ্যাভাটার, অ্যাপ ও সাইন-ইন আইকন এবং অ্যাকাউন্ট পুনরুদ্ধারের সংযুক্তি ডিফল্টভাবে এই সাইটের `/assets/...` ব্যবহার করে। ব্রাউজার যেন এই ফাইলগুলো অন্য ডোমেইন থেকে লোড করে, তা `config/assets.php`-এ কনফিগার করুন:

```php
return [
    'base_url' => 'https://static.example.com',
    'types' => [
        // 'avatars' => 'https://avatars.example.com/u',
    ],
];
```

`base_url` শুধু ডোমেইন বদলায় এবং `/assets/<type>/...` পথ বজায় রাখে; `types` একটি প্রকারের জন্য পুরো প্রিফিক্স প্রতিস্থাপন করে (না দিলে `base_url` ব্যবহৃত হয়)। Nomen শুধু আউটপুট লিংক পরিবর্তন করে; **ফাইলগুলো এখনও এই সাইটেই থাকে**: `public/assets/`-এর অধীনে সংশ্লিষ্ট ফোল্ডারগুলো আপনাকেই সেই ডোমেইনে মিরর, রিভার্স-প্রক্সি বা সিঙ্ক করতে হবে, নতুন আপলোড করা ফাইলসহ, নাহলে 404 আসবে। বাহ্যিক ডোমেইনের জন্য HTTPS সুপারিশ করা হয়: ডিফল্ট CSP `img-src` শুধু `https:` অনুমোদন করে; enforce-এ গেলে http ডোমেইন ব্রাউজার ব্লক করবে। যে অ্যাভাটারগুলো আগে থেকেই `http(s)://` লিংক সেগুলো অপরিবর্তিত থাকে এবং বাহ্যিক ডোমেইন ব্যবহার করে না। প্লাগইন `asset.*` হুক দিয়ে URL বদলাতে পারে; হুক রেফারেন্স দেখুন।

## .env

```env
APP_URL=https://id.example.com
APP_PEPPER=<64টি র্যান্ডম অক্ষর>
APP_DEBUG=0
APP_LANGUAGE=zh-hans

DB_DRIVER=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=nomen
DB_USER=nomen
DB_PASS=<পাসওয়ার্ড>
# SQLite-এর জন্য এই লাইনটি ব্যবহার করুন, driver লিখুন sqlite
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
SMTP_PASSWORD=<পাসওয়ার্ড>
SMTP_FROM_EMAIL=noreply@example.com
SMTP_FROM_NAME=Example
SMTP_ENCRYPTION=tls

DEFAULT_SKIN=nomen-2026
FEATURE_GUARDIANS=0
FEATURE_COUNTRY=0
```

**`.env` CRLF হলেও সমস্যা নেই** (পার্সের সময় trim হয়), তবে মানের মধ্যে কোটেশনের বাইরে স্পেস রাখবেন না।

## installed.php

ইনস্টলার যা লেখে, মোটামুটি:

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
    'pepper' => '<64টি র্যান্ডম অক্ষর>',
    'secret' => '<র্যান্ডম>',
    'smtp'   => ['host' => '', 'port' => 587, 'username' => '', 'password' => '',
                 'from_email' => '', 'from_name' => '', 'encryption' => 'tls'],
];
```

কয়েকটি কী যা সহজেই উপেক্ষিত হয়:

| কী | ব্যাখ্যা |
| --- | --- |
| `app.base_url` | canonical, OAuth `redirect_uri` এবং ইমেইল লিংক সবই এটি ব্যবহার করে — **ডোমেইন বদলালে এখানে বদলাতে হবে** |
| `app.pretty_urls` | `false` হলে `index.php?page=` ব্যবহার হয়; প্রিটি URL কনফিগার না থাকলে এটি সেট করুন |
| `app.features` | `guardians` / `country` দুটি ঐচ্ছিক ফিচার, ডিফল্টে বন্ধ |
| `pepper` | পাসওয়ার্ড হ্যাশিংয়ে অংশ নেয়; **ইউজার থাকার পরে কখনো বদলাবেন না** |
| `redis.db` | একই Redis-এ একাধিক প্রোগ্রাম চালালে প্রতিটি সাইটের জন্য আলাদা db বরাদ্দ করুন |

## config/\*.php

প্রতিটি ফাইলের প্রতিটি কী-এর বিস্তারিত ব্যাখ্যা [কনফিগারেশন রেফারেন্স](config/index.nomen) পেজে আছে। এখানে শুধু কীভাবে বদলাবেন:

```php
// config/brand.php: ডিফল্ট মান বদলানো
'name' => \Nomen\Src\Env::get('BRAND_NAME') ?: ($app['name'] ?? 'Nomen'),
```

এখানে লিটারাল বদলানো শুধু «দুই স্তরই না থাকা» অবস্থাকে প্রভাবিত করে। অ্যাডমিন প্যানেলে আগে সেট করা মান পরে ওভাররাইট হয় না।

## অ্যাডমিন প্যানেলের সেটিংস

অ্যাডমিন প্যানেল ← «সেটিংস» পেজ, `site_settings`-এ লেখা হয়:

| কী | ব্যাখ্যা |
| --- | --- |
| `security.login_2fa` | সাইট-ব্যাপী দুই-ধাপ যাচাইকরণ নীতি |
| `cache.backend` | ক্যাশ ব্যাকএন্ড |
| `api.nomen_api` | সাইট API-র প্রধান সুইচ |
| `homepage.*` | হোমপেজ মোড, শিরোনাম, বাটন, লিংক |
| `login.method_*` | পাঁচটি লগইন পদ্ধতির সুইচ |
| `security.2fa_method_*` | দুই-ধাপ যাচাইকরণ পদ্ধতির সুইচ (`oauth_<slug>` তৃতীয় পক্ষের প্রোভাইডারকে বোঝায়) |

অ্যাডমিন প্যানেলের পরিবর্তন **সাথে সাথে কার্যকর হয়** (পরের রিকোয়েস্টে ডেটাবেস থেকে পড়ে); PHP reload করার দরকার নেই।

## কখন কার্যকর হয়

| কী বদলালেন | কীভাবে কার্যকর হয় |
| --- | --- |
| `.env` / `config/*.php` | পরের রিকোয়েস্ট। opcache চালু ও টাইমস্ট্যাম্প চেক বন্ধ থাকলে PHP-FPM reload করুন |
| অ্যাডমিন প্যানেল সেটিংস | পরের রিকোয়েস্ট |
| ফ্রন্টএন্ড `frontend/` | পুনরায় বিল্ড করুন (`npm run build`); রিলিজ প্যাকেজ থেকে ডিপ্লয় করলে কিছু লাগবে না |
| স্কিন / প্লাগইন | পরের রিকোয়েস্ট |
| nginx | `nginx -t` পাস করার পরে `reload` |

## কনফিগারেশন কার্যকর যাচাই

```bash
# এই সাইটে আসলে যে সংস্করণ চলছে
curl -s https://your-site.example/api/version

# অফিসিয়াল রিলিজ সোর্স (official প্লাগইন; শুধু অফিসিয়াল সাইটেই আছে)
curl -s https://nomenid.org/official-api/releases/latest

# ভার্সন পেজে সাইটের নাম, স্কিন ও ভাষা দেখায়
curl -s https://your-site.example/special/version | grep -o '<title>[^<]*'
```

ভুল কনফিগারের কারণে সাইট চালু না হলে `APP_DEBUG=1` সাময়িকভাবে চালু করুন (**যাচাই শেষে সাথে বন্ধ করুন**), দেখতে পাবেন ঠিক কোন ফাইল কোন লাইনে সমস্যা।

## যেসব জায়গায় ভুল হয়

- **`config/app.php` বদলালেন কিন্তু কার্যকর হলো না**: `.env` বা `installed.php`-এ একই নামের কী আছে, অগ্রাধিকার বেশি।
- **ডোমেইন বদলালেন শুধু nginx-এ**: `base_url` বদলায়নি, তাই লগইন কলব্যাক ও ইমেইল লিংক সব পুরোনো ডোমেইনে।
- **`config('app.pepper')` দিয়ে পাওয়া যায় না**: কনফিগারেশন ফাইলগুলো পুরো `require` করা হয়; কী পড়তে `$config['pepper']` ব্যবহার করুন।
- **`installed.php` আপগ্রেড প্যাকেজে ওভাররাইট হলো**: এটা আবার ইনস্টল করার সমান — ডেটাবেস সংযোগ হবে না, `pepper`-ও বদলে যাবে।

## চেকলিস্ট

- [ ] `.env` এবং `installed.php` দুটোই ব্যাকআপে আছে
- [ ] `base_url` প্রকৃত ঠিকানার সাথে মেলে (https-সহ)
- [ ] `APP_PEPPER` নিরাপদ জায়গায় রাখা আছে
- [ ] প্রোডাকশনে `APP_DEBUG` বন্ধ
- [ ] কনফিগ বদলানোর পরে `/api/version` দিয়ে যাচাই করা হয়েছে
