<h1>হুক</h1>

হুক হল কোর ইচ্ছা করে খোলা জায়গা, দুই ধরনের: `run` মানে «কিছু ঘটেছে, জানিয়ে দেওয়া», `filter` মানে «এই মানটা তুমি এখনও বদলাতে পারো»।

**পাসওয়ার্ড যাচাই, টু-ফ্যাক্টর ভেরিফিকেশন, রিকভারি রিভিউ — এই «যেতে পারবে কি না» সিদ্ধান্তগুলো এখনও কোরই নেয়**, প্লাগইন ব্যবহারকারীর হয়ে যাচাই এড়িয়ে যেতে পারে না। IP, ডিভাইস, রিস্ক স্কোর অনুযায়ী ঠিক করতে চাইলে «এই লগইনটা আগে আটকানো দরকার কি না», ব্যবহার করুন `auth.login.pre` / `auth.register.pre`: এগুলো শুধু অনুমতি দিতে, ব্লক করতে বা একবার হিউম্যান ভেরিফিকেশন চাইতে পারে; পাসওয়ার্ড পায় না, দ্বিতীয় ফ্যাক্টরও বাইপাস করতে পারে না।

## দুটি অর্থ

|  | কলব্যাক যা পায় | কলব্যাক যা ফেরত দেয় | কে প্রভাবিত হয় |
| --- | --- | --- | --- |
| `run` | ইভেন্ট প্যারামিটার | `null` / `true` মানে চালিয়ে যাওয়া, `false` মানে থামানো | শুধু পরের কলব্যাকগুলো |
| `filter` | বর্তমান মান + কনটেক্সট প্যারামিটার | `null` মানে বদলানো না, অন্য মান প্রতিস্থাপন করে | কোর যা পায় |

`run`-এর কলব্যাক **শুধু `null`, `true` বা `false` ফেরত দিতে পারে**। অ্যারে, স্ট্রিং ইত্যাদি অন্য কোনো মান দিলে `UnexpectedValueException` ছড়াবে এবং পুরো রিকোয়েস্ট 500 হয়ে যাবে — এটাই সবচেয়ে সহজে লাগে এমন ফাঁদ, `return $this->log(...)` এমন লেখা ভুল।

`run` ইভেন্টগুলো ডিফল্টভাবে বাধা দেওয়া যায় (প্রথম কলব্যাক `false` ফেরত দিলে পরের সব কলব্যাক থেমে যায়)। `abortable: false` হিসেবে ঘোষিত ইভেন্টে `false` ফেরত দিলে সরাসরি `RuntimeException` ছড়াবে।

## ম্যানিফেস্টে নিবন্ধন

তিন রকমের লেখা, প্রায়োরিটি ডিফল্ট 10, সংখ্যা যত ছোট তত আগে চলে:

```json
"hooks": {
    "auth.notice": ["Nomen\\Plugin\\Example\\Hooks", "notice"],

    "user.registered": [
        ["Nomen\\Plugin\\Example\\Hooks", "sendWelcome"],
        ["Nomen\\Plugin\\Example\\Hooks", "syncProfile"]
    ],

    "userinfo.claims": [
        {"handler": ["Nomen\\Plugin\\Example\\Hooks", "addClaims"], "priority": 5}
    ]
}
```

কোডেও লেখা যায় (`boot`-এর ভিতরে):

```php
use Nomen\Src\Hooks;

Hooks::add('user.login.succeeded', [Hooks::class, 'onLogin'], 10);
```

ম্যানিফেস্টে যা প্রকাশ করা যায় তা কোডে লেখার দরকার নেই: কোডে রেজিস্ট্রেশন খুঁজে পাওয়া কঠিন, সমস্যা খুঁজতে গেলে দুই জায়গা দেখতে হয়।

## অন্যের কলব্যাক সরানো / বদলানো

প্লাগইনগুলোর একে অপরের কোড বদলাতে হবে না; যে পরে লোড হয় সে অন্যের লাগানো জিনিস সরিয়ে ফেলতে পারে:

```php
use Nomen\Src\Hooks;

// 按回调摘，不管当时用的什么优先级
Hooks::remove('auth.notice', [SiteNotice::class, 'notice']);

// 只摘某个优先级上的
Hooks::remove('nav.items', [Plugin::class, 'items'], Hooks::LATE);

// 整个事件清空
Hooks::removeAll('homepage.sections');
```

`remove()` ফেরত দেয় আসলে সরানো হয়েছে কি না। অ্যালিয়াস (`Hooks::alias()`) দিয়ে নিবন্ধিত পুরনো নামগুলো একসাথে হিসাব হয়, দুই জায়গাতেই সরাতে হয় না।

কোরের আচরণ বদলাতে `Hooks::EARLY`-এ নিজের ইমপ্লিমেন্টেশন লাগান, তারপর `remove()` দিয়ে কোরের সেই কলব্যাকটা সরান। কোর কলব্যাকের উৎস `core` হিসেবে চিহ্নিত হয়, `php bin/nomen hooks` দিয়ে দেখা যায় প্রতিটি ইভেন্টে কে কে আছে।

প্রায়োরিটি কনস্ট্যান্ট: `Hooks::EARLY` (5), `Hooks::DEFAULT_PRIORITY` (10), `Hooks::LATE` (20)। সংখ্যা সরাসরি লেখাও চলে।

## কলব্যাকের ভিতরে কনটেক্সট যাচাই

```php
Hooks::add('pages.rendered', static function (string $html): string {
    if (Hooks::doing('pages.rendered')) {
        // 自己触发的，别再嵌套一遍
    }

    // 这个事件在这次请求里第几次跑；做「只处理第一次」很方便
    if (Hooks::did('pages.rendered') > 1) {
        return $html;
    }

    return $html . '<footer>...</footer>';
});
```

- `Hooks::did($event)`: বর্তমান রিকোয়েস্টে ট্রিগার হওয়ার সংখ্যা, বাধা দেওয়া বারসহ।
- `Hooks::doing($event)`: এই ইভেন্টের কলব্যাক স্ট্যাকের ভিতরে আছি কি না (নেস্টেড ট্রিগারে কাজে লাগে)।
- `Hooks::current()`: বর্তমানে চলমান ইভেন্টের নাম; কলব্যাকের বাইরে `null` ফেরত দেয়।

## all: সব ইভেন্ট দেখা যায় এমন একটি হুক

ডিবাগ, ট্র্যাকিং, স্ট্যাটিস্টিক্সের জন্য এক এক করে ইভেন্টে লাগাতে হয় না:

```php
Hooks::add('all', static function (string $event, array $args): void {
    error_log('[hook] ' . $event);
}, 1);
```

এটা প্রতিটি ইভেন্ট ট্রিগারের আগে কল হয়, ইভেন্টের নাম এবং প্যারামিটার অ্যারে পায়। **রিটার্ন ভ্যালু সবসময় উপেক্ষা করা হয়**, বাধাও দেওয়া যায় না — মান বদলাতে চাইলে এখনও নির্দিষ্ট ইভেন্টে লাগাতে হবে। `all` নিজে আর `all` ট্রিগার করে না, রিকার্শন হয় না।

## filter লেখার নিয়ম

প্রথম প্যারামিটার হল বর্তমান মান, পরের প্যারামিটারগুলো হল কনটেক্সট:

```php
final class Hooks
{
    /** @param array<string,mixed> $claims */
    public static function addClaims(array $claims, array $user, array $scopes): array
    {
        if (in_array('profile', $scopes, true)) {
            $claims['team'] = 'docs';
        }

        return $claims;
    }
}
```

`null` ফেরত দিলে মানে বদলানো হয় না। «অন্যরা আগে বদলাক, আমি শেষে গুছিয়ে নেব» চাইলে `priority` বড় করে লিখুন।

**`filter`-এর রিটার্ন ভ্যালু হুবহু ব্যবহার করা হয়**, তাই `meta.tags`, `layout.head` এই ধরনের হুকে স্ট্রিং ঢোকালে ভিতরের ইউজার ইনপুট নিজে escape করতে হবে: `htmlspecialchars()`।

## কিছু সাধারণ ব্যবহার

### `auth.notice` / `homepage.sections`: পেজে কিছু ঢোকানো

```php
public static function notice(string $html): string
{
    if ($html !== '') {
        return $html;                       // 别人已经写了，不覆盖
    }

    return '<p class="notice">' . htmlspecialchars(t('Scheduled maintenance on Sunday.')) . '</p>';
}
```

`auth.notice` লগইন ও রেজিস্ট্রেশন পেজের হেডারের নিচে থাকে, PHP এবং Vue দুই রেন্ডার পাথেই কাজ করে, «নোটিশ লাগানোর» সবচেয়ে সহজ জায়গা। `homepage.sections` একটা অ্যারে, HTML খণ্ডের অ্যারে ফেরত দেয়, ডিফল্ট হোমপেজের বডিতে যুক্ত হয়।

### `nav.items`: নেভিগেশনে লিংক যোগ করা

```php
/** @param array<int,array<string,string>> $items */
public static function nav(array $items, ?int $userId): array
{
    if ($userId === null) {
        return $items;
    }

    $items[] = [
        'key'   => 'bookmarks',
        'href'  => '/bookmarks',
        'label' => t('Bookmarks'),
        'icon'  => 'file',
    ];

    return $items;
}
```

PHP লেআউট এবং Vue শেল দুই জায়গাতেই এই ফলাফল ব্যবহার করে, একবার যোগ করলেই দুদিকে থাকে। `href` অবশ্যই সাইটের ভিতরের ঠিকানা বা সম্পূর্ণ অ্যাবসলিউট ঠিকানা হতে হবে।

### `user.registered` / `user.login.succeeded`: নিজের একটা নোট রাখা

```php
public static function registered(int $userId, string $username, ?string $email): void
{
    error_log("[example] 新用户 {$userId}");
}
```

`run`-এর কলব্যাকের **কোনো রিটার্ন মান না থাকলে** মানে `null` ফেরত দেয়, `return true;` ছাড়া অন্য কোনো এক্সপ্রেশন লিখবেন না।

### `meta.tags`: meta ট্যাগ যোগ করা

```php
/** @param array<string,string> $tags */
public static function tags(array $tags, string $layout): array
{
    $tags['og:image'] = 'https://example.com/card.png';
    $tags['robots'] = 'index,follow';

    return $tags;
}
```

`og:` দিয়ে শুরু হওয়া কীগুলো `property` হিসেবে আউটপুট হয়, বাকিগুলো `name` হিসেবে। মানগুলো একবার escape হয়।

### `oauth.authorize.quick`: কনফার্মেশন পেজ এড়িয়ে যাওয়া

এটা একটা প্রোডাক্ট স্ট্র্যাটেজি হুক, প্রথম প্যারামিটার হিসেবে `null` পায়:

```php
public static function quick(?string $decision, int $userId, array $client, array $scopes): ?string
{
    if ((int)$client['developer_id'] !== 1) {
        return null;                       // 不是第一方应用，走普通确认流程
    }

    return 'example-quick-login';          // 非空 = 免确认，回调地址会带 spicallogin=<这个值>
}
```

ফেরত দেওয়া স্ট্রিংটা `spicallogin` প্যারামিটার হিসেবে ইন্টিগ্রেটরকে পাঠানো হয়, তাই ভিতরে ইউজারের তথ্য রাখবেন না। সিদ্ধান্তের লজিক নিজে পরিষ্কার লিখতে হবে, ডিফল্ট `null` ফেরত দেওয়াই সবচেয়ে নিরাপদ।

আগে থেকে অনুমোদিত অ্যাপ সরাসরি রিডিরেক্ট হয় (ব্যবহারকারী আগে সম্মতি দিয়েছিল); এখনও অনুমোদিত নয় এমনগুলো প্রথমে একটি মাঝের পেজ (টিক মার্ক অ্যানিমেশন) দেখিয়ে তারপর অটো সাবমিট করে, মাঝের পেজে `spicallogin` থাকে না, যাতে ইন্টিগ্রেটর আরেকবার প্রম্পট না দেখায়।

### `oauth.authorize.quick.settings`: মাঝের পেজের সেটিংস এন্ট্রি

মাঝের পেজে একটা লাইন আছে — «যেকোনো সময় সেটিংসে গিয়ে কুইক লগইন বন্ধ করা যায়», এই হুক ঠিক করে লিংকটা কোথায় যাবে:

```php
public static function quickSettings(mixed $url, int $userId, array $client): string
{
    return '/special/quick-login';         // 只接受站内路径；空串 = 不显示链接
}
```

শুধু `oauth.authorize.quick` কুইক লগইন অনুমোদন করলে এবং মাঝের পেজ রেন্ডার করতে হলে ট্রিগার হয়। কোরের ভিতরে কোনো প্লাগইনের সেটিংস পেজ ঠিকানা হার্ডকোড করা নেই।

### `oauth.scopes`: প্লাগইন নিজের scope যোগ করা

সম্পূর্ণ «scope =\> অথরাইজেশন পেজের বর্ণনা» টেবিল ফেরত দেয়। কোরে `openid` / `profile` / `email` / `gender` / `birthdate` / `bot.keys` বিল্ট-ইন আছে, প্লাগইন নিজের এন্ট্রি যোগ করলেই হয়; অথরাইজেশন পেজ, অ্যাপ রেজিস্ট্রেশন এবং OIDC ডিসকভারি ডকুমেন্ট সব একসাথে পড়ে:

```php
/** @param array<string,string> $scopes */
public static function scopes(array $scopes): array
{
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
}
```

scope শুধু «পাওয়া যাবে কি না» দেখে; ডেটা নিজে `userinfo.claims` (`/api/userinfo`) বা `oidc.claims` (id\_token)-এ যোগ করতে হবে। অ্যাপের পাশে রেজিস্ট্রেশনের সময়ও এই scope টিক দেওয়া লাগবে, নইলে অথরাইজেশন রিকোয়েস্টে সেটা বাদ পড়ে যায়।

## লগইন / রেজিস্ট্রেশন রিস্ক কন্ট্রোল: `auth.login.pre` / `auth.register.pre`

এই দুটো «আটকানো» হুক, একটা অ্যারে ফেরত দেয়:

| কী | বর্ণনা |
| --- | --- |
| `decision` | `allow` (অনুমতি), `block` (ব্লক), `challenge` (হিউম্যান ভেরিফিকেশন চাওয়া), `degraded` (নির্ভরশীল সার্ভিস অপ্রাপ্ত) |
| `message` | ব্যবহারকারীকে দেখানো প্রস্তুত টেক্সট; ফাঁকা রাখলে কোরের বিল্ট-ইন ফলব্যাক টেক্সট ব্যবহৃত হয় |
| `payload` | শুধু AJAX ফেইল রেসপন্সে যুক্ত হয়, ফ্রন্টএন্ড নিজে হ্যান্ডেল করবে (যেমন প্রুফ-অফ-ওয়ার্ক ট্রিগার করা) |

```php
public static function screenLogin(array $screen, array $context): array
{
    if ($context['method'] !== 'password') {
        return $screen;                    // 只管密码登录，其它入口放行
    }

    if (risk_ok($context['ip'])) {
        return $screen;                    // decision 仍是 allow
    }

    return [
        'decision' => 'block',
        'message'  => '登录尝试被拒绝，请稍后再试',
        'payload'  => ['reason' => 'risk'],
    ];
}
```

`auth.login.pre` পাসওয়ার্ড, ইমেইল ভেরিফিকেশন কোড এবং থার্ড-পার্টি লগইন কভার করে; `auth.register.pre` কোরের রেজিস্ট্রেশন পেজ এবং থার্ড-পার্টির প্রথম অ্যাকাউন্ট তৈরিও কভার করে। `context`-এ থাকে `identifier`, `accounts` (শুধু `id` / `username` / `email`), `ip`, `user_agent`, **পাসওয়ার্ড থাকে না**। `challenge` ফেরত দিলে এই ক্লায়েন্টের পরের চেষ্টায় ইমেজ ক্যাপচা লাগবে।

রিস্ক কন্ট্রোল সার্ভিস নিজে অপ্রাপ্ত হলে স্পষ্ট একটা স্ট্র্যাটেজি বেছে নিন: `allow` (অনুমতি) বা `degraded` (ব্লক করে সার্ভিস অপ্রাপ্ত জানানো) ফেরত দিন। এক্সেপশন হুকের বাইরে ছড়াতে দেবেন না — তাতে সবার লগইন 500 হয়ে যাবে।

ফেইল কাউন্ট রেকর্ড করতে বা রিস্ক কন্ট্রোলের ফলাফল জানাতে `auth.login.failed` (`message, userId, context`) ব্যবহার করুন। লগইন সফল হলে `user.login.succeeded`, রেজিস্ট্রেশন সফল হলে `user.registered`।

`auth.page` (`page, context`) লগইন / রেজিস্ট্রেশন / টেম্পোরারি কী পেজ রেন্ডারের আগে ট্রিগার হয়, ডিভাইস কুকি সেট করা বা চ্যালেঞ্জ স্টেট প্রি-সেট করার জন্য ভালো। এটা শুধু এই পেজগুলো সত্যিই রেন্ডার হলেই চলে, প্রতি রিকোয়েস্টে নয়।

## পাসওয়ার্ড / রিকভারি ফ্লোতে বাধা: `user.password.change.pre` / `recovery.submit.pre` / `recovery.review.pre`

এই তিনটি হুক লগইন রিস্ক কন্ট্রোলের মতোই একই ডিসিশন কাঠামো ব্যবহার করে, কিন্তু **`challenge` নেই** — পাসওয়ার্ড ও রিকভারি ফ্লোতে হিউম্যান ভেরিফিকেশন এন্ট্রি নেই। `decision` শুধু `allow` (অনুমতি), `block` (এই অপারেশন বন্ধ করা), `degraded` (নির্ভরশীল সার্ভিস অপ্রাপ্ত) হতে পারে, `message` প্রস্তুত টেক্সট, `payload` শুধু AJAX ফেইল রেসপন্সে যুক্ত হয়।

`user.password.change.pre` পাসওয়ার্ড নতুন হ্যাশে লেখার আগে ট্রিগার হয়, চারটি এন্ট্রি কভার করে, `context.source` দেখে আলাদা করা যায়: `settings` (সেটিংস পেজ থেকে পাসওয়ার্ড বদলানো), `recovery` (রিকভারি ফ্লো দিয়ে পাসওয়ার্ড বদলানো), `email_code` (ইমেইল কোড দিয়ে রিসেট), `admin` (অ্যাডমিন রিসেট, সাথে `admin_id` / `admin_username`ও দেওয়া হয়)। `context.new_password` হল **নতুন পাসওয়ার্ডের প্লেইন টেক্সট**, দুর্বল পাসওয়ার্ড / লিক হওয়া লিস্টের সাথে তুলনার জন্য ভালো; প্লাগইন নিজে খেয়াল রাখবে যেন এটা লগে না লেখে। কোরের লেন্থ, কনফার্ম পাসওয়ার্ড, পুরনো পাসওয়ার্ড যাচাই — সব আগেই চলে শেষ হয়; প্লাগইন আটকায় «যাচাই পাস হয়েছে কিন্তু পলিসি অনুমতি দেয় না» এমন পরিস্থিতি।

`recovery.submit.pre` রিকভারি অনুরোধ ডিবিতে লেখা ও নোটিফিকেশন পাঠানোর আগে ট্রিগার হয়, `context`-এ থাকে `user_id`, `username`, `account_email`, `contact_email`, `description`, `birth_match` / `gender_match`, `attachments`, `ip`, `user_agent`। আটকালে অনুরোধ পেজে ফিরে যায় এবং ভরা কনটেন্ট থেকে যায়, কোনো টিকেট তৈরি হয় না।

`recovery.review.pre` অ্যাডমিন অনুমোদন / প্রত্যাখ্যান / রিকভারি লিংক আবার পাঠানোর আগে ট্রিগার হয়, `context.action` হয় `approve` / `reject` / `resend`, সাথে `request` (টিকেট রেকর্ড), `user` (অ্যাকাউন্ট রেকর্ড), `admin_id`, `admin_username`, `note` দেওয়া হয়। «উচ্চ ঝুঁকির টিকেটে অবশ্যই দুইজনের রিভিউ লাগবে» এমন সাইট পলিসির জন্য ভালো।

```php
public static function screenPasswordChange(array $screen, array $context): array
{
    if ($context['source'] === 'admin') {
        return $screen;                    // 管理员重置不走普通用户的密码策略
    }

    if (!password_is_leaked($context['new_password'])) {
        return $screen;                    // decision 仍是 allow
    }

    return [
        'decision' => 'block',
        'message'  => '这个密码出现在泄露库里，换一个',
    ];
}
```

## হিউম্যান ভেরিফিকেশন: `auth.human_check`

সাইট যদি কোরের অ্যারিথমেটিক ক্যাপচা বদলে PoW, থার্ড-পার্টি চ্যালেঞ্জ এই ধরনের সমাধান ব্যবহার করতে চায়, এই filter ব্যবহার করুন:

```php
public static function humanCheck(array $check, array $context): array
{
    if ($context['page'] === 'register' && $context['stage'] === 'render' && pow_available()) {
        return ['required' => false, 'verified' => false]; // 不显示验证码
    }

    if ($context['stage'] === 'verify' && pow_passed()) {
        return ['required' => true, 'verified' => true];   // 已经通过，跳过验证码
    }

    return $check;
}
```

- `required`: এবার ক্যাপচা লাগবে কি না; `false` হলে পেজে ইনপুট বক্স দেখায় না।
- `verified`: প্লাগইন হিউম্যান ভেরিফিকেশন শেষ করেছে; `true` হলে কোর আর ক্যাপচা যাচাই করে না।
- `context.page` হয় `login` / `register`, `context.stage` হয় `render` (পেজ রেন্ডার করা) / `verify` (সাবমিটের সময়)।
- ডিফল্ট মান কোরের আগের আচরণ: লগইন IP ফ্রিকোয়েন্সি অনুযায়ী ঠিক হয়, রেজিস্ট্রেশনে সবসময় লাগে। অ-অ্যারে মান বা এক্সেপশন ডিফল্ট মান হিসেবে গণ্য হয়।

## SEO ও রেসপন্স হেডার

### `meta.robots`: noindex নিয়ন্ত্রণ

নির্দেশনার অ্যারে ফেরত দেয়। অ্যাডমিন লেআউট ডিফল্টভাবে ইতিমধ্যেই `noindex, nofollow`; অন্য পেজগুলো পাথ অনুযায়ী ঠিক করা যায়:

```php
/** @param string[] $directives */
public static function robots(array $directives, string $layout, string $path): array
{
    if (str_starts_with($path, '/preview/')) {
        return ['noindex', 'nofollow'];
    }

    return $directives;
}
```

নির্দেশনাগুলো `<meta name="robots" content="noindex, nofollow">` হিসেবে জোড়া হয়, ফাঁকা অ্যারে মানে এই লাইনটা আউটপুট না করা। `meta.tags` দিয়েও `robots` বদলানো যায়, কিন্তু `meta.robots` বেশি স্পষ্ট, পাথ অনুযায়ী সিদ্ধান্ত নেওয়ার সময় এটাই ব্যবহার করুন।

### `http.headers`: CSP, HSTS এই ধরনের রেসপন্স হেডার

```php
public static function headers(array $headers, string $kind): array
{
    if ($kind === 'view') {
        $headers['Content-Security-Policy'] = "default-src 'self'";
    }

    return $headers;
}
```

`kind` হয় `view` / `json` / `redirect`। মানের অ্যারে একই নামের একাধিক হেডার হিসেবে পাঠানো হয়; হেডারের নাম ও মানের ভিতরের নিউলাইন মুছে যায়।

### `response.html` / `robots.txt` / `sitemap.xml`

- `response.html` (`html, layout`): পুরো পেজের HTML আউটপুটের আগে, অ্যানালিটিক্স স্ক্রিপ্ট ইনজেক্ট করা বা লিংকগুলো একসাথে বদলানোর জন্য ভালো।
- `robots.txt` (`body`): সম্পূর্ণ বডি ফেরত দেয়, `Disallow` যোগ করা যায়।
- `sitemap.xml` (`xml`): সম্পূর্ণ XML ফেরত দেয়।

## রিকোয়েস্ট লাইফসাইকেল

এই হুকগুলো নির্দিষ্ট কোনো ফিচারের জন্য নয়; এগুলো **রিকোয়েস্ট নিজের** জয়েন্টগুলো দেয়:

| হুক | টাইপ | প্যারামিটার | ব্যবহার |
| --- | --- | --- | --- |
| `request.before` | run | `method, path` | রাউট ম্যাচিংয়ের আগে; `false` ফেরত দিলে মানে তুমি রেসপন্স আউটপুট করে ফেলেছ, আর ম্যাচ হবে না |
| `route.not_found` | run | `method, path` | কোনো রাউট না মেলা ও ইউনিফর্ম 404-এর আগে; `false` ফেরত দিলে মানে তুমি হ্যান্ডেল করেছ |
| `api.request` | filter | `params` | `/nomen-api` প্যারামিটার মার্জ হওয়ার পরে, ভ্যালিডেশনের আগে; প্যারামিটার বদলানো যায় |
| `api.response` | filter | `data` | `/nomen-api` স্বাভাবিক রেসপন্স এনকোড হওয়ার আগে |

`request.before` মেইনটেন্যান্স পেজ, IP ব্লক, পুরো সাইট রিডিরেক্টের জন্য ভালো; `route.not_found` কাস্টম পারমালিংক, পুরনো ঠিকানা রিডিরেক্টের জন্য ভালো। দুটো `false` ফেরত দিলে **নিজেই রেসপন্স পাঠাতে হবে** (`Response::redirect()` / `Response::view()` / `echo` যেকোনোটাই চলবে), নইলে ভিজিটর একটা ফাঁকা 200 দেখবে।

## অ্যাকাউন্ট পরিবর্তনের নোটিফিকেশন

`user.password.changed` (`userId, source`), `user.email.changed` (`userId, oldEmail, newEmail`), `user.profile.changed` (`userId, profile, before`), `user.avatar.changed` (`userId, oldAvatar, newAvatar`), `user.deleted` (`userId, username, email`) — এইগুলো সংশ্লিষ্ট কাজ সফল হওয়ার পরে ট্রিগার হয়। `source` হয় `settings` / `recovery` / `email_code`, পাসওয়ার্ড বদলের উৎস আলাদা করতে লাগলে এটা ব্যবহার করুন। অ্যাভাটার হুক ফাইলনেম দেয়, `/assets/avatars/` প্রিফিক্স ছাড়া। এই হুকগুলো ডেটাবেসে লেখার পরে চলে, অ্যাকাউন্ট মুছে ফেলার হুক মুছে ফেলার আগে।

## প্লাগইনের নিজের হুক

প্লাগইন নিজের হুকও খুলতে পারে, অন্য প্লাগইনগুলো যেন সেগুলোতে লাগতে পারে। আগে `plugin.json`-এ ঘোষণা করুন:

```json
{
    "provides": {
        "bookmarks.saved": "书签保存之后",
        "bookmarks.page.rendered": {
            "description": "书签页正文渲染完之后",
            "type": "filter",
            "args": "html, userId"
        }
    }
}
```

মান হিসেবে স্ট্রিং লিখলে সেটা একটা বর্ণনা; অবজেক্ট লিখলে `type` (`run` / `filter`), `args`, `since` দেওয়া যায়।

নিয়ম:

- হুকের নাম অবশ্যই প্লাগইন slug এবং ডট দিয়ে শুরু হতে হবে (`bookmarks.`); কোর নিয়ম না মানা নামের জন্য একটা লগ লিখে সেগুলো স্কিপ করে।
- ঘোষণা শুধু নিবন্ধন; আসল ট্রিগার এখনও `Hooks::run()` / `Hooks::filter()` কল করেই:

```php
Hooks::run('bookmarks.saved', [$userId, $bookmarkId]);
$html = Hooks::filter('bookmarks.page.rendered', $html, $userId);
```

- `boot`-এ কোড দিয়েও নিবন্ধন করা যায়, ফলাফল একই:

```php
Hooks::define('bookmarks.saved', [
    'owner'       => 'bookmarks',
    'type'        => 'run',
    'args'        => 'userId, bookmarkId',
    'description' => '书签保存之后',
]);
```

- অন্য প্লাগইনগুলো সাধারণ হুকের মতো সাবস্ক্রাইব করে, ম্যানিফেস্টের `hooks` অংশে বা `boot`-এ যেকোনো জায়গায় লিখলেই চলে।
- `php bin/nomen hooks` কোর হুক ক্যাটালগ (টাইপ, প্যারামিটার), **রানটাইমে** থাকা লিসেনার, প্লাগইনগুলো কোন হুক ঘোষণা করেছে, কোনগুলো ডিপ্রিকেটেড — সব তালিকা করে; `php bin/nomen hooks bookmarks.saved` দিয়ে একটা হুকের টাইপ, প্যারামিটার ও লিসেনার দেখা যায়। কোর ক্যাটালগ আসে `src/HookCatalog.php` থেকে, docgen `hooks.json` থেকে তৈরি করে, CI চেক করে সেটা পুরনো হয়ে গেছে কি না।

### নাম বদলানো ও ডিপ্রিকেশন: `Hooks::alias()`

হুকের নাম বদলাতে চাইলে পুরনো নামটা সরাসরি মুছে ফেলবেন না — পুরনো প্লাগইনগুলো নীরবে অচল হয়ে যাবে। একটা অ্যালিয়াস যোগ করুন:

```php
Hooks::alias('bookmarks.saved', 'bookmarks.saved.v2', '2.0.0');
```

দুই দিকেই কাজ করে: নতুন নাম ট্রিগার করলে পুরনো লিসেনাররা চলে, পুরনো নাম ট্রিগার করলে নতুন লিসেনাররাও চলে; প্রথমবার পুরনো নাম ব্যবহার করলে `error_log`-এ একটা ডিপ্রিকেশন নোটিশ লেখে। **প্যারামিটার অবশ্যই কম্প্যাটিবল থাকতে হবে**, অ্যালিয়াস শুধু নাম বদলায়, প্যারামিটারের ক্রম ও অর্থ বদলায় না।

## সব হুক

ডোমেন অনুযায়ী গ্রুপ করা সম্পূর্ণ তালিকা (টাইপ, প্যারামিটার, টাইমিং, ট্রিগার ফাইল) [হুক রেফারেন্স](../hooks/index.nomen)-এ পাওয়া যায়। ওটা জেনারেটেড; কোড থেকে হুক মুছে ফেললে আর ডকুমেন্ট আপডেট না হলে CI এরর দেখাবে।

## ডিবাগিং

আগে নিশ্চিত হোন প্লাগইন লোড হয়েছে:

```bash
php bin/nomen plugins list
```

তারপর দেখুন হুক নিবন্ধিত হয়েছে কি না। সবচেয়ে দ্রুত উপায় হল নিজের কলব্যাকের প্রথম লাইনে সাময়িকভাবে লেখা:

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

`error_log` সার্ভারের এরর লগে লেখে, পেজে দেখা যায় না। ডিবাগ শেষে মুছে ফেলতে ভুলবেন না।

ভিউ রেন্ডার করা পেজে হুক কাজ না করলে, আগে আলাদা করুন কোন রেন্ডার পাথ: `auth.notice` দুই পাথেই চলে, `admin.*` গ্রুপটা শুধু `/api/admin/*` ফেরত দেওয়া ডেটাকে প্রভাবিত করে; পেজের ক্যাশ বা ফ্রন্টএন্ড স্টেটের কারণে মনে হতে পারে কাজ করেনি।
