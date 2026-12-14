# الخطافات: عرض الصفحات والتنقل

> تُنشأ هذه الصفحة بواسطة `code-scripts/docgen.php`؛ بعد تعديل الكود، أعد إنشاءها فقط؛ أي تعديل يدوي سيُستبدل.
>
> المصدر: `docs-internal/docmeta/hooks.json` ونقاط استدعاء `Hooks::filter` / `Hooks::emit` في الكود

## خطافات هذه المجموعة

| الخطاف | النوع | المعاملات | التوقيت |
|---|---|---|---|
| `footer.html` | filter | html, layout, brand, links | HTML النهائي لتذييل الصفحة (بعد اكتمال عرض config/footer.php أو partial للقالب) |
| `footer.links` | filter | links, brand, layout | مصفوفة روابط التذييل |
| `layout.body.end` | filter | html, layout | قبل `</body>` في التخطيط |
| `layout.body.start` | filter | html, layout | بعد `<body>` في التخطيط |
| `layout.head` | filter | html, layout | قبل `</head>` في التخطيط؛ تُخرج القيمة المُرجَعة كما هي (يضع النواة هنا أولًا meta للمُولّد / الإصدار / القالب / اللغة) |
| `meta.robots` | filter | directives, layout, path | عند تجميع meta robots في head؛ يُرجع مصفوفة التوجيهات (مثل `['noindex']`)، والمصفوفة الفارغة تعني عدم الإخراج. يستخدم تخطيط لوحة الإدارة `noindex, nofollow` افتراضيًا، ويمكن للإضافات فتحه حسب المسار أو إضافة توجيهات مثل `noarchive` |
| `meta.tags` | filter | tags, layout | بعد اكتمال تجميع meta في head الصفحة؛ ما يبدأ بـ `og:` يُخرج كـ `property`، والباقي كـ `name` |
| `nav.items` | filter | items, userId | بعد اكتمال تجميع تنقّل الموقع (مشترك بين تخطيط PHP وواجهة Vue) |
| `viewer.props` | filter | viewer, userId, user | بعد اكتمال تجميع بيانات viewer لتطبيق SPA |

## نقاط التشغيل

### footer.html

- النوع: filter
- المعاملات: html, layout, brand, links
- التوقيت: HTML النهائي لتذييل الصفحة (بعد اكتمال عرض config/footer.php أو partial للقالب)
- نقاط التشغيل:
  - `src/Footer.php` (filter)

### footer.links

- النوع: filter
- المعاملات: links, brand, layout
- التوقيت: مصفوفة روابط التذييل
- نقاط التشغيل:
  - `src/Footer.php` (filter)

### layout.body.end

- النوع: filter
- المعاملات: html, layout
- التوقيت: قبل `</body>` في التخطيط
- نقاط التشغيل: يُطلق من تخطيط القالب؛ الكود المصدري في مستودعه الخاص

### layout.body.start

- النوع: filter
- المعاملات: html, layout
- التوقيت: بعد `<body>` في التخطيط
- نقاط التشغيل: يُطلق من تخطيط القالب؛ الكود المصدري في مستودعه الخاص

### layout.head

- النوع: filter
- المعاملات: html, layout
- التوقيت: قبل `</head>` في التخطيط؛ تُخرج القيمة المُرجَعة كما هي (يضع النواة هنا أولًا meta للمُولّد / الإصدار / القالب / اللغة)
- نقاط التشغيل: يُطلق من تخطيط القالب؛ الكود المصدري في مستودعه الخاص

### meta.robots

- النوع: filter
- المعاملات: directives, layout, path
- التوقيت: عند تجميع meta robots في head؛ يُرجع مصفوفة التوجيهات (مثل `['noindex']`)، والمصفوفة الفارغة تعني عدم الإخراج. يستخدم تخطيط لوحة الإدارة `noindex, nofollow` افتراضيًا، ويمكن للإضافات فتحه حسب المسار أو إضافة توجيهات مثل `noarchive`
- نقاط التشغيل:
  - `src/Meta.php` (filter)

### meta.tags

- النوع: filter
- المعاملات: tags, layout
- التوقيت: بعد اكتمال تجميع meta في head الصفحة؛ ما يبدأ بـ `og:` يُخرج كـ `property`، والباقي كـ `name`
- نقاط التشغيل:
  - `src/Meta.php` (filter)

### nav.items

- النوع: filter
- المعاملات: items, userId
- التوقيت: بعد اكتمال تجميع تنقّل الموقع (مشترك بين تخطيط PHP وواجهة Vue)
- نقاط التشغيل:
  - `src/Nav.php` (filter)

### viewer.props

- النوع: filter
- المعاملات: viewer, userId, user
- التوقيت: بعد اكتمال تجميع بيانات viewer لتطبيق SPA
- نقاط التشغيل:
  - `src/AppData.php` (filter)
