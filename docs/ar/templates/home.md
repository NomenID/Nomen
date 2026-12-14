# قوالب: الصفحة الرئيسية

> يتم إنشاء هذه الصفحة بواسطة `code-scripts/docgen.php`؛ أعد إنشاءها بعد تعديل الكود — سيتم الكتابة فوق أي تعديل يدوي.
>
> المصدر: نقاط استدعاء `Response::view()` في الكود و `docs-internal/docmeta/templates.json`

### home

الصفحة الرئيسية الافتراضية. إخراج PHP خالص؛ العنوان والعنوان الفرعي والأزرار تُقرأ من إعدادات الموقع، وتُحدد أقسام المحتوى بواسطة خطاف `homepage.sections`.

- الملف: `templates/home.php`
- المتغيرات: `home`، `brand`، `urls`، `links`

### home-page

الغلاف عندما تشير الصفحة الرئيسية إلى صفحة من Pages. يضع محتوى الصفحة داخل هيكل الموقع دون تنسيق إضافي.

- الملف: `templates/home-page.php`
- المتغيرات: `page`، `html`

### home-custom

الغلاف لقالب الصفحة الرئيسية المخصص. يُدمج HTML الذي يعيده `config/home-*.php` مباشرة؛ يستخدمه الموقع الرسمي لتركيب `home-nomenid.php`.

- الملف: `templates/home-custom.php`
- المتغيرات: `body`
