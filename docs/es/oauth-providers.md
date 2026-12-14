<h1>Inicio de sesión con terceros</h1>

Los usuarios pueden iniciar sesión con GitHub, Google, Microsoft, CaelLabID o cualquier proveedor compatible con OAuth2 / OIDC.

Los proveedores se guardan en la base de datos `identity_providers`; `config/identity-providers.php` es solo un «preajuste al crear uno nuevo».

## Crear uno nuevo

Panel de administración → «Métodos de inicio de sesión» → Añadir:

```json
{
  "slug": "github",
  "name": "GitHub",
  "type": "oauth2",
  "authorize_url": "https://github.com/login/oauth/authorize",
  "token_url": "https://github.com/login/oauth/access_token",
  "userinfo_url": "https://api.github.com/user",
  "emails_url": "https://api.github.com/user/emails",
  "scopes": "read:user user:email",
  "subject_field": "id",
  "email_field": "email",
  "name_field": "name",
  "avatar_field": "avatar_url",
  "email_verified_field": "",
  "token_auth": "post"
}
```

El significado de los campos se explica en [Integración de un proveedor de identidad externo](integrate/oauth-provider.nomen).

**La URL de devolución (callback) es fija**: `https://你的站点/auth/<slug>/callback` — en el formulario del panel se muestra en tiempo real con un botón de copiar. Debe coincidir byte a byte al introducirla en el panel del proveedor.

## Detalles del protocolo

- Flujo de código de autorización, `state` contra CSRF, **PKCE S256** (se activa si el proveedor lo admite).
- Límite de frecuencia por IP solicitante: `/auth/<slug>/redirect` 120 veces por minuto.
- `type` toma el valor `oauth2` u `oidc`; `oidc` obtiene los endpoints del documento de descubrimiento (si el proveedor lo tiene).
- `token_auth` toma el valor `post` o `basic` y determina dónde se colocan las credenciales al intercambiar el token.

## Reglas de vinculación de cuentas

| Situación | Comportamiento |
| --- | --- |
| El proveedor devuelve un correo **verificado** y ya existe una cuenta con ese correo en el sitio | Vincular automáticamente a esa cuenta |
| Correo no verificado / no se proporciona correo | Crear una cuenta nueva (los conflictos de nombre de usuario reciben un sufijo automáticamente) |
| La misma cuenta externa inicia sesión repetidamente | Usar la vinculación existente |

**Dejar `email_verified_field` vacío significa confiar en el correo devuelto por el proveedor**. Es una disyuntiva de seguridad: si se deja vacío, un correo no verificado también puede fusionarse con una cuenta existente, lo que podría permitir la suplantación de identidad. Si el proveedor ofrece un marcador de verificación, hay que rellenarlo sí o sí.

## Preajustes

| Identificador | Tipo | scope predeterminado | Notas |
| --- | --- | --- | --- |
| `github` | oauth2 | `read:user user:email` | El correo en la información del usuario puede estar vacío; entonces se consulta `/user/emails` |
| `google` | oidc | `openid profile email` | Comprueba `email_verified` |
| `microsoft` | oidc | `openid profile email` | Usa `sub` como ID, no `id` |
| `caellabid` | oidc | `openid profile` | `avatar` es una ruta relativa del sitio; el scope de correo no está activado por defecto |

## Relación con el interruptor general de métodos de inicio de sesión

- «Inicio de sesión con terceros» en la página «Métodos de inicio de sesión» del panel es el **interruptor general**; si está desactivado, todos los `/auth/*` devuelven 404.
- «Activar» de un proveedor individual solo controla si se muestra el botón y si se puede iniciar la autorización.
- Con el interruptor general desactivado, la comprobación de disponibilidad no cuenta el inicio de sesión con terceros como método disponible.

## Solución de problemas

| Síntoma | Causa |
| --- | --- |
| 400 `invalid_client` | client\_id / secret incorrectos, o `token_auth` mal rellenado |
| La página de callback devuelve 500 | Mapeo de campos incorrecto o fallo en el intercambio de token; revisa los registros |
| Tras iniciar sesión no se fusiona con la cuenta existente | El correo del proveedor no está verificado |
| El botón no aparece | El proveedor no está activado, o el interruptor general está apagado |
| Redirige siempre a la página de inicio de sesión | `state` no coincide (¿cookies borradas? ¿cross-domain?) |

## Lista de comprobación

- [ ] URL de callback introducida byte a byte en el panel del proveedor
- [ ] `subject_field` es un campo estable
- [ ] `email_verified_field` rellenado (si el proveedor lo ofrece)
- [ ] Correo solicitado en el scope
- [ ] Un inicio de sesión completo realizado con una cuenta nueva
