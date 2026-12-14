# config/passwords.php

> تُنشأ هذه الصفحة بواسطة `code-scripts/docgen.php`؛ أعد إنشاءها بعد تعديل الكود — أي تعديل يدوي سيُستبدل.
>
> المصدر: `config/passwords.php`

تجزئة كلمات المرور. افتراضيًا يُختار Argon2id أوتوماتيكيًا حسب قدرات المضيف؛ وعندما لا تتوفر Argon2 في PHP أو لا تتسع `memory_limit` يُستبدل بـ bcrypt أوتوماتيكيًا. لا يؤثر التغيير إلا على التجزئات الجديدة المكتوبة بعد ذلك؛ أما التجزئات الموجودة فتُعاد كتابتها أوتوماتيكيًا عند تسجيل دخول المستخدم التالي وفق `upgrade`.

إجمالًا 3 عناصر.

## عناصر الإعداد

| المفتاح | متغير البيئة | القيمة الافتراضية | الوصف |
|---|---|---|---|
| `algorithm` | — | auto | auto (default; use Argon2id when available and memory allows) / argon2id / bcrypt |
| `options` | — | مصفوفة فارغة | Options passed to password_hash. Empty = PHP defaults (argon2id 64 MiB / 4 passes / 1 thread, bcrypt cost 12). |
| `upgrade` | — | on_login | on_login (default; rehash old algorithms/options on successful sign-in) / off (wait for a password change) |
