# config/identity-providers.php

> Эта страница генерируется `code-scripts/docgen.php`; повторно сгенерируйте её после изменения кода — ручные правки будут перезаписаны.
>
> Источник: `config/identity-providers.php`

Пресеты для входа через сторонние сервисы. Каждое поле можно переопределить в разделе администратора «Способы входа»; эта таблица содержит только начальные значения, используемые при создании провайдера. Имена полей соответствуют ключам JSON, возвращаемым userinfo каждого провайдера.

Всего 56 элементов.

## github

| Ключ | Переменная окружения | По умолчанию | Описание |
|---|---|---|---|
| `github.logo` | — | /assets/providers/github.svg | URL значка на кнопке; если пусто — используется первая буква |
| `github.name` | — | GitHub | Отображаемое имя |
| `github.type` | — | oauth2 | Тип протокола; на данный момент только `oauth2` |
| `github.authorize_url` | — | https://github.com/login/oauth/authorize | URL страницы авторизации; куда браузер перенаправляется |
| `github.token_url` | — | https://github.com/login/oauth/access_token | URL для обмена токена |
| `github.userinfo_url` | — | https://api.github.com/user | URL для получения данных пользователя |
| `github.emails_url` | — | https://api.github.com/user/emails | URL для получения списка писем; пусто — не запрашивается |
| `github.scopes` | — | read:user user:email | Запрашиваемые scope, разделённые пробелами |
| `github.subject_field` | — | id | Поле в данных пользователя, используемое как уникальный идентификатор |
| `github.email_field` | — | email | Поле адреса электронной почты |
| `github.name_field` | — | name | Поле отображаемого имени |
| `github.avatar_field` | — | avatar_url | Поле аватара |
| `github.email_verified_field` | — | '' | Поле «подтверждён ли адрес электронной почты»; пусто — доверять адресу, возвращённому провайдером |
| `github.token_auth` | — | post | Куда помещаются учётные данные при обмене токена: `post` — в тело формы, `basic` — в заголовок Authorization |

## google

| Ключ | Переменная окружения | По умолчанию | Описание |
|---|---|---|---|
| `google.logo` | — | /assets/providers/google.svg | URL значка на кнопке; если пусто — используется первая буква |
| `google.name` | — | Google | Отображаемое имя |
| `google.type` | — | oidc | Тип протокола; на данный момент только `oauth2` |
| `google.authorize_url` | — | https://accounts.google.com/o/oauth2/v2/auth | URL страницы авторизации; куда браузер перенаправляется |
| `google.token_url` | — | https://oauth2.googleapis.com/token | URL для обмена токена |
| `google.userinfo_url` | — | https://openidconnect.googleapis.com/v1/userinfo | URL для получения данных пользователя |
| `google.emails_url` | — | '' | URL для получения списка писем; пусто — не запрашивается |
| `google.scopes` | — | openid profile email | Запрашиваемые scope, разделённые пробелами |
| `google.subject_field` | — | sub | Поле в данных пользователя, используемое как уникальный идентификатор |
| `google.email_field` | — | email | Поле адреса электронной почты |
| `google.name_field` | — | name | Поле отображаемого имени |
| `google.avatar_field` | — | picture | Поле аватара |
| `google.email_verified_field` | — | email_verified | Поле «подтверждён ли адрес электронной почты»; пусто — доверять адресу, возвращённому провайдером |
| `google.token_auth` | — | post | Куда помещаются учётные данные при обмене токена: `post` — в тело формы, `basic` — в заголовок Authorization |

## microsoft

| Ключ | Переменная окружения | По умолчанию | Описание |
|---|---|---|---|
| `microsoft.logo` | — | /assets/providers/microsoft.svg | URL значка на кнопке; если пусто — используется первая буква |
| `microsoft.name` | — | Microsoft | Отображаемое имя |
| `microsoft.type` | — | oidc | Тип протокола; на данный момент только `oauth2` |
| `microsoft.authorize_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/authorize | URL страницы авторизации; куда браузер перенаправляется |
| `microsoft.token_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/token | URL для обмена токена |
| `microsoft.userinfo_url` | — | https://graph.microsoft.com/oidc/userinfo | URL для получения данных пользователя |
| `microsoft.emails_url` | — | '' | URL для получения списка писем; пусто — не запрашивается |
| `microsoft.scopes` | — | openid profile email | Запрашиваемые scope, разделённые пробелами |
| `microsoft.subject_field` | — | sub | Поле в данных пользователя, используемое как уникальный идентификатор |
| `microsoft.email_field` | — | email | Поле адреса электронной почты |
| `microsoft.name_field` | — | name | Поле отображаемого имени |
| `microsoft.avatar_field` | — | picture | Поле аватара |
| `microsoft.email_verified_field` | — | '' | Поле «подтверждён ли адрес электронной почты»; пусто — доверять адресу, возвращённому провайдером |
| `microsoft.token_auth` | — | post | Куда помещаются учётные данные при обмене токена: `post` — в тело формы, `basic` — в заголовок Authorization |

## caellabid

| Ключ | Переменная окружения | По умолчанию | Описание |
|---|---|---|---|
| `caellabid.logo` | — | /assets/providers/caellabid.svg | URL значка на кнопке; если пусто — используется первая буква |
| `caellabid.name` | — | CaelLabID | Отображаемое имя |
| `caellabid.type` | — | oidc | Тип протокола; на данный момент только `oauth2` |
| `caellabid.authorize_url` | — | https://id.caellab.com/oauth/authorize | URL страницы авторизации; куда браузер перенаправляется |
| `caellabid.token_url` | — | https://id.caellab.com/oauth/token | URL для обмена токена |
| `caellabid.userinfo_url` | — | https://id.caellab.com/api/userinfo | URL для получения данных пользователя |
| `caellabid.emails_url` | — | '' | URL для получения списка писем; пусто — не запрашивается |
| `caellabid.scopes` | — | openid profile | Запрашиваемые scope, разделённые пробелами |
| `caellabid.subject_field` | — | sub | Поле в данных пользователя, используемое как уникальный идентификатор |
| `caellabid.email_field` | — | email | Поле адреса электронной почты |
| `caellabid.name_field` | — | display_name | Поле отображаемого имени |
| `caellabid.avatar_field` | — | avatar | Поле аватара |
| `caellabid.email_verified_field` | — | '' | Поле «подтверждён ли адрес электронной почты»; пусто — доверять адресу, возвращённому провайдером |
| `caellabid.token_auth` | — | post | Куда помещаются учётные данные при обмене токена: `post` — в тело формы, `basic` — в заголовок Authorization |
