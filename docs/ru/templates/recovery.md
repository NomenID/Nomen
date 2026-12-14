# Шаблоны: Страницы восстановления учётной записи

> Эта страница создаётся скриптом `code-scripts/docgen.php`; перегенерируйте её после изменения кода — ручные правки будут перезаписаны.
>
> Источник: места вызовов `Response::view()` в коде и `docs-internal/docmeta/templates.json`

### recovery

Точка входа заявок на восстановление. Заполните данные учётной записи, контактные данные и подтверждающие материалы; после отправки создаётся заявка.

- Файл: `templates/recovery.php`
- Переменные: `title`, `ctx`, `genders`, `error`, `old`, `attachMax`, `attachMaxLabel`

### recovery-family

Страница восстановления, связанная с семейными группами. Используется на пути через опекуна, отдельно от обычной заявки.

- Файл: `templates/recovery-family.php`
- Переменные: `username`, `maskedGuardian`, `error`

### recovery-secure

Страница настройки и отображения учётных данных восстановления. Коды восстановления и новые привязки двухфакторной проверки завершаются здесь; QR-код секции `TotpSection` рисуется локально плагином totp-qr.

- Файл: `templates/recovery-secure.php`
- Переменные: `title`, `username`, `methods`, `assistMethods`, `methodCount`, `requiredCount`, `extraMode`, `resetRequired`, `waived`, `resetDone`, `canFinish`, `supportEmail`, `emails`, `maxEmails`, `error`, `success`

### recovery-sent

Страница уведомления после успешной отправки заявки. Не раскрывает, существует ли заявка, чтобы её нельзя было использовать для проверки учётных записей.

- Файл: `templates/recovery-sent.php`
- Переменные: `title`, `contact`

