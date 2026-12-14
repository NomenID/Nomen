<h1>القالب والموارد</h1>

ليس أمام HTML الخاص بالملحق سوى مسارين: ملفات PHP داخل `templates/`، أو تجميع سلاسل نصية مباشرة في دالة المعالجة. **لا تجمّع HTML يزيد عن عشرين سطرًا**، انقله إلى قالب، وسيتمكن الجلد من تجاوزه.

## القوالب

```
plugins/example/
├── templates/
│   ├── status.php        面板正文
│   └── list.php          列表页
├── layouts/
│   └── wide.php          插件自带的布局（可选）
└── assets/
    └── example.css
```

العارض:

```php
Response::view('@example/list', ['rows' => $rows], 'default');   // 套站点默认布局
Response::view('@example/list', ['rows' => $rows], '@example/wide'); // 套插件自己的布局
$html = Response::viewPartial('@example/status', ['rows' => 3]);   // 只要片段，不要布局
```

بعد `@` يأتي معرف الملحق (slug). المتغيرات المتاحة داخل القالب هي مفاتيح المصفوفة في المعامل الثاني (تمر عبر `extract()`)، لذا:

```php
<?php
/**
 * @var array<int,array<string,string>> $rows
 */
?>
<ul>
    <?php foreach ($rows as $row): ?>
        <li><?= htmlspecialchars($row['title']) ?></li>
    <?php endforeach; ?>
</ul>
```

تعليق `@var` في بداية الملف موجّه للبشر، وهو ليس إجباريًا، لكن محرّرات PHP تعتمد عليه للإكمال التلقائي، ويستحق الكتابة.

**كل المخرجات يجب ترميزها (escape).** القوالب PHP خالصة، بلا طبقة ترميز تلقائي، و`<?= $row['title'] ?>` يعني XSS.

### يمكن للجلد التجاوز

ترتيب البحث (`Skins::template()`):

1. الجلد الحالي `skins/<skin>/templates/@example/list.php`
1. الجلد الافتراضي `skins/<skin>/templates/@example/list.php`
1. الملحق نفسه `plugins/example/templates/list.php`

تخطيطات الملحق الخاصة تعمل بالمثل؛ يضعها الجلد في `skins/<skin>/layouts/@example/wide.php`. إذن الملحق يتحكم في المحتوى والجلد في المظهر، وعندما يغيّر مدير الموقع الجلد تتغير صفحات الملحق معه.

### لا تنسخ المقاطع المشتركة بنفسك

المقاطع الموجودة بالفعل في الموقع، استخدم ما يوفره النواة ولا تنسخ نسخة داخل الملحق:

```php
require \Nomen\Src\Skins::template('_lang_picker');          // 语言选择器
echo \Nomen\Src\Response::viewPartial('_mobile_menu', [...]); // 移动端抽屉
```

`Skins::template()` يعيد مسارًا؛ مرّره إلى `require`، والمتغيرات تؤخذ من النطاق الحالي. يمكن للجلد تجاوز هذه المقاطع أيضًا.

## الموارد الثابتة

ضعها في `plugins/example/assets/`، وتُقدَّم عبر المسار المسجّل مسبقًا `/plugin-assets/<slug>/<路径>`.

فضلًا أعلن عنها في قائمة المكونات (manifest)؛ سيخرجها التخطيط تلقائيًا، ويمكنك أيضًا تحديد التبعيات والصفحات التي تُحمَّل فيها فقط:

```json
"assets": {
    "styles": {
        "example.css": {},
        "admin.css": {"when": ["/admin*"]}
    },
    "scripts": {
        "vendor.js": {"priority": 5},
        "example.js": {"deps": ["vendor.js"], "when": ["/special/example", "/example*"]}
    }
}
```

`when` نمط بدل للمسارات؛ تركه فارغًا يعني الموقع كله. تفاصيل الحقول في [حقول قائمة المكونات](manifest.md#assets).

إذا احتجت إلى تحديد ما يُحمَّل بناءً على قيم وقت التشغيل، سجّلها في `boot`:

```php
public static function boot(): void
{
    $path = rtrim((string)(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: ''), '/') ?: '/';

    if ($path === '/special/example' || str_starts_with($path, '/example')) {
        Plugins::style('example', 'example.css');
    }
}
```

الطريقتان تُدمجان وتُزال التكرارات؛ وما صُرّح به في قائمة المكونات يأتي أولًا.

الحصول على عنوان مورد (عند كتابة `<img>` يدويًا في قالب):

```php
<img src="<?= htmlspecialchars(Plugins::assetUrl('example', 'icon.svg')) ?>" alt="">
```

يولّد `assetUrl()` الرابط `/plugin-assets/example/icon.svg?v=<内容哈希前 8 位>` — يتغير العنوان عند تغيير الملف، فلا حاجة لتعديل `?v=` يدويًا.

### ما يمكن تقديمه

| النوع | الامتداد |
| --- | --- |
| أنماط | css |
| سكربتات | js |
| صور | svg png jpg jpeg gif webp ico |
| خطوط | woff woff2 ttf |
| بيانات | json |

أي نوع آخر يُرجع 404. `.php` و`.sql` و`.env` لن تُقدَّم أبدًا، ولا يمكن للمسارات الخروج من `assets/`.

تحمل استجابات الموارد `Cache-Control: public, max-age=604800` (7 أيام). **عندما تعدّل ملفًا دون أن يتغير رقم الإصدار**، قد يحصل CDN والمتصفح على القديم؛ رقم إصدار mtime في `assetUrl()` يحل هذه المشكلة؛ وإذا كتبت العنوان يدويًا أضف `?v=<8 位随机>` بنفسك.

### استخدم متغيرات الموقع في CSS

أنماط الملحق يجب أن تتبع الوضع الفاتح/الداكن للموقع، ولا تكتب ألوانًا ثابتة:

```css
.example-card {
    background: var(--color-bg-secondary, #f6f8fa);
    color: var(--color-text, #1f2328);
    border: 1px solid var(--color-border, #d0d7de);
}
```

المعامل الثاني في `var()` هو القيمة الاحتياطية؛ تُستخدم عندما لا يعرّف الجلد هذا المتغير. جدول المتغيرات الكامل في [الموارد الثابتة للجلود](../skin-dev/assets.nomen). ألوان العلامة التجارية للزينة فقط؛ لا تملأ بها مساحات كاملة.

## إضافة أشياء لمكونات أخرى

هناك حالة لا يُخرج فيها الملحق صفحة، بل يضيف قدرة إلى أحد مكونات النواة. الاتفاقية هي **كائن عام + اكتشاف القدرات**؛ وإذا لم تحصل عليها النواة تتراجع:

```js
// assets/example-qr.js
window.NomenQr = {
    render: function (uri) {
        return { size: 200, path: '...' };   // 核心拿这两个字段画 <svg>
    }
};
```

في جانب النواة:

```js
if (window.NomenQr && typeof window.NomenQr.render === 'function') {
    // 用插件给的能力
} else {
    // 降级：显示文字让用户手动输
}
```

المثال الموجود هو ملحق `totp-qr`: يرسم رمز QR للتحقق بخطوتين في المتصفح، والمفتاح لا يخرج من الموقع؛ وعند عدم تثبيت هذا الملحق تعرض صفحة الإعدادات نص المفتاح فقط. عند كتابة هذا النوع من الملحقات تذكر: **النواة يجب أن تعمل حتى لو لم تعلم بوجودك**؛ ولا تجعل غياب ملحق يتسبب في شاشة بيضاء.

## قائمة التحقق

- [ ] كل `<?=` في القوالب لديه `htmlspecialchars()`
- [ ] `@<slug>` مطابق لاسم الدليل
- [ ] الموارد مسجلة عبر `Plugins::style()` / `script()`، ولا `<link>` مكتوب يدويًا في القوالب
- [ ] الألوان عبر متغيرات CSS، وجُرّب الوضعان الفاتح والداكن
- [ ] فتحته على الهاتف (صفحات قوائم الملحقات هي الأكثر عرضة للتمدد الأفقي)
