<h1>Inicio de sesión con código de API</h1>

El inicio de sesión con código de API es un complemento incluido (`plugins/api-code/`), **no habilitado por defecto**. Registra un nuevo método de inicio de sesión: el usuario vincula un identificador (número de teléfono, correo electrónico o cualquier cosa a la que tu API pueda llegar), y al iniciar sesión el sitio envía el código de verificación a través del punto final HTTP que configures. Introduce el código y ya estás dentro. Funcionan las pasarelas SMS, los servicios de correo por API y los webhooks autoalojados.

## Habilitación

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr', 'api-code'],
```

Si el complemento está instalado pero no se configura ningún punto final de envío, este método **no aparece** en la página de inicio de sesión; solo ocupa una página `/api-code`. La configuración está en `config/plugins/api-code.json`:

```json
{
    "url": "https://sms.example.com/send",
    "method": "POST",
    "headers": { "Content-Type": "application/json", "X-Token": "你的密钥" },
    "body": "{\"to\":\"{{identifier}}\",\"code\":\"{{code}}\"}",
    "timeout": 5,
    "label": "短信验证码",
    "base_path": "/api-code"
}
```

| Clave | Descripción |
| --- | --- |
| `url` | **Obligatorio**. Solo si no está vacío aparece este método en la página de inicio de sesión; vaciarlo lo desactiva |
| `method` | `POST` (por defecto) o `GET`. En modo GET pon `{{identifier}}` / `{{code}}` tú mismo en la URL; los valores se codifican en la URL |
| `headers` | se envían tal cual; escribe aquí la clave secreta, no la subas al repositorio |
| `body` | plantilla del cuerpo POST; `{{identifier}}` y `{{code}}` se reemplazan tal cual; el Content-Type lo declaras tú en headers |
| `timeout` | segundos, 1–15, por defecto 5 |
| `label` | nombre mostrado en la página de inicio de sesión; por defecto usa «Código de verificación de API» del diccionario |
| `base_path` | dirección de la página del complemento, por defecto `/api-code`; también se puede cambiar en «Montajes» del panel de administración |

Si la interfaz responde 2xx, el envío se considera exitoso; el complemento no analiza el cuerpo de la respuesta de la pasarela. **Las APIs de proveedores en la nube con firma de solicitud** (SMS con firma HMAC de Alibaba Cloud o Tencent Cloud, ese tipo) no encajan en esta plantilla genérica: coloca delante un servicio de reenvío propio.

## Vinculación

Tras iniciar sesión, el usuario visita `/api-code`: añadir un identificador → recibir el código y confirmar → vinculación exitosa. La vinculación en sí también requiere pasar un código de verificación, así que solo se vinculan los identificadores que de verdad se pueden alcanzar. Cada cuenta puede vincular como máximo 5; el primero se convierte automáticamente en el identificador principal; el identificador principal se puede cambiar y, al eliminarlo, el más antiguo restante asume automáticamente.

Un identificador es único a nivel global y apunta a una sola cuenta; al iniciar sesión no hay ambigüedad de «elegir cuenta».

## Inicio de sesión

La página de inicio de sesión muestra la opción «Código de verificación de API» (o el nombre que configures). Tras entrar: introduce el identificador → recibe el código → introduce el código → sesión iniciada. El flujo coincide con el inicio de sesión por código de correo: la verificación en dos pasos se aplica cuando corresponde, y las cuentas no activadas siguen llegando a la página de activación.

## Comportamiento de seguridad

- Los códigos se almacenan solo como hash, válidos 10 minutos y se invalidan tras 5 intentos fallidos; reenviar reemplaza el código antiguo.
- Límite de envío: uno por identificador cada 60 segundos, 10 por IP por hora (depende de Redis; si Redis no está disponible, se permite el paso, en línea con la política del núcleo).
- La página de inicio de sesión no distingue si el identificador existe o no; un identificador no vinculado recibe el mismo mensaje de «enviado», evitando la enumeración de cuentas.
- Un envío fallido solo se escribe en el registro; el estado de la pasarela nunca se expone en la interfaz.

## License

Apache-2.0; consulta [LICENSE](https://github.com/NomenID/plugin-api-code/LICENSE) en el repositorio del complemento.
