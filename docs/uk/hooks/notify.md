# Хуки: Електронна пошта та сповіщення

> Цю сторінку створює `code-scripts/docgen.php`; повторно згенеруйте її після зміни коду — ручні правки буде перезаписано.
>
> Джерело: `docs-internal/docmeta/hooks.json` та місця викликів `Hooks::filter` / `Hooks::emit` у коді

## Хуки цієї групи

| Хук | Тип | Аргументи | Коли |
|---|---|---|---|
| `email.recipients` | filter | to, subject | `Email::sendDetailed()` після `email.sending` і до перевірки прапорця придушення та доставки; `to` — поточна адреса одержувача; повернення непорожнього рядка перенаправляє доставку (наприклад, у тестовому середовищі все в одну скриньку) |
| `email.sending` | filter | payload (to / subject / body), embedded | перед фактичним надсиланням через SMTP; повернутий масив замінює його |
| `email.sent` | run | to, subject, ok, error | після завершення надсилання SMTP (спрацьовує і при успіху, і при помилці); неналаштований SMTP / відсутній vendor також вважається `ok=false` |
| `email.template.data` | filter | opts, locale | `EmailTemplate::render()` до перекладу тексту й збирання HTML; `opts` — це title / subtitle / preheader / badge / blocks / button / footnote / prefs_url, `locale` — мова одержувача. Повернення масиву замінює дані шаблону |
| `notification.created` | run | userId, category, title, body, notificationId | після збереження внутрішнього сповіщення сайту, перед надсиланням листа |
| `notification.recipient` | filter | to, userId, context | Після того як системне сповіщення має надіслати лист і адресу одержувача визначено (зокрема перенаправлення листів для неповнолітніх на пошту опікуна); у `context` є category / title / email. Повернення непорожнього рядка замінює адресу одержувача |

## Місця викликів

### email.recipients

- Тип: filter
- Аргументи: to, subject
- Коли: `Email::sendDetailed()` після `email.sending` і до перевірки прапорця придушення та доставки; `to` — поточна адреса одержувача; повернення непорожнього рядка перенаправляє доставку (наприклад, у тестовому середовищі все в одну скриньку)
- Місця викликів:
  - `src/Email.php` (filter)

### email.sending

- Тип: filter
- Аргументи: payload (to / subject / body), embedded
- Коли: перед фактичним надсиланням через SMTP; повернутий масив замінює його
- Місця викликів:
  - `src/Email.php` (filter)

### email.sent

- Тип: run
- Аргументи: to, subject, ok, error
- Коли: після завершення надсилання SMTP (спрацьовує і при успіху, і при помилці); неналаштований SMTP / відсутній vendor також вважається `ok=false`
- Місця викликів:
  - `src/Email.php` (run)

### email.template.data

- Тип: filter
- Аргументи: opts, locale
- Коли: `EmailTemplate::render()` до перекладу тексту й збирання HTML; `opts` — це title / subtitle / preheader / badge / blocks / button / footnote / prefs_url, `locale` — мова одержувача. Повернення масиву замінює дані шаблону
- Місця викликів:
  - `src/EmailTemplate.php` (filter)

### notification.created

- Тип: run
- Аргументи: userId, category, title, body, notificationId
- Коли: після збереження внутрішнього сповіщення сайту, перед надсиланням листа
- Місця викликів:
  - `src/NotificationHelper.php` (run)

### notification.recipient

- Тип: filter
- Аргументи: to, userId, context
- Коли: Після того як системне сповіщення має надіслати лист і адресу одержувача визначено (зокрема перенаправлення листів для неповнолітніх на пошту опікуна); у `context` є category / title / email. Повернення непорожнього рядка замінює адресу одержувача
- Місця викликів:
  - `src/NotificationHelper.php` (filter)
