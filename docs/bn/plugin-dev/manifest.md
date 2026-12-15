<h1>ম্যানিফেস্ট ফিল্ড</h1>

`plugin.json` হলো কঠোর JSON (কোনো `//` মন্তব্য লেখা যায় না — একটি ভুল লাইনই পুরো প্লাগইন লোড হতে বাধা দেয়)। কমপক্ষে `name`, `version` এবং `autoload` / `boot` — এই দুটির মধ্যে অন্তত একটি লাগবে; বাকিগুলো প্রয়োজন অনুযায়ী যোগ করুন।

স্কেলিটনের ম্যানিফেস্ট:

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

## ফিল্ড ওভারভিউ

| ফিল্ড | ধরন | বিবরণ |
| --- | --- | --- |
| `name` | স্ট্রিং | প্রদর্শন নাম, `/special/version`-এ তালিকাভুক্ত |
| `version` | স্ট্রিং | প্লাগইনের নিজস্ব সংস্করণ, মূল সংস্করণের সঙ্গে সম্পর্কহীন |
| `description` | স্ট্রিং | **ইংরেজি উৎস বাক্য হিসেবে লিখুন**; রেন্ডার হলে `t()` দিয়ে যায়; অনুবাদ রাখুন `i18n/<ভাষা>.json`-এ |
| `license` | স্ট্রিং | SPDX শনাক্তকারী, যেমন `Apache-2.0`, `GPL-3.0-only` |
| `author` | অ্যারে | লেখকের নাম, এক বা একাধিক |
| `homepage` | স্ট্রিং | প্লাগইনের পরিচিতি পৃষ্ঠার ঠিকানা, `/special/version`-এ লিংক করা থাকে |
| `requires.Nomen` | স্ট্রিং | সংস্করণ সীমাবদ্ধতা, যেমন `>=1.2.0`, `>=1.5`; পূরণ না হলে পুরো প্লাগইন বাদ যায় |
| `requires.php` | অ্যারে | প্রয়োজনীয় PHP এক্সটেনশন; একটি না থাকলেই বাদ, যেমন `["curl", "fileinfo"]` |
| `autoload` | অবজেক্ট | PSR-4: নেমস্পেস উপসর্গ → ডিরেক্টরি, প্লাগইন রুটের সাপেক্ষে |
| `boot` | অ্যারে | `[ক্লাস, মেথড]`, সব রেজিস্ট্রেশন শেষ হলে একবার কল হয় |
| `hooks` | অবজেক্ট | ইভেন্টের নাম → কলব্যাক, দেখুন [হুক](hooks.nomen) |
| `nomenCode` | অবজেক্ট | ম্যানিফেস্টে NomenCode ট্যাগ / ফাংশন / ডিরেক্টিভ রেজিস্টার করুন |
| `provides` | অবজেক্ট | আপনি যে হুকগুলো চালাবেন → বিবরণ; প্লাগইন slug ও ডট দিয়ে শুরু হতে হবে; দেখুন [নিজের হুক](hooks.md#নিজের-হুক) |
| `specialPages` | অবজেক্ট | `/special/<slug>` পৃষ্ঠা |
| `adminPages` | অবজেক্ট | `/admin/<slug>` পৃষ্ঠা |
| `mounts` | অবজেক্ট | পাবলিক মাউন্ট পয়েন্টের ঘোষণা; অ্যাডমিন প্যানেলের «প্লাগইন মাউন্ট পয়েন্ট» পৃষ্ঠায় পাথ দেখা ও পরিবর্তন করা যায় |
| `requires.plugins` | অবজেক্ট | নির্ভর করা অন্য প্লাগইন, লোডের ক্রম ঠিক করে; না থাকলে লোড হয় না |
| `requires.message` | স্ট্রিং | NomenCode দিয়ে পূর্বশর্ত ব্যাখ্যা করুন; না লিখলে অ্যাডমিন প্যানেল নির্ভরতা অনুযায়ী স্বয়ংক্রিয়ভাবে অবস্থা দেখায় |
| `permissions` | অবজেক্ট | ক্ষমতা (ability) এবং ডিফল্ট অনুমতি ঘোষণা |
| `settings` | অবজেক্ট | সেটিং ফিল্ড ঘোষণা; মূল কোর যাচাই ও সংরক্ষণ করে |
| `assets` | অবজেক্ট | ডিপেন্ডেন্সি ও পৃষ্ঠা শর্তসহ স্টাইল / স্ক্রিপ্ট ঘোষণা |
| `schedule` | অবজেক্ট | নির্ধারিত কাজ ঘোষণা |
| `lifecycle` | অবজেক্ট | সক্রিয় / নিষ্ক্রিয় / আপগ্রেড / আনইনস্টল কলব্যাক |

## requires-এর দুটি ধরন

```json
"requires": {
    "Nomen": ">=1.5.0",
    "php": ["curl", "fileinfo", "gd"]
}
```

সংস্করণ তুলনা PHP-এর `version_compare` ব্যবহার করে; `>=`, `<`, `^` — সব লেখাই চলে। quick-build সংস্করণ নম্বরে (`1.5.0+qb.20261112`) তুলনার আগে `+`-এর পরের অংশ বাদ দেওয়া হয়, তাই qb সংস্করণের বিরুদ্ধে ডেভেলপ করলে সীমাবদ্ধতা বদলাতে হয় না।

**শর্ত পূরণ না হলে প্লাগইন কোনো ত্রুটি পৃষ্ঠা দেখায় না** — শুধু `error_log`-এ একটি লাইন লেখে, আর `php bin/nomen plugins list` দেখায় `সক্রিয় নয়` বা `সক্রিয় কিন্তু লোড ব্যর্থ`। প্লাগইন «কাজ করছে না» ভাবলে এখান থেকে শুরু করুন।

## autoload

```json
"autoload": {
    "Nomen\\Plugin\\Example\\": "src/"
}
```

উপসর্গ অবশ্যই `\\` দিয়ে শেষ হবে (JSON-এ escape করা ব্যাকস্ল্যাশ)। ক্লাস `Nomen\Plugin\Example\Hooks` ম্যাপ হয় `src/Hooks.php`-এ। ফাইলের নাম ও ক্লাসের নাম হুবহু মেলাতে হবে, বড়-ছোট হাতের অক্ষরসহ — Linux বড়-ছোট হাতের অক্ষরে সংবেদনশীল, আর Windows-এর ছোট হাতের টেস্ট প্রতারণা করে।

একটি প্লাগইন একাধিক উপসর্গ রেজিস্টার করতে পারে, বা এমন একটি লিখতে পারে যার `src/` ডিরেক্টরিই লাগে না (খাঁটি হুক ফাংশন `boot`-এর ভিতরে লেখা)।

## boot

```json
"boot": ["Nomen\\Plugin\\Example\\Plugin", "boot"]
```

রেজিস্ট্রেশনের ক্রম: `autoload` → `hooks` → `provides` (শুধু নিবন্ধন) → `specialPages` → `adminPages` → `mounts` → **`boot`**। তাই `boot`-এর ভিতরে আগে রেজিস্টার করা সবকিছু সরাসরি ব্যবহার করা যায়, কিন্তু হুকের ভিতরের কোড ধরে নিতে পারে না যে `boot` ইতিমধ্যে চলে গেছে (`boot` সবশেষে চলে)।

`boot` উপযুক্ত যেখানে: রাউট রেজিস্টার (`Plugins::route()`), অ্যাডমিন পৃষ্ঠা রেজিস্টার (`Admin::page()`), কমান্ড রেজিস্টার (`Plugins::command()`), ক্যাশ ড্রাইভার রেজিস্টার (`Cache::registerDriver()`)।

অনুপযুক্ত যেখানে: ডেটাবেস কোয়েরি, মেইল পাঠানো, লগ লেখা। প্রতিটি রিকোয়েস্টে `boot` চলে।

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

- ঠিকানা হলো `/special/<slug>`; এখানে slug-ই সেই কী।
- `title` ইংরেজি উৎস বাক্য হিসেবে লিখুন, রেন্ডার হলে `t()` দিয়ে যায়।
- `access` হতে পারে `public`, `auth`, `admin`, অথবা `can:bookmarks.manage` (একাধিক হলে `can:a|b`)। `admin`-এর জন্য লগইন ও অ্যাডমিন হওয়া লাগে; `can:`-এর জন্য লগইন ও সেই ক্ষমতা থাকা লাগে; নইলে লগইন পাতায় 302 বা 403।
- `handler` একটি HTML স্ট্রিং ফেরত দেয়; কোর তা বিশেষ পৃষ্ঠার শেলে বসায় (`templates/special.php`)।

বিস্তারিত দেখুন [পৃষ্ঠা ও রাউট](pages-and-routes.nomen)।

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

- `menu` স্ট্রিং হলে তা মেনু টেক্সট; `false` হলে মেনুতে আসে না (শুধু `/admin/<slug>`-এ সরাসরি পাওয়া যায়)।
- `ability` হলো পাতা দেখা ও ডেটা API ডাকার ক্ষমতা; না লিখলে শুধু `admin.access` লাগে। মেনু, পাতার API ও কন্ট্রোলার সবই তা দিয়ে আটকানো হয়।
- `group` হলো সাইডবার গ্রুপের নাম; না লিখলে পৃষ্ঠাটি কোর পৃষ্ঠাগুলোর পাশে ফ্ল্যাট থাকে।
- `order` যত ছোট, তত সামনে।

বিস্তারিত দেখুন [অ্যাডমিন পৃষ্ঠা](admin-pages.nomen)।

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

মাউন্ট পয়েন্ট হলো **পাবলিক এন্ট্রি পয়েন্টের ঘোষণা**, রাউট নয়। এর কাজ: অ্যাডমিন প্যানেলের «প্লাগইন মাউন্ট পয়েন্ট» পৃষ্ঠায় দেখা যায় প্লাগইন কোন ঠিকানা দখল করেছে, সাইটের মালিক পাথ বদলাতে পারেন; বদলানো হলে `config/plugins/<slug>.json`-এ লেখা হয় এবং প্লাগইন `Plugins::config()` দিয়ে আবার পড়ে।

```php
$base = \Nomen\Src\Plugins::mountUrl('example');
```

আসল রাউটগুলো অবশ্যই `boot`-এ `Plugins::route()` দিয়ে রেজিস্টার করতে হবে, পাথ `mountUrl()` থেকে নেবেন — হার্ডকোড করবেন না।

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

- স্টার্টআপে এই টেবিল অনুযায়ী সাজানো হয়; নির্ভর করা প্লাগইন আগে লোড হয়।
- নির্ভরতা ইনস্টল নেই, সক্রিয় নেই বা সংস্করণ পূরণ হয় না — মানে **এই প্লাগইন একদম লোড হয় না**; কারণ `error_log` ও `plugins list`-এ দেখা যায়।
- সীমাবদ্ধতার লেখা `requires.Nomen`-এর মতো: `>=1.4`, `^1.4`, `~1.4.2`; খালি স্ট্রিং মানে যেকোনো সংস্করণ।
- «থাকলে চলে, না থাকলেও চলে» ধরনের ইন্টিগ্রেশন এখানে লিখবেন না; `class_exists` / হুক দিয়ে বিচার করুন।

## requires.message

ঐচ্ছিক, এক টুকরা NomenCode যা ব্যাখ্যা করে কেন এই প্লাগইনগুলো দরকার। অ্যাডমিন `/special/plugins` পৃষ্ঠা এটিকে বর্ণনামূলক টেক্সট হিসেবে রেন্ডার করে; না লিখলে: নির্ভরতা থাকলে অবস্থার লেবেল দেখায় (সক্রিয় / ইনস্টল নয় / সংস্করণ অনেক পুরনো / লোড ব্যর্থ), নির্ভরতা না থাকলে «কোনো পূর্বশর্ত প্লাগইন নেই» দেখায়।

```json
"requires": {
    "Nomen": ">=1.16.0",
    "plugins": {
        "pages": ">=2.0"
    },
    "message": "需要 {link:plugin:pages|Pages} 2.0 或更新的版本才能记录页面历史。"
}
```

`message` ইংরেজি উৎস বাক্য হিসেবে লিখুন, রেন্ডারের আগে `t()` দিয়ে যায়; অনুবাদ করতে পুরো বাক্যটি (`{}` সিনট্যাক্সসহ) প্লাগইনের নিজের `i18n/<ভাষা>.json`-এ কপি করুন। সিনট্যাক্স দেখুন [NomenCode](../nomencode.nomen)।

## nomenCode

কোর না বদলে প্লাগইন নিজের NomenCode সিনট্যাক্স রেজিস্টার করতে পারে। ইনস্টল, সক্রিয় ও অটোলোড হয়ে গেলে কোর এই টেবিল থেকে রেজিস্টার করে:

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

- `tags`: `{ref}...{/ref}`, কলব্যাক `($inner, $context)`।
- `functions`: `{references}` / `{references:আর্গুমেন্ট|আর্গুমেন্ট}`, কলব্যাক `($args, $context)`।
- `directives`: `@cite|...`, মান `NomenCode::registerDirective()`-এর অপশনের মতো; খালি ব্যবহারের জন্য `"bare": true` লিখুন।
- কলব্যাক স্ট্রিং ফেরত দিলে তা প্লেইন টেক্সট হিসেবে escape হয়; `['html' => ...]` ফেরত দিলে হুবহু আউটপুট হয়।
- `boot`-এ সরাসরি `NomenCode::registerTag()` / `registerFunction()` / `registerDirective()` কলও করতে পারেন; ফলাফল একই। সিনট্যাক্স দেখুন [NomenCode](../nomencode.nomen)।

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

- ক্ষমতার নামে ছোট হাতের অক্ষর, সংখ্যা ও ডট; প্লাগইন উপসর্গ (`bookmarks.`) রাখার পরামর্শ দেওয়া হয়, যেন কোর বা অন্য প্লাগইনের সঙ্গে নাম বাধে না।
- `label` / `description` ডিকশনারি কী, রেন্ডার হলে `t()` দিয়ে যায়।
- `defaults` শুধু সেই ফাঁকা জায়গা পূরণ করে যেখানে কেউ কিছু বলেনি: অ্যাডমিনে লেখা নিয়ম ও `config/permissions.php` — দুটোই এটিকে টপকে যায়। প্লাগইন আপগ্রেডে ডিফল্ট বদলালেও সাইটের মালিকের পরিবর্তন নীরবে ফেরত যায় না।
- রায় এখনও শুধু ক্ষমতার ভিত্তিতে: রুট মিডলওয়্যারে `['can:bookmarks.manage']`, বা কোডে `Gate::can('bookmarks.manage')` লিখুন। যেকোনো ক্ষমতার জন্য `Gate::canAny()` / `Gate::userCanAny()` বা মিডলওয়্যার `can:a|b` ব্যবহার করুন।
- মালিকানা রায় `boot`-এ `Permissions::register('bookmarks.edit', [...], $checker)` দিয়ে, বা সরাসরি `Permissions::owns()` দিয়ে হয়।
- `gate.groups` ফিল্টার হুক বাহ্যিক উৎস অনুযায়ী ব্যবহারকারীর গ্রুপ যোগ বা বাদ দিতে পারে; `permissions.changed` নিয়ম, ভূমিকা, কাস্টম গ্রুপ ও সদস্যপদ বদলানোর পর চালু হয়, ক্যাশ পরিষ্কার বা বাহ্যিক সিস্টেমের সাথে সিঙ্কের জন্য। দুটোই শুধু সার্ভার-সাইড প্লাগইন কোডে ব্যবহার করুন।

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

| কী | বিবরণ |
| --- | --- |
| `type` | `string` / `text` / `bool` / `int` / `float` / `enum` / `list` / `url` / `email` |
| `default` | কোনো মান সংরক্ষিত না থাকলে এটি ব্যবহৃত হয়; অবৈধ মান টাইপের ডিফল্টে ফিরে যায় ও লগ হয় |
| `label` / `description` | ডিকশনারি কী |
| `required` | খালি জমা দিলে সংরক্ষণ প্রত্যাখ্যান করে |
| `secret` | অ্যাডমিন এক্সপোর্টে ফেরত দেখানো হয় না; শুধু মাস্ক দেখায় |
| `min` / `max` | সংখ্যা ফিল্ডের পরিসর |
| `max_length` | স্ট্রিং ছেঁটে ফেলার দৈর্ঘ্য |
| `pattern` | স্ট্রিংকে যে রেজেক্স মেলাতে হবে, যেমন `/^[a-z0-9-]+$/` |
| `options` | `enum`-এর প্রার্থী মান |

মান থাকে `config/plugins/<slug>.settings.json`-এ, প্লাগইন ডিরেক্টরিতে নয়, তাই প্লাগইন আপগ্রেডে এগুলো মুছে যায় না। পড়া ও লেখা:

```php
use Nomen\Src\PluginSettings;

$endpoint = PluginSettings::get('bookmarks', 'endpoint');

$data = PluginSettings::export('bookmarks');

$result = PluginSettings::save('bookmarks', $_POST);
// ['ok' => true, 'saved' => ['endpoint'], 'errors' => []]
```

কমান্ড লাইন দিয়েও বদলানো যায়:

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

- পাথ প্লাগইনের `assets/` ডিরেক্টরির সাপেক্ষে; `styles` শুধু `.css` নেয়, `scripts` শুধু `.js`।
- `deps` একই ধরনের আরেকটি ফাইলের দিকে ইঙ্গিত করে ক্রম নিশ্চিত করে; ভুল লিখলে শুধু লগ হয়, রিসোর্স হারায় না।
- `when` একটি পাথ ওয়াইল্ডকার্ড, `*` যেকোনো অক্ষর মেলে; না লিখলে পুরো সাইটে লোড হয়। `/admin*` একসাথে `/admin` ও `/admin/users` মেলে।
- `priority` যত ছোট, তত আগে আউটপুট; তুলনা হয় শুধু যাদের মধ্যে নির্ভরতা নেই এমন রিসোর্সের।
- `boot`-এ `Plugins::style()` / `Plugins::script()` দিয়ে ডাইনামিক রেজিস্ট্রেশনও চালিয়ে যেতে পারেন; দুটো একীভূত ও ডিডুপ্লিকেট হয়।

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

- ডট নেই এমন টাস্ক আইডিতে স্বয়ংক্রিয়ভাবে `<slug>.` উপসর্গ যোগ হয়; `every` সেকেন্ডে, সর্বনিম্ন 30।
- `daily_at` সাইটের টাইমজোনের `HH:MM` ব্যবহার করে; এটি বা `every` — যেকোনো একটি।
- টাস্ক অ্যাডমিন সেটিং পৃষ্ঠার টাস্ক তালিকায় দেখা যায় এবং `php bin/nomen schedule run` দিয়েও চলে।
- আরও নিয়ন্ত্রণ লাগলে (ডাইনামিক রেজিস্ট্রেশন, শর্তসাপেক্ষ টাস্ক) `schedule.tasks` হুক ব্যবহার করা যায়।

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

- শুধু `php bin/nomen plugins enable/disable/upgrade/uninstall` থেকে চলে; সাধারণ রিকোয়েস্ট এগুলো স্পর্শ করে না।
- ক্রম: মাইগ্রেশন → `install` (শুধু প্রথমবার) → `enable`। `enable` একটি আর্গুমেন্ট পায় যা বলে এটি প্রথম ইনস্টল কি না।
- `upgrade($from, $to)` শুধু ম্যানিফেস্ট সংস্করণ বদলালে কল হয়; `uninstall($purge)`-এর `$purge` মানে সাইটের মালিক সাইট কনফিগ মুছে ফেলতে চেয়েছেন।
- কলব্যাকে এক্সেপশন উঠলে সক্রিয় / নিষ্ক্রিয় থেমে যায়; `enabled` তালিকা লেখা হয় না।
- বিস্তারিত ও রোলব্যাক দেখুন [জীবনচক্র](lifecycle.nomen)।

## সাধারণ ভুল

| লক্ষণ | কারণ |
| --- | --- |
| প্লাগইন তালিকায় `সক্রিয় কিন্তু লোড ব্যর্থ` দেখায়, লগ বলে «কলযোগ্য নয়» | `hooks`-এ ক্লাস বা মেথডের নাম ভুল লেখা, বা `autoload` উপসর্গ `namespace`-এর সঙ্গে মেলে না |
| পরিবর্তন কাজ করছে না | ফাইল আছে, কিন্তু `enabled`-এ যোগ করা হয়নি; বা opcache রিফ্রেশ হয়নি |
| `plugin.json`-এ `specialPages` লেখা আছে অথচ 404 | কী-এর বড়-ছোট হাতের অক্ষর ঠিক থাকলে দেখুন `handler` কলযোগ্য কি না; বিশেষ পৃষ্ঠার slug ছোট হাতের অক্ষরে মেলে |
| চীনা সাইটে বিবরণ এখনও ইংরেজি | `i18n/zh-hans.json`-এ এন্ট্রি নেই; `description`-এর কী হলো ইংরেজি উৎস বাক্যটিই |

কনফিগ / এনভায়রনমেন্ট ভেরিয়েবল পড়ার সময়, যেখানে 0 বৈধ মান (যেমন সুইচের উপরের সীমা), সেখানে **`?:` ফলব্যাক দেবেন না** — PHP-তে `"0"` falsy, তাই ইউজারের সেট করা 0 নীরবে ডিফল্টে ফিরে যায়, কোনো ত্রুটিই দেখা যায় না। অ্যারের জন্য `??` ব্যবহার করুন, এনভায়রনমেন্ট ভেরিয়েবলের জন্য স্পষ্ট খালি-হওয়া পরীক্ষা:

```php
$max = (int)(\Nomen\Src\Env::get('EXAMPLE_MAX') ?: ($config['max'] ?? 64));

$env = \Nomen\Src\Env::get('EXAMPLE_MAX');
$max = ($env !== false && $env !== '') ? (int)$env : (int)($config['max'] ?? 64);
```
