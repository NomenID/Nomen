# قالبها: صفحات بازیابی حساب

> این صفحه توسط `code-scripts/docgen.php` تولید میشود؛ پس از تغییر کد دوباره آن را تولید کنید — ویرایشهای دستی بازنویسی خواهند شد.
>
> منبع: محلهای فراخوانی `Response::view()` در کد و `docs-internal/docmeta/templates.json`

### recovery

درگاه درخواستهای بازیابی. اطلاعات حساب، راههای تماس و مدارک پشتیبان را پر کنید؛ با ثبت، یک تیکت ایجاد میشود.

- فایل: `templates/recovery.php`
- متغیرها: `title`, `ctx`, `genders`, `error`, `old`, `attachMax`, `attachMaxLabel`

### recovery-family

صفحه بازیابی مرتبط با گروه خانوادگی. هنگام طی مسیر سرپرست استفاده میشود و از درخواست عادی جدا است.

- فایل: `templates/recovery-family.php`
- متغیرها: `username`, `maskedGuardian`, `error`

### recovery-secure

صفحه تنظیم و نمایش اعتبارنامه بازیابی. کدهای بازیابی و اتصال جدید تأیید دومرحلهای در اینجا تکمیل میشوند؛ کد QR مربوط به `TotpSection` بهصورت محلی توسط افزونه totp-qr ترسیم میشود.

- فایل: `templates/recovery-secure.php`
- متغیرها: `title`, `username`, `methods`, `assistMethods`, `methodCount`, `requiredCount`, `extraMode`, `resetRequired`, `waived`, `resetDone`, `canFinish`, `supportEmail`, `emails`, `maxEmails`, `error`, `success`

### recovery-sent

صفحه اطلاعرسانی پس از ثبت موفق درخواست. وجود تیکت را افشا نمیکند تا برای جستوجوی حسابها استفاده نشود.

- فایل: `templates/recovery-sent.php`
- متغیرها: `title`, `contact`

