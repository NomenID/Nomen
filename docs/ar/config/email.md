# config/email.php

> تُنشأ هذه الصفحة بواسطة `code-scripts/docgen.php`؛ أعد توليدها بعد تعديل الكود — أي تعديل يدوي سيُستبدل.
>
> المصدر: `config/email.php`

إعداد إرسال SMTP. إذا تُركت الكتلة بأكملها فارغة، لن يُرسل أي بريد: تفعيل التسجيل واستعادة كلمة المرور ورسائل الإشعارات تُتخطى بصمت، والوظائف نفسها لا تتأثر.

إجمالي العناصر: 7.

## عناصر الإعداد

| المفتاح | متغير البيئة | القيمة الافتراضية | الوصف |
|---|---|---|---|
| `host` | `SMTP_HOST` | '' | — |
| `port` | `SMTP_PORT` | 587 | — |
| `username` | `SMTP_USERNAME` | '' | — |
| `password` | `SMTP_PASSWORD` | '' | — |
| `from_email` | `SMTP_FROM_EMAIL` | '' | — |
| `from_name` | `SMTP_FROM_NAME` | — | — |
| `encryption` | `SMTP_ENCRYPTION` | tls | — |
