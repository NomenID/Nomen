<h1>صفحات الإدارة</h1>

غلاف الإدارة هو تطبيق Vue أحادي الصفحة، وصفحات الإضافات ما زالت **HTML يُرجعها الخادم**: يجلب الواجهة الأمامية `{title, description, tabs, body}` من `/api/admin/plugin/<slug>` ويضع `body` في اللوحة. لذا لا تحتاج الإضافة إلى معرفة Vue؛ يكفي أن تُخرج HTML.

## التسجيل

اكتب في البيان:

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

أو اكتب كودًا في `boot` (مكافئ):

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

| الحقل | الوصف |
| --- | --- |
| `title` | اسم الصفحة، يُكتب بالجملة الإنجليزية الأصلية، ويُمرَّر عبر `t()` عند العرض |
| `description` | سطر الوصف أسفل اسم الصفحة، ويُمرَّر عبر `t()` أيضًا |
| `handler` | يُرجع سلسلة HTML |
| `menu` | سلسلة = نص القائمة؛ `false` = لا يدخل القائمة، ولا يُفتح إلا مباشرة عبر `/admin/<slug>` |
| `ability` | اختياري. القدرة المطلوبة لعرض الصفحة واستدعاء واجهات البيانات (مثل `bookmarks.manage`)؛ وإذا لم تُكتب فلا يُطلب سوى `admin.access`. تُحتسب القوائم و`/api/admin/plugin/<slug>` والمتحكمات وفقها |
| `group` | اسم مجموعة الشريط الجانبي؛ إن لم يُكتب تُعرض الصفحة مع صفحات النواة |
| `order` | كلما صغُر الرقم تقدَّمت الصفحة؛ صفحات النواة تستخدم 10–30 |

لا يُسمح في slug إلا بـ `a-z` و`0-9` والشرطة، وإن كتبته خطأً يُسجَّل سطر في السجل ولا تُسجَّل الصفحة. نقاط نهاية POST لإرسال النماذج يجب أن تسجّل مسارها مع وسيط القدرة نفسه عند تسجيل المسار، لا أن تضع الحاجز على واجهة الصفحة فقط.

## التبويبات

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title' => 'Bookmarks',
    'tabs'  => [
        ['id' => 'all',    'label' => 'All',    'handler' => [AdminPage::class, 'all']],
        ['id' => 'drafts', 'label' => 'Drafts', 'handler' => [AdminPage::class, 'drafts']],
    ],
]);
```

عند وجود `tabs` لم يعد `handler` مستخدمًا. الواجهة الأمامية تبدّل التبويبات بتغيير `?tab=<id>` وإعادة جلب JSON، لذا يجب أن يتمكن معالج كل تبويب من العرض بشكل مستقل.

## النماذج

أضف `data-admin-ajax` إلى النموذج؛ يتولى الغلاف عملية الإرسال: يرسل POST إلى `action` الخاص بالنموذج، وبعد نجاح العملية تُحدَّث اللوحة أوتوماتيكيًا.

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

- لإظهار مربع تأكيد أولًا: `data-admin-confirm="Delete this bookmark?"` (النص يُهرب، لذا اكتب النص مباشرة).
- للعودة إلى صفحة إدارة بعد المعالجة: ضع `<input type="hidden" name="_return" value="admin">` في النموذج، وافحصه بنفسك في المتحكم.
- **CSRF إلزامي**: يُخرج `Csrf::field()` حقلًا مخفيًا؛ وفي دالة المعالجة استخدم `Csrf::verify()`.
- الروابط التي تشير إلى `/admin/...` يتولى أمرها ال SPA؛ أضف `target="_blank"` إلى الروابط الخارجية.

## الأنماط

تأتي الإدارة مع مجموعة أصناف جاهزة، استخدمها مباشرة ولا تنسخ مجموعة أخرى:

| الصنف | الاستخدام |
| --- | --- |
| `a-card` | حاوية بطاقة بيضاء |
| `a-table` | جدول |
| `a-btn` / `a-btn--primary` / `a-btn--danger` | أزرار |
| `a-input` / `a-select` / `a-textarea` | عناصر تحكم النماذج |
| `a-field` | غلاف التسمية + عنصر التحكم |
| `a-tabs` | شريط التبويبات |
| `a-empty` | حالة فارغة |

تحتاج إلى CSS / JS إضافي:

```php
\Nomen\Src\Admin::style('/assets/skins/example/admin.css');
\Nomen\Src\Admin::script('/js/example-admin.js');
```

كلاهما يُخرج في تخطيط الإدارة فقط. المسارات نسبية إلى جذر الموقع، وليست إلى دليل الإضافة.

## تعديل صفحات الإدارة الأساسية

كل قائمة في الإدارة تفتح `filter`، ويمكن للإضافات إضافة بيانات (دون إزالة دلالات حقول النواة):

| الخطاف | يحصل على | يضيف |
| --- | --- | --- |
| `admin.menu.items` | عناصر قائمة الشريط الجانبي | عناصر قائمة مخصصة (النوع الذي لا يدخل سجل `pages`) |
| `admin.dashboard.stats` | أرقام إحصائيات صفحة الملخص | خصم الحسابات الخاصة وفق معايير الموقع |
| `admin.dashboard.cards` | بطاقات إحصائيات صفحة الملخص | بطاقات العد الخاصة بالإضافة |
| `admin.dashboard.online` | المستخدمون المتصلون | تصفية قائمة المتصلين |
| `admin.dashboard.recent_logs` | الأنشطة الأخيرة | تصفية السجلات الأخيرة |
| `admin.dashboard.site` | كتلة معلومات الموقع في صفحة الملخص | إضافات مثل حالة التشغيل والإصدار |
| `admin.dashboard.news` | بطاقة الأخبار في صفحة الملخص | إعلانات / تحديثات الإضافة نفسها |
| `admin.dashboard.data` | كامل بيانات صفحة الملخص | الملاذ الأخير: تعديل الحقول أو الترقيم |
| `admin.site_health.tests` | قائمة اختبارات صحة الموقع | فحوصات الصحة الخاصة بالإضافة |
| `admin.users.query` | استعلام قائمة المستخدمين | إلحاق `where` / `from` / `order` |
| `admin.users.filters` | خيارات تصفية قائمة المستخدمين | إلحاق خيارات تصفية |
| `admin.users.sorts` | خيارات فرز قائمة المستخدمين | إلحاق طرق فرز |
| `admin.users.rows` | صفوف قائمة المستخدمين | إضافة عمود بيانات لكل مستخدم |
| `admin.users.data` | كامل بيانات قائمة المستخدمين | الملاذ الأخير: تعديل الحقول أو الترقيم |
| `admin.user.detail` | حمولة تفاصيل المستخدم | إضافة كتلة إلى صفحة التفاصيل |
| `admin.apps.list` / `admin.apps.detail` | قائمة التطبيقات / التفاصيل | كما سبق |
| `admin.logs.rows` | صفوف سجل النشاط | كما سبق |
| `admin.settings.data` | بيانات صفحة الإعدادات | إضافة قسم إلى صفحة الإعدادات |
| `admin.settings.saved` | قيم الإعدادات المحفوظة | حفظها أو مسح ذاكرة التخزين المؤقت وفقًا لذلك |
| `admin.plugin.page.body` | HTML لصفحة إدارة الإضافة | إضافة أشياء إلى صفحات إضافات أخرى (نادر الاستخدام) |

### استعلام قائمة المستخدمين

يستقبل `admin.users.query` `select` و`from` و`where` و`params` و`order` و`limit` و`offset` و`search` / `filter` / `sort` / `page`، ويُرجع البنية نفسها. `where` مصفوفة مقاطع SQL، و`params` عناصر نائبة مسماة؛ يُدمج `from` و`order` في SQL كما هما، والإضافة مسؤولة عن سلامتهما. للتصفية بجدول مرتبط استخدم `EXISTS`، ولا تستخدم JOIN واحد-إلى-متعدد، وإلا تكرر إجمالي الترقيم. ألحق خيارات التصفية في `admin.users.filters`، وفي الاستعلام أضف `where` المناسب بناءً على `filter`.

### تنسيق اختبارات صحة الموقع

كل عنصر يُلحق بـ `admin.site_health.tests`:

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

`label` / `description` تترجمهما الإضافة نفسها؛ النواة تتصنف وتعرض فقط.

تستخدم عناصر الأخبار في صفحة الملخص (`admin.dashboard.news`) `{id, title, date, url, priority, summary}`؛ ويستخدم `priority` `security` / `critical` / `normal` / `feature`، وهو يؤثر على لون الشارة فقط.

عند إضافة حقول إلى `admin.users.rows` انتبه: **لا تضع قيمًا حساسة فيها**؛ تُصدَّر قوائم الإدارة إلى CSV.

## مثال كامل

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

عنوان `save` ليس صفحة `/admin/...`، بل مسار POST عادي، يُسجَّل في `boot`:

```php
Plugins::route('POST', '/admin/bookmarks/save', [AdminPage::class, 'save'], ['auth', 'admin']);
```

يمكن أن يكون هدف POST لأي نموذج إدارة أي عنوان؛ `data-admin-ajax` لا يتطلب سوى إرجاع JSON.
