# config/identity-providers.php

> Ця сторінка генерується `code-scripts/docgen.php`; після зміни коду просто згенеруйте її заново — ручні правки буде перезаписано.
>
> Джерело: `config/identity-providers.php`

Попередньо задані конфігурації (presets) для входу через сторонні сервіси. У розділі «Способи входу» в адмінпанелі кожне поле можна перевизначити; ця таблиця — лише початкові значення під час створення нового постачальника. Назви полів відповідають ключам JSON, які повертає userinfo кожного сервісу.

Усього 56 позицій.

## github

| Ключ | Змінна середовища | Значення за замовчуванням | Опис |
|---|---|---|---|
| `github.logo` | — | /assets/providers/github.svg | Адреса значка на кнопці; якщо залишити порожнім, використовується перша літера |
| `github.name` | — | GitHub | Відображувана назва |
| `github.type` | — | oauth2 | Тип протоколу; наразі лише `oauth2` |
| `github.authorize_url` | — | https://github.com/login/oauth/authorize | Адреса сторінки авторизації, куди переходить браузер |
| `github.token_url` | — | https://github.com/login/oauth/access_token | Адреса для обміну на token |
| `github.userinfo_url` | — | https://api.github.com/user | Адреса для отримання даних користувача |
| `github.emails_url` | — | https://api.github.com/user/emails | Адреса для отримання списку електронних адрес; якщо залишити порожньою, запит не виконується |
| `github.scopes` | — | read:user user:email | Запитувані scope, розділені пробілами |
| `github.subject_field` | — | id | Поле в даних користувача, яке використовується як унікальний ID |
| `github.email_field` | — | email | Поле електронної пошти |
| `github.name_field` | — | name | Поле нікнейма |
| `github.avatar_field` | — | avatar_url | Поле аватара |
| `github.email_verified_field` | — | '' | Поле «чи підтверджено електронну пошту»; якщо залишити порожнім, довіряємо адресі, повернутій сервісом |
| `github.token_auth` | — | post | Куди класти облікові дані під час обміну на token: `post` — у тіло форми, `basic` — у заголовок Authorization |

## google

| Ключ | Змінна середовища | Значення за замовчуванням | Опис |
|---|---|---|---|
| `google.logo` | — | /assets/providers/google.svg | Адреса значка на кнопці; якщо залишити порожнім, використовується перша літера |
| `google.name` | — | Google | Відображувана назва |
| `google.type` | — | oidc | Тип протоколу; наразі лише `oauth2` |
| `google.authorize_url` | — | https://accounts.google.com/o/oauth2/v2/auth | Адреса сторінки авторизації, куди переходить браузер |
| `google.token_url` | — | https://oauth2.googleapis.com/token | Адреса для обміну на token |
| `google.userinfo_url` | — | https://openidconnect.googleapis.com/v1/userinfo | Адреса для отримання даних користувача |
| `google.emails_url` | — | '' | Адреса для отримання списку електронних адрес; якщо залишити порожньою, запит не виконується |
| `google.scopes` | — | openid profile email | Запитувані scope, розділені пробілами |
| `google.subject_field` | — | sub | Поле в даних користувача, яке використовується як унікальний ID |
| `google.email_field` | — | email | Поле електронної пошти |
| `google.name_field` | — | name | Поле нікнейма |
| `google.avatar_field` | — | picture | Поле аватара |
| `google.email_verified_field` | — | email_verified | Поле «чи підтверджено електронну пошту»; якщо залишити порожнім, довіряємо адресі, повернутій сервісом |
| `google.token_auth` | — | post | Куди класти облікові дані під час обміну на token: `post` — у тіло форми, `basic` — у заголовок Authorization |

## microsoft

| Ключ | Змінна середовища | Значення за замовчуванням | Опис |
|---|---|---|---|
| `microsoft.logo` | — | /assets/providers/microsoft.svg | Адреса значка на кнопці; якщо залишити порожнім, використовується перша літера |
| `microsoft.name` | — | Microsoft | Відображувана назва |
| `microsoft.type` | — | oidc | Тип протоколу; наразі лише `oauth2` |
| `microsoft.authorize_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/authorize | Адреса сторінки авторизації, куди переходить браузер |
| `microsoft.token_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/token | Адреса для обміну на token |
| `microsoft.userinfo_url` | — | https://graph.microsoft.com/oidc/userinfo | Адреса для отримання даних користувача |
| `microsoft.emails_url` | — | '' | Адреса для отримання списку електронних адрес; якщо залишити порожньою, запит не виконується |
| `microsoft.scopes` | — | openid profile email | Запитувані scope, розділені пробілами |
| `microsoft.subject_field` | — | sub | Поле в даних користувача, яке використовується як унікальний ID |
| `microsoft.email_field` | — | email | Поле електронної пошти |
| `microsoft.name_field` | — | name | Поле нікнейма |
| `microsoft.avatar_field` | — | picture | Поле аватара |
| `microsoft.email_verified_field` | — | '' | Поле «чи підтверджено електронну пошту»; якщо залишити порожнім, довіряємо адресі, повернутій сервісом |
| `microsoft.token_auth` | — | post | Куди класти облікові дані під час обміну на token: `post` — у тіло форми, `basic` — у заголовок Authorization |

## caellabid

| Ключ | Змінна середовища | Значення за замовчуванням | Опис |
|---|---|---|---|
| `caellabid.logo` | — | /assets/providers/caellabid.svg | Адреса значка на кнопці; якщо залишити порожнім, використовується перша літера |
| `caellabid.name` | — | CaelLabID | Відображувана назва |
| `caellabid.type` | — | oidc | Тип протоколу; наразі лише `oauth2` |
| `caellabid.authorize_url` | — | https://id.caellab.com/oauth/authorize | Адреса сторінки авторизації, куди переходить браузер |
| `caellabid.token_url` | — | https://id.caellab.com/oauth/token | Адреса для обміну на token |
| `caellabid.userinfo_url` | — | https://id.caellab.com/api/userinfo | Адреса для отримання даних користувача |
| `caellabid.emails_url` | — | '' | Адреса для отримання списку електронних адрес; якщо залишити порожньою, запит не виконується |
| `caellabid.scopes` | — | openid profile | Запитувані scope, розділені пробілами |
| `caellabid.subject_field` | — | sub | Поле в даних користувача, яке використовується як унікальний ID |
| `caellabid.email_field` | — | email | Поле електронної пошти |
| `caellabid.name_field` | — | display_name | Поле нікнейма |
| `caellabid.avatar_field` | — | avatar | Поле аватара |
| `caellabid.email_verified_field` | — | '' | Поле «чи підтверджено електронну пошту»; якщо залишити порожнім, довіряємо адресі, повернутій сервісом |
| `caellabid.token_auth` | — | post | Куди класти облікові дані під час обміну на token: `post` — у тіло форми, `basic` — у заголовок Authorization |
