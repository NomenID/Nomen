# الخطافات: البريد الإلكتروني والإشعارات

> تُنشأ هذه الصفحة بواسطة `code-scripts/docgen.php`؛ أعد توليدها بعد تغيير الكود — ستُستبدل التعديلات اليدوية.
>
> المصدر: `docs-internal/docmeta/hooks.json` ومواضع استدعاء `Hooks::filter` / `Hooks::emit` في الكود

## خطافات هذه المجموعة

| الخطاف | النوع | الوسائط | متى |
|---|---|---|---|
| `email.sending` | filter | payload (to / subject / body), embedded | قبل التسليم الفعلي عبر SMTP؛ يمكن استبدال المصفوفة المُرجعة |
| `email.sent` | run | to, subject, ok, error | بعد انتهاء تسليم SMTP (يُطلق عند النجاح أو الفشل)؛ عدم تكوين SMTP / غياب vendor يُعد أيضًا `ok=false` |
| `notification.created` | run | userId, category, title, body, notificationId | بعد تخزين الإشعار داخل الموقع وقبل إرسال البريد الإلكتروني |

## مواضع الاستدعاء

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

### notification.created

- النوع: run
- الوسائط: userId, category, title, body, notificationId
- متى: بعد تخزين الإشعار داخل الموقع وقبل إرسال البريد الإلكتروني
- مواضع الاستدعاء:
  - `src/NotificationHelper.php` (run)

