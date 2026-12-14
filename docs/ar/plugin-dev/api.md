<h1>واجهة برمجة تطبيقات الموقع</h1>

`/nomen-api` واجهة للقراءة فقط يجلب منها البرامج الخارجية البيانات، وبارامتراتها تتبع اصطلاح MediaWiki: `action=query` مع `meta` / `list` / `titles`. لا يوفّر النواة سوى معلومات الموقع؛ أما الوحدات المتعلقة بالصفحات فيسجّلها إضافة Pages بنفسها — ويمكن للإضافات الأخرى أيضًا تعليق وحداتها الخاصة في `boot`.

## التسجيل

```php
use Nomen\Src\Api;

public static function boot(): void
{
    Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)');
    Api::prop('bookmark', [Modules::class, 'fields'], 'public', 'Bookmark fields (titles)');
    Api::meta('bookmarks', [Modules::class, 'summary'], 'public', 'Bookmark count for siteinfo');
    Api::action('bookmark-count', [Modules::class, 'count'], 'public', 'Total bookmarks');
}
```

طرق التسجيل الأربع لها نفس التوقيع: `(الاسم، الاستدعاء، الصلاحية، الوصف)`. للصلاحية ثلاث قيم:

| القيمة | من يمكنه القراءة |
| --- | --- |
| `public` | أي شخص، حتى بدون تسجيل دخول |
| `admin` | جلسة مدير، أو `Authorization: Bearer` مع رمز OAuth لمدير |
| اسم قدرة، مثل `users.manage` | الحساب المقابل للجلسة أو الرمز يملك هذه القدرة (سجّلها أولًا بـ `Permissions::register()`) |

**كتابة اسم صلاحية خاطئ يسبب خطأ 500 مباشرة**، ولا يُعامل على أنه public. هذا مقصود: أخطاء فحص الصلاحيات يجب أن تكون صارخة.

تُسجَّل أسماء القدرات في `boot()` للإضافة؛ حينها يظهر عمود إضافي في صفحة «الصلاحيات» بلوحة الإدارة، ويقرر مدير الموقع أي مجموعة تمنحها:

```php
Permissions::register('bookmarks.manage', [
    'label' => 'Manage bookmarks',
    'description' => 'Delete and reorder other users\' bookmarks',
]);

Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)');
Api::action('bookmark-purge', [Modules::class, 'purge'], 'bookmarks.manage', 'Purge all bookmarks');
```

## أنواع الوحدات الأربعة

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

المصفوفة المرتجعة تُستخدم مباشرةً كجسم الاستجابة.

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

تُدمج المصفوفة المرتجعة في `query`. ويُرفع أي مفتاح `continue` إلى المستوى الأعلى (مثل MediaWiki)، ويستخدمه العميل للتنقل بين الصفحات.

### `prop`

```php
public static function fields(array $titles, array $params): array
{
    $out = [];
    foreach ($titles as $title) {
        $out[$title] = Store::fields($title);   // slug => 字段
    }

    return $out;
}
```

```
GET /nomen-api?action=query&titles=a|b&prop=bookmark
```

يبني النواة `query.pages` بترتيب `titles`، وما لا يظهر في الاستجابة يُعلَّم `missing`. **النواة تضمن الترتيب**، عليك فقط تسليم المصفوفة.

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

تُدمج في نفس مستوى `query`، وهي مناسبة «لإحصاءات صغيرة على مستوى الموقع».

## البارامترات

`$params` هي بارامترات الاستعلام بعد تحليلها: إلى جانب `action` / `format`، تُمرَّر `limit` و`offset` و`titles` وغيرها مفكَّكة جاهزة؛ `titles` مصفوفة (مفصولة بـ `|`). **لا تفترض وجود مفاتيح لم تُمرَّر**، أعطِ جميعها قيمة افتراضية.

ضع سقفًا لـ `limit` بنفسك. لا تدع طلبًا واحدًا يسحب الجدول كاملًا — الواجهة عامة وسيتم فحصها.

## الأخطاء

```php
Api::error(400, 'badvalue', 'limit must be between 1 and 50');
```

المخرجات موحّدة:

```json
{"error":{"code":"badvalue","info":"limit must be between 1 and 50"}}
```

`error()` يستدعي `exit` مباشرة، فلا حاجة إلى `return` بعده.

## عمليات الكتابة

النواة مسؤولة عن صلاحية**القراءة** فقط. لتقديم واجهة كتابة، تحقق بنفسك:

- جلسة + CSRF: `Api::requireAdmin()` يتولى الصلاحية، وتحقق من CSRF بنفسك عبر `Csrf::verify()`
- رمز Bearer: صمم رمزك الخاص، ولا تعِد استخدام رموز الآخرين في `oauth_access_tokens`

وضع واجهة كتابة على `/nomen-api` يحتاج حذرًا: مفتاحه العام مصمم «لبيانات القراءة فقط»، فإذا أغلقه مدير الموقع اختفت واجهات الكتابة لديك معه. إن احتجت عمليات كتابة، فعادةً ما يكون فتح مسار عادي منفصل أوضح.

## المفتاح العام

في «الإعدادات» بلوحة الإدارة يوجد `api.nomen_api`، وهو مفعّل افتراضيًا. بعد إغلاقه، يعيد `/nomen-api` بأكمله 404، بما فيه الوحدات التي سجلتها.

`action=help` يسرد كل الوحدات المثبتة حاليًا — **اكتب نص الوصف (المعامل الرابع) بوضوح**، فهو السبيل الوحيد لاكتشاف الآخرين لوحدتك.

## جرّبها

```bash
curl -s 'https://example.com/nomen-api?action=help' | python -m json.tool
curl -s 'https://example.com/nomen-api?action=query&list=bookmarks&limit=5'
```

بدون روابط نظيفة محليًا يكون المسار `/index.php?page=nomen-api&action=...` (انظر [وضع بدون روابط نظيفة](../config.nomen)).

## قائمة التحقق

- [ ] كل وحدة لها وصف مفهوم في `action=help`
- [ ] لـ `limit` سقف أعلى
- [ ] `titles` لا ينهار عند إعطاء 200 قيمة دفعة واحدة (استعلم على دفعات)
- [ ] الوحدات العامة لا تكشف خصوصية المستخدمين (لا بريد إلكتروني ولا IP ولا معرّفات داخلية)
