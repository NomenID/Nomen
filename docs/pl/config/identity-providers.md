# config/identity-providers.php

> Ta strona jest generowana przez `code-scripts/docgen.php`; wygeneruj ją ponownie po zmianie kodu — ręczne edycje zostaną nadpisane.
>
> Źródło: `config/identity-providers.php`

Presety logowania przez strony trzecie. Każde pole można nadpisać w sekcji admina "Metody logowania"; ta tabela zawiera tylko wartości początkowe używane przy tworzeniu dostawcy. Nazwy pól odpowiadają kluczom JSON zwracanym przez userinfo danego dostawcy.

Łącznie 56 pozycji.

## github

| Klucz | Zmienna środowiskowa | Domyślna | Opis |
|---|---|---|---|
| `github.logo` | — | /assets/providers/github.svg | Adres URL ikony na przycisku; jeśli pusty, fallback na pierwszą literę |
| `github.name` | — | GitHub | Wyświetlana nazwa |
| `github.type` | — | oauth2 | Typ protokołu; obecnie tylko `oauth2` |
| `github.authorize_url` | — | https://github.com/login/oauth/authorize | Adres URL strony autoryzacji; miejsce, do którego przeglądarka jest przekierowywana |
| `github.token_url` | — | https://github.com/login/oauth/access_token | Adres URL do wymiany tokenu |
| `github.userinfo_url` | — | https://api.github.com/user | Adres URL do pobrania danych użytkownika |
| `github.emails_url` | — | https://api.github.com/user/emails | Adres URL do pobrania listy e-maili; pusty = nie pobierany |
| `github.scopes` | — | read:user user:email | Żądane scope'y, oddzielone spacjami |
| `github.subject_field` | — | id | Pole w danych użytkownika używane jako unikalny identyfikator |
| `github.email_field` | — | email | Pole e-mail |
| `github.name_field` | — | name | Pole wyświetlanej nazwy |
| `github.avatar_field` | — | avatar_url | Pole awatara |
| `github.email_verified_field` | — | '' | Pole „czy e-mail został zweryfikowany"; pusty = ufaj e-mailowi zwróconemu przez dostawcę |
| `github.token_auth` | — | post | Gdzie trafiają poświadczenia podczas wymiany tokenu: `post` w treści formularza, `basic` w nagłówku Authorization |

## google

| Klucz | Zmienna środowiskowa | Domyślna | Opis |
|---|---|---|---|
| `google.logo` | — | /assets/providers/google.svg | Adres URL ikony na przycisku; jeśli pusty, fallback na pierwszą literę |
| `google.name` | — | Google | Wyświetlana nazwa |
| `google.type` | — | oidc | Typ protokołu; obecnie tylko `oauth2` |
| `google.authorize_url` | — | https://accounts.google.com/o/oauth2/v2/auth | Adres URL strony autoryzacji; miejsce, do którego przeglądarka jest przekierowywana |
| `google.token_url` | — | https://oauth2.googleapis.com/token | Adres URL do wymiany tokenu |
| `google.userinfo_url` | — | https://openidconnect.googleapis.com/v1/userinfo | Adres URL do pobrania danych użytkownika |
| `google.emails_url` | — | '' | Adres URL do pobrania listy e-maili; pusty = nie pobierany |
| `google.scopes` | — | openid profile email | Żądane scope'y, oddzielone spacjami |
| `google.subject_field` | — | sub | Pole w danych użytkownika używane jako unikalny identyfikator |
| `google.email_field` | — | email | Pole e-mail |
| `google.name_field` | — | name | Pole wyświetlanej nazwy |
| `google.avatar_field` | — | picture | Pole awatara |
| `google.email_verified_field` | — | email_verified | Pole „czy e-mail został zweryfikowany"; pusty = ufaj e-mailowi zwróconemu przez dostawcę |
| `google.token_auth` | — | post | Gdzie trafiają poświadczenia podczas wymiany tokenu: `post` w treści formularza, `basic` w nagłówku Authorization |

## microsoft

| Klucz | Zmienna środowiskowa | Domyślna | Opis |
|---|---|---|---|
| `microsoft.logo` | — | /assets/providers/microsoft.svg | Adres URL ikony na przycisku; jeśli pusty, fallback na pierwszą literę |
| `microsoft.name` | — | Microsoft | Wyświetlana nazwa |
| `microsoft.type` | — | oidc | Typ protokołu; obecnie tylko `oauth2` |
| `microsoft.authorize_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/authorize | Adres URL strony autoryzacji; miejsce, do którego przeglądarka jest przekierowywana |
| `microsoft.token_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/token | Adres URL do wymiany tokenu |
| `microsoft.userinfo_url` | — | https://graph.microsoft.com/oidc/userinfo | Adres URL do pobrania danych użytkownika |
| `microsoft.emails_url` | — | '' | Adres URL do pobrania listy e-maili; pusty = nie pobierany |
| `microsoft.scopes` | — | openid profile email | Żądane scope'y, oddzielone spacjami |
| `microsoft.subject_field` | — | sub | Pole w danych użytkownika używane jako unikalny identyfikator |
| `microsoft.email_field` | — | email | Pole e-mail |
| `microsoft.name_field` | — | name | Pole wyświetlanej nazwy |
| `microsoft.avatar_field` | — | picture | Pole awatara |
| `microsoft.email_verified_field` | — | '' | Pole „czy e-mail został zweryfikowany"; pusty = ufaj e-mailowi zwróconemu przez dostawcę |
| `microsoft.token_auth` | — | post | Gdzie trafiają poświadczenia podczas wymiany tokenu: `post` w treści formularza, `basic` w nagłówku Authorization |

## caellabid

| Klucz | Zmienna środowiskowa | Domyślna | Opis |
|---|---|---|---|
| `caellabid.logo` | — | /assets/providers/caellabid.svg | Adres URL ikony na przycisku; jeśli pusty, fallback na pierwszą literę |
| `caellabid.name` | — | CaelLabID | Wyświetlana nazwa |
| `caellabid.type` | — | oidc | Typ protokołu; obecnie tylko `oauth2` |
| `caellabid.authorize_url` | — | https://id.caellab.com/oauth/authorize | Adres URL strony autoryzacji; miejsce, do którego przeglądarka jest przekierowywana |
| `caellabid.token_url` | — | https://id.caellab.com/oauth/token | Adres URL do wymiany tokenu |
| `caellabid.userinfo_url` | — | https://id.caellab.com/api/userinfo | Adres URL do pobrania danych użytkownika |
| `caellabid.emails_url` | — | '' | Adres URL do pobrania listy e-maili; pusty = nie pobierany |
| `caellabid.scopes` | — | openid profile | Żądane scope'y, oddzielone spacjami |
| `caellabid.subject_field` | — | sub | Pole w danych użytkownika używane jako unikalny identyfikator |
| `caellabid.email_field` | — | email | Pole e-mail |
| `caellabid.name_field` | — | display_name | Pole wyświetlanej nazwy |
| `caellabid.avatar_field` | — | avatar | Pole awatara |
| `caellabid.email_verified_field` | — | '' | Pole „czy e-mail został zweryfikowany"; pusty = ufaj e-mailowi zwróconemu przez dostawcę |
| `caellabid.token_auth` | — | post | Gdzie trafiają poświadczenia podczas wymiany tokenu: `post` w treści formularza, `basic` w nagłówku Authorization |
