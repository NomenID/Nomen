<h1>الموارد الثابتة</h1>

يُوضع CSS/JS الخاص بالقالب (skin) في دليل `assets/` الخاص بالقالب نفسه، ويُرسَل عبر مسار `/skin-assets/<slug>/` في النواة، مع تجزئة محتوى (content hash) وذاكرة تخزين مؤقتة لمدة 7 أيام. لا تنسخ الملفات إلى `public/assets/skins/` بعد الآن.

CSS النواة موجود في `public/css/` وتتقاسمه جميع القوالب. **لا تعدّل ملفات النواة في القالب**، فسيُستبدلها الترقية.

## وضعها كملفات

```
skins/example/
├── skin.json
├── layouts/default.php
└── assets/
    ├── skin.css
    └── skin.js
```

في التخطيط (layout)، أنشئ العناوين باستخدام `Skins::assetUrl()`:

```php
<?php $self = basename(dirname(__DIR__)); ?>
<link rel="stylesheet" href="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.css') ?>">
<script src="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.js') ?>"></script>
```

`?v=` هو أول 8 أحرف من md5 لمحتوى الملف؛ يتغيّر تلقائيًا عند تعديل الملف، ولا حاجة لكتابته يدويًا. لا تُرسَل الموارد إلا إذا كان القالب مثبتًا (وجود `skins/<slug>/skin.json`)؛ ويُرفض اجتياز المسار (path traversal) والامتدادات غير المدرجة في القائمة البيضاء. تتطلب هذه الميزة Nomen 1.14.3+.

يمكن أيضًا تضمين تعديلات صغيرة من بضع عشرات من الأسطر مباشرة في التخطيط، لكنها لا تُخزَّن مؤقتًا، وكل تعديل يضخّم الصفحة كاملة؛ القوالب الجادة تستخدم `assets/` أعلاه.

## متغيرات CSS

لتغيير ألوان القالب، استبدل هذه المتغيرات فقط، ولا تعدّل الألوان داخل المحدِّدات. تعرّف النواة مجموعة في `public/css/style.css` (الداكن هو الافتراضي، والفاتح تحت `[data-theme="light"]`)؛ يكفي أن يستبدل القالب موضعَي `:root` و`[data-theme="light"]`:

```css
:root {
    --color-bg: #0d1117;              /* 页面底色 */
    --color-bg-secondary: #161b22;    /* 卡片、面板 */
    --color-bg-tertiary: #21262d;     /* 更浅一层 */
    --color-border: #30363d;
    --color-border-hover: #484f58;
    --color-text: #e6edf3;
    --color-text-muted: #8b949e;      /* 次要文字 */
    --color-text-subtle: #6e7681;     /* 更弱的说明 */
    --color-primary: #2f81f7;         /* 品牌色 / 主按钮 */
    --color-primary-hover: #1f6feb;
    --color-primary-light: rgba(47, 129, 247, 0.15);
    --color-danger: #f85149;
    --color-success: #3fb950;
    --color-warning: #d29922;
    --color-radius: 8px;
    --color-radius-lg: 12px;
    --font: -apple-system, BlinkMacSystemFont, "Segoe UI", "Noto Sans SC", Helvetica, Arial, sans-serif;
    --font-mono: 'SF Mono', 'Fira Code', 'Cascadia Code', monospace;
}
```

للثيم الفاتح اكتب `[data-theme="light"] { --color-bg: #ffffff; ... }`، **يجب توفير المجموعتين معًا**، وإلا فسيرى المستخدم عند تبديل الثيم نصف الألوان لم يتبعه.

الاستخدام داخل المكونات:

```css
.example-card {
    background: var(--color-bg-secondary);
    color: var(--color-text);
    border: 1px solid var(--color-border);
    border-radius: var(--color-radius);
}

.example-card__hint {
    color: var(--color-text-muted);
}
```

إضافة قيمة احتياطية `var(--color-bg-secondary, #161b22)` أكثر ثباتًا: لن يتحول اللون إلى شفاف إذا نسي القالب تعريف متغير.

## داكن / فاتح

- كتابة مجموعة ألوان واحدة فقط تعني دعم ثيم واحد فقط. إما أن تكتب المجموعتين معًا، أو تعتمد على المتغيرات بالكامل.
- القيمة النهائية للثيم يكتبها التخطيط على `<html data-theme>`: عند عدم وجود تفضيل للمستخدم يتبع النظام، ويمكن للمستخدم أيضًا تثبيت الفاتح / الداكن. CSS الخاصة بالمكونات لا تتعرف إلا على `[data-theme="light"]`، ولا تستمع بنفسك إلى `prefers-color-scheme`، وإلا سيتعارض ذلك مع التفضيل المحلي للموقع.
- منع وميض الشاشة الأولى: في التخطيط، استخدم سكربتًا مضمّنًا قبل CSS لتعيين `data-theme` (الهيكل يحتوي على هذا المقطع).

## RTL

اللغة العربية والعبرية والفارسية تحتاج إلى انعكاس (mirror). تملك النواة `public/css/rtl.css`، ويُحمَّل للغات RTL:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

لا تكتب في CSS الخاص بالقالب خصائص اتجاهية مثل `margin-left` / `padding-right`؛ استخدم `margin-inline-start` و `padding-inline-end` و`text-align: start`. إذا كتبت خصائص اتجاهية فسيتعين عكسها مرة أخرى في `rtl.css`، وهو ما يسهل نسيانه.

`<html dir="...">` يُخرِجه التخطيط (`I18n::dir()`)، ولا تثبّته على `ltr`.

## الخطوط

`--font` يتضمن بالفعل احتياطًا للصينية (`Noto Sans SC`). إذا أراد القالب تغيير الخط:

```css
:root {
    --font: "Inter", -apple-system, "Noto Sans SC", sans-serif;
}
```

ضع ملفات الخطوط المرفقة في `assets/fonts/`، واستخدم في CSS مسارات نسبية مثل `url("fonts/foo.woff2")` — يُرسَل CSS من `/skin-assets/<slug>/skin.css`، فتقع المسارات النسبية داخل `assets/` الخاص بالقالب نفسه. `.woff2` يُفضَّل، و`.woff` احتياط. **لا تستورد خطوطًا من CDN خارجي**، ففي بعض المناطق لا تُحمَّل إطلاقًا وستومض الصفحة.

## الصور

- أيقونات القالب يُفضَّل أن تكون SVG، وتوضع في `assets/`.
- استخدم في CSS مسارات نسبية `url("images/foo.svg")`، أو في PHP أنشئ عنوانًا مطلقًا باستخدام `Skins::assetUrl($self, 'images/foo.svg')`.
- أضف `alt=""` للصور الزخرفية، واكتب `alt` واضحًا للصور ذات المحتوى.

## قائمة التحقق

- [ ] الموارد تُنشأ باستخدام `Skins::assetUrl()`، ولا توجد مسارات `/assets/skins/` مكتوبة يدويًا
- [ ] فُحصت في الثيم الفاتح (وليس الداكن فقط)
- [ ] فُحصت بلغة RTL
- [ ] فُتحت على هاتف، ولا يوجد شريط تمرير أفقي
- [ ] لم تُعدَّل أي ملفات في `public/css/`
