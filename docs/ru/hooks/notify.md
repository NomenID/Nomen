# Хуки: Электронная почта и уведомления

> Эта страница создаётся скриптом `code-scripts/docgen.php`; перегенерируйте её после изменения кода — ручные правки будут перезаписаны.
>
> Источник: `docs-internal/docmeta/hooks.json` и места вызовов `Hooks::filter` / `Hooks::emit` в коде

## Хуки этой группы

| Хук | Тип | Аргументы | Когда |
|---|---|---|---|
| `email.recipients` | filter | to, subject | `Email::sendDetailed()` после `email.sending` и до проверки флага подавления и доставки; `to` — текущий адрес получателя; возврат непустой строки перенаправляет доставку (например, в тестовой среде всё в один ящик) |
| `email.sending` | filter | payload (to / subject / body), embedded | перед фактической отправкой через SMTP; возвращаемый массив заменяет её |
| `email.sent` | run | to, subject, ok, error | после завершения отправки SMTP (срабатывает при успехе или ошибке); не настроенный SMTP / отсутствующий vendor также считается `ok=false` |
| `email.template.data` | filter | opts, locale | `EmailTemplate::render()` до перевода текста и сборки HTML; `opts` — это title / subtitle / preheader / badge / blocks / button / footnote / prefs_url, `locale` — язык получателя. Возврат массива заменяет данные шаблона |
| `notification.created` | run | userId, category, title, body, notificationId | после сохранения внутреннего уведомления сайта, перед отправкой письма |
| `notification.recipient` | filter | to, userId, context | После того как системное уведомление готово отправить письмо и адрес получателя определён (включая перенаправление писем для несовершеннолетних на почту опекуна); в `context` есть category / title / email. Возврат непустой строки заменяет адрес получателя |

## Места вызовов

### email.recipients

- Тип: filter
- Аргументы: to, subject
- Когда: `Email::sendDetailed()` после `email.sending` и до проверки флага подавления и доставки; `to` — текущий адрес получателя; возврат непустой строки перенаправляет доставку (например, в тестовой среде всё в один ящик)
- Места вызовов:
  - `src/Email.php` (filter)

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

### email.template.data

- Тип: filter
- Аргументы: opts, locale
- Когда: `EmailTemplate::render()` до перевода текста и сборки HTML; `opts` — это title / subtitle / preheader / badge / blocks / button / footnote / prefs_url, `locale` — язык получателя. Возврат массива заменяет данные шаблона
- Места вызовов:
  - `src/EmailTemplate.php` (filter)

### notification.created

- Тип: run
- Аргументы: userId, category, title, body, notificationId
- Когда: после сохранения внутреннего уведомления сайта, перед отправкой письма
- Места вызовов:
  - `src/NotificationHelper.php` (run)

### notification.recipient

- Тип: filter
- Аргументы: to, userId, context
- Когда: После того как системное уведомление готово отправить письмо и адрес получателя определён (включая перенаправление писем для несовершеннолетних на почту опекуна); в `context` есть category / title / email. Возврат непустой строки заменяет адрес получателя
- Места вызовов:
  - `src/NotificationHelper.php` (filter)
