<h1>API سایت</h1>

`/nomen-api` یک رابط فقط‌خواندنی است برای گرفتن داده توسط برنامه‌های خارجی؛ پارامترهای آن از قرارداد MediaWiki پیروی می‌کنند: `action=query` به‌همراه `meta` / `list` / `titles`. هسته ماژول‌های اطلاعات سایت و نسخه را دارد؛ ماژول‌های صفحه را افزونهٔ Pages خودش ثبت می‌کند — افزونه‌های دیگر هم به همین شکل می‌توانند ماژول‌هایشان را در `boot` اضافه کنند.

## ثبت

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

چهار متد ثبت امضای یکسانی دارند: `(name, callback, access, description, parameters)`. `parameters` نام پارامتر را به توضیح انگلیسی نگاشت می‌کند و همان‌طور در `action=help` دیده می‌شود؛ توضیحات و پیام‌های خطا را انگلیسی بنویسید — خروجی API ترجمه نمی‌شود. دسترسی سه مقدار دارد:

| مقدار | چه کسی می‌تواند بخواند |
| --- | --- |
| `public` | هر کس، حتی بدون ورود |
| `admin` | نشست مدیر، یا `Authorization: Bearer` با توکن OAuth مدیر |
| نام یک توانایی، مانند `users.manage` | حسابی که به نشست یا توکن مربوط است این توانایی را دارد (ابتدا با `Permissions::register()` ثبت کنید) |

**نوشتن نام مجوز اشتباه مستقیماً 500 می‌دهد** و مثل public در نظر گرفته نمی‌شود. این عمدی است: خطاهای بررسی مجوز باید پر سر و صدا باشند.

نام توانایی‌ها در `boot()` افزونه ثبت می‌شود؛ آنگاه یک ستون بیشتر در صفحهٔ «مجوزها»ی پنل مدیریت ظاهر می‌شود و مدیر سایت تصمیم می‌گیرد به کدام گروه داده شود:

```php
Permissions::register('bookmarks.manage', [
    'label' => 'Manage bookmarks',
    'description' => 'Delete and reorder other users\' bookmarks',
]);

Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)');
Api::action('bookmark-purge', [Modules::class, 'purge'], 'bookmarks.manage', 'Purge all bookmarks');
```

## چهار نوع ماژول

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

آرایهٔ برگشتی مستقیماً به‌عنوان بدنهٔ پاسخ استفاده می‌شود.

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

آرایهٔ برگشتی در `query` ادغام می‌شود. کلید `continue` به سطح بالا برده می‌شود (مثل MediaWiki) و کلاینت با آن صفحه‌بندی می‌کند.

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

هسته `query.pages` را به ترتیب `titles` می‌سازد؛ آنچه در پاسخ نیست با `missing` علامت می‌خورد. **ترتیب را هسته تضمین می‌کند**؛ تو فقط آرایه را بده.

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

در همان سطح `query` ادغام می‌شود و برای «آمار کوچک در سطح سایت» مناسب است.

## پارامترها

`$params` پارامترهای خام رشته‌ای ادغام‌شده (`$_GET` + `$_POST`) را دارد؛ `limit`، `offset` و بقیه را خودتان تجزیه و محدود کنید. **فرض نکنید کلیدهای ارسال‌نشده وجود دارند** — برای همه مقدار پیش‌فرض بگذارید. فقط callback از نوع `prop` آرایهٔ جداشدهٔ `titles` را (با `|`) می‌گیرد.

سقف `limit` را خودت بگذار. نگذار یک درخواست کل جدول را بیرون بکشد — رابط عمومی است و اسکن می‌شود.

## خطاها

```php
Api::error(400, 'badvalue', 'limit must be between 1 and 50');
```

خروجی یکدست است:

```json
{"error":{"code":"badvalue","info":"limit must be between 1 and 50"}}
```

`error()` مستقیماً `exit` می‌کند، پس دیگر نیازی به `return` نیست.

## عملیات نوشتن

هسته فقط مجوز**خواندن** را بر عهده دارد. برای ارائهٔ رابط نوشتن، خودت بررسی کن:

- نشست + CSRF: `Api::requireAdmin()` مجوز را مدیریت می‌کند؛ CSRF را خودت با `Csrf::verify()` بررسی کن
- توکن Bearer: خودت طراحی کن؛ توکن‌های دیگران را در `oauth_access_tokens` استفادهٔ دوباره نکن

قرار دادن رابط نوشتن روی `/nomen-api` نیازمند احتیاط است: کلید کلی آن برای «دادهٔ فقط‌خواندنی» طراحی شده؛ اگر مدیر سایت آن را خاموش کند، رابط‌های نوشتن تو هم با آن ناپدید می‌شوند. اگر به عملیات نوشتن نیاز داری، معمولاً باز کردن یک مسیر عادی جداگانه روشن‌تر است.

## کلید کلی

در «تنظیمات» پنل مدیریت `api.nomen_api` وجود دارد و پیش‌فرض روشن است. پس از خاموش کردن، کل `/nomen-api` 404 می‌دهد، از جمله ماژول‌هایی که ثبت کرده‌ای.

`action=help` هر ماژول نصب‌شده را همراه با توضیح، دسترسی و توضیحات پارامترها فهرست می‌کند — **توضیح (آرگومان چهارم) و توضیحات پارامترها (آرگومان پنجم) را انگلیسی بنویسید**؛ توضیحات و پیام‌های خطا از `t()` رد نمی‌شوند.

## امتحان کنید

```bash
curl -s 'https://example.com/nomen-api?action=help' | python -m json.tool
curl -s 'https://example.com/nomen-api?action=query&list=bookmarks&limit=5'
```

بدون URL تمیز در محیط محلی، مسیر `/index.php?page=nomen-api&action=...` است (ببین [حالت بدون URL تمیز](../config.nomen)).

## فهرست بررسی

- [ ] هر ماژول توضیحی دارد که در `action=help` قابل فهم باشد
- [ ] `limit` سقف دارد
- [ ] `titles` با ۲۰۰ مقدار یکجا کرش نمی‌کند (به‌صورت دسته‌ای پرس‌وجو کن)
- [ ] ماژول‌های عمومی حریم خصوصی کاربران را لو نمی‌دهند (نه ایمیل، نه IP، نه شناسه‌های داخلی)
