# config/csp.php

> تُنشأ هذه الصفحة بواسطة `code-scripts/docgen.php`؛ أعد توليدها بعد تغيير الكود — أي تعديلات يدوية ستُستبدل.
>
> المصدر: `config/csp.php`

سياسة أمان المحتوى: افتراضيًا تُرسل التقارير فقط (Content-Security-Policy-Report-Only)؛ بعد أن يطّلع مسؤول الموقع على سجلات `/csp-report` يمكن التبديل إلى enforce. الوضع enforce يمنع السكربتات المضمّنة وخصائص `onclick` التي لا تحمل nonce في السكِنات / الإضافات.

إجمالي ٤ عناصر.

## عناصر الإعداد

| المفتاح | متغير البيئة | القيمة الافتراضية | الوصف |
|---|---|---|---|
| `mode` | `NOMEN_CSP_MODE` | report | — |
| `report_uri` | — | /csp-report | عنوان URL لتقارير الانتهاكات. القيمة الفارغة = بدون report-uri. |
| `script_src` | — | مصفوفة فارغة | مصادر إضافية تُلحق بـ `script-src`، مثل `['https://verify.example.com']`. فارغ = هذا الموقع فقط والسكربتات المضمّنة التي تحمل nonce الطلب. |
| `connect_src` | — | مصفوفة فارغة | مصادر إضافية تُلحق بـ `connect-src`، مثل `['https://api.example.com']`. فارغ = طلبات same-origin فقط. |
