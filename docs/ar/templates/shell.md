# القالب: غلاف الصفحة

> تُنشئ هذه الصفحة `code-scripts/docgen.php`؛ أعد توليدها بعد تعديل الكود؛ التعديل اليدوي سيُستبدل.
>
> المصدر: مواضع استدعاء `Response::view()` في الكود و`docs-internal/docmeta/templates.json`

### app-shell

غلاف تطبيق Vue الأمامي. يُخرج نقطة التركيب والبيانات الأولية فقط؛ محتوى الصفحة يتولاه توجيه الواجهة الأمامية.

- الملف: `templates/app-shell.php`
- المتغيرات: `appProps`، `title`

### admin-shell

غلاف تطبيق Vue للإدارة. مثل الواجهة الأمامية، هو نقطة تركيب + بيانات أولية؛ التخطيط يوفره قالب `admin-app.php` الخاص بالواجهة.

- الملف: `templates/admin-shell.php`
- المتغيرات: `appProps`

### special

غلاف الصفحات الخاصة. صفحات الإصدارات وصفحات الترخيص وصفحات الإضافات — كل صفحات `/special/<slug>` تستخدم هذه الطبقة.

- الملف: `templates/special.php`
- المتغيرات: `title`، `body`، `n`، `name`، `extraCss`
  - `hideTitle`: مرر true لعدم عرض عنوان الصفحة (يستخدمه إضافة Pages)
  - `pageClass`: صنف يُضاف إلى الحاوية، مثل `special-page--docs`
  - `extraCss`: مصفوفة عناوين أنماط إضافية
