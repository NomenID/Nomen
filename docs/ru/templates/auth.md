# Шаблон: страницы входа и регистрации

> Эта страница генерируется скриптом `code-scripts/docgen.php`; после изменения кода просто перегенерируйте её — ручные правки будут перезаписаны.
>
> Источник: точки вызова `Response::view()` в коде и `docs-internal/docmeta/templates.json`

### login

Страница входа. Пять способов переключаются на одной странице: пароль, код подтверждения по электронной почте, временный ключ, биометрическая проверка и вход через третью сторону; какие из них отображаются, решает переключатель «Способ входа» администратора.

- Файл: `templates/login.php`
- Переменные: `error`, `success`, `redirect_to`, `requireCaptcha`, `failedMethods`, `methods`
- Примечание: остров `LoginApp` монтируется и берёт на себя всю страницу; без JavaScript показывается только сообщение на английском, чистая HTML-форма входа не предоставляется.

### register

Страница регистрации. Когда регистрация с паролем отключена, остаётся только кнопка входа через третью сторону; это решение находится в свойстве `passwordRegistration` класса `RegisterApp`.

- Файл: `templates/register.php`
- Переменные: `error`, `old`, `detectedCountry`, `passwordRegistration`, `requireCaptcha`, `redirect_to`

### register-verify

Страница-подсказка «перейдите на свою почту и нажмите ссылку активации» после завершения регистрации.

- Файл: `templates/register-verify.php`
- Переменные: `email`, `maskedEmail`, `isMinor`, `error`, `success`, `resendAfter`, `redirect_to`

### activate

Целевая страница ссылки активации. Все три результата — успех, неудача или уже активирован — используют эту же страницу и различаются через переменные.

- Файл: `templates/activate.php`
- Переменные: `error`, `success`, `email`, `is_minor`, `uses_guardian_address`, `redirect_to`

### 2fa-verify

Страница ввода двухэтапной проверки. После прохождения проверки входа процесс останавливается здесь; сеанс действительно создаётся только при вводе правильного TOTP или кода восстановления.

- Файл: `templates/2fa-verify.php`
- Переменные: `pending`, `factors`, `firstFactor`, `emailChoices`, `error`

### authorize

Страница подтверждения авторизации OAuth. Перечисляет название приложения, запрошенные области (scope) и текущую учётную запись; при `prompt=none` или если авторизация уже выдана, эта страница не отображается.

- Файл: `templates/authorize.php`
- Переменные: `client`, `scope`, `state`, `user`, `scopeDescriptions`, `scopeRisks`, `requestedScopeList`, `redirectUri`, `clientId`, `responseType`, `isFirstParty`, `quickLogin`, `quickSettingsUrl`
- Примечание: без JavaScript показывается только сообщение на английском, а форма авторизации не отображается.

### fast-pass

Страница временного ключа (Fast Pass). Создаёт одноразовые учётные данные для ситуаций, когда ввод пароля неудобен.

- Файл: `templates/fast-pass.php`
- Переменные: `error`, `success`, `redirect_to`
- Примечание: остров `FastPassApp` монтируется; без JavaScript показывается только сообщение на английском, чистая HTML-форма не предоставляется.
