# هوکها: ایمیل و اعلانها

> این صفحه توسط `code-scripts/docgen.php` تولید میشود؛ پس از تغییر کد دوباره آن را تولید کنید — ویرایشهای دستی بازنویسی خواهند شد.
>
> منبع: `docs-internal/docmeta/hooks.json` و محلهای فراخوانی `Hooks::filter` / `Hooks::emit` در کد

## هوکهای این گروه

| هوک | نوع | آرگومانها | زمان |
|---|---|---|---|
| `email.sending` | filter | payload (to / subject / body), embedded | پیش از تحویل واقعی SMTP؛ آرایه بازگرداندهشده جایگزین آن میشود |
| `email.sent` | run | to, subject, ok, error | پس از پایان تحویل SMTP (در موفقیت یا شکست فراخوانی میشود)؛ SMTP پیکربندینشده / نبود vendor نیز `ok=false` محسوب میشود |
| `notification.created` | run | userId, category, title, body, notificationId | پس از ذخیره اعلان داخل سایت، پیش از ارسال ایمیل |

## محلهای فراخوانی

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

### notification.created

- نوع: run
- آرگومانها: userId, category, title, body, notificationId
- زمان: پس از ذخیره اعلان داخل سایت، پیش از ارسال ایمیل
- محلهای فراخوانی:
  - `src/NotificationHelper.php` (run)

