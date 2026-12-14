<h1>Conexión de proveedores de identidad externos</h1>

Además de los integrados GitHub / Google / Microsoft / CaelLabID, se puede conectar cualquier proveedor OAuth2 estándar. La configuración se cambia en el panel de administración, en «Métodos de inicio de sesión», sin escribirse en el código.

## Crear en el panel de administración

Panel de administración → «Métodos de inicio de sesión» → Nuevo proveedor. Campos:

| Campo | Descripción |
| --- | --- |
| slug | Se usa en la dirección, `/auth/<slug>/redirect` |
| Nombre | Texto del botón; escribir la frase original en inglés (pasa por `t()`) |
| Tipo | Por ahora solo `oauth2` |
| URL de autorización | Adónde se redirige el navegador |
| URL del token | Dónde se canjea el token |
| URL de información del usuario | Dónde se obtiene el perfil |
| URL de lista de correos | Opcional; para obtener varias direcciones de correo |
| scopes | Separados por espacios, p. ej. `read:user user:email` |
| Mapeo de campos | Qué clave de su JSON es el ID único / el correo / el nombre para mostrar / el avatar |
| Método de autenticación del token | `post` (predeterminado) o `basic` |

**La URL de retorno tiene un formato fijo dentro del sitio** y se muestra en vivo en la página de administración, con botón de copiar:

```
https://tu-sitio/auth/<slug>/callback
```

Pégala en el panel de la otra aplicación. Debe coincidir **byte por byte**, incluidos http/https y la barra final.

## Ajustes predefinidos

Las direcciones y el mapeo de campos de los cuatro proveedores están predefinidos en `config/identity-providers.php` y se cargan al crear en el panel. Editar este archivo solo afecta a los valores iniciales **al crear**; lo que ya se creó en el panel manda según la base de datos.

| Predefinido | Puntos clave del mapeo |
| --- | --- |
| GitHub | `subject_field: id`; el correo hay que consultarlo aparte con `emails_url` |
| Google | Tiene `email_verified` |
| Microsoft | Usa `sub` como ID, no `id` |
| CaelLabID | `avatar` es una ruta relativa interna del sitio; hay que añadirle el prefijo |

## Qué significa realmente el mapeo de campos

El JSON que devuelven se ve así (ejemplo):

```json
{
  "id": 12345,
  "login": "someone",
  "name": "Someone",
  "email": "someone@example.com",
  "avatar_url": "https://..."
}
```

El mapeo se rellena así:

```json
{
  "subject_field": "id",
  "email_field": "email",
  "name_field": "name",
  "avatar_field": "avatar_url",
  "email_verified_field": ""
}
```

- `subject_field` es el **ID único** y debe ser estable. Usar el correo como ID es un error: los correos cambian.
- Dejar `email_verified_field` vacío significa **confiar en el correo que devuelven**. Si tienen una marca de verificación (p. ej. `email_verified: true`), rellénalo; si no, un correo sin verificar también puede fusionarse automáticamente con una cuenta existente, lo que abre la puerta a la suplantación.
- Si el campo es una **ruta con puntos**, se lee de forma anidada (como `user.email`); mira las pistas en la página de administración.

## Solo se fusionan los correos verificados

Cuando el correo del proveedor está **verificado** y coincide con el correo verificado de alguna cuenta del sitio, se fusiona con esa cuenta; si no, se crea una nueva.

Esta regla decide si un correo puede usarse como identidad entre sitios:

- Verificado → es la misma persona, fusionar.
- No verificado → puede ser de otra persona; crear cuenta aparte, no fusionar.

## Desvinculación y conflictos

En «Ajustes», el usuario puede desvincular una identidad de terceros. Tras desvincular, la cuenta sigue existiendo; solo que ya no se puede iniciar sesión por esa entrada.

Una cuenta puede vincular varios proveedores. Si dos identidades apuntan al mismo correo pero una nunca se verificó, cada una tendrá su propia cuenta: es el comportamiento esperado.

## Trampas de los proveedores personalizados

- **PKCE**: si el proveedor exige PKCE (`S256`), hay que marcarlo al crear en el panel; Nomen genera y comprueba el verifier por sí solo.
- **Método de autenticación del token**: GitHub usa `post`; algunos servicios solo aceptan `Authorization: Basic`. Si está mal, aparece `invalid_client`.
- **Separador de scopes**: la inmensa mayoría usa espacios. Pocos servicios exigen comas; esos necesitan una implementación personalizada.
- **La URL de información del usuario necesita token**: Nomen envía automáticamente `Authorization: Bearer <token>`.
- **La respuesta no es JSON**: algunos servicios devuelven formato de formulario o exigen una cabecera `Accept` concreta; esos requieren un adaptador aparte.

## Solución de problemas

Si el flujo de inicio de sesión se atasca, mira primero en qué dominio se detiene el navegador:

| Se detiene en | Explicación |
| --- | --- |
| su dominio | Cosas de la otra parte: cuenta sin sesión, aplicación no autorizada, URL de retorno no registrada |
| `/auth/<slug>/callback` del sitio, pero 500 | El mapeo de campos o el intercambio de token falla; revisa el registro de errores |
| De vuelta en `/login` del sitio, sin iniciar sesión | El `state` del retorno no coincide, o la lógica de creación de usuario lo rechazó (correo bloqueado por una política) |

El registro contiene el código de estado y el cuerpo de error devueltos por la otra parte; **no incluye tokens**.

## Lista de comprobación

- [ ] La URL de retorno se pegó byte por byte en el panel de la otra parte
- [ ] `subject_field` usa un campo estable
- [ ] `email_verified_field` rellenado (si la otra parte lo ofrece)
- [ ] Los scopes solicitan el correo (si no, no lo conseguirás)
- [ ] El proveedor está habilitado en el panel
- [ ] Se inició sesión una vez con una cuenta nueva a través de ellos; se confirmó que crear la cuenta y entrar funcionan
