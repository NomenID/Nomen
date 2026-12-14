# config/identity-providers.php

> Esta página la genera `code-scripts/docgen.php`; vuelve a generarla después de cambiar el código: las modificaciones manuales se sobrescribirán.
>
> Fuente: `config/identity-providers.php`

Ajustes predefinidos para el inicio de sesión con terceros. Cada campo se puede sobrescribir en el panel de administración, en la sección «Métodos de inicio de sesión»; esta tabla solo contiene los valores iniciales al crear un nuevo proveedor. Los nombres de los campos corresponden a las claves JSON que devuelve el userinfo de cada proveedor.

56 entradas en total.

## github

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|
| `github.logo` | — | /assets/providers/github.svg | URL del icono del botón; si está vacío, se usa la primera letra |
| `github.name` | — | GitHub | Nombre para mostrar |
| `github.type` | — | oauth2 | Tipo de protocolo; actualmente solo `oauth2` |
| `github.authorize_url` | — | https://github.com/login/oauth/authorize | URL de la página de autorización; adonde se redirige el navegador |
| `github.token_url` | — | https://github.com/login/oauth/access_token | URL para intercambiar el token |
| `github.userinfo_url` | — | https://api.github.com/user | URL para obtener los datos del usuario |
| `github.emails_url` | — | https://api.github.com/user/emails | URL para obtener la lista de correos; si está vacío, no se consulta |
| `github.scopes` | — | read:user user:email | Scopes solicitados, separados por espacios |
| `github.subject_field` | — | id | Campo de los datos del usuario que se usa como ID único |
| `github.email_field` | — | email | Campo de correo electrónico |
| `github.name_field` | — | name | Campo de nombre para mostrar |
| `github.avatar_field` | — | avatar_url | Campo de avatar |
| `github.email_verified_field` | — | '' | El campo «si el correo está verificado»; si está vacío, se confía en el correo que devuelve el proveedor |
| `github.token_auth` | — | post | Dónde van las credenciales al intercambiar el token: `post` en el formulario, `basic` en la cabecera Authorization |

## google

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|
| `google.logo` | — | /assets/providers/google.svg | URL del icono del botón; si está vacío, se usa la primera letra |
| `google.name` | — | Google | Nombre para mostrar |
| `google.type` | — | oidc | Tipo de protocolo; actualmente solo `oauth2` |
| `google.authorize_url` | — | https://accounts.google.com/o/oauth2/v2/auth | URL de la página de autorización; adonde se redirige el navegador |
| `google.token_url` | — | https://oauth2.googleapis.com/token | URL para intercambiar el token |
| `google.userinfo_url` | — | https://openidconnect.googleapis.com/v1/userinfo | URL para obtener los datos del usuario |
| `google.emails_url` | — | '' | URL para obtener la lista de correos; si está vacío, no se consulta |
| `google.scopes` | — | openid profile email | Scopes solicitados, separados por espacios |
| `google.subject_field` | — | sub | Campo de los datos del usuario que se usa como ID único |
| `google.email_field` | — | email | Campo de correo electrónico |
| `google.name_field` | — | name | Campo de nombre para mostrar |
| `google.avatar_field` | — | picture | Campo de avatar |
| `google.email_verified_field` | — | email_verified | El campo «si el correo está verificado»; si está vacío, se confía en el correo que devuelve el proveedor |
| `google.token_auth` | — | post | Dónde van las credenciales al intercambiar el token: `post` en el formulario, `basic` en la cabecera Authorization |

## microsoft

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|
| `microsoft.logo` | — | /assets/providers/microsoft.svg | URL del icono del botón; si está vacío, se usa la primera letra |
| `microsoft.name` | — | Microsoft | Nombre para mostrar |
| `microsoft.type` | — | oidc | Tipo de protocolo; actualmente solo `oauth2` |
| `microsoft.authorize_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/authorize | URL de la página de autorización; adonde se redirige el navegador |
| `microsoft.token_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/token | URL para intercambiar el token |
| `microsoft.userinfo_url` | — | https://graph.microsoft.com/oidc/userinfo | URL para obtener los datos del usuario |
| `microsoft.emails_url` | — | '' | URL para obtener la lista de correos; si está vacío, no se consulta |
| `microsoft.scopes` | — | openid profile email | Scopes solicitados, separados por espacios |
| `microsoft.subject_field` | — | sub | Campo de los datos del usuario que se usa como ID único |
| `microsoft.email_field` | — | email | Campo de correo electrónico |
| `microsoft.name_field` | — | name | Campo de nombre para mostrar |
| `microsoft.avatar_field` | — | picture | Campo de avatar |
| `microsoft.email_verified_field` | — | '' | El campo «si el correo está verificado»; si está vacío, se confía en el correo que devuelve el proveedor |
| `microsoft.token_auth` | — | post | Dónde van las credenciales al intercambiar el token: `post` en el formulario, `basic` en la cabecera Authorization |

## caellabid

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|
| `caellabid.logo` | — | /assets/providers/caellabid.svg | URL del icono del botón; si está vacío, se usa la primera letra |
| `caellabid.name` | — | CaelLabID | Nombre para mostrar |
| `caellabid.type` | — | oidc | Tipo de protocolo; actualmente solo `oauth2` |
| `caellabid.authorize_url` | — | https://id.caellab.com/oauth/authorize | URL de la página de autorización; adonde se redirige el navegador |
| `caellabid.token_url` | — | https://id.caellab.com/oauth/token | URL para intercambiar el token |
| `caellabid.userinfo_url` | — | https://id.caellab.com/api/userinfo | URL para obtener los datos del usuario |
| `caellabid.emails_url` | — | '' | URL para obtener la lista de correos; si está vacío, no se consulta |
| `caellabid.scopes` | — | openid profile | Scopes solicitados, separados por espacios |
| `caellabid.subject_field` | — | sub | Campo de los datos del usuario que se usa como ID único |
| `caellabid.email_field` | — | email | Campo de correo electrónico |
| `caellabid.name_field` | — | display_name | Campo de nombre para mostrar |
| `caellabid.avatar_field` | — | avatar | Campo de avatar |
| `caellabid.email_verified_field` | — | '' | El campo «si el correo está verificado»; si está vacío, se confía en el correo que devuelve el proveedor |
| `caellabid.token_auth` | — | post | Dónde van las credenciales al intercambiar el token: `post` en el formulario, `basic` en la cabecera Authorization |
