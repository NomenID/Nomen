# Hook: OAuth y OIDC

> Esta página se genera con `code-scripts/docgen.php`; basta con regenerarla después de cambiar el código: los cambios manuales se sobrescriben.
>
> Fuente: `docs-internal/docmeta/hooks.json` y los puntos de llamada de `Hooks::filter` / `Hooks::emit` en el código

## Hooks de este grupo

| Hook | Tipo | Parámetros | Cuándo |
|---|---|---|---|
| `oauth.authorize.approved` | run | userId, clientId, scope, silent | Después de emitir el código de autorización; `silent` indica que esta vez no se pasó por la página de confirmación (ya autorizado, `prompt=none` o un plugin aprobó la vía rápida) |
| `oauth.authorize.quick` | filter | null, userId, client, scopes | En la fase de decisión de la solicitud de autorización; devolver una cadena no vacía = la solicitud recibe el código directamente sin confirmación, y la devolución de llamada incluye `spicallogin=<valor de retorno>` (devolver `null` sigue el flujo de confirmación normal). Las aplicaciones ya autorizadas se redirigen directamente; las que aún no están autorizadas pasan por una página intermedia (animación de marca de verificación + envío automático). Es un hook de estrategia de producto: el propio plugin decide si se omite la confirmación |
| `oauth.authorize.quick.settings` | filter | '', userId, client | Se dispara cuando un plugin aprobó el inicio de sesión rápido pero la aplicación aún no está autorizada y hay que renderizar la página intermedia; devuelve una ruta interna del sitio (que empieza por /) como enlace para saber dónde desactivar el inicio de sesión rápido; si devuelve una cadena vacía no se muestra ningún enlace (solo se aceptan rutas internas del sitio; las direcciones externas se ignoran) |
| `oauth.scopes` | filter | scopes | Al leer la tabla de scopes OAuth otorgables (página de autorización, registro de aplicaciones, documento de descubrimiento de OIDC); los plugins añaden sus propias entradas como «scope => descripción»; los datos correspondientes deben añadirse por su cuenta en `userinfo.claims` / `oidc.claims` |
| `oauth.token.issued` | run | userId, clientId, scopes, grantType | Después de emitir el access token (`authorization_code` / `refresh_token`) |
| `oauth.token.revoked` | run | tokenTypeHint | Después de que el endpoint de revocación termine de procesar |
| `oidc.claims` | filter | claims, user, scopes | Una vez ensamblados los claims del id_token; `/api/userinfo` no pasa por este hook |
| `userinfo.claims` | filter | claims, user, scopes | Después de que `/api/userinfo` ensamble los claims |

## Puntos de disparo

### oauth.authorize.approved

- Tipo: run
- Parámetros: userId, clientId, scope, silent
- Cuándo: Después de emitir el código de autorización; `silent` indica que esta vez no se pasó por la página de confirmación (ya autorizado, `prompt=none` o un plugin aprobó la vía rápida)
- Puntos de disparo:
  - `controllers/OAuthController.php` (run, 2 lugares)

### oauth.authorize.quick

- Tipo: filter
- Parámetros: null, userId, client, scopes
- Cuándo: En la fase de decisión de la solicitud de autorización; devolver una cadena no vacía = la solicitud recibe el código directamente sin confirmación, y la devolución de llamada incluye `spicallogin=<valor de retorno>` (devolver `null` sigue el flujo de confirmación normal). Las aplicaciones ya autorizadas se redirigen directamente; las que aún no están autorizadas pasan por una página intermedia (animación de marca de verificación + envío automático). Es un hook de estrategia de producto: el propio plugin decide si se omite la confirmación
- Puntos de disparo:
  - `controllers/OAuthController.php` (filter)

### oauth.authorize.quick.settings

- Tipo: filter
- Parámetros: '', userId, client
- Cuándo: Se dispara cuando un plugin aprobó el inicio de sesión rápido pero la aplicación aún no está autorizada y hay que renderizar la página intermedia; devuelve una ruta interna del sitio (que empieza por /) como enlace para saber dónde desactivar el inicio de sesión rápido; si devuelve una cadena vacía no se muestra ningún enlace (solo se aceptan rutas internas del sitio; las direcciones externas se ignoran)
- Puntos de disparo:
  - `controllers/OAuthController.php` (filter)

### oauth.scopes

- Tipo: filter
- Parámetros: scopes
- Cuándo: Al leer la tabla de scopes OAuth otorgables (página de autorización, registro de aplicaciones, documento de descubrimiento de OIDC); los plugins añaden sus propias entradas como «scope => descripción»; los datos correspondientes deben añadirse por su cuenta en `userinfo.claims` / `oidc.claims`
- Puntos de disparo:
  - `src/OAuthClients.php` (filter)

### oauth.token.issued

- Tipo: run
- Parámetros: userId, clientId, scopes, grantType
- Cuándo: Después de emitir el access token (`authorization_code` / `refresh_token`)
- Puntos de disparo:
  - `controllers/OAuthController.php` (run, 2 lugares)

### oauth.token.revoked

- Tipo: run
- Parámetros: tokenTypeHint
- Cuándo: Después de que el endpoint de revocación termine de procesar
- Puntos de disparo:
  - `controllers/OAuthController.php` (run)

### oidc.claims

- Tipo: filter
- Parámetros: claims, user, scopes
- Cuándo: Una vez ensamblados los claims del id_token; `/api/userinfo` no pasa por este hook
- Puntos de disparo:
  - `src/Oidc.php` (filter)

### userinfo.claims

- Tipo: filter
- Parámetros: claims, user, scopes
- Cuándo: Después de que `/api/userinfo` ensamble los claims
- Puntos de disparo:
  - `controllers/ApiController.php` (filter)
