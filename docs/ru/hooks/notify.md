# Хуки: Электронная почта и уведомления

> Эта страница создаётся скриптом `code-scripts/docgen.php`; перегенерируйте её после изменения кода — ручные правки будут перезаписаны.
>
> Источник: `docs-internal/docmeta/hooks.json` и места вызовов `Hooks::filter` / `Hooks::emit` в коде

## Хуки этой группы

| Хук | Тип | Аргументы | Когда |
|---|---|---|---|
| `email.sending` | filter | payload (to / subject / body), embedded | перед фактической отправкой через SMTP; возвращаемый массив заменяет её |
| `email.sent` | run | to, subject, ok, error | после завершения отправки SMTP (срабатывает при успехе или ошибке); не настроенный SMTP / отсутствующий vendor также считается `ok=false` |
| `notification.created` | run | userId, category, title, body, notificationId | после сохранения внутреннего уведомления сайта, перед отправкой письма |

## Места вызовов

### email.sending

- Тип: filter
- Аргументы: payload (to / subject / body), embedded
- Когда: перед фактической отправкой через SMTP; возвращаемый массив заменяет её
- Места вызовов:
  - `src/Email.php` (filter)

### email.sent

- Тип: run
- Аргументы: to, subject, ok, error
- Когда: после завершения отправки SMTP (срабатывает при успехе или ошибке); не настроенный SMTP / отсутствующий vendor также считается `ok=false`
- Места вызовов:
  - `src/Email.php` (run)

### notification.created

- Тип: run
- Аргументы: userId, category, title, body, notificationId
- Когда: после сохранения внутреннего уведомления сайта, перед отправкой письма
- Места вызовов:
  - `src/NotificationHelper.php` (run)

