<h1>Estado móvil y confirmación en el teléfono</h1>

El estado que consultan los clientes móviles (por ejemplo, solicitudes de inicio de sesión pendientes de confirmación) viene de un único endpoint, `GET /api/mobile/status`. Los plugins añaden sus propias secciones mediante el hook `mobile.status`. El núcleo solo define el sobre y no depende de ningún plugin.

## Endpoints

| Endpoint | Propósito |
| --- | --- |
| `GET /api/mobile/status` | Agregar el estado móvil; los plugins devuelven secciones |
| `POST /api/mobile/device-token` | El servidor de una app canjea su token de acceso OAuth por un token de dispositivo de larga duración |

`/api/mobile/status` acepta dos tipos de autenticación:

- `Authorization: Bearer <access token>`: un token de acceso OAuth o un token de dispositivo que lleve el scope `mobile.status`.
- Sesión de navegador del mismo origen: la usa una página de confirmación; solo se comprueba cuando no hay token Bearer.

El parámetro de consulta `access_token` no se acepta. Si falta el token, se devuelve 401; un token sin `mobile.status` devuelve 403 con `missing_scope: ["mobile.status"]` para que el cliente vuelva a autorizar. Las respuestas llevan `Cache-Control: no-store` y tienen límite de frecuencia por token/sesión; por encima del límite se devuelve 429 con `poll_after`.

## Respuesta

```json
{
  "ok": true,
  "api": 1,
  "server_time": "2026-12-16T05:35:00Z",
  "poll_after": 15,
  "sections": {
    "device-login": {
      "poll_after": 2,
      "pending": [
        { "id": "1", "code": "48", "browser": "Chrome · Windows", "location": "…", "expires_in": 90 }
      ]
    }
  }
}
```

`poll_after` está en segundos. El valor de nivel superior es la sugerencia en reposo (15 por defecto); una sección puede pedir un valor menor cuando tiene trabajo (por ejemplo 1–2 mientras hay solicitudes pendientes), y los clientes usan el valor más pequeño presente. Los plugins omiten su sección cuando no hay nada que notificar; sin listeners de `mobile.status`, la respuesta sigue teniendo `ok` y `sections` vacío. Si un callback lanza una excepción, solo falta su propia sección. Si la respuesta completa supera 64 KB, se descartan secciones desde el final y se añade `truncated: true`.

## Scopes

La tabla de scopes del núcleo contiene `mobile.status` (riesgo medio). Los plugins registran sus propios scopes mediante `oauth.scopes`; una sección que lee datos sensibles debe comprobar `context.scopes` para su propio scope, no solo el scope base `mobile.status` — de lo contrario, un token emitido antes de instalar el plugin verá automáticamente los nuevos datos.

## El hook mobile.status

Con el `Hooks::filter` normal, una excepción en un callback abortaría toda la cadena; la agregación de estado aísla cada callback. Es equivalente a `Hooks::filterIsolated('mobile.status', [], $context)`:

```php
Hooks::add('mobile.status', static function (array $sections, array $context): array {
    if (!in_array('device-login', $context['scopes'], true)) {
        return $sections;
    }
    $sections['device-login'] = [
        'poll_after' => 2,
        'pending' => [/* ... */],
    ];

    return $sections;
});
```

`$context` contiene `user_id`, `scopes` (los scopes concedidos al token; todos los scopes con autenticación de sesión), `via` (`token` / `session`), `client_id`, `user_agent` e `ip`. Reglas:

- Solo lectura, sin efectos secundarios, serializable en JSON; la clave de la sección es el slug del plugin.
- No pongas escrituras en el endpoint de estado (aprobar/cancelar siguen usando los endpoints POST propios del plugin).
- La respuesta de estado nunca se cachea entre peticiones.

## Tokens de dispositivo

Una app móvil normalmente no puede llamar directamente al sitio ID tras iniciar sesión. Su servidor puede canjear su propio token de acceso por un token de dispositivo de mayor duración que lleve scopes concretos:

```http
POST /api/mobile/device-token
Authorization: Bearer <OAuth access token>
Content-Type: application/x-www-form-urlencoded

scope=mobile.status device-login
```

Devuelve `token` (se usa igual dentro de `Authorization: Bearer`), `token_type`, `expires_in` y `scope`. Si se omite `scope`, se usan todos los scopes del token principal; los scopes solicitados deben pertenecer ya al token principal, y los que falten devuelven 403 + `missing_scope`. La vigencia se controla con `device_token_ttl` en `config/app.php` (30 días por defecto); los tokens de dispositivo viven en la misma tabla que los tokens de acceso normales y se pueden revocar igual.

## Disciplina de sondeo

- Sondea solo en primer plano; detente cuando la página esté oculta o la app pase a segundo plano, y comprueba una vez al volver.
- En reposo, usa el `poll_after` de nivel superior (15 segundos por defecto). Mientras haya solicitudes pendientes, usa el valor de la sección (normalmente 1–2 segundos).
- Ante un 429, retrocede según `poll_after` / `Retry-After`; retrocede también ante fallos.
- No hay push. Un teléfono que no tenga abierta ni la página ni la app no recibe nada; mantén el inicio de sesión por QR u otra alternativa en la página de inicio de sesión del ordenador.

## Implementación de referencia

El plugin `device-login` incluido es un ejemplo completo: en el ordenador, `/device-login/start` toma la cuenta y muestra un código de dos dígitos; en el teléfono, `/device-login/confirm` o una app consulta con un token que lleva los scopes `mobile.status` + `device-login` y aprueba o cancela mediante `POST /device-login/approve` / `deny`.
