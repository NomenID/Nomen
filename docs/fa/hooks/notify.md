# هوکها: ایمیل و اعلانها

> این صفحه توسط `code-scripts/docgen.php` تولید میشود؛ پس از تغییر کد دوباره آن را تولید کنید — ویرایشهای دستی بازنویسی خواهند شد.
>
> منبع: `docs-internal/docmeta/hooks.json` و محلهای فراخوانی `Hooks::filter` / `Hooks::emit` در کد

## هوکهای این گروه

| هوک | نوع | آرگومانها | زمان |
|---|---|---|---|
| `email.recipients` | filter | to, subject | `Email::sendDetailed()` پس از `email.sending` و پیش از بررسی پرچم بازداری و تحویل؛ `to` نشانی گیرندهٔ فعلی است و برگرداندن رشتهٔ غیرخالی می‌تواند تحویل را تغییر دهد (مثلاً در محیط آزمایش همه به یک ایمیل بروند) |
| `email.sending` | filter | payload (to / subject / body), embedded | پیش از تحویل واقعی SMTP؛ آرایه بازگرداندهشده جایگزین آن میشود |
| `email.sent` | run | to, subject, ok, error | پس از پایان تحویل SMTP (در موفقیت یا شکست فراخوانی میشود)؛ SMTP پیکربندینشده / نبود vendor نیز `ok=false` محسوب میشود |
| `email.template.data` | filter | opts, locale | پیش از اینکه `EmailTemplate::render()` متن را ترجمه و HTML را بسازد؛ `opts` شامل title / subtitle / preheader / badge / blocks / button / footnote / prefs_url و `locale` زبان گیرنده است. برگرداندن آرایه جایگزین داده‌های قالب می‌شود |
| `notification.created` | run | userId, category, title, body, notificationId | پس از ذخیره اعلان داخل سایت، پیش از ارسال ایمیل |
| `notification.recipient` | filter | to, userId, context | پس از اینکه اعلان سامانه باید ایمیل بفرستد و نشانی گیرنده تعیین شد (از جمله تبدیل حساب‌های کم‌سن به ایمیل سرپرست)؛ `context` دارای category / title / email است. برگرداندن رشتهٔ غیرخالی جایگزین نشانی گیرنده می‌شود |

## محلهای فراخوانی

### email.recipients

- نوع: filter
- آرگومانها: to, subject
- زمان: `Email::sendDetailed()` پس از `email.sending` و پیش از بررسی پرچم بازداری و تحویل؛ `to` نشانی گیرندهٔ فعلی است و برگرداندن رشتهٔ غیرخالی می‌تواند تحویل را تغییر دهد (مثلاً در محیط آزمایش همه به یک ایمیل بروند)
- محلهای فراخوانی:
  - `src/Email.php` (filter)

### email.sending

- نوع: filter
- آرگومانها: payload (to / subject / body), embedded
- زمان: پیش از تحویل واقعی SMTP؛ آرایه بازگرداندهشده جایگزین آن میشود
- محلهای فراخوانی:
  - `src/Email.php` (filter)

### email.sent

- نوع: run
- آرگومانها: to, subject, ok, error
- زمان: پس از پایان تحویل SMTP (در موفقیت یا شکست فراخوانی میشود)؛ SMTP پیکربندینشده / نبود vendor نیز `ok=false` محسوب میشود
- محلهای فراخوانی:
  - `src/Email.php` (run)

### email.template.data

- نوع: filter
- آرگومانها: opts, locale
- زمان: پیش از اینکه `EmailTemplate::render()` متن را ترجمه و HTML را بسازد؛ `opts` شامل title / subtitle / preheader / badge / blocks / button / footnote / prefs_url و `locale` زبان گیرنده است. برگرداندن آرایه جایگزین داده‌های قالب می‌شود
- محلهای فراخوانی:
  - `src/EmailTemplate.php` (filter)

### notification.created

- نوع: run
- آرگومانها: userId, category, title, body, notificationId
- زمان: پس از ذخیره اعلان داخل سایت، پیش از ارسال ایمیل
- محلهای فراخوانی:
  - `src/NotificationHelper.php` (run)

### notification.recipient

- نوع: filter
- آرگومانها: to, userId, context
- زمان: پس از اینکه اعلان سامانه باید ایمیل بفرستد و نشانی گیرنده تعیین شد (از جمله تبدیل حساب‌های کم‌سن به ایمیل سرپرست)؛ `context` دارای category / title / email است. برگرداندن رشتهٔ غیرخالی جایگزین نشانی گیرنده می‌شود
- محلهای فراخوانی:
  - `src/NotificationHelper.php` (filter)
