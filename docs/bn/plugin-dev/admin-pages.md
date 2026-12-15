<h1>অ্যাডমিন পেজ</h1>

অ্যাডমিন শেলটি একটি Vue সিঙ্গেল-পেজ অ্যাপ্লিকেশন; প্লাগইনের পেজগুলো এখনও **সার্ভার থেকে ফেরত আসা HTML**: ফ্রন্টএন্ড `/api/admin/plugin/<slug>` থেকে `{title, description, tabs, body}` নেয় এবং `body` প্যানেলে বসায়। তাই প্লাগইনকে Vue জানতে হবে না; শুধু HTML আউটপুট করলেই চলবে।

## রেজিস্ট্রেশন

ম্যানিফেস্টে লিখুন:

```json
"adminPages": {
    "bookmarks": {
        "title": "Bookmarks",
        "description": "Saved links and notes",
        "handler": ["Nomen\\Plugin\\Bookmarks\\AdminPage", "render"],
        "menu": "Bookmarks",
        "ability": "bookmarks.manage",
        "group": "Site",
        "order": 35
    }
}
```

অথবা `boot`-এ কোড লিখুন (সমতুল্য):

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title'       => 'Bookmarks',
    'description' => 'Saved links and notes',
    'handler'     => [AdminPage::class, 'render'],
    'menu'        => 'Bookmarks',
    'ability'     => 'bookmarks.manage',
    'group'       => 'Site',
    'order'       => 35,
]);
```

| ফিল্ড | বিবরণ |
| --- | --- |
| `title` | পেজের নাম, ইংরেজি মূল বাক্য হিসেবে লিখুন; রেন্ডার করার সময় `t()`-এর মধ্য দিয়ে যায় |
| `description` | পেজের নামের নিচের বিবরণ লাইন; একইভাবে `t()`-এর মধ্য দিয়ে যায় |
| `handler` | HTML স্ট্রিং ফেরত দেয় |
| `menu` | স্ট্রিং = মেনু টেক্সট; `false` = মেনুতে আসে না, শুধু `/admin/<slug>` থেকে সরাসরি খোলা যায় |
| `ability` | ঐচ্ছিক। পাতা দেখা ও ডেটা API ডাকার জন্য প্রয়োজনীয় ক্ষমতা (যেমন `bookmarks.manage`); না লিখলে শুধু `admin.access` লাগে। মেনু, `/api/admin/plugin/<slug>` ও কন্ট্রোলার সবই তা দিয়ে আটকানো হয় |
| `group` | সাইডবার গ্রুপের নাম; না লিখলে মূল পেজগুলোর সাথে সমানভাবে দেখানো হয় |
| `order` | যত ছোট, তত সামনে; মূল পেজগুলো 10–30 ব্যবহার করে |

slug-এ শুধু `a-z`, `0-9` ও হাইফেন চলবে; ভুল লিখলে লগে একটি লাইন পড়বে, পাতা নিবন্ধিত হবে না। ফর্ম জমা দেওয়ার POST এন্ডপয়েন্ট নিজে রুট নিবন্ধন করলে একই ক্ষমতার মিডলওয়্যার দিতে হবে, শুধু পাতার API-তে আটকানি দিলে হবে না।

## ট্যাব

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title' => 'Bookmarks',
    'tabs'  => [
        ['id' => 'all',    'label' => 'All',    'handler' => [AdminPage::class, 'all']],
        ['id' => 'drafts', 'label' => 'Drafts', 'handler' => [AdminPage::class, 'drafts']],
    ],
]);
```

`tabs` থাকলে `handler` আর ব্যবহার হয় না। ফ্রন্টএন্ড `?tab=<id>` বদলে আবার JSON নিয়ে আসে ট্যাব বদলাতে, তাই প্রতিটি ট্যাবের handler আলাদাভাবে রেন্ডার করতে পারতে হবে।

## ফর্ম

ফর্মে `data-admin-ajax` যোগ করুন; সাবমিশন শেল নেয়: ফর্মের `action`-এ POST পাঠায়, সফল হলে প্যানেল নিজে থেকেই রিফ্রেশ হয়।

```php
<form method="post" action="/admin/bookmarks/save" data-admin-ajax>
    <?= \Nomen\Src\Csrf::field() ?>
    <label class="a-field">
        <span><?= htmlspecialchars(t('URL')) ?></span>
        <input class="a-input" type="url" name="url" required>
    </label>
    <button class="a-btn a-btn--primary" type="submit"><?= htmlspecialchars(t('Save')) ?></button>
</form>
```

- আগে একটি কনফার্মেশন বক্স দেখাতে চাইলে: `data-admin-confirm="Delete this bookmark?"` (টেক্সট escape হয়, তাই সরাসরি লেখা লিখুন)।
- প্রসেস শেষে কোনো অ্যাডমিন পেজে ফিরতে চাইলে: ফর্মে `<input type="hidden" name="_return" value="admin">` রাখুন, কন্ট্রোলারে নিজে দেখে নিন।
- **CSRF অবশ্যই দিতে হবে**: `Csrf::field()` একটি হিডেন ফিল্ড আউটপুট করে; প্রসেস ফাংশনে `Csrf::verify()`।
- `/admin/...`-এ যাওয়া লিংকগুলো SPA নিয়ে নেয়; বাহ্যিক লিংকে `target="_blank"` যোগ করুন।

## স্টাইল

অ্যাডমিনের নিজস্ব এক সেট ক্লাস আছে, সরাসরি ব্যবহার করুন, আলাদা করে কপি করবেন না:

| ক্লাস | ব্যবহার |
| --- | --- |
| `a-card` | সাদা কার্ড কন্টেইনার |
| `a-table` | টেবিল |
| `a-btn` / `a-btn--primary` / `a-btn--danger` | বাটন |
| `a-input` / `a-select` / `a-textarea` | ফর্ম কন্ট্রোল |
| `a-field` | লেবেল + কন্ট্রোলের র্যাপার |
| `a-tabs` | ট্যাব বার |
| `a-empty` | খালি অবস্থা |

অতিরিক্ত CSS / JS দরকার:

```php
\Nomen\Src\Admin::style('/assets/skins/example/admin.css');
\Nomen\Src\Admin::script('/js/example-admin.js');
```

দুটোই শুধু অ্যাডমিন লেআউটে আউটপুট হয়। পাথগুলো সাইটের রুটের সাপেক্ষে, প্লাগইন ডিরেক্টরির নয়।

## মূল অ্যাডমিন পেজ পরিবর্তন

অ্যাডমিনের প্রতিটি লিস্টে `filter` খোলা থাকে, প্লাগইন ডেটায় কিছু যোগ করতে পারে (মূল ফিল্ডের সেম্যানটিক্স সরানো যায় না):

| হুক | কী পায় | কী যোগ করে |
| --- | --- | --- |
| `admin.menu.items` | সাইডবার মেনু আইটেম | কাস্টম মেনু আইটেম (`pages` রেজিস্ট্রিতে না ঢোকা ধরনের) |
| `admin.dashboard.stats` | ওভারভিউ পেজের পরিসংখ্যান সংখ্যা | সাইটের মানদণ্ড অনুযায়ী বিশেষ অ্যাকাউন্ট বাদ দেওয়া |
| `admin.dashboard.cards` | ওভারভিউ পেজের পরিসংখ্যান কার্ড | প্লাগইনের নিজের কাউন্টার কার্ড |
| `admin.dashboard.online` | অনলাইন ইউজার | অনলাইন লিস্ট ফিল্টার করা |
| `admin.dashboard.recent_logs` | সাম্প্রতিক কার্যকলাপ | সাম্প্রতিক লগ ফিল্টার করা |
| `admin.dashboard.site` | ওভারভিউ পেজের সাইট ইনফো ব্লক | চলমান অবস্থা, ভার্সন ইত্যাদির পরিপূরক |
| `admin.dashboard.news` | ওভারভিউ পেজের নিউজ কার্ড | প্লাগইনের নিজের ঘোষণা / খবর |
| `admin.dashboard.data` | ওভারভিউর পুরো ডেটা | শেষ ভরসা: ফিল্ড বা পেজিনেশন বদলানো |
| `admin.site_health.tests` | সাইট হেলথ টেস্টের তালিকা | প্লাগইনের নিজের হেলথ চেক |
| `admin.users.query` | ইউজার লিস্ট কোয়েরি | `where` / `from` / `order` যোগ করা |
| `admin.users.filters` | ইউজার লিস্ট ফিল্টার অপশন | ফিল্টার অপশন যোগ করা |
| `admin.users.sorts` | ইউজার লিস্ট সর্ট অপশন | সর্টিং পদ্ধতি যোগ করা |
| `admin.users.rows` | ইউজার লিস্টের সারি | প্রতিটি ইউজারে এক কলাম ডেটা যোগ করা |
| `admin.users.data` | ইউজার লিস্টের পুরো ডেটা | শেষ ভরসা: ফিল্ড বা পেজিনেশন বদলানো |
| `admin.user.detail` | ইউজার ডিটেইল payload | ডিটেইল পেজে একটা ব্লক যোগ করা |
| `admin.apps.list` / `admin.apps.detail` | অ্যাপ লিস্ট / ডিটেইল | উপরের মতো |
| `admin.logs.rows` | অ্যাক্টিভিটি লগের সারি | উপরের মতো |
| `admin.settings.data` | সেটিংস পেজের ডেটা | সেটিংস পেজে সেকশন যোগ করা |
| `admin.settings.saved` | সেভ করা সেটিংসের মান | সে অনুযায়ী ডেটাবেজে রাখা বা ক্যাশ মুছে ফেলা |
| `admin.plugin.page.body` | প্লাগইন অ্যাডমিন পেজের HTML | অন্য প্লাগইনের পেজে কিছু যোগ করা (কম ব্যবহৃত) |

### ইউজার লিস্ট কোয়েরি

`admin.users.query` `select`, `from`, `where`, `params`, `order`, `limit`, `offset` এবং `search` / `filter` / `sort` / `page` পায় এবং একই কাঠামো ফেরত দেয়। `where` হল SQL খণ্ডের অ্যারে, `params` হল নামকরণ করা প্লেসহোল্ডার; `from` এবং `order` যেমন আছে তেমনই SQL-এ বসে, নিরাপত্তা প্লাগইন নিজেই নিশ্চিত করে। সম্পর্কিত টেবিল দিয়ে ফিল্টার করতে `EXISTS` ব্যবহার করুন, এক-থেকে-অনেক JOIN দেবেন না, নইলে পেজিনেশনের মোট সংখ্যা দ্বিগুণ হবে। ফিল্টার অপশন `admin.users.filters`-এ যোগ করুন, আর কোয়েরিতে `filter` অনুযায়ী সংশ্লিষ্ট `where` বসান।

### সাইট হেলথ টেস্টের ফরম্যাট

`admin.site_health.tests`-এ যোগ করা প্রতিটি আইটেম:

```php
[
    'id'          => 'myplugin.queue',
    'label'       => t('Queue worker'),
    'status'      => 'recommended',         // good / recommended / critical
    'description' => t('The queue is not running.'),
    'value'       => '0 jobs',
    'links'       => [
        ['label' => t('Queue worker docs'), 'url' => 'https://example.com/queue'],
    ],
]
```

`label` / `description` প্লাগইন নিজে অনুবাদ করে; কোর শুধু শ্রেণিবদ্ধ করে ও দেখায়।

ওভারভিউ পেজের নিউজ আইটেম (`admin.dashboard.news`) `{id, title, date, url, priority, summary}` ব্যবহার করে; `priority`-তে `security` / `critical` / `normal` / `feature` হয়, শুধু ব্যাজের রঙ বদলায়।

`admin.users.rows`-এ ফিল্ড যোগ করার সময় খেয়াল রাখুন: **সংবেদনশীল মান রাখবেন না**; অ্যাডমিনের লিস্ট CSV হিসেবে এক্সপোর্ট হয়।

## একটি সম্পূর্ণ উদাহরণ

```php
namespace Nomen\Plugin\Bookmarks;

use Nomen\Src\Admin;
use Nomen\Src\Csrf;
use Nomen\Src\Response;

final class AdminPage
{
    public static function render(): string
    {
        $rows = Store::all();

        $html = '<div class="a-card">';
        $html .= '<form method="post" action="/admin/bookmarks/save" data-admin-ajax class="a-field">';
        $html .= Csrf::field();
        $html .= '<input class="a-input" type="url" name="url" placeholder="https://" required>';
        $html .= '<button class="a-btn a-btn--primary" type="submit">' . htmlspecialchars(t('Save')) . '</button>';
        $html .= '</form>';
        $html .= '</div>';

        if ($rows === []) {
            return $html . '<p class="a-empty">' . htmlspecialchars(t('Nothing saved yet.')) . '</p>';
        }

        $html .= '<table class="a-table"><thead><tr>';
        $html .= '<th>' . htmlspecialchars(t('URL')) . '</th>';
        $html .= '<th>' . htmlspecialchars(t('Added')) . '</th>';
        $html .= '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $html .= '<tr><td>' . htmlspecialchars($row['url']) . '</td>'
                . '<td>' . htmlspecialchars($row['created_at']) . '</td></tr>';
        }

        return $html . '</tbody></table>';
    }

    public static function save(): void
    {
        Csrf::verify();

        $url = trim((string)($_POST['url'] ?? ''));
        if ($url !== '') {
            Store::add($url);
        }

        Response::json(['success' => true]);
    }
}
```

`save`-এর ঠিকানা `/admin/...` পেজ নয়, একটি সাধারণ POST রুট, `boot`-এ রেজিস্টার করা হয়:

```php
Plugins::route('POST', '/admin/bookmarks/save', [AdminPage::class, 'save'], ['auth', 'admin']);
```

অ্যাডমিন ফর্মের POST টার্গেট যেকোনো ঠিকানা হতে পারে; `data-admin-ajax` শুধু JSON ফেরত দিতে বলে।
