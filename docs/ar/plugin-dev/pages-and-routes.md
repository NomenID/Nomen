<h1>الصفحات والمسارات</h1>

يمكن للإضافة أن تعرض عناوين بثلاث طرق، ولكل منها غرض مختلف:

| الطريقة | العنوان | مناسب لـ |
| --- | --- | --- |
| صفحة خاصة | `/special/<slug>` | صفحات الحالة، صفحات التوضيح، صفحات فحص للمشرفين |
| نقطة تثبيت + مسار | تحدده بنفسك، افتراضيًا `/example` | المدخل الرئيسي للإضافة، وقد يغيّر المشرف المسار |
| تسجيل مسار فقط | مسار ثابت | واجهات داخلية، مخارج موارد، عناوين ردّ (callback) |

## صفحة خاصة

يكفي تسجيلها في ملف البيان (manifest) دون الحاجة إلى كتابة مسار:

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

يمكن أن يحتوي الـ slug على شرطات مائلة: `"pages/allpages"` تعني `/special/pages/allpages`، ولا يُشترط استخدام بادئة خاصة بالإضافة.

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

- تعيد دالة المعالجة **سلسلة HTML**، ويضعها النواة داخل القالب الخارجي `templates/special.php` (العنوان ومسار التنقل Breadcrumb مسؤولية القالب الخارجي).
- `access` هو `public` أو `auth` أو `admin`، أو `can:bookmarks.manage` (ولعناصر متعددة يُكتب `can:a|b`). `auth` يعيد 302 إلى صفحة الدخول مع عنوان العودة عند عدم تسجيل الدخول؛ و`admin` يمنع غير المسؤولين أيضًا؛ و`can:` يتطلب تسجيل الدخول وامتلاك القدرة المقابلة.
- `styles` قائمة بعناوين أوراق أنماط إضافية تظهر في \<head\> الصفحة؛ ملفات الأنماط ترسلها بنفسك عبر مسار أو نقطة تثبيت.
- `title` يُكتب كجملة إنجليزية أصلية، ويُمرَّر عبر `t()` عند العرض.

ميزة الصفحات الخاصة أنك لا تتعامل مع أي شيء: العنوان ثابت، ولا تشغل مكانًا في التنقل، والقالب الخارجي متناسق مع skin الموقع. **إذا استطعت استخدام صفحة خاصة، فلا تصنع مسارًا خاصًا بك.**

## نقطة تثبيت + مسار

تعلن نقطة التثبيت عن «أي عنوان عام تشغله هذه الإضافة»؛ ويمكن للمشرف رؤيته وتغييره في صفحة «نقاط الوصول» في لوحة الإدارة:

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

`config` يشير إلى اسم المفتاح داخل `config/plugins/<slug>.json`. عندما يغيّر المشرف المسار، يكتبه في ذلك الملف، وتقرأه الإضافة من جديد:

```php
public static function basePath(): string
{
    $path = \Nomen\Src\Plugins::mountUrl('example');

    return $path ?? '/example';
}
```

تعيد `mountUrl()` القيمة `null` إذا لم تكن الإضافة مثبّتة؛ داخل موقعك يمكنك ببساطة الرجوع إلى القيمة الافتراضية.

تُسجَّل المسارات في `boot`، ويُؤخذ المسار من `basePath()`:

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

### معاملات المسار

يطابق `{name}` مقطعًا واحدًا (بدون `/`)، بينما يطابق `{path:.*}` عدة مقاطع. تُمرَّر المعاملات إلى دالة المعالجة حسب **الاسم**:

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

يجب أن يتطابق الاسم تمامًا مع ما داخل `{}`. كتابة `$name` بينما المسار يحتوي `{slug}` سيؤدي إلى خطأ في المعاملات.

طريقتان للكتابة:

```php
Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
Plugins::route('GET', $base . '/health', [Health::class, 'render']);
```

### الوسيط (Middleware)

المعامل الثالث هو مصفوفة middleware:

| الاسم | التأثير |
| --- | --- |
| `auth` | بدون تسجيل دخول: إعادة توجيه 302 إلى `/login` مع عنوان الرجوع |
| `admin` | فوق `auth` يتطلب أيضًا أن يكون المشرف، وإلا 403 |
| `can:<القدرة>` | يتطلب أن يملك المستخدم الحالي هذه القدرة، وإلا 403؛ ولعناصر متعددة يُكتب `can:a\|b`، وتكفي أي واحدة |

```php
Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth', 'can:bookmarks.manage']);
```

في دوال معالجة POST يجب عليك التحقق من CSRF بنفسك (`Csrf::verify()`)، وطبقة التوجيه لا تفعل ذلك.

## حارسان عامان

الحارسان (البريد الإلكتروني غير الموثَّق و«وضع الاستعادة») يُنفَّذان قبل المسارات:

- الحسابات ذات البريد الإلكتروني غير الموثَّق يُعاد توجيهها بـ 302 إلى `/activate`. صفحات الإضافة ليست في القائمة البيضاء، **فلا تعتمد على تقديم صفحات للمستخدمين غير الموثَّقين**.
- عندما يكون وضع الاستعادة مفعّلًا، تُحجب الصفحات العادية، لكن واجهات POST للإضافة تبقى قابلة للوصول. إذا احتجت فعلًا إلى حجب شيء، فاحكم بنفسك:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    Response::error(403);
}
```

## ترتيب المسارات

تُسجَّل مسارات الإضافة **قبل** مسارات النواة، فإذا تطابق مسار دقيق بنفس الاسم يغطيه النواة. لذلك:

- لا تستطيع الإضافة استبدال عنوان (وهذا مقصود)؛
- مسار بدل (wildcard) واسع جدًا (مثل `/{path:.*}`) سيقتطع كل عناوين النواة، فلا تفعل ذلك.

## الموارد الثابتة

طريقتان:

1. مجلد `assets/` + `/plugin-assets/<slug>/<path>`: النواة سجّلته مسبقًا، فقط أعلِن الأنماط:

```php
Plugins::style('example', 'example.css');
Plugins::script('example', 'example.js');
```

1. أن تسجل مسارًا خاصًا بك لإرسال الملفات (عند الحاجة إلى التحقق من الصلاحيات، أو عندما لا يكون الملف داخل `assets/`). مسار `/plugin-assets/` الخاص بالنواة يرسل فقط أنواع القائمة البيضاء (css و js والصور والخطوط و json)، ولا يمكن للمسار الخروج من `assets/`.

التفاصيل في [القالب والموارد](templates-and-assets.nomen).

## مثال كامل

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

يستخدم `Response::view('@<slug>/<模板>', $数据, 'default')` التخطيط الافتراضي للموقع؛ وإذا أردت أن تحمل الإضافة تخطيطها الخاص فاكتب `'@<slug>/<布局名>'`، وما زال skin قادرًا على تغطيته.
