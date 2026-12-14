# Хуки: Електронна пошта та сповіщення

> Цю сторінку створює `code-scripts/docgen.php`; повторно згенеруйте її після зміни коду — ручні правки буде перезаписано.
>
> Джерело: `docs-internal/docmeta/hooks.json` та місця викликів `Hooks::filter` / `Hooks::emit` у коді

## Хуки цієї групи

| Хук | Тип | Аргументи | Коли |
|---|---|---|---|
| `email.sending` | filter | payload (to / subject / body), embedded | перед фактичним надсиланням через SMTP; повернутий масив замінює його |
| `email.sent` | run | to, subject, ok, error | після завершення надсилання SMTP (спрацьовує і при успіху, і при помилці); неналаштований SMTP / відсутній vendor також вважається `ok=false` |
| `notification.created` | run | userId, category, title, body, notificationId | після збереження внутрішнього сповіщення сайту, перед надсиланням листа |

## Місця викликів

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

### notification.created

- Тип: run
- Аргументи: userId, category, title, body, notificationId
- Коли: після збереження внутрішнього сповіщення сайту, перед надсиланням листа
- Місця викликів:
  - `src/NotificationHelper.php` (run)

