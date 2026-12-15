<h1>صفحه‌ها و مسیرها</h1>

یک افزونه می‌تواند آدرس‌ها را به سه روش در معرض دید قرار دهد که هرکدام کاربرد متفاوتی دارد:

| روش | آدرس | مناسب برای |
| --- | --- | --- |
| صفحهٔ ویژه | `/special/<slug>` | صفحه‌های وضعیت، صفحه‌های توضیحی، صفحه‌های بررسی برای مدیران |
| نقطهٔ نصب + مسیر | خودت تعیین می‌کنی؛ به‌طور پیش‌فرض `/example` | ورودی اصلی افزونه؛ مدیر سایت ممکن است مسیر را تغییر دهد |
| فقط ثبت مسیر | مسیر ثابت | رابط‌های داخلی، خروجی منابع، آدرس‌های بازگشتی (callback) |

## صفحهٔ ویژه

کافی است آن را در manifest ثبت کنی؛ نیازی به نوشتن مسیر نیست:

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

slug می‌تواند شامل اسلش باشد: `"pages/allpages"` یعنی `/special/pages/allpages`؛ استفاده از پیشوند اختصاصی افزونه الزامی نیست.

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

- تابع پردازش یک **رشتهٔ HTML** برمی‌گرداند و هسته آن را در قالب بیرونی `templates/special.php` قرار می‌دهد (عنوان و مسیر ناوبری Breadcrumb با قالب بیرونی است).
- `access` برابر `public`، `auth`، `admin` یا `can:bookmarks.manage` است (برای چند مورد `can:a|b` نوشته می‌شود). `auth` در صورت عدم ورود، با 302 به صفحهٔ ورود همراه با آدرس بازگشت هدایت می‌کند؛ `admin` غیرمدیران را هم مسدود می‌کند؛ `can:` مستلزم ورود و داشتن توانایی مربوط است.
- `styles` فهرستی از آدرس‌های برگه‌های سبک اضافی است که در \<head\> صفحه ظاهر می‌شوند؛ فایل‌های سبک را خودت از طریق یک مسیر یا نقطهٔ نصب ارائه می‌دهی.
- `title` به‌صورت جملهٔ اصلی انگلیسی نوشته می‌شود و هنگام رندر از `t()` عبور می‌کند.

مزیت صفحهٔ ویژه این است که هیچ‌چیز را نباید مدیریت کنی: آدرس ثابت است، در ناوبری جایی نمی‌گیرد و قالب بیرونی با skin سایت هماهنگ است. **تا جایی که ممکن است از صفحهٔ ویژه استفاده کن، مسیر خودت را نساز.**

## نقطهٔ نصب + مسیر

نقطهٔ نصب اعلام می‌کند «این افزونه کدام آدرس عمومی را اشغال کرده است»؛ مدیر سایت می‌تواند آن را در صفحهٔ «نقاط دسترسی» در پنل مدیریت ببیند و تغییر دهد:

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

`config` به نام کلید داخل `config/plugins/<slug>.json` اشاره دارد. وقتی مدیر مسیر را تغییر می‌دهد، آن را در همان فایل می‌نویسد و افزونه دوباره آن را می‌خواند:

```php
public static function basePath(): string
{
    $path = \Nomen\Src\Plugins::mountUrl('example');

    return $path ?? '/example';
}
```

`mountUrl()` وقتی افزونه نصب نباشد مقدار `null` برمی‌گرداند؛ در سایت خودت می‌توانی به‌سادگی به مقدار پیش‌فرض برگردی.

مسیرها باید در `boot` ثبت شوند و مسیر از `basePath()` گرفته می‌شود:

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

### پارامترهای مسیر

`{name}` با یک بخش (بدون `/`) تطبیق می‌یابد و `{path:.*}` با چند بخش. پارامترها با **نام** به تابع پردازش داده می‌شوند:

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

نام باید دقیقاً با آنچه داخل `{}` است یکسان باشد. نوشتن `$name` در حالی که در مسیر `{slug}` است، خطای پارامتر می‌دهد.

دو روش نوشتن:

```php
Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
Plugins::route('GET', $base . '/health', [Health::class, 'render']);
```

### میان‌افزار (Middleware)

آرگومان سوم آرایهٔ میدل‌ور است:

| نام | اثر |
| --- | --- |
| `auth` | بدون ورود: هدایت 302 به `/login` همراه با آدرس بازگشت |
| `admin` | علاوه بر `auth` مدیر بودن را هم می‌خواهد، وگرنه 403 |
| `can:<توانایی>` | مستلزم آن است که کاربر فعلی این توانایی را داشته باشد، وگرنه 403؛ برای چند مورد `can:a\|b` نوشته می‌شود و برقراری هر یک کافی است |

```php
Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth', 'can:bookmarks.manage']);
```

در تابع‌های پردازش POST باید خودت CSRF را بررسی کنی (`Csrf::verify()`)؛ لایهٔ مسیریابی این کار را نمی‌کند.

## دو دروازهٔ سراسری

این دو دروازه (ایمیل تأییدنشده و «حالت بازیابی») قبل از مسیرها اجرا می‌شوند:

- حساب‌های دارای ایمیل تأییدنشده با 302 به `/activate` هدایت می‌شوند. صفحه‌های افزونه در فهرست سفید نیستند، **پس روی ارائهٔ صفحه به کاربران تأییدنشده حساب نکن**.
- وقتی حالت بازیابی فعال است، صفحه‌های عادی مسدود می‌شوند، اما رابط‌های POST افزونه همچنان در دسترس‌اند. اگر واقعاً جایی را باید مسدود کنی، خودت تصمیم بگیر:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    Response::error(403);
}
```

## ترتیب مسیرها

مسیرهای افزونه **قبل** از مسیرهای هسته ثبت می‌شوند؛ مسیر دقیق هم‌نام توسط هسته بازنویسی می‌شود. پس:

- افزونه نمی‌تواند آدرسی را بازنویسی کند (عمدی است)؛
- یک مسیر wildcard خیلی باز (مثلاً `/{path:.*}`) همهٔ آدرس‌های هسته را می‌رباید؛ این کار را نکن.

## منابع ایستا

دو روش:

1. پوشهٔ `assets/` + `/plugin-assets/<slug>/<path>`: هسته از قبل آن را ثبت کرده، فقط کافی است سبک‌ها را اعلام کنی:

```php
Plugins::style('example', 'example.css');
Plugins::script('example', 'example.js');
```

1. اینکه برای ارائهٔ فایل‌ها مسیر خودت را ثبت کنی (وقتی بررسی مجوز لازم است یا فایل زیر `assets/` نیست). مسیر `/plugin-assets/` هسته فقط نوع‌های فهرست سفید را ارائه می‌دهد (css، js، تصویر، فونت، json) و مسیر نمی‌تواند از `assets/` بیرون برود.

جزئیات در [قالب‌ها و منابع](templates-and-assets.nomen).

## یک مثال کامل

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

`Response::view('@<slug>/<模板>', $数据, 'default')` از چیدمان پیش‌فرض سایت استفاده می‌کند؛ اگر می‌خواهی افزونه چیدمان خودش را داشته باشد، بنویس `'@<slug>/<布局名>'`؛ skin همچنان می‌تواند آن را بازنویسی کند.
