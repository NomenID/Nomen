<h1>OpenID Connect</h1>

Nomen ofrece tanto OAuth 2.0 como OpenID Connect. Lo que recibe la parte integradora es «quién es este usuario», sin ningún otro dato del sitio:

- Solo necesitas la identidad y estás dispuesto a llamar tú mismo a `/api/userinfo`: usa el flujo de código de autorización de OAuth 2.0.
- Clientes OIDC estándar: lee el documento de descubrimiento y toma la identidad directamente del `id_token`, sin volver a llamar a una interfaz.

**No hace falta ningún interruptor**: está siempre disponible cuando PHP tiene la extensión openssl; sin openssl solo se ofrece OAuth normal y no se emite ningún `id_token`.

## Crea una aplicación primero

Crea una en la sección «Aplicaciones» del panel de administración, o en la plataforma abierta (con `open-platform` instalado) para que los desarrolladores creen la suya. Hay que rellenar dos cosas:

| Campo | Descripción |
| --- | --- |
| URL de devolución | Dónde llega el código de autorización. **Debe coincidir byte a byte**; ni una barra de más |
| scope | Marca los scopes permitidos |

Al terminar obtienes `client_id` y `client_secret`. **El secret solo se muestra una vez**; si lo pierdes, solo queda restablecerlo. Las aplicaciones que necesiten PKCE pueden marcar «Forzar PKCE» en la aplicación (`oauth_clients.pkce_required`).

CaelLabID es una de esas instancias, con su plataforma abierta en [https://id.caellab.com/open](https://id.caellab.com/open); el resto de instancias de Nomen sustituye el dominio de los ejemplos por el suyo.

## Scopes y riesgos

La página de autorización se ordena por nivel de riesgo: los de riesgo bajo vienen marcados por defecto, los de riesgo medio y alto no, y el usuario debe marcarlos; si se marca uno de riesgo medio o alto, antes de enviar aparece otra confirmación.

| scope | Riesgo | Qué otorga |
| --- | --- | --- |
| `openid` | bajo | Siempre se otorga, solo `sub` |
| `profile` | bajo | Nombre de usuario, nombre mostrado, avatar |
| `email` | medio | El correo verificado |
| `gender` | medio | Sexo |
| `birthdate` | medio | Fecha de nacimiento, `YYYY-MM-DD` |
| `country` | medio | País / Región (`ISO 3166-1 alpha-2`) |
| `bot.keys` | alto | Emite claves Bot en nombre del usuario; las claves pueden escribir en su nombre |

Los niveles se cambian en `scope_risks` de `config/app.php` y solo se aceptan `low` / `medium` / `high`; los scopes que añaden los plugins cuentan como `high` si no declaran riesgo. Si tras el cambio la lista de scopes del documento de descubrimiento no se actualiza, aquí está la falta.

En los sitios con `quick-central-login` instalado, las aplicaciones de primera parte se saltan la confirmación por completo — está diseñado así porque «esta aplicación es del propio sitio»; al usuario solo le queda la pista `spicallogin` en la devolución.

## Endpoints

| Dirección | Uso |
| --- | --- |
| `/.well-known/openid-configuration` | Documento de descubrimiento: endpoints, scopes, algoritmos de firma; los clientes estándar suelen leer solo este |
| `/oidc/jwks.json` | Claves públicas de firma del `id_token` (RS256), con `kid` |
| `/oauth/authorize` | La página de autorización (compartida por OAuth y OIDC) |
| `/oauth/token` | Cambiar el código de autorización por tokens, renovar tokens |
| `/api/userinfo` | Leer información del usuario (Bearer) |
| `/api/token-info` | Comprobar si un token es válido |
| `/oauth/revoke` | Revocar token |

El `issuer` del documento de descubrimiento se toma de `base_url`; la parte integradora valida `iss` con ese valor.

**nginx debe permitir `/.well-known/`**:

```nginx
location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

Si falta, el síntoma es «el documento de descubrimiento da 404 y el resto de endpoints funcionan» — es fácil confundirlo con que OIDC no está implementado.

## Flujo de código de autorización

```
GET /oauth/authorize
    ?response_type=code
    &client_id=<client_id>
    &redirect_uri=https%3A%2F%2Fapp.example.com%2Fcallback
    &scope=openid%20profile%20email
    &state=<随机串，回来要校验>
    &code_challenge=<base64url(sha256(verifier))>
    &code_challenge_method=S256
    &nonce=<随机串，只有 OIDC 用>
```

Tras la confirmación del usuario, se redirige de vuelta:

```
https://app.example.com/callback?code=<码>&state=<原样带回>&spicallogin=<可选>
```

- **`state` debe validarse**; si no, es CSRF.
- **`spicallogin` es solo una marca de «inicio de sesión rápido»**; no compares su valor (varía entre sitios), trátalo como una pista cuando lo veas.
- `code` es válido durante **10 minutos** y se invalida al instante tras un solo uso.

Cambio por token:

```bash
curl -s -X POST https://id.example.com/oauth/token \
  -u "<client_id>:<client_secret>" \
  -d grant_type=authorization_code \
  -d code="<码>" \
  -d redirect_uri="https://app.example.com/callback" \
  -d code_verifier="<原始 verifier>"
```

También puedes poner `client_id` / `client_secret` en el formulario; se admiten ambas formas. Respuesta:

```json
{
  "access_token": "...",
  "token_type": "Bearer",
  "expires_in": 3600,
  "refresh_token": "...",
  "scope": "openid profile email",
  "id_token": "eyJhbGciOiJSUzI1NiIs..."
}
```

## Tokens

| Tipo | Validez |
| --- | --- |
| Código de autorización | 10 minutos |
| access\_token | 1 hora |
| refresh\_token | 180 días; **al renovarlo, el anterior se invalida al instante** |

Los tokens se guardan solo como hash; una vez emitidos, ni el propio sitio puede recuperar el texto plano. La revocación se hace con `POST /oauth/revoke` (`token` + opcionalmente `token_type_hint=access_token|refresh_token`); siempre devuelve 200. Autenticación del cliente: `client_id` + `client_secret` (clientes confidenciales) o solo `client_id` (clientes públicos), también con Basic.

Al renovar, la validez del nuevo `refresh_token` vuelve a contar 180 días.

## id\_token

El `id_token` es un JWT firmado con RS256, cuyo `kid` corresponde al JWKS.

| claim | Cuándo está | Descripción |
| --- | --- | --- |
| `iss` / `sub` / `aud` / `iat` / `exp` | siempre | `aud` es el client\_id; `exp` sigue a `access_token_ttl` |
| `nonce` | cuando la solicitud de autorización llevaba un `nonce` | Se devuelve tal cual; el cliente lo compara por su cuenta |
| `preferred_username` / `name` / `picture` | cuando el scope incluye `profile` | `picture` es una dirección absoluta |
| `email` / `email_verified` | cuando el scope incluye `email` |  |
| `gender` | cuando el scope incluye `gender` | Los valores los decide `config/genders.php` |
| `birthdate` | cuando el scope incluye `birthdate` | `YYYY-MM-DD`; si no se rellena, no aparece este claim |
| `country` | cuando el scope incluye `country` | `ISO 3166-1 alpha-2` |

**El `sub` es a nivel de aplicación**: la misma persona obtiene un `sub` distinto en cada aplicación, y coincide con el valor que devuelve `/api/userinfo`. Para relacionar entre aplicaciones hace falta otro medio.

Al renovar el token también se emite de nuevo el `id_token`, pero ya no se devuelve el `nonce` (la especificación solo lo exige en el paso del código de autorización).

## Claves de firma

Se genera una RSA 2048 al primer uso y se guarda en `data/oidc-key.json` (0600, no entra en el repositorio ni en el paquete de lanzamiento).

- **Borrar este archivo equivale a cambiar la clave**: los integradores que cachearon el JWKS deben volver a descargarlo, y todo id\_token ya emitido falla en la validación.
- Compartir la clave entre varias máquinas requiere compartir `data/`.
- Sin openssl, `jwks.json` devuelve una lista vacía y `/oauth/token` no emite `id_token`; el resto funciona con normalidad.

## Validar id\_token

```php
$jwks = json_decode(file_get_contents('https://id.example.com/oidc/jwks.json'), true);
```

**No te quedes solo en leer el payload sin verificar la firma**: el `id_token` es un JWT y su payload es base64 — cualquiera puede modificarlo.

## Información del usuario

```bash
curl -s https://id.example.com/api/userinfo -H "Authorization: Bearer <access_token>"
```

```json
{
  "sub": "01J8ZK...",
  "username": "yunyun",
  "display_name": "云云",
  "avatar": "/assets/avatars/xxxx.webp",
  "email": "user@example.com",
  "email_verified": true
}
```

Los campos se otorgan según el scope: `openid` da `sub`; `profile` da `username` / `display_name` / `avatar`; `email` da `email` / `email_verified`; `gender` da `gender`; `birthdate` da `birthdate` (`YYYY-MM-DD`). Cuando los dos últimos no se rellenan, se devuelve `null` y el integrador puede limpiar los valores antiguos a partir de eso. `country`: `country` (`ISO 3166-1 alpha-2`).

- **`avatar` puede ser una ruta relativa del sitio**; antepón la dirección del sitio antes de usarlo.
- **El `sub` es a nivel de aplicación**; no lo uses para identificar a la misma persona entre aplicaciones.

|  | id\_token | userinfo |
| --- | --- | --- |
| Forma | Token firmado de un solo uso | Hay que llamarlo con Bearer cada vez |
| `picture` | Dirección absoluta | `avatar` es una ruta relativa del sitio |
| Personalización de claims | Hook `oidc.claims` | Hook `userinfo.claims` |

Los dos hooks no se comunican: `oidc.claims` solo afecta al id\_token.

## Límite de tasa

| Endpoint | Límite (por IP solicitante) |
| --- | --- |
| `/oauth/token` | 30 por minuto |
| `/api/userinfo` | 60 por minuto |
| `/api/token-info` | 30 por minuto |

Al pasarse, devuelve 429 y la cabecera de respuesta lleva `Retry-After`. **En las llamadas entre servidores no cambies un token por cada usuario**; guarda el access\_token en caché hasta que expire.

## Errores

Formato unificado:

```json
{"error": "invalid_grant", "error_description": "Authorization code is invalid or expired"}
```

| error | Causas habituales |
| --- | --- |
| `invalid_client` | client\_id / secret incorrectos, o método de autenticación equivocado |
| `invalid_grant` | El código caducó, ya se usó o el redirect\_uri no coincide |
| `invalid_request` | Faltan parámetros o el `response_type` es incorrecto |
| `invalid_scope` | Se solicitó un scope no marcado |
| `rate_limited` | Se activó el límite de tasa |

La falta de coincidencia del `redirect_uri` es lo más habitual. Al depurar, imprime las dos direcciones y compáralas carácter por carácter; fíjate en la barra final, en http/https y en el número de puerto.

## Pruebas

Sin una cuenta real puedes comprobar gran parte:

```bash
curl -s https://你的站点/.well-known/openid-configuration | python -m json.tool
curl -s https://你的站点/oidc/jwks.json | python -m json.tool
```

Si la estructura es correcta y `kid` coincide con la clave pública, la cadena de firma funciona. Hacer un inicio de sesión real sigue requiriendo que el usuario apruebe la autorización (quizá más una verificación en dos pasos).

## Escollos

- **El proxy inverso solo deja pasar `/oauth/*`**: el documento de descubrimiento da 404.
- **Cloudflare ha cacheado `/.well-known/*`**: tras rotar la clave, los integradores siguen recibiendo la antigua. Pon una caché corta a esa ruta.
- **`iss` y `base_url` no coinciden**: cambió el dominio pero no `base_url`, así que falla la validación de `iss` de todos los integradores.
- **Permisos del archivo de clave privada**: `data/oidc-key.json` debe ser 0600 y pertenecer a `www`.
- **Una barra de más en `redirect_uri`**: al cambiar el código de autorización por un token falla al momento con `invalid_grant`.

## Lista de comprobación

- [ ] El documento de descubrimiento devuelve 200 y `issuer` es la dirección correcta
- [ ] `jwks.json` tiene un `kid`
- [ ] nginx deja pasar `/.well-known/`
- [ ] `data/oidc-key.json` está en las copias de seguridad
- [ ] Se validó `state`
- [ ] Se verificó la firma y se validaron `iss` / `aud` / `exp` / `nonce`
- [ ] `sub` se usa como clave primaria del usuario, no el correo
- [ ] `refresh_token` se guarda y se gestiona «el anterior queda invalidado»
- [ ] Los tokens se cachean hasta caducar, no se cambian en cada solicitud
