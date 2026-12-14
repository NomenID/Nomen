# config/email.php

> Esta página la genera `code-scripts/docgen.php`; vuelve a generarla tras cambiar el código — los cambios manuales se sobrescriben.
>
> Fuente: `config/email.php`

Configuración de envío SMTP. Si todo el bloque queda vacío, no se envía ningún correo: la activación de registro, la recuperación de contraseña y los correos de notificación se omiten silenciosamente, y las funciones en sí no se ven afectadas.

7 elementos en total.

## Elementos de configuración

| Clave | Variable de entorno | Valor por defecto | Descripción |
|---|---|---|---|
| `host` | `SMTP_HOST` | '' | — |
| `port` | `SMTP_PORT` | 587 | — |
| `username` | `SMTP_USERNAME` | '' | — |
| `password` | `SMTP_PASSWORD` | '' | — |
| `from_email` | `SMTP_FROM_EMAIL` | '' | — |
| `from_name` | `SMTP_FROM_NAME` | — | — |
| `encryption` | `SMTP_ENCRYPTION` | tls | — |
