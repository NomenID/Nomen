# Шаблон: сторінки входу та реєстрації

> Цю сторінку генерує `code-scripts/docgen.php`; після зміни коду просто згенеруйте її заново — ручні правки буде перезаписано.
>
> Джерело: точки виклику `Response::view()` у коді та `docs-internal/docmeta/templates.json`

### login

Сторінка входу. П'ять способів перемикаються на одній сторінці: пароль, код підтвердження електронною поштою, тимчасовий ключ, біометрична перевірка та вхід через третю сторону; які з них показувати, вирішує перемикач «Спосіб входу» адміністратора.

- Файл: `templates/login.php`
- Змінні: `error`, `success`, `redirect_to`, `requireCaptcha`, `failedMethods`, `methods`
- Примітка: острів `LoginApp` монтується і бере на себе всю сторінку; без JavaScript показується лише повідомлення англійською, а чиста HTML-форма входу не надається.

### register

Сторінка реєстрації. Коли реєстрацію з паролем вимкнено, залишається лише кнопка входу через третю сторону; це рішення знаходиться у властивості `passwordRegistration` класу `RegisterApp`.

- Файл: `templates/register.php`
- Змінні: `error`, `old`, `detectedCountry`, `passwordRegistration`, `requireCaptcha`, `redirect_to`

### register-verify

Сторінка-підказка «перейдіть на свою пошту та натисніть посилання активації» після завершення реєстрації.

- Файл: `templates/register-verify.php`
- Змінні: `email`, `maskedEmail`, `isMinor`, `error`, `success`, `resendAfter`, `redirect_to`

### activate

Цільова сторінка посилання активації. Усі три результати — успіх, невдача або вже активовано — використовують цю саму сторінку й розрізняються через змінні.

- Файл: `templates/activate.php`
- Змінні: `error`, `success`, `email`, `is_minor`, `uses_guardian_address`, `redirect_to`

### 2fa-verify

Сторінка введення двоетапної перевірки. Після проходження перевірки входу процес зупиняється тут; сеанс справді створюється лише після введення правильного TOTP або коду відновлення.

- Файл: `templates/2fa-verify.php`
- Змінні: `pending`, `factors`, `firstFactor`, `emailChoices`, `error`

### authorize

Сторінка підтвердження авторизації OAuth. Перелічує назву застосунку, запитані області (scope) та поточний обліковий запис; за `prompt=none` або якщо авторизацію вже надано, ця сторінка не відображається.

- Файл: `templates/authorize.php`
- Змінні: `client`, `scope`, `state`, `user`, `scopeDescriptions`, `scopeRisks`, `requestedScopeList`, `redirectUri`, `clientId`, `responseType`, `isFirstParty`, `quickLogin`, `quickSettingsUrl`
- Примітка: без JavaScript показується лише повідомлення англійською, а форма авторизації не відображається.

### fast-pass

Сторінка тимчасового ключа (Fast Pass). Створює одноразові облікові дані для ситуацій, коли вводити пароль незручно.

- Файл: `templates/fast-pass.php`
- Змінні: `error`, `success`, `redirect_to`
- Примітка: острів `FastPassApp` монтується; без JavaScript показується лише повідомлення англійською, а чиста HTML-форма не надається.
