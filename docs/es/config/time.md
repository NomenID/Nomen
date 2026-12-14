# config/time.php

> Esta página la genera `code-scripts/docgen.php`; vuelve a generarla tras cambiar el código — las ediciones manuales se sobrescriben.
>
> Fuente: `config/time.php`

Hora y zona horaria: la zona del sitio (nombre IANA u offset fijo), si los usuarios pueden elegir su propia zona horaria, la zona de origen usada para convertir datos antiguos a UTC y una devolución de llamada `resolver` para reglas especiales. La base de datos siempre guarda UTC.

4 elementos en total.

## Elementos de configuración

| Clave | Variable de entorno | Valor predeterminado | Descripción |
|---|---|---|---|
| `timezone` | `NOMEN_TIME_ZONE` | UTC | Site zone: used for signed-out visitors, CLI, scheduled tasks, and maintenance windows. |
| `user_timezone` | `NOMEN_TIME_USER_ZONE` | 1 | Let each user pick a zone under Settings -> Preferences; false = use the site zone everywhere. |
| `legacy_timezone` | `NOMEN_TIME_LEGACY_ZONE` | null | Durante una actualización, los datos antiguos se convierten a UTC una sola vez con esta zona. Configúrala antes de actualizar un sitio existente con la zona que usaban realmente los datos antiguos; las instalaciones nuevas no requieren atención. Vacío = usar primero `timezone`; si sigue siendo la UTC predeterminada, se usa como respaldo la zona predeterminada previa al inicio de PHP. Cuando la zona del servidor MySQL y PHP difieren, debe escribirse explícitamente. Antes de la conversión se hace una copia de seguridad automática de la base de datos y se registra una marca en `app_meta`; solo se ejecuta una vez. |
| `resolver` | — | null | Reglas de zona horaria personalizadas: toma el momento UTC actual y devuelve un `DateTimeZone` o un nombre de zona / cadena de offset. Útil para lógica basada en fechas históricas o DST inusual; cuando devuelve null / un valor no válido, recurre a `timezone`. |

