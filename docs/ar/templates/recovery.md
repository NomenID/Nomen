# القوالب: صفحات استرداد الحساب

> تُنشأ هذه الصفحة بواسطة `code-scripts/docgen.php`؛ أعد توليدها بعد تغيير الكود — ستُستبدل التعديلات اليدوية.
>
> المصدر: مواضع استدعاء `Response::view()` في الكود و`docs-internal/docmeta/templates.json`

### recovery

مدخل طلب الاسترداد. املأ معلومات الحساب وبيانات الاتصال والمستندات الداعمة؛ يُنشئ الإرسال تذكرة.

- الملف: `templates/recovery.php`
- المتغيرات: `title`, `ctx`, `genders`, `error`, `old`, `attachMax`, `attachMaxLabel`

### recovery-family

صفحة الاسترداد المتعلقة بمجموعة العائلة. تُستخدم عند سلوك مسار ولي الأمر، منفصلة عن الطلب العادي.

- الملف: `templates/recovery-family.php`
- المتغيرات: `username`, `maskedGuardian`, `error`

### recovery-secure

صفحة إعداد وعرض بيانات اعتماد الاسترداد. تُكتمل هنا أكواد الاسترداد وربط التحقق بخطوتين الجديد؛ رمز QR الخاص بـ `TotpSection` يُرسم محليًا بواسطة إضافة totp-qr.

- الملف: `templates/recovery-secure.php`
- المتغيرات: `title`, `username`, `methods`, `assistMethods`, `methodCount`, `requiredCount`, `extraMode`, `resetRequired`, `waived`, `resetDone`, `canFinish`, `supportEmail`, `emails`, `maxEmails`, `error`, `success`

### recovery-sent

صفحة إشعار نجاح إرسال الطلب. لا تكشف عن وجود تذكرة، لتجنب استخدامها لاستكشاف الحسابات.

- الملف: `templates/recovery-sent.php`
- المتغيرات: `title`, `contact`

