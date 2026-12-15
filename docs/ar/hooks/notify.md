# الخطافات: البريد الإلكتروني والإشعارات

> تُنشأ هذه الصفحة بواسطة `code-scripts/docgen.php`؛ أعد توليدها بعد تغيير الكود — ستُستبدل التعديلات اليدوية.
>
> المصدر: `docs-internal/docmeta/hooks.json` ومواضع استدعاء `Hooks::filter` / `Hooks::emit` في الكود

## خطافات هذه المجموعة

| الخطاف | النوع | الوسائط | متى |
|---|---|---|---|
| `email.recipients` | filter | to, subject | `Email::sendDetailed()` بعد `email.sending` وقبل فحص علامة الكبح والتسليم؛ `to` هو عنوان المستلم الحالي، وإرجاع نص غير فارغ يعيد التوجيه (مثل تحويل الكل إلى بريد واحد في بيئة الاختبار) |
| `email.sending` | filter | payload (to / subject / body), embedded | قبل التسليم الفعلي عبر SMTP؛ يمكن استبدال المصفوفة المُرجعة |
| `email.sent` | run | to, subject, ok, error | بعد انتهاء تسليم SMTP (يُطلق عند النجاح أو الفشل)؛ عدم تكوين SMTP / غياب vendor يُعد أيضًا `ok=false` |
| `email.template.data` | filter | opts, locale | قبل أن تترجم `EmailTemplate::render()` النص وتجمع HTML؛ `opts` هو title / subtitle / preheader / badge / blocks / button / footnote / prefs_url، و`locale` لغة المستلم. إرجاع مصفوفة يستبدل بيانات القالب |
| `notification.created` | run | userId, category, title, body, notificationId | بعد تخزين الإشعار داخل الموقع وقبل إرسال البريد الإلكتروني |
| `notification.recipient` | filter | to, userId, context | بعد أن يحتاج إشعار النظام إلى إرسال بريد وقد حُدّد عنوان المستلم (بما في ذلك تحويل حسابات القاصرين إلى بريد الوصي)؛ `context` فيه category / title / email. إرجاع نص غير فارغ يستبدل عنوان المستلم |

## مواضع الاستدعاء

### email.recipients

- النوع: filter
- الوسائط: to, subject
- متى: `Email::sendDetailed()` بعد `email.sending` وقبل فحص علامة الكبح والتسليم؛ `to` هو عنوان المستلم الحالي، وإرجاع نص غير فارغ يعيد التوجيه (مثل تحويل الكل إلى بريد واحد في بيئة الاختبار)
- مواضع الاستدعاء:
  - `src/Email.php` (filter)

### email.sending

- النوع: filter
- الوسائط: payload (to / subject / body), embedded
- متى: قبل التسليم الفعلي عبر SMTP؛ يمكن استبدال المصفوفة المُرجعة
- مواضع الاستدعاء:
  - `src/Email.php` (filter)

### email.sent

- النوع: run
- الوسائط: to, subject, ok, error
- متى: بعد انتهاء تسليم SMTP (يُطلق عند النجاح أو الفشل)؛ عدم تكوين SMTP / غياب vendor يُعد أيضًا `ok=false`
- مواضع الاستدعاء:
  - `src/Email.php` (run)

### email.template.data

- النوع: filter
- الوسائط: opts, locale
- متى: قبل أن تترجم `EmailTemplate::render()` النص وتجمع HTML؛ `opts` هو title / subtitle / preheader / badge / blocks / button / footnote / prefs_url، و`locale` لغة المستلم. إرجاع مصفوفة يستبدل بيانات القالب
- مواضع الاستدعاء:
  - `src/EmailTemplate.php` (filter)

### notification.created

- النوع: run
- الوسائط: userId, category, title, body, notificationId
- متى: بعد تخزين الإشعار داخل الموقع وقبل إرسال البريد الإلكتروني
- مواضع الاستدعاء:
  - `src/NotificationHelper.php` (run)

### notification.recipient

- النوع: filter
- الوسائط: to, userId, context
- متى: بعد أن يحتاج إشعار النظام إلى إرسال بريد وقد حُدّد عنوان المستلم (بما في ذلك تحويل حسابات القاصرين إلى بريد الوصي)؛ `context` فيه category / title / email. إرجاع نص غير فارغ يستبدل عنوان المستلم
- مواضع الاستدعاء:
  - `src/NotificationHelper.php` (filter)
